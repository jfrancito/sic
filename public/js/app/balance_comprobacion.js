/**
 * Balance de Comprobación
 */
$(function () {
    'use strict';

    var $root = $('#balanceComprobacionPage');
    if (!$root.length) { return; }

    var idopcion = $root.data('idopcion') || $('#idopcion').val() || '';
    sicInitSelect2($root);

    function fmtNum(cell) {
        var v = cell.getValue();
        if (v === null || v === undefined || v === '') { return ''; }
        var n = parseFloat(v);
        if (isNaN(n)) { return v; }
        return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    var columnas = [
        { title: 'Nro Cuenta', field: 'nro_cuenta', width: 130, frozen: true },
        { title: 'Nombre', field: 'nombre', width: 260 },
        { title: 'Sumas Inicial Deudor', field: 'si_deudor', width: 150, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum },
        { title: 'Sumas Inicial Acreedor', field: 'si_acreedor', width: 155, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum },
        { title: 'Sumas Debe', field: 'sumas_debe', width: 140, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum },
        { title: 'Sumas Haber', field: 'sumas_haber', width: 140, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum },
        { title: 'Saldo Final Deudor', field: 'sf_deudor', width: 145, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum },
        { title: 'Saldo Final Acreedor', field: 'sf_acreedor', width: 150, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum },
        { title: 'Balance Activo', field: 'bal_activo', width: 140, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum },
        { title: 'Balance Pasivo+Pat.', field: 'bal_pasivo', width: 155, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum },
        { title: 'Est. Naturaleza Pérdidas', field: 'nat_perdidas', width: 165, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum },
        { title: 'Est. Naturaleza Ganancias', field: 'nat_ganancias', width: 170, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum },
        { title: 'Est. Función Pérdidas', field: 'fun_perdidas', width: 160, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum },
        { title: 'Est. Función Ganancias', field: 'fun_ganancias', width: 165, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum }
    ];

    var tabla = sicCrearTabla('#tablaBalanceComprobacion', {
        data: [],
        layout: 'fitData',
        pagination: false,
        columns: columnas,
        rowFormatter: function (row) {
            var d = row.getData();
            if (d && d.es_footer) {
                row.getElement().classList.add('sic-nivel-1');
                row.getElement().style.fontWeight = '700';
            }
        }
    });

    function cargarPeriodos(anio) {
        sicAjaxPost(window.baseUrl + '/ajax-combo-periodo-reporte-contable', { anio: anio }, {
            mensaje: 'Cargando periodos…',
            onSuccess: function (res) {
                var opts = res.data || {};
                ['#bc_periodo_inicio', '#bc_periodo_fin'].forEach(function (sel) {
                    var $s = $(sel);
                    $s.empty();
                    Object.keys(opts).forEach(function (k) {
                        $s.append($('<option>', { value: k, text: opts[k] }));
                    });
                    $s.val('').trigger('change');
                });
            }
        });
    }

    $('#bc_anio').on('change', function () { cargarPeriodos($(this).val() || ''); });

    $('#bc_nivelg').on('change', function () {
        $('#bc_digitos').prop('disabled', !$(this).is(':checked'));
    });

    function validarFiltros() {
        var anio = $('#bc_anio').val() || '';
        var pIni = $('#bc_periodo_inicio').val() || '';
        var pFin = $('#bc_periodo_fin').val() || '';
        if (!anio || !pIni || !pFin) {
            sicToast('Seleccione Año, Periodo Inicio y Periodo Fin.', 'warning');
            return null;
        }
        return {
            anio: anio,
            periodo_inicio_id: pIni,
            periodo_fin_id: pFin,
            digitos: $('#bc_digitos').val() || '2',
            nivelg: $('#bc_nivelg').is(':checked') ? '1' : '',
            idopcion: idopcion
        };
    }

    function renderFooterEstatico(footerRows) {
        var $wrap = $('#footerBalanceComprobacion');
        if (!$wrap.length) { return; }
        if (!footerRows || !footerRows.length) {
            $wrap.empty();
            return;
        }
        var fNum = function (v) {
            var n = parseFloat(v || 0);
            return isNaN(n) ? '0.00' : n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        };
        var html = '<div class="table-responsive border rounded"><table class="table table-sm table-bordered mb-0 align-middle" style="font-size:12px;"><tbody>';
        footerRows.forEach(function (r) {
            html += '<tr class="table-primary fw-bold">' +
                '<td style="min-width:220px;">' + (r.nro_cuenta || '') + '</td>' +
                '<td class="text-end">' + fNum(r.si_deudor) + '</td>' +
                '<td class="text-end">' + fNum(r.si_acreedor) + '</td>' +
                '<td class="text-end">' + fNum(r.sumas_debe) + '</td>' +
                '<td class="text-end">' + fNum(r.sumas_haber) + '</td>' +
                '<td class="text-end">' + fNum(r.sf_deudor) + '</td>' +
                '<td class="text-end">' + fNum(r.sf_acreedor) + '</td>' +
                '<td class="text-end">' + fNum(r.bal_activo) + '</td>' +
                '<td class="text-end">' + fNum(r.bal_pasivo) + '</td>' +
                '<td class="text-end">' + fNum(r.nat_perdidas) + '</td>' +
                '<td class="text-end">' + fNum(r.nat_ganancias) + '</td>' +
                '<td class="text-end">' + fNum(r.fun_perdidas) + '</td>' +
                '<td class="text-end">' + fNum(r.fun_ganancias) + '</td>' +
                '</tr>';
        });
        html += '</tbody></table></div>';
        $wrap.html(html);
    }

    $('#btnBuscarBC').on('click', function () {
        var params = validarFiltros();
        if (!params) { return; }
        sicAjaxPost(window.baseUrl + '/ajax-buscar-balance-comprobacion', params, {
            mensaje: 'Consultando Balance de Comprobación…',
            btn: $(this),
            onSuccess: function (res) {
                var all = res.data || [];
                var detail = all.filter(function (r) { return !r.es_footer; });
                var footer = all.filter(function (r) { return !!r.es_footer; });
                tabla.setData(detail);
                renderFooterEstatico(footer);
                sicToast('Se cargaron ' + (res.total || detail.length) + ' cuentas.', 'success');
            }
        });
    });

    $('#btnGenerarBC').on('click', function () {
        var params = validarFiltros();
        if (!params) { return; }
        var $btn = $(this);
        sicConfirmar({
            title: '¿Generar Balance de Comprobación?',
            text: 'Se recalculará el Balance de Comprobación en base de datos para el rango seleccionado.',
            confirmText: 'Sí, generar'
        }, function () {
            sicAjaxPost(window.baseUrl + '/ajax-generar-balance-comprobacion', params, {
                mensaje: 'Generando Balance de Comprobación en BD…',
                btn: $btn,
                onSuccess: function (res) {
                    sicToast(res.message || 'Balance generado correctamente.', 'success');
                    $('#btnBuscarBC').trigger('click');
                }
            });
        });
    });

    function exportarDesdeDatos(datos, nombreArchivo, nombreHoja) {
        var tempEl = document.createElement('div');
        tempEl.style.display = 'none';
        document.body.appendChild(tempEl);
        var tempTabla = new Tabulator(tempEl, { data: datos, columns: columnas });
        setTimeout(function () {
            sicDescargarExcel(tempTabla, nombreArchivo, nombreHoja);
            setTimeout(function () {
                tempTabla.destroy();
                document.body.removeChild(tempEl);
            }, 500);
        }, 150);
    }

    function obtenerDatosYExportar($btn, soloClase6y9) {
        var params = validarFiltros();
        if (!params) { return; }
        sicAjaxPost(window.baseUrl + '/ajax-buscar-balance-comprobacion', params, {
            mensaje: 'Exportando Balance de Comprobación…',
            btn: $btn,
            onSuccess: function (res) {
                var all = res.data || [];
                if (!all.length) {
                    sicToast('No hay registros para exportar.', 'warning');
                    return;
                }
                if (soloClase6y9) {
                    var filtrados = all.filter(function (r) {
                        var cta = String(r.nro_cuenta || '').trim();
                        return r.es_footer || cta.indexOf('6') === 0 || cta.indexOf('9') === 0;
                    });
                    if (!filtrados.length) {
                        sicToast('No hay cuentas clase 6 o 9 para exportar.', 'warning');
                        return;
                    }
                    exportarDesdeDatos(filtrados, 'Balance_Personalizado_6_y_9', 'Cuentas 6 y 9');
                } else {
                    exportarDesdeDatos(all, 'Balance_Comprobacion', 'Balance Comprobacion');
                }
            }
        });
    }

    $('#btnExcelBC').on('click', function () {
        obtenerDatosYExportar($(this), false);
    });

    $('#btnExcelCustomBC').on('click', function () {
        if (!$('#bc_nivelg').is(':checked') || String($('#bc_digitos').val() || '') !== '6') {
            Swal.fire({
                icon: 'warning',
                title: 'Validación',
                text: 'Para exportar el Balance Personalizado (6 y 9) debe activar "Nivel de Cuenta (Dígitos)" en 6.'
            });
            return;
        }
        var params = validarFiltros();
        if (!params) { return; }

        sicAjaxPost(window.baseUrl + '/ajax-exportar-balance-custom-excel', params, {
            mensaje: 'Generando Balance Personalizado (6 y 9)…',
            btn: $(this),
            onSuccess: function (res) {
                if (typeof ExcelJS === 'undefined') {
                    sicToast('ExcelJS no está disponible.', 'error');
                    return;
                }
                var wb = new ExcelJS.Workbook();

                // Hoja 1: Balance
                var ws1 = wb.addWorksheet('Balance');
                var hdr1 = ['Nro Cuenta', 'Nombre', 'PCGE', 'Sumas Inicial Deudor', 'Sumas Inicial Acreedor', 'Sumas Debe', 'Sumas Haber', 'Saldo Final Deudor', 'Saldo Final Acreedor', 'Balance Activo', 'Balance Pasivo+Pat.', 'Est. Naturaleza Perdidas', 'Est. Naturaleza Ganancias', 'Est. Función Perdidas', 'Est. Función Ganancias'];
                var r1 = ws1.addRow(hdr1);
                r1.eachCell(function (c) {
                    c.font = { bold: true, color: { argb: 'FFFFFFFF' } };
                    c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1F7A3E' } };
                });

                (res.balance || []).forEach(function (b) {
                    var row = ws1.addRow([
                        b.nro_cuenta, b.nombre, b.pcge,
                        b.si_deudor, b.si_acreedor, b.sumas_debe, b.sumas_haber,
                        b.sf_deudor, b.sf_acreedor, b.bal_activo, b.bal_pasivo,
                        b.nat_perdidas, b.nat_ganancias, b.fun_perdidas, b.fun_ganancias
                    ]);
                    for (var i = 4; i <= 15; i++) {
                        row.getCell(i).numFmt = '0.0000';
                    }
                    if (b.es_footer) {
                        row.eachCell(function (c) {
                            c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFD9D9D9' } };
                            c.font = { bold: true };
                        });
                    } else if (b.descuadrado) {
                        row.eachCell(function (c) {
                            c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFFC7CE' } };
                            c.font = { color: { argb: 'FF9C0006' } };
                        });
                    }
                });
                ws1.getColumn(1).width = 14;
                ws1.getColumn(2).width = 36;
                ws1.getColumn(3).width = 12;
                for (var c = 4; c <= 15; c++) { ws1.getColumn(c).width = 18; }

                // Hoja 2: Resumen PCGE
                var ws2 = wb.addWorksheet('Resumen PCGE');
                var bThin = { top: { style: 'thin' }, left: { style: 'thin' }, bottom: { style: 'thin' }, right: { style: 'thin' } };
                var r2 = ws2.addRow(['PCGE', 'Nat. Perdidas', 'Nat. Ganancias', 'Fun. Perdidas', 'Diferencia', 'Estado']);
                r2.eachCell(function (c) {
                    c.font = { bold: true, color: { argb: 'FFFFFFFF' } };
                    c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1F7A3E' } };
                    c.alignment = { horizontal: 'center', vertical: 'middle' };
                    c.border = bThin;
                });
                ws2.views = [{ state: 'frozen', ySplit: 1 }];
                ws2.autoFilter = 'A1:F1';

                (res.resumen || []).forEach(function (x) {
                    var row = ws2.addRow([
                        x.pcge,
                        x.nat_perdidas || 0,
                        x.nat_ganancias || 0,
                        x.fun_perdidas || 0,
                        Math.abs(x.diferencia) > 0.0001 ? x.diferencia : 0,
                        x.estado
                    ]);
                    var esDesc = x.estado === 'DESCUADRADO';
                    row.getCell(1).alignment = { horizontal: 'center' };
                    row.getCell(6).alignment = { horizontal: 'center' };
                    for (var i = 2; i <= 5; i++) {
                        row.getCell(i).numFmt = '#,##0.0000';
                        row.getCell(i).alignment = { horizontal: 'right' };
                    }
                    row.eachCell(function (c, colNum) {
                        c.border = bThin;
                        if (esDesc) {
                            c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFFC7CE' } };
                            c.font = { bold: colNum === 6, color: { argb: 'FF9C0006' } };
                        } else if (colNum === 6) {
                            c.font = { bold: true, color: { argb: 'FF1F7A3E' } };
                        }
                    });
                });
                ws2.getColumn(1).width = 14;
                for (var c2 = 2; c2 <= 5; c2++) { ws2.getColumn(c2).width = 18; }
                ws2.getColumn(6).width = 16;

                wb.xlsx.writeBuffer().then(function (buffer) {
                    var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                    var url = URL.createObjectURL(blob);
                    var a = document.createElement('a');
                    a.href = url;
                    a.download = 'Balance_Personalizado_6_y_9.xlsx';
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                });
            }
        });
    });
});
