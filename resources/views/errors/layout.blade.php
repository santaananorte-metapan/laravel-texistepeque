<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') — Alcaldía Santa Ana Norte · Texistepeque</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-escudo.png') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=outfit:400,500,600,700&display=swap">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #1c2333; min-height: 100vh; font-family: 'Outfit', 'Source Sans Pro', ui-sans-serif, system-ui, sans-serif; display: flex; align-items: center; justify-content: center; padding: 2rem 1rem; }
        .sr-error { width: 100%; max-width: 32rem; }
        .sr-marca { display: flex; flex-direction: column; align-items: center; text-align: center; margin-bottom: 1.75rem; }
        .sr-logos { display: flex; align-items: center; justify-content: center; gap: 1.75rem; }
        .sr-ana { width: 230px; max-width: 48vw; height: auto; }
        .sr-sep { width: 1px; align-self: stretch; margin: 1.25rem 0; background: rgba(203, 213, 225, .35); }
        .sr-rosa { height: 165px; max-height: 30vw; width: auto; filter: drop-shadow(0 4px 10px rgba(0,0,0,.35)); }
        .sr-marca p { margin: .35rem 0 0; color: #cbd5e1; font-size: .95rem; }
        .sr-tarjeta { background: #fff; border-radius: .9rem; box-shadow: 0 20px 45px rgba(0,0,0,.35); padding: 2.25rem 2rem; text-align: center; }
        .sr-icono { width: 4.5rem; height: 4.5rem; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 2rem; margin-bottom: 1rem; }
        .sr-icono.aviso { background: #fef3c7; color: #b45309; }
        .sr-icono.error { background: #fee2e2; color: #b91c1c; }
        .sr-icono.info { background: #e0e7ff; color: #4f5bff; }
        .sr-codigo { display: block; color: #94a3b8; font-size: .85rem; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; margin-bottom: .35rem; }
        .sr-tarjeta h1 { font-size: 1.6rem; font-weight: 600; color: #111827; margin: 0 0 .75rem; }
        .sr-tarjeta p { color: #475569; font-size: 1rem; line-height: 1.55; margin: 0 0 .5rem; }
        .sr-tarjeta .sr-ayuda { color: #64748b; font-size: .92rem; }
        .sr-botones { display: flex; gap: .75rem; justify-content: center; flex-wrap: wrap; margin-top: 1.5rem; }
        .sr-btn { display: inline-flex; align-items: center; gap: .5rem; border-radius: .6rem; font-weight: 600; padding: .7rem 1.25rem; text-decoration: none; font-size: .95rem; cursor: pointer; border: 1px solid transparent; font-family: inherit; }
        .sr-btn.principal { background: #4f5bff; color: #fff; }
        .sr-btn.principal:hover { background: #3d48e6; }
        .sr-btn.secundario { background: #fff; color: #334155; border-color: #cbd5e1; }
        .sr-btn.secundario:hover { background: #f1f5f9; }
    </style>
</head>
<body>
<div class="sr-error">
    <div class="sr-marca">
        <div class="sr-logos">
            <img class="sr-ana" src="{{ asset('images/logo-blanco.png') }}" alt="Alcaldía Municipal de Santa Ana Norte">
            <span class="sr-sep"></span>
            <img class="sr-rosa" src="{{ asset('images/logo-escudo.png') }}" alt="Distrito de Texistepeque">
        </div>
        <p>Sistema Municipal · Distrito de Texistepeque</p>
    </div>

    <div class="sr-tarjeta">
        <div class="sr-icono @yield('tipo', 'aviso')"><i class="@yield('icono', 'fas fa-exclamation-triangle')"></i></div>
        <span class="sr-codigo">Error @yield('codigo')</span>
        <h1>@yield('titulo')</h1>
        @yield('mensaje')

        <div class="sr-botones">
            @hasSection('botones')
                @yield('botones')
            @else
                <button type="button" class="sr-btn secundario" onclick="history.length > 1 ? history.back() : location.href='{{ url('/') }}'"><i class="fas fa-arrow-left"></i> Regresar</button>
                <a class="sr-btn principal" href="{{ url('/') }}"><i class="fas fa-home"></i> Ir al inicio</a>
            @endif
        </div>
    </div>
</div>
</body>
</html>
