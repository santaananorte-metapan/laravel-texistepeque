/*
 * Formularios de acceso (iniciar sesión, recuperar y restablecer contraseña).
 * Todo se envía con axios: primero se valida en el navegador, luego el servidor;
 * los errores de cada campo se muestran debajo del campo; los avisos generales
 * (conexión, sesión vencida, éxito) salen arriba a la derecha.
 */
(function () {
    toastr.options = { positionClass: 'toast-top-right', timeOut: 4500, closeButton: true, preventDuplicates: true };

    axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content;
    axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
    axios.defaults.headers.common['Accept'] = 'application/json';

    // Ojo de la contraseña: data-ver-clave puede traer varios id separados por coma (muestra/oculta todos)
    document.querySelectorAll('[data-ver-clave]').forEach(function (b) {
        b.addEventListener('click', function () {
            var campos = b.dataset.verClave.split(',').map(function (id) { return document.getElementById(id.trim()); }).filter(Boolean);
            var mostrar = campos[0].type === 'password';
            campos.forEach(function (i) { i.type = mostrar ? 'text' : 'password'; });
            b.querySelector('i').className = mostrar ? 'fas fa-eye-slash' : 'fas fa-eye';
        });
    });

    // Pide un token CSRF nuevo y lo pone en axios y en el campo _token de los formularios
    function renovarToken() {
        return axios.get('/csrf-token', { params: { t: Date.now() } }).then(function (r) {
            var t = r.data.token;
            axios.defaults.headers.common['X-CSRF-TOKEN'] = t;
            document.querySelector('meta[name="csrf-token"]').content = t;
            document.querySelectorAll('input[name="_token"]').forEach(function (i) { i.value = t; });
            return t;
        });
    }

    // Mantiene el token vigente mientras la página esté abierta, y al volver a la pestaña
    setInterval(function () { renovarToken().catch(function () {}); }, 15 * 60 * 1000);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) renovarToken().catch(function () {});
    });

    // Envía; si el token venció (419) lo renueva y reintenta una sola vez, sin recargar la página
    function enviar(form) {
        return axios.post(form.action, new FormData(form)).catch(function (error) {
            if (!error.response || error.response.status !== 419) throw error;
            return renovarToken().then(function () { return axios.post(form.action, new FormData(form)); });
        });
    }

    function limpiarErrores(form) {
        form.querySelectorAll('.is-invalid').forEach(function (i) { i.classList.remove('is-invalid'); });
        form.querySelectorAll('.sr-error').forEach(function (e) { e.remove(); });
    }

    // Marca un campo con su mensaje; si el campo no se ve (p. ej. el correo oculto), el mensaje va arriba del formulario
    function marcarError(form, campo, mensaje) {
        var input = form.querySelector('[name="' + campo + '"]');
        var div = document.createElement('div');
        div.className = 'sr-error';
        div.textContent = mensaje;
        if (!input || input.type === 'hidden') {
            div.className = 'sr-error alert alert-danger py-2';
            form.prepend(div);
            return;
        }
        div.className = 'sr-error invalid-feedback';
        input.classList.add('is-invalid');
        var grupo = input.closest('.input-group') || input;
        grupo.insertAdjacentElement('afterend', div);
    }

    function mensajeDeError(error) {
        var r = error.response;
        if (!r) return 'No se pudo conectar con el servidor. Revise su conexión e intente de nuevo.';
        if (r.status === 419) return 'Su navegador no está guardando la sesión de este sitio. Borre las cookies de este sitio (o abra una ventana nueva) e intente de nuevo.';
        if (r.status === 429) return 'Demasiados intentos. Espere un momento e intente de nuevo.';
        if (r.data && r.data.message && r.status < 500) return r.data.message;
        return 'Ocurrió un error en el servidor. Intente de nuevo.';
    }

    /**
     * Conecta un formulario de acceso.
     * validar(f) devuelve una lista de [campo, mensaje] con los errores encontrados en el navegador.
     * alTerminar(respuesta, f) se llama cuando el servidor responde bien (si no redirige).
     */
    window.formularioAcceso = function (selector, validar, alTerminar) {
        var form = document.querySelector(selector);
        var boton = form.querySelector('button[type=submit]');
        var textoBoton = boton.innerHTML;

        // Al corregir un campo se le quita la marca de error
        form.addEventListener('input', function (e) {
            if (e.target.classList.contains('is-invalid')) {
                e.target.classList.remove('is-invalid');
                var grupo = e.target.closest('.input-group') || e.target;
                var siguiente = grupo.nextElementSibling;
                if (siguiente && siguiente.classList.contains('sr-error')) siguiente.remove();
            }
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            limpiarErrores(form);

            // 1) Validación en el navegador
            var errores = validar(form) || [];
            if (errores.length) {
                // El mensaje queda debajo de cada campo: no hace falta aviso aparte
                errores.forEach(function (x) { marcarError(form, x[0], x[1]); });
                var primero = form.querySelector('[name="' + errores[0][0] + '"]');
                if (primero && primero.type !== 'hidden') primero.focus();
                return;
            }

            // 2) Envío y validación del servidor
            boton.disabled = true;
            boton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
            enviar(form)
                .then(function (r) {
                    if (r.data && r.data.redirigir) {
                        boton.innerHTML = '<i class="fas fa-check"></i> Listo';
                        window.location.href = r.data.redirigir;
                        return;
                    }
                    boton.disabled = false;
                    boton.innerHTML = textoBoton;
                    if (alTerminar) alTerminar(r.data, form);
                })
                .catch(function (error) {
                    boton.disabled = false;
                    boton.innerHTML = textoBoton;
                    var r = error.response;
                    if (r && r.status === 422 && r.data && r.data.errors) {
                        var campos = Object.keys(r.data.errors);
                        campos.forEach(function (c) { marcarError(form, c, r.data.errors[c][0]); });
                        var primero = form.querySelector('[name="' + campos[0] + '"]');
                        if (primero && primero.type !== 'hidden') primero.focus();
                        return;
                    }
                    toastr.error(mensajeDeError(error));
                });
        });
    };

    window.correoValido = function (v) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);
    };
})();
