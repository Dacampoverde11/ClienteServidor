<?php

/**
 * Modelo de Rutina de Ejercicios (Módulo Gestionar Rutinas)
 *
 * Capa de acceso a datos en el SERVIDOR: único componente que consulta las
 * tablas routines y routine_exercises. Todas las consultas usan prepared
 * statements con parámetros nombrados.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/InputValidator.php';

class Routine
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
     * Rutinas con el nombre del miembro asignado y la cantidad de ejercicios.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $sql = "SELECT r.id, r.name, r.goal, r.level, r.member_id, r.description, r.created_at,
                       m.name AS member_name,
                       (SELECT COUNT(*) FROM routine_exercises e WHERE e.routine_id = r.id) AS exercise_count
                FROM routines r
                LEFT JOIN members m ON m.id = r.member_id
                ORDER BY r.name ASC, r.id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $sql = "SELECT r.id, r.name, r.goal, r.level, r.member_id, r.description, r.created_at,
                       m.name AS member_name
                FROM routines r
                LEFT JOIN members m ON m.id = r.member_id
                WHERE r.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<string, mixed> $data Datos ya validados
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO routines (name, goal, level, member_id, description)
                VALUES (:name, :goal, :level, :member_id, :description)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->routineParams($data));
        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data Datos ya validados
     */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE routines
                SET name = :name, goal = :goal, level = :level,
                    member_id = :member_id, description = :description
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id] + $this->routineParams($data));
        return $stmt->rowCount() === 1;
    }

    /**
     * Elimina la rutina; sus ejercicios se borran por ON DELETE CASCADE.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM routines WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() === 1;
    }

    /**
     * @return array<int, array<string, mixed>> Ejercicios ordenados por día y orden de alta
     */
    public function getExercises(int $routineId): array
    {
        $sql = "SELECT id, routine_id, day_of_week, exercise_name, sets, reps, rest_seconds, notes
                FROM routine_exercises
                WHERE routine_id = :routine_id
                ORDER BY day_of_week ASC, id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['routine_id' => $routineId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<string, mixed> $data Datos del ejercicio ya validados
     */
    public function addExercise(int $routineId, array $data): int
    {
        $sql = "INSERT INTO routine_exercises
                    (routine_id, day_of_week, exercise_name, sets, reps, rest_seconds, notes)
                VALUES (:routine_id, :day_of_week, :exercise_name, :sets, :reps, :rest_seconds, :notes)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['routine_id' => $routineId] + $this->exerciseParams($data));
        return (int) $this->db->lastInsertId();
    }

    /**
     * Filtra también por routine_id: el CLIENTE no puede borrar el ejercicio
     * de otra rutina manipulando los IDs del formulario.
     */
    public function deleteExercise(int $routineId, int $exerciseId): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM routine_exercises WHERE id = :id AND routine_id = :routine_id"
        );
        $stmt->execute(['id' => $exerciseId, 'routine_id' => $routineId]);
        return $stmt->rowCount() === 1;
    }

    /**
     * @return array<int, array<string, mixed>> Miembros activos (id, name) para asignar rutinas
     */
    public function getActiveMembers(): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, name FROM members WHERE status = :status ORDER BY name ASC"
        );
        $stmt->execute(['status' => 'active']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function isActiveMember(int $memberId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM members WHERE id = :id AND status = :status"
        );
        $stmt->execute(['id' => $memberId, 'status' => 'active']);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function routineParams(array $data): array
    {
        $memberId = InputValidator::parseId(InputValidator::text($data, 'member_id'));
        $description = InputValidator::text($data, 'description');
        return [
            'name' => InputValidator::text($data, 'name'),
            'goal' => InputValidator::text($data, 'goal'),
            'level' => InputValidator::text($data, 'level'),
            'member_id' => $memberId,
            'description' => $description === '' ? null : $description,
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function exerciseParams(array $data): array
    {
        $notes = InputValidator::text($data, 'notes');
        return [
            'day_of_week' => (int) InputValidator::text($data, 'day_of_week'),
            'exercise_name' => InputValidator::text($data, 'exercise_name'),
            'sets' => (int) InputValidator::text($data, 'sets'),
            'reps' => (int) InputValidator::text($data, 'reps'),
            'rest_seconds' => (int) InputValidator::text($data, 'rest_seconds'),
            'notes' => $notes === '' ? null : $notes,
        ];
    }
}
