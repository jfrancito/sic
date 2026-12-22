$(function () {
    const $root = $('#reporte_pagos_ventas_referencias');
    if (!$root.length) return;

    sicInitSelect2($root);

    const TITULO_REPORTE = 'SIC - Reporte Pagos Ventas Referencias';

    const fmtFecha = (v) => {
        if (v === null || v === undefined) return '';
        const s = String(v).trim();
        if (!s || s.toLowerCase() === 'null') return '';
        const m = s.match(/^(\d{4}-\d{2}-\d{2})/);
        return m ? m[1] : s;
    };

    const fmtNumero = (v) => {
        if (v === null || v === undefined || String(v).trim() === '') return '';
        const n = Number(v);
        if (Number.isNaN(n)) return '';
        return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };

    const escHtml = (s) => String(s)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const dateCol = (title, field, minWidth) => ({
        title: title,
        field: field,
        hozAlign: 'center',
        minWidth: minWidth,
        esFecha: true,
        formatter: (cell) => fmtFecha(cell.getValue()),
    });

    const numCol = (title, field) => ({
        title: title,
        field: field,
        hozAlign: 'right',
        cssClass: 'sic-num',
        minWidth: 145,
        formatter: (cell) => fmtNumero(cell.getValue()),
        bottomCalc: 'sum',
        bottomCalcParams: { precision: 2 },
        bottomCalcFormatter: 'money',
        bottomCalcFormatterParams: { decimal: '.', thousand: ',', precision: 2 },
    });

    const columns = [
        dateCol('Fecha Cobro', 'FEC_COBRO', 125),
        { title: 'Nro Operacion Cobro', field: 'NRO_OPERACION_COBRO', minWidth: 165 },
        { title: 'Cuenta Cobro', field: 'CUENTA_COBRO', minWidth: 185 },
        numCol('Importe Cobro', 'IMPORTE_COBRO'),
        { title: 'Tipo Documento Cobro', field: 'TIPO_DOCUMENTO_COBRO', minWidth: 170 },
        { title: 'Documento Cobro', field: 'DOCUMENTO_COBRO', minWidth: 155 },
        { title: 'Codigo Div', field: 'COD_DIV', minWidth: 145 },
        { title: 'Cliente Div', field: 'CLIENTE_DIV', minWidth: 220 },
        dateCol('Fecha Div', 'FECHA_DIV', 120),
        { title: 'Doc Div', field: 'DOC_DIV', minWidth: 145 },
        numCol('Total Div', 'TOTAL_DIV'),
        { title: 'Codigo Factura', field: 'COD_FACT', minWidth: 155 },
        { title: 'Cliente Factura', field: 'CLIENTE_FACT', minWidth: 220 },
        { title: 'Cliente Alterno Factura', field: 'CLIENTE_ALTERNOFACT', minWidth: 210 },
        { title: 'Tipo Factura', field: 'TIPO_FACT', minWidth: 135 },
        { title: 'Documento Factura', field: 'DOCUMENTO_FACT', minWidth: 160 },
        dateCol('Fecha Factura', 'FECHA_FACT', 130),
        numCol('Total Factura', 'TOTAL_FACT'),
        numCol('Importe Amortizado', 'IMPORTE_AMORTIZADO'),
        { title: 'Detalle Amortizacion', field: 'DETALLE_AMORTIZACION', minWidth: 220 },
        dateCol('Fecha Compensacion', 'FECHA_COMPENSACION', 155),
        { title: 'Compensacion', field: 'COMPENSACION', minWidth: 160 },
    ];

    const valorExport = (row, col) => {
        const raw = row[col.field];
        if (col.esFecha) return fmtFecha(raw);
        if (col.cssClass === 'sic-num') return fmtNumero(raw);
        return raw === null || raw === undefined ? '' : String(raw).trim();
    };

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
        initialSort: [
            { column: 'FEC_COBRO', dir: 'asc' },
        ],
        paginationSize: Number($('#rpvrPageSize').val()) || 100,
        paginationSizeSelector: false,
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

    const descargarBlob = (blob, nombreArchivo) => {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = nombreArchivo;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    };

    // 1. COPY (equivalente a DataTables buttons: 'copy')
    $('#btnRpvrCopy').on('click', function () {
        const rows = obtenerActivos();
        if (!rows.length) return;

        const headers = columns.map((c) => c.title).join('\t');
        const body = rows.map((r) => columns.map((c) => {
            return valorExport(r, c).replace(/[\t\r\n]+/g, ' ');
        }).join('\t')).join('\n');
        const tsv = TITULO_REPORTE + '\n' + headers + '\n' + body;

        const done = () => sicToast(`Copiado al portapapeles (${rows.length.toLocaleString('en-US')} filas).`, 'success');
        const fallbackCopy = () => {
            const ta = document.createElement('textarea');
            ta.value = tsv;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
            done();
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(tsv).then(done).catch(fallbackCopy);
        } else {
            fallbackCopy();
        }
    });

    // 2. CSV (equivalente a DataTables buttons: 'csv')
    $('#btnRpvrCsv').on('click', function () {
        const rows = obtenerActivos();
        if (!rows.length) return;

        const csvCell = (val) => `"${String(val).replace(/"/g, '""')}"`;

        const lineas = [columns.map((c) => csvCell(c.title)).join(',')];
        rows.forEach((r) => {
            lineas.push(columns.map((c) => csvCell(valorExport(r, c))).join(','));
        });

        const blob = new Blob(['\uFEFF' + lineas.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
        descargarBlob(blob, `${TITULO_REPORTE}.csv`);
        sicToast('Archivo CSV generado correctamente.', 'success');
    });

    // 3. EXCEL (equivalente a DataTables buttons: 'excel' - exporta registros activos/filtrados)
    $('#btnRpvrExcel').on('click', async function () {
        const rows = obtenerActivos();
        if (!rows.length) return;

        if (typeof ExcelJS === 'undefined') {
            $('#btnDescargarExcelPagosRef').trigger('click');
            return;
        }

        try {
            const wb = new ExcelJS.Workbook();
            const ws = wb.addWorksheet('Sheet1');

            // Equivalente a jQuery $.isNumeric usado por DataTables excelHtml5 en SIC actual
            const esNumericoDt = (v) => v !== '' && !Array.isArray(v) && (v - parseFloat(v) + 1) >= 0;

            // Fila 1: Encabezados (sin fila de título, igual que DataTables excelHtml5)
            ws.addRow(columns.map((c) => c.title));

            // Filas 2+: Datos activos (filtrados y ordenados) con el mismo tipado que excelHtml5:
            // valores numéricos sin coma (ej. Nro Operacion Cobro, Doc Div, importes < 1000) -> número (derecha)
            // textos e importes >= 1000 con coma (ej. "3,610.00") -> texto (izquierda)
            rows.forEach((r) => {
                const valores = columns.map((c) => {
                    const texto = valorExport(r, c);
                    return esNumericoDt(texto) ? Number(texto) : texto;
                });
                ws.addRow(valores);
            });

            const buffer = await wb.xlsx.writeBuffer();
            const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
            descargarBlob(blob, `${TITULO_REPORTE}.xlsx`);
            sicToast('Archivo Excel generado correctamente.', 'success');
        } catch (e) {
            console.error('Error al generar Excel desde tabla:', e);
            sicToast('Error al generar el archivo Excel.', 'error');
        }
    });

    // 4. PDF (equivalente a DataTables buttons: 'pdf')
    $('#btnRpvrPdf').on('click', function () {
        const rows = obtenerActivos();
        if (!rows.length) return;

        if (!(window.jspdf && window.jspdf.jsPDF)) {
            sicToast('No se pudo cargar el generador de PDF.', 'error');
            return;
        }

        try {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF({
                orientation: 'landscape',
                unit: 'pt',
                format: 'a3',
            });

            doc.setFontSize(12);
            doc.setTextColor(29, 58, 109);
            doc.text(TITULO_REPORTE, 20, 26);

            const columnStyles = {};
            columns.forEach((c, idx) => {
                if (c.cssClass === 'sic-num') {
                    columnStyles[idx] = { halign: 'right' };
                } else if (c.esFecha) {
                    columnStyles[idx] = { halign: 'center' };
                }
            });

            const head = [columns.map((c) => c.title)];
            const body = rows.map((r) => columns.map((c) => valorExport(r, c)));

            doc.autoTable({
                head: head,
                body: body,
                startY: 36,
                margin: { left: 16, right: 16, top: 36, bottom: 24 },
                styles: {
                    fontSize: 6.5,
                    cellPadding: 2,
                    overflow: 'linebreak',
                },
                headStyles: {
                    fillColor: [29, 58, 109],
                    textColor: [255, 255, 255],
                    fontStyle: 'bold',
                    halign: 'center',
                },
                alternateRowStyles: {
                    fillColor: [245, 247, 250],
                },
                columnStyles: columnStyles,
                didDrawPage: function () {
                    const pageCount = doc.internal.getNumberOfPages();
                    const pageCurrent = doc.internal.getCurrentPageInfo().pageNumber;
                    doc.setFontSize(7.5);
                    doc.setTextColor(100);
                    doc.text(
                        `Página ${pageCurrent} de ${pageCount}`,
                        doc.internal.pageSize.getWidth() - 70,
                        doc.internal.pageSize.getHeight() - 10
                    );
                },
            });

            doc.save(`${TITULO_REPORTE}.pdf`);
            sicToast('Archivo PDF generado correctamente.', 'success');
        } catch (e) {
            console.error('Error al generar PDF:', e);
            sicToast('Error al generar el archivo PDF.', 'error');
        }
    });

    // 5. PRINT (equivalente a DataTables buttons: 'print')
    $('#btnRpvrPrint').on('click', function () {
        const rows = obtenerActivos();
        if (!rows.length) return;

        const win = window.open('', '_blank', 'width=1200,height=800');
        if (!win) {
            sicToast('El navegador bloqueó la ventana de impresión. Permite ventanas emergentes para imprimir.', 'warning');
            return;
        }

        const theadHtml = '<tr>' + columns.map((c) => `<th>${escHtml(c.title)}</th>`).join('') + '</tr>';
        const tbodyHtml = rows.map((r) => {
            const tds = columns.map((c) => {
                const cls = c.cssClass === 'sic-num' ? ' class="num"' : (c.esFecha ? ' class="center"' : '');
                return `<td${cls}>${escHtml(valorExport(r, c))}</td>`;
            }).join('');
            return `<tr>${tds}</tr>`;
        }).join('');

        win.document.open();
        win.document.write(`<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>${escHtml(TITULO_REPORTE)}</title>
<style>
  @page { size: landscape; margin: 8mm; }
  body { font-family: Calibri, Arial, sans-serif; font-size: 9px; color: #222; margin: 0; }
  h2 { font-size: 14px; color: #1d3a6d; margin: 0 0 8px 0; }
  table { width: 100%; border-collapse: collapse; table-layout: auto; }
  th { background: #1d3a6d; color: #fff; font-weight: bold; text-align: center; padding: 4px 5px; border: 1px solid #1d3a6d; }
  td { padding: 3px 5px; border: 1px solid #d5dce6; vertical-align: top; }
  tbody tr:nth-child(even) { background: #f5f7fa; }
  td.num { text-align: right; white-space: nowrap; }
  td.center { text-align: center; white-space: nowrap; }
</style>
</head>
<body>
  <h2>${escHtml(TITULO_REPORTE)}</h2>
  <table>
    <thead>${theadHtml}</thead>
    <tbody>${tbodyHtml}</tbody>
  </table>
</body>
</html>`);
        win.document.close();
        win.focus();
        setTimeout(() => {
            win.print();
        }, 250);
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
                tabla.setSort('FEC_COBRO', 'asc');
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
