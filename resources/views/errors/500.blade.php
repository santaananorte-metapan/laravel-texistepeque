@extends('errors.layout')

@section('codigo', '500')
@section('tipo', 'error')
@section('icono', 'fas fa-tools')
@section('titulo', 'Ocurrió un error en el sistema')

@section('mensaje')
        <p>Algo salió mal al procesar su solicitud. No es un problema de su parte.</p>
        <p class="sr-ayuda">Intente de nuevo en unos minutos. Si el problema continúa, avise al área de informática.</p>
@endsection
