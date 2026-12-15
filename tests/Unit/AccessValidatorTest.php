<?php

use PHPUnit\Framework\TestCase;

final class AccessValidatorTest extends TestCase
{
    public function testValidMemberIdHasNoErrors(): void
    {
        $this->assertSame([], AccessValidator::validateCheckIn(['member_id' => '3']));
    }

    public function testMemberIdMustBePositiveInteger(): void
    {
        foreach (['', '0', '-1', '1.5', 'abc'] as $memberId) {
            $errors = AccessValidator::validateCheckIn(['member_id' => $memberId]);
            $this->assertArrayHasKey('member_id', $errors, "member_id '$memberId' debería ser inválido");
        }
    }

    public function testMissingOrNonStringMemberIdIsInvalid(): void
    {
        $this->assertArrayHasKey('member_id', AccessValidator::validateCheckIn([]));
        $this->assertArrayHasKey('member_id', AccessValidator::validateCheckIn(['member_id' => ['1']]));
    }

    public function testNormalizeDateKeepsValidDate(): void
    {
        $this->assertSame('2026-03-15', AccessValidator::normalizeDate('2026-03-15', '2026-12-14'));
    }

    public function testNormalizeDateFallsBackToDefaultWhenInvalid(): void
    {
        foreach (['', 'hoy', '2026-02-30', '15/03/2026', '2026-3-5', '0001-01-01'] as $raw) {
            $this->assertSame('2026-12-14', AccessValidator::normalizeDate($raw, '2026-12-14'), "'$raw'");
        }
    }

    public function testDenialReasonsAreDefinedInSpanish(): void
    {
        $this->assertSame(['inactive', 'suspended', 'already_inside'], array_keys(AccessValidator::DENIAL_REASONS));
        $this->assertSame(['granted', 'denied'], AccessValidator::RESULTS);
    }
}
