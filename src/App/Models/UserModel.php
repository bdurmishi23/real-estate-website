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

    /** @return array<int,array<string,mixed>> all seller accounts, for the public "our agents" listing */
    public function sellers(): array
    {
        $stmt = $this->conn->prepare("SELECT user_id, first_name, last_name, phone, email, bio, profile_pic FROM users WHERE role = 'seller'");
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
