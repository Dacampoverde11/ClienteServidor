<?php

use PHPUnit\Framework\TestCase;

/**
 * Prueba el modelo DietPlan contra SQLite en memoria con la misma estructura
 * lógica que database/schema.sql (PostgreSQL), incluidos UNIQUE y CASCADE.
 */
final class DietPlanModelTest extends TestCase
{
    private PDO $pdo;
    private DietPlan $model;
    private int $memberId;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->pdo->exec('PRAGMA foreign_keys = ON');
        $this->pdo->exec("CREATE TABLE members (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL, email TEXT NOT NULL UNIQUE,
            status TEXT DEFAULT 'active' CHECK (status IN ('active', 'inactive', 'suspended')))");
        $this->pdo->exec("CREATE TABLE diet_plans (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
            name TEXT NOT NULL,
            goal TEXT NOT NULL CHECK (goal IN ('weight_loss', 'maintenance', 'muscle_gain')),
            week_start TEXT NOT NULL,
            daily_calories INTEGER NOT NULL CHECK (daily_calories BETWEEN 800 AND 6000),
            notes TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            UNIQUE (member_id, week_start))");
        $this->pdo->exec("CREATE TABLE diet_meals (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            diet_plan_id INTEGER NOT NULL REFERENCES diet_plans(id) ON DELETE CASCADE,
            day_of_week INTEGER NOT NULL CHECK (day_of_week BETWEEN 1 AND 7),
            meal_type TEXT NOT NULL
                CHECK (meal_type IN ('breakfast', 'morning_snack', 'lunch', 'afternoon_snack', 'dinner')),
            description TEXT NOT NULL,
            calories INTEGER NOT NULL CHECK (calories BETWEEN 0 AND 3000),
            UNIQUE (diet_plan_id, day_of_week, meal_type))");
        $this->memberId = $this->addMember('María García', 'maria@email.com', 'active');
        $this->model = new DietPlan($this->pdo);
    }

    private function addMember(string $name, string $email, string $status): int
    {
        $stmt = $this->pdo->prepare("INSERT INTO members (name, email, status) VALUES (:name, :email, :status)");
        $stmt->execute(['name' => $name, 'email' => $email, 'status' => $status]);
        return (int) $this->pdo->lastInsertId();
    }

    private function planData(array $overrides = []): array
    {
        return array_merge([
            'member_id' => (string) $this->memberId,
            'name' => 'Plan definición',
            'goal' => 'weight_loss',
            'week_start' => '2026-12-14',
            'daily_calories' => '2000',
            'notes' => 'Beber agua',
        ], $overrides);
    }

    private function meal(string $day, string $type, string $description, string $calories): array
    {
        return ['day_of_week' => $day, 'meal_type' => $type, 'description' => $description, 'calories' => $calories];
    }

    public function testCreateAndGetByIdIncludesMemberName(): void
    {
        $id = $this->model->create($this->planData());

        $plan = $this->model->getById($id);

        $this->assertSame('Plan definición', $plan['name']);
        $this->assertSame('María García', $plan['member_name']);
        $this->assertSame(2000, (int) $plan['daily_calories']);
    }

    public function testCreateStoresEmptyNotesAsNull(): void
    {
        $id = $this->model->create($this->planData(['notes' => '']));

        $this->assertNull($this->model->getById($id)['notes']);
    }

    public function testGetByIdReturnsFalseWhenMissing(): void
    {
        $this->assertFalse($this->model->getById(999));
    }

    public function testGetAllOrdersByWeekDescThenMemberAndCountsMeals(): void
    {
        $otherId = $this->addMember('Ana López', 'ana@email.com', 'active');
        $old = $this->model->create($this->planData(['week_start' => '2026-12-07']));
        $this->model->create($this->planData(['name' => 'Plan Ana', 'member_id' => (string) $otherId]));
        $this->model->create($this->planData());
        $this->model->saveMeal($old, $this->meal('1', 'lunch', 'Pollo', '700'));
        $this->model->saveMeal($old, $this->meal('2', 'lunch', 'Pescado', '600'));

        $plans = $this->model->getAll();

        $this->assertSame(['Ana López', 'María García', 'María García'], array_column($plans, 'member_name'));
        $this->assertSame('2026-12-07', $plans[2]['week_start']);
        $this->assertSame([0, 0, 2], array_map('intval', array_column($plans, 'meal_count')));
    }

    public function testUpdateChangesFields(): void
    {
        $id = $this->model->create($this->planData());

        $ok = $this->model->update($id, $this->planData(['goal' => 'muscle_gain', 'daily_calories' => '3000']));

        $plan = $this->model->getById($id);
        $this->assertTrue($ok);
        $this->assertSame('muscle_gain', $plan['goal']);
        $this->assertSame(3000, (int) $plan['daily_calories']);
    }

    public function testUpdateReturnsFalseWhenMissing(): void
    {
        $this->assertFalse($this->model->update(999, $this->planData()));
    }

    public function testDeleteCascadesToMeals(): void
    {
        $id = $this->model->create($this->planData());
        $this->model->saveMeal($id, $this->meal('1', 'breakfast', 'Avena', '450'));

        $this->assertTrue($this->model->delete($id));
        $this->assertFalse($this->model->delete($id));
        $this->assertSame([], $this->model->getMeals($id));
    }

    public function testDeletingMemberCascadesToPlans(): void
    {
        $id = $this->model->create($this->planData());

        $this->pdo->prepare("DELETE FROM members WHERE id = :id")->execute(['id' => $this->memberId]);

        $this->assertFalse($this->model->getById($id));
    }

    public function testPlanExistsPerMemberAndWeekWithExclusion(): void
    {
        $id = $this->model->create($this->planData());

        $this->assertTrue($this->model->planExists($this->memberId, '2026-12-14'));
        $this->assertFalse($this->model->planExists($this->memberId, '2026-12-14', $id));
        $this->assertFalse($this->model->planExists($this->memberId, '2026-12-21'));
    }

    public function testDuplicateMemberWeekViolatesUniqueConstraint(): void
    {
        $this->model->create($this->planData());

        $this->expectException(PDOException::class);
        $this->model->create($this->planData(['name' => 'Otro plan']));
    }

    public function testSaveMealInsertsAndGetMealsOrdersByDay(): void
    {
        $id = $this->model->create($this->planData());
        $this->model->saveMeal($id, $this->meal('3', 'dinner', 'Ensalada', '400'));
        $this->model->saveMeal($id, $this->meal('1', 'breakfast', 'Avena', '450'));

        $meals = $this->model->getMeals($id);

        $this->assertSame(['Avena', 'Ensalada'], array_column($meals, 'description'));
    }

    public function testSaveMealReplacesExistingDayAndType(): void
    {
        $id = $this->model->create($this->planData());
        $this->model->saveMeal($id, $this->meal('1', 'breakfast', 'Avena', '450'));

        $this->model->saveMeal($id, $this->meal('1', 'breakfast', 'Tostadas integrales', '380'));

        $meals = $this->model->getMeals($id);
        $this->assertCount(1, $meals);
        $this->assertSame('Tostadas integrales', $meals[0]['description']);
        $this->assertSame(380, (int) $meals[0]['calories']);
    }

    public function testDeleteMealRefusesMealFromAnotherPlan(): void
    {
        $planA = $this->model->create($this->planData());
        $planB = $this->model->create($this->planData(['week_start' => '2026-12-21']));
        $this->model->saveMeal($planA, $this->meal('1', 'lunch', 'Pollo', '700'));
        $mealId = (int) $this->model->getMeals($planA)[0]['id'];

        $this->assertFalse($this->model->deleteMeal($planB, $mealId));
        $this->assertCount(1, $this->model->getMeals($planA));
        $this->assertTrue($this->model->deleteMeal($planA, $mealId));
        $this->assertSame([], $this->model->getMeals($planA));
    }

    public function testCaloriesByDayIncludesAllSevenDays(): void
    {
        $id = $this->model->create($this->planData());
        $this->model->saveMeal($id, $this->meal('1', 'breakfast', 'Avena', '450'));
        $this->model->saveMeal($id, $this->meal('1', 'lunch', 'Pollo', '700'));
        $this->model->saveMeal($id, $this->meal('5', 'dinner', 'Salmón', '550'));

        $totals = $this->model->caloriesByDay($id);

        $this->assertSame([1 => 1150, 2 => 0, 3 => 0, 4 => 0, 5 => 550, 6 => 0, 7 => 0], $totals);
    }

    public function testActiveMembersOnly(): void
    {
        $inactiveId = $this->addMember('Pedro Ruiz', 'pedro@email.com', 'inactive');
        $suspendedId = $this->addMember('Luis Mora', 'luis@email.com', 'suspended');

        $this->assertSame(['María García'], array_column($this->model->getActiveMembers(), 'name'));
        $this->assertTrue($this->model->isActiveMember($this->memberId));
        $this->assertFalse($this->model->isActiveMember($inactiveId));
        $this->assertFalse($this->model->isActiveMember($suspendedId));
        $this->assertFalse($this->model->isActiveMember(999));
    }
}
