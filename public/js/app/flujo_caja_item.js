/**
 * Registro de Flujo Caja e Ítem Movimiento (registro-flujo-item)
 * Tab 1: Flujo Caja (CON.FLUJO_CAJA + CON.FLUJO_CAJA_ITEM_MOV)
 * Tab 2: Ítem Movimiento (CON.ITEM_MOVIMIENTO)
 * Motor de tablas: Tabulator (vía sicCrearTabla en general.js)
 */
$(function () {
    'use strict';

    var $root = $('#flujocajaitem');
    if (!$root.length) { return; }

    var baseUrl  = (window.baseUrl || '').replace(/\/$/, '');
    var token    = $('#token').val() || $('meta[name="csrf-token"]').attr('content');
    var idopcion = $root.data('idopcion') || $('#idopcion').val();

    var modalFcEl = document.getElementById('modalFlujoCaja');
    var bsModalFc = modalFcEl ? bootstrap.Modal.getOrCreateInstance(modalFcEl) : null;
    var modalImEl = document.getElementById('modalItemMovimiento');
    var bsModalIm = modalImEl ? bootstrap.Modal.getOrCreateInstance(modalImEl) : null;

    var tablaFC        = null;
    var tablaFcItems   = null;
    var tablaIM        = null;
    var fcItemsDetalle = [];
    var allItemsCache  = [];

    function escapeHtml(str) {
        return $('<span>').text(str == null ? '' : String(str)).html();
    }

    function fmtMovimiento(cell) {
        var val = parseInt(cell.getRow().getData().IND_INGRESO_EGRESO, 10);
        return val === 1
            ? '<span class="sic-badge-estado sic-badge-activo">Ingreso (1)</span>'
            : '<span class="sic-badge-estado sic-badge-inactivo">Salida (-1)</span>';
    }

    function fmtEstado(cell) {
        var val = parseInt(cell.getRow().getData().IND_ACTIVO, 10);
        return val === 1
            ? '<span class="sic-badge-estado sic-badge-info">Activo</span>'
            : '<span class="sic-badge-estado sic-badge-neutro">Inactivo</span>';
    }

    // Inicializar Select2 en filtros y modales
    sicInitSelect2($root);
    if (modalFcEl) { sicInitSelect2($(modalFcEl), modalFcEl); }
    if (modalImEl) { sicInitSelect2($(modalImEl), modalImEl); }

    // Forzar mayúsculas en inputs marcados
    $(document).on('input', '.sic-uppercase', function () {
        this.value = this.value.toUpperCase();
    });

    // ═══════════════════════════════════════════════════════════════════════
    // 1. TAB 1: FLUJO CAJA
    // ═══════════════════════════════════════════════════════════════════════

    function inicializarTablaFC() {
        var $el = $('#tablaFlujoCaja');
        if (!$el.length) { return; }

        var datos = [];
        try {
            var raw = $el.attr('data-datos');
            datos = raw ? JSON.parse(raw) : [];
        } catch (e) { datos = []; }

        // Columnas y orden exactos de meta (tbl_flujo_caja):
        // 1. Código | 2. Nombre | 3. Movimiento | 4. Usuario Crea | 5. Fecha Crea | 6. Estado | 7. Acciones
        tablaFC = sicCrearTabla('#tablaFlujoCaja', {
            data: datos,
            placeholder: 'No se encontraron flujos de caja para la empresa seleccionada.',
            onDblClick: function (d) {
                abrirModalEditarFC(d);
            },
            columns: [
                {
                    title: 'CÓDIGO',
                    field: 'TXT_CODIGO',
                    width: 115,
                    formatter: function (cell) {
                        var v = String(cell.getValue() || '').trim();
                        return '<span class="fw-bold">' + escapeHtml(v !== '' ? v : '-') + '</span>';
                    }
                },
                { title: 'NOMBRE', field: 'TXT_NOMBRE', minWidth: 230, widthGrow: 2 },
                {
                    title: 'MOVIMIENTO',
                    field: 'movimiento_texto',
                    width: 130,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    formatter: fmtMovimiento
                },
                { title: 'USUARIO CREA', field: 'COD_USUARIO_CREA_AUD', minWidth: 130 },
                { title: 'FECHA CREA', field: 'FEC_USUARIO_CREA_AUD', width: 160, hozAlign: 'center', headerHozAlign: 'center' },
                {
                    title: 'ACTIVO',
                    field: 'estado_texto',
                    width: 105,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    formatter: fmtEstado
                },
                {
                    title: 'ACCIONES',
                    field: 'COD_FLUJO_CAJA',
                    width: 155,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    headerSort: false,
                    download: false,
                    formatter: function (cell) {
                        var id = escapeHtml(cell.getValue());
                        return '<div class="sic-cell-actions">' +
                            '<button type="button" class="sic-btn-xs sic-btn-xs-edit js-fc-editar" data-id="' + id + '" title="Editar">' +
                                '<i class="bi bi-pencil-square"></i> Editar' +
                            '</button>' +
                            '<button type="button" class="sic-btn-xs sic-btn-xs-delete js-fc-eliminar" data-id="' + id + '" title="Eliminar">' +
                                '<i class="bi bi-trash3"></i>' +
                            '</button>' +
                        '</div>';
                    }
                }
            ]
        });
    }

    function aplicarFiltroFC() {
        if (!tablaFC) { return; }
        var q = ($('input[name="filtroFlujoCaja"]').val() || '').toLowerCase().trim();
        if (!q) { tablaFC.clearFilter(); return; }
        tablaFC.setFilter(function (d) {
            return ['TXT_CODIGO', 'TXT_NOMBRE', 'movimiento_texto', 'COD_USUARIO_CREA_AUD', 'estado_texto']
                .some(function (k) { return String(d[k] || '').toLowerCase().indexOf(q) !== -1; });
        });
    }

    function cargarFlujoCaja(silencioso) {
        var codEmpr = $('#fc_filtro_empresa').val();
        if (!silencioso) { abrircargando('Consultando flujos de caja…'); }
        $.get(baseUrl + '/ajax-listar-flujo-caja', { cod_empr: codEmpr }).done(function (res) {
            if (!silencioso) { cerrarcargando(); }
            var lista = (res && res.data) ? res.data : [];
            $('#countFlujoCaja').text(lista.length);
            if (tablaFC) {
                tablaFC.replaceData(lista).then(aplicarFiltroFC);
            }
            if (!silencioso) {
                sicToast('Listado actualizado (' + lista.length + ' flujos)');
            }
        }).fail(function (xhr) {
            if (!silencioso) { cerrarcargando(); }
            sicErrorAjax(xhr);
        });
    }

    function actualizarComboItemsFlujo() {
        var mov  = parseInt($('#fc_movimiento').val() || '1', 10);
        var $cmb = $('#fc_cmb_item_mov').empty().append('<option value="">SELECCIONE OPCION</option>');
        allItemsCache.forEach(function (it) {
            var yaAgregado = fcItemsDetalle.some(function (d) {
                return Number(d.cod_estado) === 1 && String(d.cod_item_mov) === String(it.COD_ITEM_MOVIMIENTO);
            });
            if (!yaAgregado && parseInt(it.IND_INGRESO_EGRESO, 10) === mov && parseInt(it.IND_ACTIVO, 10) === 1) {
                $cmb.append($('<option>').val(it.COD_ITEM_MOVIMIENTO).text(it.TXT_NOMBRE));
            }
        });
        $cmb.val('').trigger('change.select2');
    }

    function renderFcItemsDetalle() {
        var activos = fcItemsDetalle
            .map(function (it, idx) { return $.extend({ _idx: idx }, it); })
            .filter(function (it) { return Number(it.cod_estado) === 1; });

        $('#badgeCountFcItems').text(activos.length + (activos.length === 1 ? ' ítem' : ' ítems'));

        if (tablaFcItems) {
            tablaFcItems.replaceData(activos);
            return;
        }

        tablaFcItems = sicCrearTabla('#tablaFcItemsDetalle', {
            data: activos,
            height: '210px',
            layout: 'fitColumns',
            pagination: false,
            placeholder: 'Sin ítems de movimiento asociados.',
            columns: [
                {
                    title: 'CÓDIGO ÍTEM',
                    field: 'cod_item_mov',
                    width: 175,
                    formatter: function (cell) {
                        return '<span class="sic-badge-cuenta">' + escapeHtml(cell.getValue()) + '</span>';
                    }
                },
                { title: 'NOMBRE ÍTEM MOVIMIENTO', field: 'item_mov', minWidth: 320, widthGrow: 3 },
                {
                    title: 'QUITAR',
                    field: '_idx',
                    width: 90,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    headerSort: false,
                    download: false,
                    formatter: function (cell) {
                        return '<button type="button" class="sic-btn-xs sic-btn-xs-delete js-quitar-fc-item" data-idx="' + cell.getValue() + '" title="Quitar ítem">' +
                            '<i class="bi bi-x-lg"></i>' +
                        '</button>';
                    }
                }
            ]
        });
    }

    $('#fc_movimiento').on('change', actualizarComboItemsFlujo);

    $('#btnFcNuevo').on('click', function () {
        $('#modalFlujoCajaTitle').text('Nuevo Flujo Caja');
        $('#pillModoFC').text('NUEVO').removeClass('sic-modal-pill-edit').addClass('sic-modal-pill-new');
        $('#fc_cod_flujo_caja').val('');
        $('#fc_codigo').val('');
        $('#fc_nombre').val('');
        $('#fc_tipo_flujo').val('').trigger('change.select2');
        $('#fc_activo').prop('checked', true);
        $('#fc_movimiento').val('1').trigger('change.select2');
        $('#formFlujoCaja .sic-is-invalid').removeClass('sic-is-invalid');

        fcItemsDetalle = [];
        actualizarComboItemsFlujo();
        if (bsModalFc) { bsModalFc.show(); }
        setTimeout(renderFcItemsDetalle, 150);
    });

    function abrirModalEditarFC(row) {
        if (!row) { return; }
        $('#modalFlujoCajaTitle').text('Editar Flujo Caja');
        $('#pillModoFC').text('EDICIÓN').removeClass('sic-modal-pill-new').addClass('sic-modal-pill-edit');
        $('#fc_cod_flujo_caja').val(row.COD_FLUJO_CAJA || '');
        $('#fc_codigo').val(row.TXT_CODIGO || '');
        $('#fc_nombre').val(row.TXT_NOMBRE || '');
        $('#fc_tipo_flujo').val(row.COD_TIPO_FLUJO || '').trigger('change.select2');
        $('#fc_activo').prop('checked', Number(row.IND_ACTIVO) === 1);
        $('#fc_estado').prop('checked', row.COD_ESTADO === undefined ? true : Number(row.COD_ESTADO) === 1);
        $('#fc_movimiento').val(String(Number(row.IND_INGRESO_EGRESO) === -1 ? -1 : 1)).trigger('change.select2');
        $('#formFlujoCaja .sic-is-invalid').removeClass('sic-is-invalid');

        fcItemsDetalle = [];
        abrircargando('Cargando ítems asociados…');
        $.get(baseUrl + '/ajax-detalle-flujo-caja', {
            cod_flujo_caja: row.COD_FLUJO_CAJA,
            cod_empr: row.COD_EMPR
        }).done(function (res) {
            cerrarcargando();
            (res.items || []).forEach(function (it) {
                fcItemsDetalle.push({
                    cod_flujo_caja_item_mov: it.COD_FLUJO_CAJA_ITEM_MOV || '',
                    cod_item_mov: it.COD_ITEM_MOV || '',
                    item_mov: it.TXT_ITEM_MOV || '',
                    cod_estado: it.COD_ESTADO ? 1 : 0
                });
            });
            actualizarComboItemsFlujo();
            if (bsModalFc) { bsModalFc.show(); }
            setTimeout(renderFcItemsDetalle, 150);
        }).fail(function (xhr) {
            cerrarcargando();
            sicErrorAjax(xhr);
        });
    }

    $('#btnFcAgregarItem').on('click', function () {
        var codItem = $('#fc_cmb_item_mov').val() || '';
        var txtItem = $('#fc_cmb_item_mov option:selected').text().trim();

        if (!codItem) {
            sicToast('Seleccione un Ítem Movimiento válido.', 'warning');
            return;
        }
        var yaExiste = fcItemsDetalle.some(function (i) {
            return Number(i.cod_estado) === 1 && String(i.cod_item_mov) === String(codItem);
        });
        if (yaExiste) {
            sicToast('Ya se encuentra agregado este Ítem Movimiento.', 'warning');
            return;
        }

        $.get(baseUrl + '/ajax-validar-item-en-flujo', {
            cod_item_mov: codItem,
            cod_empr: $('#fc_empresa').val()
        }).done(function (res) {
            if (res && res.existe) {
                sicToast('Ya se encuentra agregado en el Flujo Caja: ' + (res.flujo_caja || ''), 'warning');
                return;
            }
            fcItemsDetalle.push({
                cod_flujo_caja_item_mov: '',
                cod_item_mov: codItem,
                item_mov: txtItem,
                cod_estado: 1
            });
            renderFcItemsDetalle();
            actualizarComboItemsFlujo();
            sicToast('Ítem añadido correctamente');
        }).fail(sicErrorAjax);
    });

    $('#tablaFcItemsDetalle').on('click', '.js-quitar-fc-item', function (e) {
        e.stopPropagation();
        var idx = parseInt($(this).data('idx'), 10);
        if (isNaN(idx) || !fcItemsDetalle[idx]) { return; }
        if (fcItemsDetalle[idx].cod_flujo_caja_item_mov === '') {
            fcItemsDetalle.splice(idx, 1);
        } else {
            fcItemsDetalle[idx].cod_estado = 0;
        }
        renderFcItemsDetalle();
        actualizarComboItemsFlujo();
    });

    $('#formFlujoCaja').on('submit', function (e) {
        e.preventDefault();
        if (!sicValidarForm($(this))) { return; }

        var esEdicion = ($('#fc_cod_flujo_caja').val() || '') !== '';
        sicConfirmar({
            title: esEdicion ? '¿Actualizar y replicar Flujo Caja?' : '¿Guardar y replicar Flujo Caja?',
            text: 'Los cambios se guardarán y replicarán en todas las empresas activas del sistema.',
            confirmText: 'Sí, guardar'
        }, function () {
            sicAjaxPost('/ajax-guardar-flujo-caja', {
                _token: token,
                idopcion: idopcion,
                cod_flujo_caja: $('#fc_cod_flujo_caja').val(),
                cod_empr: $('#fc_empresa').val(),
                codigo: $('#fc_codigo').val(),
                nombre: $('#fc_nombre').val(),
                ind_ingreso_egreso: $('#fc_movimiento').val(),
                cod_tipo_flujo: $('#fc_tipo_flujo').val(),
                glosa: '',
                ind_activo: $('#fc_activo').is(':checked') ? 1 : 0,
                cod_estado: $('#fc_estado').is(':checked') ? 1 : 0,
                items: fcItemsDetalle
            }, {
                mensaje: 'Guardando y replicando Flujo Caja…',
                btn: '#btnFcGuardar',
                onSuccess: function (res) {
                    if (res && res.success) {
                        if (bsModalFc) { bsModalFc.hide(); }
                        cargarFlujoCaja(true);
                        sicToast(res.message || 'Flujo de Caja guardado y replicado');
                    }
                }
            });
        });
    });

    $('#tablaFlujoCaja').on('click', '.js-fc-editar', function (e) {
        e.stopPropagation();
        var id = String($(this).data('id') || '');
        if (!tablaFC) { return; }
        var row = tablaFC.getData().find(function (r) { return String(r.COD_FLUJO_CAJA) === id; });
        if (row) { abrirModalEditarFC(row); }
    });

    $('#tablaFlujoCaja').on('click', '.js-fc-eliminar', function (e) {
        e.stopPropagation();
        var id = String($(this).data('id') || '');
        if (!tablaFC) { return; }
        var row = tablaFC.getData().find(function (r) { return String(r.COD_FLUJO_CAJA) === id; });
        if (!row) { return; }

        sicConfirmar({
            title: '¿Eliminar Flujo de Caja?',
            text: '¿Está seguro que desea eliminar "' + row.TXT_NOMBRE + '" en todas las empresas?',
            icon: 'warning',
            confirmText: 'Sí, eliminar'
        }, function () {
            sicAjaxPost('/ajax-eliminar-flujo-caja', {
                _token: token,
                idopcion: idopcion,
                cod_flujo_caja: row.COD_FLUJO_CAJA,
                cod_empr: row.COD_EMPR,
                nombre: row.TXT_NOMBRE,
                ind_ingreso_egreso: row.IND_INGRESO_EGRESO
            }, {
                mensaje: 'Eliminando Flujo de Caja…',
                onSuccess: function (res) {
                    if (res && res.success) {
                        cargarFlujoCaja(true);
                        sicToast(res.message || 'Flujo de Caja eliminado');
                    }
                }
            });
        });
    });

    $('#btnFcListar').on('click', function () { cargarFlujoCaja(false); });
    $('#fc_filtro_empresa').on('change', function () { cargarFlujoCaja(true); });
    $('input[name="filtroFlujoCaja"]').on('input', aplicarFiltroFC);

    // ═══════════════════════════════════════════════════════════════════════
    // 2. TAB 2: ÍTEM MOVIMIENTO
    // ═══════════════════════════════════════════════════════════════════════

    function inicializarTablaIM() {
        var $el = $('#tablaItemMovimiento');
        if (!$el.length) { return; }

        var datos = [];
        try {
            var raw = $el.attr('data-datos');
            datos = raw ? JSON.parse(raw) : [];
        } catch (e) { datos = []; }

        allItemsCache = datos;

        // Columnas y orden exactos de meta (tbl_item_movimiento):
        // 1. Código | 2. Nombre | 3. Tipo | 4. Movimiento | 5. Usuario Crea | 6. Fecha Crea | 7. Estado | 8. Acciones
        tablaIM = sicCrearTabla('#tablaItemMovimiento', {
            data: datos,
            placeholder: 'No se encontraron ítems de movimiento para la empresa seleccionada.',
            onDblClick: function (d) {
                abrirModalEditarIM(d);
            },
            columns: [
                {
                    title: 'CÓDIGO',
                    field: 'TXT_CODIGO',
                    width: 115,
                    formatter: function (cell) {
                        var v = String(cell.getValue() || '').trim();
                        return '<span class="fw-bold">' + escapeHtml(v !== '' ? v : '-') + '</span>';
                    }
                },
                { title: 'NOMBRE', field: 'TXT_NOMBRE', minWidth: 220, widthGrow: 2 },
                { title: 'TIPO', field: 'TXT_TIPO_ITEM_MOV', minWidth: 155 },
                {
                    title: 'MOVIMIENTO',
                    field: 'movimiento_texto',
                    width: 130,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    formatter: fmtMovimiento
                },
                { title: 'USUARIO CREA', field: 'COD_USUARIO_CREA_AUD', minWidth: 130 },
                { title: 'FECHA CREA', field: 'FEC_USUARIO_CREA_AUD', width: 160, hozAlign: 'center', headerHozAlign: 'center' },
                {
                    title: 'ACTIVO',
                    field: 'estado_texto',
                    width: 105,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    formatter: fmtEstado
                },
                {
                    title: 'ACCIONES',
                    field: 'COD_ITEM_MOVIMIENTO',
                    width: 155,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    headerSort: false,
                    download: false,
                    formatter: function (cell) {
                        var id = escapeHtml(cell.getValue());
                        return '<div class="sic-cell-actions">' +
                            '<button type="button" class="sic-btn-xs sic-btn-xs-edit js-im-editar" data-id="' + id + '" title="Editar">' +
                                '<i class="bi bi-pencil-square"></i> Editar' +
                            '</button>' +
                            '<button type="button" class="sic-btn-xs sic-btn-xs-delete js-im-eliminar" data-id="' + id + '" title="Eliminar">' +
                                '<i class="bi bi-trash3"></i>' +
                            '</button>' +
                        '</div>';
                    }
                }
            ]
        });
    }

    function aplicarFiltroIM() {
        if (!tablaIM) { return; }
        var q = ($('input[name="filtroItemMovimiento"]').val() || '').toLowerCase().trim();
        if (!q) { tablaIM.clearFilter(); return; }
        tablaIM.setFilter(function (d) {
            return ['TXT_CODIGO', 'TXT_NOMBRE', 'TXT_TIPO_ITEM_MOV', 'movimiento_texto', 'COD_USUARIO_CREA_AUD', 'estado_texto']
                .some(function (k) { return String(d[k] || '').toLowerCase().indexOf(q) !== -1; });
        });
    }

    function cargarItemMovimiento(silencioso) {
        var codEmpr = $('#im_filtro_empresa').val();
        if (!silencioso) { abrircargando('Consultando ítems de movimiento…'); }
        $.get(baseUrl + '/ajax-listar-item-movimiento', { cod_empr: codEmpr }).done(function (res) {
            if (!silencioso) { cerrarcargando(); }
            var lista = (res && res.data) ? res.data : [];
            allItemsCache = lista;
            $('#countItemMovimiento').text(lista.length);
            if (tablaIM) {
                tablaIM.replaceData(lista).then(aplicarFiltroIM);
            }
            if (!silencioso) {
                sicToast('Listado actualizado (' + lista.length + ' ítems)');
            }
        }).fail(function (xhr) {
            if (!silencioso) { cerrarcargando(); }
            sicErrorAjax(xhr);
        });
    }

    $('#btnImNuevo').on('click', function () {
        $('#modalItemMovTitle').text('Nuevo Ítem Movimiento');
        $('#pillModoIM').text('NUEVO').removeClass('sic-modal-pill-edit').addClass('sic-modal-pill-new');
        $('#im_cod_item_mov').val('');
        $('#im_codigo').val('');
        $('#im_nombre').val('');
        $('#im_tipo_item').val('').trigger('change.select2');
        $('#im_activo').prop('checked', true);
        $('#im_movimiento').val('1').trigger('change.select2');
        $('#formItemMovimiento .sic-is-invalid').removeClass('sic-is-invalid');
        if (bsModalIm) { bsModalIm.show(); }
    });

    function abrirModalEditarIM(row) {
        if (!row) { return; }
        $('#modalItemMovTitle').text('Editar Ítem Movimiento');
        $('#pillModoIM').text('EDICIÓN').removeClass('sic-modal-pill-new').addClass('sic-modal-pill-edit');
        $('#im_cod_item_mov').val(row.COD_ITEM_MOVIMIENTO || '');
        $('#im_codigo').val(row.TXT_CODIGO || '');
        $('#im_nombre').val(row.TXT_NOMBRE || '');
        $('#im_tipo_item').val(String(row.COD_TIPO_ITEM_MOV || '').trim()).trigger('change.select2');
        $('#im_activo').prop('checked', Number(row.IND_ACTIVO) === 1);
        $('#im_estado').prop('checked', row.COD_ESTADO === undefined ? true : Number(row.COD_ESTADO) === 1);
        $('#im_movimiento').val(String(Number(row.IND_INGRESO_EGRESO) === -1 ? -1 : 1)).trigger('change.select2');
        $('#formItemMovimiento .sic-is-invalid').removeClass('sic-is-invalid');
        if (bsModalIm) { bsModalIm.show(); }
    }

    $('#formItemMovimiento').on('submit', function (e) {
        e.preventDefault();
        if (!sicValidarForm($(this))) { return; }

        var esEdicion = ($('#im_cod_item_mov').val() || '') !== '';
        sicConfirmar({
            title: esEdicion ? '¿Actualizar y replicar Ítem Movimiento?' : '¿Guardar y replicar Ítem Movimiento?',
            text: 'Los cambios se guardarán y replicarán en todas las empresas activas del sistema.',
            confirmText: 'Sí, guardar'
        }, function () {
            sicAjaxPost('/ajax-guardar-item-movimiento', {
                _token: token,
                idopcion: idopcion,
                cod_item_mov: $('#im_cod_item_mov').val(),
                cod_empr: $('#im_empresa').val(),
                codigo: $('#im_codigo').val(),
                nombre: $('#im_nombre').val(),
                ingreso_egreso: $('#im_movimiento').val(),
                cod_tipo_item_mov: $('#im_tipo_item').val(),
                txt_tipo_item_mov: $('#im_tipo_item option:selected').text().trim(),
                glosa: '',
                ind_activo: $('#im_activo').is(':checked') ? 1 : 0,
                cod_estado: $('#im_estado').is(':checked') ? 1 : 0,
                cuentas: []
            }, {
                mensaje: 'Guardando y replicando Ítem Movimiento…',
                btn: '#btnImGuardar',
                onSuccess: function (res) {
                    if (res && res.success) {
                        if (bsModalIm) { bsModalIm.hide(); }
                        cargarItemMovimiento(true);
                        sicToast(res.message || 'Ítem Movimiento guardado y replicado');
                    }
                }
            });
        });
    });

    $('#tablaItemMovimiento').on('click', '.js-im-editar', function (e) {
        e.stopPropagation();
        var id = String($(this).data('id') || '');
        if (!tablaIM) { return; }
        var row = tablaIM.getData().find(function (r) { return String(r.COD_ITEM_MOVIMIENTO) === id; });
        if (row) { abrirModalEditarIM(row); }
    });

    $('#tablaItemMovimiento').on('click', '.js-im-eliminar', function (e) {
        e.stopPropagation();
        var id = String($(this).data('id') || '');
        if (!tablaIM) { return; }
        var row = tablaIM.getData().find(function (r) { return String(r.COD_ITEM_MOVIMIENTO) === id; });
        if (!row) { return; }

        sicConfirmar({
            title: '¿Eliminar Ítem Movimiento?',
            text: '¿Está seguro que desea eliminar "' + row.TXT_NOMBRE + '" en todas las empresas?',
            icon: 'warning',
            confirmText: 'Sí, eliminar'
        }, function () {
            sicAjaxPost('/ajax-eliminar-item-movimiento', {
                _token: token,
                idopcion: idopcion,
                cod_item_mov: row.COD_ITEM_MOVIMIENTO,
                cod_empr: row.COD_EMPR,
                nombre: row.TXT_NOMBRE,
                ingreso_egreso: row.IND_INGRESO_EGRESO
            }, {
                mensaje: 'Eliminando Ítem Movimiento…',
                onSuccess: function (res) {
                    if (res && res.success) {
                        cargarItemMovimiento(true);
                        sicToast(res.message || 'Ítem Movimiento eliminado');
                    }
                }
            });
        });
    });

    $('#btnImListar').on('click', function () { cargarItemMovimiento(false); });
    $('#im_filtro_empresa').on('change', function () { cargarItemMovimiento(true); });
    $('input[name="filtroItemMovimiento"]').on('input', aplicarFiltroIM);

    // Redibujar Tabulator al cambiar de pestaña
    $('#tab-btn-im').on('shown.bs.tab', function () {
        if (tablaIM) { tablaIM.redraw(true); }
    });
    $('#tab-btn-fc').on('shown.bs.tab', function () {
        if (tablaFC) { tablaFC.redraw(true); }
    });

    // Exportar Excel según pestaña activa
    $('#btnExcelFci').on('click', function () {
        if ($('#tab-item-movimiento').hasClass('active')) {
            sicDescargarExcel(tablaIM, 'Item_Movimiento', 'Ítem Movimiento');
        } else {
            sicDescargarExcel(tablaFC, 'Flujo_Caja', 'Flujo Caja');
        }
    });

    // Inicializar ambas tablas
    inicializarTablaFC();
    inicializarTablaIM();
});
