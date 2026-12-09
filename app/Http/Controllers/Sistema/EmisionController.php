<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Parametro;
use App\Services\EmisionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use RuntimeException;

/** Emisión de avisos de cobro: genera los cargos del mes (FACT800A) e imprime los avisos. */
class EmisionController extends Controller
{
    public function __construct(protected EmisionService $emision) {}

    public function index()
    {
        $p = Parametro::de();

        return view('backend.emision.index', ['p' => $p, 'previa' => $this->emision->vistaPrevia($p)]);
    }

    public function generar(Request $request): JsonResponse
    {
        $d = $request->validate(['fecha_emision' => ['required', 'date']], [], ['fecha_emision' => 'fecha de emisión']);

        try {
            $r = $this->emision->generar(Parametro::de(), Carbon::parse($d['fecha_emision']));
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => 1,
            'mensaje' => "Cargos de {$r['periodo']->translatedFormat('F Y')}: {$r['lineas']} líneas en {$r['inmuebles']} cuentas — $".number_format($r['monto'], 2),
        ]);
    }
}
