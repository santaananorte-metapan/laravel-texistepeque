<?php

namespace App\Catalogos;

use App\Models\Inmueble;
use App\Models\Traslado;
use App\Support\Sistema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Registro de empresas: traslados (cambio de dirección de la empresa). */
class Traslados extends Catalogo
{
    public const SISTEMA = Sistema::EMPRESAS;

    public string $titulo = 'Traslados';
    public string $singular = 'traslado';
    public string|array $permiso = 'registro.empresas';
    public string $modelo = Traslado::class;
    public array $buscar = ['inmueble.sector', 'inmueble.nombre', 'direccion_anterior', 'direccion_nueva'];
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
            ['name' => 'direccion_nueva', 'label' => 'Dirección nueva', 'required' => true, 'col' => 8, 'mayus' => true],
            ['name' => 'fecha', 'label' => 'Fecha de traslado', 'type' => 'date', 'required' => true, 'col' => 4, 'default' => now()->format('Y-m-d')],
        ];
    }

    public function puedeEditar(Model $r): bool
    {
        return false;
    }

    protected function antesDeGuardar(array $a, ?Model $r): array
    {
        $a['inmueble_id'] = (int) ($this->params['inmueble'] ?? $a['inmueble_id']);
        $emp = Inmueble::where('sistema', Sistema::EMPRESAS)->findOrFail($a['inmueble_id']);

        return $a + ['direccion_anterior' => $emp->direccion, 'numero' => Traslado::where('inmueble_id', $emp->id)->count() + 1, 'user_id' => auth()->id()];
    }

    protected function despuesDeGuardar(Model $r, array $datos, bool $nuevo): void
    {
        $r->inmueble->update(['direccion' => $r->direccion_nueva]);
    }

    public function consulta(array $filtros = []): Builder
    {
        return Traslado::with('inmueble:id,zona,sector,manzana,lote,nombre,sistema')
            ->when($this->params['inmueble'] ?? null, fn ($q, $v) => $q->where('inmueble_id', $v));
    }

    public function columnas(): array
    {
        $c = [['titulo' => 'Fecha', 'valor' => fn ($r) => self::fecha($r->fecha), 'orden' => 'fecha']];
        if (! isset($this->params['inmueble'])) {
            $c[] = ['titulo' => 'Empresa', 'html' => fn ($r) => '<a href="'.route('admin.ficha.inmueble', $r->inmueble_id).'">'.e($r->inmueble?->clave).'</a> '.e($r->inmueble?->nombre)];
        }

        return array_merge($c, [
            ['titulo' => 'Dirección anterior', 'valor' => fn ($r) => $r->direccion_anterior],
            ['titulo' => 'Dirección nueva', 'valor' => fn ($r) => $r->direccion_nueva],
        ]);
    }
}
