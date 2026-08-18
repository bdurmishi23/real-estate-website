<?php

namespace Tests\Integration\Models;

use App\Models\UserModel;
use Tests\Integration\DatabaseTestCase;

final class UserModelTest extends DatabaseTestCase
{
    public function testExistsByUsernameOrEmail(): void
    {
        $model = new UserModel(static::$conn);
        $this->insertUser(['username' => 'taken_name', 'email' => 'taken@example.com']);

        $this->assertTrue($model->existsByUsernameOrEmail('taken_name', 'someone@example.com'));
        $this->assertTrue($model->existsByUsernameOrEmail('someone', 'taken@example.com'));
        $this->assertFalse($model->existsByUsernameOrEmail('free_name', 'free@example.com'));
    }

    public function testFindByUsernameReturnsNullWhenMissing(): void
    {
        $model = new UserModel(static::$conn);
        $this->assertNull($model->findByUsername('does_not_exist'));
    }

    public function testCreateAndFindById(): void
    {
        $model = new UserModel(static::$conn);
        $userId = $model->create([
            'username' => 'new_user',
            'email' => 'new_user@example.com',
            'password_hash' => password_hash('Demo1234!', PASSWORD_DEFAULT),
            'first_name' => 'New',
            'last_name' => 'User',
            'phone' => '555-1000',
            'role' => 'buyer',
            'address' => '1 Test Way',
            'city' => 'Testville',
            'state' => 'TS',
            'zip_code' => '00000',
        ]);

        $user = $model->findById($userId);
        $this->assertNotNull($user);
        $this->assertSame('new_user', $user['username']);
        $this->assertSame('buyer', $user['role']);
    }

    public function testRoleReturnsNullForUnknownUser(): void
    {
        $model = new UserModel(static::$conn);
        $this->assertNull($model->role(999999));
    }
}
