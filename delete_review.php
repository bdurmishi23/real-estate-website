<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Csrf;

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('not_logged_in');
}

Csrf::requireValid();

$user_id = (int)$_SESSION['user_id'];
$review_id = (int)($_POST['review_id'] ?? 0);

if ($review_id <= 0) {
    http_response_code(400);
    exit('invalid_review');
}

//is this user's review
$stmt = $conn->prepare("DELETE FROM reviews WHERE id = ? AND buyer_id = ?");
$stmt->bind_param("ii", $review_id, $user_id);

if ($stmt->execute()) {
    echo 'success';
} else {
    http_response_code(500);
    echo 'error: ' . $stmt->error;
}
