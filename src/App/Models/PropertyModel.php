<?php

namespace App\Models;

use mysqli;

final class PropertyModel
{
    public function __construct(private mysqli $conn)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function activeListings(int $limit = 12): array
    {
        $stmt = $this->conn->prepare("SELECT * FROM properties WHERE status = 'active' ORDER BY created_at DESC LIMIT ?");
        $stmt->bind_param("i", $limit);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function find(int $propertyId): ?array
    {
        $stmt = $this->conn->prepare("SELECT * FROM properties WHERE property_id = ?");
        $stmt->bind_param("i", $propertyId);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    public function findOwnedBy(int $propertyId, int $userId): ?array
    {
        $stmt = $this->conn->prepare("SELECT * FROM properties WHERE property_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $propertyId, $userId);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    public function isOwnedBy(int $propertyId, int $userId): bool
    {
        $stmt = $this->conn->prepare("SELECT property_id FROM properties WHERE property_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $propertyId, $userId);
        $stmt->execute();

        return $stmt->get_result()->num_rows > 0;
    }

    /** @return array<int,array<string,mixed>> */
    public function forSeller(int $userId): array
    {
        $stmt = $this->conn->prepare(
            "SELECT property_id, title, price, city, state, main_image, status FROM properties WHERE user_id = ? ORDER BY created_at DESC"
        );
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /** @return array<int,array<string,mixed>> */
    public function activeForSeller(int $userId): array
    {
        $stmt = $this->conn->prepare("SELECT * FROM properties WHERE user_id = ? AND status = 'active' ORDER BY created_at DESC");
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /** @return array<int,array<string,mixed>> */
    public function soldOrRentedForSeller(int $userId): array
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM properties WHERE user_id = ? AND status IN ('sold', 'rented') ORDER BY updated_at DESC"
        );
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function create(array $data): int
    {
        $stmt = $this->conn->prepare("
            INSERT INTO properties
            (title, description, property_type, transaction_type, address, city, state, zip_code, price, bedrooms, bathrooms, sq_ft, main_image, user_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "ssssssssdiiisi",
            $data['title'],
            $data['description'],
            $data['property_type'],
            $data['transaction_type'],
            $data['address'],
            $data['city'],
            $data['state'],
            $data['zip_code'],
            $data['price'],
            $data['bedrooms'],
            $data['bathrooms'],
            $data['sq_ft'],
            $data['main_image'],
            $data['user_id']
        );
        $stmt->execute();

        return $stmt->insert_id;
    }

    public function updateOwned(int $propertyId, int $userId, string $title, string $description, float $price, ?string $mainImage): bool
    {
        if ($mainImage !== null) {
            $stmt = $this->conn->prepare("UPDATE properties SET title=?, description=?, price=?, main_image=? WHERE property_id=? AND user_id=?");
            $stmt->bind_param("ssdsii", $title, $description, $price, $mainImage, $propertyId, $userId);
        } else {
            $stmt = $this->conn->prepare("UPDATE properties SET title=?, description=?, price=? WHERE property_id=? AND user_id=?");
            $stmt->bind_param("ssdii", $title, $description, $price, $propertyId, $userId);
        }

        return $stmt->execute();
    }

    public function updateStatusOwned(int $propertyId, int $userId, string $status): bool
    {
        $stmt = $this->conn->prepare("UPDATE properties SET status = ? WHERE property_id = ? AND user_id = ?");
        $stmt->bind_param("sii", $status, $propertyId, $userId);
        $stmt->execute();

        return $stmt->affected_rows > 0;
    }

    public function deleteOwned(int $propertyId, int $userId): bool
    {
        $stmt = $this->conn->prepare("DELETE FROM properties WHERE property_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $propertyId, $userId);
        $stmt->execute();

        return $stmt->affected_rows > 0;
    }
}
