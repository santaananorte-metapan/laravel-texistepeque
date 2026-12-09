<?php

namespace App\Catalogos;

use App\Models\TarifaVariable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Maestro de tarifas variables de empresas por activo (FACTP171 / TARIFA). */
class TarifasVariables extends Catalogo
{
    public string $titulo = 'Tarifas variables (empresas)';
    public string $singular = 'tramo';
    public string|array $permiso = 'maestros.tributos';
    public string $modelo = TarifaVariable::class;
    public array $buscar = ['codigo', 'descripcion'];
    public array $ordenInicial = ['codigo', 'asc'];
    public string $tamanoModal = 'modal-lg';
    public ?string $descripcion = 'Impuesto mensual = cuota fija + (activo − rango inicial) / 1000 × por millar.';

    public function campos(): array
    {
        return [
            ['name' => 'codigo', 'label' => 'Código', 'required' => true, 'col' => 2],
            ['name' => 'descripcion', 'label' => 'Descripción', 'col' => 10, 'mayus' => true],
            ['name' => 'rango_inicial', 'label' => 'Rango inicial', 'type' => 'money', 'required' => true, 'col' => 3],
            ['name' => 'rango_final', 'label' => 'Rango final', 'type' => 'money', 'required' => true, 'col' => 3],
            ['name' => 'cuota_fija', 'label' => 'Cuota fija', 'type' => 'money', 'required' => true, 'col' => 3],
            ['name' => 'por_millar', 'label' => 'Por millar excedente', 'type' => 'number', 'required' => true, 'col' => 3],
        ];
    }

    public function puedeBorrar(Model $r): bool
    {
        return true;
    }

    public function consulta(array $filtros = []): Builder
    {
        return TarifaVariable::query();
    }

    public function columnas(): array
    {
        return [
            ['titulo' => 'Código', 'valor' => fn ($r) => $r->codigo, 'orden' => 'codigo'],
            ['titulo' => 'Descripción', 'valor' => fn ($r) => $r->descripcion],
            ['titulo' => 'Desde', 'valor' => fn ($r) => number_format($r->rango_inicial, 2), 'clase' => 'text-right', 'orden' => 'rango_inicial'],
            ['titulo' => 'Hasta', 'valor' => fn ($r) => number_format($r->rango_final, 2), 'clase' => 'text-right'],
            ['titulo' => 'Cuota fija', 'valor' => fn ($r) => number_format($r->cuota_fija, 2), 'clase' => 'text-right'],
            ['titulo' => 'Por millar', 'valor' => fn ($r) => number_format($r->por_millar, 2), 'clase' => 'text-right'],
        ];
    }
}
