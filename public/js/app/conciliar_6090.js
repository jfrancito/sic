/* =========================================================================
   Opción: Gestión de Conciliación 60-90 (gestion-de-conciliar-6090)
   Usa helpers globales SIC (general.js):
   sicCrearTabla, sicToast, sicErrorAjax
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#conciliar6090');
    if (!$root.length) { return; }

    function ruta(path) { return (window.baseUrl || '').replace(/\/$/, '') + path; }
    function fmtNum(v) {
        var n = Number(v || 0);
        return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    var tablaEl = document.getElementById('tablaConciliar6090');
    var datos   = [];
    try { datos = JSON.parse(tablaEl.getAttribute('data-datos') || '[]'); } catch (e) {}

    // Calcular totales generales (solo filas padre nivel 1)
    function sumaTopLevel(values, data) {
        var total = 0;
        (data || []).forEach(function (row, idx) {
            if (Number(row.nivel) === 1) {
                total += Number(values[idx] || 0);
            }
        });
        return total;
    }

    var tabla = sicCrearTabla(tablaEl, {
        data: datos,
        layout: 'fitColumns',
        pagination: false,
        dataTree: true,
        dataTreeStartExpanded: true,
        dataTreeChildIndent: 22,
        placeholder: 'No hay registros de conciliación 60-90.',
        rowFormatter: function (row) {
            var d  = row.getData();
            var el = row.getElement();
            el.classList.remove('sic-nivel-1', 'sic-nivel-2');
            if (Number(d.nivel) === 1) { el.classList.add('sic-nivel-1'); }
            else { el.classList.add('sic-nivel-2'); }
        },
        onDblClick: function (data) {
            descargarDetalle6090(data.cta6, data.cta9);
        },
        columns: [
            {
                title: 'Etiquetas de fila',
                field: 'etiqueta',
                minWidth: 260,
                headerFilter: 'input',
                bottomCalc: function () { return 'Total General'; }
            },
            {
                title: 'Suma de TOTAL_CTA6',
                field: 'total_cta6',
                minWidth: 160,
                hozAlign: 'right',
                cssClass: 'sic-num',
                formatter: function (cell) { return fmtNum(cell.getValue()); },
                bottomCalc: sumaTopLevel,
                bottomCalcFormatter: function (cell) { return fmtNum(cell.getValue()); }
            },
            {
                title: 'Suma de TOTAL_CTA9',
                field: 'total_cta9',
                minWidth: 160,
                hozAlign: 'right',
                cssClass: 'sic-num',
                formatter: function (cell) { return fmtNum(cell.getValue()); },
                bottomCalc: sumaTopLevel,
                bottomCalcFormatter: function (cell) { return fmtNum(cell.getValue()); }
            },
            {
                title: 'Diferencia',
                field: 'diferencia',
                minWidth: 160,
                hozAlign: 'right',
                cssClass: 'sic-num',
                formatter: function (cell) {
                    var v = Number(cell.getValue() || 0);
                    var cls = Math.abs(v) > 0.001 ? 'sic-dif-error' : 'sic-dif-ok';
                    return '<span class="' + cls + '">' + fmtNum(v) + '</span>';
                },
                bottomCalc: sumaTopLevel,
                bottomCalcFormatter: function (cell) {
                    var v = Number(cell.getValue() || 0);
                    var cls = Math.abs(v) > 0.001 ? 'sic-dif-error' : 'sic-dif-ok';
                    return '<span class="' + cls + '">' + fmtNum(v) + '</span>';
                }
            }
        ]
    });

    // ── Exportar tabla principal 60-90 (árbol expandido + Total General) a .xlsx real ──
    $('#btnDescargarExcel6090').on('click', function () {
        if (typeof ExcelJS === 'undefined') {
            sicToast('No se pudo cargar el generador ExcelJS.', 'error');
            return;
        }
        abrircargando('Generando archivo Excel (.xlsx)…');

        setTimeout(function () {
            try {
                var wb = new ExcelJS.Workbook();
                wb.creator = 'SIC - Sistema Integral Contable';
                var ws = wb.addWorksheet('Conciliacion_6090', { views: [{ state: 'frozen', ySplit: 1 }] });

                var hdr = ws.addRow(['Etiquetas de fila', 'Suma de TOTAL_CTA6', 'Suma de TOTAL_CTA9', 'Diferencia']);
                hdr.height = 26;
                hdr.eachCell(function (cell) {
                    cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1D3A6D' } };
                    cell.alignment = { vertical: 'middle', horizontal: 'center' };
                    cell.border = { bottom: { style: 'medium', color: { argb: 'FFF59E0B' } } };
                });

                var gran6 = 0, gran9 = 0;

                datos.forEach(function (padre) {
                    gran6 += Number(padre.total_cta6 || 0);
                    gran9 += Number(padre.total_cta9 || 0);

                    var rp = ws.addRow([padre.etiqueta, Number(padre.total_cta6 || 0), Number(padre.total_cta9 || 0), Number(padre.diferencia || 0)]);
                    rp.eachCell(function (cell, colIdx) {
                        cell.font = { name: 'Calibri', size: 10.5, bold: true };
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF3F6FB' } };
                        if (colIdx >= 2) { cell.numFmt = '#,##0.00'; cell.alignment = { horizontal: 'right' }; }
                    });

                    (padre._children || []).forEach(function (hijo) {
                        var rh = ws.addRow(['    ' + hijo.etiqueta, Number(hijo.total_cta6 || 0), Number(hijo.total_cta9 || 0), Number(hijo.diferencia || 0)]);
                        rh.eachCell(function (cell, colIdx) {
                            cell.font = { name: 'Calibri', size: 10 };
                            if (colIdx >= 2) { cell.numFmt = '#,##0.00'; cell.alignment = { horizontal: 'right' }; }
                        });
                    });
                });

                var rt = ws.addRow(['Total General', gran6, gran9, gran6 - gran9]);
                rt.eachCell(function (cell, colIdx) {
                    cell.font = { name: 'Calibri', size: 11, bold: true };
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFE2E8F0' } };
                    if (colIdx >= 2) { cell.numFmt = '#,##0.00'; cell.alignment = { horizontal: 'right' }; }
                });

                ws.columns = [{ width: 32 }, { width: 22 }, { width: 22 }, { width: 20 }];

                wb.xlsx.writeBuffer().then(function (buf) {
                    descargarBufferXlsx(buf, 'Conciliacion_6090.xlsx');
                    cerrarcargando();
                });
            } catch (err) {
                cerrarcargando();
                sicToast('Error al generar Excel.', 'error');
            }
        }, 50);
    });

    // ── Doble clic: obtener detalle vía AJAX y exportar .xlsx real ──────
    function descargarDetalle6090(cta6, cta9) {
        if (!cta6) { return; }
        var url = ruta('/descargar-excel-detalle-6090/' + encodeURIComponent(cta6) + (cta9 ? '/' + encodeURIComponent(cta9) : '')) + '?formato=json';

        abrircargando('Consultando detalle 60-90…');
        $.getJSON(url)
            .done(function (r) {
                if (!r || !r.success) {
                    cerrarcargando();
                    sicToast((r && r.message) || 'No se pudo obtener el detalle.', 'error');
                    return;
                }
                var rows = r.data || [];
                if (!rows.length) {
                    cerrarcargando();
                    sicToast('No hay registros de detalle para esta cuenta.', 'info');
                    return;
                }
                exportarJsonAXlsx(rows, (r.titulo || 'Detalle_6090') + '.xlsx', 'Detalle');
            })
            .fail(function (xhr) {
                cerrarcargando();
                sicErrorAjax(xhr);
            });
    }

    function exportarJsonAXlsx(rows, filename, sheetName) {
        if (typeof ExcelJS === 'undefined') {
            cerrarcargando();
            sicToast('No se pudo cargar ExcelJS.', 'error');
            return;
        }
        try {
            var wb = new ExcelJS.Workbook();
            wb.creator = 'SIC - Sistema Integral Contable';
            var ws = wb.addWorksheet((sheetName || 'Detalle').substring(0, 31), { views: [{ state: 'frozen', ySplit: 1 }] });

            var keys = Object.keys(rows[0]);
            var hdr  = ws.addRow(keys);
            hdr.height = 26;
            hdr.eachCell(function (cell) {
                cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1D3A6D' } };
                cell.alignment = { vertical: 'middle', horizontal: 'center' };
                cell.border = { bottom: { style: 'medium', color: { argb: 'FFF59E0B' } } };
            });

            var widths = keys.map(function (k) { return Math.max(k.length + 4, 14); });

            rows.forEach(function (item) {
                var vals = keys.map(function (k, idx) {
                    var v = item[k];
                    if (v === null || v === undefined) { return ''; }
                    var s = String(v).trim();
                    if (s.length + 3 > widths[idx]) { widths[idx] = Math.min(s.length + 3, 45); }
                    return v;
                });
                ws.addRow(vals);
            });

            ws.columns = widths.map(function (w) { return { width: w }; });

            wb.xlsx.writeBuffer().then(function (buf) {
                descargarBufferXlsx(buf, filename);
                cerrarcargando();
            });
        } catch (err) {
            cerrarcargando();
            sicToast('Error al exportar el detalle.', 'error');
        }
    }

    function descargarBufferXlsx(buffer, filename) {
        var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
        var url  = window.URL.createObjectURL(blob);
        var a    = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
    }
});
