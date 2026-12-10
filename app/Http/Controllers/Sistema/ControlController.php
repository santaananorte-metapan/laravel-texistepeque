<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Cargo;
use App\Models\Contribuyente;
use App\Models\Inmueble;
use App\Models\Recibo;
use App\Support\Sistema;
use Illuminate\Support\Facades\Auth;

class ControlController extends Controller
{
    /** A dónde va cada usuario al entrar, según su rol. */
    public function inicio()
    {
        $user = Auth::user();
        if ($user->can('sidebar.inicio')) {
            return redirect()->route('admin.panel');
        }
        if ($user->can('registro.empresas')) {
            return redirect('admin/catalogo/empresas');
        }
        if ($user->can('sidebar.roles.y.permisos')) {
            return redirect()->route('admin.roles.index');
        }

        return redirect()->route('admin.sin.permisos');
    }

    /** Manuales del sistema (resources/manuales), para todos los usuarios: se abren en el navegador. */
    public function manual(string $manual)
    {
        $archivos = ['ciclo-completo' => 'Ciclo completo de TexisControl, paso a paso.pdf', 'manual-de-usuario' => 'Manual de usuario - TexisControl.pdf'];
        abort_unless(isset($archivos[$manual]), 404);

        return response()->file(resource_path("manuales/{$manual}.pdf"), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$archivos[$manual].'"',
        ]);
    }

    public function sinPermiso()
    {
        return view('errors.sin-permisos');
    }

    /** Resumen del sistema actual (Inmuebles o Empresas). */
    public function panel()
    {
        $tarjetas = [];
        $dinero = fn ($v) => '$'.number_format((float) $v, 2);
        $t = fn ($valor, $titulo, $color, $pie, $iconoPie = 'fas fa-chart-bar', $url = null) => compact('valor', 'titulo', 'color', 'pie', 'iconoPie', 'url');

        $aplicados = fn () => Recibo::delSistema()->where('estado', 'aplicado');
        $dia = $aplicados()->whereDate('fecha', today())->sum('total');
        $mes = $aplicados()->whereBetween('fecha', [now()->startOfMonth()->toDateString(), today()->toDateString()])->sum('total');
        $anio = $aplicados()->whereBetween('fecha', [now()->startOfYear()->toDateString(), today()->toDateString()]);
        $pend = Cargo::delSistema()->where('estado', 'pendiente');
        $morosos = (clone $pend)->distinct('contribuyente_id')->count('contribuyente_id');

        $tarjetas[] = $t($dinero($dia), 'Ingreso del día', 'verde', $aplicados()->whereDate('fecha', today())->count().' recibos', 'fas fa-signal', url('admin/catalogo/recibos'));
        $tarjetas[] = $t($dinero($mes), 'Ingreso del mes', 'celeste', ucfirst(now()->translatedFormat('F Y')), 'fas fa-chart-bar', url('admin/catalogo/recibos'));
        $tarjetas[] = $t($dinero((clone $anio)->sum('total')), 'Ingreso del año', 'rosa', (clone $anio)->count().' recibos', 'fas fa-chart-bar', url('admin/catalogo/recibos'));
        $tarjetas[] = $t($dinero((clone $pend)->sum(\DB::raw('monto_actual + monto_mora + fiestas'))), 'Saldo pendiente', 'naranja', number_format($morosos).' contribuyentes con deuda', 'fas fa-signal', url('admin/catalogo/contribuyentes'));
        $tarjetas[] = $t(number_format(Contribuyente::delSistema()->where('activo', true)->count()), 'Contribuyentes', 'azul', 'Activos', 'fas fa-chart-bar', url('admin/catalogo/contribuyentes'));
        $tarjetas[] = $t(number_format(Inmueble::delSistema()->where('activo', true)->count()), Sistema::nombre(), 'celeste', 'Activos', 'fas fa-chart-bar', url('admin/catalogo/inmuebles'));

        return view('backend.panel', compact('tarjetas'));
    }
}
