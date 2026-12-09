<?php

use App\Http\Controllers\Admin\AsignacionTareaController;
use App\Http\Controllers\Admin\AsistenciaReporteController;
use App\Http\Controllers\Admin\EstacionController;
use App\Http\Controllers\Admin\IngredienteController;
use App\Http\Controllers\Admin\ModificadorController;
use App\Http\Controllers\Admin\MonitoreoController;
use App\Http\Controllers\Admin\MovimientoInventarioController;
use App\Http\Controllers\Admin\PlantillaTareaController;
use App\Http\Controllers\Admin\ProductoController;
use App\Http\Controllers\Admin\RecetaAdminController;
use App\Http\Controllers\Admin\ReporteOperacionController;
use App\Http\Controllers\Admin\ReporteVentasController;
use App\Http\Controllers\Admin\TokenApiController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\AsistenciaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RecuperacionPasswordController;
use App\Http\Controllers\AyudaController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\Cuenta\MfaController;
use App\Http\Controllers\Cuenta\SeguridadController;
use App\Http\Controllers\Cuenta\SesionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KdsController;
use App\Http\Controllers\OrdenController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PosOrdenController;
use App\Http\Controllers\TareaController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/panel');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:30,1')->name('login.store');

    Route::get('/mfa/desafio', [LoginController::class, 'desafioMfa'])->name('mfa.desafio');
    Route::post('/mfa/desafio', [LoginController::class, 'verificarMfa'])->middleware('throttle:30,1')->name('mfa.verificar');
    Route::post('/mfa/desafio/reenviar', [LoginController::class, 'reenviarMfa'])->middleware('throttle:3,1')->name('mfa.reenviar');

    Route::get('/recuperar', [RecuperacionPasswordController::class, 'create'])->name('recuperacion.solicitar');
    Route::post('/recuperar', [RecuperacionPasswordController::class, 'store'])->name('recuperacion.enviar');
    Route::get('/recuperar/verificar', [RecuperacionPasswordController::class, 'formularioVerificacion'])->name('recuperacion.verificar');
    Route::post('/recuperar/verificar', [RecuperacionPasswordController::class, 'verificar'])->name('recuperacion.comprobar');
    Route::get('/recuperar/nueva-contrasena', [RecuperacionPasswordController::class, 'formularioNuevaContrasena'])->name('recuperacion.nueva');
    Route::post('/recuperar/nueva-contrasena', [RecuperacionPasswordController::class, 'restablecer'])->name('recuperacion.restablecer');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/panel', DashboardController::class)->name('dashboard');

    Route::prefix('cuenta')->group(function () {
        Route::get('/seguridad', [SeguridadController::class, 'index'])->name('cuenta.seguridad');
        Route::put('/password', [SeguridadController::class, 'actualizarPassword'])->name('cuenta.password');
        Route::put('/recuperacion', [SeguridadController::class, 'actualizarRecuperacion'])->name('cuenta.recuperacion');
        Route::put('/pin', [SeguridadController::class, 'actualizarPin'])->name('cuenta.pin');

        Route::post('/mfa', [MfaController::class, 'iniciar'])->middleware('throttle:5,1')->name('mfa.iniciar');
        Route::post('/mfa/confirmar', [MfaController::class, 'confirmar'])->name('mfa.confirmar');
        Route::delete('/mfa/activacion', [MfaController::class, 'cancelar'])->name('mfa.cancelar');
        Route::post('/mfa/codigos', [MfaController::class, 'regenerarCodigos'])->name('mfa.codigos');
        Route::delete('/mfa', [MfaController::class, 'desactivar'])->name('mfa.desactivar');

        Route::delete('/sesiones', [SesionController::class, 'destroyOtras'])->name('sesiones.destroy-otras');
        Route::delete('/sesiones/{sesion}', [SesionController::class, 'destroy'])->name('sesiones.destroy');
    });

    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos/ordenes', [PosController::class, 'store'])->name('pos.ordenes.store');
    Route::get('/pos/productos/{producto}/personalizar', [PosController::class, 'personalizar'])->name('pos.personalizar');
    Route::post('/pos/calcular', [PosController::class, 'calcular'])->name('pos.calcular');
    Route::post('/pos/orden', [PosOrdenController::class, 'abrir'])->name('pos.orden.abrir');
    Route::patch('/pos/orden/{orden}', [PosOrdenController::class, 'actualizar'])->name('pos.orden.actualizar');
    Route::delete('/pos/orden/{orden}', [PosOrdenController::class, 'cancelar'])->name('pos.orden.cancelar');
    Route::post('/pos/orden/{orden}/renglones', [PosOrdenController::class, 'agregar'])->name('pos.orden.renglones.store');
    Route::put('/pos/orden/{orden}/renglones/{detalle}', [PosOrdenController::class, 'actualizarRenglon'])->name('pos.orden.renglones.update');
    Route::delete('/pos/orden/{orden}/renglones/{detalle}', [PosOrdenController::class, 'quitarRenglon'])->name('pos.orden.renglones.destroy');
    Route::post('/pos/orden/{orden}/cobro', [PosOrdenController::class, 'cobrar'])->name('pos.orden.cobrar');
    Route::get('/pos/ordenes/{orden}/ticket', [TicketController::class, 'show'])->name('ordenes.ticket');

    Route::get('/caja', [CajaController::class, 'index'])->name('caja.index');
    Route::post('/caja/apertura', [CajaController::class, 'abrir'])->name('caja.abrir');
    Route::post('/caja/movimientos', [CajaController::class, 'movimiento'])->name('caja.movimiento');
    Route::post('/caja/cierre', [CajaController::class, 'cerrar'])->name('caja.cerrar');
    Route::get('/caja/cortes/{sesion}', [CajaController::class, 'corte'])->name('caja.corte');
    Route::get('/pos/ordenes', [OrdenController::class, 'index'])->name('ordenes.index');
    Route::get('/pos/ordenes/{orden}', [OrdenController::class, 'show'])->name('ordenes.show');
    Route::post('/pos/ordenes/{orden}/entregar', [OrdenController::class, 'entregar'])->name('ordenes.entregar');
    Route::post('/pos/ordenes/{orden}/cerrar', [OrdenController::class, 'cerrar'])->name('ordenes.cerrar');
    Route::post('/pos/ordenes/{orden}/cancelar', [OrdenController::class, 'cancelar'])->name('ordenes.cancelar');
    Route::post('/pos/ordenes/{orden}/revertir', [OrdenController::class, 'revertir'])->middleware('rol:gerente')->name('ordenes.revertir');

    Route::get('/kds', [KdsController::class, 'index'])->name('kds.index');
    Route::get('/kds/{estacion}', [KdsController::class, 'show'])->name('kds.show');
    Route::get('/kds/{estacion}/datos', [KdsController::class, 'datos'])->name('kds.datos');
    Route::patch('/kds/detalles/{detalle}/estado', [KdsController::class, 'avanzar'])->name('kds.estado');

    Route::get('/ayuda/productos/{producto}', [AyudaController::class, 'show'])->name('ayuda.show');

    Route::get('/reloj', [AsistenciaController::class, 'index'])->name('asistencia.index');
    Route::post('/reloj', [AsistenciaController::class, 'store'])->name('asistencia.store');

    Route::get('/tareas', [TareaController::class, 'index'])->name('tareas.index');
    Route::post('/tareas/{asignacion}/completar', [TareaController::class, 'completar'])->name('tareas.completar');

    Route::middleware('rol:gerente')->prefix('admin')->name('admin.')->group(function () {
        // Sprint 2 — Acceso y POS: roles, reloj checador y tokens de pantallas.
        Route::resource('usuarios', UsuarioController::class)->except(['show', 'destroy']);
        Route::get('asistencias', [AsistenciaReporteController::class, 'index'])->name('asistencias.index');
        Route::get('tokens', [TokenApiController::class, 'index'])->name('tokens.index');
        Route::post('tokens', [TokenApiController::class, 'store'])->name('tokens.store');
        Route::delete('tokens/{token}', [TokenApiController::class, 'destroy'])->name('tokens.destroy');

        // Sprints 3 y 4 — KDS: zonas de preparación.
        Route::resource('estaciones', EstacionController::class)->except(['show', 'destroy'])->parameters(['estaciones' => 'estacion']);

        // Sprint 5A — Catálogo: productos, presentaciones, recetas por presentación y personalizaciones.
        Route::resource('productos', ProductoController::class)->except(['show', 'destroy']);
        Route::get('productos/{producto}/receta', [RecetaAdminController::class, 'edit'])->name('recetas.edit');
        Route::put('productos/{producto}/receta/{presentacion}', [RecetaAdminController::class, 'update'])->name('recetas.update');
        Route::get('personalizaciones', [ModificadorController::class, 'index'])->name('modificadores.index');
        Route::get('monitoreo', MonitoreoController::class)->name('monitoreo');
        Route::put('personalizaciones/{grupo}', [ModificadorController::class, 'update'])->name('modificadores.update');

        // Sprint 5B — Inventario: insumos, movimientos manuales y alertas de reabasto.
        Route::resource('ingredientes', IngredienteController::class)->except(['show', 'destroy']);
        Route::get('inventario', [MovimientoInventarioController::class, 'index'])->name('inventario.index');
        Route::post('inventario', [MovimientoInventarioController::class, 'store'])->name('inventario.store');

        // Sprint 5B — Tareas: plantillas, asignación con repetición diaria y revisión del gerente.
        Route::resource('plantillas-tareas', PlantillaTareaController::class)->except(['show', 'destroy'])->parameters(['plantillas-tareas' => 'plantilla'])->names('plantillas');
        Route::get('asignaciones', [AsignacionTareaController::class, 'index'])->name('asignaciones.index');
        Route::get('asignaciones/crear', [AsignacionTareaController::class, 'create'])->name('asignaciones.create');
        Route::post('asignaciones', [AsignacionTareaController::class, 'store'])->name('asignaciones.store');
        Route::post('asignaciones/{asignacion}/reabrir', [AsignacionTareaController::class, 'reabrir'])->name('asignaciones.reabrir');

        // Sprint 5B y Sprint 6 — Reportes: operación (inventario y tiempos de preparación) y ventas con exportación.
        Route::get('reportes/operacion', [ReporteOperacionController::class, 'index'])->name('reportes.operacion');
        Route::get('reportes/ventas', [ReporteVentasController::class, 'index'])->name('reportes.ventas');
        Route::get('reportes/ventas/exportar', [ReporteVentasController::class, 'exportar'])->name('reportes.ventas.exportar');
    });
});
