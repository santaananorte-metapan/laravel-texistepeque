<?php

namespace App\Services;

use App\Models\Cargo;
use App\Models\Cobro;
use App\Models\Parametro;
use App\Support\Sistema;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Cargos de periodos futuros y anteriores (FACTURAR → Movimientos): genera, para los meses indicados, los cargos
 * de los cobros programados de un contribuyente (o de una zona), igual que la emisión mensual pero fuera del periodo actual.
 * Los meses que ya tienen su cargo (pendiente o pagado) no se repiten.
 */
class CargosPeriodoService
{
    /**
     * @param  array{contribuyente_id?: ?int, inmueble_id?: ?int, zona?: ?string}  $quien
     * @return list<array{cobro: Cobro, mes: Carbon, monto: float}>
     */
    public function propuesta(array $quien, Carbon $desde, Carbon $hasta): array
    {
        if (empty($quien['contribuyente_id']) && empty($quien['zona'])) {
            return [];
        }
        if ($hasta->lt($desde) || $desde->diffInMonths($hasta) > 120) {
            throw new RuntimeException('Revise los meses: el rango debe ir hacia adelante y abarcar como máximo 10 años.');
        }
        $cobros = Cobro::with(['inmueble:id,contribuyente_id,zona,sector,manzana,lote,nombre,direccion,sistema', 'tributo:id,codigo,nombre_corto,nombre'])
            ->whereHas('inmueble', fn ($q) => $q->where('sistema', Sistema::actual())->where('activo', true)
                ->when($quien['contribuyente_id'] ?? null, fn ($w, $v) => $w->where('contribuyente_id', $v))
                ->when($quien['inmueble_id'] ?? null, fn ($w, $v) => $w->whereKey($v))
                ->when($quien['zona'] ?? null, fn ($w, $v) => $w->where('zona', $v)))
            ->get();
        if ($cobros->isEmpty()) {
            return [];
        }
        // Un mes ya cargado se reconoce por la clave del inmueble (los cargos históricos pueden no estar ligados al inmueble)
        $clave = fn ($i) => trim($i->zona.$i->sector.$i->manzana.$i->lote);
        $existentes = Cargo::where('sistema', Sistema::actual())->whereIn('clave', $cobros->map(fn ($c) => $clave($c->inmueble))->unique()->values())
            ->where('estado', '<>', 'anulado')
            ->whereBetween('fecha_tributo', [$desde->copy()->startOfMonth(), $hasta->copy()->endOfMonth()])
            ->get(['clave', 'tributo_id', 'fecha_tributo'])
            ->mapWithKeys(fn ($c) => [$c->clave.'-'.$c->tributo_id.'-'.Carbon::parse($c->fecha_tributo)->format('Ym') => true]);

        $r = [];
        for ($m = $desde->copy()->startOfMonth(); $m->lte($hasta); $m->addMonthNoOverflow()) {
            foreach ($cobros as $c) {
                $monto = $c->montoDelMes($m->month);
                if ($monto == 0 || isset($existentes[$clave($c->inmueble).'-'.$c->tributo_id.'-'.$m->format('Ym')])) {
                    continue;
                }
                $r[] = ['cobro' => $c, 'mes' => $m->copy(), 'monto' => $monto];
            }
        }

        return $r;
    }

    /** Crea los cargos pendientes. $origen: 'futuro' o 'anterior'. */
    public function generar(array $quien, Carbon $desde, Carbon $hasta, Carbon $fecha, string $origen): array
    {
        $lineas = $this->propuesta($quien, $desde, $hasta);
        if (! $lineas) {
            throw new RuntimeException('No hay cargos que generar: esos meses ya tienen sus cargos o los cobros no tienen monto.');
        }
        $p = Parametro::de();
        $ahora = now()->toDateTimeString();
        $filas = array_map(fn ($l) => [
            'sistema' => Sistema::actual(), 'contribuyente_id' => $l['cobro']->inmueble->contribuyente_id, 'inmueble_id' => $l['cobro']->inmueble_id,
            'tributo_id' => $l['cobro']->tributo_id, 'clave' => trim($l['cobro']->inmueble->zona.$l['cobro']->inmueble->sector.$l['cobro']->inmueble->manzana.$l['cobro']->inmueble->lote),
            'monto_actual' => $l['monto'], 'monto_mora' => 0,
            'fiestas' => $l['cobro']->sin_fiestas ? 0 : round($l['monto'] * $p->fiestas_pct / 100, 2), 'interes' => 0, 'multa' => 0,
            'fecha' => $fecha->toDateString(), 'fecha_tributo' => $l['mes']->copy()->endOfMonth()->toDateString(),
            'estado' => 'pendiente', 'origen' => $origen, 'created_at' => $ahora, 'updated_at' => $ahora,
        ], $lineas);
        DB::transaction(fn () => collect($filas)->chunk(500)->each(fn ($c) => Cargo::insert($c->all())));

        return ['lineas' => count($filas), 'monto' => round(array_sum(array_column($filas, 'monto_actual')) + array_sum(array_column($filas, 'fiestas')), 2)];
    }

    /** Primer mes con cargos registrados (pagados o pendientes) de los inmuebles de la propuesta: antes de él no hay historial. */
    public static function inicioHistorial(array $lineas): ?Carbon
    {
        $claves = collect($lineas)->map(fn ($l) => trim($l['cobro']->inmueble->zona.$l['cobro']->inmueble->sector.$l['cobro']->inmueble->manzana.$l['cobro']->inmueble->lote))->unique()->values();
        $f = $claves->isEmpty() ? null : Cargo::whereIn('clave', $claves)->where('sistema', Sistema::actual())->min('fecha_tributo');

        return $f ? Carbon::parse($f) : null;
    }

    /** Resumen por inmueble y mes para la vista previa. */
    public static function resumen(array $lineas): Collection
    {
        return collect($lineas)->groupBy(fn ($l) => $l['cobro']->inmueble_id)->map(fn ($g) => [
            'inmueble' => $g->first()['cobro']->inmueble,
            'desde' => $g->min(fn ($l) => $l['mes'])->format('m/Y'), 'hasta' => $g->max(fn ($l) => $l['mes'])->format('m/Y'),
            'meses' => $g->pluck('mes')->map->format('Ym')->unique()->count(), 'monto' => round($g->sum('monto'), 2),
        ])->values();
    }
}
