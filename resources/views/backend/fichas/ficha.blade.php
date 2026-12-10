@extends('backend.layouts.app')

{{-- Ficha genérica: datos del registro + pestañas con catálogos dependientes. --}}
@section('title', $titulo)
@section('titulo')
    {{ $titulo }} <small class="text-muted" style="font-size:.55em">{{ $subtitulo ?? '' }}</small>
@stop

@section('botones')
    <a href="{{ $volver }}" class="btn btn-default btn-sm"><i class="fas fa-arrow-left"></i> Volver</a>
    @foreach ($botones as $b)
        <a href="{{ $b['url'] }}" class="btn {{ $b['clase'] ?? 'btn-info' }} btn-sm"><i class="{{ $b['icono'] }}"></i> {{ $b['titulo'] }}</a>
    @endforeach
@stop

@section('content')
    @php($pp = $principal->idHtml())
    <div class="card card-primary card-outline">
        <div class="card-header">
            <h3 class="card-title">Datos generales</h3>
            <div class="card-tools">
                @if ($acciones ?? false)
                    @include('backend.catalogo.acciones', ['cat' => $principal, 'r' => $registro])
                @elseif ($principal->permitido() && $principal->puedeEditar($registro))
                    <button type="button" class="btn btn-primary btn-sm" onclick="Catalogos['{{ $pp }}'].editar({{ $registro->getKey() }})">
                        <i class="fas fa-pencil-alt"></i> Editar
                    </button>
                @endif
            </div>
        </div>
        <div class="card-body py-2">
            <dl class="row mb-0">
                @foreach ($datos as $k => $v)
                    @continue($v === null || $v === '')
                    <dt class="col-sm-3 col-lg-2 text-muted font-weight-normal">{{ $k }}</dt>
                    <dd class="col-sm-9 col-lg-4 mb-1">{!! in_array($k, $html ?? []) ? $v : nl2br(e($v)) !!}</dd>
                @endforeach
            </dl>
        </div>
    </div>

    @if ($pestanas)
        <div class="card card-primary card-outline card-outline-tabs">
            <div class="card-header p-0 border-bottom-0">
                <ul class="nav nav-tabs" role="tablist">
                    @foreach ($pestanas as $t => $c)
                        <li class="nav-item">
                            <a class="nav-link {{ $loop->first ? 'active' : '' }}" data-toggle="pill" href="#tab-{{ $c->idHtml() }}" role="tab">{{ $t }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content">
                    @foreach ($pestanas as $t => $c)
                        <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="tab-{{ $c->idHtml() }}" role="tabpanel">
                            @include('backend.catalogo.componente', ['cat' => $c, 'tituloTarjeta' => $t, 'tarjeta' => 'card-light shadow-none mb-0'])
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Modal de edición del registro principal --}}
    @include('backend.catalogo.componente', ['cat' => $principal, 'soloModal' => true])
@stop

@push('js')
    <script>
        $(function () {
            // Al editar el registro principal o cambiar su estado se recarga la ficha
            $(document).on('sr:catalogo-cambio', (e, p) => { if (p === '{{ $pp }}') setTimeout(() => window.location.reload(), 600); });
            // DataTables dentro de pestañas ocultas: reajustar columnas al mostrarlas
            $('a[data-toggle="pill"]').on('shown.bs.tab', () => $($.fn.dataTable.tables(true)).DataTable().columns.adjust().responsive.recalc());
        });
    </script>
@endpush
