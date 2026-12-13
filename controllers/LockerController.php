<?php

/**
 * Controlador de Casilleros (Grupo 2 - Módulo gestionar casilleros)
 *
 * Recibe las peticiones HTTP del CLIENTE (navegador), valida en el SERVIDOR,
 * delega al MODELO Locker y responde con HTML (VISTA) o una redirección.
 *
 * Flujo Cliente-Servidor:
 * 1. CLIENTE envía GET/POST → public/index.php?controller=locker&action=...
 * 2. SERVIDOR (este controlador) valida método HTTP, token CSRF y datos
 * 3. MODELO Locker ejecuta consultas preparadas en PostgreSQL
 * 4. SERVIDOR responde al CLIENTE con la vista o un redirect (patrón PRG)
 */

require_once __DIR__ . '/../models/Locker.php';
require_once __DIR__ . '/../helpers/LockerValidator.php';
require_once __DIR__ . '/../helpers/CsrfToken.php';

class LockerController
{
    private const BASE_URL = '/index.php?controller=locker&action=';
    private const VIEW_DIR = __DIR__ . '/../views/lockers/';
    private const UNIQUE_VIOLATION = '23505'; // SQLSTATE de PostgreSQL

    private Locker $lockerModel;
    private CsrfToken $csrf;

    public function __construct()
    {
        self::startSession();
        $this->lockerModel = new Locker();
        $this->csrf = new CsrfToken($_SESSION);
    }

    /**
     * GET: lista de casilleros con su estado y miembro asignado.
     */
    public function index(): void
    {
        $lockers = $this->lockerModel->getAll();
        $counts = $this->lockerModel->countByStatus();
        $csrfToken = $this->csrf->getToken();
        $today = date('Y-m-d');
        require self::VIEW_DIR . 'index.php';
    }

    /**
     * GET: formulario de nuevo casillero.
     */
    public function create(): void
    {
        $this->renderForm('create.php', $this->defaultLocker(), []);
    }

    /**
     * POST: crea un casillero.
     */
    public function store(): void
    {
        $this->requireValidPost();
        $input = $this->lockerInput($_POST);
        $errors = $this->validateLocker($input, null);

        if (empty($errors)) {
            try {
                $this->lockerModel->create($input);
                $this->redirect('index&success=created');
            } catch (PDOException $e) {
                $errors = $this->uniqueViolationErrors($e, 'code', 'Ya existe un casillero con ese código');
            }
        }

        $this->renderForm('create.php', $input + $this->defaultLocker(), $errors);
    }

    /**
     * GET: formulario de edición.
     */
    public function edit(): void
    {
        $locker = $this->findLockerOrRedirect($_GET['id'] ?? null);
        $this->renderForm('edit.php', $locker, []);
    }

    /**
     * POST: actualiza un casillero.
     */
    public function update(): void
    {
        $this->requireValidPost();
        $locker = $this->findLockerOrRedirect($_POST['id'] ?? null);
        $id = (int) $locker['id'];
        $input = $this->lockerInput($_POST);
        $errors = $this->validateLocker($input, $id);

        if (empty($errors)) {
            try {
                $updated = $this->lockerModel->update($id, $input);
                $this->redirect($updated ? 'index&success=updated' : 'index&error=not_found');
            } catch (PDOException $e) {
                $errors = $this->uniqueViolationErrors($e, 'code', 'Ya existe un casillero con ese código');
            }
        }

        // Al repintar, un casillero ocupado conserva su estado y miembro reales (de la BD)
        $form = array_merge($locker, $input);
        if ($locker['status'] === 'occupied') {
            $form['status'] = 'occupied';
        }
        $this->renderForm('edit.php', $form, $errors);
    }

    /**
     * GET: formulario para asignar el casillero a un miembro.
     */
    public function assign(): void
    {
        $locker = $this->findLockerOrRedirect($_GET['id'] ?? null);
        if ($locker['status'] !== 'available') {
            $this->redirect('index&error=locker_unavailable');
        }
        $this->renderAssignForm($locker, [], [
            'assigned_date' => date('Y-m-d'),
            'expiration_date' => date('Y-m-d', (int) strtotime('+1 month')),
        ]);
    }

    /**
     * POST: guarda la asignación casillero → miembro.
     */
    public function assignStore(): void
    {
        $this->requireValidPost();
        $locker = $this->findLockerOrRedirect($_POST['id'] ?? null);
        $input = $this->pickStrings($_POST, ['member_id', 'assigned_date', 'expiration_date']);
        $errors = LockerValidator::validateAssignment($input);
        $memberError = 'El miembro no está activo o ya tiene un casillero';

        $memberId = LockerValidator::parseId($input['member_id']);
        if ($memberId !== null && !$this->lockerModel->isEligibleMember($memberId)) {
            $errors['member_id'] = $memberError;
        }

        if (empty($errors)) {
            try {
                $assigned = $this->lockerModel->assign((int) $locker['id'], $input);
                $this->redirect($assigned ? 'index&success=assigned' : 'index&error=locker_unavailable');
            } catch (PDOException $e) {
                $errors = $this->uniqueViolationErrors($e, 'member_id', $memberError);
            }
        }

        $this->renderAssignForm($locker, $errors, $input);
    }

    /**
     * POST: libera un casillero ocupado.
     */
    public function release(): void
    {
        $this->requireValidPost();
        $locker = $this->findLockerOrRedirect($_POST['id'] ?? null);
        $released = $this->lockerModel->release((int) $locker['id']);
        $this->redirect($released ? 'index&success=released' : 'index&error=release_failed');
    }

    /**
     * POST: elimina un casillero libre (un ocupado debe liberarse primero).
     */
    public function delete(): void
    {
        $this->requireValidPost();
        $locker = $this->findLockerOrRedirect($_POST['id'] ?? null);
        $deleted = $this->lockerModel->delete((int) $locker['id']);
        $this->redirect($deleted ? 'index&success=deleted' : 'index&error=locker_occupied');
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    private function validateLocker(array $data, ?int $excludeId): array
    {
        $errors = LockerValidator::validateLocker($data);
        $code = LockerValidator::text($data, 'code');
        if (!isset($errors['code']) && $this->lockerModel->codeExists($code, $excludeId)) {
            $errors['code'] = 'Ya existe un casillero con ese código';
        }
        return $errors;
    }

    /**
     * Toma solo los campos del formulario de casillero (lista blanca, solo strings).
     *
     * @param array<string, mixed> $post
     * @return array<string, string>
     */
    private function lockerInput(array $post): array
    {
        return $this->pickStrings($post, ['code', 'location', 'size', 'monthly_price', 'status', 'notes']);
    }

    /**
     * @param array<string, mixed> $source
     * @param array<int, string> $fields
     * @return array<string, string>
     */
    private function pickStrings(array $source, array $fields): array
    {
        $result = [];
        foreach ($fields as $field) {
            $result[$field] = LockerValidator::text($source, $field);
        }
        return $result;
    }

    /**
     * Una petición concurrente puede violar un UNIQUE entre la validación y el
     * INSERT/UPDATE: se informa como error de formulario. Otros errores se propagan.
     *
     * @return array<string, string>
     */
    private function uniqueViolationErrors(PDOException $e, string $field, string $message): array
    {
        if ($e->getCode() !== self::UNIQUE_VIOLATION) {
            throw $e;
        }
        return [$field => $message];
    }

    /**
     * @param mixed $rawId
     * @return array<string, mixed>
     */
    private function findLockerOrRedirect($rawId): array
    {
        $id = LockerValidator::parseId($rawId);
        $locker = $id === null ? false : $this->lockerModel->getById($id);
        if ($locker === false) {
            $this->redirect('index&error=not_found');
        }
        return $locker;
    }

    /**
     * Solo acepta POST con token CSRF válido para acciones que modifican datos.
     */
    private function requireValidPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit('Método no permitido');
        }
        if (!$this->csrf->isValid($_POST[CsrfToken::FIELD_NAME] ?? null)) {
            $this->redirect('index&error=csrf');
        }
    }

    /**
     * @param array<string, mixed> $locker
     * @param array<string, string> $errors
     */
    private function renderForm(string $view, array $locker, array $errors): void
    {
        $csrfToken = $this->csrf->getToken();
        $sizes = LockerValidator::SIZES;
        $statuses = LockerValidator::EDITABLE_STATUSES;
        require self::VIEW_DIR . $view;
    }

    /**
     * @param array<string, mixed> $locker
     * @param array<string, string> $errors
     * @param array<string, mixed> $form
     */
    private function renderAssignForm(array $locker, array $errors, array $form): void
    {
        $csrfToken = $this->csrf->getToken();
        $members = $this->lockerModel->getMembersWithoutLocker();
        require self::VIEW_DIR . 'assign.php';
    }

    /**
     * @return array<string, string>
     */
    private function defaultLocker(): array
    {
        return [
            'code' => '', 'location' => '', 'size' => 'medium',
            'monthly_price' => '5.00', 'status' => 'available', 'notes' => '',
        ];
    }

    /**
     * Patrón PRG: el SERVIDOR redirige al CLIENTE tras modificar datos.
     *
     * @return never
     */
    private function redirect(string $action): void
    {
        header('Location: ' . self::BASE_URL . $action);
        exit;
    }

    /**
     * Inicia la sesión con cookies endurecidas (HttpOnly, SameSite).
     */
    private static function startSession(): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        session_start();
    }
}
