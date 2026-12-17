<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Permiso de solvencias: se crea y se da a Cuentas Corrientes y Colecturía en una base ya instalada. */
return new class extends Migration
{
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $p = Permission::findOrCreate('solvencias', 'web');
        $p->update(['description' => 'Emitir, reimprimir y anular solvencias y constancias']);
        foreach (['cuentas_corrientes', 'colecturia'] as $rol) {
            Role::where('name', $rol)->where('guard_name', 'web')->first()?->givePermissionTo($p);
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('name', 'solvencias')->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
