/* Utilidades comunes del sistema (mismos nombres que en bodegaingenierialte). */

function openLoading() {
    Swal.fire({ heightAuto: false, title: 'Cargando...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
}

function closeLoading() {
    Swal.close();
}

function toastMensaje(tipo, mensaje) {
    toastr[tipo](mensaje);
}

function alertaMensaje(tipo, titulo, mensaje) {
    Swal.fire({ heightAuto: false, title: titulo, text: mensaje, icon: tipo, confirmButtonColor: '#3085d6', confirmButtonText: 'Aceptar' });
}

/** Pide confirmación; resuelve true si el usuario acepta. */
function confirmar(titulo, texto, boton = 'Sí, continuar', color = '#d33') {
    return Swal.fire({
        heightAuto: false, title: titulo, text: texto || '', icon: 'warning', showCancelButton: true,
        confirmButtonColor: color, cancelButtonColor: '#6c757d', confirmButtonText: boton, cancelButtonText: 'Cancelar',
    }).then(r => r.isConfirmed);
}

/** Muestra el error de una petición axios (validación 422, permisos 403 o mensaje del servidor). */
function mostrarError(error, porDefecto = 'Ocurrió un error') {
    closeLoading();
    const r = error && error.response;
    if (r && r.status === 422 && r.data && r.data.errors) {
        const primero = Object.values(r.data.errors)[0];
        toastr.error(Array.isArray(primero) ? primero[0] : primero);
    } else if (r && r.data && r.data.message) {
        toastr.error(r.status === 403 ? 'No tiene permiso para esta acción' : r.data.message);
    } else if (r && r.status === 419) {
        toastr.error('La sesión expiró. Recargue la página.');
    } else {
        toastr.error(porDefecto);
    }
}

function dinero(n) {
    const v = Number(n || 0);
    return '$' + v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function redondear(n) {
    return Math.round((Number(n) + Number.EPSILON) * 100) / 100;
}

/** Inicializa los select2 dentro de un contenedor (los de búsqueda de contribuyentes usan AJAX). */
function initSelect2(contexto) {
    const $ctx = $(contexto || document);
    const $modal = $ctx.closest('.modal');
    $ctx.find('select.select2').each(function () {
        const $s = $(this);
        if ($s.hasClass('select2-hidden-accessible')) return;
        const opciones = {
            theme: 'bootstrap4', width: '100%', allowClear: !$s.prop('required'),
            placeholder: $s.data('placeholder') || 'Seleccione...',
            language: { noResults: () => 'Búsqueda no encontrada', searching: () => 'Buscando...', inputTooShort: () => 'Escriba para buscar' },
        };
        if ($modal.length) opciones.dropdownParent = $modal;
        if ($s.data('ajax')) {
            opciones.minimumInputLength = 1;
            opciones.ajax = { url: $s.data('ajax'), dataType: 'json', delay: 250, data: p => ({ q: p.term }), processResults: d => ({ results: d }) };
        }
        $s.select2(opciones);
    });
}

const IDIOMA_DATATABLES = {
    sProcessing: 'Procesando...', sLengthMenu: 'Mostrar _MENU_ registros', sZeroRecords: 'No se encontraron resultados',
    sEmptyTable: 'Ningún dato disponible en esta tabla', sInfo: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
    sInfoEmpty: 'Mostrando 0 a 0 de 0 registros', sInfoFiltered: '(filtrado de _MAX_ registros)', sSearch: 'Buscar:',
    oPaginate: { sFirst: 'Primero', sLast: 'Último', sNext: 'Siguiente', sPrevious: 'Anterior' },
    oAria: { sSortAscending: ': Orden ascendente', sSortDescending: ': Orden descendente' },
};

/** Carga una tabla HTML (parcial del servidor) en un contenedor y la convierte en DataTable, como en bodega. */
function cargarTablaSimple(contenedor, ruta) {
    const $c = $(contenedor);
    const $prev = $c.find('table');
    if ($prev.length && $.fn.DataTable.isDataTable($prev)) $prev.DataTable().destroy();
    $c.load(ruta, function () {
        $c.find('table').DataTable({
            paging: true, lengthChange: true, searching: true, ordering: true, info: true, autoWidth: false, responsive: true,
            pagingType: 'full_numbers', lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Todo']], language: IDIOMA_DATATABLES,
            dom: "<'row align-items-center'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-md-right'f>>tr<'row align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
        });
    });
}

$(function () {
    toastr.options = {
        closeButton: true, progressBar: true, positionClass: 'toast-top-right', showDuration: '200',
        hideDuration: '1000', timeOut: '3500', extendedTimeOut: '1000', showMethod: 'fadeIn', hideMethod: 'fadeOut',
    };

    const token = document.querySelector('meta[name="csrf-token"]');
    if (token && window.axios) {
        axios.defaults.headers.common['X-CSRF-TOKEN'] = token.getAttribute('content');
        axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
        axios.defaults.headers.common['Accept'] = 'application/json';
    }

    initSelect2(document);
});

// "Cerrar sesión" del menú lateral: envía el formulario POST del layout
$(document).on('click', '#menu-cerrar-sesion a', function (e) {
    e.preventDefault();
    document.getElementById('form-cerrar-sesion').submit();
});

/* Errores junto a cada campo (sin aviso aparte: el mensaje ya se ve debajo del campo). */
function limpiarErroresForm(form) {
    $(form).find('.is-invalid').removeClass('is-invalid');
    $(form).find('.sr-error').remove();
}

/** errores: { campo: 'mensaje' } o el objeto "errors" de una respuesta 422. Devuelve los que no tenían campo. */
function marcarErroresForm(form, errores) {
    const sueltos = [];
    Object.keys(errores).forEach(function (campo) {
        const msg = Array.isArray(errores[campo]) ? errores[campo][0] : errores[campo];
        const $i = $(form).find('[name="' + campo + '"]');
        if (!$i.length) { sueltos.push(msg); return; }
        $i.addClass('is-invalid');
        $('<div class="sr-error invalid-feedback d-block"></div>').text(msg).insertAfter($i.closest('.input-group').length ? $i.closest('.input-group') : $i);
    });
    const primero = $(form).find('.is-invalid').first();
    if (primero.length) primero.trigger('focus');
    return sueltos;
}

$(document).on('input change', 'form .is-invalid', function () {
    $(this).removeClass('is-invalid');
    const $g = $(this).closest('.input-group').length ? $(this).closest('.input-group') : $(this);
    $g.next('.sr-error').remove();
});
