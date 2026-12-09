<?php

namespace App\Services;

use App\Models\Cargo;
use App\Models\Cobro;
use App\Models\Parametro;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Cargos del mes: por cada cobro programado (FACTU) con monto mensual (FAMONT) se crea
 * el cargo pendiente en la cuenta corriente, con su 5 % de fiestas (salvo "sin fiestas").
 * Equivale a la emisión de avisos de cobro del sistema anterior (FACT800A.PRG).
 */
class EmisionService
{
    /** Resumen de lo que se generaría para el periodo actual. */
    public function vistaPrevia(Parametro $p): array
    {
        $mes = $p->mes();
        $cobros = $this->cobros($p);

        return [
            'periodo' => $this->periodo($p),
            'inmuebles' => $cobros->pluck('inmueble_id')->unique()->count(),
            'lineas' => $cobros->count(),
            'monto' => round($cobros->sum(fn ($c) => $c->montoDelMes($mes)), 2),
            'ya_generados' => $this->yaGenerados($p),
        ];
    }

    public function generar(Parametro $p, Carbon $fechaEmision): array
    {
        if ($this->cobros($p)->isEmpty()) {
            throw new RuntimeException('No hay cargos por generar para '.$this->periodo($p)->translatedFormat('F Y').': ya fueron generados o no hay cobros con monto en ese mes.');
        }

        return DB::transaction(function () use ($p, $fechaEmision) {
            $mes = $p->mes();
            $fin = $this->periodo($p)->endOfMonth()->toDateString();
            $aviso = (int) Cargo::where('sistema', $p->sistema)->max('aviso');
            $porInmueble = [];
            $filas = [];
            $ahora = now()->toDateTimeString();

            $cobros = $this->cobros($p);
            foreach ($cobros as $c) {
                $monto = $c->montoDelMes($mes);
                $porInmueble[$c->inmueble_id] ??= ++$aviso;
                $filas[] = [
                    'sistema' => $p->sistema, 'contribuyente_id' => $c->inmueble->contribuyente_id, 'inmueble_id' => $c->inmueble_id,
                    'tributo_id' => $c->tributo_id, 'clave' => trim($c->inmueble->zona.$c->inmueble->sector.$c->inmueble->manzana.$c->inmueble->lote),
                    'aviso' => $porInmueble[$c->inmueble_id],
                    'monto_actual' => $monto, 'monto_mora' => 0,
                    'fiestas' => $c->sin_fiestas ? 0 : round($monto * $p->fiestas_pct / 100, 2),
                    'interes' => 0, 'multa' => 0,
                    'fecha' => $fechaEmision->toDateString(), 'fecha_tributo' => $fin,
                    'estado' => 'pendiente', 'origen' => 'web', 'created_at' => $ahora, 'updated_at' => $ahora,
                ];
            }
            foreach (array_chunk($filas, 500) as $lote) {
                Cargo::insert($lote);
            }
            Cobro::whereIn('id', $cobros->pluck('id'))->update(['ultima_aplicacion' => $fin]);

            $generado = $this->periodo($p);
            // El periodo de facturación avanza al mes siguiente
            $p->update(['periodo_facturacion' => $generado->copy()->addMonthNoOverflow()->format('Ym')]);

            return ['periodo' => $generado, 'lineas' => count($filas), 'inmuebles' => count($porInmueble), 'monto' => round(array_sum(array_column($filas, 'monto_actual')), 2)];
        });
    }

    protected function periodo(Parametro $p): Carbon
    {
        return Carbon::create($p->anio(), $p->mes(), 1);
    }

    /** Cobros con monto mensual que aún no tienen su cargo del mes del periodo. */
    protected function cobros(Parametro $p)
    {
        [$ini, $fin] = $this->rango($p);

        return Cobro::with('inmueble:id,contribuyente_id,zona,sector,manzana,lote')
            ->whereHas('inmueble', fn ($q) => $q->where('sistema', $p->sistema)->where('activo', true))
            ->where('monto', '<>', 0)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('cargos')
                ->whereColumn('cargos.inmueble_id', 'cobros.inmueble_id')->whereColumn('cargos.tributo_id', 'cobros.tributo_id')
                ->whereBetween('cargos.fecha_tributo', [$ini, $fin])->where('cargos.estado', '<>', 'anulado'))
            ->get();
    }

    /** Cargos que ya existen en el mes del periodo (generados antes o importados). */
    protected function yaGenerados(Parametro $p): int
    {
        return Cargo::where('sistema', $p->sistema)->whereNotNull('inmueble_id')->where('estado', '<>', 'anulado')
            ->whereBetween('fecha_tributo', $this->rango($p))->count();
    }

    protected function rango(Parametro $p): array
    {
        $ini = $this->periodo($p);

        return [$ini->toDateString(), $ini->copy()->endOfMonth()->toDateString()];
    }
}
