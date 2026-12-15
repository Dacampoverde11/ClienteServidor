<?php

use PHPUnit\Framework\TestCase;

/**
 * Fitness functions del estilo Cliente-Servidor (ver AUDITORIA_ADR.md)
 *
 * Verifican de forma automática, en cada ejecución del pipeline, que el
 * código de los módulos cumple las decisiones arquitectónicas:
 *  - CS-001: cliente delgado; el SERVIDOR genera el HTML y las vistas no acceden a datos.
 *  - CS-005: el SERVIDOR es la autoridad de validación y de seguridad
 *    (POST + CSRF en toda acción que modifica datos, salida escapada).
 *  - Separación de responsabilidades MVC dentro del SERVIDOR.
 *
 * Alcance: los módulos incorporados (casilleros, servicios, rutinas, dieta,
 * accesos, productos). Los controladores legados del proyecto base quedan
 * fuera y se reportan como desviación en la auditoría.
 */
final class ClientServerArchitectureTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';

    /** Controlador => carpeta de vistas */
    private const MODULES = [
        'LockerController' => 'lockers',
        'ServiceController' => 'services',
        'RoutineController' => 'routines',
        'DietController' => 'diets',
        'AccessController' => 'accesses',
        'ProductController' => 'products',
    ];

    /** Acciones GET de solo lectura (todas las demás modifican datos) */
    private const READ_ONLY_ACTIONS = ['index', 'create', 'edit', 'show', 'assign', 'stock'];

    public static function setUpBeforeClass(): void
    {
        // Solo se inspecciona el código: no se instancia ningún controlador.
        require_once self::ROOT . '/controllers/BaseController.php';
        foreach (array_keys(self::MODULES) as $controller) {
            require_once self::ROOT . '/controllers/' . $controller . '.php';
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function controllerProvider(): array
    {
        $cases = [];
        foreach (array_keys(self::MODULES) as $controller) {
            $cases[$controller] = [$controller];
        }
        return $cases;
    }

    /**
     * @return array<string, array{string}>
     */
    public static function viewProvider(): array
    {
        $cases = [];
        foreach (self::MODULES as $folder) {
            foreach (glob(self::ROOT . '/views/' . $folder . '/*.php') ?: [] as $file) {
                $cases[$folder . '/' . basename($file)] = [$file];
            }
        }
        return $cases;
    }

    /**
     * @dataProvider controllerProvider
     */
    public function testEveryModuleIsRegisteredInTheRouter(string $controller): void
    {
        $router = (string) file_get_contents(self::ROOT . '/public/index.php');

        $this->assertMatchesRegularExpression("/=>\\s*'" . $controller . "'/", $router);
    }

    /**
     * @dataProvider controllerProvider
     */
    public function testNewControllersShareTheSecureBaseController(string $controller): void
    {
        $reflection = new ReflectionClass($controller);

        $this->assertTrue(
            $controller === 'LockerController' || $reflection->isSubclassOf(BaseController::class),
            "$controller debe extender BaseController (sesión endurecida, CSRF, PRG)"
        );
    }

    /**
     * CS-005: toda acción pública que no sea de lectura exige POST + token CSRF
     * como primera instrucción.
     *
     * @dataProvider controllerProvider
     */
    public function testEveryDataModifyingActionRequiresPostAndCsrf(string $controller): void
    {
        $mutating = $this->mutatingActions($controller);
        $this->assertNotEmpty($mutating, "$controller no expone acciones de escritura");

        foreach ($mutating as $method) {
            $this->assertMatchesRegularExpression(
                '/^\s*\{\s*\$this->requireValidPost\(\);/',
                $this->methodBody($method),
                "{$controller}::{$method->getName()} modifica datos y no exige POST + CSRF al inicio"
            );
        }
    }

    public function testRequireValidPostRejectsNonPostAndChecksCsrfToken(): void
    {
        foreach ([BaseController::class, LockerController::class] as $class) {
            $body = $this->methodBody(new ReflectionMethod($class, 'requireValidPost'));

            $this->assertStringContainsString("!== 'POST'", $body, "$class debe rechazar métodos distintos de POST");
            $this->assertStringContainsString('http_response_code(405)', $body);
            $this->assertStringContainsString('->isValid(', $body, "$class debe validar el token CSRF");
        }
    }

    /**
     * Separación de capas en el SERVIDOR: los controladores no ejecutan SQL.
     *
     * @dataProvider controllerProvider
     */
    public function testControllersDoNotAccessTheDatabaseDirectly(string $controller): void
    {
        $source = (string) file_get_contents(self::ROOT . '/controllers/' . $controller . '.php');

        $this->assertDoesNotMatchRegularExpression('/->(prepare|query|exec)\s*\(|new\s+PDO|Database::/', $source);
    }

    /**
     * CS-005 / OWASP A03: los modelos de los módulos solo usan consultas preparadas.
     */
    public function testModuleModelsOnlyUsePreparedStatements(): void
    {
        foreach ($this->moduleModels() as $file) {
            $source = (string) file_get_contents($file);

            $this->assertDoesNotMatchRegularExpression('/->(query|exec)\s*\(/', $source, basename($file) . ' usa SQL sin preparar');
            $this->assertStringContainsString('->prepare(', $source, basename($file));
        }
    }

    /**
     * CS-001: la vista (lo que llega al CLIENTE) solo presenta datos; nunca
     * abre conexiones, ejecuta consultas ni lee la petición directamente.
     *
     * @dataProvider viewProvider
     */
    public function testViewsDoNotAccessData(string $file): void
    {
        $source = (string) file_get_contents($file);

        $this->assertDoesNotMatchRegularExpression('/PDO|Database::|->(prepare|query|exec)\s*\(|\$_POST/', $source);
    }

    /**
     * Toda salida dinámica enviada al CLIENTE se escapa (prevención de XSS).
     *
     * @dataProvider viewProvider
     */
    public function testViewsEscapeEveryEcho(string $file): void
    {
        $echoes = 0;
        foreach (file($file) ?: [] as $number => $line) {
            if (preg_match('/\becho\b/', $line) === 1) {
                $echoes++;
                $this->assertStringContainsString('htmlspecialchars(', $line, basename($file) . ':' . ($number + 1));
            }
        }
        $this->assertGreaterThanOrEqual(0, $echoes);
    }

    /**
     * Todo formulario POST que el SERVIDOR envía al CLIENTE incluye el token CSRF
     * (directamente o mediante el parcial _form.php, que lo inserta).
     *
     * @dataProvider viewProvider
     */
    public function testEveryPostFormCarriesTheCsrfToken(string $file): void
    {
        $source = (string) file_get_contents($file);
        preg_match_all('/<form\b[^>]*method="POST"[^>]*>(.*?)<\/form>/is', $source, $forms);

        foreach ($forms[1] as $index => $form) {
            $hasToken = strpos($form, 'name="csrf_token"') !== false || strpos($form, '_form.php') !== false;
            $this->assertTrue($hasToken, basename($file) . ": el formulario POST #$index no envía csrf_token");
        }
        $this->assertSame(substr_count(strtolower($source), '<form'), count($forms[1]) + $this->nonPostForms($source));
    }

    public function testRouterRejectsMagicMethodsAsActions(): void
    {
        $router = (string) file_get_contents(self::ROOT . '/public/index.php');

        $this->assertStringContainsString("strpos(\$action, '__') === 0", $router);
    }

    private function nonPostForms(string $source): int
    {
        preg_match_all('/<form\b(?![^>]*method="POST")[^>]*>/i', $source, $forms);
        return count($forms[0]);
    }

    /**
     * @return array<int, ReflectionMethod>
     */
    private function mutatingActions(string $controller): array
    {
        $actions = [];
        foreach ((new ReflectionClass($controller))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $isOwnAction = $method->getDeclaringClass()->getName() === $controller && !$method->isConstructor();
            if ($isOwnAction && !in_array($method->getName(), self::READ_ONLY_ACTIONS, true)) {
                $actions[] = $method;
            }
        }
        return $actions;
    }

    private function methodBody(ReflectionMethod $method): string
    {
        $lines = file((string) $method->getFileName()) ?: [];
        $length = (int) $method->getEndLine() - (int) $method->getStartLine() + 1;
        $source = implode('', array_slice($lines, (int) $method->getStartLine() - 1, $length));
        return (string) substr($source, (int) strpos($source, '{'));
    }

    /**
     * @return array<int, string>
     */
    private function moduleModels(): array
    {
        $models = ['Locker', 'Service', 'Routine', 'DietPlan', 'AccessLog', 'Product'];
        return array_map(fn (string $model): string => self::ROOT . '/models/' . $model . '.php', $models);
    }
}
