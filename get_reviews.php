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
$reviewCount = count($reviews);
$averageRating = 0.0;

if ($reviewCount === 0) {
    $html .= "<p class='reviews-empty'>No reviews yet for this agent.</p>";
} else {
    $ratingSum = 0;

    foreach ($reviews as $row) {
        $reviewId = (int) $row['id'];
        $reviewOwnerId = (int) $row['buyer_id'];
        $isOwner = $currentUserId && $currentUserId === $reviewOwnerId;

        $name = htmlspecialchars(trim($row['first_name'] . ' ' . $row['last_name']));
        $initial = htmlspecialchars(mb_strtoupper(mb_substr(trim($row['first_name']), 0, 1)));
        $rating = (int) $row['rating'];
        $ratingSum += $rating;
        $comment = htmlspecialchars($row['comment'] ?? '');
        $date = date("M j, Y", strtotime($row['created_at']));
        $stars = str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);

        $html .= "<div class='review-item'>
                    <div class='review-avatar'>$initial</div>
                    <div class='review-body'>
                        <div class='review-item-head'>
                            <strong>$name</strong>
                            <span class='review-stars'>$stars</span>
                        </div>
                        <p class='review-comment'>$comment</p>
                        <small class='review-date'>$date</small>
                    </div>";

        if ($isOwner) {
            $html .= "<button type='button' class='review-delete' onclick='deleteReview($reviewId, $seller_id)' aria-label='Delete review'>
                        <i class='fas fa-trash-alt'></i>
                      </button>";
        }

        $html .= "</div>";
    }

    $averageRating = round($ratingSum / $reviewCount, 1);
}

//check if user can review
if ($currentUserId) {
    $role = (new UserModel($conn))->role((int) $currentUserId);
    if ($role === 'buyer') {
        $canReview = true;
    }
}

echo json_encode([
    'html' => $html,
    'canReview' => $canReview,
    'averageRating' => $averageRating,
    'reviewCount' => $reviewCount,
]);
