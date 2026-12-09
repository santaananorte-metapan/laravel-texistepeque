<table id="tabla" class="table table-bordered table-striped">
    <thead>
    <tr>
        <th>ID</th>
        <th>Permiso</th>
        <th>Descripción</th>
        <th>Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($permisos as $p)
        <tr>
            <td>{{ $p->id }}</td>
            <td>{{ $p->name }}</td>
            <td>{{ $p->description }}</td>
            <td>
                <button type="button" class="btn btn-danger btn-xs" onclick="modalBorrar({{ $p->id }})">
                    <i class="fas fa-trash-alt" title="Eliminar"></i>&nbsp; Eliminar
                </button>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
