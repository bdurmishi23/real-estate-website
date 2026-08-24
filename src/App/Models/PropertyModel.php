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

    /** @return array<int,array<string,mixed>> active listings matching the query in title, city, address, or property type */
    public function search(string $query, int $limit = 24): array
    {
        $stmt = $this->conn->prepare("
            SELECT * FROM properties
            WHERE status = 'active'
              AND (title LIKE ? OR city LIKE ? OR address LIKE ? OR property_type LIKE ?)
            ORDER BY created_at DESC
            LIMIT ?
        ");
        $like = '%' . $query . '%';
        $stmt->bind_param("ssssi", $like, $like, $like, $like, $limit);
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
            "SELECT property_id, title, price, city, state, main_image, status, property_type, transaction_type, bedrooms, bathrooms, sq_ft
             FROM properties WHERE user_id = ? ORDER BY created_at DESC"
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

    /**
     * @return array<int,array<string,mixed>> each row also carries a
     *   'buyer_display_name' column - the linked buyer's name if the
     *   transaction has one, or the free-text external buyer name otherwise.
     *   Picks the most recent transaction per property, so if a property was
     *   sold/rented to different buyers at different times (e.g. reactivated
     *   and resold), the current buyer is shown - not whoever bought it
     *   first. A rental with several months of payment rows still only
     *   contributes one buyer since they all share the same buyer identity.
     */
    public function soldOrRentedForSeller(int $userId): array
    {
        $stmt = $this->conn->prepare("
            SELECT p.*,
                (SELECT COALESCE(TRIM(CONCAT(u.first_name, ' ', u.last_name)), t.buyer_name)
                 FROM user_transactions t
                 LEFT JOIN users u ON u.user_id = t.user_id
                 WHERE t.property_id = p.property_id
                 ORDER BY t.transaction_id DESC
                 LIMIT 1) AS buyer_display_name
            FROM properties p
            WHERE p.user_id = ? AND p.status IN ('sold', 'rented')
            ORDER BY p.updated_at DESC
        ");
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

    /**
     * @param array{title:string,description:string,property_type:string,transaction_type:string,address:string,city:string,state:string,zip_code:string,price:float,bedrooms:int,bathrooms:int,sq_ft:int} $data
     */
    public function updateOwned(int $propertyId, int $userId, array $data, ?string $mainImage): bool
    {
        if ($mainImage !== null) {
            $stmt = $this->conn->prepare("
                UPDATE properties SET
                    title=?, description=?, property_type=?, transaction_type=?, address=?, city=?, state=?, zip_code=?,
                    price=?, bedrooms=?, bathrooms=?, sq_ft=?, main_image=?
                WHERE property_id=? AND user_id=?
            ");
            $stmt->bind_param(
                "ssssssssdiiisii",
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
                $mainImage,
                $propertyId,
                $userId
            );
        } else {
            $stmt = $this->conn->prepare("
                UPDATE properties SET
                    title=?, description=?, property_type=?, transaction_type=?, address=?, city=?, state=?, zip_code=?,
                    price=?, bedrooms=?, bathrooms=?, sq_ft=?
                WHERE property_id=? AND user_id=?
            ");
            $stmt->bind_param(
                "ssssssssdiiiii",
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
                $propertyId,
                $userId
            );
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

    /**
     * Reverts a listing to active without a seller-ownership check. Used
     * when a buyer declines an assignment - authorization there comes from
     * the buyer owning the transaction being declined, not from owning the
     * property, so the normal owner-scoped update doesn't apply.
     */
    public function revertToActive(int $propertyId): void
    {
        $stmt = $this->conn->prepare("UPDATE properties SET status = 'active' WHERE property_id = ?");
        $stmt->bind_param("i", $propertyId);
        $stmt->execute();
    }

    public function deleteOwned(int $propertyId, int $userId): bool
    {
        $stmt = $this->conn->prepare("DELETE FROM properties WHERE property_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $propertyId, $userId);
        $stmt->execute();

        return $stmt->affected_rows > 0;
    }
}
