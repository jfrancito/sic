/* =========================================================================
   Opción: Reporte de Documentos Compra/Venta Terceros Titulares
   (gestion-de-terceros-titulares)
   Migrado desde meta/TercerosTitularesController
   Columnas dinámicas en el orden exacto devuelto por USP_REPORTE_DOCUMENTOS_COMPRA_VENTA.
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#tercerostitulares');
    if (!$root.length) { return; }

    var $form = $('#formTercerosTitulares');
    var yaConsultado = false;

    function ruta(path)    { return (window.baseUrl || '').replace(/\/$/, '') + path; }
    function token()       { return $('#token').val() || $form.find('input[name="_token"]').val(); }
    function idopcion()    { return $('#idopcion').val(); }
    function fechaInicio() { return $('#fecha_inicio').val(); }
    function fechaFin()    { return $('#fecha_fin').val(); }

    var tabla = sicCrearTabla('#tablaTercerosTitulares', {
        data: [],
        placeholder: 'No se encontraron registros para las fechas seleccionadas.',
        columns: []
    });

    function construirColumnas(columnas) {
        return (columnas || []).map(function (col) {
            return {
                title: String(col).toUpperCase(),
                field: col,
                minWidth: 140,
                headerFilter: 'input',
                headerFilterPlaceholder: 'Filtrar…'
            };
        });
    }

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

        sicAjaxPost('/ajax-reporte-terceros-titulares', {
            _token: token(),
            idopcion: idopcion(),
            fecha_inicio: fechaInicio(),
            fecha_fin: fechaFin()
        }, {
            mensaje: 'Consultando Reporte de Terceros Titulares…',
            btn: $root.find('.buscareporte'),
            onSuccess: function (r) {
                if (r.success) {
                    var datos = r.data || [];
                    var cols  = r.columnas || [];
                    yaConsultado = true;

                    if (tabla) {
                        tabla.setColumns(construirColumnas(cols));
                        tabla.setData(datos);
                    }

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
        var nombre = 'Reporte_Terceros_Titulares_' + (fechaInicio() || '').replace(/-/g, '') + '_' + (fechaFin() || '').replace(/-/g, '');
        sicDescargarExcel(tabla, nombre, 'Terceros Titulares');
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
