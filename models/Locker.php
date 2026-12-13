<?php

/**
 * Modelo de Casillero (Locker)
 *
 * Capa de acceso a datos de los casilleros. Se ejecuta en el SERVIDOR y es el
 * único componente que habla con la base de datos para este módulo.
 * Todas las consultas usan prepared statements (prevención de SQL Injection).
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/LockerValidator.php';

class Locker
{
    private const SELECT_WITH_MEMBER = "SELECT l.*, m.name AS member_name, m.email AS member_email
        FROM lockers l LEFT JOIN members m ON m.id = l.member_id";

    private PDO $db;

    /**
     * @param PDO|null $db Conexión inyectable (pruebas); por defecto la del SERVIDOR
     */
    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance()->getConnection();
    }

    /**
     * @return array<int, array<string, mixed>> Casilleros con el miembro asignado
     */
    public function getAll(): array
    {
        $stmt = $this->db->prepare(self::SELECT_WITH_MEMBER . " ORDER BY l.code ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $stmt = $this->db->prepare(self::SELECT_WITH_MEMBER . " WHERE l.id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<string, mixed> $data Datos ya validados
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO lockers (code, location, size, monthly_price, status, notes)
                VALUES (:code, :location, :size, :monthly_price, :status, :notes)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->lockerParams($data));
        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza datos descriptivos. Un casillero ocupado conserva su estado:
     * solo se libera mediante release().
     *
     * @param array<string, mixed> $data Datos ya validados
     */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE lockers
                SET code = :code, location = :location, size = :size,
                    monthly_price = :monthly_price, notes = :notes,
                    status = CASE WHEN status = 'occupied' THEN status ELSE :status END
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id] + $this->lockerParams($data));
        return $stmt->rowCount() === 1;
    }

    /**
     * Elimina un casillero que no esté ocupado.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM lockers WHERE id = :id AND status <> 'occupied'");
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() === 1;
    }

    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM lockers WHERE UPPER(code) = UPPER(:code)";
        $params = ['code' => $code];
        if ($excludeId !== null) {
            $sql .= " AND id <> :exclude_id";
            $params['exclude_id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Asigna el casillero a un miembro. La condición status = 'available'
     * dentro del UPDATE evita que dos peticiones concurrentes lo ocupen.
     *
     * @param array<string, mixed> $data member_id, assigned_date, expiration_date
     */
    public function assign(int $id, array $data): bool
    {
        $sql = "UPDATE lockers
                SET member_id = :member_id, assigned_date = :assigned_date,
                    expiration_date = :expiration_date, status = 'occupied'
                WHERE id = :id AND status = 'available'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id' => $id,
            'member_id' => (int) $data['member_id'],
            'assigned_date' => $data['assigned_date'],
            'expiration_date' => $data['expiration_date'],
        ]);
        return $stmt->rowCount() === 1;
    }

    public function release(int $id): bool
    {
        $sql = "UPDATE lockers
                SET member_id = NULL, assigned_date = NULL, expiration_date = NULL,
                    status = 'available'
                WHERE id = :id AND status = 'occupied'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() === 1;
    }

    public function memberHasLocker(int $memberId): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM lockers WHERE member_id = :member_id");
        $stmt->execute(['member_id' => $memberId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Miembros activos que todavía no tienen casillero.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMembersWithoutLocker(): array
    {
        $sql = "SELECT m.id, m.name, m.email FROM members m
                WHERE m.status = 'active'
                  AND NOT EXISTS (SELECT 1 FROM lockers l WHERE l.member_id = m.id)
                ORDER BY m.name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function isEligibleMember(int $memberId): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM members WHERE id = :id AND status = 'active'");
        $stmt->execute(['id' => $memberId]);
        return (int) $stmt->fetchColumn() > 0 && !$this->memberHasLocker($memberId);
    }

    /**
     * @return array<string, int> Conteo por estado (available, occupied, maintenance)
     */
    public function countByStatus(): array
    {
        $stmt = $this->db->prepare("SELECT status, COUNT(*) AS total FROM lockers GROUP BY status");
        $stmt->execute();
        $counts = array_fill_keys(LockerValidator::STATUSES, 0);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function lockerParams(array $data): array
    {
        $notes = LockerValidator::text($data, 'notes');
        $status = LockerValidator::text($data, 'status');
        return [
            'code' => strtoupper(LockerValidator::text($data, 'code')),
            'location' => LockerValidator::text($data, 'location'),
            'size' => LockerValidator::text($data, 'size'),
            'monthly_price' => LockerValidator::text($data, 'monthly_price'),
            'status' => $status === '' ? 'available' : $status,
            'notes' => $notes === '' ? null : $notes,
        ];
    }
}
