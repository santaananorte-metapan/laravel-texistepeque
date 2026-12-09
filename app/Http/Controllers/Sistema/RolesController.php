<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Roles (módulos) y los permisos que tiene cada uno. Igual que en bodegaingenierialte. */
class RolesController extends Controller
{
    public function index()
    {
        return view('backend.admin.rolesypermisos.roles');
    }

    public function tablaRoles()
    {
        $roles = Role::where('guard_name', 'web')->withCount(['permissions', 'users'])->orderBy('id')->get();

        return view('backend.admin.rolesypermisos.tabla.tablaroles', compact('roles'));
    }

    public function vistaPermisos($id)
    {
        $rol = Role::findById((int) $id, 'web');
        // Solo se ofrecen los permisos que el rol todavía no tiene
        $permisos = Permission::where('guard_name', 'web')->whereNotIn('id', $rol->permissions()->pluck('id'))
            ->orderBy('name')->get()->mapWithKeys(fn ($p) => [$p->id => $p->name.($p->description ? ' — '.$p->description : '')]);

        return view('backend.admin.rolesypermisos.rolespermisos', ['id' => $rol->id, 'rol' => $rol, 'permisos' => $permisos]);
    }

    public function tablaRolesPermisos($id)
    {
        $rol = Role::findById((int) $id, 'web');
        $permisos = $rol->permissions()->orderBy('name')->get();

        return view('backend.admin.rolesypermisos.tabla.tablarolespermisos', compact('permisos'));
    }

    public function borrarPermiso(Request $request)
    {
        $request->validate(['idrol' => 'required|integer', 'idpermiso' => 'required|integer']);
        $role = Role::findById((int) $request->idrol, 'web');
        $permission = Permission::findById((int) $request->idpermiso, 'web');

        if ($role->name === User::ROL_ADMIN && $permission->name === 'sidebar.roles.y.permisos') {
            return ['success' => 2, 'mensaje' => 'El administrador no puede perder el acceso a Roles y Permisos'];
        }

        $role->revokePermissionTo($permission);

        return ['success' => 1];
    }

    public function agregarPermiso(Request $request)
    {
        $request->validate(['idrol' => 'required|integer', 'idpermiso' => 'required|integer']);
        $role = Role::findById((int) $request->idrol, 'web');
        $role->givePermissionTo(Permission::findById((int) $request->idpermiso, 'web'));

        return ['success' => 1];
    }

    public function listaTodosPermisos()
    {
        return view('backend.admin.rolesypermisos.listapermisos');
    }

    public function tablaTodosPermisos()
    {
        $permisos = Permission::where('guard_name', 'web')->with('roles')->orderBy('name')->get();

        return view('backend.admin.rolesypermisos.tabla.tablalistapermisos', compact('permisos'));
    }

    public function borrarRolGlobal(Request $request)
    {
        $request->validate(['idrol' => 'required|integer']);
        $role = Role::findById((int) $request->idrol, 'web');

        if (array_key_exists($role->name, User::ROLES)) {
            return ['success' => 2, 'mensaje' => 'Los roles de los módulos del sistema no se pueden eliminar'];
        }
        if ($role->users()->exists()) {
            return ['success' => 2, 'mensaje' => 'El rol tiene usuarios asignados; cámbielos de rol primero'];
        }

        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return ['success' => 1];
    }
}
