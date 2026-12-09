{{-- Al elegir el contribuyente se cargan sus inmuebles / empresas en el selector. Variable: $p (prefijo del catálogo) --}}
<script>
    $(function () {
        const $m = $('#{{ $p }}-accion-generar');
        $m.on('change', 'select[name="contribuyente_id"]', function () {
            const $inm = $m.find('select[name="inmueble_id"]');
            $inm.find('option:not([value=""])').remove();
            if (!this.value) { $inm.trigger('change.select2'); return; }
            Catalogos['{{ $p }}'].dato('inmuebles', { contribuyente_id: this.value }).then(lista => {
                lista.forEach(o => $inm.append(new Option(o.text, o.id)));
                $inm.trigger('change.select2');
            });
        });
    });
</script>
