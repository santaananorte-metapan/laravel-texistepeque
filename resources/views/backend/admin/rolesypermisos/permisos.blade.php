@extends('backend.layouts.app')

@section('title', 'Usuarios')
@section('titulo', 'Usuarios')

@section('content')
    <div id="divcontenedor">
        <section class="content-header px-0 pt-0">
            <button type="button" onclick="modalAgregar()" class="btn btn-success btn-sm">
                <i class="fas fa-pencil-alt"></i> Nuevo Usuario
            </button>
        </section>

        <div class="card card-gray-dark">
            <div class="card-header"><h3 class="card-title">Lista</h3></div>
            <div class="card-body">
                <p class="text-muted mb-2">El <b>rol</b> define el módulo que verá el usuario (Cuentas Corrientes o Colecturía).</p>
                <div id="tablaDatatable"></div>
            </div>
        </div>

        @foreach (['nuevo' => 'Nuevo Usuario', 'editar' => 'Editar Usuario'] as $modo => $titulo)
            <div class="modal fade" id="modal-{{ $modo }}">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h4 class="modal-title">{{ $titulo }}</h4>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        </div>
                        <div class="modal-body">
                            <form id="formulario-{{ $modo }}" autocomplete="off" onsubmit="return false">
                                <input type="hidden" name="id">
                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label>Rol (módulo)<span class="text-danger">*</span></label>
                                        <select class="form-control" name="rol">
                                            @foreach($roles as $key => $value)
                                                <option value="{{ $key }}">{{ $value }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-12 form-group">
                                        <label>Nombre completo<span class="text-danger">*</span></label>
                                        <input type="text" maxlength="100" autocomplete="off" class="form-control" name="nombre">
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Usuario (para iniciar sesión)<span class="text-danger">*</span></label>
                                        <input type="text" maxlength="50" autocomplete="off" class="form-control" name="usuario" placeholder="Ej.: jperez">
                                        <small class="text-muted">Sin espacios; letras, números, guion o guion bajo.</small>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Correo (opcional)</label>
                                        <input type="email" maxlength="150" autocomplete="off" class="form-control" name="email">
                                        <small class="text-muted">Solo para recuperar la contraseña por correo.</small>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Contraseña @if($modo === 'nuevo')<span class="text-danger">*</span>@endif</label>
                                        <input type="text" maxlength="72" autocomplete="off" class="form-control" name="password" placeholder="{{ $modo === 'nuevo' ? 'Mínimo 8 caracteres' : 'Déjela en blanco para no cambiarla' }}">
                                    </div>
                                    @if ($modo === 'editar')
                                        <div class="col-md-6 form-group">
                                            <div class="custom-control custom-switch mt-md-4 pt-md-2">
                                                <input type="checkbox" class="custom-control-input" id="activo-editar" name="activo" value="1">
                                                <label class="custom-control-label" for="activo-editar">Usuario activo (puede iniciar sesión)</label>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                            <button type="button" class="btn {{ $modo === 'nuevo' ? 'btn-success' : 'btn-primary' }}" onclick="{{ $modo === 'nuevo' ? 'nuevoUsuario()' : 'actualizar()' }}">Guardar</button>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@stop

@push('js')
    <script>
        $(function () { recargar(); });

        function recargar() {
            cargarTablaSimple('#tablaDatatable', "{{ url('/admin/permisos/tabla') }}");
        }

        function validarFormulario(f, nuevo) {
            if (f.nombre.value.trim() === '') { toastr.error('Nombre es requerido'); return false; }
            if (f.usuario.value.trim() === '') { toastr.error('Usuario es requerido'); return false; }
            if (nuevo && f.password.value === '') { toastr.error('Contraseña es requerida'); return false; }
            if (f.password.value !== '' && f.password.value.length < 8) { toastr.error('Mínimo 8 caracteres para contraseña'); return false; }
            if (f.rol.value === '') { toastr.error('Rol es requerido'); return false; }
            return true;
        }

        function modalAgregar() {
            document.getElementById('formulario-nuevo').reset();
            $('#modal-nuevo').modal('show');
        }

        function nuevoUsuario() {
            const f = document.getElementById('formulario-nuevo');
            if (!validarFormulario(f, true)) return;
            openLoading();
            axios.post(urlAdmin + '/admin/permisos/nuevo-usuario', new FormData(f))
                .then(r => {
                    closeLoading();
                    if (r.data.success === 2) { toastr.success('Agregado'); $('#modal-nuevo').modal('hide'); recargar(); }
                    else { toastr.error('Error al guardar'); }
                })
                .catch(e => mostrarError(e, 'Error al guardar'));
        }

        function verInformacion(id) {
            openLoading();
            const f = document.getElementById('formulario-editar');
            f.reset();
            axios.post(urlAdmin + '/admin/permisos/info-usuario', { id: id })
                .then(r => {
                    closeLoading();
                    if (r.data.success !== 1) { toastr.error('Información no encontrada'); return; }
                    const i = r.data.info;
                    f.id.value = i.id;
                    f.nombre.value = i.name;
                    f.usuario.value = i.usuario;
                    f.email.value = i.email || '';
                    f.activo.checked = !!i.activo;
                    f.rol.value = r.data.idrol[0] || '';
                    $('#modal-editar').modal('show');
                })
                .catch(e => mostrarError(e, 'Información no encontrada'));
        }

        function actualizar() {
            const f = document.getElementById('formulario-editar');
            if (!validarFormulario(f, false)) return;
            const fd = new FormData(f);
            if (!f.activo.checked) fd.append('activo', '0');
            openLoading();
            axios.post(urlAdmin + '/admin/permisos/editar-usuario', fd)
                .then(r => {
                    closeLoading();
                    if (r.data.success === 2) { toastr.success('Actualizado'); $('#modal-editar').modal('hide'); recargar(); }
                    else { toastr.error('Error al actualizar'); }
                })
                .catch(e => mostrarError(e, 'Error al actualizar'));
        }
    </script>
@endpush
