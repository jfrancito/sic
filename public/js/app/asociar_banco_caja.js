$(function () {
    'use strict';

    const $raiz = $('#asociar_banco_caja');
    if (!$raiz.length) return;

    const tablaEl = document.getElementById('tablaAsociarBancoCaja');
    const modalEl = document.getElementById('modalAsociarBancoCaja');
    const $modalContent = $('#modalAsociarBancoCajaContent');
    const modalInst = modalEl ? new bootstrap.Modal(modalEl) : null;

    function token() { return $('#token').val(); }
    function idopcion() { return $('#idopcion').val(); }

    let datosIniciales = [];
    try {
        datosIniciales = JSON.parse(tablaEl.getAttribute('data-datos') || '[]');
    } catch (e) {
        datosIniciales = [];
    }

    const tabla = sicCrearTabla(tablaEl, {
        data: datosIniciales,
        placeholder: 'No hay cajas ni bancos activos registrados.',
        columns: [
            { title: 'BANCO', field: 'BANCO', minWidth: 220, headerFilter: 'input' },
            { title: 'NRO. CUENTA', field: 'TXT_NRO_CCI', minWidth: 180, headerFilter: 'input' },
            { title: 'IND. CAJA', field: 'IND_CAJA', width: 110, hozAlign: 'center', headerFilter: 'input' },
            { title: 'IND. BANCO', field: 'IND_BANCO', width: 110, hozAlign: 'center', headerFilter: 'input' },
            { title: 'CUENTA ASOCIADA', field: 'CUENTA_ASOCIADA', minWidth: 280, headerFilter: 'input' }
        ],
        onDblClick: function (rowData) {
            abrirModalAsociar(rowData.COD_CAJA_BANCO);
        }
    });

    function abrirModalAsociar(bancoCajaId) {
        if (!bancoCajaId) return;

        sicAjaxPost('/ajax-modal-asociar-banco-caja', {
            _token: token(),
            banco_caja_id: bancoCajaId,
            idopcion: idopcion()
        }, {
            mensaje: 'Cargando configuración...',
            onSuccess: function (r) {
                if (!r.success || !r.html) {
                    sicToast(r.message || 'No se pudo cargar el modal.', 'error');
                    return;
                }
                $modalContent.html(r.html);
                sicInitSelect2($modalContent, modalEl);
                if (modalInst) {
                    modalInst.show();
                }
            }
        });
    }

    $modalContent.on('submit', '#formAsociarBancoCaja', function (e) {
        e.preventDefault();
        const $form = $(this);

        if (!sicValidarForm($form)) {
            return;
        }

        const payload = {
            _token: token(),
            caja_banco_id: $form.find('input[name="caja_banco_id"]').val(),
            cuenta_contable_id: $form.find('#cuenta_contable_id').val()
        };

        sicConfirmar({
            title: '¿Guardar asociación?',
            text: 'Se asociará la cuenta contable seleccionada a esta caja/banco.',
            confirmText: 'Sí, guardar'
        }, function () {
            sicAjaxPost('/guardar-asociacion-banco-caja/' + encodeURIComponent(idopcion()), payload, {
                btn: '#btnGuardarAsociacionCB',
                mensaje: 'Guardando asociación...',
                onSuccess: function (r) {
                    if (r.success) {
                        if (Array.isArray(r.data)) {
                            tabla.setData(r.data);
                        }
                        if (modalInst) {
                            modalInst.hide();
                        }
                        sicToast(r.message || 'Asociación guardada con éxito.', 'success');
                    } else {
                        sicToast(r.message || 'No se pudo guardar la asociación.', 'error');
                    }
                }
            });
        });
    });
});
