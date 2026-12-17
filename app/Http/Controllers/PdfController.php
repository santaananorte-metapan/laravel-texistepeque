<?php

namespace App\Http\Controllers;

use App\Models\Cargo;
use App\Models\Cobro;
use App\Models\Contribuyente;
use App\Models\Inmueble;
use App\Models\Parametro;
use App\Models\Recibo;
use App\Models\Solvencia;
use App\Services\AvisoService;
use App\Services\CalculadoraCuenta;
use App\Services\CuentaService;
use App\Services\InformeService;
use App\Support\NumeroALetras;
use App\Support\Sistema;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Impresiones: recibo, estado de cuenta, avisos de cobro e informes. */
class PdfController extends Controller
{
    protected function pdf(string $vista, array $datos, string $archivo, string $papel = 'letter', string $orientacion = 'portrait')
    {
        return Pdf::loadView($vista, $datos)->setPaper($papel, $orientacion)->stream($archivo.'.pdf');
    }

    public function recibo(Request $request, Recibo $recibo)
    {
        abort_unless($request->user()->canAny(['consultas.recibos', 'movimientos.abonos']), 403);
        $recibo->load(['contribuyente', 'usuario', 'cargos.tributo', 'cargos.inmueble']);
        $lineas = $recibo->cargos->groupBy(fn ($c) => $c->tributo_id.'|'.$c->fecha_tributo->year)->map(fn ($g) => [
            'tributo' => $g->first()->tributo, 'anio' => $g->first()->fecha_tributo->year,
            'desde' => $g->min('fecha_tributo'), 'hasta' => $g->max('fecha_tributo'), 'meses' => $g->count(),
            'monto' => $g->sum(fn ($c) => $c->monto), 'fiestas' => $g->sum('fiestas'),
        ])->sortBy(fn ($x) => $x['anio'].$x['tributo']?->codigo)->values();

        return $this->pdf('pdf.recibo', [
            'r' => $recibo, 'lineas' => $lineas, 'letras' => NumeroALetras::dolares($recibo->total),
            'inmuebles' => $recibo->cargos->pluck('inmueble')->filter()->unique('id'),
            'tituloDoc' => 'RECIBO DE PAGO No. '.$recibo->numero.' — '.mb_strtoupper(Sistema::nombre($recibo->sistema)),
        ], 'recibo-'.$recibo->numero);
    }

    public function estadoCuenta(Request $request, CuentaService $cuentas)
    {
        abort_unless($request->user()->canAny(['consultas.estado_cuenta', 'movimientos.abonos', 'maestros.cobros']), 403);
        $c = Contribuyente::delSistema()->findOrFail($request->integer('contribuyente'));
        $inm = $request->integer('inmueble') ? Inmueble::where('contribuyente_id', $c->id)->findOrFail($request->integer('inmueble')) : null;
        $fecha = Carbon::parse($request->input('fecha', today()));
        $hasta = $request->filled('hasta') ? Carbon::createFromFormat('Y-m', $request->input('hasta'))->endOfMonth() : null;
        $calc = $cuentas->calcular($c, $inm?->id, $hasta, $fecha);

        return $this->pdf('pdf.estado-cuenta', [
            'c' => $c, 'inmueble' => $inm, 'calc' => $calc, 'grupos' => CalculadoraCuenta::agrupar($calc),
            'inmuebles' => Inmueble::where('contribuyente_id', $c->id)->get(),
            'tituloDoc' => 'ESTADO DE CUENTA — '.mb_strtoupper(Sistema::nombre()),
        ], 'estado-cuenta-'.$c->codigo);
    }

    /**
     * Mandamiento de pago del expediente (Cta. Cte.): todos los servicios del inmueble/empresa con su periodo de cobro,
     * separados en años anteriores y año en curso, más fiestas (FCODFIESTA), interés (GECOIN) y multa (GECOMU).
     */
    public function mandamiento(Request $request, CuentaService $cuentas)
    {
        abort_unless($request->user()->canAny(['consultas.estado_cuenta', 'movimientos.abonos', 'maestros.cobros']), 403);
        $c = Contribuyente::delSistema()->findOrFail($request->integer('contribuyente'));
        $inm = $request->integer('inmueble') ? Inmueble::where('contribuyente_id', $c->id)->findOrFail($request->integer('inmueble')) : null;
        $fecha = Carbon::parse($request->input('fecha', today()));
        $hasta = $request->filled('hasta') ? Carbon::createFromFormat('Y-m', $request->input('hasta'))->endOfMonth() : null;
        $calc = $cuentas->calcular($c, $inm?->id, $hasta, $fecha);
        $lineas = collect($calc['lineas']);
        $bloque = fn ($ls) => $ls->groupBy(fn ($l) => $l['cargo']->inmueble_id.'|'.$l['cargo']->tributo_id)->map(fn ($g) => [
            'inmueble' => $g->first()['cargo']->inmueble,
            'tributo' => $g->first()['cargo']->tributo,
            'base' => (float) optional(Cobro::where('inmueble_id', $g->first()['cargo']->inmueble_id)->where('tributo_id', $g->first()['cargo']->tributo_id)->first())->base,
            'desde' => $g->min(fn ($l) => $l['cargo']->fecha_tributo),
            'hasta' => $g->max(fn ($l) => $l['cargo']->fecha_tributo),
            'meses' => $g->count(),
            'monto' => round($g->sum('monto'), 2),
        ])->sortBy(fn ($x) => $x['inmueble']?->id.'|'.$x['tributo']?->codigo)->values();
        $p = Parametro::de($c->sistema);

        return $this->pdf('pdf.mandamiento', [
            'c' => $c, 'calc' => $calc, 'fecha' => $fecha, 'p' => $p,
            'inmuebles' => $inm ? collect([$inm]) : Inmueble::where('contribuyente_id', $c->id)->get(),
            'periodos' => $bloque($lineas),
            'anteriores' => $bloque($lineas->filter(fn ($l) => $l['cargo']->fecha_tributo->year < $fecha->year)),
            'actual' => $bloque($lineas->filter(fn ($l) => $l['cargo']->fecha_tributo->year >= $fecha->year)),
            'tituloDoc' => 'MANDAMIENTO DE PAGO: TASAS — '.mb_strtoupper(Sistema::nombre($c->sistema)),
        ], 'mandamiento-'.$c->codigo);
    }

    /** Solvencia municipal o constancia (Solvencias y constancias → Imprimir). */
    public function solvencia(Request $request, Solvencia $solvencia)
    {
        abort_unless($request->user()->can('solvencias'), 403);
        $solvencia->load('usuario');
        $f = $solvencia->fecha;
        $dia = $f->day === 1 ? 'AL PRIMER DÍA' : 'A LOS '.NumeroALetras::convertir($f->day).' DÍAS';
        $dado = 'EN EL '.mb_strtoupper(config('texis.distrito')).', '.$dia.' DEL MES DE '.mb_strtoupper($f->locale('es')->monthName)
            .' DE '.NumeroALetras::convertir($f->year);

        return $this->pdf('pdf.solvencia', [
            's' => $solvencia, 'dado' => $dado,
            'sinEncabezado' => (bool) config('texis.solvencia.membrete'),
            'margen' => config('texis.solvencia.membrete') ? '45mm 22mm 16mm 22mm' : '16mm 22mm 16mm 22mm',
        ], $solvencia->folio);
    }

    /** Ficha de empresa (EMPRESAS.EXE → Especiales → Ficha de empresa / ficha por lote): una o un rango de códigos. */
    public function fichaEmpresa(Request $request)
    {
        abort_unless($request->user()->can('registro.empresas'), 403);
        $d = $request->validate(['desde' => 'required|regex:/^\d{5}\/\d{2}$/', 'hasta' => 'nullable|regex:/^\d{5}\/\d{2}$/']);
        $hasta = $d['hasta'] ?? $d['desde'];
        $empresas = Inmueble::where('sistema', Sistema::EMPRESAS)
            ->whereRaw("concat(zona, sector, manzana) between ? and ?", [$d['desde'], $hasta])
            ->with(['contribuyente', 'bases.tributo', 'traspasos' => fn ($q) => $q->latest('fecha'), 'traslados' => fn ($q) => $q->latest('fecha')])
            ->orderBy('zona')->orderBy('sector')->limit(500)->get();
        abort_if($empresas->isEmpty(), 404, 'No hay empresas en ese rango de códigos.');

        return $this->pdf('pdf.ficha-empresa', ['empresas' => $empresas, 'sinEncabezado' => true, 'tituloDoc' => 'Ficha de empresa'],
            'ficha-empresa-'.str_replace('/', '-', $d['desde']));
    }

    /** Avisos de cobro del mes en el formato del sistema anterior (preimpreso de dos copias o simple). */
    public function avisos(Request $request, AvisoService $servicio)
    {
        abort_unless($request->user()->can('procesos.emision'), 403);
        $d = $request->validate([
            'mes' => 'required|date_format:Y-m', 'desde' => 'nullable|string|max:5', 'hasta' => 'nullable|string|max:5',
            'fecha_emision' => 'nullable|date', 'fecha_pago' => 'nullable|date', 'formato' => 'nullable|in:preimpreso,simple',
        ]);
        $p = Parametro::de();
        $mes = Carbon::createFromFormat('Y-m-d', $d['mes'].'-01');
        $emision = Carbon::parse($d['fecha_emision'] ?? today());
        $fechaPago = Carbon::parse($d['fecha_pago'] ?? $emision->copy()->addDays($p->dias_pago));
        $formato = $d['formato'] ?? config('texis.aviso.formato');
        $ctx = $servicio->contexto($mes, $emision, $fechaPago);

        $paginas = [];
        foreach ($servicio->avisos($mes, $d['desde'] ?? null, $d['hasta'] ?? null, $emision) as $a) {
            array_push($paginas, ...$servicio->paginas($a, $formato, $ctx));
        }
        $papel = config("texis.aviso.$formato");

        return Pdf::loadView('pdf.avisos', [
            'paginas' => $paginas, 'ancho' => $papel['ancho'], 'alto' => $papel['alto'],
            'sup' => config('texis.aviso.margen_superior'), 'izq' => config('texis.aviso.margen_izquierdo'),
        ])->setPaper([0, 0, $papel['ancho'] * 72, $papel['alto'] * 72])->stream('avisos-'.$d['mes'].'.pdf');
    }

    public function informe(Request $request, InformeService $informes, string $informe)
    {
        abort_unless(\App\Http\Controllers\Sistema\InformesController::puede($informe), 403);
        if ($informes->esRegistro($informe)) {
            session(['sistema' => Sistema::EMPRESAS]);
        }
        $datos = $informes->generar($informe, $request->all());

        return $this->pdf('pdf.informe', $datos + ['tituloDoc' => $datos['titulo']], $informe, 'letter', $datos['orientacion'] ?? 'portrait');
    }
}
