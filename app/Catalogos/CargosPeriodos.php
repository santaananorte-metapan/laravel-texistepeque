<?php

namespace App\Catalogos;

use App\Models\Cargo;
use App\Models\Inmueble;
use App\Services\CargosPeriodoService;
use App\Support\Sistema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Movimientos → Cargos de periodos futuros / anteriores. Lista los cargos generados así y, con el botón de la cabecera,
 * genera los de un contribuyente (o de una zona) para un rango de meses a partir de sus cobros programados.
 */
class CargosPeriodos extends Cargos
{
    public string|array $permiso = 'movimientos.cargos';

    /** 'futuro' o 'anterior' (lo fija el slug). */
    public string $tipo = 'futuro';

    public ?string $script = 'backend.registro.cargos-periodo-js';

    public function parametros(): array
    {
        return [];
    }

    public function puedeCrear(): bool
    {
        return false;
    }

    public function puedeEditar(Model $r): bool
    {
        return false;
    }

    public function puedeBorrar(Model $r): bool
    {
        return $r->estado === 'pendiente' && $r->recibo_id === null;
    }

    public function consulta(array $filtros = []): Builder
    {
        return parent::consulta($filtros)->where('origen', $this->tipo);
    }

    public function cabecera(): array
    {
        $futuro = $this->tipo === 'futuro';
        $hoy = today();
        $servicio = app(CargosPeriodoService::class);
        $quien = fn ($d) => ['contribuyente_id' => $d['contribuyente_id'] ?? null, 'inmueble_id' => $d['inmueble_id'] ?? null, 'zona' => $d['zona'] ?? null];
        $rango = function ($d) use ($futuro, $hoy) {
            if ($futuro) {
                $desde = ! empty($d['desde']) ? Carbon::createFromFormat('Y-m-d', $d['desde'].'-01') : $hoy->copy()->startOfMonth()->addMonthNoOverflow();

                return [$desde, $desde->copy()->addMonthsNoOverflow(max(1, (int) ($d['periodos'] ?? 1)) - 1)];
            }
            $desde = Carbon::createFromFormat('Y-m-d', ($d['desde'] ?? $hoy->format('Y-m')).'-01');
            $hasta = Carbon::createFromFormat('Y-m-d', ($d['hasta'] ?? $hoy->format('Y-m')).'-01');

            return [$desde, $hasta];
        };

        $campos = [
            self::campoContribuyente('contribuyente_id', 'Contribuyente (Cta. Cte.)', false, 8),
            ['name' => 'zona', 'label' => 'o toda una zona', 'col' => 4, 'placeholder' => 'Ej. 38', 'help' => 'Solo si no eligió contribuyente.'],
            ['name' => 'inmueble_id', 'label' => Sistema::objeto().' (vacío: todos los del contribuyente)', 'type' => 'select', 'col' => 12, 'validarOpciones' => false, 'placeholder' => 'Todos',
                'options' => fn () => []],
        ];
        if ($futuro) {
            $campos[] = ['name' => 'desde', 'label' => 'Desde el mes', 'type' => 'month', 'col' => 4, 'default' => $hoy->copy()->addMonthNoOverflow()->format('Y-m')];
            $campos[] = ['name' => 'periodos', 'label' => 'Cuántos periodos (meses)', 'type' => 'number', 'col' => 4, 'default' => 1, 'required' => true];
        } else {
            $campos[] = ['name' => 'desde', 'label' => 'Desde el mes', 'type' => 'month', 'col' => 4, 'required' => true];
            $campos[] = ['name' => 'hasta', 'label' => 'Hasta el mes', 'type' => 'month', 'col' => 4, 'default' => $hoy->copy()->subMonthNoOverflow()->format('Y-m'), 'required' => true];
        }
        $campos[] = ['name' => 'fecha', 'label' => 'Fecha de generación', 'type' => 'date', 'col' => 4, 'default' => $hoy->format('Y-m-d'), 'required' => true];

        return [[
            'clave' => 'generar', 'titulo' => $futuro ? 'Generar cargos futuros' : 'Generar cargos anteriores', 'icono' => 'fas fa-plus-circle', 'clase' => 'btn-success',
            'campos' => $campos,
            'previa' => function ($r, $d) use ($servicio, $quien, $rango) {
                try {
                    [$desde, $hasta] = $rango($d);
                    $lineas = $servicio->propuesta($quien($d), $desde, $hasta);
                } catch (\Throwable $e) {
                    return '<span class="text-danger">'.e($e->getMessage()).'</span>';
                }

                $inicio = $this->tipo === 'anterior' ? CargosPeriodoService::inicioHistorial($lineas) : null;

                return view('backend.registro.cargos-periodo', [
                    'filas' => CargosPeriodoService::resumen($lineas), 'lineas' => count($lineas),
                    'aviso' => $inicio && $desde->lt($inicio->copy()->startOfMonth()) ? $inicio : null,
                ])->render();
            },
            'ejecutar' => function ($r, $d) use ($servicio, $quien, $rango) {
                [$desde, $hasta] = $rango($d);
                $res = $servicio->generar($quien($d), $desde, $hasta, Carbon::parse($d['fecha']), $this->tipo);

                return "Cargos generados: {$res['lineas']} por $".number_format($res['monto'], 2).' (con fiestas)';
            },
        ]];
    }

    /** Opciones de inmuebles del contribuyente elegido (las pide el formulario al cambiar el contribuyente). */
    public function dato(string $clave, array $datos): array
    {
        abort_unless($clave === 'inmuebles', 404);

        return Inmueble::delSistema()->where('contribuyente_id', (int) ($datos['contribuyente_id'] ?? 0))->get()
            ->map(fn ($i) => ['id' => $i->id, 'text' => $i->etiqueta])->all();
    }
}
