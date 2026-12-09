@php($p = $cat->idHtml())
<div class="text-nowrap">
    @if ($cat->puedeEditar($r))
        <button type="button" class="btn btn-primary btn-xs" onclick="Catalogos['{{ $p }}'].editar({{ $r->getKey() }})">
            <i class="fas fa-pencil-alt"></i> Editar
        </button>
    @endif
    @foreach ($cat->acciones() as $a)
        @continue(isset($a['visible']) && ! $a['visible']($r))
        @if (isset($a['url']))
            <a href="{{ $a['url']($r) }}" class="btn {{ $a['clase'] ?? 'btn-secondary' }} btn-xs" @if ($a['nuevaPestana'] ?? true) target="_blank" @endif>
                <i class="{{ $a['icono'] ?? 'fas fa-external-link-alt' }}"></i> {{ $a['titulo'] }}
            </a>
        @else
            <button type="button" class="btn {{ $a['clase'] ?? 'btn-secondary' }} btn-xs" onclick="Catalogos['{{ $p }}'].accion('{{ $a['clave'] }}', {{ $r->getKey() }})">
                <i class="{{ $a['icono'] ?? 'fas fa-bolt' }}"></i> {{ $a['titulo'] }}
            </button>
        @endif
    @endforeach
    @if ($cat->puedeBorrar($r))
        <button type="button" class="btn btn-danger btn-xs" onclick="Catalogos['{{ $p }}'].borrar({{ $r->getKey() }})">
            <i class="fas fa-trash-alt"></i> Eliminar
        </button>
    @endif
</div>
