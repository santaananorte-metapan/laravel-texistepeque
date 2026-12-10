<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Cargo;
use App\Models\Cobro;
use App\Models\Contribuyente;
use App\Models\Inmueble;
use App\Models\Parametro;
use App\Models\TasaInteres;
use App\Services\CalculadoraCuenta;
use App\Services\CuentaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use RuntimeException;

/** Estado de cuenta del contribuyente y abono (cobro con recibo), como FACTP210 "Abonos al contribuyente". */
class CuentaController extends Controller
{
    public function __construct(protected CuentaService $cuentas) {}

    public function index(Request $request)
    {
        $c = Contribuyente::delSistema()->find($request->integer('contribuyente'));

        return view('backend.cuenta.index', [
            'contribuyente' => $c,
            'inmuebleId' => $request->integer('inmueble') ?: null,
            'puedeAbonar' => $request->user()->can('movimientos.abonos'),
            'siguiente' => CuentaService::siguienteRecibo(),
            'parametros' => Parametro::de(),
            'tasa' => TasaInteres::vigente(),
            'martes' => TasaInteres::proximoMartes(),
        ]);
    }

    public function inmuebles(Request $request): JsonResponse
    {
        $c = Contribuyente::delSistema()->findOrFail($request->integer('contribuyente_id'));

        return response()->json(Inmueble::where('contribuyente_id', $c->id)->orderBy('id')->get()
            ->map(fn ($i) => ['id' => $i->id, 'text' => $i->etiqueta])->values());
    }

    /**
     * Busca el expediente: Cta. Cte. del contribuyente (NCONTR, p. ej. A0002) o clave catastral del inmueble
     * (zona-sector-manzana-lote, p. ej. 38 3-01-192-0001/00; se ignoran espacios, guiones y barras).
     */
    public function expediente(Request $request): JsonResponse
    {
        $q = strtoupper(trim((string) $request->input('q')));
        abort_if($q === '', 422, 'Escriba el número de expediente.');
        $clave = preg_replace('/[^0-9A-Z]/', '', $q);

        $c = Contribuyente::delSistema()->where('codigo', $q)->first();
        $inmuebleId = null;
        if (! $c && $clave !== '') {
            $sql = "REPLACE(REPLACE(REPLACE(CONCAT(zona, sector, manzana, lote), ' ', ''), '-', ''), '/', '')";
            $encontrados = Inmueble::delSistema()->whereRaw("$sql LIKE ?", [$clave.'%'])->orderBy('id')->limit(2)->get();
            if ($encontrados->count() === 1) {
                $inmuebleId = $encontrados->first()->id;
                $c = Contribuyente::delSistema()->find($encontrados->first()->contribuyente_id);
            } elseif ($encontrados->count() > 1) {
                return response()->json(['message' => "La clave {$q} coincide con varios inmuebles: escríbala completa."], 422);
            }
        }
        if (! $c) {
            return response()->json(['message' => "No se encontró el expediente {$q}."], 404);
        }

        $inmuebles = Inmueble::where('contribuyente_id', $c->id)->orderBy('id')->get();
        $inmuebleId ??= $inmuebles->count() === 1 ? $inmuebles->first()->id : null;

        return response()->json([
            'contribuyente' => ['id' => $c->id, 'codigo' => $c->codigo, 'nombre' => $c->nombre, 'direccion' => $c->direccion],
            'inmuebles' => $inmuebles->map(fn ($i) => ['id' => $i->id, 'text' => $i->etiqueta])->values(),
            'inmueble_id' => $inmuebleId,
        ]);
    }

    protected function datos(Request $request): array
    {
        $d = $request->validate([
            'contribuyente_id' => ['required', 'integer'],
            'inmueble_id' => ['nullable', 'integer'],
            'fecha_pago' => ['required', 'date'],
            'hasta' => ['nullable', 'date_format:Y-m'],
            'numero' => ['nullable', 'integer', 'min:1'],
            'observacion' => ['nullable', 'string', 'max:200'],
        ], [], ['contribuyente_id' => 'contribuyente', 'fecha_pago' => 'fecha de interés', 'hasta' => 'pagar hasta', 'numero' => 'número de recibo']);

        $d['contribuyente'] = Contribuyente::delSistema()->findOrFail($d['contribuyente_id']);
        $d['inmueble_id'] = ! empty($d['inmueble_id']) ? Inmueble::where('contribuyente_id', $d['contribuyente']->id)->findOrFail($d['inmueble_id'])->id : null;
        $d['hasta'] = ! empty($d['hasta']) ? Carbon::createFromFormat('Y-m', $d['hasta'])->endOfMonth() : null;
        $d['fecha_pago'] = Carbon::parse($d['fecha_pago']);

        return $d;
    }

    public function calcular(Request $request): JsonResponse
    {
        $d = $this->datos($request);
        $calc = $this->cuentas->calcular($d['contribuyente'], $d['inmueble_id'], $d['hasta'], $d['fecha_pago']);
        $grupos = CalculadoraCuenta::agrupar($calc);
        $servicios = Cobro::with(['tributo', 'inmueble'])
            ->whereHas('inmueble', fn ($q) => $q->where('contribuyente_id', $d['contribuyente']->id))
            ->when($d['inmueble_id'], fn ($q) => $q->where('inmueble_id', $d['inmueble_id']))
            ->orderBy('inmueble_id')->orderBy('id')->get();
        $ultimos = Cargo::where('contribuyente_id', $d['contribuyente']->id)->where('estado', 'pagado')
            ->when($d['inmueble_id'], fn ($q) => $q->where('inmueble_id', $d['inmueble_id']))
            ->groupBy('inmueble_id', 'tributo_id')->selectRaw('inmueble_id, tributo_id, max(fecha_tributo) as hasta')->get()
            ->keyBy(fn ($x) => $x->inmueble_id.'|'.$x->tributo_id);

        return response()->json([
            'servicios' => view('backend.cuenta.servicios', compact('servicios', 'ultimos', 'calc'))->render(),
            'html' => view('backend.cuenta.tabla', compact('calc', 'grupos'))->render(),
            'total' => $calc['total'],
            'mandamiento' => route('pdf.mandamiento', array_filter([
                'contribuyente' => $d['contribuyente']->id, 'inmueble' => $d['inmueble_id'],
                'fecha' => $d['fecha_pago']->toDateString(), 'hasta' => $d['hasta']?->format('Y-m'),
            ])),
            'pdf' => route('pdf.estado-cuenta', array_filter([
                'contribuyente' => $d['contribuyente']->id, 'inmueble' => $d['inmueble_id'],
                'fecha' => $d['fecha_pago']->toDateString(), 'hasta' => $d['hasta']?->format('Y-m'),
            ])),
        ]);
    }

    public function abonar(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('movimientos.abonos'), 403);
        $d = $this->datos($request);

        try {
            $r = $this->cuentas->abonar($d['contribuyente'], $d['inmueble_id'], $d['hasta'], $d['fecha_pago'], $d['numero'] ?? null, $d['observacion'] ?? null);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => 1,
            'mensaje' => "Recibo No. {$r->numero} aplicado — $".number_format($r->total, 2),
            'abrir' => route('pdf.recibo', $r),
            'siguiente' => CuentaService::siguienteRecibo(),
        ]);
    }
}
