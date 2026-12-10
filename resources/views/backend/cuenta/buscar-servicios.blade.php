{{-- Modificar cobros: buscar el expediente (Cta. Cte. o clave catastral) y editar los servicios de su inmueble. --}}
@php
    $actual = ! empty($cat->params['inmueble']) ? \App\Models\Inmueble::delSistema()->with('contribuyente')->find($cat->params['inmueble']) : null;
@endphp
<div class="card card-primary card-outline">
    <div class="card-body">
        <div class="row align-items-end">
            <div class="col-md-4 form-group mb-md-0">
                <label>N° de expediente (Cta. Cte.)</label>
                <div class="input-group">
                    <input type="text" id="ms-expediente" class="form-control form-control-lg font-weight-bold" placeholder="Ej.: A0084" value="{{ $actual?->contribuyente?->codigo }}" autofocus>
                    <div class="input-group-append">
                        <button type="button" class="btn btn-primary" onclick="buscarServicios()"><i class="fas fa-search"></i></button>
                    </div>
                </div>
                <small class="form-text text-muted">Presione Enter. También acepta la clave catastral.</small>
            </div>
            <div class="col-md-8" id="ms-resultado">
                @if ($actual)
                    <div><span class="text-muted">Contribuyente:</span> <b>{{ $actual->contribuyente?->codigo }} — {{ $actual->contribuyente?->nombre }}</b></div>
                    <div><span class="text-muted">{{ \App\Support\Sistema::objeto($actual->sistema) }}:</span> <b>{{ $actual->etiqueta }}</b></div>
                    <div class="mt-1">
                        <a href="{{ route('admin.ficha.inmueble', $actual) }}" class="btn btn-default btn-sm"><i class="fas fa-id-card"></i> Ver ficha</a>
                        @if (auth()->user()->canAny(['consultas.estado_cuenta', 'movimientos.abonos', 'maestros.cobros']))
                            <a href="{{ route('admin.cuenta.index', ['contribuyente' => $actual->contribuyente_id, 'inmueble' => $actual->id]) }}" class="btn btn-success btn-sm"><i class="fas fa-cash-register"></i> Nuevo cobro</a>
                        @endif
                    </div>
                @else
                    <div class="text-muted">Escriba el número de expediente para ver y modificar los servicios del {{ strtolower(\App\Support\Sistema::objeto()) }}.</div>
                @endif
            </div>
        </div>
    </div>
</div>

@push('js')
    <script>
        function buscarServicios() {
            const q = $('#ms-expediente').val().trim();
            if (!q) return;
            axios.get(urlAdmin + '/admin/cuenta/expediente', { params: { q } }).then(r => {
                const d = r.data, url = id => '{{ route('admin.catalogo', 'cobros') }}?inmueble=' + id;
                if (d.inmueble_id) { window.location = url(d.inmueble_id); return; }
                if (!d.inmuebles.length) { toastr.warning('El expediente ' + d.contribuyente.codigo + ' no tiene inmuebles registrados.'); return; }
                const $r = $('#ms-resultado').html('<div class="mb-1"><b>' + $('<span>').text(d.contribuyente.codigo + ' — ' + d.contribuyente.nombre).html() + '</b>: elija el inmueble</div>');
                d.inmuebles.forEach(x => $r.append($('<a class="btn btn-outline-primary btn-sm mr-1 mb-1">').attr('href', url(x.id)).text(x.text)));
            }).catch(e => mostrarError(e, 'Expediente no encontrado'));
        }
        $('#ms-expediente').on('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); buscarServicios(); } });
    </script>
@endpush
