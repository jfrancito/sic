/* =========================================================================
   Opción: Cuadre Debe Haber (gestion-de-cuadre-debe-haber)
   Usa helpers globales SIC (general.js):
   sicCrearTabla, sicDescargarExcel, sicAjaxPost, sicInitSelect2, sicValidarForm, sicToast
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#cuadredebehaber');
    if (!$root.length) { return; }

    function token()    { return $('#token').val(); }
    function idopcion() { return $('#idopcion').val(); }
    function esc(v)     { return $('<span>').text(v === null || v === undefined ? '' : String(v)).html(); }
    function fmtNum(v)  { return Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

    sicInitSelect2($root);

    var tablaEl    = document.getElementById('tablaCuadreDebeHaber');
    var tablaMovEl = document.getElementById('tablaDetalleMovDH');
    var modalEl    = document.getElementById('modalDetalleMovDH');
    var tabla      = null;
    var tablaMov   = null;
    var codAsientoActual = '';

    function iconCheckFormatter(cell, titleError) {
        if (cell.getValue()) {
            return '<i class="bi bi-check-circle-fill sic-badge-check"></i>';
        }
        return '<i class="bi bi-x-circle-fill sic-badge-error" title="' + esc(titleError) + '"></i>';
    }

    function diffFormatter(cell) {
        var v = Number(cell.getValue() || 0);
        var cls = Math.abs(v) > 0.01 ? 'sic-dif-error' : 'sic-dif-muted';
        return '<span class="' + cls + '">' + fmtNum(v) + '</span>';
    }

    function initTablaPrincipal(datos) {
        if (tabla) {
            tabla.setData(datos);
            return;
        }

        tabla = sicCrearTabla(tablaEl, {
            data: datos,
            placeholder: 'No se encontraron asientos con descuadre en el rango seleccionado.',
            onDblClick: function (data) {
                if (!data || !data.COD_ASIENTO) { return; }
                abrirModalDetalle(data.COD_ASIENTO);
            },
            columns: [
                { title: '#', field: 'nro', width: 55, hozAlign: 'center' },
                {
                    title: 'CÓD. ASIENTO', field: 'COD_ASIENTO', width: 150, headerFilter: 'input',
                    formatter: function (c) { return '<strong>' + esc(c.getValue()) + '</strong>'; }
                },
                { title: 'FECHA', field: 'FEC_ASIENTO_FMT', width: 100, hozAlign: 'center' },
                { title: 'TIPO DOC.', field: 'TXT_CATEGORIA_TIPO_DOCUMENTO', minWidth: 140, headerFilter: 'input' },
                { title: 'EMPRESA/CLIENTE', field: 'TXT_EMPR_CLI', minWidth: 200, headerFilter: 'input' },
                { title: 'DEBE ASIENTO', field: 'CAN_TOTAL_DEBE', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue()); } },
                { title: 'HABER ASIENTO', field: 'CAN_TOTAL_HABER', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue()); } },
                {
                    title: 'V1', field: 'V1_ASIENTO_CUADRA', width: 65, hozAlign: 'center',
                    formatter: function (c) { return iconCheckFormatter(c, 'Debe ≠ Haber en Asiento'); }
                },
                { title: 'Σ DEBE MOV', field: 'SUMA_DEBE_MOV', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue()); } },
                { title: 'Σ HABER MOV', field: 'SUMA_HABER_MOV', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue()); } },
                {
                    title: 'V2', field: 'V2_MOV_CUADRA', width: 65, hozAlign: 'center',
                    formatter: function (c) { return iconCheckFormatter(c, 'Σ Debe ≠ Σ Haber en Movimientos'); }
                },
                {
                    title: 'V3', field: 'V3_TODO_COINCIDE', width: 65, hozAlign: 'center',
                    formatter: function (c) { return iconCheckFormatter(c, 'Totales de Asiento ≠ Suma de Movimientos'); }
                },
                { title: 'DIF. ASIENTO', field: 'DIF_ASIENTO', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: diffFormatter },
                { title: 'DIF. MOV', field: 'DIF_MOV', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: diffFormatter },
                { title: 'DEBE vs MOV', field: 'DIF_DEBE_VS_MOV', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: diffFormatter },
                { title: 'HABER vs MOV', field: 'DIF_HABER_VS_MOV', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: diffFormatter }
            ]
        });
    }

    function poblarComboPeriodos(combo) {
        var html = '<option value="">SELECCIONE OPCION</option>';
        $.each(combo || {}, function (k, v) {
            if (String(k) !== '') {
                html += '<option value="' + esc(k) + '">' + esc(v) + '</option>';
            }
        });
        $('#periodo_inicio_id, #periodo_fin_id').html(html).val('');
        sicInitSelect2($root);
    }

    // ── Cambiar año: recargar periodos (o limpiar si selecciona vacío) ──
    $('#anio').on('change', function () {
        var anio = $(this).val();
        if (!anio) {
            poblarComboPeriodos({});
            $('#bloqueResultadosCuadreDH').addClass('ocultar');
            $('#btnExportarCuadreDH').addClass('ocultar');
            if (tabla) { tabla.setData([]); }
            return;
        }
        sicAjaxPost('/ajax-combo-periodo-xanio-xempresa', { _token: token(), anio: anio }, {
            mensaje: 'Cargando periodos…',
            onSuccess: function (r) {
                if (r && r.success) {
                    poblarComboPeriodos(r.data || {});
                }
            }
        });
    });

    // ── Limpiar resultados si se selecciona vacío en periodos ───────────
    $('#periodo_inicio_id, #periodo_fin_id').on('change', function () {
        if (!$(this).val()) {
            $('#bloqueResultadosCuadreDH').addClass('ocultar');
            $('#btnExportarCuadreDH').addClass('ocultar');
            if (tabla) { tabla.setData([]); }
        }
    });

    // ── Botón GENERAR CUADRE ────────────────────────────────────────────
    $root.on('click', '.buscarcuadredh', function (e) {
        e.preventDefault();
        var $form = $('#formFiltrosCuadreDH');
        if (!sicValidarForm($form)) { return; }

        sicAjaxPost('/ajax-lista-cuadre-debe-haber', {
            _token: token(),
            anio: $('#anio').val(),
            periodo_inicio_id: $('#periodo_inicio_id').val(),
            periodo_fin_id: $('#periodo_fin_id').val(),
            idopcion: idopcion()
        }, {
            mensaje: 'Ejecutando cuadre Debe Haber…',
            btn: $(this),
            onSuccess: function (r) {
                if (!r || !r.success) {
                    sicToast((r && r.message) || 'No se pudo generar el cuadre.', 'error');
                    return;
                }
                var res = r.resumen || {};
                $('#kpiTotalRegistros').text(Number(res.total_registros || 0).toLocaleString('en-US'));
                $('#kpiTotalOk').text(Number(res.total_ok || 0).toLocaleString('en-US'));
                $('#kpiTotalError').text(Number(res.total_con_error || 0).toLocaleString('en-US'));
                $('#badgeErrAll').text(res.total_con_error || 0);
                $('#badgeErrV1').text(res.count_v1 || 0);
                $('#badgeErrV2').text(res.count_v2 || 0);
                $('#badgeErrV3').text(res.count_v3 || 0);

                $('#bloqueResultadosCuadreDH').removeClass('ocultar');
                $('#btnExportarCuadreDH').removeClass('ocultar');

                $root.find('.sic-filter-pill').removeClass('active');
                $root.find('.sic-filter-pill[data-filter="all"]').addClass('active');

                initTablaPrincipal(r.data || []);
                if (tabla) { tabla.clearFilter(); }
            }
        });
    });

    // ── Filtros inteligentes V1 / V2 / V3 ───────────────────────────────
    $root.on('click', '.sic-filter-pill', function () {
        var filtro = $(this).attr('data-filter') || 'all';
        $root.find('.sic-filter-pill').removeClass('active');
        $(this).addClass('active');

        if (!tabla) { return; }
        if (filtro === 'all') {
            tabla.clearFilter();
        } else if (filtro === 'v1') {
            tabla.setFilter('V1_ASIENTO_CUADRA', '=', false);
        } else if (filtro === 'v2') {
            tabla.setFilter('V2_MOV_CUADRA', '=', false);
        } else if (filtro === 'v3') {
            tabla.setFilter('V3_TODO_COINCIDE', '=', false);
        }
    });

    // ── Exportar tabla principal a Excel (.xlsx real) ───────────────────
    $root.on('click', '.exportarcuadredh', function () {
        sicDescargarExcel(tabla, 'Cuadre_Debe_Haber', 'Cuadre_Debe_Haber');
    });

    // ── Modal Detalle de Movimientos ────────────────────────────────────
    function abrirModalDetalle(codAsiento) {
        codAsientoActual = codAsiento;
        $('#modalCodAsiento').text(codAsiento);

        sicAjaxPost('/ajax-detalle-movimientos-cuadre-dh', {
            _token: token(),
            cod_asiento: codAsiento
        }, {
            mensaje: 'Cargando detalle de movimientos…',
            onSuccess: function (r) {
                if (!r || !r.success) {
                    sicToast((r && r.message) || 'No se pudo cargar el detalle.', 'error');
                    return;
                }
                var a   = r.asiento || {};
                var res = r.resumen || {};
                var dif = Number(res.diferencia || 0);
                var difOk = Math.abs(dif) < 0.01;

                var htmlResumen = '' +
                    '<div class="sic-resumen-item sic-res-info"><i class="bi bi-info-circle me-1"></i> Asiento: <b>' + esc(a.COD_ASIENTO) + '</b></div>' +
                    '<div class="sic-resumen-item sic-res-debe">Σ Debe MN: <b>' + fmtNum(res.suma_debe) + '</b></div>' +
                    '<div class="sic-resumen-item sic-res-haber">Σ Haber MN: <b>' + fmtNum(res.suma_haber) + '</b></div>' +
                    '<div class="sic-resumen-item ' + (difOk ? 'sic-res-debe' : 'sic-res-haber') + '">Diferencia: <b>' + fmtNum(dif) + '</b> ' +
                        (difOk ? '<i class="bi bi-check-circle-fill ms-1"></i>' : '<i class="bi bi-exclamation-circle-fill ms-1"></i>') +
                    '</div>' +
                    '<div class="sic-resumen-item sic-res-neutral">Total Movimientos: <b>' + esc(res.total_movimientos) + '</b></div>';

                $('#resumenMovDH').html(htmlResumen);
                $('#detFechaAsiento').text(a.FEC_ASIENTO_FMT || '-');
                $('#detSerieDoc').text((a.NRO_SERIE || '') + ' - ' + (a.NRO_DOC || ''));
                $('#detDebeAsiento').text(fmtNum(a.CAN_TOTAL_DEBE));
                $('#detHaberAsiento').text(fmtNum(a.CAN_TOTAL_HABER));
                $('#detTipoDoc').text(a.TXT_CATEGORIA_TIPO_DOCUMENTO || '-');
                $('#detGlosaAsiento').text(a.TXT_GLOSA || '-');

                bootstrap.Modal.getOrCreateInstance(modalEl).show();

                setTimeout(function () {
                    if (!tablaMov) {
                        tablaMov = sicCrearTabla(tablaMovEl, {
                            data: r.movimientos || [],
                            layout: 'fitColumns',
                            height: '45vh',
                            pagination: false,
                            placeholder: 'Sin movimientos registrados.',
                            columns: [
                                { title: '#', field: 'nro', width: 55, hozAlign: 'center', bottomCalc: function () { return 'TOTALES'; } },
                                { title: 'CUENTA CONTABLE', field: 'TXT_CUENTA_CONTABLE', minWidth: 160, formatter: function (c) { return '<strong>' + esc(c.getValue()) + '</strong>'; } },
                                { title: 'GLOSA', field: 'TXT_GLOSA', minWidth: 220 },
                                {
                                    title: 'DEBE MN', field: 'CAN_DEBE_MN', width: 120, hozAlign: 'right', cssClass: 'sic-num',
                                    formatter: function (c) {
                                        var v = Number(c.getValue() || 0);
                                        return '<span class="' + (v > 0 ? 'sic-dif-ok' : 'sic-dif-muted') + '">' + fmtNum(v) + '</span>';
                                    },
                                    bottomCalc: 'sum', bottomCalcFormatter: function (c) { return fmtNum(c.getValue()); }
                                },
                                {
                                    title: 'HABER MN', field: 'CAN_HABER_MN', width: 120, hozAlign: 'right', cssClass: 'sic-num',
                                    formatter: function (c) {
                                        var v = Number(c.getValue() || 0);
                                        return '<span class="' + (v > 0 ? 'sic-dif-error' : 'sic-dif-muted') + '">' + fmtNum(v) + '</span>';
                                    },
                                    bottomCalc: 'sum', bottomCalcFormatter: function (c) { return fmtNum(c.getValue()); }
                                },
                                { title: 'DEBE ME', field: 'CAN_DEBE_ME', width: 110, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue()); } },
                                { title: 'HABER ME', field: 'CAN_HABER_ME', width: 110, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue()); } },
                                { title: 'CENTRO COSTO', field: 'TXT_CENTRO_COSTO', minWidth: 130 }
                            ]
                        });
                    } else {
                        tablaMov.setData(r.movimientos || []);
                        tablaMov.redraw(true);
                    }
                }, 180);
            }
        });
    }

    $('#btnDescargarExcelMovDH').on('click', function () {
        if (!tablaMov) { return; }
        sicDescargarExcel(tablaMov, 'Detalle_Movimientos_' + (codAsientoActual || 'Asiento'), 'Movimientos');
    });
});
