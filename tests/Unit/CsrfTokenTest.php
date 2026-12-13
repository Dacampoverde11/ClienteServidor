<?php

use PHPUnit\Framework\TestCase;

final class CsrfTokenTest extends TestCase
{
    public function testGeneratesA64CharHexTokenAndStoresIt(): void
    {
        $store = [];
        $csrf = new CsrfToken($store);

        $token = $csrf->getToken();

        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        $this->assertSame($token, $store['_csrf_token']);
    }

    public function testReturnsSameTokenWithinSession(): void
    {
        $store = [];
        $csrf = new CsrfToken($store);

        $this->assertSame($csrf->getToken(), $csrf->getToken());
    }

    public function testAcceptsMatchingToken(): void
    {
        $store = [];
        $csrf = new CsrfToken($store);
        $token = $csrf->getToken();

        $this->assertTrue($csrf->isValid($token));
    }

    public function testRejectsWrongMissingOrNonStringToken(): void
    {
        $store = [];
        $csrf = new CsrfToken($store);
        $csrf->getToken();

        $this->assertFalse($csrf->isValid('otro-token'));
        $this->assertFalse($csrf->isValid(null));
        $this->assertFalse($csrf->isValid(['array']));
        $this->assertFalse($csrf->isValid(''));
    }

    public function testRejectsAnyTokenWhenNoneWasIssued(): void
    {
        $store = [];
        $csrf = new CsrfToken($store);

        $this->assertFalse($csrf->isValid('cualquier-valor'));
    }
}
