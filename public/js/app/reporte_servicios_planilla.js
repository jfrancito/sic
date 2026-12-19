/* =========================================================================
   Opción: Servicios en Planilla y Cuentas Contables (reporte-servicios-planilla)
   Migrado desde meta/public/js/reporte/serviciosplanilla.js
   Usa helpers globales SIC (general.js):
   sicCrearTabla, sicDescargarExcel, sicAjaxPost, sicValidarForm, sicConfirmar, sicToast, sicInitSelect2
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#reporteserviciosplanilla');
    if (!$root.length) { return; }

    var $form         = $('#formdescargar');
    var tablaEl       = document.getElementById('tablaServiciosPlanilla');
    var modalEl       = document.getElementById('modalCambiarCuentaGasto');
    var $modalContent = $('#modalCambiarCuentaGastoContent');
    var tabla         = null;

    function token()        { return $('#token').val() || $('meta[name="csrf-token"]').attr('content'); }
    function idopcion()     { return $('#idopcion').val() || $root.attr('data-idopcion') || ''; }
    function codEmpr()      { return $('#cod_empr').val() || ''; }
    function fechaInicio()  { return $('#fecha_inicio').val() || ''; }
    function fechaFin()     { return $('#fecha_fin').val() || ''; }
    function estadoCuenta() { return $('#estado_cuenta').val() || 'TODOS'; }
    function esc(v)         { return $('<span>').text(v === null || v === undefined ? '' : String(v)).html(); }

    sicInitSelect2($root);

    // ── Actualizar tira de indicadores resumen ──────────────────────────
    function actualizarResumen(lista) {
        var rows      = Array.isArray(lista) ? lista : [];
        var total     = rows.length;
        var conCuenta = 0;
        var sinCuenta = 0;

        rows.forEach(function (r) {
            if (String(r.NRO_CUENTA || '').trim() !== '') {
                conCuenta++;
            } else {
                sinCuenta++;
            }
        });

        $('#cntTotalRegistros').text(total);
        $('#cntConCuenta').text(conCuenta);
        $('#cntSinCuenta').text(sinCuenta);
        $('#lblSinCuenta').text(sinCuenta > 0 ? 'Sin Cuenta (Pendientes):' : 'Sin Cuenta:');
        $('#chipSinCuenta').toggleClass('sic-summary-chip-warn', sinCuenta > 0);
    }

    // ── Tabla Tabulator respetando el mismo orden y columnas de meta ────
    // Columnas en meta (alistaserviciosplanilla.blade.php):
    // 1. # | 2. EMPRESA | 3. CÓDIGO PRODUCTO | 4. SERVICIO | 5. CATEGORÍA SERVICIO | 6. NRO CUENTA GASTO | 7. ESTADO | 8. ACCIÓN
    var datosIniciales = [];
    try { datosIniciales = JSON.parse(tablaEl.getAttribute('data-servicios') || '[]'); } catch (e) {}

    tabla = sicCrearTabla(tablaEl, {
        data: datosIniciales,
        placeholder: 'No se encontraron servicios de planilla para los filtros seleccionados.',
        rowFormatter: function (row) {
            var d = row.getData();
            var sinCta = String(d.NRO_CUENTA || '').trim() === '';
            row.getElement().classList.toggle('sic-row-sin-cuenta', sinCta);
        },
        onDblClick: function (data) {
            abrirModalCuentaGasto(data);
        },
        columns: [
            {
                title: '#',
                field: 'ITEM',
                width: 65,
                hozAlign: 'center',
                headerHozAlign: 'center'
            },
            {
                title: 'EMPRESA',
                field: 'EMPRESA',
                minWidth: 230,
                headerFilter: 'input',
                headerFilterPlaceholder: 'Empresa…'
            },
            {
                title: 'CÓDIGO PRODUCTO',
                field: 'COD_PRODUCTO',
                width: 175,
                hozAlign: 'center',
                headerHozAlign: 'center',
                headerFilter: 'input',
                headerFilterPlaceholder: 'Código…',
                formatter: function (cell) {
                    return '<span class="sic-badge-cuenta">' + esc(cell.getValue()) + '</span>';
                }
            },
            {
                title: 'SERVICIO',
                field: 'SERVICIO',
                minWidth: 270,
                widthGrow: 2,
                headerFilter: 'input',
                headerFilterPlaceholder: 'Servicio…',
                formatter: function (cell) {
                    return '<span class="fw-semibold">' + esc(cell.getValue()) + '</span>';
                }
            },
            {
                title: 'CATEGORÍA SERVICIO',
                field: 'CATEGORIA_SERVICIO',
                minWidth: 210,
                widthGrow: 1,
                headerFilter: 'input',
                headerFilterPlaceholder: 'Categoría…'
            },
            {
                title: 'NRO CUENTA GASTO',
                field: 'NRO_CUENTA',
                width: 165,
                hozAlign: 'center',
                headerHozAlign: 'center',
                headerFilter: 'input',
                headerFilterPlaceholder: 'Cuenta…',
                accessorDownload: function (value) {
                    var v = String(value || '').trim();
                    return v !== '' ? v : 'SIN CUENTA';
                },
                formatter: function (cell) {
                    var cta = String(cell.getValue() || '').trim();
                    if (cta !== '') {
                        return '<span class="sic-rsp-cuenta-nro">' + esc(cta) + '</span>';
                    }
                    return '<span class="sic-rsp-sin-cuenta">-- Sin Cuenta --</span>';
                }
            },
            {
                title: 'ESTADO',
                field: 'ESTADO',
                width: 155,
                hozAlign: 'center',
                headerHozAlign: 'center',
                headerFilter: 'input',
                headerFilterPlaceholder: 'Estado…',
                accessorDownload: function (value, data) {
                    return String(data.NRO_CUENTA || '').trim() !== '' ? 'CONFIGURADO' : 'SIN CONFIGURAR';
                },
                formatter: function (cell) {
                    var d = cell.getRow().getData();
                    var tiene = String(d.NRO_CUENTA || '').trim() !== '';
                    return tiene
                        ? '<span class="sic-badge-estado sic-badge-activo"><i class="bi bi-check-circle-fill"></i> CONFIGURADO</span>'
                        : '<span class="sic-badge-estado sic-badge-inactivo"><i class="bi bi-exclamation-triangle-fill"></i> SIN CUENTA</span>';
                }
            },
            {
                title: 'ACCIÓN',
                field: 'COD_PRODUCTO',
                width: 125,
                hozAlign: 'center',
                headerHozAlign: 'center',
                headerSort: false,
                download: false,
                formatter: function (cell) {
                    var d = cell.getRow().getData();
                    return '<div class="sic-cell-actions">' +
                        '<button type="button" class="sic-btn-xs sic-btn-xs-edit btn-cambiar-cuenta" ' +
                            'data-producto="' + esc(d.COD_PRODUCTO) + '" ' +
                            'data-servicio="' + esc(d.SERVICIO) + '" ' +
                            'data-cod-empr="' + esc(d.COD_EMPR) + '" ' +
                            'title="Asignar o Cambiar Cuenta de Gasto">' +
                            '<i class="bi bi-pencil-square"></i> Cambiar' +
                        '</button>' +
                    '</div>';
                }
            }
        ]
    });

    // ── Validación de rango de fechas con sicValidarForm ────────────────
    function validarFiltros() {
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

    // ── Consultar servicios por AJAX ────────────────────────────────────
    function recargarLista(silencioso) {
        if (!validarFiltros()) { return; }

        sicAjaxPost('/ajax-reporte-servicios-planilla', {
            _token: token(),
            idopcion: idopcion(),
            cod_empr: codEmpr(),
            fecha_inicio: fechaInicio(),
            fecha_fin: fechaFin(),
            estado_cuenta: estadoCuenta()
        }, {
            mensaje: 'Consultando servicios de planilla y cuentas contables…',
            btn: $root.find('.buscarserviciosplanilla'),
            onSuccess: function (r) {
                if (r && r.success && tabla) {
                    var filas = r.data || [];
                    tabla.setData(filas);
                    aplicarFiltro();
                    actualizarResumen(filas);
                    if (!silencioso) {
                        sicToast('Se encontraron ' + filas.length + ' servicios.', 'success');
                    }
                } else {
                    sicToast((r && r.message) ? r.message : 'No se pudo obtener el reporte.', 'error');
                }
            }
        });
    }

    $root.on('click', '.buscarserviciosplanilla', function (e) {
        e.preventDefault();
        recargarLista(false);
    });

    $root.on('change', '#cod_empr, #estado_cuenta', function () {
        if (fechaInicio() && fechaFin()) {
            recargarLista(true);
        }
    });

    // ── Exportar Excel (.xlsx corporativo SIC vía Tabulator / ExcelJS) ──
    $root.on('click', '.descargararchivo', function (e) {
        e.preventDefault();
        if (!validarFiltros()) { return; }
        var filas = tabla ? (tabla.getData('active') || []) : [];
        if (!filas.length) {
            Swal.fire({
                icon: 'info',
                title: 'Sin datos para exportar',
                text: 'No hay registros visibles para generar el archivo Excel.',
                confirmButtonColor: '#1d3a6d'
            });
            return;
        }
        var sufijo = (fechaInicio() || '').replace(/-/g, '') + '_' + (fechaFin() || '').replace(/-/g, '');
        sicDescargarExcel(tabla, 'Servicios_Planilla_Cuentas_' + sufijo, 'SERVICIOS PLANILLA');
    });

    // ── Filtro global rápido sobre Tabulator ────────────────────────────
    function aplicarFiltro() {
        if (!tabla) { return; }
        var q = ($('#filtroServiciosPlanilla').val() || '').toLowerCase().trim();
        if (!q) {
            tabla.clearFilter();
            actualizarResumen(tabla.getData());
            return;
        }
        tabla.setFilter(function (d) {
            return ['EMPRESA', 'COD_PRODUCTO', 'SERVICIO', 'CATEGORIA_SERVICIO', 'NRO_CUENTA', 'ESTADO']
                .some(function (k) { return String(d[k] || '').toLowerCase().indexOf(q) !== -1; });
        });
        actualizarResumen(tabla.getData('active'));
    }
    $('#filtroServiciosPlanilla').on('input', aplicarFiltro);

    // ── Abrir modal para asignar / cambiar cuenta de gasto ──────────────
    function abrirModalCuentaGasto(datosFila) {
        if (!datosFila || !datosFila.COD_PRODUCTO) { return; }

        var fIni      = fechaInicio() || new Date().getFullYear() + '-01-01';
        var ejercicio = parseInt(String(fIni).split('-')[0], 10) || new Date().getFullYear();

        sicAjaxPost('/ajax-modal-cambiar-cuenta-gasto', {
            _token: token(),
            idopcion: idopcion(),
            cod_producto: datosFila.COD_PRODUCTO,
            servicio: datosFila.SERVICIO || '',
            cod_empr: datosFila.COD_EMPR || codEmpr(),
            ejercicio: ejercicio
        }, {
            mensaje: 'Cargando configuración de cuenta de gasto…',
            onSuccess: function (html) {
                $modalContent.html(html);
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
                sicInitSelect2($modalContent, modalEl);
            }
        });
    }

    $root.on('click', '.btn-cambiar-cuenta', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var $btn = $(this);
        abrirModalCuentaGasto({
            COD_PRODUCTO: $btn.attr('data-producto') || '',
            SERVICIO:     $btn.attr('data-servicio') || '',
            COD_EMPR:     $btn.attr('data-cod-empr') || codEmpr()
        });
    });

    // ── Guardar cuenta de gasto con validación + confirmación + Toast ───
    $(document).on('submit', '#formCambiarCuentaGasto', function (e) {
        e.preventDefault();
        var $formModal = $(this);
        if (!sicValidarForm($formModal)) { return; }

        var cuentaVal = $.trim($('#modal_cuenta_contable_id').val() || '');
        var cuentaTxt = $.trim($('#modal_cuenta_contable_id option:selected').text() || '');
        var quitarCta = (cuentaVal === '');

        sicConfirmar({
            title: quitarCta ? '¿Quitar cuenta de gasto asignada?' : '¿Guardar cuenta de gasto?',
            text: quitarCta
                ? 'El servicio quedará sin cuenta de gasto configurada para este ejercicio.'
                : 'Se asignará la cuenta "' + cuentaTxt + '" en WEB.SERV_CONT_SERV_OSIRIS.',
            icon: quitarCta ? 'warning' : 'question',
            confirmText: quitarCta ? 'Sí, quitar cuenta' : 'Sí, guardar'
        }, function () {
            sicAjaxPost($formModal.attr('action'), $formModal.serialize(), {
                mensaje: 'Guardando cuenta de gasto…',
                btn: $formModal.find('.btn-guardar-cuenta-gasto'),
                onSuccess: function (r) {
                    if (r && r.success) {
                        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                        sicToast(r.message || 'Cuenta de gasto actualizada con éxito.', 'success');
                        recargarLista(true);
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Atención',
                            text: (r && r.message) ? r.message : 'No se pudo guardar la cuenta de gasto.',
                            confirmButtonColor: '#1d3a6d'
                        });
                    }
                }
            });
        });
    });
});
