@extends('backend.layouts.app')

@section('title', 'Permisos del rol')
@section('titulo')
    Permisos del rol: {{ \App\Models\User::ROLES[$rol->name] ?? $rol->name }}
@endsection

@section('content')
    <section class="content-header px-0 pt-0">
        <a href="{{ route('admin.roles.index') }}" class="btn btn-default btn-sm"><i class="fas fa-arrow-left"></i> Volver a Roles</a>
        <button type="button" onclick="modalAgregar()" class="btn btn-success btn-sm">
            <i class="fas fa-pencil-alt"></i> Agregar Permiso
        </button>
    </section>

    <div class="card card-primary">
        <div class="card-header"><h3 class="card-title">Lista</h3></div>
        <div class="card-body">
            <div id="tablaDatatable"></div>
        </div>
    </div>

    <div class="modal fade" id="modalAgregar">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Nuevo Permiso</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <form id="formulario-nuevo" onsubmit="return false">
                        <div class="form-group">
                            <label>Permiso</label>
                            <select class="form-control select2" id="permiso-nuevo" style="width:100%">
                                @foreach($permisos as $key => $value)
                                    <option value="{{ $key }}">{{ $value }}</option>
                                @endforeach
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-success" onclick="agregarPermiso()">Agregar</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalBorrar">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Borrar Permiso</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <p>El rol dejará de tener este permiso.</p>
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
        const idRol = {{ $id }};

        $(function () { recargar(); });

        function recargar() {
            cargarTablaSimple('#tablaDatatable', "{{ url('/admin/roles/permisos/tabla') }}/" + idRol);
        }

        function modalBorrar(id) {
            $('#idborrar').val(id);
            $('#modalBorrar').modal('show');
        }

        function borrar() {
            openLoading();
            axios.post(urlAdmin + '/admin/roles/permiso/borrar', { idpermiso: $('#idborrar').val(), idrol: idRol })
                .then(r => {
                    closeLoading();
                    $('#modalBorrar').modal('hide');
                    if (r.data.success === 1) { toastr.success('Permiso eliminado'); location.reload(); }
                    else { toastr.error(r.data.mensaje || 'Error al eliminar'); }
                })
                .catch(e => mostrarError(e, 'Error al eliminar'));
        }

        function modalAgregar() {
            $('#modalAgregar').modal('show');
        }

        function agregarPermiso() {
            const idpermiso = $('#permiso-nuevo').val();
            if (!idpermiso) { toastr.error('Seleccione un permiso'); return; }
            openLoading();
            axios.post(urlAdmin + '/admin/roles/permiso/agregar', { idpermiso: idpermiso, idrol: idRol })
                .then(r => {
                    closeLoading();
                    $('#modalAgregar').modal('hide');
                    if (r.data.success === 1) { toastr.success('Permiso agregado'); location.reload(); }
                    else { toastr.error('Error al agregar'); }
                })
                .catch(e => mostrarError(e, 'Error al agregar'));
        }
    </script>
@endpush
