# Registro de cambios

Todos los cambios relevantes de CaféSync se registran en este archivo. El formato sigue [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y las versiones siguen [Versionado Semántico](https://semver.org/lang/es/). Mientras el sistema no esté en producción la versión mayor es `0`; el número menor coincide con el último sprint que incluye la versión (por eso no existe `0.3.0`: los Sprints 3 y 4 se entregaron juntos). El proceso para publicar una versión está en el README, §27.11.

Las etiquetas `v0.1.0`, `v0.2.0` y `v0.4.0` se crearon el 2026-12-08 sobre los merges de cierre de cada sprint, al establecer el proceso de liberación; la fecha de cada versión es la de ese merge.

## [Sin publicar]

### Agregado

- Despliegue de la versión 0.6.0 en producción (Hetzner Cloud, https://178.156.202.185) con HTTPS de Let's Encrypt, programador de tareas y respaldos nocturnos (README §27.12).

## [0.6.0] - 2026-12-08

Sprints 5B (inventario, tareas y reportes) y 6 (validación y cierre).

### Agregado

- Ingredientes para el gerente: alta con unidad base y existencia inicial (registrada como entrada), edición de nombre, mínimo y estado, búsqueda y filtro de alertas.
- Inventario: entradas, salidas y ajustes con conversión de la unidad capturada (kg → g, l → ml), motivo obligatorio en ajustes, sin saldos negativos, historial filtrable y lista «Reabastecer».
- Plantillas de tareas y asignación a empleado, turno o estación con fecha límite y repetición diaria de hasta 14 días; el gerente ve quién y cuándo completó cada tarea y puede reabrirla.
- Reporte de operación: movimientos de inventario por insumo y tiempos de preparación (promedio, mediana, máximo, por canal y por día).
- Reporte de ventas: ventas cerradas por periodo con total, ticket promedio, desglose por canal y producto, y exportación a CSV.
- Casos de prueba CP-35 a CP-38; CP-11, CP-12 y CP-15 aprobados. Medición del tiempo de respuesta de las pantallas principales (RNF-10).

### Corregido

- D-29: el gerente ya puede revertir con reembolso una orden cobrada que aún no se cierra, desde su detalle.
- D-30: el paquete de la versión no incluía `CHANGELOG.md`.

### Fuera del alcance

- Por decisión del responsable no se desplegó en un servidor. La guía, la estrategia de despliegue, las variables de producción y el plan de reversión están en el README, §27.11, y cada Release incluye el paquete listo para instalar.

## [0.5.0] - 2026-12-08

Sprint 5A: catálogo, personalización y cobro, más las ampliaciones de calidad pedidas para la Unidad 4.

### Agregado

- Catálogo de demostración completo: 4 estaciones, 27 categorías, 109 productos, 258 presentaciones, recetas por tamaño, 134 insumos con alérgenos, modificadores, combos, cajas de panadería e ilustraciones propias.
- Cálculo del renglón (`CalculadoraRenglon`): precio base, extras, consumo exacto de insumos y alérgenos según la personalización.
- POS con orden abierta: cada renglón se personaliza (tamaño, leche, extras, ingredientes quitados, comentario) y aparece en el KDS desde que se agrega.
- Cobro en el mismo panel del POS, en efectivo (con cambio) o con tarjeta en terminal independiente; descuenta los insumos una sola vez y registra como merma lo que ya se había preparado si la orden se cancela.
- Ticket imprimible o en PDF (formato de 80 mm) y corte de caja imprimible.
- Apertura y cierre de caja con entradas, salidas y diferencia contra lo esperado (control informativo; no se conecta a una caja física).
- Comanda detallada en el KDS: personalización, comentario, componentes de combo y estado de cobro.
- Administración del catálogo para el gerente: productos con presentaciones, foto, grupos de modificadores y recetas versionadas por presentación.
- Respaldos de la base de datos: `cafesync:respaldar` (diario a las 23:30) y `cafesync:restaurar`.
- Integración continua en GitHub Actions: formato con Pint, compilación del front y la suite completa en SQLite y en MySQL 8, con reporte de cobertura y un mínimo de 85 % (medido: 90.4 %).
- Liberación automática: al subir una etiqueta `vX.Y.Z` se ejecuta la CI y se publica el Release de GitHub con estas notas y un paquete listo para desplegar.
- Bitácora de seguridad (`eventos_seguridad` y canal de log `seguridad`): inicios y cierres de sesión, accesos fallidos, bloqueos, MFA fallido, recuperaciones de contraseña y accesos denegados.
- Pantalla «Monitoreo» para el gerente: estado de la base de datos, último respaldo, errores del día, alertas de seguridad y operación del día.
- Pruebas en navegador real (Edge): flujo completo del POS al KDS (`probar-flujo-pos.mjs`) y acceso y recuperación de contraseña (`probar-acceso.mjs`).
- Manual de usuario (`MANUAL_USUARIO.md`).

### Cambiado

- La verificación en dos pasos usa un código enviado por correo (SMTP) o por SMS (Twilio Verify) en lugar de una app de autenticación.
- Cerrar una orden exige que esté cobrada; una orden cobrada se cierra sin volver a descontar inventario.
- Los registros de la aplicación se guardan en archivos diarios (`LOG_STACK=daily`).
- Laravel actualizado a 12.76 y dependencias sin avisos de seguridad.

### Eliminado

- Recuperación de contraseña por llamada telefónica (quedan correo, SMS y pregunta secreta).
- Verificación en dos pasos con app de autenticación (TOTP).

### Corregido

- D-18: avisos de seguridad en paquetes de Symfony y Laravel.
- D-22: nombre de llave foránea demasiado largo en MySQL.
- D-25: el POS retomaba una orden capturada con el flujo anterior.
- D-26: los scripts del KDS no encontraban la estación tras el rediseño del POS.
- D-27: cerrar una orden cobrada pedía el método de pago.
- D-28: una prueba de la bitácora dependía del orden de las claves JSON en MySQL.

## [0.4.0] - 2026-11-23

Sprints 3 y 4: pantallas de preparación (KDS).

### Agregado

- Administración de estaciones: alta, edición, activación y desactivación, sin desactivar una estación con pendientes.
- Medición del tiempo entre el envío de una orden y su aparición en el KDS (`medir-kds.mjs`): p95 ≈ 0.83 s.
- Prueba de falla de red del KDS (`probar-reconexion-kds.mjs`) y del flujo de preparación en navegador real (`probar-flujo-kds.mjs`).
- Plantilla de pull request y flujo de una rama por tarea.

### Corregido

- D-19: el KDS tardaba hasta ~6 s en recuperarse al volver la red; ahora ~0.3 s.
- D-20: los scripts del KDS dejaban Edge abierto en Windows.
- D-21: `composer run dev` fallaba en Windows por Pail.

## [0.2.0] - 2026-11-23

Sprint 2: acceso, seguridad, reloj checador y POS.

### Agregado

- Inicio de sesión por usuario o correo con bloqueo por intentos, cierre de sesión seguro, verificación en dos pasos y multisesiones con cierre remoto.
- Recuperación de contraseña por correo, pregunta secreta y SMS.
- Tokens de API (Sanctum) con permisos y vencimiento para las pantallas.
- Administración de usuarios y roles (gerente y empleado).
- Reloj checador con PIN y hora del servidor, y reporte de asistencias por periodo.
- POS por estación con canal de origen, listado de órdenes, entrega, cierre y cancelación.
- Pantallas KDS por estación con actualización sin recarga.
- Interfaz en español con sistema visual propio y páginas de error.
- 217 pruebas automatizadas en SQLite y en MySQL.

### Corregido

- D-01 a D-17 (ver `SEGUIMIENTO.md` §6), entre ellos D-17: en MySQL ninguna orden se guardaba porque el folio temporal excedía la columna.

## [0.1.0] - 2026-11-03

Sprint 1: preparación.

### Agregado

- Esquema de base de datos del diagrama entidad-relación con sus restricciones.
- Enums, modelos, factories y datos de demostración (roles, usuarios con PIN, estaciones, ingredientes, productos con receta, turnos y plantillas de tareas).
- Servicio de PIN y configuración de Sanctum.

[Sin publicar]: https://github.com/AxelYYa/CafeSync/compare/v0.6.0...HEAD
[0.6.0]: https://github.com/AxelYYa/CafeSync/compare/v0.5.0...v0.6.0
[0.5.0]: https://github.com/AxelYYa/CafeSync/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/AxelYYa/CafeSync/compare/v0.2.0...v0.4.0
[0.2.0]: https://github.com/AxelYYa/CafeSync/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/AxelYYa/CafeSync/releases/tag/v0.1.0
