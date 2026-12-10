@extends('pdf.layout')

{{-- Mandamiento de pago por expediente (Cta. Cte.): servicios, periodo de cobro, años anteriores / año en curso, fiestas, interés y multa. --}}
@php
    $varios = $inmuebles->count() > 1;
    $codigo = fn ($cod) => $cod ? substr($cod, 0, 5) : '';
    $fila = fn ($x) => ($varios ? $x['inmueble']?->clave.' · ' : '').$x['tributo']?->nombre;
@endphp

@section('contenido')
    <table class="datos">
        <tr><td class="l">Propietario</td><td colspan="3" class="b">{{ $c->nombre }}</td></tr>
        <tr><td class="l">N° de expediente</td><td class="b" style="font-size:12px">{{ $c->codigo }}</td><td class="l">Fecha de interés</td><td class="b">{{ $fecha->format('d/m/Y') }}</td></tr>
        @foreach ($inmuebles as $i)
            <tr><td class="l">{{ \App\Support\Sistema::objeto($c->sistema) }}</td><td colspan="3">{{ $i->clave }} — {{ $i->nombre ?: $i->direccion }}</td></tr>
        @endforeach
    </table>

    @if (! $calc['lineas'])
        <div class="caja c b" style="margin-top:12px">EL CONTRIBUYENTE NO TIENE CARGOS PENDIENTES (SOLVENTE).</div>
    @else
        <table class="tabla" style="margin-top:8px">
            <thead><tr><th colspan="4" class="c">PERIODO DE COBRO</th></tr></thead>
            <tbody>
                @foreach ($periodos as $x)
                    <tr><td>{{ $fila($x) }}</td><td>{{ $x['desde']->copy()->startOfMonth()->format('d/m/Y') }}</td><td class="c">hasta</td><td>{{ $x['hasta']->copy()->endOfMonth()->format('d/m/Y') }} ({{ $x['meses'] }} {{ $x['meses'] === 1 ? 'mes' : 'meses' }})</td></tr>
                @endforeach
            </tbody>
        </table>

        @foreach (['AÑOS ANTERIORES' => $anteriores, 'AÑO '.$fecha->year => $actual] as $titulo => $bloque)
            @continue($bloque->isEmpty())
            <table class="tabla" style="margin-top:8px">
                <thead><tr><th>SERVICIOS — {{ $titulo }}</th><th>Código</th><th class="r">B. Imp.</th><th>Unidad</th><th class="r">Pago</th></tr></thead>
                <tbody>
                    @foreach ($bloque as $x)
                        <tr>
                            <td>{{ $fila($x) }}</td><td>{{ $codigo($x['tributo']?->codigo) }}</td>
                            <td class="r">{{ $x['base'] ? rtrim(rtrim(number_format($x['base'], 2), '0'), '.') : '' }}</td><td>{{ $x['tributo']?->unidad }}</td>
                            <td class="r">$ {{ number_format($x['monto'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr><td colspan="4" class="r">Sub total</td><td class="r">$ {{ number_format($bloque->sum('monto'), 2) }}</td></tr></tfoot>
            </table>
        @endforeach

        <table class="tabla" style="margin-top:8px">
            <tbody>
                <tr><td>Fondo fiestas {{ rtrim(rtrim(number_format($p->fiestas_pct, 2), '0'), '.') }}%</td><td>{{ $codigo($p->codigo_fiestas) }}</td><td class="r">$ {{ number_format($calc['fiestas'], 2) }}</td></tr>
                <tr><td>Interés moratorio ({{ number_format($calc['tasa'], 2) }} % anual)</td><td>{{ $codigo($p->codigo_interes) }}</td><td class="r">$ {{ number_format($calc['interes'], 2) }}</td></tr>
                @if ($calc['multa'] > 0)
                    <tr><td>Multa{{ $calc['ajuste_multa'] > 0 ? ' (mínimo $'.number_format($p->multa_minima, 2).')' : '' }}</td><td>{{ $codigo($p->codigo_multa) }}</td><td class="r">$ {{ number_format($calc['multa'], 2) }}</td></tr>
                @endif
            </tbody>
            <tfoot><tr><td colspan="2" style="font-size:12px">TOTAL A PAGAR</td><td class="r" style="font-size:12px">$ {{ number_format($calc['total'], 2) }}</td></tr></tfoot>
        </table>
        <p style="font-size:8px; color:#555">Intereses y multa calculados a la fecha de interés {{ $fecha->format('d/m/Y') }}. Los intereses son diarios y la tasa cambia cada miércoles: si paga en otra fecha el valor puede cambiar.</p>
    @endif
    <table class="firmas"><tr><td></td><td><div class="linea">{{ config('texis.jefe_cuentas') }}</div>Cuentas Corrientes</td></tr></table>
@endsection
