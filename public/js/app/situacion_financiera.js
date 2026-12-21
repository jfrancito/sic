/**
 * Estado de Situación Financiera
 */
$(function () {
    'use strict';

    var $root = $('#situacionFinancieraPage');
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

    var tabla = sicCrearTabla('#tablaSituacionFinanciera', {
        data: [],
        layout: 'fitDataStretch',
        pagination: false,
        columns: [
            { title: 'ESTADO DE SITUACIÓN FINANCIERA', field: 'TITULO', minWidth: 320, frozen: true },
            { title: 'TOTAL', field: 'TOTAL', width: 150, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum4 }
        ],
        rowFormatter: function (row) {
            var d = row.getData();
            if (!d) { return; }
            var ind = d.IND_CAB || '';
            var el = row.getElement();
            el.classList.remove('sic-eeff-azul-m', 'sic-eeff-azul-l', 'sic-eeff-azul-ml');
            if (ind === 'B' || ind === 'G' || ind === 'H') {
                el.classList.add('sic-eeff-azul-m');
            } else if (ind === 'C' || ind === 'F') {
                el.classList.add('sic-eeff-azul-l');
            } else if (ind === 'D' && ($('#sf_reporte').val() || 'DETALLADO') === 'DETALLADO') {
                el.classList.add('sic-eeff-azul-ml');
            }
        }
    });

    function reconstruirColumnas(periodos) {
        var cols = [
            { title: 'ESTADO DE SITUACIÓN FINANCIERA', field: 'TITULO', minWidth: 320, frozen: true }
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
        cols.push({
            title: 'TOTAL',
            field: 'TOTAL',
            width: 155,
            hozAlign: 'right',
            headerHozAlign: 'right',
            cssClass: 'sic-num',
            formatter: fmtNum4
        });
        tabla.setColumns(cols);
    }

    $('#sf_anio').on('change', function () {
        var anio = $(this).val() || '';
        sicAjaxPost(window.baseUrl + '/ajax-combo-periodo-reporte-contable', { anio: anio }, {
            mensaje: 'Cargando periodos…',
            onSuccess: function (res) {
                var opts = res.data || {};
                ['#sf_periodo_inicio', '#sf_periodo_fin'].forEach(function (sel) {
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
        var anio = $('#sf_anio').val() || '';
        var pIni = $('#sf_periodo_inicio').val() || '';
        var pFin = $('#sf_periodo_fin').val() || '';
        var rep  = $('#sf_reporte').val() || 'DETALLADO';
        if (!anio || !pIni || !pFin) {
            sicToast('Seleccione Año, Periodo Inicio y Periodo Fin.', 'warning');
            return null;
        }
        return {
            anio: anio,
            periodo_inicio_id: pIni,
            periodo_fin_id: pFin,
            reporte: rep,
            idopcion: idopcion
        };
    }

    $('#btnBuscarSF').on('click', function () {
        var params = validarFiltros();
        if (!params) { return; }
        sicAjaxPost(window.baseUrl + '/ajax-buscar-situacion-financiera', params, {
            mensaje: 'Consultando Estado de Situación Financiera…',
            btn: $(this),
            onSuccess: function (res) {
                reconstruirColumnas(res.periodos || []);
                tabla.setData(res.data || []);
                sicToast('Reporte cargado (' + (res.data || []).length + ' filas).', 'success');
            }
        });
    });

    $('#btnGenerarSF').on('click', function () {
        var params = validarFiltros();
        if (!params) { return; }
        var $btn = $(this);
        sicConfirmar({
            title: '¿Generar Situación Financiera?',
            text: 'Se ejecutará el cálculo en base de datos para los periodos seleccionados.',
            confirmText: 'Sí, generar'
        }, function () {
            sicAjaxPost(window.baseUrl + '/ajax-generar-situacion-financiera', params, {
                mensaje: 'Generando Estado de Situación Financiera…',
                btn: $btn,
                onSuccess: function (res) {
                    sicToast(res.message || 'Generado correctamente.', 'success');
                    $('#btnBuscarSF').trigger('click');
                }
            });
        });
    });

    function toTitleCase(str) {
        return String(str || '').toLowerCase().replace(/(^|\s|[-/(])([a-záéíóúñ])/g, function (m, p1, p2) {
            return p1 + p2.toUpperCase();
        });
    }

    function aplicarHeaderMeta(ws, empresa, tituloReporte, subtitulo, totalCols, fontSize) {
        ws.views = [{ showGridLines: true }];
        var headers = [empresa, tituloReporte, subtitulo, '(Expresado en Soles)'];
        headers.forEach(function (txt, idx) {
            var r = idx + 1;
            ws.mergeCells(r, 1, r, totalCols);
            var cell = ws.getCell(r, 1);
            cell.value = txt;
            cell.font = { name: 'Cambria', size: fontSize, bold: true, italic: true };
            cell.alignment = { horizontal: 'center' };
        });
    }

    $('#btnExcelSF').on('click', function () {
        var params = validarFiltros();
        if (!params) { return; }
        sicAjaxPost(window.baseUrl + '/ajax-exportar-situacion-financiera-excel', params, {
            mensaje: 'Generando Excel de Situación Financiera…',
            btn: $(this),
            onSuccess: function (res) {
                if (typeof ExcelJS === 'undefined') {
                    sicToast('ExcelJS no está disponible.', 'error');
                    return;
                }
                var wb = new ExcelJS.Workbook();
                var periodos = res.periodos || [];
                var pCount = periodos.length;
                var activos = res.activos || [];
                var pasivos = res.pasivos || [];
                var anexoSf = res.anexo_sf || [];

                // ── Hoja 1: SF (lado a lado: Activo | separador | Pasivo y Patrimonio) ──
                var wsSf = wb.addWorksheet('SF');
                var sfTotalCols = (pCount * 2) + 3;
                aplicarHeaderMeta(wsSf, res.empresa || '', 'Estado de Situación Financiera', res.subtitulo || '', sfTotalCols, 10);

                var colPasivoStart = pCount + 3;
                var maxRows = Math.max(activos.length, pasivos.length);

                // Fila 6: Cabecera Activo y Pasivo
                var row6 = wsSf.getRow(6);
                row6.getCell(1).value = activos[0] ? toTitleCase(activos[0].TITULO) : 'Activo';
                row6.getCell(1).font = { name: 'Cambria', size: 10, bold: true };
                row6.getCell(1).border = { bottom: { style: 'thin' } };
                periodos.forEach(function (p, i) {
                    var c = row6.getCell(i + 2);
                    c.value = p.short;
                    c.font = { name: 'Cambria', size: 10, bold: true };
                    c.alignment = { horizontal: 'right' };
                    c.border = { bottom: { style: 'thin' } };
                });

                row6.getCell(colPasivoStart).value = pasivos[0] ? toTitleCase(pasivos[0].TITULO) : 'Pasivo Y Patrimonio';
                row6.getCell(colPasivoStart).font = { name: 'Cambria', size: 10, bold: true };
                row6.getCell(colPasivoStart).border = { bottom: { style: 'thin' } };
                periodos.forEach(function (p, i) {
                    var c = row6.getCell(colPasivoStart + 1 + i);
                    c.value = p.short;
                    c.font = { name: 'Cambria', size: 10, bold: true };
                    c.alignment = { horizontal: 'right' };
                    c.border = { bottom: { style: 'thin' } };
                });

                var pintarBloqueSF = function (rowObj, item, startCol) {
                    if (!item || parseFloat(item.INDICADOR || 0) <= 0) { return; }
                    var ind = item.IND_CAB || '';
                    var isBold = ['B', 'C', 'F', 'G', 'H'].indexOf(ind) !== -1;
                    var border = null;
                    if (ind === 'C' || ind === 'G' || ind === 'H') {
                        border = { top: { style: 'thin' }, bottom: { style: 'double' } };
                    } else if (ind === 'F') {
                        border = { top: { style: 'double' } };
                    } else if (ind === 'B') {
                        border = { bottom: { style: 'thin' } };
                    }

                    var cTitle = rowObj.getCell(startCol);
                    cTitle.value = toTitleCase(item.TITULO);
                    cTitle.font = { name: 'Cambria', size: 10, bold: isBold };
                    if (border) { cTitle.border = border; }

                    var tieneNum = ['D', 'F', 'G', 'H'].indexOf(ind) !== -1;
                    periodos.forEach(function (p, i) {
                        var c = rowObj.getCell(startCol + 1 + i);
                        if (tieneNum && item[p.cod] !== undefined && item[p.cod] !== null) {
                            c.value = parseFloat(item[p.cod]);
                            c.numFmt = '#,##0.00';
                        }
                        c.font = { name: 'Cambria', size: 10, bold: isBold };
                        c.alignment = { horizontal: 'right' };
                        if (border) { c.border = border; }
                    });
                };

                for (var rIdx = 1; rIdx < maxRows; rIdx++) {
                    var rObj = wsSf.getRow(rIdx + 6);
                    pintarBloqueSF(rObj, activos[rIdx], 1);
                    pintarBloqueSF(rObj, pasivos[rIdx], colPasivoStart);
                }

                wsSf.getColumn(1).width = 44;
                for (var c1 = 2; c1 <= pCount + 1; c1++) { wsSf.getColumn(c1).width = 16; }
                wsSf.getColumn(pCount + 2).width = 4;
                wsSf.getColumn(colPasivoStart).width = 44;
                for (var c2 = colPasivoStart + 1; c2 <= sfTotalCols; c2++) { wsSf.getColumn(c2).width = 16; }

                // ── Hoja 2: Anexo SF (exactamente igual a contenidosituacionfinancieraauxdetalle) ──
                var wsAnexo = wb.addWorksheet('Anexo SF');
                var anexoCols = pCount + 1;
                aplicarHeaderMeta(wsAnexo, res.empresa || '', 'Estado de Situación Financiera', res.subtitulo || '', anexoCols, 9);

                var rowHdrA = wsAnexo.getRow(6);
                periodos.forEach(function (p, i) {
                    var c = rowHdrA.getCell(i + 2);
                    c.value = p.label;
                    c.font = { name: 'Cambria', size: 9, bold: true };
                    c.alignment = { horizontal: 'right' };
                    c.border = { bottom: { style: 'thin' } };
                });

                var aRowNum = 7;
                anexoSf.forEach(function (item) {
                    var ind = item.IND_CAB || '';
                    if (['B', 'C', 'D', 'E', 'F', 'G', 'H'].indexOf(ind) === -1) { return; }
                    var rObj = wsAnexo.getRow(aRowNum++);
                    var cTitle = rObj.getCell(1);

                    if (ind === 'B' || ind === 'C' || ind === 'D') {
                        cTitle.value = String(item.TITULO || '').toUpperCase();
                        cTitle.font = { name: 'Cambria', size: 9, bold: true };
                    } else if (ind === 'E') {
                        cTitle.value = toTitleCase(item.TITULO);
                        cTitle.font = { name: 'Cambria', size: 9, bold: false };
                        periodos.forEach(function (p, i) {
                            var c = rObj.getCell(i + 2);
                            c.value = parseFloat(item[p.cod] || 0);
                            c.numFmt = '#,##0.00';
                            c.font = { name: 'Cambria', size: 9, bold: false };
                            c.alignment = { horizontal: 'right' };
                        });
                    } else {
                        cTitle.value = String(item.TITULO || '').toUpperCase();
                        cTitle.font = { name: 'Cambria', size: 9, bold: true };
                        periodos.forEach(function (p, i) {
                            var c = rObj.getCell(i + 2);
                            c.value = parseFloat(item[p.cod] || 0);
                            c.numFmt = '#,##0.00';
                            c.font = { name: 'Cambria', size: 9, bold: true };
                            c.alignment = { horizontal: 'right' };
                            c.border = { top: { style: 'thin' }, bottom: { style: 'double' } };
                        });
                    }
                });

                wsAnexo.getColumn(1).width = 52;
                for (var ca = 2; ca <= anexoCols; ca++) { wsAnexo.getColumn(ca).width = 16; }

                // ── Si reporte === CONSOLIDADO, agregar las 4 hojas de EGyP igual que meta ──
                if (res.reporte === 'CONSOLIDADO' && res.egyp) {
                    var agregarHojaEgyp = function (sheetName, tituloHoja, rowsData, esDetalle, baseVentas) {
                        var ws = wb.addWorksheet(sheetName);
                        var totCols = esDetalle ? (pCount + 2) : (pCount + 3);
                        aplicarHeaderMeta(ws, res.empresa || '', tituloHoja, res.subtitulo || '', totCols, 10);

                        var r6 = ws.getRow(6);
                        periodos.forEach(function (p, i) {
                            var c = r6.getCell(i + 2);
                            c.value = p.label;
                            c.font = { name: 'Cambria', size: 10, bold: true };
                            c.alignment = { horizontal: 'center' };
                            c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFD9D9D9' } };
                            c.border = { top: { style: 'thin' }, left: { style: 'thin' }, bottom: { style: 'thin' }, right: { style: 'thin' } };
                        });
                        var cAc = r6.getCell(pCount + 2);
                        cAc.value = res.egyp.acumulado_label || 'Acumulado';
                        cAc.font = { name: 'Cambria', size: 10, bold: true };
                        cAc.alignment = { horizontal: 'center' };
                        cAc.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFD9D9D9' } };
                        cAc.border = { top: { style: 'thin' }, left: { style: 'thin' }, bottom: { style: 'thin' }, right: { style: 'thin' } };
                        if (!esDetalle) {
                            var cPct = r6.getCell(pCount + 3);
                            cPct.value = '%';
                            cPct.font = { name: 'Cambria', size: 10, bold: true };
                            cPct.alignment = { horizontal: 'center' };
                            cPct.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFD9D9D9' } };
                            cPct.border = { top: { style: 'thin' }, left: { style: 'thin' }, bottom: { style: 'thin' }, right: { style: 'thin' } };
                        }

                        var ventasTot = 0;
                        var rNum = 7;
                        (rowsData || []).forEach(function (item) {
                            var ind = item.IND_CAB || '';
                            if (!esDetalle && ['B', 'G', 'H'].indexOf(ind) === -1) { return; }
                            var rObj = ws.getRow(rNum++);
                            var isBold = ind !== 'B' && ind !== 'E';
                            var tit = String(item.TITULO || '');
                            var cT = rObj.getCell(1);
                            cT.value = tit;
                            cT.font = { name: 'Cambria', size: 10, bold: isBold };
                            cT.border = { top: { style: 'thin' }, left: { style: 'thin' }, bottom: { style: 'thin' }, right: { style: 'thin' } };

                            var acum = 0;
                            periodos.forEach(function (p, i) {
                                var v = parseFloat(item[p.cod] || 0);
                                var c = rObj.getCell(i + 2);
                                c.value = v;
                                c.numFmt = '#,##0.00';
                                c.font = { name: 'Cambria', size: 10, bold: isBold };
                                c.alignment = { horizontal: 'right' };
                                c.border = { top: { style: 'thin' }, left: { style: 'thin' }, bottom: { style: 'thin' }, right: { style: 'thin' } };
                                if (tit.trim() === baseVentas) { ventasTot += v; } else { acum += v; }
                            });
                            if (tit.trim() === baseVentas) { acum = ventasTot; }
                            var cA = rObj.getCell(pCount + 2);
                            cA.value = acum;
                            cA.numFmt = '#,##0.00';
                            cA.font = { name: 'Cambria', size: 10, bold: isBold };
                            cA.alignment = { horizontal: 'right' };
                            cA.border = { top: { style: 'thin' }, left: { style: 'thin' }, bottom: { style: 'thin' }, right: { style: 'thin' } };

                            if (!esDetalle) {
                                var pct = (tit.trim() === baseVentas) ? 1 : (ventasTot !== 0 ? (acum / ventasTot) : 0);
                                var cP = rObj.getCell(pCount + 3);
                                cP.value = pct;
                                cP.numFmt = '0.00%';
                                cP.font = { name: 'Cambria', size: 10, bold: isBold };
                                cP.alignment = { horizontal: 'right' };
                                cP.border = { top: { style: 'thin' }, left: { style: 'thin' }, bottom: { style: 'thin' }, right: { style: 'thin' } };
                            }
                        });
                        ws.getColumn(1).width = 48;
                        for (var ce = 2; ce <= totCols; ce++) { ws.getColumn(ce).width = 16; }
                    };

                    agregarHojaEgyp('EGyP Fun', 'Estado de Resultados por Función', res.egyp.fun, false, 'VENTAS');
                    agregarHojaEgyp('Anexo EGyP Fun', 'Anexo Estado de Resultados por Función', res.egyp.fun_det, true, 'VENTAS');
                    agregarHojaEgyp('EGyP Nat', 'Estado de Resultados por Naturaleza', res.egyp.nat, false, 'VENTAS BRUTAS');
                    agregarHojaEgyp('Anexo EGyP Nat', 'Anexo Estado de Resultados por Naturaleza', res.egyp.nat_det, true, 'VENTAS BRUTAS');
                }

                wb.xlsx.writeBuffer().then(function (buffer) {
                    var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                    var url = URL.createObjectURL(blob);
                    var a = document.createElement('a');
                    a.href = url;
                    a.download = (res.filename || 'SITUACION_FINANCIERA') + '.xlsx';
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                });
            }
        });
    });
});
