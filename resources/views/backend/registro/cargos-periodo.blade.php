{{-- Vista previa de cargos de periodos futuros/anteriores. Variables: $filas, $lineas --}}
@if ($filas->isEmpty())
    <span class="text-muted">Elija un contribuyente (o una zona) y los meses: aquí verá los cargos que se van a generar.</span>
@else
    @if (! empty($aviso))
        <div class="alert alert-warning py-1 px-2 small mb-2"><i class="fas fa-exclamation-triangle"></i>
            El historial importado de estos inmuebles empieza en {{ $aviso->format('m/Y') }}. Antes de esa fecha no se puede saber si los meses se pagaron: verifique con los recibos del contribuyente antes de generarlos.</div>
    @endif
    <div class="small mb-1">Se van a generar <b>{{ $lineas }}</b> cargos (más 5 % de fiestas donde aplica):</div>
    <div class="table-responsive" style="max-height: 280px">
        <table class="table table-sm table-bordered mb-0 small">
            <thead class="thead-light"><tr><th>Código</th><th>Dirección / nombre</th><th>Meses</th><th class="text-right">Monto</th></tr></thead>
            <tbody>
                @foreach ($filas as $f)
                    <tr><td>{{ $f['inmueble']->clave }}</td><td>{{ \Illuminate\Support\Str::limit($f['inmueble']->nombre ?: $f['inmueble']->direccion, 40) }}</td>
                        <td>{{ $f['desde'] }} – {{ $f['hasta'] }} ({{ $f['meses'] }})</td><td class="text-right">${{ number_format($f['monto'], 2) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
