/**
 * Estado de Resultados por Función
 */
$(function () {
    'use strict';

    var $root = $('#resultadoFuncionPage');
    if (!$root.length) { return; }

    var idopcion = $root.data('idopcion') || $('#idopcion').val() || '';
    sicInitSelect2($root);

    function fmtNum4(cell) {
        var v = cell.getValue();
        if (v === null || v === undefined || v === '') { return ''; }
        var n = parseFloat(v);
        if (isNaN(n)) { return v; }
        return n.toLocaleString('en-US', { minimumFractionDigits: 4, maximumFractionDigits: 4 });
    }

    function fmtNum2(cell) {
        var v = cell.getValue();
        if (v === null || v === undefined || v === '') { return ''; }
        var n = parseFloat(v);
        if (isNaN(n)) { return v; }
        return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    var tabla = sicCrearTabla('#tablaResultadoFuncion', {
        data: [],
        layout: 'fitDataStretch',
        pagination: false,
        columns: [
            { title: 'ESTADO DE RESULTADOS POR FUNCIÓN', field: 'TITULO', minWidth: 320, frozen: true },
            { title: 'ACUMULADO IMPORTE', field: 'ACUMULADO_IMPORTE', width: 160, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
            { title: 'ACUMULADO PORCENTAJE', field: 'ACUMULADO_PORCENTAJE', width: 170, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 }
        ],
        rowFormatter: function (row) {
            var d = row.getData();
            if (!d) { return; }
            if (d.IND_CAB === 'G' || d.IND_CAB === 'H') {
                row.getElement().classList.add('sic-eeff-azul-m');
            }
        }
    });

    function reconstruirColumnas(periodos) {
        var cols = [
            { title: 'ESTADO DE RESULTADOS POR FUNCIÓN', field: 'TITULO', minWidth: 320, frozen: true }
        ];
        (periodos || []).forEach(function (p) {
            cols.push({
                title: p.label,
                field: p.cod,
                width: 150,
                hozAlign: 'right',
                headerHozAlign: 'right',
                cssClass: 'sic-num',
                formatter: fmtNum4
            });
        });
        cols.push({ title: 'ACUMULADO IMPORTE', field: 'ACUMULADO_IMPORTE', width: 165, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 });
        cols.push({ title: 'ACUMULADO PORCENTAJE', field: 'ACUMULADO_PORCENTAJE', width: 175, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 });
        tabla.setColumns(cols);
    }

    $('#rf_anio').on('change', function () {
        var anio = $(this).val() || '';
        sicAjaxPost(window.baseUrl + '/ajax-combo-periodo-reporte-contable', { anio: anio }, {
            mensaje: 'Cargando periodos…',
            onSuccess: function (res) {
                var opts = res.data || {};
                ['#rf_periodo_inicio', '#rf_periodo_fin'].forEach(function (sel) {
                    var $s = $(sel);
                    $s.empty();
                    Object.keys(opts).forEach(function (k) {
                        $s.append($('<option>', { value: k, text: opts[k] }));
                    });
                    $s.val('').trigger('change');
                });
            }
        });
    });

    function validarFiltros() {
        var anio = $('#rf_anio').val() || '';
        var pIni = $('#rf_periodo_inicio').val() || '';
        var pFin = $('#rf_periodo_fin').val() || '';
        if (!anio || !pIni || !pFin) {
            sicToast('Seleccione Año, Periodo Inicio y Periodo Fin.', 'warning');
            return null;
        }
        return { anio: anio, periodo_inicio_id: pIni, periodo_fin_id: pFin, idopcion: idopcion };
    }

    $('#btnBuscarRF').on('click', function () {
        var params = validarFiltros();
        if (!params) { return; }
        sicAjaxPost(window.baseUrl + '/ajax-buscar-resultado-funcion', params, {
            mensaje: 'Consultando Estado de Resultados por Función…',
            btn: $(this),
            onSuccess: function (res) {
                reconstruirColumnas(res.periodos || []);
                tabla.setData(res.data || []);
                sicToast('Reporte cargado (' + (res.data || []).length + ' filas).', 'success');
            }
        });
    });

    $('#btnGenerarRF').on('click', function () {
        var params = validarFiltros();
        if (!params) { return; }
        var $btn = $(this);
        sicConfirmar({
            title: '¿Generar Estado de Resultados?',
            text: 'Se ejecutará el cálculo del Estado de Resultados en base de datos para los periodos seleccionados.',
            confirmText: 'Sí, generar'
        }, function () {
            sicAjaxPost(window.baseUrl + '/ajax-generar-estado-resultados', params, {
                mensaje: 'Generando Estado de Resultados…',
                btn: $btn,
                onSuccess: function (res) {
                    sicToast(res.message || 'Generado correctamente.', 'success');
                    $('#btnBuscarRF').trigger('click');
                }
            });
        });
    });

    function toTitleCase(str) {
        return String(str || '').toLowerCase().replace(/(^|\s|[-/(])([a-záéíóúñ])/g, function (m, p1, p2) {
            return p1 + p2.toUpperCase();
        });
    }

    $('#btnExcelRF').on('click', function () {
        var params = validarFiltros();
        if (!params) { return; }
        sicAjaxPost(window.baseUrl + '/ajax-exportar-resultado-funcion-excel', params, {
            mensaje: 'Generando Excel de Estado de Resultados por Función…',
            btn: $(this),
            onSuccess: function (res) {
                if (typeof ExcelJS === 'undefined') {
                    sicToast('ExcelJS no está disponible.', 'error');
                    return;
                }
                var wb = new ExcelJS.Workbook();
                var periodos = res.periodos || [];
                var pCount = periodos.length;
                var bThin = { top: { style: 'thin' }, left: { style: 'thin' }, bottom: { style: 'thin' }, right: { style: 'thin' } };
                var fillGray = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFD9D9D9' } };

                var pintarHeader4 = function (ws, totCols) {
                    ws.views = [{ showGridLines: true }];
                    [res.empresa || '', 'Estado de Resultados por Función', res.subtitulo || '', '(Expresado en Soles)'].forEach(function (txt, idx) {
                        var r = idx + 1;
                        ws.mergeCells(r, 1, r, totCols);
                        var c = ws.getCell(r, 1);
                        c.value = txt;
                        c.font = { name: 'Cambria', size: 10, bold: true, italic: true };
                        c.alignment = { horizontal: 'center' };
                    });
                };

                // ── Hoja 1: EGyP (exactamente igual a imagen 1 de meta) ──
                var ws1 = wb.addWorksheet('EGyP');
                var cols1 = pCount + 3;
                pintarHeader4(ws1, cols1);

                ws1.mergeCells(6, 1, 7, 1);
                periodos.forEach(function (p, i) {
                    var col = i + 2;
                    ws1.mergeCells(6, col, 7, col);
                    var c = ws1.getCell(6, col);
                    c.value = p.short || p.label;
                    c.font = { name: 'Cambria', size: 10, bold: true };
                    c.alignment = { horizontal: 'center', vertical: 'bottom' };
                    c.fill = fillGray;
                    c.border = bThin;
                    ws1.getCell(7, col).border = bThin;
                });

                ws1.mergeCells(6, pCount + 2, 6, pCount + 3);
                var cAcumTop = ws1.getCell(6, pCount + 2);
                cAcumTop.value = res.acumulado_label || 'Acumulado';
                cAcumTop.font = { name: 'Cambria', size: 10, bold: true };
                cAcumTop.alignment = { horizontal: 'center', vertical: 'middle' };
                cAcumTop.fill = fillGray;
                cAcumTop.border = bThin;
                ws1.getCell(6, pCount + 3).border = bThin;

                var cImp = ws1.getCell(7, pCount + 2);
                cImp.value = 'Importe';
                cImp.font = { name: 'Cambria', size: 10, bold: true };
                cImp.alignment = { horizontal: 'center' };
                cImp.fill = fillGray;
                cImp.border = bThin;

                var cPorc = ws1.getCell(7, pCount + 3);
                cPorc.value = '%';
                cPorc.font = { name: 'Cambria', size: 10, bold: true };
                cPorc.alignment = { horizontal: 'center' };
                cPorc.fill = fillGray;
                cPorc.border = bThin;

                var ventasTot = 0;
                var rNum1 = 8;
                (res.egyp || []).forEach(function (item) {
                    var ind = item.IND_CAB || '';
                    if (['B', 'G', 'H'].indexOf(ind) === -1) { return; }
                    var isBold = ind !== 'B';
                    var titRaw = String(item.TITULO || '').trim();
                    var titShow = isBold ? titRaw.toUpperCase() : toTitleCase(titRaw);
                    var rObj = ws1.getRow(rNum1++);

                    var cT = rObj.getCell(1);
                    cT.value = titShow;
                    cT.font = { name: 'Cambria', size: 10, bold: isBold };
                    cT.border = bThin;

                    var acum = 0;
                    periodos.forEach(function (p, i) {
                        var v = parseFloat(item[p.cod] || 0);
                        var c = rObj.getCell(i + 2);
                        c.value = v;
                        c.numFmt = '#,##0.00';
                        c.font = { name: 'Cambria', size: 10, bold: isBold };
                        c.alignment = { horizontal: 'right' };
                        c.border = bThin;
                        if (titRaw === 'VENTAS') { ventasTot += v; } else { acum += v; }
                    });
                    if (titRaw === 'VENTAS') { acum = ventasTot; }

                    var cA = rObj.getCell(pCount + 2);
                    cA.value = acum;
                    cA.numFmt = '#,##0.00';
                    cA.font = { name: 'Cambria', size: 10, bold: isBold };
                    cA.alignment = { horizontal: 'right' };
                    cA.border = bThin;

                    var pct = (titRaw === 'VENTAS') ? 1 : (ventasTot !== 0 ? (acum / ventasTot) : 0);
                    var cP = rObj.getCell(pCount + 3);
                    cP.value = pct;
                    cP.numFmt = '0.00';
                    cP.font = { name: 'Cambria', size: 10, bold: isBold };
                    cP.alignment = { horizontal: 'right' };
                    cP.border = bThin;
                });

                ws1.getColumn(1).width = 46;
                for (var col1 = 2; col1 <= pCount + 2; col1++) { ws1.getColumn(col1).width = 18; }
                ws1.getColumn(pCount + 3).width = 10;

                // ── Hoja 2: Anexo EGyP (exactamente igual a imagen 2 de meta) ──
                var ws2 = wb.addWorksheet('Anexo EGyP');
                var cols2 = pCount + 2;
                pintarHeader4(ws2, cols2);

                var anexoRows = res.anexo || [];
                var rNum2 = 5;
                anexoRows.forEach(function (item, idx) {
                    var ind = item.IND_CAB || '';
                    if (ind === 'B') {
                        rNum2++; // fila en blanco antes
                        var rTitle = ws2.getRow(rNum2++);
                        var cSec = rTitle.getCell(1);
                        cSec.value = String(item.TITULO || '').toUpperCase();
                        cSec.font = { name: 'Cambria', size: 10, bold: true };
                        rNum2++; // fila en blanco después
                    } else if (ind === 'C') {
                        if (idx > 0 && (anexoRows[idx - 1].IND_CAB || '') === 'B') {
                            var rHdr = ws2.getRow(rNum2++);
                            var cDet = rHdr.getCell(1);
                            cDet.value = 'Detalle';
                            cDet.font = { name: 'Cambria', size: 10, bold: true };
                            cDet.alignment = { horizontal: 'center' };
                            cDet.border = bThin;
                            periodos.forEach(function (p, i) {
                                var c = rHdr.getCell(i + 2);
                                c.value = p.label;
                                c.font = { name: 'Cambria', size: 10, bold: true };
                                c.alignment = { horizontal: 'center' };
                                c.border = bThin;
                            });
                            var cAcH = rHdr.getCell(pCount + 2);
                            cAcH.value = 'Acumulado';
                            cAcH.font = { name: 'Cambria', size: 10, bold: true };
                            cAcH.alignment = { horizontal: 'center' };
                            cAcH.border = bThin;
                        }
                        var rDet = ws2.getRow(rNum2++);
                        var cT2 = rDet.getCell(1);
                        cT2.value = toTitleCase(item.TITULO || '');
                        cT2.font = { name: 'Cambria', size: 10, bold: false };
                        cT2.alignment = { horizontal: 'left' };
                        cT2.border = bThin;

                        var acum2 = 0;
                        periodos.forEach(function (p, i) {
                            var v = parseFloat(item[p.cod] || 0);
                            acum2 += v;
                            var c = rDet.getCell(i + 2);
                            c.value = v;
                            c.numFmt = '#,##0.00';
                            c.font = { name: 'Cambria', size: 10, bold: false };
                            c.alignment = { horizontal: 'right' };
                            c.border = bThin;
                        });
                        var cA2 = rDet.getCell(pCount + 2);
                        cA2.value = acum2;
                        cA2.numFmt = '#,##0.00';
                        cA2.font = { name: 'Cambria', size: 10, bold: true };
                        cA2.alignment = { horizontal: 'right' };
                        cA2.border = bThin;
                    } else if (ind === 'G' || ind === 'H') {
                        var rTot = ws2.getRow(rNum2++);
                        var cTt = rTot.getCell(1);
                        cTt.value = toTitleCase(item.TITULO || '');
                        cTt.font = { name: 'Cambria', size: 10, bold: true };
                        cTt.alignment = { horizontal: 'center' };
                        cTt.border = bThin;

                        var acumT = 0;
                        periodos.forEach(function (p, i) {
                            var v = parseFloat(item[p.cod] || 0);
                            acumT += v;
                            var c = rTot.getCell(i + 2);
                            c.value = v;
                            c.numFmt = '#,##0.00';
                            c.font = { name: 'Cambria', size: 10, bold: true };
                            c.alignment = { horizontal: 'right' };
                            c.border = bThin;
                        });
                        var cAt = rTot.getCell(pCount + 2);
                        cAt.value = acumT;
                        cAt.numFmt = '#,##0.00';
                        cAt.font = { name: 'Cambria', size: 10, bold: true };
                        cAt.alignment = { horizontal: 'right' };
                        cAt.border = bThin;
                    }
                });

                ws2.getColumn(1).width = 58;
                for (var col2 = 2; col2 <= cols2; col2++) { ws2.getColumn(col2).width = 18; }

                wb.xlsx.writeBuffer().then(function (buffer) {
                    var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                    var url = URL.createObjectURL(blob);
                    var a = document.createElement('a');
                    a.href = url;
                    a.download = (res.filename || 'ESTADO_RESULTADOS_FUNCION') + '.xlsx';
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                });
            }
        });
    });
});
