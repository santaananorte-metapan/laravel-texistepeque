@extends('backend.layouts.app')

@section('title', 'Consulta')
@section('titulo', 'Consulta en pantalla')

@section('content')
    @php
        $fmt = fn ($i, $v) => in_array($i, $numericas) ? number_format((float) $v, 2) : (in_array($i, $enteras) ? number_format((float) $v) : $v);
        $der = fn ($i) => in_array($i, $numericas) || in_array($i, $enteras) ? 'text-right' : '';
    @endphp
    <div class="card card-primary card-outline">
        <div class="card-header d-flex align-items-center">
            <h3 class="card-title mr-auto">{{ mb_strtoupper($sistema) }} — {{ $titulo }}</h3>
            <a class="btn btn-sm btn-primary" target="_blank" href="{{ route('pdf.informe', ['informe' => $informe] + $params) }}"><i class="fas fa-print"></i> Imprimir</a>
            <a class="btn btn-sm btn-default ml-2" href="{{ route('admin.informes.index') }}"><i class="fas fa-arrow-left"></i> Informes</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive" style="max-height: 70vh">
                <table class="table table-sm table-striped table-hover mb-0">
                    <thead class="thead-light" style="position: sticky; top: 0">
                        <tr>@foreach ($columnas as $i => $c)<th class="{{ $der($i) }}">{{ $c }}</th>@endforeach</tr>
                    </thead>
                    <tbody>
                        @forelse ($filas as $f)
                            <tr>@foreach ($f as $i => $v)<td class="{{ $der($i) }}">{{ $fmt($i, $v) }}</td>@endforeach</tr>
                        @empty
                            <tr><td colspan="{{ count($columnas) }}" class="text-center text-muted">Sin datos</td></tr>
                        @endforelse
                    </tbody>
                    @if ($filas)
                        <tfoot class="font-weight-bold">
                            <tr>@foreach ($columnas as $i => $c)<td class="{{ $der($i) }}">{{ $i === 0 ? count($filas).' registros' : (in_array($i, $totales) ? number_format(array_sum(array_column($filas, $i)), 2) : '') }}</td>@endforeach</tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
@stop
