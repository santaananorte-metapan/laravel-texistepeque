@extends('frontend.login.layout')

@section('titulo', 'Nueva contraseña')

@section('contenido')
    <h1>Nueva contraseña</h1>
    <div class="sr-sub">Escriba y confirme su nueva contraseña.</div>

    <form id="form-restablecer" method="POST" action="{{ route('password.update') }}" autocomplete="off" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        {{-- El correo viene en el enlace y solo sirve para identificar al usuario: no se muestra --}}
        <input type="hidden" name="email" value="{{ $email }}">
        <div class="form-group">
            <label for="password">Nueva contraseña<span class="text-danger">*</span></label>
            <div class="input-group">
                <input type="password" id="password" name="password" class="form-control" maxlength="72" autocomplete="new-password">
                <div class="input-group-append">
                    <button type="button" class="btn btn-outline-secondary" data-ver-clave="password,password_confirmation" title="Mostrar"><i class="fas fa-eye"></i></button>
                </div>
            </div>
            <small class="text-muted">Mínimo 8 caracteres.</small>
        </div>
        <div class="form-group">
            <label for="password_confirmation">Confirmar contraseña<span class="text-danger">*</span></label>
            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" maxlength="72" autocomplete="new-password">
        </div>
        <button type="submit" class="btn sr-btn mt-2">Guardar nueva contraseña</button>
    </form>
@endsection

@section('enlace')
    <a href="{{ route('login') }}">← Volver a iniciar sesión</a>
@endsection

@push('js')
    <script>
        formularioAcceso('#form-restablecer', function (f) {
            var e = [];
            if (f.email.value.trim() === '') e.push(['email', 'El enlace no está completo. Ábralo de nuevo desde el correo o solicite uno nuevo.']);
            if (f.password.value === '') e.push(['password', 'La nueva contraseña es requerida.']);
            else if (f.password.value.length < 8) e.push(['password', 'La contraseña debe tener al menos 8 caracteres.']);
            if (f.password_confirmation.value === '') e.push(['password_confirmation', 'Confirme la nueva contraseña.']);
            else if (f.password.value !== '' && f.password.value !== f.password_confirmation.value) e.push(['password_confirmation', 'Las contraseñas no coinciden.']);
            return e;
        });
    </script>
@endpush
