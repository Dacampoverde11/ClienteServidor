<?php

use PHPUnit\Framework\TestCase;

/**
 * Prueba el modelo Routine contra SQLite en memoria con la misma estructura
 * lógica que database/schema.sql (PostgreSQL), incluidas las claves foráneas
 * ON DELETE SET NULL (miembro) y ON DELETE CASCADE (ejercicios).
 */
final class RoutineModelTest extends TestCase
{
    private PDO $pdo;
    private Routine $model;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->pdo->exec('PRAGMA foreign_keys = ON');
        $this->pdo->exec("CREATE TABLE members (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL, email TEXT NOT NULL UNIQUE,
            status TEXT DEFAULT 'active' CHECK (status IN ('active', 'inactive', 'suspended')))");
        $this->pdo->exec("CREATE TABLE routines (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            goal TEXT NOT NULL CHECK (goal IN ('strength', 'hypertrophy', 'endurance', 'weight_loss', 'flexibility')),
            level TEXT NOT NULL CHECK (level IN ('beginner', 'intermediate', 'advanced')),
            member_id INTEGER REFERENCES members(id) ON DELETE SET NULL,
            description TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
        $this->pdo->exec("CREATE TABLE routine_exercises (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            routine_id INTEGER NOT NULL REFERENCES routines(id) ON DELETE CASCADE,
            day_of_week INTEGER NOT NULL CHECK (day_of_week BETWEEN 1 AND 7),
            exercise_name TEXT NOT NULL,
            sets INTEGER NOT NULL CHECK (sets BETWEEN 1 AND 20),
            reps INTEGER NOT NULL CHECK (reps BETWEEN 1 AND 100),
            rest_seconds INTEGER NOT NULL DEFAULT 60 CHECK (rest_seconds BETWEEN 0 AND 600),
            notes TEXT)");
        $this->model = new Routine($this->pdo);
    }

    private function addMember(string $name, string $status = 'active'): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO members (name, email, status) VALUES (:name, :email, :status)');
        $stmt->execute(['name' => $name, 'email' => strtolower($name) . '@email.com', 'status' => $status]);
        return (int) $this->pdo->lastInsertId();
    }

    private function routineData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Fuerza principiante',
            'goal' => 'strength',
            'level' => 'beginner',
            'member_id' => '',
            'description' => 'Cuerpo completo',
        ], $overrides);
    }

    private function exerciseData(array $overrides = []): array
    {
        return array_merge([
            'day_of_week' => '1',
            'exercise_name' => 'Sentadilla',
            'sets' => '4',
            'reps' => '10',
            'rest_seconds' => '90',
            'notes' => '',
        ], $overrides);
    }

    public function testCreateAndGetByIdWithMemberName(): void
    {
        $memberId = $this->addMember('Ana');
        $id = $this->model->create($this->routineData(['member_id' => (string) $memberId]));

        $routine = $this->model->getById($id);

        $this->assertSame('Fuerza principiante', $routine['name']);
        $this->assertSame($memberId, (int) $routine['member_id']);
        $this->assertSame('Ana', $routine['member_name']);
    }

    public function testCreateStoresEmptyMemberAndDescriptionAsNull(): void
    {
        $id = $this->model->create($this->routineData(['description' => '']));

        $routine = $this->model->getById($id);

        $this->assertNull($routine['member_id']);
        $this->assertNull($routine['member_name']);
        $this->assertNull($routine['description']);
    }

    public function testGetByIdReturnsFalseWhenMissing(): void
    {
        $this->assertFalse($this->model->getById(999));
    }

    public function testGetAllOrdersByNameAndCountsExercises(): void
    {
        $memberId = $this->addMember('Luis');
        $yoga = $this->model->create($this->routineData(['name' => 'Yoga', 'goal' => 'flexibility']));
        $this->model->create($this->routineData(['name' => 'Cardio', 'member_id' => (string) $memberId]));
        $this->model->addExercise($yoga, $this->exerciseData());
        $this->model->addExercise($yoga, $this->exerciseData(['day_of_week' => '3']));

        $routines = $this->model->getAll();

        $this->assertSame(['Cardio', 'Yoga'], array_column($routines, 'name'));
        $this->assertSame([0, 2], array_map('intval', array_column($routines, 'exercise_count')));
        $this->assertSame('Luis', $routines[0]['member_name']);
        $this->assertNull($routines[1]['member_name']);
    }

    public function testUpdateChangesFieldsAndCanUnassignMember(): void
    {
        $memberId = $this->addMember('Ana');
        $id = $this->model->create($this->routineData(['member_id' => (string) $memberId]));

        $ok = $this->model->update($id, $this->routineData(['level' => 'advanced', 'member_id' => '']));

        $routine = $this->model->getById($id);
        $this->assertTrue($ok);
        $this->assertSame('advanced', $routine['level']);
        $this->assertNull($routine['member_id']);
    }

    public function testUpdateReturnsFalseWhenMissing(): void
    {
        $this->assertFalse($this->model->update(999, $this->routineData()));
    }

    public function testDeleteCascadesExercises(): void
    {
        $id = $this->model->create($this->routineData());
        $this->model->addExercise($id, $this->exerciseData());

        $this->assertTrue($this->model->delete($id));
        $this->assertFalse($this->model->delete($id));
        $this->assertSame([], $this->model->getExercises($id));
    }

    public function testDeletingMemberSetsRoutineMemberToNull(): void
    {
        $memberId = $this->addMember('Ana');
        $id = $this->model->create($this->routineData(['member_id' => (string) $memberId]));

        $this->pdo->prepare('DELETE FROM members WHERE id = :id')->execute(['id' => $memberId]);

        $this->assertNull($this->model->getById($id)['member_id']);
    }

    public function testAddExerciseAndGetExercisesOrderedByDayThenId(): void
    {
        $id = $this->model->create($this->routineData());
        $this->model->addExercise($id, $this->exerciseData(['day_of_week' => '5', 'exercise_name' => 'Dominadas']));
        $this->model->addExercise($id, $this->exerciseData(['exercise_name' => 'Sentadilla']));
        $this->model->addExercise($id, $this->exerciseData(['exercise_name' => 'Press', 'notes' => 'Con barra']));

        $exercises = $this->model->getExercises($id);

        $this->assertSame(['Sentadilla', 'Press', 'Dominadas'], array_column($exercises, 'exercise_name'));
        $this->assertNull($exercises[0]['notes']);
        $this->assertSame('Con barra', $exercises[1]['notes']);
        $this->assertSame(90, (int) $exercises[0]['rest_seconds']);
    }

    public function testGetExercisesOnlyReturnsOwnRoutine(): void
    {
        $first = $this->model->create($this->routineData());
        $second = $this->model->create($this->routineData(['name' => 'Otra']));
        $this->model->addExercise($first, $this->exerciseData());

        $this->assertSame([], $this->model->getExercises($second));
    }

    public function testDeleteExercise(): void
    {
        $id = $this->model->create($this->routineData());
        $exerciseId = $this->model->addExercise($id, $this->exerciseData());

        $this->assertTrue($this->model->deleteExercise($id, $exerciseId));
        $this->assertFalse($this->model->deleteExercise($id, $exerciseId));
    }

    public function testDeleteExerciseRefusesExerciseOfAnotherRoutine(): void
    {
        $owner = $this->model->create($this->routineData());
        $other = $this->model->create($this->routineData(['name' => 'Otra']));
        $exerciseId = $this->model->addExercise($owner, $this->exerciseData());

        $this->assertFalse($this->model->deleteExercise($other, $exerciseId));
        $this->assertCount(1, $this->model->getExercises($owner));
    }

    public function testGetActiveMembersOnlyActiveOrderedByName(): void
    {
        $this->addMember('Zoe');
        $this->addMember('Bruno', 'inactive');
        $this->addMember('Ana');
        $this->addMember('Carla', 'suspended');

        $members = $this->model->getActiveMembers();

        $this->assertSame(['Ana', 'Zoe'], array_column($members, 'name'));
        $this->assertSame(['id', 'name'], array_keys($members[0]));
    }

    public function testIsActiveMember(): void
    {
        $active = $this->addMember('Ana');
        $inactive = $this->addMember('Bruno', 'inactive');

        $this->assertTrue($this->model->isActiveMember($active));
        $this->assertFalse($this->model->isActiveMember($inactive));
        $this->assertFalse($this->model->isActiveMember(999));
    }
}
