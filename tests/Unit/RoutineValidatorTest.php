<?php

use PHPUnit\Framework\TestCase;

final class RoutineValidatorTest extends TestCase
{
    private function validRoutine(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Fuerza principiante',
            'goal' => 'strength',
            'level' => 'beginner',
            'member_id' => '',
            'description' => '',
        ], $overrides);
    }

    private function validExercise(array $overrides = []): array
    {
        return array_merge([
            'day_of_week' => '1',
            'exercise_name' => 'Sentadilla',
            'sets' => '4',
            'reps' => '10',
            'rest_seconds' => '90',
            'notes' => '',
        ], $overrides);
    }

    public function testValidRoutineHasNoErrors(): void
    {
        $this->assertSame([], RoutineValidator::validateRoutine($this->validRoutine()));
        $this->assertSame([], RoutineValidator::validateRoutine($this->validRoutine(['member_id' => '5'])));
    }

    public function testRoutineNameIsRequiredAndLimited(): void
    {
        $empty = RoutineValidator::validateRoutine($this->validRoutine(['name' => '   ']));
        $long = RoutineValidator::validateRoutine($this->validRoutine(['name' => str_repeat('x', 101)]));

        $this->assertArrayHasKey('name', $empty);
        $this->assertArrayHasKey('name', $long);
    }

    public function testGoalAndLevelMustBeAllowedValues(): void
    {
        $errors = RoutineValidator::validateRoutine($this->validRoutine(['goal' => 'cardio', 'level' => 'expert']));

        $this->assertArrayHasKey('goal', $errors);
        $this->assertArrayHasKey('level', $errors);
    }

    public function testAllGoalsAndLevelsAreAccepted(): void
    {
        foreach (RoutineValidator::GOALS as $goal) {
            foreach (RoutineValidator::LEVELS as $level) {
                $errors = RoutineValidator::validateRoutine($this->validRoutine(['goal' => $goal, 'level' => $level]));
                $this->assertSame([], $errors, "objetivo '$goal' y nivel '$level' deberían ser válidos");
            }
        }
    }

    public function testMemberIdMustBePositiveIntegerWhenGiven(): void
    {
        foreach (['0', '-1', 'abc', '1.5'] as $memberId) {
            $errors = RoutineValidator::validateRoutine($this->validRoutine(['member_id' => $memberId]));
            $this->assertArrayHasKey('member_id', $errors, "miembro '$memberId' debería ser inválido");
        }
    }

    public function testRoutineDescriptionIsLimited(): void
    {
        $errors = RoutineValidator::validateRoutine($this->validRoutine(['description' => str_repeat('x', 256)]));

        $this->assertArrayHasKey('description', $errors);
    }

    public function testValidExerciseHasNoErrors(): void
    {
        $this->assertSame([], RoutineValidator::validateExercise($this->validExercise()));
        $this->assertSame([], RoutineValidator::validateExercise($this->validExercise(['rest_seconds' => '0'])));
    }

    public function testDayOfWeekMustBeBetweenOneAndSeven(): void
    {
        foreach (['', '0', '8', 'lunes', '1.5'] as $day) {
            $errors = RoutineValidator::validateExercise($this->validExercise(['day_of_week' => $day]));
            $this->assertArrayHasKey('day_of_week', $errors, "día '$day' debería ser inválido");
        }
        $this->assertSame([], RoutineValidator::validateExercise($this->validExercise(['day_of_week' => '7'])));
    }

    public function testExerciseNameIsRequiredAndLimited(): void
    {
        $empty = RoutineValidator::validateExercise($this->validExercise(['exercise_name' => '']));
        $long = RoutineValidator::validateExercise($this->validExercise(['exercise_name' => str_repeat('x', 101)]));

        $this->assertArrayHasKey('exercise_name', $empty);
        $this->assertArrayHasKey('exercise_name', $long);
    }

    public function testSetsRepsAndRestMustBeInRange(): void
    {
        $cases = [
            'sets' => ['', '0', '21', 'x'],
            'reps' => ['', '0', '101', '2.5'],
            'rest_seconds' => ['', '-1', '601', 'x'],
        ];
        foreach ($cases as $field => $values) {
            foreach ($values as $value) {
                $errors = RoutineValidator::validateExercise($this->validExercise([$field => $value]));
                $this->assertArrayHasKey($field, $errors, "$field '$value' debería ser inválido");
            }
        }
    }

    public function testExerciseNotesAreLimited(): void
    {
        $errors = RoutineValidator::validateExercise($this->validExercise(['notes' => str_repeat('x', 256)]));

        $this->assertArrayHasKey('notes', $errors);
    }

    public function testDaysStartOnMondayIso(): void
    {
        $this->assertSame('Lunes', RoutineValidator::DAYS[1]);
        $this->assertSame('Domingo', RoutineValidator::DAYS[7]);
        $this->assertCount(7, RoutineValidator::DAYS);
    }

    public function testNonStringInputIsTreatedAsEmpty(): void
    {
        $routineErrors = RoutineValidator::validateRoutine($this->validRoutine(['name' => ['array']]));
        $exerciseErrors = RoutineValidator::validateExercise($this->validExercise(['sets' => ['array']]));

        $this->assertArrayHasKey('name', $routineErrors);
        $this->assertArrayHasKey('sets', $exerciseErrors);
    }
}
