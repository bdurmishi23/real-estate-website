<?php

namespace Tests\Integration;

use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * Base class for tests that hit a real (disposable) MySQL database.
 *
 * Connection settings come from environment variables so the same tests run
 * both locally (against XAMPP's MySQL on port 3307) and in CI (a MySQL
 * service container, typically on port 3306) - see .github/workflows/ci.yml.
 * The schema is (re)loaded from database/schema.sql once per test class,
 * and every test truncates all tables in tearDown() so tests don't leak
 * state into each other.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected static mysqli $conn;

    public static function setUpBeforeClass(): void
    {
        $host = getenv('DB_TEST_HOST') ?: '127.0.0.1';
        $port = (int) (getenv('DB_TEST_PORT') ?: 3307);
        $database = getenv('DB_TEST_DATABASE') ?: 'real_estate_test';
        $username = getenv('DB_TEST_USERNAME') ?: 'root';
        $password = getenv('DB_TEST_PASSWORD') ?: '';

        $root = new mysqli($host, $username, $password, '', $port);
        $root->query("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci");
        $root->close();

        static::$conn = new mysqli($host, $username, $password, $database, $port);
        static::$conn->set_charset('utf8mb4');

        $schema = file_get_contents(__DIR__ . '/../../database/schema.sql');
        // schema.sql includes CREATE DATABASE/USE statements for a fresh clone;
        // strip them here since we already selected the test database above.
        $schema = preg_replace('/^(CREATE DATABASE|USE) .*;$/mi', '', $schema);

        static::$conn->multi_query($schema);
        while (static::$conn->more_results()) {
            static::$conn->next_result();
        }
    }

    protected function tearDown(): void
    {
        static::$conn->query('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['saved_properties', 'user_transactions', 'reviews', 'properties', 'users'] as $table) {
            static::$conn->query("TRUNCATE TABLE `$table`");
        }
        static::$conn->query('SET FOREIGN_KEY_CHECKS = 1');
    }

    public static function tearDownAfterClass(): void
    {
        static::$conn->close();
    }

    protected function insertUser(array $overrides = []): int
    {
        $data = array_merge([
            'username' => 'user_' . uniqid(),
            'email' => uniqid() . '@example.com',
            'password_hash' => password_hash('Demo1234!', PASSWORD_DEFAULT),
            'role' => 'seller',
            'first_name' => 'Test',
            'last_name' => 'User',
        ], $overrides);

        $stmt = static::$conn->prepare(
            "INSERT INTO users (username, email, password_hash, role, first_name, last_name) VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("ssssss", $data['username'], $data['email'], $data['password_hash'], $data['role'], $data['first_name'], $data['last_name']);
        $stmt->execute();

        return $stmt->insert_id;
    }

    protected function insertProperty(int $userId, array $overrides = []): int
    {
        $data = array_merge([
            'title' => 'Test Property',
            'description' => 'A property used in tests.',
            'price' => 100000.00,
            'property_type' => 'Apartment',
            'transaction_type' => 'Sale',
            'address' => '123 Test St',
            'city' => 'Testville',
            'state' => 'Test State',
            'zip_code' => '00000',
            'status' => 'active',
        ], $overrides);

        $stmt = static::$conn->prepare("
            INSERT INTO properties (title, description, price, property_type, transaction_type, address, city, state, zip_code, status, user_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "ssdsssssssi",
            $data['title'],
            $data['description'],
            $data['price'],
            $data['property_type'],
            $data['transaction_type'],
            $data['address'],
            $data['city'],
            $data['state'],
            $data['zip_code'],
            $data['status'],
            $userId
        );
        $stmt->execute();

        return $stmt->insert_id;
    }

    protected function insertTransaction(int $propertyId, array $overrides = []): int
    {
        $data = array_merge([
            'user_id' => null,
            'buyer_name' => 'Test Buyer',
            'transaction_type' => 'purchase',
            'transaction_date' => date('Y-m-d'),
            'amount' => 100000.00,
            'status' => 'completed',
            'due_date' => null,
        ], $overrides);

        $stmt = static::$conn->prepare("
            INSERT INTO user_transactions (user_id, buyer_name, property_id, transaction_type, transaction_date, amount, status, due_date)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "isissdss",
            $data['user_id'],
            $data['buyer_name'],
            $propertyId,
            $data['transaction_type'],
            $data['transaction_date'],
            $data['amount'],
            $data['status'],
            $data['due_date']
        );
        $stmt->execute();

        return $stmt->insert_id;
    }
}
