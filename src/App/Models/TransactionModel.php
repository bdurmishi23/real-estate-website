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

    /**
     * @param int|null $userId The buyer's account, or null for a buyer who doesn't have one on the platform.
     * @param string|null $buyerName Required when $userId is null; a free-text name for an off-platform buyer.
     */
    public function createRental(?int $userId, ?string $buyerName, int $propertyId, string $date, float $amount, string $status = 'pending', ?string $dueDate = null): bool
    {
        // an account-linked buyer must confirm the transaction themselves; an
        // external buyer has no account to confirm with, so treat it as settled
        $buyerConfirmed = $userId === null ? 1 : 0;

        $stmt = $this->conn->prepare("
            INSERT INTO user_transactions (user_id, buyer_name, property_id, transaction_type, transaction_date, amount, status, due_date, buyer_confirmed)
            VALUES (?, ?, ?, 'rental', ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("isisdssi", $userId, $buyerName, $propertyId, $date, $amount, $status, $dueDate, $buyerConfirmed);

        return $stmt->execute();
    }

    /**
     * @param int|null $userId The buyer's account, or null for a buyer who doesn't have one on the platform.
     * @param string|null $buyerName Required when $userId is null; a free-text name for an off-platform buyer.
     */
    public function createPurchase(?int $userId, ?string $buyerName, int $propertyId, string $date, float $amount, string $status = 'completed'): bool
    {
        $buyerConfirmed = $userId === null ? 1 : 0;

        $stmt = $this->conn->prepare("
            INSERT INTO user_transactions (user_id, buyer_name, property_id, transaction_type, transaction_date, amount, status, buyer_confirmed)
            VALUES (?, ?, ?, 'purchase', ?, ?, ?, ?)
        ");
        $stmt->bind_param("isisdsi", $userId, $buyerName, $propertyId, $date, $amount, $status, $buyerConfirmed);

        return $stmt->execute();
    }

    public function existsForBuyerAndProperty(int $userId, int $propertyId): bool
    {
        $stmt = $this->conn->prepare("SELECT * FROM user_transactions WHERE user_id = ? AND property_id = ?");
        $stmt->bind_param("ii", $userId, $propertyId);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc() !== null;
    }

    public function existsForExternalBuyerAndProperty(string $buyerName, int $propertyId): bool
    {
        $stmt = $this->conn->prepare("SELECT * FROM user_transactions WHERE user_id IS NULL AND buyer_name = ? AND property_id = ?");
        $stmt->bind_param("si", $buyerName, $propertyId);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc() !== null;
    }

    public function hasAnyForProperty(int $propertyId): bool
    {
        $stmt = $this->conn->prepare("SELECT transaction_id FROM user_transactions WHERE property_id = ? LIMIT 1");
        $stmt->bind_param("i", $propertyId);
        $stmt->execute();

        return $stmt->get_result()->num_rows > 0;
    }

    /**
     * Deletes only the *unconfirmed* transactions for a property (assignments
     * a buyer never accepted). Confirmed transactions - real history - are
     * never touched by this, so reverting a listing to active never destroys
     * a completed sale or a rental someone actually paid into.
     */
    public function deleteUnconfirmedForProperty(int $propertyId): void
    {
        $stmt = $this->conn->prepare("DELETE FROM user_transactions WHERE property_id = ? AND buyer_confirmed = 0");
        $stmt->bind_param("i", $propertyId);
        $stmt->execute();
    }

    /** @return array<int,array<string,mixed>> this buyer's transactions still awaiting their confirmation, with property title */
    public function pendingConfirmationsForUser(int $userId): array
    {
        $stmt = $this->conn->prepare("
            SELECT t.transaction_id, t.property_id, t.transaction_type, t.amount, t.transaction_date,
                   p.title, p.address, p.city, p.main_image
            FROM user_transactions t
            JOIN properties p ON p.property_id = t.property_id
            WHERE t.user_id = ? AND t.buyer_confirmed = 0
            ORDER BY t.transaction_id DESC
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function findOwnedById(int $transactionId, int $userId): ?array
    {
        $stmt = $this->conn->prepare("SELECT * FROM user_transactions WHERE transaction_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $transactionId, $userId);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    public function confirmByBuyer(int $transactionId, int $userId): bool
    {
        $stmt = $this->conn->prepare("UPDATE user_transactions SET buyer_confirmed = 1 WHERE transaction_id = ? AND user_id = ? AND buyer_confirmed = 0");
        $stmt->bind_param("ii", $transactionId, $userId);
        $stmt->execute();

        return $stmt->affected_rows > 0;
    }

    /** Deletes the (never-confirmed) transaction, returning its property_id so the caller can revert the listing's status. */
    public function declineByBuyer(int $transactionId, int $userId): ?int
    {
        $transaction = $this->findOwnedById($transactionId, $userId);
        if (!$transaction || (int) $transaction['buyer_confirmed'] === 1) {
            return null;
        }

        $stmt = $this->conn->prepare("DELETE FROM user_transactions WHERE transaction_id = ? AND user_id = ? AND buyer_confirmed = 0");
        $stmt->bind_param("ii", $transactionId, $userId);
        $stmt->execute();

        return $stmt->affected_rows > 0 ? (int) $transaction['property_id'] : null;
    }
}
