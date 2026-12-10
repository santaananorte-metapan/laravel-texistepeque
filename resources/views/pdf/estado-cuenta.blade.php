@extends('pdf.layout')

@section('contenido')
    <table class="datos">
        <tr><td class="l">Cta. Cte.</td><td class="b">{{ $c->codigo }}</td><td class="l">Fecha de interés</td><td class="b">{{ $calc['fecha_interes']->format('d/m/Y') }}</td></tr>
        <tr><td class="l">Contribuyente</td><td colspan="3" class="b">{{ $c->nombre }}</td></tr>
        <tr><td class="l">Dirección</td><td colspan="3">{{ $c->direccion }}</td></tr>
        @foreach ($inmueble ? [$inmueble] : $inmuebles as $i)
            <tr><td class="l">{{ \App\Support\Sistema::objeto($c->sistema) }}</td><td colspan="3">{{ $i->clave }} — {{ $i->nombre ?: $i->direccion }}</td></tr>
        @endforeach
        <tr><td class="l">Tasa de interés</td><td class="b">{{ number_format($calc['tasa'], 2) }} % anual</td><td class="l">{{ $calc['tasa_desde'] ? 'Vigente desde' : 'Emitido el' }}</td><td>{{ $calc['tasa_desde'] ? $calc['tasa_desde']->format('d/m/Y') : now()->format('d/m/Y') }}</td></tr>
    </table>
    @if (! $calc['lineas'])
        <div class="caja c b" style="margin-top:12px">EL CONTRIBUYENTE NO TIENE CARGOS PENDIENTES (SOLVENTE).</div>
    @else
        <table class="tabla" style="margin-top:8px">
            <thead><tr><th>Año</th><th>Tributo</th><th class="c">Meses</th><th>Periodo</th><th class="r">Monto</th><th class="r">Fiestas</th><th class="r">Interés</th><th class="r">Multa</th><th class="r">Total</th></tr></thead>
            <tbody>
                @foreach ($grupos as $g)
                    <tr>
                        <td>{{ $g['anio'] }}</td><td>{{ $g['tributo']?->codigo }} {{ $g['tributo']?->nombre }}</td><td class="c">{{ $g['meses'] }}</td>
                        <td>{{ $g['desde']->format('m/Y') }}{{ $g['meses'] > 1 ? ' – '.$g['hasta']->format('m/Y') : '' }}</td>
                        <td class="r">{{ number_format($g['monto'], 2) }}</td><td class="r">{{ number_format($g['fiestas'], 2) }}</td>
                        <td class="r">{{ number_format($g['interes'], 2) }}</td><td class="r">{{ number_format($g['multa'], 2) }}</td>
                        <td class="r">{{ number_format($g['monto'] + $g['fiestas'] + $g['interes'] + $g['multa'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot><tr>
                <td colspan="4" class="r">TOTALES{{ $calc['ajuste_multa'] > 0 ? ' (incluye ajuste a multa mínima)' : '' }}</td>
                <td class="r">{{ number_format($calc['monto'], 2) }}</td><td class="r">{{ number_format($calc['fiestas'], 2) }}</td>
                <td class="r">{{ number_format($calc['interes'], 2) }}</td><td class="r">{{ number_format($calc['multa'], 2) }}</td>
                <td class="r">${{ number_format($calc['total'], 2) }}</td>
            </tr></tfoot>
        </table>
        <p style="font-size:8px; color:#555">Valores calculados a la fecha de interés {{ $calc['fecha_interes']->format('d/m/Y') }}. Los intereses son diarios y la tasa cambia cada miércoles: si paga en otra fecha el valor puede cambiar.</p>
    @endif
    <table class="firmas"><tr><td></td><td><div class="linea">{{ config('texis.jefe_cuentas') }}</div>Cuentas Corrientes</td></tr></table>
@endsection
