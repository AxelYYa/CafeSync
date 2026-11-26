<?php

use App\Enums\CompatibilidadLeche;
use App\Enums\TamanoBebida;
use App\Enums\TipoGrupoModificador;
use App\Enums\TipoProducto;

it('defines exactly the three commercial drink sizes with their capacity', function () {
    expect(array_map(fn (TamanoBebida $tamano) => [$tamano->etiqueta(), $tamano->capacidadMl()], TamanoBebida::cases()))
        ->toBe([['Chico', 340], ['Mediano', 454], ['Grande', 568]]);
});

it('offers the «no milk» choice only when milk is optional', function (CompatibilidadLeche $compatibilidad, bool $esperado) {
    expect($compatibilidad->permiteSinLeche())->toBe($esperado);
})->with([
    'requerida' => [CompatibilidadLeche::Requerida, false],
    'opcional' => [CompatibilidadLeche::Opcional, true],
    'no aplica' => [CompatibilidadLeche::NoAplica, false],
]);

it('does not allow customizing sealed or bottled products', function () {
    expect(TipoProducto::Envasado->personalizable())->toBeFalse()
        ->and(TipoProducto::Preparado->personalizable())->toBeTrue()
        ->and(TipoProducto::Caja->personalizable())->toBeTrue();
});

it('accepts quantities only in quantity and box groups', function () {
    expect(array_map(fn (TipoGrupoModificador $tipo) => $tipo->admiteCantidad(), TipoGrupoModificador::cases()))
        ->toBe([false, false, true, true]);
});
