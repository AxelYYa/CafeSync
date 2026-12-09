# Seguimiento del desarrollo de CaféSync

Documento de control del proyecto bajo el **Scrum adaptado** del README (§15–§17): backlog priorizado P1/P2, tablero de cuatro estados, registro por sprint, plan y resultados de pruebas, riesgos y bitácora.

> [!IMPORTANT]
> Este archivo registra **solo lo que se verificó**. Un elemento no pasa a *Terminado* ni a *CUMPLIDO* porque el código exista: debe cumplir su criterio de aceptación y contar con una prueba ejecutada (README §15.3). Es un desarrollo individual: no se documentan reuniones, participantes ni aprobaciones que no ocurrieron.

| Dato | Valor |
| :--- | :--- |
| Responsable (todas las funciones) | Axel Espinoza Blanco — desarrollo individual |
| Fecha de corte | 2026-12-08 |
| Sprint actual | **Todos los sprints cerrados** el 2026-12-08. Sprint 6 — Validación y cierre (§3.8) y Sprint 5B — Inventario, tareas y reportes (§3.7) **cerrados**; **desplegado en producción** el 2026-12-08 en Hetzner Cloud: https://178.156.202.185 (§3.9; README §27.12). Entrega de calidad y liberación de la Unidad 4 **terminada** (§3.6). Sprints 2, 3-4 y 5A **cerrados** (§3.3 a §3.5). Versión `0.6.0` (`CHANGELOG.md`) |
| Ramas | Una rama por tarea creada desde `main` e integrada con `--no-ff` (§11) |
| Fuente funcional | `README.md` (especificación v2, 19-oct-2026) |
| Fuente de calidad | **Rúbrica de la Unidad 4** («Avances del proyecto», Desarrollo Web Integral), entregada por el responsable el 2026-12-08; el responsable la conserva fuera del repositorio. Sus 12 criterios específicos y dónde se cumple cada uno están en §5.5. Los criterios RB-01 a RB-20 (§5.4) se tomaron de las instrucciones del responsable para la rúbrica de la Unidad 3. |

### Dónde está documentado cada resultado

| Qué buscas | Apartado |
| :--- | :--- |
| Plan del README frente a lo realizado | §2 |
| Registro de cada sprint (objetivo, tareas, archivos, pruebas, problemas, pendientes, conclusión) | §3 |
| Tipos de prueba exigidos, archivos de prueba, comandos y resultados | §4 |
| Plan de pruebas: objetivo, alcance, criterios de aceptación, herramientas y responsables | §4.0 |
| Casos CP-01 a CP-38 con precondiciones, pasos, esperado, obtenido y estado | §4.5 |
| Relación rúbrica ↔ casos CP ↔ pruebas automatizadas | §4.6 |
| Pruebas manuales del responsable | §4.8 |
| Estado de requisitos RF/RNF, MVP y criterios de la rúbrica | §5 |
| Dónde se cumple cada criterio de la rúbrica de la Unidad 4 | §5.5 |
| Defectos con pasos para reproducir, estado y resolución | §6 |
| Tablero | §7 |
| Decisiones tomadas y pendientes | §8 |
| Riesgos | §9 |
| Bitácora de sesiones | §10 |
| Control de versiones, ramas e historial | §11 |
| Diseño del Sprint 5A (ampliación de catálogo y cobro) | §12 |
| Proceso de liberación, versiones y plan de reversión | README §27.11 y `CHANGELOG.md` |
| Manual de usuario | `MANUAL_USUARIO.md` |

### Convenciones

- **Tablero:** `Pendiente` → `En proceso` → `En revisión/pruebas` → `Terminado`.
- **Estado de un criterio:** **CUMPLIDO** (implementado y comprobado) · **PARCIAL** (existe, falta completar o verificar) · **PENDIENTE** (no implementado) · **BLOQUEADO** (requiere credenciales, permisos o servicios externos no disponibles) · **FUERA DEL ALCANCE** (excluido de la entrega por decisión del responsable; no se presenta como hecho).
- **Severidad de defectos:** Crítico (bloquea P1 o la seguridad) · Alto · Medio · Bajo.

---

## 1. Fotografía del repositorio (2026-11-11)

| Elemento | Estado |
| :--- | :--- |
| PHP / Laravel | PHP 8.2.12 (XAMPP) · Laravel 12.70.0 |
| Paquetes directos | `laravel/sanctum` 4.3.3, `laravel/tinker`, **`twilio/sdk` 8.14.0** (agregado el 2026-11-11 a petición del responsable para Twilio Verify); dev: Pest 3.8.7, Pint 1.30.4, Boost 2.10.3, Sail, Pail |
| Frontend | Blade + Tailwind CSS 4 + JavaScript modular compilado con Vite 7 (`resources/js/modulos/*`) |
| Base de datos | **MySQL 8.0.46** local: base `cafesync` (desarrollo, migrada y con datos de demostración) y `cafesync_pruebas` (suite automatizada). La suite también corre en SQLite en memoria (configuración por defecto de `phpunit.xml`) |
| Correo | SMTP del sandbox de **Mailtrap** en `.env` (pruebas). El SMTP productivo queda pendiente por decisión del responsable |
| Twilio | Twilio Verify integrado con el SDK oficial. `.env` tiene Account SID y Verify Service SID; **API Key y secreto vacíos** hasta regenerarlos (las credenciales anteriores se expusieron) |
| Rutas | 51 rutas; `php artisan route:list` funciona desde `43aa784` |
| Pruebas | 232 pruebas Pest (47 unitarias + 185 de integración), todas pasan en SQLite y en MySQL (§4.7) |
| GitHub CLI | `gh` instalado pero **sin sesión iniciada** → sin PR ni protección de ramas consultables |

### Historial de Git

| Commit | Fecha | Descripción |
| :--- | :--- | :--- |
| `01098eb` · `40b6c0d` · `448cd3b` | 2026-10-19 | Proyecto inicial y README v1/v2 — **último commit en `origin/main`** |
| `f860f40` · `fcaf430` | 2026-11-03 | `feat:` modelo de datos, migraciones, enums y seeders; merge local en `main` (sin PR) |
| `43b2f4d` | 2026-11-10 | `feat:` autenticación por usuario o correo, MFA TOTP, multisesiones y middleware de seguridad |
| `0625b48` | 2026-11-10 | `feat:` recuperación de contraseña por correo, pregunta secreta, SMS y llamada |
| `e677801` | 2026-11-10 | `feat:` POS, KDS por estación, Help Mode, cierre de venta e inventario por receta |
| `cd1f496` | 2026-11-10 | `feat:` reloj checador con PIN, tareas por turno, reporte de ventas y rutas web |
| `6c0c3e8` | 2026-11-10 | `docs:` documento de seguimiento |
| `e4a1de7` | 2026-11-10 | `fix:` Twilio, vencimiento de tokens, `.env.example` para MySQL, excepción de PIN inválido |
| `1d0fd37` | 2026-11-10 | `test:` 106 pruebas de dominio, seguridad y endpoints |
| `ffbf0fa` | 2026-11-10 | `docs:` incremento 1 del Sprint 2 |
| `911abbf` | 2026-11-10 | `feat:` identidad visual, layouts, componentes Blade, páginas de error y traducción al español |
| `983c53b` | 2026-11-10 | `feat:` pantallas de acceso, panel, POS, órdenes, KDS, Help Mode, reloj, tareas y seguridad |
| `d8534d9` | 2026-11-10 | `test:` renderizado y visibilidad por rol de las pantallas |
| `f0c54db` | 2026-11-10 | `docs:` incremento 2 del Sprint 2 |
| `43aa784` | 2026-11-11 | `fix:` activar solo las rutas administrativas del Sprint 2 (D-01, D-15) |
| `5b55a44` | 2026-11-11 | `fix:` errores separados por formulario en seguridad de la cuenta (D-16) |
| `44d8524` | 2026-11-11 | `feat:` administración de usuarios y roles, reporte de asistencias y tokens de pantallas |
| `6412274` | 2026-11-11 | `test:` pruebas unitarias y de administración, protección de rutas y seguridad |
| `9949a22` | 2026-11-11 | `docs:` cierre del Sprint 2, plan de pruebas y estado real en README |
| `74a463f` | 2026-11-11 | `fix:` folio temporal que no cabía en MySQL (D-17) |
| `ded5191` | 2026-11-11 | `feat:` recuperación por SMS y llamada con Twilio Verify (SDK oficial) |
| `20e8093` | 2026-11-11 | `test:` cancelación de órdenes por el empleado (D-09) |

Los hashes de esta tabla son los vigentes después de reescribir el historial el 2026-11-23 (§11.3). `main` local integra el Sprint 2 con el merge `cf23603`; el estado de publicación está en §11.4.

---

## 2. Planificación del README frente a lo realizado

| Sprint (README §17) | Actividades planificadas | Hito verificable | Estado real |
| :--- | :--- | :--- | :--- |
| Semana 1 — Preparación | Entorno, modelo de datos, estaciones, productos, ingredientes, receta de prueba; iniciar acceso y asistencia | Entorno ejecutable, estructura relacional definida y primer acceso validado | Realizado (`f860f40`). Verificado en SQLite y en MySQL (B-01, B-15) |
| **Semana 2 — Acceso y POS** | **Completar roles y reloj checador; registro de órdenes y clasificación por mostrador / Drive-Thru / delivery** | **Una orden puede crearse con sus productos y canal y queda almacenada** | **Hito cumplido con pruebas automatizadas** (§3.3) |
| Semanas 3 y 4 — KDS | Vistas de preparación, filtros por estación, estados, actualización sin recarga | La orden llega a la estación correcta y puede marcarse como lista | **Hito cumplido** (§3.4): medición de tiempo (CP-07) y administración de estaciones |
| Semana 5 — Inventario y tareas | Recetas, cálculo de consumo, cierre de venta con movimientos, checklists | La venta descuenta sin duplicación; checklist persiste | **Hito cumplido** (§3.5 y §3.7): catálogo y recetas (5A); inventario, tareas y reportes (5B) |
| Semana 6 — Validación y cierre | Casos integrales, permisos, errores, ajustes de interfaz, demostración | Versión demostrable y P1 verificados | **Cerrado** (§3.8): P1 verificados con la suite y los scripts E2E; la demostración con dispositivos en red local quedó fuera del alcance por decisión del responsable |

### Diferencia entre lo planificado y el código

Al iniciar el Sprint 2 el repositorio ya tenía, sin commitear, la lógica de negocio de los sprints 3 a 5 (KDS, cierre de venta, inventario, tareas, reportes) y referencias en `routes/web.php` a 11 controladores de administración inexistentes. Durante el Sprint 2 se les dio interfaz a esos módulos operativos y se probaron.

**Cómo se resuelve sin perder el planteamiento original:**

- El trabajo adelantado se conserva y queda marcado como **adelantado** en el tablero (§7). Sus hitos se declaran cumplidos en el sprint que les corresponde, después de completar lo que falta (medición del KDS, pantallas de administración).
- Las rutas de administración de sprints posteriores se **comentaron en `routes/web.php` con su sprint asignado** (`43aa784`) y se habilitarán al crear sus controladores. Así `route:list` funciona y el menú no enlaza pantallas inexistentes.
- A partir de este punto solo se desarrolla lo del sprint en curso.
- **Al cierre del Sprint 6** todas las rutas comentadas tienen su controlador y se quitó el bloque de rutas planificadas de `routes/web.php`.

---

## 3. Registro por sprint

### 3.1. Sprint 0 — Especificación

| Campo | Registro |
| :--- | :--- |
| 1. Objetivo | Documentar problema, alcance, requisitos, modelo de datos y plan. |
| 2. Planificado | Documento de proyecto (README). |
| 3. Realizado | Proyecto Laravel inicial; README v1 y v2. |
| 4. Funcionalidades | — |
| 5. Archivos | `README.md` |
| 6. Pruebas | No aplica. |
| 7. Problemas | — |
| 8. Pendientes | Enlace o capturas de Figma (README §18.4); confirmar los puntos abiertos de §11. |
| 9. Evidencia | Commits `01098eb`, `40b6c0d`, `448cd3b` (2026-10-19). |
| 10. Conclusión | Terminado. |

### 3.2. Sprint 1 — Preparación (Semana 1)

| Campo | Registro |
| :--- | :--- |
| 1. Objetivo | Entorno ejecutable, estructura relacional definida y primer acceso validado. |
| 2. Planificado | Configurar entorno; revisar modelo de datos; definir estaciones, productos, ingredientes y receta de prueba; iniciar acceso y asistencia (T-01). |
| 3. Realizado | Migraciones del DER, 9 enums, 15 modelos con PK del diccionario, factories, seeders de demostración, Sanctum, `PinService`. |
| 4. Funcionalidades | Esquema de datos completo con restricciones; datos base (2 roles, 4 usuarios con PIN, 3 estaciones, 11 ingredientes, 8 productos con receta, 2 turnos, 4 plantillas de tareas). |
| 5. Archivos | `database/migrations/2026_10_20_00000{1..5}_*.php`, `app/Enums/*`, `app/Models/*`, `database/seeders/*`, `database/factories/*`, `app/Services/PinService.php`, `config/auth.php`, `config/sanctum.php`. |
| 6. Pruebas | Migraciones ejecutadas en SQLite. Sin pruebas automatizadas en ese momento; las del modelo se agregaron en el Sprint 2 (§4.4). |
| 7. Problemas | SQLite en lugar de MySQL (D-05); merge sin PR ni `push` (D-06). |
| 8. Pendientes | Verificar migraciones y seeders en MySQL; documentar las ampliaciones del diccionario en el README (realizado en el cierre del Sprint 2, README §23.16). |
| 9. Evidencia | Commit `f860f40` (2026-11-03); `php artisan migrate:status` con 7 migraciones ejecutadas. |
| 10. Conclusión | Hito cumplido en SQLite. Queda abierta la verificación en MySQL (B-15). |

### 3.3. Sprint 2 — Acceso y POS (Semana 2) · revisión de cierre

| Campo | Registro |
| :--- | :--- |
| 1. Objetivo | **Completar roles y reloj checador; desarrollar el registro de órdenes y la clasificación por canal.** Hito: *una orden puede crearse con sus productos y canal y queda almacenada*. Se integran aquí los requisitos de acceso de la rúbrica (autenticación, MFA, multisesiones, recuperación, tokens, autorización, OWASP). |
| 2. Planificado | T-02 (acceso por roles y asistencia) y T-03 (POS), más los requisitos de acceso y seguridad de la rúbrica. |
| 3. Realizado | **Incremento 1** (2026-11-10): commit del backend existente en 4 commits semánticos; corrección de configuración; 106 pruebas. **Incremento 2** (2026-11-10): sistema visual, layouts, 17 vistas operativas, páginas de error, JS modular y traducción `es`. **Incremento 3** (2026-11-11): administración de usuarios y roles, reporte de asistencias, tokens de pantallas, rutas por sprint, errores por formulario y 47 pruebas unitarias. **Incremento 4** (2026-11-11): base MySQL, suite completa en MySQL, prueba de concurrencia del cierre de venta, correo por SMTP de Mailtrap, SMS y llamada con Twilio Verify y confirmación de D-09. |
| 4. Funcionalidades | **Acceso:** login por usuario o correo, bloqueo por intentos, logout seguro, MFA TOTP con códigos de recuperación, multisesiones con cierre remoto, recuperación por correo, pregunta, SMS y llamada, tokens Sanctum con permisos y vencimiento. **Roles:** alta y edición de usuarios, cambio de rol, activación y desactivación (cierra sesiones y revoca tokens), protección `rol:gerente`. **Reloj checador:** registro con PIN y hora del servidor, teclado táctil, historial por periodo y empleado con jornadas y horas. **Recuperación telefónica:** Twilio Verify genera, envía y valida el código por SMS o llamada. **POS:** catálogo táctil por estación, canal de origen, orden con precio del servidor, listado de órdenes con entrega, cierre y cancelación. |
| 5. Archivos | Controladores: `app/Http/Controllers/Auth/*`, `Cuenta/*`, `Admin/UsuarioController.php`, `Admin/AsistenciaReporteController.php`, `Admin/TokenApiController.php`, `PosController.php`, `OrdenController.php`, `AsistenciaController.php`, `DashboardController.php`. Servicios: `app/Services/Mfa/*`, `Sesiones/*`, `Recuperacion/*`, `Usuarios/UsuarioService.php`, `Asistencia/*`, `Ventas/OrdenService.php`. Middleware: `app/Http/Middleware/*`. Vistas: `resources/views/auth/*`, `cuenta/*`, `admin/usuarios/*`, `admin/asistencias/*`, `admin/tokens/*`, `pos/*`, `asistencia/*`, `dashboard/*`, `components/*`, `errors/*`. Otros: `routes/web.php`, `routes/api.php`, `config/services.php`, `config/sanctum.php`, `.env.example`, `lang/es/*`, `resources/css/app.css`, `resources/js/*`. |
| 6. Pruebas | **217 pruebas pasan, 0 fallan** (650 aserciones) en SQLite **y en MySQL**: 47 unitarias y 170 de integración. Detalle en §4. Pasan CP-01, CP-02 (rutas del Sprint 2), CP-03, CP-04, CP-05 y CP-13; CP-10 pasa además con 6 procesos concurrentes en MySQL. |
| 7. Problemas y solución | D-01/D-15 (rutas a controladores inexistentes): rutas separadas por sprint. D-16 (un error se repetía en varios formularios): *error bags*. Usuarios con punto en el nombre rechazados por `alpha_dash`: se cambió a una expresión que acepta letras, números, punto, guion y guion bajo. Una prueba de sesiones no enviaba cookies: se usó `withCredentials()` y se reinició el singleton `StartSession`. Edge headless recorta a 390 px pero usa 496 px de viewport: las capturas de celular se toman a 500 px. **D-17:** en MySQL ninguna orden se guardaba porque el folio temporal medía 40 caracteres en una columna de 30; SQLite no lo detectaba. Se corrigió y desde entonces la suite se ejecuta también en MySQL. `composer require` quedó detenido en sus scripts posteriores: se detuvo el proceso y se regeneró el lock con `composer update --lock --no-scripts`. |
| 8. Pendientes | (a) ~~MySQL local~~ — resuelto. (b) Correo: el SMTP de Mailtrap aceptó un envío real; falta confirmar la bandeja (M-07) y configurar el SMTP productivo (pendiente por decisión del responsable). SMS y llamada — BLOQUEADOS hasta regenerar la API Key de Twilio (M-08). (c) `push`, PR y protección de `main` — BLOQUEADO por `gh auth login` (B-31). (d) Verificaciones manuales M-01 a M-08 (§4.8). (e) ~~D-09~~ — resuelto: el empleado puede cancelar órdenes no cerradas. (f) Actualizar componentes Symfony con avisos de seguridad (D-18), pendiente de aprobación. |
| 9. Evidencia | §4.5 (CP), §4.6 (matriz rúbrica ↔ pruebas), §4.7 (ejecuciones). Commits `43b2f4d` … `6412274`. |
| 10. Conclusión | **Objetivo y hito del Sprint 2 cumplidos con pruebas automatizadas.** El cierre formal queda **en revisión** hasta que el responsable ejecute las verificaciones manuales de §4.8. Los pendientes (b), (c) y (f) dependen de acciones externas o de una aprobación; no impiden el flujo del sprint, pero deben resolverse antes del Sprint 6. **Cierre (2026-11-23):** el responsable indicó continuar con el desarrollo. El Sprint 2 se **cierra con el hito cumplido** y estos pendientes **trasladados al Sprint 3-4**, sin marcarlos como aprobados: verificaciones manuales M-01 a M-08, regeneración de la API Key de Twilio, SMTP productivo, actualización de Symfony (D-18) y publicación en GitHub (§11.4). Integración en `main`: merge `cf23603`. **Cierre formal (2026-12-08):** el responsable ejecutó M-01 a M-08 y todas pasan (M-05 con la verificación en dos pasos por correo; M-08 con SMS, tras retirar la llamada). D-18 corregido, API Key de Twilio regenerada y `main` publicado. Queda solo el SMTP productivo, que el responsable dejó para después. **Sprint 2 cerrado.** |

### 3.4. Sprints 3 y 4 — KDS (revisión de cierre)

| Campo | Registro |
| :--- | :--- |
| 1. Objetivo | README §17: *desarrollar vistas de preparación, filtros por estación, estados de orden y mecanismo de actualización sin recarga manual.* Hito: **la orden llega a la estación correcta y puede marcarse como lista.** |
| 2. Planificado | T-05 (pantallas KDS por zona) y T-06 (Help Mode). Lo que falta, porque la lógica y las pantallas operativas se adelantaron en el Sprint 2 (§2): (1) administración de estaciones (B-36); (2) medición del tiempo envío → visualización, CP-07 y RNF-01 (B-23); (3) prueba de reconexión, CP-14 (B-28); (4) pendientes trasladados del Sprint 2. |
| 3. Realizado | 2026-11-23: preparación del flujo de ramas y cierre documental del Sprint 2 (rama `docs/flujo-ramas-y-cierre-sprint-2`). **B-36 administración de estaciones** (rama `feature/kds-administracion-estaciones`). **B-23 medición del tiempo del KDS** (rama `test/kds-medicion-tiempo`). **B-28 prueba de falla de red** (rama `test/kds-reconexion`). **D-19 recuperación inmediata al volver la red** (rama `fix/kds-recuperacion-inmediata`). **Flujo de preparación en navegador real** (rama `test/kds-flujo-preparacion`). |
| 4. Funcionalidades | **Estaciones:** el gerente crea, renombra, describe, activa y desactiva zonas de preparación. La lista muestra productos activos y pendientes de cada pantalla KDS. No se puede desactivar una estación con pendientes en órdenes en curso; al desactivarla, sus productos salen del POS y su pantalla de la lista del KDS. Las estaciones no se borran, para conservar el historial de lo vendido. **Medición del KDS:** script reproducible que abre la pantalla real en Edge y mide cuánto tarda una orden del POS en aparecer. |
| 5. Archivos | `.github/pull_request_template.md`; `app/Http/Controllers/Admin/EstacionController.php`, `app/Services/Catalogo/EstacionService.php`, `resources/views/admin/estaciones/*`, `routes/web.php`, `resources/js/modulos/formularios.js`; `tests/Feature/Http/Controllers/Admin/EstacionControllerTest.php`, `tests/Feature/Http/Middleware/EnsureRoleTest.php`; `tests/Rendimiento/escenario-kds.mjs`, `tests/Rendimiento/medir-kds.mjs`, `tests/Rendimiento/probar-reconexion-kds.mjs`, `tests/Rendimiento/probar-flujo-kds.mjs`; `SEGUIMIENTO.md`, `README.md` |
| 6. Pruebas | `EstacionControllerTest` (9) y 6 casos nuevos en `EnsureRoleTest`. Suite: **232 pasan** en SQLite y en MySQL (§4.7). **CP-07:** 2 series (20 y 30 órdenes), 50 de 50 visibles en menos de 1 s; p95 828 ms y 821 ms (§4.5). **CP-14:** 6 de 6 verificaciones pasan; la recuperación tras 6 s sin red tardó 4.6 s por la espera creciente entre reintentos (D-19); tras la corrección, 267–290 ms. **Flujo de preparación (hito del sprint):** 7 de 7 verificaciones en Edge real. |
| 7. Problemas y solución | D-19: la pantalla tardaba hasta ~6 s en recuperarse al volver la red; se corrigió escuchando `online`/`offline` (~0.3 s). D-20: los scripts de navegador fallaban o dejaban Edge abierto; se corrigió terminando solo los procesos del perfil de prueba, después de descartar un intento con `taskkill /T` que no alcanzaba al navegador real. Conteo N+1 en la lista de estaciones: se reemplazó por un `withCount`. El filtro que quitó la coautoría también reescribió los dos commits del Sprint 1 que ya estaban en `main`; la rama del Sprint 2 se reacomodó sobre el `main` real con `git rebase --committer-date-is-author-date` y se comprobó que el árbol final es idéntico (§11.3). |
| 8. Pendientes | Repetir CP-07 y CP-14 con dispositivos en red local y los trasladados del Sprint 2. |
| 9. Evidencia | Merges en `main`: `b0eee18` (estaciones), `147eb66` (medición), `72977c1` (reconexión), `32de233` (D-19), `9123876` y `7027ffa` (D-20), `5472137` (flujo de preparación) (§11.2). Resultados en §4.5 (CP-06, CP-07, CP-08, CP-14) y §4.7. Suite final en `main`: **232 pasan en SQLite y en MySQL** (2026-11-23). |
| 10. Conclusión | **Hito cumplido:** *la orden llega a la estación correcta y puede marcarse como lista*. Lo demuestran las pruebas automáticas (CP-06, `KdsControllerTest`, `PreparacionServiceTest`) y Edge real (`probar-flujo-kds.mjs`: los botones «Iniciar» y «Marcar lista» persisten). Actualización sin recarga en menos de 1 s (CP-07, p95 ≈ 0.83 s) y recuperación ante falla de red sin duplicados (CP-14). Pendiente de este sprint: repetir CP-07 y CP-14 con la caja y las pantallas en dispositivos distintos de la red local. Se mantienen los trasladados del Sprint 2. **El cierre formal y el inicio del Sprint 5 quedan a confirmación del responsable.** **Cierre (2026-12-08):** el responsable continuó con el Sprint 5 y aprobó las pruebas manuales del Sprint 2; el Sprint 3-4 se **cierra** con su hito cumplido. La repetición de CP-07 y CP-14 con dispositivos en red local se traslada al Sprint 6 (B-24). |

### 3.5. Sprint 5A — Catálogo, personalización y cobro (planificado el 2026-11-25)

| Campo | Registro |
| :--- | :--- |
| 1. Objetivo | Convertir el POS en un punto de venta real: catálogo profesional con tamaños, recetas por tamaño, personalización por producto, comentario por renglón, combos y cajas, y **cobro al tomar la orden** (efectivo o tarjeta con terminal independiente). Hito: *una orden personalizada se cobra, descuenta exactamente los insumos de lo configurado y su comanda detallada aparece en el KDS desde que se captura.* |
| 2. Planificado | Ampliación de alcance aprobada por el responsable el 2026-11-25 (§12). Backlog B-50 a B-58 (§7), cada tarjeta en su propia rama. Incluye la administración de productos y recetas que ya era del Sprint 5 (antes B-37). |
| 3. Realizado | 2026-11-25: planificación y diseño (rama `docs/plan-sprint-5a`). **B-51 modelo de datos** (rama `feature/catalogo-modelo-datos`). **B-52 cálculo del renglón** (rama `feature/catalogo-calculo-renglon`). 2026-12-07: **B-53 catálogo de demostración** (rama `feature/catalogo-semilla`). 2026-12-08: **B-54 POS con orden abierta y personalización** (rama `feature/pos-orden-abierta`). 2026-12-08, ampliación pedida por el responsable: **B-55 cobro**, **B-59 ticket imprimible o en PDF**, **B-60 apertura y cierre de caja**, **B-61 respaldos** y **B-62 integración continua** (rama `feature/pos-cobro`). **B-56 comanda detallada en el KDS** (rama `feature/kds-comanda-detallada`). **B-57 administración del catálogo** (rama `feature/admin-catalogo`). **B-58 prueba integral en Edge real** (rama `test/pos-flujo-navegador`). |
| 4. Funcionalidades | **B-51:** 12 tablas nuevas y columnas nuevas en `productos`, `recetas`, `detalle_recetas`, `ordenes` y `detalle_ordenes` (README §23.17); 8 enums; 10 modelos nuevos y 6 ampliados; 6 factories. **B-52:** servicio de dominio `CalculadoraRenglon` que valida la personalización (compatibilidad, exclusiones, opción única, límites de cantidad, piezas de caja, ingredientes removibles, sustitución en combos) y calcula precio base, extras, consumo exacto de insumos y alérgenos; `ResultadoRenglon` inmutable. **B-53:** catálogo completo de la especificación con semillas organizadas e idempotentes: 4 estaciones (nueva: Mostrador y vitrina), 27 categorías, 109 productos, 258 presentaciones, 231 recetas por tamaño, 134 insumos con 6 alérgenos, 32 grupos con 143 opciones, 2 plantillas de combo, 3 cajas de panadería y Bocados CaféSync, 7 especialidades relacionadas sin duplicarse; 13 ilustraciones SVG propias y enum `IlustracionProducto`; `Producto::urlImagen()`; la receta activa de un producto es la de su presentación predeterminada, para que el POS actual siga funcionando (README §5.5). |
| 5. Archivos | `database/migrations/2026_11_25_*` (5), `app/Enums/{TipoProducto,CompatibilidadLeche,TemperaturaProducto,TamanoBebida,TipoGrupoModificador,AccionModificador,MetodoPago,EstadoPago}.php`, `app/Models/{Categoria,Alergeno,Presentacion,GrupoModificador,OpcionModificador,OpcionIngrediente,PlantillaCombo,ComponenteCombo,DetalleOrdenModificador,Pago}.php` y ampliación de `Producto`, `Ingrediente`, `Receta`, `DetalleReceta`, `DetalleOrden`, `Orden`; `database/factories/*`; `tests/Unit/Enums/CatalogoEnumsTest.php`, `tests/Feature/Models/*`; `app/Services/Catalogo/{CalculadoraRenglon,ResultadoRenglon}.php`, `tests/Feature/Services/Catalogo/CalculadoraRenglonTest.php`; B-53: `database/seeders/{SemillaCatalogo,CatalogoSeeder,InsumosSeeder,ModificadoresSeeder,BebidasSeeder,AlimentosSeeder,PanaderiaSeeder}.php`, `app/Enums/IlustracionProducto.php`, `app/Models/Producto.php`, `public/images/ilustraciones/*.svg` (13), `tests/Feature/Seeders/CatalogoSeederTest.php`, `tests/Unit/Enums/CatalogoEnumsTest.php`, `tests/Rendimiento/{escenario-kds,medir-kds,probar-flujo-kds}.mjs` (producto por omisión: Latte Clásico); `SEGUIMIENTO.md`, `README.md` |
| 6. Pruebas | B-51: 17 pruebas nuevas (4 unitarias, 13 de integración). Suite: **249 pasan** en SQLite y en MySQL. Ciclo de migraciones (aplicar, revertir las 5, volver a aplicar) verificado en MySQL `cafesync_pruebas`. B-52: 16 pruebas; los dos ejemplos de la especificación dan **$92** y **$125** con el consumo calculado a mano. Suite: **265 pasan** en SQLite y en MySQL. B-53: 6 pruebas de integración (474 aserciones) sobre el catálogo sembrado —receta en cada presentación vendible, tres tamaños con cantidades crecientes, idempotencia sin tocar existencias, leche requerida/opcional/no aplica, sin leche ni espresso en refrescantes, sin «sin hielo» en frappés y granizados, Queso Fundido único, especialidades, ilustraciones, los ejemplos de $92 y $125 con los datos reales, combo con mejora de bebida ($107) y caja de 6 donas— y 1 unitaria del enum de ilustraciones. Semilla ejecutada dos veces en MySQL `cafesync_pruebas` sin cambios en los conteos. Suite: **272 pasan** (1272 aserciones) en SQLite y en MySQL. B-54 a B-62: ver §4.4 y §4.7. **Cierre del sprint:** 315 pruebas en SQLite (1643 aserciones) y 314 + 1 omitida en MySQL; CI de GitHub en verde; `probar-flujo-pos.mjs` 10/10 en Edge real; los scripts del KDS siguen pasando (7/7, 5/5 bajo 1 s con p95 882 ms, 6/6). |
| 7. Problemas y solución | D-22: un nombre automático de llave foránea excedía 64 caracteres en MySQL (se nombró explícitamente). D-23: al revertir la migración fallida se usó `--step=5` sin revisar `migrate:status` y se revirtieron dos migraciones anteriores en la base de desarrollo (§6). `attach()` con atributos distintos por fila genera un `INSERT` inválido: la prueba se corrigió. En B-54 el POS retomaba una orden del flujo anterior (corregido con prueba). En B-55 un reemplazo de texto del asistente dañó dos vistas (detectado por las pruebas antes del commit). En B-58 los scripts del KDS dejaron de encontrar la estación porque el POS ya no agrupa por estación: la tarjeta del producto ahora la indica (`data-estacion`). |
| 8. Pendientes | Prueba manual M-09 (administración del catálogo) por el responsable. ~~Regenerar la base de desarrollo~~ (hecho por el responsable el 2026-12-08). La captura en una sola petición (`POST /pos/ordenes`) se conserva solo para los scripts del KDS; se retira al actualizarlos en B-58. |
| 9. Evidencia | §4.7 (ejecuciones del 2026-11-25, 2026-12-07 y 2026-12-08); merges en `main` en §11.2. |
| 10. Conclusión | **Hito cumplido y sprint cerrado (2026-12-08):** *una orden personalizada se cobra, descuenta exactamente los insumos de lo configurado y su comanda detallada aparece en el KDS desde que se captura*. Lo demuestran las pruebas automáticas (`PosOrdenControllerTest`, `PosCobroTest`, `KdsComandaTest`) y `probar-flujo-pos.mjs` en Edge real (10/10). Además se entregaron las ampliaciones pedidas por el responsable: ticket en PDF, caja, respaldos y CI. Queda M-09 para el responsable. |

### 3.6. Entrega de calidad y liberación de la Unidad 4 (2026-12-08)

| Campo | Registro |
| :--- | :--- |
| 1. Objetivo | Cubrir los criterios de pruebas, liberación y documentación de la rúbrica de la Unidad 4 (§5.5) antes de iniciar el Sprint 5B. El despliegue queda fuera por indicación del responsable y se hará en el Sprint 5B (B-64). |
| 2. Planificado | Pedido del responsable el 2026-12-08 («Haz todo a excepción del despliegue»): logging y monitoreo, pruebas E2E de acceso y recuperación, cobertura en la CI, proceso de liberación (versionado, CHANGELOG, lista de verificación, estrategia de despliegue y reversión), casos de prueba con precondiciones y pasos, defectos con pasos para reproducir y manual de usuario. Tarjetas B-65 a B-71 (§7). |
| 3. Realizado | **B-65 bitácora de seguridad y monitoreo** (rama `feature/monitoreo-logging`). **B-66 E2E de acceso y recuperación** (rama `test/e2e-acceso`). **B-67 cobertura en la CI y flujo de liberación** (rama `feature/ci-cobertura-y-liberacion`). **B-68 casos y defectos** (rama `docs/casos-y-defectos`). **B-69 proceso de liberación** con mínimo de cobertura (rama `feature/proceso-liberacion`). **B-70 manual de usuario** (rama `docs/manual-usuario`). **B-71 plan de pruebas y matriz de la rúbrica** (rama `docs/seguimiento-unidad-4`). |
| 4. Funcionalidades | **Monitoreo:** tabla `eventos_seguridad` y canal de log `seguridad` (archivo diario, 90 días) con inicios y cierres de sesión, accesos fallidos, bloqueos, MFA fallido, recuperaciones y accesos denegados, sin contraseñas ni códigos; depuración automática de eventos de más de 180 días (`model:prune`); logs de la aplicación diarios (`LOG_STACK=daily`); pantalla «Monitoreo» del gerente con versión, base de datos, último respaldo, errores del día, alertas de seguridad y operación del día; ruta de salud `/up`. **CI:** cobertura de `app/` con pcov en el resumen de cada ejecución, reporte HTML como artefacto y mínimo de 85 %. **Liberación:** versionado semántico, `CHANGELOG.md`, `release.yml` (al subir una etiqueta `vX.Y.Z` ejecuta la CI y publica el Release con sus notas y un paquete), lista de verificación, estrategia de despliegue y plan de reversión (README §27.11). **Documentación:** casos CP-01 a CP-34 (§4.5), defectos D-01 a D-30 con pasos para reproducir (§6), plan de pruebas (§4.0), matriz de la rúbrica (§5.5) y `MANUAL_USUARIO.md`. |
| 5. Archivos | `database/migrations/2026_12_08_162930_create_eventos_seguridad_table.php`, `app/Enums/TipoEventoSeguridad.php`, `app/Models/EventoSeguridad.php`, `app/Services/Monitoreo/{BitacoraSeguridad,EstadoSistema}.php`, `app/Http/Controllers/Admin/MonitoreoController.php`, `resources/views/admin/monitoreo.blade.php`, `config/logging.php`, `config/app.php` (`version`), `routes/web.php`, `routes/console.php`; ganchos en `LoginController`, `RecuperacionPasswordService` y `EnsureRole`; `tests/Feature/Http/Controllers/Admin/MonitoreoTest.php`; `tests/Rendimiento/probar-acceso.mjs`; `.github/workflows/{ci,release}.yml`; `CHANGELOG.md`; `MANUAL_USUARIO.md`; `README.md` (§27.10, §27.11, §28.6); `SEGUIMIENTO.md` |
| 6. Pruebas | `MonitoreoTest` (5). Suite: **320 pasan** en SQLite (1672 aserciones) y **319 pasan y 1 se omite** en MySQL (1666 aserciones); 47 unitarias. `probar-acceso.mjs` **14/14** en Edge real. CI de GitHub en verde con cobertura de **90.4 %** sobre el mínimo de 85 %. `composer audit` y `npm audit --omit=dev` sin avisos (§4.7). |
| 7. Problemas y solución | D-28: una prueba de la bitácora dependía del orden de las claves JSON en MySQL. Al redactar el manual se encontró D-29 (una orden cobrada que aún no está lista no se puede revertir desde la interfaz), registrado como abierto. La CI avisaba que `actions/upload-artifact@v4` usa Node 20: se actualizó a v7. El PHP local (XAMPP) no tiene pcov ni Xdebug, así que la cobertura se mide en la CI. |
| 8. Pendientes | Al cierre de esta entrega: despliegue (B-64), D-29, protección de `main` (§8.2-12) y M-09. **Resueltos en los Sprints 5B y 6 (§3.7, §3.8):** D-29 corregido (B-72); B-64 desplegado en Hetzner Cloud (§3.9); la protección de `main` y M-09 quedaron fuera del alcance por decisión del responsable. |
| 9. Evidencia | Merges en `main`: `2511c7d` (monitoreo), `fddbd3a` (E2E de acceso), `930c9c4` (cobertura y flujo de liberación), `cea3950` (casos y defectos), `5111500` (proceso de liberación), `40bcc27` (manual) (§11.2). Ejecuciones de la CI `48180525499` (primera medición de cobertura) y `48181835051` (con el mínimo de 85 %). Releases `v0.1.0`, `v0.2.0`, `v0.4.0` y `v0.5.0` en GitHub (flujo «Liberación» `48204134967`). §4.7. |
| 10. Conclusión | **Terminada, salvo el despliegue** (completado después, §3.9). Cada criterio de la rúbrica de la Unidad 4 tiene su evidencia en §5.5; «Despliegue en producción» queda pendiente para el Sprint 5B y «Monitoreo y logging» está implementado, pero todavía no en un entorno de producción. |

### 3.7. Sprint 5B — Inventario, tareas y reportes (cerrado el 2026-12-08)

| Campo | Registro |
| :--- | :--- |
| 1. Objetivo | README §17, semana 5: inventario administrativo (ingredientes, entradas, salidas, ajustes, alertas) y tareas por turno (plantillas, asignación, recurrencia y revisión del gerente); además, los reportes de inventario y de tiempos de preparación pedidos por el responsable. |
| 2. Planificado | B-38 (ingredientes y movimientos), B-39 (plantillas y asignación de tareas), B-30 (recurrencia y revisión, P2), B-72 (D-29). Agregados por el responsable el 2026-12-08: **B-63 reportes de inventario y de tiempos de preparación** y **B-64 despliegue sin costo o con el menor costo posible**. El mismo día el responsable indicó cerrar los sprints restantes dejando fuera el despliegue (§8.1). |
| 3. Realizado | **B-38** (rama `feature/inventario-administracion`), **B-39 y B-30** (rama `feature/tareas-asignacion`), **B-63** (rama `feature/reportes`, junto con el reporte de ventas del Sprint 6), **B-72 / D-29** (rama `fix/revertir-orden-cobrada`). **B-64:** primero quedó fuera del alcance; el mismo día el responsable aportó un servidor y se desplegó (§3.9). |
| 4. Funcionalidades | **Ingredientes:** alta con unidad base (g, ml o unidades), existencia inicial registrada como entrada, edición de nombre, mínimo y estado (la unidad no cambia), búsqueda y filtro de alertas. **Inventario:** entradas, salidas y ajustes con conversión de la unidad capturada (kg → g, l → ml), motivo obligatorio en ajustes, saldo nunca negativo, historial filtrable por insumo, tipo y fechas, y alerta de reabastecimiento. **Tareas:** plantillas con título único; asignación a empleado, turno o estación con fecha límite y repetición diaria de hasta 14 días; lista con quién y cuándo completó cada tarea y reapertura por el gerente. **Reporte de operación:** por insumo, entradas, salidas, consumo, merma, ajustes y reversiones del periodo con su existencia; tiempos de preparación (promedio, mediana, máximo, por canal y por día). **D-29:** el gerente revierte con reembolso una orden cobrada que aún no se cierra desde su detalle. |
| 5. Archivos | `app/Http/Controllers/Admin/{IngredienteController,MovimientoInventarioController,PlantillaTareaController,AsignacionTareaController,ReporteOperacionController}.php`, `app/Services/Reportes/ReporteOperacionService.php`, `resources/views/admin/{ingredientes,inventario,plantillas,asignaciones}/*.blade.php`, `resources/views/admin/reportes/operacion.blade.php`, `resources/views/components/layouts/app.blade.php` (menú), `routes/web.php`, `app/Http/Controllers/OrdenController.php` y `resources/views/pos/orden.blade.php` (D-29); pruebas `tests/Feature/Http/Controllers/Admin/{InventarioAdminTest,TareasAdminTest,ReportesTest}.php` y `PosCobroTest.php` |
| 6. Pruebas | `InventarioAdminTest` 8/8, `TareasAdminTest` 6/6, `ReportesTest` 5/5 (2 de operación y 3 de ventas, compartidas con el Sprint 6) y la prueba de D-29 en `PosCobroTest` (8/8). Suite al cierre: **340 pasan** en SQLite (1790 aserciones); **339 pasan y 1 se omite** en MySQL (1784 aserciones; la omitida es la restauración de `RespaldoTest`, §4.4); **47 unitarias** (§4.7). |
| 7. Problemas y solución | El formulario de movimientos armaba la dirección con JavaScript en línea, que la CSP prohíbe: se cambió a una ruta fija `POST admin/inventario` con el insumo como campo. La vista de D-29 usaba el pago sin cargarlo y la aplicación prohíbe la carga diferida fuera de producción: se agregó `pago` a la carga del detalle. Pint ordenó las importaciones de `ReportesTest`. |
| 8. Pendientes | Ninguno. El despliegue (B-64) se completó en §3.9. |
| 9. Evidencia | Merges en `main`: `2eb4952` (inventario), `205f5ca` (tareas), `b594c67` (reportes), `ee0f659` (D-29) (§11.2); §4.7. |
| 10. Conclusión | **Cerrado.** El gerente administra insumos y movimientos con alertas, asigna y revisa tareas por turno con repetición diaria y consulta los reportes de inventario y de tiempos de preparación; cada pantalla nueva está protegida por rol y probada. |

### 3.8. Sprint 6 — Validación y cierre (cerrado el 2026-12-08)

| Campo | Registro |
| :--- | :--- |
| 1. Objetivo | README §17, semana 6: reporte de ventas con exportación, validación de los casos de prueba pendientes y revisión final de la documentación y de la rúbrica. |
| 2. Planificado | B-29 / B-13 (reporte y exportación de ventas, CP-15), B-24 (casos integrales, demostración y repetición de CP-07 y CP-14 en red local), revisión final de RB-12 a RB-18 y de §5.5. |
| 3. Realizado | **B-29 / B-13** (rama `feature/reportes`): pantalla «Reporte de ventas» y exportación a CSV. **B-24:** los casos integrales se cubren con la suite y los 5 scripts E2E en Edge real (§4.7); la repetición de CP-07 y CP-14 con varios dispositivos en red local quedó **fuera del alcance por decisión del responsable**. Revisión final de la documentación (rama `docs/cierre-sprints-5b-y-6`): tablero, casos, matrices, manual, README y `CHANGELOG.md` (versión `0.6.0`). |
| 4. Funcionalidades | **Reporte de ventas:** por periodo (por omisión, el día actual; la fecha final no puede ser anterior a la inicial), solo ventas cerradas por su fecha de cierre; total, número de ventas y ticket promedio; desglose por canal y por producto; lista de órdenes con folio, canal, cajero y total; exportación a CSV (UTF-8 con BOM para Excel) con el mismo periodo. |
| 5. Archivos | `app/Http/Controllers/Admin/ReporteVentasController.php`, `app/Services/Reportes/ReporteVentasService.php`, `resources/views/admin/reportes/ventas.blade.php`, `routes/web.php`, `tests/Feature/Http/Controllers/Admin/ReportesTest.php`; documentación: `SEGUIMIENTO.md`, `README.md`, `MANUAL_USUARIO.md`, `CHANGELOG.md`, `config/app.php` (`version`) |
| 6. Pruebas | `ReportesTest`: resumen por canal y producto contra cálculo manual (CP-15), exportación CSV con encabezado y totales, periodo vacío, rol y periodo inválido. Suite: **340 pasan** en SQLite y **339 + 1 omitida** en MySQL; 47 unitarias (§4.7). |
| 7. Problemas y solución | Sin defectos nuevos. |
| 8. Pendientes | Ninguno dentro del alcance. El despliegue (B-64) se completó después, el mismo día (§3.9). Fuera del alcance por decisión del responsable: repetición de CP-07 y CP-14 en red local (B-24), protección de `main` (B-31), SMTP productivo, la revisión visual M-09 (cubierta por `CatalogoAdminTest`), la prueba en una pantalla táctil física y la prueba con usuarios reales. |
| 9. Evidencia | Merges `b594c67` (reportes) y `503edbd` (documentación de cierre); CI `48208203642` en verde con cobertura de **93.7 %**; Release **CaféSync v0.6.0** publicado por el flujo «Liberación» `48208715190`; §4.5 (CP-15 a CP-38) y §4.7. |
| 10. Conclusión | **Cerrado.** Todas las tarjetas del backlog están terminadas o cerradas por decisión del responsable (§7); la suite completa pasa en SQLite y en MySQL. |

### 3.9. Despliegue en producción (2026-12-08)

| Campo | Registro |
| :--- | :--- |
| 1. Objetivo | Completar B-64: publicar CaféSync en un servidor real con HTTPS para la revisión del proyecto. |
| 2. Planificado | El responsable aportó un servidor de Hetzner Cloud (CPX11, Ubuntu 26.04, PHP 8.5, Nginx, MySQL y Composer ya instalados) y pidió terminar el despliegue en `/var/www/cafesync`, con HTTPS válido para la IP y modificando solo los recursos de CaféSync. Indicó priorizar que todo funcione para una revisión de unas 2 horas sobre el endurecimiento de seguridad. |
| 3. Realizado | Se verificó lo ya instalado (Node 22 con NVM, swap de 2 GB y UFW activo con 22, 80 y 443) y se completó lo que faltaba: código del Release `v0.6.0`, dependencias en PHP 8.5, base y usuario de MySQL, `.env` de producción, migraciones y datos, Nginx, certificado, programador de tareas y la regla de 443 en IPv6. El responsable dio un permiso temporal de `sudo` sin contraseña, que se retiró al terminar. |
| 4. Funcionalidades | CaféSync en **https://178.156.202.185** con certificado de Let's Encrypt para la IP (perfil `shortlived`, renovación automática), cookies seguras y sesión cifrada, respaldo diario y bitácora de seguridad en producción. Detalle en README §27.12. |
| 5. Archivos | En el servidor: `/var/www/cafesync`, `/etc/nginx/sites-available/cafesync`, `/etc/ssl/cafesync/`, `/etc/cron.d/cafesync`. En el repositorio: `README.md` (§27.11 y §27.12), `MANUAL_USUARIO.md` (§2), `CHANGELOG.md` y este documento |
| 6. Pruebas | Contra el servidor: `probar-acceso.mjs` **14/14** y `probar-flujo-pos.mjs` **10/10** en Edge real; 27 pantallas GET con sesión de gerente responden 200; exportación CSV; TLS válido y redirección de HTTP a HTTPS (§4.7). La suite completa no se ejecutó con PHP 8.5: se inició en el servidor y se detuvo a petición del responsable. La CI la sigue ejecutando con PHP 8.2. |
| 7. Problemas y solución | El usuario `axel` necesita contraseña para `sudo`: el responsable creó un permiso temporal. Ejecutar `tinker` como `www-data` falló porque no puede escribir su configuración en `/var/www`; quedó como el único error del log del día de la instalación y no afecta a la aplicación (los conteos se verificaron directamente en MySQL). |
| 8. Pendientes | Ninguno. |
| 9. Evidencia | Certificado emitido para `IP Address:178.156.202.185`, vigente del 2026-12-09 al 2026-12-15 (UTC) con renovación diaria programada; §4.7. |
| 10. Conclusión | **B-64 terminado.** La aplicación funciona en producción con HTTPS y los flujos principales pasan en navegador real contra el servidor. |

### 3.10. Plantilla para los siguientes sprints

| Campo | Registro |
| :--- | :--- |
| 1. Objetivo | |
| 2. Planificado | |
| 3. Realizado | |
| 4. Funcionalidades | |
| 5. Archivos | |
| 6. Pruebas | |
| 7. Problemas y solución | |
| 8. Pendientes | |
| 9. Evidencia | |
| 10. Conclusión | |

---

## 4. Plan y resultados de pruebas

### 4.0. Plan de pruebas

| Elemento | Definición |
| :--- | :--- |
| Objetivo | Demostrar con pruebas ejecutables que cada requisito P1, cada control de seguridad y cada proceso crítico funcionan como define el README, en SQLite y en MySQL, y detectar cualquier regresión antes de integrar un cambio. |
| Alcance | **Incluye:** servicios de dominio, controladores, middleware, políticas y comandos; migraciones, transacciones y restricciones en MySQL; vistas por rol; flujos en navegador real (POS → cobro → KDS → entrega, acceso y recuperación de contraseña, preparación y falla de red del KDS); seguridad (autenticación, MFA, autorización, CSRF, XSS, encabezados, tokens, bloqueo por intentos); respaldos y monitoreo. **No incluye:** cobros bancarios reales (la terminal es independiente), pruebas de carga o estrés, dispositivos táctiles reales (se revisan a mano, §4.8) ni servicios externos reales dentro de la suite (Twilio y el correo se simulan; los envíos reales se comprobaron a mano en M-07 y M-08). |
| Tipos y niveles | Tipos en §4.1. Unitarias: `tests/Unit` (47). Integración (servicios, HTTP y base de datos): `tests/Feature` (273). Funcionales/E2E en Edge real: `tests/Rendimiento` (5 scripts). Manuales: §4.8. |
| Criterios de aceptación | Un cambio se integra en `main` solo si: (1) Pint no reporta cambios; (2) la suite completa pasa sin fallas en SQLite y en MySQL; (3) la CI de GitHub termina en verde, con cobertura de `app/` de al menos 85 %; (4) si toca el POS, el KDS o el acceso, pasa su script E2E; (5) cada defecto corregido tiene una prueba que lo reproduce. Rendimiento: una orden aparece en el KDS en menos de 1 s (p95, CP-07). Una versión se libera con la lista de verificación de README §27.11. |
| Criterios de suspensión | Si falla la suite o la CI, se detiene la integración hasta corregir. Un defecto crítico o alto abierto impide liberar una versión. |
| Herramientas | Pest 3 (sobre PHPUnit), pcov (cobertura en la CI), SQLite en memoria y MySQL 8 (`cafesync_pruebas`), Microsoft Edge sin interfaz controlado por el protocolo DevTools desde Node (`tests/Rendimiento`), GitHub Actions, Laravel Pint, `composer audit`, `npm audit`, *fakes* de Laravel (`Mail::fake`, `Log`) y el cliente HTTP simulado de Twilio (`tests/Fakes`). |
| Entornos | Local: Windows 11, PHP 8.2 (XAMPP), MySQL 8.0.46, Node 24 y Edge. CI: Ubuntu, PHP 8.2, MySQL 8.0 como servicio y Node 22. |
| Responsables | Axel Espinoza Blanco (desarrollo individual) diseña las pruebas, decide los criterios y ejecuta las pruebas manuales (§4.8). El asistente de IA redacta y ejecuta pruebas bajo su dirección. Un resultado se registra solo después de ejecutarse. |
| Calendario | Las pruebas se escriben con cada tarjeta, en su misma rama. La suite completa se ejecuta antes de cada merge y la CI después de cada `push`; los scripts E2E, al cerrar un sprint o al cambiar el POS, el KDS o el acceso; las pruebas manuales, al cierre de cada sprint. |
| Entregables | Inventario de pruebas (§4.3, §4.4), casos (§4.5), matriz con la rúbrica (§4.6, §5.5), ejecuciones (§4.7), defectos (§6) y reporte de cobertura de cada ejecución de la CI. |

### 4.1. Tipos de prueba exigidos

El documento de la rúbrica 3 no está en el repositorio. Esta lista se construyó con los tipos de prueba que el responsable indicó que la rúbrica exige; **debe contrastarse con la rúbrica original en cuanto esté disponible** (decisión §8-8). **Actualización 2026-12-08:** el responsable entregó la rúbrica de la Unidad 4; se contrastó y se agregaron las filas de E2E de acceso, flujo de venta, monitoreo, respaldos y cobertura. La relación completa con sus criterios está en §5.5.

| Tipo | Qué verifica | Dónde está |
| :--- | :--- | :--- |
| Unitarias | Lógica aislada de enums, modelos y servicios sin base de datos ni framework | `tests/Unit` |
| Integración de servicios | Reglas de negocio con base de datos real (transacciones, idempotencia, relaciones) | `tests/Feature/Services` |
| Endpoints (HTTP) | Respuestas, redirecciones, persistencia y vistas de cada controlador | `tests/Feature/Http/Controllers` |
| Validación de formularios y errores | Campos requeridos, formatos, cantidades inválidas, mensajes en español | Endpoints (§4.4) |
| Autenticación | Login, MFA, logout, bloqueo por intentos, recuperación | `Auth/*`, `Services/Mfa`, `Unit/Services/Mfa` |
| Autorización y permisos por rol | Acceso directo a rutas de gerente, políticas, servicios | `Http/Middleware/EnsureRoleTest`, `OrdenControllerTest`, `TareaControllerTest` |
| Seguridad (OWASP) | CSRF, XSS, encabezados, secretos con hash, cuentas inactivas, tokens | `Http/Middleware/*`, `MfaServiceTest`, `SeguridadControllerTest` |
| Integridad de datos | Transacciones, reversión ante fallas, no doble descuento, snapshots de precio | `CierreVentaServiceTest`, `OrdenServiceTest` |
| Procesos críticos | Ventas, preparación, inventario, asistencia, tareas | `Services/Ventas/*`, `AsistenciaControllerTest`, `TareaControllerTest` |
| Interfaz y responsividad | Renderizado y visibilidad por rol (automática); capturas a 1920×1080 y 500 px (manual) | Endpoints + §4.7 |
| Rendimiento KDS | Tiempo entre la orden guardada y su aparición en la pantalla de la estación < 1 s | `tests/Rendimiento/medir-kds.mjs` (Edge real; se ejecuta a mano con la aplicación corriendo) |
| Falla de red KDS | Aviso de incidencia, recuperación sin recargar y sin duplicados | `tests/Rendimiento/probar-reconexion-kds.mjs` (Edge real con red cortada por DevTools) |
| Flujo de preparación en navegador | Botones «Iniciar» y «Marcar lista», persistencia al recargar, Help Mode sobre la pantalla | `tests/Rendimiento/probar-flujo-kds.mjs` (Edge real) |
| Flujo de venta en navegador | Personalización, cobro, comanda en el KDS, preparación, entrega y ticket | `tests/Rendimiento/probar-flujo-pos.mjs` (Edge real) |
| Acceso y seguridad en navegador | Ruta protegida, mensaje genérico, regreso a la página pedida, 403, cierre de sesión, CSRF (419), bloqueo por intentos, encabezados y recuperación por pregunta secreta | `tests/Rendimiento/probar-acceso.mjs` (Edge real) |
| Monitoreo y bitácora | Eventos de seguridad en base y en log, sin contraseñas; pantalla de monitoreo solo para el gerente; depuración a 180 días; `/up` | `Feature/Http/Controllers/Admin/MonitoreoTest.php` |
| Respaldos | Respaldo SQL, conservación de los recientes y restauración | `Feature/Console/RespaldoTest.php` y prueba manual en MySQL (§4.7) |
| Cobertura | Porcentaje de `app/` ejecutado por la suite; mínimo 85 % | CI de GitHub (pcov), reporte `reporte-cobertura` |

### 4.2. Cómo ejecutarlas

```powershell
php artisan test --compact                       # suite completa
php artisan test --compact --testsuite=Unit      # solo unitarias
php artisan test --compact --testsuite=Feature   # solo integración
php artisan test --compact tests/Feature/Services/Ventas/CierreVentaServiceTest.php   # un archivo
php artisan test --compact --filter="does not discount inventory twice"             # una prueba
```

Por defecto las pruebas usan SQLite en memoria (`phpunit.xml`) y `LazilyRefreshDatabase`: cada prueba empieza con la base vacía. Para ejecutarlas en MySQL (gestor del proyecto) sobre la base `cafesync_pruebas`:

```bash
DB_CONNECTION=mysql DB_DATABASE=cafesync_pruebas php artisan test --compact   # Git Bash
```

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_DATABASE='cafesync_pruebas'; php artisan test --compact; Remove-Item Env:DB_CONNECTION, Env:DB_DATABASE   # PowerShell
```

Medición del tiempo del KDS (requiere la aplicación corriendo con los datos de demostración y Microsoft Edge instalado; crea órdenes de prueba y al final las cancela):

```powershell
php artisan serve                                                    # en otra terminal
node tests/Rendimiento/medir-kds.mjs --url=http://127.0.0.1:8000 --ordenes=20
```

El script termina con código 0 solo si todas las órdenes aparecen y el percentil 95 es menor a 1 s.

Prueba de falla de red del KDS (corta la red del navegador, crea una orden durante el corte y restablece la red):

```powershell
node tests/Rendimiento/probar-reconexion-kds.mjs --url=http://127.0.0.1:8000 --desconexion=6000
```

Flujo de preparación en la pantalla (pulsa «Iniciar», «Marcar lista» y «Receta» como lo haría el personal):

```powershell
node tests/Rendimiento/probar-flujo-kds.mjs --url=http://127.0.0.1:8000
node tests/Rendimiento/probar-flujo-pos.mjs --url=http://127.0.0.1:8000   # Sprint 5A: personalización, cobro, comanda, entrega y ticket
node tests/Rendimiento/probar-acceso.mjs --url=http://127.0.0.1:8000      # acceso, 403, CSRF, bloqueo, encabezados y recuperación
```

`probar-acceso.mjs` usa las cuentas `cajero` y `cocina` de los datos de demostración (sin verificación en dos pasos); a `cocina` le guarda una pregunta secreta y restablece su contraseña con la misma contraseña de demostración.

Los scripts comparten `tests/Rendimiento/escenario-kds.mjs` (sesiones, control de Edge y preparación de la pantalla).

Cobertura (requiere pcov o Xdebug; el PHP de XAMPP no trae ninguno, por eso se mide en la CI):

```powershell
php artisan test --coverage --min=85
```

En GitHub, cada ejecución de la CI muestra la cobertura en *Summary* y deja el reporte HTML en el artefacto `reporte-cobertura`.

Las pruebas de Twilio usan `tests/Fakes/ClienteHttpTwilioSimulado.php`: el SDK oficial arma las peticiones reales, pero nada sale a la red ni genera cargos.

### 4.3. Pruebas unitarias (47 al 2026-12-08; 54 el 2026-12-07; 47 al cierre del Sprint 2)

| Archivo | Pruebas | Qué verifica |
| :--- | :---: | :--- |
| `tests/Unit/Enums/UnidadMedidaTest.php` | 9 | Conversión kg→g y l→ml con 3 decimales; compatibilidad entre familias; unidades base; rechazo de cantidades no numéricas |
| `tests/Unit/Enums/EstadosTest.php` | 7 | Preparación solo avanza un paso; estados cerrables y activos de la orden; los 3 canales del README |
| `tests/Unit/Models/ModelosTest.php` | 13 | Turno diurno y nocturno (cruza medianoche); pasos de receta; ingrediente bajo mínimo |
| `tests/Unit/Services/RequerimientosServiceTest.php` | 4 | Receta × unidades vendidas, ingredientes compartidos, decimales; faltantes nombrados |
| ~~`tests/Unit/Services/Mfa/TotpServiceTest.php`~~ | ~~7~~ | Retirada el 2026-12-08 junto con `TotpService`, al dejar de usar la app de autenticación (decisión del responsable) |
| `tests/Unit/Services/SeguridadUnitTest.php` | 6 | Normalización de la respuesta secreta; identificación de dispositivo, navegador y sistema |
| `tests/Unit/ExampleTest.php` | 1 | Prueba de ejemplo de Laravel (sin cambios) |
| `tests/Unit/Enums/CatalogoEnumsTest.php` | 7 | Sprint 5A: tres tamaños con su capacidad; «Sin leche» solo si la leche es opcional; envasados sin personalización; cantidades solo en grupos de cantidad y reparto; cada ilustración con su propio SVG |

### 4.4. Pruebas de integración (293 al cierre del Sprint 6; 273 al 2026-12-08 con el monitoreo; 268 tras B-57; 253 tras B-56; 250 tras B-55; 236 tras B-54; 226 antes; 218 el 2026-12-07; 185 al cierre de los Sprints 3-4)

| Archivo | Pruebas | Qué verifica |
| :--- | :---: | :--- |
| `Feature/Services/Ventas/OrdenServiceTest.php` | 9 | Canal conservado (3 canales), folio, total y precio del catálogo, consolidación de renglones, sin descuento al crear, rechazos sin guardar |
| `Feature/Services/Ventas/CierreVentaServiceTest.php` | 6 | Descuento exacto, idempotencia, reversión total ante faltante, cierre solo desde «lista», reversión solo del gerente |
| `Feature/Services/Ventas/KdsServiceTest.php` | 5 | Cada estación ve solo sus renglones; órdenes cerradas fuera; huella de versión |
| `Feature/Services/Ventas/PreparacionServiceTest.php` | 4 | Transiciones, saltos rechazados, orden «lista» al terminar todas las estaciones (Observer) |
| `Feature/Services/Inventario/InventarioServiceTest.php` | 6 | Conversión de unidades, solo gerente, motivo obligatorio, saldo nunca negativo |
| `Feature/Models/ProductoTest.php` y `Feature/Models/OrdenPersonalizadaTest.php` | 6 y 5 | Sprint 5A (B-51): relaciones del catálogo, presentaciones, recetas por tamaño, renglones con modificadores y un pago por orden |
| `Feature/Http/Controllers/Admin/CatalogoAdminTest.php` | 6 | B-57: listar y filtrar solo para el gerente; alta con presentaciones y grupos que se vende al tener receta (leche de avena sustituye 250 ml convertidos de litros); receta versionada que conserva la anterior; precios, foto válida (PNG) y rechazos (PDF, más de 2 MB), producto inactivo fuera del POS; predeterminada con precio y producto sin presentaciones rechazados; precio de opción usado por el cálculo y predeterminada sin costo |
| `Feature/Http/Controllers/KdsComandaTest.php` | 3 | B-56: renglón personalizado visible desde que se agrega con presentación, personalización y comentario, «Abierta · sin cobrar» y luego «Pagada» con cambio de versión; componentes de combo en su estación con el combo al que pertenecen; mismo detalle en la API |
| `Feature/Http/Controllers/PosCobroTest.php` | 8 | B-55/B-59: efectivo con cambio y descuento exacto una sola vez; tarjeta con referencia y validación; sin caja, efectivo insuficiente o sin existencias no cobra; combo descuenta cada componente en su renglón; merma solo de lo iniciado al cancelar sin pagar; entrega solo cobrada, cierre sin doble descuento y reembolso del gerente; ticket solo de órdenes cobradas. B-72 (D-29): el gerente revierte desde el detalle una orden cobrada que aún no está lista (reembolso, reversión de cada consumo y orden cancelada); el empleado no ve el botón |
| `Feature/Http/Controllers/Admin/InventarioAdminTest.php` | 8 | B-38: lista con alerta bajo mínimo; alta con existencia inicial como entrada; nombre duplicado y unidad no base rechazados; edición sin tocar la existencia; entradas, salidas y ajustes con conversión kg → g y l → ml; ajuste sin motivo, unidad incompatible y saldo negativo rechazados sin guardar; alerta de reabastecimiento; solo el gerente |
| `Feature/Http/Controllers/Admin/TareasAdminTest.php` | 6 | B-39/B-30: alta y edición de plantillas; asignación que aparece en la lista del empleado; repetición diaria con la misma hora límite; rechazos (sin destinatario, repetición sin fecha límite, plantilla inactiva); quién y cuándo completó y reapertura; solo el gerente |
| `Feature/Http/Controllers/Admin/ReportesTest.php` | 5 | B-63: tiempos de preparación por canal y movimientos por insumo contra cálculo manual; periodo sin actividad. B-29 (CP-15): ventas cerradas por canal y producto; exportación CSV; solo el gerente y periodo inválido rechazado |
| `Feature/Http/Controllers/CajaControllerTest.php` | 4 | B-60: una caja abierta a la vez; entradas y salidas, sin sacar más de lo esperado; cierre con diferencia y corte imprimible; el POS pide abrir caja antes de cobrar |
| `Feature/Console/RespaldoTest.php` | 3 | B-61: respaldo SQL y restauración (en SQLite; en MySQL se omite porque `DROP TABLE` confirma la transacción de la prueba); conservar solo los recientes de la base actual; confirmación antes de restaurar y programación diaria |
| `Feature/Http/Controllers/Admin/MonitoreoTest.php` | 5 | Bitácora: accesos correctos y fallidos, bloqueo y cierre de sesión sin guardar contraseñas; acceso denegado y recuperación; escritura en el canal `seguridad`; pantalla de monitoreo con versión solo para el gerente y `/up`; depuración de eventos de más de 180 días |
| `Feature/Http/Controllers/PosOrdenControllerTest.php` | 10 | Sprint 5A (B-54) con el catálogo real: abrir la orden con el primer producto y verla en el KDS; renglones independientes por personalización; editar y quitar solo lo no iniciado; combo con un renglón por componente en su estación y mejora cobrada ($107); personalización rechazada sin guardar; vista previa del precio sin guardar; panel con solo las opciones compatibles; cancelar; no retomar órdenes del flujo anterior; conservar la orden al recargar |
| `Feature/Seeders/CatalogoSeederTest.php` | 6 | Sprint 5A (B-53): catálogo sembrado completo y repetible, personalizaciones compatibles por producto, registros únicos, ilustraciones, ejemplos de $92 y $125, combo y caja con datos reales |
| `Feature/Services/Catalogo/CalculadoraRenglonTest.php` | 16 | Ejemplos de la especificación ($92 y $125) con consumo exacto; quitar no baja el precio ni consume; ingrediente no removible; extra repetido; grupo no admitido; opción excluida; opción única; máximo de 5 shots; predeterminadas (leche entera, hielo regular); sin hielo; combo con sustitución que cobra la diferencia y componente personalizado; sustitución fuera de categoría; caja con suma exacta de piezas; producto envasado; receta obligatoria |
| `Feature/Services/Recetas/RecetaServiceTest.php` | 4 | Versionado, unidades incompatibles, duplicados, cantidad cero |
| `Feature/Services/Mfa/MfaServiceTest.php` | 5 | Activación con confirmación, secretos cifrados, anti-reutilización, códigos de un solo uso |
| `Feature/Http/Controllers/Auth/LoginControllerTest.php` | 14 | Login por usuario y correo, mensajes genéricos, bloqueo, cuenta inactiva, MFA, logout |
| `Feature/Http/Controllers/Auth/RecuperacionPasswordControllerTest.php` | 17 | Pregunta secreta y correo (código con hash, vencimiento, intentos, no enumeración); SMS con Twilio Verify simulado (petición con API Key, canal y locale; código aprobado, no aprobado o vencido; código mal formado sin llamar a Twilio; falla del proveedor; cuenta sin teléfono); la llamada ya no se ofrece ni se acepta (2026-12-08); cierre de sesiones |
| `Feature/Http/Controllers/Cuenta/SesionControllerTest.php` | 6 | Cierre remoto con efecto real (200 → 401), sesiones ajenas, contraseña requerida |
| `Feature/Http/Controllers/Cuenta/SeguridadControllerTest.php` | 9 | PIN y respuesta con hash, PIN duplicado, teléfono, contraseña débil, errores por formulario |
| `Feature/Http/Controllers/Admin/UsuarioControllerTest.php` | 11 | Alta con login y PIN funcionales, validaciones, duplicados, desactivación con revocación, autoprotección del gerente |
| `Feature/Http/Controllers/Admin/AsistenciaReporteControllerTest.php` | 3 | Jornadas y horas contra cálculo manual, filtro por empleado, periodo inválido |
| `Feature/Http/Controllers/Admin/EstacionControllerTest.php` | 9 | Lista con productos y pendientes; alta visible en el KDS; nombre duplicado, corto o vacío; renombrar conserva el historial; desactivar saca los productos del POS; no se desactiva con pendientes; sí se desactiva cuando sus órdenes terminaron |
| `Feature/Http/Controllers/Admin/TokenApiControllerTest.php` | 5 | Token real autentica la API con sus permisos, revocación, vencimiento, secreto mostrado una sola vez |
| `Feature/Http/Controllers/AsistenciaControllerTest.php` | 8 | Hora del servidor, PIN inválido o inactivo, secuencia, bloqueo, formato |
| `Feature/Http/Controllers/PosControllerTest.php` | 6 | Precio del servidor, validaciones, faltantes, catálogo por estación |
| `Feature/Http/Controllers/OrdenControllerTest.php` | 10 | Cierre doble, entrega, cancelación por el empleado sin tocar inventario, reversión por rol, listado y detalle |
| `Feature/Http/Controllers/KdsControllerTest.php` | 6 | Estaciones, renglones por estación, HTML solo al cambiar, avance y error 422 |
| `Feature/Http/Controllers/Api/KdsApiControllerTest.php` | 6 | 401 sin token, 403 sin permiso o con cuenta inactiva, ruteo, avance |
| `Feature/Http/Controllers/AyudaControllerTest.php` | 3 | Help Mode con la receta correcta |
| `Feature/Http/Controllers/TareaControllerTest.php` | 5 | Completar con quién y cuándo, tareas ajenas prohibidas, idempotencia |
| `Feature/Http/Controllers/DashboardControllerTest.php` | 2 | Cifras del gerente ocultas al empleado |
| `Feature/Http/Middleware/EnsureRoleTest.php` | 20 | Cada pantalla de `/admin`: gerente 200, empleado 403, invitado al login; formularios enviados directamente |
| `Feature/Http/Middleware/EnsureUserIsActiveTest.php` | 2 | Cuenta desactivada durante su sesión |
| `Feature/Http/Middleware/SecurityHeadersTest.php` | 3 | Encabezados y CSP, escape de HTML (XSS), CSRF con entorno de producción (419) |
| `Feature/ExampleTest.php` | 1 | `/` redirige al panel y el invitado va al login |

### 4.5. Casos de prueba

Cada caso indica su tipo (U = unitaria, I = integración, E2E = navegador real, M = manual del responsable, S = seguridad), las condiciones previas, los pasos, la prueba que lo automatiza, el resultado esperado, el obtenido, su estado y la fecha de la última ejecución. CP-01 a CP-15 son los del README §19.1; CP-16 en adelante se agregaron con el Sprint 5A y con los criterios de seguridad de la rúbrica.

| ID | Caso | Tipo | Precondiciones | Pasos | Prueba automatizada | Esperado | Obtenido | Estado | Fecha |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| CP-01 | Acceso válido como gerente | I, M | Usuario `gerente` activo con contraseña conocida | 1. Abrir `/login`. 2. Escribir usuario o correo y contraseña. 3. Entrar | `LoginControllerTest`, `DashboardControllerTest`, `EnsureRoleTest`; M-01 | Abre el panel con sus funciones | Panel con ventas, alerta de inventario y menú de administración | **Pasa** | 2026-12-08 |
| CP-02 | Bloqueo de ruta administrativa | I, E2E, S | Sesión de un empleado (no gerente) | 1. Abrir una pantalla de `/admin` o enviar su formulario directamente | `EnsureRoleTest`, `OrdenControllerTest`, `probar-acceso.mjs` | El servidor deniega sin exponer datos y lo registra | 403 «No tienes permiso» en todas las pantallas de `/admin` (incluidas productos, personalizaciones y monitoreo); nada se guarda; evento «Acceso denegado» en la bitácora | **Pasa** | 2026-12-08 |
| CP-03 | Registro de asistencia | I, M | Empleado activo con PIN | 1. Abrir «Reloj checador». 2. Teclear el PIN. 3. Pulsar Entrada y después Salida | `AsistenciaControllerTest`; M-03 | Dos marcas del empleado con hora del servidor | Entrada 08:15:00 y salida 14:50:00 del dueño del PIN; la hora del navegador se ignora | **Pasa** | 2026-12-08 |
| CP-04 | PIN inválido | I | Ningún empleado usa el PIN tecleado | 1. Teclear un PIN inexistente o de una cuenta inactiva. 2. Pulsar Entrada | `AsistenciaControllerTest` | Mensaje claro, sin marca | «PIN no válido.», 0 registros | **Pasa** | 2026-11-11 |
| CP-05 | Canal de pedido | I, M | Catálogo con productos vendibles | 1. Elegir Mostrador, Drive-Thru o Delivery en el POS. 2. Agregar un producto | `OrdenServiceTest`, `PosControllerTest`, `PosOrdenControllerTest`, `KdsControllerTest`; M-02 | Cada orden conserva y muestra su canal | Las 3 conservan el canal; etiqueta visible en el POS, en Órdenes y en el KDS | **Pasa** | 2026-12-08 |
| CP-06 | Ruteo a estaciones | I, E2E | Productos de distintas estaciones | 1. Agregar una bebida y un alimento en la misma orden. 2. Abrir el KDS de cada estación | `KdsServiceTest`, `KdsControllerTest`, `KdsApiControllerTest`, `KdsComandaTest` | Cada KDS muestra solo lo suyo | Barra fría ve la bebida, Cocina el alimento; en un combo cada componente va a su estación | **Pasa** | 2026-12-08 |
| CP-07 | Actualización del KDS en menos de 1 s | E2E | Aplicación corriendo; KDS abierto en Edge | 1. Crear órdenes desde el POS. 2. Medir hasta que aparecen en el KDS sin recargar | `tests/Rendimiento/medir-kds.mjs` | < 1 s sin recarga | 50/50 bajo 1 s (p95 828 y 821 ms) en noviembre; 5/5 con p95 882 ms el 2026-12-08 con el POS nuevo. Entorno: una sola máquina Windows 11, `php artisan serve`, MySQL 8.0.46, Edge 158 | **Pasa** en el entorno descrito; la repetición con dispositivos en red local (B-24) quedó fuera del alcance por decisión del responsable | 2026-12-08 |
| CP-08 | Help Mode | I, E2E | Producto con receta | 1. En el KDS pulsar «Receta» en un renglón. 2. Cerrar el diálogo | `AyudaControllerTest`, `probar-flujo-kds.mjs` | Ficha del producto correcto | Ingredientes, cantidades y pasos del producto pedido; al cerrar se sigue en el KDS | **Pasa** | 2026-12-08 |
| CP-09 | Cálculo de receta | I | Insumos con existencia conocida | 1. Cerrar una venta de 3 lattes (flujo anterior) | `CierreVentaServiceTest` | Saldo − receta × unidades | Café 1000 → 946 g, leche 5000 → 4400 ml | **Pasa** | 2026-11-11 |
| CP-10 | Doble descuento | I, M | Orden lista para cerrar o cobrar | 1. Cerrar o cobrar dos veces la misma orden. 2. Repetirlo con 6 procesos simultáneos | `CierreVentaServiceTest`, `OrdenControllerTest`, `PosCobroTest` + prueba de concurrencia | Un solo conjunto de movimientos | 2 cierres → 1 conjunto; 6 procesos simultáneos en MySQL → 1 descuento; el segundo cobro devuelve el mismo pago | **Pasa** en SQLite y MySQL | 2026-12-08 |
| CP-11 | Movimiento manual autorizado | I, S | Gerente y empleado | 1. En «Inventario» registrar una entrada como gerente. 2. Repetirlo como empleado | `InventarioServiceTest`, `InventarioAdminTest` | Gerente opera; empleado denegado | Entrada registrada y existencia actualizada; el empleado recibe 403 y nada se guarda | **Pasa** | 2026-12-08 |
| CP-12 | Checklist | I | Plantilla activa y empleado | 1. Como gerente, asignar la tarea. 2. Como empleado, marcarla completada. 3. Como gerente, revisar | `TareaControllerTest`, `TareasAdminTest` | La asignación y su estado persisten | La tarea aparece en «Mis tareas»; queda completada con quién y cuándo; el gerente la ve y puede reabrirla | **Pasa** | 2026-12-08 |
| CP-13 | Validación de datos | I | — | 1. Enviar formularios con negativos, ceros, vacíos o formatos inválidos | `PosControllerTest`, `PosOrdenControllerTest`, `UsuarioControllerTest`, `RecetaServiceTest`, `CatalogoAdminTest`, `CajaControllerTest`, `SeguridadControllerTest` | No guarda y explica | Rechazados con mensajes en español; nada se guarda | **Pasa** | 2026-12-08 |
| CP-14 | Falla de red | E2E | KDS abierto en Edge | 1. Cortar la red 3–6 s. 2. Crear una orden mientras tanto. 3. Restablecer la red | `probar-reconexion-kds.mjs` | Indica la incidencia y no duplica | Aviso «Sin conexión»; al volver, «Conectado» sin recargar y la orden llega una vez; recuperación ~0.3 s | **Pasa** (6/6) | 2026-12-08 |
| CP-15 | Consulta de ventas | I | Ventas cerradas en distintos canales | 1. Abrir «Reporte de ventas». 2. Elegir el periodo. 3. Exportar a CSV | `ReportesTest` | Total coincide con la suma manual | Total, número de ventas, ticket promedio y desglose por canal y producto iguales al cálculo manual; el CSV tiene una fila por venta con el mismo total; las órdenes no cerradas no cuentan | **Pasa** | 2026-12-08 |
| CP-16 | Bebida personalizada del ejemplo ($125) | I, E2E | Catálogo de demostración | 1. Tocar «Latte Helado Vainilla Cremosa». 2. Elegir Mediano, avena, 1 shot, vainilla ×2, caramelo ×1, cold foam vainilla y poco hielo. 3. Escribir el comentario | `CalculadoraRenglonTest`, `CatalogoSeederTest`, `PosOrdenControllerTest`, `probar-flujo-pos.mjs` | Precio $125.00 y consumo exacto | $125.00; avena 270 ml, espresso 27 g, hielo 100 g, jarabes y cold foam según su receta | **Pasa** | 2026-12-08 |
| CP-17 | Desayuno personalizado del ejemplo ($92) | I | Catálogo de demostración | 1. Croissant de Jamón, Huevo y Queso. 2. Quitar jamón; agregar tocino y aguacate; pan bien tostado; comentario | `CalculadoraRenglonTest`, `CatalogoSeederTest`, `PosOrdenControllerTest` | $92.00; lo quitado no se consume ni baja el precio | $92.00; no consume jamón; consume tocino 30 g y aguacate 40 g | **Pasa** | 2026-12-08 |
| CP-18 | Combo con cambio de bebida | I, E2E | Catálogo de demostración | 1. Elegir la presentación Combo. 2. Cambiar el café por Latte Clásico chico | `PosOrdenControllerTest`, `CatalogoSeederTest`, `probar-flujo-pos.mjs` | Cobra la diferencia; cada componente a su estación | $84 + $23 = $107; papa a Cocina, latte a Barra caliente | **Pasa** | 2026-12-08 |
| CP-19 | Cobro en efectivo | I, E2E | Caja abierta; orden con productos | 1. Elegir Efectivo. 2. Pulsar $200. 3. Cobrar | `PosCobroTest`, `probar-flujo-pos.mjs` | Cambio correcto y descuento exacto una sola vez | Orden de $125 → cambio $75.00; 8 movimientos de consumo; el segundo cobro no repite | **Pasa** | 2026-12-08 |
| CP-20 | Cobro con tarjeta | I | Caja abierta | 1. Elegir Tarjeta. 2. Capturar referencia y últimos 4 dígitos | `PosCobroTest` | Guarda la referencia; valida los dígitos | Sin referencia → error; «12a4» → error; con datos válidos se registra | **Pasa** | 2026-12-08 |
| CP-21 | Cobro rechazado | I | — | 1. Cobrar sin caja abierta. 2. Con efectivo insuficiente. 3. Sin existencias | `PosCobroTest`, `CajaControllerTest` | No cobra y explica | Tres mensajes claros; 0 pagos y 0 movimientos | **Pasa** | 2026-12-08 |
| CP-22 | Merma al cancelar sin pagar | I | Orden abierta con un renglón en preparación y otro pendiente | 1. Cancelar la orden | `PosCobroTest` | Solo lo iniciado se registra como merma | 8 movimientos de merma, todos del renglón iniciado | **Pasa** | 2026-12-08 |
| CP-23 | Comanda detallada en el KDS | I, E2E | Orden abierta | 1. Agregar un producto personalizado. 2. Ver su KDS. 3. Cobrar y volver a ver | `KdsComandaTest`, `probar-flujo-pos.mjs` | Detalle completo y «Abierta» → «Pagada» sin recargar | Tamaño, personalización con su grupo, comentario y combo; cambia a «Pagada» con versión nueva | **Pasa** | 2026-12-08 |
| CP-24 | Ticket imprimible o en PDF | I, E2E | Orden cobrada | 1. Pulsar «Ticket». 2. Imprimir o guardar como PDF | `PosCobroTest`, `probar-flujo-pos.mjs` | Folio, personalización, pago y cambio; solo de órdenes cobradas | Ticket correcto; PDF generado; 404 para orden sin cobrar | **Pasa** | 2026-12-08 |
| CP-25 | Apertura y cierre de caja | I, E2E | — | 1. Abrir caja con fondo. 2. Registrar una salida. 3. Cobrar. 4. Cerrar con lo contado | `CajaControllerTest`, `probar-flujo-pos.mjs` | Esperado, diferencia y corte imprimible | Fondo 500 + venta 125 − salida 50 = 575; contado 570 → diferencia −$5.00 | **Pasa** | 2026-12-08 |
| CP-26 | Administración del catálogo | I, M | Sesión de gerente | 1. Cambiar un precio y subir una foto. 2. Guardar una receta. 3. Cambiar el precio de un jarabe | `CatalogoAdminTest`; M-09 | Cambios visibles en el POS; receta versionada | Precio, foto (PNG) y jarabe aplicados; versión 2 conserva la 1; PDF y fotos > 2 MB rechazados | **Pasa** (automático); la revisión visual M-09 quedó fuera del alcance por decisión del responsable | 2026-12-08 |
| CP-27 | Respaldo y restauración | I, M | — | 1. `php artisan cafesync:respaldar`. 2. Dañar datos. 3. `php artisan cafesync:restaurar` | `RespaldoTest` + prueba en MySQL `cafesync_pruebas` | Datos recuperados | 109 productos y 825 líneas de receta recuperados | **Pasa** | 2026-12-08 |
| CP-28 | Recuperación por pregunta secreta | I, E2E, S | Cuenta con pregunta configurada | 1. «¿Olvidaste tu contraseña?». 2. Elegir pregunta. 3. Responder mal y luego bien. 4. Nueva contraseña. 5. Entrar | `RecuperacionPasswordControllerTest`, `probar-acceso.mjs` | Rechaza lo incorrecto; restablece y permite entrar | Respuesta equivocada rechazada; la correcta (sin importar mayúsculas) restablece y permite entrar | **Pasa** | 2026-12-08 |
| CP-29 | Recuperación por correo y SMS | I, M, S | Mailtrap y Twilio configurados | 1. Recuperar por correo. 2. Recuperar por SMS | `RecuperacionPasswordControllerTest`; M-07, M-08 | Llega el código y se acepta | Correo en Mailtrap y SMS real recibidos y aceptados | **Pasa** | 2026-12-08 |
| CP-30 | Verificación en dos pasos | I, M, S | Cuenta con verificación activada | 1. Entrar con la contraseña. 2. Escribir el código recibido | `LoginControllerTest`, `MfaServiceTest`, `SeguridadControllerTest`; M-05 | La sesión abre solo con el código | Código por correo y por SMS; reenvío; código de un uso y con vigencia | **Pasa** | 2026-12-08 |
| CP-31 | Bloqueo por intentos | I, E2E, S | — | 1. Fallar 5 veces la contraseña. 2. Intentar otra vez | `LoginControllerTest`, `probar-acceso.mjs`, `MonitoreoTest` | Bloqueo temporal y evento en la bitácora | «Demasiados intentos…»; evento «Bloqueo por intentos» | **Pasa** | 2026-12-08 |
| CP-32 | CSRF, XSS y encabezados | I, E2E, S | — | 1. Enviar un formulario sin token. 2. Guardar texto con HTML. 3. Revisar encabezados | `SecurityHeadersTest`, `probar-acceso.mjs` | 419; HTML escapado; encabezados presentes | 419; `<script>` mostrado como texto; X-Frame-Options DENY, nosniff, CSP fuera de local | **Pasa** | 2026-12-08 |
| CP-33 | Tokens de pantallas KDS | I, S | Token emitido por el gerente | 1. Consultar la API sin token, con permiso de lectura y sin permiso de actualizar | `TokenApiControllerTest`, `KdsApiControllerTest` | 401 sin token; solo lo permitido | 401 / 200 / 403 según el permiso; token revocado deja de servir | **Pasa** | 2026-12-08 |
| CP-34 | Bitácora de seguridad y monitoreo | I, E2E | — | 1. Fallar un acceso, entrar, salir y abrir una pantalla de gerente como empleado. 2. Abrir «Monitoreo» como gerente | `MonitoreoTest`, `probar-acceso.mjs` | Eventos registrados sin contraseñas; pantalla solo para el gerente | Eventos en la tabla y en `seguridad-AAAA-MM-DD.log`; 403 para el empleado; `/up` responde 200 | **Pasa** | 2026-12-08 |
| CP-35 | Ingredientes y alerta de reabastecimiento | I | Sesión de gerente; un insumo con existencia menor a su mínimo | 1. Dar de alta un insumo con existencia inicial. 2. Abrir «Inventario». 3. Registrar una salida mayor a la existencia | `InventarioAdminTest` | Existencia inicial como entrada; alerta visible; sin saldos negativos | Entrada «Existencia inicial» registrada; «Reabastecer (1)» con el insumo y su existencia contra el mínimo; la salida se rechaza sin guardar | **Pasa** | 2026-12-08 |
| CP-36 | Asignación con repetición diaria | I | Plantilla activa | 1. Asignar una tarea a un turno con fecha límite y repetir 3 días. 2. Intentar asignar sin destinatario y repetir sin fecha límite | `TareasAdminTest` | Una asignación por día con la misma hora límite | 3 asignaciones en días consecutivos; sin destinatario o sin fecha límite se rechaza | **Pasa** | 2026-12-08 |
| CP-37 | Reporte de operación | I | Movimientos y órdenes preparadas en el periodo | 1. Abrir «Reporte de operación». 2. Elegir el periodo | `ReportesTest` | Movimientos por insumo y tiempos de preparación correctos | Entradas, consumo y existencia por insumo; promedio, mediana, máximo y desglose por canal iguales al cálculo manual; periodo vacío con el aviso «Sin movimientos» | **Pasa** | 2026-12-08 |
| CP-38 | Revertir una orden cobrada que aún no está lista (D-29) | I | Caja abierta; orden cobrada sin preparar | 1. Abrir el detalle como empleado. 2. Abrirlo como gerente y pulsar «Revertir venta» con motivo | `PosCobroTest` | Solo el gerente revierte; reembolso y regreso de insumos | El empleado no ve el botón; el pago queda reembolsado, cada consumo tiene su reversión y la orden queda cancelada | **Pasa** | 2026-12-08 |

### 4.6. Relación rúbrica ↔ casos CP ↔ pruebas

| Criterio de la rúbrica | CP | Pruebas automatizadas |
| :--- | :--- | :--- |
| RB-01 Login por usuario o correo | CP-01 | `LoginControllerTest` (*signs in with the username or the email*, mensajes genéricos) |
| RB-02 Intentos repetidos | — | `LoginControllerTest` (*locks the account…*), `AsistenciaControllerTest` (*blocks PIN attempts…*), `RecuperacionPasswordControllerTest` (*invalidates the code after five wrong attempts*) |
| RB-03 MFA | — | `LoginControllerTest` (grupo `mfa`: código por correo y por SMS, reenvío, falla de envío con código de recuperación), `MfaServiceTest`, `SeguridadControllerTest` (activación) |
| RB-04 Tokens | — | `TokenApiControllerTest`, `KdsApiControllerTest` |
| RB-05 Cierre de sesión | — | `LoginControllerTest` (*signs out…*) |
| RB-06 Multisesiones | — | `SesionControllerTest` (*denies access to a device whose session was closed remotely*), `Unit/Services/SeguridadUnitTest` |
| RB-07 a RB-10 Recuperación (correo, SMS y pregunta; la llamada se retiró el 2026-12-08) | — | `RecuperacionPasswordControllerTest` (correo con `Mail::fake`, SMS con Twilio Verify y `ClienteHttpTwilioSimulado`, pregunta secreta, llamada rechazada) + envío real por SMTP de Mailtrap (§4.7) |
| RB-11 Autorización | CP-02, CP-11, CP-38 | `EnsureRoleTest`, `OrdenControllerTest`, `TareaControllerTest`, `InventarioServiceTest`, `UsuarioControllerTest`, `InventarioAdminTest`, `TareasAdminTest`, `ReportesTest`, `PosCobroTest` |
| RB-12 OWASP | CP-13 | `SecurityHeadersTest` (XSS, CSRF, encabezados), `EnsureUserIsActiveTest`, `MfaServiceTest` y `SeguridadControllerTest` (secretos con hash), `UsuarioControllerTest` (hashes no expuestos) |
| RB-17 Pruebas unitarias | — | `tests/Unit/*` (47) |
| Procesos críticos (README P1) | CP-03 a CP-06, CP-08 a CP-12, CP-15, CP-35 a CP-37 | `Services/Ventas/*`, `AsistenciaControllerTest`, `TareaControllerTest`, `ModelosTest`, `RequerimientosServiceTest`, `InventarioAdminTest`, `TareasAdminTest`, `ReportesTest` |
| Unidad 4 · Pruebas funcionales / E2E | CP-02, CP-07, CP-08, CP-14, CP-18, CP-19, CP-23 a CP-25, CP-28, CP-31, CP-32 | `probar-acceso.mjs` (14 verificaciones), `probar-flujo-pos.mjs` (10), `probar-flujo-kds.mjs` (7), `probar-reconexion-kds.mjs` (6), `medir-kds.mjs` |
| Unidad 4 · Pruebas de seguridad | CP-02, CP-13, CP-28 a CP-33 | `SecurityHeadersTest`, `EnsureRoleTest`, `LoginControllerTest`, `TokenApiControllerTest`, `RecuperacionPasswordControllerTest`, `probar-acceso.mjs` (403, CSRF, bloqueo, encabezados) |
| Unidad 4 · Monitoreo y logging | CP-34 | `MonitoreoTest` |
| Unidad 4 · Respaldos | CP-27 | `RespaldoTest` + restauración manual en MySQL |
| Unidad 4 · Pruebas unitarias con cobertura | — | `tests/Unit/*` (47) y cobertura total de 90.4 % en la CI |

### 4.7. Ejecuciones registradas

| Fecha | Comando | Resultado |
| :--- | :--- | :--- |
| 2026-11-10 | `php artisan test --compact` (inicio) | 1 falla (`ExampleTest`: 302 ≠ 200), 1 pasa |
| 2026-11-10 | `php artisan route:list --except-vendor` | Falla: no existe `Admin\UsuarioController` |
| 2026-11-10 | `php artisan test --compact` (`1d0fd37`) | 106 pasan, 0 fallan (322 aserciones) |
| 2026-11-10 | `php artisan test --compact` (`d8534d9`) | 134 pasan, 0 fallan (422 aserciones) |
| 2026-11-10 | Capturas Edge headless (1920×1080 y 500 px) | Sin elementos encimados; POS y KDS se reacomodan en una columna en celular |
| 2026-11-11 | `php artisan route:list --except-vendor` (`43aa784`) | Funciona: 51 rutas |
| 2026-11-11 | `php artisan test --compact` (`6412274`) | Primera ejecución: 4 fallas → corregidas (2 aserciones mal planteadas, regla de usuario, prueba de token); final **212 pasan, 0 fallan** (607 aserciones) |
| 2026-11-11 | `php artisan test --compact --testsuite=Unit` | **47 pasan** (57 aserciones) |
| 2026-11-11 | `php artisan test --compact --testsuite=Feature` | **165 pasan** (550 aserciones) |
| 2026-11-11 | `npm run build` | Compila sin errores |
| 2026-11-11 | `php artisan migrate:fresh --seed` en MySQL `cafesync` | 7 migraciones y 4 seeders correctos; tipos verificados en `information_schema`: `bigint unsigned`, `decimal(10,2)`, `decimal(12,3)`, `int unsigned`; 26 llaves foráneas |
| 2026-11-11 | Suite en MySQL `cafesync_pruebas` (primera ejecución) | **43 fallan, 169 pasan**: `Data too long for column 'folio'` (D-17) |
| 2026-11-11 | Suite en MySQL tras corregir D-17 (`74a463f`) | **212 pasan, 0 fallan** |
| 2026-11-11 | Concurrencia: 6 procesos `tinker` en paralelo cierran la misma orden en MySQL | 6 terminan sin error; un solo descuento (2 movimientos); orden cerrada |
| 2026-11-11 | Envío real de recuperación por correo (`RecuperacionPasswordService::solicitar('gerente', correo)`) con SMTP de Mailtrap | El servidor SMTP aceptó el mensaje; la solicitud quedó vigente; sin errores en el log. La recepción en la bandeja se confirma en M-07 |
| 2026-11-11 | `php artisan test --compact` y suite en MySQL (`20e8093`) | **217 pasan, 0 fallan** (650 aserciones) en ambos gestores |
| 2026-11-23 | Suite antes de integrar el Sprint 2 en `main` | **217 pasan, 0 fallan** |
| 2026-11-23 | Suite en `feature/kds-administracion-estaciones`, SQLite y MySQL; `npm run build` | **232 pasan, 0 fallan** (689 aserciones) en ambos gestores; compila sin errores |
| 2026-11-23 | `node tests/Rendimiento/medir-kds.mjs --ordenes=20` | 20/20 bajo 1 s; p95 828 ms; máximo 831 ms; 20 órdenes de prueba canceladas |
| 2026-11-23 | `node tests/Rendimiento/medir-kds.mjs --ordenes=30` | 30/30 bajo 1 s; p95 821 ms; máximo 841 ms; 30 órdenes de prueba canceladas; código de salida 0 |
| 2026-11-23 | `node tests/Rendimiento/probar-reconexion-kds.mjs --desconexion=6000` | 6/6 verificaciones pasan; recuperación 4565 ms después de volver la red; orden de prueba cancelada |
| 2026-11-23 | `node tests/Rendimiento/medir-kds.mjs --ordenes=5` (tras mover el código común a `escenario-kds.mjs`) | 5/5 bajo 1 s; p95 807 ms |
| 2026-11-23 | `probar-reconexion-kds.mjs` ×3 con la corrección de D-19 | 6/6 en cada ejecución; recuperación 288, 267 y 286 ms |
| 2026-11-23 | `node tests/Rendimiento/probar-flujo-kds.mjs` | 7/7 verificaciones pasan; código de salida 0. Se mostró el aviso de limpieza del perfil temporal (D-20 sigue ocurriendo en forma de aviso) |
| 2026-11-23 | Primer intento de terminar Edge con `taskkill /T` sobre el PID lanzado | El script no terminó (se detuvo con `timeout`: código 124) y Edge siguió activo con 13 procesos del perfil; causa: el PID era del lanzador, no del navegador |
| 2026-11-23 | Suite completa en `main` tras integrar todas las ramas del Sprint 3-4 | **232 pasan, 0 fallan** (689 aserciones) en SQLite y en MySQL; 47 unitarias |
| 2026-11-25 | `php artisan migrate` en `cafesync` (desarrollo) con las 5 migraciones nuevas | Fallo en la 4.ª (D-22); el rollback posterior revirtió de más (D-23) |
| 2026-11-25 | Ciclo de migraciones en `cafesync_pruebas`: `migrate:fresh`, `migrate:rollback --step=5` (verificado con `migrate:status`), `migrate` | Las 5 nuevas se aplican y revierten sin errores en MySQL |
| 2026-11-25 | Suite completa en `feature/catalogo-modelo-datos` | **249 pasan, 0 fallan** (723 aserciones) en SQLite y en MySQL |
| 2026-11-25 | Suite completa en `feature/catalogo-calculo-renglon` | **265 pasan, 0 fallan** (784 aserciones) en SQLite y en MySQL; `CalculadoraRenglonTest` 16/16 |
| 2026-12-04 | Suite completa en `main` (`9978011`) para el informe del expediente | 265 pasan en SQLite (94 s; 53 unitarias en 0.4 s y 212 de integración en 8.6 s por separado) y en MySQL (27 s). `composer audit`: 33 avisos en 7 paquetes (D-18 creció) |
| 2026-12-07 | `migrate:fresh --seed` en MySQL `cafesync_pruebas` con el catálogo nuevo y `db:seed --class=CatalogoSeeder` por segunda vez | Sin errores; CatalogoSeeder 4.5 s. 4 estaciones, 27 categorías, 109 productos, 258 presentaciones, 231 recetas, 825 líneas de receta, 134 insumos, 32 grupos, 143 opciones; 0 presentaciones vendibles sin receta; la segunda ejecución no cambió ningún conteo |
| 2026-12-07 | `CatalogoSeederTest` | Primera ejecución: 12 de 13 pasan; la de combos falló por cargar una relación de forma diferida en la propia prueba (la aplicación prohíbe la carga diferida). Corregida y agrupada en 6 pruebas para sembrar menos veces: **6/6** (474 aserciones, 8 s) |
| 2026-12-07 | Suite completa en `feature/catalogo-semilla` | **272 pasan, 0 fallan** (1272 aserciones) en SQLite (75 s) y en MySQL (59 s) |
| 2026-12-08 | Tras actualizar dependencias (`fix/dependencias-seguridad`): `composer audit`, suite en ambos gestores, `npm run build` | Sin avisos de seguridad; **272 pasan, 0 fallan** en SQLite (91 s) y en MySQL (55 s); compila sin errores |
| 2026-12-08 | Pruebas manuales del responsable (§4.8) | M-01, M-02, M-03, M-04, M-06 y M-07 pasan; M-05 (app de autenticación) falla porque no se configuró ninguna app; M-08: SMS pasa, llamada falla (D-24) |
| 2026-12-08 | Suite en `feature/mfa-por-correo-y-sms`; ciclo de la migración nueva en `cafesync_pruebas` (aplicar, revertir, aplicar) y `migrate` en `cafesync` | **273 pasan, 0 fallan** (1336 aserciones) en SQLite (12 s) y en MySQL (39 s); la migración se aplica y revierte sin errores. `phpunit.xml` deja vacías las variables de Twilio para que ninguna prueba use las credenciales reales del `.env` |
| 2026-12-08 | Liberación `v0.5.0`: etiqueta sobre `0670de6`; flujo «Liberación» `48204134967` | Verde: CI en SQLite (1 min 57 s) y MySQL (2 min 48 s) y publicación (26 s). Release **CaféSync v0.5.0** marcado como *Latest*, con las notas de `CHANGELOG.md` y el paquete `cafesync-v0.5.0.tar.gz` (479 KB, 529 entradas: código de la etiqueta y `public/build`, sin `.env`, `vendor/` ni `node_modules/`; sin `CHANGELOG.md`, D-30) |
| 2026-12-08 | Releases `v0.1.0`, `v0.2.0` y `v0.4.0` con `gh release create` y las notas de cada versión de `CHANGELOG.md` | Publicados sin paquete, porque esos commits no tienen el flujo de liberación |
| 2026-12-08 | CI `48203662816` en `main` (`0670de6`), antes de crear la etiqueta (README §27.11, paso 8) | Verde; cobertura **90.4 %** |
| 2026-12-08 | Extracción de notas con el `awk` de `release.yml` sobre `CHANGELOG.md` | Cada versión obtiene su sección; una versión inexistente da un archivo vacío y la liberación fallaría, como se espera |
| 2026-12-08 | Suite completa en `docs/seguimiento-unidad-4` (SQLite, MySQL y solo unitarias) | **320 pasan** en SQLite (1672 aserciones); **319 pasan y 1 se omite** en MySQL (1666 aserciones; la omitida es la restauración de `RespaldoTest`, §4.4); **47 unitarias** pasan (72 aserciones) |
| 2026-12-08 | `composer audit` y `npm audit --omit=dev` | Sin avisos de seguridad en ambos |
| 2026-12-08 | Pruebas nuevas de los Sprints 5B y 6 en sus ramas (`InventarioAdminTest`, `TareasAdminTest`, `ReportesTest`, `PosCobroTest` + `OrdenControllerTest`) | 8/8, 6/6, 5/5 y 18/18 en SQLite |
| 2026-12-08 | Despliegue en https://178.156.202.185: recorrido con `curl` y sesión de gerente | `/up` 200 con TLS válido (verificación 0); HTTP → 301 a HTTPS; inicio de sesión 302 al panel; **27 pantallas GET responden 200**; CSV 200 `text/csv`; CSS y JS compilados 200; cookies `secure` y `httponly`; CSP y encabezados presentes |
| 2026-12-08 | `node tests/Rendimiento/probar-acceso.mjs --url=https://178.156.202.185` | **14/14** verificaciones pasan en Edge real contra producción |
| 2026-12-08 | `node tests/Rendimiento/probar-flujo-pos.mjs --url=https://178.156.202.185` | **10/10** verificaciones pasan: venta de $125 personalizada, KDS «Abierta» → «Pagada», cambio de $75, preparación, entrega, cierre y ticket en PDF (la venta queda como dato de ejemplo) |
| 2026-12-08 | CI `48208203642` en `main` (`503edbd`), antes de crear la etiqueta (README §27.11) | Verde en SQLite y MySQL; cobertura de `app/` **93.7 %** (mínimo 85 %) |
| 2026-12-08 | Liberación `v0.6.0`: etiqueta sobre `503edbd`; flujo «Liberación» `48208715190` | Verde: CI en SQLite y MySQL y publicación. Release **CaféSync v0.6.0** marcado como *Latest* con las notas de `CHANGELOG.md` y el paquete `cafesync-v0.6.0.tar.gz` (491 KB, 558 entradas: incluye `CHANGELOG.md` —D-30 verificado— y `public/build`; sin `.env`, `vendor/` ni `node_modules/`) |
| 2026-12-08 | Tiempo de respuesta de 10 pantallas principales (RNF-10): 6 peticiones GET internas por pantalla con sesión de gerente sobre MySQL `cafesync` (109 productos, 134 insumos, 15 órdenes); se descarta la primera | Todas 200. Medianas: panel 19 ms, POS 76 ms (15 consultas), órdenes 19 ms, KDS 15 ms, ingredientes 18 ms, inventario 24 ms, asignaciones 16 ms, reporte de ventas 18 ms, reporte de operación 17 ms, productos 23 ms; máximo 81 ms (POS) |
| 2026-12-08 | Suite completa en `main` (`ee0f659`) al cierre de los Sprints 5B y 6 (SQLite, MySQL y solo unitarias) | **340 pasan** en SQLite (1790 aserciones, 83 s); **339 pasan y 1 se omite** en MySQL (1784 aserciones, 187 s; la omitida es la restauración de `RespaldoTest`); **47 unitarias** (72 aserciones). 0 fallan |
| 2026-12-08 | CI `48181835051` en `main` (`5111500`) con `--min=85` | Verde: SQLite con cobertura **90.4 %** (2 min 36 s) y MySQL (3 min 9 s) |
| 2026-12-08 | CI `48180525499` en `main` (`930c9c4`), primera medición de cobertura | Verde; cobertura total de `app/` **90.4 %**; los archivos con menos cobertura son `Cuenta/MfaController` (46.9 %) y `PlantillaTarea` (33.3 %), y quedan en 0 % `Rol`, `EstadoPago`, `NombreRol` y `TipoMovimientoCaja` |
| 2026-12-08 | `node tests/Rendimiento/probar-acceso.mjs` | **14/14** verificaciones pasan en Edge real |
| 2026-12-08 | Suite en `feature/monitoreo-logging` | **320 pasan** en SQLite; en MySQL **319 pasan y 1 se omite**; la primera ejecución en MySQL falló por el orden de las claves JSON (D-28) |
| 2026-12-08 | `node tests/Rendimiento/probar-flujo-pos.mjs` (B-58) | Primera ejecución: no encontró la pantalla de Barra fría (expresión regular corta); corregida: **10/10** verificaciones, código 0. `probar-flujo-kds.mjs` falló al buscar la estación (el POS ya no agrupa por estación); con `data-estacion`: 7/7. `medir-kds.mjs --ordenes=5`: 5/5 bajo 1 s, p95 882 ms. `probar-reconexion-kds.mjs --desconexion=3000`: 6/6. CI de B-57 en GitHub: correcta |
| 2026-12-08 | Suite en `feature/admin-catalogo` | **315 pasan** en SQLite (1643 aserciones); en MySQL **314 pasan y 1 se omite** (restauración). La prueba de la foto falló primero porque el PHP de XAMPP no tiene la extensión GD; se usa una imagen PNG real incrustada. No se pudo revisar en Edge porque la contraseña de `gerente` en la base de desarrollo ya no es la de demostración (probablemente cambió en M-07); queda como prueba manual M-09 |
| 2026-12-08 | Suite y Edge real en `feature/kds-comanda-detallada` | **300 pasan** en SQLite; en MySQL **299 pasan y 1 se omite** (restauración). En Edge, la pantalla de Barra fría mostró la bebida de $125 con su personalización, comentario y «Abierta · sin cobrar», y Cocina el croissant del combo «SIN JAMÓN» con la papa como «Parte del combo». La orden de prueba se canceló sin merma (no se había empezado) |
| 2026-12-08 | Respaldo y restauración en MySQL `cafesync_pruebas`: respaldo de 267 KB, se desactivaron los productos y se borraron las líneas de receta, y `cafesync:restaurar --force` devolvió 109 productos activos y 825 líneas. Respaldo real de `cafesync` (283 KB) | Correcto; los respaldos de la base de pruebas se borraron de la carpeta |
| 2026-12-08 | Suite y Edge real en `feature/pos-cobro` | **297 pasan** en SQLite (1543 aserciones); en MySQL **296 pasan y 1 se omite** (restauración, ver arriba). En Edge: apertura de caja con $500, cobro en efectivo de $52 con $100 → cambio $48, ticket correcto y PDF generado, caja con $552 esperados; sin errores de JavaScript. Primera corrida en MySQL: 3 pruebas de respaldo asumían nombres de SQLite; se hicieron independientes del motor |
| 2026-12-08 | Suite y Edge real en `feature/pos-orden-abierta` | **283 pasan, 0 fallan** (1419 aserciones) en SQLite (21 s) y en MySQL (65 s). En Edge: bebida del ejemplo personalizada en el panel = $125.00; combo de croissant sin jamón = $84.00; total $209.00; sin errores de JavaScript. La primera ejecución mostró que el POS retomaba una orden del flujo anterior (M-02): se corrigió y se agregó su prueba. Las órdenes de prueba del navegador se cancelaron en la base de desarrollo |
| 2026-12-08 | Suite en `refactor/quitar-recuperacion-por-llamada` | **273 pasan, 0 fallan** (1336 aserciones) en SQLite (16 s) y en MySQL (44 s); la prueba de la llamada se reemplazó por una que comprueba que ya no se ofrece ni se acepta |
| 2026-11-23 | Corrección final de D-20: `probar-flujo-kds.mjs` ×3, `probar-reconexion-kds.mjs`, `medir-kds.mjs --ordenes=5` | 7/7, 7/7, 7/7, 6/6 y p95 666 ms; todos con código 0, sin avisos, 0 perfiles y 0 procesos de Edge de prueba restantes |
| 2026-11-23 | Con la corrección de D-20: `medir-kds.mjs --ordenes=3` ×3 y `probar-reconexion-kds.mjs --desconexion=3000` | Sin errores ni avisos de limpieza; p95 572, 527 y 749 ms; reconexión 6/6; sin perfiles temporales restantes |
| 2026-11-23 | `medir-kds.mjs --ordenes=10` con la corrección de D-19; `php artisan test --filter=Kds` | Mediana 528 ms, p95 841 ms; 20 pruebas PHP del KDS pasan. El script terminó con error al borrar el perfil temporal de Edge (`EPERM`) después de medir y cancelar: D-20 |

### 4.8. Pruebas manuales (las ejecuta el responsable)

Las pruebas automatizadas no ejecutan JavaScript en un navegador real. Antes de cerrar formalmente el Sprint 2:

| # | Prueba | Pasos | Esperado | Resultado |
| :---: | :--- | :--- | :--- | :--- |
| M-01 | Login en navegador | `php artisan migrate:fresh --seed` → `composer run dev` → entrar como `gerente` | Abre el panel | **Pasa** (responsable, 2026-12-08) |
| M-02 | Carrito del POS | Como `cajero`, tocar 2 productos, cambiar cantidades, elegir Drive-Thru, enviar | Mensaje «Orden … enviada»; aparece en Órdenes con su canal | **Pasa** (responsable, 2026-12-08) |
| M-03 | Reloj con teclado táctil | En Reloj checador, PIN 1111 con el teclado → Entrada | «Entrada registrada para Carlos…»; aparece en Asistencias del gerente | **Pasa** (responsable, 2026-12-08) |
| M-04 | Multisesión con dos navegadores | Entrar como `cajero` en dos navegadores; cerrar uno desde Seguridad de la cuenta | El otro navegador vuelve al login al navegar | **Pasa** (responsable, 2026-12-08) |
| M-05 | MFA real | **Versión vigente (desde 2026-12-08):** en «Seguridad de la cuenta» elegir *Correo electrónico* (o *Mensaje SMS* si hay teléfono), pulsar «Enviar código de activación», escribir el código recibido y guardar los códigos de recuperación; cerrar sesión y volver a entrar | Tras la contraseña llega un código por el canal elegido y la sesión abre solo al escribirlo | 2026-12-08, versión con app de autenticación: **Falla** — el responsable no configuró ninguna app. Se decidió quitar la app y enviar el código por correo o SMS (§8.1). **Pasa** con la verificación por correo (responsable, 2026-12-08) |
| M-06 | Alta de usuario | Como gerente, crear un empleado con PIN y entrar con él | Entra y registra asistencia con su PIN | **Pasa** (responsable, 2026-12-08) |
| M-07 | Correo en Mailtrap | Abrir la bandeja del sandbox de Mailtrap | Correo «Código para recuperar tu contraseña de CaféSync» para `gerente@cafesync.test` del 2026-11-11; repetir desde «¿Olvidaste tu contraseña?» y completar el cambio con el código | **Pasa** (responsable, 2026-12-08) |
| M-09 | Administración del catálogo (B-57) | Como `gerente`: en «Productos y recetas» editar el Latte Clásico (cambiar el precio del Chico y subir una foto), abrir «Receta» y guardar; en «Personalizaciones» cambiar el precio de un jarabe; en el POS revisar precio, foto y jarabe | El POS muestra el precio nuevo, la foto y el precio del jarabe; la receta queda en versión 2 | **Fuera del alcance por decisión del responsable** (2026-12-08); el mismo flujo lo verifica la prueba automática `CatalogoAdminTest` (CP-26) |
| M-08 | SMS y llamada reales | Regenerar la API Key en Twilio, llenar `TWILIO_API_KEY` y `TWILIO_API_SECRET` en `.env`, registrar un teléfono verificado en «Seguridad de la cuenta» y recuperar por SMS y por llamada | Llega el código, se acepta y se cambia la contraseña | 2026-12-08: **SMS pasa** (responsable). La llamada falló («Delivery channel disabled: CALL», D-24) y el responsable decidió **retirarla**: M-08 queda cumplida con el SMS |

---

## 5. Matriz de cumplimiento

### 5.1. Requisitos funcionales

| ID | Requisito | Prio | Sprint | Estado | Evidencia | Pendiente |
| :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| RF-01 | Autenticación y roles | P1 | 2 | **CUMPLIDO** (automático) | `LoginControllerTest`, `EnsureRoleTest`, `UsuarioControllerTest`; M-01 y M-06 pasan | — |
| RF-02 | Clasificación por canal | P1 | 2 | **CUMPLIDO** | CP-05; M-02 pasa | — |
| RF-03 | Captura de venta | P1 | 2 | **CUMPLIDO** | `PosControllerTest`, `OrdenServiceTest`, `PosOrdenControllerTest`; M-02 pasa | — |
| RF-04 | Enrutamiento por estación | P1 | 3-4 | **CUMPLIDO** (automático) | CP-06; administración de estaciones (`EstacionControllerTest`); Edge real (`probar-flujo-kds.mjs`, `probar-flujo-pos.mjs`) | — |
| RF-05 | Actualización del KDS | P1 | 3-4 | **CUMPLIDO** | `KdsControllerTest`; CP-07 medido en navegador real; cambio a «lista» desde los botones y persistencia al recargar (`probar-flujo-kds.mjs`) | Repetición en red local fuera del alcance por decisión del responsable |
| RF-06 | Help Mode | P1 | 3-4 | **CUMPLIDO** | CP-08 automático y en Edge real | — |
| RF-07 | Configuración de recetas | P1 | 5 | **CUMPLIDO** | `RecetaServiceTest`; recetas versionadas por presentación desde «Productos y recetas» (`CatalogoAdminTest`, CP-26) | — |
| RF-08 | Descuento por receta | P1 | 5 | **CUMPLIDO** | CP-09, CP-10 (incluida concurrencia en MySQL), CP-19; movimientos visibles en «Inventario» (CP-11) | — |
| RF-09 | Inventario administrativo | P1 | 5 | **CUMPLIDO** | `InventarioServiceTest`, `InventarioAdminTest`; CP-11, CP-35 | — |
| RF-10 | Registro de asistencia | P1 | 2 | **CUMPLIDO** | CP-03, CP-04, `AsistenciaReporteControllerTest`; M-03 pasa | — |
| RF-11 | Asignación y cumplimiento de tareas | P1 | 5 | **CUMPLIDO** | `TareaControllerTest`, `TareasAdminTest`; CP-12, CP-36 | — |
| RF-12 | Protección de reportes y administración | P1 | 2 | **CUMPLIDO** | `EnsureRoleTest` y una prueba de rol en cada pantalla nueva (`InventarioAdminTest`, `TareasAdminTest`, `ReportesTest`, `MonitoreoTest`) | — |
| RF-13 | Reporte de ventas | P2 | 6 | **CUMPLIDO** | `ReportesTest`; CP-15 (pantalla y CSV) | — |
| RF-14 | Aviso de bajo inventario | P2 | 5 | **CUMPLIDO** | `DashboardControllerTest`, `InventarioAdminTest` («Reabastecer»); CP-35 | — |
| RF-15 | Reconexión / contingencia | P2 | 3-4 | **CUMPLIDO** | CP-14 pasa: aviso, recuperación en ~0.3 s sin recargar y sin duplicados; ticket de 80 mm imprimible desde el navegador (CP-24) | Impresoras dedicadas fuera del alcance (README §6) |

### 5.2. Requisitos no funcionales

| ID | Atributo | Estado | Evidencia / pendiente |
| :--- | :--- | :--- | :--- |
| RNF-01 | Actualización < 1 s | **CUMPLIDO** en el entorno de prueba | 50 órdenes medidas con navegador real: p95 ≈ 0.83 s, máximo 0.84 s (CP-07); p95 882 ms el 2026-12-08. La repetición con dispositivos en red local quedó fuera del alcance por decisión del responsable |
| RNF-02 | Seguridad por rol | **CUMPLIDO** | `EnsureRoleTest` y pruebas de rol de cada pantalla: acceso desde la interfaz y por ruta directa |
| RNF-03 | Usabilidad táctil 1920×1080 | **CUMPLIDO** en navegador | Controles de 44–64 px; capturas a 1920×1080 y 500 px; POS y KDS operados en Edge real. La prueba en una pantalla táctil física quedó fuera del alcance por decisión del responsable |
| RNF-04 | Integridad transaccional | **CUMPLIDO** | Reversión ante falla y repetición probadas en SQLite y MySQL; 6 cierres simultáneos en MySQL producen un solo descuento |
| RNF-05 | Consistencia de unidades | **CUMPLIDO** (lógica) | `UnidadMedidaTest`, `InventarioServiceTest`, `RecetaServiceTest` contra cálculo manual |
| RNF-06 | Validación de datos | **CUMPLIDO** | CP-13; mensajes en español |
| RNF-07 | Confidencialidad de credenciales | **CUMPLIDO** | Contraseña, PIN, respuesta y códigos con hash (también el código de MFA enviado por correo); probado que no aparecen en vistas ni en claro en la BD |
| RNF-08 | Disponibilidad de red | **CUMPLIDO** | CP-14: el usuario recibe una indicación clara al perder la comunicación y la pantalla se recupera sola |
| RNF-09 | Mantenibilidad | **CUMPLIDO** | Reglas de pedido, receta e inventario en servicios (`CalculadoraRenglon` es la única implementación del precio y el consumo), controladores delgados, patrones documentados (README §13.6), Pint y cobertura mínima de 85 % en la CI |
| RNF-10 | Rendimiento de consulta | **CUMPLIDO** en el entorno de prueba | Medido el 2026-12-08 en MySQL `cafesync` (109 productos, 134 insumos): 10 pantallas principales responden en 15–76 ms de mediana con 4 a 15 consultas cada una (§4.7); carga diferida prohibida fuera de producción para evitar consultas N+1 |

### 5.3. MVP (README §7.1)

| # | Funcionalidad P1 | Estado |
| :---: | :--- | :--- |
| 1 | Acceso con roles y reloj checador | **CUMPLIDO** (automático; M-01, M-03 y M-06 pasan) |
| 2 | Punto de Venta básico | **CUMPLIDO** (automático; M-02 pasa; Edge real) |
| 3 | Pantallas KDS por zona | **CUMPLIDO** (automático + CP-07 y CP-14 en navegador real) |
| 4 | Inventario por receta | **CUMPLIDO** (descuento probado en SQLite y MySQL; pantallas de B-38) |
| 5 | Separación de permisos | **CUMPLIDO** en todas las pantallas |
| 6 | Datos base de prueba | **CUMPLIDO** (seeders en MySQL) |

### 5.4. Criterios de la rúbrica

| ID | Criterio | Estado | Evidencia | Pendiente |
| :--- | :--- | :--- | :--- | :--- |
| RB-01 | Login con usuario o correo | **CUMPLIDO** (automático) | §4.6 | M-01 |
| RB-02 | Intentos repetidos | **CUMPLIDO** | Bloqueo de login, PIN y código | — |
| RB-03 | MFA real | **CUMPLIDO** (automático) | Desafío obligatorio con código por correo o SMS, de un solo uso, con vigencia de 10 minutos e intentos limitados | M-05 pasa (2026-12-08) |
| RB-04 | Tokens distintos de la sesión | **CUMPLIDO** | Emisión, permisos, vencimiento y revocación probados con token real | — |
| RB-05 | Cierre de sesión seguro | **CUMPLIDO** | `logout` + `invalidate` + `regenerateToken` | — |
| RB-06 | Multisesiones y cierre remoto | **CUMPLIDO** (automático) | Cookie revocada pasa de 200 a 401 | M-04 |
| RB-07 | Recuperación por correo | **CUMPLIDO en sandbox** | Flujo probado con `Mail::fake`; recepción confirmada en Mailtrap (M-07, 2026-12-08) | SMTP productivo fuera del alcance por decisión del responsable |
| RB-08 | Recuperación por pregunta | **CUMPLIDO** | Flujo completo | — |
| RB-09 | Recuperación por SMS | **CUMPLIDO** | Twilio Verify con SDK oficial; probado con cliente simulado y con SMS real (M-08, 2026-12-08) | — |
| RB-10 | Recuperación por llamada | **RETIRADO** por decisión del responsable (2026-12-08) | Se implementó con Twilio Verify y se probó con cliente simulado; ya no se ofrece. La recuperación sigue disponible por correo, SMS y pregunta secreta | Si la rúbrica exige la llamada, se puede restaurar desde el historial de Git (rama `refactor/quitar-recuperacion-por-llamada`) |
| RB-11 | Autorización en el backend | **CUMPLIDO** | `rol:gerente` en todo `/admin`; `EnsureRoleTest` y una prueba de rol en cada pantalla nueva (`InventarioAdminTest`, `TareasAdminTest`, `ReportesTest`, `MonitoreoTest`, `CatalogoAdminTest`) | — |
| RB-12 | OWASP | **CUMPLIDO** | XSS, CSRF, encabezados y CSP, hashes, cuentas inactivas, errores propios, bloqueo por intentos, autorización en el servidor, bitácora de seguridad, `composer audit` y `npm audit` sin avisos (revisión final del 2026-12-08) | — (en producción: HTTPS, `SESSION_SECURE_COOKIE` y `SESSION_ENCRYPT` activos; README §27.12) |
| RB-13 | 2–3 patrones de diseño | **CUMPLIDO** | Observer (`app/Observers/OrdenObserver.php`), Repository (`app/Repositories/InventarioRepository.php`) y Strategy (`app/Services/Recuperacion/Estrategia*.php`), documentados en README §13.6; revisados el 2026-12-08 | — |
| RB-14 | Interfaz atractiva y responsiva | **CUMPLIDO** | Sistema visual y componentes comunes en todas las pantallas (sprints 2 a 6); tablas con desplazamiento horizontal en celular; capturas a 1920 y 500 px (§4.7); POS, KDS y caja revisados en Edge real | La prueba en una pantalla táctil física quedó fuera del alcance por decisión del responsable |
| RB-15 | GitHub Flow, PR, protección | **CUMPLIDO** (ramas, commits, CI y versiones) | Una rama por tarea con prefijos del README, commits semánticos, merges `--no-ff`, plantilla de PR, CI en cada `push` y versiones etiquetadas (README §27.11). `gh` ya usa la cuenta propietaria (§11.4) | PR y protección de `main` fuera del alcance por decisión del responsable: proyecto individual sin segundo revisor (§8.2-12) |
| RB-16 | Metodología y riesgos | **CUMPLIDO** | Este documento: registro de los sprints 0 a 6 (§3), tablero (§7), decisiones (§8), riesgos actualizados (§9) y bitácora (§10) | — |
| RB-17 | Pruebas verificables (incluidas unitarias) | **CUMPLIDO** | 340 pruebas (47 unitarias y 293 de integración) en SQLite y MySQL, 5 scripts E2E en Edge real y cobertura medida en la CI con mínimo de 85 % (§4) | — (la repetición de CP-07 y CP-14 en red local quedó fuera del alcance por decisión del responsable) |
| RB-18 | README refleja el estado real | **CUMPLIDO** | README actualizado al cierre del Sprint 6 (estado, alcance implementado, ejecución, respaldos, CI, liberación, seguridad y monitoreo) | — |
| RB-19 | MySQL | **CUMPLIDO** | Base `cafesync` migrada y sembrada; 339 pruebas pasan en MySQL (1 omitida, §4.4) y la CI la ejecuta en cada `push`; concurrencia verificada | — |
| RB-20 | `.env.example` sin secretos | **CUMPLIDO** | `e4a1de7`; `.env` ignorado | — |

### 5.5. Criterios específicos de la rúbrica de la Unidad 4

Relación de cada criterio de la rúbrica con el lugar donde se cumple, para revisarlo con el docente. El estado sigue las convenciones del inicio del documento; ninguno se marca como aprobado por el docente.

| Criterio | Estado | Dónde está | Pendiente |
| :--- | :--- | :--- | :--- |
| Plan de pruebas | **CUMPLIDO** | §4.0 (objetivo, alcance, criterios de aceptación y suspensión, herramientas, entornos, responsables, calendario), §4.1 (tipos) y §4.2 (cómo ejecutarlas) | — |
| Pruebas unitarias | **CUMPLIDO** | `tests/Unit` (47, inventario en §4.3); cobertura de `app/` de 93.7 % (CI `48208203642`) en el resumen de cada ejecución de la CI y reporte HTML descargable (README §27.10) | — |
| Pruebas de integración | **CUMPLIDO** | `tests/Feature` (293, inventario en §4.4): controladores HTTP con vistas, servicios y base de datos real, en SQLite y en MySQL; flujos completos de orden, cobro, caja, inventario, tareas y reportes | — |
| Pruebas funcionales / E2E | **CUMPLIDO** | `tests/Rendimiento`: `probar-acceso.mjs` (autenticación, rutas seguras, recuperación de contraseña), `probar-flujo-pos.mjs`, `probar-flujo-kds.mjs`, `probar-reconexion-kds.mjs` y `medir-kds.mjs`; resultados en §4.7 | — |
| Pruebas de seguridad | **CUMPLIDO** | §4.6 (RB-01 a RB-12 y fila de la Unidad 4): autenticación, MFA, autorización, rutas protegidas, CSRF, XSS, encabezados, tokens con permisos y vencimiento, bloqueo por intentos; `composer audit` y `npm audit` | — (en producción con HTTPS, cookies seguras y sesión cifrada; `probar-acceso.mjs` 14/14 contra el servidor) |
| Documentación de casos de prueba | **CUMPLIDO** | §4.5: CP-01 a CP-38 con ID, caso, tipo, precondiciones, pasos, prueba automatizada, esperado, obtenido, estado y fecha | — |
| Registro y gestión de defectos | **CUMPLIDO** | §6: D-01 a D-30 con severidad, descripción, pasos para reproducir, estado y resolución (rama o commit y prueba); ninguno abierto | — |
| CI/CD o automatización de pruebas | **CUMPLIDO** | `.github/workflows/ci.yml` (formato, front, suite en SQLite con cobertura y en MySQL en cada `push`) y `release.yml` (entrega continua: al etiquetar una versión ejecuta la CI y publica el Release con su paquete); ejecuciones en la pestaña *Actions* de GitHub (§4.7) | El despliegue en el servidor se hace a mano con los pasos de README §27.12; no se automatizó |
| Proceso de liberación (release) | **CUMPLIDO** | README §27.11 (versionado semántico, lista de verificación, liberación automática, estrategia de despliegue y plan de reversión), `CHANGELOG.md`, etiquetas `vX.Y.Z` y Releases de GitHub (`v0.1.0`, `v0.2.0`, `v0.4.0`, `v0.5.0` y `v0.6.0` publicados el 2026-12-08; §4.7) | — |
| Despliegue en producción / entorno final | **CUMPLIDO** | **https://178.156.202.185** en Hetzner Cloud (Ubuntu 26.04, Nginx, PHP 8.5, MySQL 8.4) con HTTPS de Let's Encrypt; pasos y verificación en README §27.12 y §3.9; estrategia de versiones y plan de reversión en README §27.11 | — |
| Monitoreo y logging | **CUMPLIDO** en producción | Bitácora de seguridad, logs diarios, pantalla «Monitoreo» y `/up` (README §28.6, `MonitoreoTest`, CP-34), funcionando en el servidor: «Monitoreo» muestra `CaféSync 0.6.0` y la base conectada, y la bitácora registra los eventos de producción (§3.9) | — |
| Documentación de usuario / manual | **CUMPLIDO** | `MANUAL_USUARIO.md`: uso por pantalla, credenciales de prueba y flujos principales | — |

---

## 6. Defectos

Registro de los defectos encontrados en el proyecto. «Pasos para reproducir» describe cómo se observaba el defecto antes de corregirlo; «Estado y resolución» indica la rama o el commit que lo corrigió y la prueba que evita que regrese. La severidad sigue las convenciones del inicio del documento: **Crítico** (bloquea un proceso P1 o la seguridad), **Alto**, **Medio** y **Bajo**.

| ID | Severidad | Defecto | Pasos para reproducir | Estado y resolución |
| :--- | :--- | :--- | :--- | :--- |
| D-01 | Crítico | `routes/web.php` referenciaba 11 controladores inexistentes; `route:list` fallaba | Con el código del 2026-11-10, ejecutar `php artisan route:list --except-vendor` → error «Target class [Admin\UsuarioController] does not exist». | **Corregido** (`43aa784` + `44d8524`): 3 controladores del Sprint 2 creados; el resto de rutas comentadas con su sprint |
| D-02 | Crítico | No existían vistas Blade | Abrir `/login` con el código del 2026-11-10 → error de vista inexistente. | **Corregido** para el Sprint 2 (`983c53b`, `44d8524`); las vistas de sprints posteriores se crearán en su sprint |
| D-03 | Alto | Twilio sin configuración | Solicitar la recuperación por SMS sin variables de Twilio en `.env` → excepción por credenciales faltantes en lugar de «no disponible». | **Corregido** (`e4a1de7`) |
| D-04 | Alto | Sin pruebas de dominio | Ejecutar `php artisan test` el 2026-11-10 → solo existía la prueba de ejemplo y fallaba (302 ≠ 200). | **Corregido** (`1d0fd37`, `6412274`) |
| D-05 | Alto | SQLite en lugar de MySQL | Revisar `.env`: `DB_CONNECTION=sqlite`; las pruebas no detectaban límites propios de MySQL (ver D-17). | **Corregido** (2026-11-11): `.env` local apunta a MySQL 8.0.46; la suite corre en ambos gestores |
| D-06 | Medio | Trabajo sin commitear; sin `push` ni PR | `git status` mostraba el Sprint 2 sin commitear y `git log origin/main` no tenía esos commits. | **Corregido** (verificado 2026-12-08): `main` está publicado en GitHub y cada `push` ejecuta la CI; las ramas se integran localmente con `merge --no-ff` sin PR por ser un proyecto individual (§11.4) |
| D-07 | Medio | `.env.example` desactualizado | Comparar `.env.example` con las variables que usa `config/` → faltaban Twilio, correo y vencimiento de tokens. | **Corregido** (`e4a1de7`) |
| D-08 | Medio | Tokens sin vencimiento | Emitir un token de pantalla y usarlo semanas después → seguía siendo válido. | **Corregido** (`e4a1de7`) |
| D-09 | Medio | El empleado puede cancelar órdenes no cerradas | Entrar como empleado y cancelar una orden en curso → se permitía (se confirmó como comportamiento deseado). | **Resuelto por decisión del responsable** (2026-11-11): es el comportamiento esperado; prueba *lets an employee cancel an order that is not closed yet* (`20e8093`) |
| D-10 | Bajo | Mensajes de validación en inglés | Enviar un formulario vacío → mensajes de validación en inglés. | **Corregido** (`911abbf`) |
| D-11 | Bajo | MFA sin QR | Activar la verificación en dos pasos con app → no había código QR, solo la clave manual. | **Ya no aplica** (2026-12-08): la verificación en dos pasos dejó de usar una app de autenticación |
| D-12 | Bajo | PIN fallido detectado por texto del mensaje | Marcar asistencia con un PIN incorrecto → el sistema decidía el error comparando el texto del mensaje. | **Corregido** (`e4a1de7`) |
| D-13 | Bajo | `welcome.blade.php` sin uso | Abrir `/` en la versión inicial → aparecía la vista `welcome` de Laravel sin uso. | **Corregido** (`911abbf`) |
| D-14 | Bajo | Sesiones vacías si el driver no es `database` | Con `SESSION_DRIVER=file`, abrir «Seguridad de la cuenta» → lista de sesiones vacía sin explicación. | **Corregido** (`983c53b`): la pantalla lo explica |
| D-15 | Alto | Menú del gerente enlazaba pantallas con error 500 | Entrar como gerente y pulsar un enlace del menú de una pantalla aún no creada → error 500. | **Corregido** (`43aa784`): el menú solo muestra rutas registradas |
| D-16 | Bajo | Un error de `password_actual` se repetía en todos los formularios | En «Seguridad de la cuenta», enviar el formulario del PIN con la contraseña actual incorrecta → el error aparecía en todos los formularios. | **Corregido** (`5b55a44`): *error bags*; prueba *shows a form error only in the form that caused it* |
| D-17 | Crítico | En MySQL ninguna orden se guardaba: el folio temporal `TMP-<uuid>` (40 caracteres) excedía `ordenes.folio` VARCHAR(30). SQLite no valida la longitud | Con MySQL, crear una orden desde el POS → «Data too long for column 'folio'» y la orden no se guarda. | **Corregido** (`74a463f`): folio temporal `TMP<ULID>` de 29 caracteres; detectado al correr la suite en MySQL |
| D-18 | Medio | `composer audit` reporta 8 avisos de seguridad en 5 paquetes Symfony que trae Laravel (`http-foundation`, `http-kernel`, `mime`, `routing`, `yaml`); ninguno en `twilio/sdk` | Ejecutar `composer audit` → avisos de seguridad en paquetes de Symfony y Laravel. | Abierto — actualizar dependencias requiere aprobación (§8.2-9). **2026-12-04:** `composer audit` reporta 33 avisos en 7 paquetes: `laravel/framework` 19 (2 altos), `symfony/http-foundation` 5, `symfony/routing` 3, `symfony/http-kernel` 2, `symfony/mailer` 2, `symfony/mime` 1 y `symfony/yaml` 1. **Corregido el 2026-12-08** (rama `fix/dependencias-seguridad`, aprobado por el responsable): `composer update laravel/framework "symfony/*" --with-dependencies` dentro de las restricciones de `composer.json` (Laravel 12.70.0 → 12.76.0; Symfony 7.4.x → 7.4.22–7.4.25; 42 paquetes, sin cambios de versión mayor); `composer audit`: sin avisos; 272 pruebas pasan en SQLite y MySQL |
| D-19 | Bajo | Al volver la red, el KDS tardaba hasta ~6 s en recuperarse porque esperaba el siguiente reintento (la espera crece de 1.6 s a 10 s) | Abrir un KDS en Edge, cortar la red 6 s y restablecerla → la pantalla tardaba ~4.6 s en volver a «Conectado». | **Corregido** (rama `fix/kds-recuperacion-inmediata`): la pantalla escucha `offline`/`online` y consulta de inmediato al volver la red; recuperación medida 267–290 ms en 3 ejecuciones de CP-14 (antes 4565 ms) |
| D-20 | Bajo | Los scripts de `tests/Rendimiento` terminaban con error, o dejaban Edge abierto y su carpeta temporal, porque el ejecutable lanzado solo es un **lanzador**: el navegador real tiene otro PID y sus procesos hijos retienen el perfil | Ejecutar `node tests/Rendimiento/probar-flujo-kds.mjs` en Windows → Edge quedaba abierto o fallaba el borrado del perfil (EPERM). | **Corregido** en dos pasos: `fix/scripts-kds-limpieza-perfil` (el fallo de limpieza ya no falla la prueba) y `fix/scripts-kds-cerrar-procesos` (se cierra el WebSocket y se terminan solo los procesos de Edge que usan ese perfil). Un intento intermedio con `taskkill /T` sobre el PID del lanzador no funcionó y dejó el script sin terminar; se descartó. Verificado: 5 ejecuciones seguidas con código 0, sin avisos, sin perfiles ni procesos restantes |
| D-21 | Alto | `composer run dev` fallaba en Windows: lanzaba `php artisan pail`, que exige la extensión `pcntl` (inexistente en PHP para Windows), y por `--kill-others` se apagaban también el servidor, la cola y Vite. Lo reportó el responsable al preparar las pruebas manuales | Ejecutar `composer run dev` en Windows → Pail exige `pcntl` y se detienen servidor, cola y Vite. | **Corregido** (rama `fix/composer-dev-windows`): se quitó Pail del script; verificado: servidor 200, cola y Vite activos, estilos servidos por Vite (200) |
| D-22 | Medio | La migración de combos falló en MySQL: el nombre automático de una llave foránea (`plantilla_combo_componentes_id_presentacion_predeterminada_foreign`) excede los 64 caracteres permitidos. SQLite no tiene ese límite | Ejecutar `php artisan migrate` en MySQL con la migración de combos → nombre de llave foránea de más de 64 caracteres. | **Corregido** (rama `feature/catalogo-modelo-datos`): nombre explícito `combo_componentes_presentacion_foreign` |
| D-23 | Alto | **Error de proceso del asistente:** tras D-22 se ejecutó `migrate:rollback --step=5` en la base de **desarrollo** sin revisar `migrate:status`; solo se habían aplicado 3 migraciones nuevas, así que se revirtieron también `2026_10_20_000004` y `2026_10_20_000005`. Se vaciaron `asistencias`, `plantillas_tareas`, `asignaciones_tareas`, `recuperaciones_password` y `personal_access_tokens`. Productos, usuarios y órdenes no se afectaron | Error de proceso: tras una migración fallida, ejecutar `migrate:rollback --step=5` sin revisar `migrate:status` → se revierten migraciones anteriores. | **Mitigado:** se eliminaron las tablas huérfanas de la migración fallida, se completaron las migraciones y se restauraron los datos de demostración con `TurnosYTareasSeeder` (4 plantillas, 2 turnos). No se pudieron recuperar marcas de asistencia o tokens creados a mano después del último `migrate:fresh --seed`. Medida: las migraciones nuevas se prueban primero en `cafesync_pruebas` y antes de revertir se revisa `migrate:status` |
| D-24 | Medio | La recuperación por llamada falla con «[HTTP 400] Delivery channel disabled: CALL» (M-08, 2026-12-08) | En «¿Olvidaste tu contraseña?», elegir «Llamada telefónica» con el servicio Verify sin canal de voz → «[HTTP 400] Delivery channel disabled: CALL». | **Cerrado** (2026-12-08): era configuración de Twilio, no del código; el responsable decidió retirar la recuperación por llamada en lugar de habilitar el canal de voz |
| D-25 | Medio | El POS con orden abierta retomaba como «abierta» una orden capturada con el flujo anterior y le agregaba renglones | Capturar una orden con `POST /pos/ordenes` (flujo anterior) sin cobrar y abrir el POS nuevo con el mismo cajero → el panel mostraba esa orden | **Corregido** (rama `feature/pos-orden-abierta`): no se retoman órdenes con renglones sin presentación; prueba *does not resume an order captured with the previous POS flow* |
| D-26 | Bajo | Los scripts del KDS no encontraban la estación del producto tras el rediseño del POS | Ejecutar `node tests/Rendimiento/probar-flujo-kds.mjs` después de B-54 → «No se encontró la estación de «Latte Clásico»» | **Corregido** (rama `test/pos-flujo-navegador`): la tarjeta del POS indica la estación (`data-estacion`) |
| D-27 | Bajo | En «Órdenes», cerrar una orden ya cobrada pedía el método de pago y advertía que se descontaría inventario | Cobrar una orden, marcarla lista y entregada, y abrir «Órdenes» → formulario de cierre con selector de método | **Corregido** (rama `test/pos-flujo-navegador`): para órdenes cobradas solo se muestra «Cerrar venta» |
| D-28 | Bajo | Una prueba de la bitácora fallaba en MySQL porque MySQL reordena las claves de las columnas JSON | Ejecutar `MonitoreoTest` con `DB_CONNECTION=mysql` → «Failed asserting that two arrays are identical» | **Corregido** (rama `feature/monitoreo-logging`): la prueba compara sin depender del orden de las claves |
| D-29 | Bajo | Una orden cobrada que todavía no está lista no se puede cancelar ni revertir desde la interfaz: el servicio permite revertir órdenes cobradas, pero «Revertir venta» solo aparece en ventas cerradas | Cobrar una orden en el POS y, antes de que la estación la marque lista, abrir su detalle como gerente → «Cancelar» responde «ya se cobró; solo el gerente puede revertirla con reembolso» y «Revertir venta» no aparece | **Corregido** (rama `fix/revertir-orden-cobrada`, B-72): el detalle muestra «Orden cobrada» y, solo al gerente, «Revertir venta» en órdenes cobradas que no están cerradas ni canceladas; prueba *lets the manager refund a paid order that is not ready yet from its detail (D-29)* (CP-38) |
| D-30 | Bajo | El paquete `cafesync-v0.5.0.tar.gz` del Release no incluye `CHANGELOG.md` | Descargar el paquete con `gh release download v0.5.0` y listar su contenido → no aparece `CHANGELOG.md`; `.gitattributes`, heredado de la plantilla de Laravel, lo marcaba con `export-ignore` y `git archive` lo omite | **Corregido** (rama `docs/registro-liberacion-v0.5.0`): se quitó esa línea; el paquete de `v0.5.0` queda como se publicó (sus notas están en el Release) |

---

## 7. Tablero

### Terminado

| ID | Tarjeta | Sprint | Evidencia |
| :--- | :--- | :---: | :--- |
| B-00 | Especificación (README v2) | 0 | `448cd3b` |
| B-14 | Commit del Sprint 2 en commits semánticos | 2 | `43b2f4d` … `cd1f496` |
| B-16 | Base de pruebas | 2 | `1d0fd37` |
| B-17 | Sistema visual, layouts y componentes | 2 | `911abbf` |
| B-25 | Configuración Twilio, `.env.example`, vencimiento de tokens | 2 | `e4a1de7` |
| B-26 | Emisión y revocación de tokens | 2 | `44d8524`; `TokenApiControllerTest` |
| B-27 | Traducción `es` | 2 | `911abbf` |
| B-33 | Administración de usuarios y roles | 2 | `44d8524`; `UsuarioControllerTest`, `EnsureRoleTest` |
| B-34 | Reporte de asistencias del gerente | 2 | `44d8524`; `AsistenciaReporteControllerTest` |
| B-35 | Pruebas unitarias de reglas de negocio | 2 | `6412274`; 47 pruebas |
| B-15 | MySQL local y suite en MySQL | 2 | `74a463f`; 217 pruebas en MySQL; concurrencia CP-10 |
| B-36 | Administración de estaciones | 3-4 | `EstacionControllerTest` (9), 232 pruebas en SQLite y MySQL |
| B-23 | Medición del tiempo del KDS en navegador real | 3-4 | `tests/Rendimiento/medir-kds.mjs`; 50/50 bajo 1 s |
| B-28 | Prueba de falla de red del KDS | 3-4 | `tests/Rendimiento/probar-reconexion-kds.mjs`; 6/6 |
| B-07 | Help Mode | 3-4 | CP-08 en Edge real (`probar-flujo-kds.mjs`) |
| B-01 | Modelo relacional, migraciones y seeders | 1 | Verificado en MySQL (2026-11-11) |
| B-02 | Login, logout y bloqueo de intentos | 2 | M-01 pasa (2026-12-08) |
| B-03 | Autorización por rol | 2 | M-06 pasa (2026-12-08) |
| B-04 | Reloj checador con PIN | 2 | M-03 pasa (2026-12-08) |
| B-05 | POS con canal de origen | 2 | M-02 pasa (2026-12-08) |
| B-10 | MFA por correo o SMS | 2 | M-05 pasa (2026-12-08) |
| B-11 | Multisesiones | 2 | M-04 pasa (2026-12-08) |
| B-12 | Recuperación de contraseña (correo, SMS y pregunta) | 2 | M-07 y M-08 pasan (2026-12-08) |
| B-06 | KDS por estación, polling y API | 3-4 | CP-07, CP-14 y flujo en Edge real; la repetición en red local pasa a B-24 |
| B-41 | Flujo de preparación en navegador real | 3-4 | `tests/Rendimiento/probar-flujo-kds.mjs`; 7/7 |
| B-51 | Modelo de datos del catálogo y del cobro | 5A | 5 migraciones, 17 pruebas; 249 en SQLite y MySQL |
| B-52 | Cálculo de precio, consumo y alérgenos de un renglón | 5A | `CalculadoraRenglonTest` 16/16 ($92 y $125) |
| B-53 | Catálogo completo con recetas por tamaño, combos, cajas, especialidades e ilustraciones | 5A | `CatalogoSeederTest` 6/6; 109 productos; 272 pruebas en SQLite y MySQL |
| B-55 | Cobro en el mismo panel (efectivo con cambio, tarjeta con referencia), descuento al cobrar, merma de lo preparado sin pagar, entrega solo cobrada y reembolso del gerente | 5A | `PosCobroTest` 7/7; Edge real |
| B-58 | Prueba integral en Edge real: personalización, comanda Abierta → Pagada, cobro con cambio, preparación, entrega, cierre y ticket en PDF | 5A | `tests/Rendimiento/probar-flujo-pos.mjs` 10/10 |
| B-57 | Administración del catálogo: productos, foto, presentaciones y precios, personalizaciones admitidas, recetas versionadas por presentación y precios de opciones | 5A | `CatalogoAdminTest` 6/6; 315 pruebas |
| B-56 | Comanda detallada en el KDS con estado Abierta/Pagada, también en la API | 5A | `KdsComandaTest` 3/3; Edge real (Barra fría y Cocina) |
| B-59 | Ticket de 80 mm imprimible o en PDF | 5A | `PosCobroTest`; PDF generado en Edge real |
| B-60 | Apertura, movimientos y cierre de caja con corte imprimible | 5A | `CajaControllerTest` 4/4; Edge real |
| B-61 | Respaldo y restauración de la base, programados cada noche | 5A | `RespaldoTest`; restauración verificada en MySQL `cafesync_pruebas` |
| B-62 | Integración continua en GitHub Actions (formato, front y suite en SQLite y MySQL) | 5A | `.github/workflows/ci.yml`; resultado en GitHub tras el `push` |
| B-65 | Bitácora de seguridad, logs diarios y pantalla de monitoreo | Unidad 4 | `MonitoreoTest` 5/5; README §28.6 |
| B-66 | Prueba E2E de acceso, rutas seguras y recuperación de contraseña | Unidad 4 | `probar-acceso.mjs` 14/14 en Edge real |
| B-67 | Cobertura en la CI y flujo de liberación automática | Unidad 4 | Cobertura de 90.4 % en la CI; `release.yml` |
| B-68 | Casos de prueba con precondiciones y pasos; defectos con pasos para reproducir | Unidad 4 | §4.5 y §6 |
| B-69 | Proceso de liberación: versionado, CHANGELOG, lista de verificación, reversión y mínimo de cobertura | Unidad 4 | README §27.11; CI `48181835051` |
| B-70 | Manual de usuario | Unidad 4 | `MANUAL_USUARIO.md` |
| B-71 | Plan de pruebas y matriz de la rúbrica de la Unidad 4 | Unidad 4 | §4.0 y §5.5 |
| B-54 | POS con orden abierta, personalización, comentario por renglón y edición | 5A | `PosOrdenControllerTest` 10/10; verificado en Edge real ($125 y combo $84); 283 pruebas en SQLite y MySQL |
| B-40 | Twilio Verify con SDK oficial | 2 | `ded5191`; 7 pruebas con cliente simulado |
| B-38 | Administración de ingredientes y movimientos | 5B | `InventarioAdminTest` 8/8; CP-11 y CP-35 |
| B-39 | Plantillas y asignación de tareas | 5B | `TareasAdminTest` 6/6; CP-12 |
| B-30 | Recurrencia (repetición diaria) y revisión de tareas por el gerente (P2) | 5B | `TareasAdminTest`; CP-36 |
| B-63 | Reportes de inventario y de tiempos de preparación | 5B | `ReportesTest`; CP-37 |
| B-72 | Revertir con reembolso una orden cobrada que aún no está lista (D-29) | 5B | `PosCobroTest`; CP-38 |
| B-08 | Cierre de venta e inventario por receta | 5 | `CierreVentaServiceTest`, `PosCobroTest`, concurrencia en MySQL (CP-10); pantallas de B-38 |
| B-09 | Tareas del empleado | 5 | `TareaControllerTest` + asignación desde `/admin` (B-39) |
| B-13 | Reporte de ventas | 6 | `ReportesTest`; CP-15 |
| B-29 | Reporte y exportación de ventas a CSV (P2) | 6 | `ReportesTest`; CP-15 |
| B-64 | Despliegue en producción con HTTPS | 5B | Hetzner Cloud, https://178.156.202.185; E2E contra el servidor 14/14 y 10/10 (§3.9) |

### En revisión/pruebas (falta verificación manual o un bloqueo externo)

| ID | Tarjeta | Sprint | Falta |
| :--- | :--- | :---: | :--- |
| — | Ninguna: las tarjetas del Sprint 2 pasaron a *Terminado* el 2026-12-08 | | |

### Adelantado (existe; se cierra en su sprint)

| ID | Tarjeta | Sprint | Falta |
| :--- | :--- | :---: | :--- |
| — | Ninguna: B-08, B-09 y B-13 pasaron a *Terminado* al cerrar los Sprints 5B y 6 | | |

### Cerradas fuera del alcance por decisión del responsable (2026-12-08)

El responsable indicó cerrar los sprints restantes dejando fuera lo que depende de infraestructura o de su propia decisión (§8.1); el despliegue (B-64) se completó después, al contar con un servidor (§3.9). Estas tarjetas **no se presentan como hechas**: se cierran sin implementarse, con lo que sí quedó preparado.

| ID | Tarjeta | Sprint | Qué quedó preparado |
| :--- | :--- | :---: | :--- |
| B-24 | Repetición de CP-07 y CP-14 con dispositivos en red local | 6 | CP-07 y CP-14 pasan en una sola máquina con Edge real (§4.5); los casos integrales se cubren con la suite y los 5 scripts E2E |
| B-31 | PR y protección de `main` | 2 | Ramas por tarea con `--no-ff`, plantilla de PR y CI en cada `push`; proyecto individual sin segundo revisor |

### Pendiente

| ID | Tarjeta | Sprint | Depende de |
| :--- | :--- | :---: | :--- |
| — | Ninguna | | |

---

## 8. Decisiones

### 8.1. Decisiones tomadas

| Fecha | Decisión | Motivo | Impacto |
| :--- | :--- | :--- | :--- |
| 2026-11-03 | `usuarios` con PK `id_usuario` como único modelo de autenticación; ampliaciones del diccionario | README §23.2 y requisitos de la rúbrica | Documentado en README §23.16 |
| 2026-11-10 | Cierre solo desde «lista» o «entregada»; no se crea ni cierra una orden sin receta; el stock insuficiente bloquea la venta; una venta cerrada solo se cancela por reversión del gerente | Resuelve el «Punto por confirmar» del README §11 | Documentado en README §11.4 |
| 2026-11-10 | KDS con consulta periódica de 800 ms | README §24.4: probar primero el polling | Medido: CP-07 pasa (p95 882 ms) |
| 2026-11-10 | MFA con TOTP propio, sin dependencias; sin QR | No cambiar dependencias sin aprobación | D-11. **Reemplazada el 2026-12-08** |
| 2026-12-08 | Versionado semántico con versión mayor `0` hasta producción; el número menor coincide con el último sprint incluido (no existe `0.3.0`); etiquetas `v0.1.0`, `v0.2.0` y `v0.4.0` creadas después, sobre los merges de cierre de cada sprint | Rúbrica de la Unidad 4 (proceso de liberación) | README §27.11; `CHANGELOG.md` |
| 2026-12-08 | La CI falla si la cobertura de `app/` baja del 85 %; la primera medición fue 90.4 % | Un mínimo debajo de lo medido no bloquea por variaciones pequeñas, pero sí por una caída real | `ci.yml`; README §27.10 |
| 2026-12-08 | Bitácora de seguridad en base y en un log diario propio; los eventos se depuran a los 180 días y el log a los 90; nunca se guardan contraseñas ni códigos | Rúbrica (monitoreo y logging) y minimización de datos | README §28.6; `MonitoreoTest` |
| 2026-12-08 | Las ramas se integran localmente con `merge --no-ff` sin abrir PR; la CI revisa cada `push` | Proyecto individual: no hay un segundo revisor | §11.4 |
| 2026-12-08 | D-29 se corrige en el Sprint 5B; mientras tanto, la orden cobrada se marca lista, se cierra y se revierte | No cambiar reglas de cobro fuera de una tarjeta propia | B-72 (corregido el mismo día) |
| 2026-12-08 | El ticket y el corte de caja se imprimen o se guardan como PDF con el diálogo de impresión del navegador, en formato de 80 mm | El responsable pidió PDF; así no se agrega una dependencia nueva y sirve también con impresoras térmicas | README §11.7 |
| 2026-12-08 | La caja es un registro de lo que entra y sale, sin conexión con el cajón ni con la terminal; una sola caja abierta a la vez y sin caja abierta no se cobra | Indicación del responsable | README §11.7 |
| 2026-12-08 | Respaldos con un comando propio en SQL (sin `mysqldump`), programados a las 23:30, conservando 14 y con el nombre de la base en el archivo | El `mysqldump` de XAMPP no autentica contra MySQL 8; evitar restaurar el respaldo de otra base | README §27.9 |
| 2026-12-08 | CI con GitHub Actions (gratuito para repositorios públicos y con minutos gratuitos en privados); el CD espera la elección del servidor | Indicación del responsable de implementar CI/CD sin gastar | README §27.10; B-64 |
| 2026-12-08 | Los reportes de inventario y de tiempos de preparación (B-63) y el despliegue (B-64) se planifican en el Sprint 5B; el despliegue debe ser sin costo o el más rápido y barato posible | Indicación del responsable | §3.6 |
| 2026-12-08 | En la orden abierta solo se editan o quitan renglones que no se empiezan a preparar; lo iniciado se conserva (si se cancela la orden, será merma en B-55) | Lo que ya está en la barra o la cocina no debe cambiar sin aviso | README §11.6 |
| 2026-12-08 | El POS no retoma órdenes capturadas con el flujo anterior (renglones sin presentación); `POST /pos/ordenes` se conserva solo para los scripts del KDS hasta B-58 | Evitar mezclar órdenes enviadas completas con la orden abierta | `OrdenAbiertaService::actual()` |
| 2026-12-08 | La personalización y el panel de la orden se generan en el servidor (Blade) y el navegador solo los inserta; el precio lo calcula siempre el servidor | Una sola implementación de las reglas (`CalculadoraRenglon`) y sin scripts en línea (CSP) | README §11.6 |
| 2026-12-08 | Se retira la recuperación por llamada telefónica; quedan correo, SMS y pregunta secreta. El valor `llamada` se conserva en el enum solo para leer solicitudes anteriores | Decisión del responsable tras la falla de M-08 por el canal de voz deshabilitado en Twilio | README §28.5; RB-10; D-24 |
| 2026-12-08 | La verificación en dos pasos envía el código por correo (SMTP; Mailtrap en desarrollo) o por SMS (Twilio Verify) y ya no usa una app de autenticación; se retiraron `TotpService`, su prueba y la columna `mfa_secret` | La rúbrica pide MFA como segunda verificación real, sin exigir una app; el responsable pidió no incluir lo que no piden la rúbrica ni su documentación y quedarse con SMTP y Twilio | README §23.16 y §28.4; M-05 |
| 2026-12-08 | Cerrar los Sprints 5B y 6 sin pendientes: se implementan inventario, tareas, reportes y D-29; el despliegue en un servidor (B-64), la repetición en red local (B-24), la protección de `main` (B-31), el SMTP productivo, la revisión visual M-09, la prueba en una pantalla táctil física y la prueba con usuarios reales quedan **fuera del alcance** y así se registran, sin presentarlos como hechos. Ese mismo día el responsable aportó un servidor y B-64 se completó (§3.9) | Indicación del responsable de concluir los sprints restantes dejando fuera el despliegue | §3.7, §3.8, §5.5, §7 |
| 2026-12-08 | Despliegue en Hetzner Cloud (CPX11) desde el paquete del Release `v0.6.0`, con PHP 8.5.4, certificado de Let's Encrypt para la IP (perfil `shortlived`, renovado por `acme.sh`) y las cuentas de demostración del manual con su contraseña pública | Servidor aportado por el responsable; sin dominio; el responsable priorizó que todo funcione para una revisión breve sobre el endurecimiento de seguridad | §3.9; README §27.12 |
| 2026-12-08 | Versión `0.6.0` para el cierre de los Sprints 5B y 6 (el número menor sigue al último sprint funcional incluido) | Proceso de liberación (README §27.11) | `CHANGELOG.md`, `config/app.php` |
| 2026-11-10 | JS en el bundle de Vite y fuentes del sistema | CSP `script-src 'self'` | Sin scripts en línea |
| 2026-11-10 | Trabajar en SQLite hasta tener credenciales de MySQL | Bloqueo externo | D-05 |
| 2026-11-11 | Rutas de administración de sprints posteriores comentadas con su sprint | Respetar la planificación y que `route:list` funcione | §2 |
| 2026-11-11 | El gerente no puede quitarse su rol ni desactivar su propia cuenta | Evitar quedarse sin administrador | `UsuarioControllerTest` |
| 2026-11-11 | Desactivar una cuenta o cambiarle la contraseña cierra sus sesiones y revoca sus tokens | Que la revocación tenga efecto real | `UsuarioControllerTest` |
| 2026-11-11 | El nombre de usuario acepta letras, números, punto, guion y guion bajo | Los datos existentes usan punto | `UsuarioController` |
| 2026-11-11 | MySQL local con el usuario del responsable; base `cafesync_pruebas` separada para la suite | Indicación del responsable | Credenciales solo en `.env` |
| 2026-11-11 | Correo de pruebas con el sandbox SMTP de Mailtrap; el SMTP productivo queda para después | Indicación del responsable | RB-07 en sandbox |
| 2026-11-11 | SMS y llamada con **Twilio Verify** mediante el SDK oficial `twilio/sdk`, autenticado con API Key; el código lo genera y valida Twilio | Indicación del responsable | Se reemplazó la integración anterior con la API de mensajes y llamadas |
| 2026-11-11 | No usar la API Key expuesta: `TWILIO_API_KEY` y `TWILIO_API_SECRET` quedan vacíos hasta regenerarlos | Indicación del responsable | Canales SMS y llamada «no disponibles» hasta entonces |
| 2026-11-11 | El empleado puede cancelar órdenes que aún no se cierran (D-09) | Decisión del responsable | README §11.4 |
| 2026-11-23 | Los commits solo muestran la identidad Git del responsable; se quitó del historial la línea `Co-Authored-By` agregada por el asistente | Indicación del responsable | Historial reescrito (§11.3) |
| 2026-11-23 | Una rama por tarea, creada desde `main`, con los prefijos del README §26.1 e integrada con `--no-ff` | Indicación del responsable; GitHub Flow del README | §11.1 |
| 2026-11-23 | Cerrar el Sprint 2 con pendientes trasladados e iniciar el Sprint 3-4 | El responsable indicó continuar con el desarrollo | §3.3, §3.4 |
| 2026-11-23 | Se conserva la consulta periódica de 800 ms y **no se incorpora Reverb** | La medición cumple RNF-01 (README §24.4: evaluar Reverb solo si el polling no alcanza la meta) | README §24.5 |
| 2026-11-23 | La medición del KDS es un script de Node sin dependencias, en `tests/Rendimiento/`, y no forma parte de la suite Pest | Necesita un navegador real y la aplicación corriendo; no se agregan herramientas de prueba nuevas | §4.2 |
| 2026-11-25 | Ampliación de alcance: catálogo profesional, personalización por renglón, combos, cajas y cobro al tomar la orden | Solicitud del responsable | §12; README §5.4 y §11.5 |
| 2026-11-25 | El inventario se descuenta **al cobrar**; la comanda llega al KDS desde que el cajero agrega el renglón y distingue *Abierta* de *Pagada*; Sprint 5 dividido en 5A y 5B; ilustraciones propias más subida de fotos | Decisiones del responsable | §12.1 |
| 2026-11-25 | El cobro con tarjeta registra la referencia de una terminal física independiente; no hay pasarela de pago | README §6 excluye pasarelas y pagos electrónicos con terceros | §12.2 |
| 2026-12-07 | Valores de referencia de las recetas del catálogo: shot de espresso de 9 g (18 g en chico y mediano, 27 g en grande), shot de jarabe de 10 ml, 60 ml de leche agregada a bebidas de leche opcional, poco hielo = 50 % y extra = 150 % | La especificación fija precios y reglas, pero no cantidades; se tomaron medidas habituales de barra, editables en B-57 | README §5.5 |
| 2026-12-07 | Presentación predeterminada: chico en bebidas; individual o pieza en lo demás. Mientras el POS no use presentaciones, vende esa y descuenta su receta | Mantener funcionando el POS actual hasta B-54 sin cambiar `OrdenService` | `Producto::recetaActiva()`; README §5.5 |
| 2026-12-07 | Opciones predeterminadas de cada grupo siempre de $0 (leche entera, sin leche, sin cold foam, hielo regular, grano regular…); el pan y el queso no tienen predeterminada y se excluye la opción igual a la del producto | La calculadora aplica la predeterminada como una opción más: con cargo cobraría de más | `SemillaCatalogo` |
| 2026-12-07 | Las donas se clasifican como glaseadas (tradicional, miel, maple), clásicas (vainilla con chispas, cubierta de chocolate, doble chocolate) y premium (buñuelo, trenzada de canela, rellena de cajeta); la caja premium admite además chocolatín y muffin | La especificación pide tres grupos sin asignar cada dona | README §5.5 |
| 2026-12-07 | Las 6 cajas de panadería de la especificación son 3 productos con presentaciones de 6 y 12 piezas; los Bocados CaféSync, un producto con presentaciones de 1, 10 y 20 piezas | «No crear un producto diferente por cada combinación»; menos registros duplicados | README §5.5 |
| 2026-12-07 | Nueva estación «Mostrador y vitrina» para panadería, cajas, envasados y café en bolsa | Esas piezas no se preparan en barra ni en cocina | README §5.5 |
| 2026-12-08 | El cobro forma parte de la captura: aparece en el mismo panel del POS al terminar de agregar productos y la orden queda tomada al pagarse; sin vista aparte | Decisión del responsable: cobrar todo al momento, sin navegar a otra pantalla | §12.2; README §11.5; B-54 y B-55 |
| 2026-12-08 | Al cancelar una orden sin pagar, los renglones en preparación o listos se registran como merma («orden no pagada»); los pendientes no se descuentan | Decisión del responsable sobre §8.2-10 | §12.2; R-16; B-55 |
| 2026-11-23 | Una estación con pendientes en órdenes en curso no puede desactivarse; las estaciones no se borran | Evitar que una preparación quede sin pantalla y conservar el historial (README §22.4) | README §11.4; `EstacionControllerTest` |

### 8.2. Decisiones pendientes del responsable

| # | Decisión | Por qué importa | Propuesta |
| :---: | :--- | :--- | :--- |
| 1 | ~~Credenciales de MySQL~~ | — | **Resuelto** el 2026-11-11 |
| 2 | ~~SMTP productivo~~ | — | **Fuera del alcance** por decisión del responsable (2026-12-08): el correo se entrega en el sandbox de Mailtrap |
| 3 | ~~Regenerar la API Key de Twilio~~ | — | **Resuelto** el 2026-12-08: el responsable creó una API Key nueva; quedó solo en `.env` y la conexión con Twilio Verify se comprobó sin enviar mensajes. M-08 pasa con el SMS |
| 4 | ~~Cancelación de órdenes por el empleado (D-09)~~ | — | **Resuelto**: sí puede cancelarlas |
| 5 | ~~QR para MFA (D-11)~~ | — | **Ya no aplica** (2026-12-08): MFA por correo o SMS |
| 6 | ~~Acceso de `gh`~~ | — | **Resuelto**: `gh` usa la cuenta propietaria (§11.4) |
| 7 | ~~`push` de `main` y de la rama del Sprint 2~~ | — | **Resuelto**: `main` publicado en GitHub con la CI en cada `push` |
| 8 | ~~Documento de la rúbrica~~ | — | **Resuelto** el 2026-12-08: el responsable entregó la rúbrica de la Unidad 4 y la conserva fuera del repositorio (§5.5) |
| 10 | ~~¿Qué pasa con los insumos si se cancela una orden **no pagada** cuyos productos ya se prepararon?~~ | — | **Resuelto** el 2026-12-08: lo que ya estaba en preparación o listo es merma; lo no iniciado no se descuenta (§8.1, §12.2) |
| 11 | ~~Servidor para el despliegue (B-64)~~ | — | **Resuelto** el 2026-12-08: Hetzner Cloud CPX11 aportado por el responsable (§3.9) |
| 9 | ~~Actualizar Symfony por avisos de seguridad (D-18)~~ | — | **Resuelto** el 2026-12-08: aprobado por el responsable y aplicado (D-18) |
| 12 | ~~Proteger `main` en GitHub~~ | — | **Fuera del alcance** por decisión del responsable (2026-12-08): se conserva el merge local con `--no-ff` y la CI en cada `push` |

---

## 9. Análisis de riesgos (actualizado 2026-12-08)

| ID | Riesgo | Prob. | Impacto | Prevención | Mitigación | Contingencia | Estado |
| :--- | :--- | :---: | :---: | :--- | :--- | :--- | :--- |
| R-01 | Falla de red en hora pico | Media | Alto | Probar reconexión | Indicador y reintentos en el KDS (CP-14 pasa) | Comunicar la incidencia; ticket solo con impresora | **Mitigado y probado**; recuperación en ~0.3 s tras corregir D-19 |
| R-02 | Órdenes no llegan al KDS a tiempo | Media | Alto | Polling de 800 ms con huella | Medición con navegador real (CP-07): p95 ≈ 0.83 s | Reducir el intervalo o usar Reverb si la red local lo empeora | **Mitigado** en el entorno de prueba (p95 882 ms el 2026-12-08); la repetición en red local quedó fuera del alcance por decisión del responsable |
| R-03 | Recetas o unidades incompatibles | Media | Alto | Unidad base por ingrediente | Validación en recetas y ajustes | Nueva versión y ajuste | Mitigado y probado |
| R-04 | Doble descuento | Media | Alto | Cierre transaccional e idempotente | Bloqueo, verificación e índice único | Revisar historial | **Mitigado y probado** en SQLite y en MySQL (6 procesos simultáneos, CP-10) |
| R-05 | Empleado accede a funciones de gerente | Baja/Media | Alto | `rol:gerente` y verificaciones en servicios | `EnsureRoleTest` | Revocar sesión y corregir | **Mitigado y probado** en todas las pantallas de `/admin` |
| R-06 | PIN compartido o ambiguo | Media | Medio | PIN único con índice HMAC | Límite de intentos | Reemplazar el PIN | Mitigado y probado |
| R-07 | Interfaz compleja | Media | Bajo/Medio | Controles grandes, etiquetas directas | Help Mode | Simplificar | Mitigado; la prueba con usuarios reales quedó fuera del alcance por decisión del responsable |
| R-08 | Alcance mayor que la capacidad | Alta | Alto | Backlog P1/P2 | Solo trabajo del sprint en curso; ampliaciones estimadas y divididas (Sprint 5A/5B) | Aplazar P2 | **Materializado** dos veces (trabajo adelantado; ampliación del catálogo); controlado con §2 y §12 |
| R-09 | Consultas lentas | Baja/Media | Alto | Índices | Carga ansiosa | Optimizar | Sin medición |
| R-10 | Asistencias o tareas no se guardan | Media | Medio | Transacciones | Pruebas de persistencia | Corregir | **Mitigado y probado** |
| R-11 | Proveedores externos no disponibles | Alta | Alto | Canales «no disponibles» sin credenciales | Fakes en pruebas; Mailtrap para correo | Declarar BLOQUEADO | Correo mitigado con Mailtrap; SMS funcionando desde el 2026-12-08 (M-08); llamada retirada |
| R-12 | SQLite distinto de MySQL | Alta | Medio | Migraciones sin SQL de un motor | Suite también en MySQL | Pruebas críticas en MySQL antes de la entrega | **Materializado y mitigado**: D-17 solo aparecía en MySQL; la suite se ejecuta en ambos |
| R-13 | Pérdida del trabajo sin commitear | Media | Alto | Commits frecuentes | Todo commiteado | `push` | **Mitigado**: `main` publicado en GitHub con la CI en cada `push` |
| R-14 | Exposición de credenciales | Media | Alto | Secretos solo en `.env` (ignorado por Git); revisión del historial antes de publicar | Regenerar claves expuestas (Twilio) | Revocar y rotar | Mitigado el 2026-12-08: API Key de Twilio regenerada y guardada solo en `.env`; el Auth Token no se guarda en el proyecto. Las credenciales nuevas se compartieron en la conversación con el asistente: conviene rotarlas si esa conversación se comparte |
| R-16 | Se preparan productos de órdenes que no se pagan | Media | Medio | Insignia *Abierta · sin cobrar* en la comanda; cobro en la misma pantalla de captura | Política de merma decidida el 2026-12-08 (§8.1) | Registrar la merma y revisar en reportes | **Mitigado**: la merma se registra al cancelar sin pagar (B-55, CP-22) y aparece en el reporte de operación (B-63) |
| R-17 | Errores en el cálculo de precio o consumo por la cantidad de combinaciones de personalización | Media | Alto | Un solo servicio de cálculo (B-52) | Pruebas contra cálculos manuales, incluidos los ejemplos de la especificación | Corregir la receta y revertir el cobro afectado | **Mitigado**: `CalculadoraRenglon` es la única implementación y reproduce los ejemplos ($92, $125) |
| R-18 | Pérdida de datos por operaciones de migración en la base equivocada | Media | Alto | Probar migraciones nuevas en `cafesync_pruebas`; revisar `migrate:status` antes de revertir | Respaldar la base antes de migraciones grandes con `php artisan cafesync:respaldar` | Restaurar con `cafesync:restaurar` | **Materializado** (D-23) y mitigado; desde el 2026-12-08 hay respaldo diario automático (B-61) |
| R-15 | Dependencias con vulnerabilidades conocidas | Media | Medio | `composer audit` en cada sprint | Actualizar parches de Symfony (D-18) | Revisar avisos y aplicar mitigaciones | **Mitigado** el 2026-12-08: `composer audit` sin avisos tras actualizar Laravel y Symfony; se repite la revisión en cada sprint |

---

## 10. Bitácora de sesiones

| Fecha | Actividad | Resultado | Siguiente paso |
| :--- | :--- | :--- | :--- |
| 2026-11-10 | Auditoría inicial y diagnóstico: lectura del README, revisión del código, pruebas, `route:list`, `migrate:status`. Sin cambios de código. | Documento creado; 13 defectos; ningún criterio CUMPLIDO. | Commit del Sprint 2 y base de pruebas |
| 2026-11-10 | Incremento 1 del Sprint 2: 4 commits `feat:`, correcciones D-03, D-07, D-08, D-12, 106 pruebas. Se confirmó que el cierre remoto invalida una cookie real (200 → 401). | 106/106 pruebas pasan. | Sistema visual y pantallas |
| 2026-11-10 | Incremento 2 del Sprint 2: interfaz de los módulos operativos y 28 pruebas de pantallas; revisión con capturas de Edge headless. | 134/134 pruebas pasan; D-10, D-13 corregidos; D-15, D-16 registrados. | Administración |
| 2026-11-11 | Revisión de la planificación (README §17) frente al código: se documentó el trabajo adelantado y se decidió limitar el desarrollo al Sprint 2. Incremento 3: rutas por sprint, usuarios y roles, reporte de asistencias, tokens, errores por formulario, 47 pruebas unitarias y pruebas de seguridad. Reestructura de este documento y actualización del README. | 212/212 pruebas pasan; D-01, D-02, D-14, D-15, D-16 corregidos; hito del Sprint 2 cumplido con pruebas automatizadas. | El responsable ejecuta M-01 a M-06 (§4.8) y resuelve §8.2; después se cierra el Sprint 2 y se abre el Sprint 3-4 (KDS) |
| 2026-11-11 | Incremento 4 del Sprint 2 con datos del responsable: MySQL 8.0.46 (bases `cafesync` y `cafesync_pruebas`), Mailtrap y Twilio Verify con SDK oficial; confirmación de D-09. La suite en MySQL detectó D-17 (crítico) y se corrigió. Concurrencia del cierre de venta verificada con 6 procesos. Se comprobó que ningún secreto está en el historial de Git. | 217/217 pruebas pasan en SQLite y MySQL; RB-19, RNF-04 cumplidos; RB-07 en sandbox; D-05, D-09, D-17 resueltos; D-18 registrado. | Regenerar la API Key de Twilio; ejecutar M-01 a M-08; decidir D-18; cerrar el Sprint 2 |
| 2026-11-23 | A petición del responsable: se quitó la coautoría del asistente en los 21 commits del Sprint 2 (historial reescrito localmente, código idéntico) y se adoptó una rama por tarea. Merge local del Sprint 2 en `main` (`cf23603`). Rama `docs/flujo-ramas-y-cierre-sprint-2`: plantilla de PR, §11 de control de versiones, cierre del Sprint 2 y apertura del Sprint 3-4. | 217/217 pruebas pasan antes del merge. El `push --force` de la rama reescrita lo bloqueó el sistema de permisos del asistente: queda para el responsable (§11.4). | Sprint 3-4: administración de estaciones (rama `feature/kds-administracion-estaciones`) |
| 2026-11-23 | Sprint 3-4, rama `feature/kds-administracion-estaciones`: administración de estaciones (B-36) con la regla de no desactivar una estación con pendientes; listado con un solo conteo agregado, sin N+1; se habilitó su ruta comentada; 15 pruebas nuevas. | 232/232 pruebas pasan en SQLite y MySQL; RF-04 cumplido con pruebas automáticas. | Medición del tiempo del KDS (B-23, rama `test/kds-medicion-tiempo`) |
| 2026-11-23 | Sprint 3-4, rama `test/kds-medicion-tiempo`: script `tests/Rendimiento/medir-kds.mjs` (Edge real, protocolo DevTools, sin dependencias). Dos series: 20 y 30 órdenes. | 50/50 bajo 1 s; p95 828 y 821 ms. CP-07 pasa; RNF-01 y RF-05 cumplidos en el entorno de prueba; se descarta Reverb. | Reconexión del KDS (B-28, CP-14) |
| 2026-11-23 | Sprint 3-4, rama `test/kds-reconexion`: script de falla de red con Edge real y módulo común `escenario-kds.mjs`. | CP-14 pasa 6/6; RNF-08 cumplido; recuperación de 4.6 s registrada como D-19. | Recuperación inmediata al volver la red (D-19, rama `fix/kds-recuperacion-inmediata`) |
| 2026-11-23 | Rama `fix/kds-recuperacion-inmediata`: el KDS escucha `offline`/`online`; si una consulta está en curso al volver la red, la siguiente se agenda sin espera. | CP-14 6/6 en 3 ejecuciones; recuperación de 4565 ms a ~280 ms; latencia CP-07 sin cambios. Se detectó D-20. | Limpieza del perfil temporal de Edge (D-20) |
| 2026-11-23 | Rama `fix/scripts-kds-limpieza-perfil`: D-20 corregido; README §24.5 con el resultado de la falla de red. | 4 ejecuciones de los scripts sin error. | Pendientes trasladados y repetición en red local |
| 2026-11-23 | Rama `test/kds-flujo-preparacion`: script que pulsa «Iniciar», «Marcar lista» y «Receta» en Edge real. | 7/7; RF-05 y RF-06 cumplidos en navegador. El aviso de limpieza reapareció: D-20 pasa a parcial. | Terminar el árbol de procesos de Edge (D-20) |
| 2026-11-23 | Rama `fix/scripts-kds-cerrar-procesos`. El primer intento (`taskkill /T`) dejó colgado el script: se detuvo la tarea, se terminaron solo los procesos de prueba (perfil `cafesync-kds-`) y se encontró la causa (PID del lanzador). Corrección: cerrar el WebSocket y terminar los procesos de ese perfil. | D-20 corregido; 5 ejecuciones limpias. | Cierre de los Sprints 3-4 |
| 2026-11-23 | Rama `docs/cierre-sprints-3-4`: revisión de cierre del Sprint 3-4 con la suite final en `main` (232 en SQLite y MySQL). | Hito del Sprint 3-4 cumplido; pendiente la repetición en red local. | Confirmación del responsable para cerrar e iniciar el Sprint 5 |
| 2026-11-23 | El responsable reportó que `composer run dev` se detenía al iniciar (Pail requiere `pcntl`). Rama `fix/composer-dev-windows`: se quitó Pail del script `dev` y se documentó en README §27.5. | `composer run dev` verificado: servidor, cola y Vite activos; login 200 y estilos desde Vite. D-21 corregido. | Pruebas manuales M-01 a M-08 del responsable |
| 2026-11-25 | El responsable entregó la especificación del catálogo completo y del cobro al tomar la orden, y decidió: descuento al cobrar, comanda visible desde la captura con distinción Abierta/Pagada, división del Sprint 5 e ilustraciones más subida. Rama `docs/plan-sprint-5a`: plan, diseño del modelo, backlog, pruebas previstas y riesgos. | Sprint 5A planificado; sin cambios de código. | B-51 modelo de datos (rama `feature/catalogo-modelo-datos`) |
| 2026-11-25 | Rama `feature/catalogo-modelo-datos` (B-51): 5 migraciones, 8 enums, 10 modelos nuevos y 6 ampliados, 6 factories, 17 pruebas; DER y diccionario actualizados (README §22.2, §23.17). Incidentes D-22 (nombre de llave largo) y D-23 (rollback de más en la base de desarrollo, datos de demostración restaurados). | 249/249 pruebas en SQLite y MySQL. | B-52 cálculo de precio y consumo del renglón |
| 2026-11-25 | Rama `feature/catalogo-calculo-renglon` (B-52): servicio de dominio `CalculadoraRenglon` y `ResultadoRenglon`; 16 pruebas con los ejemplos de la especificación. | 265/265 en SQLite y MySQL; R-17 mitigado. | B-53 catálogo completo (rama `feature/catalogo-semilla`) |
| 2026-12-04 | A petición del responsable: informe del expediente (`Documents/CafeSync-Expediente/INFORME_FINAL_CAFESYNC.md`, fuera del repositorio) con 14 capturas reales, suite ejecutada en ambos gestores y `composer audit`. Sin cambios de código. | Informe entregado; D-18 actualizado (33 avisos). | Continuar el Sprint 5A |
| 2026-12-07 | Rama `feature/catalogo-semilla` (B-53): semillas del catálogo completo, ilustraciones SVG, enum de ilustraciones, receta activa por presentación predeterminada, 7 pruebas nuevas. Respaldo JSON de la base de desarrollo en `storage/app/respaldos/`. | 272/272 en SQLite y MySQL; semilla idempotente verificada en MySQL. La regeneración de la base de desarrollo queda para el responsable. | B-54 POS con orden abierta y personalización (rama `feature/pos-orden-abierta`) |
| 2026-12-08 | El responsable regeneró la base de desarrollo (109 productos verificados), confirmó que `main` ya estaba publicado en GitHub, aprobó actualizar dependencias y decidió: cobro en el mismo panel del POS al terminar la captura, y merma para lo ya preparado de órdenes canceladas sin pagar. Ramas `fix/dependencias-seguridad` (D-18 corregido, `composer audit` sin avisos) y `docs/decision-cobro-en-pos`. | 272/272 en SQLite y MySQL tras la actualización. Se entregaron al responsable los pasos de M-01 a M-08 y de la regeneración de la API Key de Twilio. | B-54 POS con orden abierta y personalización |
| 2026-12-08 | El responsable regeneró la API Key de Twilio. Se guardó solo en `.env` (sin el Auth Token) y una consulta de solo lectura al servicio Verify respondió correctamente («CafeSync-Verification», código de 6 dígitos), sin enviar SMS ni llamadas. | M-08 desbloqueada; RB-09 y RB-10 esperan la prueba real del responsable. | M-01 a M-08 por el responsable; B-54 |
| 2026-12-08 | El responsable ejecutó M-01 a M-08: pasan M-01, M-02, M-03, M-04, M-06 y M-07; M-05 falla (no configuró una app de autenticación); M-08 SMS pasa y la llamada falla porque el canal de voz está deshabilitado en Twilio Verify (D-24). Decidió no usar una app de autenticación y quedarse con SMTP y Twilio. Rama `feature/mfa-por-correo-y-sms`: el código de MFA llega por correo o SMS, con reenvío, vigencia de 10 minutos, intentos limitados y manejo de fallas del proveedor; se retiraron `TotpService`, su prueba y `mfa_secret`. | 273/273 en SQLite y MySQL; MFA revisada en Edge. | Repetir M-05 y la llamada de M-08; B-54 |
| 2026-12-08 | A petición del responsable se retiró la recuperación por llamada (rama `refactor/quitar-recuperacion-por-llamada`): se quitó la estrategia, el canal de Twilio y los textos; el enum conserva `llamada` solo para las 2 solicitudes anteriores de la base de desarrollo; una prueba confirma que ya no se ofrece ni se acepta. | 273/273 en SQLite y MySQL; M-08 cumplida con el SMS; D-24 cerrado; RB-10 retirado. | Repetir M-05 (correo o SMS); B-54 |
| 2026-12-08 | Rama `feature/pos-orden-abierta` (B-54): orden abierta en el servidor (`OrdenAbiertaService`), panel de personalización en el mismo POS con precio calculado por el servidor, combos con componentes personalizables, edición y quitado de renglones no iniciados, catálogo por categorías con buscador; columna `detalle_ordenes.configuracion`; la calculadora acepta quitar ingredientes por insumo y devuelve la receta aplicada. Se cancelaron en la base de desarrollo las 2 órdenes que dejó la prueba en navegador (una era la orden de M-02 del responsable, a la que la primera ejecución agregó un renglón antes de la corrección). | 283/283 en SQLite y MySQL; flujo verificado en Edge real. | B-55 cobro en el mismo panel |
| 2026-12-08 | El responsable confirmó M-05 con la verificación por correo. Rama `docs/cierre-sprints-2-y-3-4`: cierre formal de los Sprints 2 y 3-4, tarjetas del Sprint 2 a *Terminado*, RB-09 cumplido. | M-01 a M-08 pasan. | B-55 cobro en el mismo panel |
| 2026-12-08 | A petición del responsable: tickets en PDF, apertura y cierre de caja como registro, respaldos y CI; reportes de inventario y tiempos y despliegue para el siguiente sprint. Rama `feature/pos-cobro`: `CobroService` (cobro idempotente con descuento exacto y merma al cancelar sin pagar), `CajaService` y pantalla «Caja», ticket y corte de 80 mm imprimibles o en PDF, `cafesync:respaldar` y `cafesync:restaurar` con respaldo diario, `.github/workflows/ci.yml`. Al reemplazar el formato de moneda en dos vistas, el asistente usó un reemplazo de JavaScript con «$'» que duplicó su contenido; se detectó con las pruebas antes del commit y se reescribieron. En la base de desarrollo quedó abierta la caja de la prueba en navegador (fondo $500) con una venta de $52 cobrada. | 297 en SQLite; 296 + 1 omitida en MySQL; flujo en Edge real. | B-56 comanda detallada; guía de despliegue (B-64) |
| 2026-12-08 | CI en GitHub Actions: primera ejecución correcta (SQLite 1 min 40 s, MySQL 2 min 24 s); avisa que `actions/checkout@v4` y `actions/setup-node@v4` usan Node 20, que GitHub ya da por obsoleto (solo aviso). Rama `feature/kds-comanda-detallada` (B-56): tarjeta con presentación, personalización con su grupo, comentario, combo al que pertenece y estado Abierta/Pagada; la huella de versión cambia al cobrar; la API entrega el mismo detalle. | 300 en SQLite; 299 + 1 omitida en MySQL; revisado en Edge. | B-57 administración del catálogo |
| 2026-12-08 | Rama `feature/admin-catalogo` (B-57): `ProductoAdminService` (datos, foto, presentaciones, grupos con predeterminada sin costo), recetas versionadas por presentación en `RecetaService`, pantallas «Productos y recetas» (lista, alta, edición, receta por presentación) y «Personalizaciones»; `php artisan storage:link` para servir las fotos. | 315 en SQLite; 314 + 1 omitida en MySQL. | B-58 prueba integral en navegador y cierre del Sprint 5A |
| 2026-12-08 | Rama `test/pos-flujo-navegador` (B-58): script `probar-flujo-pos.mjs` con el flujo completo en Edge; el POS indica la estación de cada producto para los scripts del KDS; en «Órdenes», cerrar una orden cobrada ya no pide método de pago ni advierte que se descontará inventario. Cierre del Sprint 5A. | 10/10 en Edge; 315 pruebas; scripts del KDS correctos. | Sprint 5B: B-38, B-39, B-63, B-64 |
| 2026-12-08 | A petición del responsable («Haz todo a excepción del despliegue»), entrega de calidad de la Unidad 4 (§3.6). Rama `feature/monitoreo-logging` (B-65): bitácora de seguridad, logs diarios, pantalla «Monitoreo» y `/up`. Rama `test/e2e-acceso` (B-66): `probar-acceso.mjs` 14/14. Rama `feature/ci-cobertura-y-liberacion` (B-67): cobertura con pcov y `release.yml` | 320 pruebas; CI en verde |
| 2026-12-08 | Rama `docs/casos-y-defectos` (B-68): casos CP-01 a CP-34 con precondiciones y pasos; columna de pasos para reproducir en los defectos y D-25 a D-28. Rama `feature/proceso-liberacion` (B-69): mínimo de cobertura de 85 % (medido 90.4 %), `CHANGELOG.md`, README §27.11 y versión visible en «Monitoreo». Rama `docs/manual-usuario` (B-70): `MANUAL_USUARIO.md`; al verificar el manual contra el código se registró D-29 | CI `48181835051` en verde |
| 2026-12-08 | Rama `docs/seguimiento-unidad-4` (B-71): plan de pruebas (§4.0), criterios de la rúbrica de la Unidad 4 (§5.5) y registro de la entrega | Suite: 320 en SQLite, 319 + 1 omitida en MySQL |
| 2026-12-08 | Liberación: con la CI de `main` en verde se crearon las etiquetas `v0.1.0`, `v0.2.0`, `v0.4.0` y `v0.5.0`; el flujo «Liberación» publicó `v0.5.0` con su paquete y los otros tres Releases se publicaron con sus notas. Al revisar el paquete se encontró D-30, corregido en la rama `docs/registro-liberacion-v0.5.0` | Release `v0.5.0` en GitHub |
| 2026-12-08 | Sprint 5B: ramas `feature/inventario-administracion` (B-38), `feature/tareas-asignacion` (B-39, B-30), `feature/reportes` (B-63 y el reporte de ventas del Sprint 6) y `fix/revertir-orden-cobrada` (B-72, D-29). El responsable indicó cerrar los sprints restantes dejando fuera el despliegue | 340 pasan en SQLite; 339 + 1 omitida en MySQL; 47 unitarias |
| 2026-12-08 | Sprint 6: rama `docs/cierre-sprints-5b-y-6`: registro de los Sprints 5B y 6, CP-11, CP-12 y CP-15 aprobados, CP-35 a CP-38, matrices de la rúbrica, riesgos, manual, README y `CHANGELOG.md` (0.6.0) | Todos los sprints cerrados; ninguna tarjeta pendiente |
| 2026-12-08 | Publicación de `main`, CI `48208203642` (cobertura 93.7 %) y liberación de `v0.6.0` (flujo `48208715190`); paquete revisado | Release `v0.6.0` en GitHub |
| 2026-12-08 | Despliegue en Hetzner Cloud (B-64): verificación del servidor, Release `v0.6.0` con PHP 8.5, base de datos, `.env`, Nginx, HTTPS para la IP, programador de tareas y pruebas E2E contra producción. Rama `docs/despliegue-hetzner` | https://178.156.202.185 en funcionamiento |

---

## 11. Control de versiones

### 11.1. Estrategia de ramas

Se sigue el GitHub Flow del README §26:

1. Cada tarea se hace en su propia rama, creada desde `main` y nombrada con el prefijo de su tipo: `feature/`, `fix/`, `docs/`, `test/` o `refactor/`.
2. Los commits usan los prefijos `feat:`, `fix:`, `docs:`, `test:` y `refactor:`, y solo llevan la identidad Git del responsable.
3. Antes de integrar se ejecutan la suite en SQLite y en MySQL, Pint y `npm run build`, y se revisa la lista de `.github/pull_request_template.md`.
4. La integración se hace con `git merge --no-ff` para que cada rama quede visible en la historia. Cuando haya una cuenta de `gh` con permiso de escritura, la integración será por Pull Request.
5. Cada rama actualiza `SEGUIMIENTO.md` y, si cambia el comportamiento, el README.

### 11.2. Ramas

| Rama | Tipo | Contenido | Estado |
| :--- | :--- | :--- | :--- |
| `feature/base-datos-modelos` | feature | Sprint 1: esquema, modelos y datos base | Integrada en `main` (`fcaf430`) |
| `feature/autenticacion-seguridad` | feature | Sprint 2 completo: acceso, seguridad, POS, interfaz, pruebas, MySQL, Mailtrap, Twilio Verify. **Concentró trabajo de varios temas en una sola rama**; desde el 2026-11-23 cada tema va en su propia rama | Integrada en `main` (`cf23603`) |
| `docs/flujo-ramas-y-cierre-sprint-2` | docs | Plantilla de PR, esta sección, cierre del Sprint 2 | Integrada en `main` (`24825c4`) |
| `feature/kds-administracion-estaciones` | feature | Sprint 3-4, B-36: administración de estaciones | Integrada en `main` (`b0eee18`) |
| `test/kds-medicion-tiempo` | test | Sprint 3-4, B-23: medición del tiempo del KDS (CP-07) | Integrada en `main` (`147eb66`) |
| `test/kds-reconexion` | test | Sprint 3-4, B-28: prueba de falla de red (CP-14) y módulo común de los scripts | Integrada en `main` (`72977c1`) |
| `fix/kds-recuperacion-inmediata` | fix | D-19: reconsultar en cuanto vuelve la red | Integrada en `main` (`32de233`) |
| `fix/scripts-kds-limpieza-perfil` | fix | D-20: limpieza robusta del perfil temporal de Edge; resultado de CP-14 en el README | Integrada en `main` (`9123876`) |
| `test/pos-flujo-navegador` | test | B-58: prueba integral del Sprint 5A en Edge y ajuste de los scripts del KDS | Integrada en `main` |
| `test/kds-flujo-preparacion` | test | Flujo de preparación y Help Mode en Edge real (hito de los Sprints 3-4) | Integrada en `main` (`5472137`) |
| `fix/scripts-kds-cerrar-procesos` | fix | D-20: cierre fiable de Edge en Windows | Integrada en `main` (`7027ffa`) |
| `docs/cierre-sprints-3-4` | docs | Revisión de cierre del Sprint 3-4 | Integrada en `main` (`a8a6a13`) |
| `fix/composer-dev-windows` | fix | D-21: `composer run dev` sin Pail para Windows | Integrada en `main` (`715f80f`) |
| `docs/plan-sprint-5a` | docs | Planificación y diseño del Sprint 5A | Integrada en `main` (`530e1c0`) |
| `feature/catalogo-modelo-datos` | feature | B-51: modelo de datos del catálogo, la personalización y el cobro | Integrada en `main` (`776acea`) |
| `feature/catalogo-calculo-renglon` | feature | B-52: cálculo de precio, consumo y alérgenos de un renglón | Integrada en `main` (`9978011`) |
| `feature/catalogo-semilla` | feature | B-53: catálogo de demostración completo, ilustraciones y pruebas | Integrada en `main` (`56fb9fc`) |
| `fix/dependencias-seguridad` | fix | D-18: Laravel y Symfony actualizados por avisos de seguridad | Integrada en `main` (`c3b8eff`) |
| `docs/decision-cobro-en-pos` | docs | Decisiones del 2026-12-08: cobro en el mismo panel del POS y merma de lo preparado sin pagar | Integrada en `main` (`00cd4b8`) |
| `docs/twilio-api-key` | docs | API Key de Twilio regenerada: M-08 desbloqueada | Integrada en `main` |
| `feature/mfa-por-correo-y-sms` | feature | Verificación en dos pasos por correo o SMS, sin app de autenticación; resultados de M-01 a M-08 | Integrada en `main` (`35c752a`) |
| `refactor/quitar-recuperacion-por-llamada` | refactor | Recuperación de contraseña sin llamada telefónica | Integrada en `main` (`9e60fd8`) |
| `feature/pos-orden-abierta` | feature | B-54: POS con orden abierta, personalización, comentario por renglón y edición | Integrada en `main` (`d48dc24`) |
| `feature/pos-cobro` | feature | B-55 cobro, B-59 ticket, B-60 caja, B-61 respaldos y B-62 CI | Integrada en `main` (`dac32f5`) |
| `feature/kds-comanda-detallada` | feature | B-56 comanda detallada en el KDS | Integrada en `main` (`49ddcff`) |
| `feature/admin-catalogo` | feature | B-57 administración del catálogo | Integrada en `main` (`cbf7fe1`) |
| `docs/cierre-sprints-2-y-3-4` | docs | Cierre formal de los Sprints 2 y 3-4 con las pruebas manuales aprobadas | Integrada en `main` (`2bfe486`) |
| `feature/monitoreo-logging` | feature | B-65 bitácora de seguridad y monitoreo | Integrada en `main` (`2511c7d`) |
| `test/e2e-acceso` | test | B-66 E2E de acceso y recuperación en Edge real | Integrada en `main` (`fddbd3a`) |
| `feature/ci-cobertura-y-liberacion` | feature | B-67 cobertura en la CI y flujo de liberación | Integrada en `main` (`930c9c4`) |
| `docs/casos-y-defectos` | docs | B-68 casos de prueba y defectos reproducibles | Integrada en `main` (`cea3950`) |
| `feature/proceso-liberacion` | feature | B-69 versionado, CHANGELOG, mínimo de cobertura y plan de reversión | Integrada en `main` (`5111500`) |
| `docs/manual-usuario` | docs | B-70 manual de usuario | Integrada en `main` (`40bcc27`) |
| `docs/seguimiento-unidad-4` | docs | B-71 plan de pruebas, matriz de la rúbrica de la Unidad 4 y registro de la entrega | Integrada en `main` (`0670de6`) |
| `docs/registro-liberacion-v0.5.0` | docs | Evidencia de la liberación de `v0.5.0` y D-30 | Integrada en `main` (`8c5c1c6`) |
| `feature/inventario-administracion` | feature | B-38 ingredientes y movimientos de inventario | Integrada en `main` (`2eb4952`) |
| `feature/tareas-asignacion` | feature | B-39 y B-30 plantillas, asignación y repetición diaria de tareas | Integrada en `main` (`205f5ca`) |
| `feature/reportes` | feature | B-63 reporte de operación y B-29 reporte de ventas con CSV | Integrada en `main` (`b594c67`) |
| `fix/revertir-orden-cobrada` | fix | B-72 / D-29 reversión de órdenes cobradas sin cerrar | Integrada en `main` (`ee0f659`) |
| `docs/cierre-sprints-5b-y-6` | docs | Cierre de los Sprints 5B y 6: tablero, casos, matrices, manual, README y `CHANGELOG.md` (0.6.0) | Integrada en `main` (`503edbd`) |
| `docs/registro-liberacion-v0.6.0` | docs | Evidencia de la CI y de la liberación de `v0.6.0` | Integrada en `main` (`086fa2e`) |
| `docs/despliegue-hetzner` | docs | B-64: registro del despliegue en Hetzner Cloud | Integrada en `main` |

### 11.3. Reescritura del historial (2026-11-23)

A petición del responsable se eliminó de los mensajes de commit la línea `Co-Authored-By` que había agregado el asistente, para que solo aparezca su identidad de GitHub. Se usó `git filter-branch --msg-filter` en la rama del Sprint 2, se reacomodaron sus commits sobre el `main` real con `git rebase --committer-date-is-author-date` y se verificó que el árbol de archivos final es idéntico al anterior. Autor, fechas y contenido no cambiaron; los hashes sí:

| Hash anterior | Hash actual |
| :--- | :--- |
| `bf5ed8e` | `6c0c3e8` |
| `1088e83` | `b049465` |
| `bc4e14d` | `9949a22` |
| `a403fe2` | `ffbf0fa` |
| `a390b0c` | `f0c54db` |
| `a2d5de9` | `e677801` |
| `1504e5d` | `44d8524` |
| `dcf164c` | `43b2f4d` |
| `98d8418` | `911abbf` |
| `8790dc9` | `983c53b` |
| `83890fe` | `0625b48` |
| `b0d4a90` | `ded5191` |
| `72a4533` | `cd1f496` |
| `191f315` | `43aa784` |
| `76a5427` | `e4a1de7` |
| `e2405fc` | `74a463f` |
| `674b08f` | `5b55a44` |
| `aad47a7` | `d8534d9` |
| `270d1e4` | `1d0fd37` |
| `b74f734` | `20e8093` |
| `fc277e9` | `6412274` |

Se conserva localmente la etiqueta `respaldo/antes-de-quitar-coautoria` (no se publica) por si hiciera falta recuperar el estado previo.

### 11.4. Publicación en GitHub

| Elemento | Estado (2026-11-23) | Estado verificado el 2026-12-08 |
| :--- | :--- | :--- |
| `origin/feature/autenticacion-seguridad` | Contiene la versión **anterior** a la reescritura. Para publicar la nueva, el responsable debe ejecutar `git push --force-with-lease origin feature/autenticacion-seguridad`: el sistema de permisos del asistente bloquea los `push --force`. | Publicada: su último commit (`b049465`) está contenido en `main`. |
| `origin/main` | Sin el Sprint 1 ni el Sprint 2. Publicar con `git push origin main` cuando el responsable lo decida. | Publicado con todos los sprints; cada `push` ejecuta la CI (`.github/workflows/ci.yml`). |
| Pull Requests | No se pueden crear con la sesión actual de `gh` (cuenta `ElAxelYSuGit`, permiso de **lectura** sobre `AxelYYa/CafeSync`). Se requiere `gh auth login` con la cuenta propietaria. | `gh` usa la cuenta propietaria `AxelYYa` (permiso de administrador). Por ser un proyecto individual, cada rama se integra localmente con `merge --no-ff` y la revisión la hace la CI; no se abren PR. |
| Protección de `main` | No configurada (la API respondió 404). Requiere la cuenta propietaria. La aprobación obligatoria por un segundo revisor no puede cumplirse en un proyecto individual sin un revisor autorizado. | Sigue sin configurar (404). Exigir PR bloquearía el flujo de merge local; se deja a decisión del responsable. |
| Versiones | — | Etiquetas anotadas `v0.1.0`, `v0.2.0`, `v0.4.0` y `v0.5.0` publicadas, cada una con su Release (README §27.11 y `CHANGELOG.md`). `v0.5.0` es la más reciente y tiene paquete. |

---

## 12. Diseño del Sprint 5A — catálogo, personalización y cobro

Ampliación de alcance solicitada por el responsable el 2026-11-25 sobre dos especificaciones: (1) personalización de cada producto, comentario por renglón y cobro al tomar la orden; (2) catálogo de unos 110 productos con tamaños, recetas, modificadores, combos, cajas y especialidades. Precios en pesos mexicanos, editables desde el panel administrativo.

### 12.1. Decisiones del responsable (2026-11-25)

| Tema | Decisión |
| :--- | :--- |
| Momento del descuento de inventario | **Al cobrar**, en la misma transacción del pago. Una orden pagada y cancelada requiere reversión del gerente (reembolso y devolución de insumos). |
| Visibilidad en el KDS | **Cada renglón aparece en el KDS en cuanto el cajero lo agrega**, aunque la orden siga abierta. La comanda distingue *Abierta · sin cobrar* de *Pagada*. |
| Ubicación en el plan | Sprint 5 dividido en **5A** (este diseño) y **5B** (inventario y tareas). |
| Imágenes | Ilustraciones propias de CaféSync (SVG) por tipo de producto como imagen predeterminada y subida de fotos por el gerente (JPG, PNG o WebP; máx. 2 MB; validadas). |

### 12.2. Flujo de la orden con cobro

1. El cajero abre una orden (canal de origen) y agrega productos uno por uno. Cada renglón se guarda en el servidor con su tamaño, personalización y comentario, y aparece en el KDS de su estación con la insignia **Abierta · sin cobrar**.
2. Mientras la orden está abierta, el cajero puede editar o quitar renglones; el KDS se actualiza.
3. **Cobrar:** el servidor recalcula el total con los precios vigentes, valida existencias, registra el pago y descuenta los insumos de cada renglón según su configuración, todo en una transacción idempotente (un segundo cobro no hace nada). La comanda pasa a **Pagada**. **Decisión del 2026-12-08:** el cobro se hace en la **misma pantalla del POS**, como último paso de la captura: al terminar de agregar productos, el panel de la orden muestra el cobro (método, monto recibido y cambio, o referencia de la terminal) y la orden queda tomada al confirmarse el pago. No hay otra vista ni selección posterior de la orden.
   - Efectivo: monto recibido mayor o igual al total; se registra el cambio.
   - Tarjeta: terminal física independiente; el cajero captura la referencia o el número de autorización y los últimos 4 dígitos. **No hay pasarela ni conexión con el banco** (README §6).
4. Preparación en el KDS: pendiente → en preparación → lista (puede avanzar desde que el renglón aparece).
5. Entrega: solo órdenes pagadas y listas.
6. Cancelación: una orden abierta la cancela el cajero. Los renglones que no se empezaron a preparar no generan movimientos de inventario; **los que ya estaban en preparación o listos se registran como merma** (salida con motivo «orden no pagada», decisión del 2026-12-08). Una orden pagada solo la revierte el gerente, con motivo, reembolso registrado y devolución de insumos.

### 12.3. Reglas de personalización

- Un producto no se duplica por tamaño, leche, hielo ni extras: cada **presentación** (chico 340 ml, mediano 454 ml, grande 568 ml, individual, combo, caja) tiene su precio y su receta.
- **Grupos de modificadores reutilizables** (leche, jarabes, shots de café, cold foam, toppings, endulzantes, hielo, temperatura, espuma, proteínas, quesos, vegetales, salsas, pan, tostado y preparación). Cada producto declara qué grupos le aplican; el POS muestra solo esos.
- Leche: requerida, opcional («Sin leche») o no compatible. Entera es la predeterminada cuando la receta la incluye; las demás sustituyen el insumo en la cantidad de la receta del tamaño. Elegir leche vegetal no marca la bebida como libre de lácteos.
- Jarabes: de 0 a 5 shots adicionales por sabor (10 ml por shot, configurable). Lo incluido en la receta no se cobra; solo los adicionales. Consumo = receta + adicionales.
- Hielo: sin, poco, regular (predeterminado) o extra; modifica la cantidad de hielo de la receta. En frappés y granizados no se permite «sin hielo».
- Ingredientes de alimentos: cada ingrediente removible tiene su botón para quitar o restaurar. Lo quitado no se descuenta ni reduce el precio; lo agregado cobra y consume; lo sustituido consume el insumo elegido.
- Cada renglón tiene su **comentario individual**. Productos iguales con distinta personalización son renglones independientes.
- Combos: componentes personalizables por separado. La sustitución cobra la diferencia de precio si es mayor.
- Cajas: selección de piezas o sabores cuya suma debe igualar la capacidad. No se crea un producto por combinación.
- Alérgenos por insumo; los del renglón se calculan a partir de la receta y los modificadores elegidos.

### 12.4. Modelo de datos propuesto

| Tabla | Propósito |
| :--- | :--- |
| `categorias` (+ `categoria_producto`) | Categorías con subcategoría opcional; un producto tiene una categoría principal y puede aparecer en otras, como «Especialidades CaféSync», sin duplicarse. |
| `productos` (columnas nuevas) | Categoría, tipo (preparado, envasado, combo, caja), compatibilidad con leche, temperatura, ilustración, imagen subida. |
| `presentaciones` | Tamaño o forma de venta con su precio y, en combos y cajas, plantilla o capacidad. |
| `recetas` (columna nueva) | Receta por presentación; `detalle_recetas` indica si el ingrediente es removible y qué grupo puede sustituirlo. |
| `grupos_modificadores`, `opciones_modificador`, `opcion_ingredientes` | Modificadores reutilizables con precio, insumos que consumen (por ejemplo, la receta de cada cold foam) y reglas de selección. |
| `producto_grupo_modificador`, `producto_opcion_excluida` | Compatibilidad por producto, opción predeterminada y restricciones. |
| `plantillas_combo`, `plantilla_combo_componentes` | Componentes de los combos de desayuno y de alimentos, y sus sustituciones permitidas. |
| `alergenos`, `ingrediente_alergeno` | Alérgenos conocidos por insumo. |
| `detalle_ordenes` (columnas nuevas) | Presentación, precio base, precio de extras, comentario y renglón padre (componentes de combo). |
| `detalle_orden_modificadores` | Cada personalización vendida tal como se cobró (nombre, acción, cantidad y precio guardados). |
| `pagos` | Método, monto, recibido, cambio, referencia, últimos 4 dígitos, estado y fecha; un pago por orden. |

El DER y el diccionario del README se actualizarán en la rama que implemente el modelo (B-51).

### 12.5. Backlog del Sprint 5A

| Tarjeta | Rama | Contenido |
| :--- | :--- | :--- |
| B-51 | `feature/catalogo-modelo-datos` | Migraciones, modelos, enums, relaciones y DER |
| B-52 | `feature/catalogo-calculo-renglon` | Servicio de dominio que valida una configuración y calcula precio, consumo de insumos y alérgenos |
| B-53 | `feature/catalogo-semilla` | Insumos, alérgenos, modificadores y los ~110 productos con recetas por tamaño, combos, cajas y especialidades; ilustraciones SVG |
| B-54 | `feature/pos-orden-abierta` | POS con orden abierta en servidor, personalización, comentario por renglón y edición |
| B-55 | `feature/pos-cobro` | Cobro en efectivo y tarjeta en el mismo panel del POS, descuento al cobrar, merma de lo preparado en órdenes canceladas sin pagar, reversión y reembolso del gerente |
| B-56 | `feature/kds-comanda-detallada` | Comanda con presentación, personalización, comentario, componentes de combo e insignia Abierta/Pagada |
| B-57 | `feature/admin-catalogo` | Administración de productos, precios, recetas por tamaño, modificadores, compatibilidades e imágenes |
| B-58 | `test/pos-personalizacion-navegador` | Pruebas en Edge real de la personalización, el cobro y la comanda |

### 12.6. Pruebas previstas

- **Unitarias:** cálculo de precio y consumo de un renglón contra los dos ejemplos de la especificación (Croissant de Jamón, Huevo y Queso personalizado = **$92**; Latte Helado Vainilla Cremosa mediano personalizado = **$125**), escalas de hielo, límites de shots, validación de cajas.
- **Integración:** compatibilidad de modificadores por producto, sustitución de leche y queso, ingredientes quitados sin consumo, cobro idempotente, cambio en efectivo, rechazo con monto insuficiente, reversión del gerente, comanda con comentario y modificadores, renglones visibles en el KDS antes del cobro, permisos del panel de catálogo, validación de archivos de imagen.
- **Navegador real:** captura personalizada en el POS, cobro y aparición de la comanda en el KDS.
