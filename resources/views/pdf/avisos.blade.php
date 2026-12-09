{{-- Avisos de cobro en cuadrícula de impresora matricial: cada texto va en [fila, columna]. --}}
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Avisos de cobro</title>
<style>
    @page { margin: 0; }
    body { margin: 0; font-family: "DejaVu Sans Mono", monospace; font-size: 6.98pt; line-height: 1; color: #000; }
    .pag { position: relative; width: {{ $ancho }}in; height: {{ $alto }}in; overflow: hidden; }
    .salto { page-break-after: always; }
    .t { position: absolute; white-space: pre; }
    .doble { font-size: 13.96pt; font-weight: bold; }
</style>
</head>
<body>
@forelse ($paginas as $pag)
    <div class="pag {{ $loop->last ? '' : 'salto' }}">
        @foreach ($pag as $t)
            <div class="t {{ $t[3] ?? '' }}" style="top: {{ round($sup + $t[0] * 3.175, 3) }}mm; left: {{ round($izq + max(0, $t[1]) * 1.4818, 3) }}mm;">{{ $t[2] }}</div>
        @endforeach
    </div>
@empty
    <div class="pag"><div class="t" style="top: 20mm; left: 10mm;">No hay cargos pendientes en el mes seleccionado.</div></div>
@endforelse
</body>
</html>
