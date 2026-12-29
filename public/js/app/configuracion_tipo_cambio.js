$(function () {
    'use strict';

    const $raiz = $('#configuracion_tipo_cambio');
    if (!$raiz.length) return;

    const tablaEl = document.getElementById('tablaTipoCambio');

    function token() { return $('#token').val(); }
    function idopcion() { return $('#idopcion').val(); }
    function anio() { return $('#anio').val(); }
    function mes() { return $('#mes').val(); }

    sicInitSelect2($raiz);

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

    const tabla = sicCrearTabla(tablaEl, {
        data: datosIniciales,
        layout: 'fitColumns',
        paginationSize: 31,
        paginationSizeSelector: [15, 31, 50, 100, true],
        placeholder: 'No existen registros de tipo de cambio para el año y mes seleccionados.',
        columns: [
            { title: 'FECHA', field: 'FECHA', minWidth: 110, widthGrow: 1.1, hozAlign: 'center', headerHozAlign: 'center', headerFilter: 'input' },
            { title: 'DÍA', field: 'DIA', minWidth: 75, widthGrow: 0.7, hozAlign: 'center', headerHozAlign: 'center', headerFilter: 'input' },
            { title: 'MES', field: 'MES', minWidth: 120, widthGrow: 1.2, hozAlign: 'center', headerHozAlign: 'center', headerFilter: 'input' },
            { title: 'AÑO', field: 'NRO_ANIO', minWidth: 85, widthGrow: 0.8, hozAlign: 'center', headerHozAlign: 'center', headerFilter: 'input' },
            { title: 'COMPRA SUNAT', field: 'CAN_COMPRA', minWidth: 125, widthGrow: 1.1, hozAlign: 'right', headerHozAlign: 'center', cssClass: 'sic-num', formatter: fmt4 },
            { title: 'VENTA SUNAT', field: 'CAN_VENTA', minWidth: 125, widthGrow: 1.1, hozAlign: 'right', headerHozAlign: 'center', cssClass: 'sic-num', formatter: fmt4 },
            {
                title: 'COMPRA SBS',
                field: 'CAN_COMPRA_SBS',
                minWidth: 125,
                widthGrow: 1.1,
                hozAlign: 'right',
                headerHozAlign: 'center',
                cssClass: 'sic-num',
                formatter: fmt4,
                editor: 'number',
                editorParams: { min: 0, step: 0.0001 },
                cellEdited: function (cell) {
                    cell.getRow().update({ _editado: true });
                    cell.getElement().classList.add('table-warning');
                }
            },
            {
                title: 'VENTA SBS',
                field: 'CAN_VENTA_SBS',
                minWidth: 125,
                widthGrow: 1.1,
                hozAlign: 'right',
                headerHozAlign: 'center',
                cssClass: 'sic-num',
                formatter: fmt4,
                editor: 'number',
                editorParams: { min: 0, step: 0.0001 },
                cellEdited: function (cell) {
                    cell.getRow().update({ _editado: true });
                    cell.getElement().classList.add('table-warning');
                }
            }
        ]
    });

    function buscarTipoCambio() {
        if (!anio()) {
            Swal.fire('Validación', 'Seleccione un año.', 'warning');
            return;
        }
        if (!mes()) {
            Swal.fire('Validación', 'Seleccione un mes.', 'warning');
            return;
        }

        sicAjaxPost('/ajax-tipo-cambio', {
            _token: token(),
            anio: anio(),
            mes: mes(),
            idopcion: idopcion()
        }, {
            btn: '#btnBuscarTipoCambio',
            mensaje: 'Consultando tipos de cambio...',
            onSuccess: function (r) {
                const data = r.data || [];
                tabla.setData(data);
                sicToast('Se cargaron ' + data.length + ' registros.', 'info');
            }
        });
    }

    $('#btnBuscarTipoCambio').on('click', buscarTipoCambio);

    $('#btnGuardarTipoCambio').on('click', function () {
        if (!anio() || !mes()) {
            Swal.fire('Validación', 'Seleccione año y mes.', 'warning');
            return;
        }

        const filasEditadas = tabla.getData()
            .filter(function (row) { return row._editado === true; })
            .map(function (row) {
                return {
                    fecha_tipo_cambio: row.FEC_CAMBIO_RAW,
                    can_compra_sbs: parseFloat(row.CAN_COMPRA_SBS || 0),
                    can_venta_sbs: parseFloat(row.CAN_VENTA_SBS || 0)
                };
            });

        if (!filasEditadas.length) {
            Swal.fire('Aviso', 'Por lo menos edite un tipo de cambio (clic en Compra SBS o Venta SBS).', 'warning');
            return;
        }

        sicConfirmar({
            title: '¿Guardar cambios?',
            text: 'Se actualizarán ' + filasEditadas.length + ' registro(s) de tipo de cambio SBS.',
            confirmText: 'Sí, guardar'
        }, function () {
            sicAjaxPost('/ajax-guardar-configuracion-tipo-cambio', {
                _token: token(),
                idopcion: idopcion(),
                anio: anio(),
                mes: mes(),
                data_tipo_cambio: filasEditadas
            }, {
                btn: '#btnGuardarTipoCambio',
                mensaje: 'Guardando tipos de cambio...',
                onSuccess: function (r) {
                    if (r.success) {
                        if (Array.isArray(r.data)) {
                            tabla.setData(r.data);
                        }
                        sicToast(r.message || 'Tipos de cambio guardados correctamente.', 'success');
                    } else {
                        sicToast(r.message || 'No se pudo guardar.', 'error');
                    }
                }
            });
        });
    });

    $('#formImportarTC').on('submit', function (e) {
        e.preventDefault();

        if (!anio()) {
            Swal.fire('Validación', 'Seleccione un año.', 'warning');
            return;
        }
        if (!mes()) {
            Swal.fire('Validación', 'Seleccione un mes.', 'warning');
            return;
        }
        const archivoInput = document.getElementById('formFile');
        if (!archivoInput.files || !archivoInput.files.length) {
            Swal.fire('Validación', 'Seleccione un archivo Excel (.xlsx) o CSV para subir.', 'warning');
            return;
        }

        sicConfirmar({
            title: '¿Importar archivo de Tipo de Cambio?',
            text: 'Se procesará el archivo "' + archivoInput.files[0].name + '" y se actualizarán los tipos de cambio.',
            confirmText: 'Sí, subir'
        }, function () {
            const formData = new FormData();
            formData.append('_token', token());
            formData.append('anio', anio());
            formData.append('mes', mes());
            formData.append('select_file', archivoInput.files[0]);

            const fullUrl = (window.baseUrl || '').replace(/\/$/, '') + '/gestion-configuracion-tipo-cambio/' + encodeURIComponent(idopcion()) + '/import';
            const $btn = $('#btnSubirTC').prop('disabled', true);
            if (typeof abrircargando === 'function') abrircargando('Importando tipos de cambio...');

            $.ajax({
                url: fullUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function (r) {
                    if (typeof cerrarcargando === 'function') cerrarcargando();
                    if (r.success) {
                        if (Array.isArray(r.data)) {
                            tabla.setData(r.data);
                        }
                        archivoInput.value = '';
                        sicToast(r.message || 'Archivo importado correctamente.', 'success');
                    } else {
                        Swal.fire('Error', r.message || 'No se pudo importar el archivo.', 'error');
                    }
                },
                error: function (xhr) {
                    if (typeof cerrarcargando === 'function') cerrarcargando();
                    if (typeof sicErrorAjax === 'function') sicErrorAjax(xhr);
                    else Swal.fire('Error', 'Ocurrió un error al subir el archivo.', 'error');
                },
                complete: function () {
                    $btn.prop('disabled', false);
                }
            });
        });
    });
});
