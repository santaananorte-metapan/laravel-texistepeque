@extends('backend.layouts.app')

@section('title', 'Utilidades')
@section('titulo', 'Utilidades y especiales')

@section('content')
    @foreach (['success' => 'success', 'error' => 'danger', 'info' => 'info'] as $k => $c)
        @if (session($k))<div class="alert alert-{{ $c }}">{{ session($k) }}</div>@endif
    @endforeach
    <div class="row">
        <div class="col-lg-6">
            <div class="card card-primary card-outline">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-database"></i> Respaldo de archivos</h3></div>
                <div class="card-body">
                    <p class="text-muted small">Copia completa de la base de datos (contribuyentes, inmuebles, empresas, cobros, cargos, recibos, usuarios y bitácora).
                        Descargue el archivo y guárdelo en una memoria USB u otro equipo.</p>
                    <form method="post" action="{{ route('admin.utilidades.respaldar') }}" onsubmit="this.querySelector('button').disabled=true">
                        @csrf<button class="btn btn-primary"><i class="fas fa-save"></i> Generar respaldo</button>
                    </form>
                    @if ($respaldos->isNotEmpty())
                        <table class="table table-sm mt-3 mb-0">
                            <thead><tr><th>Archivo</th><th>Fecha</th><th class="text-right">Tamaño</th><th></th></tr></thead>
                            @foreach ($respaldos as $r)
                                <tr><td>{{ $r['nombre'] }}</td><td>{{ $r['fecha'] }}</td><td class="text-right">{{ number_format($r['tamano'] / 1048576, 1) }} MB</td>
                                    <td class="text-right"><a class="btn btn-xs btn-outline-primary" href="{{ route('admin.utilidades.descargar', $r['nombre']) }}"><i class="fas fa-download"></i></a></td></tr>
                            @endforeach
                        </table>
                    @endif
                </div>
            </div>
            <div class="card card-warning card-outline">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-calculator"></i> Especiales: actualización de saldos</h3></div>
                <div class="card-body">
                    <p class="text-muted small">Recalcula, a partir de los cargos y recibos, el saldo del año y de años anteriores de cada inmueble/empresa,
                        su último pago, y el último recibo (y los dos anteriores) de cada contribuyente.</p>
                    <form method="post" action="{{ route('admin.utilidades.saldos') }}" class="d-inline">@csrf<input type="hidden" name="previa" value="1">
                        <button class="btn btn-outline-secondary" title="Descarga un Excel con cada cambio; no modifica nada"><i class="fas fa-file-excel"></i> ¿Qué cambiaría? (Excel)</button></form>
                    <form method="post" action="{{ route('admin.utilidades.saldos') }}" class="d-inline" onsubmit="return confirm('¿Actualizar los saldos de todos los contribuyentes, inmuebles y empresas?')">@csrf
                        <button class="btn btn-warning"><i class="fas fa-sync"></i> Actualizar saldos</button></form>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card card-primary card-outline">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-table"></i> Visualización e indexamiento</h3></div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover mb-0">
                        <thead><tr><th>Archivo</th><th class="text-right">Registros</th><th></th></tr></thead>
                        @foreach ($tablas as $k => $t)
                            <tr><td>{{ $t['titulo'] }} <small class="text-muted">({{ $k }})</small></td><td class="text-right">{{ number_format($t['filas']) }}</td>
                                <td class="text-right"><a class="btn btn-xs btn-outline-primary" href="{{ route('admin.utilidades.ver', $k) }}"><i class="fas fa-eye"></i> Ver</a></td></tr>
                        @endforeach
                    </table>
                </div>
                <div class="card-footer">
                    <form method="post" action="{{ route('admin.utilidades.indexar') }}" onsubmit="this.querySelector('button').disabled=true">@csrf
                        <button class="btn btn-outline-primary"><i class="fas fa-sort-amount-down"></i> Reconstruir índices</button>
                        <small class="text-muted ml-2">Úselo si las búsquedas o informes se vuelven lentos.</small>
                    </form>
                </div>
            </div>
        </div>
    </div>
@stop
