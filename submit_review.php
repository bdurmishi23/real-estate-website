<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Csrf;

// check login
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('not_logged_in');
}

Csrf::requireValid();

$user_id = (int)$_SESSION['user_id'];
$seller_id = isset($_POST['seller_id']) ? (int)$_POST['seller_id'] : 0;
$rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
$comment = trim($_POST['comment'] ?? '');

if ($seller_id <= 0 || $rating < 1 || $rating > 5 || empty($comment)) {
    http_response_code(400);
    exit('invalid_data');
}

//is user a buyer
$stmt = $conn->prepare("SELECT role FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$role_result = $stmt->get_result()->fetch_assoc();
if (!$role_result || $role_result['role'] !== 'buyer') {
    exit('not_buyer');
}

//if seller exists and is a seller
$stmt = $conn->prepare("SELECT role FROM users WHERE user_id = ?");
$stmt->bind_param("i", $seller_id);
$stmt->execute();
$seller_result = $stmt->get_result()->fetch_assoc();
if (!$seller_result || $seller_result['role'] !== 'seller') {
    exit('invalid_seller');
}

//insert
$stmt = $conn->prepare("INSERT INTO reviews (seller_id, buyer_id, rating, comment, created_at) VALUES (?, ?, ?, ?, NOW())");
$stmt->bind_param("iiis", $seller_id, $user_id, $rating, $comment);

if ($stmt->execute()) {
    echo "success";
} else {
    echo "error: " . $stmt->error;
    error_log("Review Insert Error: " . $stmt->error);
}

