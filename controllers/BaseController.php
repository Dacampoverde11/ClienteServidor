<?php

/**
 * Controlador base del SERVIDOR
 *
 * Infraestructura común a los controladores de los módulos: sesión con
 * cookies endurecidas, token CSRF, validación de POST, patrón PRG y render de
 * vistas. No está registrado en el router y solo expone métodos protected,
 * por lo que el CLIENTE no puede invocarlo como acción.
 */

require_once __DIR__ . '/../helpers/CsrfToken.php';
require_once __DIR__ . '/../helpers/InputValidator.php';

abstract class BaseController
{
    protected const UNIQUE_VIOLATION = '23505'; // SQLSTATE de PostgreSQL

    protected CsrfToken $csrf;
    private string $baseUrl;
    private string $viewDir;

    /**
     * @param string $controller Clave del controlador en el router (ej. 'service')
     * @param string $viewFolder Carpeta dentro de views/ (ej. 'services')
     */
    protected function __construct(string $controller, string $viewFolder)
    {
        self::startSession();
        $this->csrf = new CsrfToken($_SESSION);
        $this->baseUrl = '/index.php?controller=' . $controller . '&action=';
        $this->viewDir = __DIR__ . '/../views/' . $viewFolder . '/';
    }

    /**
     * Genera la respuesta HTML: la vista recibe las variables y el token CSRF.
     *
     * @param array<string, mixed> $vars
     */
    protected function render(string $view, array $vars = []): void
    {
        $vars['csrfToken'] = $this->csrf->getToken();
        extract($vars, EXTR_SKIP);
        require $this->viewDir . $view;
    }

    /**
     * Solo acepta POST con token CSRF válido para acciones que modifican datos.
     */
    protected function requireValidPost(): void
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
     * Toma solo los campos permitidos (lista blanca) como strings recortados.
     *
     * @param array<string, mixed> $source
     * @param array<int, string> $fields
     * @return array<string, string>
     */
    protected function pickStrings(array $source, array $fields): array
    {
        $result = [];
        foreach ($fields as $field) {
            $result[$field] = InputValidator::text($source, $field);
        }
        return $result;
    }

    /**
     * Convierte el ID del CLIENTE o redirige al listado si no es válido.
     *
     * @param mixed $rawId
     */
    protected function requireId($rawId, string $redirectTo = 'index'): int
    {
        $id = InputValidator::parseId($rawId);
        if ($id === null) {
            $this->redirect($redirectTo . '&error=not_found');
        }
        return $id;
    }

    /**
     * Un UNIQUE violado entre la validación y el INSERT/UPDATE (petición
     * concurrente) se informa como error de formulario; otros errores se propagan.
     *
     * @return array<string, string>
     */
    protected function uniqueViolationErrors(PDOException $e, string $field, string $message): array
    {
        if ($e->getCode() !== self::UNIQUE_VIOLATION) {
            throw $e;
        }
        return [$field => $message];
    }

    /**
     * Patrón PRG: el SERVIDOR redirige al CLIENTE tras modificar datos.
     *
     * @return never
     */
    protected function redirect(string $action): void
    {
        header('Location: ' . $this->baseUrl . $action);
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
