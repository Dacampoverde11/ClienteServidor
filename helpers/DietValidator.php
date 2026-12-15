<?php

/**
 * Validación de Dietas Semanales y sus comidas (SERVIDOR)
 *
 * Sin estado ni acceso a BD: se prueba de forma unitaria. Las reglas
 * replican los CHECK de diet_plans y diet_meals en database/schema.sql.
 */

require_once __DIR__ . '/InputValidator.php';

final class DietValidator
{
    public const GOALS = ['weight_loss', 'maintenance', 'muscle_gain'];

    /** Orden en que se muestran las comidas del día (filas de la grilla). */
    public const MEAL_TYPES = ['breakfast', 'morning_snack', 'lunch', 'afternoon_snack', 'dinner'];

    /** Días ISO-8601: 1 = Lunes … 7 = Domingo. */
    public const DAYS = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    private const NAME_MAX = 100;
    private const NOTES_MAX = 255;
    private const DESCRIPTION_MAX = 255;
    private const DAILY_CALORIES_MIN = 800;
    private const DAILY_CALORIES_MAX = 6000;
    private const MEAL_CALORIES_MAX = 3000;
    private const MONDAY = '1'; // format('N') de DateTimeImmutable

    /**
     * @param array<string, mixed> $data Datos del plan enviados por el CLIENTE
     * @return array<string, string> Errores por campo
     */
    public static function validatePlan(array $data): array
    {
        $errors = [];
        if (InputValidator::parseId($data['member_id'] ?? null) === null) {
            $errors['member_id'] = 'Seleccione un miembro válido';
        }
        $errors = InputValidator::collect($errors, 'name', InputValidator::requiredText(
            InputValidator::text($data, 'name'),
            self::NAME_MAX,
            'El nombre'
        ));
        $errors = InputValidator::collect($errors, 'goal', InputValidator::oneOf(
            InputValidator::text($data, 'goal'),
            self::GOALS,
            'un objetivo'
        ));
        $errors = InputValidator::collect($errors, 'week_start', self::weekStart(
            InputValidator::text($data, 'week_start')
        ));
        $errors = InputValidator::collect($errors, 'daily_calories', InputValidator::integer(
            InputValidator::text($data, 'daily_calories'),
            self::DAILY_CALORIES_MIN,
            self::DAILY_CALORIES_MAX,
            'La meta de calorías diarias'
        ));
        return InputValidator::collect($errors, 'notes', InputValidator::optionalText(
            InputValidator::text($data, 'notes'),
            self::NOTES_MAX,
            'Las notas'
        ));
    }

    /**
     * @param array<string, mixed> $data Datos de la comida enviados por el CLIENTE
     * @return array<string, string> Errores por campo
     */
    public static function validateMeal(array $data): array
    {
        $errors = [];
        $errors = InputValidator::collect($errors, 'day_of_week', InputValidator::integer(
            InputValidator::text($data, 'day_of_week'),
            1,
            count(self::DAYS),
            'El día'
        ));
        $errors = InputValidator::collect($errors, 'meal_type', InputValidator::oneOf(
            InputValidator::text($data, 'meal_type'),
            self::MEAL_TYPES,
            'un tipo de comida'
        ));
        $errors = InputValidator::collect($errors, 'description', InputValidator::requiredText(
            InputValidator::text($data, 'description'),
            self::DESCRIPTION_MAX,
            'La descripción'
        ));
        return InputValidator::collect($errors, 'calories', InputValidator::integer(
            InputValidator::text($data, 'calories'),
            0,
            self::MEAL_CALORIES_MAX,
            'Las calorías'
        ));
    }

    /**
     * La semana del plan debe iniciar en lunes (CHECK ISODOW = 1 en la BD).
     */
    private static function weekStart(string $value): ?string
    {
        if ($value === '') {
            return 'La fecha de inicio de semana es requerida';
        }
        $date = InputValidator::parseDate($value);
        if ($date === null) {
            return 'La fecha de inicio de semana no es válida (formato AAAA-MM-DD)';
        }
        if ($date->format('N') !== self::MONDAY) {
            return 'La semana debe iniciar un lunes (' . $value . ' es '
                . self::DAYS[(int) $date->format('N')] . ')';
        }
        return null;
    }
}
