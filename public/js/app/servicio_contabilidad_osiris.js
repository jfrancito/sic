/* =========================================================================
   Opción: Servicio Contabilidad - Osiris (gestion-servicio-contabilidad-osiris)
   Migrado desde meta/public/js/categoriaserviciocontabilidad/categoriaserviciocontabilidad.js
   Exactas 22 columnas visibles en el orden original de meta con Tabulator +
   combos en cascada, asignación masiva, documentos asociados y ExcelJS (.xlsx).
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#serviciocontabilidadosiris');
    if (!$root.length) { return; }

    var tablaPrincipal       = null;
    var tablaDocumentos      = null;
    var seleccionados        = new Set();
    var ultimaUrlListado     = '/ajax-listar-servicio-contabilidad-osiris';
    var indCompraVentaActual = '';

    var elModalConfig = document.getElementById('modal-servicio-contabilidad-osiris');
    var elModalDocs   = document.getElementById('modal-documentos-asociados-osiris');

    function getModal(el) {
        return (el && typeof bootstrap !== 'undefined' && bootstrap.Modal)
            ? bootstrap.Modal.getOrCreateInstance(el)
            : null;
    }

    function ruta(path) {
        return (window.baseUrl || '').replace(/\/$/, '') + path;
    }

    function token()    { return $('#token').val() || ''; }
    function idopcion() { return $('#idopcion').val() || $root.data('idopcion') || ''; }

    function escHtml(v) {
        if (v === null || v === undefined) { return ''; }
        return String(v)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function alertaWarn(msg, titulo) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: titulo || 'Validación',
                text: msg,
                confirmButtonText: 'Entendido',
                confirmButtonColor: '#1d3a6d'
            });
        } else {
            alert(msg);
        }
    }

    function actualizarBadgeSeleccion() {
        var n = seleccionados.size;
        var $b = $('#badge_sel_sco');
        if (n > 0) {
            $b.text(n + (n === 1 ? ' seleccionado' : ' seleccionados')).removeClass('d-none');
        } else {
            $b.addClass('d-none');
        }
    }

    function actualizarBadgeTotal(n) {
        $('#badge_total_sco').text(n + (n === 1 ? ' registro' : ' registros'));
    }

    /** Reemplaza las opciones de un <select> manteniendo compatibilidad con Select2. */
    function poblarSelect($sel, mapa, valorSel) {
        if (!$sel || !$sel.length) { return; }
        var html = '';
        if (mapa && typeof mapa === 'object') {
            // Garantizar que '' ('SELECCIONE OPCION') siempre salga primero
            if (Object.prototype.hasOwnProperty.call(mapa, '')) {
                html += '<option value="">' + escHtml(mapa['']) + '</option>';
            }
            Object.keys(mapa).forEach(function (k) {
                if (k === '') { return; }
                html += '<option value="' + escHtml(k) + '">' + escHtml(mapa[k]) + '</option>';
            });
        }
        $sel.html(html);
        $sel.val(valorSel || '');
        if ($sel.hasClass('select2-hidden-accessible')) {
            $sel.trigger('change.select2');
        }
    }

    // Inicializar Select2 en filtros principales
    if (typeof window.sicInitSelect2 === 'function') {
        window.sicInitSelect2($('#formFiltrosSco'));
    }

    // -------------------------------------------------------------------------
    // Tabla Tabulator principal (exactas 22 columnas visibles de meta)
    // -------------------------------------------------------------------------
    var elTabla = document.getElementById('tablaServicioContabilidadOsiris');
    var datosIniciales = [];
    if (elTabla) {
        try {
            datosIniciales = JSON.parse(elTabla.getAttribute('data-datos') || '[]') || [];
        } catch (e) {
            datosIniciales = [];
        }
    }

    function colCuenta(title, field) {
        return {
            title: title,
            field: field,
            width: 140,
            hozAlign: 'center',
            headerFilter: 'input',
            headerFilterPlaceholder: 'Buscar…'
        };
    }

    tablaPrincipal = window.sicCrearTabla('#tablaServicioContabilidadOsiris', {
        data: datosIniciales,
        layout: 'fitData',
        height: '62vh',
        pagination: 'local',
        paginationSize: 25,
        paginationSizeSelector: [15, 25, 50, 100, true],
        placeholder: 'No se encontraron configuraciones contables para los filtros seleccionados.',
        rowFormatter: function (row) {
            var d = row.getData() || {};
            if (Number(d.COD_ESTADO) === 0) {
                row.getElement().classList.add('sic-sco-row-inactivo');
            }
        },
        onDblClick: function (data) {
            if (!data || !data.COD_SERV_CONT_SERV_OSIRIS) { return; }
            if (Number(data.COD_ESTADO) === 0) {
                alertaWarn('Los registros eliminados o desactivados ya no pueden ser modificados.', 'Registro inactivo');
                return;
            }
            abrirModalConfiguracion(data.COD_SERV_CONT_SERV_OSIRIS, 2, []);
        },
        columns: [
            {
                title: '<input type="checkbox" id="todo_asignar" title="Seleccionar visibles">',
                field: '_sel',
                width: 46,
                hozAlign: 'center',
                headerHozAlign: 'center',
                headerSort: false,
                download: false,
                formatter: function (cell) {
                    var row = cell.getRow().getData() || {};
                    var id  = String(row.COD_SERV_CONT_SERV_OSIRIS || '');
                    if (!id || Number(row.COD_ESTADO) === 0) { return ''; }
                    var chk = seleccionados.has(id) ? ' checked' : '';
                    return '<input type="checkbox" class="sco-chk-row" data-id="' + escHtml(id) + '"' + chk + '>';
                }
            },
            { title: 'MATERIAL / SERVICIO',               field: 'TXT_TIPO_PRODUCTO',      width: 155, headerFilter: 'input', headerFilterPlaceholder: 'Filtrar…' },
            { title: 'FAMILIA O CATEGORÍA OSIRIS',        field: 'TXT_CATEGORIA_PRODUCTO', width: 210, headerFilter: 'input', headerFilterPlaceholder: 'Filtrar…' },
            { title: 'SUB FAMILIA O SERVICIO OSIRIS',     field: 'TXT_PRODUCTO',           width: 240, headerFilter: 'input', headerFilterPlaceholder: 'Filtrar…' },
            { title: 'FAMILIA O CATEGORÍA CONTABILIDAD',  field: 'TXT_CAT_SERV_CONT',      width: 210, headerFilter: 'input', headerFilterPlaceholder: 'Filtrar…' },
            { title: 'SUB FAMILIA O SERVICIO CONTABILIDAD', field: 'TXT_SERV_CONT',        width: 220, headerFilter: 'input', headerFilterPlaceholder: 'Filtrar…' },
            {
                title: 'ACCIONES',
                field: '_acciones',
                width: 118,
                hozAlign: 'center',
                headerSort: false,
                download: false,
                cssClass: 'sic-ap-col-accion',
                formatter: function (cell) {
                    var row = cell.getRow().getData() || {};
                    var id  = escHtml(row.COD_SERV_CONT_SERV_OSIRIS || '');
                    var est = escHtml(row.COD_ESTADO);
                    var prd = escHtml(row.COD_PRODUCTO || '');
                    var tieneGlosa = String(row.GLOSA || '').trim() !== '';

                    var itemDocs = tieneGlosa
                        ? '<li><a href="#" class="dropdown-item clickdocasociados" data_servicio_meta_osiris_id="' + id + '" data_estado_id="' + est + '" data_servicio_osiris_id="' + prd + '">' +
                          '<i class="bi bi-file-earmark-text text-info"></i><span>Ver Documentos Asociados</span></a></li>'
                        : '';

                    return '<div class="dropdown">' +
                        '<button type="button" class="sic-btn sic-btn-soft sic-ap-btn-accion dropdown-toggle" data-bs-toggle="dropdown" data-bs-boundary="window" aria-expanded="false">Acción</button>' +
                        '<ul class="dropdown-menu dropdown-menu-end sic-ap-menu shadow-sm">' +
                            '<li><a href="#" class="dropdown-item dobleclickpc" data_servicio_meta_osiris_id="' + id + '" data_estado_id="' + est + '">' +
                            '<i class="bi bi-gear text-primary"></i><span>Configurar Cuenta</span></a></li>' +
                            itemDocs +
                        '</ul>' +
                    '</div>';
                }
            },
            { title: 'COMENTARIO', field: 'GLOSA', width: 220, headerFilter: 'input', headerFilterPlaceholder: 'Filtrar…' },
            colCuenta('CC. VENTA TERCERO',               'NRO_CUENTA_VENTA_TERCERO'),
            colCuenta('CC. VENTA TERCERO NO EMITIDA',    'NRO_CUENTA_VENTA_TERCERO_NO_EMITIDA'),
            colCuenta('CC. VENTA RELACIONADO',           'NRO_CUENTA_VENTA_RELACIONADO'),
            colCuenta('CC. VENTA RELACIONADO NO EMITIDA','NRO_CUENTA_VENTA_RELACIONADO_NO_EMITIDA'),
            colCuenta('CC. COMPRA',                      'NRO_CUENTA_COMPRA'),
            colCuenta('CC. GASTO',                       'NRO_CUENTA_GASTO'),
            colCuenta('CC. GASTO NO EMITIDA',            'NRO_CUENTA_GASTO_NO_EMITIDA'),
            colCuenta('CC. COSTO',                       'NRO_CUENTA_COSTO'),
            colCuenta('CC. COSTO NO EMITIDA',            'NRO_CUENTA_COSTO_NO_EMITIDA'),
            colCuenta('CC. EXISTENCIA',                  'NRO_CUENTA_EXISTENCIA'),
            colCuenta('CC. EXISTENCIA NO EMITIDA',       'NRO_CUENTA_EXISTENCIA_NO_EMITIDA'),
            colCuenta('CC. COSTO VENTA',                 'NRO_CUENTA_COSTO_VENTA'),
            colCuenta('CC. COSTO VENTA NO EMITIDA',      'NRO_CUENTA_COSTO_VENTA_NO_EMITIDA'),
            colCuenta('CC. CONSUMO',                     'NRO_CUENTA_CONSUMO')
        ]
    });

    // Selección masiva (checkbox de cabecera y por fila)
    $(document).on('change', '#todo_asignar', function () {
        var marcar = $(this).is(':checked');
        if (!tablaPrincipal) { return; }
        var filas = tablaPrincipal.getData('active') || [];
        filas.forEach(function (f) {
            var id = String(f.COD_SERV_CONT_SERV_OSIRIS || '');
            if (!id || Number(f.COD_ESTADO) === 0) { return; }
            if (marcar) { seleccionados.add(id); } else { seleccionados.delete(id); }
        });
        $('#tablaServicioContabilidadOsiris .sco-chk-row').prop('checked', marcar);
        actualizarBadgeSeleccion();
    });

    $('#tablaServicioContabilidadOsiris').on('click change', '.sco-chk-row', function (e) {
        e.stopPropagation();
        var id = String($(this).data('id') || '');
        if (!id) { return; }
        if ($(this).is(':checked')) { seleccionados.add(id); } else { seleccionados.delete(id); }
        actualizarBadgeSeleccion();
    });

    // -------------------------------------------------------------------------
    // Consultas AJAX de listado (General + 4 reportes Compras/Ventas)
    // -------------------------------------------------------------------------
    function cargarListado(url, etiquetaModo, btn) {
        ultimaUrlListado = url;
        var payload = {
            _token:           token(),
            idopcion:         idopcion(),
            anio:             $('#anio').val() || '',
            tipo_producto_id: $('#tipo_producto_id_listar').val() || '',
            familia_id:       $('#familia_id_listar').val() || '',
            subfamilia_id:    $('#subfamilia_id_listar').val() || '',
            categoria:        $('#categoria').val() || '',
            servicio:         $('#servicio_id').val() || '',
            periodo:          $('#periodo_id').val() || ''
        };

        window.sicAjaxPost(ruta(url), payload, {
            mensaje: 'Consultando ' + etiquetaModo + '…',
            btn: btn,
            onSuccess: function (res) {
                if (!res || !res.success) {
                    alertaWarn((res && res.message) || 'No se pudo cargar la lista.', 'Error');
                    return;
                }
                var filas = Array.isArray(res.data) ? res.data : [];
                seleccionados.clear();
                $('#todo_asignar').prop('checked', false);
                actualizarBadgeSeleccion();
                actualizarBadgeTotal(filas.length);
                $('#badge_modo_sco').text('Vista: ' + (res.modo || etiquetaModo));
                indCompraVentaActual = res.ind_compra_venta || '';

                if (tablaPrincipal) {
                    tablaPrincipal.setData(filas);
                }
                window.sicToast('Se cargaron ' + filas.length + ' registros');
            }
        });
    }

    $root.on('click', '.buscarserviciometaosiris', function (e) {
        e.preventDefault();
        cargarListado('/ajax-listar-servicio-contabilidad-osiris', 'General', this);
    });

    $root.on('click', '.buscarcuentascomprassin', function (e) {
        e.preventDefault();
        cargarListado('/ajax-listar-servicio-contabilidad-osiris-compras', 'Cuentas Compras Sin Configurar', null);
    });

    $root.on('click', '.buscarcuentasventassin', function (e) {
        e.preventDefault();
        cargarListado('/ajax-listar-servicio-contabilidad-osiris-ventas', 'Cuentas Ventas Sin Configurar', null);
    });

    $root.on('click', '.buscarcuentascomprascon', function (e) {
        e.preventDefault();
        cargarListado('/ajax-listar-servicio-contabilidad-osiris-compras-config', 'Cuentas Compras Configuradas', null);
    });

    $root.on('click', '.buscarcuentasventascon', function (e) {
        e.preventDefault();
        cargarListado('/ajax-listar-servicio-contabilidad-osiris-ventas-config', 'Cuentas Ventas Configuradas', null);
    });

    // Exportar Excel (.xlsx real con estilos corporativos SIC)
    $root.on('click', '.exportarserviciometaosiris', function (e) {
        e.preventDefault();
        if (!tablaPrincipal) { return; }
        var anio = $('#anio').val() || '';
        window.sicDescargarExcel(tablaPrincipal, 'CONFIGURACION_CUENTAS_OSIRIS_' + anio, 'Configuracion_Cuentas');
    });

    // -------------------------------------------------------------------------
    // Combos en cascada — Filtros principales
    // -------------------------------------------------------------------------
    $root.on('change', '#tipo_producto_id_listar', function () {
        var tipo = $(this).val() || '';
        if (tipo === '') {
            poblarSelect($('#familia_id_listar'), { '': 'SELECCIONE OPCION' }, '');
            poblarSelect($('#subfamilia_id_listar'), { '': 'SELECCIONE OPCION' }, '');
            return;
        }
        window.sicAjaxPost(ruta('/ajax-familia-subfamilia-contabilidad-listar'), {
            _token:                token(),
            idopcion:              idopcion(),
            categoria_producto_id: tipo
        }, {
            loader: false,
            onSuccess: function (res) {
                if (!res || !res.success) { return; }
                $('#wrap_familia_listar label.label').first().text(res.label_familia || 'Familia Osiris');
                $('#wrap_subfamilia_listar label.label').first().text(res.label_subfam || 'Sub Familia Osiris');
                poblarSelect($('#familia_id_listar'), res.familias, '');
                poblarSelect($('#subfamilia_id_listar'), res.subfamilias, '');
            }
        });
    });

    $root.on('change', '#familia_id_listar', function () {
        var fam  = $(this).val() || '';
        var tipo = $('#tipo_producto_id_listar').val() || '';
        if (fam === '') {
            poblarSelect($('#subfamilia_id_listar'), { '': 'SELECCIONE OPCION' }, '');
            return;
        }
        window.sicAjaxPost(ruta('/ajax-subfamilia-xfamilia-contabilidad-listar'), {
            _token:                token(),
            idopcion:              idopcion(),
            categoria_producto_id: tipo,
            familia_id:            fam
        }, {
            loader: false,
            onSuccess: function (res) {
                if (!res || !res.success) { return; }
                poblarSelect($('#subfamilia_id_listar'), res.subfamilias, '');
            }
        });
    });

    $root.on('change', '#categoria', function () {
        var cat = $(this).val() || '';
        if (cat === '') {
            poblarSelect($('#servicio_id'), { '': 'SELECCIONE OPCION' }, '');
            return;
        }
        window.sicAjaxPost(ruta('/ajax-listar-servicio-categoria'), {
            _token:    token(),
            idopcion:  idopcion(),
            categoria: cat
        }, {
            loader: false,
            onSuccess: function (res) {
                if (!res || !res.success) { return; }
                poblarSelect($('#servicio_id'), res.data, '');
            }
        });
    });

    // -------------------------------------------------------------------------
    // Modal 1: Configuración (Alta / Modificación / Asignación Masiva)
    // -------------------------------------------------------------------------
    function aplicarVisibilidadIndicador(valor) {
        var v = String(valor);
        $('#li-comprastab').toggleClass('d-none', v === '2' || v === '3');
        $('#li-ccostotab').toggleClass('d-none', v !== '2');
        $('#li-costogastoestibatab').toggleClass('d-none', v !== '0');
        $('#li-costogastotransportetab').toggleClass('d-none', v !== '1');
        $('#li-energiatab').toggleClass('d-none', v !== '3');

        // En Estiba (0) se bloquean las 3 cuentas de compra/no emitidas (paridad exacta con meta)
        var bloquear = (v === '0');
        $('#cuenta_contable_costo_no_emitida_id, #cuenta_contable_gasto_no_emitida_id, #cuenta_contable_compra_id')
            .prop('disabled', bloquear);
    }

    function abrirModalConfiguracion(codRegistro, indicador, arrayProductos) {
        window.sicAjaxPost(ruta('/ajax-listar-detalle-servicio-contabilidad-osiris'), {
            _token:                       token(),
            idopcion:                     idopcion(),
            anio:                         $('#anio').val() || '',
            data_servicio_meta_osiris_id: codRegistro || '',
            indicador:                    indicador,
            array_productos:              arrayProductos || []
        }, {
            mensaje: 'Cargando configuración de cuentas…',
            onSuccess: function (html) {
                if (typeof html !== 'string') {
                    alertaWarn((html && html.message) || 'No se pudo cargar el formulario.', 'Error');
                    return;
                }
                $('#modal-servicio-contabilidad-osiris-container').html(html);
                if (typeof window.sicInitSelect2 === 'function') {
                    window.sicInitSelect2($(elModalConfig), elModalConfig);
                }
                var indSel = $('input[name="indicadores"]:checked').val();
                aplicarVisibilidadIndicador(indSel !== undefined ? indSel : '4');

                var m = getModal(elModalConfig);
                if (m) { m.show(); }
            }
        });
    }

    $root.on('click', '.agregarserviciometaosiris', function (e) {
        e.preventDefault();
        abrirModalConfiguracion('', 1, []);
    });

    $('#tablaServicioContabilidadOsiris').on('click', '.dobleclickpc', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var id  = $(this).attr('data_servicio_meta_osiris_id') || '';
        var est = $(this).attr('data_estado_id');
        if (String(est) === '0') {
            alertaWarn('Los registros eliminados o desactivados ya no pueden ser modificados.', 'Registro inactivo');
            return;
        }
        abrirModalConfiguracion(id, 2, []);
    });

    $root.on('click', '.agregarcuentacontable', function (e) {
        e.preventDefault();
        if (seleccionados.size === 0) {
            alertaWarn('Seleccione por lo menos una fila activa usando los checkboxes de la tabla.', 'Sin selección');
            return;
        }
        var arr = [];
        seleccionados.forEach(function (id) {
            arr.push({ data_servicio_meta_osiris_id: id });
        });
        abrirModalConfiguracion('', 2, arr);
    });

    // Radios de indicadores dentro del modal
    $(document).on('change', '.sco-radio-ind', function () {
        aplicarVisibilidadIndicador($(this).val());
    });

    // Combos en cascada dentro del modal
    $(document).on('change', '#tipo_producto_id', function () {
        var tipo = $(this).val() || '';
        if (tipo === '') {
            poblarSelect($('#familia_id'), { '': 'SELECCIONE OPCION' }, '');
            poblarSelect($('#subfamilia_id'), { '': 'SELECCIONE OPCION' }, '');
            return;
        }
        window.sicAjaxPost(ruta('/ajax-familia-subfamilia-contabilidad'), {
            _token:                token(),
            idopcion:              idopcion(),
            categoria_producto_id: tipo
        }, {
            loader: false,
            onSuccess: function (res) {
                if (!res || !res.success) { return; }
                $('#wrap_familia_modal label.label').first().text((res.label_familia || 'Familia Osiris') + ' (*)');
                $('#wrap_subfamilia_modal label.label').first().text((res.label_subfam || 'Sub Familia Osiris') + ' (*)');
                poblarSelect($('#familia_id'), res.familias, '');
                poblarSelect($('#subfamilia_id'), res.subfamilias, '');
            }
        });
    });

    $(document).on('change', '#familia_id', function () {
        var fam  = $(this).val() || '';
        var tipo = $('#tipo_producto_id').val() || '';
        if (fam === '') {
            poblarSelect($('#subfamilia_id'), { '': 'SELECCIONE OPCION' }, '');
            return;
        }
        window.sicAjaxPost(ruta('/ajax-subfamilia-xfamilia-contabilidad'), {
            _token:                token(),
            idopcion:              idopcion(),
            categoria_producto_id: tipo,
            familia_id:            fam
        }, {
            loader: false,
            onSuccess: function (res) {
                if (!res || !res.success) { return; }
                poblarSelect($('#subfamilia_id'), res.subfamilias, '');
            }
        });
    });

    $(document).on('change', '#categoria_enviar_id', function () {
        var cat = $(this).val() || '';
        if (cat === '') {
            poblarSelect($('#servicio_enviar_id'), { '': 'SELECCIONE OPCION' }, '');
            return;
        }
        window.sicAjaxPost(ruta('/ajax-listar-servicio-categoria-modal'), {
            _token:              token(),
            idopcion:            idopcion(),
            categoria_enviar_id: cat
        }, {
            loader: false,
            onSuccess: function (res) {
                if (!res || !res.success) { return; }
                poblarSelect($('#servicio_enviar_id'), res.data, '');
            }
        });
    });

    // Guardado AJAX del modal de configuración (individual y masivo)
    $(document).on('submit', '#formServicioContabilidadOsiris', function (e) {
        e.preventDefault();
        var $form = $(this);
        if (!window.sicValidarForm($form)) { return; }

        var indElemento = String($('input[name="indicadores"]:checked').val() || '4');
        var estadoServ  = String($('input[name="activo"]:checked').val() || '1');
        var arrayProds  = $('#array_productos').val() || '';

        // Validaciones de negocio según indicador
        if (indElemento === '0') {
            var estNeOk = ($('#cuenta_contable_costo_ne_id').val() || '') !== '' || ($('#cuenta_contable_gasto_ne_id').val() || '') !== '';
            if (!estNeOk) {
                alertaWarn('Seleccione alguna cuenta contable de Costo No Emitido o Gasto No Emitido para Estiba.');
                return;
            }
            var estEmitIds = [
                '#cuenta_contable_costo_cascara_id', '#cuenta_contable_gasto_cascara_id',
                '#cuenta_contable_costo_pt_id', '#cuenta_contable_gasto_pt_id',
                '#cuenta_contable_costo_pacas_id', '#cuenta_contable_gasto_pacas_id',
                '#cuenta_contable_costo_envases_id', '#cuenta_contable_gasto_envases_id',
                '#cuenta_contable_costo_fertilizantes_id', '#cuenta_contable_gasto_fertilizantes_id',
                '#cuenta_contable_costo_suministros_id', '#cuenta_contable_gasto_suministros_id'
            ];
            if (!estEmitIds.some(function (sel) { return ($(sel).val() || '') !== ''; })) {
                alertaWarn('Seleccione al menos una cuenta contable de costo o gasto emitida para Estiba.');
                return;
            }
        } else if (indElemento === '1') {
            var trNeOk = ($('#cuenta_contable_costo_transporte_ne_id').val() || '') !== '' || ($('#cuenta_contable_gasto_transporte_ne_id').val() || '') !== '';
            if (!trNeOk) {
                alertaWarn('Seleccione alguna cuenta contable de Costo No Emitido o Gasto No Emitido para Transporte.');
                return;
            }
            var trEmitIds = [
                '#cuenta_contable_costo_transporte_cascara_id', '#cuenta_contable_gasto_transporte_cascara_id',
                '#cuenta_contable_costo_transporte_pt_id', '#cuenta_contable_gasto_transporte_pt_id',
                '#cuenta_contable_costo_transporte_pacas_id', '#cuenta_contable_gasto_transporte_pacas_id',
                '#cuenta_contable_costo_transporte_envases_id', '#cuenta_contable_gasto_transporte_envases_id',
                '#cuenta_contable_costo_transporte_fertilizantes_id', '#cuenta_contable_gasto_transporte_fertilizantes_id',
                '#cuenta_contable_costo_transporte_suministros_id', '#cuenta_contable_gasto_transporte_suministros_id'
            ];
            if (!trEmitIds.some(function (sel) { return ($(sel).val() || '') !== ''; })) {
                alertaWarn('Seleccione al menos una cuenta contable de costo o gasto emitida para Transporte.');
                return;
            }
        } else if (indElemento === '2') {
            var cantCC = [
                '#cuenta_contable_compra_gasto_admin_id',
                '#cuenta_contable_compra_gasto_venta_id',
                '#cuenta_contable_compra_gasto_prod_id'
            ].filter(function (sel) { return ($(sel).val() || '') !== ''; }).length;
            if (cantCC < 2) {
                alertaWarn('Seleccione dos o más cuentas de destino costo / gasto (Centro de Costo).');
                return;
            }
        } else if (indElemento === '3') {
            var pctProd = parseFloat($('#porcentaje_producccion').val() || '0') || 0;
            var pctAdmi = parseFloat($('#porcentaje_administracion').val() || '0') || 0;
            if (Math.abs((pctProd + pctAdmi) - 100) > 0.001) {
                alertaWarn('El porcentaje de energía para Producción y Administración debe sumar exactamente 100%.');
                return;
            }
            if (($('#cuenta_contable_energia_prod_id').val() || '') === '' || ($('#cuenta_contable_energia_admi_id').val() || '') === '') {
                alertaWarn('Seleccione la cuenta de energía tanto para Producción como para Administración.');
                return;
            }
        }

        var payload = {
            _token:                                          token(),
            idopcion:                                        idopcion(),
            data_servicio_contabilidad_osiris_id:            $('#servicio_contabilidad_osiris_id').val() || '',
            indicador:                                       $('#ind_registro').val() || '1',
            anio:                                            $('#modal_anio_sco').val() || $('#anio').val() || '',
            estado_servicio:                                 estadoServ,
            indicador_elemento:                              indElemento,
            array_productos:                                 arrayProds,
            tipo_producto_id:                                $('#tipo_producto_id').val() || '',
            familia_id:                                      $('#familia_id').val() || '',
            subfamilia_id:                                   $('#subfamilia_id').val() || '',
            categoria_enviar_id:                             $('#categoria_enviar_id').val() || '',
            servicio_enviar_id:                              $('#servicio_enviar_id').val() || '',
            // Ventas
            cuenta_contable_rel_id:                          $('#cuenta_contable_rel_id').val() || '',
            cuenta_contable_rel_ne_id:                       $('#cuenta_contable_rel_ne_id').val() || '',
            cuenta_contable_ter_id:                          $('#cuenta_contable_ter_id').val() || '',
            cuenta_contable_ter_ne_id:                       $('#cuenta_contable_ter_ne_id').val() || '',
            cuenta_contable_costo_venta_id:                  $('#cuenta_contable_costo_venta_id').val() || '',
            cuenta_contable_costo_venta_ne_id:               $('#cuenta_contable_costo_venta_ne_id').val() || '',
            // Compras / Costo / Gasto
            cuenta_contable_compra_id:                       $('#cuenta_contable_compra_id').val() || '',
            cuenta_contable_costo_id:                        $('#cuenta_contable_costo_id').val() || '',
            cuenta_contable_costo_no_emitido_id:             $('#cuenta_contable_costo_no_emitida_id').val() || '',
            cuenta_contable_gasto_id:                        $('#cuenta_contable_gasto_id').val() || '',
            cuenta_contable_gasto_no_emitido_id:             $('#cuenta_contable_gasto_no_emitida_id').val() || '',
            // Otras
            cuenta_contable_consumo_id:                      $('#cuenta_contable_consumo_id').val() || '',
            cuenta_contable_existencia_id:                   $('#cuenta_contable_existencia_id').val() || '',
            cuenta_contable_existencia_ne_id:                $('#cuenta_contable_existencia_ne_id').val() || '',
            // Centro de Costo
            cuenta_contable_compra_gasto_admin_id:           $('#cuenta_contable_compra_gasto_admin_id').val() || '',
            cuenta_contable_compra_gasto_venta_id:           $('#cuenta_contable_compra_gasto_venta_id').val() || '',
            cuenta_contable_compra_gasto_prod_id:            $('#cuenta_contable_compra_gasto_prod_id').val() || '',
            // Energía
            cuenta_contable_energia_prod_id:                 $('#cuenta_contable_energia_prod_id').val() || '',
            porcentaje_producccion:                          $('#porcentaje_producccion').val() || '0',
            cuenta_contable_energia_admi_id:                 $('#cuenta_contable_energia_admi_id').val() || '',
            porcentaje_administracion:                       $('#porcentaje_administracion').val() || '0',
            // Transporte
            cuenta_contable_costo_transporte_ne_id:          $('#cuenta_contable_costo_transporte_ne_id').val() || '',
            cuenta_contable_gasto_transporte_ne_id:          $('#cuenta_contable_gasto_transporte_ne_id').val() || '',
            cuenta_contable_costo_transporte_cascara_id:     $('#cuenta_contable_costo_transporte_cascara_id').val() || '',
            cuenta_contable_gasto_transporte_cascara_id:     $('#cuenta_contable_gasto_transporte_cascara_id').val() || '',
            cuenta_contable_costo_transporte_pt_id:          $('#cuenta_contable_costo_transporte_pt_id').val() || '',
            cuenta_contable_gasto_transporte_pt_id:          $('#cuenta_contable_gasto_transporte_pt_id').val() || '',
            cuenta_contable_costo_transporte_pacas_id:       $('#cuenta_contable_costo_transporte_pacas_id').val() || '',
            cuenta_contable_gasto_transporte_pacas_id:       $('#cuenta_contable_gasto_transporte_pacas_id').val() || '',
            cuenta_contable_costo_transporte_envases_id:     $('#cuenta_contable_costo_transporte_envases_id').val() || '',
            cuenta_contable_gasto_transporte_envases_id:     $('#cuenta_contable_gasto_transporte_envases_id').val() || '',
            cuenta_contable_costo_transporte_fertilizantes_id: $('#cuenta_contable_costo_transporte_fertilizantes_id').val() || '',
            cuenta_contable_gasto_transporte_fertilizantes_id: $('#cuenta_contable_gasto_transporte_fertilizantes_id').val() || '',
            cuenta_contable_costo_transporte_suministros_id: $('#cuenta_contable_costo_transporte_suministros_id').val() || '',
            cuenta_contable_gasto_transporte_suministros_id: $('#cuenta_contable_gasto_transporte_suministros_id').val() || '',
            // Estiba
            cuenta_contable_costo_ne_id:                     $('#cuenta_contable_costo_ne_id').val() || '',
            cuenta_contable_gasto_ne_id:                     $('#cuenta_contable_gasto_ne_id').val() || '',
            cuenta_contable_costo_cascara_id:                $('#cuenta_contable_costo_cascara_id').val() || '',
            cuenta_contable_gasto_cascara_id:                $('#cuenta_contable_gasto_cascara_id').val() || '',
            cuenta_contable_costo_pt_id:                     $('#cuenta_contable_costo_pt_id').val() || '',
            cuenta_contable_gasto_pt_id:                     $('#cuenta_contable_gasto_pt_id').val() || '',
            cuenta_contable_costo_pacas_id:                  $('#cuenta_contable_costo_pacas_id').val() || '',
            cuenta_contable_gasto_pacas_id:                  $('#cuenta_contable_gasto_pacas_id').val() || '',
            cuenta_contable_costo_envases_id:                $('#cuenta_contable_costo_envases_id').val() || '',
            cuenta_contable_gasto_envases_id:                $('#cuenta_contable_gasto_envases_id').val() || '',
            cuenta_contable_costo_fertilizantes_id:          $('#cuenta_contable_costo_fertilizantes_id').val() || '',
            cuenta_contable_gasto_fertilizantes_id:          $('#cuenta_contable_gasto_fertilizantes_id').val() || '',
            cuenta_contable_costo_suministros_id:            $('#cuenta_contable_costo_suministros_id').val() || '',
            cuenta_contable_gasto_suministros_id:            $('#cuenta_contable_gasto_suministros_id').val() || ''
        };

        var msgConf = arrayProds !== ''
            ? 'Se aplicará esta configuración contable a todas las filas seleccionadas.'
            : 'Se guardará la configuración de cuentas contables para este registro.';

        window.sicConfirmar({
            title: '¿Guardar configuración contable?',
            text: msgConf,
            icon: 'question',
            confirmText: 'Sí, guardar',
            cancelText: 'Cancelar'
        }, function () {
            window.sicAjaxPost(ruta('/ajax-guardar-servicio-contabilidad-osiris'), payload, {
                mensaje: 'Guardando configuración contable…',
                btn: '.btn-guardar-servicio-contabilidad-osiris',
                onSuccess: function (res) {
                    if (!res || !res.success) {
                        alertaWarn((res && res.message) || 'No se pudo guardar la configuración.', 'Error');
                        return;
                    }
                    var m = getModal(elModalConfig);
                    if (m) { m.hide(); }
                    window.sicToast(res.message || 'Configuración guardada con éxito');
                    cargarListado(ultimaUrlListado, $('#badge_modo_sco').text().replace(/^Vista:\s*/, ''), null);
                }
            });
        });
    });

    // -------------------------------------------------------------------------
    // Modal 2: Documentos Asociados (Tabulator + Exportar Excel)
    // -------------------------------------------------------------------------
    $('#tablaServicioContabilidadOsiris').on('click', '.clickdocasociados', function (e) {
        e.preventDefault();
        e.stopPropagation();

        var id  = $(this).attr('data_servicio_meta_osiris_id') || '';
        var prd = $(this).attr('data_servicio_osiris_id') || '';
        var est = $(this).attr('data_estado_id');

        if (String(est) === '0') {
            alertaWarn('Los registros desactivados no pueden consultarse.', 'Registro inactivo');
            return;
        }

        window.sicAjaxPost(ruta('/ajax-listar-detalle-documentos-asociados'), {
            _token:                       token(),
            idopcion:                     idopcion(),
            id_opcion:                    idopcion(),
            data_servicio_meta_osiris_id: id,
            data_servicio_osiris_id:      prd,
            periodo:                      $('#periodo_id').val() || '',
            ind_compra_venta:             indCompraVentaActual
        }, {
            mensaje: 'Consultando documentos asociados…',
            onSuccess: function (html) {
                if (typeof html !== 'string') {
                    alertaWarn((html && html.message) || 'No se pudieron consultar los documentos asociados.', 'Error');
                    return;
                }
                $('#modal-documentos-asociados-osiris-container').html(html);

                var elDocs = document.getElementById('tablaDocumentosAsociadosOsiris');
                var docsData = [];
                if (elDocs) {
                    try {
                        docsData = JSON.parse(elDocs.getAttribute('data-datos') || '[]') || [];
                    } catch (err) {
                        docsData = [];
                    }
                }

                if (tablaDocumentos) {
                    try { tablaDocumentos.destroy(); } catch (err2) { /* noop */ }
                    tablaDocumentos = null;
                }

                tablaDocumentos = window.sicCrearTabla('#tablaDocumentosAsociadosOsiris', {
                    data: docsData,
                    layout: 'fitColumns',
                    height: '46vh',
                    pagination: 'local',
                    paginationSize: 25,
                    placeholder: 'No se encontraron documentos asociados.',
                    columns: [
                        { title: 'Tipo Asiento',             field: 'TXT_CATEGORIA_TIPO_ASIENTO', width: 170, headerFilter: 'input' },
                        { title: 'Tipo Documento',           field: 'TXT_CATEGORIA_TIPO_DOC',     width: 170, headerFilter: 'input' },
                        { title: 'Serie - Numero Documento', field: 'DOC_NRO',                    width: 190, headerFilter: 'input' },
                        { title: 'Producto / Servicio',      field: 'TXT_NOMBRE_PRODUCTO',        minWidth: 260, widthGrow: 2, headerFilter: 'input' }
                    ]
                });

                var m = getModal(elModalDocs);
                if (m) { m.show(); }
            }
        });
    });

    $(document).on('click', '.btn-exportar-docs-osiris', function (e) {
        e.preventDefault();
        if (tablaDocumentos) {
            window.sicDescargarExcel(tablaDocumentos, 'DOCUMENTOS_ASOCIADOS_OSIRIS', 'Documentos');
        }
    });
});
