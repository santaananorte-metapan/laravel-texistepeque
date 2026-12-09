<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Contribuyente;
use App\Models\Inmueble;
use App\Models\Parametro;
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
            'siguiente' => CuentaService::siguienteRecibo(\App\Support\Sistema::actual()),
            'parametros' => Parametro::de(),
        ]);
    }

    public function inmuebles(Request $request): JsonResponse
    {
        $c = Contribuyente::delSistema()->findOrFail($request->integer('contribuyente_id'));

        return response()->json(Inmueble::where('contribuyente_id', $c->id)->orderBy('id')->get()
            ->map(fn ($i) => ['id' => $i->id, 'text' => $i->etiqueta])->values());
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
        ], [], ['contribuyente_id' => 'contribuyente', 'fecha_pago' => 'fecha de pago', 'hasta' => 'pagar hasta', 'numero' => 'número de recibo']);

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

        return response()->json([
            'html' => view('backend.cuenta.tabla', compact('calc', 'grupos'))->render(),
            'total' => $calc['total'],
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
            'siguiente' => CuentaService::siguienteRecibo($r->sistema),
        ]);
    }
}
