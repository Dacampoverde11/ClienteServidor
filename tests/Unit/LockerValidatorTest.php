<?php

use PHPUnit\Framework\TestCase;

final class LockerValidatorTest extends TestCase
{
    private function validLocker(array $overrides = []): array
    {
        return array_merge([
            'code' => 'A-01',
            'location' => 'Vestidor Hombres',
            'size' => 'medium',
            'monthly_price' => '5.00',
            'status' => 'available',
            'notes' => '',
        ], $overrides);
    }

    private function validAssignment(array $overrides = []): array
    {
        return array_merge([
            'member_id' => '3',
            'assigned_date' => '2026-12-01',
            'expiration_date' => '2027-01-01',
        ], $overrides);
    }

    public function testValidLockerHasNoErrors(): void
    {
        $this->assertSame([], LockerValidator::validateLocker($this->validLocker()));
    }

    public function testCodeIsRequired(): void
    {
        $errors = LockerValidator::validateLocker($this->validLocker(['code' => '  ']));

        $this->assertArrayHasKey('code', $errors);
    }

    public function testCodeRejectsInvalidCharactersAndLength(): void
    {
        $script = LockerValidator::validateLocker($this->validLocker(['code' => '<script>']));
        $long = LockerValidator::validateLocker($this->validLocker(['code' => 'ABCDEFGHIJK']));

        $this->assertArrayHasKey('code', $script);
        $this->assertArrayHasKey('code', $long);
    }

    public function testLocationIsRequiredAndLimited(): void
    {
        $empty = LockerValidator::validateLocker($this->validLocker(['location' => '']));
        $long = LockerValidator::validateLocker($this->validLocker(['location' => str_repeat('x', 101)]));

        $this->assertArrayHasKey('location', $empty);
        $this->assertArrayHasKey('location', $long);
    }

    public function testSizeMustBeAllowedValue(): void
    {
        $errors = LockerValidator::validateLocker($this->validLocker(['size' => 'giant']));

        $this->assertArrayHasKey('size', $errors);
    }

    public function testPriceMustBeNumericAndInRange(): void
    {
        $text = LockerValidator::validateLocker($this->validLocker(['monthly_price' => 'abc']));
        $negative = LockerValidator::validateLocker($this->validLocker(['monthly_price' => '-1']));
        $huge = LockerValidator::validateLocker($this->validLocker(['monthly_price' => '10000']));
        $missing = LockerValidator::validateLocker($this->validLocker(['monthly_price' => '']));

        $this->assertArrayHasKey('monthly_price', $text);
        $this->assertArrayHasKey('monthly_price', $negative);
        $this->assertArrayHasKey('monthly_price', $huge);
        $this->assertArrayHasKey('monthly_price', $missing);
    }

    public function testStatusCannotBeSetToOccupiedFromForm(): void
    {
        $errors = LockerValidator::validateLocker($this->validLocker(['status' => 'occupied']));

        $this->assertArrayHasKey('status', $errors);
    }

    public function testStatusDefaultsAreAcceptedWhenMissing(): void
    {
        $data = $this->validLocker();
        unset($data['status'], $data['notes']);

        $this->assertSame([], LockerValidator::validateLocker($data));
    }

    public function testNotesAreLimited(): void
    {
        $errors = LockerValidator::validateLocker($this->validLocker(['notes' => str_repeat('n', 256)]));

        $this->assertArrayHasKey('notes', $errors);
    }

    public function testNonStringInputIsTreatedAsInvalid(): void
    {
        $errors = LockerValidator::validateLocker($this->validLocker(['code' => ['A-01']]));

        $this->assertArrayHasKey('code', $errors);
    }

    public function testValidAssignmentHasNoErrors(): void
    {
        $this->assertSame([], LockerValidator::validateAssignment($this->validAssignment()));
    }

    public function testAssignmentRequiresPositiveMemberId(): void
    {
        $errors = LockerValidator::validateAssignment($this->validAssignment(['member_id' => '0']));

        $this->assertArrayHasKey('member_id', $errors);
    }

    public function testAssignmentRequiresRealDates(): void
    {
        $errors = LockerValidator::validateAssignment($this->validAssignment([
            'assigned_date' => '2026-02-30',
            'expiration_date' => 'mañana',
        ]));

        $this->assertArrayHasKey('assigned_date', $errors);
        $this->assertArrayHasKey('expiration_date', $errors);
    }

    public function testDatesOutsideSupportedRangeAreRejected(): void
    {
        $errors = LockerValidator::validateAssignment($this->validAssignment([
            'assigned_date' => '0000-01-01',
            'expiration_date' => '10000-01-01',
        ]));

        $this->assertArrayHasKey('assigned_date', $errors);
        $this->assertArrayHasKey('expiration_date', $errors);
    }

    public function testExpirationMustBeAfterAssignment(): void
    {
        $errors = LockerValidator::validateAssignment($this->validAssignment([
            'expiration_date' => '2026-12-01',
        ]));

        $this->assertArrayHasKey('expiration_date', $errors);
    }

    public function testParseIdAcceptsOnlyPositiveIntegers(): void
    {
        $this->assertSame(7, LockerValidator::parseId('7'));
        $this->assertNull(LockerValidator::parseId('0'));
        $this->assertNull(LockerValidator::parseId('-3'));
        $this->assertNull(LockerValidator::parseId('1 OR 1=1'));
        $this->assertNull(LockerValidator::parseId(null));
        $this->assertNull(LockerValidator::parseId(['1']));
    }
}
