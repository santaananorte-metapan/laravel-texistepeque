<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Services\SaldosService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

/**
 * UTILIDADES del sistema anterior: respaldo de archivos, visualización e indexamiento; y ESPECIALES → actualización de saldos.
 */
class UtilidadesController extends Controller
{
    /** Tablas del sistema que se pueden visualizar y reindexar. */
    public const TABLAS = [
        'contribuyentes' => 'Contribuyentes', 'inmuebles' => 'Inmuebles / empresas', 'cobros' => 'Cobros', 'cargos' => 'Cargos (cuenta corriente)',
        'recibos' => 'Recibos', 'tributos' => 'Tributos', 'tarifas_variables' => 'Tarifas variables', 'tablas' => 'Tablas', 'parametros' => 'Parámetros',
        'bases_imponibles' => 'Bases imponibles', 'codigos_empresa' => 'Códigos del registro', 'traspasos' => 'Traspasos', 'traslados' => 'Traslados',
    ];

    protected function carpeta(): string
    {
        $c = storage_path('app/respaldos');
        File::ensureDirectoryExists($c);

        return $c;
    }

    public function index()
    {
        $respaldos = collect(File::files($this->carpeta()))->filter(fn ($f) => $f->getExtension() === 'sql')
            ->sortByDesc(fn ($f) => $f->getMTime())->take(15)
            ->map(fn ($f) => ['nombre' => $f->getFilename(), 'tamano' => $f->getSize(), 'fecha' => date('d/m/Y H:i', $f->getMTime())])->values();
        $conteos = collect(self::TABLAS)->map(fn ($t, $k) => ['titulo' => $t, 'filas' => DB::table($k)->count()]);

        return view('backend.utilidades.index', ['respaldos' => $respaldos, 'tablas' => $conteos]);
    }

    /** Ruta de mysqldump: MYSQLDUMP_PATH en .env o la instalación de MySQL de Laragon. */
    protected function mysqldump(): ?string
    {
        if ($p = env('MYSQLDUMP_PATH')) {
            return is_file($p) ? $p : null;
        }
        $candidatos = glob('C:/laragon/bin/mysql/*/bin/mysqldump.exe') ?: [];
        rsort($candidatos);

        return $candidatos[0] ?? (trim((string) @shell_exec('command -v mysqldump')) ?: null);
    }

    public function respaldar(Request $request)
    {
        $bin = $this->mysqldump();
        if (! $bin) {
            return back()->with('error', 'No se encontró mysqldump. Indique su ruta en MYSQLDUMP_PATH del archivo .env.');
        }
        $cfg = config('database.connections.'.config('database.default'));
        $archivo = $this->carpeta().'/texis_'.date('Ymd_His').'.sql';
        $p = new Process([$bin, '--host='.$cfg['host'], '--port='.$cfg['port'], '--user='.$cfg['username'],
            '--single-transaction', '--routines', '--default-character-set=utf8mb4', '--result-file='.$archivo, $cfg['database']],
            // En Windows el proceso necesita las variables del sistema (SystemRoot) para abrir sockets
            null, array_merge(getenv(), ['SystemRoot' => getenv('SystemRoot') ?: 'C:\Windows', 'MYSQL_PWD' => (string) $cfg['password']]));
        $p->setTimeout(600)->run();
        if (! $p->isSuccessful() || ! is_file($archivo) || filesize($archivo) === 0) {
            @unlink($archivo);

            return back()->with('error', 'No se pudo generar el respaldo: '.trim($p->getErrorOutput()));
        }
        activity('utilidades')->causedBy($request->user())->log('Respaldo de la base de datos: '.basename($archivo));

        return back()->with('success', 'Respaldo generado: '.basename($archivo).'. Descárguelo y guárdelo fuera de este equipo.');
    }

    public function descargar(string $archivo)
    {
        abort_unless(preg_match('/^texis_\d{8}_\d{6}\.sql$/', $archivo), 404);
        $ruta = $this->carpeta().'/'.$archivo;
        abort_unless(is_file($ruta), 404);

        return response()->download($ruta);
    }

    /** Visualización: hojear una tabla en solo lectura (como el BROWSE del sistema anterior). */
    public function ver(Request $request, string $tabla)
    {
        abort_unless(isset(self::TABLAS[$tabla]), 404);
        $columnas = Schema::getColumnListing($tabla);
        $buscar = trim((string) $request->query('buscar'));
        $filas = DB::table($tabla)
            ->when($buscar !== '', function ($q) use ($columnas, $buscar) {
                $texto = array_values(array_intersect($columnas, ['codigo', 'nombre', 'direccion', 'clave', 'numero', 'nit', 'descripcion', 'zona', 'sector']));
                $q->where(fn ($w) => collect($texto)->each(fn ($c) => $w->orWhere($c, 'like', "%{$buscar}%")));
            })
            ->orderBy('id')->paginate(50)->withQueryString();

        return view('backend.utilidades.ver', ['tabla' => $tabla, 'titulo' => self::TABLAS[$tabla], 'columnas' => $columnas, 'filas' => $filas, 'buscar' => $buscar]);
    }

    /** Indexamiento: reconstruye índices y estadísticas de las tablas (equivale a REINDEX/PACK). */
    public function indexar(Request $request)
    {
        $res = [];
        foreach (array_keys(self::TABLAS) as $t) {
            DB::statement("analyze table `{$t}`");
            DB::select("optimize table `{$t}`");
            $res[] = $t;
        }
        activity('utilidades')->causedBy($request->user())->log('Indexamiento de tablas: '.implode(', ', $res));

        return back()->with('success', 'Índices reconstruidos en '.count($res).' tablas.');
    }

    /** ESPECIALES → Actualización de saldos. */
    public function saldos(Request $request, SaldosService $saldos)
    {
        if ($request->boolean('previa')) {
            // Detalle de lo que cambiaría, en Excel, para revisarlo antes de aplicar
            $archivo = tempnam(sys_get_temp_dir(), 'saldos');
            $saldos->excelDiferencias($archivo);

            return response()->download($archivo, 'revision_saldos_'.date('Ymd_His').'.xlsx')->deleteFileAfterSend();
        }
        $r = $saldos->actualizar();
        activity('utilidades')->causedBy($request->user())->withProperties($r)->log('Actualización de saldos');

        return back()->with('success', "Saldos actualizados: {$r['inmuebles']} inmuebles/empresas y {$r['contribuyentes']} contribuyentes cambiaron.");
    }
}
