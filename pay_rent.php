<?php
require_once __DIR__ . '/includes/db.php';
session_start();

use App\Csrf;

if (!isset($_SESSION['user_id'])) {
    echo "unauthorized";
    exit;
}

Csrf::requireValid();

$transaction_id = $_POST['transaction_id'] ?? null;
$user_id = (int)$_SESSION['user_id'];

if (!$transaction_id) {
    echo "Transaction ID missing";
    exit;
}

// check ownership & type
$stmt = $conn->prepare("
    SELECT user_id, property_id, amount, transaction_date 
    FROM user_transactions 
    WHERE transaction_id = ? AND user_id = ? AND transaction_type = 'rental'
");
$stmt->bind_param("ii", $transaction_id, $user_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    echo "Invalid transaction";
    exit;
}

//set transaction=completed
$update = $conn->prepare("UPDATE user_transactions SET status = 'completed' WHERE transaction_id = ?");
$update->bind_param("i", $transaction_id);
$update->execute();

if ($update->affected_rows === 0) {
    echo "update failed";
    exit;
}

//create next months rent  if it doesnt exist
$next_date = date('Y-m-d', strtotime($data['transaction_date'] . ' +1 month'));
$check = $conn->prepare("
    SELECT transaction_id FROM user_transactions 
    WHERE user_id = ? AND property_id = ? AND transaction_date = ? AND transaction_type = 'rental'
");
$check->bind_param("iis", $user_id, $data['property_id'], $next_date);
$check->execute();
$exists = $check->get_result()->fetch_assoc();

if (!$exists) {
    $insert = $conn->prepare("
        INSERT INTO user_transactions 
        (user_id, property_id, transaction_type, transaction_date, amount, status)
        VALUES (?, ?, 'rental', ?, ?, 'pending')
    ");
    $insert->bind_param("iisd", $user_id, $data['property_id'], $next_date, $data['amount']);
    $insert->execute();
}

echo "success";
