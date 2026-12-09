<?php

namespace App\Catalogos;

use App\Models\Contribuyente;
use App\Models\Inmueble;
use App\Models\Traspaso;
use App\Support\Sistema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Registro de empresas: traspasos (cambio de propietario). Al guardar, la empresa y sus cobros pasan al nuevo propietario;
 * los cargos pendientes quedan en la cuenta del propietario anterior.
 */
class Traspasos extends Catalogo
{
    public const SISTEMA = Sistema::EMPRESAS;

    public string $titulo = 'Traspasos';
    public string $singular = 'traspaso';
    public string|array $permiso = 'registro.empresas';
    public string $modelo = Traspaso::class;
    public array $buscar = ['inmueble.sector', 'inmueble.nombre', 'anterior_nombre', 'anterior_codigo', 'nuevo.nombre'];
    public array $ordenInicial = ['fecha', 'desc'];
    public string $tamanoModal = 'modal-lg';

    public function parametros(): array
    {
        return ['inmueble'];
    }

    public function campos(): array
    {
        $emp = isset($this->params['inmueble'])
            ? ['name' => 'inmueble_id', 'type' => 'hidden', 'default' => fn ($p) => $p['inmueble']]
            : ['name' => 'inmueble_id', 'label' => 'Empresa', 'type' => 'select', 'required' => true, 'col' => 12, 'options' => fn () => BasesImponibles::empresas(), 'validarOpciones' => false];

        return [
            $emp,
            self::campoContribuyente('nuevo_id', 'Nuevo propietario (Cta. Cte.)', true, 8) + ['help' => 'Si no existe, créelo primero en Propietarios.'],
            ['name' => 'fecha', 'label' => 'Fecha de traspaso', 'type' => 'date', 'required' => true, 'col' => 4, 'default' => now()->format('Y-m-d')],
        ];
    }

    public function puedeEditar(Model $r): bool
    {
        return false;
    }

    protected function antesDeGuardar(array $a, ?Model $r): array
    {
        $a['inmueble_id'] = (int) ($this->params['inmueble'] ?? $a['inmueble_id']);
        $emp = Inmueble::where('sistema', Sistema::EMPRESAS)->with('contribuyente')->findOrFail($a['inmueble_id']);
        $nuevo = Contribuyente::delSistema(Sistema::EMPRESAS)->findOrFail($a['nuevo_id']);
        if ($nuevo->id === $emp->contribuyente_id) {
            throw new \RuntimeException('La empresa ya pertenece a '.$nuevo->etiqueta.'.');
        }
        $a += [
            'anterior_id' => $emp->contribuyente_id, 'anterior_codigo' => $emp->contribuyente?->codigo,
            'anterior_nombre' => $emp->contribuyente?->nombre, 'anterior_direccion' => $emp->contribuyente?->direccion,
            'numero' => Traspaso::where('inmueble_id', $emp->id)->count() + 1, 'user_id' => auth()->id(),
        ];

        return $a;
    }

    protected function despuesDeGuardar(Model $r, array $datos, bool $nuevo): void
    {
        $r->inmueble->update(['contribuyente_id' => $r->nuevo_id]);
    }

    public function consulta(array $filtros = []): Builder
    {
        return Traspaso::with(['inmueble:id,zona,sector,manzana,lote,nombre,sistema', 'nuevo:id,codigo,nombre'])
            ->when($this->params['inmueble'] ?? null, fn ($q, $v) => $q->where('inmueble_id', $v))
            ->when($filtros['desde'] ?? null, fn ($q, $v) => $q->where('fecha', '>=', $v))
            ->when($filtros['hasta'] ?? null, fn ($q, $v) => $q->where('fecha', '<=', $v));
    }

    public function filtros(): array
    {
        return [
            ['name' => 'desde', 'label' => 'Desde', 'type' => 'date', 'col' => 2],
            ['name' => 'hasta', 'label' => 'Hasta', 'type' => 'date', 'col' => 2],
        ];
    }

    public function columnas(): array
    {
        $c = [['titulo' => 'Fecha', 'valor' => fn ($r) => self::fecha($r->fecha), 'orden' => 'fecha']];
        if (! isset($this->params['inmueble'])) {
            $c[] = ['titulo' => 'Empresa', 'html' => fn ($r) => '<a href="'.route('admin.ficha.inmueble', $r->inmueble_id).'">'.e($r->inmueble?->clave).'</a> '.e($r->inmueble?->nombre)];
        }

        return array_merge($c, [
            ['titulo' => 'Propietario anterior', 'valor' => fn ($r) => trim($r->anterior_codigo.' '.$r->anterior_nombre)],
            ['titulo' => 'Nuevo propietario', 'valor' => fn ($r) => trim($r->nuevo?->codigo.' '.$r->nuevo?->nombre)],
        ]);
    }
}
