@extends('pdf.layout')
{{-- Ficha de empresa con el contenido de la ficha impresa del sistema anterior. Variable: $empresas --}}
@section('contenido')
@php
    use App\Models\CodigoEmpresa;
    $cod = fn ($c, $area = 'U') => $c ? trim($c.' '.CodigoEmpresa::descripcion($c, $area)) : '';
@endphp
<style>
    body { font-family: DejaVu Sans Mono, monospace; font-size: 8.6px; }
    .salto { page-break-after: always; }
    .sep { border-top: 1px solid #333; margin: 4px 0; }
    .tit { text-align: center; font-weight: bold; margin: 3px 0; letter-spacing: .5px; }
    .g td { padding: 1px 3px; vertical-align: top; }
    .l { color: #444; }
</style>
@foreach ($empresas as $e)
    @php
        $c = $e->contribuyente;
        $anio = $e->bases->max('anio');
        $bases = $e->bases->where('anio', $anio)->values();
        $tp = $e->traspasos->first();
        $tl = $e->traslados->first();
        $area = $e->urbano_rural === 'R' ? 'R' : 'U';
    @endphp
    <div class="{{ $loop->last ? '' : 'salto' }}">
        <table class="g"><tr>
            <td style="width:25%">{{ now()->format('d/m/Y') }}</td>
            <td class="c b" style="width:50%">MUNICIPALIDAD DE TEXISTEPEQUE<br>SISTEMA MUNICIPAL DE EMPRESA</td>
            <td class="r" style="width:25%">{{ $area === 'R' ? 'RURAL' : 'URBANO' }}</td>
        </tr></table>
        <div class="sep"></div>
        <div class="tit">FICHA DE EMPRESA</div>
        <table class="g"><tr>
            <td><span class="l">CÓDIGO EMPRESA:</span> <b>{{ $e->clave }}</b></td>
            <td class="r"><span class="l">No. CTA. CORRIENTE:</span> <b>{{ $c?->codigo }}</b></td>
        </tr></table>
        <div class="sep"></div>
        <div class="tit">DATOS DE LA EMPRESA</div>
        <table class="g">
            <tr>
                <td style="width:34%"><span class="l">Nombre de la empresa:</span><br>{{ $e->nombre }}</td>
                <td style="width:30%"><span class="l">Dirección:</span><br>{{ $e->direccion }}</td>
                <td style="width:36%"><span class="l">Zona:</span> {{ $cod($e->zona_empresa, $area) }}<br><span class="l">Teléfono:</span> {{ $e->telefono }}</td>
            </tr>
            <tr>
                <td><span class="l">N.I.T.:</span> {{ $e->nit }}</td>
                <td><span class="l">Mat. empresa:</span> {{ $e->matricula }}</td>
                <td><span class="l">Contab.:</span> {{ $e->lleva_contabilidad }} &nbsp; <span class="l">Reg. IVA:</span> {{ $e->registro_iva ?: '-' }}</td>
            </tr>
            <tr>
                <td colspan="2"><span class="l">Propietario:</span> {{ $c?->nombre }}</td>
                <td><span class="l">Dirección:</span> {{ $c?->direccion }}</td>
            </tr>
            <tr>
                <td><span class="l">NIT:</span> {{ $c?->nit }}</td>
                <td><span class="l">Tipo de comerciante:</span> {{ CodigoEmpresa::descripcion($c?->tipo_comerciante) }}</td>
                <td><span class="l">Mat. de comerciante:</span> {{ $c?->matricula_comerciante }}</td>
            </tr>
            <tr><td colspan="3"><span class="l">Repres. legal:</span> {{ $e->representante_legal }}</td></tr>
            <tr>
                <td colspan="2"><span class="l">Auditor:</span> {{ $e->auditor }}</td>
                <td><span class="l">Tel.:</span> {{ $e->telefono_auditor }}</td>
            </tr>
            <tr>
                <td colspan="2"><span class="l">Prop. del inmueble:</span> {{ $e->propietario_inmueble }}</td>
                <td><span class="l">Código catastral:</span> {{ $e->codigo_catastral }}</td>
            </tr>
        </table>
        <div class="sep"></div>
        <div class="tit">DATOS DE ACTIVIDAD ECONÓMICA</div>
        <table class="g">
            <tr>
                <td style="width:50%"><span class="l">Act. económica general:</span> {{ $cod($e->actividad_general) }}</td>
                <td><span class="l">Act. económica específica:</span> {{ $cod($e->actividad_especifica) }}</td>
            </tr>
            <tr><td colspan="2"><span class="l">Descripción del giro del negocio:</span> {{ $e->giro }}</td></tr>
        </table>
        <div class="sep"></div>
        <div class="tit">IMPUESTO Y BASE IMPONIBLE</div>
        <table class="g">
            <tr class="l"><td style="width:8%">AÑO</td><td>IMPUESTO APLICADO</td><td class="r" style="width:18%">BASE IMPONIBLE</td></tr>
            @forelse ($bases as $b)
                <tr><td>{{ $b->anio }}</td><td>{{ $b->tributo?->codigo }} {{ $b->tributo?->nombre_corto ?: $b->tributo?->nombre }}</td><td class="r">{{ number_format($b->base, 2) }}</td></tr>
            @empty
                <tr><td colspan="3">Sin base imponible registrada.</td></tr>
            @endforelse
        </table>
        <div class="sep"></div>
        <div class="tit">TRASPASOS Y TRASLADOS</div>
        <table class="g">
            <tr class="l"><td style="width:50%" class="c">TRASPASOS</td><td class="c">TRASLADOS</td></tr>
            <tr>
                <td><span class="l">Propietario anterior:</span> {{ $tp ? trim($tp->anterior_codigo.' '.$tp->anterior_nombre) : '' }}<br><span class="l">Fecha traspaso:</span> {{ $tp?->fecha?->format('d/m/Y') ?? '  /  /' }}</td>
                <td><span class="l">Dirección anterior:</span> {{ $tl?->direccion_anterior }}<br><span class="l">Fecha traslado:</span> {{ $tl?->fecha?->format('d/m/Y') ?? '  /  /' }}</td>
            </tr>
        </table>
        <div class="sep"></div>
        <table class="g"><tr><td><span class="l">OBSERVACIONES:</span> {{ $e->observaciones }}</td></tr></table>
        <div class="sep"></div>
    </div>
@endforeach
@endsection
