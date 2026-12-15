<?php

/**
 * Controlador de Dietas Semanales (Módulo Gestionar Alimentación)
 *
 * Flujo Cliente-Servidor:
 * 1. CLIENTE envía GET/POST → public/index.php?controller=diet&action=...
 * 2. SERVIDOR (este controlador) valida método HTTP, token CSRF y datos
 * 3. MODELO DietPlan ejecuta consultas preparadas en PostgreSQL
 * 4. SERVIDOR responde con la vista o un redirect (patrón PRG)
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/DietPlan.php';
require_once __DIR__ . '/../helpers/DietValidator.php';

class DietController extends BaseController
{
    private const FIELDS = ['member_id', 'name', 'goal', 'week_start', 'daily_calories', 'notes'];
    private const MEAL_FIELDS = ['day_of_week', 'meal_type', 'description', 'calories'];
    private const DUPLICATE_WEEK = 'El miembro ya tiene un plan de dieta para esa semana';
    private const INACTIVE_MEMBER = 'El miembro debe estar activo';

    private DietPlan $dietModel;

    public function __construct()
    {
        parent::__construct('diet', 'diets');
        $this->dietModel = new DietPlan();
    }

    /**
     * GET: listado de planes de dieta semanales.
     */
    public function index(): void
    {
        $this->render('index.php', ['plans' => $this->dietModel->getAll()]);
    }

    /**
     * GET: formulario de nuevo plan.
     */
    public function create(): void
    {
        $this->renderForm('create.php', $this->defaults(), [], null);
    }

    /**
     * POST: crea un plan y lleva al CLIENTE a la grilla semanal.
     */
    public function store(): void
    {
        $this->requireValidPost();
        $input = $this->pickStrings($_POST, self::FIELDS);
        $errors = $this->validatePlan($input, null, null);

        if (empty($errors)) {
            try {
                $id = $this->dietModel->create($input);
                $this->redirect('show&id=' . $id . '&success=created');
            } catch (PDOException $e) {
                $errors = $this->uniqueViolationErrors($e, 'week_start', self::DUPLICATE_WEEK);
            }
        }
        $this->renderForm('create.php', $input, $errors, null);
    }

    /**
     * GET: formulario de edición.
     */
    public function edit(): void
    {
        $plan = $this->findOrRedirect($_GET['id'] ?? null);
        $this->renderForm('edit.php', $plan, [], $plan);
    }

    /**
     * POST: actualiza los datos generales del plan.
     */
    public function update(): void
    {
        $this->requireValidPost();
        $plan = $this->findOrRedirect($_POST['id'] ?? null);
        $id = (int) $plan['id'];
        $input = $this->pickStrings($_POST, self::FIELDS);
        $errors = $this->validatePlan($input, $id, (int) $plan['member_id']);

        if (empty($errors)) {
            try {
                $updated = $this->dietModel->update($id, $input);
                $this->redirect($updated ? 'show&id=' . $id . '&success=updated' : 'index&error=not_found');
            } catch (PDOException $e) {
                $errors = $this->uniqueViolationErrors($e, 'week_start', self::DUPLICATE_WEEK);
            }
        }
        $this->renderForm('edit.php', ['id' => $id] + $input, $errors, $plan);
    }

    /**
     * POST: elimina un plan (sus comidas se borran en cascada).
     */
    public function delete(): void
    {
        $this->requireValidPost();
        $plan = $this->findOrRedirect($_POST['id'] ?? null);
        $deleted = $this->dietModel->delete((int) $plan['id']);
        $this->redirect($deleted ? 'index&success=deleted' : 'index&error=delete_failed');
    }

    /**
     * GET: grilla semanal (comidas × días) con totales de calorías.
     */
    public function show(): void
    {
        $plan = $this->findOrRedirect($_GET['id'] ?? null);
        $this->renderShow($plan, $this->mealDefaults(), []);
    }

    /**
     * POST: crea o reemplaza la comida de un día y tipo.
     */
    public function saveMeal(): void
    {
        $this->requireValidPost();
        $plan = $this->findOrRedirect($_POST['plan_id'] ?? null);
        $planId = (int) $plan['id'];
        $input = $this->pickStrings($_POST, self::MEAL_FIELDS);
        $errors = DietValidator::validateMeal($input);

        if (empty($errors)) {
            $this->dietModel->saveMeal($planId, $input);
            $this->redirect('show&id=' . $planId . '&success=meal_saved');
        }
        $this->renderShow($plan, $input, $errors);
    }

    /**
     * POST: elimina una comida, solo si pertenece al plan indicado.
     */
    public function deleteMeal(): void
    {
        $this->requireValidPost();
        $plan = $this->findOrRedirect($_POST['plan_id'] ?? null);
        $showAction = 'show&id=' . (int) $plan['id'];
        $mealId = $this->requireId($_POST['meal_id'] ?? null, $showAction);
        $deleted = $this->dietModel->deleteMeal((int) $plan['id'], $mealId);
        $this->redirect($showAction . ($deleted ? '&success=meal_deleted' : '&error=delete_failed'));
    }

    /**
     * Reglas de formato + reglas que requieren BD (miembro activo, semana duplicada).
     * Al editar se permite conservar el miembro actual aunque ya no esté activo.
     *
     * @param array<string, string> $input
     * @return array<string, string>
     */
    private function validatePlan(array $input, ?int $excludeId, ?int $currentMemberId): array
    {
        $errors = DietValidator::validatePlan($input);
        if (isset($errors['member_id'])) {
            return $errors;
        }
        $memberId = (int) $input['member_id'];
        if ($memberId !== $currentMemberId && !$this->dietModel->isActiveMember($memberId)) {
            $errors['member_id'] = self::INACTIVE_MEMBER;
        }
        if (
            !isset($errors['week_start'])
            && $this->dietModel->planExists($memberId, $input['week_start'], $excludeId)
        ) {
            $errors['week_start'] = self::DUPLICATE_WEEK;
        }
        return $errors;
    }

    /**
     * @param mixed $rawId
     * @return array<string, mixed>
     */
    private function findOrRedirect($rawId): array
    {
        $plan = $this->dietModel->getById($this->requireId($rawId));
        if ($plan === false) {
            $this->redirect('index&error=not_found');
        }
        return $plan;
    }

    /**
     * @param array<string, mixed> $plan
     * @param array<string, string> $errors
     * @param array<string, mixed>|null $stored Plan guardado (edición) para conservar su miembro
     */
    private function renderForm(string $view, array $plan, array $errors, ?array $stored): void
    {
        $this->render($view, [
            'plan' => $plan,
            'errors' => $errors,
            'members' => $this->memberOptions($stored),
            'goals' => DietValidator::GOALS,
        ]);
    }

    /**
     * Miembros activos; al editar incluye el miembro actual aunque esté inactivo.
     *
     * @param array<string, mixed>|null $stored
     * @return array<int, array<string, mixed>>
     */
    private function memberOptions(?array $stored): array
    {
        $members = $this->dietModel->getActiveMembers();
        if ($stored === null) {
            return $members;
        }
        $activeIds = array_map('intval', array_column($members, 'id'));
        if (in_array((int) $stored['member_id'], $activeIds, true)) {
            return $members;
        }
        $members[] = ['id' => $stored['member_id'], 'name' => $stored['member_name'] . ' (inactivo)', 'email' => ''];
        return $members;
    }

    /**
     * @param array<string, mixed> $plan
     * @param array<string, string> $mealForm
     * @param array<string, string> $errors
     */
    private function renderShow(array $plan, array $mealForm, array $errors): void
    {
        $planId = (int) $plan['id'];
        $this->render('show.php', [
            'plan' => $plan,
            'grid' => $this->buildGrid($this->dietModel->getMeals($planId)),
            'totals' => $this->dietModel->caloriesByDay($planId),
            'mealForm' => $mealForm,
            'errors' => $errors,
            'days' => DietValidator::DAYS,
            'mealTypes' => DietValidator::MEAL_TYPES,
        ]);
    }

    /**
     * Indexa las comidas por tipo y día para pintar la grilla.
     *
     * @param array<int, array<string, mixed>> $meals
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function buildGrid(array $meals): array
    {
        $grid = [];
        foreach ($meals as $meal) {
            $grid[(string) $meal['meal_type']][(int) $meal['day_of_week']] = $meal;
        }
        return $grid;
    }

    /**
     * @return array<string, string>
     */
    private function defaults(): array
    {
        $today = new DateTimeImmutable('today');
        $monday = $today->modify('-' . ((int) $today->format('N') - 1) . ' days');
        return [
            'member_id' => '',
            'name' => '',
            'goal' => 'maintenance',
            'week_start' => $monday->format(InputValidator::DATE_FORMAT),
            'daily_calories' => '2000',
            'notes' => '',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function mealDefaults(): array
    {
        return ['day_of_week' => '1', 'meal_type' => 'breakfast', 'description' => '', 'calories' => ''];
    }
}
