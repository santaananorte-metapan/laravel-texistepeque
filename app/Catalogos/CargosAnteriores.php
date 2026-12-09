<?php

namespace App\Catalogos;

/** Movimientos → Cargos de periodos anteriores (meses que no se facturaron). */
class CargosAnteriores extends CargosPeriodos
{
    public string $titulo = 'Cargos de periodos anteriores';
    public string $tipo = 'anterior';
    public ?string $descripcion = 'Genera los cargos de meses pasados que no se facturaron (p. ej. un inmueble o empresa nuevos con fecha de inicio del cobro anterior).';
}
