$(function () {
    const $root = $('#documentos_retencion');
    if (!$root.length) return;

    sicInitSelect2($root);

    const numCol = (title, field, prec = 2) => ({
        title: title,
        field: field,
        hozAlign: 'right',
        cssClass: 'sic-num',
        minWidth: 135,
        formatter: 'money',
        formatterParams: { decimal: '.', thousand: ',', precision: prec },
        bottomCalc: 'sum',
        bottomCalcParams: { precision: prec },
        bottomCalcFormatter: 'money',
        bottomCalcFormatterParams: { decimal: '.', thousand: ',', precision: prec },
    });

    const columns = [
        { title: 'RUC PROVEEDOR', field: 'RUC', minWidth: 130 },
        { title: 'PROVEEDOR', field: 'PROVEEDOR', minWidth: 220 },
        { title: 'BIEN / SERVICIO', field: 'BIEN_SERVICIO', minWidth: 150 },
        { title: 'ORDEN COMPRA', field: 'ORDEN_COMPRA', minWidth: 150 },
        { title: 'DOCUMENTO', field: 'COD_DOC', minWidth: 130 },
        { title: 'FECHA DOCUMENTO', field: 'FEC_DOC', hozAlign: 'center', minWidth: 140 },
        { title: 'SERIE DOCUMENTO', field: 'SERIE_DOC', minWidth: 135 },
        { title: 'NUMERO DOCUMENTO', field: 'NRO_DOC', minWidth: 150 },
        { title: 'MONEDA', field: 'MONEDA', minWidth: 95 },
        numCol('BASE', 'BASE'),
        numCol('IGV', 'IGV'),
        numCol('TOTAL', 'TOTAL'),
        { title: 'FECHA PAGO', field: 'FEC_PAGO', hozAlign: 'center', minWidth: 125 },
        numCol('RETENCIÓN', 'RET'),
        numCol('PAGO SOLES', 'PAGO_MN'),
        numCol('PAGO DÓLARES', 'PAGO_ME'),
        { title: 'TIPO CAMBIO', field: 'TC', hozAlign: 'right', minWidth: 115 },
        { title: 'CAJA / BANCO', field: 'CAJA_BANCO', minWidth: 150 },
        { title: 'DESC. CAJA / BANCO', field: 'DESC_CAJ_BAN', minWidth: 185 },
        { title: 'COD. DOC. RETENCIÓN', field: 'COD_DOC_RET', minWidth: 165 },
        { title: 'DOC. RETENCIÓN', field: 'DOC_RETENCION', minWidth: 150 },
        { title: 'FOLIO PAGO', field: 'FOLIO_PAGO', minWidth: 130 },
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
        $('#drTableInfo').text(texto);
    };

    const tabla = sicCrearTabla(document.getElementById('tablaDocumentosRetencion'), {
        data: [],
        columns: columns,
        layout: 'fitData',
        renderHorizontal: 'virtual',
        paginationSize: Number($('#drPageSize').val()) || 100,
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
        const q = ($('#filtroDocumentosRetencion').val() || '').trim().toLowerCase();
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

    $('#filtroDocumentosRetencion').on('input search', aplicarFiltro);

    $('#drPageSize').on('change', function () {
        if (!tabla) return;
        tabla.setPageSize(Number($(this).val()) || 100);
        actualizarInfo();
    });

    $('#btnBuscarRetencion').on('click', function () {
        const $form = $('#formFiltroRetencion');
        if (!sicValidarForm($form)) return;

        sicAjaxPost('/ajax-listar-documentos-retencion', {
            _token: $('#token').val(),
            idopcion: $('#idopcion').val(),
            fecha_ini: $('#startDate').val(),
            fecha_fin: $('#endDate').val(),
            serie: $('#serie').val() || '',
            numero: $('#documento').val() || '',
        }, {
            mensaje: 'Consultando documentos de retención...',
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

    $('#btnDescargarExcelRet').on('click', function () {
        const $form = $('#formFiltroRetencion');
        if (!sicValidarForm($form)) return;
        $form.trigger('submit');
        sicToast('Generando Excel, la descarga iniciará en unos segundos...', 'info');
    });
});
