<?php

namespace App\Models;

use mysqli;

final class ReviewModel
{
    public function __construct(private mysqli $conn)
    {
    }

    /** @return array<int,array<string,mixed>> reviews for a seller, joined with the reviewing buyer's name */
    public function forSeller(int $sellerId): array
    {
        $stmt = $this->conn->prepare("
            SELECT r.id, r.buyer_id, r.rating, r.comment, r.created_at, u.first_name, u.last_name
            FROM reviews r
            JOIN users u ON r.buyer_id = u.user_id
            WHERE r.seller_id = ?
            ORDER BY r.created_at DESC
        ");
        $stmt->bind_param("i", $sellerId);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function hasReviewed(int $sellerId, int $buyerId): bool
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM reviews WHERE seller_id = ? AND buyer_id = ?");
        $stmt->bind_param("ii", $sellerId, $buyerId);
        $stmt->execute();

        return $stmt->get_result()->num_rows > 0;
    }

    public function create(int $sellerId, int $buyerId, int $rating, string $comment): bool
    {
        $stmt = $this->conn->prepare("INSERT INTO reviews (seller_id, buyer_id, rating, comment, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("iiis", $sellerId, $buyerId, $rating, $comment);

        return $stmt->execute();
    }

    public function deleteOwnedByBuyer(int $reviewId, int $buyerId): bool
    {
        $stmt = $this->conn->prepare("DELETE FROM reviews WHERE id = ? AND buyer_id = ?");
        $stmt->bind_param("ii", $reviewId, $buyerId);
        $stmt->execute();

        return $stmt->affected_rows > 0;
    }
}
