$(function () {
    'use strict';

    const $raiz = $('#formato_ventas');
    if (!$raiz.length) return;

    const tablaEl = document.getElementById('tablaFormatoVentas');

    function token() { return $('#token').val(); }
    function idopcion() { return $('#idopcion').val(); }

    const fmt2 = function (cell) {
        const val = parseFloat(cell.getValue() || 0);
        return (isNaN(val) ? 0 : val).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    };

    const fmt4 = function (cell) {
        const val = parseFloat(cell.getValue() || 0);
        return (isNaN(val) ? 0 : val).toLocaleString('en-US', {
            minimumFractionDigits: 4,
            maximumFractionDigits: 4
        });
    };

    let datosIniciales = [];
    try {
        datosIniciales = JSON.parse(tablaEl.getAttribute('data-datos') || '[]');
    } catch (e) {
        datosIniciales = [];
    }

    // 29 columnas exactas en el mismo orden de proyecto/meta
    const tabla = sicCrearTabla(tablaEl, {
        data: datosIniciales,
        pagination: false,
        placeholder: 'Seleccione rango de fechas y pulse Buscar.',
        columns: [
            { title: 'ID', field: 'ID_CORRELATIVO', width: 65, hozAlign: 'center', frozen: true },
            { title: 'CUENTA CONTABLE', field: 'CUENTA_CONTABLE', width: 130, headerFilter: 'input' },
            { title: 'TIPO VENTA', field: 'TIPO_VENTA', width: 130, headerFilter: 'input' },
            { title: 'PERIODO', field: 'PERIODO', width: 100, hozAlign: 'center', headerFilter: 'input' },
            { title: 'CUO', field: 'CUO', width: 150, headerFilter: 'input' },
            { title: 'N° CORRELATIVO ASIENTO', field: 'NRO_ASIENTO', width: 140, headerFilter: 'input' },
            { title: 'FECHA EMISIÓN', field: 'FECHA_EMISION', width: 115, hozAlign: 'center', headerFilter: 'input' },
            { title: 'FECHA VENCIMIENTO / PAGO', field: 'FECHA_VENCIMIENTO', width: 125, hozAlign: 'center', headerFilter: 'input' },
            { title: 'TIPO CP', field: 'COD_SUNAT_DOCUMENTO', width: 85, hozAlign: 'center', headerFilter: 'input' },
            { title: 'N° SERIE CP', field: 'SERIE', width: 100, headerFilter: 'input' },
            { title: 'NÚMERO CP', field: 'NUMERO', width: 120, headerFilter: 'input' },
            { title: 'DESCRIPCIÓN CP', field: 'TIPO_DESCRIPCION', minWidth: 160, headerFilter: 'input' },
            { title: 'TIPO DOC. CLIENTE', field: 'COD_SUNAT_TIPO', width: 95, hozAlign: 'center', headerFilter: 'input' },
            { title: 'N° DOC. CLIENTE', field: 'NUMERO_DOCUMENTO', width: 130, headerFilter: 'input' },
            { title: 'RAZÓN SOCIAL CLIENTE', field: 'NOMBRE_EMPRESA', minWidth: 230, headerFilter: 'input' },
            { title: 'VALOR FACTURADO EXPORTACIÓN', field: 'VALOR_FACTURADO_EXPORTACION', width: 145, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt2, bottomCalc: 'sum', bottomCalcFormatter: fmt2 },
            { title: 'BASE IMPONIBLE IGV', field: 'BASE_IMPONIBLE_IGV', width: 140, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt2, bottomCalc: 'sum', bottomCalcFormatter: fmt2 },
            { title: 'IGV', field: 'IGV', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt2, bottomCalc: 'sum', bottomCalcFormatter: fmt2 },
            { title: 'EXONERADA', field: 'EXONERADA', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt2, bottomCalc: 'sum', bottomCalcFormatter: fmt2 },
            { title: 'INAFECTA', field: 'INAFECTA', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt2, bottomCalc: 'sum', bottomCalcFormatter: fmt2 },
            { title: 'BASE IMPONIBLE IVAP', field: 'BASE_IMPONIBLE_IVAP', width: 140, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt2, bottomCalc: 'sum', bottomCalcFormatter: fmt2 },
            { title: 'IVAP', field: 'IVAP', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt2, bottomCalc: 'sum', bottomCalcFormatter: fmt2 },
            { title: 'IMPORTE TOTAL', field: 'TOTAL', width: 135, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt2, bottomCalc: 'sum', bottomCalcFormatter: fmt2 },
            { title: 'TIPO DE CAMBIO', field: 'TIPO_CAMBIO', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: fmt4 },
            { title: 'FECHA CP REF.', field: 'FECHA_DOC_MOD', width: 115, hozAlign: 'center', headerFilter: 'input' },
            { title: 'TIPO CP REF.', field: 'TIPO_DOC_MOD', width: 95, hozAlign: 'center', headerFilter: 'input' },
            { title: 'SERIE CP REF.', field: 'SERIE_DOC_MOD', width: 105, headerFilter: 'input' },
            { title: 'N° CP REF.', field: 'NRO_DOC_MOD', width: 125, headerFilter: 'input' },
            { title: 'ESTADO', field: 'ESTADO_INDICE', width: 95, hozAlign: 'center', headerFilter: 'input' }
        ]
    });

    function buscarFormatoVentas() {
        const fechaInicio = $('#startDate').val();
        const fechaFin = $('#endDate').val();

        if (!fechaInicio) {
            Swal.fire('Validación', 'Seleccione una fecha de inicio.', 'warning');
            return;
        }
        if (!fechaFin) {
            Swal.fire('Validación', 'Seleccione una fecha fin.', 'warning');
            return;
        }
        if (fechaFin < fechaInicio) {
            Swal.fire('Validación', 'La fecha fin debe ser mayor o igual a la fecha de inicio.', 'warning');
            return;
        }

        sicAjaxPost('/ajax-asiento-formato-ventas', {
            _token: token(),
            idopcion: idopcion(),
            fecha_inicio: fechaInicio,
            fecha_fin: fechaFin
        }, {
            btn: '#btnBuscarFormatoVentas',
            mensaje: 'Consultando registro de ventas...',
            onSuccess: function (r) {
                const data = r.data || [];
                tabla.setData(data);
                $('#contadorVentasEmitidas').text(data.length);
                sicToast('Se encontraron ' + data.length + ' registros.', 'info');
            }
        });
    }

    $('#btnBuscarFormatoVentas').on('click', buscarFormatoVentas);

    $('#btnDescargarFormatoVentas').on('click', function () {
        if (!tabla.getDataCount()) {
            sicToast('No hay registros cargados para exportar.', 'warning');
            return;
        }
        sicDescargarExcel(tabla, 'FormatoAsientosVentas', 'Ventas Emitidas');
    });
});
