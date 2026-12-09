<?php

namespace App\Console\Commands;

use Illuminate\Support\Facades\DB;

/**
 * Agrega a una base ya importada los recibos pagados de las copias de cierre anual (FAIN2025\, FAEM2025\, ...),
 * sin borrar nada. Los contribuyentes, inmuebles y tributos se buscan en la base; los que no existan se crean
 * inactivos, igual que en texis:importar. Un año que ya tiene recibos del sistema anterior se omite.
 */
class ImportarCierres extends ImportarTexis
{
    protected $signature = 'texis:importar-cierres
        {ruta? : Carpeta ALCALDIA (por defecto TEXIS_DATOS en .env)}';

    protected $description = 'Agrega los recibos pagados de los cierres anuales (FAIN/FAEM + año) sin borrar lo ya importado';

    public function handle(): int
    {
        $ruta = rtrim((string) ($this->argument('ruta') ?: config('texis.datos')), '\\/');
        foreach (self::CARPETAS as $carpeta) {
            if (! is_dir($ruta.DIRECTORY_SEPARATOR.$carpeta)) {
                $this->error("No se encontró {$ruta}\\{$carpeta}");

                return self::FAILURE;
            }
        }

        $this->ahora = now()->toDateTimeString();
        DB::disableQueryLog();

        foreach (self::CARPETAS as $sistema => $carpeta) {
            $cierres = $this->cierres($ruta, $sistema);
            if (! $cierres) {
                continue;
            }
            $this->cargarMapas($sistema);

            foreach ($cierres as $anio => $dir) {
                $this->info('== '.basename(rtrim($dir, '\\/')));
                $ya = DB::table('recibos')->where('sistema', $sistema)->where('origen', 'histo')
                    ->whereYear('fecha', $anio)->count();
                if ($ya) {
                    $this->warn("  Omitido: ya hay {$ya} recibos de {$anio} del sistema anterior.");

                    continue;
                }
                DB::transaction(fn () => $this->historial($dir, $sistema, $anio));
            }
        }
        $this->info('Listo.');

        return self::SUCCESS;
    }

    /** Llena los mapas que usa historial() con lo que ya está en la base. */
    protected function cargarMapas(string $s): void
    {
        $this->contribuyentes = DB::table('contribuyentes')->where('sistema', $s)->pluck('id', 'codigo')->all();
        $this->tributos = DB::table('tributos')->where('sistema', $s)->pluck('id', 'codigo')->all();

        $this->inmuebles = [];
        DB::table('inmuebles')->join('contribuyentes', 'contribuyentes.id', '=', 'inmuebles.contribuyente_id')
            ->where('inmuebles.sistema', $s)->orderBy('inmuebles.id')
            ->select('inmuebles.id', 'contribuyentes.codigo', 'zona', 'sector', 'manzana', 'lote')
            ->get()->each(function ($i) {
                $this->inmuebles[$this->clave([
                    'NCONTR' => $i->codigo, 'PRZONA' => $i->zona, 'PRSECT' => $i->sector, 'PRMANZ' => $i->manzana, 'PRLOTE' => $i->lote,
                ])] ??= $i->id;
            });
    }
}
