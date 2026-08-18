<?php

namespace Tests\Unit;

use App\Auth;
use PHPUnit\Framework\TestCase;

final class AuthTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testCheckIsFalseWithoutSession(): void
    {
        $this->assertFalse(Auth::check());
        $this->assertNull(Auth::id());
        $this->assertNull(Auth::role());
    }

    public function testCheckAndAccessorsReflectSession(): void
    {
        $_SESSION['user_id'] = 42;
        $_SESSION['role'] = 'seller';

        $this->assertTrue(Auth::check());
        $this->assertSame(42, Auth::id());
        $this->assertSame('seller', Auth::role());
    }
}
