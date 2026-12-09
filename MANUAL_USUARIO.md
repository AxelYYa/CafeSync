# Manual de usuario de CaféSync

**Versión del sistema:** 0.6.0 (diciembre de 2026) · **Destinatarios:** gerente y personal de la cafetería (caja, barra, cocina).

CaféSync coordina la operación de la cafetería: se toma y cobra la orden en el punto de venta (POS), cada estación ve en su pantalla (KDS) lo que debe preparar, el inventario se descuenta según la receta de lo vendido y el personal registra su asistencia y sus tareas. Este manual explica cómo usar cada pantalla. La instalación está en el README, §27.

## Contenido

1. [Roles y permisos](#1-roles-y-permisos)
2. [Cuentas de demostración](#2-cuentas-de-demostración)
3. [Iniciar y cerrar sesión](#3-iniciar-y-cerrar-sesión)
4. [Recuperar la contraseña](#4-recuperar-la-contraseña)
5. [Seguridad de mi cuenta](#5-seguridad-de-mi-cuenta)
6. [Un turno de principio a fin](#6-un-turno-de-principio-a-fin)
7. [Caja](#7-caja)
8. [Punto de venta](#8-punto-de-venta)
9. [Órdenes](#9-órdenes)
10. [Pantallas KDS](#10-pantallas-kds)
11. [Reloj checador](#11-reloj-checador)
12. [Mis tareas](#12-mis-tareas)
13. [Administración (gerente)](#13-administración-gerente)
14. [Mensajes frecuentes y qué hacer](#14-mensajes-frecuentes-y-qué-hacer)

---

## 1. Roles y permisos

| Rol | Puede |
| :--- | :--- |
| **Empleado** (caja, barra, cocina) | Tomar y cobrar órdenes, abrir y cerrar la caja, entregar, cerrar y cancelar órdenes no cerradas, usar las pantallas KDS, registrar asistencia, completar sus tareas y administrar la seguridad de su propia cuenta. |
| **Gerente** | Todo lo anterior y, además, la sección **Administración** del menú: productos y recetas, personalizaciones, inventario, ingredientes, estaciones, asignar tareas, asistencias, usuarios, reportes de ventas y de operación, monitoreo y tokens de pantallas. También puede revertir con reembolso una orden cobrada o una venta cerrada. |

El menú solo muestra lo que el rol permite. Si alguien abre directamente la dirección de una pantalla que no le corresponde, CaféSync responde «No tienes permiso» y registra el intento en la bitácora de seguridad.

## 2. Cuentas de demostración

**Dirección de la demostración en línea:** https://178.156.202.185 (las mismas cuentas funcionan ahí).

Los datos de demostración (`php artisan db:seed`) crean estas cuentas, todas con la contraseña `CafeSync#2026`:

| Usuario | Nombre | Rol | PIN del reloj |
| :--- | :--- | :--- | :---: |
| `gerente` | Gabriela Gerente (demo) | Gerente | 9999 |
| `cajero` | Carlos Cajero (demo) | Empleado | 1111 |
| `barista` | Brenda Barista (demo) | Empleado | 2222 |
| `cocina` | Cristian Cocina (demo) | Empleado | 3333 |

Cada cuenta tiene el correo `usuario@cafesync.test` (por ejemplo, `cajero@cafesync.test`). Son cuentas de prueba; en una cafetería real el gerente crea las cuentas del personal (§13.9) y cada persona cambia su contraseña y su PIN (§5).

## 3. Iniciar y cerrar sesión

1. Abre CaféSync en el navegador. Si no has iniciado sesión, cualquier pantalla te lleva a **Iniciar sesión**.
2. Escribe tu **usuario o correo** y tu **contraseña**, y pulsa **Entrar**.
3. Si tienes activa la **verificación en dos pasos** (§5.2), CaféSync te envía un código por correo o por SMS. Escríbelo y pulsa **Verificar**. El código vence en 10 minutos; si no llega, pulsa **Reenviar código** o escribe uno de tus **códigos de recuperación** (formato `ABCDE-FGHIJ`).
4. Entras al **Panel**, o a la pantalla que habías intentado abrir.

- Si te equivocas, el mensaje es siempre «Usuario o contraseña incorrectos.», para no revelar qué cuentas existen.
- Después de **5 intentos fallidos** la cuenta se bloquea unos minutos («Demasiados intentos»). Espera y vuelve a intentarlo, o recupera tu contraseña (§4).
- Una cuenta desactivada por el gerente no puede entrar.
- Para salir, pulsa **Cerrar sesión** en la parte inferior del menú. Hazlo siempre en equipos compartidos.

## 4. Recuperar la contraseña

1. En **Iniciar sesión**, pulsa **¿Olvidaste tu contraseña?**
2. Escribe tu **usuario o correo** y elige cómo comprobar tu identidad:
   - **Correo:** recibes un código.
   - **SMS:** recibes un código en el teléfono registrado en tu cuenta.
   - **Pregunta secreta:** contestas la pregunta que guardaste (no importan mayúsculas ni espacios).
3. Escribe el código o la respuesta. Los códigos vencen y tienen un número limitado de intentos.
4. Escribe la **contraseña nueva** dos veces: mínimo 10 caracteres, con mayúsculas, minúsculas y números.
5. Vuelves a **Iniciar sesión** y entras con la contraseña nueva.

Un canal solo funciona si lo configuraste antes en **Seguridad de la cuenta** (§5.3); por eso conviene dejar listos al menos dos. Si ninguno funciona, pide al gerente que revise tu cuenta.

## 5. Seguridad de mi cuenta

Pulsa tu nombre en la parte inferior del menú para abrir **Seguridad de la cuenta**. Cada cambio pide tu **contraseña actual**.

### 5.1. Cambiar contraseña

Escribe la contraseña actual y la nueva dos veces, y pulsa **Guardar contraseña**.

### 5.2. Verificación en dos pasos

Agrega un segundo paso al iniciar sesión: además de la contraseña se pide un código que llega a tu correo o por SMS.

1. En **¿Dónde quieres recibir el código?** elige **correo** o **SMS** (para SMS hace falta un teléfono en §5.3).
2. Pulsa **Enviar código de activación**, escribe el código recibido y pulsa **Activar**.
3. CaféSync muestra tus **códigos de recuperación**. Guárdalos en un lugar seguro: cada uno sirve una vez para entrar si no recibes el código. Se pueden **generar códigos nuevos** (los anteriores dejan de servir).
4. Para quitarla, pulsa **Desactivar**.

### 5.3. Datos de recuperación

- **Teléfono para SMS**, en formato internacional con `+` y sin espacios (por ejemplo, `+528711234567`).
- **Pregunta secreta** y su **respuesta**. La respuesta se guarda cifrada: si ya tienes una, escribe otra solo si quieres cambiarla.

Pulsa **Guardar datos**.

### 5.4. PIN del reloj checador

Escribe el nuevo PIN (4 a 6 dígitos) dos veces y pulsa **Guardar PIN**. Dos personas no pueden tener el mismo PIN.

### 5.5. Sesiones activas

Muestra los dispositivos donde tu cuenta tiene la sesión abierta. Puedes cerrar una sesión concreta o **Cerrar las demás sesiones** si olvidaste salir en otro equipo o crees que alguien más entró.

## 6. Un turno de principio a fin

1. Cada persona registra su **entrada** en el **Reloj checador** (§11).
2. Quien cobra **abre la caja** con el fondo inicial (§7).
3. Cada estación abre su **pantalla KDS** (§10): barra caliente, barra fría, cocina o mostrador y vitrina.
4. En el **Punto de venta** se toma la orden, se personaliza y se **cobra en el mismo panel** (§8). Cada producto aparece en su estación desde que se agrega.
5. La estación pulsa **Iniciar** y luego **Marcar lista**. Cuando todas terminan, la orden queda «Lista».
6. En **Órdenes** se **entrega** y se **cierra la venta** (§9).
7. Durante el turno, cada quien marca sus **tareas** completadas (§12).
8. Al terminar, quien cobra **cierra la caja** contando el efectivo e imprime el corte (§7), y cada persona registra su **salida**.

## 7. Caja

La caja es un **registro informativo** del efectivo: CaféSync no se conecta a una caja registradora ni a un cajón físico. Sirve para saber cuánto debería haber y compararlo con lo que se contó. **Sin una caja abierta el POS no permite cobrar.**

| Acción | Cómo |
| :--- | :--- |
| **Abrir caja** | En **Caja**, escribe el **fondo inicial** (el efectivo con el que empieza el turno) y pulsa **Abrir caja**. Solo puede haber una caja abierta a la vez. |
| **Ver la caja abierta** | Muestra el fondo inicial, las ventas en efectivo y con tarjeta, las entradas, las salidas y el **efectivo esperado**. |
| **Registrar entrada o salida** | Elige el tipo, escribe el **monto** y el **motivo** (por ejemplo, «pago al proveedor de leche») y pulsa **Registrar**. No se puede sacar más efectivo del esperado. |
| **Corte parcial** | **Ver corte parcial** muestra el corte sin cerrar la caja. |
| **Cerrar caja** | Cuenta el efectivo del cajón, escríbelo en **Efectivo contado**, agrega una nota si hace falta y pulsa **Cerrar caja y ver corte**. El corte muestra la **diferencia** entre lo esperado y lo contado. |
| **Imprimir el corte** | En el corte, pulsa **Imprimir o guardar PDF**. En la ventana de impresión puedes elegir la impresora de tickets o guardar el corte como PDF. |
| **Cortes anteriores** | La tabla de **Caja** lista los cortes cerrados; **Ver** abre cada uno. |

## 8. Punto de venta

### 8.1. Tomar la orden

1. Abre **Punto de venta**. Si dejaste una orden sin cobrar, aparece de nuevo en el panel **Orden actual**.
2. Elige el **canal de origen**: Mostrador, Drive-Thru o Delivery.
3. Busca el producto por **categoría** o con **Buscar producto…** y tócalo.
4. En la ventana de personalización elige:
   - **Presentación** (tamaño): chico, mediano, grande, pieza, caja, etc.;
   - las **personalizaciones** que admite el producto: tipo de leche, shots extra, jarabes, toppings, proteínas, ingredientes que se quitan, etc. Las obligatorias ya vienen marcadas con su opción predeterminada;
   - la **cantidad** y un **comentario** para la estación (por ejemplo, «poco hielo»).

   El precio se calcula mientras eliges: las opciones con costo lo suman y quitar un ingrediente no baja el precio.
5. Pulsa **Agregar a la orden**. El renglón aparece en **Orden actual** y, al mismo tiempo, en la pantalla KDS de su estación.
6. Repite con cada producto. Dos productos iguales con personalización distinta quedan en renglones separados.

**Combos y cajas.** En un combo eliges cada componente (por ejemplo, la bebida y el alimento) y, si se permite, una mejora con costo; cada componente se prepara en su estación. En una caja de panadería eliges las piezas hasta completar la caja.

**Editar o quitar.** Mientras un renglón está «Pendiente» puedes pulsar **Editar** o el icono de basura para quitarlo. Cuando la estación ya lo inició, aparece «Ya se está preparando» y no se puede cambiar.

**Nota general.** El campo **Nota general de la orden** sirve para indicaciones de toda la orden (por ejemplo, «el cliente espera en la mesa 4»).

### 8.2. Cobrar

El cobro se hace en el mismo panel, sin cambiar de pantalla:

1. Revisa el **total**.
2. Elige la **forma de pago**:
   - **Efectivo:** escribe el **efectivo recibido** o usa los botones **Exacto**, $50, $100, $200 o $500. CaféSync muestra el **cambio** y no cobra si el efectivo no alcanza.
   - **Tarjeta:** cobra primero en la terminal bancaria y copia aquí la **referencia** (autorización) y los **últimos 4** dígitos. CaféSync no se conecta con el banco.
3. Pulsa **Cobrar $…**. En ese momento se descuentan del inventario los insumos exactos de lo que se vendió, una sola vez. Si falta algún insumo, no se cobra y se indica cuál.
4. El panel muestra «Orden cobrada» con el cambio o la referencia.
5. Pulsa **Ticket** y luego **Imprimir o guardar PDF** (formato de 80 mm); pulsa **Nueva orden** para empezar otra.

Si aparece «Para cobrar hay que abrir la caja», abre la caja (§7) y regresa.

### 8.3. Cancelar una orden sin cobrar

Pulsa **Cancelar orden** y confirma. Lo que ninguna estación había empezado no consume inventario; lo que ya se estaba preparando o estaba listo se registra como **merma** (se descuenta del inventario como desperdicio).

## 9. Órdenes

**Órdenes** lista las órdenes en curso con su folio, canal, estado y estado de cobro; los filtros permiten ver otros estados (por ejemplo, las cerradas) o un solo canal. Pulsa el folio para ver el detalle de la orden. Cada orden pasa por: **Capturada → En preparación → Lista → Entregada → Cerrada** (o **Cancelada**).

| Botón | Cuándo aparece | Qué hace |
| :--- | :--- | :--- |
| **Ticket** | La orden está cobrada | Abre el ticket para imprimir o guardar como PDF. |
| **Entregar** | La orden está «Lista» | La marca como entregada al cliente. Una orden debe estar cobrada para entregarse. |
| **Cerrar venta** | La orden está «Lista» o «Entregada» y cobrada | Termina la venta. No vuelve a descontar inventario, porque ya se descontó al cobrar. |
| **Cancelar** | La orden aún no está cerrada | La cancela y la quita de las pantallas KDS; lo que ya se estaba preparando se registra como merma. Una orden ya cobrada no se cancela: el gerente la revierte con reembolso desde su detalle. |
| **Revertir venta** | Solo el gerente, en el detalle de una venta cerrada o de una orden cobrada que aún no se cierra («Orden cobrada») | Pide un motivo, devuelve los insumos al inventario, marca el pago como reembolsado y deja la orden cancelada. |

Las órdenes capturadas con versiones anteriores de CaféSync (sin cobro en el POS) piden el método de pago al cerrar la venta.

## 10. Pantallas KDS

1. Abre **Pantallas KDS** y elige la estación de ese dispositivo. Cada estación ve solo sus productos.
2. Cada tarjeta muestra la orden (folio, canal, minutos de espera y si está «Pagada» o «Abierta · sin cobrar») y los productos de esa estación con su presentación, personalización, comentario y, en combos, el combo al que pertenecen.
3. Pulsa **Iniciar** cuando empiezas a preparar un producto y **Marcar lista** cuando lo terminas. Cuando todas las estaciones terminan, la orden pasa a «Lista».
4. **Receta** abre la ficha de preparación del producto (ingredientes y pasos) sin salir de la pantalla.

La pantalla se actualiza sola (en menos de un segundo). Si se pierde la red, el indicador cambia de «Conectado» a «Sin conexión» y la pantalla se recupera al volver la conexión, sin duplicar órdenes. Para una pantalla dedicada sin sesión de usuario, el gerente puede emitir un token (§13.11).

## 11. Reloj checador

1. Abre **Reloj checador**.
2. Escribe tu **PIN** en el teclado (o con el teclado del equipo).
3. Pulsa **Entrada** al llegar o **Salida** al irte.

La hora la registra el servidor, no el dispositivo. CaféSync rechaza un PIN incorrecto, una cuenta inactiva o una secuencia inválida (por ejemplo, dos entradas seguidas). La lista **Marcas de hoy** muestra las marcas del día. Después de varios PIN incorrectos el reloj pide esperar unos segundos («Demasiados PIN incorrectos»).

## 12. Mis tareas

**Mis tareas** muestra tus tareas asignadas y las generales de tu turno o zona, con el avance del día. Pulsa el cuadro de una tarea para marcarla como completada; queda registrado quién la completó y a qué hora. Las tareas las asigna el gerente desde **Asignar tareas** (§13.5); si todavía no ha asignado ninguna, la lista aparece vacía.

## 13. Administración (gerente)

### 13.1. Productos y recetas

- **Lista:** busca por nombre y filtra por categoría o estado.
- **Nuevo producto:** nombre, descripción, categoría, estación de preparación, tipo, leche, temperatura, foto (o una ilustración si no hay foto), **presentaciones** con su precio y qué **grupos de personalización** admite, con su opción predeterminada. Un producto se vende en el POS cuando está activo y su presentación tiene receta.
- **Receta:** cada presentación tiene su receta (insumos, cantidad y unidad, y pasos). Al guardar se crea una **versión nueva**; las ventas anteriores conservan la receta con la que se vendieron.
- Los productos no se borran: se **desactivan**, para conservar el historial.

### 13.2. Personalizaciones

Grupos reutilizables (leches, jarabes, toppings, proteínas…). Aquí se cambian el nombre, el precio y la disponibilidad de cada opción. Cada producto elige en su ficha qué grupos admite.

### 13.3. Inventario

- **Registrar movimiento:** elige el insumo, el tipo (**Entrada**, **Salida** o **Ajuste**), la cantidad y la unidad. Puedes capturar en kilos o litros y CaféSync lo convierte a gramos o mililitros. En un **Ajuste** (por ejemplo, después de un conteo físico) indicas si suma o resta y escribes el motivo, que es obligatorio.
- Ningún movimiento puede dejar la existencia en negativo: si la salida es mayor a lo que hay, se rechaza y no se guarda nada.
- **Reabastecer** lista los insumos por debajo de su mínimo, con su existencia y el mínimo.
- **Historial:** todos los movimientos (también los consumos de las ventas, las mermas y las reversiones) con filtros por insumo, tipo y fechas.

### 13.4. Ingredientes

Alta y edición de insumos: nombre, unidad base (gramos, mililitros o unidades), existencia mínima y estado. Al darlo de alta puedes capturar la existencia inicial, que queda registrada como una entrada con motivo «Existencia inicial». La unidad no se cambia después, porque las recetas y los movimientos dependen de ella. La lista permite buscar por nombre y ver solo los insumos en alerta.

### 13.5. Asignar tareas

1. En **Asignar tareas → Plantillas** crea las tareas reutilizables (nombre de la tarea, que no se repite; descripción, y si está activa).
2. En **Asignar tareas** pulsa **Asignar tarea**, elige la plantilla y a quién va: una persona, un turno o una zona (estación).
3. Pon la fecha límite y, si se repite, cuántos días (hasta 14): se crea una asignación por día con la misma hora límite.

La lista muestra cada tarea con su estado, quién la completó y cuándo; filtra por estado o fecha. **Reabrir** devuelve una tarea completada a pendiente.

### 13.6. Reportes

- **Reporte de ventas:** elige el periodo (por omisión, hoy). Muestra solo ventas **cerradas**: total, número de ventas, ticket promedio, desglose por canal y por producto, y la lista de órdenes. **Exportar CSV** descarga las mismas ventas para abrirlas en Excel.
- **Reporte de operación:** por omisión, los últimos 7 días. Por insumo, las entradas, salidas, consumo, merma, ajustes y reversiones del periodo con su existencia actual; y los **tiempos de preparación** (desde que se captura la orden hasta que queda lista): promedio, mediana, máximo, por canal y por día.

### 13.7. Estaciones

Crea, renombra, describe, activa o desactiva zonas de preparación. La lista muestra cuántos productos activos y cuántos pendientes tiene cada una. No se puede desactivar una estación con pendientes en órdenes en curso; al desactivarla, sus productos salen del POS y su pantalla de la lista del KDS.

### 13.8. Asistencias

Historial del reloj checador por periodo y por empleado, con jornadas y horas trabajadas. Las horas son las que registró el servidor; no es un cálculo de nómina.

### 13.9. Usuarios

Alta y edición de cuentas del personal: nombre, usuario, correo, rol, PIN y contraseña inicial. **Desactivar** una cuenta cierra sus sesiones, revoca sus tokens e impide que entre o registre asistencia. El gerente no puede desactivarse ni quitarse el rol a sí mismo.

### 13.10. Monitoreo

Muestra la versión en ejecución y el estado del sistema:

- **Base de datos:** conectada o sin conexión y su tiempo de respuesta.
- **Último respaldo:** hace cuánto se hizo y cuántos se guardan. Si está atrasado, revisa que el programador de tareas esté activo (README §27.9).
- **Errores registrados hoy** en el log de la aplicación.
- **Alertas de seguridad (24 h):** accesos fallidos, bloqueos, códigos incorrectos y accesos denegados; abajo, el conteo por tipo de evento y la **bitácora de seguridad** con los últimos 30 eventos.
- **Operación de hoy:** órdenes cobradas, ventas, cancelaciones y tiempo promedio hasta «lista».

La dirección `/up` responde si la aplicación está en funcionamiento y sirve para un monitor externo.

### 13.11. Tokens de pantallas

Credenciales para que una pantalla KDS consulte la API sin una sesión de navegador. Escribe el nombre del **dispositivo**, elige el usuario y los **permisos**, y créalo: el token **se muestra una sola vez**, así que cópialo en ese momento. Vence a los 30 días (`SANCTUM_EXPIRATION`, en minutos). Revoca el token si el dispositivo se pierde o deja de usarse.

## 14. Mensajes frecuentes y qué hacer

| Mensaje | Causa | Qué hacer |
| :--- | :--- | :--- |
| «Usuario o contraseña incorrectos.» | Datos equivocados | Revisa mayúsculas y el usuario, o recupera la contraseña (§4). |
| «Demasiados intentos» | 5 intentos fallidos | Espera unos minutos. |
| «No tienes permiso» (403) | La pantalla es solo del gerente | Pide al gerente que haga la acción. |
| «La página expiró» (419) | Por seguridad el formulario venció | Vuelve a cargar la página e inténtalo de nuevo. |
| «Para cobrar hay que abrir la caja» | No hay caja abierta | Abre la caja (§7). |
| No hay existencias de un insumo al cobrar | El inventario no alcanza para la receta | Quita o cambia el producto, o pide al gerente que registre la entrada en **Inventario** (§13.3). |
| «El saldo de … no puede quedar negativo.» u otro rechazo al registrar un movimiento | La salida es mayor a lo que hay, la unidad no es compatible o falta el motivo del ajuste | Revisa la cantidad y la unidad; en un ajuste escribe el motivo. |
| «Ya se está preparando» | La estación ya inició ese producto | Ya no se puede editar; si la orden se cancela, se registra como merma. |
| El SMS o el correo no llegan | El canal no está configurado o el dato es incorrecto | Usa otro canal o un código de recuperación, y revisa tus datos en §5.3. |
| La pantalla KDS dice «Sin conexión» | Se perdió la red | Revisa la conexión; la pantalla se recupera sola al volver. |
