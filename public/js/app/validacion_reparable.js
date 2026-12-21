/**
 * Validación y Corrección de Asientos Reparables
 */
$(function () {
    'use strict';

    var $root = $('#validacionReparablePage');
    if (!$root.length) { return; }

    sicInitSelect2($root);

    var tabla = sicCrearTabla('#tablaValidacionReparable', {
        data: [],
        layout: 'fitColumns',
        selectable: true,
        columns: [
            { formatter: 'rowSelection', titleFormatter: 'rowSelection', hozAlign: 'center', headerSort: false, width: 42 },
            { title: 'ID REFERENCIA', field: 'TXT_REFERENCIA', width: 130 },
            { title: 'SERIE', field: 'SERIE', width: 75, hozAlign: 'center' },
            { title: 'NÚMERO', field: 'NUMERO', width: 100 },
            { title: 'F. EMISIÓN', field: 'FEC_EMISION', width: 100, hozAlign: 'center' },
            { title: 'PROVEEDOR', field: 'PROVEEDOR', minWidth: 200, widthGrow: 2 },
            { title: 'ASIENTO COMPRA', field: 'COD_ASIENTO_COMPRA', width: 140 },
            { title: 'ASIENTO REPARABLE', field: 'COD_ASIENTO_REPARABLE', width: 140 },
            { title: 'ASIENTO REVERSIÓN', field: 'COD_ASIENTO_REPARABLE_REV', width: 140 },
            {
                title: 'DIAGNÓSTICO', field: 'ESTADO_DIAGNOSTICO', width: 165, hozAlign: 'center',
                formatter: function (cell) {
                    var v = cell.getValue() || '';
                    var cls = v === 'CORRECTO' ? 'bg-success' : (v === 'ASIENTOS_DUPLICADOS' ? 'bg-warning text-dark' : 'bg-danger');
                    return '<span class="badge ' + cls + '">' + v + '</span>';
                }
            },
            { title: 'ASIENTO A ANULAR', field: 'ASIENTO_A_ANULAR', width: 145 },
            {
                title: 'ACCIÓN', field: 'ASIENTO_A_ANULAR', width: 120, hozAlign: 'center', headerSort: false,
                formatter: function (cell) {
                    var r = cell.getRow().getData();
                    if (!r.ASIENTO_A_ANULAR) { return '<span class="text-muted">-</span>'; }
                    return '<button type="button" class="btn btn-xs btn-danger js-anular-vr" data-asiento="' + r.ASIENTO_A_ANULAR + '" data-ref="' + r.TXT_REFERENCIA + '"><i class="bi bi-x-circle me-1"></i>Anular</button>';
                }
            }
        ]
    });

    $('#vr_anio').on('change', function () {
        var anio = $(this).val() || '';
        sicAjaxPost(window.baseUrl + '/ajax-combo-periodo-reporte-contable', { anio: anio }, {
            mensaje: 'Cargando periodos…',
            onSuccess: function (res) {
                var $sel = $('#vr_periodo_id').empty();
                var opts = res.data || {};
                Object.keys(opts).forEach(function (k) { $sel.append($('<option>', { value: k, text: opts[k] })); });
                $sel.val('').trigger('change');
            }
        });
    });

    function buscar() {
        var anio = $('#vr_anio').val() || '';
        if (!anio) { sicToast('Seleccione un año.', 'warning'); return; }
        sicAjaxPost(window.baseUrl + '/ajax-lista-validacion-reparables', {
            anio: anio,
            periodo_id: $('#vr_periodo_id').val() || '',
            estado_filtro: $('#vr_estado_filtro').val() || 'INCONSISTENTES'
        }, {
            mensaje: 'Auditando asientos reparables…',
            btn: $('#btnBuscarVR'),
            onSuccess: function (res) {
                var k = res.kpis || {};
                $('#kpiVrTotal').text(k.total || 0);
                $('#kpiVrInc').text(k.inconsistentes || 0);
                $('#kpiVrDup').text(k.duplicidad || 0);
                $('#kpiVrRev').text(k.reversion || 0);
                $('#kpiVrAsDup').text(k.duplicados || 0);
                $('#kpiVrOk').text(k.correctos || 0);
                tabla.setData(res.data || []);
                sicToast('Se encontraron ' + (res.data || []).length + ' documento(s).', 'success');
            }
        });
    }

    $('#btnBuscarVR').on('click', buscar);

    $('.js-kpi-vr').on('click', function () {
        var est = $(this).data('estado');
        if (!est) { return; }
        $('#vr_estado_filtro').val(est).trigger('change');
        buscar();
    });

    $('#tablaValidacionReparable').on('click', '.js-anular-vr', function (e) {
        e.stopPropagation();
        var cod = $(this).data('asiento');
        var ref = $(this).data('ref');
        var $btn = $(this);
        sicConfirmar({ title: '¿Anular Asiento ' + cod + '?', text: 'Se desactivará el asiento y sus movimientos.', confirmText: 'Sí, anular' }, function () {
            sicAjaxPost(window.baseUrl + '/ajax-anular-asiento-reparable', { cod_asiento: cod, txt_referencia: ref }, {
                mensaje: 'Anulando asiento…',
                btn: $btn,
                onSuccess: function (res) { sicToast(res.message || 'Anulado.', 'success'); buscar(); }
            });
        });
    });

    $('#btnAnularLoteVR').on('click', function () {
        var sel = (tabla.getSelectedData() || []).map(function (r) { return r.ASIENTO_A_ANULAR; }).filter(Boolean);
        if (!sel.length) { sicToast('Seleccione filas que tengan "Asiento a Anular".', 'warning'); return; }
        var $btn = $(this);
        sicConfirmar({ title: '¿Anular ' + sel.length + ' Asiento(s)?', text: 'Se anularán en lote los asientos inconsistentes seleccionados.', confirmText: 'Sí, anular lote' }, function () {
            sicAjaxPost(window.baseUrl + '/ajax-anular-asientos-reparables-lote', { asientos: sel }, {
                mensaje: 'Anulando asientos en lote…',
                btn: $btn,
                onSuccess: function (res) { sicToast(res.message || 'Anulados.', 'success'); buscar(); }
            });
        });
    });

    $('#btnExcelVR').on('click', function () {
        sicDescargarExcel(tabla, 'Validacion_Reparables', 'Reparables');
    });
});
