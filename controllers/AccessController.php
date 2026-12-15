<?php

/**
 * Controlador de Accesos (Módulo Gestiona Accesos)
 *
 * Flujo Cliente-Servidor:
 * 1. CLIENTE envía GET/POST → public/index.php?controller=access&action=...
 * 2. SERVIDOR (este controlador) valida método HTTP, token CSRF y datos
 * 3. MODELO AccessLog aplica las reglas de ingreso con consultas preparadas
 * 4. SERVIDOR responde con la vista o un redirect (patrón PRG)
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/AccessLog.php';
require_once __DIR__ . '/../helpers/AccessValidator.php';

class AccessController extends BaseController
{
    private const FIELDS = ['member_id'];
    private const DATETIME_FORMAT = 'Y-m-d H:i:s';

    private AccessLog $accessModel;

    public function __construct()
    {
        parent::__construct('access', 'accesses');
        $this->accessModel = new AccessLog();
    }

    /**
     * GET: resumen del día, personas dentro y bitácora filtrada por fecha.
     */
    public function index(): void
    {
        $today = date(InputValidator::DATE_FORMAT);
        $date = AccessValidator::normalizeDate(InputValidator::text($_GET, 'date'), $today);
        $this->render('index.php', [
            'date' => $date,
            'logs' => $this->accessModel->getByDate($date),
            'inside' => $this->accessModel->getInside(),
            'stats' => $this->accessModel->dailyStats($date),
            'reasons' => AccessValidator::DENIAL_REASONS,
        ]);
    }

    /**
     * GET: formulario de registro de ingreso.
     */
    public function create(): void
    {
        $this->renderForm(['member_id' => ''], []);
    }

    /**
     * POST: registra un intento de ingreso (concedido o rechazado).
     */
    public function store(): void
    {
        $this->requireValidPost();
        $input = $this->pickStrings($_POST, self::FIELDS);
        $errors = AccessValidator::validateCheckIn($input);
        if (!empty($errors)) {
            $this->renderForm($input, $errors);
            return;
        }

        $outcome = $this->accessModel->checkIn((int) $input['member_id'], date(self::DATETIME_FORMAT));
        if ($outcome === null) {
            $this->redirect('index&error=not_found');
        }
        if ($outcome['result'] === 'granted') {
            $this->redirect('index&success=checked_in');
        }
        $this->redirect('index&error=access_' . ($outcome['reason'] ?? 'denied'));
    }

    /**
     * POST: registra la salida de una persona que está dentro.
     */
    public function checkout(): void
    {
        $this->requireValidPost();
        $accessId = $this->requireId($_POST['id'] ?? null);
        $closed = $this->accessModel->checkOut($accessId, date(self::DATETIME_FORMAT));
        $this->redirect($closed ? 'index&success=checked_out' : 'index&error=checkout_failed');
    }

    /**
     * @param array<string, string> $access
     * @param array<string, string> $errors
     */
    private function renderForm(array $access, array $errors): void
    {
        $this->render('create.php', [
            'access' => $access,
            'errors' => $errors,
            'members' => $this->accessModel->getMembers(),
        ]);
    }
}
