@extends('pdf.layout')

{{-- Solvencia municipal o constancia, con el texto de la plantilla de la alcaldía. Variables: $s (Solvencia), $dado (texto de la fecha en letras) --}}
@section('contenido')
    <style>
        .folio { text-align: right; font-size: 12px; font-weight: bold; margin-bottom: 14px; }
        .titulo { text-align: center; font-size: 14px; font-weight: bold; letter-spacing: 6px; word-spacing: 14px; margin: 8px 0 14px; }
        .texto { font-size: 12px; line-height: 1.7; text-align: justify; }
        .solvente { text-align: center; font-size: 12.5px; font-weight: bold; margin: 16px 0; }
        .fechas td { font-size: 11px; padding: 3px 4px; }
        .fechas .l { color: #444; width: 32%; }
    </style>

    @if ($s->estado === 'anulada')<div class="anulado">ANULADA</div>@endif

    <div class="folio">N° {{ $s->folio }}</div>
    <div class="titulo">{{ $s->tipo === 'solvencia' ? 'SOLVENCIA MUNICIPAL' : 'CONSTANCIA' }}</div>

    <p class="texto">EL DEPARTAMENTO DE CUENTAS CORRIENTES HACE CONSTAR QUE:</p>

    @php
        $up = fn ($v) => mb_strtoupper((string) $v);
        $dui = $s->dui ? ', CON DUI '.$s->dui : '';
        $dir = $s->direccion ? ', Y CON DIRECCIÓN '.$up($s->direccion) : '';
        $mat = $s->matricula ? ', CON MATRÍCULA '.$s->matricula : '';
    @endphp
    @if ($s->tipo === 'solvencia')
        <p class="texto">
            <b>{{ $up($s->nombre) }}</b>, CON OBLIGACIÓN TRIBUTARIA CORRESPONDIENTE A {{ $up($s->obligacion_texto) }}{{ $dir }},
            EL CUAL SE ENCUENTRA INSCRITO/A EN NUESTROS REGISTROS DE CUENTA CORRIENTE DE {{ $up(\App\Support\Sistema::nombre($s->sistema)) }} BAJO EL CÓDIGO <b>{{ $s->codigo }}</b>.
        </p>
        <div class="solvente">ESTÁ SOLVENTE DEL PAGO DE {{ $up($s->obligacion_texto) }} CON ESTA MUNICIPALIDAD.</div>
        <p class="texto">Y PARA LOS TRÁMITES QUE EL INTERESADO CONSIDERE PERTINENTES, SE EXTIENDE LA PRESENTE {{ $dado }}.</p>
    @elseif ($s->motivo === 'rural')
        <p class="texto">
            EL INMUEBLE A NOMBRE DE <b>{{ $up($s->nombre) }}</b>{{ $dui }}{{ $dir }}{{ $mat }},
            NO SE ENCUENTRA INSCRITO EN NUESTROS REGISTROS DE CUENTA CORRIENTE POR ESTAR UBICADO EN ZONA RURAL.
        </p>
        <p class="texto">Y PARA TRÁMITES ÚNICAMENTE EN EL CENTRO NACIONAL DE REGISTROS, SE EXTIENDE LA PRESENTE {{ $dado }}.</p>
    @else
        <p class="texto">
            <b>{{ $up($s->nombre) }}</b>{{ $dui }}{{ $dir }},
            NO FIGURA COMO CONTRIBUYENTE EN LOS REGISTROS DE CUENTA CORRIENTE DE ESTA MUNICIPALIDAD.
        </p>
        <p class="texto">Y PARA LOS TRÁMITES QUE EL INTERESADO CONSIDERE PERTINENTES, SE EXTIENDE LA PRESENTE {{ $dado }}.</p>
    @endif

    <table class="fechas" style="margin-top:14px">
        @if ($s->tipo === 'solvencia')
            <tr><td class="l">Fecha del último pago efectuado</td><td>{{ $s->fecha_ultimo_pago?->format('d/m/Y') ?? 'Sin registro' }}</td></tr>
        @endif
        <tr><td class="l">Fecha de emisión</td><td>{{ $s->fecha->format('d/m/Y') }}</td></tr>
        <tr><td class="l">Fecha de expiración</td><td class="b">{{ $s->fecha_expiracion?->format('d/m/Y') }}</td></tr>
        @if ($s->solicitante)
            <tr><td class="l">Solicitante</td><td>{{ $s->solicitante }}{{ $s->solicitante_dui ? ' — DUI '.$s->solicitante_dui : '' }}</td></tr>
        @endif
    </table>

    <table class="firmas" style="margin-top:70px">
        <tr><td style="width:100%"><div class="linea" style="margin:0 170px">{{ config('texis.jefe_cuentas') }}</div></td></tr>
    </table>
    <p style="margin-top:20px; font-size:9px; color:#555">Emitida por: {{ $s->usuario?->usuario ?? $s->usuario?->name }}{{ $s->observacion ? ' · '.$s->observacion : '' }}</p>
@endsection
