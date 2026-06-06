<?php
session_start();
require_once __DIR__ . '/includes/db.php';

$seller_id = isset($_GET['seller_id']) ? (int)$_GET['seller_id'] : 0;

$html = '';
$canReview = false;
$currentUserId = $_SESSION['user_id'] ?? null;

if ($seller_id <= 0) {
    echo json_encode(['html' => "<p>Invalid seller.</p>", 'canReview' => false]);
    exit;
}

//reviews
$stmt = $conn->prepare("
    SELECT r.id, r.buyer_id, r.rating, r.comment, r.created_at, u.first_name, u.last_name
    FROM reviews r
    JOIN users u ON r.buyer_id = u.user_id
    WHERE r.seller_id = ?
    ORDER BY r.created_at DESC
");

$stmt->bind_param("i", $seller_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $html .= "<p class='text-muted'>No reviews yet for this agent.</p>";
} else {
    while ($row = $result->fetch_assoc()) {
        $reviewId = (int) $row['id'];
        $reviewOwnerId = (int) $row['buyer_id'];
        $isOwner = $currentUserId && $currentUserId === $reviewOwnerId;

        $name = htmlspecialchars(trim($row['first_name'] . ' ' . $row['last_name']));
        $rating = (int) $row['rating'];
        $comment = htmlspecialchars($row['comment']);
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
    $stmt = $conn->prepare("SELECT role FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $currentUserId);
    $stmt->execute();
    $role = $stmt->get_result()->fetch_assoc()['role'] ?? '';
    if ($role === 'buyer') {
        $canReview = true;
    }
}

echo json_encode(['html' => $html, 'canReview' => $canReview]);
