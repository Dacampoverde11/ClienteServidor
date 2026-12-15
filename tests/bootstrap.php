<?php

/**
 * Bootstrap de pruebas: carga solo las clases del SERVIDOR que se prueban.
 * No requiere PostgreSQL: las pruebas de integración usan SQLite en memoria.
 */

require_once __DIR__ . '/../vendor/autoload.php';

// Autocarga de helpers y modelos del SERVIDOR (misma convención que public/index.php)
spl_autoload_register(function (string $class): void {
    foreach (['helpers', 'models'] as $dir) {
        $path = __DIR__ . '/../' . $dir . '/' . $class . '.php';
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});
