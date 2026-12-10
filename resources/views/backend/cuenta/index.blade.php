@extends('backend.layouts.app')

@section('title', 'Cobros')
@section('titulo', 'Cobros — estado de cuenta y abonos')

@section('botones')
    <a href="#" id="ec-mandamiento" class="btn btn-primary btn-sm disabled" target="_blank"><i class="fas fa-file-invoice"></i> Mandamiento de pago</a>
    <a href="#" id="ec-imprimir" class="btn btn-default btn-sm disabled" target="_blank"><i class="fas fa-print"></i> Imprimir estado de cuenta</a>
    @if ($puedeAbonar)
        <button type="button" id="ec-abonar" class="btn btn-success btn-sm" disabled onclick="abonar()"><i class="fas fa-cash-register"></i> Aplicar abono y emitir recibo</button>
    @endif
@stop

@section('content')
    <div class="card card-primary card-outline">
        <div class="card-body">
            <form id="ec-form" class="row" autocomplete="off" onsubmit="return false">
                <div class="col-md-4 form-group">
                    <label>N° de expediente (Cta. Cte.)<span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="text" id="ec-expediente" class="form-control form-control-lg font-weight-bold" placeholder="Ej.: A0084" value="{{ $contribuyente?->codigo }}" autofocus>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-primary" onclick="buscarExpediente()"><i class="fas fa-search"></i></button>
                        </div>
                    </div>
                    <small class="form-text text-muted">Presione Enter. También acepta la clave catastral.</small>
                </div>
                <div class="col-md-4 form-group">
                    <label>Contribuyente</label>
                    <select name="contribuyente_id" class="form-control select2" data-ajax="{{ route('admin.buscar.contribuyentes') }}" data-placeholder="O busque por nombre o DUI">
                        <option value=""></option>
                        @if ($contribuyente)<option value="{{ $contribuyente->id }}" selected>{{ $contribuyente->etiqueta }}</option>@endif
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label>{{ \App\Support\Sistema::objeto() }}</label>
                    <select name="inmueble_id" class="form-control"><option value="">— Todos —</option></select>
                </div>
                <div class="col-md-3 form-group">
                    <label>Fecha de interés<span class="text-danger">*</span></label>
                    <input type="date" name="fecha_pago" class="form-control" value="{{ now()->toDateString() }}">
                    <small class="form-text">
                        <a href="#" onclick="return fechaInteres('{{ now()->toDateString() }}')">Hoy</a> ·
                        <a href="#" onclick="return fechaInteres('{{ $martes->toDateString() }}')">Próximo martes ({{ $martes->format('d/m') }})</a>
                        <span class="text-muted d-block">Día en que el contribuyente piensa pagar: a esa fecha se calculan intereses y multa.</span>
                    </small>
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
                @if ($tasa)
                    Tasa de interés: <b>{{ number_format($tasa->tasa, 2) }} % anual</b> vigente desde el {{ $tasa->vigente_desde->format('d/m/Y') }}
                @else
                    <span class="text-danger">No hay tasa de interés registrada: se usa {{ $parametros->interes_pct }} % mensual de los parámetros</span>
                @endif
                @canany(['maestros.parametros', 'movimientos.abonos'])
                    (<a href="{{ route('admin.catalogo', 'tasas-interes') }}">cambiar tasa</a>)
                @endcanany
                , después de {{ $parametros->dias_gracia }} días ·
                Multa (inmuebles y empresas): {{ $parametros->multa_inicial_pct }} % (más de {{ $parametros->dias_gracia }} días) y {{ $parametros->multa_pct }} % (más de {{ $parametros->dias_multa }} días), mínimo ${{ number_format($parametros->multa_minima, 2) }} ·
                Fiestas: {{ $parametros->fiestas_pct }} %
            </small>
        </div>
    </div>

    <div class="card card-info card-outline">
        <div class="card-header"><h3 class="card-title">Servicios del {{ strtolower(\App\Support\Sistema::objeto()) }}</h3></div>
        <div class="card-body p-2" id="ec-servicios">
            <div class="text-center text-muted py-3">Escriba el número de expediente.</div>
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
            $('#ec-imprimir, #ec-mandamiento').addClass('disabled');
            $('#ec-abonar').prop('disabled', true);
            if (!$ec.find('[name=contribuyente_id]').val()) {
                $('#ec-resultado').html('<div class="text-center text-muted py-4">Escriba el número de expediente.</div>');
                $('#ec-servicios').html('<div class="text-center text-muted py-3">Escriba el número de expediente.</div>');
                return;
            }
            $('#ec-resultado, #ec-servicios').html('<div class="text-center py-4"><i class="fas fa-spinner fa-spin"></i> Calculando...</div>');
            axios.post(urlAdmin + '/admin/cuenta/calcular', new FormData($ec[0])).then(r => {
                if (n !== consulta) return;
                $('#ec-resultado').html(r.data.html);
                $('#ec-servicios').html(r.data.servicios);
                totalEc = r.data.total;
                $('#ec-imprimir').attr('href', r.data.pdf).removeClass('disabled');
                $('#ec-mandamiento').attr('href', r.data.mandamiento).removeClass('disabled');
                $('#ec-abonar').prop('disabled', !(r.data.total > 0));
            }).catch(e => { $('#ec-resultado').html(''); mostrarError(e, 'No se pudo calcular'); });
        }

        /** Carga el contribuyente, su inmueble y sus servicios a partir del número de expediente. */
        function buscarExpediente() {
            const q = $('#ec-expediente').val().trim();
            if (!q) return;
            axios.get(urlAdmin + '/admin/cuenta/expediente', { params: { q } }).then(r => {
                const d = r.data, $c = $ec.find('[name=contribuyente_id]'), $o = $ec.find('[name=inmueble_id]');
                $c.html('').append(new Option(d.contribuyente.codigo + ' ' + d.contribuyente.nombre, d.contribuyente.id, true, true));
                $o.html('<option value="">— Todos —</option>');
                d.inmuebles.forEach(x => $o.append(new Option(x.text, x.id)));
                $o.val(d.inmueble_id || '');
                $('#ec-expediente').val(d.contribuyente.codigo);
                calcular();
            }).catch(e => mostrarError(e, 'Expediente no encontrado'));
        }

        function fechaInteres(f) {
            $ec.find('[name=fecha_pago]').val(f).trigger('change');
            return false;
        }

        function abonar() {
            const num = $ec.find('[name=numero]').val();
            const fecha = $ec.find('[name=fecha_pago]').val();
            const aviso = fecha !== @json(now()->toDateString())
                ? ' ATENCIÓN: la fecha de interés (' + fecha.split('-').reverse().join('/') + ') no es hoy; el recibo llevará esa fecha.' : '';
            confirmar('¿Aplicar el abono?', 'Recibo No. ' + num + ' por ' + dinero(totalEc) + '. Los cargos quedarán pagados.' + aviso, 'Sí, aplicar', '#28a745').then(ok => {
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
            $ec.on('select2:select', '[name=contribuyente_id]', () => { $('#ec-expediente').val(''); cargarInmuebles(); });
            $ec.on('select2:clear', '[name=contribuyente_id]', () => { $('#ec-expediente').val(''); cargarInmuebles(); });
            $('#ec-expediente').on('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); buscarExpediente(); } });
            $ec.on('change', '[name=inmueble_id], [name=fecha_pago], [name=hasta]', calcular);
            cargarInmuebles(inmuebleInicial);
        });
    </script>
@endpush
