<?php

/*
| Configuración de AdminLTE (jeroennoten/laravel-adminlte 3.x).
| El menú se filtra por permisos ('can'): cada usuario ve solo las secciones de su rol (módulo).
| Los permisos y su asignación por defecto están en app/Support/Permisos.php.
*/

$cat = fn (string $slug) => 'admin/catalogo/'.$slug;
$inf = fn (string $g) => 'admin/informes?grupo='.rawurlencode($g);

return [

    'title' => 'Sistema Municipal',
    'title_prefix' => '',
    'title_postfix' => ' | Texistepeque',

    'use_ico_only' => false,
    'use_full_favicon' => false,

    'google_fonts' => [
        'allowed' => false,
    ],

    'logo' => 'Texistepeque', // en sesión se reemplaza por el módulo del usuario (layouts/app)
    'logo_img' => 'images/logo-escudo.png',
    'logo_img_class' => 'brand-image img-circle elevation-3',
    'logo_img_xl' => null,
    'logo_img_xl_class' => 'brand-image-xs',
    'logo_img_alt' => 'Alcaldía Municipal de Santa Ana Norte',

    'auth_logo' => [
        'enabled' => false,
        'img' => [
            'path' => 'images/logo-escudo.png',
            'alt' => 'Logo',
            'class' => '',
            'width' => 50,
            'height' => 50,
        ],
    ],

    'preloader' => [
        'enabled' => false,
        'mode' => 'fullscreen',
        'img' => [
            'path' => 'images/logo-escudo.png',
            'alt' => 'Cargando',
            'effect' => 'animation__shake',
            'width' => 60,
            'height' => 60,
        ],
    ],

    // El menú de usuario y el botón de salir los pone el layout (resources/views/backend/layouts/app.blade.php)
    'usermenu_enabled' => false,
    'usermenu_header' => false,
    'usermenu_header_class' => 'bg-primary',
    'usermenu_image' => false,
    'usermenu_desc' => false,
    'usermenu_profile_url' => false,

    'layout_topnav' => null,
    'layout_boxed' => null,
    'layout_fixed_sidebar' => true,
    'layout_fixed_navbar' => true,
    'layout_fixed_footer' => null,
    'layout_dark_mode' => null,

    'classes_auth_card' => 'card-outline card-primary',
    'classes_auth_header' => '',
    'classes_auth_body' => '',
    'classes_auth_footer' => '',
    'classes_auth_icon' => '',
    'classes_auth_btn' => 'btn-flat btn-primary',

    'classes_body' => 'text-sm',
    'classes_brand' => 'bg-navy',
    'classes_brand_text' => '',
    'classes_content_wrapper' => '',
    'classes_content_header' => '',
    'classes_content' => '',
    'classes_sidebar' => 'sidebar-light-primary elevation-4',
    'classes_sidebar_nav' => 'nav-child-indent nav-compact',
    'classes_topnav' => 'navbar-white navbar-light',
    'classes_topnav_nav' => 'navbar-expand',
    'classes_topnav_container' => 'container',

    'sidebar_mini' => 'lg',
    'sidebar_collapse' => false,
    'sidebar_collapse_auto_size' => false,
    'sidebar_collapse_remember' => true,
    'sidebar_collapse_remember_no_transition' => true,
    'sidebar_scrollbar_theme' => 'os-theme-dark',
    'sidebar_scrollbar_auto_hide' => 'l',
    'sidebar_nav_accordion' => true,
    'sidebar_nav_animation_speed' => 300,

    'right_sidebar' => false,
    'right_sidebar_icon' => 'fas fa-cogs',
    'right_sidebar_theme' => 'dark',
    'right_sidebar_slide' => true,
    'right_sidebar_push' => true,
    'right_sidebar_scrollbar_theme' => 'os-theme-light',
    'right_sidebar_scrollbar_auto_hide' => 'l',

    'use_route_url' => false,
    'dashboard_url' => 'admin/inicio',
    'logout_url' => 'logout',
    'login_url' => 'login',
    'register_url' => false,
    'password_reset_url' => 'recuperar-clave',
    'password_email_url' => 'recuperar-clave',
    'profile_url' => false,
    'disable_darkmode_routes' => true,

    'laravel_asset_bundling' => false,
    'laravel_css_path' => 'css/app.css',
    'laravel_js_path' => 'js/app.js',

    'menu' => [

        ['text' => 'INICIO', 'icon' => 'fas fa-desktop', 'route' => 'admin.panel', 'can' => 'sidebar.inicio'],

        ['header' => 'FACTURACIÓN', 'can' => App\Support\Permisos::FACTURACION],
        [
            'text' => 'Maestros', 'icon' => 'fas fa-folder-open',
            'can' => ['maestros.contribuyentes', 'maestros.inmuebles', 'maestros.cobros', 'maestros.tributos', 'maestros.parametros', 'movimientos.abonos'],
            'submenu' => [
                ['text' => 'Contribuyentes', 'icon' => 'far fa-circle', 'url' => $cat('contribuyentes'), 'can' => 'maestros.contribuyentes', 'active' => ['admin/catalogo/contribuyentes*', 'admin/contribuyentes*']],
                ['text' => 'Inmuebles / Empresas', 'icon' => 'far fa-circle', 'url' => $cat('inmuebles'), 'can' => 'maestros.inmuebles', 'active' => ['admin/catalogo/inmuebles*', 'admin/inmuebles*']],
                // Cobro por N° de expediente (Cta. Cte.): carga todos los servicios del inmueble; los servicios se agregan desde la ficha
                ['text' => 'Cobros', 'icon' => 'far fa-circle', 'route' => 'admin.cuenta.index', 'can' => ['maestros.cobros', 'movimientos.abonos', 'consultas.estado_cuenta']],
                ['text' => 'Códigos (tributos)', 'icon' => 'far fa-circle', 'url' => $cat('tributos'), 'can' => 'maestros.tributos'],
                ['text' => 'Tarifas variables', 'icon' => 'far fa-circle', 'url' => $cat('tarifas-variables'), 'can' => 'maestros.tributos'],
                ['text' => 'Tablas', 'icon' => 'far fa-circle', 'url' => $cat('tablas'), 'can' => 'maestros.tributos'],
                ['text' => 'Parámetros', 'icon' => 'far fa-circle', 'url' => $cat('parametros'), 'can' => 'maestros.parametros'],
                // Cambia cada miércoles; la actualizan Cuentas Corrientes o Colecturía
                ['text' => 'Tasa de interés', 'icon' => 'far fa-circle', 'url' => $cat('tasas-interes'), 'can' => ['maestros.parametros', 'movimientos.abonos']],
            ],
        ],
        [
            'text' => 'Movimientos', 'icon' => 'fas fa-exchange-alt',
            'can' => ['movimientos.abonos', 'movimientos.cargos'],
            'submenu' => [
                ['text' => 'Cargos de periodos futuros', 'icon' => 'far fa-circle', 'url' => $cat('cargos-futuros'), 'can' => 'movimientos.cargos'],
                ['text' => 'Cargos de periodos anteriores', 'icon' => 'far fa-circle', 'url' => $cat('cargos-anteriores'), 'can' => 'movimientos.cargos'],
                ['text' => 'Abonos a cargos sin avisos-recibos previos', 'icon' => 'far fa-circle', 'route' => 'admin.cuenta.index', 'can' => 'movimientos.abonos'],
                ['text' => 'Cargos varios', 'icon' => 'far fa-circle', 'url' => $cat('cargos'), 'can' => 'movimientos.cargos'],
            ],
        ],
        [
            'text' => 'Procesos', 'icon' => 'fas fa-cogs',
            'can' => ['procesos.emision', 'procesos.anular', 'informes', 'maestros.tributos', 'maestros.cobros'],
            'submenu' => [
                ['text' => 'Diarios: anular / revertir recibos', 'icon' => 'far fa-circle', 'url' => $cat('recibos'), 'can' => 'procesos.anular'],
                ['text' => 'Diarios: recibos e ingresos del día', 'icon' => 'far fa-circle', 'url' => $inf('Ingresos'), 'can' => 'informes'],
                ['text' => 'Mensuales: emisión de avisos', 'icon' => 'far fa-circle', 'route' => 'admin.emision.index', 'can' => 'procesos.emision'],
                ['text' => 'Mensuales / trimestrales / anuales: ingresos', 'icon' => 'far fa-circle', 'url' => $inf('Ingresos'), 'can' => 'informes'],
                ['text' => 'Otros: reajuste de tarifas', 'icon' => 'far fa-circle', 'url' => $cat('tributos'), 'can' => 'maestros.tributos'],
                ['text' => 'Otros: modificar cobros', 'icon' => 'far fa-circle', 'url' => $cat('cobros'), 'can' => 'maestros.cobros'],
            ],
        ],
        [
            'text' => 'Consultas', 'icon' => 'fas fa-search',
            'can' => ['consultas.estado_cuenta', 'consultas.recibos', 'informes'],
            'submenu' => [
                ['text' => 'Estado de cuenta', 'icon' => 'far fa-circle', 'route' => 'admin.cuenta.index', 'can' => 'consultas.estado_cuenta'],
                ['text' => 'Cuenta corriente', 'icon' => 'far fa-circle', 'url' => $cat('cargos'), 'can' => 'consultas.estado_cuenta'],
                ['text' => 'Recibos', 'icon' => 'far fa-circle', 'url' => $cat('recibos'), 'can' => 'consultas.recibos'],
                ['text' => 'Contribuyentes', 'icon' => 'far fa-circle', 'url' => $inf('Contribuyentes'), 'can' => 'informes'],
                ['text' => 'Ingresos', 'icon' => 'far fa-circle', 'url' => $inf('Ingresos'), 'can' => 'informes'],
            ],
        ],
        ['text' => 'Solvencias y constancias', 'icon' => 'fas fa-certificate', 'url' => $cat('solvencias'), 'can' => 'solvencias', 'active' => ['admin/catalogo/solvencias*']],
        [
            'text' => 'Informes', 'icon' => 'fas fa-print', 'can' => 'informes',
            'submenu' => [
                ['text' => 'Contribuyentes', 'icon' => 'far fa-circle', 'url' => $inf('Contribuyentes')],
                ['text' => 'Ingresos', 'icon' => 'far fa-circle', 'url' => $inf('Ingresos')],
                ['text' => 'Tributos', 'icon' => 'far fa-circle', 'url' => $inf('Tributos')],
                ['text' => 'Posibles duplicados', 'icon' => 'far fa-circle', 'url' => 'admin/informes/duplicados'],
                ['text' => 'Todos los informes', 'icon' => 'far fa-circle', 'route' => 'admin.informes.index'],
            ],
        ],
        ['text' => 'Utilidades y especiales', 'icon' => 'fas fa-tools', 'route' => 'admin.utilidades.index', 'can' => 'utilidades'],

        ['header' => 'REGISTRO DE EMPRESAS', 'can' => 'registro.empresas'],
        ['text' => 'Empresas', 'icon' => 'fas fa-store', 'url' => $cat('empresas'), 'can' => 'registro.empresas', 'active' => ['admin/catalogo/empresas*']],
        ['text' => 'Captura masiva', 'icon' => 'fas fa-folder-plus', 'url' => $cat('captura-masiva'), 'can' => 'registro.empresas'],
        ['text' => 'Propietarios', 'icon' => 'fas fa-user-tie', 'url' => $cat('propietarios'), 'can' => 'registro.empresas'],
        ['text' => 'Base imponible', 'icon' => 'fas fa-balance-scale', 'url' => $cat('bases-imponibles'), 'can' => 'registro.empresas'],
        ['text' => 'Traspasos', 'icon' => 'fas fa-people-arrows', 'url' => $cat('traspasos'), 'can' => 'registro.empresas'],
        ['text' => 'Traslados', 'icon' => 'fas fa-truck-moving', 'url' => $cat('traslados'), 'can' => 'registro.empresas'],
        ['text' => 'Códigos del registro', 'icon' => 'fas fa-list-ol', 'url' => $cat('codigos-empresa'), 'can' => 'registro.empresas'],
        ['text' => 'Informes del registro', 'icon' => 'fas fa-print', 'url' => $inf('Registro de empresas'), 'can' => 'registro.empresas'],

        ['header' => 'CONFIGURACIÓN', 'can' => ['sidebar.roles.y.permisos', 'sistema.bitacora']],
        [
            'text' => 'Roles y Permisos', 'icon' => 'fas fa-user-shield', 'can' => 'sidebar.roles.y.permisos',
            'submenu' => [
                ['text' => 'Roles', 'icon' => 'far fa-circle', 'route' => 'admin.roles.index'],
                ['text' => 'Usuarios', 'icon' => 'far fa-circle', 'route' => 'admin.permisos.index'],
            ],
        ],
        ['text' => 'Bitácora', 'icon' => 'fas fa-history', 'url' => $cat('bitacora'), 'can' => 'sistema.bitacora'],

        // Para todos los usuarios
        ['header' => 'MI CUENTA'],
        ['text' => 'Mi perfil y contraseña', 'icon' => 'fas fa-user-cog', 'route' => 'admin.perfil'],
        [
            'text' => 'Manuales', 'icon' => 'fas fa-book',
            'submenu' => [
                ['text' => 'Ciclo completo, paso a paso', 'icon' => 'far fa-file-pdf', 'route' => ['admin.manuales', ['manual' => 'ciclo-completo']], 'target' => '_blank'],
                ['text' => 'Manual de usuario', 'icon' => 'far fa-file-pdf', 'route' => ['admin.manuales', ['manual' => 'manual-de-usuario']], 'target' => '_blank'],
            ],
        ],
        ['text' => 'Cerrar sesión', 'icon' => 'fas fa-sign-out-alt', 'url' => '#', 'id' => 'menu-cerrar-sesion'],
    ],

    'filters' => [
        JeroenNoten\LaravelAdminLte\Menu\Filters\GateFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\HrefFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\SearchFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\ActiveFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\ClassesFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\LangFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\DataFilter::class,
    ],

    // Todos los archivos son locales (public/vendor): el sistema funciona sin internet.
    'plugins' => [
        'Datatables' => [
            'active' => true,
            'files' => [
                ['type' => 'js', 'asset' => true, 'location' => 'vendor/datatables/jquery.dataTables.min.js'],
                ['type' => 'js', 'asset' => true, 'location' => 'vendor/datatables-bs4/js/dataTables.bootstrap4.min.js'],
                ['type' => 'js', 'asset' => true, 'location' => 'vendor/datatables-responsive/js/dataTables.responsive.min.js'],
                ['type' => 'js', 'asset' => true, 'location' => 'vendor/datatables-responsive/js/responsive.bootstrap4.min.js'],
                ['type' => 'css', 'asset' => true, 'location' => 'vendor/datatables-bs4/css/dataTables.bootstrap4.min.css'],
                ['type' => 'css', 'asset' => true, 'location' => 'vendor/datatables-responsive/css/responsive.bootstrap4.min.css'],
            ],
        ],
        'Select2' => [
            'active' => true,
            'files' => [
                ['type' => 'js', 'asset' => true, 'location' => 'vendor/select2/js/select2.full.min.js'],
                ['type' => 'css', 'asset' => true, 'location' => 'vendor/select2/css/select2.min.css'],
                ['type' => 'css', 'asset' => true, 'location' => 'vendor/select2-bootstrap4-theme/select2-bootstrap4.min.css'],
            ],
        ],
        'Sweetalert2' => [
            'active' => true,
            'files' => [
                ['type' => 'js', 'asset' => true, 'location' => 'vendor/sweetalert2/sweetalert2.all.min.js'],
            ],
        ],
        'Toastr' => [
            'active' => true,
            'files' => [
                ['type' => 'js', 'asset' => true, 'location' => 'vendor/toastr/toastr.min.js'],
                ['type' => 'css', 'asset' => true, 'location' => 'vendor/toastr/toastr.min.css'],
            ],
        ],
    ],

    'iframe' => [
        'default_tab' => ['url' => null, 'title' => null],
        'buttons' => [
            'close' => true, 'close_all' => true, 'close_all_other' => true,
            'scroll_left' => true, 'scroll_right' => true, 'fullscreen' => true,
        ],
        'options' => ['loading_screen' => 1000, 'auto_show_new_tab' => true, 'use_navbar_items' => true],
    ],

    'livewire' => false,
];
