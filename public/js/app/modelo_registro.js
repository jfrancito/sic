/**
 * Modelo Registro (modelo-registro)
 * Tab 1: Modelo Registro (WEB.modeloregistros + detalle de cuentas de Asiento Modelo)
 * Tab 2: Planilla y Provisión (CON.DOCUMENTOS_FLUJO con replicación multi-empresa)
 * Motor de tablas: Tabulator (vía sicCrearTabla en general.js)
 */
$(function () {
    'use strict';

    var $root = $('#modeloregistro');
    if (!$root.length) { return; }

    var baseUrl  = (window.baseUrl || '').replace(/\/$/, '');
    var token    = $('#token').val() || $('meta[name="csrf-token"]').attr('content');
    var idopcion = $root.data('idopcion') || $('#idopcion').val();

    var tablaMR         = null;
    var tablaDetalleMR  = null;
    var tablaPP         = null;
    var pendingFlujo    = null;
    var pendingItem     = null;

    var ppCombosCargados = false;
    var ppEditRow        = null;
    var ppPendingItem    = null;

    function escapeHtml(str) {
        return $('<span>').text(str == null ? '' : String(str)).html();
    }

    function setSelectOptions($select, items, valueKey, textKey, selectedValue) {
        $select.empty().append('<option value="">SELECCIONE OPCION</option>');
        (items || []).forEach(function (it) {
            var val = it[valueKey] != null ? String(it[valueKey]) : '';
            var txt = it[textKey] != null ? String(it[textKey]) : '';
            $select.append($('<option>').val(val).text(txt));
        });
        if (selectedValue) {
            $select.val(String(selectedValue));
        }
    }

    // Inicializar Select2 en toda la pantalla
    sicInitSelect2($root);
    $('#cod_tipo_flujo').prop('disabled', true);
    $('#cod_item').prop('disabled', true);

    // ═══════════════════════════════════════════════════════════════════════
    // 1. TAB 1: MODELO REGISTRO — CASCADAS DE COMBOS Y PREVIEW DE CUENTAS
    // ═══════════════════════════════════════════════════════════════════════

    $('#cod_tipo_operacion').on('change', function () {
        var tipoOp  = $(this).val() || '';
        var $flujo  = $('#cod_tipo_flujo');
        var $item   = $('#cod_item');

        $flujo.prop('disabled', true);
        $item.prop('disabled', true);
        setSelectOptions($item, [], '', '');
        $item.trigger('change.select2');

        if (!tipoOp) {
            setSelectOptions($flujo, [], '', '');
            $flujo.trigger('change.select2');
            return;
        }

        $flujo.empty().append('<option value="">Cargando…</option>').trigger('change.select2');

        $.post(baseUrl + '/ajax-combo-flujo-xtipoop', {
            _token: token,
            cod_tipo_operacion: tipoOp
        }).done(function (res) {
            var flujos = Array.isArray(res) ? res : (res.flujos || []);
            var sel = pendingFlujo;
            pendingFlujo = null;
            setSelectOptions($flujo, flujos, 'COD_FLUJO_CAJA', 'TXT_NOMBRE_COMPLETO', sel);
            $flujo.prop('disabled', false).trigger('change');
        }).fail(function (xhr) {
            setSelectOptions($flujo, [], '', '');
            $flujo.trigger('change.select2');
            sicErrorAjax(xhr);
        });
    });

    $('#cod_tipo_flujo').on('change', function () {
        var flujo = $(this).val() || '';
        var $item = $('#cod_item');

        $item.prop('disabled', true);
        if (!flujo) {
            setSelectOptions($item, [], '', '');
            $item.trigger('change.select2');
            return;
        }

        $item.empty().append('<option value="">Cargando…</option>').trigger('change.select2');

        $.post(baseUrl + '/ajax-combo-item-xflujo', {
            _token: token,
            cod_tipo_flujo: flujo
        }).done(function (res) {
            var items = Array.isArray(res) ? res : (res.items || []);
            var sel = pendingItem;
            pendingItem = null;
            setSelectOptions($item, items, 'COD_ITEM_MOV', 'TXT_ITEM_MOV', sel);
            $item.prop('disabled', false).trigger('change.select2');
        }).fail(function (xhr) {
            setSelectOptions($item, [], '', '');
            $item.trigger('change.select2');
            sicErrorAjax(xhr);
        });
    });

    // Preview informativo de cuentas al cambiar el combo Asiento Modelo
    $('#cod_asiento_modelo').on('change', function () {
        var idAsiento = $(this).val() || '';
        var $box      = $('#infoCuentasAsientoModelo');
        var $cont     = $('#infoCuentasContenido');

        if (!idAsiento) {
            $box.addClass('d-none');
            $cont.empty();
            return;
        }

        $cont.html('<span class="text-muted"><i class="bi bi-hourglass-split me-1"></i>Cargando cuentas…</span>');
        $box.removeClass('d-none');

        $.post(baseUrl + '/ajax-detalle-cuentas-asiento-modelo', {
            _token: token,
            asiento_modelo_id: idAsiento
        }).done(function (res) {
            if (res && res.success && res.cuentas && res.cuentas.length > 0) {
                var html = '';
                res.cuentas.forEach(function (c) {
                    var cls = c.partida === 'DEBE' ? 'sic-mr-cuenta-badge-debe' : 'sic-mr-cuenta-badge-haber';
                    html += '<span class="sic-mr-cuenta-badge ' + cls + '">' +
                        '<strong>' + escapeHtml(c.partida) + ':</strong> ' +
                        escapeHtml(c.nro_cuenta) + ' - ' + escapeHtml(c.nombre) +
                    '</span>';
                });
                $cont.html(html);
            } else {
                $cont.html('<span class="text-muted"><i class="bi bi-exclamation-circle me-1"></i>Sin cuentas contables configuradas</span>');
            }
        }).fail(function () {
            $cont.html('<span class="text-danger">Error al consultar cuentas.</span>');
        });
    });

    // ═══════════════════════════════════════════════════════════════════════
    // 2. TAB 1: TABLA TABULATOR PRINCIPAL + PANEL DE DETALLE DE CUENTAS
    // ═══════════════════════════════════════════════════════════════════════

    function inicializarTablaMR() {
        var $el = $('#tablaModeloRegistro');
        if (!$el.length) { return; }

        var datos = [];
        try {
            var raw = $el.attr('data-datos');
            datos = raw ? JSON.parse(raw) : [];
        } catch (e) { datos = []; }

        // Columnas y orden exactos de meta (alistamodeloregistro.blade.php):
        // 1. ITEM | 2. ORIGEN | 3. TIPO DOCUMENTO | 4. TIPO OPERACIÓN | 5. TIPO FLUJO | 6. ÍTEM | 7. ASIENTO MODELO | 8. ESTADO | 9. OPCIONES
        tablaMR = sicCrearTabla('#tablaModeloRegistro', {
            data: datos,
            placeholder: 'No se encontraron modelos de registro.',
            rowFormatter: function (row) {
                var d = row.getData();
                row.getElement().classList.toggle('sic-row-inactivo', Number(d.cod_estado) !== 1);
            },
            onDblClick: function (d, row, e) {
                if (e && $(e.target).closest('button, a, .js-toggle-estado, .sic-cell-actions').length > 0) {
                    return;
                }
                cargarDetalleCuentasAsiento(d);
            },
            columns: [
                {
                    title: 'ITEM',
                    field: 'item',
                    width: 72,
                    hozAlign: 'center',
                    headerHozAlign: 'center'
                },
                {
                    title: 'ORIGEN',
                    field: 'txt_origen',
                    minWidth: 130
                },
                {
                    title: 'TIPO DOCUMENTO',
                    field: 'txt_tipo_documento',
                    minWidth: 155
                },
                {
                    title: 'TIPO OPERACIÓN',
                    field: 'txt_tipo_operacion',
                    minWidth: 155
                },
                {
                    title: 'TIPO FLUJO',
                    field: 'txt_tipo_flujo',
                    minWidth: 165
                },
                {
                    title: 'ÍTEM',
                    field: 'txt_item',
                    minWidth: 165
                },
                {
                    title: 'ASIENTO MODELO',
                    field: 'txt_asiento_modelo',
                    minWidth: 230,
                    widthGrow: 1,
                    formatter: function (cell) {
                        var val = cell.getValue() || '';
                        if (!val) { return '<span class="text-muted">-</span>'; }
                        return '<span class="fw-semibold text-primary"><i class="bi bi-eye me-1"></i>' + escapeHtml(val) + '</span>';
                    }
                },
                {
                    title: 'CUENTAS CONFIGURADAS',
                    field: 'cuentas_resumen',
                    visible: false,
                    download: true
                },
                {
                    title: 'ESTADO',
                    field: 'estado_texto',
                    width: 112,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    formatter: function (cell) {
                        var d      = cell.getRow().getData();
                        var activo = Number(d.cod_estado) === 1;
                        var cls    = activo ? 'sic-badge-activo' : 'sic-badge-inactivo';
                        var txt    = activo ? 'Activo' : 'Inactivo';
                        return '<span class="sic-badge-estado sic-mr-toggle-badge js-toggle-estado ' + cls + '" data-id="' + escapeHtml(d.id) + '" title="Clic para cambiar estado">' + txt + '</span>';
                    }
                },
                {
                    title: 'OPCIONES',
                    field: 'id',
                    width: 175,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    headerSort: false,
                    download: false,
                    formatter: function (cell) {
                        var id = escapeHtml(cell.getValue());
                        return '<div class="sic-cell-actions">' +
                            '<button type="button" class="sic-btn-xs sic-btn-xs-edit js-modificar-mr" data-id="' + id + '" title="Modificar">' +
                                '<i class="bi bi-pencil-square"></i> Editar' +
                            '</button>' +
                            '<button type="button" class="sic-btn-xs sic-btn-xs-delete js-eliminar-mr" data-id="' + id + '" title="Eliminar">' +
                                '<i class="bi bi-trash3"></i>' +
                            '</button>' +
                        '</div>';
                    }
                }
            ]
        });
    }

    function aplicarFiltroMR() {
        if (!tablaMR) { return; }
        var q = ($('input[name="filtroModeloRegistro"]').val() || '').toLowerCase().trim();
        if (!q) { tablaMR.clearFilter(); return; }
        tablaMR.setFilter(function (d) {
            return ['txt_origen', 'txt_tipo_documento', 'txt_tipo_operacion', 'txt_tipo_flujo', 'txt_item', 'txt_asiento_modelo', 'estado_texto']
                .some(function (k) { return String(d[k] || '').toLowerCase().indexOf(q) !== -1; });
        });
    }

    function recargarTablaMR(silencioso) {
        sicAjaxPost('/ajax-listar-modelo-registro', {
            _token: token,
            idopcion: idopcion
        }, {
            mensaje: 'Actualizando modelos de registro…',
            loader: !silencioso,
            onSuccess: function (res) {
                if (res && res.success && tablaMR) {
                    var lista = res.data || [];
                    $('#countModeloRegistro').text(lista.length);
                    tablaMR.replaceData(lista).then(function () {
                        aplicarFiltroMR();
                    });
                    if (!silencioso) {
                        sicToast('Listado actualizado (' + lista.length + ' registros)');
                    }
                }
            }
        });
    }

    function cargarDetalleCuentasAsiento(d) {
        if (!d || !d.cod_asiento_modelo) {
            sicToast('Esta fila no tiene un Asiento Modelo asociado.', 'info');
            return;
        }

        $('#tituloDetalleCuentasMR').text(d.txt_asiento_modelo || 'Asiento Modelo');
        $('#panelDetalleCuentasMR').removeClass('d-none');

        sicAjaxPost('/ajax-detalle-cuentas-asiento-modelo', {
            _token: token,
            asiento_modelo_id: d.cod_asiento_modelo
        }, {
            mensaje: 'Cargando cuentas contables…',
            onSuccess: function (res) {
                var cuentas = (res && res.cuentas) ? res.cuentas : [];
                if (tablaDetalleMR) {
                    tablaDetalleMR.replaceData(cuentas);
                } else {
                    tablaDetalleMR = sicCrearTabla('#tablaDetalleCuentasMR', {
                        data: cuentas,
                        height: 'auto',
                        pagination: false,
                        placeholder: 'Este asiento modelo no tiene cuentas contables configuradas.',
                        columns: [
                            { title: 'ORDEN', field: 'orden', width: 90, hozAlign: 'center', headerHozAlign: 'center' },
                            {
                                title: 'CUENTA CONTABLE',
                                field: 'nro_cuenta',
                                width: 165,
                                hozAlign: 'center',
                                headerHozAlign: 'center',
                                formatter: function (cell) {
                                    return '<span class="sic-badge-cuenta fw-bold">' + escapeHtml(cell.getValue()) + '</span>';
                                }
                            },
                            { title: 'NOMBRE DE CUENTA', field: 'nombre', minWidth: 260, widthGrow: 2 },
                            {
                                title: 'DEBE',
                                field: 'debe',
                                width: 150,
                                hozAlign: 'center',
                                headerHozAlign: 'center',
                                formatter: function (cell) {
                                    var v = cell.getValue();
                                    return v
                                        ? '<span class="fw-bold text-success"><i class="bi bi-check-circle-fill me-1"></i>' + escapeHtml(v) + '</span>'
                                        : '<span class="text-muted opacity-50">-</span>';
                                }
                            },
                            {
                                title: 'HABER',
                                field: 'haber',
                                width: 150,
                                hozAlign: 'center',
                                headerHozAlign: 'center',
                                formatter: function (cell) {
                                    var v = cell.getValue();
                                    return v
                                        ? '<span class="fw-bold text-danger"><i class="bi bi-check-circle-fill me-1"></i>' + escapeHtml(v) + '</span>'
                                        : '<span class="text-muted opacity-50">-</span>';
                                }
                            }
                        ]
                    });
                }

                $('html, body').animate({
                    scrollTop: $('#panelDetalleCuentasMR').offset().top - 90
                }, 350);
            }
        });
    }

    $('#btnCerrarDetalleCuentasMR').on('click', function () {
        $('#panelDetalleCuentasMR').addClass('d-none');
    });

    // ═══════════════════════════════════════════════════════════════════════
    // 3. TAB 1: CRUD INLINE (REGISTRAR, EDITAR, CANCELAR, ESTADO, ELIMINAR)
    // ═══════════════════════════════════════════════════════════════════════

    function cargarRegistroEnFormulario(d) {
        if (!d) { return; }

        $('#id_modelo_registro').val(d.id || '');
        $('#cod_origen').val(d.cod_origen || '').trigger('change.select2');
        $('#cod_tipo_documento').val(d.cod_tipo_documento || '').trigger('change.select2');

        pendingFlujo = d.cod_tipo_flujo || null;
        pendingItem  = d.cod_item || null;
        $('#cod_tipo_operacion').val(d.cod_tipo_operacion || '').trigger('change');

        $('#cod_asiento_modelo').val(d.cod_asiento_modelo || '').trigger('change');
        $('#activo').val(String(d.cod_estado != null ? d.cod_estado : 1)).trigger('change.select2');

        $('#tituloFormMR').text('Modificar Modelo Registro');
        $('#badgeModoEdicionMR').removeClass('d-none');
        $('#txtSubmitMR').text('Guardar Cambios');
        $('#btnCancelarEdicionMR').removeClass('d-none');

        $('html, body').animate({ scrollTop: $root.offset().top - 80 }, 300);
    }

    function resetearFormularioMR() {
        pendingFlujo = null;
        pendingItem  = null;
        $('#id_modelo_registro').val('');
        $('#cod_origen').val('').trigger('change.select2');
        $('#cod_tipo_documento').val('').trigger('change.select2');
        $('#cod_tipo_operacion').val('').trigger('change');
        $('#cod_asiento_modelo').val('').trigger('change');
        $('#activo').val('1').trigger('change.select2');
        $('#formModeloRegistro .sic-is-invalid').removeClass('sic-is-invalid');

        $('#tituloFormMR').text('Registrar Modelo Registro');
        $('#badgeModoEdicionMR').addClass('d-none');
        $('#txtSubmitMR').text('Registrar');
        $('#btnCancelarEdicionMR').addClass('d-none');
    }

    $('#btnCancelarEdicionMR').on('click', function () {
        resetearFormularioMR();
    });

    $('#formModeloRegistro').on('submit', function (e) {
        e.preventDefault();
        var $form = $(this);
        if (!sicValidarForm($form)) { return; }

        var esEdicion = ($('#id_modelo_registro').val() || '') !== '';
        sicConfirmar({
            title: esEdicion ? '¿Guardar cambios?' : '¿Registrar Modelo Registro?',
            text: esEdicion
                ? 'Se actualizará el registro y se sincronizará con la empresa espejo si corresponde.'
                : 'Se registrará la combinación seleccionada y se replicará en la empresa espejo si corresponde.',
            confirmText: esEdicion ? 'Sí, actualizar' : 'Sí, registrar'
        }, function () {
            sicAjaxPost('/agregar-modelo-registro/' + encodeURIComponent(idopcion), {
                _token: token,
                id_modelo_registro: $('#id_modelo_registro').val(),
                cod_origen: $('#cod_origen').val(),
                cod_tipo_documento: $('#cod_tipo_documento').val(),
                cod_tipo_operacion: $('#cod_tipo_operacion').val(),
                cod_tipo_flujo: $('#cod_tipo_flujo').val(),
                cod_item: $('#cod_item').val(),
                cod_asiento_modelo: $('#cod_asiento_modelo').val(),
                activo: $('#activo').val()
            }, {
                mensaje: esEdicion ? 'Guardando cambios…' : 'Registrando modelo…',
                btn: '#btnGuardarMR',
                onSuccess: function (res) {
                    if (res && res.success) {
                        var msg = res.message || 'Guardado con éxito.';
                        if (msg.indexOf('[Aviso:') !== -1 && typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'info',
                                title: 'Guardado con observaciones',
                                text: msg,
                                confirmButtonColor: '#1d3a6d'
                            });
                        } else {
                            sicToast(msg);
                        }
                        resetearFormularioMR();
                        recargarTablaMR(true);
                    }
                }
            });
        });
    });

    // Delegados en Tabulator de Tab 1
    $('#tablaModeloRegistro').on('click', '.js-modificar-mr', function (e) {
        e.stopPropagation();
        var id = String($(this).data('id') || '');
        if (!tablaMR) { return; }
        var row = tablaMR.getData().find(function (r) { return String(r.id) === id; });
        if (row) { cargarRegistroEnFormulario(row); }
    });

    $('#tablaModeloRegistro').on('click', '.js-toggle-estado', function (e) {
        e.stopPropagation();
        var id = String($(this).data('id') || '');
        if (!id) { return; }

        sicConfirmar({
            title: '¿Cambiar estado?',
            text: 'Se cambiará el estado Activo/Inactivo y se replicará en la empresa espejo si corresponde.',
            confirmText: 'Sí, cambiar'
        }, function () {
            sicAjaxPost('/ajax-estado-modelo-registro', {
                _token: token,
                idopcion: idopcion,
                id_modelo_registro: id
            }, {
                mensaje: 'Actualizando estado…',
                onSuccess: function (res) {
                    if (res && res.success) {
                        sicToast(res.message || 'Estado actualizado');
                        recargarTablaMR(true);
                    }
                }
            });
        });
    });

    $('#tablaModeloRegistro').on('click', '.js-eliminar-mr', function (e) {
        e.stopPropagation();
        var id = String($(this).data('id') || '');
        if (!id) { return; }

        sicConfirmar({
            title: '¿Eliminar Modelo Registro?',
            text: 'Esta acción eliminará el registro seleccionado.',
            icon: 'warning',
            confirmText: 'Sí, eliminar'
        }, function () {
            sicAjaxPost('/eliminar-modelo-registro', {
                _token: token,
                idopcion: idopcion,
                id_modelo_registro: id
            }, {
                mensaje: 'Eliminando registro…',
                onSuccess: function (res) {
                    if (res && res.success) {
                        sicToast(res.message || 'Registro eliminado');
                        if ($('#id_modelo_registro').val() === id) {
                            resetearFormularioMR();
                        }
                        recargarTablaMR(true);
                    }
                }
            });
        });
    });

    // Botón "+ Asiento Modelo": guardar estado en sesión y redirigir
    $('#btnNuevoAsientoModelo').on('click', function () {
        var urlTarget = $(this).data('url');
        if (!urlTarget) { return; }

        sicAjaxPost('/guardar-estado-modelo-registro', {
            _token: token,
            id_modelo_registro: $('#id_modelo_registro').val(),
            cod_origen: $('#cod_origen').val(),
            cod_tipo_documento: $('#cod_tipo_documento').val(),
            cod_tipo_operacion: $('#cod_tipo_operacion').val(),
            cod_tipo_flujo: $('#cod_tipo_flujo').val(),
            cod_item: $('#cod_item').val(),
            activo: $('#activo').val(),
            idopcion_origen: idopcion
        }, {
            mensaje: 'Abriendo creación de Asiento Modelo…',
            btn: '#btnNuevoAsientoModelo',
            onSuccess: function () {
                window.location.href = urlTarget;
            }
        });
    });

    // Botones barra superior Tab 1
    $('#btnActualizarMR').on('click', function () {
        if ($('#tab-planilla-provision').hasClass('active')) {
            cargarDocumentosFlujo(false);
        } else {
            recargarTablaMR(false);
        }
    });

    $('#btnExcelMR').on('click', function () {
        if ($('#tab-planilla-provision').hasClass('active')) {
            sicDescargarExcel(tablaPP, 'Planilla_y_Provision', 'Planilla y Provisión');
        } else {
            sicDescargarExcel(tablaMR, 'Reporte_Modelo_Registro', 'Modelos de Registro');
        }
    });

    $('input[name="filtroModeloRegistro"]').on('input', aplicarFiltroMR);

    // ═══════════════════════════════════════════════════════════════════════
    // 4. TAB 2: PLANILLA Y PROVISIÓN (CON.DOCUMENTOS_FLUJO)
    // ═══════════════════════════════════════════════════════════════════════

    $('#tab-btn-pp').on('shown.bs.tab', function () {
        if (!ppCombosCargados) {
            cargarCombosPP();
            ppCombosCargados = true;
        }
        cargarDocumentosFlujo(true);
    });

    function cargarCombosPP() {
        $.get(baseUrl + '/ajax-combos-planilla-provision').done(function (res) {
            setSelectOptions($('#pp_flujo'), res.flujos || [], 'COD_FLUJO_CAJA', 'TXT_NOMBRE');
            setSelectOptions($('#pp_producto'), res.productos || [], 'COD_PRODUCTO', 'NOM_PRODUCTO');
            setSelectOptions($('#pp_tipo_documento'), res.tipos_documento || [], 'COD_CATEGORIA', 'NOM_CATEGORIA');
            $('#pp_flujo, #pp_item, #pp_producto, #pp_tipo_documento').trigger('change.select2');
        }).fail(sicErrorAjax);
    }

    $('#pp_flujo').on('change', function () {
        var codFlujo = $(this).val() || '';
        var $selItem = $('#pp_item');
        setSelectOptions($selItem, [], '', '');
        if (!codFlujo) {
            $selItem.trigger('change.select2');
            return;
        }

        $.get(baseUrl + '/ajax-items-por-flujo-planilla', { cod_flujo: codFlujo }).done(function (res) {
            var sel = ppPendingItem;
            ppPendingItem = null;
            setSelectOptions($selItem, res.items || [], 'COD_FLUJO_CAJA_ITEM_MOV', 'TXT_ITEM_MOV', sel);
            $selItem.trigger('change.select2');
        }).fail(sicErrorAjax);
    });

    function aplicarFiltroPP() {
        if (!tablaPP) { return; }
        var q = ($('input[name="filtroPlanillaProvision"]').val() || '').toLowerCase().trim();
        if (!q) { tablaPP.clearFilter(); return; }
        tablaPP.setFilter(function (d) {
            return ['id', 'txt_flujo', 'txt_item', 'txt_producto', 'TXT_TIPO_DOCUMENTO', 'cod_usuario_crea_aud']
                .some(function (k) { return String(d[k] || '').toLowerCase().indexOf(q) !== -1; });
        });
    }

    function cargarDocumentosFlujo(silencioso) {
        if (!silencioso) { abrircargando('Cargando Planilla y Provisión…'); }
        $.get(baseUrl + '/ajax-listar-documentos-flujo').done(function (res) {
            if (!silencioso) { cerrarcargando(); }
            var lista = (res && res.data) ? res.data : [];
            $('#countPlanillaProvision').text(lista.length);

            if (tablaPP) {
                tablaPP.replaceData(lista).then(aplicarFiltroPP);
            } else {
                // Columnas y orden exactos de meta (tbl_planilla_provision):
                // 1. ID | 2. Flujo | 3. Ítem | 4. Producto | 5. Tipo Documento | 6. Usuario Crea | 7. Fecha Crea | 8. Acción
                tablaPP = sicCrearTabla('#tablaPlanillaProvision', {
                    data: lista,
                    placeholder: 'No se encontraron registros en Planilla y Provisión.',
                    onDblClick: function (d) {
                        cargarEdicionPP(d);
                    },
                    columns: [
                        { title: 'ID', field: 'id', width: 78, hozAlign: 'center', headerHozAlign: 'center' },
                        { title: 'FLUJO', field: 'txt_flujo', minWidth: 170, widthGrow: 1 },
                        { title: 'ÍTEM', field: 'txt_item', minWidth: 170, widthGrow: 1 },
                        { title: 'PRODUCTO', field: 'txt_producto', minWidth: 190, widthGrow: 1 },
                        { title: 'TIPO DOCUMENTO', field: 'TXT_TIPO_DOCUMENTO', minWidth: 165 },
                        { title: 'USUARIO CREA', field: 'cod_usuario_crea_aud', minWidth: 135 },
                        { title: 'FECHA CREA', field: 'fec_usuario_crea_aud', width: 160, hozAlign: 'center', headerHozAlign: 'center' },
                        {
                            title: 'ACCIÓN',
                            field: 'id',
                            width: 155,
                            hozAlign: 'center',
                            headerHozAlign: 'center',
                            headerSort: false,
                            download: false,
                            formatter: function (cell) {
                                var id = escapeHtml(cell.getValue());
                                return '<div class="sic-cell-actions">' +
                                    '<button type="button" class="sic-btn-xs sic-btn-xs-edit js-pp-editar" data-id="' + id + '" title="Editar">' +
                                        '<i class="bi bi-pencil-square"></i> Editar' +
                                    '</button>' +
                                    '<button type="button" class="sic-btn-xs sic-btn-xs-delete js-pp-eliminar" data-id="' + id + '" title="Eliminar">' +
                                        '<i class="bi bi-trash3"></i>' +
                                    '</button>' +
                                '</div>';
                            }
                        }
                    ]
                });
            }
            if (!silencioso) {
                sicToast('Listado actualizado (' + lista.length + ' registros)');
            }
        }).fail(function (xhr) {
            if (!silencioso) { cerrarcargando(); }
            sicErrorAjax(xhr);
        });
    }

    function cargarEdicionPP(row) {
        if (!row) { return; }
        ppEditRow     = row;
        ppPendingItem = row.cod_item;

        $('#pp_flujo').val(row.cod_flujo || '').trigger('change');
        $('#pp_producto').val(row.cod_producto || '').trigger('change.select2');
        $('#pp_tipo_documento').val(row.COD_TIPO_DOCUMENTO || '').trigger('change.select2');

        $('#badgeModoEdicionPP').removeClass('d-none');
        $('#txtSubmitPP').text('Actualizar y Replicar');
        $('#btnCancelarPP').removeClass('d-none');

        $('html, body').animate({ scrollTop: $('#tab-planilla-provision').offset().top - 80 }, 300);
    }

    function resetearEdicionPP() {
        ppEditRow     = null;
        ppPendingItem = null;
        $('#pp_flujo').val('').trigger('change');
        $('#pp_producto').val('').trigger('change.select2');
        $('#pp_tipo_documento').val('').trigger('change.select2');
        $('#formPlanillaProvision .sic-is-invalid').removeClass('sic-is-invalid');

        $('#badgeModoEdicionPP').addClass('d-none');
        $('#txtSubmitPP').text('Guardar y Replicar');
        $('#btnCancelarPP').addClass('d-none');
    }

    $('#btnCancelarPP').on('click', resetearEdicionPP);

    $('#formPlanillaProvision').on('submit', function (e) {
        e.preventDefault();
        var $form = $(this);
        if (!sicValidarForm($form)) { return; }

        var esEdicion = !!ppEditRow;
        var url = esEdicion ? '/ajax-editar-documento-flujo' : '/ajax-guardar-documento-flujo';

        sicConfirmar({
            title: esEdicion ? '¿Actualizar y replicar?' : '¿Guardar y replicar?',
            text: esEdicion
                ? 'El registro se actualizará y replicará en todas las empresas activas del sistema.'
                : 'El registro se guardará y replicará en todas las empresas activas del sistema.',
            confirmText: esEdicion ? 'Sí, actualizar' : 'Sí, guardar'
        }, function () {
            var payload = {
                _token: token,
                idopcion: idopcion,
                cod_flujo: $('#pp_flujo').val(),
                txt_flujo: $('#pp_flujo option:selected').text().trim(),
                cod_item: $('#pp_item').val(),
                txt_item: $('#pp_item option:selected').text().trim(),
                cod_producto: $('#pp_producto').val(),
                txt_producto: $('#pp_producto option:selected').text().trim(),
                cod_tipo_documento: $('#pp_tipo_documento').val(),
                txt_tipo_documento: $('#pp_tipo_documento option:selected').text().trim()
            };

            if (esEdicion) {
                payload.id                      = ppEditRow.id;
                payload.orig_txt_flujo          = ppEditRow.txt_flujo;
                payload.orig_txt_item           = ppEditRow.txt_item;
                payload.orig_cod_producto       = ppEditRow.cod_producto;
                payload.orig_cod_tipo_documento = ppEditRow.COD_TIPO_DOCUMENTO;
            }

            sicAjaxPost(url, payload, {
                mensaje: esEdicion ? 'Actualizando y replicando…' : 'Guardando y replicando…',
                btn: '#btnGuardarPP',
                onSuccess: function (res) {
                    if (res && res.success) {
                        sicToast(res.message || (esEdicion ? 'Registro actualizado' : 'Registro guardado'));
                        if (esEdicion) {
                            resetearEdicionPP();
                        }
                        cargarDocumentosFlujo(true);
                    }
                }
            });
        });
    });

    $('#tablaPlanillaProvision').on('click', '.js-pp-editar', function (e) {
        e.stopPropagation();
        var id = String($(this).data('id') || '');
        if (!tablaPP) { return; }
        var row = tablaPP.getData().find(function (r) { return String(r.id) === id; });
        if (row) { cargarEdicionPP(row); }
    });

    $('#tablaPlanillaProvision').on('click', '.js-pp-eliminar', function (e) {
        e.stopPropagation();
        var id = String($(this).data('id') || '');
        if (!tablaPP) { return; }
        var row = tablaPP.getData().find(function (r) { return String(r.id) === id; });
        if (!row) { return; }

        sicConfirmar({
            title: '¿Eliminar registro en todas las empresas?',
            text: 'Se desactivará este documento de flujo en todas las empresas activas del sistema.',
            icon: 'warning',
            confirmText: 'Sí, eliminar'
        }, function () {
            sicAjaxPost('/ajax-eliminar-documento-flujo', {
                _token: token,
                idopcion: idopcion,
                id: row.id,
                txt_flujo: row.txt_flujo,
                txt_item: row.txt_item,
                cod_producto: row.cod_producto,
                cod_tipo_documento: row.COD_TIPO_DOCUMENTO
            }, {
                mensaje: 'Eliminando registro…',
                onSuccess: function (res) {
                    if (res && res.success) {
                        sicToast(res.message || 'Registro eliminado');
                        if (ppEditRow && String(ppEditRow.id) === id) {
                            resetearEdicionPP();
                        }
                        cargarDocumentosFlujo(true);
                    }
                }
            });
        });
    });

    $('input[name="filtroPlanillaProvision"]').on('input', aplicarFiltroPP);
    $('#btnExcelPP').on('click', function () {
        sicDescargarExcel(tablaPP, 'Planilla_y_Provision', 'Planilla y Provisión');
    });

    // ═══════════════════════════════════════════════════════════════════════
    // 5. INICIALIZACIÓN Y RESTAURACIÓN DE ESTADO (VOLVER DE ASIENTO MODELO)
    // ═══════════════════════════════════════════════════════════════════════

    inicializarTablaMR();

    var estadoRaw = $root.attr('data-estado-recuperado');
    if (estadoRaw && estadoRaw !== 'null' && estadoRaw !== '""') {
        try {
            var est = JSON.parse(estadoRaw);
            if (est && typeof est === 'object') {
                setTimeout(function () {
                    $('#id_modelo_registro').val(est.id_modelo_registro || '');
                    $('#cod_origen').val(est.cod_origen || '').trigger('change.select2');
                    $('#cod_tipo_documento').val(est.cod_tipo_documento || '').trigger('change.select2');
                    $('#activo').val(est.activo != null ? String(est.activo) : '1').trigger('change.select2');

                    pendingFlujo = est.cod_tipo_flujo || null;
                    pendingItem  = est.cod_item || null;
                    if (est.cod_tipo_operacion) {
                        $('#cod_tipo_operacion').val(est.cod_tipo_operacion).trigger('change');
                    }

                    if (est.id_modelo_registro) {
                        $('#tituloFormMR').text('Modificar Modelo Registro');
                        $('#badgeModoEdicionMR').removeClass('d-none');
                        $('#txtSubmitMR').text('Guardar Cambios');
                        $('#btnCancelarEdicionMR').removeClass('d-none');
                    }

                    sicToast('Asiento Modelo creado y formulario restaurado', 'success');
                }, 250);
            }
        } catch (e) { /* ignore */ }
    }
});
