<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Csrf;
use App\Models\ReviewModel;
use App\Models\UserModel;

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

$users = new UserModel($conn);

//is user a buyer
if ($users->role($user_id) !== 'buyer') {
    exit('not_buyer');
}

//if seller exists and is a seller
if ($users->role($seller_id) !== 'seller') {
    exit('invalid_seller');
}

$reviews = new ReviewModel($conn);

//one review per buyer per seller
if ($reviews->hasReviewed($seller_id, $user_id)) {
    http_response_code(409);
    exit('already_reviewed');
}

//insert
if ($reviews->create($seller_id, $user_id, $rating, $comment)) {
    echo "success";
} else {
    http_response_code(500);
    echo "error";
}

