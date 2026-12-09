@extends('errors.layout')

@section('codigo', '404')
@section('tipo', 'info')
@section('icono', 'fas fa-search')
@section('titulo', 'Página no encontrada')

@section('mensaje')
        <p>La dirección que escribió no existe o la página fue movida.</p>
        <p class="sr-ayuda">Revise que la dirección esté bien escrita o regrese al inicio del sistema.</p>
@endsection
