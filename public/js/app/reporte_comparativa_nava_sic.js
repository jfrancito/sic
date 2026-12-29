$(function () {
    'use strict';

    const $raiz = $('#reporte_comparativa_nava_sic');
    if (!$raiz.length) return;

    const tabla1El = document.getElementById('tablaComparativaNavaSic');
    const tabla2El = document.getElementById('tablaDetalleSaldos');

    // Asegurar step="0.0001" y min="0" en inputs numéricos
    $('#tc_venta, #tc_compra').attr({ step: '0.0001', min: '0' });

    function token() { return $('#token').val(); }
    function idopcion() { return $('#idopcion').val(); }

    const fmt4 = function (cell) {
        const val = parseFloat(cell.getValue() || 0);
        return (isNaN(val) ? 0 : val).toLocaleString('en-US', {
            minimumFractionDigits: 4,
            maximumFractionDigits: 4
        });
    };

    const fmtFecha = function (cell) {
        const val = cell.getValue();
        if (!val) return '';
        const fecha = String(val).substring(0, 10);
        const partes = fecha.split('-');
        return partes.length === 3 ? (partes[2] + '-' + partes[1] + '-' + partes[0]) : val;
    };

    // Tabla 1: Comparativa Nava vs SIC (10 columnas exactas de meta)
    const tabla1 = sicCrearTabla(tabla1El, {
        data: [],
        pagination: false,
        placeholder: 'Ingrese Fecha Corte, TC Venta y TC Compra y pulse Buscar.',
        columns: [
            { title: 'Cliente / Proveedor', field: 'NOM_EMPR', minWidth: 230, headerFilter: 'input' },
            { title: 'RUC / DNI', field: 'NRO_DOCUMENTO', width: 120, headerFilter: 'input' },
            { title: 'Lote', field: 'COD_LOTE', width: 130, headerFilter: 'input' },
            { title: 'Cta Contable', field: 'TXT_CUENTA_CONTABLE', width: 120, headerFilter: 'input' },
            { title: 'Glosa', field: 'TXT_GLOSA', minWidth: 220, headerFilter: 'input' },
            { title: 'Debe MN', field: 'CAN_DEBE_MN', width: 130, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt4, bottomCalc: 'sum', bottomCalcFormatter: fmt4 },
            { title: 'Haber MN', field: 'CAN_HABER_MN', width: 130, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt4, bottomCalc: 'sum', bottomCalcFormatter: fmt4 },
            { title: 'Debe ME', field: 'CAN_DEBE_ME', width: 130, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt4, bottomCalc: 'sum', bottomCalcFormatter: fmt4 },
            { title: 'Haber ME', field: 'CAN_HABER_ME', width: 130, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt4, bottomCalc: 'sum', bottomCalcFormatter: fmt4 },
            { title: 'Doc SIC', field: 'DOC_SIC', minWidth: 160, headerFilter: 'input' }
        ]
    });

    // Tabla 2: Detalle de Saldos (19 columnas exactas de meta)
    const tabla2 = sicCrearTabla(tabla2El, {
        data: [],
        pagination: false,
        placeholder: 'No hay registros de detalle de saldos.',
        columns: [
            { title: 'Días Transc.', field: 'diasTranscurridos', width: 105, hozAlign: 'center', headerFilter: 'input' },
            { title: 'Nro. Documento', field: 'NroDocumento', width: 140, headerFilter: 'input' },
            { title: 'Tipo Documento', field: 'TipoDocumento', width: 140, headerFilter: 'input' },
            { title: 'Fecha Doc.', field: 'FecDocumento', width: 115, hozAlign: 'center', formatter: fmtFecha, headerFilter: 'input' },
            { title: 'ID Documento', field: 'idDocumento', width: 145, headerFilter: 'input' },
            { title: 'Centro', field: 'Centro', width: 120, headerFilter: 'input' },
            { title: 'T. Cambio', field: 'Tcambio', width: 105, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt4 },
            { title: 'Nro. Contrato', field: 'NRO_CONTRATO', width: 135, headerFilter: 'input' },
            { title: 'Tipo Contrato', field: 'TIPO_CONTRATO', width: 135, headerFilter: 'input' },
            { title: 'Cliente / Proveedor', field: 'NOM_CLIENTE', minWidth: 230, headerFilter: 'input' },
            { title: 'Moneda', field: 'SIM_MONEDA', width: 85, hozAlign: 'center', headerFilter: 'input' },
            { title: 'Capital', field: 'CAN_CAPITAL', width: 130, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt4, bottomCalc: 'sum', bottomCalcFormatter: fmt4 },
            { title: 'Capital Saldo', field: 'CAN_CAPITAL_SALDO', width: 135, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt4, bottomCalc: 'sum', bottomCalcFormatter: fmt4 },
            { title: 'Capital Saldo ME', field: 'CAN_CAPITAL_SALDO_ME', width: 145, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt4, bottomCalc: 'sum', bottomCalcFormatter: fmt4 },
            { title: 'Interés Saldo', field: 'CAN_INTERES_SALDO', width: 130, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt4, bottomCalc: 'sum', bottomCalcFormatter: fmt4 },
            { title: 'Saldo Total', field: 'CAN_SALDO', width: 130, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt4, bottomCalc: 'sum', bottomCalcFormatter: fmt4 },
            { title: 'TEA', field: 'CAN_TEA', width: 100, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt4 },
            { title: 'Tot. Doc', field: 'TOT_DOC', width: 130, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt4, bottomCalc: 'sum', bottomCalcFormatter: fmt4 },
            { title: 'Cod. Asiento Movimiento', field: 'COD_ASIENTO_MOVIMIENTO', width: 165, headerFilter: 'input' }
        ]
    });

    // Redibujar tabla al cambiar de pestaña
    $('#tab-comparativa-btn').on('shown.bs.tab', function () { tabla1.redraw(true); });
    $('#tab-detalle-btn').on('shown.bs.tab', function () { tabla2.redraw(true); });

    function validarFiltros() {
        const fechaFin = $('#fecha_fin').val();
        const tcVenta = $('#tc_venta').val();
        const tcCompra = $('#tc_compra').val();

        if (!fechaFin) {
            Swal.fire('Validación', 'Seleccione una fecha de corte.', 'warning');
            return false;
        }
        if (tcVenta === '') {
            Swal.fire('Validación', 'Ingrese el tipo de cambio venta.', 'warning');
            return false;
        }
        if (tcCompra === '') {
            Swal.fire('Validación', 'Ingrese el tipo de cambio compra.', 'warning');
            return false;
        }
        return true;
    }

    $('#btnBuscarComparativa').on('click', function () {
        if (!validarFiltros()) return;

        sicAjaxPost('/ajax-buscar-comparativa-nava-sic', {
            _token: token(),
            idopcion: idopcion(),
            fecha_fin: $('#fecha_fin').val(),
            tc_venta: $('#tc_venta').val(),
            tc_compra: $('#tc_compra').val()
        }, {
            btn: '#btnBuscarComparativa',
            mensaje: 'Generando comparativa Nava vs SIC...',
            onSuccess: function (r) {
                const d1 = r.tabla1 || [];
                const d2 = r.tabla2 || [];
                tabla1.setData(d1);
                tabla2.setData(d2);
                $('#contadorTabla1').text(d1.length);
                $('#contadorTabla2').text(d2.length);
                sicToast('Comparativa: ' + d1.length + ' | Detalle: ' + d2.length + ' registros.', 'info');
            }
        });
    });

    $('#btnDescargarComparativa').on('click', function () {
        if (!tabla1.getDataCount() && !tabla2.getDataCount()) {
            sicToast('No hay datos cargados para exportar.', 'warning');
            return;
        }
        sicDescargarExcelMultiHoja([
            { nombre: 'Comparativa Nava SIC', tabla: tabla1 },
            { nombre: 'Detalle Saldos', tabla: tabla2 }
        ], 'Reporte-Comparativa-Nava-SIC');
    });
});
