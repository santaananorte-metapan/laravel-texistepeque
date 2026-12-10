@extends('pdf.layout')

@section('contenido')
    @if ($r->estado === 'anulado')<div class="anulado">ANULADO</div>@endif
    <table class="datos">
        <tr><td class="l">Cta. Cte.</td><td class="b">{{ $r->contribuyente?->codigo }}</td><td class="l">Fecha de pago</td><td class="b">{{ $r->fecha->format('d/m/Y') }}</td></tr>
        <tr><td class="l">Contribuyente</td><td colspan="3" class="b">{{ $r->contribuyente?->nombre }}</td></tr>
        <tr><td class="l">Dirección</td><td colspan="3">{{ $r->contribuyente?->direccion }}</td></tr>
        @foreach ($inmuebles as $i)
            <tr><td class="l">{{ \App\Support\Sistema::objeto($r->sistema) }}</td><td colspan="3">{{ $i->clave }} — {{ $i->nombre ?: $i->direccion }}</td></tr>
        @endforeach
    </table>
    <table class="tabla" style="margin-top:8px">
        <thead><tr><th>Año</th><th>Código</th><th>Tributo</th><th class="c">Meses</th><th>Periodo</th><th class="r">Monto</th><th class="r">Fiestas</th></tr></thead>
        <tbody>
            @foreach ($lineas as $l)
                <tr>
                    <td>{{ $l['anio'] }}</td><td>{{ $l['tributo']?->codigo }}</td><td>{{ $l['tributo']?->nombre }}</td><td class="c">{{ $l['meses'] }}</td>
                    <td>{{ $l['desde']->format('m/Y') }}{{ $l['meses'] > 1 ? ' – '.$l['hasta']->format('m/Y') : '' }}</td>
                    <td class="r">{{ number_format($l['monto'], 2) }}</td><td class="r">{{ number_format($l['fiestas'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <table style="width:45%; margin-left:55%; margin-top:6px" class="datos">
        <tr><td>Monto</td><td class="r">{{ number_format($r->monto, 2) }}</td></tr>
        <tr><td>Fiestas patronales</td><td class="r">{{ number_format($r->fiestas, 2) }}</td></tr>
        <tr><td>Intereses{{ $r->tasa_interes !== null ? ' ('.number_format($r->tasa_interes, 2).' % anual)' : '' }}</td><td class="r">{{ number_format($r->interes, 2) }}</td></tr>
        <tr><td>Multas</td><td class="r">{{ number_format($r->multa, 2) }}</td></tr>
        <tr><td class="b" style="border-top:2px solid #111">TOTAL PAGADO</td><td class="r b" style="border-top:2px solid #111; font-size:12px">${{ number_format($r->total, 2) }}</td></tr>
    </table>
    <div class="caja">Son: <b>{{ $letras }}</b></div>
    @if ($r->observacion)<p>Observación: {{ $r->observacion }}</p>@endif
    <table class="firmas"><tr>
        <td><div class="linea">{{ $r->usuario?->name ?? 'Colecturía' }}</div>Recibí conforme</td>
        <td><div class="linea">{{ config('texis.tesorero') }}</div>Sello</td>
    </tr></table>
@endsection
