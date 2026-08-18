<?php

namespace App;

final class Auth
{
    public static function check(): bool
    {
        return isset($_SESSION['user_id']);
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    public static function role(): ?string
    {
        return $_SESSION['role'] ?? null;
    }

    /**
     * Redirects to the login page and halts execution if no user is logged in.
     */
    public static function requireLogin(string $redirectTo = 'login.php'): int
    {
        if (!self::check()) {
            header('Location: ' . $redirectTo);
            exit;
        }

        return self::id();
    }

    /**
     * Requires login AND a specific role, otherwise redirects home.
     */
    public static function requireRole(string $role, string $redirectTo = 'index.php'): int
    {
        $userId = self::requireLogin();

        if (self::role() !== $role) {
            header('Location: ' . $redirectTo);
            exit;
        }

        return $userId;
    }
}
