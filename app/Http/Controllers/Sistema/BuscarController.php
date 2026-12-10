<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Contribuyente;
use Illuminate\Http\Request;

/** Búsqueda de contribuyentes del sistema actual para los selectores. */
class BuscarController extends Controller
{
    public const PERMISOS = ['maestros.contribuyentes', 'maestros.inmuebles', 'maestros.cobros', 'movimientos.abonos', 'movimientos.cargos', 'consultas.estado_cuenta', 'consultas.recibos', 'registro.empresas'];

    public function contribuyentes(Request $request)
    {
        abort_unless($request->user()->canAny(self::PERMISOS), 403);
        $q = trim((string) $request->input('q'));

        return Contribuyente::delSistema()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('codigo', 'like', "{$q}%")->orWhere('nombre', 'like', "%{$q}%")->orWhere('dui', 'like', "%{$q}%")))
            ->orderBy('codigo')->limit(30)->get()
            ->map(fn ($c) => ['id' => $c->id, 'text' => $c->etiqueta]);
    }
}
