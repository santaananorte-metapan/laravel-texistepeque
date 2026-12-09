<?php

namespace App\Catalogos;

use App\Models\Contribuyente;
use App\Models\Inmueble;
use App\Models\Tabla;
use App\Support\Sistema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Maestro de inmuebles / empresas (FACTP160, FACTP170 / PROPIE). */
class Inmuebles extends Catalogo
{
    public string $singular = 'inmueble';
    public string|array $permiso = 'maestros.inmuebles';
    public string $modelo = Inmueble::class;
    public array $buscar = ['zona', 'sector', 'manzana', 'lote', 'direccion', 'nombre', 'nis', 'contribuyente.nombre', 'contribuyente.codigo'];
    public array $ordenInicial = ['id', 'asc'];
    public string $tamanoModal = 'modal-xl';

    public function __construct()
    {
        $this->titulo = Sistema::esEmpresas() ? 'Empresas' : 'Inmuebles';
        $this->singular = mb_strtolower(Sistema::objeto());
        $this->femenino = Sistema::esEmpresas();
    }

    public function parametros(): array
    {
        return ['contribuyente'];
    }

    public function campos(): array
    {
        $emp = Sistema::esEmpresas();
        $contrib = isset($this->params['contribuyente'])
            ? ['name' => 'contribuyente_id', 'type' => 'hidden', 'default' => fn ($p) => $p['contribuyente']]
            : self::campoContribuyente('contribuyente_id', 'Contribuyente (Cta. Cte.)', true, 12);

        $c = [
            $contrib,
            ['name' => 'zona', 'label' => 'Zona', 'col' => 2, 'required' => true],
            ['name' => 'sector', 'label' => 'Sector', 'col' => 2],
            ['name' => 'manzana', 'label' => 'Manzana', 'col' => 2],
            ['name' => 'lote', 'label' => 'Lote', 'col' => 2, 'mayus' => true],
            ['name' => 'urbano_rural', 'label' => 'Urbano / rural', 'type' => 'select', 'col' => 2, 'options' => ['U' => 'Urbano', 'R' => 'Rural'], 'default' => 'U'],
            ['name' => 'activo', 'label' => 'Activo', 'type' => 'toggle', 'default' => true, 'col' => 2],
        ];
        if ($emp) {
            array_push($c,
                ['name' => 'nombre', 'label' => 'Nombre de la empresa', 'col' => 6, 'mayus' => true, 'required' => true],
                ['name' => 'direccion', 'label' => 'Dirección', 'col' => 6, 'mayus' => true],
                ['name' => 'valor', 'label' => 'Activo', 'type' => 'money', 'col' => 3],
                ['name' => 'deduccion', 'label' => 'Deducciones', 'type' => 'money', 'col' => 3],
                ['name' => 'valor_imponible', 'label' => 'Activo imponible', 'type' => 'money', 'col' => 3],
                ['name' => 'descripcion', 'label' => 'Descripción', 'col' => 12, 'mayus' => true],
            );
        } else {
            array_push($c,
                ['name' => 'direccion', 'label' => 'Dirección', 'col' => 8, 'mayus' => true],
                ['name' => 'caracteristica', 'label' => 'Característica', 'type' => 'select', 'col' => 4, 'options' => fn () => Tabla::opciones(), 'validarOpciones' => false],
                ['name' => 'area', 'label' => 'Área (m²)', 'type' => 'number', 'col' => 2],
                ['name' => 'frente_1', 'label' => 'Frente 1', 'type' => 'number', 'col' => 2],
                ['name' => 'frente_2', 'label' => 'Frente 2', 'type' => 'number', 'col' => 2],
                ['name' => 'frente_3', 'label' => 'Frente 3', 'type' => 'number', 'col' => 2],
                ['name' => 'frente_4', 'label' => 'Frente 4', 'type' => 'number', 'col' => 2],
                ['name' => 'fondo', 'label' => 'Fondo', 'type' => 'number', 'col' => 2],
                ['name' => 'area_construida', 'label' => 'Área construida', 'type' => 'number', 'col' => 2],
                ['name' => 'uso_1', 'label' => 'Uso 1', 'col' => 1], ['name' => 'numero_1', 'label' => 'Núm.', 'type' => 'number', 'col' => 1],
                ['name' => 'uso_2', 'label' => 'Uso 2', 'col' => 1], ['name' => 'numero_2', 'label' => 'Núm.', 'type' => 'number', 'col' => 1],
                ['name' => 'uso_3', 'label' => 'Uso 3', 'col' => 1], ['name' => 'numero_3', 'label' => 'Núm.', 'type' => 'number', 'col' => 1],
                ['name' => 'descripcion', 'label' => 'Descripción', 'col' => 12, 'mayus' => true],
                ['name' => 'nis', 'label' => 'NIS (energía)', 'col' => 3],
                ['name' => 'cobro_energia', 'label' => 'Cobro en recibo de luz', 'type' => 'select', 'col' => 3, 'options' => ['S' => 'Sí', 'N' => 'No'], 'placeholder' => '—'],
                ['name' => 'letra_cuenta', 'label' => 'ID cuenta', 'col' => 2, 'mayus' => true],
            );
        }

        return $c;
    }

    protected function antesDeGuardar(array $a, ?Model $r): array
    {
        $a['sistema'] = Sistema::actual();
        foreach (['zona', 'sector', 'manzana', 'lote'] as $k) {
            $a[$k] = (string) ($a[$k] ?? '');
        }
        if (! Contribuyente::delSistema()->whereKey($a['contribuyente_id'] ?? 0)->exists()) {
            throw new \RuntimeException('El contribuyente no pertenece a '.Sistema::nombre().'.');
        }
        if (! $r) {
            $a['mes_alta'] = now()->format('m');
            $a['anio_alta'] = now()->format('Y');
        }

        return $a;
    }

    public function consulta(array $filtros = []): Builder
    {
        return Inmueble::delSistema()->with('contribuyente:id,codigo,nombre')->withCount('cobros')
            ->when($this->params['contribuyente'] ?? null, fn ($q, $v) => $q->where('contribuyente_id', $v));
    }

    public function respuestaGuardar(Model $r, bool $nuevo): array
    {
        return $nuevo ? ['ir' => route('admin.ficha.inmueble', $r)] : [];
    }

    public function columnas(): array
    {
        $col = [
            ['titulo' => 'Clave', 'html' => fn ($r) => '<a href="'.route('admin.ficha.inmueble', $r).'">'.e($r->clave).'</a>', 'orden' => 'zona'],
        ];
        if (! isset($this->params['contribuyente'])) {
            $col[] = ['titulo' => 'Contribuyente', 'html' => fn ($r) => e($r->contribuyente?->codigo).' '.e($r->contribuyente?->nombre)];
        }
        if (Sistema::esEmpresas()) {
            $col[] = ['titulo' => 'Empresa', 'valor' => fn ($r) => $r->nombre, 'orden' => 'nombre'];
        }

        return array_merge($col, [
            ['titulo' => 'Dirección', 'valor' => fn ($r) => $r->direccion],
            ['titulo' => 'Tributos', 'valor' => fn ($r) => $r->cobros_count, 'clase' => 'text-center'],
            ['titulo' => 'Estado', 'html' => fn ($r) => $r->activo ? self::badge('Activo', 'success') : self::badge('Inactivo', 'danger')],
        ]);
    }

    public function acciones(): array
    {
        return [['clave' => 'ficha', 'titulo' => 'Ficha', 'icono' => 'fas fa-id-card', 'clase' => 'btn-info', 'url' => fn ($r) => route('admin.ficha.inmueble', $r)]];
    }
}
