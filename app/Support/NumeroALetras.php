<?php

namespace App\Support;

/**
 * Convierte montos a letras como se usan en documentos municipales:
 * 600.00 → "SEISCIENTOS 00/100 DÓLARES DE LOS ESTADOS UNIDOS DE AMÉRICA".
 */
class NumeroALetras
{
    private const UNIDADES = ['', 'UNO', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE',
        'DIEZ', 'ONCE', 'DOCE', 'TRECE', 'CATORCE', 'QUINCE', 'DIECISÉIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE',
        'VEINTE', 'VEINTIUNO', 'VEINTIDÓS', 'VEINTITRÉS', 'VEINTICUATRO', 'VEINTICINCO', 'VEINTISÉIS', 'VEINTISIETE',
        'VEINTIOCHO', 'VEINTINUEVE'];

    private const DECENAS = ['', '', '', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];

    private const CENTENAS = ['', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS', 'SEISCIENTOS',
        'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS'];

    public static function dolares(float|string $monto, bool $largo = false): string
    {
        $monto = round((float) $monto, 2);
        $entero = (int) floor($monto);
        $centavos = (int) round(($monto - $entero) * 100);

        $texto = $entero === 0 ? 'CERO' : self::convertir($entero);
        $texto = preg_replace(['/VEINTIUNO$/', '/UNO$/'], ['VEINTIÚN', 'UN'], $texto);

        return $texto.' '.str_pad((string) $centavos, 2, '0', STR_PAD_LEFT).'/100 '
            .($largo ? 'DÓLARES DE LOS ESTADOS UNIDOS DE AMÉRICA' : 'DÓLARES');
    }

    public static function convertir(int $n): string
    {
        if ($n === 0) {
            return 'CERO';
        }
        $partes = [];
        if ($n >= 1_000_000) {
            $m = intdiv($n, 1_000_000);
            $partes[] = $m === 1 ? 'UN MILLÓN' : preg_replace('/UNO$/', 'UN', self::convertir($m)).' MILLONES';
            $n %= 1_000_000;
        }
        if ($n >= 1000) {
            $k = intdiv($n, 1000);
            $partes[] = $k === 1 ? 'MIL' : preg_replace('/UNO$/', 'UN', self::menorMil($k)).' MIL';
            $n %= 1000;
        }
        if ($n > 0) {
            $partes[] = self::menorMil($n);
        }

        return implode(' ', $partes);
    }

    private static function menorMil(int $n): string
    {
        if ($n === 100) {
            return 'CIEN';
        }
        $c = intdiv($n, 100);
        $resto = $n % 100;
        $txt = $c ? self::CENTENAS[$c] : '';
        if ($resto) {
            $txt .= ($txt ? ' ' : '').self::menorCien($resto);
        }

        return $txt;
    }

    private static function menorCien(int $n): string
    {
        if ($n < 30) {
            return self::UNIDADES[$n];
        }
        $d = intdiv($n, 10);
        $u = $n % 10;

        return self::DECENAS[$d].($u ? ' Y '.self::UNIDADES[$u] : '');
    }
}
