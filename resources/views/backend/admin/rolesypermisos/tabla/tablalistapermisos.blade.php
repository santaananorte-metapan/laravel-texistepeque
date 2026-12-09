<table id="tabla" class="table table-bordered table-striped">
    <thead>
    <tr>
        <th>ID</th>
        <th>Permiso</th>
        <th>Descripción</th>
        <th>Roles que lo tienen</th>
        <th>Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($permisos as $ll)
        <tr>
            <td>{{ $ll->id }}</td>
            <td>{{ $ll->name }}</td>
            <td>{{ $ll->description }}</td>
            <td>{{ $ll->roles->map(fn ($r) => \App\Models\User::ROLES[$r->name] ?? $r->name)->implode(', ') }}</td>
            <td>
                @unless(array_key_exists($ll->name, \App\Support\Permisos::LISTA))
                    <button type="button" class="btn btn-danger btn-xs" onclick="modalBorrar({{ $ll->id }})">
                        <i class="fas fa-trash-alt" title="Eliminar Global"></i>&nbsp; Eliminar Global
                    </button>
                @else
                    <span class="badge badge-secondary">Del sistema</span>
                @endunless
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
