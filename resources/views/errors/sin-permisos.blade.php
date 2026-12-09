@extends('backend.layouts.app')

@section('title', 'Sin permisos')
@section('titulo', 'Sin permisos asignados')

@section('content')
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        Su usuario no tiene un módulo asignado o su rol no tiene permisos. Solicite al administrador que le asigne un rol en
        <b>Roles y Permisos → Usuarios</b>.
    </div>
@stop
