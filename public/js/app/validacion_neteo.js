/**
 * Validación y Neteo de Cuentas (IGV 401161 e ITF 401811)
 */
$(function () {
    'use strict';

    var $root = $('#validacionNeteoPage');
    if (!$root.length) { return; }

    sicInitSelect2($root);

    function fmtNum2(cell) {
        var n = parseFloat(cell.getValue() || 0);
        return isNaN(n) ? '0.00' : n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function buildCols(esIgv) {
        return [
            { formatter: 'rowSelection', titleFormatter: 'rowSelection', hozAlign: 'center', headerSort: false, width: 42 },
            { title: 'PERÍODO', field: 'NOM_PERIODO', width: 130 },
            { title: 'DOCUMENTO / OP', field: 'DOCUMENTO', width: 150 },
            { title: 'FECHA', field: 'FECHA_FMT', width: 100, hozAlign: 'center' },
            { title: 'PROVEEDOR / BANCO', field: 'ENTIDAD', minWidth: 190, widthGrow: 2 },
            { title: 'ASIENTO ORIGEN', field: 'COD_ASIENTO_ORIGEN', width: 145 },
            { title: 'DEBE ORIGEN', field: 'MONTO_ORIGEN_DEBE', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
            { title: 'ASIENTO REV.', field: 'COD_ASIENTO_REVERSION', width: 145 },
            { title: 'HABER REV.', field: 'MONTO_REVERSION_HABER', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
            { title: 'SALDO DIF.', field: 'DIFERENCIA_SALDO', width: 110, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
            {
                title: 'ESTADO', field: 'ESTADO_NETEO', width: 155, hozAlign: 'center',
                formatter: function (cell) {
                    var v = cell.getValue() || '';
                    var cls = v === 'NETEADO' ? 'bg-success' : (v.indexOf('DUPLICAD') !== -1 ? 'bg-warning text-dark' : 'bg-danger');
                    return '<span class="badge ' + cls + '">' + v + '</span>';
                }
            },
            {
                title: 'ACCIÓN', field: 'ESTADO_NETEO', width: 150, hozAlign: 'center', headerSort: false,
                formatter: function (cell) {
                    var r = cell.getRow().getData();
                    var est = r.ESTADO_NETEO || '';
                    if (est === 'FALTA_REVERSION' && esIgv) {
                        return '<button type="button" class="btn btn-xs btn-primary js-vn-rev-igv" data-asiento="' + (r.COD_ASIENTO_ORIGEN || '') + '">Revertir IGV</button>';
                    }
                    if (est === 'FALTA_ASIENTO_ITF' && !esIgv) {
                        return '<button type="button" class="btn btn-xs btn-primary js-vn-gen-itf" data-op="' + (r.DOCUMENTO || r.COD_OPERACION_CAJA || '') + '">Generar ITF</button>';
                    }
                    if (r.COD_ASIENTO_REVERSION_DUP) {
                        return '<button type="button" class="btn btn-xs btn-danger js-vn-anular-dup" data-asiento="' + r.COD_ASIENTO_REVERSION_DUP + '">Anular Dup.</button>';
                    }
                    return '<span class="text-muted">-</span>';
                }
            }
        ];
    }

    var tablaIgv = sicCrearTabla('#tablaVnIgv', { data: [], layout: 'fitColumns', selectable: true, columns: buildCols(true) });
    var tablaItf = sicCrearTabla('#tablaVnItf', { data: [], layout: 'fitColumns', selectable: true, columns: buildCols(false) });

    $('#tabsValidacionNeteo button[data-bs-toggle="tab"]').on('shown.bs.tab', function () {
        var target = $(this).attr('data-bs-target') || '';
        var esIgv = (target === '#tab-vn-igv');
        $('#btnLoteIgvVN').toggle(esIgv);
        $('#btnLoteItfVN').toggle(!esIgv);
        tablaIgv.redraw(true);
        tablaItf.redraw(true);
    });

    $('#vn_anio').on('change', function () {
        sicAjaxPost(window.baseUrl + '/ajax-combo-periodo-neteo', { anio: $(this).val() || '' }, {
            mensaje: 'Cargando meses…',
            onSuccess: function (res) {
                var $sel = $('#vn_mes').empty();
                var opts = res.data || {};
                Object.keys(opts).forEach(function (k) { $sel.append($('<option>', { value: k, text: opts[k] })); });
                $sel.val('0').trigger('change');
            }
        });
    });

    function buscar() {
        var anio = $('#vn_anio').val() || '';
        if (!anio) { sicToast('Seleccione un año.', 'warning'); return; }
        sicAjaxPost(window.baseUrl + '/ajax-buscar-validacion-neteo', {
            anio: anio,
            mes: $('#vn_mes').val() || '0',
            tipo_impuesto: $('#vn_tipo_impuesto').val() || 'TODO',
            filtro_estado: $('#vn_filtro_estado').val() || 'INCONSISTENCIAS'
        }, {
            mensaje: 'Validando neteo IGV / ITF…',
            btn: $('#btnBuscarVN'),
            onSuccess: function (res) {
                var igv = res.lista_igv || [];
                var itf = res.lista_itf || [];
                $('#cntVnIgv').text(igv.length);
                $('#cntVnItf').text(itf.length);
                tablaIgv.setData(igv);
                tablaItf.setData(itf);

                var $resWrap = $('#resumenVnContainer').empty();
                var fM = function (v) {
                    var n = parseFloat(v || 0);
                    return isNaN(n) ? '0.00' : n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                };
                (res.resumen || []).forEach(function (r) {
                    var saldo = parseFloat(r.SALDO_NETO || 0);
                    var pend = parseInt(r.CANT_PENDIENTES || 0, 10);
                    var esOk = Math.abs(saldo) < 0.01 && pend === 0;
                    var tituloCta = (r.TIPO_IMPUESTO === 'IGV') ? 'Cuenta 401161 - Reversión IGV Compras' : 'Cuenta 401811 - Regularización ITF Bancos';
                    var diag = esOk
                        ? '<div class="alert alert-success py-2 mb-0 mt-3 small fw-semibold"><i class="bi bi-check-circle me-1"></i>Diagnóstico: La cuenta se encuentra neteada correctamente (Saldo 0.00).</div>'
                        : '<div class="alert alert-warning py-2 mb-0 mt-3 small fw-semibold"><i class="bi bi-info-circle me-1"></i>Diagnóstico: La cuenta ' + (r.CUENTA_CONTABLE || '') + ' presenta saldo pendiente de S/ ' + fM(saldo) + ' debido a registros sin asiento de reversión/provisión o duplicados.</div>';

                    var colCls = (res.resumen || []).length === 1 ? 'col-12' : 'col-12 col-lg-6';
                    $resWrap.append(
                        '<div class="' + colCls + '"><div class="p-3 rounded border bg-white shadow-sm h-100">' +
                        '<div class="d-flex justify-content-between align-items-center mb-3"><h6 class="fw-bold mb-0"><i class="bi bi-card-checklist text-primary me-2"></i>' + tituloCta + '</h6>' +
                        '<span class="badge ' + (esOk ? 'bg-success' : 'bg-dark') + '">' + (esOk ? 'CUADRADO' : 'PENDIENTE') + '</span></div>' +
                        '<div class="row text-center g-2">' +
                        '<div class="col-4"><div class="small text-muted">TOTAL DEBE (ORIGEN)</div><div class="fs-5 fw-bold">S/ ' + fM(r.TOTAL_DEBE) + '</div><div class="small text-muted">' + (r.TOTAL_MOVIMIENTOS || 0) + ' movimientos</div></div>' +
                        '<div class="col-4"><div class="small text-muted">TOTAL HABER (REVERSIÓN)</div><div class="fs-5 fw-bold">S/ ' + fM(r.TOTAL_HABER) + '</div><div class="small text-muted">' + (r.CANT_NETEADOS || 0) + ' neteados</div></div>' +
                        '<div class="col-4"><div class="small text-muted">SALDO NETO (DIFERENCIA)</div><div class="fs-5 fw-bold ' + (esOk ? 'text-success' : 'text-danger') + '">S/ ' + fM(saldo) + '</div><div><span class="badge ' + (pend > 0 ? 'bg-danger' : 'bg-success') + '">' + pend + ' pendientes</span></div></div>' +
                        '</div>' + diag + '</div></div>'
                    );
                });

                sicToast('Cargados ' + igv.length + ' IGV y ' + itf.length + ' ITF.', 'success');
            }
        });
    }

    $('#btnBuscarVN').on('click', buscar);

    $('#tablaVnIgv').on('click', '.js-vn-rev-igv', function (e) {
        e.stopPropagation();
        var cod = $(this).data('asiento');
        var $btn = $(this);
        sicConfirmar({ title: '¿Revertir IGV?', text: 'Se generará el asiento de reversión IGV para ' + cod + '.', confirmText: 'Sí, revertir' }, function () {
            sicAjaxPost(window.baseUrl + '/ajax-revertir-igv-individual', { cod_asiento: cod }, {
                mensaje: 'Generando reversión IGV…',
                btn: $btn,
                onSuccess: function (res) { sicToast(res.message || 'Procesado.', 'success'); buscar(); }
            });
        });
    });

    $('#tablaVnItf').on('click', '.js-vn-gen-itf', function (e) {
        e.stopPropagation();
        var op = $(this).data('op');
        var $btn = $(this);
        sicConfirmar({ title: '¿Generar Gasto ITF?', text: 'Se creará el asiento diario de ITF para ' + op + '.', confirmText: 'Sí, generar' }, function () {
            sicAjaxPost(window.baseUrl + '/ajax-generar-itf-individual', { cod_operacion_caja: op }, {
                mensaje: 'Generando asiento ITF…',
                btn: $btn,
                onSuccess: function (res) { sicToast(res.message || 'Generado.', 'success'); buscar(); }
            });
        });
    });

    $('#tablaVnIgv, #tablaVnItf').on('click', '.js-vn-anular-dup', function (e) {
        e.stopPropagation();
        var cod = $(this).data('asiento');
        var $btn = $(this);
        sicConfirmar({ title: '¿Anular Duplicado ' + cod + '?', text: 'Se anulará el asiento duplicado.', confirmText: 'Sí, anular' }, function () {
            sicAjaxPost(window.baseUrl + '/ajax-anular-reversion-duplicada', { cod_asiento: cod }, {
                mensaje: 'Anulando duplicado…',
                btn: $btn,
                onSuccess: function (res) { sicToast(res.message || 'Anulado.', 'success'); buscar(); }
            });
        });
    });

    $('#btnLoteIgvVN').on('click', function () {
        var sel = (tablaIgv.getSelectedData() || []).filter(function (r) { return r.ESTADO_NETEO === 'FALTA_REVERSION'; }).map(function (r) { return r.COD_ASIENTO_ORIGEN; });
        if (!sel.length) { sicToast('Seleccione compras pendientes de reversión IGV.', 'warning'); return; }
        var $btn = $(this);
        sicConfirmar({ title: '¿Revertir IGV en Lote?', text: 'Se procesarán ' + sel.length + ' compra(s).', confirmText: 'Sí, revertir' }, function () {
            sicAjaxPost(window.baseUrl + '/ajax-revertir-igv-lote', { asientos: sel }, {
                mensaje: 'Revirtiendo IGV en lote…',
                btn: $btn,
                onSuccess: function (res) { sicToast(res.message || 'Procesado.', 'success'); buscar(); }
            });
        });
    });

    $('#btnLoteItfVN').on('click', function () {
        var sel = (tablaItf.getSelectedData() || []).filter(function (r) { return r.ESTADO_NETEO === 'FALTA_ASIENTO_ITF'; }).map(function (r) { return r.DOCUMENTO || r.COD_OPERACION_CAJA; });
        if (!sel.length) { sicToast('Seleccione operaciones pendientes de asiento ITF.', 'warning'); return; }
        var $btn = $(this);
        sicConfirmar({ title: '¿Generar ITF en Lote?', text: 'Se procesarán ' + sel.length + ' operación(es).', confirmText: 'Sí, generar' }, function () {
            sicAjaxPost(window.baseUrl + '/ajax-generar-itf-lote', { operaciones: sel }, {
                mensaje: 'Generando ITF en lote…',
                btn: $btn,
                onSuccess: function (res) { sicToast(res.message || 'Procesado.', 'success'); buscar(); }
            });
        });
    });

    $('#btnExcelVN').on('click', function () {
        if (typeof sicDescargarExcelMultiHoja === 'function') {
            sicDescargarExcelMultiHoja([
                { nombre: 'IGV 401161', tabla: tablaIgv },
                { nombre: 'ITF 401811', tabla: tablaItf }
            ], 'Validacion_Neteo_IGV_ITF');
        } else {
            sicDescargarExcel(tablaIgv, 'Validacion_Neteo_IGV', 'IGV 401161');
        }
    });
});
