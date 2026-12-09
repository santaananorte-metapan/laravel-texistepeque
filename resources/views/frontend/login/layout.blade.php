<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo') — Alcaldía Santa Ana Norte · Texistepeque</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-escudo.png') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/dist/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/toastr/toastr.min.css') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=outfit:400,500,600,700&display=swap">
    <style>
        body { background: #1c2333; min-height: 100vh; font-family: 'Outfit', 'Source Sans Pro', ui-sans-serif, system-ui, sans-serif; display: flex; align-items: center; justify-content: center; padding: 2rem 1rem; }
        .sr-acceso { width: 100%; max-width: 28rem; }
        .sr-marca { display: flex; flex-direction: column; align-items: center; text-align: center; margin-bottom: 1.75rem; }
        .sr-logos { display: flex; align-items: center; justify-content: center; gap: 1.75rem; }
        .sr-ana { width: 230px; max-width: 48vw; height: auto; }
        .sr-marca p { margin: .35rem 0 0; color: #cbd5e1; font-size: .95rem; }
        .sr-tarjeta { background: #fff; border-radius: .9rem; box-shadow: 0 20px 45px rgba(0,0,0,.35); padding: 2.25rem 2rem; }
        .sr-tarjeta h1 { font-size: 1.6rem; font-weight: 600; color: #111827; text-align: center; margin-bottom: .25rem; }
        .sr-tarjeta .sr-sub { color: #64748b; text-align: center; font-size: .95rem; margin-bottom: 1.5rem; }
        .sr-tarjeta label { font-weight: 500; color: #1f2937; }
        .sr-tarjeta .form-control { border-radius: .6rem; height: auto; padding: .6rem .8rem; color: #111827; }
        .sr-tarjeta .input-group .form-control { border-top-right-radius: 0; border-bottom-right-radius: 0; }
        .sr-tarjeta .input-group-append .btn { border-radius: 0 .6rem .6rem 0; border-color: #ced4da; color: #6b7280; }
        .sr-btn { background: #4f5bff; border: none; border-radius: .6rem; font-weight: 600; padding: .7rem; color: #fff; width: 100%; }
        .sr-btn:hover { background: #3d48e6; color: #fff; }
        .sr-enlace { text-align: center; margin-top: 1.5rem; }
        .sr-enlace a { color: #cbd5e1; font-size: .95rem; }
        .sr-enlace a:hover { color: #fff; }
        .invalid-feedback { display: block; }
    </style>
</head>
<body>
<div class="sr-acceso">
    <div class="sr-marca">
        <div class="sr-logos">
            <img class="sr-ana" src="{{ asset('images/logo-blanco.png') }}" alt="Alcaldía Municipal de Santa Ana Norte">
        </div>
        <p>Sistema Municipal · Distrito de Texistepeque</p>
    </div>

    <div class="sr-tarjeta">
        @yield('contenido')
    </div>

    <div class="sr-enlace">@yield('enlace')</div>
</div>
<script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/toastr/toastr.min.js') }}"></script>
<script src="{{ asset('js/axios.min.js') }}"></script>
<script src="{{ asset('js/acceso.js') }}?v={{ filemtime(public_path('js/acceso.js')) }}"></script>
@stack('js')
</body>
</html>
