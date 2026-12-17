# TexisControl — puesta en marcha y pendientes

Sistema municipal de la Alcaldía de Santa Ana Norte, distrito de Texistepeque. Reemplaza a los programas FoxPro de facturación (FACTURAR para Inmuebles y FACTUEMP para Empresas) y al registro de empresas (EMPRESAS.EXE).
Stack: Laravel 13, PHP 8.3, MySQL 8, AdminLTE 3 (jeroennoten/laravel-adminlte), spatie/laravel-permission, DomPDF y Laravel Excel.
Las pantallas usan DataTables (del lado del servidor), Select2, SweetAlert2 y Toastr, copiados en `public/vendor` (no requieren internet).

## Instalar en otra máquina

```bash
composer install
cp .env.example .env        # configure DB_*, ADMIN_EMAIL / ADMIN_PASSWORD y TEXIS_DATOS
php artisan key:generate
php artisan migrate --seed  # roles, permisos y usuario administrador
php artisan texis:importar          # datos de facturación desde FoxPro (Inmuebles y Empresas)
php artisan texis:importar-empresas # registro de empresas (base imponible, traspasos, traslados)
php artisan test
```

El administrador inicial toma su correo y contraseña de `ADMIN_EMAIL` y `ADMIN_PASSWORD` en `.env`; su usuario es `admin`.

Para probar en local: `php artisan serve` y entrar a http://127.0.0.1:8000 (o `http://texiscontrol.test`, después de recargar Laragon).

## Importar los datos del sistema anterior (FoxPro)

Los datos no se siembran: se importan de los archivos DBF de la carpeta `ALCALDIA`, cuya ruta va en `TEXIS_DATOS` del `.env` (o se pasa como argumento).

| Comando | Qué importa |
|---|---|
| `php artisan texis:importar` | De `FACTURAR\` (Inmuebles) y `FACTUEMP\` (Empresas): contribuyentes, inmuebles, empresas, tributos, tarifas, tablas, cobros y cuenta corriente (cargos pagados y pendientes). De `FAIN2025\` y `FAEM2025\`: los recibos pagados en 2025 |
| `php artisan texis:importar-empresas` | Registro de empresas urbano y rural: datos del negocio, base imponible, traspasos, traslados y códigos |
| `php artisan texis:importar-cierres` | Solo agrega los recibos pagados de los cierres anuales (`FAIN2025\`, `FAEM2025\`, ...) a una base ya importada, sin borrar nada. Omite los años que ya tienen recibos del sistema anterior |
| `php artisan texis:corregir-adelantados` | Completa el monto de los meses pagados por adelantado que llegaron en cero. Sin `--aplicar` solo muestra lo que cambiaría |

`HISTO.DBF` solo guarda los pagos del año en curso. Al cerrar el año, FoxPro deja una copia de la carpeta: `FAIN2025\` (inmuebles) y `FAEM2025\` (empresas). `texis:importar` busca esas copias (`FAIN` / `FAEM` + año) y, de cada una anterior al año actual, importa los recibos pagados en ese año. Cuando exista el cierre de 2026 (`FAIN2026\`, `FAEM2026\`), se tomará igual; en una base que ya está en uso, agréguelo con `texis:importar-cierres`.

`--fresco` borra lo ya importado antes de volver a importar. Úselo solo antes de empezar a trabajar en el sistema nuevo: después borraría lo registrado aquí.

## Acceso y recuperación de contraseña

- Se entra con **usuario y contraseña** (campo `usuario`, sin distinguir mayúsculas). Los usuarios inactivos no pueden entrar.
- "¿Olvidó su contraseña?" pide el **correo** registrado en el usuario y envía un enlace para crear una nueva (vence en 60 minutos).
- El correo usa la configuración `MAIL_*` de `.env` y se envía al momento (no usa cola).
- Si un usuario se desactiva mientras está conectado, su sesión se cierra en la siguiente pantalla que abra.
- Cada usuario cambia sus datos y contraseña en **Mi perfil y contraseña**.
- Logo de las pantallas de acceso: `public/images/logo-blanco.png` (también está `logo-azul.png`).

## Inmuebles y Empresas

El sistema anterior eran dos programas con bases separadas. Aquí es uno solo, y el usuario elige en cuál trabaja con el cambio **Inmuebles / Empresas** de la parte superior. Maestros, movimientos, emisión, consultas e informes muestran solo los datos del sistema elegido.

## Roles y permisos

Cada usuario tiene **un rol** y solo ve el menú de ese rol. Se administra en **Configuración → Roles y Permisos**:

- **Usuarios**: crear y editar usuarios (nombre, usuario, correo, contraseña, rol y si está activo). Siempre debe quedar al menos un administrador activo.
- **Roles**: ver los permisos de cada rol, quitar o agregar permisos, y crear roles nuevos. Los roles y permisos del sistema no se pueden borrar.

| Rol | Ve |
|---|---|
| administrador | Roles y Permisos (usuarios) y Bitácora. No entra a facturación |
| cuentas_corrientes | Toda la facturación (maestros, movimientos, procesos, consultas e informes), el registro de empresas y las utilidades |
| colecturia | Inicio, abonos (cobro y recibo), estado de cuenta, recibos e informes |
| registro_empresas | Registro de empresas: empresas, captura masiva, propietarios, base imponible, traspasos, traslados, códigos e informes del registro |

Los permisos de cada rol se pueden ajustar sin tocar código (Roles → Permisos). La lista de permisos y lo que da cada uno está en `app/Support/Permisos.php`; `php artisan db:seed --class=UsuariosSeeder` crea los que falten sin cambiar los roles ya ajustados.

## Menú de facturación

- **Maestros**: contribuyentes, inmuebles / empresas, cobros (qué tributo se cobra a cada inmueble o empresa), códigos (tributos), tarifas variables, tablas y parámetros.
- **Movimientos**: cargos de periodos futuros, cargos de periodos anteriores, abonos a cargos sin aviso-recibo previo y cargos varios.
- **Procesos**: anular o revertir recibos, recibos e ingresos del día, emisión mensual de avisos, ingresos por periodo, reajuste de tarifas y modificación de cobros.
- **Consultas**: estado de cuenta, cuenta corriente, recibos, contribuyentes e ingresos.
- **Informes**: contribuyentes, ingresos, tributos, morosos y pendiente de cobro.
- **Utilidades y especiales**: respaldo de la base de datos (se guarda en `storage/app/respaldos` y se puede descargar), visualización de tablas y actualización de saldos.

## Flujo de cobro

1. **Emisión mensual** (Procesos → Mensuales: emisión de avisos): muestra cuántos cargos se generarían, genera los cargos del mes para cada cobro con monto mensual y avanza el periodo de facturación al mes siguiente. Luego se imprimen los avisos de cobro.
2. **Abono** (Movimientos → Abonos, o Consultas → Estado de cuenta): se busca al contribuyente, se eligen los cargos pendientes (opcionalmente de un inmueble o empresa y hasta un mes), el sistema calcula intereses y multa, y al cobrar se emite el **recibo**.
3. **Anular** un recibo (Procesos → Diarios): sus cargos vuelven a quedar pendientes. Un recibo anulado se puede **revertir**: vuelve a aplicarse con los mismos cargos, interés y multa.
4. Los **informes de ingresos** muestran lo cobrado por día, mes, trimestre o año.

## Cómo está hecho (para programar)

- Casi todas las pantallas son **catálogos**: una clase en `app/Catalogos` describe campos, columnas, filtros y acciones, y `CatalogoController` atiende la tabla, el formulario (modal) y las acciones. La URL es `/admin/catalogo/{slug}` (el slug está en `Catalogo::REGISTRO`).
- Las **fichas** (contribuyente e inmueble / empresa) muestran los datos y, en pestañas, los catálogos que dependen del registro (`FichaController`).
- Estado de cuenta y abonos (`CuentaController`), emisión (`EmisionController`), informes (`InformesController`) y utilidades (`UtilidadesController`) tienen su propio controlador en `app/Http/Controllers/Sistema`; la lógica está en `app/Services`.
- El menú está en `config/adminlte.php`; cada opción se muestra según el permiso (`can`).
- Los datos de la institución y de los avisos están en `config/texis.php`.
- Las impresiones (PDF) están en `PdfController` y también exigen el permiso del módulo.

## Antes de usarlo en producción (verificar con la alcaldía)

- **Importación**: confirme que `TEXIS_DATOS` apunta a la copia más reciente de la carpeta `ALCALDIA` y revise en Consultas que los saldos de algunos contribuyentes coincidan con FoxPro antes de dejar de usarlo.
- **Avisos de cobro** (impresora matricial): elija el formato en `AVISO_FORMATO` (`preimpreso` o `simple`) y calibre `AVISO_ANCHO`, `AVISO_MARGEN_SUPERIOR` y `AVISO_MARGEN_IZQUIERDO` (en mm) con el formulario real.
- **Firmas** de los documentos: `FIRMA_TESORERO` y `FIRMA_CUENTAS` en `.env`.
- **Solvencias y constancias**: el primer número del año de cada serie va en `SOLVENCIA_INICIAL` y `CONSTANCIA_INICIAL` (solo cuenta si todavía no se emitió ninguna ese año). Con `SOLVENCIA_MEMBRETE=true` se imprimen sin el encabezado del sistema y con margen superior para la hoja membretada. Los días de vigencia (30 tasas, 60 impuestos y tasas, 90 impuestos) están en `config/texis.php`.
- **Tarifas e intereses**: revise los tributos, tarifas variables y parámetros importados antes de la primera emisión.
- **Respaldo**: haga un respaldo desde Utilidades antes de cada emisión mensual.
