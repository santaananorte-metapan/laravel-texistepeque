<?php

namespace App\Services;

use App\Models\Cargo;
use App\Models\Parametro;
use App\Models\TasaInteres;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Cálculo del cobro de cargos pendientes, con las reglas del sistema anterior
 * (CALAV.PRG y lo que muestran los recibos pagados de HISTO):
 *
 *  - días de atraso = fecha de interés − fecha del tributo (FECTRIB). La fecha de interés es el día en que se piensa
 *    pagar (hoy, o p. ej. el próximo martes para un estado de cuenta); en el abono es la fecha del recibo.
 *  - Interés: si días > días de gracia (60): (días − 60) × interés mensual × monto / 3000, donde el interés mensual es
 *    la tasa anual vigente a la fecha de interés / 12 (tabla tasas_interes, cambia cada miércoles). Si no hay tasa
 *    registrada se usa el % mensual de los parámetros (GEPINT, 0.60).
 *  - Multa por línea, en inmuebles y en empresas: 5 % si 60 < días ≤ 150; 10 % si días > 150.
 *    La multa del recibo es como mínimo $2.86.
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
        $tasa = TasaInteres::vigente($fechaPago);
        $mensual = $tasa ? $tasa->tasa / 12 : $p->interes_pct;
        $lineas = [];
        $t = ['monto' => 0.0, 'fiestas' => 0.0, 'interes' => 0.0, 'multa' => 0.0];

        foreach ($cargos as $c) {
            $monto = $c->monto;
            $dias = (int) $c->fecha_tributo->copy()->startOfDay()->diffInDays($fechaPago, false);
            $interes = $dias > $p->dias_gracia ? ($dias - $p->dias_gracia) * $mensual * $monto / 3000 : 0.0;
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
            'fecha_interes' => $fechaPago,
            // Tasa anual con que se calcularon los intereses y su vigencia (null: no hay tasa registrada, se usó el % de parámetros)
            'tasa' => $tasa ? $tasa->tasa : round($p->interes_pct * 12, 2),
            'tasa_desde' => $tasa?->vigente_desde,
            'tasa_hasta' => $tasa?->vigenteHasta(),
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
