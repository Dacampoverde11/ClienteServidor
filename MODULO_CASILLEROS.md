# 🔐 Módulo Gestionar Casilleros — Grupo #2

Incremento funcional del sistema Gym Cliente-Servidor. Respeta el estilo
arquitectónico **Cliente-Servidor** y el patrón **MVC** existente: el CLIENTE
(navegador) solo envía peticiones HTTP y renderiza HTML; toda la lógica,
validación y acceso a datos ocurre en el SERVIDOR.

## 1. Funcionalidades

| Acción | Método | URL (`index.php?controller=locker&action=…`) |
|---|---|---|
| Listar casilleros + resumen por estado | GET | `index` |
| Formulario nuevo / guardar | GET / POST | `create` / `store` |
| Formulario edición / actualizar | GET / POST | `edit&id=N` / `update` |
| Asignar casillero a un miembro | GET / POST | `assign&id=N` / `assignStore` |
| Liberar casillero ocupado | POST | `release` |
| Eliminar casillero libre | POST | `delete` |

**Reglas de negocio**
- Código único (ej. `A-01`), normalizado a mayúsculas.
- Estados: `available` (Disponible), `occupied` (Ocupado), `maintenance` (Mantenimiento).
- Solo se asigna un casillero *disponible* a un miembro *activo* que no tenga otro casillero.
- El vencimiento debe ser posterior a la asignación; los vencidos se marcan en el listado.
- Un casillero ocupado no se puede eliminar ni cambiar de estado desde "Editar": primero se libera.
- Si se elimina un miembro, su casillero se libera automáticamente (trigger en PostgreSQL ≥ 11).

## 2. Encaje en la arquitectura

```
CLIENTE (navegador)                         SERVIDOR (PHP)                         BD (PostgreSQL)
 views/lockers/*.php  ──HTTP GET/POST──►  public/index.php (router)
   formularios + token CSRF                 └► controllers/LockerController.php
                                                 ├► helpers/LockerValidator.php (valida entrada)
                                                 ├► helpers/CsrfToken.php      (anti-CSRF)
                                                 └► models/Locker.php ──PDO prepare──► tabla lockers
 ◄────────────── HTML / Redirect 302 (patrón PRG) ───────────────┘
```

**Archivos nuevos:** `controllers/LockerController.php`, `models/Locker.php`,
`helpers/LockerValidator.php`, `helpers/CsrfToken.php`, `views/lockers/*`,
`tests/**`, `phpunit.xml.dist`, `docker-compose.yml`, `docker/**`, `.env.example`.

**Archivos existentes modificados (cambios aditivos):**
- `public/index.php`: ruta `locker`; solo invoca métodos públicos; errores genéricos al cliente (corrige además un XSS reflejado previo en "Acción no encontrada").
- `views/layouts/header.php` (menú + mensajes escapados) y `footer.php` (IPs de los nodos).
- `database/schema.sql`: tabla `lockers` + trigger.
- `config/database.php`: credenciales por variables de entorno (mismos valores por defecto); ya no muestra el error de PDO al cliente.
- `public/assets/css/style.css`, `composer.json`, `phpstan.neon`, `.phpcs.xml`, `.github/workflows/ci-cd.yml` (incluyen `helpers/` y validan la tabla `lockers`).

## 3. Ejecución en 2 nodos (simulación con Docker)

| Nodo | IP | Rol |
|---|---|---|
| CLIENTE | `172.28.0.10` | Nginx: punto de acceso del usuario (puerto 8080 del host), reenvía al servidor |
| SERVIDOR | `172.28.0.20` | Apache + PHP 8.3: router, controladores, modelos, vistas |
| BD (del servidor) | `172.28.0.30` | PostgreSQL 16, sin puerto publicado |

```powershell
copy .env.example .env      # editar DB_PASS con una clave propia
docker compose up -d --build
start "http://localhost:8080/index.php?controller=locker&action=index"
```

Evidencias de los dos nodos:
- Pie de página: `Nodo SERVIDOR: 172.28.0.20 | Petición recibida desde: 172.28.0.10`.
- DevTools → Network → Response Headers: `X-Nodo-Cliente: 172.28.0.10`, `X-Nodo-Servidor: 172.28.0.20:80`.
- `docker network inspect gimnasio-cliente-servidor_gym_net` lista las 3 IPs.
- `docker compose logs -f servidor` muestra cada petición llegando desde `172.28.0.10`.
- El servidor **no** es accesible directamente desde el host: solo a través del nodo cliente.

> Las IPs en el pie y en los headers `X-Nodo-*` existen para la evidencia del curso;
> en un despliegue real se deben quitar (revelan la topología interna).

Con dos computadoras reales se usan los scripts existentes `deploy-servidor.sh` /
`deploy-cliente.sh` (ver `DESPLIEGUE_DOS_NODOS.md`), definiendo `DB_HOST`, `DB_USER`
y `DB_PASS` como variables de entorno en el servidor.

## 4. Seguridad (criterios DevSecOps)

| Riesgo (OWASP) | Control en el módulo |
|---|---|
| A03 Inyección SQL | 100 % consultas preparadas; ningún `->query()`; IDs validados como enteros positivos |
| A03 XSS | Toda salida con `htmlspecialchars` (`<script>` se muestra como texto) |
| A01 CSRF | Acciones que modifican datos solo por **POST** con token CSRF de sesión (`hash_equals`); GET → 405 |
| A04 Diseño inseguro | Reglas de negocio en el SERVIDOR + `CHECK`/`UNIQUE` en BD; `UPDATE … WHERE status='available'` evita doble asignación; violaciones UNIQUE concurrentes (SQLSTATE 23505) se muestran como error de formulario |
| A05 Configuración | Cookies `HttpOnly` + `SameSite=Lax`; `expose_php=Off`, `display_errors=Off`, `ServerTokens Prod`, `nosniff`, `X-Frame-Options: DENY`; código de la app propiedad de root (solo lectura para el usuario web); imágenes base con soporte vigente |
| A02/A07 Secretos | Credenciales en `.env` (ignorado por git); errores técnicos solo en el log del servidor |

### Resultados del pipeline (local, mismo criterio que GitHub Actions)

| Verificación | Resultado del módulo Casilleros |
|---|---|
| Sintaxis `php -l` | ✅ sin errores |
| PHPStan nivel 5 | ✅ 0 errores |
| PHPUnit (36 pruebas, 74 aserciones) | ✅ OK — cobertura 98.5 % de líneas (Locker, LockerValidator, CsrfToken) |
| `->query(` sin prepared statements | ✅ 0 en el módulo (los hallazgos restantes son de Member/Class/Payment/Instructor) |
| `echo` sin `htmlspecialchars` en vistas | ✅ 0 en `views/lockers` y `layouts/header.php` (restantes: members/classes/payments) |
| Credenciales hardcodeadas en `config/` | ✅ ninguna |
| `composer audit` | ✅ sin vulnerabilidades conocidas |
| Funciones peligrosas (`eval`, `exec`, `system`, `shell_exec`, `passthru`, `proc_open`, `popen`) | ✅ 0 llamadas reales en el código propio |
| PHPCS PSR-12 | ⚠️ solo "class must be in a namespace" y "side effects" (`require_once`): convención de todo el proyecto, necesaria para el autoloader por nombre de clase |
| Esquema BD | ✅ `\d lockers` en el job `database-tests` |
| TruffleHog (secretos en el historial) | Analiza el rango de commits del push o del pull request |
| Snyk (dependencias) | Se ejecuta solo si el repositorio tiene el secreto `SNYK_TOKEN`; si no, el pipeline deja un aviso |

### Correcciones al pipeline heredado

Al ejecutarlo en GitHub se detectó que varios controles terminaban "en verde" sin analizar nada. Se corrigieron en el commit `ci:` correspondiente:

| Paso | Problema | Corrección |
|---|---|---|
| PHPStan | `composer require` instalaba PHPStan 2 y `phpstan.neon` usaba opciones eliminadas → "Invalid configuration" | Se instalan las versiones de `composer.json` (`composer install`) y se quitaron las 2 opciones obsoletas; ya no se oculta el resultado con `\|\| true` |
| Prepared statements | `grep -r "->query("` sin `--` → `grep: invalid option` | `grep -rn -- "->query("` |
| Funciones peligrosas | Revisaba `vendor/` y confundía `->execute(` de PDO con `exec` | Excluye `vendor/` y solo detecta llamadas a función, no métodos |
| TruffleHog | Checkout superficial → "no base refs succeeded", 0 fragmentos analizados | `fetch-depth: 0` y rango tomado del evento |
| Snyk / `composer audit` | Sin `composer.lock` ni token → "No supported files" / "No installed packages" | Se genera `composer.lock` en CI y se usa `composer audit --locked`; Snyk condicionado a `SNYK_TOKEN` |

Ejecutar localmente sin instalar PHP (con Docker):

```bash
docker run --rm -v "$PWD:/app" -w /app composer:2 sh -c "composer config platform.php 8.1.0 && composer install --ignore-platform-req=ext-pdo_pgsql"
git checkout composer.json   # revierte el ajuste de plataforma
docker run --rm -v "$PWD:/app" -w /app php:8.1-cli vendor/bin/phpunit
docker run --rm -v "$PWD:/app" -w /app php:8.1-cli vendor/bin/phpstan analyse --memory-limit=1G
```

## 5. Guion sugerido para el video (5 min)

1. **0:00–0:40** Arquitectura: `docker compose ps` y `docker network inspect` (IPs .10 cliente, .20 servidor, .30 BD).
2. **0:40–2:30** Demo en el navegador (nodo cliente :8080): crear casillero, código duplicado, asignar a un miembro, liberar, intentar eliminar uno ocupado. Señalar el pie con las IPs y los headers `X-Nodo-*` en DevTools.
3. **2:30–3:00** `docker compose logs servidor`: las peticiones llegan desde `172.28.0.10`.
4. **3:00–4:30** GitHub → Actions: recorrer los jobs (code-quality, security-scan, database-tests, unit-tests, build) y explicar la tabla de la sección 4, incluyendo los dos ⚠️ y por qué no son vulnerabilidades del módulo.
5. **4:30–5:00** Demostrar un control: POST sin token (`error=csrf`) o `<script>` en la ubicación (se muestra escapado).
