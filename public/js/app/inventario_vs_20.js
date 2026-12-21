/* =========================================================================
   Opción: Inventario vs 20 (gestion-inventario-vs-20)
   Migrado desde meta/public/js/opciones/inventariovs20.js
   Exactas 16 columnas con cabecera agrupada de 3 niveles + 5 modales detalle.
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#inventariovs20');
    if (!$root.length) { return; }

    var $form           = $('#formInventarioVs20');
    var modalEl         = document.getElementById('modalDetalleInventarioVs20');
    var bsModal         = modalEl ? new bootstrap.Modal(modalEl) : null;
    var modalTabla      = null;
    var modalContexto   = null;
    var estadoFiltroCmp = 'all';

    var ultimoPayload   = null;
    var ultimaClaveFilt = null;

    function token()    { return $('#token').val(); }
    function idopcion() { return $('#idopcion').val(); }
    function fechaIni() { return $('#fechainicio').val() || ''; }
    function fechaFin() { return $('#fechafin').val() || ''; }

    function claveFiltros() {
        return fechaIni() + '|' + fechaFin();
    }

    function escHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function round2(v) {
        var n = Number(v || 0);
        if (isNaN(n)) { return 0; }
        return Math.round(n * 100) / 100;
    }

    function fmtNum(v, dec) {
        var d = (typeof dec === 'number') ? dec : 2;
        var n = Number(v || 0);
        if (isNaN(n)) { n = 0; }
        return n.toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d });
    }

    function fmtFechaDisp(ymd) {
        if (!ymd || ymd.indexOf('-') === -1) { return ymd || ''; }
        var p = ymd.split('-');
        return p.length === 3 ? (p[2] + '/' + p[1] + '/' + p[0]) : ymd;
    }

    function validarFiltros() {
        if (!sicValidarForm($form)) { return false; }
        if (fechaFin() < fechaIni()) {
            Swal.fire({
                icon: 'warning',
                title: 'Rango de fechas inválido',
                text: 'La Fecha Fin no puede ser menor que la Fecha Inicio.',
                confirmButtonColor: '#1d3a6d'
            });
            return false;
        }
        return true;
    }

    // Columna numérica simple o con enlace clickeable a modal de detalle
    function colMonto(title, field, linkCfg) {
        return {
            title: title,
            field: field,
            width: 132,
            hozAlign: 'right',
            cssClass: 'sic-num',
            bottomCalc: 'sum',
            formatter: function (cell) {
                var val = Number(cell.getValue() || 0);
                var txt = fmtNum(val, 2);
                if (linkCfg && val !== 0) {
                    var row = cell.getRow().getData() || {};
                    var cta = escHtml(row.nro_cuenta || '');
                    var tipoAttr = linkCfg.tipo ? (' data-tipo="' + escHtml(linkCfg.tipo) + '"') : '';
                    return '<a href="javascript:void(0);" class="sic-iv20-link ' + linkCfg.cls + '" data-modal="' + linkCfg.modal + '" data-cuenta="' + cta + '"' + tipoAttr + ' title="' + escHtml(linkCfg.tip) + ' (' + cta + ')">' + txt + '</a>';
                }
                return txt;
            },
            bottomCalcFormatter: function (cell) {
                return fmtNum(cell.getValue(), 2);
            }
        };
    }

    // Columna Diferencia Operativo vs BC (verde si 0.00, ámbar si distinta de 0)
    function colDiferenciaBc() {
        return {
            title: 'Operativo vs BC',
            field: 'diferencia_bc',
            width: 145,
            hozAlign: 'right',
            cssClass: 'sic-num',
            bottomCalc: 'sum',
            formatter: function (cell) {
                var val = Number(cell.getValue() || 0);
                var el  = cell.getElement();
                el.classList.remove('sic-iv20-ok', 'sic-iv20-warn');
                if (round2(val) === 0) {
                    el.classList.add('sic-iv20-ok');
                } else {
                    el.classList.add('sic-iv20-warn');
                }
                return fmtNum(val, 2);
            },
            bottomCalcFormatter: function (cell) {
                var val = Number(cell.getValue() || 0);
                var el  = cell.getElement();
                el.classList.remove('sic-iv20-ok', 'sic-iv20-warn');
                var table = cell.getTable();
                var activos = (table && typeof table.getData === 'function') ? (table.getData('active') || []) : [];
                if (activos.length > 0) {
                    if (round2(val) === 0) {
                        el.classList.add('sic-iv20-ok');
                    } else {
                        el.classList.add('sic-iv20-warn');
                    }
                }
                return fmtNum(val, 2);
            }
        };
    }

    // ── Tabla Tabulator Principal (16 columnas exactas en 3 niveles de cabecera) ─
    var tabla = sicCrearTabla('#tablaInventarioVs20', {
        data: [],
        pagination: false,
        height: '62vh',
        layout: 'fitDataStretch',
        placeholder: 'Presione Buscar para consultar la comparativa Inventario vs 20.',
        columns: [
            { title: 'Nro Cuenta', field: 'nro_cuenta', width: 105, hozAlign: 'center', frozen: true, cssClass: 'fw-bold' },
            { title: 'Nombre Cuenta', field: 'nombre', width: 255, frozen: true },
            {
                title: 'Operativo',
                columns: [
                    colMonto('Saldo Inicial', 'soles_ini', null),
                    {
                        title: 'Ingresos',
                        columns: [
                            colMonto('Compras', 'soles_compras', {
                                modal: 'compras',
                                cls: 'sic-iv20-link-compras',
                                tip: 'Ver Comparativa de Compras'
                            }),
                            colMonto('Internos', 'soles_internos', {
                                modal: 'ingresos_internos',
                                cls: 'sic-iv20-link-internos',
                                tip: 'Ver Detalle de Ingresos Internos'
                            }),
                            colMonto('Total Ing.', 'soles_ingresos', null)
                        ]
                    },
                    {
                        title: 'Salidas',
                        columns: [
                            colMonto('Sal. Kardex', 'soles_ventas', {
                                modal: 'ventas',
                                cls: 'sic-iv20-link-ventas',
                                tip: 'Ver Salidas por Ventas y Consumos'
                            }),
                            colMonto('Internas', 'soles_internas', {
                                modal: 'salidas_internas',
                                cls: 'sic-iv20-link-salint',
                                tip: 'Ver Detalle de Salidas Internas'
                            }),
                            colMonto('Tot. Sal', 'soles_salidas', null)
                        ]
                    },
                    colMonto('Saldo', 'soles_ht', null)
                ]
            },
            {
                title: 'Contable',
                columns: [
                    colMonto('Saldo Inicial', 'soles_ini_contable', null),
                    colMonto('Compras', 'soles_contable_debe', null),
                    {
                        title: 'Salidas',
                        columns: [
                            colMonto('Salida Kx', 'soles_contable_salida_kx', {
                                modal: 'salidas_contables',
                                tipo: 'kx',
                                cls: 'sic-iv20-link-kx',
                                tip: 'Ver Detalle de Salidas Contables Kx'
                            }),
                            colMonto('Salida Otros', 'soles_contable_salida_otros', {
                                modal: 'salidas_contables',
                                tipo: 'otros',
                                cls: 'sic-iv20-link-otros',
                                tip: 'Ver Detalle de Salidas Contables Otros'
                            })
                        ]
                    },
                    colMonto('Saldo BC', 'soles_bc', null)
                ]
            },
            {
                title: 'Diferencia',
                columns: [
                    colDiferenciaBc()
                ]
            }
        ]
    });

    // Filtro rápido en vivo en tabla principal
    $('#filtro_iv20').on('input', function () {
        if (!tabla) { return; }
        var q = String($(this).val() || '').toLowerCase().trim();
        if (q === '') {
            tabla.clearFilter();
        } else {
            tabla.setFilter(function (d) {
                return String(d.nro_cuenta || '').toLowerCase().indexOf(q) !== -1 ||
                       String(d.nombre || '').toLowerCase().indexOf(q) !== -1;
            });
        }
    });

    // Consulta AJAX principal (reutilizable para Buscar y Exportar)
    function consultarDatos(btn, onReady) {
        if (!validarFiltros()) { return; }

        sicAjaxPost('/ajax-buscar-inventario-vs-20', {
            _token: token(),
            idopcion: idopcion(),
            fechainicio: fechaIni(),
            fechafin: fechaFin()
        }, {
            mensaje: 'Consultando Inventario vs 20…',
            btn: btn,
            onSuccess: function (res) {
                if (!res || !res.success) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: (res && res.message) || 'No se pudo consultar el reporte.',
                        confirmButtonColor: '#1d3a6d'
                    });
                    return;
                }
                ultimoPayload   = res;
                ultimaClaveFilt = claveFiltros();

                if (tabla) {
                    tabla.setData(res.data || []);
                }
                $('#filtro_iv20').val('');

                if (typeof onReady === 'function') {
                    onReady(res);
                } else {
                    sicToast('Se cargaron ' + (res.data ? res.data.length : 0) + ' cuentas de Inventario vs 20');
                }
            }
        });
    }

    // Botón Buscar
    $root.on('click', '.btn-buscar-iv20', function (e) {
        e.preventDefault();
        consultarDatos(this);
    });

    // =========================================================================
    // MODALES INTERACTIVOS DE DETALLE (5 endpoints sobre 1 modal Bootstrap 5)
    // =========================================================================
    if (modalEl) {
        modalEl.addEventListener('shown.bs.modal', function () {
            if (modalTabla) {
                modalTabla.redraw(true);
            }
        });
    }

    function construirKpisHtml(items) {
        var colCls = items.length === 4 ? 'col-lg-3 col-md-6'
                   : (items.length === 3 ? 'col-lg-4 col-md-6' : 'col-md-6');
        var html = '';
        items.forEach(function (k) {
            html += '<div class="' + colCls + '">' +
                '<div class="sic-iv20-kpi" style="border-left-color:' + k.border + ';">' +
                    '<div class="sic-iv20-kpi-label">' + escHtml(k.label) + '</div>' +
                    '<div class="sic-iv20-kpi-val" style="color:' + (k.color || '#0f172a') + ';">' + k.valueHtml + '</div>' +
                    (k.sub ? '<div class="sic-iv20-kpi-sub">' + escHtml(k.sub) + '</div>' : '') +
                '</div>' +
            '</div>';
        });
        return html;
    }

    function aplicarFiltrosModal() {
        if (!modalTabla) { return; }
        var q = String($('#filtroModalIv20').val() || '').toLowerCase().trim();
        var tipoEst = (modalContexto && modalContexto.tipo === 'compras') ? estadoFiltroCmp : 'all';

        if (q === '' && tipoEst === 'all') {
            modalTabla.clearFilter();
            return;
        }

        modalTabla.setFilter(function (d) {
            if (tipoEst !== 'all' && d.estado_key !== tipoEst) {
                return false;
            }
            if (q === '') { return true; }
            var texto = Object.keys(d).map(function (k) { return String(d[k] == null ? '' : d[k]); }).join(' ').toLowerCase();
            return texto.indexOf(q) !== -1;
        });
    }

    $('#filtroModalIv20').on('input', aplicarFiltrosModal);

    $(document).on('click', '.sic-iv20-filter-btn', function () {
        $('.sic-iv20-filter-btn').removeClass('active');
        $(this).addClass('active');
        estadoFiltroCmp = $(this).data('estado') || 'all';
        aplicarFiltrosModal();
    });

    function destruirModalTabla() {
        if (modalTabla) {
            try { modalTabla.destroy(); } catch (e) { /* noop */ }
            modalTabla = null;
        }
        $('#tablaModalDetalleVs20').empty();
    }

    function renderizarModal(tipoModal, d, tipoSalida) {
        destruirModalTabla();
        estadoFiltroCmp = 'all';
        $('#filtroModalIv20').val('');
        $('#modalDetalleIv20Filtros').empty();

        var periodoStr = fmtFechaDisp(d.fechainicio) + ' al ' + fmtFechaDisp(d.fechafin);
        var metaHtml   = '<span class="sic-modal-pill sic-modal-pill-code">Cuenta ' + escHtml(d.nro_cuenta) + '</span>' +
                         '<span class="sic-modal-pill sic-modal-pill-edit">' + escHtml(d.nombre_cuenta) + '</span>' +
                         '<span class="sic-modal-pill sic-modal-pill-new">' + escHtml(d.nombre_empresa) + ' · ' + escHtml(periodoStr) + '</span>';
        $('#modalDetalleIv20Meta').html(metaHtml);

        var columnas = [];
        var archivo  = 'DETALLE_' + d.nro_cuenta;
        var hoja     = 'Detalle';

        if (tipoModal === 'compras') {
            $('#modalDetalleIv20Icono').html('<i class="bi bi-card-checklist"></i>');
            $('#modalDetalleIv20Titulo').text('Conciliación Comparativa de Compras');
            $('#modalDetalleIv20Nota').html('<i class="bi bi-info-circle"></i><span>Conciliación inteligente 1-a-1 y 1-a-N por comprobante normalizado entre Kardex y Asientos Contables.</span>');

            var diffAbs = Math.abs(Number(d.diferencia_total || 0));
            $('#modalDetalleIv20Kpis').html(construirKpisHtml([
                { label: 'Total Operativo (Kardex)', valueHtml: 'S/ ' + fmtNum(d.total_kardex, 2), sub: (d.cant_kardex || 0) + ' comprobante(s)', border: '#3498db', color: '#1f3a60' },
                { label: 'Total Contable (Debe)', valueHtml: 'S/ ' + fmtNum(d.total_contable, 2), sub: (d.cant_contable || 0) + ' asiento(s)', border: '#8e44ad', color: '#6b21a8' },
                { label: 'Diferencia Neta', valueHtml: 'S/ ' + fmtNum(d.diferencia_total, 2), sub: '(Kardex - Contabilidad)', border: diffAbs < 1 ? '#16a34a' : '#dc2626', color: diffAbs < 1 ? '#15803d' : '#b91c1c' },
                {
                    label: 'Conciliación',
                    valueHtml: '<span class="sic-iv20-badge-ok me-1">' + (d.cant_coinciden || 0) + ' Coinciden</span>' +
                               '<span class="sic-iv20-badge-warn me-1">' + (d.cant_solo_kardex || 0) + ' Kardex</span>' +
                               '<span class="sic-iv20-badge-danger">' + (d.cant_solo_contable || 0) + ' Contable</span>',
                    sub: 'Resumen de cruces por documento',
                    border: '#f59e0b'
                }
            ]));

            var totalFilas = (d.filas || []).length;
            $('#modalDetalleIv20Filtros').html(
                '<button type="button" class="sic-iv20-filter-btn active" data-estado="all"><i class="bi bi-list-ul"></i> Todos (' + totalFilas + ')</button>' +
                '<button type="button" class="sic-iv20-filter-btn" data-estado="coincide"><i class="bi bi-check-circle"></i> Coinciden (' + (d.cant_coinciden || 0) + ')</button>' +
                '<button type="button" class="sic-iv20-filter-btn" data-estado="solo_kardex"><i class="bi bi-exclamation-triangle"></i> Solo Kardex (' + (d.cant_solo_kardex || 0) + ')</button>' +
                '<button type="button" class="sic-iv20-filter-btn" data-estado="solo_contable"><i class="bi bi-x-circle"></i> Solo Contabilidad (' + (d.cant_solo_contable || 0) + ')</button>'
            );

            var labelProvK = (d.nro_cuenta === '211111') ? 'Proceso' : 'Proveedor / RUC';
            columnas = [
                { title: '#', field: 'nro', width: 52, hozAlign: 'center', frozen: true },
                {
                    title: 'Estado',
                    field: 'estado_label',
                    width: 120,
                    hozAlign: 'center',
                    formatter: function (cell) {
                        var row = cell.getRow().getData();
                        if (row.estado_key === 'coincide') {
                            return '<span class="sic-iv20-badge-ok">COINCIDE</span>';
                        }
                        if (row.estado_key === 'solo_kardex') {
                            return '<span class="sic-iv20-badge-warn">SOLO KARDEX</span>';
                        }
                        return '<span class="sic-iv20-badge-danger">SOLO CONTABLE</span>';
                    }
                },
                {
                    title: 'Factura / Doc.',
                    field: 'comprobante',
                    width: 145,
                    hozAlign: 'center',
                    formatter: function (cell) {
                        var row = cell.getRow().getData();
                        var out = '<strong class="text-teal">' + escHtml(row.comprobante || '-') + '</strong>';
                        if (row.items_agrupados > 1) {
                            out += '<div><span class="sic-iv20-badge-purple">' + row.items_agrupados + ' docs</span></div>';
                        }
                        return out;
                    }
                },
                {
                    title: 'DATOS OPERATIVOS (KARDEX)',
                    columns: [
                        { title: 'Centro', field: 'k_centro', width: 125 },
                        { title: 'Fecha', field: 'k_fecha', width: 92, hozAlign: 'center' },
                        {
                            title: labelProvK,
                            field: 'k_proveedor',
                            width: 190,
                            formatter: function (cell) {
                                var row = cell.getRow().getData();
                                if (!row.k_proveedor && !row.k_ruc) { return '<span class="text-muted">-</span>'; }
                                return row.k_ruc ? ('<strong>' + escHtml(row.k_ruc) + '</strong> - ' + escHtml(row.k_proveedor)) : escHtml(row.k_proveedor);
                            }
                        },
                        {
                            title: 'Total Soles',
                            field: 'k_total_soles',
                            width: 125,
                            hozAlign: 'right',
                            cssClass: 'sic-num',
                            bottomCalc: 'sum',
                            formatter: function (c) { return 'S/ ' + fmtNum(c.getValue(), 2); },
                            bottomCalcFormatter: function (c) { return 'S/ ' + fmtNum(c.getValue(), 2); }
                        }
                    ]
                },
                {
                    title: 'DATOS CONTABLES (ASIENTOS)',
                    columns: [
                        {
                            title: 'Asiento / Libro',
                            field: 'c_asiento',
                            width: 145,
                            formatter: function (cell) {
                                var row = cell.getRow().getData();
                                if (!row.c_asiento && !row.c_libro) { return '<span class="text-muted">-</span>'; }
                                var h = '<div class="sic-iv20-ref"><strong>' + escHtml(row.c_asiento) + '</strong><br><small class="text-muted">' + escHtml(row.c_libro) + '</small></div>';
                                return h;
                            }
                        },
                        { title: 'Fecha', field: 'c_fecha', width: 92, hozAlign: 'center' },
                        {
                            title: 'Proveedor / Glosa',
                            field: 'c_proveedor',
                            width: 210,
                            formatter: function (cell) {
                                var row = cell.getRow().getData();
                                if (!row.c_proveedor && !row.c_glosa) { return '<span class="text-muted">-</span>'; }
                                return '<div class="sic-iv20-ref"><strong>' + escHtml(row.c_ruc) + '</strong> ' + escHtml(row.c_proveedor) + '<br><small class="text-muted">' + escHtml(row.c_glosa) + '</small></div>';
                            }
                        },
                        {
                            title: 'Debe Soles',
                            field: 'c_debe_soles',
                            width: 125,
                            hozAlign: 'right',
                            cssClass: 'sic-num',
                            bottomCalc: 'sum',
                            formatter: function (c) { return 'S/ ' + fmtNum(c.getValue(), 2); },
                            bottomCalcFormatter: function (c) { return 'S/ ' + fmtNum(c.getValue(), 2); }
                        }
                    ]
                },
                {
                    title: 'Dif. (S/)',
                    field: 'diferencia',
                    width: 118,
                    hozAlign: 'right',
                    cssClass: 'sic-num fw-bold',
                    bottomCalc: 'sum',
                    formatter: function (c) {
                        var v = Number(c.getValue() || 0);
                        var cls = Math.abs(v) < 0.05 ? 'text-success' : 'text-danger';
                        return '<span class="' + cls + '">S/ ' + fmtNum(v, 2) + '</span>';
                    },
                    bottomCalcFormatter: function (c) { return 'S/ ' + fmtNum(c.getValue(), 2); }
                }
            ];
            archivo = 'COMPRAS_VS_20_' + d.nro_cuenta + '_' + d.fechafin;
            hoja    = 'Compras';

        } else if (tipoModal === 'ventas') {
            $('#modalDetalleIv20Icono').html('<i class="bi bi-bag-check"></i>');
            $('#modalDetalleIv20Titulo').text('Detalle de Salidas por Ventas y Consumos');
            $('#modalDetalleIv20Nota').html('<i class="bi bi-info-circle"></i><span>Salidas valorizadas al costo de salida (Ventas y Consumos del Kardex).</span>');

            $('#modalDetalleIv20Kpis').html(construirKpisHtml([
                { label: 'Total Costo Soles (Kardex)', valueHtml: 'S/ ' + fmtNum(d.total_soles, 2), sub: 'Valorizado al costo de salida', border: '#16a34a', color: '#15803d' },
                { label: 'Cantidad Total Salida', valueHtml: fmtNum(d.total_unidades, 2), sub: 'Unidades físicas despachadas / consumidas', border: '#0284c7', color: '#0369a1' },
                { label: 'Comprobantes / Movimientos', valueHtml: fmtNum(d.cant_comprobantes, 0), sub: 'Facturas, Boletas y Consumos', border: '#f59e0b', color: '#b45309' }
            ]));

            columnas = [
                { title: '#', field: 'nro', width: 52, hozAlign: 'center', frozen: true },
                {
                    title: 'Kardex',
                    field: 'tipo_kx',
                    width: 115,
                    hozAlign: 'center',
                    formatter: function (cell) {
                        var row = cell.getRow().getData();
                        var cls = row.es_consumo ? 'sic-iv20-badge-warn' : 'sic-iv20-badge-ok';
                        return '<span class="' + cls + '">' + escHtml(row.tipo_kx) + '</span>';
                    }
                },
                {
                    title: 'Referencia',
                    field: 'cod_reg_inventario',
                    width: 185,
                    formatter: function (cell) {
                        var row = cell.getRow().getData();
                        return '<div class="sic-iv20-ref"><strong>' + escHtml(row.cod_reg_inventario) + '</strong><br>Lote: ' + escHtml(row.cod_lote) + '<br><small class="text-muted">' + escHtml(row.centro) + '</small></div>';
                    }
                },
                { title: 'Centro Almacén', field: 'centro', width: 125, hozAlign: 'center' },
                { title: 'Fecha', field: 'fecha', width: 92, hozAlign: 'center' },
                { title: 'Operación', field: 'operacion', width: 155 },
                { title: 'Comprobante', field: 'comprobante', width: 115, hozAlign: 'center', cssClass: 'fw-bold' },
                { title: 'RUC', field: 'ruc', width: 105, hozAlign: 'center' },
                { title: 'Cliente / Destinatario', field: 'cliente', minWidth: 180 },
                {
                    title: 'Cantidad',
                    field: 'cantidad',
                    width: 110,
                    hozAlign: 'right',
                    cssClass: 'sic-num sic-skp-cant',
                    bottomCalc: 'sum',
                    formatter: function (c) { return fmtNum(c.getValue(), 2); },
                    bottomCalcFormatter: function (c) { return fmtNum(c.getValue(), 2); }
                },
                {
                    title: 'Total Costo (S/)',
                    field: 'total_soles',
                    width: 130,
                    hozAlign: 'right',
                    cssClass: 'sic-num sic-skp-total',
                    bottomCalc: 'sum',
                    formatter: function (c) { return 'S/ ' + fmtNum(c.getValue(), 2); },
                    bottomCalcFormatter: function (c) { return 'S/ ' + fmtNum(c.getValue(), 2); }
                }
            ];
            archivo = 'VENTAS_SALIDAS_VS_20_' + d.nro_cuenta + '_' + d.fechafin;
            hoja    = 'Ventas';

        } else if (tipoModal === 'ingresos_internos') {
            $('#modalDetalleIv20Icono').html('<i class="bi bi-arrow-down-circle"></i>');
            $('#modalDetalleIv20Titulo').text('Detalle de Ingresos Internos');
            $('#modalDetalleIv20Nota').html('<i class="bi bi-info-circle"></i><span>Transferencias internas, producción y órdenes en tránsito no comerciales.</span>');

            $('#modalDetalleIv20Kpis').html(construirKpisHtml([
                { label: 'Total Costo Soles (Kardex / Tránsito)', valueHtml: 'S/ ' + fmtNum(d.total_soles, 2), sub: 'Ingresos no comerciales', border: '#2980b9', color: '#1d4ed8' },
                { label: 'Cantidad Total Ingreso', valueHtml: fmtNum(d.total_unidades, 2), sub: 'Unidades físicas recepcionadas', border: '#0f766e', color: '#0f766e' },
                { label: 'Movimientos / Registros', valueHtml: fmtNum(d.cant_registros, 0), sub: 'Transferencias, producción y órdenes', border: '#8e44ad', color: '#6b21a8' }
            ]));

            columnas = [
                { title: '#', field: 'nro', width: 52, hozAlign: 'center', frozen: true },
                {
                    title: 'Kardex',
                    field: 'kardex',
                    width: 115,
                    hozAlign: 'center',
                    formatter: function (c) { return '<span class="sic-iv20-badge-info">' + escHtml(c.getValue()) + '</span>'; }
                },
                {
                    title: 'Referencia',
                    field: 'cod_reg_inventario',
                    width: 185,
                    formatter: function (cell) {
                        var row = cell.getRow().getData();
                        return '<div class="sic-iv20-ref"><strong>' + escHtml(row.cod_reg_inventario) + '</strong><br>Lote: ' + escHtml(row.cod_lote) + '<br><small class="text-muted">' + escHtml(row.centro) + '</small></div>';
                    }
                },
                {
                    title: 'Origen',
                    field: 'tipo_origen',
                    width: 95,
                    hozAlign: 'center',
                    formatter: function (c) {
                        var v = c.getValue();
                        var cls = v === 'TRANSITO' ? 'sic-iv20-badge-warn' : 'sic-iv20-badge-info';
                        return '<span class="' + cls + '">' + escHtml(v) + '</span>';
                    }
                },
                { title: 'Centro / Ruta', field: 'centro', width: 135, hozAlign: 'center' },
                { title: 'Fecha', field: 'fecha', width: 92, hozAlign: 'center' },
                { title: 'Operación', field: 'operacion', width: 155 },
                { title: 'Doc / Guía', field: 'documento', width: 115, hozAlign: 'center', cssClass: 'fw-bold' },
                { title: 'Detalle / Procedencia', field: 'detalle', minWidth: 170 },
                {
                    title: 'Cantidad',
                    field: 'cantidad',
                    width: 110,
                    hozAlign: 'right',
                    cssClass: 'sic-num',
                    bottomCalc: 'sum',
                    formatter: function (c) { return fmtNum(c.getValue(), 2); },
                    bottomCalcFormatter: function (c) { return fmtNum(c.getValue(), 2); }
                },
                {
                    title: 'Total Costo (S/)',
                    field: 'total_soles',
                    width: 130,
                    hozAlign: 'right',
                    cssClass: 'sic-num',
                    bottomCalc: 'sum',
                    formatter: function (c) { return 'S/ ' + fmtNum(c.getValue(), 2); },
                    bottomCalcFormatter: function (c) { return 'S/ ' + fmtNum(c.getValue(), 2); }
                }
            ];
            archivo = 'INGRESOS_INTERNOS_VS_20_' + d.nro_cuenta + '_' + d.fechafin;
            hoja    = 'Ingresos_Internos';

        } else if (tipoModal === 'salidas_internas') {
            $('#modalDetalleIv20Icono').html('<i class="bi bi-arrow-up-circle"></i>');
            $('#modalDetalleIv20Titulo').text('Detalle de Salidas Internas');
            $('#modalDetalleIv20Nota').html('<i class="bi bi-info-circle"></i><span>Solo se consideran salidas internas de Kardex (consumos a producción, mermas, transferencias no comerciales).</span>');

            $('#modalDetalleIv20Kpis').html(construirKpisHtml([
                { label: 'Total Costo Soles (Kardex)', valueHtml: 'S/ ' + fmtNum(d.total_soles, 2), sub: 'Salidas no comerciales / Consumos', border: '#c0392b', color: '#b91c1c' },
                { label: 'Cantidad Total Salida', valueHtml: fmtNum(d.total_unidades, 2), sub: 'Unidades físicas entregadas', border: '#d97706', color: '#b45309' },
                { label: 'Movimientos / Operaciones', valueHtml: fmtNum(d.cant_registros, 0), sub: 'Producción, mermas, traslados locales', border: '#7d3c98', color: '#6b21a8' }
            ]));

            columnas = [
                { title: '#', field: 'nro', width: 52, hozAlign: 'center', frozen: true },
                {
                    title: 'Kardex',
                    field: 'kardex',
                    width: 115,
                    hozAlign: 'center',
                    formatter: function (c) { return '<span class="sic-iv20-badge-danger">' + escHtml(c.getValue()) + '</span>'; }
                },
                {
                    title: 'Referencia',
                    field: 'cod_reg_inventario',
                    width: 185,
                    formatter: function (cell) {
                        var row = cell.getRow().getData();
                        return '<div class="sic-iv20-ref"><strong>' + escHtml(row.cod_reg_inventario) + '</strong><br>Lote: ' + escHtml(row.cod_lote) + '<br><small class="text-muted">' + escHtml(row.centro) + '</small></div>';
                    }
                },
                { title: 'Centro Almacén', field: 'centro', width: 125, hozAlign: 'center' },
                { title: 'Fecha', field: 'fecha', width: 92, hozAlign: 'center' },
                { title: 'Operación', field: 'operacion', width: 165 },
                { title: 'Doc / Guía', field: 'documento', width: 115, hozAlign: 'center', cssClass: 'fw-bold' },
                { title: 'Detalle / Destino', field: 'detalle', minWidth: 180 },
                {
                    title: 'Cantidad',
                    field: 'cantidad',
                    width: 110,
                    hozAlign: 'right',
                    cssClass: 'sic-num',
                    bottomCalc: 'sum',
                    formatter: function (c) { return fmtNum(c.getValue(), 2); },
                    bottomCalcFormatter: function (c) { return fmtNum(c.getValue(), 2); }
                },
                {
                    title: 'Total Costo (S/)',
                    field: 'total_soles',
                    width: 130,
                    hozAlign: 'right',
                    cssClass: 'sic-num text-danger fw-bold',
                    bottomCalc: 'sum',
                    formatter: function (c) { return 'S/ ' + fmtNum(c.getValue(), 2); },
                    bottomCalcFormatter: function (c) { return 'S/ ' + fmtNum(c.getValue(), 2); }
                }
            ];
            archivo = 'SALIDAS_INTERNAS_VS_20_' + d.nro_cuenta + '_' + d.fechafin;
            hoja    = 'Salidas_Internas';

        } else if (tipoModal === 'salidas_contables') {
            $('#modalDetalleIv20Icono').html('<i class="bi bi-journal-text"></i>');
            $('#modalDetalleIv20Titulo').text(d.titulo_tipo || 'Detalle de Salidas Contables (Haber)');
            $('#modalDetalleIv20Nota').html('<i class="bi bi-info-circle"></i><span>Movimientos contables al Haber provenientes de WEB.asientos y WEB.asientomovimientos en estado aprobado.</span>');

            var lblTotal = (tipoSalida === 'kx')
                ? 'Total Salida Kx (Generado por Kardex)'
                : ((tipoSalida === 'otros') ? 'Total Salida Otros (No Generado por Kardex)' : 'Total Salidas Contables (Haber)');
            var clr = (tipoSalida === 'otros') ? '#7d3c98' : '#1b4f72';

            $('#modalDetalleIv20Kpis').html(construirKpisHtml([
                { label: lblTotal, valueHtml: 'S/ ' + fmtNum(d.total_haber, 2), sub: 'Asientos contables aprobados', border: clr, color: clr },
                { label: 'Total Asientos / Movimientos', valueHtml: fmtNum(d.cant_registros, 0), sub: 'Registros encontrados en el periodo', border: '#2874a6', color: '#1d4ed8' }
            ]));

            columnas = [
                { title: '#', field: 'nro', width: 52, hozAlign: 'center', frozen: true },
                { title: 'Fecha', field: 'fecha', width: 95, hozAlign: 'center' },
                { title: 'Cód. Asiento', field: 'cod_asiento', width: 145, hozAlign: 'center', cssClass: 'fw-bold' },
                {
                    title: 'Origen',
                    field: 'origen',
                    width: 100,
                    hozAlign: 'center',
                    formatter: function (c) {
                        var row = c.getRow().getData();
                        var cls = row.es_kardex ? 'sic-iv20-badge-info' : 'sic-iv20-badge-purple';
                        return '<span class="' + cls + '">' + escHtml(row.origen) + '</span>';
                    }
                },
                { title: 'Tipo Asiento', field: 'tipo_asiento', width: 135, hozAlign: 'center' },
                { title: 'Comprobante', field: 'comprobante', width: 135, hozAlign: 'center' },
                { title: 'Glosa / Detalle', field: 'glosa', minWidth: 260 },
                {
                    title: 'Haber (S/)',
                    field: 'haber',
                    width: 135,
                    hozAlign: 'right',
                    cssClass: 'sic-num text-danger fw-bold',
                    bottomCalc: 'sum',
                    formatter: function (c) { return 'S/ ' + fmtNum(c.getValue(), 2); },
                    bottomCalcFormatter: function (c) { return 'S/ ' + fmtNum(c.getValue(), 2); }
                }
            ];
            archivo = 'SALIDAS_CONTABLES_' + String(tipoSalida || 'todos').toUpperCase() + '_' + d.nro_cuenta + '_' + d.fechafin;
            hoja    = 'Salidas_Contables';
        }

        modalContexto = {
            tipo: tipoModal,
            archivo: archivo,
            hoja: hoja
        };

        modalTabla = sicCrearTabla('#tablaModalDetalleVs20', {
            data: d.filas || [],
            pagination: 'local',
            paginationSize: 25,
            paginationSizeSelector: [25, 50, 100, 250, true],
            height: '46vh',
            layout: 'fitDataStretch',
            placeholder: 'No se encontraron registros para esta cuenta en el periodo indicado.',
            columns: columnas
        });

        if (bsModal) {
            bsModal.show();
        }
    }

    function abrirModalDetalle(tipoModal, cuenta, tipoSalida) {
        if (!validarFiltros()) { return; }

        var rutas = {
            compras:           '/ajax-ver-compras-cuenta-vs-20',
            ventas:            '/ajax-ver-ventas-cuenta-vs-20',
            ingresos_internos: '/ajax-ver-ingresos-internos-cuenta-vs-20',
            salidas_internas:  '/ajax-ver-salidas-internas-cuenta-vs-20',
            salidas_contables: '/ajax-ver-salidas-contables-cuenta-vs-20'
        };
        var mensajes = {
            compras:           'Cargando comparativa de compras de la cuenta ' + cuenta + '…',
            ventas:            'Cargando salidas por ventas y consumos de la cuenta ' + cuenta + '…',
            ingresos_internos: 'Cargando ingresos internos de la cuenta ' + cuenta + '…',
            salidas_internas:  'Cargando salidas internas de la cuenta ' + cuenta + '…',
            salidas_contables: 'Cargando salidas contables de la cuenta ' + cuenta + '…'
        };

        var payload = {
            _token: token(),
            idopcion: idopcion(),
            cuenta: cuenta,
            fechainicio: fechaIni(),
            fechafin: fechaFin()
        };
        if (tipoModal === 'salidas_contables') {
            payload.tipo_salida = tipoSalida || 'todos';
        }

        sicAjaxPost(rutas[tipoModal], payload, {
            mensaje: mensajes[tipoModal] || 'Consultando detalle…',
            onSuccess: function (res) {
                if (!res || !res.success || !res.data) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: (res && res.message) || 'No se pudo cargar el detalle.',
                        confirmButtonColor: '#1d3a6d'
                    });
                    return;
                }
                renderizarModal(tipoModal, res.data, tipoSalida);
            }
        });
    }

    // Delegación de clics sobre montos clickeables de la tabla principal
    $root.on('click', '.sic-iv20-link', function (e) {
        e.preventDefault();
        var tipoModal  = $(this).data('modal');
        var cuenta     = String($(this).data('cuenta') || '');
        var tipoSalida = $(this).data('tipo') || 'todos';
        if (tipoModal && cuenta) {
            abrirModalDetalle(tipoModal, cuenta, tipoSalida);
        }
    });

    // Exportar el detalle abierto en el modal a .xlsx
    $(document).on('click', '.btn-exportar-modal-iv20', function (e) {
        e.preventDefault();
        if (!modalTabla || !modalContexto) {
            sicToast('No hay datos de detalle para exportar', 'warning');
            return;
        }
        if (typeof sicDescargarExcel === 'function') {
            sicDescargarExcel(modalTabla, modalContexto.archivo, modalContexto.hoja);
        } else {
            sicToast('Helper de exportación no disponible', 'error');
        }
    });

    // =========================================================================
    // EXPORTACIÓN EXCEL PRINCIPAL (.xlsx con 3 filas de cabeceras combinadas)
    // =========================================================================
    function generarExcelIv20(res) {
        if (typeof ExcelJS === 'undefined') {
            sicToast('ExcelJS no está disponible', 'error');
            return;
        }
        abrircargando('Generando archivo Excel (.xlsx)…');

        setTimeout(function () {
            try {
                var wb = new ExcelJS.Workbook();
                wb.creator = 'SIC - Sistema Integral Contable';

                var ws = wb.addWorksheet('Comparativa', { views: [{ state: 'frozen', ySplit: 8 }] });

                var r1 = ws.addRow([res.empresa || '']);
                var r2 = ws.addRow(['Reporte Comparativo: Inventario vs 20']);
                var r3 = ws.addRow(['Periodo: ' + fechaIni() + ' al ' + fechaFin()]);
                var r4 = ws.addRow(['(Expresado en Soles y Unidades Físicas)']);
                ws.addRow([]);

                ws.mergeCells('A1:P1');
                ws.mergeCells('A2:P2');
                ws.mergeCells('A3:P3');
                ws.mergeCells('A4:P4');

                [r1, r2, r3, r4].forEach(function (r, idx) {
                    r.getCell(1).font = {
                        name: 'Calibri',
                        size: idx < 2 ? 12 : 10.5,
                        bold: true,
                        italic: idx >= 2,
                        color: { argb: 'FF0F254A' }
                    };
                    r.getCell(1).alignment = { horizontal: 'center', vertical: 'middle' };
                });

                // 3 filas de cabecera exactamente iguales a meta
                var h6 = ws.addRow([
                    'Nro Cuenta', 'Nombre Cuenta',
                    'Operativo', '', '', '', '', '', '', '',
                    'Contable', '', '', '', '',
                    'Operativo vs BC'
                ]);
                var h7 = ws.addRow([
                    '', '',
                    'Saldo Inicial', 'Ingresos', '', '', 'Salidas', '', '', 'Saldo',
                    'Saldo Inicial', 'Compras', 'Salidas', '', 'Saldo BC',
                    ''
                ]);
                var h8 = ws.addRow([
                    '', '',
                    '', 'Compras', 'Internos', 'Total Ing.', 'Sal. Kardex', 'Internas', 'Tot. Sal', '',
                    '', '', 'Salida Kx', 'Salida Otros', '',
                    ''
                ]);

                // Merges exactos de meta
                ws.mergeCells('A6:A8');
                ws.mergeCells('B6:B8');
                ws.mergeCells('C6:J6');
                ws.mergeCells('K6:O6');
                ws.mergeCells('P6:P8');
                ws.mergeCells('C7:C8');
                ws.mergeCells('D7:F7');
                ws.mergeCells('G7:I7');
                ws.mergeCells('J7:J8');
                ws.mergeCells('K7:K8');
                ws.mergeCells('L7:L8');
                ws.mergeCells('M7:N7');
                ws.mergeCells('O7:O8');

                [h6, h7, h8].forEach(function (hr, rIdx) {
                    hr.height = 22;
                    hr.eachCell({ includeEmpty: true }, function (cell) {
                        cell.font = { name: 'Calibri', size: 10.5, bold: true, color: { argb: 'FFFFFFFF' } };
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: rIdx === 0 ? 'FF0F254A' : 'FF1D3A6D' } };
                        cell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: true };
                        cell.border = {
                            top:    { style: 'thin', color: { argb: 'FF2E4E87' } },
                            bottom: { style: rIdx === 2 ? 'medium' : 'thin', color: { argb: rIdx === 2 ? 'FFF59E0B' : 'FF2E4E87' } },
                            left:   { style: 'thin', color: { argb: 'FF2E4E87' } },
                            right:  { style: 'thin', color: { argb: 'FF2E4E87' } }
                        };
                    });
                });

                var thin = {
                    top:    { style: 'thin', color: { argb: 'FFE2E8F0' } },
                    bottom: { style: 'thin', color: { argb: 'FFE2E8F0' } },
                    left:   { style: 'thin', color: { argb: 'FFE2E8F0' } },
                    right:  { style: 'thin', color: { argb: 'FFE2E8F0' } }
                };

                var rows = tabla ? (tabla.getData('active') || []) : (res.data || []);
                var sums = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];

                rows.forEach(function (it, idx) {
                    var vals = [
                        Number(it.soles_ini || 0),
                        Number(it.soles_compras || 0),
                        Number(it.soles_internos || 0),
                        Number(it.soles_ingresos || 0),
                        Number(it.soles_ventas || 0),
                        Number(it.soles_internas || 0),
                        Number(it.soles_salidas || 0),
                        Number(it.soles_ht || 0),
                        Number(it.soles_ini_contable || 0),
                        Number(it.soles_contable_debe || 0),
                        Number(it.soles_contable_salida_kx || 0),
                        Number(it.soles_contable_salida_otros || 0),
                        Number(it.soles_bc || 0),
                        Number(it.diferencia_bc || 0)
                    ];
                    for (var s = 0; s < vals.length; s++) { sums[s] += vals[s]; }

                    var row = ws.addRow([it.nro_cuenta || '', it.nombre || ''].concat(vals));
                    row.height = 20;
                    var esPar = (idx % 2 === 1);
                    var diff0 = (round2(vals[13]) === 0);

                    row.eachCell({ includeEmpty: true }, function (cell, colN) {
                        cell.font = { name: 'Calibri', size: 10.5, color: { argb: 'FF0F172A' } };
                        cell.border = thin;
                        if (colN === 1) {
                            cell.alignment = { vertical: 'middle', horizontal: 'center' };
                            cell.font = { name: 'Calibri', size: 10.5, bold: true, color: { argb: 'FF0F172A' } };
                        } else if (colN === 2) {
                            cell.alignment = { vertical: 'middle', horizontal: 'left' };
                        } else {
                            cell.numFmt = '#,##0.00';
                            cell.alignment = { vertical: 'middle', horizontal: 'right' };
                        }
                        if (esPar) {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
                        }
                        if (colN === 16) {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: diff0 ? 'FFC3E6CB' : 'FFF6C163' } };
                            cell.font = { name: 'Calibri', size: 10.5, bold: true, color: { argb: diff0 ? 'FF155724' : 'FF856404' } };
                        }
                    });
                });

                var rTot = ws.addRow(['Total', ''].concat(sums));
                ws.mergeCells('A' + rTot.number + ':B' + rTot.number);
                rTot.height = 23;
                var totDiff0 = (round2(sums[13]) === 0);

                rTot.eachCell({ includeEmpty: true }, function (cell, colN) {
                    cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FF0F172A' } };
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFC8C9CA' } };
                    cell.border = thin;
                    if (colN >= 3) {
                        cell.numFmt = '#,##0.00';
                        cell.alignment = { vertical: 'middle', horizontal: 'right' };
                    }
                    if (colN === 16) {
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: totDiff0 ? 'FFC3E6CB' : 'FFF6C163' } };
                        cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: totDiff0 ? 'FF155724' : 'FF856404' } };
                    }
                });

                ws.columns = [
                    { width: 13 }, { width: 42 },
                    { width: 16 }, { width: 16 }, { width: 16 }, { width: 16 },
                    { width: 16 }, { width: 16 }, { width: 16 }, { width: 16 },
                    { width: 16 }, { width: 16 }, { width: 16 }, { width: 16 },
                    { width: 16 }, { width: 18 }
                ];

                var archivo = String(res.archivo || 'INVENTARIO_VS_20').replace(/[^A-Za-z0-9_\-\.]/g, '_') + '.xlsx';
                wb.xlsx.writeBuffer().then(function (buffer) {
                    var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                    var url  = window.URL.createObjectURL(blob);
                    var a    = document.createElement('a');
                    a.href = url;
                    a.download = archivo;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    window.URL.revokeObjectURL(url);
                    cerrarcargando();
                    sicToast('Excel (.xlsx) generado correctamente');
                });
            } catch (err) {
                cerrarcargando();
                sicToast('Error al generar Excel: ' + (err.message || err), 'error');
            }
        }, 80);
    }

    // Botón Exportar Excel principal
    $root.on('click', '.btn-exportar-iv20', function (e) {
        e.preventDefault();
        if (!validarFiltros()) { return; }

        if (ultimoPayload && ultimaClaveFilt === claveFiltros()) {
            generarExcelIv20(ultimoPayload);
            return;
        }

        consultarDatos(this, function (res) {
            generarExcelIv20(res);
        });
    });
});
