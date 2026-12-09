<?php

namespace App\Catalogos;

use App\Models\Tabla;
use App\Support\Sistema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Tablas de códigos: colonias, usos del inmueble, tipo de calle (TABLAS). */
class Tablas extends Catalogo
{
    public string $titulo = 'Tablas (colonias, usos y calles)';
    public string $singular = 'código';
    public string|array $permiso = 'maestros.tributos';
    public string $modelo = Tabla::class;
    public array $buscar = ['codigo', 'descripcion'];
    public array $ordenInicial = ['codigo', 'asc'];

    public function campos(): array
    {
        return [
            ['name' => 'codigo', 'label' => 'Código', 'required' => true, 'col' => 4, 'mayus' => true],
            ['name' => 'descripcion', 'label' => 'Descripción', 'required' => true, 'col' => 8, 'mayus' => true],
        ];
    }

    public function reglas(?int $id): array
    {
        return ['codigo' => ['max:2', Rule::unique('tablas', 'codigo')->where('sistema', Sistema::actual())->ignore($id)]];
    }

    protected function antesDeGuardar(array $a, ?Model $r): array
    {
        return $a + ['sistema' => Sistema::actual()];
    }

    public function puedeBorrar(Model $r): bool
    {
        return true;
    }

    public function consulta(array $filtros = []): Builder
    {
        return Tabla::delSistema();
    }

    public function columnas(): array
    {
        return [
            ['titulo' => 'Código', 'valor' => fn ($r) => $r->codigo, 'orden' => 'codigo'],
            ['titulo' => 'Descripción', 'valor' => fn ($r) => $r->descripcion, 'orden' => 'descripcion'],
        ];
    }
}
