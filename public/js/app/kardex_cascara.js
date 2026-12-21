/* =========================================================================
   Opción: Kardex de Existencias / Cáscara (gestion-kardex-cascara)
   Migrado desde meta (ReporteContabilidadController + KardexMatAuxiliaresTraits)
   Respeta exactamente las 20 columnas de Kardex (DATOS / PRODUCCION / SALIDAS /
   INVENTARIO), hojas de Resumen (SOLES / KG / PT con semaforización BD),
   35 columnas de Materiales Auxiliares y reportes LIN/LIH/VER/VEH.
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#kardexcascara');
    if (!$root.length) { return; }

    var $form = $('#formKardexCascara');
    var MESES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    // Estado en memoria
    var ultimoModo      = null;
    var ultimoPayload   = null;
    var ultimaClaveFilt = null;
    var productosActual = [];

    // Instancias Tabulator
    var tablaMov      = null;
    var tablaResSoles = null;
    var tablaResKg    = null;
    var tablaMatAux   = null;

    // Inicializar Select2 estándar SIC
    sicInitSelect2($root);

    function token()     { return $('#token').val(); }
    function idopcion()  { return $('#idopcion').val(); }
    function fechaIni()  { return $('#fechainicio').val(); }
    function fechaFin()  { return $('#fechafin').val(); }
    function codCentro() { return $('#cod_centro').val(); }
    function codProc()   { return $('#cod_proceso').val(); }

    function claveFiltros() {
        return [fechaIni(), fechaFin(), codCentro(), codProc()].join('|');
    }

    function fmtNum(v, dec) {
        if (v === null || v === undefined || v === '') { return ''; }
        var n = Number(v);
        if (isNaN(n)) { return String(v); }
        var d = dec === undefined ? 4 : dec;
        return n.toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d });
    }

    function destruirTabulator(inst) {
        if (inst && typeof inst.destroy === 'function') {
            try { inst.destroy(); } catch (e) { /* noop */ }
        }
        return null;
    }

    function validarFiltros(requiereTipoValido) {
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
        if (requiereTipoValido && codProc() === 'NIN') {
            Swal.fire({
                icon: 'warning',
                title: 'Tipo Kardex requerido',
                text: 'Seleccione un Tipo Kardex distinto de NINGUNO.',
                confirmButtonColor: '#1d3a6d'
            });
            return false;
        }
        return true;
    }

    // ═══════════════════════════════════════════════════════════════════════
    // COLUMNAS TABULATOR — 20 COLUMNAS EXACTAS DE KARDEX DE META
    // ═══════════════════════════════════════════════════════════════════════
    function colsMovimientosKardex() {
        return [
            {
                title: 'DATOS',
                columns: [
                    { title: 'MES', field: 'MES', width: 95, headerFilter: 'input', headerFilterPlaceholder: 'Mes…' },
                    { title: 'FECHA', field: 'FECHA', width: 105, headerFilter: 'input', headerFilterPlaceholder: 'Fecha…' },
                    { title: 'CENTRO', field: 'CENTRO', width: 120, headerFilter: 'input', headerFilterPlaceholder: 'Centro…' },
                    { title: 'DOCUMENTO', field: 'DOCUMENTO', width: 135, headerFilter: 'input', headerFilterPlaceholder: 'Doc…' },
                    { title: 'N PROCESO', field: 'N_PROCESO', width: 135, headerFilter: 'input', headerFilterPlaceholder: 'N° Proc…' },
                    { title: 'OPERACION', field: 'OPERACION', minWidth: 210, headerFilter: 'input', headerFilterPlaceholder: 'Operación…' },
                    { title: 'PRODUCTO', field: 'PRODUCTO', minWidth: 220 },
                    { title: 'LOTE', field: 'LOTE', width: 130, headerFilter: 'input', headerFilterPlaceholder: 'Lote…' },
                    { title: 'ORDEN COMPRA', field: 'ORDEN_COMPRA', width: 140 },
                    { title: 'RUC', field: 'RUC', width: 125 },
                    { title: 'CLIENTE', field: 'CLIENTE', minWidth: 200, headerFilter: 'input', headerFilterPlaceholder: 'Cliente…' }
                ]
            },
            {
                title: 'PRODUCCION',
                columns: [
                    { title: 'CANTIDAD', field: 'ENT_CANT', width: 118, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 4); } },
                    { title: 'COSTO UNITARIO', field: 'ENT_CU', width: 128, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 6); } },
                    { title: 'COSTO TOTAL', field: 'ENT_TOT', width: 128, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 4); } }
                ]
            },
            {
                title: 'SALIDAS',
                columns: [
                    { title: 'CANTIDAD', field: 'SAL_CANT', width: 118, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 4); } },
                    { title: 'COSTO UNITARIO', field: 'SAL_CU', width: 128, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 6); } },
                    { title: 'COSTO TOTAL', field: 'SAL_TOT', width: 128, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 4); } }
                ]
            },
            {
                title: 'INVENTARIO',
                columns: [
                    { title: 'CANTIDAD', field: 'INV_CANT', width: 122, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 4); } },
                    { title: 'COSTO UNITARIO', field: 'INV_CU', width: 132, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 6); } },
                    { title: 'COSTO TOTAL', field: 'INV_TOT', width: 132, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 4); } }
                ]
            }
        ];
    }

    function colsResumenMensual(etiquetaProducto) {
        var cols = [
            { title: 'Concepto', field: 'concepto', minWidth: 250, width: 270, frozen: true, headerSort: false },
            { title: etiquetaProducto || 'Producto', field: 'producto', minWidth: 220, width: 240, headerSort: false }
        ];

        MESES.forEach(function (mes, idx) {
            var field = 'm' + (idx + 1);
            cols.push({
                title: mes,
                field: field,
                width: 122,
                hozAlign: 'right',
                cssClass: 'sic-num',
                headerSort: false,
                formatter: function (cell) {
                    var row = cell.getRow().getData();
                    var el  = cell.getElement();
                    el.classList.remove('sic-kc-cell-ok', 'sic-kc-cell-error');
                    el.removeAttribute('title');

                    if ((row._tipo === 'if_saldo' || row._tipo === 'saldo_db') && row._estados && row._estados[field]) {
                        var est = row._estados[field];
                        var tip = (row._tooltips && row._tooltips[field]) || '';
                        if (est === 'ok')         { el.classList.add('sic-kc-cell-ok'); }
                        else if (est === 'error') { el.classList.add('sic-kc-cell-error'); }
                        if (tip) { el.setAttribute('title', tip); }
                    }

                    var v = cell.getValue();
                    return (v === null || v === undefined) ? '-' : fmtNum(v, 4);
                }
            });
        });

        return cols;
    }

    function colsMatAuxiliares() {
        var cols = [
            { title: 'OBSERVACIÓN', field: 'OBSERVACION', width: 120, headerFilter: 'input', headerFilterPlaceholder: 'Obs…' },
            { title: 'CENTRO', field: 'CENTRO', width: 130, headerFilter: 'input', headerFilterPlaceholder: 'Centro…' },
            { title: 'FECHA', field: 'FECHA', width: 105 },
            { title: 'GLOSA', field: 'GLOSA', width: 120 },
            { title: 'NRO DOCUMENTO', field: 'NRO_DOCUMENTO', width: 145, headerFilter: 'input', headerFilterPlaceholder: 'Doc…' },
            { title: 'NOMBRE REF', field: 'NOMBRE_REF', minWidth: 220, headerFilter: 'input', headerFilterPlaceholder: 'Producto…' },
            { title: 'RUC', field: 'RUC', width: 125 },
            { title: 'DESCRIPCIÓN', field: 'DESCRIPCION', minWidth: 220, headerFilter: 'input', headerFilterPlaceholder: 'Proveedor…' },
            {
                title: 'Ingresos',
                columns: [
                    { title: 'Cantidad', field: 'ING_CANT', width: 110, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 4); } },
                    { title: 'Costo', field: 'ING_COSTO', width: 110, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 4); } },
                    { title: 'Entrada', field: 'ING_ENTRADA', width: 118, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 4); } }
                ]
            }
        ];

        MESES.forEach(function (mes, idx) {
            var m = idx + 1;
            cols.push({
                title: mes.toUpperCase(),
                columns: [
                    { title: 'Cantidad', field: 'cant_' + m, width: 102, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 4); } },
                    { title: 'Costo', field: 'costo_' + m, width: 108, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 4); } }
                ]
            });
        });

        return cols;
    }

    // ═══════════════════════════════════════════════════════════════════════
    // RENDERIZADO DE TABLAS TABULATOR
    // ═══════════════════════════════════════════════════════════════════════
    function renderTablaMovimientos(filas) {
        tablaMov = destruirTabulator(tablaMov);
        tablaMov = sicCrearTabla('#tablaKcMovimientos', {
            data: filas || [],
            columns: colsMovimientosKardex(),
            pagination: true,
            paginationSize: 100,
            paginationSizeSelector: [50, 100, 250, 500, true],
            height: '60vh',
            layout: 'fitData',
            placeholder: 'Presione Buscar para visualizar los movimientos de Kardex.',
            rowFormatter: function (row) {
                if (row.getData()._tipo === 'apertura') {
                    row.getElement().classList.add('sic-kc-row-apertura');
                }
            }
        });
    }

    function renderTablaResumen(selector, filas, etiquetaProd) {
        return sicCrearTabla(selector, {
            data: filas || [],
            columns: colsResumenMensual(etiquetaProd),
            pagination: false,
            height: '62vh',
            layout: 'fitData',
            placeholder: 'No hay registros de resumen para mostrar.',
            rowFormatter: function (row) {
                var t    = row.getData()._tipo;
                var node = row.getElement();
                if (t === 'seccion')       { node.classList.add('sic-cp-row-seccion'); }
                else if (t === 'if_saldo') { node.classList.add('sic-kc-row-if'); }
                else if (t === 'saldo_db') { node.classList.add('sic-kc-row-saldo'); }
            }
        });
    }

    function mostrarProductoSeleccionado(idx) {
        var prod = productosActual[idx];
        if (!prod) {
            renderTablaMovimientos([]);
            return;
        }
        renderTablaMovimientos(prod.filas || []);
        var ult = (prod.filas && prod.filas.length) ? prod.filas[prod.filas.length - 1] : null;
        $('#infoResumenProducto').html(
            '<i class="ri-information-line"></i>' +
            '<span><strong>' + $('<span>').text(prod.nom_producto).html() + '</strong> — ' +
            prod.total_movs + ' movs | Saldo final: <strong>' + fmtNum(ult ? ult.INV_CANT : 0, 4) +
            '</strong> kg | Valor: <strong>S/. ' + fmtNum(ult ? ult.INV_TOT : 0, 4) + '</strong></span>'
        );
    }

    function renderKardexCompleto(data) {
        $('#bloqueVistaMatAux').addClass('d-none');
        $('#bloqueVistaKardex').removeClass('d-none');

        productosActual = data.productos || [];
        $('#cntKcProductos').text(productosActual.length);

        var $sel = $('#selectProductoKc');
        if ($sel.hasClass('select2-hidden-accessible')) { $sel.select2('destroy'); }
        $sel.empty();
        productosActual.forEach(function (p, idx) {
            $sel.append($('<option>').val(idx).text(p.nom_producto + ' (' + p.total_movs + ' movs)'));
        });

        if (productosActual.length > 0) {
            $('#barraSelectorProducto').removeClass('d-none');
            sicInitSelect2($('#barraSelectorProducto'));
            mostrarProductoSeleccionado(0);
        } else {
            $('#barraSelectorProducto').addClass('d-none');
            renderTablaMovimientos([]);
        }

        tablaResSoles = destruirTabulator(tablaResSoles);
        tablaResKg    = destruirTabulator(tablaResKg);

        if (data.es_cascara) {
            $('#lblTabResSoles').text('Resumen SOLES');
            $('#navTabResKg').removeClass('d-none');
            tablaResSoles = renderTablaResumen('#tablaKcResumenSoles', data.resumen_soles || [], 'Variedad');
            tablaResKg    = renderTablaResumen('#tablaKcResumenKg', data.resumen_kg || [], 'Variedad');
            $('#cntKcResSoles').text(productosActual.length);
            $('#cntKcResKg').text(productosActual.length);
        } else {
            $('#lblTabResSoles').text('Resumen PT (SOLES)');
            $('#navTabResKg').addClass('d-none');
            tablaResSoles = renderTablaResumen('#tablaKcResumenSoles', data.resumen_pt || [], 'Producto');
            $('#cntKcResSoles').text(productosActual.length);
            $('#cntKcResKg').text(0);
        }

        $('#filtro_resumen_soles').val('');
        $('#filtro_resumen_kg').val('');
    }

    function renderMatAuxCompleto(data) {
        $('#bloqueVistaKardex').addClass('d-none');
        $('#bloqueVistaMatAux').removeClass('d-none');

        tablaMatAux = destruirTabulator(tablaMatAux);
        var filas = (data && data.filas) ? data.filas : [];
        $('#cntKcMatAux').text(filas.length);

        tablaMatAux = sicCrearTabla('#tablaKcMatAux', {
            data: filas,
            columns: colsMatAuxiliares(),
            pagination: true,
            paginationSize: 50,
            paginationSizeSelector: [25, 50, 100, 250, true],
            height: '62vh',
            layout: 'fitData',
            placeholder: 'No se encontraron registros de Materiales Auxiliares para el año seleccionado.'
        });
    }

    // Tabla vacía inicial
    renderTablaMovimientos([]);

    // Cambio de producto en selector
    $('#selectProductoKc').on('change', function () {
        var idx = parseInt($(this).val(), 10);
        if (!isNaN(idx)) { mostrarProductoSeleccionado(idx); }
    });

    // Filtros de texto en resúmenes
    $('#filtro_resumen_soles').on('input', function () {
        if (!tablaResSoles) { return; }
        var q = String($(this).val() || '').toLowerCase().trim();
        if (q === '') { tablaResSoles.clearFilter(); }
        else {
            tablaResSoles.setFilter(function (d) {
                return String(d.producto || '').toLowerCase().indexOf(q) !== -1 ||
                       String(d.concepto || '').toLowerCase().indexOf(q) !== -1;
            });
        }
    });

    $('#filtro_resumen_kg').on('input', function () {
        if (!tablaResKg) { return; }
        var q = String($(this).val() || '').toLowerCase().trim();
        if (q === '') { tablaResKg.clearFilter(); }
        else {
            tablaResKg.setFilter(function (d) {
                return String(d.producto || '').toLowerCase().indexOf(q) !== -1 ||
                       String(d.concepto || '').toLowerCase().indexOf(q) !== -1;
            });
        }
    });

    // Redibujar Tabulator al cambiar de pestaña Bootstrap 5
    $('#tabsKardexCascara button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
        var target = $(e.target).attr('data-bs-target');
        if (target === '#tabKcMovimientos' && tablaMov)          { tablaMov.redraw(true); }
        else if (target === '#tabKcResumenSoles' && tablaResSoles) { tablaResSoles.redraw(true); }
        else if (target === '#tabKcResumenKg' && tablaResKg)     { tablaResKg.redraw(true); }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // ACCIÓN BUSCAR
    // ═══════════════════════════════════════════════════════════════════════
    $root.on('click', '.btn-buscar-kc', function (e) {
        e.preventDefault();
        if (!validarFiltros(true)) { return; }

        sicAjaxPost('/ajax-kardex-cascara', {
            _token: token(),
            idopcion: idopcion(),
            fechainicio: fechaIni(),
            fechafin: fechaFin(),
            cod_centro: codCentro(),
            cod_proceso: codProc()
        }, {
            mensaje: 'Consultando Kardex de Existencias…',
            btn: this,
            onSuccess: function (res) {
                if (!res || !res.success) {
                    Swal.fire({ icon: 'warning', title: 'Sin datos', text: (res && res.message) || 'No hay datos para mostrar.', confirmButtonColor: '#1d3a6d' });
                    return;
                }
                ultimoModo      = res.modo;
                ultimoPayload   = res.data;
                ultimaClaveFilt = claveFiltros();

                if (res.modo === 'MAT_AUX') {
                    renderMatAuxCompleto(res.data);
                } else {
                    renderKardexCompleto(res.data);
                }
                sicToast(res.message || 'Kardex cargado correctamente');
            }
        });
    });

    // ═══════════════════════════════════════════════════════════════════════
    // EXPORTACIONES EXCEL .XLSX REAL CON EXCELJS (MULTI-HOJA)
    // ═══════════════════════════════════════════════════════════════════════
    var BORDER_THIN = {
        top: { style: 'thin', color: { argb: 'FFE2E8F0' } },
        bottom: { style: 'thin', color: { argb: 'FFE2E8F0' } },
        left: { style: 'thin', color: { argb: 'FFE2E8F0' } },
        right: { style: 'thin', color: { argb: 'FFE2E8F0' } }
    };

    function estilizarHeader(row, bgArgb) {
        row.height = 24;
        row.eachCell(function (cell) {
            cell.font = { name: 'Calibri', size: 10.5, bold: true, color: { argb: 'FFFFFFFF' } };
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

    function autoAjustar(ws, minW) {
        ws.columns.forEach(function (col) {
            var maxLen = minW || 12;
            col.eachCell({ includeEmpty: false }, function (cell) {
                var s = cell.value === null || cell.value === undefined ? '' : String(cell.value);
                if (s.length + 3 > maxLen) { maxLen = Math.min(s.length + 3, 46); }
            });
            col.width = maxLen;
        });
    }

    function nombreHojaUnico(wb, base) {
        var clean = String(base || 'Hoja').replace(/[\*\/\\\?\[\]:]/g, '%').trim() || 'Hoja';
        var cand  = clean.substring(0, 31);
        var n     = 1;
        while (wb.getWorksheet(cand)) {
            var suf = '_' + n;
            cand = clean.substring(0, 31 - suf.length) + suf;
            n++;
        }
        return cand;
    }

    function descargarWorkbook(wb, nombreBase) {
        var limpio = String(nombreBase || 'Kardex_Existencias').replace(/[^A-Za-z0-9_\-\.]/g, '_') + '.xlsx';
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

    function agregarHojaResumenExcel(wb, tituloHoja, filas, etiquetaProd) {
        var ws = wb.addWorksheet(nombreHojaUnico(wb, tituloHoja), { views: [{ state: 'frozen', ySplit: 1, xSplit: 2 }] });
        estilizarHeader(ws.addRow(['Concepto', etiquetaProd || 'Producto'].concat(MESES)));

        (filas || []).forEach(function (r) {
            var vals = [r.concepto || '', r.producto || ''];
            for (var m = 1; m <= 12; m++) {
                var v = r['m' + m];
                vals.push((v === null || v === undefined) ? '-' : Number(v));
            }
            var row = ws.addRow(vals);
            row.eachCell({ includeEmpty: true }, function (cell, c) {
                cell.border = BORDER_THIN;
                if (c >= 3 && typeof cell.value === 'number') { cell.numFmt = '#,##0.0000'; }

                if (r._tipo === 'seccion') {
                    cell.font = { bold: true, color: { argb: 'FF0F254A' } };
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFD9E1F2' } };
                } else if (r._tipo === 'if_saldo' || r._tipo === 'saldo_db') {
                    cell.font = { bold: true };
                    if (c >= 3 && r._estados) {
                        var est = r._estados['m' + (c - 2)];
                        if (est === 'ok') {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFC6EFCE' } };
                            cell.font = { bold: true, color: { argb: 'FF006100' } };
                        } else if (est === 'error') {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFFC7CE' } };
                            cell.font = { bold: true, color: { argb: 'FF9C0006' } };
                        }
                    }
                }
            });
        });

        autoAjustar(ws, 13);
    }

    function generarExcelKardex(data, nombreBase) {
        var wb = new ExcelJS.Workbook();
        wb.creator = 'SIC - Sistema Integral Contable';

        (data.productos || []).forEach(function (prod) {
            var ws = wb.addWorksheet(nombreHojaUnico(wb, prod.hoja || prod.nom_producto), {
                views: [{ state: 'frozen', ySplit: 2 }]
            });

            // Fila 1: grupos exactos de meta
            var r1 = ws.addRow([
                'DATOS', '', '', '', '', '', '', '', '', '', '',
                'PRODUCCION', '', '',
                'SALIDAS', '', '',
                'INVENTARIO', '', ''
            ]);
            ws.mergeCells('A1:K1');
            ws.mergeCells('L1:N1');
            ws.mergeCells('O1:Q1');
            ws.mergeCells('R1:T1');
            estilizarHeader(r1, 'FF0F254A');

            // Fila 2: 20 columnas exactas de meta
            var r2 = ws.addRow([
                'MES', 'FECHA', 'CENTRO', 'DOCUMENTO', 'N PROCESO', 'OPERACION', 'PRODUCTO',
                'LOTE', 'ORDEN COMPRA', 'RUC', 'CLIENTE',
                'CANTIDAD', 'COSTO UNITARIO', 'COSTO TOTAL',
                'CANTIDAD', 'COSTO UNITARIO', 'COSTO TOTAL',
                'CANTIDAD', 'COSTO UNITARIO', 'COSTO TOTAL'
            ]);
            estilizarHeader(r2, 'FF1D3A6D');

            (prod.filas || []).forEach(function (f) {
                var row = ws.addRow([
                    f.MES || '', f.FECHA || '', f.CENTRO || '', f.DOCUMENTO || '', f.N_PROCESO || '',
                    f.OPERACION || '', f.PRODUCTO || '', f.LOTE || '', f.ORDEN_COMPRA || '', f.RUC || '', f.CLIENTE || '',
                    f.ENT_CANT !== null && f.ENT_CANT !== undefined ? Number(f.ENT_CANT) : '',
                    f.ENT_CU   !== null && f.ENT_CU   !== undefined ? Number(f.ENT_CU)   : '',
                    f.ENT_TOT  !== null && f.ENT_TOT  !== undefined ? Number(f.ENT_TOT)  : '',
                    f.SAL_CANT !== null && f.SAL_CANT !== undefined ? Number(f.SAL_CANT) : '',
                    f.SAL_CU   !== null && f.SAL_CU   !== undefined ? Number(f.SAL_CU)   : '',
                    f.SAL_TOT  !== null && f.SAL_TOT  !== undefined ? Number(f.SAL_TOT)  : '',
                    Number(f.INV_CANT || 0),
                    Number(f.INV_CU   || 0),
                    Number(f.INV_TOT  || 0)
                ]);
                row.eachCell({ includeEmpty: true }, function (cell, c) {
                    cell.border = BORDER_THIN;
                    if (c >= 12 && typeof cell.value === 'number') {
                        cell.numFmt = (c === 13 || c === 16 || c === 19) ? '#,##0.000000' : '#,##0.0000';
                    }
                    if (f._tipo === 'apertura') {
                        cell.font = { bold: true, color: { argb: 'FF1E3A8A' } };
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFEFF6FF' } };
                    }
                });
            });

            autoAjustar(ws, 13);
        });

        // Hojas resumen al final (idénticas a meta)
        if (data.es_cascara) {
            agregarHojaResumenExcel(wb, 'SOLES', data.resumen_soles, 'Variedad');
            agregarHojaResumenExcel(wb, 'KG', data.resumen_kg, 'Variedad');
        } else {
            agregarHojaResumenExcel(wb, 'RESUMEN', data.resumen_pt, 'Producto');
        }

        return descargarWorkbook(wb, nombreBase || data.archivo);
    }

    function generarExcelMatAux(data, nombreBase) {
        var wb = new ExcelJS.Workbook();
        wb.creator = 'SIC - Sistema Integral Contable';

        var ws = wb.addWorksheet('Datos', { views: [{ state: 'frozen', ySplit: 2 }] });
        var r1Vals = ['', '', '', '', '', '', '', '', 'Ingresos', '', ''];
        var r2Vals = ['OBSERVACIÓN', 'CENTRO', 'FECHA', 'GLOSA', 'NRO DOCUMENTO', 'NOMBRE REF', 'RUC', 'DESCRIPCIÓN', 'Cantidad', 'Costo', 'Entrada'];

        MESES.forEach(function (m) {
            r1Vals.push(m.toUpperCase(), '');
            r2Vals.push('Cantidad', 'Costo');
        });

        var r1 = ws.addRow(r1Vals);
        ws.mergeCells(1, 9, 1, 11);
        for (var i = 0; i < 12; i++) {
            ws.mergeCells(1, 12 + i * 2, 1, 13 + i * 2);
        }
        estilizarHeader(r1, 'FF0F254A');
        estilizarHeader(ws.addRow(r2Vals), 'FF1D3A6D');

        (data.filas || []).forEach(function (it) {
            var vals = [
                it.OBSERVACION || '', it.CENTRO || '', it.FECHA || '', it.GLOSA || '',
                it.NRO_DOCUMENTO || '', it.NOMBRE_REF || '', it.RUC || '', it.DESCRIPCION || '',
                Number(it.ING_CANT || 0), Number(it.ING_COSTO || 0), Number(it.ING_ENTRADA || 0)
            ];
            for (var m = 1; m <= 12; m++) {
                vals.push(it['cant_' + m] !== null && it['cant_' + m] !== undefined ? Number(it['cant_' + m]) : '');
                vals.push(it['costo_' + m] !== null && it['costo_' + m] !== undefined ? Number(it['costo_' + m]) : '');
            }
            var row = ws.addRow(vals);
            row.eachCell({ includeEmpty: true }, function (cell, c) {
                cell.border = BORDER_THIN;
                if (c >= 9 && typeof cell.value === 'number') { cell.numFmt = '#,##0.0000'; }
            });
        });

        autoAjustar(ws, 12);
        return descargarWorkbook(wb, nombreBase || data.archivo);
    }

    function generarExcelPlano(rows, nombreBase) {
        var wb = new ExcelJS.Workbook();
        wb.creator = 'SIC - Sistema Integral Contable';
        var ws = wb.addWorksheet('Produccion', { views: [{ state: 'frozen', ySplit: 1 }] });

        if (!rows || !rows.length) {
            ws.addRow(['No hay datos para mostrar']);
            return descargarWorkbook(wb, nombreBase);
        }

        var keys = Object.keys(rows[0]);
        estilizarHeader(ws.addRow(keys));
        rows.forEach(function (it) {
            var vals = keys.map(function (k) { return (it[k] === null || it[k] === undefined) ? '' : it[k]; });
            var row  = ws.addRow(vals);
            row.eachCell({ includeEmpty: true }, function (cell) { cell.border = BORDER_THIN; });
        });
        autoAjustar(ws, 13);

        return descargarWorkbook(wb, nombreBase);
    }

    // Botones de exportación .xlsx (PRT, LIN, LIH, VER, VEH)
    $root.on('click', '.btn-exportar-kc', function (e) {
        e.preventDefault();
        var tipo = $(this).data('tipo');
        if (!validarFiltros(tipo === 'PRT')) { return; }

        if (typeof ExcelJS === 'undefined') {
            sicToast('ExcelJS no está disponible', 'error');
            return;
        }

        // Reutilizar datos en memoria si los filtros no han cambiado
        if (tipo === 'PRT' && ultimoPayload && ultimaClaveFilt === claveFiltros()) {
            abrircargando('Generando archivo Excel (.xlsx)…');
            setTimeout(function () {
                if (ultimoModo === 'MAT_AUX') { generarExcelMatAux(ultimoPayload, ultimoPayload.archivo); }
                else                          { generarExcelKardex(ultimoPayload, ultimoPayload.archivo); }
            }, 80);
            return;
        }

        sicAjaxPost('/ajax-exportar-kardex-cascara', {
            _token: token(),
            idopcion: idopcion(),
            fechainicio: fechaIni(),
            fechafin: fechaFin(),
            cod_centro: codCentro(),
            cod_proceso: codProc(),
            tipo: tipo
        }, {
            mensaje: 'Preparando archivo Excel (.xlsx)…',
            btn: this,
            onSuccess: function (res) {
                if (!res || !res.success) {
                    Swal.fire({ icon: 'warning', title: 'Atención', text: (res && res.message) || 'No se pudo exportar.', confirmButtonColor: '#1d3a6d' });
                    return;
                }
                abrircargando('Generando archivo Excel (.xlsx)…');
                setTimeout(function () {
                    if (res.modo === 'MAT_AUX')     { generarExcelMatAux(res.data, res.archivo); }
                    else if (res.modo === 'KARDEX') { generarExcelKardex(res.data, res.archivo); }
                    else                            { generarExcelPlano(res.data, res.archivo); }
                }, 80);
            }
        });
    });
});
