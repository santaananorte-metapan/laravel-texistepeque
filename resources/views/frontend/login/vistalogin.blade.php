@extends('frontend.login.layout')

@section('titulo', 'Iniciar sesión')

@section('contenido')
    <h1>Iniciar sesión</h1>
    <div class="sr-sub">Ingrese su usuario y contraseña</div>

    @if (session('estado'))
        <div class="alert alert-success">{{ session('estado') }}</div>
    @endif

    <form id="form-acceso" method="POST" action="{{ route('login.post') }}" autocomplete="off" novalidate>
        @csrf
        <div class="form-group">
            <label for="usuario">Usuario<span class="text-danger">*</span></label>
            <input type="text" id="usuario" name="usuario" class="form-control"
                   autocomplete="off" autocapitalize="none" spellcheck="false" autofocus>
        </div>
        <div class="form-group">
            <label for="password">Contraseña<span class="text-danger">*</span></label>
            <div class="input-group">
                <input type="password" id="password" name="password" class="form-control" maxlength="72" autocomplete="off">
                <div class="input-group-append">
                    <button type="button" class="btn btn-outline-secondary" data-ver-clave="password" title="Mostrar contraseña"><i class="fas fa-eye"></i></button>
                </div>
            </div>
        </div>
        <button type="submit" class="btn sr-btn mt-2">Iniciar sesión</button>
    </form>
@endsection

@section('enlace')
    <a href="{{ route('password.request') }}">¿Olvidó su contraseña?</a>
@endsection

@push('js')
    <script>
        formularioAcceso('#form-acceso', function (f) {
            var e = [];
            if (f.usuario.value.trim() === '') e.push(['usuario', 'El usuario es requerido.']);
            if (f.password.value === '') e.push(['password', 'La contraseña es requerida.']);
            return e;
        });
    </script>
@endpush
