$(function () {
    const $root = $('#analisis_cuenta');
    if (!$root.length) return;

    sicInitSelect2($root);

    // Select2 AJAX para Cliente / Proveedor
    const initClienteAjax = () => {
        if (!$.fn.select2) {
            setTimeout(initClienteAjax, 150);
            return;
        }
        const $cli = $('#cliente_id_inicio');
        if ($cli.hasClass('select2-hidden-accessible')) {
            $cli.select2('destroy');
        }
        $cli.select2({
            width: '100%',
            allowClear: true,
            placeholder: 'Escriba RUC o razón social (opcional)...',
            minimumInputLength: 0,
            ajax: {
                url: (window.baseUrl || '').replace(/\/$/, '') + '/buscar-empresa',
                type: 'POST',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        _token: $('#token').val(),
                        busqueda: params.term || '',
                    };
                },
                processResults: function (data) {
                    return { results: Array.isArray(data) ? data : [] };
                },
                cache: true,
            },
            language: {
                noResults: function () { return 'No se encontraron resultados'; },
                searching: function () { return 'Buscando…'; },
            },
        });
    };
    initClienteAjax();

    $('#nivel').on('change', function () {
        const nivel = $(this).val();
        if (!nivel) return;

        sicAjaxPost('/ajax-combo-cuentacontable-xnivel-analisis-cuenta', {
            _token: $('#token').val(),
            nivel: nivel,
            anio: $('#anio').val(),
        }, {
            mensaje: 'Cargando cuentas contables...',
            onSuccess: function (r) {
                const opciones = r.options || {};
                const $c = $('#cuenta_id');
                $c.empty();
                $.each(opciones, function (val, text) {
                    $c.append(new Option(text, val, false, false));
                });
                $c.trigger('change');
            },
        });
    });

    const validarFiltros = () => {
        const mes = parseInt($('#mes').val(), 10);
        const cuentas = $('#cuenta_id').val() || [];
        const moneda = $('#moneda_id').val();
        if (isNaN(mes) || mes < 1 || mes > 12) {
            sicToast('El mes debe estar entre 1 y 12.', 'warning');
            return false;
        }
        if (!cuentas.length) {
            sicToast('Debe seleccionar al menos una cuenta contable.', 'warning');
            return false;
        }
        if (!moneda) {
            sicToast('Debe seleccionar moneda o TODO.', 'warning');
            return false;
        }
        return true;
    };

    $('#btnDescargarExcelAc').on('click', function () {
        if (!validarFiltros()) return;
        $('#formFiltroAnalisisCuenta').trigger('submit');
        sicToast('Generando Excel, la descarga iniciará en unos segundos...', 'info');
    });
});
