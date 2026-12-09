<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Permisos;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UsuariosSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Permisos (uno por sección del menú)
        foreach (Permisos::LISTA as $nombre => $descripcion) {
            Permission::findOrCreate($nombre, 'web')->update(['description' => $descripcion]);
        }

        // Roles = módulos. Los permisos por defecto se asignan solo si el rol aún no tiene ninguno,
        // para no deshacer cambios que el administrador haya hecho en Roles y Permisos.
        foreach (array_keys(User::ROLES) as $rol) {
            $role = Role::findOrCreate($rol, 'web');
            if ($role->permissions()->doesntExist()) {
                $role->syncPermissions(Permisos::POR_ROL[$rol] ?? []);
            }
        }

        // Credenciales del administrador inicial: ADMIN_EMAIL / ADMIN_PASSWORD en .env
        $email = env('ADMIN_EMAIL', 'admin@texis.test');
        $admin = User::where('email', $email)->orWhere('usuario', 'admin')->first() ?? User::create(['email' => $email,
            'name' => 'Administrador',
            'usuario' => 'admin',
            'password' => env('ADMIN_PASSWORD') ?: Str::password(16),
            'activo' => true,
        ]);
        $admin->syncRoles([User::ROL_ADMIN]);

        // Usuarios de trabajo, uno por módulo; se crean solo si su contraseña está en .env (PREFIJO_USUARIO / PREFIJO_PASSWORD)
        $usuarios = [
            'CUENTAS' => ['cuentas', 'Cuentas Corrientes', User::ROL_CUENTAS],
            'REGISTRO' => ['registro', 'Registro de Empresas', User::ROL_REGISTRO],
            'COLECTURIA' => ['colecturia', 'Colecturía', User::ROL_COLECTURIA],
        ];
        foreach ($usuarios as $prefijo => [$porDefecto, $nombre, $rol]) {
            if (! $clave = env($prefijo.'_PASSWORD')) {
                continue;
            }
            $usuario = mb_strtolower(env($prefijo.'_USUARIO', $porDefecto));
            User::firstOrCreate(['usuario' => $usuario], [
                'name' => $nombre, 'email' => $usuario.'@texis.test', 'password' => $clave, 'activo' => true,
            ])->syncRoles([$rol]);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
