/* =========================================================================
   Opción: Reporte de Verificación Compra Venta
   (gestion-de-verificacion-compra-venta)
   Migrado desde meta/VerificacionCompraVentaController
   Exactas 3 columnas de meta: TIPO_DOC, NRO_DOC_EMPRESA, NOMBRE_DOC_EMPRESA.
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#verificacioncompraventa');
    if (!$root.length) { return; }

    var $form = $('#formVerificacionCompraVenta');
    var yaConsultado = false;

    function ruta(path)    { return (window.baseUrl || '').replace(/\/$/, '') + path; }
    function token()       { return $('#token').val() || $form.find('input[name="_token"]').val(); }
    function idopcion()    { return $('#idopcion').val(); }
    function fechaInicio() { return $('#fecha_inicio').val(); }
    function fechaFin()    { return $('#fecha_fin').val(); }

    var tabla = sicCrearTabla('#tablaVerificacionCompraVenta', {
        data: [],
        layout: 'fitColumns',
        placeholder: 'No se encontraron registros para las fechas seleccionadas.',
        columns: [
            { title: 'TIPO_DOC',           field: 'TIPO_DOC',           minWidth: 160, headerFilter: 'input', headerFilterPlaceholder: 'Filtrar…' },
            { title: 'NRO_DOC_EMPRESA',    field: 'NRO_DOC_EMPRESA',    minWidth: 180, headerFilter: 'input', headerFilterPlaceholder: 'Filtrar…' },
            { title: 'NOMBRE_DOC_EMPRESA', field: 'NOMBRE_DOC_EMPRESA', minWidth: 320, headerFilter: 'input', headerFilterPlaceholder: 'Filtrar…' }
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

        sicAjaxPost('/ajax-reporte-verificacion-compra-venta', {
            _token: token(),
            idopcion: idopcion(),
            fecha_inicio: fechaInicio(),
            fecha_fin: fechaFin()
        }, {
            mensaje: 'Consultando Reporte de Verificación Compra Venta…',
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
        var nombre = 'Reporte_Verificacion_Compra_Venta_' + (fechaInicio() || '').replace(/-/g, '') + '_' + (fechaFin() || '').replace(/-/g, '');
        sicDescargarExcel(tabla, nombre, 'Verificacion Compra Venta');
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

    // Carga automática al entrar deshabilitada (el usuario presiona Buscar)
    // setTimeout(function () {
    //     consultarReporte(false);
    // }, 100);
});
