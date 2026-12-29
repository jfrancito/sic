/* =========================================================================
   Opción: Reporte de Compras Sin CPE
   (gestion-de-compras-sin-cpe)
   Migrado desde meta/ComprasSinCpeController
   Exactas 12 columnas de meta en el mismo orden.
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#comprassincpe');
    if (!$root.length) { return; }

    var yaConsultado = false;

    function ruta(path) { return (window.baseUrl || '').replace(/\/$/, '') + path; }
    function token()    { return $('#token').val(); }
    function idopcion() { return $('#idopcion').val(); }
    function fmtNum(v)  {
        return Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    function colTexto(title, field, minW) {
        return { title: title, field: field || title, minWidth: minW || 135, headerFilter: 'input', headerFilterPlaceholder: 'Filtrar…' };
    }
    function colMonto(title, field) {
        return {
            title: title, field: field || title, width: 145, hozAlign: 'right', cssClass: 'sic-num',
            excelNumFmt: '#,##0.00',
            bottomCalc: 'sum',
            formatter: function (cell) { return fmtNum(cell.getValue()); },
            bottomCalcFormatter: function (cell) { return fmtNum(cell.getValue()); }
        };
    }

    var tabla = sicCrearTabla('#tablaComprasSinCpe', {
        data: [],
        placeholder: 'No se encontraron registros.',
        columns: [
            colTexto('NOM_EMPR', 'NOM_EMPR', 200),
            colTexto('NOM_CENTRO', 'NOM_CENTRO', 150),
            colTexto('COD_DOCUMENTO_CTBLE', 'COD_DOCUMENTO_CTBLE', 175),
            colTexto('NRO_SERIE', 'NRO_SERIE', 110),
            colTexto('NRO_DOC', 'NRO_DOC', 130),
            colTexto('TIPO_DOC', 'TIPO_DOC', 180),
            colTexto('EMPR_EMISOR', 'EMPR_EMISOR', 230),
            colTexto('FEC_EMISION', 'FEC_EMISION', 130),
            colTexto('MONEDA', 'MONEDA', 115),
            colMonto('CAN_TOTAL', 'CAN_TOTAL'),
            colMonto('CAN_SALDO_CAPITAL', 'CAN_SALDO_CAPITAL'),
            colTexto('REGISTRADOR_POR', 'REGISTRADOR_POR', 190)
        ]
    });

    function consultarReporte(exportarAlTerminar) {
        sicAjaxPost('/ajax-reporte-compras-sin-cpe', {
            _token: token(),
            idopcion: idopcion()
        }, {
            mensaje: 'Consultando Reporte de Compras Sin CPE…',
            btn: $root.find('.buscareporte'),
            onSuccess: function (r) {
                if (r.success) {
                    var datos = r.data || [];
                    yaConsultado = true;

                    if (tabla) { tabla.setData(datos); }

                    sicToast('Consulta completada (' + datos.length + ' registros).', 'success');

                    if (exportarAlTerminar) {
                        ejecutarDescargaExcel();
                    }
                } else {
                    sicToast(r.message || 'No se pudo obtener el reporte.', 'error');
                }
            }
        });
    }

    function ejecutarDescargaExcel() {
        if (!tabla || !(tabla.getData('active') || []).length) {
            sicToast('No hay registros para exportar.', 'warning');
            return;
        }
        var hoy = new Date().toISOString().slice(0, 10).replace(/-/g, '');
        sicDescargarExcel(tabla, 'Reporte_Compras_Sin_CPE_' + hoy, 'Compras Sin CPE');
    }

    $root.on('click', '.buscareporte', function (e) {
        e.preventDefault();
        consultarReporte(false);
    });

    $root.on('click', '.descargararchivo', function (e) {
        e.preventDefault();
        if (!yaConsultado) {
            consultarReporte(true);
            return;
        }
        ejecutarDescargaExcel();
    });

    // Carga automática al entrar deshabilitada (el usuario presiona Buscar)
    // setTimeout(function () {
    //     consultarReporte(false);
    // }, 100);
});
