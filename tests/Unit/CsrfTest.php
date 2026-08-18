<?php

namespace Tests\Unit;

use App\Csrf;
use PHPUnit\Framework\TestCase;

final class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testTokenIsStableAcrossCalls(): void
    {
        $first = Csrf::token();
        $second = Csrf::token();

        $this->assertSame($first, $second);
        $this->assertNotEmpty($first);
    }

    public function testVerifyAcceptsMatchingToken(): void
    {
        $token = Csrf::token();
        $this->assertTrue(Csrf::verify($token));
    }

    public function testVerifyRejectsWrongToken(): void
    {
        Csrf::token();
        $this->assertFalse(Csrf::verify('not-the-right-token'));
    }

    public function testVerifyRejectsMissingToken(): void
    {
        Csrf::token();
        $this->assertFalse(Csrf::verify(null));
    }

    public function testVerifyRejectsWhenSessionHasNoToken(): void
    {
        $this->assertFalse(Csrf::verify('anything'));
    }

    public function testFieldContainsTheCurrentToken(): void
    {
        $token = Csrf::token();
        $this->assertStringContainsString(htmlspecialchars($token), Csrf::field());
    }
}
