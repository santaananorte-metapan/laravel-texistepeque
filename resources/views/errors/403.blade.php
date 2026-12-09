@extends('errors.layout')

@section('codigo', '403')
@section('tipo', 'aviso')
@section('icono', 'fas fa-user-lock')
@section('titulo', 'No tiene permiso para entrar aquí')

@section('mensaje')
        <p>Su usuario no tiene acceso a esta sección del sistema.</p>
        <p class="sr-ayuda">Si cree que debería tenerlo, pida al administrador que revise el rol asignado a su usuario.</p>
@endsection
