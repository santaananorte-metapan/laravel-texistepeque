@extends('backend.layouts.app')

@section('title', 'Roles')
@section('titulo', 'Roles')

@section('content')
    <div id="divcontenedor">
        <section class="content-header px-0 pt-0">
            <button type="button" onclick="modalAgregar()" class="btn btn-success btn-sm">
                <i class="fas fa-pencil-alt"></i> Nuevo Rol
            </button>
            <button type="button" onclick="vistaPermisos()" class="btn btn-success btn-sm">
                <i class="fas fa-list-alt"></i> Lista de Permisos
            </button>
        </section>

        <div class="card card-gray-dark">
            <div class="card-header"><h3 class="card-title">Lista</h3></div>
            <div class="card-body">
                <p class="text-muted mb-2">Cada rol es un módulo del sistema. A cada usuario se le asigna un rol y ve solo las pantallas cuyos permisos tenga ese rol. Use <b>Editar</b> para agregar o quitar permisos.</p>
                <div id="tablaDatatable"></div>
            </div>
        </div>

        <div class="modal fade" id="modalAgregar">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title">Nuevo Rol</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <form id="formulario-nuevo" onsubmit="return false">
                            <div class="form-group">
                                <label>Nombre</label>
                                <input type="text" autocomplete="off" maxlength="30" class="form-control" id="nombre-nuevo" placeholder="Nombre">
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                        <button type="button" class="btn btn-success" onclick="agregarRol()">Agregar</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modalBorrar">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title">Borrar Rol Global</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <p>Esta acción eliminará el Rol con todos sus Permisos.</p>
                        <input type="hidden" id="idborrar">
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                        <button type="button" class="btn btn-danger" onclick="borrar()">Borrar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@push('js')
    <script>
        $(function () { recargar(); });

        function recargar() {
            cargarTablaSimple('#tablaDatatable', "{{ url('/admin/roles/tabla') }}");
        }

        function verInformacion(id) {
            window.location.href = "{{ url('/admin/roles/lista/permisos') }}/" + id;
        }

        function vistaPermisos() {
            window.location.href = "{{ url('/admin/roles/permisos/lista') }}";
        }

        function modalAgregar() {
            document.getElementById('formulario-nuevo').reset();
            $('#modalAgregar').modal('show');
        }

        function modalBorrar(id) {
            $('#idborrar').val(id);
            $('#modalBorrar').modal('show');
        }

        function borrar() {
            openLoading();
            axios.post(urlAdmin + '/admin/roles/borrar-global', { idrol: $('#idborrar').val() })
                .then(r => {
                    closeLoading();
                    $('#modalBorrar').modal('hide');
                    if (r.data.success === 1) { toastr.success('Rol global eliminado'); recargar(); }
                    else { toastr.error(r.data.mensaje || 'Error al eliminar'); }
                })
                .catch(e => mostrarError(e, 'Error al eliminar'));
        }

        function agregarRol() {
            const nombre = document.getElementById('nombre-nuevo').value.trim();
            if (nombre === '') { toastr.error('Nombre es requerido'); return; }
            if (nombre.length > 30) { toastr.error('Máximo 30 caracteres para Nombre'); return; }

            openLoading();
            axios.post(urlAdmin + '/admin/permisos/nuevo-rol', { nombre: nombre })
                .then(r => {
                    closeLoading();
                    if (r.data.success === 1) { toastr.error('Rol repetido, cambie el nombre'); }
                    else if (r.data.success === 2) { toastr.success('Rol agregado'); $('#modalAgregar').modal('hide'); recargar(); }
                    else { toastr.error('Error al guardar'); }
                })
                .catch(e => mostrarError(e, 'Error al guardar'));
        }
    </script>
@endpush
