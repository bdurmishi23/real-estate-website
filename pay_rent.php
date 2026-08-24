<?php
require_once __DIR__ . '/includes/db.php';
session_start();

use App\Csrf;
use App\Models\TransactionModel;

if (!isset($_SESSION['user_id'])) {
    echo "unauthorized";
    exit;
}

Csrf::requireValid();

$transaction_id = (int) ($_POST['transaction_id'] ?? 0);
$user_id = (int)$_SESSION['user_id'];

if (!$transaction_id) {
    echo "Transaction ID missing";
    exit;
}

$transactions = new TransactionModel($conn);

// check ownership & type
$data = $transactions->findOwnedRental($transaction_id, $user_id);

if (!$data) {
    echo "Invalid transaction";
    exit;
}

//set transaction=completed
if (!$transactions->markCompleted($transaction_id)) {
    echo "update failed";
    exit;
}

//create next months rent  if it doesnt exist
$next_date = date('Y-m-d', strtotime($data['transaction_date'] . ' +1 month'));
$property_id = (int) $data['property_id'];

if (!$transactions->existsForDate($user_id, $property_id, $next_date)) {
    $transactions->createRental($user_id, null, $property_id, $next_date, (float) $data['amount']);
}

echo "success";
