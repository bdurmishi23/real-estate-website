<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Auth;
use App\Csrf;

$user_id = Auth::id();

if (!$user_id) {
    echo 'unauthorized';
    exit;
}

Csrf::requireValid();

$property_id = $_POST['property_id'] ?? null;
$new_status = $_POST['status'] ?? null;
$buyer_username = $_POST['buyer_username'] ?? null;

if (!$property_id || !$new_status) {
    echo 'missing data';
    exit;
}

// confirm the logged-in user owns this property before changing its status
$ownerCheck = $conn->prepare("SELECT property_id FROM properties WHERE property_id = ? AND user_id = ?");
$ownerCheck->bind_param("ii", $property_id, $user_id);
$ownerCheck->execute();
if ($ownerCheck->get_result()->num_rows === 0) {
    http_response_code(403);
    echo 'unauthorized';
    exit;
}

// update property status
$stmt = $conn->prepare("UPDATE properties SET status = ? WHERE property_id = ?");
$stmt->bind_param("si", $new_status, $property_id);
$stmt->execute();

if ($stmt->affected_rows === 0 && $conn->affected_rows === 0) {
    echo 'update failed';
    exit;
}

//if status is back to active remove any transactions
if ($new_status === 'active') {
    $delete = $conn->prepare("DELETE FROM user_transactions WHERE property_id = ?");
    $delete->bind_param("i", $property_id);
    $delete->execute();
    echo 'success';
    exit;
}

// if sold or rented associate with buyer
if (in_array($new_status, ['sold', 'rented'], true)) {
    if (!$buyer_username) {
        echo 'missing buyer';
        exit;
    }

    //get buyer user_id
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ? AND role = 'buyer'");
    $stmt->bind_param("s", $buyer_username);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        echo 'buyer not found';
        exit;
    }

    $buyer = $result->fetch_assoc();
    $buyer_id = $buyer['user_id'];

    //check if transaction already exists
    $check = $conn->prepare("SELECT * FROM user_transactions WHERE user_id = ? AND property_id = ?");
    $check->bind_param("ii", $buyer_id, $property_id);
    $check->execute();
    $existing = $check->get_result()->fetch_assoc();

    if (!$existing) {
        //get price
        $priceStmt = $conn->prepare("SELECT price FROM properties WHERE property_id = ?");
        $priceStmt->bind_param("i", $property_id);
        $priceStmt->execute();
        $priceRow = $priceStmt->get_result()->fetch_assoc();

        if (!$priceRow) {
            echo 'property not found';
            exit;
        }

        $amount = (float)$priceRow['price'];
        $transaction_type = $new_status === 'sold' ? 'purchase' : 'rental';
        $date = date("Y-m-d");
        $status = $transaction_type === 'rental' ? 'pending' : 'completed';
        $due_date = $transaction_type === 'rental' ? date("Y-m-01", strtotime('+1 month')) : null;

        if ($transaction_type === 'rental') {
            $stmt = $conn->prepare("
                INSERT INTO user_transactions (user_id, property_id, transaction_type, transaction_date, amount, status, due_date)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("iissdss", $buyer_id, $property_id, $transaction_type, $date, $amount, $status, $due_date);
        } else {
            $stmt = $conn->prepare("
                INSERT INTO user_transactions (user_id, property_id, transaction_type, transaction_date, amount, status)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("iissds", $buyer_id, $property_id, $transaction_type, $date, $amount, $status);
        }

        if (!$stmt->execute()) {
            echo 'transaction insert failed: ' . $stmt->error;
            exit;
        }
    }
}

echo 'success';
