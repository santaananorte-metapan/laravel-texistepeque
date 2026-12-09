<?php

namespace App\Console\Commands;

use App\Support\Dbf;
use App\Support\Sistema;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Corrige los meses pagados por adelantado que la importación dejó en cero: en HISTO su monto viene en DIPRADEL
 * (o DIPRASIG) y no en DIPRAC. Completa el monto de esos cargos y recalcula los totales de sus recibos.
 * Sin --aplicar solo muestra lo que haría. Se puede correr varias veces: solo toca cargos en cero (o truncados al entero) cuyo monto no coincide.
 */
class CorregirAdelantados extends Command
{
    protected $signature = 'texis:corregir-adelantados {ruta? : Carpeta ALCALDIA} {--aplicar : Guardar los cambios}';

    protected $description = 'Completa el monto de los meses pagados por adelantado (DIPRADEL) importados en cero';

    protected const CARPETAS = [Sistema::INMUEBLES => 'FACTURAR', Sistema::EMPRESAS => 'FACTUEMP'];

    public function handle(): int
    {
        $ruta = rtrim((string) ($this->argument('ruta') ?: config('texis.datos')), '\/');
        $tributos = DB::table('tributos')->get(['id', 'sistema', 'codigo'])->mapWithKeys(fn ($t) => [$t->sistema.'|'.$t->codigo => $t->id]);
        $cambios = [];
        $noEncontrados = 0;

        foreach (self::CARPETAS as $s => $carpeta) {
            // Montos adelantados de HISTO por recibo + inmueble + tributo + mes
            $adelantos = [];
            foreach ((new Dbf($ruta.DIRECTORY_SEPARATOR.$carpeta.DIRECTORY_SEPARATOR.'HISTO.DBF'))->filas() as $r) {
                $m = round((float) ($r['DIPRADEL'] ?? 0) + (float) ($r['DIPRASIG'] ?? 0), 2);
                if ($m == 0 || (float) ($r['DIPRAC'] ?? 0) != 0 || ! $r['NCONTR'] || ! $r['DIFECH']) {
                    continue;
                }
                $clave = trim(($r['PRZONA'] ?? '').($r['PRSECT'] ?? '').($r['PRMANZ'] ?? '').($r['PRLOTE'] ?? ''));
                $codigo = ($r['DICOD1'] ?? '').($r['DICOD2'] ?? '').($r['DICOD3'] ?? '').($r['DICOD4'] ?? '');
                $k = (int) ($r['DINREM'] ?? 0).'|'.mb_strtoupper(trim($r['NCONTR'])).'|'.$clave.'|'.($tributos[$s.'|'.$codigo] ?? 0).'|'.$r['FECTRIB'];
                $adelantos[$k][] = $m;
            }

            // Cargos importados en cero del mismo recibo / inmueble / tributo / mes
            $cargos = DB::table('cargos')->join('recibos', 'recibos.id', '=', 'cargos.recibo_id')
                ->join('contribuyentes', 'contribuyentes.id', '=', 'cargos.contribuyente_id')
                ->where('cargos.sistema', $s)->where('cargos.origen', 'histo')->where('cargos.monto_mora', 0)
                ->orderBy('cargos.id')
                ->get(['cargos.id', 'cargos.recibo_id', 'cargos.clave', 'cargos.tributo_id', 'cargos.fecha_tributo', 'cargos.monto_actual', 'recibos.numero', 'contribuyentes.codigo'])
                ->groupBy(fn ($c) => $c->numero.'|'.mb_strtoupper($c->codigo).'|'.$c->clave.'|'.$c->tributo_id.'|'.$c->fecha_tributo);
            foreach ($adelantos as $k => $montos) {
                $libres = $cargos[$k] ?? collect();
                foreach ($montos as $m) {
                    // Ya correcto: no se toca
                    $i = $libres->search(fn ($c) => abs((float) $c->monto_actual - $m) < 0.005);
                    if ($i !== false) {
                        $libres->forget($i);

                        continue;
                    }
                    // Cargo en cero, o truncado al entero por la corrida anterior
                    $i = $libres->search(fn ($c) => (float) $c->monto_actual == 0 || (float) $c->monto_actual == floor($m));
                    if ($i === false) {
                        $noEncontrados++;

                        continue;
                    }
                    $c = $libres->pull($i);
                    $cambios[] = ['id' => $c->id, 'recibo_id' => $c->recibo_id, 'monto' => $m, 'sistema' => $s];
                }
            }
        }

        $porSistema = collect($cambios)->groupBy('sistema');
        foreach ($porSistema as $s => $l) {
            $this->line(Sistema::nombre($s).': '.$l->count().' cargos, $'.number_format($l->sum('monto'), 2).' en '.$l->pluck('recibo_id')->unique()->count().' recibos');
        }
        $this->line("Líneas adelantadas de HISTO sin cargo correspondiente: {$noEncontrados}");

        if (! $this->option('aplicar')) {
            $this->warn('Vista previa: no se guardó nada. Use --aplicar para corregir.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($cambios) {
            // Uno por uno: el monto es decimal (no usarlo como clave de arreglo, PHP lo truncaría a entero)
            foreach ($cambios as $c) {
                DB::table('cargos')->where('id', $c['id'])->update(['monto_actual' => $c['monto']]);
            }
            $recibos = collect($cambios)->pluck('recibo_id')->unique();
            foreach ($recibos->chunk(500) as $ids) {
                DB::statement('update recibos r join (select recibo_id, round(sum(monto_actual + monto_mora), 2) m from cargos where recibo_id in ('.$ids->implode(',').') group by recibo_id) x
                    on x.recibo_id = r.id set r.monto = x.m, r.total = round(x.m + r.fiestas + r.interes + r.multa, 2)');
            }
        });
        $this->info('Corregido.');

        return self::SUCCESS;
    }
}
