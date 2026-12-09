@extends('errors.layout')

@section('codigo', '405')
@section('tipo', 'aviso')
@section('icono', 'fas fa-ban')
@section('titulo', 'Acción no permitida')

@section('mensaje')
        <p>La página no acepta esta forma de acceso.</p>
        <p class="sr-ayuda">Regrese a la pantalla anterior e intente de nuevo usando los botones del sistema.</p>
@endsection
