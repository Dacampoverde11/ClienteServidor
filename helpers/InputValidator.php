<?php

/**
 * Validación genérica de entradas del CLIENTE (SERVIDOR)
 *
 * Reglas reutilizables por los validadores de cada módulo. Clase sin estado
 * ni acceso a BD: el SERVIDOR nunca confía en lo que envía el navegador.
 */
final class InputValidator
{
    public const DATE_FORMAT = 'Y-m-d';
    private const YEAR_MIN = 1900; // rango seguro para el tipo DATE de PostgreSQL
    private const YEAR_MAX = 9999;

    /**
     * Devuelve el campo como string recortado ('' si falta o no es string).
     *
     * @param array<string, mixed> $data
     */
    public static function text(array $data, string $key): string
    {
        $value = $data[$key] ?? '';
        return is_string($value) ? trim($value) : '';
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

    public static function parseDate(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!' . self::DATE_FORMAT, $value);
        if ($date === false || $date->format(self::DATE_FORMAT) !== $value) {
            return null;
        }
        $year = (int) $date->format('Y');
        return ($year < self::YEAR_MIN || $year > self::YEAR_MAX) ? null : $date;
    }

    /**
     * Texto requerido con longitud máxima.
     */
    public static function requiredText(string $value, int $max, string $label): ?string
    {
        if ($value === '') {
            return $label . ' es requerido';
        }
        return self::optionalText($value, $max, $label);
    }

    public static function optionalText(string $value, int $max, string $label): ?string
    {
        if (mb_strlen($value) > $max) {
            return $label . ' admite máximo ' . $max . ' caracteres';
        }
        return null;
    }

    /**
     * Número decimal requerido dentro de [min, max] (precios, montos).
     */
    public static function decimal(string $value, float $min, float $max, string $label): ?string
    {
        if ($value === '') {
            return $label . ' es requerido';
        }
        if (!is_numeric($value)) {
            return $label . ' debe ser un número';
        }
        $amount = (float) $value;
        if ($amount < $min || $amount > $max) {
            return $label . ' debe estar entre ' . $min . ' y ' . $max;
        }
        return null;
    }

    /**
     * Entero requerido dentro de [min, max].
     */
    public static function integer(string $value, int $min, int $max, string $label): ?string
    {
        if ($value === '') {
            return $label . ' es requerido';
        }
        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        if ($number === false) {
            return $label . ' debe ser un entero entre ' . $min . ' y ' . $max;
        }
        return null;
    }

    /**
     * Valor que debe pertenecer a una lista blanca.
     *
     * @param array<int, string> $allowed
     */
    public static function oneOf(string $value, array $allowed, string $label): ?string
    {
        return in_array($value, $allowed, true) ? null : 'Seleccione ' . $label . ' válido';
    }

    /**
     * Agrega el error al arreglo solo si existe (evita if repetidos en los validadores).
     *
     * @param array<string, string> $errors
     * @return array<string, string>
     */
    public static function collect(array $errors, string $field, ?string $error): array
    {
        if ($error !== null) {
            $errors[$field] = $error;
        }
        return $errors;
    }
}
