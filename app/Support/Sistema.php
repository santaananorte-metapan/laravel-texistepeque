<?php

namespace App\Support;

/**
 * El sistema anterior eran dos programas separados con sus propias bases:
 * FACTURAR.BAT (Inmuebles) y FACTUEMP.BAT (Empresas). Aquí el usuario elige en cuál trabaja.
 */
class Sistema
{
    public const INMUEBLES = 'I';
    public const EMPRESAS = 'E';

    public const NOMBRES = [self::INMUEBLES => 'Inmuebles', self::EMPRESAS => 'Empresas'];

    public static function actual(): string
    {
        $s = session('sistema', self::INMUEBLES);

        return isset(self::NOMBRES[$s]) ? $s : self::INMUEBLES;
    }

    public static function nombre(?string $s = null): string
    {
        return self::NOMBRES[$s ?? self::actual()];
    }

    public static function esEmpresas(?string $s = null): bool
    {
        return ($s ?? self::actual()) === self::EMPRESAS;
    }

    /** "Inmueble" o "Empresa" según el sistema. */
    public static function objeto(?string $s = null): string
    {
        return self::esEmpresas($s) ? 'Empresa' : 'Inmueble';
    }
}
