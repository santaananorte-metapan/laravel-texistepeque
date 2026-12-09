@extends('errors.layout')

@section('codigo', '419')
@section('tipo', 'aviso')
@section('icono', 'fas fa-hourglass-end')
@section('titulo', 'La página venció')

@section('mensaje')
        <p>La página estuvo abierta mucho tiempo sin uso y, por seguridad, ya no es válida.</p>
        <p class="sr-ayuda">Regrese, recargue la página e intente de nuevo.</p>
@endsection
