<?php

/**
 * Validación de datos de Casilleros (SERVIDOR)
 *
 * El SERVIDOR nunca confía en los datos del CLIENTE: toda entrada del
 * formulario se valida aquí antes de llegar al MODELO. Clase sin estado ni
 * acceso a BD, por eso se puede probar de forma unitaria.
 */
final class LockerValidator
{
    public const SIZES = ['small', 'medium', 'large'];
    public const EDITABLE_STATUSES = ['available', 'maintenance'];
    public const STATUSES = ['available', 'occupied', 'maintenance'];

    private const CODE_PATTERN = '/^[A-Za-z0-9-]{1,10}$/';
    private const LOCATION_MAX = 100;
    private const NOTES_MAX = 255;
    private const PRICE_MAX = 9999.99;
    private const DATE_FORMAT = 'Y-m-d';
    private const YEAR_MIN = 1900; // rango seguro para el tipo DATE de PostgreSQL
    private const YEAR_MAX = 9999;

    /**
     * @param array<string, mixed> $data Datos del formulario del CLIENTE
     * @return array<string, string> Errores por campo
     */
    public static function validateLocker(array $data): array
    {
        $errors = [];
        $code = self::text($data, 'code');
        $location = self::text($data, 'location');
        $notes = self::text($data, 'notes');

        if ($code === '') {
            $errors['code'] = 'El código es requerido';
        } elseif (!preg_match(self::CODE_PATTERN, $code)) {
            $errors['code'] = 'Use máximo 10 caracteres: letras, números o guion (ej. A-01)';
        }

        if ($location === '') {
            $errors['location'] = 'La ubicación es requerida';
        } elseif (mb_strlen($location) > self::LOCATION_MAX) {
            $errors['location'] = 'La ubicación admite máximo 100 caracteres';
        }

        if (!in_array(self::text($data, 'size'), self::SIZES, true)) {
            $errors['size'] = 'Seleccione un tamaño válido';
        }

        $priceError = self::priceError(self::text($data, 'monthly_price'));
        if ($priceError !== null) {
            $errors['monthly_price'] = $priceError;
        }

        $status = self::text($data, 'status');
        if ($status !== '' && !in_array($status, self::EDITABLE_STATUSES, true)) {
            $errors['status'] = 'Estado no permitido (use Asignar para ocupar un casillero)';
        }

        if (mb_strlen($notes) > self::NOTES_MAX) {
            $errors['notes'] = 'Las notas admiten máximo 255 caracteres';
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $data Datos de asignación del CLIENTE
     * @return array<string, string> Errores por campo
     */
    public static function validateAssignment(array $data): array
    {
        $errors = [];

        if (self::parseId($data['member_id'] ?? null) === null) {
            $errors['member_id'] = 'Seleccione un miembro válido';
        }

        $assigned = self::parseDate(self::text($data, 'assigned_date'));
        $expires = self::parseDate(self::text($data, 'expiration_date'));

        if ($assigned === null) {
            $errors['assigned_date'] = 'La fecha de asignación no es válida';
        }
        if ($expires === null) {
            $errors['expiration_date'] = 'La fecha de vencimiento no es válida';
        } elseif ($assigned !== null && $expires <= $assigned) {
            $errors['expiration_date'] = 'El vencimiento debe ser posterior a la asignación';
        }

        return $errors;
    }

    /**
     * Convierte un ID recibido del CLIENTE en entero positivo o null.
     *
     * @param mixed $value
     */
    public static function parseId($value): ?int
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : $id;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function text(array $data, string $key): string
    {
        $value = $data[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    private static function priceError(string $price): ?string
    {
        if ($price === '') {
            return 'El precio mensual es requerido';
        }
        if (!is_numeric($price)) {
            return 'El precio debe ser un número';
        }
        $amount = (float) $price;
        if ($amount < 0 || $amount > self::PRICE_MAX) {
            return 'El precio debe estar entre 0 y 9999.99';
        }
        return null;
    }

    private static function parseDate(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!' . self::DATE_FORMAT, $value);
        if ($date === false || $date->format(self::DATE_FORMAT) !== $value) {
            return null;
        }
        $year = (int) $date->format('Y');
        return ($year < self::YEAR_MIN || $year > self::YEAR_MAX) ? null : $date;
    }
}
