<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Usuarios: cada uno con un rol (su módulo). Igual que en bodegaingenierialte, más correo y estado. */
class PermisoController extends Controller
{
    protected function roles(): array
    {
        return Role::where('guard_name', 'web')->orderBy('id')->get()
            ->mapWithKeys(fn ($r) => [$r->id => User::ROLES[$r->name] ?? $r->name])->all();
    }

    public function index()
    {
        $roles = $this->roles();
        return view('backend.admin.rolesypermisos.permisos', compact('roles'));
    }

    public function tablaUsuarios()
    {
        $usuarios = User::with('roles')->orderBy('id')->get();

        return view('backend.admin.rolesypermisos.tabla.tablapermisos', compact('usuarios'));
    }

    protected function validar(Request $request, ?int $id)
    {
        $request->merge(['usuario' => mb_strtolower(trim((string) $request->usuario)), 'email' => mb_strtolower(trim((string) $request->email)) ?: null]);

        return Validator::make($request->all(), [
            'nombre' => 'required|string|max:100',
            'usuario' => ['required', 'alpha_dash', 'max:50', Rule::unique('users', 'usuario')->ignore($id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id)], // opcional: solo sirve para recuperar la contraseña
            'password' => [$id ? 'nullable' : 'required', 'string', 'min:8', 'max:72'],
            'rol' => 'required|integer|exists:roles,id',
            'activo' => 'nullable|boolean',
        ], [
            'usuario.unique' => 'Nombre de usuario ya existe',
            'email.unique' => 'Ese correo ya está registrado en otro usuario',
        ], [
            'nombre' => 'nombre', 'usuario' => 'usuario', 'email' => 'correo', 'password' => 'contraseña', 'rol' => 'rol',
        ]);
    }

    public function nuevoUsuario(Request $request)
    {
        $datos = $this->validar($request, null)->validate();

        $u = User::create([
            'name' => $datos['nombre'],
            'usuario' => $datos['usuario'],
            'email' => $datos['email'] ?? null,
            'password' => $datos['password'],
            'activo' => true,
        ]);
        $u->syncRoles([Role::findById((int) $datos['rol'], 'web')]);

        return ['success' => 2];
    }

    public function infoUsuario(Request $request)
    {
        $info = User::with('roles')->find($request->id);
        if (! $info) {
            return ['success' => 2];
        }

        return [
            'success' => 1,
            'info' => $info->only(['id', 'name', 'usuario', 'email', 'activo']),
            'roles' => $this->roles(),
            'idrol' => $info->roles->pluck('id'),
        ];
    }

    public function editarUsuario(Request $request)
    {
        $usuario = User::find($request->id);
        if (! $usuario) {
            return ['success' => 3];
        }

        $datos = $this->validar($request, $usuario->id)->validate();
        $rol = Role::findById((int) $datos['rol'], 'web');
        $activo = (bool) ($datos['activo'] ?? false);

        // Nunca dejar el sistema sin un administrador activo
        $eraAdmin = $usuario->hasRole(User::ROL_ADMIN) && $usuario->activo;
        $sigueAdmin = $rol->name === User::ROL_ADMIN && $activo;
        if ($eraAdmin && ! $sigueAdmin && User::role(User::ROL_ADMIN)->where('activo', true)->count() <= 1) {
            return response()->json(['message' => 'Debe quedar al menos un administrador activo'], 422);
        }

        $usuario->name = $datos['nombre'];
        $usuario->usuario = $datos['usuario'];
        $usuario->email = $datos['email'] ?? null;
        $usuario->activo = $activo;
        if (! empty($datos['password'])) {
            $usuario->password = $datos['password'];
        }
        $usuario->save();
        $usuario->syncRoles([$rol]);

        return ['success' => 2];
    }

    public function nuevoRol(Request $request)
    {
        $request->validate(['nombre' => 'required|string|max:30']);
        $nombre = mb_strtolower(trim($request->nombre));

        if (Role::where('name', $nombre)->where('guard_name', 'web')->exists()) {
            return ['success' => 1];
        }

        Role::create(['name' => $nombre, 'guard_name' => 'web']);

        return ['success' => 2];
    }

    public function nuevoPermisoExtra(Request $request)
    {
        $request->validate(['nombre' => 'required|string|max:100', 'descripcion' => 'nullable|string|max:255']);

        if (Permission::where('name', $request->nombre)->where('guard_name', 'web')->exists()) {
            return ['success' => 1];
        }

        Permission::create(['name' => trim($request->nombre), 'description' => $request->descripcion, 'guard_name' => 'web']);

        return ['success' => 2];
    }

    public function borrarPermisoGlobal(Request $request)
    {
        $permiso = Permission::findById((int) $request->idpermiso, 'web');

        if (array_key_exists($permiso->name, \App\Support\Permisos::LISTA)) {
            return ['success' => 2, 'mensaje' => 'Es un permiso del sistema: quítelo de los roles en lugar de eliminarlo'];
        }

        $permiso->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return ['success' => 1];
    }
}
