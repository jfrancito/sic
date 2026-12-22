/* =========================================================================
   Opción: Cuentas por Cobrar / Pagar - Saldos
   (gestion-saldos-cobrar-pagar)
   Migrado desde meta/ReporteCuentaSaldoController y reportecuentasaldo.js
   Exactas 16 columnas visibles por pestaña y 4 hojas (18 columnas + totales) en Excel .xlsx real.
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#saldoscobrarpagar');
    if (!$root.length) { return; }

    var $form = $('#formSaldosCobrarPagar');
    var yaConsultado = false;
    var datosUltimoReporte = {
        cxc_terceros: [],
        cxc_relacionadas: [],
        cxp_terceros: [],
        cxp_relacionadas: []
    };

    function ruta(path)  { return (window.baseUrl || '').replace(/\/$/, '') + path; }
    function token()     { return $('#token').val() || $form.find('input[name="_token"]').val(); }
    function idopcion()  { return $('#idopcion').val(); }
    function fmtNum(v, dec) {
        var d = dec === undefined ? 2 : dec;
        return Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d });
    }
    function colTexto(title, field, minW, align) {
        var def = { title: title, field: field || title, minWidth: minW || 135, headerFilter: 'input', headerFilterPlaceholder: 'Filtrar…' };
        if (align) { def.hozAlign = align; }
        return def;
    }
    function colMonto(title, field, sumar) {
        var def = {
            title: title, field: field || title, width: 140, hozAlign: 'right', cssClass: 'sic-num',
            excelNumFmt: '#,##0.00',
            formatter: function (cell) { return fmtNum(cell.getValue(), 2); }
        };
        if (sumar) {
            def.bottomCalc = 'sum';
            def.bottomCalcFormatter = function (cell) { return fmtNum(cell.getValue(), 2); };
        }
        return def;
    }

    // Configurar paso decimal para TC Venta y TC Compra e inicializar Select2
    $('#tc_venta, #tc_compra').attr('step', '0.0001');
    sicInitSelect2($root);

    // Exactas 16 columnas visibles en proyecto/meta (listacuentascobrarterceros, etc.)
    function obtenerColumnas() {
        return [
            colTexto('CLIENTE', 'NOM_CLIENTE', 230),
            colTexto('CONTRATO', 'CONTRATO', 135),
            colTexto('CENTRO', 'Centro', 130),
            colMonto('TIPO CAMBIO', 'Tcambio', false),
            colTexto('FECHA DOCUMENTO', 'FecDocumento_Emis', 140, 'center'),
            colTexto('TIPO DOCUMENTO', 'TipoDocumento', 160),
            colTexto('NUMERO DOCUMENTO', 'NroDocumento', 160),
            colTexto('FACTURAS RELACIONADAS', 'DOCS', 190),
            colTexto('DIAS TRANSCURRIDOS', 'diasTranscurridos', 150, 'right'),
            colTexto('MONEDA', 'SIM_MONEDA', 95, 'center'),
            colTexto('JEFE VENTA', 'JEFE_VENTA', 180),
            colTexto('TIPO CONTRATO', 'TIPO_CONTRATO', 175),
            colMonto('IMPORTE ORIGINAL', 'TOT_DOC', false),
            colMonto('SALDO S/.', 'SALDO_MN', true),
            colMonto('SALDO $', 'SALDO_ME', true),
            colTexto('CÓDIGO DOCUMENTO', 'idDocumento', 170)
        ];
    }

    var tablaCxcT = sicCrearTabla('#tablaCxcTerceros', {
        data: [],
        placeholder: 'Seleccione filtros y presione Buscar.',
        columns: obtenerColumnas()
    });
    var tablaCxcR = sicCrearTabla('#tablaCxcRelacionadas', {
        data: [],
        placeholder: 'Seleccione filtros y presione Buscar.',
        columns: obtenerColumnas()
    });
    var tablaCxpT = sicCrearTabla('#tablaCxpTerceros', {
        data: [],
        placeholder: 'Seleccione filtros y presione Buscar.',
        columns: obtenerColumnas()
    });
    var tablaCxpR = sicCrearTabla('#tablaCxpRelacionadas', {
        data: [],
        placeholder: 'Seleccione filtros y presione Buscar.',
        columns: obtenerColumnas()
    });

    // Carga diferida (lazy) por pestaña para evitar renderizar las 4 tablas simultáneamente
    var tabPendiente = {
        '#tabCxcTerceros': false,
        '#tabCxcRelacionadas': false,
        '#tabCxpTerceros': false,
        '#tabCxpRelacionadas': false
    };

    function cargarTablaSiPendiente(target) {
        if (target === '#tabCxcTerceros' && tablaCxcT) {
            if (tabPendiente[target]) { tablaCxcT.setData(datosUltimoReporte.cxc_terceros); tabPendiente[target] = false; }
            tablaCxcT.redraw(true);
        } else if (target === '#tabCxcRelacionadas' && tablaCxcR) {
            if (tabPendiente[target]) { tablaCxcR.setData(datosUltimoReporte.cxc_relacionadas); tabPendiente[target] = false; }
            tablaCxcR.redraw(true);
        } else if (target === '#tabCxpTerceros' && tablaCxpT) {
            if (tabPendiente[target]) { tablaCxpT.setData(datosUltimoReporte.cxp_terceros); tabPendiente[target] = false; }
            tablaCxpT.redraw(true);
        } else if (target === '#tabCxpRelacionadas' && tablaCxpR) {
            if (tabPendiente[target]) { tablaCxpR.setData(datosUltimoReporte.cxp_relacionadas); tabPendiente[target] = false; }
            tablaCxpR.redraw(true);
        }
    }

    // Cargar/redibujar Tabulator al cambiar de pestaña
    $(document).on('shown.bs.tab', '#tabsSaldosCP [data-bs-toggle="tab"]', function (e) {
        cargarTablaSiPendiente($(e.target).attr('data-bs-target'));
    });

    // Visibilidad de pestañas según el filtro Cobrar/Pagar (igual que en proyecto/meta)
    function actualizarVisibilidadTabs(tipoCuenta) {
        var mostrarCxc = (tipoCuenta === '' || tipoCuenta === 'C');
        var mostrarCxp = (tipoCuenta === '' || tipoCuenta === 'P');

        $('#liTabCxcT, #liTabCxcR').toggleClass('d-none', !mostrarCxc);
        $('#liTabCxpT, #liTabCxpR').toggleClass('d-none', !mostrarCxp);

        var $btnActiva = $('#tabsSaldosCP .nav-link.active');
        if ($btnActiva.closest('li').hasClass('d-none')) {
            var primerBtn = mostrarCxc ? document.getElementById('btnTabCxcT') : document.getElementById('btnTabCxpT');
            if (primerBtn) {
                bootstrap.Tab.getOrCreateInstance(primerBtn).show();
            }
        }
    }

    $('#centro, #tipocontrato, #endDate, #tc_venta, #tc_compra').on('change', function () {
        yaConsultado = false;
    });

    $('#tipocontrato').on('change', function () {
        actualizarVisibilidadTabs($(this).val() || '');
    });

    // Obtener tipo de cambio al cambiar Fecha Al o presionar Enter
    function consultarTipoCambio() {
        var endDate = $('#endDate').val();
        if (!endDate) { return; }

        sicAjaxPost('/obtener_tipo_cambio', {
            _token: token(),
            endDate: endDate
        }, {
            mensaje: 'Obteniendo tipo de cambio…',
            onSuccess: function (r) {
                if (r && r.success !== false) {
                    $('#tc_compra').val(r.CAN_COMPRA !== undefined ? r.CAN_COMPRA : 0);
                    $('#tc_venta').val(r.CAN_VENTA !== undefined ? r.CAN_VENTA : 0);
                }
            }
        });
    }

    $('#endDate').on('change', consultarTipoCambio);
    $('#endDate').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            consultarTipoCambio();
        }
    });

    // Consultar reporte AJAX
    function consultarReporte(exportarAlTerminar) {
        if (!sicValidarForm($form)) { return; }

        var tipoCuenta = $('#tipocontrato').val() || '';

        sicAjaxPost('/obtener-reporte-cuentas-saldo', {
            _token: token(),
            idopcion: idopcion(),
            fecha_fin: $('#endDate').val(),
            tc_venta: $('#tc_venta').val(),
            tc_compra: $('#tc_compra').val(),
            cod_centro: $('#centro').val() || '',
            tipo_cuenta: tipoCuenta
        }, {
            mensaje: 'Consultando Cuentas por Cobrar / Pagar (puede tardar unos segundos)…',
            btn: $root.find('.buscarccp'),
            onSuccess: function (r) {
                if (r.success) {
                    var cxcT = r.cxc_terceros || [];
                    var cxcR = r.cxc_relacionadas || [];
                    var cxpT = r.cxp_terceros || [];
                    var cxpR = r.cxp_relacionadas || [];

                    datosUltimoReporte = {
                        cxc_terceros: cxcT,
                        cxc_relacionadas: cxcR,
                        cxp_terceros: cxpT,
                        cxp_relacionadas: cxpR
                    };
                    yaConsultado = true;

                    tabPendiente['#tabCxcTerceros'] = true;
                    tabPendiente['#tabCxcRelacionadas'] = true;
                    tabPendiente['#tabCxpTerceros'] = true;
                    tabPendiente['#tabCxpRelacionadas'] = true;

                    $('#cntCxcT').text(cxcT.length);
                    $('#cntCxcR').text(cxcR.length);
                    $('#cntCxpT').text(cxpT.length);
                    $('#cntCxpR').text(cxpR.length);

                    actualizarVisibilidadTabs(tipoCuenta);

                    // Renderizar solo la pestaña actualmente visible
                    var activeTarget = $('#tabsSaldosCP .nav-link.active').attr('data-bs-target') || '#tabCxcTerceros';
                    cargarTablaSiPendiente(activeTarget);

                    var totalReg = cxcT.length + cxcR.length + cxpT.length + cxpR.length;
                    sicToast('Consulta completada (' + totalReg + ' registros).', 'success');

                    if (exportarAlTerminar) {
                        ejecutarDescargaExcel();
                    }
                } else {
                    sicToast(r.message || 'No se pudo obtener el reporte.', 'error');
                }
            }
        });
    }

    // Exportar Excel .xlsx real con las 4 hojas y 18 columnas + fila Total idéntico a meta
    function llenarHojaExcelSaldos(wb, nombreHoja, filas) {
        var ws = wb.addWorksheet(nombreHoja, { views: [{ state: 'frozen', ySplit: 1 }] });

        var headers = [
            'CLIENTE', 'CONTRATO', 'CENTRO', 'TIPO CAMBIO', 'FECHA DOCUMENTO',
            'TIPO DOCUMENTO', 'NUMERO DOCUMENTO', 'FACTURAS RELACIONADAS',
            'DIAS TRANSCURRIDOS', 'MONEDA', 'JEFE VENTA', 'TIPO CONTRATO',
            'IMPORTE ORIGINAL', 'SALDO S/.', 'SALDO $', 'INTERESES', 'TOTAL SALDO',
            'CÓDIGO DOCUMENTO'
        ];
        var widths = [30, 16, 16, 14, 16, 26, 22, 24, 18, 10, 26, 24, 18, 18, 18, 18, 18, 24];

        var headerRow = ws.addRow(headers);
        headerRow.height = 26;
        headerRow.eachCell(function (cell) {
            cell.font = { name: 'Calibri', size: 10.5, bold: true, color: { argb: 'FFFFFFFF' } };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1D3A6D' } };
            cell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: false };
            cell.border = {
                top:    { style: 'thin', color: { argb: 'FF0F254A' } },
                bottom: { style: 'medium', color: { argb: 'FFF59E0B' } },
                left:   { style: 'thin', color: { argb: 'FF2E4E87' } },
                right:  { style: 'thin', color: { argb: 'FF2E4E87' } }
            };
        });

        var thinBorder = {
            top:    { style: 'thin', color: { argb: 'FFE2E8F0' } },
            bottom: { style: 'thin', color: { argb: 'FFE2E8F0' } },
            left:   { style: 'thin', color: { argb: 'FFE2E8F0' } },
            right:  { style: 'thin', color: { argb: 'FFE2E8F0' } }
        };

        var totalMn = 0;
        var totalMe = 0;
        var totalInteres = 0;
        var totalSaldo = 0;

        (filas || []).forEach(function (item, idx) {
            var sMn = Number(item.EXCEL_SALDO_MN || 0);
            var sMe = Number(item.EXCEL_SALDO_ME || 0);
            var sIn = Number(item.EXCEL_INTERES || 0);
            var sTo = Number(item.EXCEL_TOTAL_SALDO || 0);

            totalMn += sMn;
            totalMe += sMe;
            totalInteres += sIn;
            totalSaldo += sTo;

            var r = ws.addRow([
                item.NOM_CLIENTE || '',
                item.CONTRATO || '',
                item.Centro || '',
                Number(item.Tcambio || 0),
                item.FecDocumento || item.FecDocumento_Emis || '',
                item.TipoDocumento || '',
                item.NroDocumento || '',
                item.DOCS || '',
                Number(item.diasTranscurridos || 0),
                item.SIM_MONEDA || '',
                item.JEFE_VENTA || '',
                item.TIPO_CONTRATO || '',
                Number(item.TOT_DOC || 0),
                sMn,
                sMe,
                sIn,
                sTo,
                item.idDocumento || ''
            ]);

            r.height = 20;
            var esPar = (idx % 2 === 1);

            r.eachCell({ includeEmpty: true }, function (cell, colNumber) {
                cell.font = { name: 'Calibri', size: 10, color: { argb: 'FF0F172A' } };
                cell.border = thinBorder;
                if (esPar) {
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
                }
                if (colNumber === 4 || (colNumber >= 13 && colNumber <= 17)) {
                    cell.alignment = { vertical: 'middle', horizontal: 'right' };
                    cell.numFmt = '#,##0.00';
                } else if (colNumber === 5 || colNumber === 10) {
                    cell.alignment = { vertical: 'middle', horizontal: 'center' };
                } else if (colNumber === 9) {
                    cell.alignment = { vertical: 'middle', horizontal: 'right' };
                } else {
                    cell.alignment = { vertical: 'middle', horizontal: 'left' };
                }
            });
        });

        // Fila de totales (misma estructura de meta)
        var footRow = ws.addRow([
            'Total', '', '', '', '', '', '', '', '', '', '', '', '',
            Number(totalMn.toFixed(2)),
            Number(totalMe.toFixed(2)),
            Number(totalInteres.toFixed(2)),
            Number(totalSaldo.toFixed(2)),
            ''
        ]);
        ws.mergeCells(footRow.number, 1, footRow.number, 13);
        footRow.height = 22;
        footRow.eachCell({ includeEmpty: true }, function (cell, colNumber) {
            cell.font = { name: 'Calibri', size: 10.5, bold: true, color: { argb: 'FFFFFFFF' } };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1D3A6D' } };
            cell.border = {
                top:    { style: 'medium', color: { argb: 'FFF59E0B' } },
                bottom: { style: 'thin', color: { argb: 'FF0F254A' } },
                left:   { style: 'thin', color: { argb: 'FF2E4E87' } },
                right:  { style: 'thin', color: { argb: 'FF2E4E87' } }
            };
            if (colNumber >= 14 && colNumber <= 17) {
                cell.alignment = { vertical: 'middle', horizontal: 'right' };
                cell.numFmt = '#,##0.00';
            } else {
                cell.alignment = { vertical: 'middle', horizontal: 'center' };
            }
        });

        widths.forEach(function (w, i) { ws.getColumn(i + 1).width = w; });
        ws.autoFilter = { from: { row: 1, column: 1 }, to: { row: 1, column: headers.length } };
    }

    function ejecutarDescargaExcel() {
        if (typeof ExcelJS === 'undefined') {
            sicToast('No se pudo cargar el generador ExcelJS.', 'error');
            return;
        }

        abrircargando('Generando archivo Excel (.xlsx)…');

        setTimeout(function () {
            try {
                var wb = new ExcelJS.Workbook();
                wb.creator = 'SIC - Sistema Integral Contable';
                wb.created = new Date();

                llenarHojaExcelSaldos(wb, 'CxC Terceros', datosUltimoReporte.cxc_terceros);
                llenarHojaExcelSaldos(wb, 'CxC Relacionadas', datosUltimoReporte.cxc_relacionadas);
                llenarHojaExcelSaldos(wb, 'CxP Terceros', datosUltimoReporte.cxp_terceros);
                llenarHojaExcelSaldos(wb, 'CxP Relacionadas', datosUltimoReporte.cxp_relacionadas);

                var empresa = ($root.attr('data-empresa') || 'EMPRESA').replace(/[^a-zA-Z0-9_\- ]/g, '').trim();
                var fecha = ($('#endDate').val() || '').replace(/-/g, '');
                var archivo = 'Reporte-Cuentas-Saldo-' + empresa + (fecha ? '-' + fecha : '') + '.xlsx';

                wb.xlsx.writeBuffer().then(function (buffer) {
                    var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                    var url = window.URL.createObjectURL(blob);
                    var a = document.createElement('a');
                    a.href = url;
                    a.download = archivo;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    window.URL.revokeObjectURL(url);
                    cerrarcargando();
                    sicToast('Excel (.xlsx) generado correctamente');
                }).catch(function (err) {
                    cerrarcargando();
                    sicToast('Error al generar Excel: ' + (err.message || err), 'error');
                });
            } catch (err) {
                cerrarcargando();
                sicToast('Error al generar Excel: ' + (err.message || err), 'error');
            }
        }, 100);
    }

    $root.on('click', '.buscarccp', function (e) {
        e.preventDefault();
        consultarReporte(false);
    });

    $root.on('click', '.descargararchivo', function (e) {
        e.preventDefault();
        if (!sicValidarForm($form)) { return; }
        if (!yaConsultado) {
            consultarReporte(true);
            return;
        }
        ejecutarDescargaExcel();
    });
});
