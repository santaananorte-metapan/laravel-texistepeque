<?php

namespace App\Console\Commands;

use App\Support\Dbf;
use App\Support\Sistema;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Importa los datos del sistema FoxPro de Texistepeque (carpeta ALCALDIA) a la base del sistema web.
 *   FACTURAR\ → sistema I (Inmuebles)      FACTUEMP\ → sistema E (Empresas)
 * Tablas: GENER, TABLAS, CODIF, TARIFA, CONTR, PROPIE, FACTU, HISTO (pagados) y DIARI_F (pendientes).
 *
 * HISTO solo guarda los pagos del año en curso: al cerrar el año, FoxPro deja una copia de la carpeta
 * (FAIN2025\ para inmuebles, FAEM2025\ para empresas). De esas copias se importan los pagos de su HISTO.
 */
class ImportarTexis extends Command
{
    protected $signature = 'texis:importar
        {ruta? : Carpeta ALCALDIA (por defecto TEXIS_DATOS en .env)}
        {--fresco : Borra los datos ya importados antes de importar}';

    protected $description = 'Importa contribuyentes, inmuebles, empresas, tributos y cuenta corriente desde los DBF de FoxPro';

    protected const CARPETAS = [Sistema::INMUEBLES => 'FACTURAR', Sistema::EMPRESAS => 'FACTUEMP'];

    /** Prefijo de las copias de cierre anual (FAIN2025, FAEM2025, ...). */
    protected const CIERRES = [Sistema::INMUEBLES => 'FAIN', Sistema::EMPRESAS => 'FAEM'];

    protected const TABLAS = ['traspasos', 'traslados', 'bases_imponibles', 'codigos_empresa', 'cargos', 'recibos', 'cobros', 'inmuebles', 'contribuyentes', 'tarifas_variables', 'tributos', 'tablas', 'parametros'];

    protected string $ahora;

    /** @var array<string, int> codigo => id */
    protected array $contribuyentes = [];

    /** @var array<string, int> codigo+clave => id */
    protected array $inmuebles = [];

    /** @var array<string, int> codigo => id */
    protected array $tributos = [];

    public function handle(): int
    {
        $ruta = rtrim((string) ($this->argument('ruta') ?: config('texis.datos')), '\\/');
        foreach (self::CARPETAS as $carpeta) {
            if (! is_dir($ruta.DIRECTORY_SEPARATOR.$carpeta)) {
                $this->error("No se encontró {$ruta}\\{$carpeta}");

                return self::FAILURE;
            }
        }

        if (DB::table('contribuyentes')->exists()) {
            if (! $this->option('fresco')) {
                $this->error('Ya hay datos importados. Use --fresco para borrarlos e importar de nuevo (se pierden los cambios hechos en el sistema web).');

                return self::FAILURE;
            }
            Schema::disableForeignKeyConstraints();
            foreach (self::TABLAS as $t) {
                DB::table($t)->truncate();
            }
            Schema::enableForeignKeyConstraints();
            $this->warn('Datos anteriores borrados.');
        }

        $this->ahora = now()->toDateTimeString();
        DB::disableQueryLog();

        foreach (self::CARPETAS as $sistema => $carpeta) {
            $dir = $ruta.DIRECTORY_SEPARATOR.$carpeta.DIRECTORY_SEPARATOR;
            $this->info("== {$carpeta} (".Sistema::nombre($sistema).')');
            $this->contribuyentes = $this->inmuebles = $this->tributos = [];

            $cierres = $this->cierres($ruta, $sistema);

            DB::transaction(function () use ($dir, $sistema, $cierres) {
                $this->parametros($dir, $sistema);
                $this->tablas($dir, $sistema);
                $this->tributos($dir, $sistema);
                $this->contribuyentesDe($dir, $sistema);
                $this->inmueblesDe($dir, $sistema);
                $this->cobros($dir, $sistema);
                foreach ($cierres as $anio => $dirCierre) {
                    $this->historial($dirCierre, $sistema, $anio);
                }
                $this->historial($dir, $sistema);
                $this->pendientes($dir, $sistema);
            });
        }

        $this->tarifasVariables($ruta.DIRECTORY_SEPARATOR.'FACTUEMP'.DIRECTORY_SEPARATOR);
        $this->call('texis:importar-empresas', ['ruta' => $ruta]);
        $this->info('Importación terminada.');

        return self::SUCCESS;
    }

    // ---------------------------------------------------------------- tablas maestras

    protected function parametros(string $dir, string $s): void
    {
        $g = iterator_to_array((new Dbf($dir.'GENER.DBF'))->filas())[0] ?? [];
        DB::table('parametros')->insert([
            'sistema' => $s,
            'municipio' => $g['GEMUNI'] ?? 'SANTA ANA NORTE / DISTRITO TEXISTEPEQUE',
            'departamento' => $g['GDEPTO'] ?? 'SANTA ANA',
            'contador' => $g['GECONT'] ?? null,
            // GEPFAC es el último mes facturado; aquí se guarda el siguiente mes por facturar
            'periodo_facturacion' => $this->siguientePeriodo($g['GEPFAC'] ?? now()->format('Ym')),
            'fiestas_pct' => $g['GEFIESTA'] ?? 5,
            'interes_pct' => $g['GEPINT'] ?? 0.6,
            'dias_gracia' => $g['GEDGRAI'] ?? 60,
            'dias_multa' => $g['GEDGRAM'] ?? 150,
            'multa_inicial_pct' => $g['GEPMUL0'] ?? 5,
            'multa_pct' => $g['GEPMUL'] ?? 10,
            'multa_minima' => $g['GEMOMIM'] ?? 2.86,
            'dias_pago' => $g['GENDIAS'] ?? 15,
            'mensaje_cobro' => $g['GEMSGCOB'] ?? null,
            'codigo_fiestas' => $g['FCODFIESTA'] ?? null,
            'codigo_interes' => $g['GECOIN'] ?? null,
            'codigo_multa' => $g['GECOMU'] ?? null,
            'created_at' => $this->ahora, 'updated_at' => $this->ahora,
        ]);
        $this->line('  Parámetros: periodo '.($g['GEPFAC'] ?? '?'));
    }

    protected function tablas(string $dir, string $s): void
    {
        if (! is_file($dir.'TABLAS.DBF')) {
            return;
        }
        $filas = [];
        foreach ((new Dbf($dir.'TABLAS.DBF'))->filas() as $r) {
            if (! $r['TACODI'] || isset($filas[$r['TACODI']])) {
                continue;
            }
            $filas[$r['TACODI']] = ['sistema' => $s, 'codigo' => $r['TACODI'], 'descripcion' => $r['TADESC'] ?? '', 'created_at' => $this->ahora, 'updated_at' => $this->ahora];
        }
        DB::table('tablas')->insert(array_values($filas));
        $this->line('  Tablas: '.count($filas));
    }

    protected function tributos(string $dir, string $s): void
    {
        foreach ((new Dbf($dir.'CODIF.DBF'))->filas() as $r) {
            $codigo = $this->codigoTributo($r, 'CD');
            if (isset($this->tributos[$codigo])) {
                continue;
            }
            $this->tributos[$codigo] = DB::table('tributos')->insertGetId([
                'sistema' => $s, 'codigo' => $codigo,
                'nombre' => $r['CDDNOR'] ?? $codigo, 'nombre_corto' => $r['CDDRED'], 'unidad' => $r['CDUMED'],
                'tarifa' => $r['CDTARI'] ?? 0, 'tarifa_anterior' => $r['CDTARA'] ?? 0, 'periodo_reajuste' => $r['CDPERE'],
                'tipo_cobro' => $r['CDTCON'], 'forma_cobro' => $r['CDTCOB'], 'campo_envio' => $r['CAMPO'] ?? null,
                'activo' => true, 'created_at' => $this->ahora, 'updated_at' => $this->ahora,
            ]);
        }
        $this->line('  Tributos: '.count($this->tributos));
    }

    protected function tarifasVariables(string $dir): void
    {
        if (! is_file($dir.'TARIFA.DBF')) {
            return;
        }
        $filas = [];
        foreach ((new Dbf($dir.'TARIFA.DBF'))->filas() as $r) {
            $filas[] = [
                'codigo' => $r['FCOD'], 'descripcion' => $r['FDES'], 'rango_inicial' => $r['RANGOINI'] ?? 0, 'rango_final' => $r['RANGOFIN'] ?? 0,
                'cuota_fija' => $r['FVALOR'] ?? 0, 'por_millar' => $r['FVALEXE'] ?? 0, 'created_at' => $this->ahora, 'updated_at' => $this->ahora,
            ];
        }
        DB::table('tarifas_variables')->insert($filas);
        $this->line('Tarifas variables: '.count($filas));
    }

    protected function contribuyentesDe(string $dir, string $s): void
    {
        foreach ((new Dbf($dir.'CONTR.DBF'))->filas() as $r) {
            $codigo = $r['NCONTR'];
            if (! $codigo || isset($this->contribuyentes[$codigo])) {
                continue;
            }
            $this->contribuyentes[$codigo] = DB::table('contribuyentes')->insertGetId([
                'sistema' => $s, 'codigo' => $codigo, 'nombre' => $r['CONOMB'] ?? $codigo,
                'dui' => $r['COCEDU'], 'nit' => $r['CONNIT'] ?? null, 'direccion' => $r['CODIRE'],
                'telefono' => $r['COTELE'] ? (string) $r['COTELE'] : null, 'colonia' => $r['CODIST'],
                'ultimo_recibo' => $r['CONURP'] ?: null, 'fecha_ultimo_pago' => $r['COFUPA'], 'monto_ultimo_pago' => $r['COUMON'],
                'recibo_anterior_1' => $r['COREC1'] ?: null, 'fecha_anterior_1' => $r['COFEC1'], 'monto_anterior_1' => $r['COMON1'],
                'recibo_anterior_2' => $r['COREC2'] ?: null, 'fecha_anterior_2' => $r['COFEC2'], 'monto_anterior_2' => $r['COMON2'],
                'fecha_ingreso' => $r['FECHA'] ?? null, 'activo' => true,
                'created_at' => $this->ahora, 'updated_at' => $this->ahora,
            ]);
        }
        $this->line('  Contribuyentes: '.count($this->contribuyentes));
    }

    /** Contribuyente que aparece en movimientos pero ya no está en CONTR: se crea inactivo con el nombre del movimiento. */
    protected function contribuyente(string $s, string $codigo, ?string $nombre): int
    {
        return $this->contribuyentes[$codigo] ??= DB::table('contribuyentes')->insertGetId([
            'sistema' => $s, 'codigo' => $codigo, 'nombre' => $nombre ?: 'SIN NOMBRE ('.$codigo.')', 'activo' => false,
            'created_at' => $this->ahora, 'updated_at' => $this->ahora,
        ]);
    }

    protected function inmueblesDe(string $dir, string $s): void
    {
        $n = 0;
        foreach ((new Dbf($dir.'PROPIE.DBF'))->filas() as $r) {
            if (! $r['NCONTR']) {
                continue;
            }
            $id = DB::table('inmuebles')->insertGetId([
                'sistema' => $s, 'contribuyente_id' => $this->contribuyente($s, $r['NCONTR'], null),
                'zona' => $r['PRZONA'] ?? '', 'sector' => $r['PRSECT'] ?? '', 'manzana' => $r['PRMANZ'] ?? '', 'lote' => $r['PRLOTE'] ?? '',
                'direccion' => $r['PRDIRE'], 'nombre' => $r['PRNOMB'],
                'area' => $r['PRAREA'], 'frente_1' => $r['PRFRENTE1'], 'frente_2' => $r['PRFRENTE2'], 'frente_3' => $r['PRFRENTE3'], 'frente_4' => $r['PRFRENTE4'],
                'fondo' => $r['PRFONDO'], 'area_construida' => $r['PRAREAC'], 'descripcion' => $r['PRDESCR'],
                'valor' => $r['PRVALO'], 'deduccion' => $r['PRDEDU'], 'valor_imponible' => $r['PRAIMP'],
                'uso_1' => $r['PRUSO1'], 'numero_1' => $r['PRNUM1'], 'uso_2' => $r['PRUSO2'], 'numero_2' => $r['PRNUM2'], 'uso_3' => $r['PRUSO3'], 'numero_3' => $r['PRNUM3'],
                'caracteristica' => $r['PRCARA'], 'urbano_rural' => $r['FUR_RU'] ?? null, 'nis' => $r['NIS'], 'cobro_energia' => $r['MR'], 'letra_cuenta' => $r['ID'],
                'saldo_actual' => $r['PRSAAC'] ?? 0, 'saldo_anterior' => $r['PRSAAN'] ?? 0,
                'ultimo_recibo' => $r['PRNURP'] ?: null, 'fecha_ultimo_pago' => $r['PRFUPA'], 'monto_ultimo_pago' => $r['PRUMON'],
                'mes_alta' => $r['PMES'], 'anio_alta' => $r['PANO'], 'activo' => true,
                'created_at' => $this->ahora, 'updated_at' => $this->ahora,
            ]);
            $this->inmuebles[$this->clave($r)] ??= $id;
            $n++;
        }
        $this->line('  '.Sistema::NOMBRES[$s].': '.$n);
    }

    protected function cobros(string $dir, string $s): void
    {
        $filas = [];
        $sinInmueble = 0;
        foreach ((new Dbf($dir.'FACTU.DBF'))->filas() as $r) {
            $inm = $this->inmuebles[$this->clave($r)] ?? null;
            if (! $inm) {
                $sinInmueble++;

                continue;
            }
            $trib = $this->tributo($s, $this->codigoTributo($r, 'CD'));
            if (isset($filas[$inm.'-'.$trib])) {
                continue;
            }
            $f = [
                'inmueble_id' => $inm, 'tributo_id' => $trib, 'base' => $r['FANSER'] ?? 0, 'monto' => $r['FAMONT'] ?? 0, 'monto_anterior' => $r['FAMONA'] ?? 0,
                'ultima_aplicacion' => $r['FECUAPLI'], 'sin_fiestas' => ($r['SINFIESTA'] ?? null) === 'S',
                'created_at' => $this->ahora, 'updated_at' => $this->ahora,
            ];
            foreach (range(1, 12) as $m) {
                $f['mes_'.$m] = $r['FASAL'.$m] ?? 0;
            }
            $filas[$inm.'-'.$trib] = $f;
        }
        foreach (array_chunk(array_values($filas), 500) as $lote) {
            DB::table('cobros')->insert($lote);
        }
        $this->line('  Cobros programados: '.count($filas).($sinInmueble ? " ({$sinInmueble} sin inmueble, omitidos)" : ''));
    }

    // ---------------------------------------------------------------- cuenta corriente

    /**
     * Copias de cierre anual del sistema: año => carpeta, de la más antigua a la más reciente.
     * Solo cuentan las de años anteriores al de la carpeta actual y que traen HISTO.DBF.
     *
     * @return array<int, string>
     */
    protected function cierres(string $ruta, string $s): array
    {
        $anio = (int) substr((string) ((iterator_to_array((new Dbf($ruta.DIRECTORY_SEPARATOR.self::CARPETAS[$s].DIRECTORY_SEPARATOR.'GENER.DBF'))->filas())[0] ?? [])['GEPFAC'] ?? now()->format('Ym')), 0, 4);
        $cierres = [];
        foreach (glob($ruta.DIRECTORY_SEPARATOR.self::CIERRES[$s].'[0-9][0-9][0-9][0-9]', GLOB_ONLYDIR) ?: [] as $carpeta) {
            $a = (int) substr(basename($carpeta), -4);
            if ($a < $anio && is_file($carpeta.DIRECTORY_SEPARATOR.'HISTO.DBF')) {
                $cierres[$a] = $carpeta.DIRECTORY_SEPARATOR;
            }
        }
        ksort($cierres);

        return $cierres;
    }

    /**
     * HISTO: líneas pagadas; se agrupan en recibos por número (DINREM) y contribuyente.
     * $anio: copia de cierre de ese año; solo se toman los pagos de ese año (los demás ya están en otra carpeta).
     */
    protected function historial(string $dir, string $s, ?int $anio = null): void
    {
        $recibos = [];
        foreach ((new Dbf($dir.'HISTO.DBF'))->filas() as $r) {
            if (! $r['NCONTR'] || ! $r['DIFECH']) {
                continue;
            }
            if ($anio !== null && (int) substr($r['DIFECH'], 0, 4) !== $anio) {
                continue;
            }
            $k = ($r['DINREM'] ?? 0).'|'.$r['NCONTR'];
            $recibos[$k][] = $r;
        }

        $lineas = [];
        foreach ($recibos as $k => $filas) {
            $p = $filas[0];
            $contrib = $this->contribuyente($s, $p['NCONTR'], $p['DINOMB']);
            $monto = $fiestas = $interes = $multa = 0.0;
            foreach ($filas as $r) {
                $monto += $this->montoActual($r) + (float) $r['DIPRAN'];
                $fiestas += (float) $r['DIFIMO'];
                $interes += (float) $r['DIINMO'];
                $multa += (float) $r['FMULTA'];
            }
            $fiestas = round($fiestas, 2);
            $reciboId = DB::table('recibos')->insertGetId([
                'sistema' => $s, 'numero' => (int) ($p['DINREM'] ?? 0), 'contribuyente_id' => $contrib,
                'fecha' => min(array_column($filas, 'DIFECH')),
                'monto' => round($monto, 2), 'fiestas' => $fiestas, 'interes' => round($interes, 2), 'multa' => round($multa, 2),
                'total' => round($monto + $fiestas + $interes + $multa, 2),
                'estado' => 'aplicado', 'origen' => 'histo', 'created_at' => $this->ahora, 'updated_at' => $this->ahora,
            ]);
            foreach ($filas as $r) {
                $lineas[] = $this->linea($s, $r, $contrib, 'pagado', 'histo', $reciboId);
            }
            if (count($lineas) >= 1000) {
                DB::table('cargos')->insert($lineas);
                $lineas = [];
            }
        }
        if ($lineas) {
            DB::table('cargos')->insert($lineas);
        }
        $this->line('  Recibos pagados (HISTO'.($anio ? ' '.$anio : '').'): '.count($recibos));
    }

    /** DIARI_F: cargos emitidos. DIAPLI = "A" ya fueron aplicados; el resto está pendiente de pago. */
    protected function pendientes(string $dir, string $s): void
    {
        $lineas = [];
        $n = 0;
        foreach ((new Dbf($dir.'DIARI_F.DBF'))->filas() as $r) {
            if (! $r['NCONTR'] || ! ($r['FECTRIB'] ?? $r['DIFECH'])) {
                continue;
            }
            $contrib = $this->contribuyente($s, $r['NCONTR'], $r['DINOMB']);
            $estado = ($r['DIAPLI'] ?? null) === 'A' ? 'pagado' : 'pendiente';
            $lineas[] = $this->linea($s, $r, $contrib, $estado, 'diari', null);
            $n++;
            if (count($lineas) >= 1000) {
                DB::table('cargos')->insert($lineas);
                $lineas = [];
            }
        }
        if ($lineas) {
            DB::table('cargos')->insert($lineas);
        }
        $this->line('  Cargos emitidos (DIARI_F): '.$n);
    }

    /**
     * Monto del mes de la línea. Los meses pagados por adelantado no traen DIPRAC: su monto está en DIPRADEL
     * (y DIPRASIG para el año siguiente). Sin ellos el recibo y los ingresos quedan por debajo de lo cobrado.
     */
    protected function montoActual(array $r): float
    {
        return round((float) ($r['DIPRAC'] ?? 0) + (float) ($r['DIPRADEL'] ?? 0) + (float) ($r['DIPRASIG'] ?? 0), 2);
    }

    protected function linea(string $s, array $r, int $contrib, string $estado, string $origen, ?int $reciboId): array
    {
        $clave = $this->clave($r);

        return [
            'sistema' => $s, 'contribuyente_id' => $contrib,
            'inmueble_id' => $this->inmuebles[$clave] ?? null,
            'tributo_id' => $this->tributo($s, $this->codigoTributo($r, 'DI')),
            'recibo_id' => $reciboId,
            'clave' => trim(($r['PRZONA'] ?? '').($r['PRSECT'] ?? '').($r['PRMANZ'] ?? '').($r['PRLOTE'] ?? '')) ?: null,
            'aviso' => $reciboId ? null : ($r['DINREM'] ?: null),
            'monto_actual' => $this->montoActual($r), 'monto_mora' => $r['DIPRAN'] ?? 0, 'fiestas' => $r['DIFIMO'] ?? 0,
            'interes' => $r['DIINMO'] ?? 0, 'multa' => $r['FMULTA'] ?? 0,
            'fecha' => $r['DIFECH'] ?? $r['FECTRIB'], 'fecha_tributo' => $r['FECTRIB'] ?? $r['DIFECH'],
            'estado' => $estado, 'origen' => $origen,
            'created_at' => $this->ahora, 'updated_at' => $this->ahora,
        ];
    }

    // ---------------------------------------------------------------- utilidades

    protected function siguientePeriodo(string $aaaamm): string
    {
        return \Illuminate\Support\Carbon::createFromFormat('Ym d', $aaaamm.' 01')->addMonthNoOverflow()->format('Ym');
    }

    protected function clave(array $r): string
    {
        return ($r['NCONTR'] ?? '').'|'.($r['PRZONA'] ?? '').'|'.($r['PRSECT'] ?? '').'|'.($r['PRMANZ'] ?? '').'|'.($r['PRLOTE'] ?? '');
    }

    protected function codigoTributo(array $r, string $p): string
    {
        return ($r[$p.'COD1'] ?? '').($r[$p.'COD2'] ?? '').($r[$p.'COD3'] ?? '').($r[$p.'COD4'] ?? '');
    }

    /** Tributo usado en movimientos pero que ya no está en CODIF: se crea inactivo. */
    protected function tributo(string $s, string $codigo): int
    {
        return $this->tributos[$codigo] ??= DB::table('tributos')->insertGetId([
            'sistema' => $s, 'codigo' => $codigo, 'nombre' => 'TRIBUTO '.$codigo, 'activo' => false,
            'created_at' => $this->ahora, 'updated_at' => $this->ahora,
        ]);
    }
}
