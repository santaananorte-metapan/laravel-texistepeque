@extends('backend.layouts.app')

@section('title', 'Estado de cuenta')
@section('titulo', 'Estado de cuenta y abonos')

@section('botones')
    <a href="#" id="ec-imprimir" class="btn btn-default btn-sm disabled" target="_blank"><i class="fas fa-print"></i> Imprimir estado de cuenta</a>
    @if ($puedeAbonar)
        <button type="button" id="ec-abonar" class="btn btn-success btn-sm" disabled onclick="abonar()"><i class="fas fa-cash-register"></i> Aplicar abono y emitir recibo</button>
    @endif
@stop

@section('content')
    <div class="card card-primary card-outline">
        <div class="card-body">
            <form id="ec-form" class="row" autocomplete="off" onsubmit="return false">
                <div class="col-md-6 form-group">
                    <label>Contribuyente (Cta. Cte.)<span class="text-danger">*</span></label>
                    <select name="contribuyente_id" class="form-control select2" data-ajax="{{ route('admin.buscar.contribuyentes') }}" data-placeholder="Escriba Cta. Cte., nombre o DUI">
                        <option value=""></option>
                        @if ($contribuyente)<option value="{{ $contribuyente->id }}" selected>{{ $contribuyente->etiqueta }}</option>@endif
                    </select>
                </div>
                <div class="col-md-6 form-group">
                    <label>{{ \App\Support\Sistema::objeto() }}</label>
                    <select name="inmueble_id" class="form-control"><option value="">— Todos —</option></select>
                </div>
                <div class="col-md-3 form-group">
                    <label>Fecha de pago<span class="text-danger">*</span></label>
                    <input type="date" name="fecha_pago" class="form-control" value="{{ now()->toDateString() }}">
                </div>
                <div class="col-md-3 form-group">
                    <label>Pagar hasta el mes</label>
                    <input type="month" name="hasta" class="form-control">
                    <small class="form-text text-muted">Vacío: todos los cargos pendientes.</small>
                </div>
                @if ($puedeAbonar)
                    <div class="col-md-2 form-group">
                        <label>No. de recibo</label>
                        <input type="number" name="numero" class="form-control" value="{{ $siguiente }}" min="1">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Observación</label>
                        <input type="text" name="observacion" class="form-control" maxlength="200">
                    </div>
                @endif
            </form>
            <small class="text-muted">
                Interés: {{ $parametros->interes_pct }} % mensual después de {{ $parametros->dias_gracia }} días ·
                Multa: {{ $parametros->multa_inicial_pct }} % (más de {{ $parametros->dias_gracia }} días) y {{ $parametros->multa_pct }} % (más de {{ $parametros->dias_multa }} días), mínimo ${{ number_format($parametros->multa_minima, 2) }} ·
                Fiestas: {{ $parametros->fiestas_pct }} %
            </small>
        </div>
    </div>

    <div class="card card-gray-dark card-outline">
        <div class="card-header"><h3 class="card-title">Cargos pendientes</h3></div>
        <div class="card-body" id="ec-resultado">
            <div class="text-center text-muted py-4">Seleccione un contribuyente.</div>
        </div>
    </div>
@stop

@push('js')
    <script>
        const inmuebleInicial = @json($inmuebleId);
        const $ec = $('#ec-form');
        let totalEc = 0, consulta = 0;

        function cargarInmuebles(seleccion) {
            const c = $ec.find('[name=contribuyente_id]').val();
            const $o = $ec.find('[name=inmueble_id]');
            $o.html('<option value="">— Todos —</option>');
            if (!c) { calcular(); return; }
            axios.get(urlAdmin + '/admin/cuenta/inmuebles', { params: { contribuyente_id: c } }).then(r => {
                r.data.forEach(x => $o.append(new Option(x.text, x.id)));
                if (seleccion) $o.val(seleccion);
                calcular();
            });
        }

        function calcular() {
            const n = ++consulta;
            $('#ec-imprimir').addClass('disabled');
            $('#ec-abonar').prop('disabled', true);
            if (!$ec.find('[name=contribuyente_id]').val()) {
                $('#ec-resultado').html('<div class="text-center text-muted py-4">Seleccione un contribuyente.</div>');
                return;
            }
            $('#ec-resultado').html('<div class="text-center py-4"><i class="fas fa-spinner fa-spin"></i> Calculando...</div>');
            axios.post(urlAdmin + '/admin/cuenta/calcular', new FormData($ec[0])).then(r => {
                if (n !== consulta) return;
                $('#ec-resultado').html(r.data.html);
                totalEc = r.data.total;
                $('#ec-imprimir').attr('href', r.data.pdf).removeClass('disabled');
                $('#ec-abonar').prop('disabled', !(r.data.total > 0));
            }).catch(e => { $('#ec-resultado').html(''); mostrarError(e, 'No se pudo calcular'); });
        }

        function abonar() {
            const num = $ec.find('[name=numero]').val();
            confirmar('¿Aplicar el abono?', 'Recibo No. ' + num + ' por ' + dinero(totalEc) + '. Los cargos quedarán pagados.', 'Sí, aplicar', '#28a745').then(ok => {
                if (!ok) return;
                openLoading();
                axios.post(urlAdmin + '/admin/cuenta/abonar', new FormData($ec[0])).then(r => {
                    closeLoading();
                    toastr.success(r.data.mensaje);
                    window.open(r.data.abrir, '_blank');
                    $ec.find('[name=numero]').val(r.data.siguiente);
                    $ec.find('[name=observacion]').val('');
                    calcular();
                }).catch(e => mostrarError(e, 'No se pudo aplicar el abono'));
            });
        }

        $(function () {
            initSelect2($ec);
            $ec.on('change', '[name=contribuyente_id]', () => cargarInmuebles());
            $ec.on('change', '[name=inmueble_id], [name=fecha_pago], [name=hasta]', calcular);
            cargarInmuebles(inmuebleInicial);
        });
    </script>
@endpush
