<?php
session_start();
require_once __DIR__ . '/includes/db.php';

use App\Models\ReviewModel;
use App\Models\UserModel;

$seller_id = isset($_GET['seller_id']) ? (int)$_GET['seller_id'] : 0;

$html = '';
$canReview = false;
$currentUserId = $_SESSION['user_id'] ?? null;

if ($seller_id <= 0) {
    echo json_encode(['html' => "<p>Invalid seller.</p>", 'canReview' => false]);
    exit;
}

//reviews
$reviews = (new ReviewModel($conn))->forSeller($seller_id);

if (count($reviews) === 0) {
    $html .= "<p class='text-muted'>No reviews yet for this agent.</p>";
} else {
    foreach ($reviews as $row) {
        $reviewId = (int) $row['id'];
        $reviewOwnerId = (int) $row['buyer_id'];
        $isOwner = $currentUserId && $currentUserId === $reviewOwnerId;

        $name = htmlspecialchars(trim($row['first_name'] . ' ' . $row['last_name']));
        $rating = (int) $row['rating'];
        $comment = htmlspecialchars($row['comment'] ?? '');
        $date = date("M j, Y", strtotime($row['created_at']));

        $html .= "<div class='mb-3 p-3 border rounded position-relative'>
                    <strong>$name</strong> 
                    <span class='text-warning'>" . str_repeat('★', $rating) . str_repeat('☆', 5 - $rating) . "</span>
                    <p class='mb-1'>$comment</p>
                    <small class='text-muted'>$date</small>";

        if ($isOwner) {
            $html .= "<button class='btn btn-sm btn-outline-danger position-absolute top-0 end-0 m-2'
                        onclick='deleteReview($reviewId, $seller_id)'>
                        <i class='fas fa-trash-alt'></i>
                      </button>";
        }

        $html .= "</div>";
    }
}

//check if user can review
if ($currentUserId) {
    $role = (new UserModel($conn))->role((int) $currentUserId);
    if ($role === 'buyer') {
        $canReview = true;
    }
}

echo json_encode(['html' => $html, 'canReview' => $canReview]);
