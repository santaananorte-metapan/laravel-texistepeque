@extends('backend.layouts.app')

@section('title', 'Mi perfil')
@section('titulo', 'Mi perfil')

@section('content')
    <div class="row">
        <div class="col-lg-6">
            <div class="card card-gray-dark card-outline">
                <div class="card-header"><h3 class="card-title">Datos de acceso</h3></div>
                <div class="card-body">
                    <form id="formulario-perfil" autocomplete="off" onsubmit="return false">
                        <div class="form-group">
                            <label>Usuario</label>
                            <input type="text" class="form-control" value="{{ $u->usuario }}" disabled>
                            <small class="text-muted">Rol: {{ $u->rol_nombre }}. El usuario y el rol los cambia el administrador.</small>
                        </div>
                        <div class="form-group">
                            <label>Nombre completo</label>
                            <input type="text" name="name" class="form-control" value="{{ $u->name }}" maxlength="100">
                        </div>
                        <div class="form-group">
                            <label>Correo (opcional, para recuperar la contraseña)</label>
                            <input type="email" name="email" class="form-control" value="{{ $u->email }}" maxlength="150">
                        </div>
                        <hr>
                        <p class="text-muted mb-2">Para cambiar la contraseña llene los tres campos; si no, déjelos en blanco.</p>
                        <div class="form-group">
                            <label>Contraseña actual</label>
                            <input type="password" name="actual" class="form-control" autocomplete="off">
                        </div>
                        <div class="form-group">
                            <label>Nueva contraseña</label>
                            <input type="password" name="password" class="form-control" maxlength="72" autocomplete="new-password">
                        </div>
                        <div class="form-group">
                            <label>Confirmar nueva contraseña</label>
                            <input type="password" name="password_confirmation" class="form-control" maxlength="72" autocomplete="new-password">
                        </div>
                    </form>
                </div>
                <div class="card-footer text-right">
                    <button type="button" class="btn btn-primary" onclick="guardarPerfil()"><i class="fas fa-save"></i> Guardar</button>
                </div>
            </div>
        </div>
    </div>
@stop

@push('js')
    <script>
        function guardarPerfil() {
            openLoading();
            axios.post(urlAdmin + '/admin/perfil/actualizar', new FormData(document.getElementById('formulario-perfil')))
                .then(r => {
                    closeLoading();
                    toastr.success(r.data.mensaje);
                    $('#formulario-perfil [type=password]').val('');
                })
                .catch(e => mostrarError(e, 'Error al actualizar'));
        }
    </script>
@endpush
