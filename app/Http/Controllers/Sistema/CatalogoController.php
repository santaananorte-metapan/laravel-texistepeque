<?php

namespace App\Http\Controllers\Sistema;

use App\Catalogos\Catalogo;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/** Atiende todas las pantallas tipo catálogo (ver app/Catalogos). */
class CatalogoController extends Controller
{
    protected function catalogo(Request $request, string $slug): Catalogo
    {
        $c = Catalogo::crear($slug, (array) $request->input('params', $request->query()));
        abort_unless($c->permitido(), 403);

        return $c;
    }

    protected function registro(Catalogo $c, mixed $id): Model
    {
        $r = $c->consulta()->whereKey($id)->first();
        abort_unless($r, 404, 'Registro no encontrado');

        return $r;
    }

    /** Página completa del catálogo. */
    public function index(Request $request, string $slug)
    {
        $cat = $this->catalogo($request, $slug);

        return view('backend.catalogo.pagina', compact('cat'));
    }

    /** Tarifas de Catastro: pestañas Tarifas, Bases imponibles y Mora e intereses (como el sistema anterior). */
    public function tarifas()
    {
        $pestanas = collect([
            'TARIFAS' => ['tarifas', ['clase' => 'fija'], 'ADMINISTRAR TARIFAS'],
            'BASES IMPONIBLES' => ['tarifas', ['clase' => 'base'], 'ADMINISTRAR BASES IMPONIBLES'],
            'MORA E INTERESES' => ['mora', [], 'ADMINISTRAR MORA E INTERESES'],
        ])->map(fn ($d) => [Catalogo::crear($d[0], $d[1]), $d[2]])
            ->filter(fn ($d) => $d[0]->permitido());

        return view('backend.catastro.tarifas', compact('pestanas'));
    }

    /** Datos para DataTables (procesamiento del lado del servidor). */
    public function tabla(Request $request, string $slug): JsonResponse
    {
        $c = $this->catalogo($request, $slug);
        $filtros = (array) $request->input('filtros', []);
        $q = $c->consulta($filtros);
        $total = (clone $q)->toBase()->getCountForPagination();

        $texto = trim((string) $request->input('search.value'));
        if ($texto !== '' && $c->buscar) {
            $q->where(function (Builder $w) use ($c, $texto) {
                foreach ($c->buscar as $col) {
                    if (str_contains($col, '.')) {
                        [$rel, $campo] = explode('.', $col, 2);
                        $w->orWhereHas($rel, fn ($x) => $x->where($campo, 'like', "%{$texto}%"));
                    } else {
                        $w->orWhere($w->getModel()->qualifyColumn($col), 'like', "%{$texto}%");
                    }
                }
            });
        }
        $filtrados = (clone $q)->toBase()->getCountForPagination();
        $resumen = $c->resumen(clone $q);

        $columnas = $c->columnas();
        $iOrden = (int) $request->input('order.0.column', -1);
        $dir = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
        if (isset($columnas[$iOrden]['orden'])) {
            $q->reorder($columnas[$iOrden]['orden'], $dir);
        } elseif (! $q->getQuery()->orders) {
            $q->orderBy($q->getModel()->qualifyColumn($c->ordenInicial[0]), $c->ordenInicial[1]);
        }

        $largo = (int) $request->input('length', 25);
        $filas = $q->skip((int) $request->input('start', 0))->take($largo < 1 ? 1000 : min($largo, 1000))->get();

        $data = $filas->map(function (Model $r) use ($c, $columnas) {
            $fila = [];
            foreach ($columnas as $col) {
                $fila[] = isset($col['html']) ? (string) $col['html']($r) : e((string) ($col['valor'] ?? fn ($r) => '')($r));
            }
            $fila[] = view('backend.catalogo.acciones', ['cat' => $c, 'r' => $r])->render();

            return $fila;
        });

        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => $total,
            'recordsFiltered' => $filtrados,
            'data' => $data,
            'resumen' => $resumen,
        ]);
    }

    public function info(Request $request, string $slug): JsonResponse
    {
        $c = $this->catalogo($request, $slug);
        $r = $this->registro($c, $request->input('id'));
        abort_unless($c->puedeEditar($r), 403);

        return response()->json(['success' => 1, 'info' => $c->valores($r)]);
    }

    public function guardar(Request $request, string $slug): JsonResponse
    {
        $c = $this->catalogo($request, $slug);
        $id = $request->input('id');
        $r = $id ? $this->registro($c, $id) : null;
        abort_unless($r ? $c->puedeEditar($r) : $c->puedeCrear(), 403);

        $campos = $c->camposPara($r !== null);
        $reglas = array_merge($c->reglasDeCampos($campos, $r?->getKey()), $c->reglas($r?->getKey()));
        $datos = Validator::make($request->all(), $reglas, [], $c->atributos($campos))->validate();

        try {
            $guardado = $c->guardar($datos, $r, $request->allFiles());
        } catch (ValidationException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => 1, 'mensaje' => $r ? 'Actualizado' : 'Guardado', 'id' => $guardado->getKey()] + $c->respuestaGuardar($guardado, $r === null));
    }

    public function borrar(Request $request, string $slug): JsonResponse
    {
        $c = $this->catalogo($request, $slug);
        $r = $this->registro($c, $request->input('id'));
        abort_unless($c->puedeBorrar($r), 403);

        try {
            $c->borrar($r);
        } catch (Throwable $e) {
            return response()->json(['message' => $e instanceof RuntimeException ? $e->getMessage() : 'No se puede eliminar: tiene registros relacionados'], 422);
        }

        return response()->json(['success' => 1, 'mensaje' => 'Eliminado']);
    }

    /** Ejecuta una acción de fila o de cabecera. */
    public function accion(Request $request, string $slug, string $clave): JsonResponse
    {
        $c = $this->catalogo($request, $slug);
        $id = $request->input('id');
        $r = $id ? $this->registro($c, $id) : null;

        $accion = collect($r ? $c->acciones() : $c->cabecera())->firstWhere('clave', $clave);
        abort_unless($accion && isset($accion['ejecutar']), 404);
        abort_unless(! $r || ! isset($accion['visible']) || $accion['visible']($r), 403);

        $campos = $accion['campos'] ?? [];
        $datos = Validator::make($request->all(), $c->reglasDeCampos($campos, null), [], $c->atributos($campos))->validate();

        try {
            $res = $accion['ejecutar']($r, $datos, $c->params);
        } catch (ValidationException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $res = is_array($res) ? $res : ['mensaje' => $res ?: 'Listo'];

        return response()->json(['success' => 1] + $res);
    }

    /** Datos auxiliares para el JS del formulario (p. ej. valores sugeridos al elegir una opción). */
    public function dato(Request $request, string $slug, string $clave): JsonResponse
    {
        $c = $this->catalogo($request, $slug);

        return response()->json($c->dato($clave, $request->all()));
    }

    /** Contenido dinámico de una acción (vista previa en el modal). */
    public function previa(Request $request, string $slug, string $clave): JsonResponse
    {
        $c = $this->catalogo($request, $slug);
        $id = $request->input('id');
        $r = $id ? $this->registro($c, $id) : null;
        $accion = collect($r ? $c->acciones() : $c->cabecera())->firstWhere('clave', $clave);
        abort_unless($accion && isset($accion['previa']), 404);

        return response()->json(['html' => (string) $accion['previa']($r, $request->all(), $c->params)]);
    }
}
