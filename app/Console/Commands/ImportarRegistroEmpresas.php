<?php

namespace App\Console\Commands;

use App\Support\Dbf;
use App\Support\Sistema;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Importa el registro de empresas (EMPRESAS.EXE) a las empresas y propietarios del sistema de facturación (sistema E).
 *   EMPRESAS\MUN02131 → urbano      EMPRESRU\MUN02132 → rural
 * Tablas: TAB (códigos), COD (impuestos), CON (propietarios), EMP (empresas), SER (base imponible), TRP (traspasos), TRL (traslados).
 * Las empresas y propietarios que ya existen en facturación se completan; los que faltan se crean.
 */
class ImportarRegistroEmpresas extends Command
{
    protected $signature = 'texis:importar-empresas
        {ruta? : Carpeta ALCALDIA (por defecto TEXIS_DATOS en .env)}
        {--fresco : Borra el registro ya importado (bases imponibles, traspasos, traslados y códigos) antes de importar}';

    protected $description = 'Importa el registro de empresas (datos del negocio, base imponible, traspasos y traslados)';

    public const AREAS = ['U' => 'EMPRESAS/MUN02131/%s02131.DBF', 'R' => 'EMPRESRU/MUN02132/%s02132.DBF'];

    protected const S = Sistema::EMPRESAS;

    protected string $ruta;

    protected string $ahora;

    /** @var array<string, int> */
    protected array $contribuyentes = [];

    /** @var array<string, int> */
    protected array $tributos = [];

    /** @var array<string, int> zona+sector+manzana+lote => id */
    protected array $empresas = [];

    public function handle(): int
    {
        $this->ruta = rtrim((string) ($this->argument('ruta') ?: config('texis.datos')), '\\/').'/';
        foreach (self::AREAS as $patron) {
            if (! is_file($this->archivo($patron, 'EMP'))) {
                $this->error('No se encontró '.$this->archivo($patron, 'EMP'));

                return self::FAILURE;
            }
        }
        if (DB::table('bases_imponibles')->exists() || DB::table('codigos_empresa')->exists()) {
            if (! $this->option('fresco')) {
                $this->error('El registro de empresas ya fue importado. Use --fresco para importarlo de nuevo (se pierden los cambios hechos en el registro web).');

                return self::FAILURE;
            }
            foreach (['traspasos', 'traslados', 'bases_imponibles', 'codigos_empresa'] as $t) {
                DB::table($t)->delete();
            }
        }

        $this->ahora = now()->toDateTimeString();
        DB::disableQueryLog();
        $this->info('== Registro de empresas');

        DB::transaction(function () {
            $this->tributos = DB::table('tributos')->where('sistema', self::S)->pluck('id', 'codigo')->all();
            $this->contribuyentes = DB::table('contribuyentes')->where('sistema', self::S)->pluck('id', 'codigo')->mapWithKeys(fn ($id, $c) => [mb_strtoupper($c) => $id])->all();
            $this->empresas = DB::table('inmuebles')->where('sistema', self::S)->orderBy('id')->get(['id', 'zona', 'sector', 'manzana', 'lote'])
                ->reverse()->mapWithKeys(fn ($r) => [trim($r->zona.$r->sector.$r->manzana.$r->lote) => $r->id])->all();

            foreach (self::AREAS as $area => $patron) {
                $this->line("  -- ".($area === 'U' ? 'Urbano' : 'Rural'));
                $this->codigos($area, $patron);
                $this->impuestos($area, $patron);
                $this->propietarios($patron);
                $this->empresasDe($area, $patron);
                $this->bases($patron);
                $this->traspasos($patron);
                $this->traslados($patron);
            }
        });
        $this->info('Registro de empresas importado.');

        return self::SUCCESS;
    }

    protected function archivo(string $patron, string $tabla): string
    {
        return $this->ruta.sprintf($patron, $tabla);
    }

    /** @return iterable<array> */
    protected function filas(string $patron, string $tabla): iterable
    {
        $f = $this->archivo($patron, $tabla);

        return is_file($f) ? (new Dbf($f))->filas() : [];
    }

    protected function clave(array $r): string
    {
        return trim(($r['EMZONA'] ?? '').($r['EMSECT'] ?? '').($r['EMMANZ'] ?? '').($r['EMLOTE'] ?? ''));
    }

    protected function codigos(string $area, string $patron): void
    {
        $filas = [];
        foreach ($this->filas($patron, 'TAB') as $r) {
            $c = trim((string) $r['TACODI']);
            if ($c === '' || strlen($c) < 3 || isset($filas[$c])) {
                continue;   // "18" es un duplicado mal digitado de "018"
            }
            $filas[$c] = ['area' => $area, 'codigo' => $c, 'descripcion' => $r['TADESC'] ?? '', 'reducida' => $r['TADRED'],
                'created_at' => $this->ahora, 'updated_at' => $this->ahora];
        }
        DB::table('codigos_empresa')->insert(array_values($filas));
        $this->line('  Códigos: '.count($filas));
    }

    /** Impuestos (COD): marca la tabla de tarifas de los variables y crea los que no estén en facturación. */
    protected function impuestos(string $area, string $patron): void
    {
        $nuevos = 0;
        foreach ($this->filas($patron, 'COD') as $r) {
            $codigo = $r['CDCOD1'].$r['CDCOD2'].$r['CDCOD3'].$r['CDCOD4'];
            if (! isset($this->tributos[$codigo])) {
                $this->tributos[$codigo] = DB::table('tributos')->insertGetId([
                    'sistema' => self::S, 'codigo' => $codigo, 'nombre' => $r['CDDNOR'] ?? $codigo, 'nombre_corto' => $r['CDDRED'],
                    'unidad' => $r['CDUMED'], 'tarifa' => $r['CDTARI'] ?? 0, 'tarifa_anterior' => $r['CDTARA'] ?? 0,
                    // El rural usa una codificación antigua (1112xxxx) con los mismos nombres: se guarda inactiva para no duplicar listas
                    'tipo_cobro' => $r['CDTCON'], 'forma_cobro' => $r['CDTCOB'], 'activo' => $area === 'U',
                    'created_at' => $this->ahora, 'updated_at' => $this->ahora,
                ]);
                $nuevos++;
            }
            if ($r['FTABLA']) {
                DB::table('tributos')->where('id', $this->tributos[$codigo])->update(['tabla_variable' => $r['FTABLA']]);
            }
        }
        $this->line('  Impuestos nuevos: '.$nuevos);
    }

    protected function propietarios(string $patron): void
    {
        $nuevos = $completados = 0;
        foreach ($this->filas($patron, 'CON') as $r) {
            $codigo = mb_strtoupper(trim((string) $r['COCCTE']));
            if ($codigo === '') {
                continue;
            }
            $datos = ['tipo_comerciante' => $r['COTIPC'], 'matricula_comerciante' => $r['COMATR']];
            if (isset($this->contribuyentes[$codigo])) {
                $actual = DB::table('contribuyentes')->find($this->contribuyentes[$codigo]);
                foreach (['nit' => 'CONIT', 'direccion' => 'CODIRE'] as $campo => $dbf) {
                    if (! $actual->{$campo} && $r[$dbf]) {
                        $datos[$campo] = $r[$dbf];
                    }
                }
                if ($datos = array_filter($datos, fn ($v) => $v !== null)) {
                    DB::table('contribuyentes')->where('id', $actual->id)->update($datos);
                }
                $completados++;

                continue;
            }
            $this->contribuyentes[$codigo] = DB::table('contribuyentes')->insertGetId($datos + [
                'sistema' => self::S, 'codigo' => $codigo, 'nombre' => $r['CONOMB'] ?: 'SIN NOMBRE ('.$codigo.')',
                'nit' => $r['CONIT'], 'direccion' => $r['CODIRE'], 'telefono' => $r['COTELE'] ? (string) $r['COTELE'] : null,
                'fecha_ingreso' => $r['COFUPA'] ?? null, 'activo' => true, 'created_at' => $this->ahora, 'updated_at' => $this->ahora,
            ]);
            $nuevos++;
        }
        $this->line("  Propietarios: {$completados} completados, {$nuevos} nuevos");
    }

    protected function empresasDe(string $area, string $patron): void
    {
        $nuevas = $completadas = 0;
        $otroDueno = [];
        foreach ($this->filas($patron, 'EMP') as $r) {
            $clave = $this->clave($r);
            $dueno = mb_strtoupper(trim((string) $r['COCCTE']));
            if ($clave === '' || $dueno === '') {
                continue;
            }
            $catastral = trim(($r['PRZONA'] ?? '').($r['PRSECT'] ?? '').($r['PRMANZ'] ?? '').($r['PRLOTE'] ?? ''));
            $datos = [
                'nit' => $r['EMNIT'], 'matricula' => $r['EMMATR'], 'lleva_contabilidad' => in_array($r['EMCONTB'], ['S', 'N']) ? $r['EMCONTB'] : null,
                'registro_iva' => in_array($r['EMIVA'], [null, '-', '00000-0'], true) ? null : $r['EMIVA'],
                'telefono' => $r['EMTELE'], 'zona_empresa' => $r['EMZONA1'], 'representante_legal' => $r['EMNREPL'],
                'auditor' => $r['EMAUDI'], 'telefono_auditor' => strlen((string) $r['EMTELA']) > 1 ? $r['EMTELA'] : null,
                'propietario_inmueble' => $r['PRNOMB'], 'codigo_catastral' => $catastral !== '' && trim($catastral, '0-/ ') !== '' ? $catastral : null,
                'actividad_general' => $r['EMACTG'], 'actividad_especifica' => $r['EMACTE'], 'giro' => $r['EMGIRO'],
                'observaciones' => $r['EMOBSER'], 'updated_at' => $this->ahora,
            ];
            if (isset($this->empresas[$clave])) {
                $actual = DB::table('inmuebles')->find($this->empresas[$clave]);
                foreach (['nombre' => 'EMNOMB', 'direccion' => 'EMDIRE'] as $campo => $dbf) {
                    if (! $actual->{$campo} && $r[$dbf]) {
                        $datos[$campo] = $r[$dbf];
                    }
                }
                if (! $actual->urbano_rural) {
                    $datos['urbano_rural'] = $area;
                }
                DB::table('inmuebles')->where('id', $actual->id)->update($datos);
                if (($this->contribuyentes[$dueno] ?? null) !== $actual->contribuyente_id) {
                    $otroDueno[] = $clave;
                }
                $completadas++;

                continue;
            }
            $this->empresas[$clave] = DB::table('inmuebles')->insertGetId($datos + [
                'sistema' => self::S, 'contribuyente_id' => $this->contribuyentes[$dueno] ?? $this->propietarioFaltante($dueno),
                'zona' => $r['EMZONA'] ?? '', 'sector' => $r['EMSECT'] ?? '', 'manzana' => $r['EMMANZ'] ?? '', 'lote' => $r['EMLOTE'] ?? '',
                'nombre' => $r['EMNOMB'], 'direccion' => $r['EMDIRE'], 'urbano_rural' => $area,
                'mes_alta' => $r['PMES'], 'anio_alta' => $r['PANO'], 'activo' => true, 'created_at' => $this->ahora,
            ]);
            $nuevas++;
        }
        $this->line("  Empresas: {$completadas} completadas, {$nuevas} nuevas");
        if ($otroDueno) {
            $this->warn('  Con otro propietario en facturación (se dejó el de facturación): '.implode(', ', $otroDueno));
        }
    }

    protected function propietarioFaltante(string $codigo): int
    {
        return $this->contribuyentes[$codigo] = DB::table('contribuyentes')->insertGetId([
            'sistema' => self::S, 'codigo' => $codigo, 'nombre' => 'SIN NOMBRE ('.$codigo.')', 'activo' => false,
            'created_at' => $this->ahora, 'updated_at' => $this->ahora,
        ]);
    }

    protected function bases(string $patron): void
    {
        $filas = [];
        $omitidas = 0;
        foreach ($this->filas($patron, 'SER') as $r) {
            $emp = $this->empresas[$this->clave($r)] ?? null;
            $trib = $this->tributos[$r['SECODI']] ?? null;
            if (! $emp || ! $trib || ! $r['SEANO1']) {
                $omitidas++;

                continue;
            }
            $filas[$emp.'-'.$trib.'-'.$r['SEANO1']] = [
                'inmueble_id' => $emp, 'tributo_id' => $trib, 'anio' => (int) $r['SEANO1'],
                'base' => $r['SEUNID'] ?? 0, 'base_total' => $r['SEBASE'] ?? 0, 'deducciones' => $r['SEDEDU'] ?? 0,
                'created_at' => $this->ahora, 'updated_at' => $this->ahora,
            ];
        }
        foreach (array_chunk(array_values($filas), 500) as $lote) {
            DB::table('bases_imponibles')->insert($lote);
        }
        $this->line('  Bases imponibles: '.count($filas).($omitidas ? " ({$omitidas} sin empresa o impuesto, omitidas)" : ''));
    }

    protected function traspasos(string $patron): void
    {
        $n = 0;
        foreach ($this->filas($patron, 'TRP') as $r) {
            $emp = $this->empresas[$this->clave($r)] ?? null;
            if (! $emp) {
                continue;
            }
            $codigo = mb_strtoupper(trim((string) $r['TRPROP']));
            $anterior = $this->contribuyentes[$codigo] ?? null;
            DB::table('traspasos')->insert([
                'inmueble_id' => $emp, 'anterior_id' => $anterior,
                'nuevo_id' => DB::table('inmuebles')->where('id', $emp)->value('contribuyente_id'),
                'anterior_codigo' => $codigo ?: null,
                'anterior_nombre' => $anterior ? DB::table('contribuyentes')->where('id', $anterior)->value('nombre') : null,
                'fecha' => $r['TRFECH'], 'numero' => $r['TRNUME'] ?: null, 'created_at' => $this->ahora, 'updated_at' => $this->ahora,
            ]);
            $n++;
        }
        $this->line('  Traspasos: '.$n);
    }

    protected function traslados(string $patron): void
    {
        $n = 0;
        foreach ($this->filas($patron, 'TRL') as $r) {
            $emp = $this->empresas[$this->clave($r)] ?? null;
            if (! $emp) {
                continue;
            }
            DB::table('traslados')->insert([
                'inmueble_id' => $emp, 'direccion_anterior' => $r['TLDIRE'],
                'direccion_nueva' => DB::table('inmuebles')->where('id', $emp)->value('direccion'),
                'fecha' => $r['TLFECH'], 'numero' => $r['TLNUME'] ?: null, 'created_at' => $this->ahora, 'updated_at' => $this->ahora,
            ]);
            $n++;
        }
        $this->line('  Traslados: '.$n);
    }
}
