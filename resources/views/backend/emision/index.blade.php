@extends('backend.layouts.app')

@section('title', 'Emisión de avisos de cobro')
@section('titulo', 'Emisión de avisos de cobro')

@section('content')
    <div class="row">
        <div class="col-lg-6">
            <div class="card card-primary card-outline">
                <div class="card-header"><h3 class="card-title">1. Generar los cargos del mes</h3></div>
                <div class="card-body">
                    <p class="mb-2">
                        Próximo periodo a facturar: <b>{{ ucfirst($previa['periodo']->translatedFormat('F Y')) }}</b>
                        @can('maestros.parametros')
                            <a href="{{ route('admin.catalogo', 'parametros') }}" class="ml-2 small">(cambiar en Parámetros)</a>
                        @endcan
                    </p>
                    <table class="table table-sm mb-3">
                        <tr><td>Cargos ya registrados en ese mes</td><td class="text-right">{{ number_format($previa['ya_generados']) }}</td></tr>
                        <tr><td>Cargos por generar</td><td class="text-right">{{ number_format($previa['lineas']) }}</td></tr>
                        <tr><td>{{ \App\Support\Sistema::nombre() }} con cobro en el mes</td><td class="text-right">{{ number_format($previa['inmuebles']) }}</td></tr>
                        <tr class="font-weight-bold"><td>Monto del mes (sin fiestas)</td><td class="text-right">${{ number_format($previa['monto'], 2) }}</td></tr>
                    </table>
                    <form id="form-generar" class="form-inline" onsubmit="return false">
                        <label class="mr-2">Fecha de emisión</label>
                        <input type="date" name="fecha_emision" class="form-control mr-2" value="{{ now()->toDateString() }}">
                        <button type="button" class="btn btn-success" onclick="generar()" @disabled(! $previa['lineas'])><i class="fas fa-cogs"></i> Generar cargos</button>
                    </form>
                    <small class="text-muted d-block mt-2">
                        Por cada cobro programado con monto en el mes se crea el cargo pendiente con su {{ $p->fiestas_pct }} % de fiestas.
                        Al terminar, el periodo pasa al mes siguiente. Los cargos que ya existen no se duplican.
                    </small>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card card-gray-dark card-outline">
                <div class="card-header"><h3 class="card-title">2. Imprimir avisos de cobro</h3></div>
                <div class="card-body">
                    <form action="{{ route('pdf.avisos') }}" method="get" target="_blank" class="row">
                        <div class="col-md-6 form-group">
                            <label>Mes de los cargos</label>
                            <input type="month" name="mes" class="form-control" value="{{ $previa['periodo']->copy()->subMonthNoOverflow()->format('Y-m') }}" required>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Desde Cta. Cte.</label>
                            <input type="text" name="desde" class="form-control text-uppercase" maxlength="5" placeholder="A0001">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Hasta Cta. Cte.</label>
                            <input type="text" name="hasta" class="form-control text-uppercase" maxlength="5" placeholder="ZZZZZ">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Fecha de emisión</label>
                            <input type="date" name="fecha_emision" class="form-control" value="{{ now()->toDateString() }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Fecha límite de pago</label>
                            <input type="date" name="fecha_pago" class="form-control" value="{{ now()->addDays($p->dias_pago)->toDateString() }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Formato</label>
                            <select name="formato" class="form-control">
                                <option value="preimpreso" @selected(config('texis.aviso.formato') === 'preimpreso')>Formulario preimpreso (2 copias)</option>
                                <option value="simple" @selected(config('texis.aviso.formato') === 'simple')>Aviso simple (papel en blanco)</option>
                            </select>
                        </div>
                        <div class="col-12 form-group">
                            <button class="btn btn-primary btn-block"><i class="fas fa-print"></i> Imprimir avisos</button>
                        </div>
                    </form>
                    <small class="text-muted">Mismo formato que el sistema anterior: impresora matricial a 17 caracteres por pulgada, sin ajustar a la página. Los márgenes se calibran con AVISO_MARGEN_SUPERIOR / AVISO_MARGEN_IZQUIERDO en el archivo .env.</small>
                </div>
            </div>
        </div>
    </div>
@stop

@push('js')
    <script>
        function generar() {
            confirmar('¿Generar los cargos del mes?', 'Se crearán {{ number_format($previa['lineas']) }} cargos pendientes.', 'Sí, generar', '#28a745').then(ok => {
                if (!ok) return;
                openLoading();
                axios.post(urlAdmin + '/admin/emision/generar', new FormData(document.getElementById('form-generar'))).then(r => {
                    closeLoading();
                    alertaMensaje('success', 'Cargos generados', r.data.mensaje);
                    setTimeout(() => location.reload(), 1500);
                }).catch(e => mostrarError(e, 'No se pudieron generar'));
            });
        }
    </script>
@endpush
