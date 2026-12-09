@extends('backend.layouts.app')

@section('title', $cat->titulo)
@section('titulo', $cat->titulo)

@section('content')
    @if ($cat->descripcion)
        <p class="text-muted mb-2">{!! $cat->descripcion !!}</p>
    @endif
    @include('backend.catalogo.componente', ['cat' => $cat])
@stop
