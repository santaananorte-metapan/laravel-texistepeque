{{-- Servicios (cobros programados, FACTU) del inmueble/empresa con lo pagado y lo pendiente de cada uno. --}}
@php
    $pend = collect($calc['lineas'])->groupBy(fn ($l) => $l['cargo']->inmueble_id.'|'.$l['cargo']->tributo_id);
    $varios = $servicios->pluck('inmueble_id')->unique()->count() > 1;
@endphp
@if ($servicios->isEmpty())
    <div class="text-muted text-center py-3">No tiene servicios asignados.</div>
@else
    <div class="table-responsive">
        <table class="table table-sm table-bordered table-striped mb-0">
            <thead class="thead-light">
                <tr>
                    @if ($varios)<th>{{ \App\Support\Sistema::objeto() }}</th>@endif
                    <th>Código</th><th>Servicio</th>
                    <th class="text-right">Base</th><th class="text-right">Mensual</th>
                    <th>Pagado hasta</th><th>Periodo de cobro</th>
                    <th class="text-center">Meses</th><th class="text-right">Total pendiente</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($servicios as $s)
                    @php
                        $k = $s->inmueble_id.'|'.$s->tributo_id;
                        $p = $pend->get($k, collect());
                        $hasta = $ultimos->get($k)?->hasta;
                    @endphp
                    <tr>
                        @if ($varios)<td>{{ $s->inmueble?->clave }}</td>@endif
                        <td>{{ $s->tributo?->codigo }}</td>
                        <td>{{ $s->tributo?->nombre }}@if ($s->sin_fiestas) <span class="badge badge-secondary">sin fiestas</span>@endif</td>
                        <td class="text-right">{{ number_format($s->base, 2) }}</td>
                        <td class="text-right">{{ number_format($s->monto, 2) }}</td>
                        <td>{{ $hasta ? \Illuminate\Support\Carbon::parse($hasta)->format('m/Y') : '—' }}</td>
                        <td>{{ $p->isNotEmpty() ? $p->min(fn ($l) => $l['cargo']->fecha_tributo)->format('m/Y').' – '.$p->max(fn ($l) => $l['cargo']->fecha_tributo)->format('m/Y') : '—' }}</td>
                        <td class="text-center">{{ $p->count() ?: '' }}</td>
                        <td class="text-right {{ $p->isNotEmpty() ? 'text-danger' : 'text-success' }}">
                            {{ $p->isNotEmpty() ? number_format($p->sum(fn ($l) => $l['monto'] + $l['fiestas'] + $l['interes'] + $l['multa']), 2) : 'Al día' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="font-weight-bold">
                <tr>
                    <td colspan="{{ $varios ? 4 : 3 }}" class="text-right">Mensual</td>
                    <td class="text-right">{{ number_format($servicios->sum('monto'), 2) }}</td>
                    <td colspan="3"></td>
                    <td class="text-right">{{ number_format($calc['total'], 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
@endif
