/**
 * Auditoría y Gestión de Asientos de Ventas
 */
$(function () {
    'use strict';

    var $root = $('#ventaAsientoPage');
    if (!$root.length) { return; }

    sicInitSelect2($root);
    var datosCompletos = [];

    function fmtNum2(cell) {
        var n = parseFloat(cell.getValue() || 0);
        return isNaN(n) ? '0.00' : n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    var tabla = sicCrearTabla('#tablaVentaAsiento', {
        data: [],
        layout: 'fitColumns',
        selectable: true,
        columns: [
            { formatter: 'rowSelection', titleFormatter: 'rowSelection', hozAlign: 'center', headerSort: false, width: 42 },
            { title: 'TIPO', field: 'TIPO_DOC', width: 115 },
            { title: 'COMPROBANTE', field: 'COMPROBANTE', width: 140 },
            { title: 'F. EMISIÓN', field: 'FEC_EMISION', width: 105, hozAlign: 'center' },
            { title: 'CLIENTE', field: 'CLIENTE', minWidth: 200, widthGrow: 2 },
            { title: 'TOTAL', field: 'CAN_TOTAL', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
            { title: 'N° ASIENTO', field: 'NRO_ASIENTO', width: 120, hozAlign: 'center' },
            { title: 'DEBE', field: 'DEBE', width: 110, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
            { title: 'HABER', field: 'HABER', width: 110, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
            {
                title: 'ESTADO', field: 'ESTADO_ASIENTO', width: 125, hozAlign: 'center',
                formatter: function (cell) {
                    var v = cell.getValue() || '';
                    var cls = v === 'CUADRADO' ? 'bg-success' : (v === 'DESCUADRADO' ? 'bg-danger' : 'bg-warning text-dark');
                    return '<span class="badge ' + cls + '">' + v + '</span>';
                }
            },
            {
                title: 'ACCIONES', field: 'COD_DOCUMENTO_CTBLE', width: 190, hozAlign: 'center', headerSort: false,
                formatter: function (cell) {
                    var r = cell.getRow().getData();
                    return '<div class="d-flex justify-content-center gap-1">' +
                        '<button type="button" class="btn btn-xs btn-outline-primary js-va-detalle" data-doc="' + r.COD_DOCUMENTO_CTBLE + '" data-ast="' + (r.COD_ASIENTO || '') + '" title="Ver Asiento"><i class="bi bi-eye"></i></button>' +
                        '<button type="button" class="btn btn-xs btn-outline-secondary js-va-config" data-doc="' + r.COD_DOCUMENTO_CTBLE + '" title="Configurar Cuenta"><i class="bi bi-sliders"></i></button>' +
                        '<button type="button" class="btn btn-xs btn-outline-success js-va-generar" data-doc="' + r.COD_DOCUMENTO_CTBLE + '" title="Generar Asiento"><i class="bi bi-lightning-charge"></i></button>' +
                        '</div>';
                }
            }
        ]
    });

    $('#va_anio').on('change', function () {
        var anio = $(this).val() || '';
        sicAjaxPost(window.baseUrl + '/ajax-combo-periodo-reporte-contable', { anio: anio }, {
            mensaje: 'Cargando periodos…',
            onSuccess: function (res) {
                var $sel = $('#va_periodo_id').empty();
                var opts = res.data || {};
                Object.keys(opts).forEach(function (k) { $sel.append($('<option>', { value: k, text: opts[k] })); });
                $sel.val('').trigger('change');
            }
        });
    });

    function buscar() {
        sicAjaxPost(window.baseUrl + '/ajax-listar-asientos-ventas', {
            empresa_id: $('#va_empresa_id').val() || '',
            anio: $('#va_anio').val() || '',
            periodo_id: $('#va_periodo_id').val() || '',
            fec_inicio: $('#va_fec_inicio').val() || '',
            fec_fin: $('#va_fec_fin').val() || '',
            tipo_doc: $('#va_tipo_doc').val() || '',
            estado_asiento: $('#va_estado_asiento').val() || ''
        }, {
            mensaje: 'Consultando asientos de ventas…',
            btn: $('#btnBuscarVA'),
            onSuccess: function (res) {
                var k = res.kpis || {};
                $('#kpiVaTotal').text(k.total_ventas || 0);
                $('#kpiVaCuadrados').text(k.total_cuadrados || 0);
                $('#kpiVaDescuadrados').text(k.total_descuadrados || 0);
                $('#kpiVaFaltantes').text(k.total_faltantes || 0);
                datosCompletos = res.data || [];
                tabla.setData(datosCompletos);
                sicToast('Se cargaron ' + datosCompletos.length + ' comprobante(s).', 'success');
            }
        });
    }

    $('#btnBuscarVA').on('click', buscar);

    $('.js-kpi-va').on('click', function () {
        var est = $(this).data('estado') || '';
        if (!est) {
            tabla.setData(datosCompletos);
        } else {
            tabla.setData(datosCompletos.filter(function (r) { return r.ESTADO_ASIENTO === est; }));
        }
    });

    $('#tablaVentaAsiento').on('click', '.js-va-detalle', function (e) {
        e.stopPropagation();
        var doc = $(this).data('doc');
        var ast = $(this).data('ast');
        sicAjaxPost(window.baseUrl + '/ajax-modal-detalle-asiento-venta', { cod_documento: doc, cod_asiento: ast }, {
            mensaje: 'Cargando detalle de asiento…',
            onSuccess: function (res) {
                var ast = res.asiento || {};
                var docObj = res.documento || {};
                $('#tituloModalDetalleVA').text('Detalle del Asiento Contable: ' + (ast.NRO_ASIENTO || 'Sin Asiento'));

                var movs = res.movimientos || [];
                var sD = 0, sH = 0, sDMe = 0, sHMe = 0;
                movs.forEach(function (m) {
                    sD += parseFloat(m.CAN_DEBE_MN || 0);
                    sH += parseFloat(m.CAN_HABER_MN || 0);
                    sDMe += parseFloat(m.CAN_DEBE_ME || 0);
                    sHMe += parseFloat(m.CAN_HABER_ME || 0);
                });
                var dif = Math.abs(sD - sH);
                var cuadrado = dif <= 0.01 && movs.length > 0;

                var html = '';
                if (docObj.NRO_SERIE) {
                    var fecStr = docObj.FEC_EMISION ? String(docObj.FEC_EMISION).substring(0, 10).split('-').reverse().join('/') : '-';
                    html += '<div class="mb-2 small text-muted">Comprobante: <strong>' + (docObj.TXT_CATEGORIA_TIPO_DOC || '') + ' ' + docObj.NRO_SERIE + '-' + docObj.NRO_DOC + '</strong> | Fecha: <strong>' + fecStr + '</strong> | Cliente: <strong>' + (docObj.TXT_EMPR_RECEPTOR || '') + '</strong></div>';
                }
                html += cuadrado
                    ? '<div class="alert alert-success py-2 mb-3 fw-semibold"><i class="bi bi-check-circle me-2"></i>ASIENTO CONTABLE CUADRADO — La sumatoria del Debe coincide exactamente con el Haber (Diferencia = 0.00).</div>'
                    : '<div class="alert alert-danger py-2 mb-3 fw-semibold"><i class="bi bi-exclamation-octagon me-2"></i>¡ALERTA DE DESCUADRE! Debe: S/ ' + sD.toFixed(2) + ' vs Haber: S/ ' + sH.toFixed(2) + ' (Dif: S/ ' + dif.toFixed(2) + ')</div>';

                html += '<div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead style="background:#1d3a6d;color:#fff;"><tr><th>Lín.</th><th>Cuenta</th><th>Denominación</th><th>Glosa</th><th class="text-end text-nowrap">Debe (MN)</th><th class="text-end text-nowrap">Haber (MN)</th><th class="text-end text-nowrap">Debe (ME)</th><th class="text-end text-nowrap">Haber (ME)</th></tr></thead><tbody>';
                movs.forEach(function (m) {
                    var d = parseFloat(m.CAN_DEBE_MN || 0), h = parseFloat(m.CAN_HABER_MN || 0);
                    var dMe = parseFloat(m.CAN_DEBE_ME || 0), hMe = parseFloat(m.CAN_HABER_ME || 0);
                    var refHtml = m.TXT_NOMBRE_PRODUCTO ? '<small class="text-muted d-block">Ref: ' + m.TXT_NOMBRE_PRODUCTO + '</small>' : '';
                    html += '<tr><td>' + (m.NRO_LINEA || '') + '</td><td><span class="badge bg-secondary">' + (m.TXT_CUENTA_CONTABLE || '') + '</span></td><td><strong>' + (m.NOM_CUENTA || '-') + '</strong>' + refHtml + '</td><td class="small">' + (m.TXT_GLOSA || '') + '</td><td class="text-end text-nowrap fw-semibold">' + (d > 0 ? d.toFixed(2) : '-') + '</td><td class="text-end text-nowrap fw-semibold">' + (h > 0 ? h.toFixed(2) : '-') + '</td><td class="text-end text-nowrap text-muted">' + (dMe > 0 ? dMe.toFixed(2) : '-') + '</td><td class="text-end text-nowrap text-muted">' + (hMe > 0 ? hMe.toFixed(2) : '-') + '</td></tr>';
                });
                if (!movs.length) { html += '<tr><td colspan="8" class="text-center text-muted">Sin movimientos registrados.</td></tr>'; }
                html += '</tbody><tfoot>' +
                    '<tr class="fw-bold table-light"><td colspan="4" class="text-end">TOTALES :</td><td class="text-end text-nowrap">S/ ' + sD.toFixed(2) + '</td><td class="text-end text-nowrap">S/ ' + sH.toFixed(2) + '</td><td class="text-end text-nowrap">$ ' + sDMe.toFixed(2) + '</td><td class="text-end text-nowrap">$ ' + sHMe.toFixed(2) + '</td></tr>' +
                    '<tr class="fw-bold ' + (cuadrado ? 'table-success' : 'table-danger') + '"><td colspan="4" class="text-end">DIFERENCIA DE CUADRE :</td><td colspan="2" class="text-center text-nowrap">S/ ' + dif.toFixed(2) + ' ' + (cuadrado ? '<span class="badge bg-success ms-2">CUADRADO</span>' : '<span class="badge bg-danger ms-2">DESCUADRADO</span>') + '</td><td colspan="2"></td></tr>' +
                    '</tfoot></table></div>';
                $('#bodyModalDetalleVA').html(html);
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetalleVA')).show();
            }
        });
    });

    $('#tablaVentaAsiento').on('click', '.js-va-config', function (e) {
        e.stopPropagation();
        var doc = $(this).data('doc');
        sicAjaxPost(window.baseUrl + '/ajax-modal-configurar-cuenta-producto-venta', {
            cod_documento: doc,
            empresa_id: $('#va_empresa_id').val() || '',
            anio: $('#va_anio').val() || ''
        }, {
            mensaje: 'Cargando configuración de cuentas…',
            onSuccess: function (res) {
                var ctas = res.cuentas_ventas || [];
                var docObj = res.documento || {};
                var optsHtml = '<option value="">SELECCIONE CUENTA</option>';
                ctas.forEach(function (c) { optsHtml += '<option value="' + c.id + '">' + c.nro_cuenta + ' - ' + c.nombre + '</option>'; });

                var html = '<div class="mb-2 small text-muted">Comprobante: <strong>' + (docObj.NRO_SERIE || '') + '-' + (docObj.NRO_DOC || '') + '</strong> | Cliente: <strong>' + (docObj.NOM_CLIENTE || '') + '</strong> ' +
                    (res.is_relacionado ? '<span class="badge bg-primary">EMPRESA RELACIONADA</span>' : '<span class="badge bg-secondary">TERCERO</span>') +
                    ' | Ejercicio: <strong>' + res.anio + '</strong></div>';

                html += res.todos_configurados
                    ? '<div class="alert alert-success py-2 mb-3 small"><strong>Todos los productos cuentan con cuenta contable de ventas configurada.</strong></div>'
                    : '<div class="alert alert-warning py-2 mb-3 small"><strong>Se detectaron productos sin cuenta de ventas configurada.</strong> Asigne la cuenta contable y guarde.</div>';

                html += '<div class="table-responsive"><table class="table table-sm table-bordered align-middle mb-0"><thead style="background:#1d3a6d;color:#fff;"><tr><th>#</th><th>PRODUCTO / SERVICIO</th><th>TIPO</th><th>CÓD. MAPEO</th><th>CUENTA TERCEROS ACTUAL</th><th>CUENTA RELACIONADOS ACTUAL</th><th>ESTADO</th><th style="min-width:290px;">ASIGNAR / CAMBIAR CUENTA (CLASE 70)</th></tr></thead><tbody>';
                (res.items || []).forEach(function (it, idx) {
                    var ctaTerObj = ctas.find(function (c) { return c.id === it.cod_cta_tercero; });
                    var ctaRelObj = ctas.find(function (c) { return c.id === it.cod_cta_relacionado; });
                    var terActualHtml = it.nro_cta_tercero
                        ? '<span class="badge bg-light text-dark border fw-bold">' + it.nro_cta_tercero + '</span><div class="small text-muted">' + (ctaTerObj ? ctaTerObj.nombre : '') + '</div>'
                        : '<span class="text-danger fst-italic small">(Sin asignar)</span>';
                    var relActualHtml = it.nro_cta_relacionado
                        ? '<span class="badge bg-light text-dark border fw-bold">' + it.nro_cta_relacionado + '</span><div class="small text-muted">' + (ctaRelObj ? ctaRelObj.nombre : '') + '</div>'
                        : '<span class="text-danger fst-italic small">(Sin asignar)</span>';

                    html += '<tr><td>' + (idx + 1) + '</td>' +
                        '<td><strong>' + (it.nombre_producto || '') + '</strong><div class="text-muted" style="font-size:11px;">Cód: ' + (it.cod_producto_doc || '') + ' | Cant: ' + parseFloat(it.can_producto || 0).toFixed(2) + ' | Subtotal: S/ ' + parseFloat(it.can_valor_vta || 0).toFixed(2) + '</div></td>' +
                        '<td><span class="badge ' + (it.ind_material_servicio === 'M' ? 'bg-info text-dark' : 'bg-primary') + '">' + (it.ind_material_servicio === 'M' ? 'MATERIAL' : 'SERVICIO') + '</span></td>' +
                        '<td><code>' + (it.match_codigo || '') + '</code></td>' +
                        '<td>' + terActualHtml + '</td>' +
                        '<td>' + relActualHtml + '</td>' +
                        '<td class="text-center">' + (it.tiene_cuenta ? '<span class="badge bg-success">CONFIGURADO</span>' : '<span class="badge bg-danger">FALTA CUENTA</span>') + '</td>' +
                        '<td><div class="d-flex gap-2 align-items-center"><select class="form-select form-select-sm js-cta-sel" data-idx="' + idx + '">' + optsHtml + '</select>' +
                        '<button type="button" class="btn btn-sm btn-primary text-nowrap js-guardar-cta-va" data-match="' + it.match_codigo + '" data-tipo="' + it.ind_material_servicio + '" data-empr="' + res.empresa_id + '" data-anio="' + res.anio + '" data-idx="' + idx + '">Guardar</button></div></td></tr>';
                });
                html += '</tbody></table></div>';
                html += '<div class="d-flex justify-content-end align-items-center mt-3 pt-2 border-top">' +
                    '<button type="button" class="sic-btn sic-btn-save js-gen-asiento-modal-va" data-doc="' + res.cod_documento + '"><i class="bi bi-play-circle"></i> Generar Asiento Contable Ahora</button>' +
                    '</div>';

                $('#bodyModalConfigVA').html(html);
                (res.items || []).forEach(function (it, idx) {
                    var selVal = res.is_relacionado ? (it.cod_cta_relacionado || it.cod_cta_tercero) : (it.cod_cta_tercero || it.cod_cta_relacionado);
                    if (selVal) { $('#bodyModalConfigVA .js-cta-sel[data-idx="' + idx + '"]').val(selVal); }
                });
                if (typeof sicInitSelect2 === 'function') {
                    sicInitSelect2($('#bodyModalConfigVA'), document.getElementById('modalConfigCuentaVA'));
                    $('#bodyModalConfigVA .select2-selection--single').attr('style', 'padding-left: 0.75rem !important; padding-right: 0.75rem !important; text-align: left !important;');
                    $('#bodyModalConfigVA .select2-selection__rendered').attr('style', 'padding-left: 0 !important; padding-right: 1.5rem !important; text-align: left !important;');
                }
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalConfigCuentaVA')).show();
            }
        });
    });

    $('#bodyModalConfigVA').on('click', '.js-guardar-cta-va', function () {
        var $b = $(this);
        var idx = $b.data('idx');
        var ctaSel = $('#bodyModalConfigVA .js-cta-sel[data-idx="' + idx + '"]').val() || '';
        sicAjaxPost(window.baseUrl + '/ajax-guardar-cuenta-producto-venta', {
            match_codigo: $b.data('match'),
            ind_material_servicio: $b.data('tipo'),
            empresa_id: $b.data('empr'),
            anio: $b.data('anio'),
            cuenta_tercero_id: ctaSel,
            cuenta_relacionada_id: ctaSel
        }, {
            mensaje: 'Guardando cuenta contable…',
            btn: $b,
            onSuccess: function (res) { sicToast(res.message || 'Guardado.', 'success'); }
        });
    });

    $('#bodyModalConfigVA').on('click', '.js-gen-asiento-modal-va', function () {
        var doc = $(this).data('doc');
        var $btn = $(this);
        sicAjaxPost(window.baseUrl + '/ajax-generar-asiento-venta', { cod_documento: doc }, {
            mensaje: 'Generando asiento contable…',
            btn: $btn,
            onSuccess: function (res) {
                sicToast(res.message || 'Asiento generado.', 'success');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalConfigCuentaVA')).hide();
                buscar();
            }
        });
    });

    $('#tablaVentaAsiento').on('click', '.js-va-generar', function (e) {
        e.stopPropagation();
        var doc = $(this).data('doc');
        var $btn = $(this);
        sicConfirmar({ title: '¿Generar Asiento?', text: 'Se ejecutará la generación del asiento contable para este comprobante.', confirmText: 'Sí, generar' }, function () {
            sicAjaxPost(window.baseUrl + '/ajax-generar-asiento-venta', { cod_documento: doc }, {
                mensaje: 'Generando asiento…',
                btn: $btn,
                onSuccess: function (res) { sicToast(res.message || 'Asiento generado.', 'success'); buscar(); }
            });
        });
    });

    $('#btnGenerarMasivoVA').on('click', function () {
        var sel = tabla.getSelectedData() || [];
        if (!sel.length) { sicToast('Seleccione al menos un comprobante en la tabla.', 'warning'); return; }
        var docs = sel.map(function (r) { return r.COD_DOCUMENTO_CTBLE; });
        var $btn = $(this);
        sicConfirmar({ title: '¿Generar Asientos Masivamente?', text: 'Se procesarán ' + docs.length + ' comprobante(s).', confirmText: 'Sí, procesar' }, function () {
            sicAjaxPost(window.baseUrl + '/ajax-generar-asientos-ventas-masivo', { documentos: docs }, {
                mensaje: 'Procesando asientos de ventas…',
                btn: $btn,
                onSuccess: function (res) { sicToast(res.message || 'Proceso completado.', 'success'); buscar(); }
            });
        });
    });

    $('#btnExcelVA').on('click', function () {
        sicDescargarExcel(tabla, 'Auditoria_Asientos_Ventas', 'Asientos Ventas');
    });
});
