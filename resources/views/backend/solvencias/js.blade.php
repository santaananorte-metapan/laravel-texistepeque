{{-- Solvencias: muestra los campos del documento elegido y, al elegir el contribuyente, si está solvente. Variable: $p (prefijo del catálogo) --}}
<script>
    $(function () {
        const $m = $('#{{ $p }}-modal');
        const solvencia = ['obligacion', 'contribuyente_id', 'estado_info'];
        const constancia = ['motivo', 'matricula', 'nombre', 'dui', 'direccion'];
        const caja = (n) => $m.find('[data-campo="' + n + '"]').closest('[class*="col-md-"]');

        function mostrar() {
            const esSolvencia = $m.find('select[name="tipo"]').val() !== 'constancia';
            solvencia.forEach(n => caja(n).toggle(esSolvencia));
            constancia.forEach(n => caja(n).toggle(!esSolvencia));
            caja('matricula').toggle(!esSolvencia && $m.find('select[name="motivo"]').val() === 'rural');
        }

        function situacion() {
            const $info = $m.find('[data-campo="estado_info"]');
            const id = $m.find('select[name="contribuyente_id"]').val();
            $info.removeClass('text-success text-danger').text(id ? 'Consultando…' : 'Elija el contribuyente.');
            if (!id) return;
            Catalogos['{{ $p }}'].dato('estado', { contribuyente_id: id, obligacion: $m.find('select[name="obligacion"]').val() })
                .then(d => $info.addClass(d.solvente ? 'text-success' : 'text-danger').text(d.texto))
                .catch(() => $info.addClass('text-danger').text('No se pudo consultar la cuenta del contribuyente.'));
        }

        $m.on('change', 'select[name="tipo"], select[name="motivo"]', mostrar);
        $m.on('change', 'select[name="contribuyente_id"], select[name="obligacion"]', situacion);
        $m.on('sr:abrir', 'form', function () { mostrar(); situacion(); });
    });
</script>
