<?php

namespace App\Catalogos;

use App\Models\CodigoEmpresa;
use App\Support\Sistema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

/** Registro de empresas: códigos (actividades económicas, tipos de comerciante y zonas). */
class CodigosEmpresa extends Catalogo
{
    public const SISTEMA = Sistema::EMPRESAS;

    public string $titulo = 'Códigos del registro';
    public string $singular = 'código';
    public string|array $permiso = 'registro.empresas';
    public string $modelo = CodigoEmpresa::class;
    public array $buscar = ['codigo', 'descripcion', 'reducida'];
    public array $ordenInicial = ['codigo', 'asc'];
    public ?string $descripcion = '110-159: actividad económica (terminados en 0 = general). 210-249: tipo de comerciante. 001-099: zona (colonia o caserío).';

    public const TIPOS = ['actividad' => 'Actividad económica', 'comerciante' => 'Tipo de comerciante', 'zona' => 'Zona'];

    public function campos(): array
    {
        return [
            ['name' => 'area', 'label' => 'Área', 'type' => 'select', 'required' => true, 'col' => 3, 'options' => CodigoEmpresa::AREAS, 'default' => 'U'],
            ['name' => 'codigo', 'label' => 'Código', 'required' => true, 'col' => 3],
            ['name' => 'reducida', 'label' => 'Descripción reducida', 'col' => 6, 'mayus' => true],
            ['name' => 'descripcion', 'label' => 'Descripción', 'required' => true, 'col' => 12, 'mayus' => true],
        ];
    }

    public function reglas(?int $id): array
    {
        return ['codigo' => ['regex:/^\d{3}$/', Rule::unique('codigos_empresa', 'codigo')->where('area', request('area'))->ignore($id)]];
    }

    public function consulta(array $filtros = []): Builder
    {
        $q = CodigoEmpresa::query()->when($filtros['area'] ?? null, fn ($q, $v) => $q->where('area', $v));

        return match ($filtros['tipo'] ?? null) {
            'actividad' => $q->whereBetween('codigo', ['100', '199']),
            'comerciante' => $q->whereBetween('codigo', ['200', '299']),
            'zona' => $q->where('codigo', '<', '100'),
            default => $q,
        };
    }

    public function filtros(): array
    {
        return [
            ['name' => 'tipo', 'label' => 'Tipo', 'type' => 'select', 'placeholder' => 'Todos', 'col' => 3, 'options' => self::TIPOS],
            ['name' => 'area', 'label' => 'Área', 'type' => 'select', 'placeholder' => 'Urbano y rural', 'col' => 2, 'options' => CodigoEmpresa::AREAS],
        ];
    }

    public function columnas(): array
    {
        return [
            ['titulo' => 'Código', 'valor' => fn ($r) => $r->codigo, 'orden' => 'codigo'],
            ['titulo' => 'Descripción', 'valor' => fn ($r) => $r->descripcion, 'orden' => 'descripcion'],
            ['titulo' => 'Reducida', 'valor' => fn ($r) => $r->reducida],
            ['titulo' => 'Tipo', 'valor' => fn ($r) => self::TIPOS[CodigoEmpresa::tipo($r->codigo)]],
            ['titulo' => 'Área', 'valor' => fn ($r) => CodigoEmpresa::AREAS[$r->area] ?? ''],
        ];
    }
}
