@extends('backend.layouts.app')

@section('title', 'Consultas e informes')
@section('titulo', 'Consultas e informes')

@php
    $iconos = ['Contribuyentes' => 'fas fa-users', 'Ingresos' => 'fas fa-coins', 'Tributos' => 'fas fa-file-invoice', 'Registro de empresas' => 'fas fa-store'];
    $hoy = now();
    $periodos = [
        'Hoy' => [$hoy->toDateString(), $hoy->toDateString()],
        'Este mes' => [$hoy->copy()->startOfMonth()->toDateString(), $hoy->toDateString()],
        'Este trimestre' => [$hoy->copy()->firstOfQuarter()->toDateString(), $hoy->toDateString()],
        'Este año' => [$hoy->copy()->startOfYear()->toDateString(), $hoy->toDateString()],
    ];
@endphp

@section('content')
    <p class="text-muted mb-2">Elija el informe y sus datos. <b>Ver en pantalla</b> equivale a la opción "P" del sistema anterior; <b>Imprimir</b> genera el PDF.</p>
    <div class="row">
        @foreach ($grupos as $nombre => $lista)
            @continue($grupo && $grupo !== $nombre)
            <div class="col-xl-6">
                <div class="card card-primary card-outline">
                    <div class="card-header"><h3 class="card-title"><i class="{{ $iconos[$nombre] ?? 'fas fa-print' }}"></i> {{ $nombre }}</h3></div>
                    <form class="card-body form-informe" method="get" target="_blank">
                        <div class="form-group">
                            <label>Informe</label>
                            <select class="form-control sel-informe">
                                @foreach ($lista as $k => $d)
                                    <option value="{{ $k }}" data-params="{{ implode(',', $d['params']) }}">{{ $d['titulo'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 form-group p-desde"><label>Desde</label><input type="date" name="desde" class="form-control" value="{{ $hoy->copy()->startOfMonth()->toDateString() }}"></div>
                            <div class="col-md-6 form-group p-hasta"><label>Hasta</label><input type="date" name="hasta" class="form-control" value="{{ $hoy->toDateString() }}"></div>
                            <div class="col-12 form-group p-desde">
                                @foreach ($periodos as $t => [$d, $h])
                                    <button type="button" class="btn btn-outline-secondary btn-xs btn-periodo" data-d="{{ $d }}" data-h="{{ $h }}">{{ $t }}</button>
                                @endforeach
                            </div>
                            <div class="col-md-12 form-group p-tributo"><label>{{ $nombre === 'Registro de empresas' ? 'Impuesto' : 'Tributo' }}</label>
                                <select name="tributo" class="form-control select2" style="width:100%">
                                    @foreach ($nombre === 'Registro de empresas' ? $impuestos : $tributos as $id => $t)<option value="{{ $id }}">{{ $t }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-4 form-group p-anio"><label>Año</label><input type="number" name="anio" class="form-control" value="{{ $hoy->year }}"></div>
                            <div class="col-md-4 form-group p-meses"><label>Meses pendientes (mínimo)</label><input type="number" name="meses" class="form-control" value="3" min="1"></div>
                            <div class="col-md-4 form-group p-zona"><label>Zona (vacío: todas)</label><input type="text" name="zona" class="form-control"></div>
                            <div class="col-md-4 form-group p-criterio"><label>Coincide por</label>
                                <select name="criterio" class="form-control"><option value="">Todos los criterios</option>@foreach (\App\Services\InformeService::CRITERIOS_DUPLICADOS as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach</select>
                            </div>
                            <div class="col-md-4 form-group p-mes"><label>Mes</label><input type="month" name="mes" class="form-control" value="{{ $hoy->format('Y-m') }}"></div>
                            <div class="col-md-8 form-group p-actividad"><label>Actividad económica (vacío: todas)</label>
                                <select name="actividad" class="form-control"><option value="">Todas</option>@foreach ($actividades as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach</select>
                            </div>
                        </div>
                        <div class="d-flex">
                            <button type="submit" class="btn btn-outline-primary mr-2" data-destino="{{ url('admin/informes') }}/"><i class="fas fa-desktop"></i> Ver en pantalla</button>
                            <button type="submit" class="btn btn-primary" data-destino="{{ url('pdf/informe') }}/"><i class="fas fa-print"></i> Imprimir</button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@stop

@section('js')
    <script>
        $(function () {
            const todos = ['desde', 'hasta', 'tributo', 'anio', 'meses', 'zona', 'mes', 'actividad', 'criterio'];
            function mostrar($f) {
                const ps = ($f.find('.sel-informe option:selected').data('params') || '').split(',');
                todos.forEach(p => {
                    const visible = ps.includes(p);
                    $f.find('.p-' + p).toggle(visible).find('input, select').prop('disabled', !visible);
                });
            }
            $('.form-informe').each(function () {
                const $f = $(this);
                mostrar($f);
                $f.find('.sel-informe').on('change', () => mostrar($f));
                $f.find('.btn-periodo').on('click', function () {
                    $f.find('[name=desde]').val($(this).data('d'));
                    $f.find('[name=hasta]').val($(this).data('h'));
                });
                $f.find('button[type=submit]').on('click', function () {
                    $f.attr('action', $(this).data('destino') + $f.find('.sel-informe').val());
                });
            });
            $('.select2').select2({ theme: 'bootstrap4' });
        });
    </script>
@stop
