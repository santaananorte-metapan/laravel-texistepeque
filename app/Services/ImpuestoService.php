<?php

namespace App\Services;

use App\Models\BaseImponible;
use App\Models\Cobro;
use App\Models\Inmueble;
use App\Models\TarifaVariable;
use App\Models\Tributo;
use Illuminate\Support\Facades\DB;

/**
 * Cálculo del impuesto mensual de una empresa a partir de su base imponible y el paso de la base del año a facturación
 * (lo que en el sistema anterior hacía "Transferir información de empresas").
 */
class ImpuestoService
{
    /**
     * Impuesto mensual de un tributo para una base:
     *  - variable (tiene tabla de tarifas): cuota fija del rango + por millar sobre el excedente del límite inferior;
     *  - con unidad de medida (M2, ML, UN...): base × tarifa;
     *  - fijo: la tarifa (la base es el activo, que solo ubica a la empresa en la categoría del código).
     */
    public function mensual(Tributo $t, float $base): float
    {
        if ($t->tabla_variable) {
            $r = TarifaVariable::where('codigo', $t->tabla_variable)->where('rango_inicial', '<=', $base)
                ->orderByDesc('rango_inicial')->first();
            if (! $r) {
                return 0.0;
            }

            return round($r->cuota_fija + $r->por_millar * ($base - $r->rango_inicial) / 1000, 2);
        }

        return round($t->unidad ? $base * $t->tarifa : $t->tarifa, 2);
    }

    /**
     * Cobros que resultan de las bases imponibles de un año: [inmueble, tributo, base, monto actual, monto nuevo, cobro existente].
     *
     * @return list<array{base: BaseImponible, cobro: ?Cobro, actual: ?float, nuevo: float}>
     */
    public function propuesta(int $anio, ?int $inmuebleId = null): array
    {
        $bases = BaseImponible::with(['tributo', 'inmueble:id,zona,sector,manzana,lote,nombre,sistema,activo'])
            ->where('anio', $anio)
            ->whereHas('inmueble', fn ($q) => $q->where('sistema', 'E')->where('activo', true))
            ->when($inmuebleId, fn ($q, $v) => $q->where('inmueble_id', $v))
            ->get();
        $cobros = Cobro::whereIn('inmueble_id', $bases->pluck('inmueble_id')->unique())->get()
            ->keyBy(fn ($c) => $c->inmueble_id.'-'.$c->tributo_id);

        return $bases->map(function (BaseImponible $b) use ($cobros) {
            $c = $cobros[$b->inmueble_id.'-'.$b->tributo_id] ?? null;

            return ['base' => $b, 'cobro' => $c, 'actual' => $c?->monto, 'nuevo' => $this->mensual($b->tributo, $b->base)];
        })->sortBy(fn ($x) => $x['base']->inmueble->clave)->values()->all();
    }

    /** Crea o actualiza los cobros con la base y el monto mensual calculados. Devuelve cuántos cambiaron. */
    public function transferir(int $anio, ?int $inmuebleId = null): int
    {
        $n = 0;
        DB::transaction(function () use ($anio, $inmuebleId, &$n) {
            foreach ($this->propuesta($anio, $inmuebleId) as $p) {
                $b = $p['base'];
                $c = $p['cobro'];
                if ($c && abs((float) $c->monto - $p['nuevo']) < 0.005 && abs((float) $c->base - $b->base) < 0.005) {
                    continue;
                }
                $datos = ['base' => $b->base, 'monto' => $p['nuevo']];
                if ($c) {
                    $datos['monto_anterior'] = $c->monto;
                    $c->update($datos);
                } else {
                    Cobro::create($datos + ['inmueble_id' => $b->inmueble_id, 'tributo_id' => $b->tributo_id]);
                }
                $n++;
            }
        });

        return $n;
    }

    /** Series de códigos de empresa: urbano 00001/00 ... , rural 01001/00 ... */
    public const SERIES = ['U' => '00', 'R' => '01'];

    /** Siguiente código de empresa (correlativo): 00702/00 → 00703/00. Urbano y rural llevan su propia serie. */
    public function siguienteCodigo(string $area = 'U'): array
    {
        $zona = self::SERIES[$area] ?? '00';
        $max = (int) Inmueble::where('sistema', 'E')->where('zona', $zona)->where('manzana', '/00')
            ->where('urbano_rural', $area)->max('sector');
        $sector = str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);

        return ['zona' => $zona, 'sector' => $sector, 'manzana' => '/00', 'lote' => '', 'clave' => $zona.$sector.'/00'];
    }
}
