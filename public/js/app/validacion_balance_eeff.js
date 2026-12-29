/**
 * Módulo: Auditoría y Validación de Balance vs Estados Financieros
 */
(function () {
    'use strict';

    $(function () {
        var $root = $('#validacionBalanceEeff');
        if (!$root.length) { return; }

        sicInitSelect2($root);

        var tablaDiag = null;
        var tablaBal  = null;
        var ultimoResumen = null;

        var defaultAnio   = $('#anio').val();
        var defaultMesIni = $('#mes_ini').val();
        var defaultMesFin = $('#mes_fin').val();
        var defaultNivel  = $('#nivel').val();
        var defaultFiltro = $('#solo_inconsistencias').val();

        function fmtNum(val) {
            var n = parseFloat(val);
            if (isNaN(n)) { n = 0; }
            return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function escHtml(str) {
            return $('<span>').text(str === null || str === undefined ? '' : String(str)).html();
        }

        function cellMonto(cell) {
            var v = parseFloat(cell.getValue());
            if (isNaN(v) || Math.abs(v) < 0.005) { return '<span class="text-muted">0.00</span>'; }
            return fmtNum(v);
        }

        function calcFmt(cell) {
            var v = parseFloat(cell.getValue());
            if (isNaN(v)) { v = 0; }
            return fmtNum(v);
        }

        // ── Render de KPIs y Banner de Estado General ───────────────────────
        function renderResumen(res) {
            ultimoResumen = res;
            if (!res) { return; }

            var resSF  = parseFloat(res.RESULTADO_SITUACION_FINANCIERA || 0);
            var actSF  = parseFloat(res.TOTAL_ACTIVO || 0);
            var pasSF  = parseFloat(res.TOTAL_PASIVO_PAT || 0);

            var resNat = parseFloat(res.RESULTADO_NATURALEZA || 0);
            var ganNat = parseFloat(res.TOTAL_NATURALEZA_GANANCIAS || 0);
            var perNat = parseFloat(res.TOTAL_NATURALEZA_PERDIDAS || 0);
            var difNat = parseFloat(res.DIF_SF_VS_NATURALEZA || 0);

            var resFun = parseFloat(res.RESULTADO_FUNCION || 0);
            var ganFun = parseFloat(res.TOTAL_FUNCION_GANANCIAS || 0);
            var perFun = parseFloat(res.TOTAL_FUNCION_PERDIDAS || 0);
            var difFun = parseFloat(res.DIF_SF_VS_FUNCION || 0);

            var difNatFun = parseFloat(res.DIF_NATURALEZA_VS_FUNCION || 0);
            var difSumas  = parseFloat(res.DIF_SUMAS_MAYOR || 0);
            var difSaldos = parseFloat(res.DIF_SALDOS || 0);

            var c9Neto  = parseFloat(res.NETO_CLASE_9 || 0);
            var c79Neto = parseFloat(res.NETO_CUENTA_79 || 0);
            var difDest = parseFloat(res.DIF_DESTINOS_9_VS_79 || 0);

            var totalProb = parseInt(res.TOTAL_PROBLEMAS_DETECTADOS || 0, 10);
            var totalCrit = parseInt(res.TOTAL_PROBLEMAS_CRITICOS || 0, 10);
            var estadoGen = String(res.ESTADO_GENERAL || '').toUpperCase();
            $('#cntCriticos').text(totalCrit);

            // KPI 1: Situación Financiera
            $('#kpiValSF').text('S/ ' + fmtNum(resSF));
            $('#kpiSfActivo').text(fmtNum(actSF));
            $('#kpiSfPasivo').text(fmtNum(pasSF));

            // KPI 2: Resultados por Naturaleza
            var okNat = Math.abs(difNat) < 0.05;
            $('#kpiCardNat')
                .removeClass('sic-kpi-grad-green sic-kpi-grad-red')
                .addClass(okNat ? 'sic-kpi-grad-green' : 'sic-kpi-grad-red');
            $('#kpiValNat').text('S/ ' + fmtNum(resNat));
            $('#kpiNatGan').text(fmtNum(ganNat));
            $('#kpiNatPer').text(fmtNum(perNat));
            $('#kpiNatEstado').text(okNat ? 'IGUAL A BALANCE' : ('DIF: S/ ' + fmtNum(difNat)));

            // KPI 3: Resultados por Función
            var okFun = Math.abs(difFun) < 0.05;
            $('#kpiCardFun')
                .removeClass('sic-kpi-grad-green sic-kpi-grad-red')
                .addClass(okFun ? 'sic-kpi-grad-green' : 'sic-kpi-grad-red');
            $('#kpiValFun').text('S/ ' + fmtNum(resFun));
            $('#kpiFunGan').text(fmtNum(ganFun));
            $('#kpiFunPer').text(fmtNum(perFun));
            $('#kpiFunEstado').text(okFun ? 'IGUAL A BALANCE' : ('DIF: S/ ' + fmtNum(difFun)));

            // KPI 4: Destinos (Clase 9 vs 79)
            var okDest = Math.abs(difDest) < 0.05;
            $('#kpiCardDest')
                .removeClass('sic-kpi-grad-teal sic-kpi-grad-orange')
                .addClass(okDest ? 'sic-kpi-grad-teal' : 'sic-kpi-grad-orange');
            $('#kpiValDest').text(okDest ? 'CUADRADO' : ('DIF: S/ ' + fmtNum(difDest)));
            $('#kpiDestC9').text(fmtNum(c9Neto));
            $('#kpiDestC79').text(fmtNum(c79Neto));

            // Banner Estado General
            var todoCuadrado = (estadoGen === 'CUADRADO') && okDest && (Math.abs(difSumas) < 0.05);
            var $banner = $('#bannerEstadoGeneral').removeClass('d-none alert-success alert-danger');

            if (todoCuadrado) {
                $banner.addClass('alert-success').html(
                    '<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">' +
                        '<div><i class="ri-checkbox-circle-fill me-2 fs-18 align-middle"></i>' +
                        '<strong>BALANCE Y ESTADOS FINANCIEROS CUADRADOS:</strong> ' +
                        'Situación Financiera, Naturaleza, Función, Sumas del Mayor y Destinos (9 vs 79) coinciden correctamente.</div>' +
                        '<span class="badge bg-success">' + totalProb + ' incidencia(s)</span>' +
                    '</div>'
                );
            } else {
                var detalles = [];
                if (Math.abs(difSumas) >= 0.05)  { detalles.push('Sumas Mayor (Debe vs Haber): S/ ' + fmtNum(difSumas)); }
                if (Math.abs(difSaldos) >= 0.05) { detalles.push('Saldos Finales (Deudor vs Acreedor): S/ ' + fmtNum(difSaldos)); }
                if (Math.abs(difNat) >= 0.05)    { detalles.push('Balance vs Naturaleza: S/ ' + fmtNum(difNat)); }
                if (Math.abs(difFun) >= 0.05)    { detalles.push('Balance vs Función: S/ ' + fmtNum(difFun)); }
                if (Math.abs(difNatFun) >= 0.05) { detalles.push('Naturaleza vs Función: S/ ' + fmtNum(difNatFun)); }
                if (Math.abs(difDest) >= 0.05)   { detalles.push('Destinos (Clase 9 vs 79): S/ ' + fmtNum(difDest)); }

                $banner.addClass('alert-danger').html(
                    '<div class="d-flex justify-content-between align-items-start flex-wrap gap-2">' +
                        '<div><i class="ri-error-warning-fill me-2 fs-18 align-middle"></i>' +
                        '<strong>INCONSISTENCIAS DETECTADAS EN BALANCE / EEFF:</strong>' +
                        (detalles.length ? '<div class="small mt-1">' + detalles.join(' &nbsp;|&nbsp; ') + '</div>' : '') +
                        '</div>' +
                        '<span class="badge bg-danger fs-12">' + totalProb + ' problema(s) detectado(s)</span>' +
                    '</div>'
                );
            }

            // Pestaña 3: Tabla Auditoría Destinos
            $('#destClase9Val').text(fmtNum(c9Neto));
            $('#destCuenta79Val').text(fmtNum(c79Neto));
            $('#destDifVal').text(fmtNum(difDest));
            $('#destRowDif')
                .removeClass('table-success table-danger')
                .addClass(okDest ? 'table-success' : 'table-danger');
            $('#alertaDestinos').toggleClass('d-none', okDest);
        }

        // ── Tabulator 1: Diagnóstico de Problemas Detectados (9 columnas) ───
        function renderDiagnosticos(rows) {
            $('#cntDiagnosticos').text(rows.length);
            $('#cntTotalAlertas').text(rows.length);

            var dataNorm = rows.map(function (r, idx) {
                return $.extend({}, r, {
                    _num: idx + 1,
                    MONTO_IMPACTO: parseFloat(r.MONTO_IMPACTO || 0)
                });
            });

            var cols = [
                { title: '#', field: '_num', width: 52, minWidth: 48, hozAlign: 'center', sorter: 'number' },
                {
                    title: 'SEVERIDAD', field: 'SEVERIDAD', width: 92, minWidth: 85, hozAlign: 'center', headerFilter: 'input',
                    formatter: function (cell) {
                        var s = String(cell.getValue() || '').toUpperCase();
                        var cls = 'bg-secondary';
                        var lbl = s;
                        if (s === 'CRITICO' || s === 'CRÍTICO' || s === 'ALTA') { cls = 'bg-danger'; lbl = 'CRÍTICO'; }
                        else if (s === 'ALERTA' || s === 'MEDIA' || s === 'ADVERTENCIA') { cls = 'bg-warning text-dark'; }
                        else if (s === 'INFO' || s === 'BAJA' || s === 'OK') { cls = 'bg-info text-dark'; }
                        return '<span class="badge ' + cls + '">' + escHtml(lbl) + '</span>';
                    }
                },
                {
                    title: 'CATEGORÍA', field: 'CATEGORIA', width: 95, minWidth: 88, hozAlign: 'center', headerFilter: 'input',
                    formatter: function (cell) {
                        return '<span class="badge bg-light text-dark border">' + escHtml(cell.getValue()) + '</span>';
                    }
                },
                {
                    title: 'TÍTULO DE LA INCIDENCIA', field: 'TITULO', widthGrow: 2, minWidth: 165, headerFilter: 'input',
                    variableHeight: true,
                    formatter: function (cell) {
                        return '<div class="fw-semibold text-dark" style="white-space:normal;line-height:1.3;">' + escHtml(cell.getValue()) + '</div>';
                    }
                },
                {
                    title: 'REFERENCIA / ASIENTO', field: 'REFERENCIA', widthGrow: 1.8, minWidth: 155, headerFilter: 'input',
                    variableHeight: true,
                    formatter: function (cell) {
                        return '<div class="fw-semibold" style="color:#1d3a6d;white-space:normal;line-height:1.3;">' + escHtml(cell.getValue()) + '</div>';
                    }
                },
                {
                    title: 'DESCRIPCIÓN DEL PROBLEMA', field: 'DESCRIPCION', widthGrow: 2.6, minWidth: 210, headerFilter: 'input',
                    variableHeight: true,
                    formatter: function (cell) {
                        return '<div style="white-space:normal;line-height:1.3;font-size:11.5px;">' + escHtml(cell.getValue()) + '</div>';
                    }
                },
                {
                    title: 'IMPACTO (S/)', field: 'MONTO_IMPACTO', width: 135, minWidth: 125, hozAlign: 'right', cssClass: 'sic-num',
                    sorter: function (a, b) {
                        var sa = 'S/ ' + fmtNum(a);
                        var sb = 'S/ ' + fmtNum(b);
                        return sa.localeCompare(sb);
                    },
                    formatter: function (cell) {
                        return '<span class="fw-bold text-danger">S/ ' + fmtNum(cell.getValue()) + '</span>';
                    }
                },
                {
                    title: 'ACCIÓN RECOMENDADA', field: 'ACCION_RECOMENDADA', widthGrow: 2, minWidth: 175, headerFilter: 'input',
                    variableHeight: true,
                    formatter: function (cell) {
                        return '<div style="color:#27ae60;white-space:normal;line-height:1.3;font-size:11.5px;"><i class="ri-lightbulb-line me-1"></i>' + escHtml(cell.getValue()) + '</div>';
                    }
                },
                {
                    title: 'ACCIÓN', field: '_accion', width: 78, minWidth: 72, hozAlign: 'center', headerSort: false, download: false,
                    formatter: function (cell) {
                        var d = cell.getRow().getData() || {};
                        var cat = String(d.CATEGORIA || '').toUpperCase();
                        var ref = String(d.REFERENCIA || '').trim();
                        if (cat === 'ASIENTOS' && /^AS/i.test(ref)) {
                            var codAsiento = ref.split(' ')[0];
                            return '<button type="button" class="btn btn-xs btn-primary btn-ver-asiento-modal py-0 px-2" data-asiento="' + escHtml(codAsiento) + '" title="Ver Asiento Descuadrado">' +
                                   '<i class="ri-eye-line me-1"></i>Ver</button>';
                        }
                        return '<span class="text-muted">-</span>';
                    }
                }
            ];

            if (tablaDiag) {
                tablaDiag.replaceData(dataNorm).then(function () {
                    tablaDiag.setSort('MONTO_IMPACTO', 'desc');
                });
            } else {
                tablaDiag = sicCrearTabla('#tblDiagnosticos', {
                    data: dataNorm,
                    columns: cols,
                    initialSort: [{ column: 'MONTO_IMPACTO', dir: 'desc' }],
                    pagination: true,
                    paginationSize: 25,
                    paginationSizeSelector: [25, 50, 100, 250, true],
                    height: '62vh',
                    layout: 'fitColumns',
                    placeholder: 'No se detectaron problemas o inconsistencias en el período seleccionado.'
                });
            }
        }

        // ── Tabulator 2: Balance de Comprobación y Hoja de Trabajo (17 cols) ─
        function renderBalance(rows) {
            $('#cntBalance').text(rows.length);

            var cols = [
                {
                    title: 'IDENTIFICACIÓN',
                    columns: [
                        { title: 'CUENTA', titleDownload: 'CUENTA', field: 'TXT_CUENTA_CONTABLE', width: 95, headerFilter: 'input' },
                        { title: 'NOMBRE DE CUENTA', titleDownload: 'NOMBRE DE CUENTA', field: 'nombre', width: 220, headerFilter: 'input' },
                        { title: 'CAT. SISTEMA', titleDownload: 'CAT. SISTEMA', field: 'TXT_CLASE_CATEGORIA', width: 125, headerFilter: 'input' },
                        { title: 'TIPO', titleDownload: 'TIPO', field: 'ELEMENTO', width: 70, hozAlign: 'center', headerFilter: 'input' }
                    ]
                },
                {
                    title: 'SALDOS INICIALES',
                    columns: [
                        { title: 'DEUDOR', titleDownload: 'SALDO INI. DEUDOR', field: 'SALDO_INI_DEUDOR', width: 110, hozAlign: 'right', cssClass: 'sic-num', formatter: cellMonto, bottomCalc: 'sum', bottomCalcFormatter: calcFmt },
                        { title: 'ACREEDOR', titleDownload: 'SALDO INI. ACREEDOR', field: 'SALDO_INI_ACREEDOR', width: 110, hozAlign: 'right', cssClass: 'sic-num', formatter: cellMonto, bottomCalc: 'sum', bottomCalcFormatter: calcFmt }
                    ]
                },
                {
                    title: 'SUMAS DEL MAYOR',
                    columns: [
                        { title: 'DEBE', titleDownload: 'SUMAS MAYOR DEBE', field: 'SUMAS_DEBE', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: cellMonto, bottomCalc: 'sum', bottomCalcFormatter: calcFmt },
                        { title: 'HABER', titleDownload: 'SUMAS MAYOR HABER', field: 'SUMAS_HABER', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: cellMonto, bottomCalc: 'sum', bottomCalcFormatter: calcFmt }
                    ]
                },
                {
                    title: 'SALDOS FINALES',
                    columns: [
                        { title: 'DEUDOR', titleDownload: 'SALDO FIN. DEUDOR', field: 'SALDO_FINAL_DEUDOR', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: cellMonto, bottomCalc: 'sum', bottomCalcFormatter: calcFmt },
                        { title: 'ACREEDOR', titleDownload: 'SALDO FIN. ACREEDOR', field: 'SALDO_FINAL_ACREEDOR', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: cellMonto, bottomCalc: 'sum', bottomCalcFormatter: calcFmt }
                    ]
                },
                {
                    title: 'BALANCE GENERAL',
                    columns: [
                        { title: 'ACTIVO', titleDownload: 'BALANCE ACTIVO', field: 'BALANCE_ACTIVO', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: cellMonto, bottomCalc: 'sum', bottomCalcFormatter: calcFmt },
                        { title: 'PASIVO+PAT', titleDownload: 'BALANCE PASIVO+PAT', field: 'BALANCE_PASIVO_PAT', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: cellMonto, bottomCalc: 'sum', bottomCalcFormatter: calcFmt }
                    ]
                },
                {
                    title: 'RESULTADOS NATURALEZA',
                    columns: [
                        { title: 'PÉRDIDAS', titleDownload: 'NATURALEZA PÉRDIDAS', field: 'ESTADO_NATURALEZA_PERDIDAS', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: cellMonto, bottomCalc: 'sum', bottomCalcFormatter: calcFmt },
                        { title: 'GANANCIAS', titleDownload: 'NATURALEZA GANANCIAS', field: 'ESTADO_NATURALEZA_GANANCIAS', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: cellMonto, bottomCalc: 'sum', bottomCalcFormatter: calcFmt }
                    ]
                },
                {
                    title: 'RESULTADOS FUNCIÓN',
                    columns: [
                        { title: 'PÉRDIDAS', titleDownload: 'FUNCIÓN PÉRDIDAS', field: 'ESTADO_FUNCION_PERDIDAS', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: cellMonto, bottomCalc: 'sum', bottomCalcFormatter: calcFmt },
                        { title: 'GANANCIAS', titleDownload: 'FUNCIÓN GANANCIAS', field: 'ESTADO_FUNCION_GANANCIAS', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: cellMonto, bottomCalc: 'sum', bottomCalcFormatter: calcFmt }
                    ]
                },
                {
                    title: 'DIAGNÓSTICO',
                    columns: [
                        {
                            title: 'ESTADO', titleDownload: 'ESTADO', field: 'ESTADO_FILA', width: 140, hozAlign: 'center', headerFilter: 'input',
                            formatter: function (cell) {
                                var d = cell.getRow().getData() || {};
                                var txt = String(cell.getValue() || 'OK');
                                var obs = parseInt(d.TIENE_OBSERVACION || 0, 10) === 1;
                                return '<span class="badge ' + (obs ? 'bg-danger' : 'bg-success') + '">' + escHtml(txt) + '</span>';
                            }
                        }
                    ]
                }
            ];

            if (tablaBal) {
                tablaBal.replaceData(rows).then(function () {
                    tablaBal.setSort('TXT_CUENTA_CONTABLE', 'asc');
                    actualizarFooterResultado();
                });
            } else {
                tablaBal = sicCrearTabla('#tblHojaBalance', {
                    data: rows,
                    columns: cols,
                    initialSort: [{ column: 'TXT_CUENTA_CONTABLE', dir: 'asc' }],
                    pagination: true,
                    paginationSize: 50,
                    paginationSizeSelector: [25, 50, 100, 250, true],
                    height: '60vh',
                    layout: 'fitData',
                    placeholder: 'No existen cuentas contables para los filtros seleccionados.',
                    rowFormatter: function (row) {
                        var d = row.getData() || {};
                        if (parseInt(d.TIENE_OBSERVACION || 0, 10) === 1) {
                            row.getElement().classList.add('sic-fila-inconsistente');
                        }
                    }
                });

                tablaBal.on('tableBuilt', function () {
                    actualizarFooterResultado();
                    vincularScrollFooterBalance();
                });
                tablaBal.on('renderComplete', function () {
                    actualizarFooterResultado();
                });
                tablaBal.on('pageLoaded', function () {
                    actualizarFooterResultado();
                });
                tablaBal.on('columnResized', function () {
                    actualizarFooterResultado();
                });
            }
        }

        function vincularScrollFooterBalance() {
            var $holder = $('#tblHojaBalance .tabulator-tableholder');
            $holder.off('scroll.sicFooterBal').on('scroll.sicFooterBal', function () {
                var sl = $(this).scrollLeft();
                $('#footerResultadoBalance .sic-footer-scroll-track').css('transform', 'translateX(-' + sl + 'px)');
            });
        }

        function actualizarFooterResultado() {
            var $footer = $('#footerResultadoBalance');
            if (!tablaBal || !ultimoResumen) {
                $footer.addClass('d-none');
                return;
            }

            var cols = tablaBal.getColumns();
            if (!cols || cols.length < 17) { return; }

            var widths = cols.map(function (c) { return c.getWidth() || 0; });
            var sumW = function (from, to) {
                var t = 0;
                for (var i = from; i <= to; i++) { t += widths[i] || 0; }
                return t;
            };

            // Índices leaf: 0..9 (Identificación + Saldos Ini + Sumas Mayor + Saldos Finales),
            // 10..11 (Balance General), 12..13 (Naturaleza), 14..15 (Función), 16 (Diagnóstico)
            var wLabel = sumW(0, 9);
            var wBal   = sumW(10, 11);
            var wNat   = sumW(12, 13);
            var wFun   = sumW(14, 15);
            var wDiag  = sumW(16, 16);

            var resSF  = parseFloat(ultimoResumen.RESULTADO_SITUACION_FINANCIERA || 0);
            var resNat = parseFloat(ultimoResumen.RESULTADO_NATURALEZA || 0);
            var resFun = parseFloat(ultimoResumen.RESULTADO_FUNCION || 0);
            var okNat  = Math.abs(parseFloat(ultimoResumen.DIF_SF_VS_NATURALEZA || 0)) < 0.05;
            var okFun  = Math.abs(parseFloat(ultimoResumen.DIF_SF_VS_FUNCION || 0)) < 0.05;

            var html =
                '<div class="sic-footer-scroll-track">' +
                    '<div class="sic-footer-cell sic-footer-cell-label" style="width:' + wLabel + 'px;">RESULTADO DEL EJERCICIO CALCULADO:</div>' +
                    '<div class="sic-footer-cell sic-footer-cell-center" style="width:' + wBal + 'px;">S/ ' + fmtNum(resSF) + '</div>' +
                    '<div class="sic-footer-cell sic-footer-cell-center ' + (okNat ? 'text-success' : 'text-danger') + '" style="width:' + wNat + 'px;">S/ ' + fmtNum(resNat) + '</div>' +
                    '<div class="sic-footer-cell sic-footer-cell-center ' + (okFun ? 'text-success' : 'text-danger') + '" style="width:' + wFun + 'px;">S/ ' + fmtNum(resFun) + '</div>' +
                    '<div class="sic-footer-cell sic-footer-cell-center" style="width:' + wDiag + 'px;">' + (okNat && okFun ? '<span class="badge bg-success">CUADRADO</span>' : '<span class="badge bg-danger">DIFERENCIA</span>') + '</div>' +
                '</div>';

            $footer.html(html).removeClass('d-none');
            var sl = $('#tblHojaBalance .tabulator-tableholder').scrollLeft() || 0;
            $footer.find('.sic-footer-scroll-track').css('transform', 'translateX(-' + sl + 'px)');
        }

        // ── Ejecutar Auditoría ──────────────────────────────────────────────
        function ejecutarAuditoria() {
            var anio   = $('#anio').val();
            var mesIni = parseInt($('#mes_ini').val(), 10);
            var mesFin = parseInt($('#mes_fin').val(), 10);
            var nivel  = parseInt($('#nivel').val(), 10);
            var solo   = parseInt($('#solo_inconsistencias').val(), 10);

            if (!anio) {
                sicToast('Seleccione un año válido.', 'warning');
                return;
            }
            if (mesIni > mesFin) {
                sicToast('El Mes Inicial no puede ser mayor que el Mes Final.', 'warning');
                return;
            }

            sicAjaxPost('/ajax-buscar-validacion-balance-eeff', {
                _token: $('#token').val(),
                anio: anio,
                mes_ini: mesIni,
                mes_fin: mesFin,
                nivel: nivel,
                solo_inconsistencias: solo
            }, {
                mensaje: 'Ejecutando auditoría de Balance vs Estados Financieros...',
                btn: '#btnValidarBalance',
                onSuccess: function (res) {
                    if (!res || !res.success) {
                        sicToast((res && res.message) || 'No se pudo completar la validación.', 'error');
                        return;
                    }

                    $('#estadoInicialBalance').addClass('d-none');
                    $('#contenedorResultadosBalance').removeClass('d-none');
                    $('#btnExcelBalance').prop('disabled', false);

                    renderResumen(res.resumen);
                    renderDiagnosticos(res.diagnosticos || []);
                    renderBalance(res.cuentas || []);

                    sicToast('Auditoría de Balance vs EEFF completada.');
                }
            });
        }

        $('#btnValidarBalance').on('click', ejecutarAuditoria);

        // ── Limpiar filtros y resultados ────────────────────────────────────
        $('#btnLimpiarBalance').on('click', function () {
            $('#anio').val(defaultAnio).trigger('change');
            $('#mes_ini').val(defaultMesIni).trigger('change');
            $('#mes_fin').val(defaultMesFin).trigger('change');
            $('#nivel').val(defaultNivel).trigger('change');
            $('#solo_inconsistencias').val(defaultFiltro).trigger('change');

            ultimoResumen = null;
            $('#contenedorResultadosBalance').addClass('d-none');
            $('#estadoInicialBalance').removeClass('d-none');
            $('#btnExcelBalance').prop('disabled', true);
        });

        // ── Exportar Auditoría Excel (.xlsx multi-hoja) ─────────────────────
        $('#btnExcelBalance').on('click', function () {
            if (!tablaDiag || !tablaBal) {
                sicToast('Primero ejecute la validación para exportar.', 'warning');
                return;
            }
            var anio = $('#anio').val() || '';
            sicDescargarExcelMultiHoja([
                { nombre: 'Diagnóstico', tabla: tablaDiag },
                { nombre: 'Balance de Comprobación', tabla: tablaBal }
            ], 'AUDITORIA_BALANCE_EEFF_' + anio);
        });

        // ── Redibujar Tabulator al cambiar de pestaña ───────────────────────
        $('#tabsBalanceEeff button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
            var target = $(e.target).attr('data-bs-target');
            if (target === '#paneDiagnosticos' && tablaDiag) {
                tablaDiag.redraw(true);
            } else if (target === '#paneBalance' && tablaBal) {
                tablaBal.redraw(true);
                setTimeout(actualizarFooterResultado, 50);
            }
        });

        // ── Modal Ver Detalle de Asiento ────────────────────────────────────
        $root.on('click', '.btn-ver-asiento-modal', function () {
            var codAsiento = $(this).data('asiento');
            if (!codAsiento) { return; }

            sicAjaxPost('/ajax-ver-detalle-asiento-val', {
                _token: $('#token').val(),
                cod_asiento: codAsiento
            }, {
                mensaje: 'Cargando detalle del asiento ' + codAsiento + '...',
                onSuccess: function (res) {
                    if (!res || !res.success) {
                        sicToast((res && res.message) || 'No se pudo cargar el asiento.', 'error');
                        return;
                    }
                    $('#modalAsientoCodigo').text(codAsiento);
                    $('#modalDetalleAsientoBody').html(res.html);
                    var modalEl = document.getElementById('modalDetalleAsientoVal');
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }
            });
        });
    });
})();
