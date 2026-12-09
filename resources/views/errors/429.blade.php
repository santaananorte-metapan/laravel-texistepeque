@extends('errors.layout')

@section('codigo', '429')
@section('tipo', 'aviso')
@section('icono', 'fas fa-stopwatch')
@section('titulo', 'Demasiados intentos')

@section('mensaje')
        <p>Se hicieron muchas solicitudes en poco tiempo.</p>
        <p class="sr-ayuda">Espere un momento e intente de nuevo.</p>
@endsection
