/**
 * Módulo: Operaciones Caja Bancos sin Provisionar (directas a cuenta 10)
 */
(function () {
    'use strict';

    $(function () {
        var $root = $('#cajaBancoSinProvisionar');
        if (!$root.length) { return; }

        sicInitSelect2($root);

        var tablaSinProv = null;
        var debounceTimer = null;
        var nombreEmpresa = $root.data('empresa') || '';

        function escHtml(str) {
            return $('<span>').text(str === null || str === undefined ? '' : String(str)).html();
        }

        function fmtNum(val) {
            var n = parseFloat(val);
            if (isNaN(n)) { n = 0; }
            return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function fmtInt(val) {
            var n = parseInt(val || 0, 10);
            return isNaN(n) ? '0' : n.toLocaleString('en-US');
        }

        // ── Recalcular tarjeta de resumen inferior sobre filas visibles/filtradas ─
        function actualizarTotales() {
            if (!tablaSinProv) { return; }
            var rows = tablaSinProv.getData('active') || [];
            var totDebe = 0;
            var totHaber = 0;
            var totMonto = 0;

            rows.forEach(function (r) {
                totDebe  += parseFloat(r.TOTAL_DEBE_RAW || 0);
                totHaber += parseFloat(r.TOTAL_HABER_RAW || 0);
                totMonto += parseFloat(r.MONTO_TOTAL_RAW || 0);
            });

            $('#lblTotalAsientos').text(fmtInt(rows.length));
            $('#lblTotalDebe').text(fmtNum(totDebe));
            $('#lblTotalHaber').text(fmtNum(totHaber));
            $('#lblMontoTotal').text(fmtNum(totMonto));
        }

        // ── Subtabla expandible (Child Row exacta de meta) ──────────────────
        function construirDetalleHtml(d) {
            var lineas = d.LISTA_LINEAS || [];
            var sumDebe = 0;
            var sumHaber = 0;
            var filasHtml = '';

            lineas.forEach(function (ln, idx) {
                var debe = parseFloat(ln.debe || 0);
                var haber = parseFloat(ln.haber || 0);
                sumDebe += debe;
                sumHaber += haber;

                filasHtml +=
                    '<tr>' +
                        '<td class="text-center">' + (idx + 1) + '</td>' +
                        '<td class="text-center fw-bold" style="font-family:monospace;color:#0284c7;">' + escHtml(ln.cod_movimiento) + '</td>' +
                        '<td class="text-center"><span class="sic-badge-banco">' + escHtml(ln.cuenta) + '</span></td>' +
                        '<td class="text-end fw-bold sic-num" style="color:#0369a1;">' + (debe > 0 ? fmtNum(debe) : '-') + '</td>' +
                        '<td class="text-end fw-bold sic-num" style="color:#b91c1c;">' + (haber > 0 ? fmtNum(haber) : '-') + '</td>' +
                        '<td style="color:#475569;white-space:normal;">' + escHtml(ln.glosa || '-') + '</td>' +
                    '</tr>';
            });

            var cuadrado = Math.abs(sumDebe - sumHaber) < 0.01;

            return '' +
                '<div class="sic-child-row ncb-subtable-wrap p-3 bg-light border-top border-bottom">' +
                    '<div class="fw-bold small mb-2 text-primary">' +
                        '<i class="ri-list-ordered me-1"></i>' +
                        'Apuntes Contables del Asiento <span>' + escHtml(d.COD_ASIENTO) + '</span> (' + lineas.length + ' líneas):' +
                    '</div>' +
                    '<div class="table-responsive">' +
                        '<table class="table table-bordered table-sm align-middle mb-0" style="font-size:11.5px;background:#fff;">' +
                            '<thead style="background:#1e293b;color:#fff;">' +
                                '<tr>' +
                                    '<th class="text-center" style="width:40px;">#</th>' +
                                    '<th class="text-center" style="width:155px;">Cod. Movimiento</th>' +
                                    '<th class="text-center" style="width:95px;">Cuenta</th>' +
                                    '<th class="text-end" style="width:115px;">Debe S/</th>' +
                                    '<th class="text-end" style="width:115px;">Haber S/</th>' +
                                    '<th>Glosa / Concepto de Línea</th>' +
                                '</tr>' +
                            '</thead>' +
                            '<tbody>' + filasHtml + '</tbody>' +
                            '<tfoot style="background:#e2e8f0;font-weight:700;">' +
                                '<tr>' +
                                    '<td colspan="3" class="text-end">TOTAL DEL ASIENTO:</td>' +
                                    '<td class="text-end sic-num" style="color:#0369a1;">' + fmtNum(sumDebe) + '</td>' +
                                    '<td class="text-end sic-num" style="color:#b91c1c;">' + fmtNum(sumHaber) + '</td>' +
                                    '<td style="color:' + (cuadrado ? '#15803d' : '#b91c1c') + ';">' +
                                        (cuadrado ? '&#10003; Asiento cuadrado' : '&#9888; Diferencia: S/ ' + fmtNum(Math.abs(sumDebe - sumHaber))) +
                                    '</td>' +
                                '</tr>' +
                            '</tfoot>' +
                        '</table>' +
                    '</div>' +
                '</div>';
        }

        // ── Inicializar Tabulator (11 columnas exactas de meta, fitColumns) ─
        function inicializarTabla(rows) {
            var cols = [
                {
                    title: 'Det.', field: '_det', width: 46, minWidth: 44, hozAlign: 'center', headerSort: false, download: false,
                    formatter: function (cell) {
                        var d = cell.getRow().getData() || {};
                        var n = (d.LISTA_LINEAS || []).length;
                        if (n <= 0) { return '<span class="text-muted">-</span>'; }
                        return '<button type="button" class="btn btn-xs btn-primary btn-toggle-detalle py-0 px-1" title="Ver apuntes contables">' +
                               '<i class="ri-add-line"></i></button>';
                    }
                },
                { title: 'Fecha', field: 'FEC_ASIENTO', minWidth: 82, widthGrow: 0.8, hozAlign: 'center', headerFilter: 'input', headerSort: false },
                {
                    title: 'Asiento', field: 'COD_ASIENTO', minWidth: 135, widthGrow: 1.2, hozAlign: 'center', headerFilter: 'input', headerSort: false,
                    formatter: function (cell) {
                        return '<span class="fw-bold">' + escHtml(cell.getValue()) + '</span>';
                    }
                },
                { title: 'Libro', field: 'TIPO_LIBRO', minWidth: 80, widthGrow: 0.8, hozAlign: 'center', headerFilter: 'input', headerSort: false },
                {
                    title: 'Cta. Banco (10)', field: 'CTA_BANCO', minWidth: 95, widthGrow: 0.9, hozAlign: 'center', headerFilter: 'input', headerSort: false,
                    formatter: function (cell) {
                        return '<span class="sic-badge-banco">' + escHtml(cell.getValue()) + '</span>';
                    }
                },
                {
                    title: 'Cta. Contrapartida', field: 'CTA_CONTRAPARTIDA', minWidth: 115, widthGrow: 1.1, hozAlign: 'center', headerFilter: 'input', headerSort: false,
                    formatter: function (cell) {
                        return '<span class="sic-badge-contra">' + escHtml(cell.getValue()) + '</span>';
                    }
                },
                {
                    title: 'Tipo Operación', field: 'TIPO_OPERACION', minWidth: 145, widthGrow: 1.3, hozAlign: 'center', headerFilter: 'input', headerSort: false,
                    formatter: function (cell) {
                        var v = String(cell.getValue() || '');
                        if (v.indexOf('EGRESO') !== -1) {
                            return '<span class="sic-badge-egreso"><i class="ri-arrow-down-line me-1"></i>' + escHtml(v) + '</span>';
                        }
                        if (v.indexOf('INGRESO') !== -1) {
                            return '<span class="sic-badge-ingreso"><i class="ri-arrow-up-line me-1"></i>' + escHtml(v) + '</span>';
                        }
                        return '<span class="sic-badge-contra">' + escHtml(v) + '</span>';
                    }
                },
                {
                    title: 'Monto S/', field: 'MONTO_TOTAL_RAW', minWidth: 100, widthGrow: 1, hozAlign: 'right', cssClass: 'sic-num', headerSort: false,
                    formatter: function (cell) {
                        return '<span class="fw-bold">' + fmtNum(cell.getValue()) + '</span>';
                    }
                },
                { title: 'R.U.C.', field: 'RUC', minWidth: 92, widthGrow: 0.9, hozAlign: 'center', headerFilter: 'input', headerSort: false },
                {
                    title: 'Razón Social / Beneficiario', field: 'RAZON_SOCIAL', minWidth: 185, widthGrow: 1.8, hozAlign: 'center', headerFilter: 'input', headerSort: false, variableHeight: true,
                    formatter: function (cell) {
                        return '<div style="white-space:normal;line-height:1.25;">' + escHtml(cell.getValue()) + '</div>';
                    }
                },
                {
                    title: 'Glosa / Concepto', field: 'GLOSA', minWidth: 220, widthGrow: 2.2, headerFilter: 'input', headerSort: false, variableHeight: true,
                    formatter: function (cell) {
                        var v = String(cell.getValue() || '-');
                        return '<div style="white-space:normal;line-height:1.25;" title="' + escHtml(v) + '">' + escHtml(v) + '</div>';
                    }
                }
            ];

            if (tablaSinProv) {
                tablaSinProv.replaceData(rows).then(actualizarTotales);
            } else {
                tablaSinProv = sicCrearTabla('#tblSinProvisionar', {
                    data: rows,
                    columns: cols,
                    pagination: true,
                    paginationSize: 50,
                    paginationSizeSelector: [25, 50, 100, 200, true],
                    height: '58vh',
                    layout: 'fitColumns',
                    placeholder: 'No se encontraron operaciones sin provisionar para los filtros seleccionados.'
                });

                tablaSinProv.on('dataFiltered', actualizarTotales);
                tablaSinProv.on('dataLoaded', actualizarTotales);
                tablaSinProv.on('renderComplete', actualizarTotales);
            }
        }

        // ── Toggle de detalle expandible (+ / -) ────────────────────────────
        $root.on('click', '.btn-toggle-detalle', function (e) {
            e.stopPropagation();
            if (!tablaSinProv) { return; }
            var $btn = $(this);
            var rowEl = $btn.closest('.tabulator-row')[0];
            if (!rowEl) { return; }

            var $existente = $(rowEl).find('> .sic-child-row');
            if ($existente.length) {
                $existente.remove();
                $btn.removeClass('btn-danger').addClass('btn-primary').html('<i class="ri-add-line"></i>');
                return;
            }

            var rowComp = tablaSinProv.getRows().find(function (r) { return r.getElement() === rowEl; });
            if (!rowComp) { return; }

            var d = rowComp.getData() || {};
            $(rowEl).append(construirDetalleHtml(d));
            $btn.removeClass('btn-primary').addClass('btn-danger').html('<i class="ri-subtract-line"></i>');
        });

        // ── Consulta AJAX ───────────────────────────────────────────────────
        function cargarRegistros(mostrarLoader) {
            $('#filtroBuscandoIndicador').removeClass('d-none');

            sicAjaxPost('/ajax-caja-bancos-sin-provisionar-registros', {
                _token: $('#token').val(),
                idopcion: $('#idopcion').val(),
                tipo_asiento_id: $('#tipo_asiento_id').val() || 'TODO',
                anio: $('#anio').val() || '',
                periodo_id: $('#periodo_id').val() || 'TODO',
                dia: $('#dia').val() || '',
                naturaleza: $('#naturaleza').val() || '',
                cuenta: $('#cuenta').val() || '',
                codigo_asiento: $('#codigo_asiento').val() || ''
            }, {
                loader: !!mostrarLoader,
                mensaje: 'Consultando operaciones Caja Bancos sin provisionar...',
                btn: mostrarLoader ? '#btnBuscarSinProv' : null,
                onSuccess: function (res) {
                    if (!res || !res.success) {
                        sicToast((res && res.message) || 'Error al consultar operaciones.', 'error');
                        return;
                    }
                    inicializarTabla(res.data || []);
                    actualizarTotales();
                },
                onAlways: function () {
                    $('#filtroBuscandoIndicador').addClass('d-none');
                }
            });
        }

        function recargarConDebounce(ms, mostrarLoader) {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                cargarRegistros(mostrarLoader);
            }, ms);
        }

        // ── Recarga de periodos al cambiar Año ──────────────────────────────
        $('#anio').on('change', function () {
            var anio = $(this).val();
            if (!anio) {
                recargarConDebounce(100, false);
                return;
            }
            sicAjaxPost('/ajax-combo-periodo-sin-provisionar', {
                _token: $('#token').val(),
                anio: anio
            }, {
                loader: false,
                onSuccess: function (res) {
                    if (res && res.success && res.periodos) {
                        var $per = $('#periodo_id');
                        $per.empty();
                        $.each(res.periodos, function (k, v) {
                            $per.append(new Option(v, k, false, k === 'TODO'));
                        });
                        $per.val('TODO').trigger('change.select2');
                    }
                    recargarConDebounce(100, false);
                }
            });
        });

        $('#tipo_asiento_id, #periodo_id, #naturaleza').on('change', function () {
            recargarConDebounce(100, false);
        });

        $('#dia, #cuenta, #codigo_asiento').on('keyup change', function () {
            recargarConDebounce(400, false);
        });

        $('#btnBuscarSinProv').on('click', function () {
            recargarConDebounce(0, true);
        });

        // ── Exportar Excel (.xlsx real con desglose de líneas igual a meta) ─
        $('#btnExportarExcelSinProv').on('click', function () {
            if (!tablaSinProv) {
                sicToast('No hay datos cargados para exportar.', 'warning');
                return;
            }
            if (typeof ExcelJS === 'undefined') {
                sicToast('No se pudo cargar ExcelJS.', 'error');
                return;
            }

            var rows = tablaSinProv.getData('active') || [];
            if (!rows.length) {
                sicToast('No hay registros para exportar.', 'warning');
                return;
            }

            abrircargando('Generando archivo Excel con desglose de asientos...');
            setTimeout(function () {
                try {
                    var wb = new ExcelJS.Workbook();
                    wb.creator = 'SIC - Sistema Integral Contable';
                    wb.created = new Date();

                    var ws = wb.addWorksheet('Sin Provisionar', {
                        views: [{ state: 'frozen', ySplit: 5 }]
                    });

                    var ahora = new Date();
                    var fechaEmision = String(ahora.getDate()).padStart(2, '0') + '/' +
                        String(ahora.getMonth() + 1).padStart(2, '0') + '/' + ahora.getFullYear() + ' ' +
                        String(ahora.getHours()).padStart(2, '0') + ':' +
                        String(ahora.getMinutes()).padStart(2, '0') + ':' +
                        String(ahora.getSeconds()).padStart(2, '0');

                    var r1 = ws.addRow([nombreEmpresa || 'EMPRESA']);
                    r1.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FF1D3A6D' } };
                    var r2 = ws.addRow(['REPORTE OPERACIONES DE CAJA Y BANCOS SIN PROVISIONAR (DIRECTAS A CUENTA 10)']);
                    r2.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FF0F172A' } };
                    var r3 = ws.addRow(['Fecha de Emisión: ' + fechaEmision]);
                    r3.font = { name: 'Calibri', size: 9.5, italic: true, color: { argb: 'FF475569' } };
                    ws.addRow([]);

                    var headers = [
                        'Fecha', 'Asiento Banco', 'Libro', 'Cuenta Banco (10)', 'Cuenta Contrapartida',
                        'Tipo Operación', 'Debe S/', 'Haber S/', 'R.U.C.', 'Razón Social / Beneficiario', 'Glosa / Concepto'
                    ];
                    var hRow = ws.addRow(headers);
                    hRow.height = 24;
                    hRow.eachCell(function (cell) {
                        cell.font = { name: 'Calibri', size: 9.5, bold: true, color: { argb: 'FFFFFFFF' } };
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0F172A' } };
                        cell.alignment = { vertical: 'middle', horizontal: 'center' };
                    });

                    var totalGeneral = 0;
                    rows.forEach(function (item) {
                        var monto = parseFloat(item.MONTO_TOTAL_RAW || 0);
                        totalGeneral += monto;
                        var esIngreso = String(item.TIPO_OPERACION || '').indexOf('INGRESO') !== -1;
                        var debeMain  = esIngreso ? monto : 0;
                        var haberMain = esIngreso ? 0 : monto;

                        var mainRow = ws.addRow([
                            item.FEC_ASIENTO, item.COD_ASIENTO, item.TIPO_LIBRO, item.CTA_BANCO, item.CTA_CONTRAPARTIDA,
                            item.TIPO_OPERACION, debeMain, haberMain, item.RUC, item.RAZON_SOCIAL, item.GLOSA
                        ]);
                        mainRow.font = { name: 'Calibri', size: 9.5, bold: true };
                        mainRow.getCell(7).numFmt = '#,##0.00';
                        mainRow.getCell(8).numFmt = '#,##0.00';

                        var sumD = 0;
                        var sumH = 0;
                        (item.LISTA_LINEAS || []).forEach(function (ln) {
                            var d = parseFloat(ln.debe || 0);
                            var h = parseFloat(ln.haber || 0);
                            sumD += d;
                            sumH += h;
                            var glosa = String(ln.glosa || '');
                            if (glosa.length > 120) { glosa = glosa.substring(0, 120) + '...'; }

                            var subRow = ws.addRow([
                                '  ↳', ln.cod_movimiento, '', ln.cuenta, '', '', d, h, '', '', glosa
                            ]);
                            subRow.font = { name: 'Calibri', size: 8.5, color: { argb: 'FF475569' } };
                            subRow.eachCell({ includeEmpty: true }, function (c) {
                                c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
                            });
                            subRow.getCell(7).numFmt = '#,##0.00';
                            subRow.getCell(8).numFmt = '#,##0.00';
                        });

                        var totRow = ws.addRow([
                            '  TOTAL ASIENTO:', item.COD_ASIENTO, '', '', '', 'TOTAL CUADRADO',
                            sumD, sumH, '', '', 'Debe = Haber (S/ ' + fmtNum(sumD) + ')'
                        ]);
                        totRow.font = { name: 'Calibri', size: 9, bold: true };
                        totRow.eachCell({ includeEmpty: true }, function (c) {
                            c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFE2E8F0' } };
                        });
                        totRow.getCell(7).numFmt = '#,##0.00';
                        totRow.getCell(8).numFmt = '#,##0.00';
                    });

                    var finalRow = ws.addRow([
                        'TOTAL OPERACIONES:', '', '', '', '', '', totalGeneral, totalGeneral, '', '', ''
                    ]);
                    finalRow.font = { name: 'Calibri', size: 10, bold: true };
                    finalRow.eachCell({ includeEmpty: true }, function (c) {
                        c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFFF2CC' } };
                    });
                    finalRow.getCell(7).numFmt = '#,##0.00';
                    finalRow.getCell(8).numFmt = '#,##0.00';

                    var colWidths = [16, 22, 16, 18, 22, 24, 15, 15, 14, 34, 48];
                    colWidths.forEach(function (w, idx) { ws.getColumn(idx + 1).width = w; });

                    var stamp = ahora.getFullYear() +
                        String(ahora.getMonth() + 1).padStart(2, '0') +
                        String(ahora.getDate()).padStart(2, '0') + '_' +
                        String(ahora.getHours()).padStart(2, '0') +
                        String(ahora.getMinutes()).padStart(2, '0') +
                        String(ahora.getSeconds()).padStart(2, '0');

                    wb.xlsx.writeBuffer().then(function (buffer) {
                        var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                        var url = window.URL.createObjectURL(blob);
                        var a = document.createElement('a');
                        a.href = url;
                        a.download = 'Operaciones_Caja_Bancos_Sin_Provisionar_' + stamp + '.xlsx';
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                        window.URL.revokeObjectURL(url);
                        cerrarcargando();
                        sicToast('Excel (.xlsx) generado correctamente.');
                    }).catch(function (err) {
                        cerrarcargando();
                        sicToast('Error al generar Excel: ' + (err.message || err), 'error');
                    });
                } catch (err) {
                    cerrarcargando();
                    sicToast('Error al generar Excel: ' + (err.message || err), 'error');
                }
            }, 80);
        });

        // Carga automática inicial deshabilitada (el usuario presiona Filtrar)
        // cargarRegistros(true);
    });
})();
