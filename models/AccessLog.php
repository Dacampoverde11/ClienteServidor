<?php

/**
 * Modelo de bitácora de Accesos (Módulo Gestiona Accesos)
 *
 * Capa de acceso a datos en el SERVIDOR: único componente que consulta la
 * tabla access_logs. Aplica las reglas de ingreso (solo miembros activos y
 * sin otro ingreso abierto) y registra también los intentos rechazados como
 * auditoría. Todas las consultas usan prepared statements y las fechas llegan
 * desde PHP ('Y-m-d H:i:s') para que el modelo sea probable sin NOW().
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/AccessValidator.php';

class AccessLog
{
    /** SQLSTATE de UNIQUE violado: PostgreSQL (23505) y SQLite en pruebas (23000) */
    private const UNIQUE_VIOLATIONS = ['23505', '23000'];

    private PDO $db;

    /**
     * @param PDO|null $db Conexión inyectable (pruebas); por defecto la del SERVIDOR
     */
    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance()->getConnection();
    }

    /**
     * Bitácora de un día (rango semiabierto [día, día siguiente)).
     *
     * @param string $date Fecha Y-m-d ya validada
     * @return array<int, array<string, mixed>>
     */
    public function getByDate(string $date): array
    {
        $sql = "SELECT a.*, m.name AS member_name, m.email AS member_email
                FROM access_logs a
                JOIN members m ON m.id = a.member_id
                WHERE a.check_in >= :start AND a.check_in < :end
                ORDER BY a.check_in DESC, a.id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->dayRange($date));
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Personas dentro del gimnasio: ingresos concedidos sin salida.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getInside(): array
    {
        $sql = "SELECT a.id, a.member_id, a.check_in, m.name AS member_name
                FROM access_logs a
                JOIN members m ON m.id = a.member_id
                WHERE a.result = 'granted' AND a.check_out IS NULL
                ORDER BY a.check_in ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param string $date Fecha Y-m-d ya validada
     * @return array{granted: int, denied: int, inside: int}
     */
    public function dailyStats(string $date): array
    {
        $sql = "SELECT result, COUNT(*) AS total FROM access_logs
                WHERE check_in >= :start AND check_in < :end
                GROUP BY result";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->dayRange($date));
        $stats = ['granted' => 0, 'denied' => 0, 'inside' => 0];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $stats[$row['result']] = (int) $row['total'];
        }
        $stats['inside'] = count($this->getInside());
        return $stats;
    }

    /**
     * @return array<int, array<string, mixed>> Miembros (id, name, status) por nombre
     */
    public function getMembers(): array
    {
        $stmt = $this->db->prepare("SELECT id, name, status FROM members ORDER BY name ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Registra un intento de ingreso (concedido o rechazado).
     *
     * @param string $now Fecha y hora 'Y-m-d H:i:s' del SERVIDOR
     * @return array{result: string, reason: ?string}|null null si el miembro no existe
     */
    public function checkIn(int $memberId, string $now): ?array
    {
        $status = $this->memberStatus($memberId);
        if ($status === null) {
            return null;
        }
        if ($status !== 'active') {
            return $this->deny($memberId, $now, $status);
        }
        if ($this->hasOpenAccess($memberId)) {
            return $this->deny($memberId, $now, 'already_inside');
        }
        try {
            $this->insert($memberId, $now, 'granted', null);
        } catch (PDOException $e) {
            // Doble ingreso concurrente: el índice único parcial lo impide
            if (!in_array((string) $e->getCode(), self::UNIQUE_VIOLATIONS, true)) {
                throw $e;
            }
            return $this->deny($memberId, $now, 'already_inside');
        }
        return ['result' => 'granted', 'reason' => null];
    }

    /**
     * Registra la salida de un ingreso concedido que sigue abierto.
     *
     * @param string $now Fecha y hora 'Y-m-d H:i:s' del SERVIDOR
     */
    public function checkOut(int $accessId, string $now): bool
    {
        $sql = "UPDATE access_logs SET check_out = :now
                WHERE id = :id AND result = 'granted' AND check_out IS NULL";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['now' => $now, 'id' => $accessId]);
        return $stmt->rowCount() === 1;
    }

    private function memberStatus(int $memberId): ?string
    {
        $stmt = $this->db->prepare("SELECT status FROM members WHERE id = :id");
        $stmt->execute(['id' => $memberId]);
        $status = $stmt->fetchColumn();
        return $status === false ? null : (string) $status;
    }

    private function hasOpenAccess(int $memberId): bool
    {
        $sql = "SELECT COUNT(*) FROM access_logs
                WHERE member_id = :member_id AND result = 'granted' AND check_out IS NULL";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['member_id' => $memberId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Guarda el rechazo en la bitácora (auditoría) con el motivo en español.
     *
     * @return array{result: string, reason: ?string}
     */
    private function deny(int $memberId, string $now, string $reasonCode): array
    {
        $reason = AccessValidator::DENIAL_REASONS[$reasonCode] ?? 'Acceso denegado';
        $this->insert($memberId, $now, 'denied', $reason);
        return ['result' => 'denied', 'reason' => $reasonCode];
    }

    private function insert(int $memberId, string $now, string $result, ?string $reason): void
    {
        $sql = "INSERT INTO access_logs (member_id, check_in, result, denial_reason)
                VALUES (:member_id, :check_in, :result, :denial_reason)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'member_id' => $memberId,
            'check_in' => $now,
            'result' => $result,
            'denial_reason' => $reason,
        ]);
    }

    /**
     * @return array{start: string, end: string}
     */
    private function dayRange(string $date): array
    {
        $start = new DateTimeImmutable($date);
        return [
            'start' => $start->format('Y-m-d 00:00:00'),
            'end' => $start->modify('+1 day')->format('Y-m-d 00:00:00'),
        ];
    }
}
