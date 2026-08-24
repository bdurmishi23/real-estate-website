<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Csrf;
use App\Models\PropertyModel;
use App\Models\TransactionModel;

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo 'unauthorized';
    exit;
}

Csrf::requireValid();

$user_id = (int) $_SESSION['user_id'];
$transaction_id = (int) ($_POST['transaction_id'] ?? 0);
$action = $_POST['action'] ?? '';

if (!$transaction_id || !in_array($action, ['accept', 'decline'], true)) {
    http_response_code(400);
    echo 'missing data';
    exit;
}

$transactions = new TransactionModel($conn);

if ($action === 'accept') {
    if ($transactions->confirmByBuyer($transaction_id, $user_id)) {
        echo 'success';
    } else {
        echo 'not found';
    }
    exit;
}

// decline: delete the never-confirmed transaction and put the property back on the market
$property_id = $transactions->declineByBuyer($transaction_id, $user_id);

if ($property_id === null) {
    echo 'not found';
    exit;
}

(new PropertyModel($conn))->revertToActive($property_id);

echo 'success';
