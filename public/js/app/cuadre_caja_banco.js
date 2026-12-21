(function () {
    'use strict';

    function ruta(path) {
        return (window.baseUrl || '').replace(/\/$/, '') + path;
    }

    function fmtNum2(val) {
        return Number(val || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function fmtCellNum2(cell) {
        return fmtNum2(cell.getValue());
    }

    $(function () {
        // Página independiente /detalle-asiento-cuadre/{id}
        var $pageDet = $('#detalleAsientoCuadrePage');
        if ($pageDet.length) {
            var movs = [];
            try {
                movs = JSON.parse($('#tablaDetalleAsientoPage').attr('data-movimientos') || '[]');
            } catch (e) { movs = []; }

            var rows = movs.map(function (m, idx) {
                return {
                    nro: idx + 1,
                    TXT_CUENTA_CONTABLE: m.TXT_CUENTA_CONTABLE || '',
                    TXT_GLOSA: m.TXT_GLOSA || '',
                    CAN_DEBE_MN: Number(m.CAN_DEBE_MN || 0),
                    CAN_HABER_MN: Number(m.CAN_HABER_MN || 0),
                    CAN_DEBE_ME: Number(m.CAN_DEBE_ME || 0),
                    CAN_HABER_ME: Number(m.CAN_HABER_ME || 0)
                };
            });

            sicCrearTabla('#tablaDetalleAsientoPage', {
                layout: 'fitColumns',
                pagination: false,
                data: rows,
                columns: [
                    { title: '#',                field: 'nro',                 width: 55, hozAlign: 'center' },
                    { title: 'Cuenta Contable',  field: 'TXT_CUENTA_CONTABLE', minWidth: 130 },
                    { title: 'Glosa Movimiento', field: 'TXT_GLOSA',           minWidth: 240 },
                    { title: 'Debe MN',          field: 'CAN_DEBE_MN',         minWidth: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCellNum2, bottomCalc: 'sum', bottomCalcFormatter: fmtCellNum2 },
                    { title: 'Haber MN',         field: 'CAN_HABER_MN',        minWidth: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCellNum2, bottomCalc: 'sum', bottomCalcFormatter: fmtCellNum2 },
                    { title: 'Debe ME',          field: 'CAN_DEBE_ME',         minWidth: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCellNum2, bottomCalc: 'sum', bottomCalcFormatter: fmtCellNum2 },
                    { title: 'Haber ME',         field: 'CAN_HABER_ME',        minWidth: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCellNum2, bottomCalc: 'sum', bottomCalcFormatter: fmtCellNum2 }
                ]
            });

            $pageDet.on('click', '.btn-cerrar-pestana', function () {
                window.close();
            });
            return;
        }

        var $root = $('#cuadreCajaBanco');
        if (!$root.length) { return; }

        var idopcion = $root.data('idopcion') || $('#idopcion').val();
        var tabla = null;
        var lastPeriodoId = '';
        var lastCajaBancoId = '';
        var lastCuentaBanco = '';

        sicInitSelect2($root);

        tabla = sicCrearTabla('#tablaCuadreCajaBanco', {
            data: [],
            placeholder: 'Seleccione un periodo y una caja/banco, luego presione Buscar.',
            columns: [
                { title: '#',                   field: 'nro',                 width: 55, hozAlign: 'center' },
                { title: 'FECHA',               field: 'fecha',               width: 100, hozAlign: 'center' },
                {
                    title: 'TIPO',
                    field: 'tipo',
                    width: 105,
                    hozAlign: 'center',
                    formatter: function (cell) {
                        var v = cell.getValue();
                        var cls = v === 'INGRESO' ? 'bg-success' : 'bg-danger';
                        return '<span class="badge ' + cls + '">' + v + '</span>';
                    }
                },
                { title: 'CÓD. OPERACIÓN',      field: 'COD_OPERACION_CAJA',  minWidth: 130, hozAlign: 'center' },
                { title: 'N° VOUCHER',          field: 'NRO_VOUCHER',         width: 110, hozAlign: 'center' },
                { title: 'ITEM MOVIMIENTO',     field: 'TXT_ITEM_MOVIMIENTO', minWidth: 160 },
                { title: 'GLOSA / DESCRIPCIÓN', field: 'TXT_GLOSA',           minWidth: 220 },
                { title: 'MONTO OP.',           field: 'monto_op',            width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCellNum2, bottomCalc: 'sum', bottomCalcFormatter: fmtCellNum2 },
                {
                    title: 'ASIENTO CTBLE.',
                    field: 'asiento_estado',
                    minWidth: 135,
                    hozAlign: 'center',
                    formatter: function (cell) {
                        var d = cell.getRow().getData();
                        if (d.COD_ASIENTO) {
                            return '<span class="badge bg-primary">' + d.COD_ASIENTO + '</span>';
                        }
                        if (d.ESTADO_VALIDACION === 'SIN_ASIENTO_CON_MODELO') {
                            return '<span class="badge bg-danger">PENDIENTE</span>';
                        }
                        return '<span class="badge bg-warning text-dark">SIN MODELO</span>';
                    }
                },
                { title: 'MONTO AST.',          field: 'monto_ast',           width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCellNum2, bottomCalc: 'sum', bottomCalcFormatter: fmtCellNum2 },
                {
                    title: 'DIFERENCIA',
                    field: 'DIFERENCIA',
                    width: 110,
                    hozAlign: 'right',
                    cssClass: 'sic-num',
                    formatter: function (cell) {
                        var num = Number(cell.getValue() || 0);
                        var cls = Math.abs(num) < 0.01 ? 'text-success fw-bold' : 'text-danger fw-bold';
                        return '<span class="' + cls + '">' + fmtNum2(num) + '</span>';
                    },
                    bottomCalc: 'sum',
                    bottomCalcFormatter: fmtCellNum2
                },
                {
                    title: 'ACCIÓN',
                    field: 'accion',
                    width: 110,
                    hozAlign: 'center',
                    headerSort: false,
                    download: false,
                    formatter: function (cell) {
                        var d = cell.getRow().getData();
                        if (d.COD_ASIENTO) {
                            return '<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 btn_ver_asiento" data-id="' + d.COD_ASIENTO + '" title="Ver Asiento"><i class="bi bi-eye"></i></button>';
                        }
                        if (d.ESTADO_VALIDACION === 'SIN_ASIENTO_CON_MODELO') {
                            return '<button type="button" class="btn btn-primary btn-sm py-0 px-2 btn_generar_asiento_individual" data-op="' + d.COD_OPERACION_CAJA + '" title="Generar Asiento"><i class="bi bi-play-fill"></i> Generar</button>';
                        }
                        return '<span class="text-muted small">Configurar</span>';
                    }
                }
            ],
            rowFormatter: function (row) {
                var est = row.getData().ESTADO_VALIDACION;
                var el = row.getElement();
                el.classList.remove('sic-row-error', 'sic-row-diferencia');
                if (est === 'SIN_ASIENTO_CON_MODELO' || est === 'SIN_ASIENTO_SIN_MODELO') {
                    el.classList.add('sic-row-error');
                } else if (est === 'DIFERENCIA') {
                    el.classList.add('sic-row-diferencia');
                }
            },
            onDblClick: function (data) {
                if (data && data.COD_ASIENTO) {
                    abrirDetalleAsiento(data.COD_ASIENTO, data.cuenta_banco || lastCuentaBanco);
                }
            }
        });

        function actualizarComboCajaBanco(periodoId) {
            var $sel = $('#caja_banco_id');
            if (!periodoId) {
                $sel.empty().append('<option value="">SELECCIONE OPCION</option>').val('').trigger('change');
                return;
            }
            sicAjaxPost('/ajax-combo-caja-banco-periodo', {
                _token: $('#token').val(),
                periodo_id: periodoId
            }, {
                mensaje: 'Cargando cajas y bancos…',
                onSuccess: function (res) {
                    var data = (res && res.data) ? res.data : {};
                    $sel.empty().append($('<option>', { value: '', text: 'SELECCIONE OPCION' }));
                    Object.keys(data).forEach(function (k) {
                        if (k === '') { return; }
                        $sel.append($('<option>', { value: k, text: data[k] }));
                    });
                    $sel.val('').trigger('change');
                }
            });
        }

        function pintarResumen(r) {
            $('#ccbBancoNombre').text('Conciliación y Cuadre de Saldos: ' + (r.banco_nombre || ''));
            if (r.cuenta_banco) {
                $('#ccbCuentaBanco').removeClass('bg-danger text-white').addClass('bg-info text-dark').text('Cta. Contable: ' + r.cuenta_banco);
            } else {
                $('#ccbCuentaBanco').removeClass('bg-info text-dark').addClass('bg-danger text-white').text('SIN CUENTA CONTABLE ASOCIADA');
            }
            $('#ccbPeriodoInfo').text('Periodo: ' + (r.periodo_nombre || '') + ' (' + (r.periodo_rango || '') + ')');

            if (r.es_cuadrado) {
                $('#ccbEstadoBadge').html('<span class="badge bg-success fs-6 px-3 py-2"><i class="bi bi-check-circle me-1"></i>SALDO CUADRADO EXACTO</span>');
            } else {
                $('#ccbEstadoBadge').html('<span class="badge bg-danger fs-6 px-3 py-2"><i class="bi bi-exclamation-circle me-1"></i>DESCUADRE: S/ ' + fmtNum2(Math.abs(r.dif_saldo_fin || 0)) + '</span>');
            }

            $('#ccbFecIni').text('al ' + (r.fecha_saldo_ini || ''));
            $('#ccbSaldoIniOp').text(fmtNum2(r.saldo_ini_op));
            $('#ccbSaldoIniCt').text(fmtNum2(r.saldo_ini_ct));
            $('#ccbDifIni').text(fmtNum2(r.dif_saldo_ini))
                .toggleClass('text-success', Math.abs(r.dif_saldo_ini) < 0.01)
                .toggleClass('text-danger', Math.abs(r.dif_saldo_ini) >= 0.01);

            $('#ccbIngOp').text(fmtNum2(r.tot_ingreso_op));
            $('#ccbDebCt').text(fmtNum2(r.tot_debe_ct));
            $('#ccbDifIng').text(fmtNum2(r.dif_ingreso))
                .toggleClass('text-success', Math.abs(r.dif_ingreso) < 0.01)
                .toggleClass('text-danger', Math.abs(r.dif_ingreso) >= 0.01);

            $('#ccbEgrOp').text(fmtNum2(r.tot_egreso_op));
            $('#ccbHabCt').text(fmtNum2(r.tot_haber_ct));
            $('#ccbDifEgr').text(fmtNum2(r.dif_egreso))
                .toggleClass('text-success', Math.abs(r.dif_egreso) < 0.01)
                .toggleClass('text-danger', Math.abs(r.dif_egreso) >= 0.01);

            $('#ccbSaldoFinOp').text(fmtNum2(r.saldo_fin_op));
            $('#ccbSaldoFinCt').text(fmtNum2(r.saldo_fin_ct));
            $('#ccbDifFin').text(fmtNum2(r.dif_saldo_fin))
                .toggleClass('text-success', r.es_cuadrado)
                .toggleClass('text-danger', !r.es_cuadrado);

            $('#ccbKpiTotal').text(r.cant_total || 0);
            $('#ccbKpiConAsiento').text(r.cant_con_asiento || 0);
            $('#ccbKpiSinAsiento').text(r.cant_sin_asiento || 0);
            $('#ccbKpiSinModelo').text(r.cant_sin_modelo || 0);

            $('#countFusionCcb').text(r.cant_total || 0);
            $('#ccbCntTodos').text(r.cant_total || 0);
            $('#ccbCntSinAsiento').text(r.cant_sin_asiento || 0);
            $('#ccbCntDiferencia').text(r.cant_diferencia || 0);
            $('#ccbCntCuadrados').text(r.cant_cuadrados || 0);

            if ((r.cant_sin_asiento || 0) > 0) {
                $('#ccbLoteCant').text(r.cant_sin_asiento);
                $('#btnGenerarLoteCcb').removeClass('d-none');
            } else {
                $('#btnGenerarLoteCcb').addClass('d-none');
            }

            $('#resumenCuadreCajaBanco').removeClass('d-none');
        }

        function buscarCuadre() {
            var $form = $('#formCuadreCajaBanco');
            if (!sicValidarForm($form)) { return; }

            lastPeriodoId = $('#periodo_id').val();
            lastCajaBancoId = $('#caja_banco_id').val();

            sicAjaxPost('/ajax-lista-cuadre-caja-banco', {
                _token: $('#token').val(),
                periodo_id: lastPeriodoId,
                caja_banco_id: lastCajaBancoId,
                idopcion: idopcion
            }, {
                mensaje: 'Consultando cuadre de caja y banco…',
                onSuccess: function (res) {
                    if (!res || !res.success) {
                        sicToast((res && res.message) || 'Error al buscar.', 'error');
                        return;
                    }
                    lastCuentaBanco = (res.resumen && res.resumen.cuenta_banco) || '';
                    pintarResumen(res.resumen || {});
                    tabla.clearFilter();
                    tabla.setData(res.operaciones || []);
                    $('.btn_filtro_estado').removeClass('sic-btn-primary active').addClass('sic-btn-soft');
                    $('.btn_filtro_estado[data-filtro="todos"]').removeClass('sic-btn-soft').addClass('sic-btn-primary active');
                    sicToast('Cuadre cargado correctamente');
                }
            });
        }

        function abrirDetalleAsiento(codAsiento, cuentaBanco) {
            sicAjaxPost('/ajax-modal-detalle-asiento-cuadre', {
                _token: $('#token').val(),
                cod_asiento: codAsiento,
                cuenta_banco: cuentaBanco,
                periodo_id: lastPeriodoId || $('#periodo_id').val()
            }, {
                mensaje: 'Cargando detalle del asiento…',
                onSuccess: function (res) {
                    if (!res || !res.success) {
                        sicToast((res && res.message) || 'No se pudo cargar el detalle.', 'error');
                        return;
                    }
                    $('#detalleAsientoCuadre').html(res.html || '');
                    var tabEl = document.getElementById('tabBtnDetalleCcb');
                    if (tabEl && window.bootstrap) {
                        bootstrap.Tab.getOrCreateInstance(tabEl).show();
                    }
                }
            });
        }

        $root.on('change', '#periodo_id', function () {
            actualizarComboCajaBanco($(this).val());
        });

        $root.on('click', '.buscarcuadrecajebanco', function () {
            buscarCuadre();
        });

        $root.on('click', '.limpiarcuadrecajebanco', function () {
            $('#resumenCuadreCajaBanco').addClass('d-none');
            $('#countFusionCcb').text('0');
            if (tabla) { tabla.setData([]); }
        });

        $root.on('click', '.btn_filtro_estado', function () {
            var filtro = $(this).data('filtro');
            $('.btn_filtro_estado').removeClass('sic-btn-primary active').addClass('sic-btn-soft');
            $(this).removeClass('sic-btn-soft').addClass('sic-btn-primary active');

            if (!tabla) { return; }
            tabla.clearFilter();
            if (filtro === 'sin_asiento') {
                tabla.setFilter(function (d) {
                    return d.ESTADO_VALIDACION === 'SIN_ASIENTO_CON_MODELO' || d.ESTADO_VALIDACION === 'SIN_ASIENTO_SIN_MODELO';
                });
            } else if (filtro === 'diferencia') {
                tabla.setFilter(function (d) {
                    return Math.abs(Number(d.DIFERENCIA || 0)) > 0.01;
                });
            } else if (filtro === 'cuadrados') {
                tabla.setFilter(function (d) {
                    return d.ESTADO_VALIDACION === 'CUADRADO';
                });
            }
        });

        $root.on('click', '.btn_ver_asiento', function (e) {
            e.stopPropagation();
            var codAsiento = $(this).data('id');
            if (codAsiento) {
                abrirDetalleAsiento(codAsiento, lastCuentaBanco);
            }
        });

        $root.on('click', '.btn_generar_asiento_individual', function (e) {
            e.stopPropagation();
            var $btn = $(this);
            var codOp = $btn.data('op');
            sicConfirmar({
                title: '¿Generar asiento contable?',
                text: 'Se generará el asiento contable para la operación ' + codOp + '.',
                confirmText: 'Sí, generar'
            }, function () {
                sicAjaxPost('/ajax-generar-asiento-cuadre-cajabanco', {
                    _token: $('#token').val(),
                    idopcion: idopcion,
                    cod_operacion: codOp,
                    periodo_id: lastPeriodoId || $('#periodo_id').val()
                }, {
                    mensaje: 'Generando asiento contable…',
                    btn: $btn,
                    onSuccess: function (res) {
                        sicToast((res && res.message) || 'Proceso completado.', (res && res.success) ? 'success' : 'warning');
                        if (res && res.success) {
                            buscarCuadre();
                        }
                    }
                });
            });
        });

        $root.on('click', '.btn_generar_lote_pendientes', function () {
            var $btn = $(this);
            sicConfirmar({
                title: '¿Generar asientos pendientes en lote?',
                text: 'Se generarán automáticamente los asientos contables para todos los movimientos pendientes de este periodo.',
                confirmText: 'Sí, generar en lote'
            }, function () {
                sicAjaxPost('/ajax-generar-asientos-pendientes-lote', {
                    _token: $('#token').val(),
                    idopcion: idopcion,
                    periodo_id: lastPeriodoId || $('#periodo_id').val(),
                    caja_banco_id: lastCajaBancoId || $('#caja_banco_id').val()
                }, {
                    mensaje: 'Generando asientos pendientes en lote…',
                    btn: $btn,
                    onSuccess: function (res) {
                        sicToast((res && res.message) || 'Lote procesado.', (res && res.success) ? 'success' : 'warning');
                        if (res && res.success) {
                            buscarCuadre();
                        }
                    }
                });
            });
        });

        $root.on('click', '.btn_exportar_excel_cuadre', function () {
            if (!tabla) { return; }
            sicDescargarExcel(tabla, 'CUADRE_CAJA_BANCO_' + (lastCuentaBanco || 'REPORTE'), 'Cuadre Caja Banco');
        });

        $root.on('click', '.btn-guardar-cuenta-cuadre', function () {
            var $btn = $(this);
            var codMov = $btn.data('mov');
            var $sel = $btn.closest('td').find('.sel-cuenta-cuadre');
            var cuentaId = $sel.val();

            if (!cuentaId) {
                sicToast('Seleccione una cuenta contable.', 'warning');
                return;
            }

            sicConfirmar({
                title: '¿Actualizar cuenta contable?',
                text: 'Se modificará la cuenta contable del movimiento seleccionado.',
                confirmText: 'Sí, actualizar'
            }, function () {
                sicAjaxPost('/ajax-guardar-cambio-cuenta-cuadre', {
                    _token: $('#token').val(),
                    idopcion: idopcion,
                    cod_movimiento: codMov,
                    cuenta_id: cuentaId
                }, {
                    mensaje: 'Actualizando cuenta contable…',
                    btn: $btn,
                    onSuccess: function (res) {
                        if (res && res.success) {
                            sicToast(res.message || 'Cuenta actualizada correctamente.');
                            buscarCuadre();
                        } else {
                            sicToast((res && res.message) || 'No se pudo actualizar.', 'error');
                        }
                    }
                });
            });
        });
    });
})();
