$(function () {
    const $root = $('#reporte_div_saldos');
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

    const fmtFecha = (cell) => {
        const v = cell.getValue();
        if (!v) return '';
        const s = String(v).trim().slice(0, 10);
        const m = s.match(/^(\d{4})-(\d{2})-(\d{2})$/);
        return m ? `${m[3]}/${m[2]}/${m[1]}` : s;
    };

    const columns = [
        { title: 'NRO_CONTRATO', field: 'NRO_CONTRATO', minWidth: 145 },
        { title: 'COD_DIV', field: 'COD_DIV', minWidth: 145 },
        { title: 'NRO_DIV', field: 'NRO_DIV', minWidth: 135 },
        { title: 'FECHA_DIV', field: 'FEC_DIV_ORIGINAL', hozAlign: 'center', minWidth: 125, formatter: fmtFecha },
        { title: 'TITULAR_DIV', field: 'TITULAR_DIV', minWidth: 220 },
        numCol('IMPORTE_DIV', 'IMPORTE_DIV'),
        numCol('TOTAL NCI', 'TOTAL_NCI'),
        numCol('COBRADO', 'COBRADO'),
        numCol('POR_COBRAR', 'POR_COBRAR'),
        { title: 'COD_DOCUMENTO_CTBLE', field: 'COD_DOCUMENTO_CTBLE', minWidth: 175 },
        { title: 'TXT_CATEGORIA_TIPO_DOC', field: 'TXT_CATEGORIA_TIPO_DOC', minWidth: 175 },
        { title: 'NRO_SERIE', field: 'NRO_SERIE', minWidth: 110 },
        { title: 'NRO_DOC', field: 'NRO_DOC', minWidth: 125 },
        { title: 'FECHA_DOC', field: 'FEC_CPE_ORIGINAL', hozAlign: 'center', minWidth: 125, formatter: fmtFecha },
        { title: 'FECHA_VEN_DOC', field: 'FEC_CPE_VEN_ORIGINAL', hozAlign: 'center', minWidth: 135, formatter: fmtFecha },
        { title: 'TITULAR_DOC', field: 'TITULAR_DOC', minWidth: 220 },
        { title: 'ALTERNATIVO_DOC', field: 'ALTERNATIVO_DOC', minWidth: 200 },
        numCol('TOTAL_DOC', 'TOTAL_DOC'),
        numCol('TOTAL NC', 'TOTAL_NC'),
        numCol('TOTAL ND', 'TOTAL_ND'),
        numCol('CAN_AMORTIZADO', 'CAN_AMORTIZADO'),
        { title: 'FILA', field: 'FILA', minWidth: 90 },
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
        $('#rdsTableInfo').text(texto);
    };

    const tabla = sicCrearTabla(document.getElementById('tablaDivSaldos'), {
        data: [],
        columns: columns,
        layout: 'fitData',
        renderHorizontal: 'virtual',
        paginationSize: Number($('#rdsPageSize').val()) || 100,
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
        const q = ($('#filtroDivSaldos').val() || '').trim().toLowerCase();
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

    $('#filtroDivSaldos').on('input search', aplicarFiltro);

    $('#rdsPageSize').on('change', function () {
        if (!tabla) return;
        tabla.setPageSize(Number($(this).val()) || 100);
        actualizarInfo();
    });

    $('#btnBuscarDivSaldos').on('click', function () {
        const $form = $('#formFiltroDivSaldos');
        if (!sicValidarForm($form)) return;

        sicAjaxPost('/ajax-reporte-div-saldos', {
            _token: $('#token').val(),
            idopcion: $('#idopcion').val(),
            fecha_fin: $('#endDate').val(),
            opcion: $('input[name="opcion"]:checked').val() || 'A',
        }, {
            mensaje: 'Consultando reporte DIV saldos...',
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

    $('#btnDescargarExcelDivSaldos').on('click', function () {
        const $form = $('#formFiltroDivSaldos');
        if (!sicValidarForm($form)) return;
        $form.trigger('submit');
        sicToast('Generando Excel, la descarga iniciará en unos segundos...', 'info');
    });
});
