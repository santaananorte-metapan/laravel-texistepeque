<?php

namespace App\Catalogos;

use App\Models\Cobro;
use App\Models\Tributo;
use App\Support\Sistema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Maestro de códigos / tributos (FACTP140 / CODIF). */
class Tributos extends Catalogo
{
    public string $titulo = 'Códigos (tributos)';
    public string $singular = 'tributo';
    public string|array $permiso = 'maestros.tributos';
    public string $modelo = Tributo::class;
    public array $buscar = ['codigo', 'nombre', 'nombre_corto'];
    public array $ordenInicial = ['codigo', 'asc'];
    public string $tamanoModal = 'modal-lg';

    public function campos(): array
    {
        return [
            ['name' => 'codigo', 'label' => 'Código', 'required' => true, 'col' => 3, 'placeholder' => '12109001'],
            ['name' => 'nombre', 'label' => 'Descripción', 'required' => true, 'col' => 6, 'mayus' => true],
            ['name' => 'nombre_corto', 'label' => 'Descripción reducida', 'col' => 3, 'mayus' => true],
            ['name' => 'unidad', 'label' => 'Unidad de medida', 'type' => 'select', 'col' => 3, 'options' => Tributo::UNIDADES, 'placeholder' => '—'],
            ['name' => 'tarifa', 'label' => 'Tarifa actual', 'type' => 'number', 'step' => '0.001', 'col' => 3, 'required' => true],
            ['name' => 'tarifa_anterior', 'label' => 'Tarifa anterior', 'type' => 'number', 'step' => '0.001', 'col' => 3],
            ['name' => 'periodo_reajuste', 'label' => 'Periodo de reajuste (MMAAAA)', 'col' => 3],
            ['name' => 'tipo_cobro', 'label' => 'Tipo de cobro', 'type' => 'select', 'col' => 3, 'options' => Tributo::TIPOS_COBRO, 'placeholder' => '—'],
            ['name' => 'forma_cobro', 'label' => 'Forma de cobro', 'type' => 'select', 'col' => 3, 'options' => Tributo::FORMAS_COBRO, 'placeholder' => '—'],
            ['name' => 'campo_envio', 'label' => 'Campo para la distribuidora', 'type' => 'select', 'col' => 3, 'placeholder' => '—',
                'options' => ['TASA_ASEO' => 'TASA_ASEO', 'TASA_ALUMB' => 'TASA_ALUMB', 'PAVIMENTO' => 'PAVIMENTO']],
            ['name' => 'activo', 'label' => 'Activo', 'type' => 'toggle', 'default' => true, 'col' => 3],
        ];
    }

    public function reglas(?int $id): array
    {
        return ['codigo' => ['digits_between:7,8', Rule::unique('tributos', 'codigo')->where('sistema', Sistema::actual())->ignore($id)]];
    }

    protected function antesDeGuardar(array $a, ?Model $r): array
    {
        $a['sistema'] = Sistema::actual();
        $a['tarifa_anterior'] ??= $r?->tarifa ?? 0;

        return $a;
    }

    public function consulta(array $filtros = []): Builder
    {
        return Tributo::delSistema()->withCount('cobros');
    }

    public function columnas(): array
    {
        return [
            ['titulo' => 'Código', 'valor' => fn ($r) => $r->codigo, 'orden' => 'codigo'],
            ['titulo' => 'Descripción', 'html' => fn ($r) => e($r->nombre).($r->activo ? '' : ' '.self::badge('Inactivo', 'danger')), 'orden' => 'nombre'],
            ['titulo' => 'Unidad', 'valor' => fn ($r) => $r->unidad],
            ['titulo' => 'Tarifa', 'valor' => fn ($r) => number_format($r->tarifa, 3), 'clase' => 'text-right', 'orden' => 'tarifa'],
            ['titulo' => 'Tarifa ant.', 'valor' => fn ($r) => number_format($r->tarifa_anterior, 3), 'clase' => 'text-right'],
            ['titulo' => 'Tipo', 'valor' => fn ($r) => $r->tipo_cobro],
            ['titulo' => 'Cobros', 'valor' => fn ($r) => $r->cobros_count, 'clase' => 'text-center'],
        ];
    }

    /** Cobros del tributo cuyo monto sigue la tarifa (base × tarifa, o la tarifa sola cuando no hay base). Los montos especiales no se tocan. */
    public static function cobrosConTarifa(Tributo $t)
    {
        $formula = fn ($c, $tarifa) => (float) $c->base > 0 ? round((float) $c->base * $tarifa, 2) : round($tarifa, 2);

        return [Cobro::where('tributo_id', $t->id)->get()->filter(fn ($c) => abs((float) $c->monto - $formula($c, $t->tarifa)) < 0.006), $formula];
    }

    /** OTROS PROCESOS → Reajuste de tarifas: cambia la tarifa de un tributo y recalcula los cobros que la siguen. */
    public function cabecera(): array
    {
        return [[
            'clave' => 'reajuste', 'titulo' => 'Reajuste de tarifas', 'icono' => 'fas fa-percentage', 'clase' => 'btn-outline-primary',
            'campos' => [
                ['name' => 'tributo_id', 'label' => 'Tributo', 'type' => 'select', 'required' => true, 'col' => 12,
                    'options' => fn () => Tributo::delSistema()->whereNull('tabla_variable')->orderBy('codigo')->get()->mapWithKeys(fn ($t) => [$t->id => $t->codigo.' '.$t->nombre.' — tarifa '.number_format($t->tarifa, 3)])->all()],
                ['name' => 'tarifa', 'label' => 'Nueva tarifa', 'type' => 'number', 'step' => '0.0001', 'col' => 6, 'help' => 'O indique un porcentaje'],
                ['name' => 'porcentaje', 'label' => 'Aumento / rebaja (%)', 'type' => 'number', 'step' => '0.01', 'col' => 6, 'help' => 'Negativo para rebajar'],
            ],
            'previa' => function ($r, $d) {
                $t = Tributo::delSistema()->find((int) ($d['tributo_id'] ?? 0));
                if (! $t) {
                    return '<span class="text-muted">Elija el tributo.</span>';
                }
                $nueva = self::nuevaTarifa($t, $d);
                [$cobros, $formula] = self::cobrosConTarifa($t);
                $total = Cobro::where('tributo_id', $t->id)->count();
                if ($nueva === null) {
                    return "<div class='small'>Tarifa actual <b>".number_format($t->tarifa, 4)."</b>. {$cobros->count()} de {$total} cobros siguen la tarifa.</div>";
                }
                $antes = $cobros->sum('monto');
                $despues = $cobros->sum(fn ($c) => $formula($c, $nueva));

                return "<div class='small'>Tarifa: <b>".number_format($t->tarifa, 4).'</b> → <b>'.number_format($nueva, 4)."</b><br>Se recalculan <b>{$cobros->count()}</b> cobros (cargo mensual $".number_format($antes, 2).' → $'.number_format($despues, 2).').'
                    .($total > $cobros->count() ? '<br><span class="text-warning">'.($total - $cobros->count()).' cobros tienen un monto especial y no se cambian.</span>' : '')
                    .'<br><span class="text-muted">Los cargos ya generados no cambian; el nuevo monto se aplica desde la próxima emisión.</span></div>';
            },
            'ejecutar' => function ($r, $d) {
                $t = Tributo::delSistema()->findOrFail((int) $d['tributo_id']);
                $nueva = self::nuevaTarifa($t, $d);
                if ($nueva === null || $nueva < 0) {
                    throw new \RuntimeException('Indique la nueva tarifa o el porcentaje.');
                }
                [$cobros, $formula] = self::cobrosConTarifa($t);
                \Illuminate\Support\Facades\DB::transaction(function () use ($t, $nueva, $cobros, $formula) {
                    foreach ($cobros as $c) {
                        $c->update(['monto_anterior' => $c->monto, 'monto' => $formula($c, $nueva)]);
                    }
                    $t->update(['tarifa_anterior' => $t->tarifa, 'tarifa' => $nueva]);
                });

                return "Tarifa de {$t->codigo} cambiada a ".number_format($nueva, 4)."; {$cobros->count()} cobros recalculados";
            },
        ]];
    }

    protected static function nuevaTarifa(Tributo $t, array $d): ?float
    {
        if (($d['tarifa'] ?? '') !== '' && $d['tarifa'] !== null) {
            return round((float) $d['tarifa'], 4);
        }
        if (($d['porcentaje'] ?? '') !== '' && $d['porcentaje'] !== null) {
            return round($t->tarifa * (1 + (float) $d['porcentaje'] / 100), 4);
        }

        return null;
    }
}
