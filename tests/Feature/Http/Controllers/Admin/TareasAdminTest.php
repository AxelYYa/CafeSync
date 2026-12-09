<?php

use App\Enums\EstadoTarea;
use App\Models\AsignacionTarea;
use App\Models\PlantillaTarea;
use App\Models\Turno;
use App\Models\Usuario;

/*
| Sprint 5B (B-39 y B-30): plantillas de tareas, asignación con repetición diaria y revisión del gerente.
*/

beforeEach(function () {
    $this->gerente = Usuario::factory()->gerente()->create();
    $this->empleado = Usuario::factory()->empleado()->create(['nombre' => 'Brenda Barista']);
    $this->plantilla = PlantillaTarea::factory()->create(['titulo' => 'Limpiar máquina de espresso', 'id_usuario_creador' => $this->gerente->id_usuario]);
});

it('creates and edits task templates', function () {
    $this->actingAs($this->gerente)->post(route('admin.plantillas.store'), ['titulo' => ' Reabastecer hielo ', 'descripcion' => 'Llenar la hielera', 'activa' => '1'])
        ->assertRedirect(route('admin.plantillas.index'));

    $hielo = PlantillaTarea::where('titulo', 'Reabastecer hielo')->sole();
    expect($hielo->id_usuario_creador)->toBe($this->gerente->id_usuario)->and($hielo->activa)->toBeTrue();

    $this->actingAs($this->gerente)->put(route('admin.plantillas.update', $hielo), ['titulo' => 'Reabastecer hielo', 'activa' => '0'])
        ->assertRedirect(route('admin.plantillas.index'));
    expect($hielo->fresh()->activa)->toBeFalse();

    $this->actingAs($this->gerente)->post(route('admin.plantillas.store'), ['titulo' => 'Limpiar máquina de espresso'])->assertSessionHasErrors('titulo');
    $this->actingAs($this->gerente)->get(route('admin.plantillas.index'))->assertOk()->assertSeeInOrder(['Limpiar máquina de espresso', 'Reabastecer hielo', 'Inactiva']);
});

it('assigns a task to an employee and it shows up in their checklist', function () {
    $this->actingAs($this->gerente)->get(route('admin.asignaciones.create'))
        ->assertOk()->assertSee('Limpiar máquina de espresso')->assertSee('Brenda Barista')->assertSee('Repetir durante (días)');
    $this->actingAs($this->gerente)->get(route('admin.plantillas.create'))->assertOk();

    $this->actingAs($this->gerente)->post(route('admin.asignaciones.store'), [
        'id_plantilla' => $this->plantilla->id_plantilla, 'id_usuario_asignado' => $this->empleado->id_usuario, 'repetir_dias' => 1,
    ])->assertRedirect(route('admin.asignaciones.index'))->assertSessionHas('estado', 'Tarea «Limpiar máquina de espresso» asignada.');

    $asignacion = AsignacionTarea::sole();
    expect($asignacion)
        ->id_usuario_asigno->toBe($this->gerente->id_usuario)
        ->estado->toBe(EstadoTarea::Pendiente);

    $this->actingAs($this->empleado)->get(route('tareas.index'))->assertOk()->assertSee('Limpiar máquina de espresso');
});

it('repeats an assignment once per day with the same deadline time', function () {
    $turno = Turno::factory()->create(['nombre' => 'Matutino']);

    $this->actingAs($this->gerente)->post(route('admin.asignaciones.store'), [
        'id_plantilla' => $this->plantilla->id_plantilla, 'id_turno' => $turno->id_turno, 'fecha_limite' => '2026-12-10 09:00', 'repetir_dias' => 3,
    ])->assertSessionHas('estado', 'Tarea «Limpiar máquina de espresso» asignada para 3 días.');

    expect(AsignacionTarea::orderBy('fecha_limite')->get()->map(fn ($tarea) => $tarea->fecha_limite->format('Y-m-d H:i'))->all())
        ->toBe(['2026-12-10 09:00', '2026-12-11 09:00', '2026-12-12 09:00']);
});

it('rejects an assignment without recipient, a repetition without deadline and an inactive template', function () {
    $this->actingAs($this->gerente)->post(route('admin.asignaciones.store'), ['id_plantilla' => $this->plantilla->id_plantilla, 'repetir_dias' => 1])
        ->assertSessionHasErrors('asignacion');
    $this->actingAs($this->gerente)->post(route('admin.asignaciones.store'), ['id_plantilla' => $this->plantilla->id_plantilla, 'id_usuario_asignado' => $this->empleado->id_usuario, 'repetir_dias' => 2])
        ->assertSessionHasErrors('fecha_limite');

    $this->plantilla->update(['activa' => false]);
    $this->actingAs($this->gerente)->post(route('admin.asignaciones.store'), ['id_plantilla' => $this->plantilla->id_plantilla, 'id_usuario_asignado' => $this->empleado->id_usuario, 'repetir_dias' => 1])
        ->assertSessionHasErrors('asignacion');

    expect(AsignacionTarea::count())->toBe(0);
});

it('shows who completed each task and lets the manager reopen it', function () {
    $asignacion = AsignacionTarea::factory()->create(['id_plantilla' => $this->plantilla->id_plantilla, 'id_usuario_asignado' => $this->empleado->id_usuario, 'id_usuario_asigno' => $this->gerente->id_usuario]);
    $this->actingAs($this->empleado)->post(route('tareas.completar', $asignacion));

    $this->actingAs($this->gerente)->get(route('admin.asignaciones.index', ['estado' => 'completada']))
        ->assertOk()->assertSee('Brenda Barista')->assertSee('Reabrir');

    $this->actingAs($this->gerente)->post(route('admin.asignaciones.reabrir', $asignacion))->assertRedirect();
    expect($asignacion->fresh())->estado->toBe(EstadoTarea::Pendiente)->completada_en->toBeNull();
});

it('keeps task administration for the manager only', function () {
    $this->actingAs($this->empleado)->get(route('admin.plantillas.index'))->assertForbidden();
    $this->actingAs($this->empleado)->get(route('admin.asignaciones.create'))->assertForbidden();
    $this->actingAs($this->empleado)->post(route('admin.asignaciones.store'), ['id_plantilla' => $this->plantilla->id_plantilla, 'id_usuario_asignado' => $this->empleado->id_usuario, 'repetir_dias' => 1])
        ->assertForbidden();
});
