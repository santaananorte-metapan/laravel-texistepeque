@extends('adminlte::page')

{{-- Layout base de todas las pantallas del sistema (AdminLTE). --}}

{{-- Junto al logo se muestra el módulo (rol) del usuario que inició sesión --}}
@php(config(['adminlte.logo' => 'Texistepeque']))

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between">
        <h1 class="m-0 text-dark">@yield('titulo')</h1>
        <div class="mt-1">@yield('botones')</div>
    </div>
@stop

@section('content_top_nav_right')
    {{-- Sistema activo: Inmuebles (FACTURAR) o Empresas (FACTUEMP); solo para quien factura --}}
    @canany(\App\Support\Permisos::FACTURACION)
    <li class="nav-item">
        <div class="btn-group btn-group-sm mt-1 mr-2" role="group">
            @foreach (\App\Support\Sistema::NOMBRES as $k => $nombre)
                <a href="{{ route('admin.sistema.cambiar', $k) }}" class="btn {{ $sistemaActual === $k ? 'btn-primary' : 'btn-outline-secondary' }}">
                    <i class="fas {{ $k === 'E' ? 'fa-store' : 'fa-home' }}"></i> {{ $nombre }}
                </a>
            @endforeach
        </div>
    </li>
    @endcanany
    <li class="nav-item">
        <span class="nav-link sr-usuario">
            <i class="fas fa-user-circle"></i>
            {{ auth()->user()->name }}
        </span>
    </li>
@endsection

@section('footer')
    <small>Alcaldía Municipal de Santa Ana Norte — Distrito de Texistepeque</small>

    {{-- Cerrar sesión: el enlace está en el menú lateral y envía este formulario (POST) --}}
    <form id="form-cerrar-sesion" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>

@stop

@prepend('css')
    <link rel="icon" type="image/png" href="{{ asset('images/logo-escudo.png') }}">
    <link rel="stylesheet" href="{{ asset('css/sistema.css') }}?v={{ filemtime(public_path('css/sistema.css')) }}">
@endprepend

@prepend('js')
    <script src="{{ asset('js/axios.min.js') }}"></script>
    <script>const urlAdmin = "{{ url('/') }}";</script>
    <script src="{{ asset('js/sistema.js') }}?v=4"></script>
    <script src="{{ asset('js/catalogo.js') }}?v=3"></script>
@endprepend
