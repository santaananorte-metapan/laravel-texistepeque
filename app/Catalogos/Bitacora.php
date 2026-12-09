<?php

namespace App\Catalogos;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

/** Bitácora de cambios (spatie/laravel-activitylog). Solo lectura. */
class Bitacora extends Catalogo
{
    public string $titulo = 'Bitácora de cambios';
    public string $singular = 'registro';
    public string|array $permiso = 'sistema.bitacora';
    public string $modelo = Activity::class;
    public array $buscar = ['log_name', 'subject_id', 'causer.name'];
    public array $ordenInicial = ['created_at', 'desc'];

    public const EVENTOS = ['created' => 'Creado', 'updated' => 'Modificado', 'deleted' => 'Eliminado'];

    public function puedeCrear(): bool
    {
        return false;
    }

    public function puedeEditar(Model $r): bool
    {
        return false;
    }

    public function campos(): array
    {
        return [];
    }

    public function filtros(): array
    {
        return [
            ['name' => 'log_name', 'label' => 'Registro', 'type' => 'select', 'placeholder' => 'Todos', 'col' => 3,
                'options' => fn () => Activity::query()->distinct()->orderBy('log_name')->pluck('log_name', 'log_name')->all()],
            ['name' => 'event', 'label' => 'Evento', 'type' => 'select', 'placeholder' => 'Todos', 'col' => 2, 'options' => self::EVENTOS],
            ['name' => 'desde', 'label' => 'Desde', 'type' => 'date', 'col' => 2],
            ['name' => 'hasta', 'label' => 'Hasta', 'type' => 'date', 'col' => 2],
        ];
    }

    public function consulta(array $filtros = []): Builder
    {
        return Activity::query()->with('causer')
            ->when($filtros['log_name'] ?? null, fn ($q, $v) => $q->where('log_name', $v))
            ->when($filtros['event'] ?? null, fn ($q, $v) => $q->where('event', $v))
            ->when($filtros['desde'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filtros['hasta'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v));
    }

    public function columnas(): array
    {
        return [
            ['titulo' => 'Fecha', 'valor' => fn ($r) => self::fecha($r->created_at, 'd/m/Y H:i'), 'orden' => 'created_at'],
            ['titulo' => 'Usuario', 'valor' => fn ($r) => $r->causer?->name ?? 'Sistema'],
            ['titulo' => 'Registro', 'html' => fn ($r) => self::badge($r->log_name, 'info')],
            ['titulo' => 'Evento', 'html' => fn ($r) => self::badge(self::EVENTOS[$r->event] ?? $r->event, match ($r->event) { 'created' => 'success', 'deleted' => 'danger', default => 'warning' })],
            ['titulo' => 'ID', 'valor' => fn ($r) => $r->subject_id, 'orden' => 'subject_id'],
        ];
    }

    public function acciones(): array
    {
        return [
            ['clave' => 'ver', 'titulo' => 'Ver', 'icono' => 'fas fa-eye', 'ejecutar' => function ($r) {
                $nuevos = (array) ($r->properties['attributes'] ?? []);
                $viejos = (array) ($r->properties['old'] ?? []);
                $html = '<div class="text-left small"><p><b>'.e(self::fecha($r->created_at, 'd/m/Y H:i:s')).'</b> — '.e($r->causer?->name ?? 'Sistema')
                    .' — '.e($r->log_name).' #'.e((string) $r->subject_id).' ('.e(self::EVENTOS[$r->event] ?? $r->event).')</p>'
                    .'<table class="table table-sm table-bordered"><thead class="thead-light"><tr><th>Campo</th><th>Anterior</th><th>Nuevo</th></tr></thead><tbody>';
                foreach (array_unique(array_merge(array_keys($viejos), array_keys($nuevos))) as $k) {
                    $f = fn ($v) => e(is_scalar($v) || $v === null ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE));
                    $html .= '<tr><td>'.e($k).'</td><td>'.$f($viejos[$k] ?? null).'</td><td>'.$f($nuevos[$k] ?? null).'</td></tr>';
                }

                return ['html' => $html.'</tbody></table></div>', 'ancho' => 800];
            }],
        ];
    }
}
