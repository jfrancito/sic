/**
 * Migración de Compras
 */
$(function () {
    'use strict';

    var $root = $('#migracionComprasPage');
    if (!$root.length) { return; }

    var idopcion = $root.data('idopcion') || $('#idopcion').val() || '';
    sicInitSelect2($root);

    var datosInit = [];
    try { datosInit = JSON.parse($('#tablaMigracionCompras').attr('data-datos') || '[]'); } catch (e) { datosInit = []; }

    var tabla = sicCrearTabla('#tablaMigracionCompras', {
        data: datosInit,
        layout: 'fitColumns',
        columns: [
            { title: 'TIPO OPERACIÓN', field: 'TXT_CATEGORIA_TIPO_ASIENTO', minWidth: 150, widthGrow: 1 },
            { title: 'FECHA', field: 'FEC_ASIENTO', width: 115, hozAlign: 'center', headerHozAlign: 'center' },
            { title: 'N° REGISTRO', field: 'NRO_ASIENTO', width: 130, hozAlign: 'center', headerHozAlign: 'center' },
            { title: 'DOCUMENTO', field: 'DOCUMENTO', width: 160 },
            { title: 'ID REFERENCIA', field: 'COD_ASIENTO', width: 160 },
            { title: 'RAZÓN SOCIAL', field: 'TXT_EMPR_CLI', minWidth: 220, widthGrow: 2 },
            { title: 'PROCESO', field: 'REF_FACTURA', width: 150 },
            { title: 'ESTADO PROCESO', field: 'NRO_DUA', width: 150 }
        ]
    });

    $('#mc_anio').on('change', function () {
        var anio = $(this).val() || '';
        sicAjaxPost(window.baseUrl + '/ajax-combo-periodo-migracion-compras', { anio: anio }, {
            mensaje: 'Cargando periodos…',
            onSuccess: function (res) {
                var $sel = $('#mc_periodo_id');
                $sel.empty();
                var opts = res.data || {};
                Object.keys(opts).forEach(function (k) {
                    $sel.append($('<option>', { value: k, text: opts[k] }));
                });
                $sel.val('').trigger('change');
            }
        });
    });

    $('#btnBuscarMigracionCompras').on('click', function () {
        var anio = $('#mc_anio').val() || '';
        var periodoId = $('#mc_periodo_id').val() || '';
        if (!anio) {
            sicToast('Seleccione un año.', 'warning');
            return;
        }
        if (!periodoId) {
            sicToast('Seleccione un periodo.', 'warning');
            return;
        }
        sicAjaxPost(window.baseUrl + '/ajax-listado-compras-migracion', {
            anio: anio,
            periodo_id: periodoId,
            idopcion: idopcion
        }, {
            mensaje: 'Consultando asientos de migración…',
            btn: $(this),
            onSuccess: function (res) {
                tabla.setData(res.data || []);
                sicToast('Se cargaron ' + (res.data || []).length + ' registro(s).', 'success');
            }
        });
    });

    $('#formMigracionCompras').on('submit', function (e) {
        e.preventDefault();
        var form = this;
        if (!$('#mc_select_file').val()) {
            Swal.fire({ icon: 'warning', title: 'Archivo requerido', text: 'Seleccione un archivo Excel (.xlsx) o CSV antes de subir.' });
            return;
        }
        sicConfirmar({
            title: '¿Confirmar importación?',
            text: 'Se procesarán e importarán los asientos contables del archivo seleccionado.',
            confirmText: 'Sí, importar'
        }, function () {
            abrircargando('Importando comprobantes de compras…');
            form.submit();
        });
    });

    $('a[href*="descargar-formato-compras-migracion"]').on('click', function (e) {
        e.preventDefault();
        var url = $(this).attr('href');
        abrircargando('Descargando formato…');
        fetch(url)
            .then(function (resp) {
                if (!resp.ok) throw new Error('Error al descargar');
                var disp = resp.headers.get('Content-Disposition') || '';
                var match = disp.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/);
                var filename = match ? match[1].replace(/['"]/g, '') : 'formato.xlsx';
                return resp.blob().then(function (blob) { return { blob: blob, filename: filename }; });
            })
            .then(function (data) {
                var a = document.createElement('a');
                a.href = URL.createObjectURL(data.blob);
                a.download = data.filename;
                document.body.appendChild(a);
                a.click();
                a.remove();
                URL.revokeObjectURL(a.href);
            })
            .catch(function () {
                window.location.href = url;
            })
            .finally(function () {
                setTimeout(cerrarcargando, 400);
            });
    });

    $('#btnExcelMigracionCompras').on('click', function () {
        abrircargando('Exportando Excel…');
        setTimeout(function () {
            try {
                sicDescargarExcel(tabla, 'Migracion_Compras', 'Migracion Compras');
            } finally {
                setTimeout(cerrarcargando, 400);
            }
        }, 100);
    });
});
