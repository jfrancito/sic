/**
 * Gestión Reversión IGV (gestion-reversion-igv)
 * Motor de tablas: Tabulator (vía sicCrearTabla en general.js)
 */
$(function () {
    'use strict';

    var $root = $('#reversionIgv');
    if (!$root.length) { return; }

    var token    = $('#token').val() || $('meta[name="csrf-token"]').attr('content');
    var idopcion = $root.data('idopcion') || $('#idopcion').val();
    var modalEl  = document.getElementById('modalDetalleAsientoRev');
    var bsModal  = modalEl ? bootstrap.Modal.getOrCreateInstance(modalEl) : null;
    var tabla    = null;
    var tablaDet = null;

    sicInitSelect2($root);

    function escapeHtml(str) {
        return $('<span>').text(str == null ? '' : String(str)).html();
    }

    function fmtNum(cell) {
        return parseFloat(cell.getValue() || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // Columnas exactas de meta (alistareversion.blade.php):
    // ITEM | FECHA | TIPO DOCUMENTO | N° DOCUMENTO | PROVEEDOR | GLOSA | MONEDA | IGV | ESTADO REVERSION | ACCIONES REVERSION
    tabla = sicCrearTabla('#tablaReversionIgv', {
        data: [],
        placeholder: 'Seleccione Año y Periodo y presione "Buscar Compras con IGV".',
        onDblClick: function (d) {
            if (d && d.COD_ASIENTO) {
                verDetalleAsiento(d.COD_ASIENTO, 'Asiento Principal');
            }
        },
        columns: [
            { title: 'ITEM', field: 'item', width: 65, hozAlign: 'center', headerHozAlign: 'center' },
            { title: 'FECHA', field: 'FEC_ASIENTO', width: 110, hozAlign: 'center', headerHozAlign: 'center' },
            { title: 'TIPO DOCUMENTO', field: 'TXT_CATEGORIA_TIPO_DOCUMENTO', minWidth: 145 },
            { title: 'N° DOCUMENTO', field: 'NRO_DOCUMENTO', width: 140 },
            { title: 'PROVEEDOR', field: 'TXT_EMPR_CLI', minWidth: 200, widthGrow: 1 },
            { title: 'GLOSA', field: 'TXT_GLOSA', minWidth: 220, widthGrow: 1 },
            { title: 'MONEDA', field: 'TXT_CATEGORIA_MONEDA', width: 100, hozAlign: 'center', headerHozAlign: 'center' },
            {
                title: 'IGV',
                field: 'TOTAL_IGV',
                width: 115,
                hozAlign: 'right',
                headerHozAlign: 'right',
                cssClass: 'sic-num',
                formatter: fmtNum,
                bottomCalc: 'sum',
                bottomCalcParams: { precision: 2 }
            },
            {
                title: 'ESTADO REVERSION',
                field: 'ESTADO_REVERSION',
                width: 150,
                hozAlign: 'center',
                headerHozAlign: 'center',
                formatter: function (cell) {
                    var v   = String(cell.getValue() || '');
                    var sin = v === 'SIN REVERSION';
                    var cls = sin ? 'sic-badge-inactivo' : 'sic-badge-activo';
                    return '<span class="sic-badge-estado ' + cls + '">' + escapeHtml(v) + '</span>';
                }
            },
            {
                title: 'ACCIONES REVERSION',
                field: 'COD_ASIENTO',
                width: 245,
                hozAlign: 'center',
                headerHozAlign: 'center',
                headerSort: false,
                download: false,
                formatter: function (cell) {
                    var d    = cell.getRow().getData();
                    var sin  = String(d.ESTADO_REVERSION || '') === 'SIN REVERSION';
                    var html = '<div class="sic-cell-actions">' +
                        '<button type="button" class="sic-btn-xs sic-btn-xs-edit js-ver-asiento" data-id="' + escapeHtml(d.COD_ASIENTO) + '" data-titulo="Asiento Principal" title="Ver Asiento Principal">' +
                            '<i class="bi bi-eye"></i> Principal' +
                        '</button>';
                    if (sin) {
                        html += '<button type="button" class="sic-btn-xs sic-btn-xs-config js-generar-rev" data-id="' + escapeHtml(d.COD_ASIENTO) + '" title="Generar Reversión IGV">' +
                            '<i class="bi bi-arrow-repeat"></i> Revertir' +
                        '</button>';
                    } else {
                        html += '<button type="button" class="sic-btn-xs sic-btn-xs-edit js-ver-asiento" data-id="' + escapeHtml(d.COD_ASIENTO_REVERSION) + '" data-titulo="Asiento Reversión" title="Ver Asiento Reversión">' +
                            '<i class="bi bi-eye-fill"></i> Rev.' +
                        '</button>' +
                        '<button type="button" class="sic-btn-xs sic-btn-xs-delete js-quitar-rev" data-id="' + escapeHtml(d.COD_ASIENTO_REVERSION) + '" title="Quitar Reversión IGV">' +
                            '<i class="bi bi-trash3"></i>' +
                        '</button>';
                    }
                    html += '</div>';
                    return html;
                }
            }
        ]
    });

    function aplicarFiltro() {
        if (!tabla) { return; }
        var q = ($('input[name="filtroReversionIgv"]').val() || '').toLowerCase().trim();
        if (!q) { tabla.clearFilter(); return; }
        tabla.setFilter(function (d) {
            return ['FEC_ASIENTO', 'TXT_CATEGORIA_TIPO_DOCUMENTO', 'NRO_DOCUMENTO', 'TXT_EMPR_CLI', 'TXT_GLOSA', 'ESTADO_REVERSION']
                .some(function (k) { return String(d[k] || '').toLowerCase().indexOf(q) !== -1; });
        });
    }

    function buscarReversion() {
        var anio      = $('#rev_anio').val();
        var periodoId = $('#rev_periodo_id').val();
        if (!anio || !periodoId) {
            sicToast('Seleccione Año y Periodo', 'warning');
            return;
        }
        sicAjaxPost('/ajax-reversion-diario', {
            _token: token,
            idopcion: idopcion,
            anio: anio,
            periodo_id: periodoId
        }, {
            mensaje: 'Buscando compras con IGV…',
            btn: '#btnBuscarReversion',
            onSuccess: function (res) {
                if (res && res.success && tabla) {
                    tabla.replaceData(res.data || []).then(aplicarFiltro);
                    sicToast('Se encontraron ' + (res.data ? res.data.length : 0) + ' registros');
                }
            }
        });
    }

    function verDetalleAsiento(asientoId, titulo) {
        sicAjaxPost('/ajax-modal-detalle-asiento-fijo-reversion', {
            _token: token,
            idopcion: idopcion,
            asiento_id: asientoId
        }, {
            mensaje: 'Cargando detalle del asiento…',
            onSuccess: function (res) {
                if (!res || !res.success || !res.asiento) { return; }
                var a = res.asiento;
                $('#modalDetalleAsientoRevTitle').text(titulo || 'Detalle de Asiento');
                $('#pillRevCodAsiento').text(a.nro_asiento || a.cod_asiento);
                $('#pillRevDoc').text(a.documento || '');
                $('#resumenAsientoRev').html(
                    '<span class="sic-summary-chip"><strong>Fecha:</strong> ' + escapeHtml(a.fec_asiento) + '</span>' +
                    '<span class="sic-summary-chip"><strong>Moneda:</strong> ' + escapeHtml(a.moneda) + '</span>' +
                    '<span class="sic-summary-chip"><strong>T.C.:</strong> ' + escapeHtml(a.tipo_cambio) + '</span>' +
                    '<span class="sic-summary-chip"><strong>Proveedor:</strong> ' + escapeHtml(a.proveedor) + '</span>' +
                    '<span class="sic-summary-chip"><strong>Glosa:</strong> ' + escapeHtml(a.glosa) + '</span>'
                );

                if (bsModal) { bsModal.show(); }
                setTimeout(function () {
                    if (tablaDet) {
                        tablaDet.replaceData(res.movimientos || []);
                    } else {
                        tablaDet = sicCrearTabla('#tablaDetalleAsientoRev', {
                            data: res.movimientos || [],
                            height: '320px',
                            pagination: false,
                            columns: [
                                { title: 'LÍNEA', field: 'nro_linea', width: 75, hozAlign: 'center', headerHozAlign: 'center' },
                                { title: 'CUENTA', field: 'cuenta', width: 120, hozAlign: 'center', headerHozAlign: 'center' },
                                { title: 'GLOSA', field: 'glosa', minWidth: 220, widthGrow: 2 },
                                { title: 'DEBE MN', field: 'debe_mn', width: 120, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum, bottomCalc: 'sum', bottomCalcParams: { precision: 2 } },
                                { title: 'HABER MN', field: 'haber_mn', width: 120, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum, bottomCalc: 'sum', bottomCalcParams: { precision: 2 } },
                                { title: 'DEBE ME', field: 'debe_me', width: 115, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum },
                                { title: 'HABER ME', field: 'haber_me', width: 115, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum }
                            ]
                        });
                    }
                }, 150);
            }
        });
    }

    // Cambio de año recarga combo periodos
    $('#rev_anio').on('change', function () {
        var anio = $(this).val();
        var $per = $('#rev_periodo_id').empty().append('<option value="">SELECCIONE OPCION</option>');
        if (!anio) { $per.trigger('change.select2'); return; }
        sicAjaxPost('/ajax-combo-periodo-reversion-igv', { _token: token, anio: anio }, {
            loader: false,
            onSuccess: function (res) {
                if (res && res.periodos) {
                    $per.empty();
                    Object.keys(res.periodos).forEach(function (k) {
                        $per.append($('<option>').val(k).text(res.periodos[k]));
                    });
                    $per.trigger('change.select2');
                }
            }
        });
    });

    $('#tablaReversionIgv').on('click', '.js-ver-asiento', function (e) {
        e.stopPropagation();
        verDetalleAsiento(String($(this).data('id') || ''), String($(this).data('titulo') || 'Detalle de Asiento'));
    });

    $('#tablaReversionIgv').on('click', '.js-generar-rev', function (e) {
        e.stopPropagation();
        var asientoId = String($(this).data('id') || '');
        var periodoId = $('#rev_periodo_id').val();
        sicConfirmar({
            title: '¿Generar Reversión de IGV?',
            text: 'Se generará el asiento de reversión de IGV para el comprobante seleccionado.',
            confirmText: 'Sí, generar'
        }, function () {
            sicAjaxPost('/ajax-generar-reversion-igv', {
                _token: token,
                idopcion: idopcion,
                asiento_id: asientoId,
                periodo_id: periodoId
            }, {
                mensaje: 'Generando reversión de IGV…',
                onSuccess: function (res) {
                    if (res && res.success) {
                        if (tabla && res.data) { tabla.replaceData(res.data).then(aplicarFiltro); }
                        sicToast(res.message || 'Reversión generada');
                    }
                }
            });
        });
    });

    $('#tablaReversionIgv').on('click', '.js-quitar-rev', function (e) {
        e.stopPropagation();
        var asientoId = String($(this).data('id') || '');
        var periodoId = $('#rev_periodo_id').val();
        sicConfirmar({
            title: '¿Quitar Reversión de IGV?',
            text: 'Se anulará el asiento de reversión de IGV seleccionado.',
            icon: 'warning',
            confirmText: 'Sí, anular'
        }, function () {
            sicAjaxPost('/ajax-quitar-reversion-igv', {
                _token: token,
                idopcion: idopcion,
                asiento_id: asientoId,
                periodo_id: periodoId
            }, {
                mensaje: 'Anulando reversión de IGV…',
                onSuccess: function (res) {
                    if (res && res.success) {
                        if (tabla && res.data) { tabla.replaceData(res.data).then(aplicarFiltro); }
                        sicToast(res.message || 'Reversión anulada');
                    }
                }
            });
        });
    });

    $('#btnBuscarReversion').on('click', buscarReversion);
    $('input[name="filtroReversionIgv"]').on('input', aplicarFiltro);
    $('#btnExcelReversion').on('click', function () {
        sicDescargarExcel(tabla, 'Reversion_IGV', 'Reversión IGV');
    });
});
