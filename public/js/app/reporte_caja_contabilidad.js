$(function () {
    const $root = $('#reporte_caja_contabilidad');
    if (!$root.length) return;

    sicInitSelect2($root);

    const numCol = (title, field) => ({
        title: title,
        field: field,
        hozAlign: 'right',
        cssClass: 'sic-num',
        minWidth: 140,
        formatter: 'money',
        formatterParams: { decimal: '.', thousand: ',', precision: 2 },
        bottomCalc: 'sum',
        bottomCalcParams: { precision: 2 },
        bottomCalcFormatter: 'money',
        bottomCalcFormatterParams: { decimal: '.', thousand: ',', precision: 2 },
    });

    const columns = [
        { title: 'FECHA REGISTRO', field: 'FEC_REGISTRO', hozAlign: 'center', minWidth: 135 },
        { title: 'FECHA COBRO', field: 'FEC_MOVIMIENTO', hozAlign: 'center', minWidth: 130 },
        { title: 'TIPO OPERACIÓN', field: 'TIPO_OP', minWidth: 150 },
        { title: 'NOMBRE CAJA', field: 'NOM_BANCO', minWidth: 185 },
        { title: 'ZONA', field: 'CENTRO', minWidth: 135 },
        { title: 'NRO. RECIBO', field: 'NRO_RECIBO', minWidth: 130 },
        { title: 'DESCRIPCIÓN', field: 'DESCRIPCION', minWidth: 230 },
        { title: 'CLIENTE / PROVEEDOR', field: 'CLI_PR', minWidth: 220 },
        { title: 'NRO. DIV. / OC', field: 'NRO_DIV_OC', minWidth: 145 },
        { title: 'NRO. CPE.', field: 'NRO_CPE', minWidth: 140 },
        numCol('INGRESO', 'CAN_INGRESO'),
        numCol('EGRESO', 'CAN_EGRESO'),
        { title: 'USUARIO ENCARGADO', field: 'COD_USUARIO_CREA_AUD', minWidth: 165 },
    ];

    const actualizarInfo = () => {
        if (!tabla) return;
        const total = tabla.getDataCount('all') || 0;
        const hayFiltro = tabla.getFilters().length > 0;
        const filtrados = hayFiltro ? (tabla.getDataCount('active') || 0) : total;
        const page = tabla.getPage() || 1;
        const size = tabla.getPageSize() || 100;
        const desde = filtrados === 0 ? 0 : ((page - 1) * size) + 1;
        const hasta = Math.min(page * size, filtrados);
        let texto = `Mostrando registros del ${desde.toLocaleString('en-US')} al ${hasta.toLocaleString('en-US')} de un total de ${filtrados.toLocaleString('en-US')} registros`;
        if (hayFiltro && filtrados < total) {
            texto += ` (filtrado de un total de ${total.toLocaleString('en-US')} registros)`;
        }
        $('#rccTableInfo').text(texto);
    };

    const tabla = sicCrearTabla(document.getElementById('tablaCajaContab'), {
        data: [],
        columns: columns,
        layout: 'fitData',
        renderHorizontal: 'virtual',
        paginationSize: Number($('#rccPageSize').val()) || 100,
        paginationSizeSelector: false,
    });

    if (tabla) {
        tabla.on('dataLoaded', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('dataFiltered', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('pageLoaded', function () { setTimeout(actualizarInfo, 0); });
    }
    actualizarInfo();

    const aplicarFiltro = () => {
        if (!tabla) return;
        const q = ($('#filtroCajaContab').val() || '').trim().toLowerCase();
        if (!q) {
            tabla.clearFilter();
            return;
        }
        tabla.setFilter(function (data) {
            return Object.values(data).some(function (v) {
                return v !== null && v !== undefined && String(v).toLowerCase().includes(q);
            });
        });
    };

    $('#filtroCajaContab').on('input search', aplicarFiltro);

    $('#rccPageSize').on('change', function () {
        if (!tabla) return;
        tabla.setPageSize(Number($(this).val()) || 100);
        actualizarInfo();
    });

    $('#centro').on('change', function () {
        sicAjaxPost('/cargar-caja-centro', {
            _token: $('#token').val(),
            centro: $(this).val() || '',
        }, {
            mensaje: 'Cargando cajas...',
            onSuccess: function (r) {
                const opciones = r.options || {};
                const $caja = $('#caja');
                $caja.empty();
                $.each(opciones, function (val, text) {
                    const esTodos = val === 'TODOS';
                    $caja.append(new Option(text, val, esTodos, esTodos));
                });
                $caja.val('TODOS').trigger('change');
            },
        });
    });

    $('#btnBuscarCajaContab').on('click', function () {
        const $form = $('#formFiltroCajaContab');
        if (!sicValidarForm($form)) return;

        sicAjaxPost('/ajax-reporte-caja-contabilidad', {
            _token: $('#token').val(),
            idopcion: $('#idopcion').val(),
            startDate: $('#startDate').val(),
            endDate: $('#endDate').val(),
            centro: $('#centro').val() || '',
            caja: $('#caja').val() || '',
        }, {
            mensaje: 'Consultando reporte de caja contabilidad...',
            btn: this,
            onSuccess: function (r) {
                const datos = r.data || [];
                tabla.replaceData(datos);
                aplicarFiltro();
                setTimeout(actualizarInfo, 50);
                sicToast('Consulta completada (' + datos.length.toLocaleString('en-US') + ' registros).', 'success');
            },
        });
    });

    $('#btnDescargarExcelCaja').on('click', function () {
        const $form = $('#formFiltroCajaContab');
        if (!sicValidarForm($form)) return;
        $form.trigger('submit');
        sicToast('Generando Excel, la descarga iniciará en unos segundos...', 'info');
    });
});
