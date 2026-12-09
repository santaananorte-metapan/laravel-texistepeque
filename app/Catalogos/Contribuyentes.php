<?php

namespace App\Catalogos;

use App\Models\Cargo;
use App\Models\Contribuyente;
use App\Models\Tabla;
use App\Support\Sistema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Maestro de contribuyentes (FACTP110 / CONTR). */
class Contribuyentes extends Catalogo
{
    public string $titulo = 'Contribuyentes';
    public string $singular = 'contribuyente';
    public string|array $permiso = 'maestros.contribuyentes';
    public string $modelo = Contribuyente::class;
    public array $buscar = ['codigo', 'nombre', 'dui', 'nit', 'direccion'];
    public array $ordenInicial = ['codigo', 'asc'];
    public string $tamanoModal = 'modal-lg';

    public function campos(): array
    {
        return [
            ['name' => 'codigo', 'label' => 'Cta. Cte.', 'col' => 3, 'mayus' => true, 'placeholder' => 'Automático', 'help' => 'Letra + 4 dígitos. Vacío: se asigna con la inicial del nombre.'],
            ['name' => 'nombre', 'label' => 'Nombre (APELLIDOS, NOMBRES)', 'required' => true, 'col' => 9, 'mayus' => true],
            ['name' => 'dui', 'label' => 'Cédula / DUI', 'col' => 4],
            ['name' => 'nit', 'label' => 'NIT', 'col' => 4],
            ['name' => 'telefono', 'label' => 'Teléfono', 'col' => 4],
            ['name' => 'direccion', 'label' => 'Dirección', 'col' => 8, 'mayus' => true],
            ['name' => 'colonia', 'label' => 'Colonia / zona', 'type' => 'select', 'col' => 4, 'options' => fn () => Tabla::opciones(), 'validarOpciones' => false],
            ['name' => 'activo', 'label' => 'Activo', 'type' => 'toggle', 'default' => true, 'solo' => 'editar', 'col' => 4],
        ];
    }

    public function reglas(?int $id): array
    {
        return ['codigo' => ['nullable', 'regex:/^[A-Za-zÑñ][0-9]{4}$/', Rule::unique('contribuyentes', 'codigo')->where('sistema', Sistema::actual())->ignore($id)]];
    }

    protected function antesDeGuardar(array $a, ?Model $r): array
    {
        if (! $r) {
            $a['sistema'] = Sistema::actual();
            $a['fecha_ingreso'] = today();
            $a['codigo'] = $a['codigo'] ?: Contribuyente::siguienteCodigo($a['sistema'], $a['nombre']);
        } elseif (empty($a['codigo'])) {
            unset($a['codigo']);
        }

        return $a;
    }

    public function consulta(array $filtros = []): Builder
    {
        return Contribuyente::delSistema()->select('contribuyentes.*')
            ->addSelect(['deuda' => Cargo::selectRaw('sum(monto_actual + monto_mora)')->whereColumn('contribuyente_id', 'contribuyentes.id')->where('estado', 'pendiente')])
            ->withCount('inmuebles')
            ->when(($filtros['estado'] ?? '') === 'morosos', fn ($q) => $q->whereHas('cargos', fn ($c) => $c->where('estado', 'pendiente')))
            ->when(($filtros['estado'] ?? '') === 'inactivos', fn ($q) => $q->where('activo', false));
    }

    public function filtros(): array
    {
        return [['name' => 'estado', 'label' => 'Mostrar', 'type' => 'select', 'placeholder' => 'Todos', 'col' => 3, 'options' => ['morosos' => 'Con saldo pendiente', 'inactivos' => 'Inactivos']]];
    }

    public function respuestaGuardar(Model $r, bool $nuevo): array
    {
        return $nuevo ? ['ir' => route('admin.ficha.contribuyente', $r)] : [];
    }

    public function columnas(): array
    {
        return [
            ['titulo' => 'Cta. Cte.', 'valor' => fn ($r) => $r->codigo, 'orden' => 'codigo'],
            ['titulo' => 'Nombre', 'html' => fn ($r) => '<a href="'.route('admin.ficha.contribuyente', $r).'">'.e($r->nombre).'</a>'.($r->activo ? '' : ' '.self::badge('Inactivo', 'danger')), 'orden' => 'nombre'],
            ['titulo' => 'Dirección', 'valor' => fn ($r) => $r->direccion],
            ['titulo' => Sistema::esEmpresas() ? 'Empresas' : 'Inmuebles', 'valor' => fn ($r) => $r->inmuebles_count, 'clase' => 'text-center'],
            ['titulo' => 'Saldo pendiente', 'valor' => fn ($r) => $r->deuda ? self::dinero($r->deuda) : '', 'orden' => 'deuda', 'clase' => 'text-right'],
            ['titulo' => 'Último pago', 'valor' => fn ($r) => self::fecha($r->fecha_ultimo_pago), 'orden' => 'fecha_ultimo_pago'],
        ];
    }

    public function acciones(): array
    {
        return [
            ['clave' => 'ficha', 'titulo' => 'Ficha', 'icono' => 'fas fa-id-card', 'clase' => 'btn-info', 'url' => fn ($r) => route('admin.ficha.contribuyente', $r)],
            ['clave' => 'cuenta', 'titulo' => 'Estado de cuenta', 'icono' => 'fas fa-file-invoice-dollar', 'clase' => 'btn-primary', 'url' => fn ($r) => route('admin.cuenta.index', ['contribuyente' => $r->id])],
        ];
    }
}
