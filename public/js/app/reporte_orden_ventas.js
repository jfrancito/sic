/* =========================================================================
   Opción: Reporte Orden de Venta  (gestion-reporte-orden-ventas)
   Migrado desde meta/public/js/venta/reporteov.js y ReporteOVController
   Respeta el MISMO orden exacto de columnas y grupos de proyecto/meta en las 3 pestañas:
     1) DIV Con o Sin CPE       (26 columnas)
     2) DIV Con o Sin CPE Pago  (28 columnas)
     3) OV Contra OS            (11 columnas)
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#reporteordenventa');
    if (!$root.length) { return; }

    var $form   = $('#formdescargar');
    var modalEl = document.getElementById('modalDetalleOV');
    var yaConsultado = false;

    function token()       { return $('#token').val(); }
    function idopcion()    { return $('#idopcion').val(); }
    function fechaInicio() { return $('#startDate').val(); }
    function fechaFin()    { return $('#endDate').val(); }
    function esc(v)        { return $('<span>').text(v === null || v === undefined ? '' : String(v)).html(); }
    function fmtNum(v, dec) {
        var d = dec === undefined ? 2 : dec;
        var n = Number(v || 0);
        return n.toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d });
    }
    function colTexto(title, field, minW) {
        return { title: title, field: field || title, minWidth: minW || 135, headerFilter: 'input', headerFilterPlaceholder: 'Filtrar…' };
    }
    function colMonto(title, field, dec) {
        return {
            title: title, field: field || title, width: 135, hozAlign: 'right', cssClass: 'sic-num',
            bottomCalc: 'sum',
            formatter: function (cell) { return fmtNum(cell.getValue(), dec); },
            bottomCalcFormatter: function (cell) { return fmtNum(cell.getValue(), dec); }
        };
    }

    // ── 1) Pestaña: DIV Con o Sin CPE (exactas 26 columnas de meta) ─────
    var colsPa = [
        {
            title: 'DATOS GENERAL',
            columns: [
                colTexto('CENTRO_OV', 'CENTRO_OV', 120),
                colTexto('TIPO_PRODUCTO', 'TIPO_PRODUCTO', 140),
                colTexto('ESTADO_OV', 'ESTADO_OV', 130)
            ]
        },
        {
            title: 'DATOS DOCUMENTO INTERNO',
            columns: [
                colTexto('FECHA_DIV', 'FECHA_DIV', 120),
                colTexto('NRO_DIV', 'NRO_DIV', 145),
                colMonto('IMPORTE_DIV', 'IMPORTE_DIV', 2),
                colMonto('IMPORTE_NCI', 'IMPORTE_NCI', 2),
                colMonto('IMPORTE_CPE', 'IMPORTE_CPE', 2),
                colMonto('SALDO_DIV_SIN_CPE', 'SALDO_DIV_SIN_CPE', 2),
                colMonto('IMPORTE_COBRADO', 'IMPORTE_COBRADO', 2),
                colMonto('IMPORTE_POR_COBRAR', 'IMPORTE_POR_COBRAR', 2)
            ]
        },
        {
            title: 'DATOS ORDEN VENTA',
            columns: [
                colTexto('FECHA_OV', 'FECHA_OV', 120),
                colTexto('USUARIO_OV', 'USUARIO_OV', 170),
                colTexto('NRO_OV', 'NRO_OV', 145),
                colTexto('TITULAR', 'TITULAR', 230),
                colTexto('DOC_IDENTIDAD', 'DOC_IDENTIDAD', 135),
                colMonto('BASE_IMPONIBLE', 'BASE_IMPONIBLE', 2),
                colMonto('IGV', 'IGV', 2),
                colMonto('TOTAL', 'TOTAL', 2),
                colTexto('PRODUCTOS', 'PRODUCTOS', 240),
                colTexto('USUARIOS_OS', 'USUARIOS_OS', 180),
                colTexto('GRR', 'GRR', 150)
            ]
        },
        {
            title: 'DATOS CPE',
            columns: [
                colTexto('BOLETAS', 'BOLETAS', 150),
                colTexto('FACTURAS', 'FACTURAS', 150)
            ]
        },
        {
            title: 'EMISIÓN',
            columns: [
                colTexto('ESTABLECIMIENTO', 'ESTABLECIMIENTO', 160),
                colTexto('USUARIO_EMITIR', 'USUARIO_EMITIR', 170)
            ]
        }
    ];

    // ── 2) Pestaña: DIV Con o Sin CPE Pago (exactas 28 columnas de meta) ─
    var colsPb = [
        {
            title: 'DATOS GENERAL',
            columns: [
                colTexto('CENTRO_OV', 'CENTRO_OV', 120),
                colTexto('TIPO_PRODUCTO', 'TIPO_PRODUCTO', 140),
                colTexto('ESTADO_OV', 'ESTADO_OV', 130)
            ]
        },
        {
            title: 'DATOS DOCUMENTO INTERNO',
            columns: [
                colTexto('FECHA_DIV', 'FECHA_DIV', 120),
                colTexto('NRO_DIV', 'NRO_DIV', 145),
                colMonto('IMPORTE_DIV', 'IMPORTE_DIV', 2),
                colMonto('IMPORTE_NCI', 'IMPORTE_NCI', 2),
                colMonto('IMPORTE_CPE', 'IMPORTE_CPE', 2),
                colMonto('SALDO_DIV_SIN_CPE', 'SALDO_DIV_SIN_CPE', 2),
                colMonto('IMPORTE_COBRADO', 'IMPORTE_COBRADO', 2),
                colMonto('IMPORTE_POR_COBRAR', 'IMPORTE_POR_COBRAR', 2)
            ]
        },
        {
            title: 'DATOS ORDEN VENTA',
            columns: [
                colTexto('FECHA_OV', 'FECHA_OV', 120),
                colTexto('USUARIO_OV', 'USUARIO_OV', 170),
                colTexto('NRO_OV', 'NRO_OV', 145),
                colTexto('TITULAR', 'TITULAR', 230),
                colTexto('DOC_IDENTIDAD', 'DOC_IDENTIDAD', 135),
                colMonto('BASE_IMPONIBLE', 'BASE_IMPONIBLE', 2),
                colMonto('IGV', 'IGV', 2),
                colMonto('TOTAL', 'TOTAL', 2),
                colTexto('PRODUCTOS', 'PRODUCTOS', 240),
                colTexto('USUARIOS_OS', 'USUARIOS_OS', 180)
            ]
        },
        {
            title: 'DATOS CPE',
            columns: [
                colTexto('DOCUMENTO CONTABLE', 'DOCUMENTO_FB', 165),
                colTexto('FECHA DOCUMENTO', 'FECHA_FB', 145),
                colTexto('EMPRESA EMISION', 'EMPRESA_FB', 190),
                colTexto('EMPRESA ALTERNA', 'EMPRESA_ALT_FB', 190),
                colMonto('TOTAL DOCUMENTO', 'TOTAL_FB', 2)
            ]
        },
        {
            title: 'EMISIÓN',
            columns: [
                colTexto('ESTABLECIMIENTO', 'ESTABLECIMIENTO', 160),
                colTexto('USUARIO_EMITIR', 'USUARIO_EMITIR', 170)
            ]
        }
    ];

    // ── 3) Pestaña: OV Contra OS (exactas 11 columnas de meta) ──────────
    var colsR = [
        {
            title: 'DATOS VENTA',
            columns: [
                colTexto('EMPRESA', 'EMPRESA', 200),
                colTexto('SEDE', 'SEDE', 120),
                colTexto('COD_ORDEN', 'COD_ORDEN', 155),
                colTexto('NRO_DIV', 'NRO_DIV', 145),
                colTexto('FEC_OV', 'FEC_OV', 120),
                colTexto('ESTADO_OV', 'ESTADO_OV', 130),
                colTexto('CLIENTE', 'CLIENTE', 230),
                colTexto('PRODUCTO', 'PRODUCTO', 240),
                colMonto('CANTIDAD', 'CANTIDAD', 2)
            ]
        },
        {
            title: 'DATOS ATENCIÓN',
            columns: [
                colMonto('CANTIDAD_ATENDIDA', 'CANTIDAD_ATENDIDA', 2),
                colMonto('POR_ATENDER', 'POR_ATENDER', 2)
            ]
        }
    ];

    var tablaPa = sicCrearTabla('#tablaDivConSinCpe', {
        data: [],
        placeholder: 'Seleccione rango de fechas y presione Buscar.',
        columns: colsPa,
        onDblClick: function (d) { mostrarDetalle(d, 'DIV Con o Sin CPE', colsPa); }
    });

    var tablaPb = sicCrearTabla('#tablaDivConSinCpePago', {
        data: [],
        placeholder: 'Seleccione rango de fechas y presione Buscar.',
        columns: colsPb,
        onDblClick: function (d) { mostrarDetalle(d, 'DIV Con o Sin CPE Pago', colsPb); }
    });

    var tablaR = sicCrearTabla('#tablaOvContraOs', {
        data: [],
        placeholder: 'Seleccione rango de fechas y presione Buscar.',
        columns: colsR,
        onDblClick: function (d) { mostrarDetalle(d, 'OV Contra OS', colsR); }
    });

    // Redibujar Tabulator al cambiar de pestaña para ajustar anchos
    $(document).on('shown.bs.tab', '#reporteordenventa [data-bs-toggle="tab"]', function (e) {
        var target = $(e.target).attr('data-bs-target');
        if (target === '#tabDivConSinCpe' && tablaPa) { tablaPa.redraw(true); }
        else if (target === '#tabDivConSinCpePago' && tablaPb) { tablaPb.redraw(true); }
        else if (target === '#tabOvContraOs' && tablaR) { tablaR.redraw(true); }
    });

    // ── Validación de fechas personalizada ──────────────────────────────
    function validarFechas() {
        if (!sicValidarForm($form)) { return false; }
        if (fechaFin() < fechaInicio()) {
            $('#endDate').addClass('sic-is-invalid');
            Swal.fire({
                icon: 'warning',
                title: 'Rango de fechas inválido',
                text: 'La Fecha Fin no puede ser menor que la Fecha Inicio.',
                confirmButtonText: 'Entendido',
                confirmButtonColor: '#1d3a6d'
            });
            return false;
        }
        return true;
    }

    // ── Consultar las 3 pestañas por AJAX ───────────────────────────────
    function consultarReporte(exportarAlTerminar) {
        if (!validarFechas()) { return; }

        sicAjaxPost('/ajax-reporte-ov', {
            _token: token(),
            idopcion: idopcion(),
            fecha_inicio: fechaInicio(),
            fecha_fin: fechaFin()
        }, {
            mensaje: 'Consultando Reporte de Orden de Venta (puede tardar unos segundos)…',
            btn: $root.find('.buscarreporteov'),
            onSuccess: function (r) {
                if (r.success) {
                    var pa = r.listadivsinconcpe || [];
                    var pb = r.listadivsinconcpea || [];
                    var rv = r.listadivcontraos || [];
                    yaConsultado = true;

                    if (tablaPa) { tablaPa.setData(pa); }
                    if (tablaPb) { tablaPb.setData(pb); }
                    if (tablaR)  { tablaR.setData(rv); }

                    $('#cntTabPa').text(pa.length);
                    $('#cntTabPb').text(pb.length);
                    $('#cntTabR').text(rv.length);

                    aplicarFiltro();
                    sicToast('Consulta completada (' + (pa.length + pb.length + rv.length) + ' registros en 3 pestañas).', 'success');

                    if (exportarAlTerminar) {
                        ejecutarDescargaExcel();
                    }
                } else {
                    sicToast(r.message || 'No se pudo obtener el reporte.', 'error');
                }
            }
        });
    }

    $root.on('click', '.buscarreporteov', function (e) {
        e.preventDefault();
        consultarReporte(false);
    });

    // ── Exportar Excel .xlsx con las 3 hojas exactas de meta ────────────
    function ejecutarDescargaExcel() {
        var nombre = 'ReporteOV_FI_' + (fechaInicio() || '').replace(/-/g, '') + '_FF_' + (fechaFin() || '').replace(/-/g, '');
        sicDescargarExcelMultiHoja([
            { nombre: 'DIV Con o Sin CPE',      tabla: tablaPa },
            { nombre: 'DIV Con o Sin CPE Pago', tabla: tablaPb },
            { nombre: 'OV Contra OS',           tabla: tablaR }
        ], nombre);
    }

    $root.on('click', '.descargararchivo', function (e) {
        e.preventDefault();
        if (!validarFechas()) { return; }
        if (!yaConsultado) {
            consultarReporte(true);
            return;
        }
        ejecutarDescargaExcel();
    });

    // ── Filtro global rápido en las 3 tablas simultáneamente ────────────
    function aplicarFiltro() {
        var q = ($('#filtroReporteOV').val() || '').toLowerCase().trim();
        [tablaPa, tablaPb, tablaR].forEach(function (t) {
            if (!t) { return; }
            if (!q) { t.clearFilter(); return; }
            t.setFilter(function (data) {
                return Object.keys(data).some(function (k) {
                    return String(data[k] || '').toLowerCase().indexOf(q) !== -1;
                });
            });
        });
    }
    $('#filtroReporteOV').on('input', aplicarFiltro);

    // ── Doble clic: modal de consulta con todos los campos visibles ─────
    function mostrarDetalle(d, subtitulo, gruposCols) {
        if (!modalEl) { return; }
        var nro = d.NRO_DIV || d.NRO_OV || d.COD_ORDEN || 'Registro';
        var tit = d.TITULAR || d.CLIENTE || '';
        $('#detOvTitulo').text(nro + (tit ? ' · ' + tit : ''));
        $('#detOvCodigo').text(d.NRO_OV || d.COD_ORDEN || d.NRO_DIV || '—');
        $('#detOvSubtitulo').text(subtitulo);

        var hojasCols = [];
        gruposCols.forEach(function (g) {
            (g.columns || []).forEach(function (c) { hojasCols.push(c); });
        });

        var html = hojasCols.map(function (c) {
            var raw = d[c.field];
            var txt = (c.hozAlign === 'right') ? fmtNum(raw, 2) : (raw === null || raw === undefined || raw === '' ? '—' : String(raw));
            var ancho = String(txt).length > 38 ? 6 : 4;
            return '<div class="col-md-' + ancho + ' sic-detail-item">' +
                '<div class="sic-detail-label">' + esc(c.title) + '</div>' +
                '<div class="sic-detail-value">' + esc(txt) + '</div>' +
            '</div>';
        }).join('');

        $('#detOvContenido').html(html);
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
});
