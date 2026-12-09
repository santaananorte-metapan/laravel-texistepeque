@extends('backend.layouts.app')

@section('title', 'Inicio')

@section('content_header')
    <div class="sr-bienvenida">
        <h1>{{ $sistemaActual === "E" ? "Facturación de Empresas" : "Facturación de Inmuebles" }}</h1>
        <span>{{ config("texis.institucion") }} · {{ config("texis.distrito") }}</span>
    </div>
@stop

@section('content')
    <div class="row">
        @forelse ($tarjetas as $c)
            <div class="col-xl-3 col-md-6">
                <a @if ($c['url']) href="{{ $c['url'] }}" @endif class="sr-bloque sr-{{ $c['color'] }}">
                    <div class="sr-bloque-cuerpo">
                        <div>
                            <div class="sr-bloque-valor">{{ $c['valor'] }}</div>
                            <div class="sr-bloque-titulo">{{ $c['titulo'] }}</div>
                        </div>
                        <i class="fas fa-money-bill-alt sr-bloque-icono"></i>
                    </div>
                    <div class="sr-bloque-pie">
                        <span>{{ $c['pie'] }}</span>
                        <i class="{{ $c['iconoPie'] }}"></i>
                    </div>
                </a>
            </div>
        @empty
            <div class="col-12"><div class="alert alert-info">Use el menú de la izquierda para trabajar en su módulo.</div></div>
        @endforelse
    </div>
@stop
