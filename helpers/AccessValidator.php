<?php

/**
 * Validación de datos del control de Accesos (SERVIDOR)
 *
 * Sin estado ni acceso a BD: se prueba de forma unitaria. Define además los
 * motivos de rechazo que el SERVIDOR registra en la bitácora de accesos.
 */

require_once __DIR__ . '/InputValidator.php';

final class AccessValidator
{
    public const RESULTS = ['granted', 'denied'];

    /** Código del motivo => texto en español guardado en access_logs.denial_reason */
    public const DENIAL_REASONS = [
        'inactive' => 'Miembro inactivo',
        'suspended' => 'Miembro suspendido',
        'already_inside' => 'Ya registra un ingreso sin salida',
    ];

    /**
     * @param array<string, mixed> $data Datos del formulario del CLIENTE
     * @return array<string, string> Errores por campo
     */
    public static function validateCheckIn(array $data): array
    {
        $memberId = InputValidator::parseId(InputValidator::text($data, 'member_id'));
        $error = $memberId === null ? 'Seleccione un miembro válido' : null;
        return InputValidator::collect([], 'member_id', $error);
    }

    /**
     * Fecha del filtro del CLIENTE: se usa solo si es Y-m-d válida.
     */
    public static function normalizeDate(string $raw, string $default): string
    {
        return InputValidator::parseDate($raw) !== null ? $raw : $default;
    }
}
