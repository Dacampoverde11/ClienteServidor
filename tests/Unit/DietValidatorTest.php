<?php

use PHPUnit\Framework\TestCase;

final class DietValidatorTest extends TestCase
{
    private function validPlan(array $overrides = []): array
    {
        return array_merge([
            'member_id' => '1',
            'name' => 'Plan definición semana 1',
            'goal' => 'weight_loss',
            'week_start' => '2026-12-14', // lunes
            'daily_calories' => '2000',
            'notes' => '',
        ], $overrides);
    }

    private function validMeal(array $overrides = []): array
    {
        return array_merge([
            'day_of_week' => '1',
            'meal_type' => 'breakfast',
            'description' => 'Avena con frutos rojos',
            'calories' => '450',
        ], $overrides);
    }

    public function testValidPlanHasNoErrors(): void
    {
        $this->assertSame([], DietValidator::validatePlan($this->validPlan()));
    }

    public function testMemberIdMustBePositiveInteger(): void
    {
        foreach (['', '0', '-3', 'abc', '1.5'] as $memberId) {
            $errors = DietValidator::validatePlan($this->validPlan(['member_id' => $memberId]));
            $this->assertArrayHasKey('member_id', $errors, "miembro '$memberId' debería ser inválido");
        }
    }

    public function testNameIsRequiredAndLimited(): void
    {
        $empty = DietValidator::validatePlan($this->validPlan(['name' => '   ']));
        $long = DietValidator::validatePlan($this->validPlan(['name' => str_repeat('x', 101)]));

        $this->assertArrayHasKey('name', $empty);
        $this->assertArrayHasKey('name', $long);
    }

    public function testGoalMustBeAllowedValue(): void
    {
        $errors = DietValidator::validatePlan($this->validPlan(['goal' => 'bulking']));

        $this->assertArrayHasKey('goal', $errors);
    }

    public function testWeekStartMustBeValidDate(): void
    {
        foreach (['', '2026-02-30', '14/12/2026', 'mañana', '1800-01-06'] as $date) {
            $errors = DietValidator::validatePlan($this->validPlan(['week_start' => $date]));
            $this->assertArrayHasKey('week_start', $errors, "fecha '$date' debería ser inválida");
        }
    }

    public function testWeekStartMustBeMonday(): void
    {
        $errors = DietValidator::validatePlan($this->validPlan(['week_start' => '2026-12-16']));

        $this->assertArrayHasKey('week_start', $errors);
        $this->assertStringContainsString('lunes', $errors['week_start']);
        $this->assertStringContainsString('Miércoles', $errors['week_start']);
    }

    public function testDailyCaloriesMustBeIntegerInRange(): void
    {
        foreach (['', '799', '6001', '2000.5', 'x'] as $calories) {
            $errors = DietValidator::validatePlan($this->validPlan(['daily_calories' => $calories]));
            $this->assertArrayHasKey('daily_calories', $errors, "calorías '$calories' deberían ser inválidas");
        }
        $this->assertSame([], DietValidator::validatePlan($this->validPlan(['daily_calories' => '800'])));
        $this->assertSame([], DietValidator::validatePlan($this->validPlan(['daily_calories' => '6000'])));
    }

    public function testNotesAreLimited(): void
    {
        $errors = DietValidator::validatePlan($this->validPlan(['notes' => str_repeat('x', 256)]));

        $this->assertArrayHasKey('notes', $errors);
    }

    public function testNonStringPlanInputIsTreatedAsEmpty(): void
    {
        $errors = DietValidator::validatePlan($this->validPlan(['name' => ['array'], 'member_id' => ['1']]));

        $this->assertArrayHasKey('name', $errors);
        $this->assertArrayHasKey('member_id', $errors);
    }

    public function testValidMealHasNoErrors(): void
    {
        $this->assertSame([], DietValidator::validateMeal($this->validMeal()));
        $this->assertSame([], DietValidator::validateMeal($this->validMeal(['day_of_week' => '7', 'calories' => '0'])));
    }

    public function testDayOfWeekMustBeBetweenOneAndSeven(): void
    {
        foreach (['', '0', '8', '1.5', 'lunes'] as $day) {
            $errors = DietValidator::validateMeal($this->validMeal(['day_of_week' => $day]));
            $this->assertArrayHasKey('day_of_week', $errors, "día '$day' debería ser inválido");
        }
    }

    public function testMealTypeMustBeAllowedValue(): void
    {
        $errors = DietValidator::validateMeal($this->validMeal(['meal_type' => 'brunch']));

        $this->assertArrayHasKey('meal_type', $errors);
    }

    public function testMealDescriptionIsRequiredAndLimited(): void
    {
        $empty = DietValidator::validateMeal($this->validMeal(['description' => '']));
        $long = DietValidator::validateMeal($this->validMeal(['description' => str_repeat('x', 256)]));

        $this->assertArrayHasKey('description', $empty);
        $this->assertArrayHasKey('description', $long);
    }

    public function testMealCaloriesMustBeIntegerInRange(): void
    {
        foreach (['', '-1', '3001', '10.5', 'x'] as $calories) {
            $errors = DietValidator::validateMeal($this->validMeal(['calories' => $calories]));
            $this->assertArrayHasKey('calories', $errors, "calorías '$calories' deberían ser inválidas");
        }
    }

    public function testDaysAndMealTypesConstants(): void
    {
        $this->assertSame(range(1, 7), array_keys(DietValidator::DAYS));
        $this->assertSame('Lunes', DietValidator::DAYS[1]);
        $this->assertSame('breakfast', DietValidator::MEAL_TYPES[0]);
        $this->assertSame('dinner', DietValidator::MEAL_TYPES[4]);
    }
}
