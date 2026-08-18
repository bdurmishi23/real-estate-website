<?php

namespace App\Models;

use mysqli;

final class TransactionModel
{
    public function __construct(private mysqli $conn)
    {
    }

    /** @return array<int,array<string,mixed>> properties (p.*) purchased by this user */
    public function purchasedProperties(int $userId): array
    {
        $stmt = $this->conn->prepare("
            SELECT p.*
            FROM user_transactions t
            JOIN properties p ON t.property_id = p.property_id
            WHERE t.user_id = ? AND t.transaction_type = 'purchase'
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /** @return array<int,array<string,mixed>> purchases with transaction details (date/amount/status) */
    public function purchasesWithDetails(int $userId): array
    {
        $stmt = $this->conn->prepare("
            SELECT p.*, t.transaction_date, t.amount, t.transaction_type, t.status
            FROM user_transactions t
            JOIN properties p ON t.property_id = p.property_id
            WHERE t.user_id = ? AND t.transaction_type = 'purchase'
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /** @return array<int,array<string,mixed>> rentals with transaction details (date/amount/status/id) */
    public function rentalsWithDetails(int $userId): array
    {
        $stmt = $this->conn->prepare("
            SELECT p.*, t.transaction_id, t.transaction_date, t.amount, t.transaction_type, t.status
            FROM user_transactions t
            JOIN properties p ON t.property_id = p.property_id
            WHERE t.user_id = ? AND t.transaction_type = 'rental'
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /** The rent transaction, only if it belongs to this user and is a rental. */
    public function findOwnedRental(int $transactionId, int $userId): ?array
    {
        $stmt = $this->conn->prepare("
            SELECT user_id, property_id, amount, transaction_date
            FROM user_transactions
            WHERE transaction_id = ? AND user_id = ? AND transaction_type = 'rental'
        ");
        $stmt->bind_param("ii", $transactionId, $userId);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    public function markCompleted(int $transactionId): bool
    {
        $stmt = $this->conn->prepare("UPDATE user_transactions SET status = 'completed' WHERE transaction_id = ?");
        $stmt->bind_param("i", $transactionId);
        $stmt->execute();

        return $stmt->affected_rows > 0;
    }

    public function existsForDate(int $userId, int $propertyId, string $date, string $type = 'rental'): bool
    {
        $stmt = $this->conn->prepare("
            SELECT transaction_id FROM user_transactions
            WHERE user_id = ? AND property_id = ? AND transaction_date = ? AND transaction_type = ?
        ");
        $stmt->bind_param("iiss", $userId, $propertyId, $date, $type);
        $stmt->execute();

        return $stmt->get_result()->num_rows > 0;
    }

    public function createRental(int $userId, int $propertyId, string $date, float $amount, string $status = 'pending', ?string $dueDate = null): bool
    {
        $stmt = $this->conn->prepare("
            INSERT INTO user_transactions (user_id, property_id, transaction_type, transaction_date, amount, status, due_date)
            VALUES (?, ?, 'rental', ?, ?, ?, ?)
        ");
        $stmt->bind_param("iisdss", $userId, $propertyId, $date, $amount, $status, $dueDate);

        return $stmt->execute();
    }

    public function createPurchase(int $userId, int $propertyId, string $date, float $amount, string $status = 'completed'): bool
    {
        $stmt = $this->conn->prepare("
            INSERT INTO user_transactions (user_id, property_id, transaction_type, transaction_date, amount, status)
            VALUES (?, ?, 'purchase', ?, ?, ?)
        ");
        $stmt->bind_param("iisds", $userId, $propertyId, $date, $amount, $status);

        return $stmt->execute();
    }

    public function existsForBuyerAndProperty(int $userId, int $propertyId): bool
    {
        $stmt = $this->conn->prepare("SELECT * FROM user_transactions WHERE user_id = ? AND property_id = ?");
        $stmt->bind_param("ii", $userId, $propertyId);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc() !== null;
    }

    public function deleteForProperty(int $propertyId): void
    {
        $stmt = $this->conn->prepare("DELETE FROM user_transactions WHERE property_id = ?");
        $stmt->bind_param("i", $propertyId);
        $stmt->execute();
    }
}
