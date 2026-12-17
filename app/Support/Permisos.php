<?php

namespace App\Support;

use App\Models\User;

/**
 * Permisos del sistema (uno por opción del menú del sistema anterior) y a qué rol se asignan por defecto.
 * El administrador puede cambiar estas asignaciones en Roles y Permisos.
 */
class Permisos
{
    /** Permisos de facturación: sin ninguno de ellos no se muestra el menú FACTURACIÓN ni el cambio Inmuebles / Empresas. */
    public const FACTURACION = [
        'sidebar.inicio', 'maestros.contribuyentes', 'maestros.inmuebles', 'maestros.cobros', 'maestros.tributos', 'maestros.parametros',
        'movimientos.abonos', 'movimientos.cargos', 'procesos.emision', 'procesos.anular',
        'consultas.estado_cuenta', 'consultas.recibos', 'informes', 'solvencias',
    ];

    public const LISTA = [
        'sidebar.roles.y.permisos' => 'Roles, permisos y usuarios',
        'sidebar.inicio' => 'Pantalla de inicio con el resumen',

        // Maestros
        'maestros.contribuyentes' => 'Maestro de contribuyentes',
        'maestros.inmuebles' => 'Maestro de inmuebles / empresas',
        'maestros.cobros' => 'Maestro de cobros (inmuebles / empresas)',
        'maestros.tributos' => 'Maestro de códigos (tributos), tarifas variables y tablas',
        'maestros.parametros' => 'Actualización de parámetros',

        // Movimientos y procesos
        'movimientos.abonos' => 'Abonos al contribuyente (cobro y recibo)',
        'movimientos.cargos' => 'Cargos varios a la cuenta corriente',
        'procesos.emision' => 'Generación de cargos del mes y emisión de avisos de cobro',
        'procesos.anular' => 'Anular un recibo',

        // Consultas e informes
        'consultas.estado_cuenta' => 'Consulta de estado de cuenta',
        'consultas.recibos' => 'Consulta de recibos',
        'informes' => 'Informes de ingresos, morosos y pendiente de cobro',
        'solvencias' => 'Emitir, reimprimir y anular solvencias y constancias',

        // Registro de empresas y utilidades
        'registro.empresas' => 'Registro de empresas: empresas, captura masiva, propietarios, base imponible, traspasos y traslados',
        'utilidades' => 'Utilidades: respaldo, visualización de datos y actualización de saldos',

        'sistema.bitacora' => 'Bitácora de cambios (de todo el sistema)',
    ];

    /** Permisos de cada rol al instalar el sistema. */
    public const POR_ROL = [
        User::ROL_ADMIN => ['sidebar.roles.y.permisos', 'sistema.bitacora'],
        User::ROL_CUENTAS => [
            'sidebar.inicio', 'maestros.contribuyentes', 'maestros.inmuebles', 'maestros.cobros', 'maestros.tributos', 'maestros.parametros',
            'movimientos.abonos', 'movimientos.cargos', 'procesos.emision', 'procesos.anular',
            'consultas.estado_cuenta', 'consultas.recibos', 'informes', 'solvencias', 'registro.empresas', 'utilidades',
        ],
        User::ROL_COLECTURIA => [
            'sidebar.inicio', 'movimientos.abonos', 'consultas.estado_cuenta', 'consultas.recibos', 'informes', 'solvencias',
        ],
        // EMPRESAS.EXE: captura masiva, traspasos, bases imponibles, bajas, fichas e informes del registro
        User::ROL_REGISTRO => ['registro.empresas'],
    ];
}
