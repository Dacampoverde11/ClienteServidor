<?php

/**
 * Controlador de Rutinas de Ejercicios (Módulo Gestionar Rutinas)
 *
 * Flujo Cliente-Servidor:
 * 1. CLIENTE envía GET/POST → public/index.php?controller=routine&action=...
 * 2. SERVIDOR (este controlador) valida método HTTP, token CSRF y datos
 * 3. MODELO Routine ejecuta consultas preparadas en PostgreSQL
 * 4. SERVIDOR responde con la vista o un redirect (patrón PRG)
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Routine.php';
require_once __DIR__ . '/../helpers/RoutineValidator.php';

class RoutineController extends BaseController
{
    private const FIELDS = ['name', 'goal', 'level', 'member_id', 'description'];
    private const EXERCISE_FIELDS = ['day_of_week', 'exercise_name', 'sets', 'reps', 'rest_seconds', 'notes'];
    private const INACTIVE_MEMBER = 'El miembro seleccionado no existe o no está activo';

    private Routine $routineModel;

    public function __construct()
    {
        parent::__construct('routine', 'routines');
        $this->routineModel = new Routine();
    }

    /**
     * GET: listado de rutinas con miembro asignado y número de ejercicios.
     */
    public function index(): void
    {
        $this->render('index.php', ['routines' => $this->routineModel->getAll()]);
    }

    /**
     * GET: formulario de nueva rutina.
     */
    public function create(): void
    {
        $this->renderForm('create.php', $this->defaults(), [], null);
    }

    /**
     * POST: crea una rutina y lleva al detalle para agregar ejercicios.
     */
    public function store(): void
    {
        $this->requireValidPost();
        $input = $this->pickStrings($_POST, self::FIELDS);
        $errors = $this->validate($input, null);

        if (empty($errors)) {
            $id = $this->routineModel->create($input);
            $this->redirect('show&id=' . $id . '&success=created');
        }
        $this->renderForm('create.php', $input, $errors, null);
    }

    /**
     * GET: formulario de edición.
     */
    public function edit(): void
    {
        $routine = $this->findOrRedirect($_GET['id'] ?? null);
        $this->renderForm('edit.php', $routine, [], $routine);
    }

    /**
     * POST: actualiza una rutina.
     */
    public function update(): void
    {
        $this->requireValidPost();
        $routine = $this->findOrRedirect($_POST['id'] ?? null);
        $id = (int) $routine['id'];
        $input = $this->pickStrings($_POST, self::FIELDS);
        $errors = $this->validate($input, $routine);

        if (empty($errors)) {
            $updated = $this->routineModel->update($id, $input);
            $this->redirect($updated ? 'index&success=updated' : 'index&error=not_found');
        }
        $this->renderForm('edit.php', ['id' => $id] + $input, $errors, $routine);
    }

    /**
     * POST: elimina una rutina (sus ejercicios se eliminan en cascada).
     */
    public function delete(): void
    {
        $this->requireValidPost();
        $routine = $this->findOrRedirect($_POST['id'] ?? null);
        $deleted = $this->routineModel->delete((int) $routine['id']);
        $this->redirect($deleted ? 'index&success=deleted' : 'index&error=delete_failed');
    }

    /**
     * GET: detalle de la rutina con ejercicios agrupados por día.
     */
    public function show(): void
    {
        $routine = $this->findOrRedirect($_GET['id'] ?? null);
        $this->renderShow($routine, $this->exerciseDefaults(), []);
    }

    /**
     * POST: agrega un ejercicio a la rutina.
     */
    public function addExercise(): void
    {
        $this->requireValidPost();
        $routine = $this->findOrRedirect($_POST['routine_id'] ?? null);
        $routineId = (int) $routine['id'];
        $input = $this->pickStrings($_POST, self::EXERCISE_FIELDS);
        $errors = RoutineValidator::validateExercise($input);

        if (empty($errors)) {
            $this->routineModel->addExercise($routineId, $input);
            $this->redirect('show&id=' . $routineId . '&success=exercise_added');
        }
        $this->renderShow($routine, $input, $errors);
    }

    /**
     * POST: elimina un ejercicio solo si pertenece a la rutina indicada.
     */
    public function deleteExercise(): void
    {
        $this->requireValidPost();
        $routine = $this->findOrRedirect($_POST['routine_id'] ?? null);
        $showAction = 'show&id=' . (int) $routine['id'];
        $exerciseId = $this->requireId($_POST['exercise_id'] ?? null, $showAction);
        $deleted = $this->routineModel->deleteExercise((int) $routine['id'], $exerciseId);
        $this->redirect($showAction . ($deleted ? '&success=exercise_deleted' : '&error=not_found'));
    }

    /**
     * Validación sin estado + verificación en BD de que el miembro esté activo.
     * Al editar se conserva el miembro ya asignado aunque hoy esté inactivo.
     *
     * @param array<string, string> $input
     * @param array<string, mixed>|null $current Rutina guardada (null al crear)
     * @return array<string, string>
     */
    private function validate(array $input, ?array $current): array
    {
        $errors = RoutineValidator::validateRoutine($input);
        $memberId = InputValidator::parseId($input['member_id']);
        if (isset($errors['member_id']) || $memberId === null) {
            return $errors;
        }
        $isUnchanged = $current !== null && (int) ($current['member_id'] ?? 0) === $memberId;
        if (!$isUnchanged && !$this->routineModel->isActiveMember($memberId)) {
            $errors['member_id'] = self::INACTIVE_MEMBER;
        }
        return $errors;
    }

    /**
     * @param mixed $rawId
     * @return array<string, mixed>
     */
    private function findOrRedirect($rawId): array
    {
        $routine = $this->routineModel->getById($this->requireId($rawId));
        if ($routine === false) {
            $this->redirect('index&error=not_found');
        }
        return $routine;
    }

    /**
     * @param array<string, mixed> $routine Valores del formulario
     * @param array<string, string> $errors
     * @param array<string, mixed>|null $stored Rutina guardada (para su miembro actual)
     */
    private function renderForm(string $view, array $routine, array $errors, ?array $stored): void
    {
        $this->render($view, [
            'routine' => $routine,
            'errors' => $errors,
            'members' => $this->memberOptions($stored),
            'goals' => RoutineValidator::GOALS,
            'levels' => RoutineValidator::LEVELS,
        ]);
    }

    /**
     * Miembros activos; si la rutina ya tiene un miembro inactivo se incluye
     * para no perder la asignación al editar.
     *
     * @param array<string, mixed>|null $stored
     * @return array<int, array<string, mixed>>
     */
    private function memberOptions(?array $stored): array
    {
        $members = $this->routineModel->getActiveMembers();
        $currentId = $stored['member_id'] ?? null;
        $activeIds = array_map('intval', array_column($members, 'id'));
        if ($currentId === null || in_array((int) $currentId, $activeIds, true)) {
            return $members;
        }
        $members[] = ['id' => (int) $currentId, 'name' => $stored['member_name'] . ' (inactivo)'];
        return $members;
    }

    /**
     * @param array<string, mixed> $routine
     * @param array<string, string> $exercise Valores del formulario de ejercicio
     * @param array<string, string> $errors
     */
    private function renderShow(array $routine, array $exercise, array $errors): void
    {
        $byDay = [];
        foreach ($this->routineModel->getExercises((int) $routine['id']) as $row) {
            $byDay[(int) $row['day_of_week']][] = $row;
        }
        $this->render('show.php', [
            'routine' => $routine,
            'exercisesByDay' => $byDay,
            'exercise' => $exercise,
            'errors' => $errors,
            'days' => RoutineValidator::DAYS,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function defaults(): array
    {
        return ['name' => '', 'goal' => 'strength', 'level' => 'beginner', 'member_id' => '', 'description' => ''];
    }

    /**
     * @return array<string, string>
     */
    private function exerciseDefaults(): array
    {
        return [
            'day_of_week' => '1', 'exercise_name' => '', 'sets' => '3',
            'reps' => '10', 'rest_seconds' => '60', 'notes' => '',
        ];
    }
}
