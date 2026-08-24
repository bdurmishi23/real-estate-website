<?php

namespace App\Models;

use mysqli;

final class UserModel
{
    public function __construct(private mysqli $conn)
    {
    }

    public function findById(int $userId): ?array
    {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    /**
     * @return array<int,array<string,mixed>> every seller account, ranked best-first for the
     *   public "our sellers" listing - by completed deals (sales + rentals) closed this
     *   calendar month, then by all-time completed deals as a tiebreaker/fallback so the
     *   ranking still means something (and isn't just insertion order) for sellers with no
     *   activity yet this month. Each row carries 'monthly_sales' and 'total_sales' counts
     *   so the view can decide whether a "top this month" badge is actually earned.
     */
    public function sellers(): array
    {
        $stmt = $this->conn->prepare("
            SELECT u.user_id, u.first_name, u.last_name, u.phone, u.email, u.bio, u.profile_pic,
                (SELECT COUNT(*) FROM user_transactions t
                 JOIN properties p ON p.property_id = t.property_id
                 WHERE p.user_id = u.user_id AND t.status = 'completed'
                   AND t.transaction_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
                   AND t.transaction_date < DATE_FORMAT(CURDATE() + INTERVAL 1 MONTH, '%Y-%m-01')
                ) AS monthly_sales,
                (SELECT COUNT(*) FROM user_transactions t
                 JOIN properties p ON p.property_id = t.property_id
                 WHERE p.user_id = u.user_id AND t.status = 'completed'
                ) AS total_sales
            FROM users u
            WHERE u.role = 'seller'
            ORDER BY monthly_sales DESC, total_sales DESC, u.user_id ASC
        ");
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function findByUsername(string $username): ?array
    {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    public function role(int $userId): ?string
    {
        $stmt = $this->conn->prepare("SELECT role FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        return $row['role'] ?? null;
    }

    /** Contact-card details only (used for the public "contact agent" popup). */
    public function agentContact(int $userId): ?array
    {
        $stmt = $this->conn->prepare("SELECT first_name, last_name, phone, email FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    public function existsByUsernameOrEmail(string $username, string $email): bool
    {
        $stmt = $this->conn->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();

        return $stmt->get_result()->num_rows > 0;
    }

    public function create(array $data): int
    {
        $stmt = $this->conn->prepare("
            INSERT INTO users (username, email, password_hash, first_name, last_name, phone, role, address, city, state, zip_code, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param(
            "sssssssssss",
            $data['username'],
            $data['email'],
            $data['password_hash'],
            $data['first_name'],
            $data['last_name'],
            $data['phone'],
            $data['role'],
            $data['address'],
            $data['city'],
            $data['state'],
            $data['zip_code']
        );
        $stmt->execute();

        return $stmt->insert_id;
    }

    public function updateProfile(int $userId, array $data): bool
    {
        $stmt = $this->conn->prepare("
            UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, bio = ?, username = ?, profile_pic = ?
            WHERE user_id = ?
        ");
        $stmt->bind_param(
            "sssssssi",
            $data['first_name'],
            $data['last_name'],
            $data['email'],
            $data['phone'],
            $data['bio'],
            $data['username'],
            $data['profile_pic'],
            $userId
        );

        return $stmt->execute();
    }
}
