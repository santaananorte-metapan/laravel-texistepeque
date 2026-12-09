<?php

namespace App\Services;

use App\Models\Cargo;
use App\Models\Parametro;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Cálculo del cobro de cargos pendientes, con las reglas del sistema anterior
 * (CALAV.PRG y lo que muestran los recibos pagados de HISTO):
 *
 *  - días de atraso = fecha de pago − fecha del tributo (FECTRIB).
 *  - Interés: si días > días de gracia (60): (días − 60) × interés mensual (0.60) × monto / 3000.
 *  - Multa por línea: 5 % si 60 < días ≤ 150; 10 % si días > 150. La multa del recibo es como mínimo $2.86.
 *  - Fiestas patronales: ya vienen por línea (5 % del monto, calculado al cargar el mes).
 */
class CalculadoraCuenta
{
    /**
     * @param  Collection<int, Cargo>  $cargos
     */
    public function calcular(Collection $cargos, Parametro $p, ?CarbonInterface $fechaPago = null): array
    {
        $fechaPago = Carbon::parse($fechaPago ?? today())->startOfDay();
        $lineas = [];
        $t = ['monto' => 0.0, 'fiestas' => 0.0, 'interes' => 0.0, 'multa' => 0.0];

        foreach ($cargos as $c) {
            $monto = $c->monto;
            $dias = (int) $c->fecha_tributo->copy()->startOfDay()->diffInDays($fechaPago, false);
            $interes = $dias > $p->dias_gracia ? ($dias - $p->dias_gracia) * $p->interes_pct * $monto / 3000 : 0.0;
            $multaPct = match (true) {
                $dias > $p->dias_multa => $p->multa_pct,
                $dias > $p->dias_gracia => $p->multa_inicial_pct,
                default => 0.0,
            };
            $multa = $monto * $multaPct / 100;

            $lineas[] = [
                'cargo' => $c,
                'dias' => max(0, $dias),
                'monto' => $monto,
                'fiestas' => round((float) $c->fiestas, 2),
                'interes' => round($interes, 2),
                'multa_pct' => $multaPct,
                'multa' => round($multa, 2),
            ];
            $t['monto'] += $monto;
            $t['fiestas'] += (float) $c->fiestas;
            $t['interes'] += $interes;
            $t['multa'] += $multa;
        }

        $multa = round($t['multa'], 2);
        $ajusteMulta = 0.0;
        if ($multa > 0 && $multa < $p->multa_minima) {
            $ajusteMulta = round($p->multa_minima - $multa, 2);
            $multa = $p->multa_minima;
        }

        $r = [
            'fecha_pago' => $fechaPago,
            'lineas' => $lineas,
            'monto' => round($t['monto'], 2),
            'fiestas' => round($t['fiestas'], 2),
            'interes' => round($t['interes'], 2),
            'multa' => $multa,
            'ajuste_multa' => $ajusteMulta,
        ];
        $r['total'] = round($r['monto'] + $r['fiestas'] + $r['interes'] + $r['multa'], 2);

        return $r;
    }

    /** Resumen por tributo y por año para mostrar en pantalla e imprimir. */
    public static function agrupar(array $calculo): Collection
    {
        return collect($calculo['lineas'])
            ->groupBy(fn ($l) => $l['cargo']->tributo_id.'|'.$l['cargo']->fecha_tributo->year)
            ->map(fn ($g) => [
                'tributo' => $g->first()['cargo']->tributo,
                'anio' => $g->first()['cargo']->fecha_tributo->year,
                'desde' => $g->min(fn ($l) => $l['cargo']->fecha_tributo),
                'hasta' => $g->max(fn ($l) => $l['cargo']->fecha_tributo),
                'meses' => $g->count(),
                'monto' => round($g->sum('monto'), 2),
                'fiestas' => round($g->sum('fiestas'), 2),
                'interes' => round($g->sum('interes'), 2),
                'multa' => round($g->sum('multa'), 2),
            ])
            ->sortBy(fn ($x) => $x['anio'].'|'.$x['tributo']?->codigo)
            ->values();
    }
}
