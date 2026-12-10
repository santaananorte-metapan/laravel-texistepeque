<?php

namespace App\Catalogos;

use App\Models\Parametro;
use App\Support\Sistema;
use Illuminate\Database\Eloquent\Builder;

/** Actualización de parámetros (FACTAD10 / GENER). Un registro por sistema. */
class Parametros extends Catalogo
{
    public string $titulo = 'Parámetros generales';
    public string $singular = 'parámetro';
    public string|array $permiso = 'maestros.parametros';
    public string $modelo = Parametro::class;
    public string $tamanoModal = 'modal-lg';

    public function campos(): array
    {
        return [
            ['name' => 'municipio', 'label' => 'Municipio', 'required' => true, 'col' => 8, 'mayus' => true],
            ['name' => 'departamento', 'label' => 'Departamento', 'col' => 4, 'mayus' => true],
            ['name' => 'contador', 'label' => 'Contador(a)', 'col' => 8, 'mayus' => true],
            ['name' => 'periodo_facturacion', 'label' => 'Próximo periodo a facturar (AAAAMM)', 'required' => true, 'col' => 4],
            ['name' => 'fiestas_pct', 'label' => '% fiestas patronales', 'type' => 'number', 'required' => true, 'col' => 3],
            ['name' => 'interes_pct', 'label' => '% interés mensual', 'type' => 'number', 'required' => true, 'col' => 3,
                'help' => 'Solo si no hay tasa de interés registrada (Maestros → Tasa de interés).'],
            ['name' => 'dias_gracia', 'label' => 'Días de gracia', 'type' => 'number', 'required' => true, 'col' => 3],
            ['name' => 'dias_multa', 'label' => 'Días para multa mayor', 'type' => 'number', 'required' => true, 'col' => 3],
            ['name' => 'multa_inicial_pct', 'label' => '% multa (después de la gracia)', 'type' => 'number', 'required' => true, 'col' => 4],
            ['name' => 'multa_pct', 'label' => '% multa (después de los días de multa)', 'type' => 'number', 'required' => true, 'col' => 4],
            ['name' => 'multa_minima', 'label' => 'Multa mínima', 'type' => 'money', 'required' => true, 'col' => 4],
            ['name' => 'dias_pago', 'label' => 'Días para pagar el aviso', 'type' => 'number', 'required' => true, 'col' => 4],
            ['name' => 'mensaje_cobro', 'label' => 'Mensaje del aviso de cobro', 'col' => 8],
        ];
    }

    public function reglas(?int $id): array
    {
        return ['periodo_facturacion' => ['regex:/^\d{4}(0[1-9]|1[0-2])$/']];
    }

    public function puedeCrear(): bool
    {
        return false;
    }

    public function consulta(array $filtros = []): Builder
    {
        Parametro::de();

        return Parametro::where('sistema', Sistema::actual());
    }

    public function columnas(): array
    {
        return [
            ['titulo' => 'Sistema', 'valor' => fn ($r) => Sistema::nombre($r->sistema)],
            ['titulo' => 'Municipio', 'valor' => fn ($r) => $r->municipio],
            ['titulo' => 'Próximo periodo', 'valor' => fn ($r) => substr($r->periodo_facturacion, 4, 2).'/'.substr($r->periodo_facturacion, 0, 4)],
            ['titulo' => 'Fiestas', 'valor' => fn ($r) => $r->fiestas_pct.' %'],
            ['titulo' => 'Interés', 'valor' => fn ($r) => ($t = \App\Models\TasaInteres::vigente()) ? number_format($t->tasa, 2).' % anual (tasa semanal)' : $r->interes_pct.' % mensual'],
            ['titulo' => 'Gracia / multa', 'valor' => fn ($r) => $r->dias_gracia.' / '.$r->dias_multa.' días'],
            ['titulo' => 'Multas', 'valor' => fn ($r) => $r->multa_inicial_pct.' % / '.$r->multa_pct.' % (mín. $'.number_format($r->multa_minima, 2).')'],
        ];
    }
}
