@extends('backend.layouts.app')

@section('title', $cat->titulo)
@section('titulo', $cat->titulo)

@section('content')
    @if ($cat->descripcion)
        <p class="text-muted mb-2">{!! $cat->descripcion !!}</p>
    @endif
    @if ($cat->encabezado)
        @include($cat->encabezado, ['cat' => $cat])
    @endif
    @if ($cat->mostrarLista())
        @include('backend.catalogo.componente', ['cat' => $cat])
    @endif
@stop
