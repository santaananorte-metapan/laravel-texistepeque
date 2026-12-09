@extends('pdf.layout')

@section('contenido')
    <p class="b">{{ mb_strtoupper($sistema) }}</p>
    <table class="tabla">
        <thead><tr>@foreach ($columnas as $i => $c)<th class="{{ in_array($i, $numericas) || in_array($i, $enteras ?? []) ? 'r' : '' }}">{{ $c }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($filas as $f)
                <tr>@foreach ($f as $i => $v)<td class="{{ in_array($i, $numericas) || in_array($i, $enteras ?? []) ? 'r' : '' }}">{{ in_array($i, $numericas) ? number_format((float) $v, 2) : (in_array($i, $enteras ?? []) ? number_format((float) $v) : $v) }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($columnas) }}" class="c">Sin datos</td></tr>
            @endforelse
        </tbody>
        @if ($filas)
            <tfoot><tr>
                @foreach ($columnas as $i => $c)
                    <td class="r">{{ $i === 0 ? count($filas).' registros' : (in_array($i, $totales) ? number_format(array_sum(array_column($filas, $i)), 2) : '') }}</td>
                @endforeach
            </tr></tfoot>
        @endif
    </table>
@endsection
