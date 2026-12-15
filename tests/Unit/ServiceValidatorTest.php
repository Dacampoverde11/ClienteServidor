<?php

use PHPUnit\Framework\TestCase;

final class ServiceValidatorTest extends TestCase
{
    private function validService(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Entrenamiento personal',
            'description' => '',
            'price' => '25.00',
            'duration_minutes' => '60',
            'status' => 'active',
        ], $overrides);
    }

    public function testValidServiceHasNoErrors(): void
    {
        $this->assertSame([], ServiceValidator::validate($this->validService()));
    }

    public function testNameIsRequiredAndLimited(): void
    {
        $empty = ServiceValidator::validate($this->validService(['name' => '   ']));
        $long = ServiceValidator::validate($this->validService(['name' => str_repeat('x', 101)]));

        $this->assertArrayHasKey('name', $empty);
        $this->assertArrayHasKey('name', $long);
    }

    public function testDescriptionIsLimited(): void
    {
        $errors = ServiceValidator::validate($this->validService(['description' => str_repeat('x', 256)]));

        $this->assertArrayHasKey('description', $errors);
    }

    public function testPriceMustBeNumericAndInRange(): void
    {
        foreach (['', 'abc', '-1', '10000'] as $price) {
            $errors = ServiceValidator::validate($this->validService(['price' => $price]));
            $this->assertArrayHasKey('price', $errors, "precio '$price' debería ser inválido");
        }
    }

    public function testDurationMustBeIntegerInRange(): void
    {
        foreach (['', '0', '601', '1.5', 'x'] as $duration) {
            $errors = ServiceValidator::validate($this->validService(['duration_minutes' => $duration]));
            $this->assertArrayHasKey('duration_minutes', $errors, "duración '$duration' debería ser inválida");
        }
    }

    public function testStatusMustBeAllowedValue(): void
    {
        $errors = ServiceValidator::validate($this->validService(['status' => 'deleted']));

        $this->assertArrayHasKey('status', $errors);
    }

    public function testNonStringInputIsTreatedAsEmpty(): void
    {
        $errors = ServiceValidator::validate($this->validService(['name' => ['array']]));

        $this->assertArrayHasKey('name', $errors);
    }
}
