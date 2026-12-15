# Auditoría de cumplimiento de ADR: estilo Cliente-Servidor

**Proyecto:** Gym Cliente-Servidor (Grupo #2)
**Versión auditada:** `main`, merge commit `035f1ab` (PR #3, `feature/modulos-restantes`)
**Fecha:** 2026-12-14
**Versión editable del informe:** documento "Auditoría de cumplimiento de ADR – Gym Cliente-Servidor" (Claude Docs). Este archivo es su copia en el repositorio.
**Referencia:** "Decisiones arquitectónicas y ADR", UTPL, Parte III: ADR del estilo Cliente-Servidor (CS-001 a CS-006). También se revisan los ADR N-Capas (NC) que aplican al despliegue.

**Alcance:**
- Módulos auditados: Casilleros, Servicios, Rutinas de ejercicios, Dieta semanal, Gestión de accesos y Productos.
- Fuera de alcance: los módulos legados del proyecto base (Miembros, Clases, Pagos, Instructores). Se evalúan aparte, en la sección 4.

## 1. Metodología

Cada ADR se descompuso en reglas verificables. Cada regla se comprobó de tres formas:

1. **Evidencia estática:** el archivo y la línea del código que implementa la regla.
2. **Fitness function automatizada:** una prueba que falla si la regla se rompe. Están en `tests/Architecture/ClientServerArchitectureTest.php` y se ejecutan como paso **bloqueante** del pipeline (`.github/workflows/ci-cd.yml:202`, job *Unit Tests*).
3. **Prueba dinámica de "cliente hostil":** peticiones HTTP manuales contra los nodos desplegados con `docker compose`. Se intentó saltarse el cliente y llamar directamente al servidor. Se siguió la sección *Confirmación* de cada ADR: datos inválidos con token válido, peticiones concurrentes por el último cupo y alcance de red entre nodos.
4. **Resultados del pipeline DevSecOps en `main`:** la corrida de GitHub Actions sobre el merge commit `035f1ab` (sección 2.1).

Escala de resultado: **Cumple**, **Cumple parcialmente** o **No aplica**.

## 2. Resultados de la ejecución (2026-12-14, Docker `php:8.1-cli`)

| Verificación | Resultado |
|---|---|
| `php -l` sobre todo el código | 0 errores de sintaxis |
| PHPUnit (Unit + Integration + Architecture) | **OK: 261 pruebas, 873 aserciones** |
| Suite `Architecture` (fitness functions) | **OK: 105 pruebas, 480 aserciones** |
| PHPStan nivel 5 (`config models controllers helpers`) | **0 errores** |
| PHPCS PSR-12 (archivos nuevos) | Solo PSR1 "namespace" y "side effects", igual que el código base (no bloqueante) |
| Grep del pipeline "prepared statements" | 0 hallazgos en los módulos auditados. 5 en modelos legados (ver sección 4) |
| Grep del pipeline "sanitización de salidas" | 0 hallazgos en las vistas de los módulos auditados |
| Cliente hostil: `GET` sobre 5 acciones de escritura | **405 Method Not Allowed** en las 5 |
| Cliente hostil: `POST` sin token CSRF (delete, stockStore, checkout) | **302 → `error=csrf`**, sin modificar datos |
| Cliente hostil: `?action=__construct` | **404** (el router rechaza métodos mágicos) |
| Cliente hostil con token CSRF **válido** y datos inválidos (`service/store`: precio `-50`, duración `9999`, estado `hacked`, nombre con `<script>`) | **200** con el formulario y 3 errores de campo; el `<script>` vuelve escapado; servicios antes 4, después 4 (sin cambios). El código no es 400/422 (D-7) |
| Concurrencia: producto con stock 1 y **10 peticiones simultáneas** "salida 1" con token válido | **1** éxito (`302 success=stock_updated`), **9** rechazos (`200` "Stock insuficiente"); stock final **0**, nunca negativo |
| Red: host → servidor (`172.28.0.20`) directo | Sin acceso |
| Red: nodo cliente → db (`172.28.0.30:5432`) | **Alcanzable** (confirma D-4) |
| Smoke test de los 7 módulos a través del nodo cliente (`:8080`) | 200 en todos |

### 2.1 Pipeline DevSecOps en `main` (merge commit `035f1ab`, 2026-12-15 02:32 UTC)

| Workflow / job | Resultado |
|---|---|
| CI/CD (run `49447659852`): Code Quality | Éxito. `php -l` limpio, PHPStan OK. PHPCS reporta estilo (no bloqueante) |
| CI/CD: Security Analysis | Éxito. `composer audit`: sin vulnerabilidades. Advertencias de prepared statements y sanitización **solo en código legado** (D-5) |
| CI/CD: Database Schema Validation | Éxito. 12 tablas; las 7 tablas nuevas descritas con `ON_ERROR_STOP` |
| CI/CD: Unit Tests | Éxito. 261 pruebas, 873 aserciones; fitness functions **105/105**; cobertura **99,42 %** de líneas (685/689), 99,02 % de métodos |
| CI/CD: Dependency Check, Build, Notification | Éxito |
| Security Scan (run `49447659861`) | Éxito. TruffleHog: 0 secretos verificados, 0 sin verificar. Snyk omitido (falta `SNYK_TOKEN`) |
| Deploy (run `49447659590`) | Éxito |

Nodos del despliegue verificados con `docker network inspect`:

| Nodo | IP | Expuesto al host |
|---|---|---|
| cliente (nginx) | 172.28.0.10 | Sí, `8080:80` |
| servidor (PHP/Apache) | 172.28.0.20 | No |
| db (PostgreSQL 16) | 172.28.0.30 | No |

## 3. Matriz ADR → regla → evidencia → verificación → resultado

| ADR | Regla verificable | Evidencia en el código (archivo:línea) | Prueba o paso del pipeline que lo confirma | Resultado |
|---|---|---|---|---|
| **CS-001** SSR / cliente delgado | El servidor genera el HTML completo. El cliente no tiene lógica de negocio ni JavaScript de datos. | `controllers/BaseController.php:40` (`render()`); `docker/cliente/nginx.conf:10` (el cliente solo hace `proxy_pass` al servidor) | Smoke test HTTP de los 7 módulos (200) | **Cumple** |
| CS-001 | Las vistas solo presentan datos: no abren PDO, no consultan y no leen `$_POST` | `views/<módulo>/*.php` | `testViewsDoNotAccessData` (`tests/Architecture/ClientServerArchitectureTest.php:156`), una prueba por cada vista | **Cumple** |
| CS-001 | No se usa hidratación ni islas. El ADR de hidratación selectiva no se adoptó porque no hay interactividad rica. | No hay JavaScript de aplicación en `views/` | Revisión manual | **No aplica** (decisión consciente: SSR puro) |
| **CS-002** Contrato REST + OpenAPI + SSE | Existe un contrato versionado (OpenAPI) entre cliente y servidor | El "contrato" es HTML con formularios y el router `?controller=&action=` (`public/index.php:43-73`). No hay API JSON ni OpenAPI. | — | **No aplica / desviación**: el cliente es un navegador que recibe HTML (SSR). OpenAPI tiene sentido solo si aparece un cliente programático. (D-6) |
| CS-002 | Las mutaciones usan el verbo correcto e idempotencia en lecturas: GET solo lee, POST escribe. | `controllers/BaseController.php:50-57` | `testEveryDataModifyingActionRequiresPostAndCsrf` (`:100`); cliente hostil: GET → 405 | **Cumple** |
| CS-002 | Correlación `traceparent` y SSE para progreso | No implementado | — | **No aplica** (no hay operaciones largas ni trazas distribuidas) |
| CS-002 | El router solo despacha a clases y métodos registrados y nunca a métodos mágicos | `public/index.php:43` (lista blanca `$controllers`), `:63`, `:73` | `testRouterRejectsMagicMethodsAsActions` (`:198`), `testEveryModuleIsRegisteredInTheRouter` (`:74`); cliente hostil `__construct` → 404 | **Cumple** |
| **CS-003** Sesión en memoria del servidor con afinidad | — | `controllers/BaseController.php:120-130`: la sesión PHP vive en el nodo servidor | — | **Cumple parcialmente / estado reconocido.** Es exactamente el patrón de CS-003. Funciona porque hay **un solo** nodo servidor. Con 2 o más réplicas haría falta afinidad (sticky) o un almacén compartido. (D-1) |
| **CS-004** Servidor sin estado + JWT corto + refresh rotatorio | Cookies `HttpOnly`, `Secure` y `SameSite` | `controllers/BaseController.php:125-129` (`httponly`, `samesite=Lax`; `secure` si hay HTTPS) | Revisión manual | **Cumple parcialmente.** Se cumplen las flags de cookie. **No** hay JWT ni refresh: el servidor no es *stateless*. La sesión guarda el token CSRF. (D-1) |
| **CS-005** El servidor es la autoridad de validación | Toda entrada se valida en el servidor, aunque el cliente la valide en HTML5 | `helpers/ServiceValidator.php:25`; `helpers/InputValidator.php`; el resto de `helpers/*Validator.php` se invoca desde cada controlador | Suites `tests/Unit/*ValidatorTest.php` (casos con valores fuera de rango, vacíos o inyectados); cliente hostil con token válido y datos inválidos: sin cambios en la BD | **Cumple** (el código HTTP de rechazo no es 400/422, D-7) |
| CS-005 | Toda acción que modifica datos exige POST + token CSRF como **primera instrucción** | `controllers/BaseController.php:50-60`; `controllers/LockerController.php:61` | `testEveryDataModifyingActionRequiresPostAndCsrf` (`:100`, 6 controladores), `testRequireValidPostRejectsNonPostAndChecksCsrfToken` (`:114`); cliente hostil: POST sin CSRF → `error=csrf` | **Cumple** |
| CS-005 | Todo formulario POST que el servidor entrega incluye el token | `views/services/_form.php:12`, `views/services/index.php:67` (igual en los otros módulos) | `testEveryPostFormCarriesTheCsrfToken` (`:186`) | **Cumple** |
| CS-005 | Solo SQL parametrizado (OWASP A03) | `models/Product.php:103-104`; todos los modelos de los módulos usan `prepare()` | `testModuleModelsOnlyUsePreparedStatements` (`:140`), `testControllersDoNotAccessTheDatabaseDirectly` (`:130`); paso de pipeline "Verificar uso de prepared statements" (`ci-cd.yml:92`) | **Cumple** (en los módulos auditados) |
| CS-005 | Toda salida dinámica se escapa (XSS) | `htmlspecialchars` en cada `echo` de `views/<módulo>/` | `testViewsEscapeEveryEcho` (`:168`); paso "Verificar sanitización de salidas" (`ci-cd.yml:102`) | **Cumple** |
| CS-005 | **Esquema de validación compartido** cliente/servidor | Las reglas HTML5 (`views/services/_form.php:16,34,44`: `required`, `maxlength`, `min/max`) se duplican **a mano** en el validador PHP (`helpers/ServiceValidator.php:38-45`) | — | **Cumple parcialmente.** El servidor es la autoridad, pero no hay un esquema único (por ejemplo JSON Schema) del que se generen las dos validaciones. Hay riesgo de deriva. (D-2) |
| CS-005 | Concurrencia sobre el "último cupo": dos peticiones simultáneas no sobrevenden | Stock: UPDATE atómico condicional `stock + :delta_check >= 0` (`models/Product.php:101-104`). Accesos: índice único parcial `uq_access_open_per_member` (`database/schema.sql:255`) y captura de violación (`models/AccessLog.php:19,115`). Casilleros: UPDATE condicional. | `tests/Integration/ProductModelTest.php` (stock nunca negativo), `AccessLogModelTest.php` (el índice rechaza un segundo ingreso abierto); prueba manual con 10 peticiones simultáneas por la última unidad: exactamente 1 éxito, stock final 0 | **Cumple.** La prueba paralela se ejecutó a mano y todavía no corre en el pipeline. (D-3) |
| **CS-006** Inferencia de IA en servidor o dispositivo | — | No hay funciones de IA | — | **No aplica** |
| **NC-001** Tres niveles; solo el nivel web expuesto | Cliente, servidor y BD en nodos separados. Solo el cliente publica un puerto. | `docker-compose.yml:34,51,63` (IPs fijas); `docker-compose.yml:57-58` (solo `8080:80` en el cliente) | `docker compose ps`: `db` y `servidor` sin puertos publicados; prueba de alcance: host → servidor sin acceso, cliente → db:5432 alcanzable | **Cumple parcialmente.** Los niveles están separados y solo hay una entrada. Pero los tres nodos comparten **una** subred (`gym_net`), sin redes segmentadas cliente↔servidor↔datos. (D-4) |
| Separación de capas (MVC dentro del servidor) | Los controladores no ejecutan SQL. Los validadores no dependen de la BD. | `controllers/*Controller.php` (módulos) | `testControllersDoNotAccessTheDatabaseDirectly` (`:130`), `testNewControllersShareTheSecureBaseController` (`:84`) | **Cumple** |
| DevSecOps | Cada incremento pasa por el pipeline: lint, PHPStan, auditoría de dependencias, greps de seguridad, esquema de BD, PHPUnit, fitness functions, TruffleHog y Snyk | `.github/workflows/ci-cd.yml` (jobs en `:13`, `:54`, `:113`, `:182`; esquema de las tablas nuevas en `:176`; fitness functions en `:202`); `.github/workflows/security.yml` | Ejecución en GitHub Actions al hacer push o PR | **Cumple.** Snyk se omite si falta el secreto `SNYK_TOKEN`. |

## 4. Desviaciones (declaradas con honestidad)

| Id | Desviación | ADR | Impacto | Recomendación |
|---|---|---|---|---|
| **D-1** | La sesión vive en la memoria del servidor (`$_SESSION`). Es el patrón de **CS-003**, que el catálogo marca como *reemplazado por CS-004*. No hay JWT ni refresh rotatorio. | CS-003 / CS-004 | Escalar horizontalmente el nodo servidor requiere afinidad o un almacén de sesión compartido (Redis). | Con una réplica es aceptable. Antes de escalar: sesión en Redis, o tokens firmados de vida corta en cookie `HttpOnly`. |
| **D-2** | No hay un esquema de validación compartido. Las restricciones HTML5 y las de PHP se mantienen por separado. | CS-005 | Las reglas pueden divergir. La seguridad no se ve afectada porque el servidor manda. | Definir las reglas una sola vez (constantes del validador) y generar los atributos HTML a partir de ellas. |
| **D-3** | La concurrencia del "último cupo" se garantiza en la BD (UPDATE condicional e índice único) y se comprobó con 10 peticiones paralelas (1 éxito, stock final 0), pero esa prueba se ejecutó **a mano** y no forma parte del pipeline. | CS-005 | Bajo: la invariante la impone PostgreSQL. | Automatizar la prueba paralela como paso del pipeline, contra el contenedor levantado en CI. |
| **D-4** | Los 3 nodos comparten la subred `172.28.0.0/24`. Se comprobó que el nodo cliente alcanza `db:5432`. | NC-001 | El nodo cliente alcanza la BD a nivel de red, aunque no tenga credenciales ni código para usarla. | Usar dos redes: `front` (cliente+servidor) y `back` (servidor+db). |
| **D-5** | Los **módulos legados** del proyecto base no cumplen CS-005:<br>- `MemberController`, `ClassController`, `PaymentController` e `InstructorController` no extienden `BaseController` ni exigen POST + CSRF (por ejemplo, `controllers/MemberController.php:119`, `delete()`).<br>- Hay SQL sin parametrizar con `->query()` en `models/Member.php:25`, `models/Class.php:25`, `models/Instructor.php:25`, `models/Payment.php:31` y `models/Payment.php:97`. | CS-005 | Riesgo de CSRF en las altas, bajas y cambios legados. Las consultas `->query()` son estáticas (sin entrada del usuario), así que hoy no hay inyección, pero violan la regla. El pipeline las reporta como advertencia. | Migrar esos controladores a `BaseController` y ampliar el alcance de las fitness functions a todo el proyecto. Quedan fuera de este incremento porque son código del proyecto base. |
| **D-6** | No hay contrato OpenAPI, SSE ni `traceparent`. | CS-002 | Ninguno mientras el único cliente sea el navegador con SSR. | Adoptarlos si se agrega un cliente móvil o una API JSON. |
| **D-7** | Ante datos inválidos el servidor responde **200** con el formulario y sus errores (o **302** si falla el token CSRF), en lugar del **400/422** que pide la confirmación de CS-005. El rechazo sí ocurre: no se modifican datos. | CS-005 | Bajo para el navegador (patrón PRG de SSR); un cliente programático no podría distinguir éxito de rechazo por el código HTTP. | Devolver `422` al re-renderizar un formulario con errores y `400`/`403` ante un token CSRF inválido. |

## 5. Conclusión

Los seis módulos auditados (Casilleros, Servicios, Rutinas, Dieta semanal, Accesos y Productos) **cumplen las decisiones centrales del estilo Cliente-Servidor**:

- **CS-001:** el servidor renderiza todo y el cliente es delgado.
- **CS-005:** el servidor es la autoridad de validación y de seguridad. Hay POST + CSRF en cada mutación, SQL preparado, salida escapada e invariantes de concurrencia en la BD.
- **NC-001:** se despliegan en nodos separados, y solo el nodo cliente queda expuesto (puerto 8080).

Estas reglas no dependen de una revisión manual. **105 fitness functions** las verifican en cada push, en un paso **bloqueante** del pipeline. Si un incremento futuro rompe el estilo, por ejemplo con una acción de escritura sin CSRF o una vista que consulte la BD, el pipeline falla.

El cumplimiento es **parcial** en estos puntos:

- **CS-003/CS-004 (D-1):** el servidor mantiene la sesión.
- **CS-005 (D-2):** no hay un esquema de validación compartido.
- **NC-001 (D-4):** los nodos comparten una sola subred; el cliente alcanza la BD a nivel de red.

Además, dentro de CS-005, la prueba de concurrencia se ejecutó a mano y no en el pipeline (D-3), y los rechazos usan 200/302 en lugar de 400/422 (D-7). Ninguna de las dos cambia el resultado: los datos quedan protegidos.

En la matriz: de 18 reglas, **11 cumplen**, **4 cumplen parcialmente** (CS-003, CS-004, esquema compartido de CS-005 y NC-001) y **3 no aplican** (hidratación de CS-001, OpenAPI de CS-002 y CS-006). La corrida del pipeline en `main` terminó en verde en los tres workflows.

No aplican CS-002 (no hay API programática) ni CS-006 (no hay IA).

Los módulos legados del proyecto base (D-5) son la deuda principal y se documentan para un incremento posterior.

**Veredicto:** *Cumple con desviaciones documentadas.* No hay desviaciones críticas en el código incorporado.
