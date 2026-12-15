<?php

/**
 * Validación de datos de Servicios del gimnasio (SERVIDOR)
 *
 * Sin estado ni acceso a BD: se prueba de forma unitaria.
 */

require_once __DIR__ . '/InputValidator.php';

final class ServiceValidator
{
    public const STATUSES = ['active', 'inactive'];

    private const NAME_MAX = 100;
    private const DESCRIPTION_MAX = 255;
    private const PRICE_MAX = 9999.99;
    private const DURATION_MIN = 1;
    private const DURATION_MAX = 600; // minutos

    /**
     * @param array<string, mixed> $data Datos del formulario del CLIENTE
     * @return array<string, string> Errores por campo
     */
    public static function validate(array $data): array
    {
        $errors = [];
        $errors = InputValidator::collect($errors, 'name', InputValidator::requiredText(
            InputValidator::text($data, 'name'),
            self::NAME_MAX,
            'El nombre'
        ));
        $errors = InputValidator::collect($errors, 'description', InputValidator::optionalText(
            InputValidator::text($data, 'description'),
            self::DESCRIPTION_MAX,
            'La descripción'
        ));
        $errors = InputValidator::collect($errors, 'price', InputValidator::decimal(
            InputValidator::text($data, 'price'),
            0,
            self::PRICE_MAX,
            'El precio'
        ));
        $errors = InputValidator::collect($errors, 'duration_minutes', InputValidator::integer(
            InputValidator::text($data, 'duration_minutes'),
            self::DURATION_MIN,
            self::DURATION_MAX,
            'La duración'
        ));
        return InputValidator::collect($errors, 'status', InputValidator::oneOf(
            InputValidator::text($data, 'status'),
            self::STATUSES,
            'un estado'
        ));
    }
}
