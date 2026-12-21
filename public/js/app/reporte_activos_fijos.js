/**
 * Reporte de Activos Fijos y Formatos Contables / PLE (reporte-activos-fijos)
 * Motor de tablas: Tabulator (vía sicCrearTabla en general.js)
 */
$(function () {
    'use strict';

    var $root = $('#reporteActivosFijos');
    if (!$root.length) { return; }

    var token = $('#token').val() || $('meta[name="csrf-token"]').attr('content');
    var tabla = null;

    sicInitSelect2($root);

    function fmtNum(cell) {
        return parseFloat(cell.getValue() || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    tabla = sicCrearTabla('#tablaReporteAF', {
        data: [],
        placeholder: 'Seleccione Año y Formato y presione "Vista Previa" para consultar los registros.',
        columns: [
            { title: 'ITEM PLE', field: 'item_ple', width: 115, frozen: true },
            { title: 'CUENTA', field: 'cuenta_activo', width: 105, hozAlign: 'center', headerHozAlign: 'center' },
            { title: 'CATEGORÍA', field: 'categoria', minWidth: 165 },
            { title: 'NOMBRE DEL ACTIVO', field: 'nombre', minWidth: 230, widthGrow: 2 },
            { title: 'FACTURA', field: 'factura', width: 130 },
            { title: 'FEC. INICIO DEP.', field: 'fecha_inicio_depreciacion', width: 125, hozAlign: 'center', headerHozAlign: 'center' },
            { title: 'TASA (%)', field: 'tasa_depreciacion', width: 90, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum },
            { title: 'BASE CÁLCULO', field: 'base_de_calculo', width: 130, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum, bottomCalc: 'sum', bottomCalcParams: { precision: 2 } },
            { title: 'DEP. ACUM. ANT.', field: 'depreciacion_acumulada_anio_anterior', width: 135, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum, bottomCalc: 'sum', bottomCalcParams: { precision: 2 } },
            { title: 'DEP. AÑO', field: 'depreciacion_anio', width: 125, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum, bottomCalc: 'sum', bottomCalcParams: { precision: 2 } },
            { title: 'DEP. ACUM. TOTAL', field: 'depreciacion_acumulada_total', width: 140, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum, bottomCalc: 'sum', bottomCalcParams: { precision: 2 } },
            { title: 'SALDO A DEPRECIAR', field: 'saldo_a_depreciar', width: 145, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum, bottomCalc: 'sum', bottomCalcParams: { precision: 2 } }
        ]
    });

    function cargarPreview() {
        var anio    = $('#rep_af_anio').val();
        var formato = $('#rep_af_formato').val();
        if (!anio) {
            sicToast('Seleccione un año', 'warning');
            return;
        }
        sicAjaxPost('/ajax-preview-reporte-activos-fijos', {
            _token: token,
            anio: anio,
            formato: formato
        }, {
            mensaje: 'Consultando reporte de activos fijos…',
            btn: '#btnPreviewReporteAF',
            onSuccess: function (res) {
                if (res && res.success && tabla) {
                    tabla.replaceData(res.data || []);
                    sicToast('Vista previa cargada (' + (res.data ? res.data.length : 0) + ' registros)');
                }
            }
        });
    }

    $('#btnPreviewReporteAF').on('click', cargarPreview);

    $('#btnExcelTabReporteAF').on('click', function () {
        if (!tabla || tabla.getDataCount() === 0) {
            sicToast('Primero cargue la Vista Previa o use el botón Descargar', 'info');
            return;
        }
        var anio    = $('#rep_af_anio').val() || '';
        var formato = $('#rep_af_formato').val() || 'reporte';
        sicDescargarExcel(tabla, 'Reporte_AF_' + formato + '_' + anio, 'Activos Fijos');
    });

    $('#formExportarIATR').on('submit', function (e) {
        if (!sicValidarForm($(this))) {
            e.preventDefault();
        }
    });
});
