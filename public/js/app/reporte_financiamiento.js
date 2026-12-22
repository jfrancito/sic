$(function () {
    const $root = $('#reporte_financiamiento');
    if (!$root.length) return;

    sicInitSelect2($root);

    const numCol = (title, field, minWidth, withSum = false) => {
        const col = {
            title: title,
            field: field,
            hozAlign: 'right',
            cssClass: 'sic-num',
            minWidth: minWidth,
            widthGrow: 1,
            formatter: 'money',
            formatterParams: { decimal: '.', thousand: ',', precision: 2 },
        };
        if (withSum) {
            col.bottomCalc = 'sum';
            col.bottomCalcParams = { precision: 2 };
            col.bottomCalcFormatter = 'money';
            col.bottomCalcFormatterParams = { decimal: '.', thousand: ',', precision: 2 };
        }
        return col;
    };

    const columns = [
        { title: 'ITEM', field: 'ITEM', hozAlign: 'center', minWidth: 80, widthGrow: 0.6 },
        { title: 'ID', field: 'COD_PAGARE', minWidth: 135, widthGrow: 1.1 },
        { title: 'NUMERO', field: 'NRO_PAGARE', minWidth: 130, widthGrow: 1.1 },
        { title: 'EMPRESA', field: 'TXT_EMPR_BANCO', minWidth: 210, widthGrow: 2.2, variableHeight: true, formatter: 'textarea' },
        { title: 'ESTADO', field: 'TXT_CATEGORIA_ESTADO_PAGARE', minWidth: 115, widthGrow: 1 },
        { title: 'MONEDA', field: 'TXT_CATEGORIA_MONEDA', minWidth: 95, widthGrow: 0.8 },
        { title: 'FECHA', field: 'FEC_REGISTRO', hozAlign: 'center', minWidth: 110, widthGrow: 1 },
        { title: 'DESEMBOLSO', field: 'FEC_DESEMBOLSO', hozAlign: 'center', minWidth: 115, widthGrow: 1 },
        { title: 'VENCIMIENTO', field: 'FEC_VENCIMIENTO', hozAlign: 'center', minWidth: 115, widthGrow: 1 },
        numCol('TEA', 'CAN_TEA', 85, false),
        numCol('CAPITAL', 'CAN_MONTO_MN', 120, true),
        numCol('INTERES', 'CAN_INTERES_MN', 120, true),
    ];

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
                $('#lblNroPagareModal').text('(' + (r.nroPagare || nroPagare) + ')');
                $('#fechapago').val(r.fecha_pago || '');
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            },
        });
    };

    const tabla = sicCrearTabla(document.getElementById('tablaFinanciamiento'), {
        data: [],
        columns: columns,
        layout: 'fitColumns',
        paginationSize: Number($('#rfPageSize').val()) || 5000,
        paginationSizeSelector: false,
        onDblClick: function (rowData) {
            abrirModalFechaPago(rowData);
        },
    });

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
        tabla.setPageSize(Number($(this).val()) || 5000);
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
