/**
 * Módulo: Validación de Comisiones Bancarias y Generación de Asientos
 */
(function () {
    'use strict';

    $(function () {
        var $root = $('#validacionComisiones');
        if (!$root.length) { return; }

        sicInitSelect2($root);

        var tablaComisiones = null;
        var defaultFechaIni = $('#fecha_inicio').val();
        var defaultFechaFin = $('#fecha_fin').val();

        function fmtNum(val) {
            var n = parseFloat(val);
            if (isNaN(n)) { n = 0; }
            return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function fmtInt(val) {
            var n = parseInt(val || 0, 10);
            return isNaN(n) ? '0' : n.toLocaleString('en-US');
        }

        function escHtml(str) {
            return $('<span>').text(str === null || str === undefined ? '' : String(str)).html();
        }

        function fmtFecha(val) {
            if (!val) { return ''; }
            var s = String(val).substring(0, 10);
            var p = s.split('-');
            if (p.length === 3) { return p[2] + '/' + p[1] + '/' + p[0]; }
            return s;
        }

        // ── Render de 6 tarjetas KPI y barra de lote ────────────────────────
        function renderKpis(kpi, totalFilas) {
            kpi = kpi || {};
            $('#kpiComTotal').text(fmtInt(kpi.total_comprobantes));
            $('#kpiComTotalMonto').text(fmtNum(kpi.total_monto));

            $('#kpiComOk').text(fmtInt(kpi.total_con_asiento));
            $('#kpiComOkMonto').text(fmtNum(kpi.monto_con_asiento));

            $('#kpiComSinAst').text(fmtInt(kpi.total_sin_asiento_regular));
            $('#kpiComSinAstMonto').text(fmtNum(kpi.monto_sin_asiento_regular));

            $('#kpiComScotiaPura').text(fmtInt(kpi.total_scotiabank_pura));
            $('#kpiComScotiaPuraMonto').text(fmtNum(kpi.monto_scotiabank_pura));

            $('#kpiComScotiaMixto').text(fmtInt(kpi.total_scotiabank_mixto));
            $('#kpiComScotiaMixtoMonto').text(fmtNum(kpi.monto_scotiabank_mixto));

            var dupl = parseInt(kpi.total_duplicados || 0, 10);
            var desc = parseInt(kpi.total_descuadrados || 0, 10);
            $('#kpiComDescDupl').text(fmtInt(dupl + desc));
            $('#kpiComDupl').text(fmtInt(dupl));
            $('#kpiComDesc').text(fmtInt(desc));

            $('#cntComisionesAnalizadas').text(fmtInt(totalFilas));

            var pendientesMasivo = parseInt(kpi.total_sin_asiento_regular || 0, 10)
                + parseInt(kpi.total_scotiabank_pura || 0, 10);
            $('#cntPendientesMasivo').text(fmtInt(pendientesMasivo));
            $('#wrapBtnMasivoComisiones').toggleClass('d-none', pendientesMasivo <= 0);
        }

        // ── Tabulator (10 columnas exactas en el mismo orden de meta) ───────
        function renderTabla(rows) {
            var dataNorm = (rows || []).map(function (r, idx) {
                var serie = String(r.SERIE || '').trim();
                var numero = String(r.NUMERO || '').trim();
                return $.extend({}, r, {
                    _num: idx + 1,
                    SERIE_NUM: serie + (numero ? ('-' + numero) : ''),
                    TOTAL_VENTA_ORIG: parseFloat(r.TOTAL_VENTA_ORIG || 0),
                    CAN_TOTAL_DEBE: parseFloat(r.CAN_TOTAL_DEBE || 0)
                });
            });

            var cols = [
                { title: '#', field: '_num', width: 48, minWidth: 44, hozAlign: 'center', sorter: 'number' },
                {
                    title: 'SERIE-NÚMERO', field: 'SERIE_NUM', width: 145, minWidth: 130, hozAlign: 'center', headerFilter: 'input',
                    variableHeight: true,
                    formatter: function (cell) {
                        var d = cell.getRow().getData() || {};
                        return '<div class="fw-bold" style="color:#1d3a6d;">' + escHtml(d.SERIE_NUM) + '</div>' +
                               '<div class="text-muted" style="font-size:10.5px;">ID: ' + escHtml(d.ID_DOCUMENTO) + '</div>';
                    }
                },
                {
                    title: 'FECHA', field: 'FEC_VENTA', width: 92, minWidth: 85, hozAlign: 'center', headerFilter: 'input',
                    formatter: function (cell) { return fmtFecha(cell.getValue()); }
                },
                {
                    title: 'BANCO / PROVEEDOR', field: 'RZ_PROVEEDOR', widthGrow: 2.2, minWidth: 185, headerFilter: 'input',
                    variableHeight: true,
                    formatter: function (cell) {
                        var d = cell.getRow().getData() || {};
                        var esScotia = parseInt(d.ES_SCOTIABANK || 0, 10) === 1;
                        return '<div class="fw-semibold text-dark" style="white-space:normal;line-height:1.25;">' + escHtml(d.RZ_PROVEEDOR) + '</div>' +
                               '<div class="text-muted" style="font-size:10.5px;">RUC: ' + escHtml(d.RUC_PROVEEDOR) +
                               (esScotia ? ' <span class="badge ms-1" style="background:#6a1b9a;font-size:9.5px;">SCOTIABANK</span>' : '') +
                               '</div>';
                    }
                },
                {
                    title: 'MONEDA', field: 'MONEDA', width: 85, minWidth: 80, hozAlign: 'center', headerFilter: 'input',
                    formatter: function (cell) {
                        var m = String(cell.getValue() || '').toUpperCase();
                        var esDol = m.indexOf('DOL') !== -1 || m.indexOf('USD') !== -1;
                        return esDol
                            ? '<span class="badge" style="background:#e3f2fd;color:#1565c0;border:1px solid #bbdefb;">DÓLARES</span>'
                            : '<span class="badge" style="background:#e8f5e9;color:#2e7d32;border:1px solid #c8e6c9;">SOLES</span>';
                    }
                },
                {
                    title: 'TOTAL FACTURA', field: 'TOTAL_VENTA_ORIG', width: 118, minWidth: 105, hozAlign: 'right', sorter: 'number', cssClass: 'sic-num',
                    formatter: function (cell) {
                        var d = cell.getRow().getData() || {};
                        var m = String(d.MONEDA || '').toUpperCase();
                        var sim = (m.indexOf('DOL') !== -1 || m.indexOf('USD') !== -1) ? '$ ' : 'S/ ';
                        return '<span class="fw-bold" style="color:#27ae60;">' + sim + fmtNum(cell.getValue()) + '</span>';
                    }
                },
                {
                    title: 'DETALLE DETECTADO', field: 'TIENE_LINEA_INTERES', width: 160, minWidth: 145, hozAlign: 'center',
                    variableHeight: true,
                    formatter: function (cell) {
                        var d = cell.getRow().getData() || {};
                        var esMixtoDet = parseInt(d.TIENE_LINEA_INTERES || 0, 10) === 1
                            || (parseInt(d.ES_SCOTIABANK || 0, 10) === 1 && String(d.SERIE || '').trim() === 'FE02');
                        if (esMixtoDet) {
                            var comSug = fmtNum(d.MONTO_COMISION_SUGERIDO || 0);
                            var intSug = fmtNum(d.MONTO_INTERES_SUGERIDO || 0);
                            return '<span class="badge" style="background:#fff3e0;color:#e65100;border:1px solid #ffe0b2;">Interés + Comisión</span>' +
                                   '<div class="text-muted mt-1" style="font-size:10px;white-space:normal;">Sug: Com. ' + comSug + ' | Int. ' + intSug + '</div>';
                        }
                        return '<span class="badge" style="background:#f1f8e9;color:#33691e;border:1px solid #dcedc8;">Solo Comisión</span>';
                    }
                },
                {
                    title: 'ASIENTO COMPRAS', field: 'COD_ASIENTO', width: 155, minWidth: 140, hozAlign: 'center', headerFilter: 'input',
                    variableHeight: true,
                    formatter: function (cell) {
                        var d = cell.getRow().getData() || {};
                        var cant = parseInt(d.CANT_ASIENTOS || 0, 10);
                        if (cant === 1) {
                            return '<a href="javascript:void(0);" class="btn-ver-asiento-comision badge bg-primary text-decoration-none" data-id="' + escHtml(d.ID_DOCUMENTO) + '" data-doc="' + escHtml(d.SERIE_NUM) + '">' +
                                   escHtml(d.COD_ASIENTO) + '</a>' +
                                   '<div class="text-muted mt-1" style="font-size:10px;">Nro: ' + escHtml(d.NRO_ASIENTO || '-') + ' | S/ ' + fmtNum(d.CAN_TOTAL_DEBE) + '</div>';
                        }
                        if (cant > 1) {
                            return '<span class="badge bg-danger">' + cant + ' DUPLICADOS</span>';
                        }
                        return '<span class="badge" style="background:#f8d7da;color:#721c24;border:1px solid #f5c6cb;">SIN ASIENTO</span>';
                    }
                },
                {
                    title: 'ESTADO / DIAGNÓSTICO', field: 'ESTADO_VALIDACION', width: 155, minWidth: 140, hozAlign: 'center', headerFilter: 'input',
                    variableHeight: true,
                    formatter: function (cell) {
                        var d = cell.getRow().getData() || {};
                        var est = String(d.ESTADO_VALIDACION || '').toUpperCase();
                        var msg = escHtml(d.MENSAJE_DIAGNOSTICO || '');
                        if (est === 'CON_ASIENTO_OK') {
                            return '<span class="badge bg-success" title="' + msg + '">CORRECTO</span>';
                        }
                        if (est === 'SCOTIABANK_MIXTO_OBSERVADO') {
                            return '<span class="badge" style="background:#6a1b9a;" title="' + msg + '">SCOTIABANK MIXTO</span>' +
                                   '<div class="text-muted" style="font-size:10px;">Requiere desglose manual</div>';
                        }
                        if (est === 'SCOTIABANK_PURA_PENDIENTE') {
                            return '<span class="badge" style="background:#0277bd;" title="' + msg + '">SCOTIABANK PURA</span>' +
                                   '<div class="text-muted" style="font-size:10px;">Lista para generar</div>';
                        }
                        if (est === 'SIN_ASIENTO_REGULAR') {
                            return '<span class="badge bg-danger" title="' + msg + '">SIN ASIENTO</span>' +
                                   '<div class="text-muted" style="font-size:10px;">Pendiente de generar</div>';
                        }
                        if (est === 'DUPLICADO') {
                            return '<span class="badge bg-warning text-dark" title="' + msg + '">DUPLICADO</span>';
                        }
                        return '<span class="badge" style="background:#d35400;" title="' + msg + '">DESCUADRADO</span>';
                    }
                },
                {
                    title: 'ACCIONES', field: '_acciones', width: 130, minWidth: 120, hozAlign: 'center', headerSort: false, download: false,
                    formatter: function (cell) {
                        var d = cell.getRow().getData() || {};
                        var cant = parseInt(d.CANT_ASIENTOS || 0, 10);
                        var est = String(d.ESTADO_VALIDACION || '').toUpperCase();
                        var idDoc = escHtml(d.ID_DOCUMENTO);
                        var serieNum = escHtml(d.SERIE_NUM);
                        var html = '<div class="d-inline-flex gap-1">';

                        if (cant > 0) {
                            html += '<button type="button" class="btn btn-xs btn-outline-primary btn-ver-asiento-comision py-0 px-2" data-id="' + idDoc + '" data-doc="' + serieNum + '" title="Ver Detalle de Asientos">' +
                                    '<i class="ri-eye-line"></i></button>';
                        }
                        if (est === 'SCOTIABANK_MIXTO_OBSERVADO') {
                            html += '<button type="button" class="btn btn-xs btn-primary btn-resolver-scotiabank py-0 px-2" data-id="' + idDoc + '" data-doc="' + serieNum + '" title="Resolver Scotiabank Mixto">' +
                                    '<i class="ri-calculator-line me-1"></i>Resolver</button>';
                        } else if (est === 'SIN_ASIENTO_REGULAR' || est === 'SCOTIABANK_PURA_PENDIENTE') {
                            html += '<button type="button" class="btn btn-xs btn-success btn-generar-comision-ind py-0 px-2" data-id="' + idDoc + '" data-doc="' + serieNum + '" title="Generar Asiento">' +
                                    '<i class="ri-flashlight-line me-1"></i>Generar</button>';
                        }

                        html += '</div>';
                        return html;
                    }
                }
            ];

            if (tablaComisiones) {
                tablaComisiones.replaceData(dataNorm).then(function () {
                    tablaComisiones.setSort([
                        { column: 'SERIE_NUM', dir: 'desc' },
                        { column: 'FEC_VENTA', dir: 'desc' }
                    ]);
                });
            } else {
                tablaComisiones = sicCrearTabla('#tblValidacionComisiones', {
                    data: dataNorm,
                    columns: cols,
                    initialSort: [
                        { column: 'SERIE_NUM', dir: 'desc' },
                        { column: 'FEC_VENTA', dir: 'desc' }
                    ],
                    pagination: true,
                    paginationSize: 25,
                    paginationSizeSelector: [10, 25, 50, 100, true],
                    height: '62vh',
                    layout: 'fitColumns',
                    placeholder: 'No se encontraron comprobantes de comisión para los filtros seleccionados.',
                    rowFormatter: function (row) {
                        var d = row.getData() || {};
                        var est = String(d.ESTADO_VALIDACION || '').toUpperCase();
                        if (est === 'SCOTIABANK_MIXTO_OBSERVADO') {
                            row.getElement().classList.add('sic-fila-scotiabank');
                        } else if (est !== 'CON_ASIENTO_OK') {
                            row.getElement().classList.add('sic-fila-inconsistente');
                        }
                    }
                });
            }
        }

        // ── Buscar / Validar Comisiones ─────────────────────────────────────
        function buscarComisiones() {
            var fechaIni = $('#fecha_inicio').val();
            var fechaFin = $('#fecha_fin').val();

            if (!fechaIni || !fechaFin) {
                sicToast('Seleccione el rango de fechas.', 'warning');
                return;
            }
            if (fechaIni > fechaFin) {
                sicToast('La Fecha Inicio no puede ser mayor que la Fecha Fin.', 'warning');
                return;
            }

            sicAjaxPost('/ajax-buscar-validacion-comisiones', {
                _token: $('#token').val(),
                fecha_inicio: fechaIni,
                fecha_fin: fechaFin,
                ruc_banco: $('#ruc_banco').val() || '',
                estado_validacion: $('#estado_validacion').val() || 'INCONSISTENCIAS'
            }, {
                mensaje: 'Validando comisiones bancarias y asientos contables...',
                btn: '#btnValidarComisiones',
                onSuccess: function (res) {
                    if (!res || !res.success) {
                        sicToast((res && res.message) || 'No se pudo completar la validación.', 'error');
                        return;
                    }
                    $('#estadoInicialComisiones').addClass('d-none');
                    $('#contenedorResultadosComisiones').removeClass('d-none');
                    $('#btnExcelComisiones').prop('disabled', false);

                    var lista = res.data || [];
                    renderKpis(res.kpi, lista.length);
                    renderTabla(lista);
                }
            });
        }

        $('#btnValidarComisiones').on('click', buscarComisiones);

        // ── Limpiar ─────────────────────────────────────────────────────────
        $('#btnLimpiarComisiones').on('click', function () {
            $('#fecha_inicio').val(defaultFechaIni);
            $('#fecha_fin').val(defaultFechaFin);
            $('#ruc_banco').val('').trigger('change');
            $('#estado_validacion').val('INCONSISTENCIAS').trigger('change');

            $('#contenedorResultadosComisiones').addClass('d-none');
            $('#estadoInicialComisiones').removeClass('d-none');
            $('#btnExcelComisiones').prop('disabled', true);
        });

        // ── Exportar Excel (.xlsx) ──────────────────────────────────────────
        $('#btnExcelComisiones').on('click', function () {
            if (!tablaComisiones) {
                sicToast('Primero ejecute la validación para exportar.', 'warning');
                return;
            }
            sicDescargarExcel(tablaComisiones, 'VALIDACION_COMISIONES_BANCARIAS', 'Comisiones');
        });

        // ── Modal 1: Ver Detalle de Asientos ────────────────────────────────
        $root.on('click', '.btn-ver-asiento-comision', function () {
            var idDoc = $(this).data('id');
            var docLbl = $(this).data('doc') || idDoc;
            if (!idDoc) { return; }

            sicAjaxPost('/ajax-ver-detalle-asientos-comision', {
                _token: $('#token').val(),
                id_documento: idDoc
            }, {
                mensaje: 'Cargando detalle contable de ' + docLbl + '...',
                onSuccess: function (res) {
                    if (!res || !res.success) {
                        sicToast((res && res.message) || 'No se pudo cargar el detalle.', 'error');
                        return;
                    }
                    $('#modalComDetalleDoc').text(docLbl);
                    $('#modalDetalleAsientosComisionBody').html(res.html);
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetalleAsientosComision')).show();
                }
            });
        });

        // ── Generar Asiento Individual ──────────────────────────────────────
        $root.on('click', '.btn-generar-comision-ind', function () {
            var idDoc = $(this).data('id');
            var docLbl = $(this).data('doc') || idDoc;
            if (!idDoc) { return; }

            sicConfirmar({
                title: '¿Generar asiento de comisión?',
                text: 'Se generará el asiento contable para el comprobante ' + docLbl + '.',
                confirmText: 'Sí, generar'
            }, function () {
                sicAjaxPost('/ajax-generar-asiento-comision-individual', {
                    _token: $('#token').val(),
                    idopcion: $('#idopcion').val(),
                    id_documento: idDoc
                }, {
                    mensaje: 'Generando asiento contable...',
                    onSuccess: function (res) {
                        if (res && res.warning && res.es_mixto) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Scotiabank Mixto detectado',
                                text: res.message,
                                confirmButtonColor: '#1d3a6d'
                            });
                            return;
                        }
                        if (!res || !res.success) {
                            sicToast((res && res.message) || 'No se pudo generar el asiento.', 'error');
                            return;
                        }
                        sicToast(res.message || 'Asiento generado correctamente.');
                        buscarComisiones();
                    }
                });
            });
        });

        // ── Modal 2: Resolver Scotiabank Mixto ──────────────────────────────
        function verificarCuadreScotiabank() {
            var totalDoc = parseFloat($('#modal_scotia_total_doc').val() || 0);
            var sim      = $('#modal_scotia_simbolo').val() || 'S/ ';
            var com      = parseFloat($('#modal_scotia_comision').val() || 0) || 0;
            var inte     = parseFloat($('#modal_scotia_interes').val() || 0) || 0;
            var itf      = parseFloat($('#modal_scotia_itf').val() || 0) || 0;

            var suma = com + inte + itf;
            var dif  = suma - totalDoc;
            $('#lblSumaDebeScotia').text(sim + fmtNum(suma));

            var $lbl = $('#lblEstadoCuadreScotia');
            var $btn = $('#btnConfirmarScotiabankDesglose');

            if (Math.abs(dif) < 0.05) {
                $lbl.removeClass('text-danger').addClass('text-success')
                    .html('<i class="ri-checkbox-circle-line me-1"></i>CUADRADO PERFECTAMENTE');
                $btn.prop('disabled', false);
            } else {
                var textoDif = dif > 0
                    ? ('Sobra ' + sim + fmtNum(Math.abs(dif)))
                    : ('Falta ' + sim + fmtNum(Math.abs(dif)));
                $lbl.removeClass('text-success').addClass('text-danger')
                    .html('<i class="ri-error-warning-line me-1"></i>DESCUADRADO (' + textoDif + ')');
                $btn.prop('disabled', true);
            }
        }

        $root.on('click', '.btn-resolver-scotiabank', function () {
            var idDoc = $(this).data('id');
            var docLbl = $(this).data('doc') || idDoc;
            if (!idDoc) { return; }

            sicAjaxPost('/ajax-modal-resolver-scotiabank', {
                _token: $('#token').val(),
                id_documento: idDoc
            }, {
                mensaje: 'Cargando desglose Scotiabank para ' + docLbl + '...',
                onSuccess: function (res) {
                    if (!res || !res.success) {
                        sicToast((res && res.message) || 'No se pudo cargar el modal.', 'error');
                        return;
                    }
                    $('#modalScotiaDoc').text(docLbl);
                    $('#modalResolverScotiabankBody').html(res.html);
                    verificarCuadreScotiabank();
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalResolverScotiabank')).show();
                }
            });
        });

        $(document).on('input change', '#modalResolverScotiabank .input-calculo-scotia', verificarCuadreScotiabank);

        $(document).on('click', '#btnConfirmarScotiabankDesglose', function () {
            var $form = $('#formDesgloseScotiabank');
            if (!sicValidarForm($form)) { return; }

            var totalDoc = parseFloat($('#modal_scotia_total_doc').val() || 0);
            var com  = parseFloat($('#modal_scotia_comision').val() || 0) || 0;
            var inte = parseFloat($('#modal_scotia_interes').val() || 0) || 0;
            var itf  = parseFloat($('#modal_scotia_itf').val() || 0) || 0;

            if (Math.abs((com + inte + itf) - totalDoc) > 0.05) {
                sicToast('La suma del desglose debe coincidir con el total del documento.', 'warning');
                return;
            }

            sicConfirmar({
                title: '¿Generar asiento desglosado de Scotiabank?',
                text: 'Se generará el asiento contable con el desglose de Comisión, Interés e ITF ingresado.',
                confirmText: 'Sí, generar desglosado'
            }, function () {
                sicAjaxPost('/ajax-generar-asiento-scotiabank-desglosado', {
                    _token: $('#token').val(),
                    idopcion: $('#idopcion').val(),
                    id_documento: $('#modal_scotia_id_documento').val(),
                    monto_comision: com,
                    monto_interes: inte,
                    monto_itf: itf,
                    nro_cuenta_comision: $('#modal_scotia_cta_comision').val(),
                    nro_cuenta_interes: $('#modal_scotia_cta_interes').val(),
                    nro_cuenta_itf: $('#modal_scotia_cta_itf').val()
                }, {
                    mensaje: 'Generando asiento desglosado Scotiabank...',
                    btn: '#btnConfirmarScotiabankDesglose',
                    onSuccess: function (res) {
                        if (!res || !res.success) {
                            sicToast((res && res.message) || 'No se pudo generar el asiento desglosado.', 'error');
                            return;
                        }
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalResolverScotiabank')).hide();
                        sicToast(res.message || 'Asiento desglosado generado exitosamente.');
                        buscarComisiones();
                    }
                });
            });
        });

        // ── Generación Masiva de Comisiones ─────────────────────────────────
        $('#btnGenerarComisionesMasivo').on('click', function () {
            var cant = $('#cntPendientesMasivo').text();
            sicConfirmar({
                title: '¿Generar asientos de comisiones masivamente?',
                text: 'Se procesarán los ' + cant + ' comprobantes pendientes (regulares y Scotiabank comisión pura) del rango filtrado. Los documentos Scotiabank mixtos serán omitidos para resolución manual.',
                confirmText: 'Sí, generar masivo'
            }, function () {
                sicAjaxPost('/ajax-generar-asientos-comisiones-masivo', {
                    _token: $('#token').val(),
                    idopcion: $('#idopcion').val(),
                    fecha_inicio: $('#fecha_inicio').val(),
                    fecha_fin: $('#fecha_fin').val(),
                    ruc_banco: $('#ruc_banco').val() || '',
                    incluir_scotiabank_pura: 1
                }, {
                    mensaje: 'Generando asientos de comisiones masivamente...',
                    btn: '#btnGenerarComisionesMasivo',
                    onSuccess: function (res) {
                        if (!res || !res.success) {
                            sicToast((res && res.message) || 'Error en la generación masiva.', 'error');
                            return;
                        }
                        Swal.fire({
                            icon: 'success',
                            title: 'Proceso Masivo Completado',
                            text: res.message,
                            confirmButtonColor: '#1d3a6d'
                        });
                        buscarComisiones();
                    }
                });
            });
        });
    });
})();
