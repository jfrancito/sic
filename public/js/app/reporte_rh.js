/**
 * Reporte RH Revertidos SUNAT
 */
$(function () {
    'use strict';

    var $root = $('#reporteRhPage');
    if (!$root.length) { return; }

    function parseDatos(sel) {
        try { return JSON.parse($(sel).attr('data-datos') || '[]'); } catch (e) { return []; }
    }

    function fmtNum2(cell) {
        var n = parseFloat(cell.getValue() || 0);
        return isNaN(n) ? '0.00' : n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function toggleModo() {
        var esAuto = $('#rh_modo_auto').is(':checked');
        $('#rhBloqueAuto').toggleClass('d-none', !esAuto);
        $('#rhBloqueManual').toggleClass('d-none', esAuto);
    }
    $('input[name="modo"]').on('change', toggleModo);
    toggleModo();

    var tablaActual = sicCrearTabla('#tablaRhActual', {
        data: parseDatos('#tablaRhActual'),
        layout: 'fitColumns',
        columns: [
            { title: 'CÓDIGO OSIRIS', field: 'CODIGO_SISTEMA', width: 155 },
            { title: 'RUC PROVEEDOR', field: 'RUC_PROVEEDOR', width: 130, hozAlign: 'center' },
            { title: 'PROVEEDOR', field: 'NOM_PROVEEDOR', minWidth: 220, widthGrow: 2 },
            { title: 'COMPROBANTE RH', field: 'NRO_DOC_SISTEMA', width: 145, hozAlign: 'center' },
            { title: 'F. EMISIÓN', field: 'FEC_EMISION_SISTEMA', width: 115, hozAlign: 'center' },
            { title: 'TOTAL S/', field: 'TOTAL_SISTEMA', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
            { title: 'ESTADO OSIRIS', field: 'ESTADO_SISTEMA', width: 130, hozAlign: 'center' },
            { title: 'ESTADO SUNAT', field: 'ESTADO_SUNAT', width: 145, hozAlign: 'center' }
        ]
    });

    var tablaHistorial = sicCrearTabla('#tablaRhHistorial', {
        data: parseDatos('#tablaRhHistorial'),
        layout: 'fitColumns',
        columns: [
            {
                title: 'AUDITORÍA', field: 'estado_auditoria', width: 135, hozAlign: 'center',
                formatter: function (cell) {
                    var v = cell.getValue() || '';
                    var cls = v === 'REGULARIZADO' ? 'bg-success' : (v === 'HOY' ? 'bg-danger' : 'bg-warning text-dark');
                    return '<span class="badge ' + cls + '">' + v + '</span>';
                }
            },
            { title: 'RUC PROVEEDOR', field: 'RUC_PROVEEDOR', width: 130, hozAlign: 'center' },
            { title: 'NOMBRE PROVEEDOR', field: 'NOM_PROVEEDOR', minWidth: 210, widthGrow: 2 },
            { title: 'COMPROBANTE RH', field: 'COMPROBANTE', width: 140, hozAlign: 'center' },
            { title: 'F. EMISIÓN', field: 'FEC_EMISION', width: 110, hozAlign: 'center' },
            { title: 'TOTAL S/', field: 'CAN_TOTAL', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
            { title: 'ESTADO SUNAT', field: 'ESTADO_SUNAT', width: 130, hozAlign: 'center' },
            { title: 'ESTADO OSIRIS', field: 'ESTADO_OSIRIS', width: 130, hozAlign: 'center' },
            { title: '1RA DETECCIÓN', field: 'FEC_DETECCION', width: 140, hozAlign: 'center' },
            { title: 'NOTIF.', field: 'CANT_NOTIFICACIONES', width: 85, hozAlign: 'center' }
        ]
    });

    $('#tabsReporteRh button[data-bs-toggle="tab"]').on('shown.bs.tab', function () {
        tablaActual.redraw(true);
        tablaHistorial.redraw(true);
    });

    $('#formReporteRh').on('submit', function (e) {
        var esAuto = $('#rh_modo_auto').is(':checked');
        if (!esAuto && !$('#rh_select_file').val()) {
            e.preventDefault();
            Swal.fire({ icon: 'warning', title: 'Archivo requerido', text: 'Seleccione el archivo .txt descargado de SUNAT.' });
            return;
        }
        abrircargando('Procesando cruce de Recibos por Honorarios…');
    });

    $('#btnExcelRhActual').on('click', function () {
        sicDescargarExcel(tablaActual, 'Reporte_RH_Revertidos', 'Discrepancias RH');
    });

    $('#btnExcelRhHistorial').on('click', function () {
        sicDescargarExcel(tablaHistorial, 'Historial_Discrepancias_RH', 'Historial RH');
    });
});
