<table id="tabla" class="table table-bordered table-striped">
    <thead>
    <tr>
        <th>Nombre</th>
        <th>Rol (módulo)</th>
        <th>Usuario</th>
        <th>Correo</th>
        <th>Estado</th>
        <th>Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($usuarios as $dato)
        <tr>
            <td>{{ $dato->name }}</td>
            <td>{{ $dato->rol_nombre }}</td>
            <td>{{ $dato->usuario }}</td>
            <td>{{ $dato->email }}</td>
            <td>
                @if ($dato->activo)
                    <span class="badge badge-success">Activo</span>
                @else
                    <span class="badge badge-danger">Inactivo</span>
                @endif
            </td>
            <td>
                <button type="button" class="btn btn-primary btn-xs" onclick="verInformacion({{ $dato->id }})">
                    <i class="fas fa-pencil-alt" title="Editar"></i>&nbsp; Editar
                </button>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
