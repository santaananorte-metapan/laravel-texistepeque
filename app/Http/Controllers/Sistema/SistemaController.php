<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Support\Sistema;

/** Cambia entre Inmuebles (FACTURAR) y Empresas (FACTUEMP), como los dos programas del sistema anterior. */
class SistemaController extends Controller
{
    public function cambiar(string $sistema)
    {
        abort_unless(isset(Sistema::NOMBRES[$sistema]), 404);
        session(['sistema' => $sistema]);

        // Las fichas son de un sistema: al cambiar se vuelve al inicio
        $anterior = url()->previous();

        $volver = str_contains($anterior, '/admin/') && ! str_contains($anterior, '/admin/contribuyentes/')
            && ! str_contains($anterior, '/admin/inmuebles/') && ! str_contains($anterior, '/admin/sistema/');

        return $volver ? redirect()->to($anterior) : redirect()->route('admin.inicio');
    }
}
