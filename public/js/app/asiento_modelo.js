/**
 * Asiento Modelo (gestion-asiento-modelo + configurar-asiento-modelo)
 * Motor de tablas: Tabulator (vía sicCrearTabla en general.js)
 * Respeta el orden y columnas exactas de proyecto/meta + doble clic en fila para editar.
 */
$(function () {
    'use strict';

    var baseUrl = (window.baseUrl || '').replace(/\/$/, '');
    var token   = $('#token').val() || $('meta[name="csrf-token"]').attr('content');

    function escapeHtml(str) {
        return $('<span>').text(str == null ? '' : String(str)).html();
    }

    // ═══════════════════════════════════════════════════════════════════════
    // 1. PANTALLA PRINCIPAL: LISTADO DE ASIENTOS MODELO (#asientomodelo)
    // ═══════════════════════════════════════════════════════════════════════
    var $rootLista = $('#asientomodelo');
    if ($rootLista.length) {
        var idopcion   = $rootLista.data('idopcion') || $('#idopcion').val();
        var modalEl    = document.getElementById('modalAsientoModelo');
        var bsModal    = modalEl ? bootstrap.Modal.getOrCreateInstance(modalEl) : null;
        var tablaLista = null;

        sicInitSelect2($rootLista);

        function inicializarTablaLista() {
            var $el = $('#tablaAsientoModelo');
            if (!$el.length) { return; }

            var datos = [];
            try {
                var raw = $el.attr('data-asientos');
                datos = raw ? JSON.parse(raw) : [];
            } catch (e) { datos = []; }

            // Columnas y orden exactos de meta (alistaasientomodelo.blade.php):
            // 1. ITEM | 2. AÑO | 3. DESCRIPCIÓN | 4. MONEDA | 5. TIPO OPERACIÓN | 6. ESTADO | 7. OPCIONES
            tablaLista = sicCrearTabla('#tablaAsientoModelo', {
                data: datos,
                placeholder: 'No se encontraron asientos modelo para los filtros seleccionados.',
                onDblClick: function (row) {
                    if (row && row.hash_id) {
                        abrirModalCabecera(row.hash_id);
                    }
                },
                rowFormatter: function (row) {
                    var d = row.getData();
                    row.getElement().classList.toggle('sic-row-inactivo', Number(d.activo) !== 1);
                },
                columns: [
                    {
                        title: 'ITEM',
                        field: 'item',
                        width: 78,
                        hozAlign: 'center',
                        headerHozAlign: 'center'
                    },
                    {
                        title: 'AÑO',
                        field: 'anio',
                        width: 90,
                        hozAlign: 'center',
                        headerHozAlign: 'center'
                    },
                    {
                        title: 'DESCRIPCIÓN',
                        field: 'nombre',
                        minWidth: 260,
                        widthGrow: 2,
                        formatter: function (cell) {
                            return '<span class="fw-semibold">' + escapeHtml(cell.getValue()) + '</span>';
                        }
                    },
                    {
                        title: 'MONEDA',
                        field: 'moneda_nombre',
                        minWidth: 140
                    },
                    {
                        title: 'TIPO OPERACIÓN',
                        field: 'tipo_asiento_nombre',
                        minWidth: 185,
                        widthGrow: 1
                    },
                    {
                        title: 'ESTADO',
                        field: 'estado_texto',
                        width: 120,
                        hozAlign: 'center',
                        headerHozAlign: 'center',
                        formatter: function (cell) {
                            var activo = Number(cell.getRow().getData().activo) === 1;
                            var cls    = activo ? 'sic-badge-activo' : 'sic-badge-inactivo';
                            var txt    = activo ? 'Activo' : 'Inactivo';
                            return '<span class="sic-badge-estado ' + cls + '">' + txt + '</span>';
                        }
                    },
                    {
                        title: 'OPCIONES',
                        field: 'hash_id',
                        width: 215,
                        hozAlign: 'center',
                        headerHozAlign: 'center',
                        headerSort: false,
                        download: false,
                        formatter: function (cell) {
                            var hash = escapeHtml(cell.getValue());
                            var urlConfig = baseUrl + '/configurar-asiento-modelo/' + encodeURIComponent(idopcion) + '/' + encodeURIComponent(cell.getValue());
                            return '<div class="sic-cell-actions">' +
                                '<button type="button" class="sic-btn-xs sic-btn-xs-edit js-editar-asiento" data-hash="' + hash + '" title="Modificar Asiento Modelo">' +
                                    '<i class="bi bi-pencil-square"></i> Modificar' +
                                '</button>' +
                                '<a href="' + urlConfig + '" class="sic-btn-xs sic-btn-xs-config js-configurar-asiento" title="Configurar cuentas contables">' +
                                    '<i class="bi bi-sliders"></i> Configurar' +
                                '</a>' +
                            '</div>';
                        }
                    }
                ]
            });
        }

        function aplicarFiltroLista() {
            if (!tablaLista) { return; }
            var q = ($('input[name="filtroAsientoModelo"]').val() || '').toLowerCase().trim();
            if (!q) { tablaLista.clearFilter(); return; }
            tablaLista.setFilter(function (d) {
                return ['nombre', 'moneda_nombre', 'tipo_asiento_nombre', 'estado_texto', 'anio']
                    .some(function (k) { return String(d[k] || '').toLowerCase().indexOf(q) !== -1; });
            });
        }

        function recargarListado(silencioso) {
            var anio          = $('#anio').val() || '';
            var tipoAsientoId = $('#tipo_asiento_id').val() || 'TODO';

            if (anio === '') {
                sicToast('Seleccione un año para consultar', 'warning');
                return;
            }

            sicAjaxPost('/ajax-asiento-modelo', {
                _token: token,
                idopcion: idopcion,
                anio: anio,
                tipo_asiento_id: tipoAsientoId
            }, {
                mensaje: 'Consultando asientos modelo…',
                onSuccess: function (res) {
                    if (res && res.success && tablaLista) {
                        tablaLista.replaceData(res.data || []).then(function () {
                            aplicarFiltroLista();
                        });
                        if (!silencioso) {
                            sicToast('Listado actualizado (' + (res.data ? res.data.length : 0) + ' asientos)');
                        }
                    }
                }
            });
        }

        function abrirModalCabecera(hashId) {
            var anio = $('#anio').val() || '';

            sicAjaxPost('/ajax-modal-asiento-modelo', {
                _token: token,
                idopcion: idopcion,
                hash_id: hashId || '',
                anio: anio
            }, {
                mensaje: hashId ? 'Cargando datos del asiento modelo…' : 'Preparando formulario…',
                onSuccess: function (html) {
                    $('#modalAsientoModeloContent').html(html);
                    if (bsModal) { bsModal.show(); }
                    sicInitSelect2('#modalAsientoModeloContent', '#modalAsientoModelo');
                }
            });
        }

        inicializarTablaLista();
        $rootLista.on('input', 'input[name="filtroAsientoModelo"]', aplicarFiltroLista);

        // Buscar al hacer clic o cambiar filtros
        $rootLista.on('click', '.buscarasientomodelo', function (e) {
            e.preventDefault();
            recargarListado(false);
        });

        $rootLista.on('change', '#anio, #tipo_asiento_id', function () {
            if ($('#anio').val()) {
                recargarListado(true);
            }
        });

        // Crear nuevo asiento modelo
        $rootLista.on('click', '.agregarasientomodelo', function (e) {
            e.preventDefault();
            abrirModalCabecera('');
        });

        // Botones dentro de la columna OPCIONES (evitando propagar al clic de fila)
        $rootLista.on('click', '.js-editar-asiento', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var hash = $(this).attr('data-hash') || '';
            if (hash) { abrirModalCabecera(hash); }
        });

        $rootLista.on('click', '.js-configurar-asiento', function (e) {
            e.stopPropagation();
            abrircargando('Abriendo configuración del asiento modelo…');
        });

        // Descargar Excel con estilos corporativos SIC
        $rootLista.on('click', '.descargarasientomodelo', function (e) {
            e.preventDefault();
            var anio = $('#anio').val() || 'actual';
            sicDescargarExcel(tablaLista, 'asientos_modelo_' + anio, 'Asientos Modelo');
        });

        // Guardar alta / modificación de cabecera con validación jQuery + confirmación
        $(document).on('submit', '#formAsientoModelo', function (e) {
            e.preventDefault();
            var $form    = $(this);
            var esEditar = $form.attr('data-modo') === 'editar';
            var nombre   = $.trim($form.find('input[name="nombre"]').val());

            if (!sicValidarForm($form)) { return; }

            sicConfirmar({
                title: esEditar ? '¿Actualizar asiento modelo?' : '¿Registrar nuevo asiento modelo?',
                text: esEditar
                    ? 'Se guardarán los cambios en "' + nombre + '".'
                    : 'Se registrará el asiento modelo "' + nombre + '".',
                confirmText: esEditar ? 'Sí, actualizar' : 'Sí, registrar'
            }, function () {
                sicAjaxPost($form.attr('action'), $form.serialize(), {
                    btn: $form.find('button[type="submit"]'),
                    mensaje: esEditar ? 'Actualizando asiento modelo…' : 'Registrando asiento modelo…',
                    onSuccess: function (res) {
                        if (res && res.success === false) {
                            sicToast(res.message || 'No se pudo guardar el asiento modelo.', 'error');
                            return;
                        }
                        if (bsModal) { bsModal.hide(); }
                        sicToast((res && res.message) ? res.message : 'Asiento modelo guardado con éxito.');

                        if (res && res.redirect) {
                            window.location.href = res.redirect;
                            return;
                        }
                        recargarListado(true);
                    }
                });
            });
        });

        // Soporte si se llegó por URL directa (/agregar-asiento-modelo o /modificar-asiento-modelo)
        var abrirNuevo = String($rootLista.attr('data-abrir-nuevo') || '');
        var editarHash = String($rootLista.attr('data-editar-hash') || '');
        if (abrirNuevo === '1') {
            abrirModalCabecera('');
        } else if (editarHash !== '') {
            abrirModalCabecera(editarHash);
        }
    }

    // ═══════════════════════════════════════════════════════════════════════
    // 2. PANTALLA DETALLE: CONFIGURAR ASIENTO MODELO (#configurarasientomodelo)
    // ═══════════════════════════════════════════════════════════════════════
    var $rootDetalle = $('#configurarasientomodelo');
    if ($rootDetalle.length) {
        var idopcionDet   = $rootDetalle.data('idopcion') || $('#idopcion').val();
        var asientoId     = $rootDetalle.attr('data-asiento-id') || '';
        var asientoNombre = $rootDetalle.attr('data-asiento-nombre') || 'detalle';
        var modalDetEl    = document.getElementById('modalAsientoModeloDetalle');
        var bsModalDet    = modalDetEl ? bootstrap.Modal.getOrCreateInstance(modalDetEl) : null;
        var tablaDetalle  = null;

        function inicializarTablaDetalle() {
            var $el = $('#tablaAsientoModeloDetalle');
            if (!$el.length) { return; }

            var datos = [];
            try {
                var raw = $el.attr('data-detalles');
                datos = raw ? JSON.parse(raw) : [];
            } catch (e) { datos = []; }

            // Columnas y orden exactos de meta (alistaasientomodelodetalle.blade.php):
            // 1. Orden | 2. Cuenta contable | 3. Nombre | 4. Debe | 5. Haber | 6. Opciones
            tablaDetalle = sicCrearTabla('#tablaAsientoModeloDetalle', {
                data: datos,
                placeholder: 'No hay cuentas contables configuradas en este asiento modelo.',
                onDblClick: function (row) {
                    if (row && row.id) {
                        abrirModalModificarDetalle(row.asiento_modelo_id || asientoId, row.id);
                    }
                },
                columns: [
                    {
                        title: 'Orden',
                        field: 'orden',
                        width: 95,
                        hozAlign: 'center',
                        headerHozAlign: 'center'
                    },
                    {
                        title: 'Cuenta contable',
                        field: 'nro_cuenta',
                        width: 165,
                        formatter: function (cell) {
                            return '<span class="sic-code-pill">' + escapeHtml(cell.getValue()) + '</span>';
                        }
                    },
                    {
                        title: 'Nombre',
                        field: 'cuenta_nombre',
                        minWidth: 260,
                        widthGrow: 2
                    },
                    {
                        title: 'Debe',
                        field: 'debe',
                        width: 140,
                        hozAlign: 'center',
                        headerHozAlign: 'center',
                        formatter: function (cell) {
                            var v = cell.getValue();
                            return v ? '<strong class="text-primary">' + escapeHtml(v) + '</strong>' : '';
                        }
                    },
                    {
                        title: 'Haber',
                        field: 'haber',
                        width: 140,
                        hozAlign: 'center',
                        headerHozAlign: 'center',
                        formatter: function (cell) {
                            var v = cell.getValue();
                            return v ? '<strong class="text-success">' + escapeHtml(v) + '</strong>' : '';
                        }
                    },
                    {
                        title: 'Opciones',
                        field: 'id',
                        width: 135,
                        hozAlign: 'center',
                        headerHozAlign: 'center',
                        headerSort: false,
                        download: false,
                        formatter: function (cell) {
                            var d = cell.getRow().getData();
                            return '<button type="button" class="sic-btn-xs sic-btn-xs-edit js-modificar-cuenta-detalle" ' +
                                'data-asiento-id="' + escapeHtml(d.asiento_modelo_id) + '" ' +
                                'data-detalle-id="' + escapeHtml(d.id) + '">' +
                                    '<i class="bi bi-pencil-square"></i> Modificar' +
                                '</button>';
                        }
                    }
                ]
            });
        }

        function aplicarFiltroDetalle() {
            if (!tablaDetalle) { return; }
            var q = ($('input[name="filtroAsientoDetalle"]').val() || '').toLowerCase().trim();
            if (!q) { tablaDetalle.clearFilter(); return; }
            tablaDetalle.setFilter(function (d) {
                return ['orden', 'nro_cuenta', 'cuenta_nombre', 'debe', 'haber']
                    .some(function (k) { return String(d[k] || '').toLowerCase().indexOf(q) !== -1; });
            });
        }

        function abrirModalAgregarDetalle() {
            sicAjaxPost('/ajax-modal-configuracion-asiento-modelo-detalle', {
                _token: token,
                idopcion: idopcionDet,
                asiento_contable_id: asientoId
            }, {
                mensaje: 'Preparando formulario de cuenta contable…',
                onSuccess: function (html) {
                    $('#modalAsientoModeloDetalleContent').html(html);
                    if (bsModalDet) { bsModalDet.show(); }
                    sicInitSelect2('#modalAsientoModeloDetalleContent', '#modalAsientoModeloDetalle');
                }
            });
        }

        function abrirModalModificarDetalle(idAsiento, idDetalle) {
            sicAjaxPost('/ajax-modal-modificar-configuracion-asiento-modelo-detalle', {
                _token: token,
                idopcion: idopcionDet,
                asiento_modelo_id: idAsiento,
                asiento_modelo_detalle_id: idDetalle
            }, {
                mensaje: 'Cargando línea del asiento modelo…',
                onSuccess: function (html) {
                    $('#modalAsientoModeloDetalleContent').html(html);
                    if (bsModalDet) { bsModalDet.show(); }
                    sicInitSelect2('#modalAsientoModeloDetalleContent', '#modalAsientoModeloDetalle');
                }
            });
        }

        inicializarTablaDetalle();
        $rootDetalle.on('input', 'input[name="filtroAsientoDetalle"]', aplicarFiltroDetalle);

        // Abrir modal para agregar cuenta contable
        $rootDetalle.on('click', '.agregacuentacontable', function (e) {
            e.preventDefault();
            abrirModalAgregarDetalle();
        });

        // Botón Modificar dentro de Opciones
        $rootDetalle.on('click', '.js-modificar-cuenta-detalle', function (e) {
            e.preventDefault();
            e.stopPropagation();
            abrirModalModificarDetalle(
                $(this).attr('data-asiento-id') || asientoId,
                $(this).attr('data-detalle-id') || ''
            );
        });

        // Descargar Excel del detalle
        $rootDetalle.on('click', '.descargardetalleasiento', function (e) {
            e.preventDefault();
            var slug = String(asientoNombre).replace(/[^a-zA-Z0-9_\-]/g, '_').toLowerCase();
            sicDescargarExcel(tablaDetalle, 'configuracion_' + slug, 'Detalle Asiento');
        });

        // Cambio de Nivel dentro del modal -> recarga dinámica del combo Cuenta Contable
        $(document).on('change', '#formAsientoModeloDetalle #nivel', function () {
            var $form   = $('#formAsientoModeloDetalle');
            var nivel   = $(this).val() || '';
            var anio    = $form.attr('data-anio') || '';
            var $cuenta = $form.find('#cuenta_contable_id');

            $cuenta.empty().append($('<option>', { value: '', text: 'Seleccione cuenta contable' }));

            if (nivel === '') {
                $cuenta.trigger('change');
                return;
            }

            sicAjaxPost('/ajax-combo-cuenta-asiento-modelo', {
                _token: token,
                nivel: nivel,
                anio: anio
            }, {
                mensaje: 'Cargando cuentas del nivel ' + nivel + '…',
                onSuccess: function (res) {
                    var items = (res && res.items) ? res.items : [];
                    items.forEach(function (it) {
                        $cuenta.append($('<option>', { value: it.id, text: it.text }));
                    });
                    sicInitSelect2($cuenta.closest('.form-group'), '#modalAsientoModeloDetalle');
                }
            });
        });

        // Guardar alta / edición de línea de cuenta contable
        $(document).on('submit', '#formAsientoModeloDetalle', function (e) {
            e.preventDefault();
            var $form    = $(this);
            var esEditar = $form.attr('data-modo') === 'editar';

            if (!sicValidarForm($form)) { return; }

            var cuentaTxt = $.trim($form.find('#cuenta_contable_id option:selected').text());

            sicConfirmar({
                title: esEditar ? '¿Actualizar cuenta contable?' : '¿Agregar cuenta contable?',
                text: esEditar
                    ? 'Se guardarán los cambios en la línea "' + cuentaTxt + '".'
                    : 'Se agregará la cuenta "' + cuentaTxt + '" al asiento modelo.',
                confirmText: esEditar ? 'Sí, actualizar' : 'Sí, agregar'
            }, function () {
                sicAjaxPost($form.attr('action'), $form.serialize(), {
                    btn: $form.find('button[type="submit"]'),
                    mensaje: 'Guardando configuración de cuenta…',
                    onSuccess: function (res) {
                        if (res && res.success === false) {
                            sicToast(res.message || 'No se pudo guardar la cuenta contable.', 'error');
                            return;
                        }
                        if (bsModalDet) { bsModalDet.hide(); }
                        if (tablaDetalle && res && Array.isArray(res.data)) {
                            tablaDetalle.replaceData(res.data).then(function () {
                                aplicarFiltroDetalle();
                            });
                        }
                        sicToast((res && res.message) ? res.message : 'Cuenta contable procesada con éxito.');
                    }
                });
            });
        });
    }
});
