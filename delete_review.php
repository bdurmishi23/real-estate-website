<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Csrf;
use App\Models\ReviewModel;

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
if ((new ReviewModel($conn))->deleteOwnedByBuyer($review_id, $user_id)) {
    echo 'success';
} else {
    http_response_code(404);
    echo 'not_found';
}
