@extends('errors.layout')

@section('codigo', '503')
@section('tipo', 'info')
@section('icono', 'fas fa-cogs')
@section('titulo', 'Sistema en mantenimiento')

@section('mensaje')
        <p>Estamos haciendo mejoras en el sistema.</p>
        <p class="sr-ayuda">Vuelva a intentar en unos minutos.</p>
@endsection

@section('botones')
    <button type="button" class="sr-btn principal" onclick="location.reload()"><i class="fas fa-redo"></i> Intentar de nuevo</button>
@endsection
