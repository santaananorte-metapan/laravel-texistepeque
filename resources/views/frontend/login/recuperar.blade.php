@extends('frontend.login.layout')

@section('titulo', 'Recuperar contraseña')

@section('contenido')
    <h1>Recuperar contraseña</h1>
    <div class="sr-sub">Escriba el correo registrado en su usuario y le enviaremos un enlace para crear una nueva contraseña.</div>

    <div id="aviso-enviado" class="alert alert-success" style="display:none"></div>

    <form id="form-recuperar" method="POST" action="{{ route('password.email') }}" autocomplete="off" novalidate>
        @csrf
        <div class="form-group">
            <label for="email">Correo<span class="text-danger">*</span></label>
            <input type="email" id="email" name="email" class="form-control" autocomplete="off" autofocus>
        </div>
        <button type="submit" class="btn sr-btn mt-2">Enviar enlace</button>
    </form>
@endsection

@section('enlace')
    <a href="{{ route('login') }}">← Volver a iniciar sesión</a>
@endsection

@push('js')
    <script>
        formularioAcceso('#form-recuperar', function (f) {
            var v = f.email.value.trim();
            if (v === '') return [['email', 'El correo es requerido.']];
            if (!correoValido(v)) return [['email', 'Escriba un correo válido, por ejemplo: nombre@dominio.com']];
            return [];
        }, function (r, f) {
            var aviso = document.getElementById('aviso-enviado');
            aviso.textContent = r.mensaje;
            aviso.style.display = '';
            toastr.success('Solicitud enviada.');
            f.reset();
        });
    </script>
@endpush
