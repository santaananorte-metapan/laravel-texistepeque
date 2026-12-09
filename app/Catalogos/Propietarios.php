<?php

namespace App\Catalogos;

use App\Models\CodigoEmpresa;
use App\Support\Sistema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Registro de empresas: propietarios (EMPRESAS.EXE → Maestros → Propietarios). Son los contribuyentes de Empresas. */
class Propietarios extends Contribuyentes
{
    public const SISTEMA = Sistema::EMPRESAS;

    public string $titulo = 'Propietarios';
    public string $singular = 'propietario';
    public string|array $permiso = 'registro.empresas';

    public function campos(): array
    {
        return [
            ['name' => 'codigo', 'label' => 'Cta. Cte.', 'col' => 3, 'mayus' => true, 'placeholder' => 'Automático', 'help' => 'Debe comenzar con la inicial del apellido. Vacío: se asigna sola.'],
            ['name' => 'nombre', 'label' => 'Propietario (APELLIDOS, NOMBRES)', 'required' => true, 'col' => 9, 'mayus' => true],
            ['name' => 'tipo_comerciante', 'label' => 'Tipo de comerciante', 'type' => 'select', 'col' => 4, 'options' => fn () => CodigoEmpresa::opciones('comerciante'), 'validarOpciones' => false, 'placeholder' => '—'],
            ['name' => 'matricula_comerciante', 'label' => 'Matrícula de comerciante', 'col' => 4],
            ['name' => 'nit', 'label' => 'N.I.T.', 'col' => 4],
            ['name' => 'dui', 'label' => 'DUI', 'col' => 4],
            ['name' => 'telefono', 'label' => 'Teléfono', 'col' => 4],
            ['name' => 'activo', 'label' => 'Activo', 'type' => 'toggle', 'default' => true, 'solo' => 'editar', 'col' => 4],
            ['name' => 'direccion', 'label' => 'Dirección', 'col' => 12, 'mayus' => true],
        ];
    }

    protected function antesDeGuardar(array $a, ?Model $r): array
    {
        if (! empty($a['codigo']) && mb_substr($a['codigo'], 0, 1) !== mb_substr((string) $a['nombre'], 0, 1)) {
            throw new \RuntimeException('El código debe comenzar con la inicial del apellido ('.mb_substr((string) $a['nombre'], 0, 1).').');
        }

        return parent::antesDeGuardar($a, $r);
    }

    public function consulta(array $filtros = []): Builder
    {
        return parent::consulta($filtros);
    }

    public function filtros(): array
    {
        return [];
    }

    public function respuestaGuardar(Model $r, bool $nuevo): array
    {
        return [];
    }

    public function columnas(): array
    {
        return [
            ['titulo' => 'Cta. Cte.', 'valor' => fn ($r) => $r->codigo, 'orden' => 'codigo'],
            ['titulo' => 'Propietario', 'html' => fn ($r) => e($r->nombre).($r->activo ? '' : ' '.self::badge('Inactivo', 'danger')), 'orden' => 'nombre'],
            ['titulo' => 'Tipo de comerciante', 'valor' => fn ($r) => CodigoEmpresa::descripcion($r->tipo_comerciante)],
            ['titulo' => 'N.I.T.', 'valor' => fn ($r) => $r->nit],
            ['titulo' => 'Dirección', 'valor' => fn ($r) => $r->direccion],
            ['titulo' => 'Empresas', 'valor' => fn ($r) => $r->inmuebles_count, 'clase' => 'text-center'],
        ];
    }

    public function acciones(): array
    {
        return [['clave' => 'empresas', 'titulo' => 'Empresas del propietario', 'icono' => 'fas fa-store', 'clase' => 'btn-info', 'url' => fn ($r) => route('admin.catalogo', ['slug' => 'empresas', 'propietario' => $r->id])]];
    }
}
