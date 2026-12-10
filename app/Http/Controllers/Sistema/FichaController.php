<?php

namespace App\Http\Controllers\Sistema;

use App\Catalogos\Catalogo;
use App\Http\Controllers\Controller;
use App\Models\Cargo;
use App\Models\CodigoEmpresa;
use App\Models\Contribuyente;
use App\Models\Inmueble;
use App\Models\Tabla;
use App\Support\Sistema;

/** Fichas: datos de un registro y, en pestañas, los catálogos que dependen de él. */
class FichaController extends Controller
{
    protected function pestanas(array $lista): array
    {
        $r = [];
        foreach ($lista as $titulo => [$slug, $params]) {
            $c = Catalogo::crear($slug, $params);
            if ($c->permitido()) {
                $r[$titulo] = $c;
            }
        }

        return $r;
    }

    /** Las fichas solo se abren en el sistema al que pertenece el registro. */
    protected function mismoSistema(string $sistema): void
    {
        if ($sistema !== Sistema::actual()) {
            session(['sistema' => $sistema]);
        }
    }

    protected static function dinero(?float $v): string
    {
        return $v === null ? '' : '$'.number_format($v, 2);
    }

    public function contribuyente(Contribuyente $contribuyente)
    {
        $c = $contribuyente;
        $this->mismoSistema($c->sistema);
        $colonia = $c->colonia ? Tabla::delSistema()->where('codigo', $c->colonia)->value('descripcion') : null;
        $pend = Cargo::where('contribuyente_id', $c->id)->where('estado', 'pendiente')->selectRaw('count(*) n, sum(monto_actual + monto_mora + fiestas) t, min(fecha_tributo) d')->first();
        $pago = fn ($r, $f, $m) => $r ? "No. {$r} — ".$f?->format('d/m/Y').' — '.self::dinero($m) : null;

        $datos = [
            'Cta. Cte.' => $c->codigo, 'Cédula / DUI' => $c->dui, 'NIT' => $c->nit, 'Teléfono' => $c->telefono,
            'Dirección' => $c->direccion, 'Colonia / zona' => trim($c->colonia.' '.$colonia),
            'Saldo pendiente' => $pend->n ? self::dinero((float) $pend->t)." ({$pend->n} cargos desde ".\Illuminate\Support\Carbon::parse($pend->d)->format('m/Y').')' : 'Solvente',
            'Último pago' => $pago($c->ultimo_recibo, $c->fecha_ultimo_pago, $c->monto_ultimo_pago),
            'Pago anterior' => $pago($c->recibo_anterior_1, $c->fecha_anterior_1, $c->monto_anterior_1),
            'Pago anterior 2' => $pago($c->recibo_anterior_2, $c->fecha_anterior_2, $c->monto_anterior_2),
            'Fecha de ingreso' => $c->fecha_ingreso?->format('d/m/Y'),
            'Estado' => $c->activo ? 'Activo' : 'Inactivo',
        ];
        $botones = [];
        if (auth()->user()->canAny(['consultas.estado_cuenta', 'movimientos.abonos', 'maestros.cobros'])) {
            $botones[] = ['titulo' => 'Estado de cuenta / abono', 'icono' => 'fas fa-file-invoice-dollar', 'url' => route('admin.cuenta.index', ['contribuyente' => $c->id])];
        }

        return view('backend.fichas.ficha', [
            'titulo' => $c->codigo.' — '.$c->nombre,
            'subtitulo' => 'Contribuyente de '.Sistema::nombre($c->sistema),
            'volver' => route('admin.catalogo', 'contribuyentes'),
            'principal' => Catalogo::crear('contribuyentes'),
            'registro' => $c,
            'datos' => $datos,
            'botones' => $botones,
            'pestanas' => $this->pestanas([
                Sistema::nombre($c->sistema) => ['inmuebles', ['contribuyente' => $c->id]],
                'Cargos pendientes' => ['cargos', ['contribuyente' => $c->id, 'estado' => 'pendiente']],
                'Recibos' => ['recibos', ['contribuyente' => $c->id]],
            ]),
        ]);
    }

    public function inmueble(Inmueble $inmueble)
    {
        $i = $inmueble->load('contribuyente');
        $this->mismoSistema($i->sistema);
        $emp = Sistema::esEmpresas($i->sistema);
        $tabla = fn ($cod) => $cod ? trim($cod.' '.Tabla::where('sistema', $i->sistema)->where('codigo', $cod)->value('descripcion')) : null;

        $datos = [
            'Contribuyente' => $i->contribuyente ? '<a href="'.route('admin.ficha.contribuyente', $i->contribuyente).'">'.e($i->contribuyente->codigo.' — '.$i->contribuyente->nombre).'</a>' : '',
            'Zona / sector / manzana / lote' => "{$i->zona} / {$i->sector} / {$i->manzana} / {$i->lote}",
        ];
        if ($emp) {
            $area = $i->urbano_rural === 'R' ? 'R' : 'U';
            $cod = fn ($c, $a = 'U') => $c ? trim($c.' '.CodigoEmpresa::descripcion($c, $a)) : null;
            $datos += [
                'Empresa' => $i->nombre, 'Dirección' => $i->direccion, 'Zona' => $cod($i->zona_empresa, $area), 'Teléfono' => $i->telefono,
                'N.I.T.' => $i->nit, 'Matrícula' => $i->matricula,
                'Lleva contabilidad / Reg. IVA' => trim(($i->lleva_contabilidad ?? '').' / '.($i->registro_iva ?? ''), ' /'),
                'Representante legal' => $i->representante_legal, 'Auditor' => trim($i->auditor.' '.$i->telefono_auditor),
                'Propietario del inmueble' => trim($i->propietario_inmueble.' '.$i->codigo_catastral),
                'Actividad económica' => trim($cod($i->actividad_general).' / '.$cod($i->actividad_especifica), ' /'), 'Giro' => $i->giro,
                'Observaciones' => $i->observaciones,
            ];
        } else {
            $datos += [
                'Dirección' => $i->direccion, 'Característica' => $tabla($i->caracteristica),
                'Área' => $i->area ? number_format($i->area, 2).' m²' : null,
                'Frentes 1 / 2 / 3 / 4' => "{$i->frente_1} / {$i->frente_2} / {$i->frente_3} / {$i->frente_4}",
                'Fondo' => $i->fondo, 'Área construida' => $i->area_construida ? number_format($i->area_construida, 2).' m²' : null,
                'NIS (energía)' => $i->nis, 'Cobro en recibo de luz' => ['S' => 'Sí', 'N' => 'No'][$i->cobro_energia] ?? null,
            ];
        }
        $datos += [
            'Descripción' => $i->descripcion, 'Urbano / rural' => ['U' => 'Urbano', 'R' => 'Rural'][$i->urbano_rural] ?? null,
            'Último pago' => $i->ultimo_recibo ? "No. {$i->ultimo_recibo} — ".$i->fecha_ultimo_pago?->format('d/m/Y').' — '.self::dinero($i->monto_ultimo_pago) : null,
            'Alta' => trim($i->mes_alta.'/'.$i->anio_alta, '/'), 'Estado' => $i->activo ? 'Activo' : 'Inactivo',
        ];

        $botones = [];
        $registro = $emp && auth()->user()->can('registro.empresas');
        if ($registro) {
            $botones[] = ['titulo' => 'Imprimir ficha', 'icono' => 'fas fa-print', 'url' => route('pdf.ficha-empresa', ['desde' => $i->clave])];
        }
        if ($i->contribuyente && auth()->user()->canAny(['consultas.estado_cuenta', 'movimientos.abonos', 'maestros.cobros'])) {
            // Nuevo cobro: abre la pantalla de cobro con el expediente y todos los servicios del inmueble ya cargados
            $botones[] = ['titulo' => 'Nuevo cobro', 'icono' => 'fas fa-cash-register', 'clase' => 'btn-success', 'url' => route('admin.cuenta.index', ['contribuyente' => $i->contribuyente_id, 'inmueble' => $i->id])];
        }

        return view('backend.fichas.ficha', [
            'titulo' => Sistema::objeto($i->sistema).' '.$i->clave,
            'subtitulo' => str($emp ? $i->nombre : $i->direccion)->limit(90),
            'volver' => route('admin.catalogo', $registro ? 'empresas' : 'inmuebles'),
            'principal' => Catalogo::crear($registro ? 'empresas' : 'inmuebles'),
            'registro' => $i,
            'datos' => $datos,
            'html' => ['Contribuyente'],
            'botones' => $botones,
            'pestanas' => $this->pestanas(($emp ? [
                'Base imponible' => ['bases-imponibles', ['inmueble' => $i->id]],
            ] : []) + [
                'Servicios' => ['cobros', ['inmueble' => $i->id]],
                'Cargos pendientes' => ['cargos', ['contribuyente' => $i->contribuyente_id, 'inmueble' => $i->id, 'estado' => 'pendiente']],
            ] + ($emp ? [
                'Traspasos' => ['traspasos', ['inmueble' => $i->id]],
                'Traslados' => ['traslados', ['inmueble' => $i->id]],
            ] : [])),
        ]);
    }
}
