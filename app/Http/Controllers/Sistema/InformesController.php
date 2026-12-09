<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\CodigoEmpresa;
use App\Models\Tributo;
use App\Services\InformeService;
use App\Support\Sistema;
use Illuminate\Http\Request;

/** Consultas e informes: se eligen por grupo como en el sistema anterior y salen en pantalla o en PDF. */
class InformesController extends Controller
{
    /** Informes que el usuario puede abrir, agrupados. */
    public static function disponibles(): array
    {
        $u = auth()->user();
        $grupos = [];
        foreach (InformeService::DEFINICIONES as $clave => [$titulo, $grupo, $params]) {
            $permitido = $grupo === InformeService::REGISTRO ? $u->can('registro.empresas') : $u->can('informes');
            if ($permitido) {
                $grupos[$grupo][$clave] = ['titulo' => $titulo, 'params' => $params];
            }
        }

        return $grupos;
    }

    public static function puede(string $informe): bool
    {
        $grupo = InformeService::DEFINICIONES[$informe][1] ?? null;

        return $grupo !== null && auth()->user()->can($grupo === InformeService::REGISTRO ? 'registro.empresas' : 'informes');
    }

    public function index(Request $request)
    {
        $grupos = self::disponibles();
        abort_if(! $grupos, 403);
        $emp = Sistema::EMPRESAS;

        return view('backend.informes.index', [
            'grupos' => $grupos,
            'grupo' => $request->query('grupo'),
            'tributos' => Tributo::opciones(),
            'impuestos' => Tributo::opciones($emp, true),
            'actividades' => CodigoEmpresa::opciones('actividad'),
        ]);
    }

    /** Informe en pantalla (la "P" del sistema anterior). */
    public function ver(Request $request, InformeService $informes, string $informe)
    {
        abort_unless(self::puede($informe), 403);
        if ($informes->esRegistro($informe)) {
            session(['sistema' => Sistema::EMPRESAS]);
        }
        $datos = $informes->generar($informe, $request->query());

        return view('backend.informes.ver', $datos + ['params' => $request->query()]);
    }
}
