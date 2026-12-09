<?php

namespace App\Catalogos;

use App\Models\BaseImponible;
use App\Models\Inmueble;
use App\Models\Tributo;
use App\Services\ImpuestoService;
use App\Support\Sistema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Registro de empresas: base imponible por año e impuesto (EMPRESAS.EXE → Maestros → Base imponible). */
class BasesImponibles extends Catalogo
{
    public const SISTEMA = Sistema::EMPRESAS;

    public string $titulo = 'Base imponible';
    public string $singular = 'base imponible';
    public bool $femenino = true;
    public string|array $permiso = 'registro.empresas';
    public string $modelo = BaseImponible::class;
    public array $buscar = ['inmueble.sector', 'inmueble.nombre', 'tributo.codigo', 'tributo.nombre'];
    public array $ordenInicial = ['anio', 'desc'];
    public string $tamanoModal = 'modal-lg';
    public ?string $descripcion = 'Al cambiar una base del año, use "Transferir a facturación" para actualizar el impuesto mensual que se cobra.';

    public function parametros(): array
    {
        return ['inmueble'];
    }

    public static function empresas(): array
    {
        return Inmueble::where('sistema', Sistema::EMPRESAS)->orderBy('zona')->orderBy('sector')->get(['id', 'zona', 'sector', 'manzana', 'lote', 'nombre', 'sistema'])
            ->mapWithKeys(fn ($i) => [$i->id => $i->clave.' '.$i->nombre])->all();
    }

    public function campos(): array
    {
        $emp = isset($this->params['inmueble'])
            ? ['name' => 'inmueble_id', 'type' => 'hidden', 'default' => fn ($p) => $p['inmueble']]
            : ['name' => 'inmueble_id', 'label' => 'Empresa', 'type' => 'select', 'required' => true, 'col' => 12, 'options' => fn () => self::empresas(), 'validarOpciones' => false];

        return [
            $emp,
            ['name' => 'tributo_id', 'label' => 'Impuesto', 'type' => 'select', 'required' => true, 'col' => 9, 'options' => fn () => Tributo::opciones(Sistema::EMPRESAS, true), 'validarOpciones' => false],
            ['name' => 'anio', 'label' => 'Año', 'type' => 'number', 'required' => true, 'col' => 3, 'default' => (int) date('Y')],
            ['name' => 'base_total', 'label' => 'Base total (activo)', 'type' => 'money', 'col' => 4, 'default' => 0],
            ['name' => 'deducciones', 'label' => 'Deducciones', 'type' => 'money', 'col' => 4, 'default' => 0],
            ['name' => 'base', 'label' => 'Base imponible', 'type' => 'money', 'col' => 4, 'help' => 'Vacío: base total menos deducciones'],
        ];
    }

    public function reglas(?int $id): array
    {
        $inm = request('inmueble_id', $this->params['inmueble'] ?? 0);

        return [
            'anio' => ['integer', 'between:1990,2100'],
            'tributo_id' => [Rule::unique('bases_imponibles', 'tributo_id')->where('inmueble_id', $inm)->where('anio', request('anio'))->ignore($id)],
        ];
    }

    protected function antesDeGuardar(array $a, ?Model $r): array
    {
        $a['inmueble_id'] = (int) ($this->params['inmueble'] ?? $a['inmueble_id'] ?? $r?->inmueble_id);
        abort_unless(Inmueble::where('sistema', Sistema::EMPRESAS)->whereKey($a['inmueble_id'])->exists(), 404);
        $a['base_total'] = (float) ($a['base_total'] ?? 0);
        $a['deducciones'] = (float) ($a['deducciones'] ?? 0);
        if ($a['base'] === null || $a['base'] === '') {
            $a['base'] = max(0, $a['base_total'] - $a['deducciones']);
        }

        return $a;
    }

    public function puedeBorrar(Model $r): bool
    {
        return true;
    }

    public function consulta(array $filtros = []): Builder
    {
        return BaseImponible::with(['tributo', 'inmueble:id,zona,sector,manzana,lote,nombre,sistema'])
            ->whereHas('inmueble', fn ($q) => $q->where('sistema', Sistema::EMPRESAS))
            ->when($this->params['inmueble'] ?? null, fn ($q, $v) => $q->where('inmueble_id', $v))
            ->when($filtros['anio'] ?? null, fn ($q, $v) => $q->where('anio', $v));
    }

    public function filtros(): array
    {
        $anios = BaseImponible::query()->distinct()->orderByDesc('anio')->pluck('anio')->mapWithKeys(fn ($a) => [$a => $a])->all();

        return [['name' => 'anio', 'label' => 'Año', 'type' => 'select', 'placeholder' => 'Todos', 'col' => 2, 'options' => $anios]];
    }

    public function columnas(): array
    {
        $calc = app(ImpuestoService::class);
        $c = [];
        if (! isset($this->params['inmueble'])) {
            $c[] = ['titulo' => 'Empresa', 'html' => fn ($r) => '<a href="'.route('admin.ficha.inmueble', $r->inmueble_id).'">'.e($r->inmueble?->clave).'</a> '.e($r->inmueble?->nombre)];
        }

        return array_merge($c, [
            ['titulo' => 'Año', 'valor' => fn ($r) => $r->anio, 'orden' => 'anio'],
            ['titulo' => 'Impuesto', 'valor' => fn ($r) => $r->tributo?->codigo.' '.$r->tributo?->nombre_corto],
            ['titulo' => 'Base total', 'valor' => fn ($r) => number_format($r->base_total, 2), 'clase' => 'text-right'],
            ['titulo' => 'Deducciones', 'valor' => fn ($r) => number_format($r->deducciones, 2), 'clase' => 'text-right'],
            ['titulo' => 'Base imponible', 'valor' => fn ($r) => number_format($r->base, 2), 'clase' => 'text-right', 'orden' => 'base'],
            ['titulo' => 'Impuesto mensual', 'valor' => fn ($r) => $r->tributo ? self::dinero($calc->mensual($r->tributo, $r->base)) : '', 'clase' => 'text-right'],
        ]);
    }

    public function cabecera(): array
    {
        $anio = (int) date('Y');
        $calc = app(ImpuestoService::class);

        $acciones = [
            [
                'clave' => 'transferir', 'titulo' => 'Transferir a facturación', 'icono' => 'fas fa-share-square', 'clase' => 'btn-primary',
                'campos' => [
                    ['name' => 'anio', 'label' => 'Año de la base', 'type' => 'number', 'required' => true, 'col' => 4, 'default' => $anio],
                    isset($this->params['inmueble']) ? ['name' => 'inmueble_id', 'type' => 'hidden', 'default' => fn ($p) => $p['inmueble']]
                        : ['name' => 'inmueble_id', 'label' => 'Solo una empresa (vacío: todas)', 'type' => 'select', 'col' => 8, 'options' => fn () => self::empresas(), 'validarOpciones' => false, 'placeholder' => 'Todas las empresas activas'],
                ],
                'previa' => function ($r, $d, $p) use ($calc) {
                    $cambios = array_filter($calc->propuesta((int) ($d['anio'] ?? 0), ((int) ($p['inmueble'] ?? $d['inmueble_id'] ?? 0)) ?: null),
                        fn ($x) => $x['actual'] === null || abs($x['actual'] - $x['nuevo']) >= 0.005 || abs((float) $x['cobro']?->base - $x['base']->base) >= 0.005);

                    return view('backend.registro.transferir', ['cambios' => $cambios])->render();
                },
                'ejecutar' => function ($r, $d, $p) use ($calc) {
                    $n = $calc->transferir((int) $d['anio'], ((int) ($p['inmueble'] ?? $d['inmueble_id'] ?? 0)) ?: null);

                    return $n ? "Cobros actualizados en facturación: {$n}" : 'No había cambios que transferir';
                },
            ],
        ];
        if (isset($this->params['inmueble'])) {
            return $acciones;
        }
        $acciones[] = [
                'clave' => 'copiar', 'titulo' => 'Copiar bases al año siguiente', 'icono' => 'fas fa-copy', 'clase' => 'btn-outline-secondary',
                'campos' => [
                    ['name' => 'desde', 'label' => 'Copiar las bases del año', 'type' => 'number', 'required' => true, 'col' => 6, 'default' => $anio - 1],
                    ['name' => 'hasta', 'label' => 'Al año', 'type' => 'number', 'required' => true, 'col' => 6, 'default' => $anio],
                ],
                'confirmar' => 'Solo se copian las bases que aún no existen en el año destino; las que ya están no se tocan.',
                'ejecutar' => function ($r, $d) {
                    $n = DB::affectingStatement('insert into bases_imponibles (inmueble_id, tributo_id, anio, base, base_total, deducciones, created_at, updated_at)
                        select b.inmueble_id, b.tributo_id, ?, b.base, b.base_total, b.deducciones, now(), now() from bases_imponibles b
                        join inmuebles i on i.id = b.inmueble_id and i.activo = 1
                        where b.anio = ? and not exists (select 1 from bases_imponibles x where x.inmueble_id = b.inmueble_id and x.tributo_id = b.tributo_id and x.anio = ?)',
                        [(int) $d['hasta'], (int) $d['desde'], (int) $d['hasta']]);

                    return "Bases copiadas: {$n}";
                },
        ];

        return $acciones;
    }
}
