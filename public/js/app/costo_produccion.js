/* =========================================================================
   Opción: Costos de Producción (gestion-ple-kardex-envases)
   Migrado desde meta (ReporteContabilidadController + asiento.js + vistas)
   Respeta las 3 pestañas, columnas exactas, filtros, modal de cálculo CU
   y exportaciones Excel (.xlsx real vía ExcelJS + respaldo servidor).
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#costoproduccion');
    if (!$root.length) { return; }

    var $form   = $('#formCostoProduccion');
    var modalEl = document.getElementById('modalDetalleLote');
    var MESES   = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    // Estado en memoria de la última consulta (reutilizable al exportar con mismos filtros)
    var ultimoPayload   = null;
    var ultimaClaveFilt = null;

    // Instancias Tabulator
    var tablaHoc      = null;
    var tablaDet      = null;
    var tablasVal     = [];
    var tablasLote    = { p1: null, p2: null, p3: null };
    var detColsActual = [];
    var detRowsActual = [];

    // Inicializar Select2 estándar SIC
    sicInitSelect2($root);

    // Helpers
    function token()     { return $('#token').val(); }
    function idopcion()  { return $('#idopcion').val(); }
    function fechaIni()  { return $('#fechainicio').val(); }
    function fechaFin()  { return $('#fechafin').val(); }
    function codEmpr()   { return $('#cod_empr').val(); }
    function codCentro() { return $('#cod_centro').val(); }
    function codProc()   { return $('#cod_proceso').val(); }

    function claveFiltros() {
        return [fechaIni(), fechaFin(), codCentro(), codProc()].join('|');
    }

    function fmtNum(v, dec) {
        if (v === null || v === undefined || v === '') { return ''; }
        var n = Number(v);
        if (isNaN(n)) { return String(v); }
        var d = dec === undefined ? 2 : dec;
        return n.toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d });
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

    function destruirTabulator(inst) {
        if (inst && typeof inst.destroy === 'function') {
            try { inst.destroy(); } catch (e) { /* noop */ }
        }
        return null;
    }

    // ═══════════════════════════════════════════════════════════════════════
    // TAB 1: COSTO DE PRODUCCIÓN (HOC) — 14 columnas exactas de meta
    // ═══════════════════════════════════════════════════════════════════════
    function columnasHoc() {
        var cols = [
            {
                title: 'Concepto',
                field: 'concepto',
                minWidth: 280,
                width: 310,
                frozen: true,
                headerSort: false,
                formatter: function (cell) {
                    var row = cell.getRow().getData();
                    var val = cell.getValue() || '';
                    if (row._tipo === 'descuento') {
                        return '<i class="ri-indeterminate-circle-fill text-danger me-1"></i>' + $('<span>').text(val).html();
                    }
                    if (row._tipo === 'seccion') {
                        return '<i class="ri-stack-line me-1"></i>' + $('<span>').text(val).html();
                    }
                    return $('<span>').text(val).html();
                }
            }
        ];

        MESES.forEach(function (mes, idx) {
            cols.push({
                title: mes + ' (S/.)',
                field: 'm' + (idx + 1),
                width: 118,
                hozAlign: 'right',
                cssClass: 'sic-num',
                headerSort: false,
                formatter: function (cell) { return fmtNum(cell.getValue(), 2); }
            });
        });

        cols.push({
            title: 'Total (S/.)',
            field: 'total',
            width: 132,
            hozAlign: 'right',
            cssClass: 'sic-num',
            headerSort: false,
            formatter: function (cell) { return fmtNum(cell.getValue(), 2); }
        });

        return cols;
    }

    function renderTablaHoc(filas) {
        tablaHoc = destruirTabulator(tablaHoc);
        var el = document.getElementById('tablaCostoProduccion');
        if (!el) { return; }

        tablaHoc = sicCrearTabla(el, {
            data: filas || [],
            columns: columnasHoc(),
            pagination: false,
            height: '62vh',
            layout: 'fitData',
            placeholder: 'Presione Buscar para visualizar el Costo de Producción.',
            rowFormatter: function (row) {
                var d = row.getData();
                var node = row.getElement();
                if (d._tipo === 'seccion')       { node.classList.add('sic-cp-row-seccion'); }
                else if (d._tipo === 'subseccion')    { node.classList.add('sic-cp-row-subseccion'); }
                else if (d._tipo === 'descuento')     { node.classList.add('sic-cp-row-descuento'); }
                else if (d._tipo === 'subtotal')      { node.classList.add('sic-cp-row-subtotal'); }
                else if (d._tipo === 'total_general') { node.classList.add('sic-cp-row-total-general'); }
            }
        });

        var cntItems = (filas || []).filter(function (f) { return f._tipo === 'item' || f._tipo === 'descuento'; }).length;
        $('#cntTabHoc').text(cntItems);
    }

    // Inicializar tabla vacía al cargar
    if ($('#tablaCostoProduccion').length) {
        renderTablaHoc([]);
    }

    // ═══════════════════════════════════════════════════════════════════════
    // TAB 2: VALIDACIÓN DE KARDEX (Tabulator en todas las secciones)
    // ═══════════════════════════════════════════════════════════════════════
    function colsDualMes(etiquetaValor) {
        var cols = [
            { title: 'Producto', field: 'producto', minWidth: 250, width: 270, frozen: true, headerSort: false }
        ];
        MESES.forEach(function (mes, idx) {
            var m = idx + 1;
            cols.push({
                title: mes,
                columns: [
                    {
                        title: 'Kg',
                        field: 'kg_' + m,
                        width: 96,
                        hozAlign: 'right',
                        cssClass: 'sic-num',
                        headerSort: false,
                        formatter: function (cell) {
                            var v = cell.getValue();
                            return (v === null || v === undefined) ? '-' : fmtNum(v, 2);
                        }
                    },
                    {
                        title: etiquetaValor,
                        field: 'so_' + m,
                        width: 104,
                        hozAlign: 'right',
                        cssClass: 'sic-num',
                        headerSort: false,
                        formatter: function (cell) { return fmtNum(cell.getValue(), 2); }
                    }
                ]
            });
        });
        return cols;
    }

    function colsSimpleMes(conSemaforo) {
        var cols = [
            { title: 'Producto', field: 'producto', minWidth: 250, width: 270, frozen: true, headerSort: false }
        ];
        MESES.forEach(function (mes, idx) {
            var field = 'm' + (idx + 1);
            cols.push({
                title: mes,
                field: field,
                width: 112,
                hozAlign: 'right',
                cssClass: 'sic-num',
                headerSort: false,
                formatter: function (cell) {
                    var row = cell.getRow().getData();
                    if (conSemaforo && row._tipo === 'total_val') {
                        var elCell = cell.getElement();
                        elCell.classList.remove('sic-cp-cell-ok', 'sic-cp-cell-redondeo', 'sic-cp-cell-error');
                        var est = (row._estados && row._estados[field]) || 'ok';
                        var tip = (row._tooltips && row._tooltips[field]) || '';
                        if (est === 'error')         { elCell.classList.add('sic-cp-cell-error'); }
                        else if (est === 'redondeo') { elCell.classList.add('sic-cp-cell-redondeo'); }
                        else                         { elCell.classList.add('sic-cp-cell-ok'); }
                        if (tip) { elCell.setAttribute('title', tip); }
                    }
                    return fmtNum(cell.getValue(), 2);
                }
            });
        });
        return cols;
    }

    function crearTablaVal(selector, data, cols, altura) {
        var t = sicCrearTabla(selector, {
            data: data || [],
            columns: cols,
            pagination: false,
            height: altura || '340px',
            layout: 'fitData',
            rowFormatter: function (row) {
                var d = row.getData();
                var node = row.getElement();
                if (d._tipo === 'total')     { node.classList.add('sic-cp-row-subtotal'); }
                if (d._tipo === 'total_val') { node.classList.add('sic-cp-row-total-val'); }
            }
        });
        if (t) { tablasVal.push(t); }
        return t;
    }

    function renderValidacion(valData) {
        tablasVal.forEach(destruirTabulator);
        tablasVal = [];
        $('#contenedorSalidasMaquila').empty();

        if (!valData) {
            $('#contenedorValidacionVacio').removeClass('d-none');
            $('#contenedorValidacionTablas').addClass('d-none');
            $('#cntTabVal').text(0);
            return;
        }

        $('#contenedorValidacionVacio').addClass('d-none');
        $('#contenedorValidacionTablas').removeClass('d-none');

        var colsInvIni = [
            { title: 'Producto', field: 'producto', minWidth: 280, headerSort: false },
            { title: 'Cantidad (KG)', field: 'kg', width: 150, hozAlign: 'right', cssClass: 'sic-num', headerSort: false, formatter: function (c) { return fmtNum(c.getValue(), 2); } },
            { title: 'Valor (S/.)', field: 'valor', width: 150, hozAlign: 'right', cssClass: 'sic-num', headerSort: false, formatter: function (c) { return fmtNum(c.getValue(), 2); } }
        ];

        crearTablaVal('#tablaValInvInicial', valData.inventario_inicial, colsInvIni, '280px');
        crearTablaVal('#tablaValProduccion', valData.produccion, colsDualMes('S/.'));
        crearTablaVal('#tablaValIngresoTransf', valData.ingreso_transferencia, colsDualMes('S/.'));
        crearTablaVal('#tablaValOtrosIngresos', valData.otros_ingresos, colsDualMes('S/.'));
        crearTablaVal('#tablaValVendidos', valData.vendidos, colsDualMes('Costo Venta'));

        // Salidas por proceso dinámicas
        (valData.salidas_maquila || []).forEach(function (sal, idx) {
            var idDiv = 'tablaValSalidaMaq_' + idx;
            var $card = $(
                '<div class="sic-cp-card mb-4">' +
                    '<div class="sic-cp-card-head"><i class="ri-logout-box-r-line"></i> Salidas: ' +
                        $('<span>').text(sal.proceso || '').html() + ' (S/.)</div>' +
                    '<div id="' + idDiv + '" class="sic-tabulator"></div>' +
                '</div>'
            );
            $('#contenedorSalidasMaquila').append($card);
            crearTablaVal('#' + idDiv, sal.rows, colsSimpleMes(false));
        });

        crearTablaVal('#tablaValInvFinal', valData.inventario_final, colsDualMes('S/.'));
        crearTablaVal('#tablaValKardex', valData.validacion_kardex, colsSimpleMes(true));
        crearTablaVal('#tablaValCalculo', valData.validacion_calculo, colsSimpleMes(true));

        var cntProd = Math.max(0, (valData.inventario_inicial || []).length - 1);
        $('#cntTabVal').text(cntProd);

        // Limpiar filtro al recargar
        $('#filtrar_producto_val').val('');
    }

    // Filtro simultáneo en todas las tablas de validación (paridad con #filtrar-producto-val de meta)
    $('#filtrar_producto_val').on('input', function () {
        var q = String($(this).val() || '').toLowerCase().trim();
        tablasVal.forEach(function (t) {
            if (!t) { return; }
            if (q === '') {
                t.clearFilter();
            } else {
                t.setFilter(function (data) {
                    if (data._tipo === 'total' || data._tipo === 'total_val') { return false; }
                    return String(data.producto || '').toLowerCase().indexOf(q) !== -1;
                });
            }
        });
    });

    // ═══════════════════════════════════════════════════════════════════════
    // TAB 3: COSTO DETALLE POR OPERACIÓN (con clic en OP -> Modal CU)
    // ═══════════════════════════════════════════════════════════════════════
    function construirColsDetalle(columnasOp) {
        var cols = [
            { title: 'Detalle', field: 'detalle', minWidth: 280, width: 300, frozen: true, headerSort: false }
        ];

        (columnasOp || []).forEach(function (c) {
            cols.push({
                title: c.fecha_fmt || '-',
                columns: [
                    {
                        title: c.nro_produccion || '-',
                        field: c.field,
                        width: 122,
                        hozAlign: 'right',
                        cssClass: 'sic-num',
                        headerSort: false,
                        headerTooltip: 'Clic para ver desglose matemático del Costo Unitario (CU)',
                        titleFormatter: function () {
                            return '<span class="sic-cp-col-op-clickable">' + $('<span>').text(c.nro_produccion || '-').html() + '</span>';
                        },
                        headerClick: function () {
                            if (c.nro_produccion) {
                                abrirModalLote(c.nro_produccion);
                            }
                        },
                        formatter: function (cell) { return fmtNum(cell.getValue(), 2); }
                    }
                ]
            });
        });

        cols.push({
            title: 'TOTAL',
            field: 'total',
            width: 132,
            hozAlign: 'right',
            cssClass: 'sic-num',
            headerSort: false,
            formatter: function (cell) { return fmtNum(cell.getValue(), 2); }
        });

        return cols;
    }

    function renderTablaDetalle(detData) {
        tablaDet = destruirTabulator(tablaDet);
        var el = document.getElementById('tablaCostoDetalle');
        if (!el) { return; }

        detColsActual = (detData && detData.columnas) ? detData.columnas : [];
        detRowsActual = (detData && detData.filas_tabla) ? detData.filas_tabla : [];

        tablaDet = sicCrearTabla(el, {
            data: detRowsActual,
            columns: construirColsDetalle(detColsActual),
            pagination: false,
            height: '62vh',
            layout: 'fitData',
            placeholder: 'Presione Buscar para visualizar el Costo Detalle por operación.',
            rowFormatter: function (row) {
                var d = row.getData();
                var node = row.getElement();
                if (d._tipo === 'subtotal_det') { node.classList.add('sic-cp-row-subtotal-det'); }
                else if (d._tipo === 'total_det') { node.classList.add('sic-cp-row-total-general'); }
            }
        });

        $('#cntTabDet').text(detColsActual.length);
        $('#filtrar_producto_det').val('');
    }

    if ($('#tablaCostoDetalle').length) {
        renderTablaDetalle({ columnas: [], filas_tabla: [] });
    }

    // Filtro por Nro. OP en Costo Detalle (paridad exacta con #filtrar-producto-det de meta)
    $('#filtrar_producto_det').on('input', function () {
        if (!tablaDet) { return; }
        var q = String($(this).val() || '').toLowerCase().trim();

        if (q === '') {
            tablaDet.setColumns(construirColsDetalle(detColsActual));
            tablaDet.clearFilter();
            return;
        }

        var colsFiltradas = detColsActual.filter(function (c) {
            return String(c.nro_produccion || '').toLowerCase().indexOf(q) !== -1;
        });

        var colsDef = construirColsDetalle(colsFiltradas);
        // Ocultar columna TOTAL general cuando se filtra por OP (igual que en meta)
        colsDef = colsDef.filter(function (c) { return c.field !== 'total'; });
        tablaDet.setColumns(colsDef);

        if (colsFiltradas.length === 0) {
            tablaDet.setFilter(function () { return false; });
        } else {
            tablaDet.setFilter(function (rowData) {
                if (rowData._tipo === 'subtotal_det' || rowData._tipo === 'total_det') { return true; }
                return colsFiltradas.some(function (c) {
                    return Math.abs(Number(rowData[c.field] || 0)) > 0.001;
                });
            });
        }
    });

    // Redibujar Tabulator al cambiar de pestaña Bootstrap 5
    $('#tabsCostoProduccion button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
        var target = $(e.target).attr('data-bs-target');
        if (target === '#tabCostoProduccion' && tablaHoc) {
            tablaHoc.redraw(true);
        } else if (target === '#tabValidacionKardex') {
            tablasVal.forEach(function (t) { if (t) { t.redraw(true); } });
        } else if (target === '#tabCostoDetalle' && tablaDet) {
            tablaDet.redraw(true);
        }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // MODAL DESGLOSE MATEMÁTICO DE LOTE (CU)
    // ═══════════════════════════════════════════════════════════════════════
    function abrirModalLote(nroOp) {
        if (!modalEl) { return; }

        $('#lotePillOp').text('OP: ' + nroOp);
        $('#lotePillCodigo').text('Lote: …');
        $('#lotePillFecha').text('Fecha Emisión: …');
        $('#loteErrorBox').addClass('d-none').text('');
        $('#loteContenido').addClass('d-none');

        var modalInst = bootstrap.Modal.getOrCreateInstance(modalEl);
        modalInst.show();

        sicAjaxPost('/ajax-costo-produccion-lote', {
            _token: token(),
            idopcion: idopcion(),
            nro_produccion: nroOp
        }, {
            mensaje: 'Cargando desglose del lote ' + nroOp + '…',
            onSuccess: function (res) {
                if (!res || !res.success || !res.data) {
                    $('#loteErrorBox').removeClass('d-none').text((res && res.message) || 'No se encontraron datos del lote.');
                    return;
                }
                var d = res.data;
                $('#lotePillOp').text('OP: ' + (d.lote.nro_documento || nroOp));
                $('#lotePillCodigo').text('Lote: ' + (d.lote.cod_produccion || '—'));
                $('#lotePillFecha').text('Fecha Emisión: ' + (d.lote.fec_emision || '—'));
                $('#loteFactorFormula').text(
                    fmtNum(d.sum_cp, 2) + ' / ' + fmtNum(d.sum_ref, 2) + ' = ' + fmtNum(d.factor_prorrateo, 8)
                );
                $('#loteContenido').removeClass('d-none');

                tablasLote.p1 = destruirTabulator(tablasLote.p1);
                tablasLote.p2 = destruirTabulator(tablasLote.p2);
                tablasLote.p3 = destruirTabulator(tablasLote.p3);

                tablasLote.p1 = sicCrearTabla('#tablaLotePaso1', {
                    data: d.paso1 || [],
                    pagination: false,
                    height: 'auto',
                    layout: 'fitColumns',
                    columns: [
                        { title: 'Concepto', field: 'concepto', widthGrow: 1.2, headerSort: false },
                        { title: 'Detalle / Insumo / Servicio', field: 'detalle', widthGrow: 2, headerSort: false },
                        { title: 'Cantidad / Kg', field: 'can_kg', width: 125, hozAlign: 'right', cssClass: 'sic-num', headerSort: false, formatter: function (c) { var v = c.getValue(); return typeof v === 'number' ? fmtNum(v, 2) : (v || ''); } },
                        { title: 'Costo Unit. (S/.)', field: 'costo_unit', width: 135, hozAlign: 'right', cssClass: 'sic-num', headerSort: false, formatter: function (c) { var v = c.getValue(); return typeof v === 'number' ? fmtNum(v, 4) : (v || ''); } },
                        { title: 'Total (S/.)', field: 'total', width: 135, hozAlign: 'right', cssClass: 'sic-num', headerSort: false, formatter: function (c) { return fmtNum(c.getValue(), 2); } }
                    ],
                    rowFormatter: function (row) {
                        if (row.getData()._tipo === 'total') { row.getElement().classList.add('sic-cp-row-subtotal'); }
                    }
                });

                tablasLote.p2 = sicCrearTabla('#tablaLotePaso2', {
                    data: d.paso2 || [],
                    pagination: false,
                    height: 'auto',
                    layout: 'fitColumns',
                    columns: [
                        { title: 'Producto Producido', field: 'producto', widthGrow: 2.2, headerSort: false },
                        { title: 'Kilogramos Producidos (Kg)', field: 'kg_producidos', width: 180, hozAlign: 'right', cssClass: 'sic-num', headerSort: false, formatter: function (c) { return fmtNum(c.getValue(), 2); } },
                        { title: 'Precio de Referencia (S/.)', field: 'precio_ref', width: 180, hozAlign: 'right', cssClass: 'sic-num', headerSort: false, formatter: function (c) { return fmtNum(c.getValue(), 4); } },
                        { title: 'Valor de Venta Referencial (S/.)', field: 'valor_ref', width: 200, hozAlign: 'right', cssClass: 'sic-num', headerSort: false, formatter: function (c) { return fmtNum(c.getValue(), 2); } }
                    ],
                    rowFormatter: function (row) {
                        if (row.getData()._tipo === 'total') { row.getElement().classList.add('sic-cp-row-subtotal'); }
                    }
                });

                tablasLote.p3 = sicCrearTabla('#tablaLotePaso3', {
                    data: d.paso3 || [],
                    pagination: false,
                    height: 'auto',
                    layout: 'fitColumns',
                    columns: [
                        { title: 'Producto', field: 'producto', minWidth: 200, widthGrow: 1.8, headerSort: false },
                        { title: 'Valor Referencial (S/.)', field: 'valor_ref', width: 135, hozAlign: 'right', cssClass: 'sic-num', headerSort: false, formatter: function (c) { return fmtNum(c.getValue(), 2); } },
                        { title: 'Factor', field: 'factor', width: 115, hozAlign: 'right', cssClass: 'sic-num', headerSort: false, formatter: function (c) { return fmtNum(c.getValue(), 8); } },
                        { title: 'Costo Asignado (S/.)', field: 'costo_asignado', width: 140, hozAlign: 'right', cssClass: 'sic-num', headerSort: false, formatter: function (c) { return fmtNum(c.getValue(), 2); } },
                        { title: 'Kg Producidos', field: 'kg_producidos', width: 115, hozAlign: 'right', cssClass: 'sic-num', headerSort: false, formatter: function (c) { return fmtNum(c.getValue(), 2); } },
                        { title: 'Costo/Kg Prorr. (S/.)', field: 'costo_kg_prorr', width: 140, hozAlign: 'right', cssClass: 'sic-num', headerSort: false, formatter: function (c) { return fmtNum(c.getValue(), 4); } },
                        { title: 'Costo Envase (S/.)', field: 'costo_envase', width: 125, hozAlign: 'right', cssClass: 'sic-num', headerSort: false, formatter: function (c) { return fmtNum(c.getValue(), 4); } },
                        { title: 'Costo Unitario (CU) (S/.)', field: 'cu_final', width: 155, hozAlign: 'right', cssClass: 'sic-num sic-cp-cell-cu-final', headerSort: false, formatter: function (c) { return fmtNum(c.getValue(), 4); } }
                    ]
                });
            },
            onError: function (xhr) {
                var msg = (xhr && xhr.responseJSON && xhr.responseJSON.message) || ('No se pudo procesar la solicitud para el lote ' + nroOp + '.');
                $('#loteErrorBox').removeClass('d-none').text(msg);
            }
        });
    }

    // ═══════════════════════════════════════════════════════════════════════
    // ACCIÓN PRINCIPAL: BUSCAR (CARGA LAS 3 PESTAÑAS)
    // ═══════════════════════════════════════════════════════════════════════
    $root.on('click', '.btn-buscar-cp', function (e) {
        e.preventDefault();
        if (!validarFiltros()) { return; }

        sicAjaxPost('/ajax-costo-produccion', {
            _token: token(),
            idopcion: idopcion(),
            fechainicio: fechaIni(),
            fechafin: fechaFin(),
            cod_centro: codCentro(),
            cod_proceso: codProc(),
            tipo: 'HOC'
        }, {
            mensaje: 'Procesando Costos de Producción, Validación y Detalle…',
            btn: this,
            onSuccess: function (res) {
                if (!res || !res.success) {
                    Swal.fire({ icon: 'error', title: 'Error', text: (res && res.message) || 'No se pudo generar el reporte.', confirmButtonColor: '#1d3a6d' });
                    return;
                }
                ultimoPayload   = res;
                ultimaClaveFilt = claveFiltros();

                renderTablaHoc(res.hoc ? res.hoc.filas_resumen : []);
                renderValidacion(res.validacion || null);
                renderTablaDetalle(res.detalle || { columnas: [], filas_tabla: [] });

                sicToast('Reporte cargado correctamente');
            }
        });
    });

    // ═══════════════════════════════════════════════════════════════════════
    // EXPORTACIONES EXCEL .XLSX REAL CON EXCELJS (ESTILOS CORPORATIVOS SIC)
    // ═══════════════════════════════════════════════════════════════════════
    var BORDER_THIN = {
        top: { style: 'thin', color: { argb: 'FFE2E8F0' } },
        bottom: { style: 'thin', color: { argb: 'FFE2E8F0' } },
        left: { style: 'thin', color: { argb: 'FFE2E8F0' } },
        right: { style: 'thin', color: { argb: 'FFE2E8F0' } }
    };

    function estilizarHeader(row, bgArgb) {
        row.height = 25;
        row.eachCell(function (cell) {
            cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: bgArgb || 'FF1D3A6D' } };
            cell.alignment = { vertical: 'middle', horizontal: 'center' };
            cell.border = {
                top: { style: 'thin', color: { argb: 'FF0F254A' } },
                bottom: { style: 'medium', color: { argb: 'FFF59E0B' } },
                left: { style: 'thin', color: { argb: 'FF2E4E87' } },
                right: { style: 'thin', color: { argb: 'FF2E4E87' } }
            };
        });
    }

    function autoAjustarColumnas(ws, minW) {
        ws.columns.forEach(function (col) {
            var maxLen = minW || 12;
            col.eachCell({ includeEmpty: false }, function (cell) {
                var s = cell.value === null || cell.value === undefined ? '' : String(cell.value);
                if (s.length + 3 > maxLen) { maxLen = Math.min(s.length + 3, 52); }
            });
            col.width = maxLen;
        });
    }

    function descargarWorkbook(wb, nombreBase) {
        var limpio = String(nombreBase || 'Reporte_SIC').replace(/[^A-Za-z0-9_\-\.]/g, '_') + '.xlsx';
        return wb.xlsx.writeBuffer().then(function (buffer) {
            var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
            var url  = window.URL.createObjectURL(blob);
            var a    = document.createElement('a');
            a.href = url;
            a.download = limpio;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
            cerrarcargando();
            sicToast('Excel (.xlsx) generado correctamente');
        });
    }

    function generarExcelHoc(hocData, nombreBase) {
        var wb = new ExcelJS.Workbook();
        wb.creator = 'SIC - Sistema Integral Contable';

        // Hoja 1: Materia Prima - Consumo Maquila (14 columnas exactas de meta)
        var wsMp = wb.addWorksheet('Materia Prima - Consumo', { views: [{ state: 'frozen', ySplit: 1 }] });
        estilizarHeader(wsMp.addRow([
            'CONSUMO DEL KARDEX', 'MES', 'FECHA DE CONSUMO', 'NRO_PROCESO', 'OPERACION',
            'PRODUCTO', 'CENTRO', 'LOTE', 'ALMACÉN', 'FECHA HORA DE REGISTRO DE OPERACIÓN',
            'KG', 'COSTO', 'Cascarilla', 'COSTO TOTAL'
        ]));
        var totKg = 0, totCasc = 0, totCos = 0;
        (hocData.excel_mp || []).forEach(function (it) {
            totKg   += Number(it.KG || 0);
            totCasc += Number(it.CASCARILLA || 0);
            totCos  += Number(it.COSTO_TOTAL || 0);
            var r = wsMp.addRow([
                it.TIPO_KX || '', it.MES || '', it.FEC_EMISION || '', it.NRO_PROCESO || '', it.OPERACION || '',
                it.NOM_PRODUCTO || '', it.NOM_CENTRO || '', it.COD_LOTE || '', it.NOM_ALMACEN || '', it.FEC_USUARIO_CREADO || '',
                Number(it.KG || 0), Number(it.COSTO || 0), Number(it.CASCARILLA || 0), Number(it.COSTO_TOTAL || 0)
            ]);
            for (var c = 11; c <= 14; c++) { r.getCell(c).numFmt = '#,##0.0000'; }
            r.eachCell({ includeEmpty: true }, function (cell) { cell.border = BORDER_THIN; });
        });
        var rTotMp = wsMp.addRow(['', '', '', '', '', '', '', '', '', 'TOTAL', totKg, '', totCasc, totCos]);
        rTotMp.eachCell({ includeEmpty: true }, function (cell, colN) {
            cell.font = { bold: true };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFCCECFF' } };
            cell.border = BORDER_THIN;
            if (colN >= 11) { cell.numFmt = '#,##0.0000'; }
        });
        autoAjustarColumnas(wsMp, 14);

        // Hoja 2: Mano Obra (6 columnas exactas de meta)
        var wsMo = wb.addWorksheet('Mano Obra', { views: [{ state: 'frozen', ySplit: 1 }] });
        estilizarHeader(wsMo.addRow(['PERIODO', 'MES', 'TRABAJADOR', 'AREA', 'CARGO', 'SUELDO TOTAL']));
        var totMo = 0;
        (hocData.excel_mo || []).forEach(function (it) {
            totMo += Number(it.SUELDO_TOTAL || 0);
            var r = wsMo.addRow([it.PERIODO || '', it.MES || '', it.TRABAJADOR || '', it.AREA || '', it.CARGO || '', Number(it.SUELDO_TOTAL || 0)]);
            r.getCell(6).numFmt = '#,##0.0000';
            r.eachCell({ includeEmpty: true }, function (cell) { cell.border = BORDER_THIN; });
        });
        var rTotMo = wsMo.addRow(['', '', '', '', 'TOTAL', totMo]);
        rTotMo.eachCell({ includeEmpty: true }, function (cell, colN) {
            cell.font = { bold: true };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFCCECFF' } };
            cell.border = BORDER_THIN;
            if (colN === 6) { cell.numFmt = '#,##0.0000'; }
        });
        autoAjustarColumnas(wsMo, 14);

        // Hoja 3: Costos Indirectos (10 columnas exactas de meta)
        var wsCi = wb.addWorksheet('Costos Indirectos', { views: [{ state: 'frozen', ySplit: 1 }] });
        estilizarHeader(wsCi.addRow([
            'PROCESO', 'MES', 'FECHA EMISIÓN', 'SERIE', 'NÚMERO COMPROBANTE',
            'RUC PROVEEDOR', 'PROVEEDOR', 'CONCEPTO / SERVICIO', 'REFERENCIA', 'MONTO TOTAL (S/)'
        ]));
        var totCi = 0;
        (hocData.excel_ci || []).forEach(function (it) {
            totCi += Number(it.MONTO_TOTAL || 0);
            var r = wsCi.addRow([
                it.PROCESO || '', it.MES || '', it.FECHA_EMISION || '', it.SERIE || '', it.NUMERO_COMP || '',
                it.RUC_PROVEEDOR || '', it.PROVEEDOR || '', it.CONCEPTO || '', it.REFERENCIA || '', Number(it.MONTO_TOTAL || 0)
            ]);
            r.getCell(10).numFmt = '#,##0.0000';
            r.eachCell({ includeEmpty: true }, function (cell) { cell.border = BORDER_THIN; });
        });
        var rTotCi = wsCi.addRow(['', '', '', '', '', '', '', '', 'TOTAL', totCi]);
        rTotCi.eachCell({ includeEmpty: true }, function (cell, colN) {
            cell.font = { bold: true };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFCCECFF' } };
            cell.border = BORDER_THIN;
            if (colN === 10) { cell.numFmt = '#,##0.0000'; }
        });
        autoAjustarColumnas(wsCi, 14);

        // Hoja 4: Costo de Producción (matriz mensual)
        var wsRes = wb.addWorksheet('Costo de Producción', { views: [{ state: 'frozen', ySplit: 1, xSplit: 1 }] });
        estilizarHeader(wsRes.addRow(['Concepto'].concat(MESES.map(function (m) { return m + ' (S/.)'; })).concat(['Total (S/.)'])));
        (hocData.filas_resumen || []).forEach(function (it) {
            var vals = [it.concepto || ''];
            for (var m = 1; m <= 12; m++) { vals.push(it['m' + m] !== null ? Number(it['m' + m]) : ''); }
            vals.push(it.total !== null ? Number(it.total) : '');
            var r = wsRes.addRow(vals);
            r.eachCell({ includeEmpty: true }, function (cell, colN) {
                cell.border = BORDER_THIN;
                if (colN >= 2 && typeof cell.value === 'number') { cell.numFmt = '#,##0.00'; }
                if (it._tipo === 'seccion') {
                    cell.font = { bold: true, color: { argb: 'FF0F254A' } };
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFE2E8F0' } };
                } else if (it._tipo === 'subseccion') {
                    cell.font = { bold: true, color: { argb: 'FF475569' } };
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
                } else if (it._tipo === 'descuento') {
                    cell.font = { bold: true, color: { argb: 'FF991B1B' } };
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFEE2E2' } };
                } else if (it._tipo === 'subtotal') {
                    cell.font = { bold: true };
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFCBD5E1' } };
                } else if (it._tipo === 'total_general') {
                    cell.font = { bold: true, color: { argb: 'FFFFFFFF' } };
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1E293B' } };
                }
            });
        });
        autoAjustarColumnas(wsRes, 13);

        return descargarWorkbook(wb, nombreBase);
    }

    function generarExcelVal(valData, nombreBase) {
        var wb = new ExcelJS.Workbook();
        wb.creator = 'SIC - Sistema Integral Contable';

        function agregarHojaDual(titulo, rows, subVal) {
            var ws = wb.addWorksheet(titulo.substring(0, 31), { views: [{ state: 'frozen', ySplit: 1, xSplit: 1 }] });
            var hdr = ['Producto'];
            MESES.forEach(function (m) { hdr.push(m + ' Kg'); hdr.push(m + ' ' + subVal); });
            estilizarHeader(ws.addRow(hdr));
            (rows || []).forEach(function (r) {
                var vals = [r.producto || ''];
                for (var m = 1; m <= 12; m++) {
                    vals.push(r['kg_' + m] !== null && r['kg_' + m] !== undefined ? Number(r['kg_' + m]) : '-');
                    vals.push(Number(r['so_' + m] || 0));
                }
                var row = ws.addRow(vals);
                row.eachCell({ includeEmpty: true }, function (cell, c) {
                    cell.border = BORDER_THIN;
                    if (c >= 2 && typeof cell.value === 'number') { cell.numFmt = '#,##0.00'; }
                    if (r._tipo === 'total') {
                        cell.font = { bold: true };
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFCBD5E1' } };
                    }
                });
            });
            autoAjustarColumnas(ws, 12);
        }

        function agregarHojaSimple(titulo, rows, verde) {
            var ws = wb.addWorksheet(titulo.substring(0, 31), { views: [{ state: 'frozen', ySplit: 1, xSplit: 1 }] });
            estilizarHeader(ws.addRow(['Producto'].concat(MESES)), verde ? 'FF166534' : 'FF1D3A6D');
            (rows || []).forEach(function (r) {
                var vals = [r.producto || ''];
                for (var m = 1; m <= 12; m++) { vals.push(Number(r['m' + m] || 0)); }
                var row = ws.addRow(vals);
                row.eachCell({ includeEmpty: true }, function (cell, c) {
                    cell.border = BORDER_THIN;
                    if (c >= 2 && typeof cell.value === 'number') { cell.numFmt = '#,##0.00'; }
                    if (r._tipo === 'total') {
                        cell.font = { bold: true };
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFCBD5E1' } };
                    } else if (r._tipo === 'total_val') {
                        cell.font = { bold: true, color: { argb: 'FF166534' } };
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFBBF7D0' } };
                    }
                });
            });
            autoAjustarColumnas(ws, 12);
        }

        // Inventario Inicial
        var wsIni = wb.addWorksheet('Inv Inicial', { views: [{ state: 'frozen', ySplit: 1 }] });
        estilizarHeader(wsIni.addRow(['Producto', 'Cantidad (KG)', 'Valor (S/.)']));
        (valData.inventario_inicial || []).forEach(function (r) {
            var row = wsIni.addRow([r.producto || '', Number(r.kg || 0), Number(r.valor || 0)]);
            row.eachCell({ includeEmpty: true }, function (cell, c) {
                cell.border = BORDER_THIN;
                if (c >= 2) { cell.numFmt = '#,##0.00'; }
                if (r._tipo === 'total') {
                    cell.font = { bold: true };
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFCBD5E1' } };
                }
            });
        });
        autoAjustarColumnas(wsIni, 14);

        agregarHojaDual('1. Produccion', valData.produccion, 'S/.');
        agregarHojaDual('Ing Transf Local', valData.ingreso_transferencia, 'S/.');
        agregarHojaDual('Otros Ingresos', valData.otros_ingresos, 'S/.');
        agregarHojaDual('2. Vendidos', valData.vendidos, 'Costo');
        (valData.salidas_maquila || []).forEach(function (sal, idx) {
            agregarHojaSimple('Sal ' + (sal.proceso || ('P' + idx)), sal.rows, false);
        });
        agregarHojaDual('4. Inv Final', valData.inventario_final, 'S/.');
        agregarHojaSimple('Val 1 - Kardex', valData.validacion_kardex, true);
        agregarHojaSimple('Val 2 - Calculo', valData.validacion_calculo, true);

        return descargarWorkbook(wb, nombreBase);
    }

    function generarExcelDet(detData, nombreBase) {
        var wb = new ExcelJS.Workbook();
        wb.creator = 'SIC - Sistema Integral Contable';

        var ws = wb.addWorksheet('Costo Detalle', { views: [{ state: 'frozen', ySplit: 2, xSplit: 1 }] });
        var cols = detData.columnas || [];

        var rFec = ['Fecha'].concat(cols.map(function (c) { return c.fecha_fmt || '-'; })).concat(['TOTAL']);
        var rOp  = ['Detalle'].concat(cols.map(function (c) { return c.nro_produccion || '-'; })).concat(['']);
        estilizarHeader(ws.addRow(rFec), 'FF1D3A6D');
        estilizarHeader(ws.addRow(rOp), 'FF334155');

        (detData.filas_tabla || []).forEach(function (it) {
            var vals = [it.detalle || ''];
            cols.forEach(function (c) { vals.push(Number(it[c.field] || 0)); });
            vals.push(Number(it.total || 0));

            var r = ws.addRow(vals);
            r.eachCell({ includeEmpty: true }, function (cell, c) {
                cell.border = BORDER_THIN;
                if (c >= 2 && typeof cell.value === 'number') { cell.numFmt = '#,##0.00'; }
                if (it._tipo === 'subtotal_det') {
                    cell.font = { bold: true, color: { argb: 'FF854D0E' } };
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFEF9C3' } };
                } else if (it._tipo === 'total_det') {
                    cell.font = { bold: true, color: { argb: 'FFFFFFFF' } };
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1E293B' } };
                }
            });
        });
        autoAjustarColumnas(ws, 14);

        return descargarWorkbook(wb, nombreBase);
    }

    function generarExcelPlano(rows, nombreBase, hoja) {
        var wb = new ExcelJS.Workbook();
        wb.creator = 'SIC - Sistema Integral Contable';
        var ws = wb.addWorksheet((hoja || 'Produccion').substring(0, 31), { views: [{ state: 'frozen', ySplit: 1 }] });

        if (!rows || !rows.length) {
            ws.addRow(['No hay datos para mostrar']);
            return descargarWorkbook(wb, nombreBase);
        }

        var keys = Object.keys(rows[0]);
        estilizarHeader(ws.addRow(keys));
        rows.forEach(function (it) {
            var vals = keys.map(function (k) {
                var v = it[k];
                return (v === null || v === undefined) ? '' : v;
            });
            var r = ws.addRow(vals);
            r.eachCell({ includeEmpty: true }, function (cell) { cell.border = BORDER_THIN; });
        });
        autoAjustarColumnas(ws, 13);

        return descargarWorkbook(wb, nombreBase);
    }

    // Botones de exportación .xlsx (HOC, VAL, DET, LIN, LIH, VER, VEH)
    $root.on('click', '.btn-exportar-cp', function (e) {
        e.preventDefault();
        if (!validarFiltros()) { return; }

        var tipo = $(this).data('tipo');
        if (typeof ExcelJS === 'undefined') {
            sicToast('ExcelJS no está disponible', 'error');
            return;
        }

        // Si ya tenemos datos vigentes en memoria para HOC/VAL/DET, exportar directo sin re-consultar BD
        if (ultimoPayload && ultimaClaveFilt === claveFiltros() && (tipo === 'HOC' || tipo === 'VAL' || tipo === 'DET')) {
            var m = ultimoPayload.meta || {};
            var sufijo = (m.proceso || codProc()) + '_' + (m.empresa_centro || '') + '_' + (m.fecha_inicio || fechaIni()) + '_al_' + (m.fecha_fin || fechaFin());
            abrircargando('Generando archivo Excel (.xlsx)…');
            setTimeout(function () {
                if (tipo === 'HOC')      { generarExcelHoc(ultimoPayload.hoc, 'DETERMINACION_COSTO_PRODUCCION_' + sufijo); }
                else if (tipo === 'VAL') { generarExcelVal(ultimoPayload.validacion, 'VALIDACIONES_COSTO_' + sufijo); }
                else if (tipo === 'DET') { generarExcelDet(ultimoPayload.detalle, 'COSTO_PRODUCCION_DETALLADO_' + sufijo); }
            }, 80);
            return;
        }

        sicAjaxPost('/ajax-exportar-costo-produccion', {
            _token: token(),
            idopcion: idopcion(),
            fechainicio: fechaIni(),
            fechafin: fechaFin(),
            cod_centro: codCentro(),
            cod_proceso: codProc(),
            tipo: tipo
        }, {
            mensaje: 'Preparando exportación Excel (.xlsx)…',
            btn: this,
            onSuccess: function (res) {
                if (!res || !res.success) {
                    Swal.fire({ icon: 'error', title: 'Error', text: (res && res.message) || 'No se pudo exportar.', confirmButtonColor: '#1d3a6d' });
                    return;
                }
                abrircargando('Generando archivo Excel (.xlsx)…');
                setTimeout(function () {
                    if (tipo === 'HOC')      { generarExcelHoc(res.data, res.archivo); }
                    else if (tipo === 'VAL') { generarExcelVal(res.data, res.archivo); }
                    else if (tipo === 'DET') { generarExcelDet(res.data, res.archivo); }
                    else                     { generarExcelPlano(res.data, res.archivo, 'Produccion'); }
                }, 80);
            }
        });
    });

    // Descarga respaldo servidor para modos CU / PRT (regla Chiclayo incluida)
    $root.on('click', '.btn-descargar-respaldo', function (e) {
        e.preventDefault();
        if (!validarFiltros()) { return; }

        var tipo   = $(this).data('tipo');
        var centro = codCentro();
        var proc   = codProc();

        if (tipo === 'PRT' && proc === 'NIN') {
            Swal.fire({ icon: 'warning', title: 'Proceso requerido', text: 'Seleccione un proceso válido.', confirmButtonColor: '#1d3a6d' });
            return;
        }

        if (centro === 'CEN0000000000001') {
            if (proc === 'TRANSITO') { proc = 'TRANSITO_CHICLAYO'; }
            else if (proc === 'TEMPORAL') { proc = 'TEMPORAL_CHICLAYO'; }
        }

        var base = (window.baseUrl || '').replace(/\/$/, '');
        var url  = base + '/descargar-kardex-cascara/' +
            encodeURIComponent(fechaIni()) + '/' +
            encodeURIComponent(fechaFin()) + '/' +
            encodeURIComponent(codEmpr()) + '/' +
            encodeURIComponent(centro) + '/' +
            encodeURIComponent(tipo) + '/' +
            encodeURIComponent(proc);

        window.open(url, '_blank');
    });
});
