$(function () {
    const $root = $('#reporte_financiamiento');
    if (!$root.length) return;

    sicInitSelect2($root);

    const numCol = (title, field) => ({
        title: title,
        field: field,
        hozAlign: 'right',
        cssClass: 'sic-num',
        minWidth: 135,
        formatter: 'money',
        formatterParams: { decimal: '.', thousand: ',', precision: 2 },
        bottomCalc: 'sum',
        bottomCalcParams: { precision: 2 },
        bottomCalcFormatter: 'money',
        bottomCalcFormatterParams: { decimal: '.', thousand: ',', precision: 2 },
    });

    const columns = [
        { title: 'ITEM', field: 'ITEM', hozAlign: 'center', width: 95, minWidth: 95 },
        { title: 'ID', field: 'COD_PAGARE', minWidth: 150 },
        { title: 'NUMERO', field: 'NRO_PAGARE', minWidth: 145 },
        { title: 'EMPRESA', field: 'TXT_EMPR_BANCO', minWidth: 220 },
        { title: 'ESTADO', field: 'TXT_CATEGORIA_ESTADO_PAGARE', minWidth: 135 },
        { title: 'MONEDA', field: 'TXT_CATEGORIA_MONEDA', minWidth: 115 },
        { title: 'FECHA', field: 'FEC_REGISTRO', hozAlign: 'center', minWidth: 125 },
        { title: 'DESEMBOLSO', field: 'FEC_DESEMBOLSO', hozAlign: 'center', minWidth: 130 },
        { title: 'VENCIMIENTO', field: 'FEC_VENCIMIENTO', hozAlign: 'center', minWidth: 130 },
        { title: 'TEA', field: 'CAN_TEA', hozAlign: 'right', minWidth: 100 },
        numCol('CAPITAL', 'CAN_MONTO_MN'),
        numCol('INTERES', 'CAN_INTERES_MN'),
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
        $('#rfTableInfo').text(texto + ' (doble clic en una fila para asociar fecha de pago)');
    };

    const modalEl = document.getElementById('modalAsociarFechaPago');

    const abrirModalFechaPago = (rowData) => {
        const nroPagare = (rowData && rowData.NRO_PAGARE) ? String(rowData.NRO_PAGARE).trim() : '';
        if (!nroPagare) return;

        sicAjaxPost('/ajax-modal-asociar-fecha-pago', {
            _token: $('#token').val(),
            idopcion: $('#idopcion').val(),
            data_refinanciamineto_id: nroPagare,
        }, {
            mensaje: 'Cargando fecha de pago...',
            onSuccess: function (r) {
                $('#modalNroPagare').val(r.nroPagare || nroPagare);
                $('#lblNroPagareModal').text('Pagaré: ' + (r.nroPagare || nroPagare));
                $('#fechapago').val(r.fecha_pago || '');
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            },
        });
    };

    const tabla = sicCrearTabla(document.getElementById('tablaFinanciamiento'), {
        data: [],
        columns: columns,
        layout: 'fitData',
        renderHorizontal: 'virtual',
        paginationSize: Number($('#rfPageSize').val()) || 100,
        paginationSizeSelector: false,
        onDblClick: function (rowData) {
            abrirModalFechaPago(rowData);
        },
    });

    if (tabla) {
        tabla.on('dataLoaded', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('dataFiltered', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('pageLoaded', function () { setTimeout(actualizarInfo, 0); });
    }
    actualizarInfo();

    const aplicarFiltro = () => {
        if (!tabla) return;
        const q = ($('#filtroFinanciamiento').val() || '').trim().toLowerCase();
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

    $('#filtroFinanciamiento').on('input search', aplicarFiltro);

    $('#rfPageSize').on('change', function () {
        if (!tabla) return;
        tabla.setPageSize(Number($(this).val()) || 100);
        actualizarInfo();
    });

    $('#btnBuscarFinanciamiento').on('click', function () {
        const $form = $('#formFiltroFinanciamiento');
        if (!sicValidarForm($form)) return;

        sicAjaxPost('/ajax-lista-reporte-financiamiento', {
            _token: $('#token').val(),
            idopcion: $('#idopcion').val(),
            fecha_inicio: $('#startDate').val(),
            fecha_fin: $('#endDate').val(),
        }, {
            mensaje: 'Consultando reporte de financiamiento...',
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

    $('#formAsociarFechaPago').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        if (!sicValidarForm($form)) return;

        const idopcion = $('#idopcion').val();
        const nroPagare = $('#modalNroPagare').val();
        const fechapago = $('#fechapago').val();

        sicConfirmar({
            title: 'Asociar fecha de pago',
            text: `¿Desea guardar la fecha de pago ${fechapago} para el pagaré ${nroPagare}?`,
            confirmText: 'Sí, guardar',
        }, function () {
            sicAjaxPost('/guardar-asociacion-pago-fecha/' + idopcion, {
                _token: $('#token').val(),
                nroPagare: nroPagare,
                fechapago: fechapago,
            }, {
                mensaje: 'Guardando fecha de pago...',
                btn: '#btnGuardarFechaPago',
                onSuccess: function (r) {
                    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                    sicToast(r.message || 'Fecha de pago guardada.', 'success');
                },
            });
        });
    });

    $('#btnDescargarExcelFin').on('click', function () {
        const $form = $('#formFiltroFinanciamiento');
        if (!sicValidarForm($form)) return;
        $form.trigger('submit');
        sicToast('Generando Excel, la descarga iniciará en unos segundos...', 'info');
    });
});
