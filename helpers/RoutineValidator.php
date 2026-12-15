<?php

/**
 * Validación de Rutinas de Ejercicios y sus ejercicios (SERVIDOR)
 *
 * Sin estado ni acceso a BD: se prueba de forma unitaria. La verificación de
 * que el miembro asignado exista y esté activo la hace el controlador con el
 * modelo, porque requiere consultar la BD.
 */

require_once __DIR__ . '/InputValidator.php';

final class RoutineValidator
{
    public const GOALS = ['strength', 'hypertrophy', 'endurance', 'weight_loss', 'flexibility'];
    public const LEVELS = ['beginner', 'intermediate', 'advanced'];
    /** Días de la semana ISO-8601 (1 = Lunes) */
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
    private const DESCRIPTION_MAX = 255;
    private const EXERCISE_NAME_MAX = 100;
    private const NOTES_MAX = 255;
    private const SETS_MIN = 1;
    private const SETS_MAX = 20;
    private const REPS_MIN = 1;
    private const REPS_MAX = 100;
    private const REST_MIN = 0;
    private const REST_MAX = 600; // segundos

    /**
     * @param array<string, mixed> $data Datos del formulario de rutina del CLIENTE
     * @return array<string, string> Errores por campo
     */
    public static function validateRoutine(array $data): array
    {
        $errors = [];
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
        $errors = InputValidator::collect($errors, 'level', InputValidator::oneOf(
            InputValidator::text($data, 'level'),
            self::LEVELS,
            'un nivel'
        ));
        $errors = InputValidator::collect($errors, 'member_id', self::optionalMember(
            InputValidator::text($data, 'member_id')
        ));
        return InputValidator::collect($errors, 'description', InputValidator::optionalText(
            InputValidator::text($data, 'description'),
            self::DESCRIPTION_MAX,
            'La descripción'
        ));
    }

    /**
     * @param array<string, mixed> $data Datos del formulario de ejercicio del CLIENTE
     * @return array<string, string> Errores por campo
     */
    public static function validateExercise(array $data): array
    {
        $errors = [];
        $errors = InputValidator::collect($errors, 'day_of_week', InputValidator::integer(
            InputValidator::text($data, 'day_of_week'),
            1,
            count(self::DAYS),
            'El día'
        ));
        $errors = InputValidator::collect($errors, 'exercise_name', InputValidator::requiredText(
            InputValidator::text($data, 'exercise_name'),
            self::EXERCISE_NAME_MAX,
            'El ejercicio'
        ));
        $errors = InputValidator::collect($errors, 'sets', InputValidator::integer(
            InputValidator::text($data, 'sets'),
            self::SETS_MIN,
            self::SETS_MAX,
            'Las series'
        ));
        $errors = InputValidator::collect($errors, 'reps', InputValidator::integer(
            InputValidator::text($data, 'reps'),
            self::REPS_MIN,
            self::REPS_MAX,
            'Las repeticiones'
        ));
        $errors = InputValidator::collect($errors, 'rest_seconds', InputValidator::integer(
            InputValidator::text($data, 'rest_seconds'),
            self::REST_MIN,
            self::REST_MAX,
            'El descanso'
        ));
        return InputValidator::collect($errors, 'notes', InputValidator::optionalText(
            InputValidator::text($data, 'notes'),
            self::NOTES_MAX,
            'Las notas'
        ));
    }

    /**
     * Miembro opcional: '' significa rutina general; si viene, debe ser un ID válido.
     */
    private static function optionalMember(string $value): ?string
    {
        if ($value === '' || InputValidator::parseId($value) !== null) {
            return null;
        }
        return 'Seleccione un miembro válido';
    }
}
