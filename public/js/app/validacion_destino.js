/**
 * Validación y Generación de Destinos Contables
 */
$(function () {
    'use strict';

    var $root = $('#validacionDestinoPage');
    if (!$root.length) { return; }

    sicInitSelect2($root);

    function fmtNum2(cell) {
        var n = parseFloat(cell.getValue() || 0);
        return isNaN(n) ? '0.00' : n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    var tabla = sicCrearTabla('#tablaValidacionDestino', {
        data: [],
        layout: 'fitColumns',
        selectable: true,
        columns: [
            { formatter: 'rowSelection', titleFormatter: 'rowSelection', hozAlign: 'center', headerSort: false, width: 42 },
            { title: 'PERÍODO', field: 'TXT_PERIODO', width: 120 },
            { title: 'N° ASIENTO', field: 'NRO_ASIENTO', width: 110 },
            { title: 'FECHA', field: 'FEC_ASIENTO_FMT', width: 95, hozAlign: 'center' },
            { title: 'TIPO ASIENTO', field: 'TXT_TIPO_ASIENTO', width: 125 },
            { title: 'GLOSA', field: 'TXT_GLOSA', minWidth: 180, widthGrow: 2 },
            { title: 'CUENTAS ORIGEN', field: 'CUENTAS_ORIGEN', width: 150 },
            { title: 'BASE ORIGEN S/', field: 'TOTAL_ORIGEN_BASE_MN', width: 125, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
            { title: 'DESTINO DEBE', field: 'TOTAL_DESTINO_DEBE_MN', width: 125, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
            { title: 'DESTINO HABER', field: 'TOTAL_DESTINO_HABER_MN', width: 125, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
            {
                title: 'ESTADO', field: 'ESTADO_DESTINO', width: 155, hozAlign: 'center',
                formatter: function (cell) {
                    var v = cell.getValue() || '';
                    var cls = v === 'CORRECTO' ? 'bg-success' : (v === 'DIFERENCIA_MONTO' ? 'bg-warning text-dark' : 'bg-danger');
                    return '<span class="badge ' + cls + '">' + v + '</span>';
                }
            },
            {
                title: 'ACCIONES', field: 'COD_ASIENTO', width: 150, hozAlign: 'center', headerSort: false,
                formatter: function (cell) {
                    var r = cell.getRow().getData();
                    return '<div class="d-flex justify-content-center gap-1">' +
                        '<button type="button" class="btn btn-xs btn-outline-primary js-vd-ver" data-asiento="' + r.COD_ASIENTO + '" title="Ver Origen/Destino"><i class="bi bi-eye"></i></button>' +
                        '<button type="button" class="btn btn-xs btn-success js-vd-gen" data-asiento="' + r.COD_ASIENTO + '" title="Generar/Recalcular Destino"><i class="bi bi-gear"></i></button>' +
                        '</div>';
                }
            }
        ]
    });

    $('#vd_anio').on('change', function () {
        sicAjaxPost(window.baseUrl + '/ajax-combo-periodo-neteo', { anio: $(this).val() || '' }, {
            mensaje: 'Cargando meses…',
            onSuccess: function (res) {
                var $sel = $('#vd_mes').empty();
                var opts = res.data || {};
                Object.keys(opts).forEach(function (k) { $sel.append($('<option>', { value: k, text: opts[k] })); });
                $sel.val('0').trigger('change');
            }
        });
    });

    function buscar() {
        var anio = $('#vd_anio').val() || '';
        if (!anio) { sicToast('Seleccione un año.', 'warning'); return; }
        sicAjaxPost(window.baseUrl + '/ajax-buscar-validacion-destinos', {
            anio: anio,
            mes: $('#vd_mes').val() || '0',
            tipo_asiento: $('#vd_tipo_asiento').val() || '',
            filtro_estado: $('#vd_filtro_estado').val() || 'INCONSISTENCIAS'
        }, {
            mensaje: 'Diagnosticando destinos contables…',
            btn: $('#btnBuscarVD'),
            onSuccess: function (res) {
                var r = res.resumen || {};
                $('#kpiVdTotal').text(r.TOTAL_CON_DESTINO || 0);
                $('#kpiVdOk').text(r.TOTAL_CORRECTOS || 0);
                $('#kpiVdSin').text(r.TOTAL_SIN_DESTINO || 0);
                $('#kpiVdDesc').text(r.TOTAL_DESCUADRADOS || 0);
                $('#kpiVdDif').text(r.TOTAL_DIFERENCIA_MONTO || 0);
                tabla.setData(res.data || []);
                sicToast('Se cargaron ' + (res.data || []).length + ' asiento(s).', 'success');
            }
        });
    }

    $('#btnBuscarVD').on('click', buscar);

    $('.js-kpi-vd').on('click', function () {
        var est = $(this).data('estado');
        if (!est) { return; }
        $('#vd_filtro_estado').val(est).trigger('change');
        buscar();
    });

    $('#tablaValidacionDestino').on('click', '.js-vd-ver', function (e) {
        e.stopPropagation();
        var cod = $(this).data('asiento');
        sicAjaxPost(window.baseUrl + '/ajax-ver-detalle-asiento-destino', { cod_asiento: cod }, {
            mensaje: 'Cargando detalle…',
            onSuccess: function (res) {
                var ast = res.asiento || {};
                var origen = res.origen || [];
                var destino = res.destino || [];
                var fmt = function (v) { return parseFloat(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
                var fecStr = ast.FEC_ASIENTO ? String(ast.FEC_ASIENTO).substring(0, 10) : '-';
                if (/^\d{4}-\d{2}-\d{2}$/.test(fecStr)) { var fp = fecStr.split('-'); fecStr = fp[2] + '/' + fp[1] + '/' + fp[0]; }
                var tipoAst = ast.NOM_TIPO_ASIENTO || ast.COD_CATEGORIA_TIPO_ASIENTO || '-';
                var moneda = ast.NOM_MONEDA || ast.COD_CATEGORIA_MONEDA || 'SOLES';

                var infoHtml = '<div class="mb-3 p-3 rounded bg-light border-start border-4 border-primary">' +
                    '<div class="row g-2 align-items-center small">' +
                    '<div class="col-md-3"><div class="text-muted">N° Asiento:</div><div class="fw-bold text-primary">' + (ast.NRO_ASIENTO || cod) + ' <span class="text-muted fw-normal">(' + cod + ')</span></div></div>' +
                    '<div class="col-md-2"><div class="text-muted">Fecha Asiento:</div><div class="fw-bold">' + fecStr + '</div></div>' +
                    '<div class="col-md-3"><div class="text-muted">Tipo / Moneda:</div><div class="fw-bold">' + tipoAst + ' | <span class="badge bg-success">' + moneda + '</span></div></div>' +
                    '<div class="col-md-4"><div class="text-muted">Glosa General:</div><div class="fw-semibold text-truncate" title="' + (ast.TXT_GLOSA || '') + '">' + (ast.TXT_GLOSA || '-') + '</div></div>' +
                    '</div></div>';

                var totOriDebe = 0, totOriHaber = 0;
                var hOri = '<h6 class="fw-bold mb-2">1. Cuentas Base de Origen (Gasto/Costo con Regla de Destino) <span class="badge bg-primary rounded-pill ms-1">' + origen.length + '</span></h6>' +
                    '<div class="table-responsive mb-3"><table class="table table-sm table-bordered align-middle mb-0">' +
                    '<thead style="background:#243447;color:#fff;"><tr><th class="text-center">N°</th><th>Cuenta</th><th>Descripción Cuenta</th><th>Glosa Línea</th><th class="text-end">Debe S/</th><th class="text-end">Haber S/</th><th>Reglas de Transferencia a Destino</th></tr></thead><tbody>';
                if (!origen.length) {
                    hOri += '<tr><td colspan="7" class="text-center text-muted py-3">Sin cuentas base de origen</td></tr>';
                } else {
                    origen.forEach(function (m) {
                        var d = parseFloat(m.CAN_DEBE_MN || 0), h = parseFloat(m.CAN_HABER_MN || 0);
                        totOriDebe += d; totOriHaber += h;
                        var pct = parseFloat(m.transferencia_debe_porcentaje || 100).toFixed(1);
                        var reglas = '<div><strong>Debe 1:</strong> ' + (m.cuenta_contable_transferencia_debe || '-') + ' (' + pct + '%)</div>' +
                            '<div><strong>Haber:</strong> ' + (m.cuenta_contable_transferencia_haber || '-') + ' (100%)</div>';
                        hOri += '<tr><td class="text-center">' + (m.NRO_LINEA || '') + '</td>' +
                            '<td class="fw-bold text-primary">' + (m.TXT_CUENTA_CONTABLE || '') + '</td>' +
                            '<td>' + (m.NOM_CUENTA || '') + '</td>' +
                            '<td class="small">' + (m.TXT_GLOSA || '') + '</td>' +
                            '<td class="text-end fw-semibold text-nowrap">' + fmt(d) + '</td>' +
                            '<td class="text-end fw-semibold text-nowrap">' + fmt(h) + '</td>' +
                            '<td class="small">' + reglas + '</td></tr>';
                    });
                }
                var baseTotal = Math.abs(totOriDebe - totOriHaber);
                hOri += '</tbody><tfoot class="table-light fw-bold"><tr><td colspan="4" class="text-end">TOTALES BASE ORIGEN:</td>' +
                    '<td class="text-end text-primary text-nowrap">S/ ' + fmt(totOriDebe) + '</td>' +
                    '<td class="text-end text-primary text-nowrap">S/ ' + fmt(totOriHaber) + '</td>' +
                    '<td class="text-primary">Importe Total Base a Destino: S/ ' + fmt(baseTotal) + '</td></tr></tfoot></table></div>';

                var totDesDebe = 0, totDesHaber = 0;
                var cntBadgeCls = destino.length > 0 ? 'bg-success' : 'bg-danger';
                var hDes = '<h6 class="fw-bold mb-2">2. Líneas de Destino Generadas (IND_PRODUCTO = 2) <span class="badge ' + cntBadgeCls + ' rounded-pill ms-1">' + destino.length + '</span></h6>' +
                    '<div class="table-responsive mb-3"><table class="table table-sm table-bordered align-middle mb-0">' +
                    '<thead style="background:#1e7e34;color:#fff;"><tr><th class="text-center">N°</th><th>Cuenta</th><th>Descripción Cuenta</th><th>Glosa Movimiento Destino</th><th class="text-end">Debe MN (S/)</th><th class="text-end">Haber MN (S/)</th><th class="text-center">Ref. Origen</th></tr></thead><tbody>';
                if (!destino.length) {
                    hDes += '<tr><td colspan="7" class="text-center text-danger py-3 fw-semibold"><i class="bi bi-exclamation-circle-fill me-1"></i>¡Este asiento NO tiene líneas de destino generadas!</td></tr>';
                } else {
                    destino.forEach(function (m) {
                        var d = parseFloat(m.CAN_DEBE_MN || 0), h = parseFloat(m.CAN_HABER_MN || 0);
                        totDesDebe += d; totDesHaber += h;
                        hDes += '<tr><td class="text-center">' + (m.NRO_LINEA || '') + '</td>' +
                            '<td class="fw-bold text-success">' + (m.TXT_CUENTA_CONTABLE || '') + '</td>' +
                            '<td>' + (m.NOM_CUENTA || '') + '</td>' +
                            '<td class="small">' + (m.TXT_GLOSA || '') + '</td>' +
                            '<td class="text-end fw-semibold text-nowrap">' + fmt(d) + '</td>' +
                            '<td class="text-end fw-semibold text-nowrap">' + fmt(h) + '</td>' +
                            '<td class="text-center small">' + (m.NRO_LINEA_ORIGEN || '-') + '</td></tr>';
                    });
                }
                var dif = Math.abs(baseTotal - totDesDebe);
                var estadoTag = !destino.length ? '<span class="badge bg-danger">SIN DESTINO</span>' : (Math.abs(totDesDebe - totDesHaber) > 0.01 ? '<span class="badge bg-warning text-dark">DESCUADRE</span>' : (dif > 0.01 ? '<span class="badge bg-warning text-dark">DIF. MONTO</span>' : '<span class="badge bg-success">CUADRADO</span>'));
                hDes += '</tbody><tfoot class="table-light fw-bold"><tr><td colspan="4" class="text-end">TOTALES DESTINO:</td>' +
                    '<td class="text-end text-success text-nowrap">S/ ' + fmt(totDesDebe) + '</td>' +
                    '<td class="text-end text-success text-nowrap">S/ ' + fmt(totDesHaber) + '</td>' +
                    '<td class="text-center">' + estadoTag + '</td></tr></tfoot></table></div>';

                var esError = (!destino.length || dif > 0.01 || Math.abs(totDesDebe - totDesHaber) > 0.01);
                var bannerStyle = esError
                    ? 'background:#fdecea;color:#842029;border:1px solid #f5c2c7;'
                    : 'background:#eafaf1;color:#0f5132;border:1px solid #badbcc;';
                var bannerHtml = '<div class="p-3 rounded" style="' + bannerStyle + '">' +
                    '<div class="row text-center g-2">' +
                    '<div class="col-md-4"><div class="small text-uppercase fw-semibold" style="opacity:.8;">BASE ORIGEN TOTAL:</div><div class="fs-5 fw-bold">S/ ' + fmt(baseTotal) + '</div></div>' +
                    '<div class="col-md-4"><div class="small text-uppercase fw-semibold" style="opacity:.8;">DESTINO DEBE VS HABER:</div><div class="fs-5 fw-bold">S/ ' + fmt(totDesDebe) + ' / S/ ' + fmt(totDesHaber) + '</div></div>' +
                    '<div class="col-md-4"><div class="small text-uppercase fw-semibold" style="opacity:.8;">DIFERENCIA CON BASE:</div><div class="fs-5 fw-bold">S/ ' + fmt(dif) + '</div></div>' +
                    '</div></div>';

                $('#bodyModalDetalleVD').html(infoHtml + hOri + hDes + bannerHtml);
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetalleVD')).show();
            }
        });
    });

    $('#tablaValidacionDestino').on('click', '.js-vd-gen', function (e) {
        e.stopPropagation();
        var cod = $(this).data('asiento');
        var $btn = $(this);
        sicConfirmar({ title: '¿Generar Destino?', text: 'Se recalcularán las cuentas de destino del asiento ' + cod + '.', confirmText: 'Sí, generar' }, function () {
            sicAjaxPost(window.baseUrl + '/ajax-generar-destino-individual', { cod_asiento: cod, anio: $('#vd_anio').val() || '' }, {
                mensaje: 'Recalculando destino…',
                btn: $btn,
                onSuccess: function (res) { sicToast(res.message || 'Generado.', 'success'); buscar(); }
            });
        });
    });

    $('#btnGenerarLoteVD').on('click', function () {
        var sel = (tabla.getSelectedData() || []).map(function (r) { return r.COD_ASIENTO; }).filter(Boolean);
        if (!sel.length) { sicToast('Seleccione al menos un asiento.', 'warning'); return; }
        var $btn = $(this);
        sicConfirmar({ title: '¿Generar Destinos en Lote?', text: 'Se procesarán ' + sel.length + ' asiento(s).', confirmText: 'Sí, generar lote' }, function () {
            sicAjaxPost(window.baseUrl + '/ajax-generar-destinos-lote', { asientos: sel, anio: $('#vd_anio').val() || '' }, {
                mensaje: 'Generando destinos en lote…',
                btn: $btn,
                onSuccess: function (res) { sicToast(res.message || 'Procesado.', 'success'); buscar(); }
            });
        });
    });

    $('#btnExcelVD').on('click', function () {
        sicDescargarExcel(tabla, 'Validacion_Destinos_Contables', 'Destinos');
    });
});
