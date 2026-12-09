{{-- Vista previa de "Transferir a facturación": cobros que se crean o cambian. Variable: $cambios --}}
@if (! $cambios)
    <span class="text-success"><i class="fas fa-check"></i> Facturación ya coincide con las bases de ese año. No hay nada que transferir.</span>
@else
    <div class="small mb-1">Se van a crear o cambiar <b>{{ count($cambios) }}</b> cobros (impuesto mensual de los 12 meses):</div>
    <div class="table-responsive" style="max-height: 320px">
        <table class="table table-sm table-bordered mb-0 small">
            <thead class="thead-light"><tr><th>Empresa</th><th>Impuesto</th><th class="text-right">Base</th><th class="text-right">Cobro actual</th><th class="text-right">Cobro nuevo</th></tr></thead>
            <tbody>
                @foreach ($cambios as $x)
                    <tr>
                        <td>{{ $x['base']->inmueble->clave }} {{ \Illuminate\Support\Str::limit($x['base']->inmueble->nombre, 28) }}</td>
                        <td>{{ $x['base']->tributo->codigo }} {{ $x['base']->tributo->nombre_corto }}</td>
                        <td class="text-right">{{ number_format($x['base']->base, 2) }}</td>
                        <td class="text-right">{{ $x['actual'] === null ? 'nuevo' : '$'.number_format($x['actual'], 2) }}</td>
                        <td class="text-right font-weight-bold">${{ number_format($x['nuevo'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
