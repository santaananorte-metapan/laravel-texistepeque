<table id="tabla" class="table table-bordered table-striped">
    <thead>
    <tr>
        <th>ID</th>
        <th>Rol</th>
        <th>Módulo</th>
        <th>Permisos</th>
        <th>Usuarios</th>
        <th>Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($roles as $rol)
        <tr>
            <td>{{ $rol->id }}</td>
            <td>{{ $rol->name }}</td>
            <td>{{ \App\Models\User::ROLES[$rol->name] ?? '—' }}</td>
            <td>{{ $rol->permissions_count }}</td>
            <td>{{ $rol->users_count }}</td>
            <td>
                <button type="button" class="btn btn-primary btn-xs" onclick="verInformacion({{ $rol->id }})">
                    <i class="fas fa-pencil-alt"></i>&nbsp; Editar
                </button>
                @unless(array_key_exists($rol->name, \App\Models\User::ROLES))
                    <button type="button" class="btn btn-danger btn-xs" onclick="modalBorrar({{ $rol->id }})">
                        <i class="fas fa-trash-alt"></i>&nbsp; Eliminación Global
                    </button>
                @endunless
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
