<?php

/**
 * Modelo de Dieta Semanal (Módulo Gestionar Alimentación)
 *
 * Capa de acceso a datos en el SERVIDOR: único componente que consulta las
 * tablas diet_plans y diet_meals. Todas las consultas usan prepared statements.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/InputValidator.php';
require_once __DIR__ . '/../helpers/DietValidator.php';

class DietPlan
{
    private const SELECT_WITH_MEMBER = "SELECT p.*, m.name AS member_name
        FROM diet_plans p JOIN members m ON m.id = p.member_id";

    private PDO $db;

    /**
     * @param PDO|null $db Conexión inyectable (pruebas); por defecto la del SERVIDOR
     */
    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance()->getConnection();
    }

    /**
     * @return array<int, array<string, mixed>> Planes con member_name y meal_count
     */
    public function getAll(): array
    {
        $sql = "SELECT p.*, m.name AS member_name,
                       (SELECT COUNT(*) FROM diet_meals dm WHERE dm.diet_plan_id = p.id) AS meal_count
                FROM diet_plans p JOIN members m ON m.id = p.member_id
                ORDER BY p.week_start DESC, m.name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $stmt = $this->db->prepare(self::SELECT_WITH_MEMBER . " WHERE p.id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<string, mixed> $data Datos ya validados
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO diet_plans (member_id, name, goal, week_start, daily_calories, notes)
                VALUES (:member_id, :name, :goal, :week_start, :daily_calories, :notes)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->planParams($data));
        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data Datos ya validados
     */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE diet_plans
                SET member_id = :member_id, name = :name, goal = :goal, week_start = :week_start,
                    daily_calories = :daily_calories, notes = :notes
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id] + $this->planParams($data));
        return $stmt->rowCount() === 1;
    }

    /**
     * Elimina el plan; sus comidas se borran por ON DELETE CASCADE.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM diet_plans WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() === 1;
    }

    /**
     * Un miembro solo puede tener un plan por semana (UNIQUE member_id, week_start).
     */
    public function planExists(int $memberId, string $weekStart, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM diet_plans WHERE member_id = :member_id AND week_start = :week_start";
        $params = ['member_id' => $memberId, 'week_start' => $weekStart];
        if ($excludeId !== null) {
            $sql .= " AND id <> :exclude_id";
            $params['exclude_id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * @return array<int, array<string, mixed>> Comidas del plan ordenadas por día
     */
    public function getMeals(int $planId): array
    {
        $sql = "SELECT * FROM diet_meals WHERE diet_plan_id = :plan_id ORDER BY day_of_week ASC, id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['plan_id' => $planId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Crea o reemplaza la comida de ese día y tipo (upsert por la clave UNIQUE).
     *
     * @param array<string, mixed> $data day_of_week, meal_type, description, calories (validados)
     */
    public function saveMeal(int $planId, array $data): void
    {
        $sql = "INSERT INTO diet_meals (diet_plan_id, day_of_week, meal_type, description, calories)
                VALUES (:plan_id, :day_of_week, :meal_type, :description, :calories)
                ON CONFLICT (diet_plan_id, day_of_week, meal_type)
                DO UPDATE SET description = excluded.description, calories = excluded.calories";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'plan_id' => $planId,
            'day_of_week' => (int) InputValidator::text($data, 'day_of_week'),
            'meal_type' => InputValidator::text($data, 'meal_type'),
            'description' => InputValidator::text($data, 'description'),
            'calories' => (int) InputValidator::text($data, 'calories'),
        ]);
    }

    /**
     * Solo elimina la comida si pertenece al plan indicado (evita borrar de otro plan).
     */
    public function deleteMeal(int $planId, int $mealId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM diet_meals WHERE id = :id AND diet_plan_id = :plan_id");
        $stmt->execute(['id' => $mealId, 'plan_id' => $planId]);
        return $stmt->rowCount() === 1;
    }

    /**
     * @return array<int, int> Total de calorías por día (1..7), 0 si no hay comidas
     */
    public function caloriesByDay(int $planId): array
    {
        $sql = "SELECT day_of_week, SUM(calories) AS total FROM diet_meals
                WHERE diet_plan_id = :plan_id GROUP BY day_of_week";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['plan_id' => $planId]);
        $totals = array_fill_keys(array_keys(DietValidator::DAYS), 0);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $totals[(int) $row['day_of_week']] = (int) $row['total'];
        }
        return $totals;
    }

    /**
     * @return array<int, array<string, mixed>> Miembros activos (id, name, email)
     */
    public function getActiveMembers(): array
    {
        $stmt = $this->db->prepare("SELECT id, name, email FROM members WHERE status = 'active' ORDER BY name ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function isActiveMember(int $memberId): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM members WHERE id = :id AND status = 'active'");
        $stmt->execute(['id' => $memberId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function planParams(array $data): array
    {
        $notes = InputValidator::text($data, 'notes');
        return [
            'member_id' => (int) InputValidator::text($data, 'member_id'),
            'name' => InputValidator::text($data, 'name'),
            'goal' => InputValidator::text($data, 'goal'),
            'week_start' => InputValidator::text($data, 'week_start'),
            'daily_calories' => (int) InputValidator::text($data, 'daily_calories'),
            'notes' => $notes === '' ? null : $notes,
        ];
    }
}
