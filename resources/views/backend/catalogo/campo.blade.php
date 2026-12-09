{{-- Un campo de formulario. Variables: $c (definición), $cat (catálogo), $nombre (name HTML), $valor (inicial), $idc (id HTML) --}}
@php
    $tipo = $c['type'] ?? 'text';
    $nombre = $nombre ?? $c['name'];
    $idc = $idc ?? null;
    $req = ($c['required'] ?? false);
    $valor = $valor ?? null;
    $ph = $c['placeholder'] ?? '';
    $ro = ($c['readonly'] ?? false) ? 'readonly' : '';
    $extra = collect($c['attrs'] ?? [])->map(fn ($v, $k) => $k.'="'.e($v).'"')->implode(' ');
@endphp

@if ($tipo === 'hidden')
    <input type="hidden" name="{{ $nombre }}" value="{{ $valor }}" data-campo="{{ $c['name'] }}">
@elseif ($tipo === 'repeater')
    <div class="sr-repeater" data-campo="{{ $c['name'] }}" data-nombre="{{ $nombre }}">
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-1">
                <thead class="thead-light">
                    <tr>
                        @foreach ($c['campos'] as $s)
                            <th style="{{ isset($s['ancho']) ? 'width:'.$s['ancho'] : '' }}">{{ $s['label'] ?? $s['name'] }}@if ($s['required'] ?? false)<span class="text-danger">*</span>@endif</th>
                        @endforeach
                        <th style="width:40px"></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
        <template>
            <tr>
                @foreach ($c['campos'] as $s)
                    <td>@include('backend.catalogo.campo', ['c' => $s + ['sinEtiqueta' => true], 'nombre' => $nombre.'[__i__]['.$s['name'].']', 'valor' => null, 'idc' => null])</td>
                @endforeach
                <td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm sr-quitar" title="Quitar"><i class="fas fa-times"></i></button></td>
            </tr>
        </template>
        <button type="button" class="btn btn-outline-success btn-sm sr-agregar"><i class="fas fa-plus"></i> {{ $c['agregar'] ?? 'Agregar línea' }}</button>
        @if (isset($c['help']))<small class="form-text text-muted">{{ $c['help'] }}</small>@endif
    </div>
@else
    <div class="form-group {{ ($c['sinEtiqueta'] ?? false) ? 'mb-0' : '' }}">
        @unless ($c['sinEtiqueta'] ?? false)
            @if ($tipo !== 'toggle')
                <label @if ($idc) for="{{ $idc }}" @endif>{{ $c['label'] ?? $c['name'] }}@if ($req)<span class="text-danger">*</span>@endif</label>
            @endif
        @endunless

        @switch($tipo)
            @case('textarea')
                <textarea name="{{ $nombre }}" @if ($idc) id="{{ $idc }}" @endif class="form-control" rows="{{ $c['rows'] ?? 2 }}" placeholder="{{ $ph }}" {{ $ro }} data-campo="{{ $c['name'] }}" {!! $extra !!}>{{ $valor }}</textarea>
                @break

            @case('select')
                @php($ops = $cat::opciones($c))
                <div class="{{ ($c['nuevoContribuyente'] ?? false) && ! ($c['sinEtiqueta'] ?? false) ? 'input-group flex-nowrap' : '' }}">
                    <select name="{{ $nombre }}" @if ($idc) id="{{ $idc }}" @endif class="form-control {{ isset($c['ajax']) || count($ops) > 8 || ($c['buscable'] ?? false) ? 'select2' : '' }}"
                            @if (isset($c['ajax'])) data-ajax="{{ $c['ajax'] }}" @endif data-placeholder="{{ $ph ?: 'Seleccione...' }}"
                            data-campo="{{ $c['name'] }}" {{ $ro ? 'disabled' : '' }} {!! $extra !!}>
                        @if (! isset($c['ajax']))<option value="">{{ $ph ?: '— Seleccione —' }}</option>@else<option value=""></option>@endif
                        @foreach ($ops as $k => $v)
                            <option value="{{ $k }}" @selected((string) $valor === (string) $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                    @if (($c['nuevoContribuyente'] ?? false) && ! ($c['sinEtiqueta'] ?? false))
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-secondary" title="Registrar contribuyente nuevo" onclick="nuevoContribuyenteRapido(this)"><i class="fas fa-user-plus"></i></button>
                        </div>
                    @endif
                </div>
                @break

            @case('multiselect')
                <select name="{{ $nombre }}[]" multiple class="form-control select2" data-placeholder="{{ $ph ?: 'Seleccione...' }}" data-campo="{{ $c['name'] }}" {!! $extra !!}>
                    @foreach ($cat::opciones($c) as $k => $v)
                        <option value="{{ $k }}">{{ $v }}</option>
                    @endforeach
                </select>
                @break

            @case('checkboxes')
                <div class="row" data-campo="{{ $c['name'] }}" data-tipo="checkboxes">
                    @foreach ($cat::opciones($c) as $k => $v)
                        <div class="col-md-{{ $c['colOpcion'] ?? 3 }}">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" name="{{ $nombre }}[]" value="{{ $k }}" id="{{ ($idc ?: 'cb') }}-{{ $loop->index }}">
                                <label class="custom-control-label font-weight-normal" for="{{ ($idc ?: 'cb') }}-{{ $loop->index }}">{{ $v }}</label>
                            </div>
                        </div>
                    @endforeach
                </div>
                @break

            @case('toggle')
                <div class="custom-control custom-switch {{ ($c['sinEtiqueta'] ?? false) ? '' : 'mt-md-4 pt-md-2' }}">
                    <input type="hidden" name="{{ $nombre }}" value="0">
                    <input type="checkbox" class="custom-control-input" name="{{ $nombre }}" value="1" @if ($idc) id="{{ $idc }}" @endif data-campo="{{ $c['name'] }}" @checked($valor ?? ($c['default'] ?? false))>
                    <label class="custom-control-label" @if ($idc) for="{{ $idc }}" @endif>{{ ($c['sinEtiqueta'] ?? false) ? '' : ($c['label'] ?? $c['name']) }}</label>
                </div>
                @break

            @case('file')
                <input type="file" name="{{ $nombre }}" class="form-control-file" @if (isset($c['accept'])) accept="{{ $c['accept'] }}" @endif data-campo="{{ $c['name'] }}">
                <div class="sr-archivo-actual small mt-1" data-campo-archivo="{{ $c['name'] }}"></div>
                @break

            @case('info')
                <div class="form-control-plaintext font-weight-bold" data-campo="{{ $c['name'] }}" data-tipo="info">{{ $valor }}</div>
                @break

            @case('money')
                <div class="input-group">
                    <div class="input-group-prepend"><span class="input-group-text">$</span></div>
                    <input type="number" step="{{ $c['step'] ?? '0.01' }}" min="{{ $c['min'] ?? 0 }}" name="{{ $nombre }}" @if ($idc) id="{{ $idc }}" @endif class="form-control text-right" value="{{ $valor }}" placeholder="{{ $ph }}" {{ $ro }} data-campo="{{ $c['name'] }}" {!! $extra !!}>
                </div>
                @break

            @default
                <input type="{{ ['number' => 'number', 'date' => 'date', 'email' => 'email', 'month' => 'month'][$tipo] ?? 'text' }}"
                       @if ($tipo === 'number') step="{{ $c['step'] ?? 'any' }}" @endif
                       name="{{ $nombre }}" @if ($idc) id="{{ $idc }}" @endif class="form-control" value="{{ $valor }}" placeholder="{{ $ph }}"
                       autocomplete="off" {{ $ro }} data-campo="{{ $c['name'] }}" {!! $extra !!}
                       @if (isset($c['lista'])) list="{{ $idc ?: $c['name'] }}-lista" @endif>
                @if (isset($c['lista']))
                    <datalist id="{{ $idc ?: $c['name'] }}-lista">@foreach ($c['lista'] as $o)<option value="{{ $o }}">@endforeach</datalist>
                @endif
        @endswitch

        @if (isset($c['help']) && ! ($c['sinEtiqueta'] ?? false))
            <small class="form-text text-muted">{{ $c['help'] }}</small>
        @endif
    </div>
@endif
