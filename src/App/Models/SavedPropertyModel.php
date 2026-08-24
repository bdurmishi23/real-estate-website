<?php

namespace App\Models;

use mysqli;

final class SavedPropertyModel
{
    public function __construct(private mysqli $conn)
    {
    }

    /** @return array<int,array<string,mixed>> properties (p.* + saved_at) saved by this user */
    public function forUser(int $userId): array
    {
        $stmt = $this->conn->prepare("
            SELECT p.*, s.saved_at
            FROM saved_properties s
            JOIN properties p ON s.property_id = p.property_id
            WHERE s.user_id = ?
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /** @return array<int,int> property IDs this user has saved - cheap to check against when rendering listings */
    public function savedPropertyIds(int $userId): array
    {
        $stmt = $this->conn->prepare("SELECT property_id FROM saved_properties WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        return array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'property_id');
    }

    public function isSaved(int $userId, int $propertyId): bool
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM saved_properties WHERE user_id = ? AND property_id = ?");
        $stmt->bind_param("ii", $userId, $propertyId);
        $stmt->execute();

        return $stmt->get_result()->num_rows > 0;
    }

    public function save(int $userId, int $propertyId): bool
    {
        $stmt = $this->conn->prepare("INSERT INTO saved_properties (user_id, property_id, saved_at) VALUES (?, ?, NOW())");
        $stmt->bind_param("ii", $userId, $propertyId);

        return $stmt->execute();
    }

    public function remove(int $userId, int $propertyId): bool
    {
        $stmt = $this->conn->prepare("DELETE FROM saved_properties WHERE user_id = ? AND property_id = ?");
        $stmt->bind_param("ii", $userId, $propertyId);
        $stmt->execute();

        return $stmt->affected_rows > 0;
    }
}
