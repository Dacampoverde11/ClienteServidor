<?php

/**
 * Modelo de Servicio del gimnasio (Módulo Servicios)
 *
 * Capa de acceso a datos en el SERVIDOR: único componente que consulta la
 * tabla services. Todas las consultas usan prepared statements.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/InputValidator.php';
require_once __DIR__ . '/../helpers/ServiceValidator.php';

class Service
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
        $stmt = $this->db->prepare("SELECT * FROM services ORDER BY name ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $stmt = $this->db->prepare("SELECT * FROM services WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<string, mixed> $data Datos ya validados
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO services (name, description, price, duration_minutes, status)
                VALUES (:name, :description, :price, :duration_minutes, :status)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->params($data));
        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data Datos ya validados
     */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE services
                SET name = :name, description = :description, price = :price,
                    duration_minutes = :duration_minutes, status = :status
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id] + $this->params($data));
        return $stmt->rowCount() === 1;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM services WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() === 1;
    }

    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM services WHERE LOWER(name) = LOWER(:name)";
        $params = ['name' => $name];
        if ($excludeId !== null) {
            $sql .= " AND id <> :exclude_id";
            $params['exclude_id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * @return array<string, int> Conteo por estado (active, inactive)
     */
    public function countByStatus(): array
    {
        $stmt = $this->db->prepare("SELECT status, COUNT(*) AS total FROM services GROUP BY status");
        $stmt->execute();
        $counts = array_fill_keys(ServiceValidator::STATUSES, 0);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function params(array $data): array
    {
        $description = InputValidator::text($data, 'description');
        return [
            'name' => InputValidator::text($data, 'name'),
            'description' => $description === '' ? null : $description,
            'price' => InputValidator::text($data, 'price'),
            'duration_minutes' => (int) InputValidator::text($data, 'duration_minutes'),
            'status' => InputValidator::text($data, 'status'),
        ];
    }
}
