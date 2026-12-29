/**
 * Auditoría de Asientos Descuadrados, Compras Inactivas y TC SUNAT
 */
$(function () {
    'use strict';

    var $root = $('#auditoriaDescuadradosPage');
    if (!$root.length) { return; }

    sicInitSelect2($root);

    function fmtNum2(cell) {
        var n = parseFloat(cell.getValue() || 0);
        return isNaN(n) ? '0.00' : n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    var tablaDesc = sicCrearTabla('#tablaAdDesc', {
        data: [],
        layout: 'fitColumns',
        columns: [
            { title: 'CÓD. ASIENTO', field: 'COD_ASIENTO', width: 150 },
            { title: 'N° ASIENTO', field: 'NRO_ASIENTO', width: 115 },
            { title: 'FECHA', field: 'FEC_ASIENTO', width: 105, hozAlign: 'center' },
            { title: 'PERIODO', field: 'PERIODO_NOMBRE', width: 130 },
            { title: 'GLOSA', field: 'TXT_GLOSA', minWidth: 180, widthGrow: 2 },
            { title: 'TOTAL DEBE', field: 'TOTAL_DEBE', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
            { title: 'TOTAL HABER', field: 'TOTAL_HABER', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
            { title: 'DIFERENCIA', field: 'DIFERENCIA', width: 115, hozAlign: 'right', cssClass: 'sic-num text-danger fw-bold', formatter: fmtNum2 },
            {
                title: 'ACCIONES', field: 'COD_ASIENTO', width: 165, hozAlign: 'center', headerSort: false,
                formatter: function (cell) {
                    var r = cell.getRow().getData();
                    return '<div class="d-flex justify-content-center gap-1">' +
                        '<button type="button" class="btn btn-xs btn-primary js-ad-detalle" data-asiento="' + r.COD_ASIENTO + '">Regularizar</button>' +
                        '<button type="button" class="btn btn-xs btn-danger js-ad-anular" data-asiento="' + r.COD_ASIENTO + '">Anular</button>' +
                        '</div>';
                }
            }
        ]
    });

    var tablaComp = sicCrearTabla('#tablaAdComp', {
        data: [],
        layout: 'fitColumns',
        columns: [
            { title: 'CÓD. DOCUMENTO', field: 'COD_DOCUMENTO_CTBLE', width: 155 },
            { title: 'F. EMISIÓN', field: 'FEC_EMISION', width: 105, hozAlign: 'center' },
            { title: 'PERIODO', field: 'PERIODO_NOMBRE', width: 130 },
            { title: 'SERIE', field: 'NRO_SERIE', width: 85 },
            { title: 'NÚMERO', field: 'NRO_DOC', width: 110 },
            { title: 'PROVEEDOR', field: 'TXT_EMPR_EMISOR', width: 220 },
            { title: 'TOTAL', field: 'CAN_TOTAL', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
            { title: 'ASIENTO INACTIVO', field: 'ASIENTO_INACTIVO', width: 150 },
            {
                title: 'ACCIÓN', field: 'ASIENTO_INACTIVO', width: 120, hozAlign: 'center', headerSort: false,
                formatter: function (cell) {
                    var r = cell.getRow().getData();
                    return '<button type="button" class="btn btn-xs btn-success js-ad-reactivar" data-asiento="' + r.ASIENTO_INACTIVO + '">Reactivar</button>';
                }
            }
        ]
    });

    var tablaTc = sicCrearTabla('#tablaAdTc', {
        data: [],
        layout: 'fitColumns',
        columns: [
            { title: 'CÓD. ASIENTO', field: 'COD_ASIENTO', width: 150 },
            { title: 'FECHA', field: 'FEC_ASIENTO', width: 105, hozAlign: 'center' },
            { title: 'PERIODO', field: 'PERIODO_NOMBRE', width: 130 },
            { title: 'SERIE', field: 'NRO_SERIE', width: 85 },
            { title: 'NÚMERO', field: 'NRO_DOC', width: 110 },
            { title: 'GLOSA', field: 'TXT_GLOSA', minWidth: 180, widthGrow: 2 },
            { title: 'TC ASIENTO', field: 'TC_ASIENTO', width: 105, hozAlign: 'right', cssClass: 'sic-num' },
            { title: 'TC SUNAT', field: 'TC_SUNAT', width: 105, hozAlign: 'right', cssClass: 'sic-num fw-bold text-success' },
            { title: 'TOTAL DEBE', field: 'CAN_TOTAL_DEBE', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
            {
                title: 'ACCIÓN', field: 'COD_ASIENTO', width: 130, hozAlign: 'center', headerSort: false,
                formatter: function (cell) {
                    var r = cell.getRow().getData();
                    return '<button type="button" class="btn btn-xs btn-warning js-ad-recalc-tc" data-asiento="' + r.COD_ASIENTO + '" data-tc="' + r.TC_SUNAT + '">Recalcular TC</button>';
                }
            }
        ]
    });

    $('#tabsAuditoriaAD button[data-bs-toggle="tab"]').on('shown.bs.tab', function () {
        tablaDesc.redraw(true);
        tablaComp.redraw(true);
        tablaTc.redraw(true);
    });

    function getFiltros() {
        return {
            anio: $('#ad_anio').val() || '',
            mes_ini: $('#ad_mes_ini').val() || '1',
            mes_fin: $('#ad_mes_fin').val() || '12'
        };
    }

    function buscarTodo() {
        var f = getFiltros();
        if (!f.anio) { sicToast('Seleccione un año.', 'warning'); return; }

        sicAjaxPost(window.baseUrl + '/ajax-auditoria-asientos-descuadrados-buscar', f, {
            mensaje: 'Auditando asientos descuadrados…',
            btn: $('#btnBuscarAD'),
            onSuccess: function (res) {
                var d = res.data || [];
                $('#cntAdDesc').text(d.length);
                tablaDesc.setData(d);
            }
        });
        sicAjaxPost(window.baseUrl + '/ajax-auditoria-asientos-descuadrados-compras-sin-asiento', f, {
            onSuccess: function (res) {
                var d = res.data || [];
                $('#cntAdComp').text(d.length);
                tablaComp.setData(d);
            }
        });
        sicAjaxPost(window.baseUrl + '/ajax-auditoria-asientos-descuadrados-tc-diferente', f, {
            onSuccess: function (res) {
                var d = res.data || [];
                $('#cntAdTc').text(d.length);
                tablaTc.setData(d);
            }
        });
    }

    $('#btnBuscarAD').on('click', buscarTodo);

    function abrirDetalleAD(codAsiento) {
        sicAjaxPost(window.baseUrl + '/ajax-auditoria-asientos-descuadrados-detalle', {
            cod_asiento: codAsiento,
            anio: $('#ad_anio').val() || ''
        }, {
            mensaje: 'Cargando movimientos…',
            onSuccess: function (res) {
                $('#ad_reg_cod_asiento').val(codAsiento);
                $('#tituloModalAD').text('Regularizar Asiento ' + codAsiento);
                var html = '<div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead class="table-light"><tr><th>Línea</th><th>Cuenta</th><th>Glosa</th><th class="text-end">Debe MN</th><th class="text-end">Haber MN</th></tr></thead><tbody>';
                var sD = 0, sH = 0;
                (res.movimientos || []).forEach(function (m) {
                    var d = parseFloat(m.CAN_DEBE_MN || 0), h = parseFloat(m.CAN_HABER_MN || 0);
                    sD += d; sH += h;
                    html += '<tr><td>' + m.NRO_LINEA + '</td><td>' + m.TXT_CUENTA_CONTABLE + '</td><td>' + (m.TXT_GLOSA || '') + '</td><td class="text-end">' + d.toFixed(2) + '</td><td class="text-end">' + h.toFixed(2) + '</td></tr>';
                });
                html += '</tbody><tfoot><tr class="fw-bold table-light"><td colspan="3" class="text-end">TOTALES (Dif: ' + (sD - sH).toFixed(2) + ')</td><td class="text-end">' + sD.toFixed(2) + '</td><td class="text-end">' + sH.toFixed(2) + '</td></tr></tfoot></table></div>';
                $('#tablaMovsAD').html(html);

                var $sel = $('#ad_reg_cuenta').empty().append('<option value="">SELECCIONE CUENTA</option>');
                (res.cuentas || []).forEach(function (c) {
                    $sel.append($('<option>', { value: c.id, text: c.nro_cuenta + ' - ' + c.nombre, 'data-nro': c.nro_cuenta }));
                });
                var dif = Math.abs(sD - sH);
                $('#ad_reg_monto_mn').val(dif.toFixed(2));
                $('#ad_reg_tipo').val(sD > sH ? 'H' : 'D');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetalleAD')).show();
            }
        });
    }

    $('#tablaAdDesc').on('click', '.js-ad-detalle', function (e) {
        e.stopPropagation();
        abrirDetalleAD($(this).data('asiento'));
    });

    $('#btnAgregarLineaAD').on('click', function () {
        var cod = $('#ad_reg_cod_asiento').val();
        var ctaId = $('#ad_reg_cuenta').val();
        var nroCta = $('#ad_reg_cuenta option:selected').data('nro') || '';
        var montoMn = parseFloat($('#ad_reg_monto_mn').val() || '0');
        if (!ctaId || montoMn <= 0) { sicToast('Seleccione una cuenta e ingrese un monto mayor a 0.', 'warning'); return; }
        var $btn = $(this);
        sicConfirmar({ title: '¿Agregar Línea?', text: 'Se agregará una línea de regularización al asiento ' + cod + '.', confirmText: 'Sí, agregar' }, function () {
            sicAjaxPost(window.baseUrl + '/ajax-auditoria-asientos-descuadrados-agregar', {
                cod_asiento: cod,
                cuenta_id: ctaId,
                nro_cuenta: nroCta,
                tipo: $('#ad_reg_tipo').val(),
                monto_mn: montoMn,
                monto_me: $('#ad_reg_monto_me').val() || 0,
                glosa: $('#ad_reg_glosa').val() || 'REGULARIZACION DE ASIENTO'
            }, {
                mensaje: 'Guardando línea…',
                btn: $btn,
                onSuccess: function (res) {
                    sicToast(res.message || 'Línea agregada.', 'success');
                    abrirDetalleAD(cod);
                    buscarTodo();
                }
            });
        });
    });

    $('#tablaAdDesc').on('click', '.js-ad-anular', function (e) {
        e.stopPropagation();
        var cod = $(this).data('asiento');
        var $btn = $(this);
        sicConfirmar({ title: '¿Anular Asiento ' + cod + '?', text: 'Se anulará el asiento y todos sus movimientos.', confirmText: 'Sí, anular' }, function () {
            sicAjaxPost(window.baseUrl + '/ajax-auditoria-asientos-descuadrados-anular', { cod_asiento: cod }, {
                mensaje: 'Anulando asiento…',
                btn: $btn,
                onSuccess: function (res) { sicToast(res.message || 'Anulado.', 'success'); buscarTodo(); }
            });
        });
    });

    $('#tablaAdComp').on('click', '.js-ad-reactivar', function (e) {
        e.stopPropagation();
        var cod = $(this).data('asiento');
        var $btn = $(this);
        sicConfirmar({ title: '¿Reactivar Asiento ' + cod + '?', text: 'Se reactivará el asiento contable de compra.', confirmText: 'Sí, reactivar' }, function () {
            sicAjaxPost(window.baseUrl + '/ajax-auditoria-asientos-descuadrados-reactivar', { cod_asiento: cod }, {
                mensaje: 'Reactivando asiento…',
                btn: $btn,
                onSuccess: function (res) { sicToast(res.message || 'Reactivado.', 'success'); buscarTodo(); }
            });
        });
    });

    $('#tablaAdTc').on('click', '.js-ad-recalc-tc', function (e) {
        e.stopPropagation();
        var cod = $(this).data('asiento');
        var tc = $(this).data('tc');
        var $btn = $(this);
        sicConfirmar({ title: '¿Recalcular TC a ' + tc + '?', text: 'Se actualizarán los importes MN del asiento ' + cod + ' con el TC SUNAT.', confirmText: 'Sí, recalcular' }, function () {
            sicAjaxPost(window.baseUrl + '/ajax-auditoria-asientos-descuadrados-recalcular-tc', { cod_asiento: cod, tc_sunat: tc }, {
                mensaje: 'Recalculando TC…',
                btn: $btn,
                onSuccess: function (res) { sicToast(res.message || 'TC recalculado.', 'success'); buscarTodo(); }
            });
        });
    });

    $('#btnExcelAD').on('click', function () {
        if (typeof sicDescargarExcelMultiHoja === 'function') {
            sicDescargarExcelMultiHoja([
                { nombre: 'Descuadrados', tabla: tablaDesc },
                { nombre: 'Compras Inactivas', tabla: tablaComp },
                { nombre: 'TC Diferente', tabla: tablaTc }
            ], 'Auditoria_Asientos_Descuadrados');
        } else {
            sicDescargarExcel(tablaDesc, 'Auditoria_Asientos_Descuadrados', 'Descuadrados');
        }
    });
});
