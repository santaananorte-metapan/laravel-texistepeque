@extends('errors.layout')

@section('codigo', '401')
@section('tipo', 'info')
@section('icono', 'fas fa-lock')
@section('titulo', 'Debe iniciar sesión')

@section('mensaje')
        <p>Para ver esta página primero debe ingresar con su usuario y contraseña.</p>
@endsection

@section('botones')
    <a class="sr-btn principal" href="{{ route('login') }}"><i class="fas fa-sign-in-alt"></i> Iniciar sesión</a>
@endsection
