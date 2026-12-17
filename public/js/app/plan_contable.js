/* =========================================================================
   Opción: Plan Contable  (gestion-plan-contable)
   Usa helpers globales SIC (general.js):
   sicCrearTabla, sicDescargarExcel, sicAjaxPost, sicConfirmar, sicToast, sicInitSelect2
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#plancontable');
    if (!$root.length) { return; }

    var modalEl       = document.getElementById('modalPlanContable');
    var $modalContent = $('#modalPlanContableContent');
    var tablaEl       = document.getElementById('tablaPlanContable');
    var tabla         = null;

    function token()    { return $('#token').val(); }
    function idopcion() { return $('#idopcion').val(); }
    function anio()     { return $('#anio').val(); }

    sicInitSelect2($root);

    // ── Tabla Tabulator estandarizada ───────────────────────────────────
    var datosIniciales = [];
    try { datosIniciales = JSON.parse(tablaEl.getAttribute('data-cuentas') || '[]'); } catch (e) {}

    tabla = sicCrearTabla(tablaEl, {
        data: datosIniciales,
        placeholder: 'No hay cuentas contables para el año seleccionado.',
        rowFormatter: function (row) {
            var d = row.getData();
            var el = row.getElement();
            el.classList.remove('sic-nivel-1', 'sic-nivel-2');
            if (Number(d.nivel) === 1) { el.classList.add('sic-nivel-1'); }
            else if (Number(d.nivel) === 2) { el.classList.add('sic-nivel-2'); }
        },
        onDblClick: function (data) {
            abrirModal('M', data.id);
        },
        columns: [
            { title: 'AÑO', field: 'anio', width: 75, hozAlign: 'center', frozen: true },
            {
                title: 'NRO. CUENTA', field: 'nro_cuenta', width: 135, frozen: true,
                headerFilter: 'input', headerFilterPlaceholder: 'Cuenta…',
                formatter: function (cell) {
                    var v = cell.getValue() || '';
                    return '<span class="sic-badge-cuenta">' + $('<span>').text(v).html() + '</span>';
                }
            },
            { title: 'NIVEL', field: 'nivel', width: 80, hozAlign: 'center', headerFilter: 'input', headerFilterPlaceholder: 'Niv.' },
            { title: 'NOMBRE', field: 'nombre', minWidth: 260, frozen: true, headerFilter: 'input', headerFilterPlaceholder: 'Buscar nombre…' },
            { title: 'CLASE', field: 'nclase', minWidth: 130, headerFilter: 'input', headerFilterPlaceholder: 'Clase…' },
            { title: 'TIPO SALDO', field: 'ntiposaldo', minWidth: 120, headerFilter: 'input', headerFilterPlaceholder: 'Saldo…' },
            { title: 'TIPO CUENTA', field: 'ntipocuenta', minWidth: 140, headerFilter: 'input', headerFilterPlaceholder: 'Tipo…' },
            { title: 'TIPO BALANCE', field: 'ntipobalance', minWidth: 150, headerFilter: 'input', headerFilterPlaceholder: 'Balance…' },
            { title: 'TIPO FUNCIÓN', field: 'ntipofuncion', minWidth: 150 },
            { title: 'TIPO NATURALEZA', field: 'ntiponaturaleza', minWidth: 150 },
            { title: 'FLUJO EFECTIVO', field: 'ntipoflujo', minWidth: 150 },
            { title: 'TRANS. DEBE 01', field: 'cuenta_contable_transferencia_debe', width: 130 },
            { title: 'POR. DEBE 01', field: 'transferencia_debe_porcentaje', width: 110, hozAlign: 'right', cssClass: 'sic-num' },
            { title: 'TRANS. DEBE 02', field: 'cuenta_contable_transferencia_debe02', width: 130 },
            { title: 'POR. DEBE 02', field: 'transferencia_debe02_porcentaje', width: 110, hozAlign: 'right', cssClass: 'sic-num' },
            { title: 'TRANS. HABER', field: 'cuenta_contable_transferencia_haber', width: 130 }
        ]
    });

    // ── Listar / buscar ─────────────────────────────────────────────────
    function recargarLista() {
        if (!anio()) { sicToast('Seleccione un año.', 'warning'); return; }
        sicAjaxPost('/ajax-plan-contable', { _token: token(), anio: anio(), idopcion: idopcion() }, {
            mensaje: 'Consultando plan contable…',
            onSuccess: function (r) {
                if (r.success && tabla) {
                    tabla.setData(r.data || []);
                    aplicarFiltro();
                } else {
                    sicToast(r.message || 'No se pudo cargar la lista.', 'error');
                }
            }
        });
    }

    $root.on('click', '.buscarplancontable', function (e) { e.preventDefault(); recargarLista(); });
    $('#anio').on('change', recargarLista);

    // ── Descargar Excel (.xlsx real vía SheetJS + Tabulator) ────────────
    $root.on('click', '.descargarplancontable', function (e) {
        e.preventDefault();
        if (!anio()) { sicToast('Seleccione un año.', 'warning'); return; }
        sicDescargarExcel(tabla, 'PLAN_CONTABLE_' + anio(), 'PLAN CONTABLE');
    });

    // ── Filtro global rápido sobre Tabulator ────────────────────────────
    function aplicarFiltro() {
        if (!tabla) { return; }
        var q = ($('#filtroPlanContable').val() || '').toLowerCase().trim();
        if (!q) { tabla.clearFilter(); return; }
        tabla.setFilter(function (data) {
            return ['nro_cuenta', 'nombre', 'nclase', 'ntiposaldo', 'ntipocuenta', 'ntipobalance']
                .some(function (k) { return String(data[k] || '').toLowerCase().indexOf(q) !== -1; });
        });
    }
    $('#filtroPlanContable').on('input', aplicarFiltro);

    // ── Modal (alta / modificación) ─────────────────────────────────────
    function abrirModal(envio, cuentaId) {
        sicAjaxPost('/ajax-modal-configuracion-plan-contable', {
            _token: token(), idopcion: idopcion(), anio: anio(), envio: envio, cuenta_contable_id: cuentaId || ''
        }, {
            mensaje: 'Cargando configuración de cuenta…',
            onSuccess: function (html) {
                $modalContent.html(html);
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
                sicInitSelect2($modalContent, modalEl);
            }
        });
    }

    $(document).on('shown.bs.tab', '#modalPlanContable [data-bs-toggle="tab"]', function (e) {
        var target = $(e.target).attr('data-bs-target');
        if (target) { sicInitSelect2($(target), modalEl); }
    });

    $root.on('click', '.agregarcuentaplan', function (e) {
        e.preventDefault();
        if (!anio()) { sicToast('Seleccione un año.', 'warning'); return; }
        abrirModal('A', '');
    });

    // ── Cuenta superior: autocompleta nro de cuenta (solo en alta) ──────
    $(document).on('change', '#cuenta_contable_superior', function () {
        if ($('#envio').val() !== 'A') { return; }
        var nroSuperior = $(this).val() || '';
        var min = 0, max = 0;
        switch (nroSuperior.length) {
            case 2: min = 2; max = 6; break;
            case 3: min = 3; max = 6; break;
            case 4: min = 4; max = 6; break;
            case 5: min = 5; max = 6; break;
        }
        $('#nro_cuenta').val(nroSuperior);
        if (min) { $('#nro_cuenta').attr({ minlength: min, maxlength: max }); }
    });

    // ── Guardados con confirmación previa + Toast ───────────────────────
    $(document).on('submit', '#formPcConfiguracion, #formPcDestinos', function (e) {
        e.preventDefault();
        var $form = $(this);
        if (!sicValidarForm($form)) { return; }
        var esDestinos = $form.attr('id') === 'formPcDestinos';
        var esEdicion  = esDestinos || $('#envio').val() === 'M';

        if (esDestinos) {
            var p1 = parseFloat($('#cuenta_contable_por_debe01_id').val() || 0);
            var p2 = parseFloat($('#cuenta_contable_por_debe02_id').val() || 0);
            if ((p1 + p2) > 100) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Validación de porcentajes',
                    text: 'La suma de Porcentaje Debe 01 y Debe 02 no puede superar el 100%.',
                    confirmButtonColor: '#1d3a6d'
                });
                return;
            }
        }

        var opts = esDestinos
            ? {
                title: '¿Guardar cuentas destino?',
                text: 'Se actualizará la distribución de cuentas destino (Debe/Haber) de esta cuenta.',
                confirmText: 'Sí, guardar destinos'
            }
            : (esEdicion
                ? {
                    title: '¿Guardar cambios?',
                    text: 'Se actualizará la configuración de esta cuenta contable.',
                    confirmText: 'Sí, actualizar'
                }
                : {
                    title: '¿Registrar nueva cuenta?',
                    text: 'Se insertará la nueva cuenta en el plan contable del año ' + anio() + '.',
                    confirmText: 'Sí, registrar'
                });

        sicConfirmar(opts, function () {
            sicAjaxPost($form.attr('action'), $form.serialize(), {
                mensaje: 'Guardando información…',
                btn: $form.find('button[type=submit]'),
                onSuccess: function (r) {
                    if (r.success) {
                        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                        sicToast(r.message, 'success');
                        recargarLista();
                    } else {
                        Swal.fire({ icon: 'error', title: 'Atención', text: r.message || 'No se pudo guardar.', confirmButtonColor: '#1d3a6d' });
                    }
                }
            });
        });
    });
});
