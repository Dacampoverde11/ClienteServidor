<?php

/**
 * Modelo de Producto de la tienda del gimnasio (Módulo Productos)
 *
 * Capa de acceso a datos en el SERVIDOR: único componente que consulta la
 * tabla products. Todas las consultas usan prepared statements. El stock solo
 * se fija al crear; después cambia de forma atómica con adjustStock().
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/InputValidator.php';

class Product
{
    private PDO $db;

    /**
     * @param PDO|null $db Conexión inyectable (pruebas); por defecto la del SERVIDOR
     */
    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance()->getConnection();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $stmt = $this->db->prepare("SELECT * FROM products ORDER BY name ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $stmt = $this->db->prepare("SELECT * FROM products WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<string, mixed> $data Datos ya validados (incluye stock inicial)
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO products (sku, name, category, price, stock, min_stock, status)
                VALUES (:sku, :name, :category, :price, :stock, :min_stock, :status)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->params($data) + ['stock' => (int) InputValidator::text($data, 'stock')]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza los datos del producto sin tocar el stock.
     *
     * @param array<string, mixed> $data Datos ya validados
     */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE products
                SET sku = :sku, name = :name, category = :category, price = :price,
                    min_stock = :min_stock, status = :status
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id] + $this->params($data));
        return $stmt->rowCount() === 1;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM products WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() === 1;
    }

    public function skuExists(string $sku, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM products WHERE UPPER(sku) = UPPER(:sku)";
        $params = ['sku' => $sku];
        if ($excludeId !== null) {
            $sql .= " AND id <> :exclude_id";
            $params['exclude_id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Movimiento de stock atómico: la condición en el mismo UPDATE impide que
     * el stock quede negativo aun con peticiones concurrentes.
     *
     * @param int $delta Positivo para entradas, negativo para salidas
     * @return bool false si el producto no existe o el stock es insuficiente
     */
    public function adjustStock(int $id, int $delta): bool
    {
        $sql = "UPDATE products SET stock = stock + :delta
                WHERE id = :id AND stock + :delta_check >= 0";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id, 'delta' => $delta, 'delta_check' => $delta]);
        return $stmt->rowCount() === 1;
    }

    /**
     * @return array{total: int, low_stock: int, inventory_value: float}
     */
    public function stats(): array
    {
        $sql = "SELECT COUNT(*) AS total,
                       COALESCE(SUM(CASE WHEN status = 'active' AND stock <= min_stock THEN 1 ELSE 0 END), 0)
                           AS low_stock,
                       COALESCE(SUM(price * stock), 0) AS inventory_value
                FROM products";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return [
            'total' => (int) ($row['total'] ?? 0),
            'low_stock' => (int) ($row['low_stock'] ?? 0),
            'inventory_value' => round((float) ($row['inventory_value'] ?? 0), 2),
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function params(array $data): array
    {
        return [
            'sku' => strtoupper(InputValidator::text($data, 'sku')),
            'name' => InputValidator::text($data, 'name'),
            'category' => InputValidator::text($data, 'category'),
            'price' => InputValidator::text($data, 'price'),
            'min_stock' => (int) InputValidator::text($data, 'min_stock'),
            'status' => InputValidator::text($data, 'status'),
        ];
    }
}
