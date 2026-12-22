/* =========================================================================
   Opción: Reporte Contratos Estibas Sin Canje
   (gestion-de-contrato-estiba-canje)
   Migrado desde meta/ReporteContratoEstibaCanjeController
   Exactas 14 columnas de meta en el mismo orden.
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#contratoestibacanje');
    if (!$root.length) { return; }

    var $form = $('#formContratoEstiba');
    var yaConsultado = false;

    function ruta(path)    { return (window.baseUrl || '').replace(/\/$/, '') + path; }
    function token()       { return $('#token').val() || $form.find('input[name="_token"]').val(); }
    function idopcion()    { return $('#idopcion').val(); }
    function fechaInicio() { return $('#fecha_inicio').val(); }
    function fechaFin()    { return $('#fecha_fin').val(); }
    function esc(v)        { return $('<span>').text(v === null || v === undefined ? '' : String(v)).html(); }
    function fmtNum(v)     {
        return Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    function colTexto(title, field, minW, align) {
        var def = { title: title, field: field || title, minWidth: minW || 130, headerFilter: 'input', headerFilterPlaceholder: 'Filtrar…' };
        if (align) { def.hozAlign = align; }
        return def;
    }

    var tabla = sicCrearTabla('#tablaContratoEstibaCanje', {
        data: [],
        placeholder: 'Seleccione rango de fechas y presione Buscar.',
        columns: [
            colTexto('NOM_CORTO', 'NOM_CORTO', 120),
            colTexto('CENTRO', 'CENTRO', 135),
            colTexto('GRUPO', 'GRUPO', 135),
            colTexto('FECHA', 'FECHA', 115, 'center'),
            colTexto('CODIGO', 'CODIGO', 145),
            colTexto('NRO_DOC', 'NRO_DOC', 145),
            {
                title: 'ESTADO', field: 'ESTADO', minWidth: 115, hozAlign: 'center',
                headerFilter: 'input', headerFilterPlaceholder: 'Filtrar…',
                formatter: function (cell) {
                    var val = String(cell.getValue() || '').trim();
                    if (val === 'ACTIVO') {
                        return '<span class="badge bg-success bg-opacity-10 text-success fw-semibold px-2 py-1">' + esc(val) + '</span>';
                    }
                    if (val === 'ANULADO') {
                        return '<span class="badge bg-danger bg-opacity-10 text-danger fw-semibold px-2 py-1">' + esc(val) + '</span>';
                    }
                    return '<span class="badge bg-secondary bg-opacity-10 text-secondary fw-semibold px-2 py-1">' + esc(val) + '</span>';
                }
            },
            colTexto('PROVEEDOR', 'PROVEEDOR', 220),
            colTexto('SERVICIO', 'SERVICIO', 210),
            {
                title: 'IMPORTE', field: 'IMPORTE', width: 135, hozAlign: 'right', cssClass: 'sic-num',
                excelNumFmt: '#,##0.00',
                bottomCalc: 'sum',
                formatter: function (cell) { return fmtNum(cell.getValue()); },
                bottomCalcFormatter: function (cell) { return fmtNum(cell.getValue()); }
            },
            colTexto('USUARIO', 'USUARIO', 165),
            colTexto('GLOSA', 'GLOSA', 240),
            colTexto('INDICADOR MERGE', 'IND_MERGE', 150),
            colTexto('ESTADO MERGE', 'ESTADO_MERGE', 150)
        ]
    });

    function validarFechas() {
        if (!sicValidarForm($form)) { return false; }
        if (fechaFin() < fechaInicio()) {
            $('#fecha_fin').addClass('sic-is-invalid');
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

    function consultarReporte(exportarAlTerminar) {
        if (!validarFechas()) { return; }

        sicAjaxPost('/ajax-lista-reporte-contrato-estiba-canje', {
            _token: token(),
            idopcion: idopcion(),
            fecha_inicio: fechaInicio(),
            fecha_fin: fechaFin()
        }, {
            mensaje: 'Consultando Reporte Contratos Estibas Sin Canje…',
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
        var nombre = 'Reporte_Contratos_Estibas_Sin_Canje_' + (fechaInicio() || '').replace(/-/g, '') + '_' + (fechaFin() || '').replace(/-/g, '');
        sicDescargarExcel(tabla, nombre, 'Contratos Estibas');
    }

    $root.on('click', '.buscareporte', function (e) {
        e.preventDefault();
        consultarReporte(false);
    });

    $root.on('click', '.descargararchivo', function (e) {
        e.preventDefault();
        if (!validarFechas()) { return; }
        if (!yaConsultado) {
            consultarReporte(true);
            return;
        }
        ejecutarDescargaExcel();
    });
});
