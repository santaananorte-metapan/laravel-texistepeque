@extends('backend.layouts.app')

@section('title', $titulo)
@section('titulo', 'Visualización: '.$titulo)

@section('content')
    <div class="card card-primary card-outline">
        <div class="card-header d-flex align-items-center">
            <form class="form-inline mr-auto" method="get">
                <input name="buscar" value="{{ $buscar }}" class="form-control form-control-sm mr-2" placeholder="Buscar código, nombre, clave…">
                <button class="btn btn-sm btn-primary"><i class="fas fa-search"></i></button>
            </form>
            <span class="text-muted small mr-3">{{ number_format($filas->total()) }} registros · solo lectura</span>
            <a class="btn btn-sm btn-default" href="{{ route('admin.utilidades.index') }}"><i class="fas fa-arrow-left"></i> Utilidades</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive" style="max-height: 70vh">
                <table class="table table-sm table-bordered table-striped mb-0 text-nowrap small">
                    <thead class="thead-light" style="position: sticky; top: 0"><tr>@foreach ($columnas as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($filas as $f)
                            <tr>@foreach ($columnas as $c)<td>{{ \Illuminate\Support\Str::limit((string) $f->$c, 60) }}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">{{ $filas->links() }}</div>
    </div>
@stop
