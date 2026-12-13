<?php

/**
 * Bootstrap de pruebas: carga solo las clases del SERVIDOR que se prueban.
 * No requiere PostgreSQL: las pruebas de integración usan SQLite en memoria.
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../helpers/CsrfToken.php';
require_once __DIR__ . '/../helpers/LockerValidator.php';
require_once __DIR__ . '/../models/Locker.php';
