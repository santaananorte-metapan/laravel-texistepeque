@extends('backend.layouts.app')

@section('title', 'Lista de permisos')
@section('titulo', 'Lista de permisos')

@section('content')
    <section class="content-header px-0 pt-0">
        <a href="{{ route('admin.roles.index') }}" class="btn btn-default btn-sm"><i class="fas fa-arrow-left"></i> Volver a Roles</a>
        <button type="button" onclick="modalAgregar()" class="btn btn-success btn-sm">
            <i class="fas fa-pencil-alt"></i> Nuevo Permiso
        </button>
    </section>

    <div class="card card-gray-dark">
        <div class="card-header"><h3 class="card-title">Lista</h3></div>
        <div class="card-body">
            <p class="text-muted mb-2">Cada permiso habilita una sección del menú. Los permisos del sistema no se pueden eliminar; se quitan o agregan a los roles.</p>
            <div id="tablaDatatable"></div>
        </div>
    </div>

    <div class="modal fade" id="modalAgregar">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Nuevo Permiso Extra</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <form id="formulario-nuevo" onsubmit="return false">
                        <div class="form-group">
                            <label>Nombre</label>
                            <input type="text" maxlength="100" autocomplete="off" class="form-control" id="nombre-nuevo" placeholder="modulo.seccion">
                        </div>
                        <div class="form-group">
                            <label>Descripción</label>
                            <input type="text" maxlength="255" autocomplete="off" class="form-control" id="descripcion-nuevo">
                        </div>
                    </form>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-success" onclick="agregar()">Agregar</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalBorrar">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Borrar Permiso Global</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <p>Esta acción eliminará el permiso de todos los roles.</p>
                    <input type="hidden" id="idborrar">
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-danger" onclick="borrar()">Borrar</button>
                </div>
            </div>
        </div>
    </div>
@stop

@push('js')
    <script>
        $(function () { recargar(); });

        function recargar() {
            cargarTablaSimple('#tablaDatatable', "{{ url('/admin/roles/permisos-todos/tabla') }}");
        }

        function modalAgregar() {
            document.getElementById('formulario-nuevo').reset();
            $('#modalAgregar').modal('show');
        }

        function agregar() {
            const nombre = $('#nombre-nuevo').val().trim();
            if (nombre === '') { toastr.error('Nombre es requerido'); return; }
            openLoading();
            axios.post(urlAdmin + '/admin/permisos/extra-nuevo', { nombre: nombre, descripcion: $('#descripcion-nuevo').val() })
                .then(r => {
                    closeLoading();
                    if (r.data.success === 1) { toastr.error('Permiso repetido'); }
                    else { toastr.success('Permiso agregado'); $('#modalAgregar').modal('hide'); recargar(); }
                })
                .catch(e => mostrarError(e, 'Error al guardar'));
        }

        function modalBorrar(id) {
            $('#idborrar').val(id);
            $('#modalBorrar').modal('show');
        }

        function borrar() {
            openLoading();
            axios.post(urlAdmin + '/admin/permisos/extra-borrar', { idpermiso: $('#idborrar').val() })
                .then(r => {
                    closeLoading();
                    $('#modalBorrar').modal('hide');
                    if (r.data.success === 1) { toastr.success('Permiso eliminado'); recargar(); }
                    else { toastr.error(r.data.mensaje || 'Error al eliminar'); }
                })
                .catch(e => mostrarError(e, 'Error al eliminar'));
        }
    </script>
@endpush
