{{-- Tabla + modales de un catálogo. Se puede incluir varias veces en una página (cada uno con su prefijo). --}}
@php
    $p = $cat->idHtml();
    $filtros = $cat->filtros();
    $cabecera = $cat->cabecera();
    $conModal = $cat->puedeCrear() || true;
@endphp

@unless ($soloModal ?? false)
<div class="card {{ $tarjeta ?? 'card-gray-dark' }} card-outline" id="{{ $p }}">
    <div class="card-header">
        <h3 class="card-title">{{ $tituloTarjeta ?? 'Lista' }}</h3>
        <div class="card-tools">
            @foreach ($cabecera as $a)
                @if (isset($a['url']))
                    <a href="{{ $a['url'](null) }}" class="btn {{ $a['clase'] ?? 'btn-secondary' }} btn-sm" @if ($a['nuevaPestana'] ?? false) target="_blank" @endif>
                        <i class="{{ $a['icono'] ?? 'fas fa-bolt' }}"></i> {{ $a['titulo'] }}
                    </a>
                @else
                    <button type="button" class="btn {{ $a['clase'] ?? 'btn-secondary' }} btn-sm" onclick="Catalogos['{{ $p }}'].accion('{{ $a['clave'] }}')">
                        <i class="{{ $a['icono'] ?? 'fas fa-bolt' }}"></i> {{ $a['titulo'] }}
                    </button>
                @endif
            @endforeach
            @if ($cat->puedeCrear())
                <button type="button" class="btn btn-success btn-sm" onclick="Catalogos['{{ $p }}'].nuevo()">
                    <i class="fas fa-plus"></i> {{ $cat->etiquetaBotonNuevo() }}
                </button>
            @endif
        </div>
    </div>
    <div class="card-body">
        @if ($filtros)
            <form class="row sr-filtros" onsubmit="return false">
                @foreach ($filtros as $f)
                    <div class="col-md-{{ $f['col'] ?? 3 }}">
                        @include('backend.catalogo.campo', ['c' => $f, 'nombre' => $f['name'], 'valor' => $cat->valorInicial($f), 'idc' => $p.'-f-'.$f['name']])
                    </div>
                @endforeach
            </form>
        @endif
        <table class="table table-bordered table-striped table-hover table-sm w-100" id="{{ $p }}-tabla">
            <thead>
                <tr>
                    @foreach ($cat->columnas() as $col)
                        <th class="{{ $col['clase'] ?? '' }}">{{ $col['titulo'] }}</th>
                    @endforeach
                    <th style="width:1%">Opciones</th>
                </tr>
            </thead>
        </table>
        <div class="sr-resumen text-right font-weight-bold mt-2"></div>
    </div>
</div>
@endunless

{{-- Modal crear / editar --}}
<div class="modal fade" id="{{ $p }}-modal" tabindex="-1" data-backdrop="static">
    <div class="modal-dialog {{ $cat->tamanoModal }}">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title"></h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                @foreach ([false, true] as $editando)
                    <form class="sr-form" data-modo="{{ $editando ? 'editar' : 'crear' }}" autocomplete="off" onsubmit="return false" style="display:none">
                        <input type="hidden" name="id">
                        <div class="row">
                            @foreach ($cat->camposPara($editando) as $c)
                                @if (($c['type'] ?? '') === 'seccion')
                                    <div class="col-12"><h6 class="text-primary border-bottom pb-1 mt-2">{{ $c['label'] }}</h6></div>
                                    @continue
                                @endif
                                <div class="col-md-{{ $c['col'] ?? 6 }}">
                                    @include('backend.catalogo.campo', ['c' => $c, 'nombre' => $c['name'], 'valor' => $cat->valorInicial($c), 'idc' => $p.'-'.($editando ? 'e' : 'n').'-'.$c['name']])
                                </div>
                            @endforeach
                        </div>
                    </form>
                @endforeach
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-success" onclick="Catalogos['{{ $p }}'].guardar()"><i class="fas fa-save"></i> Guardar</button>
            </div>
        </div>
    </div>
</div>

{{-- Modales de acciones con campos --}}
@foreach (array_merge($cat->acciones(), $cabecera) as $a)
    @continue(! isset($a['campos']) && ! isset($a['previa']))
    <div class="modal fade" id="{{ $p }}-accion-{{ $a['clave'] }}" tabindex="-1" data-backdrop="static">
        <div class="modal-dialog {{ $a['tamano'] ?? '' }}">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">{{ $a['tituloModal'] ?? $a['titulo'] }}</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="sr-encabezado-accion mb-2"></div>
                    @if (isset($a['descripcion']))<p class="text-muted">{{ $a['descripcion'] }}</p>@endif
                    <form autocomplete="off" onsubmit="return false">
                        <div class="row">
                            @foreach ($a['campos'] ?? [] as $c)
                                <div class="col-md-{{ $c['col'] ?? 12 }}">
                                    @include('backend.catalogo.campo', ['c' => $c, 'nombre' => $c['name'], 'valor' => $cat->valorInicial($c), 'idc' => $p.'-a-'.$a['clave'].'-'.$c['name']])
                                </div>
                            @endforeach
                        </div>
                    </form>
                    @if (isset($a['previa']))
                        <div class="sr-previa border rounded p-2 bg-light"></div>
                    @endif
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn {{ $a['clase'] ?? 'btn-primary' }}" onclick="Catalogos['{{ $p }}'].ejecutar('{{ $a['clave'] }}')">
                        <i class="{{ $a['icono'] ?? 'fas fa-check' }}"></i> {{ $a['boton'] ?? 'Confirmar' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
@endforeach

@php
    $columnasOrden = array_column($cat->columnas(), 'orden');
    $iOrden = array_search($cat->ordenInicial[0], array_map(fn ($c) => $c['orden'] ?? null, $cat->columnas()), true);
    $opcionesJs = [
        'p' => $p,
        'url' => url('admin/catalogo/'.$cat->slug),
        'params' => (object) $cat->params,
        'singular' => $cat->singular,
        'tituloNuevo' => $cat->etiquetaBotonNuevo(),
        'orden' => $iOrden !== false ? [[$iOrden, $cat->ordenInicial[1]]] : [],
        'ordenables' => array_map(fn ($c) => isset($c['orden']), $cat->columnas()),
        'acciones' => (object) collect(array_merge($cat->acciones(), $cabecera))->mapWithKeys(fn ($a) => [$a['clave'] => [
            'confirmar' => $a['confirmar'] ?? null,
            'modal' => isset($a['campos']) || isset($a['previa']),
            'previa' => isset($a['previa']),
            'titulo' => $a['titulo'],
        ]])->all(),
    ];
@endphp
@push('js')
    <script>
        $(function () {
            Catalogos['{{ $p }}'] = new Catalogo({!! json_encode($opcionesJs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!});
            // Enlaces del menú como "Nuevo Inmueble" (?nuevo=1) abren el formulario al entrar
            if (new URLSearchParams(location.search).get('nuevo') === '1' && $('#{{ $p }}-modal').length) Catalogos['{{ $p }}'].nuevo();
        });
    </script>
    @if ($cat->script)
        @include($cat->script, ['p' => $p, 'cat' => $cat])
    @endif
@endpush
