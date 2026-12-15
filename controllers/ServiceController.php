<?php

/**
 * Controlador de Servicios (Módulo Servicios)
 *
 * Flujo Cliente-Servidor:
 * 1. CLIENTE envía GET/POST → public/index.php?controller=service&action=...
 * 2. SERVIDOR (este controlador) valida método HTTP, token CSRF y datos
 * 3. MODELO Service ejecuta consultas preparadas en PostgreSQL
 * 4. SERVIDOR responde con la vista o un redirect (patrón PRG)
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Service.php';
require_once __DIR__ . '/../helpers/ServiceValidator.php';

class ServiceController extends BaseController
{
    private const FIELDS = ['name', 'description', 'price', 'duration_minutes', 'status'];
    private const DUPLICATE_NAME = 'Ya existe un servicio con ese nombre';

    private Service $serviceModel;

    public function __construct()
    {
        parent::__construct('service', 'services');
        $this->serviceModel = new Service();
    }

    /**
     * GET: catálogo de servicios con resumen por estado.
     */
    public function index(): void
    {
        $this->render('index.php', [
            'services' => $this->serviceModel->getAll(),
            'counts' => $this->serviceModel->countByStatus(),
        ]);
    }

    /**
     * GET: formulario de nuevo servicio.
     */
    public function create(): void
    {
        $this->renderForm('create.php', $this->defaults(), []);
    }

    /**
     * POST: crea un servicio.
     */
    public function store(): void
    {
        $this->requireValidPost();
        $input = $this->pickStrings($_POST, self::FIELDS);
        $errors = $this->validate($input, null);

        if (empty($errors)) {
            try {
                $this->serviceModel->create($input);
                $this->redirect('index&success=created');
            } catch (PDOException $e) {
                $errors = $this->uniqueViolationErrors($e, 'name', self::DUPLICATE_NAME);
            }
        }
        $this->renderForm('create.php', $input, $errors);
    }

    /**
     * GET: formulario de edición.
     */
    public function edit(): void
    {
        $this->renderForm('edit.php', $this->findOrRedirect($_GET['id'] ?? null), []);
    }

    /**
     * POST: actualiza un servicio.
     */
    public function update(): void
    {
        $this->requireValidPost();
        $service = $this->findOrRedirect($_POST['id'] ?? null);
        $id = (int) $service['id'];
        $input = $this->pickStrings($_POST, self::FIELDS);
        $errors = $this->validate($input, $id);

        if (empty($errors)) {
            try {
                $updated = $this->serviceModel->update($id, $input);
                $this->redirect($updated ? 'index&success=updated' : 'index&error=not_found');
            } catch (PDOException $e) {
                $errors = $this->uniqueViolationErrors($e, 'name', self::DUPLICATE_NAME);
            }
        }
        $this->renderForm('edit.php', ['id' => $id] + $input, $errors);
    }

    /**
     * POST: elimina un servicio.
     */
    public function delete(): void
    {
        $this->requireValidPost();
        $service = $this->findOrRedirect($_POST['id'] ?? null);
        $deleted = $this->serviceModel->delete((int) $service['id']);
        $this->redirect($deleted ? 'index&success=deleted' : 'index&error=delete_failed');
    }

    /**
     * @param array<string, string> $input
     * @return array<string, string>
     */
    private function validate(array $input, ?int $excludeId): array
    {
        $errors = ServiceValidator::validate($input);
        if (!isset($errors['name']) && $this->serviceModel->nameExists($input['name'], $excludeId)) {
            $errors['name'] = self::DUPLICATE_NAME;
        }
        return $errors;
    }

    /**
     * @param mixed $rawId
     * @return array<string, mixed>
     */
    private function findOrRedirect($rawId): array
    {
        $service = $this->serviceModel->getById($this->requireId($rawId));
        if ($service === false) {
            $this->redirect('index&error=not_found');
        }
        return $service;
    }

    /**
     * @param array<string, mixed> $service
     * @param array<string, string> $errors
     */
    private function renderForm(string $view, array $service, array $errors): void
    {
        $this->render($view, [
            'service' => $service,
            'errors' => $errors,
            'statuses' => ServiceValidator::STATUSES,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function defaults(): array
    {
        return [
            'name' => '', 'description' => '', 'price' => '10.00',
            'duration_minutes' => '60', 'status' => 'active',
        ];
    }
}
