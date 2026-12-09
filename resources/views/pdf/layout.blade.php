<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>{{ $tituloDoc ?? 'Documento' }}</title>
<style>
    @page { margin: {{ $margen ?? '14mm 14mm 16mm 14mm' }}; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; }
    .enc { text-align: center; border-bottom: 2px solid #1e3a8a; padding-bottom: 6px; margin-bottom: 10px; }
    .enc .i { font-size: 13px; font-weight: bold; color: #1e3a8a; }
    .enc .d { font-size: 11px; font-weight: bold; }
    .enc .t { font-size: 12px; font-weight: bold; margin-top: 6px; letter-spacing: .5px; }
    table { width: 100%; border-collapse: collapse; }
    .tabla th { background: #1e3a8a; color: #fff; padding: 4px; font-size: 9px; text-align: left; }
    .tabla td { padding: 3px 4px; border-bottom: 1px solid #ddd; vertical-align: top; }
    .tabla tfoot td { font-weight: bold; border-top: 2px solid #111; border-bottom: none; }
    .r { text-align: right; } .c { text-align: center; } .b { font-weight: bold; }
    .datos td { padding: 2px 4px; } .datos .l { color: #555; width: 22%; }
    .caja { border: 1px solid #999; padding: 6px; margin: 6px 0; }
    .firmas { margin-top: 45px; } .firmas td { text-align: center; width: 50%; padding-top: 4px; }
    .firmas .linea { border-top: 1px solid #111; margin: 0 25px; padding-top: 3px; }
    .pie { position: fixed; bottom: -8mm; left: 0; right: 0; font-size: 8px; color: #777; text-align: right; }
    .anulado { position: fixed; top: 35%; left: 10%; font-size: 70px; color: rgba(220,38,38,.25); transform: rotate(-30deg); font-weight: bold; }
</style>
</head>
<body>
@if (empty($sinEncabezado))
<div class="enc">
    <div class="i">{{ config('texis.institucion') }}</div>
    <div class="d">{{ config('texis.distrito') }} — DEPARTAMENTO DE {{ config('texis.departamento') }}</div>
    @isset($tituloDoc)<div class="t">{{ $tituloDoc }}</div>@endisset
</div>
@endif
@yield('contenido')
<div class="pie">Impreso el {{ now()->format('d/m/Y H:i') }} por {{ auth()->user()?->name }}</div>
</body>
</html>
