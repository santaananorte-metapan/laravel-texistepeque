/* Motor de las pantallas tipo catálogo: DataTables (servidor) + modal crear/editar + acciones. */

window.Catalogos = window.Catalogos || {};

class Catalogo {
    constructor(o) {
        this.o = o;
        this.p = o.p;
        this.$card = $('#' + o.p);
        this.$modal = $('#' + o.p + '-modal');
        this.idActual = null;
        if ($('#' + o.p + '-tabla').length) this.iniciarTabla();
        this.iniciarRepeaters(this.$modal);
        this.$card.find('.sr-filtros').on('change', 'select, input', () => this.recargar());
        initSelect2(this.$card.find('.sr-filtros'));
    }

    filtros() {
        const f = {};
        this.$card.find('.sr-filtros').serializeArray().forEach(x => { if (x.value !== '') f[x.name] = x.value; });
        return f;
    }

    iniciarTabla() {
        const self = this;
        const ordenables = this.o.ordenables.map((v, i) => v ? null : i).filter(i => i !== null);
        ordenables.push(this.o.ordenables.length);
        this.tabla = $('#' + this.p + '-tabla').DataTable({
            processing: true, serverSide: true, responsive: true, autoWidth: false, pagingType: 'full_numbers',
            searchDelay: 400, pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Todo']],
            order: this.o.orden,
            columnDefs: [{ orderable: false, targets: ordenables }],
            language: IDIOMA_DATATABLES,
            dom: "<'row align-items-center'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-md-right'f>>tr<'row align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
            ajax: {
                url: this.o.url + '/tabla',
                data: d => { d.params = self.o.params; d.filtros = self.filtros(); },
                dataSrc: json => { self.$card.find('.sr-resumen').html(json.resumen || ''); return json.data; },
                error: xhr => toastr.error(xhr.status === 403 ? 'No tiene permiso' : 'No se pudo cargar la tabla'),
            },
        });
    }

    recargar() {
        if (this.tabla) this.tabla.ajax.reload(null, false);
    }

    // ---------------------------------------------------------------- formulario

    form(modo) {
        return this.$modal.find('form.sr-form[data-modo="' + modo + '"]');
    }

    mostrarForm(modo, titulo) {
        this.$modal.find('form.sr-form').hide();
        const $f = this.form(modo);
        $f.show();
        this.$modal.find('.modal-title').text(titulo);
        return $f;
    }

    limpiar($f) {
        $f[0].reset();
        $f.find('input[name="id"]').val('');
        $f.find('select.select2').each(function () {
            const $s = $(this);
            if ($s.data('ajax')) $s.find('option').not('[value=""]').remove();
            $s.val($s.prop('multiple') ? [] : ($s.find('option[selected]').val() || '')).trigger('change.select2');
        });
        $f.find('.sr-repeater tbody').empty();
        $f.find('.sr-archivo-actual').empty();
        $f.find('[data-tipo="info"]').text('');
    }

    nuevo() {
        this.idActual = null;
        const $f = this.mostrarForm('crear', this.o.tituloNuevo || ('Nuevo ' + this.o.singular));
        this.limpiar($f);
        $f.find('.sr-repeater').each((i, r) => { if (!$(r).find('tbody tr').length && $(r).data('inicial') !== 0) this.agregarFila($(r)); });
        this.$modal.modal('show');
        initSelect2($f);
        $f.trigger('sr:abrir', [null]);
    }

    editar(id) {
        openLoading();
        axios.post(this.o.url + '/info', { id: id, params: this.o.params })
            .then(r => {
                closeLoading();
                this.idActual = id;
                const $f = this.mostrarForm('editar', 'Editar ' + this.o.singular);
                this.limpiar($f);
                this.llenar($f, r.data.info);
                this.$modal.modal('show');
                initSelect2($f);
                $f.trigger('sr:abrir', [r.data.info]);
            })
            .catch(e => mostrarError(e, 'Información no encontrada'));
    }

    llenar($f, info) {
        const etiquetas = info._etiquetas || {};
        $f.find('input[name="id"]').val(info.id);
        Object.keys(info).forEach(k => {
            if (k === 'id' || k === '_etiquetas') return;
            const v = info[k];
            const $rep = $f.find('.sr-repeater[data-campo="' + k + '"]');
            if ($rep.length) {
                (v || []).forEach(fila => this.agregarFila($rep, fila));
                return;
            }
            const $cb = $f.find('[data-tipo="checkboxes"][data-campo="' + k + '"]');
            if ($cb.length) {
                $cb.find('input').each(function () { $(this).prop('checked', (v || []).map(String).includes(this.value)); });
                return;
            }
            const $arch = $f.find('[data-campo-archivo="' + k + '"]');
            if ($arch.length) {
                $arch.html(v ? '<a href="' + v + '" target="_blank"><i class="fas fa-paperclip"></i> Ver archivo actual</a>' : '');
                return;
            }
            const $info = $f.find('[data-tipo="info"][data-campo="' + k + '"]');
            if ($info.length) { $info.text(v ?? ''); return; }
            this.ponerValor($f.find('[data-campo="' + k + '"]').not('[type=hidden]').first(), v, etiquetas[k]);
        });
    }

    ponerValor($el, v, etiqueta) {
        if (!$el.length) return;
        if ($el.is(':checkbox')) { $el.prop('checked', !!v); return; }
        if ($el.is('select')) {
            if ($el.data('ajax') && v && !$el.find('option[value="' + v + '"]').length) {
                $el.append(new Option(etiqueta || v, v, true, true));
            }
            $el.val(v === null || v === undefined ? ($el.prop('multiple') ? [] : '') : v).trigger('change');
            return;
        }
        $el.val(v ?? '');
    }

    // ---------------------------------------------------------------- repeaters

    iniciarRepeaters($ctx) {
        const self = this;
        $ctx.on('click', '.sr-agregar', function () { self.agregarFila($(this).closest('.sr-repeater')); });
        $ctx.on('click', '.sr-quitar', function () {
            const $rep = $(this).closest('.sr-repeater');
            $(this).closest('tr').remove();
            $rep.trigger('sr:cambio');
        });
    }

    agregarFila($rep, valores) {
        const i = ($rep.data('n') || 0) + 1;
        $rep.data('n', i);
        const html = $rep.find('template').html().replaceAll('__i__', 'f' + i);
        const $tr = $(html);
        $rep.find('tbody').append($tr);
        if (valores) {
            Object.keys(valores).forEach(k => this.ponerValor($tr.find('[data-campo="' + k + '"]').not('[type=hidden]').first(), valores[k]));
        }
        initSelect2($tr);
        $rep.trigger('sr:fila', [$tr, valores]);
        $rep.trigger('sr:cambio');
        return $tr;
    }

    // ---------------------------------------------------------------- guardar / borrar

    datos($form) {
        const fd = new FormData($form[0]);
        Object.keys(this.o.params || {}).forEach(k => fd.append('params[' + k + ']', this.o.params[k]));
        return fd;
    }

    guardar() {
        const $f = this.$modal.find('form.sr-form:visible');
        openLoading();
        axios.post(this.o.url + '/guardar', this.datos($f))
            .then(r => {
                closeLoading();
                toastr.success(r.data.mensaje || 'Guardado');
                this.$modal.modal('hide');
                this.recargar();
                this.despues(r.data);
            })
            .catch(e => mostrarError(e, 'Error al guardar'));
    }

    despues(d) {
        if (d.abrir) window.open(d.abrir, '_blank');
        if (d.ir) window.location.href = d.ir;
        if (d.html) Swal.fire({ heightAuto: false, html: d.html, width: d.ancho || 700, confirmButtonText: 'Cerrar' });
        if (d.recargarPagina) window.location.reload();
        $(document).trigger('sr:catalogo-cambio', [this.p]);
    }

    borrar(id) {
        confirmar('¿Eliminar este registro?', 'Esta acción no se puede deshacer.', 'Sí, eliminar').then(ok => {
            if (!ok) return;
            openLoading();
            axios.post(this.o.url + '/borrar', { id: id, params: this.o.params })
                .then(r => { closeLoading(); toastr.success(r.data.mensaje || 'Eliminado'); this.recargar(); this.despues(r.data); })
                .catch(e => mostrarError(e, 'Error al eliminar'));
        });
    }

    /** Pide datos auxiliares al catálogo (Catalogo::dato). */
    dato(clave, datos) {
        return axios.post(this.o.url + '/dato/' + clave, Object.assign({ params: this.o.params }, datos || {})).then(r => r.data);
    }

    // ---------------------------------------------------------------- acciones

    accion(clave, id) {
        const a = this.o.acciones[clave];
        this.idActual = id || null;
        if (a.modal) {
            const $m = $('#' + this.p + '-accion-' + clave);
            const $f = $m.find('form');
            $f[0].reset();
            $f.find('select.select2').val('').trigger('change.select2');
            $m.find('.sr-previa').html('');
            $m.find('.sr-encabezado-accion').html('');
            $m.modal('show');
            initSelect2($f);
            $f.trigger('sr:abrir', [id]);
            if (a.previa) this.previa(clave);
            $f.off('change.previa').on('change.previa', 'select, input', () => { if (a.previa) this.previa(clave); });
            return;
        }
        const ejecutar = () => this.enviarAccion(clave, null);
        if (a.confirmar) {
            confirmar(a.titulo, a.confirmar, 'Sí, continuar', '#3085d6').then(ok => ok && ejecutar());
        } else {
            ejecutar();
        }
    }

    previa(clave) {
        const $m = $('#' + this.p + '-accion-' + clave);
        const fd = this.datos($m.find('form'));
        if (this.idActual) fd.append('id', this.idActual);
        axios.post(this.o.url + '/previa/' + clave, fd)
            .then(r => $m.find('.sr-previa').html(r.data.html))
            .catch(() => $m.find('.sr-previa').html('<span class="text-danger">No se pudo calcular la vista previa</span>'));
    }

    ejecutar(clave) {
        const $m = $('#' + this.p + '-accion-' + clave);
        this.enviarAccion(clave, $m);
    }

    enviarAccion(clave, $m) {
        const fd = $m ? this.datos($m.find('form')) : this.datos($('<form>'));
        if (this.idActual) fd.append('id', this.idActual);
        openLoading();
        axios.post(this.o.url + '/accion/' + clave, fd)
            .then(r => {
                closeLoading();
                if ($m) $m.modal('hide');
                if (r.data.mensaje) toastr.success(r.data.mensaje);
                this.recargar();
                this.despues(r.data);
            })
            .catch(e => mostrarError(e, 'No se pudo completar la acción'));
    }
}

/* Registro rápido de contribuyente desde cualquier selector de contribuyente. */
let selectorContribuyenteDestino = null;

function nuevoContribuyenteRapido(boton) {
    selectorContribuyenteDestino = $(boton).closest('.form-group').find('select');
    const $m = $('#modal-contribuyente-rapido');
    $m.find('form')[0].reset();
    $m.modal('show');
}

function guardarContribuyenteRapido() {
    const $m = $('#modal-contribuyente-rapido');
    openLoading();
    axios.post(urlAdmin + '/admin/buscar/contribuyentes/nuevo', new FormData($m.find('form')[0]))
        .then(r => {
            closeLoading();
            toastr.success('Contribuyente registrado');
            $m.modal('hide');
            if (selectorContribuyenteDestino) {
                selectorContribuyenteDestino.append(new Option(r.data.text, r.data.id, true, true)).trigger('change');
            }
        })
        .catch(e => mostrarError(e, 'No se pudo registrar'));
}
