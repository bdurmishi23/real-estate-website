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

    public function testSellersRanksByMonthlyThenTotalCompletedSales(): void
    {
        $topThisMonth = $this->insertUser(['username' => 'top_' . uniqid()]);
        $steadyAllTime = $this->insertUser(['username' => 'steady_' . uniqid()]);
        $noSales = $this->insertUser(['username' => 'nosales_' . uniqid()]);

        $topProperty = $this->insertProperty($topThisMonth);
        $steadyProperty = $this->insertProperty($steadyAllTime);
        $this->insertProperty($noSales);

        // top-this-month seller: two completed deals this month
        $this->insertTransaction($topProperty, ['transaction_date' => date('Y-m-15'), 'status' => 'completed']);
        $this->insertTransaction($topProperty, ['transaction_date' => date('Y-m-16'), 'status' => 'completed']);

        // steady seller: nothing this month, but completed deals last month -
        // should still rank above the seller with zero completed sales ever
        $this->insertTransaction($steadyProperty, ['transaction_date' => date('Y-m-d', strtotime('-2 months')), 'status' => 'completed']);
        // a pending transaction shouldn't count toward either seller's ranking
        $this->insertTransaction($steadyProperty, ['transaction_date' => date('Y-m-d'), 'status' => 'pending']);

        $model = new UserModel(static::$conn);
        $ranked = array_column($model->sellers(), null, 'user_id');

        $this->assertSame([$topThisMonth, $steadyAllTime, $noSales], array_keys($ranked));
        $this->assertSame(2, (int) $ranked[$topThisMonth]['monthly_sales']);
        $this->assertSame(2, (int) $ranked[$topThisMonth]['total_sales']);
        $this->assertSame(0, (int) $ranked[$steadyAllTime]['monthly_sales']);
        $this->assertSame(1, (int) $ranked[$steadyAllTime]['total_sales']);
        $this->assertSame(0, (int) $ranked[$noSales]['total_sales']);
    }
}
