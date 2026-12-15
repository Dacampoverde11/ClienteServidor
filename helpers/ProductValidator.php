<?php

/**
 * Validación de datos de Productos de la tienda del gimnasio (SERVIDOR)
 *
 * Valida el formulario de producto y los movimientos de stock (entrada/salida).
 * Sin estado ni acceso a BD: se prueba de forma unitaria.
 */

require_once __DIR__ . '/InputValidator.php';

final class ProductValidator
{
    public const CATEGORIES = ['supplement', 'drink', 'apparel', 'accessory'];
    public const STATUSES = ['active', 'inactive'];
    public const MOVEMENTS = ['in', 'out'];

    private const SKU_PATTERN = '/^[A-Za-z0-9-]{1,20}$/';
    private const NAME_MAX = 100;
    private const PRICE_MAX = 9999.99;
    private const STOCK_MAX = 100000;
    private const MIN_STOCK_MAX = 10000;
    private const QUANTITY_MIN = 1;
    private const QUANTITY_MAX = 10000;

    /**
     * El stock solo se valida al crear (stock inicial); después cambia
     * únicamente mediante movimientos.
     *
     * @param array<string, mixed> $data Datos del formulario del CLIENTE
     * @return array<string, string> Errores por campo
     */
    public static function validateProduct(array $data, bool $isNew): array
    {
        $errors = InputValidator::collect([], 'sku', self::sku(InputValidator::text($data, 'sku')));
        $errors = InputValidator::collect($errors, 'name', InputValidator::requiredText(
            InputValidator::text($data, 'name'),
            self::NAME_MAX,
            'El nombre'
        ));
        $errors = InputValidator::collect($errors, 'category', InputValidator::oneOf(
            InputValidator::text($data, 'category'),
            self::CATEGORIES,
            'una categoría'
        ));
        $errors = InputValidator::collect($errors, 'price', InputValidator::decimal(
            InputValidator::text($data, 'price'),
            0,
            self::PRICE_MAX,
            'El precio'
        ));
        if ($isNew) {
            $errors = InputValidator::collect($errors, 'stock', InputValidator::integer(
                InputValidator::text($data, 'stock'),
                0,
                self::STOCK_MAX,
                'El stock inicial'
            ));
        }
        $errors = InputValidator::collect($errors, 'min_stock', InputValidator::integer(
            InputValidator::text($data, 'min_stock'),
            0,
            self::MIN_STOCK_MAX,
            'El stock mínimo'
        ));
        return InputValidator::collect($errors, 'status', InputValidator::oneOf(
            InputValidator::text($data, 'status'),
            self::STATUSES,
            'un estado'
        ));
    }

    /**
     * @param array<string, mixed> $data Movimiento enviado por el CLIENTE (type, quantity)
     * @return array<string, string> Errores por campo
     */
    public static function validateMovement(array $data): array
    {
        $errors = InputValidator::collect([], 'type', InputValidator::oneOf(
            InputValidator::text($data, 'type'),
            self::MOVEMENTS,
            'un tipo de movimiento'
        ));
        return InputValidator::collect($errors, 'quantity', InputValidator::integer(
            InputValidator::text($data, 'quantity'),
            self::QUANTITY_MIN,
            self::QUANTITY_MAX,
            'La cantidad'
        ));
    }

    private static function sku(string $value): ?string
    {
        if ($value === '') {
            return 'El SKU es requerido';
        }
        if (preg_match(self::SKU_PATTERN, $value) !== 1) {
            return 'El SKU admite solo letras, números y guiones (máximo 20)';
        }
        return null;
    }
}
