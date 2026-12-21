/**
 * Almacén de Activos Fijos, Transferidos, Mis Transferencias y Activos Asignados
 * Motor de tablas: Tabulator (vía sicCrearTabla en general.js)
 */
$(function () {
    'use strict';

    var $root = $('#almacenActivosFijos');
    if (!$root.length) { return; }

    var baseUrl  = (window.baseUrl || '').replace(/\/$/, '');
    var idopcion = $root.data('idopcion') || $('#idopcion').val();
    var modo     = $root.data('modo') || 'almacen';
    var tablas   = {};

    function escapeHtml(str) {
        return $('<span>').text(str == null ? '' : String(str)).html();
    }

    function parseDatos(selector) {
        var raw = $(selector).attr('data-datos');
        try { return raw ? JSON.parse(raw) : []; } catch (e) { return []; }
    }

    function fmtCosto(cell) {
        var v = parseFloat(cell.getValue() || 0);
        return '<span class="fw-bold text-success">S/ ' + v.toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</span>';
    }

    function fmtUit(cell, fieldFlag) {
        var d = cell.getRow().getData();
        var supera = fieldFlag === 'supera_uit' ? Number(d.supera_uit) === 1 : Number(d.es_menor_uit) !== 1;
        var cls    = supera ? 'sic-badge-activo' : 'sic-badge-inactivo';
        var txt    = supera ? 'Supera 1/4 UIT' : 'Menor 1/4 UIT';
        return '<span class="sic-badge-estado ' + cls + '" title="1/4 UIT: S/ ' + escapeHtml(d.cuarto_uit) + '">' + txt + '</span>';
    }

    function aplicarFiltrosTodas() {
        var q     = ($('#af_buscar').val() || '').toLowerCase().trim();
        var desde = ($('#af_fecha_inicio').val() || '').trim();
        var hasta = ($('#af_fecha_fin').val() || '').trim();

        Object.keys(tablas).forEach(function (key) {
            var info = tablas[key];
            if (!info || !info.inst) { return; }
            if (!q && !desde && !hasta) {
                info.inst.clearFilter();
                return;
            }
            info.inst.setFilter(function (d) {
                var okFecha = true;
                var fVal = String(d[info.dateField] || '').substring(0, 10);
                if (desde && fVal && fVal < desde) { okFecha = false; }
                if (hasta && fVal && fVal > hasta) { okFecha = false; }
                if (!okFecha) { return false; }
                if (!q) { return true; }
                return info.searchFields.some(function (k) {
                    return String(d[k] || '').toLowerCase().indexOf(q) !== -1;
                });
            });
        });
    }

    // ═══════════════════════════════════════════════════════════════════════
    // MODO 1: ALMACÉN DE ACTIVOS FIJOS (3 PESTAÑAS)
    // ═══════════════════════════════════════════════════════════════════════
    if (modo === 'almacen') {
        var modalDeprecEl = document.getElementById('modalIniciarDeprecObra');
        var bsModalDeprec = modalDeprecEl ? bootstrap.Modal.getOrCreateInstance(modalDeprecEl) : null;
        if (modalDeprecEl) { sicInitSelect2($(modalDeprecEl), modalDeprecEl); }

        tablas.ind = {
            dateField: 'fec_emision_ymd',
            searchFields: ['nom_producto', 'documento', 'proveedor', 'fec_documento', 'estado_uit'],
            inst: sicCrearTabla('#tablaAlmacenIndividuales', {
                data: parseDatos('#tablaAlmacenIndividuales'),
                layout: 'fitColumns',
                placeholder: 'No hay productos pendientes en el almacén de activos fijos.',
                columns: [
                    {
                        title: 'PRODUCTO',
                        field: 'nom_producto',
                        minWidth: 240,
                        widthGrow: 2,
                        formatter: function (cell) {
                            var d = cell.getRow().getData();
                            return '<div class="fw-semibold">' + escapeHtml(d.nom_producto) + '</div>' +
                                '<small class="text-muted">Stock: ' + d.stock + ' · Disponible: ' + d.can_producto + '</small>';
                        }
                    },
                    {
                        title: 'CANT. A TRANSFERIR',
                        field: 'cant_transferir',
                        width: 145,
                        hozAlign: 'center',
                        headerHozAlign: 'center',
                        headerSort: false,
                        formatter: function (cell) {
                            var d = cell.getRow().getData();
                            return '<input type="number" class="form-control form-control-sm text-center fw-bold js-cant-transferir" ' +
                                'min="1" max="' + d.can_producto + '" value="' + d.cant_transferir + '" step="1">';
                        },
                        cellClick: function (e) { e.stopPropagation(); }
                    },
                    { title: 'FEC. DOCUMENTO', field: 'fec_documento', width: 125, hozAlign: 'center', headerHozAlign: 'center' },
                    { title: 'DOCUMENTO', field: 'documento', width: 150 },
                    { title: 'PROVEEDOR', field: 'proveedor', minWidth: 180, widthGrow: 2 },
                    { title: 'COSTO UNIT.', field: 'costo_unit', width: 125, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtCosto },
                    {
                        title: 'ESTADO 1/4 UIT',
                        field: 'estado_uit',
                        width: 140,
                        hozAlign: 'center',
                        headerHozAlign: 'center',
                        formatter: function (cell) { return fmtUit(cell, 'es_menor_uit'); }
                    },
                    {
                        title: 'ACCIÓN',
                        field: 'cod_producto',
                        width: 130,
                        hozAlign: 'center',
                        headerHozAlign: 'center',
                        headerSort: false,
                        download: false,
                        formatter: function () {
                            return '<button type="button" class="sic-btn-xs sic-btn-xs-edit js-transferir-ind">' +
                                '<i class="bi bi-arrow-right-circle"></i> Transferir' +
                            '</button>';
                        }
                    }
                ]
            })
        };

        $('#tablaAlmacenIndividuales').on('change input', '.js-cant-transferir', function () {
            var val = parseInt($(this).val(), 10) || 1;
            var max = parseInt($(this).attr('max'), 10) || 1;
            if (val < 1) { val = 1; $(this).val(1); }
            if (val > max) { val = max; $(this).val(max); }
        });

        $('#tablaAlmacenIndividuales').on('click', '.js-transferir-ind', function (e) {
            e.stopPropagation();
            var $rowEl = $(this).closest('.tabulator-row');
            var cant   = parseInt($rowEl.find('.js-cant-transferir').val(), 10) || 1;
            var rowObj = tablas.ind.inst.getRow($rowEl[0]);
            if (!rowObj) { return; }
            var d = rowObj.getData();
            if (cant < 1 || cant > Number(d.can_producto)) {
                sicToast('La cantidad debe estar entre 1 y ' + d.can_producto, 'warning');
                return;
            }
            window.location.href = baseUrl + '/registrar-activo-fijo/' + encodeURIComponent(idopcion) + '/' +
                encodeURIComponent(d.cod_producto) + '/' + encodeURIComponent(d.cod_documento_ctble) + '/' + cant;
        });

        tablas.comp = {
            dateField: 'fec_emision_ymd',
            searchFields: ['documento', 'cod_documento_ctble', 'proveedor', 'ruc', 'fec_emision', 'estado_uit'],
            inst: sicCrearTabla('#tablaAlmacenCompuestos', {
                data: parseDatos('#tablaAlmacenCompuestos'),
                placeholder: 'No hay documentos para activos compuestos.',
                columns: [
                    {
                        title: 'DOCUMENTO',
                        field: 'documento',
                        minWidth: 170,
                        formatter: function (cell) {
                            var d = cell.getRow().getData();
                            return '<div class="fw-bold">' + escapeHtml(d.documento) + '</div>' +
                                '<small class="text-muted">Ref: ' + escapeHtml(d.cod_documento_ctble) + '</small>';
                        }
                    },
                    {
                        title: 'PROVEEDOR',
                        field: 'proveedor',
                        minWidth: 220,
                        widthGrow: 2,
                        formatter: function (cell) {
                            var d = cell.getRow().getData();
                            return '<div class="fw-semibold">' + escapeHtml(d.proveedor) + '</div>' +
                                (d.ruc ? '<small class="text-muted">RUC: ' + escapeHtml(d.ruc) + '</small>' : '');
                        }
                    },
                    { title: 'FEC. EMISIÓN', field: 'fec_emision', width: 120, hozAlign: 'center', headerHozAlign: 'center' },
                    {
                        title: 'TOTAL ÍTEMS',
                        field: 'total_items',
                        width: 115,
                        hozAlign: 'center',
                        headerHozAlign: 'center',
                        formatter: function (cell) {
                            var n = Number(cell.getValue() || 0);
                            return '<span class="sic-badge-estado sic-badge-info">' + n + (n === 1 ? ' ítem' : ' ítems') + '</span>';
                        }
                    },
                    { title: 'TOTAL FACTURA', field: 'total_monto', width: 140, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtCosto },
                    {
                        title: 'ESTADO 1/4 UIT',
                        field: 'estado_uit',
                        width: 140,
                        hozAlign: 'center',
                        headerHozAlign: 'center',
                        formatter: function (cell) { return fmtUit(cell, 'supera_uit'); }
                    },
                    {
                        title: 'ACCIÓN',
                        field: 'cod_documento_ctble',
                        width: 175,
                        hozAlign: 'center',
                        headerHozAlign: 'center',
                        headerSort: false,
                        download: false,
                        formatter: function (cell) {
                            var url = baseUrl + '/registrar-activo-compuesto/' + encodeURIComponent(idopcion) + '/' + encodeURIComponent(cell.getValue());
                            return '<a href="' + url + '" class="sic-btn-xs sic-btn-xs-edit"><i class="bi bi-layers"></i> Transferir Compuesto</a>';
                        }
                    }
                ]
            })
        };

        tablas.obras = {
            dateField: 'fec_registro_ymd',
            searchFields: ['item_ple', 'nombre', 'responsable', 'fecha_registro', 'estado'],
            inst: sicCrearTabla('#tablaAlmacenObras', {
                data: parseDatos('#tablaAlmacenObras'),
                placeholder: 'No se encontraron obras o proyectos registrados.',
                columns: [
                    { title: 'ITEM PLE', field: 'item_ple', width: 120, formatter: function (c) { return '<span class="fw-bold">' + escapeHtml(c.getValue()) + '</span>'; } },
                    { title: 'NOMBRE DE LA OBRA / PROYECTO', field: 'nombre', minWidth: 250, widthGrow: 2 },
                    { title: 'RESPONSABLE', field: 'responsable', minWidth: 180, widthGrow: 1 },
                    { title: 'FECHA REGISTRO', field: 'fecha_registro', width: 125, hozAlign: 'center', headerHozAlign: 'center' },
                    {
                        title: 'ESTADO',
                        field: 'estado',
                        width: 115,
                        hozAlign: 'center',
                        headerHozAlign: 'center',
                        formatter: function (cell) {
                            var op = String(cell.getValue() || '') === 'OPERATIVO';
                            return '<span class="sic-badge-estado ' + (op ? 'sic-badge-activo' : 'sic-badge-neutro') + '">' + escapeHtml(cell.getValue()) + '</span>';
                        }
                    },
                    { title: 'COSTO ACUMULADO', field: 'costo_acumulado', width: 145, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtCosto },
                    {
                        title: 'ACCIÓN',
                        field: 'id',
                        width: 225,
                        hozAlign: 'center',
                        headerHozAlign: 'center',
                        headerSort: false,
                        download: false,
                        formatter: function (cell) {
                            var d   = cell.getRow().getData();
                            var url = baseUrl + '/modificar-obra/' + encodeURIComponent(idopcion) + '/' + encodeURIComponent(d.id);
                            if (String(d.estado_depreciacion || '').trim() === 'SIN DEPRECIAR') {
                                return '<div class="sic-cell-actions">' +
                                    '<button type="button" class="sic-btn-xs sic-btn-xs-config js-iniciar-deprec-obra" data-id="' + escapeHtml(d.id) + '">' +
                                        '<i class="bi bi-play-circle"></i> Iniciar Deprec.' +
                                    '</button>' +
                                    '<a href="' + url + '" class="sic-btn-xs sic-btn-xs-edit"><i class="bi bi-pencil-square"></i> Editar</a>' +
                                '</div>';
                            }
                            return '<div class="sic-cell-actions">' +
                                '<span class="sic-badge-estado sic-badge-activo">DEPRECIANDO</span>' +
                                '<a href="' + url + '" class="sic-btn-xs sic-btn-xs-edit"><i class="bi bi-eye"></i> Ver</a>' +
                            '</div>';
                        }
                    }
                ]
            })
        };

        $('#tablaAlmacenObras').on('click', '.js-iniciar-deprec-obra', function (e) {
            e.stopPropagation();
            var id  = String($(this).data('id') || '');
            var row = tablas.obras.inst.getData().find(function (r) { return String(r.id) === id; });
            if (!row || !bsModalDeprec) { return; }

            $('#modal_obra_id').val(row.id);
            $('#modal_obra_ple').val(row.item_ple);
            $('#pillObraPle').text(row.item_ple || 'OBRA');
            $('#modal_obra_nombre').val(row.nombre);
            $('#modal_obra_costo').val('S/ ' + parseFloat(row.costo_acumulado || 0).toFixed(2));
            $('#modal_categoria_id').val(row.categoria_activo_fijo_id || '').trigger('change.select2');
            bsModalDeprec.show();
        });

        $('#formIniciarDeprecObra').on('submit', function (e) {
            e.preventDefault();
            var form = this;
            if (!sicValidarForm($(form))) { return; }
            sicConfirmar({
                title: '¿Iniciar depreciación de la obra?',
                text: 'La obra se dará por culminada y comenzará a depreciarse desde la fecha indicada.',
                confirmText: 'Sí, iniciar'
            }, function () {
                abrircargando('Procesando inicio de depreciación…');
                form.submit();
            });
        });
    }

    // ═══════════════════════════════════════════════════════════════════════
    // MODO 2: TRANSFERIDOS / MIS TRANSFERENCIAS / ACTIVOS ASIGNADOS
    // ═══════════════════════════════════════════════════════════════════════
    if (modo === 'transferidos') {
        tablas.activos = {
            dateField: 'fec_emision_ymd',
            searchFields: ['item_ple', 'nombre', 'cad_recibe', 'factura', 'proveedor', 'estado_depreciacion', 'estado'],
            inst: sicCrearTabla('#tablaTransferidosActivos', {
                data: parseDatos('#tablaTransferidosActivos'),
                columns: [
                    { title: 'ITEM PLE', field: 'item_ple', width: 115 },
                    { title: 'PRODUCTO', field: 'nombre', minWidth: 230, widthGrow: 2 },
                    { title: 'RECIBE', field: 'cad_recibe', minWidth: 170, widthGrow: 1 },
                    { title: 'CANTIDAD', field: 'cantidad', width: 95, hozAlign: 'center', headerHozAlign: 'center' },
                    { title: 'FEC. DOCUMENTO', field: 'fecha_emision', width: 125, hozAlign: 'center', headerHozAlign: 'center' },
                    { title: 'DOCUMENTO', field: 'factura', width: 135 },
                    { title: 'PROVEEDOR', field: 'proveedor', minWidth: 180, widthGrow: 1 },
                    { title: 'DEPRECIACIÓN', field: 'estado_depreciacion', width: 135, hozAlign: 'center', headerHozAlign: 'center' },
                    { title: 'ESTADO', field: 'estado', width: 105, hozAlign: 'center', headerHozAlign: 'center' },
                    { title: 'COSTO', field: 'costo', width: 125, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtCosto },
                    {
                        title: 'ACCIÓN',
                        field: 'id',
                        width: 100,
                        hozAlign: 'center',
                        headerHozAlign: 'center',
                        headerSort: false,
                        download: false,
                        formatter: function (cell) {
                            var d = cell.getRow().getData();
                            var url = baseUrl + '/modificar-activo-fijo/' + encodeURIComponent(idopcion) + '/' + encodeURIComponent(d.id);
                            var esSin = String(d.estado_depreciacion || '').trim() === 'SIN DEPRECIAR';
                            return '<a href="' + url + '" class="sic-btn-xs sic-btn-xs-edit">' +
                                '<i class="bi ' + (esSin ? 'bi-pencil-square' : 'bi-eye') + '"></i> ' + (esSin ? 'Editar' : 'Ver') +
                            '</a>';
                        }
                    }
                ]
            })
        };

        tablas.obras = {
            dateField: 'fec_inicio_ymd',
            searchFields: ['item_ple', 'nombre', 'cad_recibe', 'estado_depreciacion'],
            inst: sicCrearTabla('#tablaTransferidosObras', {
                data: parseDatos('#tablaTransferidosObras'),
                columns: [
                    { title: 'ITEM PLE', field: 'item_ple', width: 115 },
                    { title: 'PRODUCTO', field: 'nombre', minWidth: 250, widthGrow: 2 },
                    { title: 'TRAB RECIBIO', field: 'cad_recibe', minWidth: 190, widthGrow: 1 },
                    { title: 'FEC. INICIO DEPRECIACIÓN', field: 'fecha_inicio_depreciacion', width: 165, hozAlign: 'center', headerHozAlign: 'center' },
                    { title: 'DEPRECIACIÓN', field: 'estado_depreciacion', width: 140, hozAlign: 'center', headerHozAlign: 'center' },
                    { title: 'COSTO', field: 'costo', width: 130, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtCosto },
                    {
                        title: 'ACCIÓN',
                        field: 'id',
                        width: 100,
                        hozAlign: 'center',
                        headerHozAlign: 'center',
                        headerSort: false,
                        download: false,
                        formatter: function (cell) {
                            var d = cell.getRow().getData();
                            var url = baseUrl + '/modificar-obra/' + encodeURIComponent(idopcion) + '/' + encodeURIComponent(d.id);
                            var esSin = String(d.estado_depreciacion || '').trim() === 'SIN DEPRECIAR';
                            return '<a href="' + url + '" class="sic-btn-xs sic-btn-xs-edit">' +
                                '<i class="bi ' + (esSin ? 'bi-pencil-square' : 'bi-eye') + '"></i> ' + (esSin ? 'Editar' : 'Ver') +
                            '</a>';
                        }
                    }
                ]
            })
        };
    }

    if (modo === 'mis_transferencias') {
        tablas.activos = {
            dateField: 'fec_emision_ymd',
            searchFields: ['item_ple', 'nombre', 'cad_recibe', 'factura', 'proveedor'],
            inst: sicCrearTabla('#tablaMisTransActivos', {
                data: parseDatos('#tablaMisTransActivos'),
                columns: [
                    { title: 'ITEM PLE', field: 'item_ple', width: 115 },
                    { title: 'PRODUCTO', field: 'nombre', minWidth: 230, widthGrow: 2 },
                    { title: 'RECIBE', field: 'cad_recibe', minWidth: 180, widthGrow: 1 },
                    { title: 'CANTIDAD', field: 'cantidad', width: 95, hozAlign: 'center', headerHozAlign: 'center' },
                    { title: 'FEC. DOCUMENTO', field: 'fecha_emision', width: 125, hozAlign: 'center', headerHozAlign: 'center' },
                    { title: 'DOCUMENTO', field: 'factura', width: 135 },
                    { title: 'PROVEEDOR', field: 'proveedor', minWidth: 180, widthGrow: 1 },
                    { title: 'COSTO', field: 'costo', width: 125, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtCosto },
                    {
                        title: 'ACCIÓN',
                        field: 'id',
                        width: 100,
                        hozAlign: 'center',
                        headerHozAlign: 'center',
                        headerSort: false,
                        download: false,
                        formatter: function (cell) {
                            var d = cell.getRow().getData();
                            var url = baseUrl + '/modificar-activo-fijo/' + encodeURIComponent(idopcion) + '/' + encodeURIComponent(d.id);
                            var esSin = String(d.estado_depreciacion || '').trim() === 'SIN DEPRECIAR';
                            return '<a href="' + url + '" class="sic-btn-xs sic-btn-xs-edit">' +
                                '<i class="bi ' + (esSin ? 'bi-pencil-square' : 'bi-eye') + '"></i> ' + (esSin ? 'Editar' : 'Ver') +
                            '</a>';
                        }
                    }
                ]
            })
        };

        tablas.obras = {
            dateField: 'fec_inicio_ymd',
            searchFields: ['item_ple', 'nombre', 'cad_recibe', 'estado_depreciacion'],
            inst: sicCrearTabla('#tablaMisTransObras', {
                data: parseDatos('#tablaMisTransObras'),
                columns: [
                    { title: 'ITEM PLE', field: 'item_ple', width: 115 },
                    { title: 'PRODUCTO', field: 'nombre', minWidth: 250, widthGrow: 2 },
                    { title: 'RECIBE', field: 'cad_recibe', minWidth: 190, widthGrow: 1 },
                    { title: 'FEC. INICIO DEPRECIACIÓN', field: 'fecha_inicio_depreciacion', width: 165, hozAlign: 'center', headerHozAlign: 'center' },
                    { title: 'DEPRECIACIÓN', field: 'estado_depreciacion', width: 140, hozAlign: 'center', headerHozAlign: 'center' },
                    { title: 'COSTO', field: 'costo', width: 130, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtCosto },
                    {
                        title: 'ACCIÓN',
                        field: 'id',
                        width: 100,
                        hozAlign: 'center',
                        headerHozAlign: 'center',
                        headerSort: false,
                        download: false,
                        formatter: function (cell) {
                            var url = baseUrl + '/modificar-obra/' + encodeURIComponent(idopcion) + '/' + encodeURIComponent(cell.getValue());
                            return '<a href="' + url + '" class="sic-btn-xs sic-btn-xs-edit"><i class="bi bi-pencil-square"></i> Editar</a>';
                        }
                    }
                ]
            })
        };
    }

    if (modo === 'asignados') {
        tablas.activos = {
            dateField: 'fec_registro_ymd',
            searchFields: ['item_ple', 'nombre', 'factura', 'proveedor', 'fecha_registro'],
            inst: sicCrearTabla('#tablaAsignadosActivos', {
                data: parseDatos('#tablaAsignadosActivos'),
                columns: [
                    { title: 'ITEM PLE', field: 'item_ple', width: 120 },
                    { title: 'PRODUCTO', field: 'nombre', minWidth: 260, widthGrow: 2 },
                    { title: 'CANTIDAD', field: 'cantidad', width: 100, hozAlign: 'center', headerHozAlign: 'center' },
                    { title: 'FEC. ASIGNACIÓN', field: 'fecha_registro', width: 135, hozAlign: 'center', headerHozAlign: 'center' },
                    { title: 'DOCUMENTO', field: 'factura', width: 145 },
                    { title: 'PROVEEDOR', field: 'proveedor', minWidth: 200, widthGrow: 1 },
                    { title: 'COSTO', field: 'costo', width: 130, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtCosto }
                ]
            })
        };

        tablas.obras = {
            dateField: 'fec_registro_ymd',
            searchFields: ['item_ple', 'nombre', 'estado_depreciacion', 'fecha_registro'],
            inst: sicCrearTabla('#tablaAsignadosObras', {
                data: parseDatos('#tablaAsignadosObras'),
                columns: [
                    { title: 'ITEM PLE', field: 'item_ple', width: 120 },
                    { title: 'PRODUCTO', field: 'nombre', minWidth: 280, widthGrow: 2 },
                    { title: 'FEC. ASIGNACIÓN', field: 'fecha_registro', width: 140, hozAlign: 'center', headerHozAlign: 'center' },
                    { title: 'DEPRECIACIÓN', field: 'estado_depreciacion', width: 150, hozAlign: 'center', headerHozAlign: 'center' },
                    { title: 'COSTO', field: 'costo', width: 135, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtCosto }
                ]
            })
        };
    }

    // Eventos comunes de filtros, pestañas y Excel
    $('#af_buscar').on('input', aplicarFiltrosTodas);
    $('#af_fecha_inicio, #af_fecha_fin').on('change', aplicarFiltrosTodas);

    $('#tabsAlmacenAF button[data-bs-toggle="tab"]').on('shown.bs.tab', function () {
        var target = $(this).attr('data-bs-target') || '';
        $('#btnCrearNuevaObra').toggle(target === '#tab-af-obras');
        Object.keys(tablas).forEach(function (k) {
            if (tablas[k] && tablas[k].inst) { tablas[k].inst.redraw(true); }
        });
    });

    $('#btnExcelAlmacenAF').on('click', function () {
        var activeId = $('#tabsAlmacenAF .nav-link.active').attr('data-bs-target') || '';
        if (modo === 'almacen') {
            if (activeId === '#tab-af-compuestos') {
                sicDescargarExcel(tablas.comp.inst, 'Almacen_Activos_Compuestos', 'Activos Compuestos');
            } else if (activeId === '#tab-af-obras') {
                sicDescargarExcel(tablas.obras.inst, 'Almacen_Obras_Proyectos', 'Obras y Proyectos');
            } else {
                sicDescargarExcel(tablas.ind.inst, 'Almacen_Activos_Individuales', 'Activos Individuales');
            }
        } else {
            if (activeId === '#tab-af-obras') {
                sicDescargarExcel(tablas.obras.inst, 'Activos_Fijos_Obras_' + modo, 'Obras');
            } else {
                sicDescargarExcel(tablas.activos.inst, 'Activos_Fijos_' + modo, 'Activos Fijos');
            }
        }
    });
});
