<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'usuario', 'email', 'password', 'activo'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    protected $table = 'users';

    use HasFactory, HasRoles, LogsActivity, Notifiable;

    protected $guard_name = 'web';

    // Roles del sistema: cada usuario pertenece a uno (su módulo)
    public const ROL_ADMIN = 'administrador';
    public const ROL_CUENTAS = 'cuentas_corrientes';
    public const ROL_COLECTURIA = 'colecturia';
    public const ROL_REGISTRO = 'registro_empresas';

    public const ROLES = [
        self::ROL_ADMIN => 'Administrador',
        self::ROL_CUENTAS => 'Cuentas Corrientes',
        self::ROL_COLECTURIA => 'Colecturía',
        self::ROL_REGISTRO => 'Registro de Empresas',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    /** Nombre legible del rol (módulo) del usuario. */
    public function getRolNombreAttribute(): string
    {
        $rol = $this->loadMissing('roles')->roles->first()?->name;

        return $rol ? (self::ROLES[$rol] ?? $rol) : 'Sin rol';
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\RestablecerClave($token));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['name', 'usuario', 'email', 'activo'])->logOnlyDirty()->useLogName('User');
    }
}
