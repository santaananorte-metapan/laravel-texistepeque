<?php

use App\Http\Controllers\PdfController;
use App\Http\Controllers\Sistema\BuscarController;
use App\Http\Controllers\Sistema\CatalogoController;
use App\Http\Controllers\Sistema\ControlController;
use App\Http\Controllers\Sistema\CuentaController;
use App\Http\Controllers\Sistema\EmisionController;
use App\Http\Controllers\Sistema\FichaController;
use App\Http\Controllers\Sistema\InformesController;
use App\Http\Controllers\Sistema\UtilidadesController;
use App\Http\Controllers\Sistema\LoginController;
use App\Http\Controllers\Sistema\PerfilController;
use App\Http\Controllers\Sistema\PermisoController;
use App\Http\Controllers\Sistema\RolesController;
use App\Http\Controllers\Sistema\SistemaController;
use Illuminate\Support\Facades\Route;

// ---------------------------------------------------------------- acceso
Route::get('/', fn () => redirect()->route(auth()->check() ? 'admin.inicio' : 'login'));

Route::middleware('guest')->controller(LoginController::class)->group(function () {
    Route::get('login', 'vistaLogin')->name('login');
    Route::post('login', 'login')->name('login.post')->middleware('throttle:20,1');
    Route::get('recuperar-clave', 'vistaRecuperar')->name('password.request');
    Route::post('recuperar-clave', 'enviarEnlace')->name('password.email')->middleware('throttle:6,1');
    Route::get('restablecer-clave/{token}', 'vistaRestablecer')->name('password.reset');
    Route::post('restablecer-clave', 'restablecer')->name('password.update');
});

// Token CSRF fresco para los formularios de acceso (evita el error 419 si la página quedó abierta)
Route::get('csrf-token', fn () => response()->json(['token' => csrf_token()])
    ->header('Cache-Control', 'no-store'))->name('csrf.token');

Route::post('logout',[LoginController::class, 'logout'])->name('logout')->middleware('auth');

// ---------------------------------------------------------------- sistema
Route::middleware(['auth', 'activo'])->prefix('admin')->name('admin.')->group(function () {

    Route::get('inicio', [ControlController::class, 'inicio'])->name('inicio');
    Route::get('panel', [ControlController::class, 'panel'])->name('panel')->middleware('permission:sidebar.inicio');
    Route::get('sin-permisos', [ControlController::class, 'sinPermiso'])->name('sin.permisos');

    // Manuales (todos los usuarios): se abren en el navegador
    Route::get('manuales/{manual}', [ControlController::class, 'manual'])->name('manuales');

    // Perfil propio
    Route::get('perfil', [PerfilController::class, 'index'])->name('perfil');
    Route::post('perfil/actualizar', [PerfilController::class, 'actualizar'])->name('perfil.actualizar');

    // Roles y permisos (solo administrador)
    Route::middleware('permission:sidebar.roles.y.permisos')->group(function () {
        Route::get('roles/index', [RolesController::class, 'index'])->name('roles.index');
        Route::get('roles/tabla', [RolesController::class, 'tablaRoles']);
        Route::get('roles/lista/permisos/{id}', [RolesController::class, 'vistaPermisos'])->name('roles.permisos');
        Route::get('roles/permisos/tabla/{id}', [RolesController::class, 'tablaRolesPermisos']);
        Route::post('roles/permiso/borrar', [RolesController::class, 'borrarPermiso']);
        Route::post('roles/permiso/agregar', [RolesController::class, 'agregarPermiso']);
        Route::get('roles/permisos/lista', [RolesController::class, 'listaTodosPermisos'])->name('roles.permisos.lista');
        Route::get('roles/permisos-todos/tabla', [RolesController::class, 'tablaTodosPermisos']);
        Route::post('roles/borrar-global', [RolesController::class, 'borrarRolGlobal']);

        Route::get('permisos/index', [PermisoController::class, 'index'])->name('permisos.index');
        Route::get('permisos/tabla', [PermisoController::class, 'tablaUsuarios']);
        Route::post('permisos/nuevo-usuario', [PermisoController::class, 'nuevoUsuario']);
        Route::post('permisos/info-usuario', [PermisoController::class, 'infoUsuario']);
        Route::post('permisos/editar-usuario', [PermisoController::class, 'editarUsuario']);
        Route::post('permisos/nuevo-rol', [PermisoController::class, 'nuevoRol']);
        Route::post('permisos/extra-nuevo', [PermisoController::class, 'nuevoPermisoExtra']);
        Route::post('permisos/extra-borrar', [PermisoController::class, 'borrarPermisoGlobal']);
    });

    // Búsquedas para los selectores
    Route::get('buscar/contribuyentes', [BuscarController::class, 'contribuyentes'])->name('buscar.contribuyentes');

    // Inmuebles (FACTURAR) o Empresas (FACTUEMP)
    Route::get('sistema/{sistema}', [SistemaController::class, 'cambiar'])->name('sistema.cambiar');

    // Pantallas tipo catálogo (app/Catalogos): el permiso lo valida cada catálogo
    Route::controller(CatalogoController::class)->prefix('catalogo/{slug}')->group(function () {
        Route::get('/', 'index')->name('catalogo');
        Route::get('tabla', 'tabla');
        Route::post('info', 'info');
        Route::post('guardar', 'guardar');
        Route::post('borrar', 'borrar');
        Route::post('accion/{clave}', 'accion');
        Route::post('previa/{clave}', 'previa');
        Route::post('dato/{clave}', 'dato');
    });

    // Fichas con varias secciones
    Route::get('contribuyentes/{contribuyente}', [FichaController::class, 'contribuyente'])->name('ficha.contribuyente')->middleware('permission:maestros.contribuyentes');
    Route::get('inmuebles/{inmueble}', [FichaController::class, 'inmueble'])->name('ficha.inmueble')->middleware('permission:maestros.inmuebles|registro.empresas');

    // Estado de cuenta y abonos
    Route::middleware('permission:consultas.estado_cuenta|movimientos.abonos|maestros.cobros')->controller(CuentaController::class)->group(function () {
        Route::get('cuenta', 'index')->name('cuenta.index');
        Route::get('cuenta/inmuebles', 'inmuebles');
        Route::get('cuenta/expediente', 'expediente');
        Route::post('cuenta/calcular', 'calcular');
        Route::post('cuenta/abonar', 'abonar');
    });

    // Emisión de avisos de cobro
    Route::middleware('permission:procesos.emision')->group(function () {
        Route::get('emision', [EmisionController::class, 'index'])->name('emision.index');
        Route::post('emision/generar', [EmisionController::class, 'generar']);
    });

    Route::get('informes', [InformesController::class, 'index'])->name('informes.index');
    Route::get('informes/{informe}', [InformesController::class, 'ver'])->name('informes.ver');

    // Utilidades (respaldo, visualización, indexamiento) y especiales (actualización de saldos)
    Route::middleware('permission:utilidades')->prefix('utilidades')->name('utilidades.')->controller(UtilidadesController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('respaldar', 'respaldar')->name('respaldar');
        Route::get('respaldo/{archivo}', 'descargar')->name('descargar');
        Route::get('ver/{tabla}', 'ver')->name('ver');
        Route::post('indexar', 'indexar')->name('indexar');
        Route::post('saldos', 'saldos')->name('saldos');
    });
});

// ---------------------------------------------------------------- impresiones (PDF)
Route::middleware(['auth', 'activo'])->prefix('pdf')->name('pdf.')->controller(PdfController::class)->group(function () {
    Route::get('recibo/{recibo}', 'recibo')->name('recibo');
    Route::get('estado-cuenta', 'estadoCuenta')->name('estado-cuenta');
    Route::get('mandamiento', 'mandamiento')->name('mandamiento');
    Route::get('solvencia/{solvencia}', 'solvencia')->name('solvencia');
    Route::get('avisos', 'avisos')->name('avisos');
    Route::get('informe/{informe}', 'informe')->name('informe');
    Route::get('ficha-empresa', 'fichaEmpresa')->name('ficha-empresa');
});
