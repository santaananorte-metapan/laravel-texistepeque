{{-- Resultado del cálculo: cargos pendientes agrupados por año y tributo. --}}
@if (! $calc['lineas'])
    <div class="alert alert-success mb-0"><i class="fas fa-check-circle"></i> No tiene cargos pendientes en la selección: está solvente.</div>
@else
    <div class="mb-2 small">
        <i class="fas fa-percent text-info"></i>
        Intereses y multa calculados al <b>{{ $calc['fecha_interes']->format('d/m/Y') }}</b>
        con tasa de <b>{{ number_format($calc['tasa'], 2) }} % anual</b>
        @if ($calc['tasa_desde'])
            (vigente desde el {{ $calc['tasa_desde']->format('d/m/Y') }}{{ $calc['tasa_hasta'] ? ' hasta el '.$calc['tasa_hasta']->format('d/m/Y') : '' }})
        @else
            <span class="text-danger">(no hay tasa registrada para esa fecha: se usó el % de parámetros)</span>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-bordered table-striped mb-2">
            <thead class="thead-light">
                <tr>
                    <th>Año</th><th>Tributo</th><th>Meses</th><th>Periodo</th>
                    <th class="text-right">Monto</th><th class="text-right">Fiestas</th><th class="text-right">Interés</th><th class="text-right">Multa</th><th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($grupos as $g)
                    <tr>
                        <td>{{ $g['anio'] }}</td>
                        <td>{{ $g['tributo']?->codigo }} {{ $g['tributo']?->nombre }}</td>
                        <td class="text-center">{{ $g['meses'] }}</td>
                        <td>{{ $g['desde']->format('m/Y') }}{{ $g['meses'] > 1 ? ' – '.$g['hasta']->format('m/Y') : '' }}</td>
                        <td class="text-right">{{ number_format($g['monto'], 2) }}</td>
                        <td class="text-right">{{ number_format($g['fiestas'], 2) }}</td>
                        <td class="text-right">{{ number_format($g['interes'], 2) }}</td>
                        <td class="text-right">{{ number_format($g['multa'], 2) }}</td>
                        <td class="text-right">{{ number_format($g['monto'] + $g['fiestas'] + $g['interes'] + $g['multa'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="font-weight-bold">
                @if ($calc['ajuste_multa'] > 0)
                    <tr><td colspan="7" class="text-right">Ajuste a multa mínima</td><td class="text-right">{{ number_format($calc['ajuste_multa'], 2) }}</td><td class="text-right">{{ number_format($calc['ajuste_multa'], 2) }}</td></tr>
                @endif
                <tr>
                    <td colspan="4" class="text-right">TOTALES ({{ count($calc['lineas']) }} cargos)</td>
                    <td class="text-right">{{ number_format($calc['monto'], 2) }}</td>
                    <td class="text-right">{{ number_format($calc['fiestas'], 2) }}</td>
                    <td class="text-right">{{ number_format($calc['interes'], 2) }}</td>
                    <td class="text-right">{{ number_format($calc['multa'], 2) }}</td>
                    <td class="text-right" style="font-size:1.15em">${{ number_format($calc['total'], 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
@endif
