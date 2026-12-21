$(function () {
    const $root = $('#reporte_pagos_ventas_referencias');
    if (!$root.length) return;

    sicInitSelect2($root);

    const numCol = (title, field) => ({
        title: title,
        field: field,
        hozAlign: 'right',
        cssClass: 'sic-num',
        minWidth: 145,
        formatter: 'money',
        formatterParams: { decimal: '.', thousand: ',', precision: 2 },
        bottomCalc: 'sum',
        bottomCalcParams: { precision: 2 },
        bottomCalcFormatter: 'money',
        bottomCalcFormatterParams: { decimal: '.', thousand: ',', precision: 2 },
    });

    const columns = [
        { title: 'FECHA COBRO', field: 'FEC_COBRO', hozAlign: 'center', minWidth: 125 },
        { title: 'NRO OPERACION COBRO', field: 'NRO_OPERACION_COBRO', minWidth: 165 },
        { title: 'CUENTA COBRO', field: 'CUENTA_COBRO', minWidth: 185 },
        numCol('IMPORTE COBRO', 'IMPORTE_COBRO'),
        { title: 'TIPO DOCUMENTO COBRO', field: 'TIPO_DOCUMENTO_COBRO', minWidth: 170 },
        { title: 'DOCUMENTO COBRO', field: 'DOCUMENTO_COBRO', minWidth: 155 },
        { title: 'CODIGO DIV', field: 'COD_DIV', minWidth: 145 },
        { title: 'CLIENTE DIV', field: 'CLIENTE_DIV', minWidth: 220 },
        { title: 'FECHA DIV', field: 'FECHA_DIV', hozAlign: 'center', minWidth: 120 },
        { title: 'DOC DIV', field: 'DOC_DIV', minWidth: 145 },
        numCol('TOTAL DIV', 'TOTAL_DIV'),
        { title: 'CODIGO FACTURA', field: 'COD_FACT', minWidth: 155 },
        { title: 'CLIENTE FACTURA', field: 'CLIENTE_FACT', minWidth: 220 },
        { title: 'CLIENTE ALTERNO FACTURA', field: 'CLIENTE_ALTERNOFACT', minWidth: 210 },
        { title: 'TIPO FACTURA', field: 'TIPO_FACT', minWidth: 135 },
        { title: 'DOCUMENTO FACTURA', field: 'DOCUMENTO_FACT', minWidth: 160 },
        { title: 'FECHA FACTURA', field: 'FECHA_FACT', hozAlign: 'center', minWidth: 130 },
        numCol('TOTAL FACTURA', 'TOTAL_FACT'),
        numCol('IMPORTE AMORTIZADO', 'IMPORTE_AMORTIZADO'),
        { title: 'DETALLE AMORTIZACION', field: 'DETALLE_AMORTIZACION', minWidth: 220 },
        { title: 'FECHA COMPENSACION', field: 'FECHA_COMPENSACION', hozAlign: 'center', minWidth: 155 },
        { title: 'COMPENSACION', field: 'COMPENSACION', minWidth: 160 },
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
        $('#rpvrTableInfo').text(texto);
    };

    const tabla = sicCrearTabla(document.getElementById('tablaPagosRef'), {
        data: [],
        columns: columns,
        layout: 'fitData',
        renderHorizontal: 'virtual',
        paginationSize: Number($('#rpvrPageSize').val()) || 100,
        paginationSizeSelector: false,
        printAsHtml: true,
        printHeader: '<h4>Reporte Pagos Ventas Referencias</h4>',
    });

    if (tabla) {
        tabla.on('dataLoaded', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('dataFiltered', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('pageLoaded', function () { setTimeout(actualizarInfo, 0); });
    }
    actualizarInfo();

    const obtenerActivos = () => {
        if (!tabla) return [];
        const rows = tabla.getData('active') || [];
        if (!rows.length) {
            sicToast('No hay registros en la tabla para exportar.', 'warning');
        }
        return rows;
    };

    $('#btnRpvrCopy').on('click', function () {
        const rows = obtenerActivos();
        if (!rows.length) return;
        const headers = columns.map((c) => c.title).join('\t');
        const body = rows.map((r) => columns.map((c) => {
            const v = r[c.field];
            return v === null || v === undefined ? '' : String(v).replace(/[\t\r\n]+/g, ' ');
        }).join('\t')).join('\n');
        const tsv = headers + '\n' + body;

        const done = () => sicToast(`Copiado al portapapeles (${rows.length.toLocaleString('en-US')} registros).`, 'success');
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(tsv).then(done).catch(() => {
                const ta = document.createElement('textarea');
                ta.value = tsv;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                done();
            });
        } else {
            const ta = document.createElement('textarea');
            ta.value = tsv;
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
            done();
        }
    });

    $('#btnRpvrCsv').on('click', function () {
        const rows = obtenerActivos();
        if (!rows.length) return;
        tabla.download('csv', 'ReportePagosVentasReferencias.csv', { bom: true });
    });

    $('#btnRpvrExcel').on('click', async function () {
        const rows = obtenerActivos();
        if (!rows.length) return;
        if (typeof ExcelJS === 'undefined') {
            $('#btnDescargarExcelPagosRef').trigger('click');
            return;
        }
        try {
            const wb = new ExcelJS.Workbook();
            const ws = wb.addWorksheet('Pagos Ventas Referencias');
            ws.addRow(columns.map((c) => c.title));
            ws.getRow(1).font = { bold: true, color: { argb: 'FFFFFFFF' } };
            ws.getRow(1).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1D3A6D' } };
            rows.forEach((r) => {
                ws.addRow(columns.map((c) => {
                    const v = r[c.field];
                    if (c.cssClass === 'sic-num') return Number(v) || 0;
                    return v === null || v === undefined ? '' : v;
                }));
            });
            const buffer = await wb.xlsx.writeBuffer();
            const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'ReportePagosVentasReferencias.xlsx';
            a.click();
            URL.revokeObjectURL(url);
            sicToast('Excel generado correctamente.', 'success');
        } catch (e) {
            $('#btnDescargarExcelPagosRef').trigger('click');
        }
    });

    $('#btnRpvrPdf').on('click', function () {
        const rows = obtenerActivos();
        if (!rows.length) return;
        if (window.jspdf && window.jspdf.jsPDF) {
            tabla.download('pdf', 'ReportePagosVentasReferencias.pdf', {
                orientation: 'landscape',
                title: 'Reporte Pagos Ventas Referencias',
                autoTable: {
                    styles: { fontSize: 6.5, cellPadding: 2 },
                    headStyles: { fillColor: [29, 58, 109] },
                },
            });
        } else {
            sicToast('No se pudo cargar el generador de PDF.', 'error');
        }
    });

    $('#btnRpvrPrint').on('click', function () {
        const rows = obtenerActivos();
        if (!rows.length) return;
        tabla.print(false, true);
    });

    const aplicarFiltro = () => {
        if (!tabla) return;
        const q = ($('#filtroPagosRef').val() || '').trim().toLowerCase();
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

    $('#filtroPagosRef').on('input search', aplicarFiltro);

    $('#rpvrPageSize').on('change', function () {
        if (!tabla) return;
        tabla.setPageSize(Number($(this).val()) || 100);
        actualizarInfo();
    });

    $('#btnBuscarPagosRef').on('click', function () {
        const $form = $('#formFiltroPagosRef');
        if (!sicValidarForm($form)) return;

        sicAjaxPost('/ajax-buscar-pagos-ventas-referencias', {
            _token: $('#token').val(),
            idopcion: $('#idopcion').val(),
            fecha_inicio: $('#startDate').val(),
            fecha_fin: $('#endDate').val(),
        }, {
            mensaje: 'Consultando pagos, ventas y referencias...',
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

    $('#btnDescargarExcelPagosRef').on('click', function () {
        const $form = $('#formFiltroPagosRef');
        if (!sicValidarForm($form)) return;
        $form.trigger('submit');
        sicToast('Generando Excel, la descarga iniciará en unos segundos...', 'info');
    });
});
