<?php

namespace App\Support;

use Generator;
use RuntimeException;

/**
 * Lector de tablas DBF de FoxPro 2.x (dBase III/IV) sin dependencias.
 * Devuelve cada registro como array campo => valor (texto en UTF-8, números como float/int, fechas Y-m-d o null).
 */
class Dbf
{
    /** @var array<int, array{nombre: string, tipo: string, largo: int, decimales: int}> */
    public array $campos = [];

    public int $registros = 0;

    protected int $largoEncabezado = 0;

    protected int $largoRegistro = 0;

    /** @var resource */
    protected $archivo;

    public function __construct(public string $ruta, protected string $codificacion = 'CP850')
    {
        if (! is_file($ruta)) {
            throw new RuntimeException("No existe el archivo {$ruta}");
        }
        $this->archivo = fopen($ruta, 'rb');
        $h = fread($this->archivo, 32);
        $d = unpack('Cversion/Canio/Cmes/Cdia/Vregistros/vencabezado/vregistro', $h);
        $this->registros = $d['registros'];
        $this->largoEncabezado = $d['encabezado'];
        $this->largoRegistro = $d['registro'];

        while (true) {
            $c = fread($this->archivo, 32);
            if ($c === '' || $c === false || ord($c[0]) === 0x0D || strlen($c) < 32) {
                break;
            }
            $this->campos[] = [
                'nombre' => strtoupper(rtrim(substr($c, 0, 11), "\0 ")),
                'tipo' => $c[11],
                'largo' => ord($c[16]),
                'decimales' => ord($c[17]),
            ];
        }
    }

    public function __destruct()
    {
        if (is_resource($this->archivo)) {
            fclose($this->archivo);
        }
    }

    public function tiene(string $campo): bool
    {
        return in_array(strtoupper($campo), array_column($this->campos, 'nombre'), true);
    }

    /** @return Generator<int, array<string, mixed>> Registros no borrados. */
    public function filas(): Generator
    {
        fseek($this->archivo, $this->largoEncabezado);
        for ($i = 0; $i < $this->registros; $i++) {
            $r = fread($this->archivo, $this->largoRegistro);
            if ($r === false || strlen($r) < $this->largoRegistro) {
                break;
            }
            if ($r[0] === '*') {
                continue; // registro marcado como borrado
            }
            $pos = 1;
            $fila = [];
            foreach ($this->campos as $c) {
                $fila[$c['nombre']] = $this->valor($c, substr($r, $pos, $c['largo']));
                $pos += $c['largo'];
            }
            yield $fila;
        }
    }

    protected function valor(array $c, string $crudo): mixed
    {
        return match ($c['tipo']) {
            'N', 'F' => ($t = trim($crudo)) === '' || ! is_numeric($t) ? null : ($c['decimales'] > 0 ? (float) $t : (int) $t),
            'D' => $this->fecha($crudo),
            'L' => in_array(strtoupper(trim($crudo)), ['T', 'Y', 'S'], true),
            default => ($t = trim(mb_convert_encoding($crudo, 'UTF-8', $this->codificacion), " \0")) === '' ? null : $t,
        };
    }

    protected function fecha(string $crudo): ?string
    {
        $t = trim($crudo);
        if (strlen($t) !== 8 || ! ctype_digit($t)) {
            return null;
        }
        [$a, $m, $d] = [(int) substr($t, 0, 4), (int) substr($t, 4, 2), (int) substr($t, 6, 2)];

        return checkdate($m, $d, $a) && $a > 1900 ? sprintf('%04d-%02d-%02d', $a, $m, $d) : null;
    }
}
