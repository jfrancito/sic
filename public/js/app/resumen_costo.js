/* =========================================================================
   Opción: Resumen / Ecuación Costo Venta / Comparación (gestion-resumen-costo)
   Migrado desde meta (ResumenCostoProduccionTraits, EcuacionCostoVentaTraits,
   ComparacionCostoProduccionTraits y asiento.js)
   Soporta los 3 parámetros de WEB.opciones: EC, RC y CC.
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#resumencosto');
    if (!$root.length) { return; }

    var $form = $('#formResumenCosto');
    var TIPO  = String($root.data('tipo') || $('#tipo_reporte').val() || 'EC').toUpperCase();
    var MESES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    // Estado en memoria
    var ultimoPayload   = null;
    var ultimaClaveFilt = null;

    // Instancias Tabulator
    var tablaEcEcuacion   = null;
    var tablaEcResArroz   = null;
    var tablaEcCv         = null;
    var tablasEcProcesos  = [];
    var tablaRc           = null;
    var tablaCc           = null;

    // Inicializar Select2 estándar SIC
    sicInitSelect2($root);

    function token()     { return $('#token').val(); }
    function idopcion()  { return $('#idopcion').val(); }
    function fechaIni()  { return $('#fechainicio').val(); }
    function fechaFin()  { return $('#fechafin').val(); }
    function codCentro() { return $('#cod_centro').val(); }

    function claveFiltros() {
        return [TIPO, fechaIni(), fechaFin(), codCentro()].join('|');
    }

    function fmtNum(v, dec) {
        if (v === null || v === undefined || v === '') { return ''; }
        var n = Number(v);
        if (isNaN(n)) { return String(v); }
        var d = dec === undefined ? 4 : dec;
        return n.toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d });
    }

    function anchoColNum(filas, field, dec, minBase, titulo) {
        var maxLen = String(titulo || '').length;
        (filas || []).forEach(function (f) {
            if (!f) { return; }
            var txt = fmtNum(f[field], dec);
            if (txt.length > maxLen) { maxLen = txt.length; }
        });
        return Math.max(minBase || 145, Math.ceil(maxLen * 9.5) + 28);
    }

    function recalcularAnchos(tabla) {
        if (!tabla) { return; }
        try {
            tabla.getColumns().forEach(function (col) {
                var def = col.getDefinition();
                if (def && def.cssClass && String(def.cssClass).indexOf('sic-num') !== -1) {
                    col.setWidth(true);
                }
            });
            tabla.redraw(true);
        } catch (e) { /* noop */ }
    }

    function destruirTabulator(inst) {
        if (inst && typeof inst.destroy === 'function') {
            try { inst.destroy(); } catch (e) { /* noop */ }
        }
        return null;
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

    // ═══════════════════════════════════════════════════════════════════════
    // MODO EC: ECUACIÓN COSTO DE VENTA (4 BLOQUES EN TABULATOR)
    // ═══════════════════════════════════════════════════════════════════════
    function colsMensualesEc(conSemaforo, tituloPrimera, data) {
        var cols = [
            {
                title: tituloPrimera || 'Descripción',
                field: 'descripcion',
                minWidth: 250,
                width: 270,
                frozen: true,
                headerSort: false,
                cssClass: 'sic-rc-desc-warm'
            }
        ];

        MESES.forEach(function (mes, idx) {
            var field = 'm' + (idx + 1);
            cols.push({
                title: mes,
                field: field,
                minWidth: anchoColNum(data, field, 4, 150, mes),
                hozAlign: 'right',
                cssClass: 'sic-num',
                headerSort: false,
                formatter: function (cell) {
                    var row = cell.getRow().getData();
                    var el  = cell.getElement();
                    el.classList.remove('sic-kc-cell-ok', 'sic-kc-cell-error');
                    el.removeAttribute('title');

                    if (conSemaforo && (row._tipo === 'inv_final' || row._tipo === 'inv_hoja') && row._estados && row._estados[field]) {
                        var est = row._estados[field];
                        var tip = (row._tooltips && row._tooltips[field]) || '';
                        if (est === 'ok')         { el.classList.add('sic-kc-cell-ok'); }
                        else if (est === 'error') { el.classList.add('sic-kc-cell-error'); }
                        if (tip) { el.setAttribute('title', tip); }
                    }

                    return fmtNum(cell.getValue(), 4);
                }
            });
        });

        return cols;
    }

    function crearTablaEc(selector, data, conSemaforo, tituloPrimera, altura) {
        return sicCrearTabla(selector, {
            data: data || [],
            columns: colsMensualesEc(conSemaforo, tituloPrimera, data),
            pagination: false,
            height: altura || 'auto',
            layout: 'fitData',
            placeholder: 'Presione Mostrar para generar la Ecuación de Costo de Venta.',
            rowFormatter: function (row) {
                var t    = row.getData()._tipo;
                var node = row.getElement();
                if (t === 'item_bold')    { node.classList.add('sic-rc-row-bold'); }
                else if (t === 'total_cv') { node.classList.add('sic-rc-row-total-cv'); }
                else if (t === 'inv_final' || t === 'inv_hoja') { node.classList.add('sic-rc-row-bold'); }
            }
        });
    }

    function renderModoEc(data) {
        tablaEcEcuacion = destruirTabulator(tablaEcEcuacion);
        tablaEcResArroz = destruirTabulator(tablaEcResArroz);
        tablaEcCv       = destruirTabulator(tablaEcCv);
        tablasEcProcesos.forEach(destruirTabulator);
        tablasEcProcesos = [];

        tablaEcEcuacion = crearTablaEc('#tablaEcEcuacion', data.tabla_ecuacion || [], true, 'Descripción', 'auto');
        tablaEcResArroz = crearTablaEc('#tablaEcResumenArroz', data.tabla_resumen_arroz || [], false, 'Descripción', '58vh');
        tablaEcCv       = crearTablaEc('#tablaEcCostoVenta', data.tabla_cv || [], false, 'Proceso', '55vh');

        var $cont = $('#contenedorEcProcesos').empty();
        var bloques = data.bloques_proceso || [];
        $('#cntEcProcesos').text(bloques.length);

        if (bloques.length > 0) {
            $('#contenedorEcProcesosVacio').addClass('d-none');
            bloques.forEach(function (b, idx) {
                var idDiv = 'tablaEcProc_' + idx;
                var $card = $(
                    '<div class="sic-cp-card mb-4 ec-proceso-card" data-proceso="' + $('<span>').text((b.proceso || '').toLowerCase()).html() + '">' +
                        '<div class="sic-cp-card-head"><i class="ri-stack-line"></i> ' + $('<span>').text(b.proceso || '').html() + '</div>' +
                        '<div id="' + idDiv + '" class="sic-tabulator"></div>' +
                    '</div>'
                );
                $cont.append($card);
                var t = crearTablaEc('#' + idDiv, b.filas || [], true, 'Descripción', 'auto');
                if (t) { tablasEcProcesos.push(t); }
            });
        } else {
            $('#contenedorEcProcesosVacio').removeClass('d-none');
        }

        $('#filtro_proceso_ec').val('');
    }

    if (TIPO === 'EC' && $('#tablaEcEcuacion').length) {
        tablaEcEcuacion = crearTablaEc('#tablaEcEcuacion', [], true, 'Descripción', '260px');
        tablaEcResArroz = crearTablaEc('#tablaEcResumenArroz', [], false, 'Descripción', '260px');
        tablaEcCv       = crearTablaEc('#tablaEcCostoVenta', [], false, 'Proceso', '260px');
    }

    $('#filtro_proceso_ec').on('input', function () {
        var q = String($(this).val() || '').toLowerCase().trim();
        $('.ec-proceso-card').each(function () {
            var p = String($(this).attr('data-proceso') || '');
            $(this).toggle(q === '' || p.indexOf(q) !== -1);
        });
    });

    $('#tabsEcuacionCosto button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
        var target = $(e.target).attr('data-bs-target');
        if (target === '#tabEcEcuacion' && tablaEcEcuacion)          { recalcularAnchos(tablaEcEcuacion); }
        else if (target === '#tabEcResumenArroz' && tablaEcResArroz) { recalcularAnchos(tablaEcResArroz); }
        else if (target === '#tabEcCostoVenta' && tablaEcCv)         { recalcularAnchos(tablaEcCv); }
        else if (target === '#tabEcProcesos') {
            tablasEcProcesos.forEach(function (t) { if (t) { recalcularAnchos(t); } });
        }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // MODO RC: RESUMEN COSTO DE PRODUCCIÓN (6 PROCESOS + TOTAL)
    // ═══════════════════════════════════════════════════════════════════════
    function renderModoRc(data) {
        tablaRc = destruirTabulator(tablaRc);
        var procesos = (data && data.procesos) ? data.procesos : ['AÑEJAMIENTO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL', 'PILADO', 'REPROCESO'];
        var filasRc  = (data && data.filas) ? data.filas : [];

        var cols = [
            { title: 'Descripción', field: 'descripcion', minWidth: 280, width: 310, frozen: true, headerSort: false }
        ];
        procesos.forEach(function (p) {
            cols.push({
                title: p,
                field: p,
                minWidth: anchoColNum(filasRc, p, 2, 150, p),
                hozAlign: 'right',
                cssClass: 'sic-num',
                headerSort: false,
                formatter: function (c) { return fmtNum(c.getValue(), 2); }
            });
        });
        cols.push({
            title: 'Total',
            field: 'Total',
            minWidth: anchoColNum(filasRc, 'Total', 2, 160, 'Total'),
            hozAlign: 'right',
            cssClass: 'sic-num',
            headerSort: false,
            formatter: function (c) { return fmtNum(c.getValue(), 2); }
        });

        tablaRc = sicCrearTabla('#tablaResumenCosto', {
            data: filasRc,
            columns: cols,
            pagination: false,
            height: '62vh',
            layout: 'fitData',
            placeholder: 'Presione Mostrar para generar el Resumen de Costo de Producción.',
            rowFormatter: function (row) {
                var t    = row.getData()._tipo;
                var node = row.getElement();
                if (t === 'item_bold')          { node.classList.add('sic-rc-row-bold'); }
                else if (t === 'total_general') { node.classList.add('sic-cp-row-total-general'); }
            }
        });
    }

    if (TIPO === 'RC' && $('#tablaResumenCosto').length) {
        renderModoRc({ procesos: ['AÑEJAMIENTO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL', 'PILADO', 'REPROCESO'], filas: [] });
    }

    // ═══════════════════════════════════════════════════════════════════════
    // MODO CC: COMPARACIÓN DE COSTOS (9 COLUMNAS EXACTAS DE META)
    // ═══════════════════════════════════════════════════════════════════════
    function renderModoCc(data) {
        tablaCc = destruirTabulator(tablaCc);
        var filasCc = (data && data.filas) ? data.filas : [];
        var cols = [
            { title: 'Periodo', field: 'PERIODO', width: 110, headerFilter: 'input', headerFilterPlaceholder: 'Periodo…' },
            { title: 'Sede', field: 'SEDE', width: 130, headerFilter: 'input', headerFilterPlaceholder: 'Sede…' },
            { title: 'Proceso', field: 'OPERACION', width: 150, headerFilter: 'input', headerFilterPlaceholder: 'Proceso…' },
            {
                title: 'COMPARATIVO',
                columns: [
                    { title: 'Descripción de Productos', field: 'NOM_PRODUCTO', minWidth: 260, headerFilter: 'input', headerFilterPlaceholder: 'Producto…' },
                    { title: 'Costo Unitario por producción Segun SIC - Kg (CU)', field: 'CAN_PRECIO_KX', minWidth: anchoColNum(filasCc, 'CAN_PRECIO_KX', 4, 165, 'Costo Unitario'), hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 4); } }
                ]
            },
            {
                title: 'DETERMINACIÓN DE MARGEN',
                columns: [
                    { title: 'Costo Unitario operativo (Kg)', field: 'COSTO_OPE', minWidth: anchoColNum(filasCc, 'COSTO_OPE', 4, 155, 'Costo operativo'), hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 4); } },
                    { title: 'Precio de Venta (PV)', field: 'CAN_PRECIO_FAC', minWidth: anchoColNum(filasCc, 'CAN_PRECIO_FAC', 4, 150, 'Precio Venta'), hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 4); } },
                    { title: 'Costo de Venta por Producto - Kg (CV)', field: 'COSTO_SAL_KX', minWidth: anchoColNum(filasCc, 'COSTO_SAL_KX', 4, 165, 'Costo Venta'), hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 4); } },
                    { title: 'Margen Bruto Unitario (PV-CV)', field: 'CAN_MARGEN', minWidth: anchoColNum(filasCc, 'CAN_MARGEN', 4, 160, 'Margen Bruto'), hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 4); } }
                ]
            }
        ];

        tablaCc = sicCrearTabla('#tablaComparacionCostos', {
            data: filasCc,
            columns: cols,
            pagination: true,
            paginationSize: 50,
            paginationSizeSelector: [25, 50, 100, 250, true],
            height: '62vh',
            layout: 'fitData',
            placeholder: 'Presione Mostrar para cargar la Comparación de Costos.'
        });

        $('#filtro_comparacion_cc').val('');
    }

    if (TIPO === 'CC' && $('#tablaComparacionCostos').length) {
        renderModoCc({ filas: [] });
    }

    $('#filtro_comparacion_cc').on('input', function () {
        if (!tablaCc) { return; }
        var q = String($(this).val() || '').toLowerCase().trim();
        if (q === '') { tablaCc.clearFilter(); }
        else {
            tablaCc.setFilter(function (d) {
                return ['PERIODO', 'SEDE', 'OPERACION', 'NOM_PRODUCTO'].some(function (k) {
                    return String(d[k] || '').toLowerCase().indexOf(q) !== -1;
                });
            });
        }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // ACCIÓN MOSTRAR (CONSULTA AJAX)
    // ═══════════════════════════════════════════════════════════════════════
    function consultarDatos(btn, onReady) {
        if (!validarFiltros()) { return; }

        sicAjaxPost('/ajax-resumen-costo', {
            _token: token(),
            idopcion: idopcion(),
            fechainicio: fechaIni(),
            fechafin: fechaFin(),
            cod_centro: codCentro(),
            tipo: TIPO
        }, {
            mensaje: 'Procesando reporte de costos (esto puede tomar unos segundos)…',
            btn: btn,
            onSuccess: function (res) {
                if (!res || !res.success || !res.data) {
                    Swal.fire({ icon: 'error', title: 'Error', text: (res && res.message) || 'No se pudo procesar el reporte.', confirmButtonColor: '#1d3a6d' });
                    return;
                }
                ultimoPayload   = res.data;
                ultimaClaveFilt = claveFiltros();

                if (TIPO === 'EC')      { renderModoEc(res.data); }
                else if (TIPO === 'RC') { renderModoRc(res.data); }
                else                    { renderModoCc(res.data); }

                if (typeof onReady === 'function') {
                    onReady(res.data);
                } else {
                    sicToast(res.message || 'Reporte generado correctamente');
                }
            }
        });
    }

    $root.on('click', '.btn-mostrar-rc', function (e) {
        e.preventDefault();
        consultarDatos(this);
    });

    // ═══════════════════════════════════════════════════════════════════════
    // EXPORTACIÓN EXCEL .XLSX REAL CON EXCELJS (ESTILOS CORPORATIVOS + META)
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
            var maxLen = minW || 13;
            col.eachCell({ includeEmpty: false }, function (cell) {
                var s = cell.value === null || cell.value === undefined ? '' : String(cell.value);
                if (s.length + 3 > maxLen) { maxLen = Math.min(s.length + 3, 46); }
            });
            col.width = maxLen;
        });
    }

    function descargarWorkbook(wb, nombreBase) {
        var limpio = String(nombreBase || 'Resumen_Costos').replace(/[^A-Za-z0-9_\-\.]/g, '_') + '.xlsx';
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

    function agregarBloqueEcExcel(ws, tituloSeccion, filas, conSemaforo) {
        var rTit = ws.addRow([tituloSeccion]);
        rTit.getCell(1).font = { name: 'Calibri', size: 12, bold: true, color: { argb: 'FF0F254A' } };

        estilizarHeader(ws.addRow(['Descripción'].concat(MESES)));

        (filas || []).forEach(function (f) {
            var vals = [f.descripcion || ''];
            for (var m = 1; m <= 12; m++) { vals.push(Number(f['m' + m] || 0)); }
            var row = ws.addRow(vals);
            row.eachCell({ includeEmpty: true }, function (cell, c) {
                cell.border = BORDER_THIN;
                if (c === 1) {
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: f._tipo === 'total_cv' ? 'FFF4B084' : 'FFFCE4D6' } };
                    if (f._tipo !== 'item') { cell.font = { bold: true }; }
                } else {
                    cell.numFmt = '#,##0.0000';
                    if (f._tipo === 'total_cv') {
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF4B084' } };
                        cell.font = { bold: true };
                    } else if (conSemaforo && (f._tipo === 'inv_final' || f._tipo === 'inv_hoja') && f._estados) {
                        var est = f._estados['m' + (c - 1)];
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

        ws.addRow([]);
    }

    function exportarExcelSegunTipo(data) {
        if (typeof ExcelJS === 'undefined') {
            sicToast('ExcelJS no está disponible', 'error');
            return;
        }
        abrircargando('Generando archivo Excel (.xlsx)…');

        setTimeout(function () {
            var wb = new ExcelJS.Workbook();
            wb.creator = 'SIC - Sistema Integral Contable';

            if (TIPO === 'EC') {
                var ws = wb.addWorksheet('Datos', { views: [{ state: 'frozen', xSplit: 1 }] });
                var rMain = ws.addRow(['ECUACIONES DE COSTO DE VENTA (' + (data.fecha_ini || '') + ' AL ' + (data.fecha_fin || '') + ')']);
                rMain.getCell(1).font = { name: 'Calibri', size: 15, bold: true, color: { argb: 'FF1D3A6D' } };
                ws.addRow([]);

                (data.bloques_proceso || []).forEach(function (b) {
                    agregarBloqueEcExcel(ws, b.proceso || '', b.filas || [], true);
                });
                agregarBloqueEcExcel(ws, 'COSTO DE VENTA', data.tabla_cv || [], false);
                agregarBloqueEcExcel(ws, 'RESUMEN DE COSTO DE ARROZ', data.tabla_resumen_arroz || [], false);
                agregarBloqueEcExcel(ws, 'ECUACIÓN DE COSTO', data.tabla_ecuacion || [], true);

                autoAjustar(ws, 14);
                descargarWorkbook(wb, data.archivo);
                return;
            }

            if (TIPO === 'RC') {
                var wsRc = wb.addWorksheet('Datos', { views: [{ state: 'frozen', ySplit: 1, xSplit: 1 }] });
                var procs = data.procesos || [];
                estilizarHeader(wsRc.addRow(['Descripción'].concat(procs).concat(['Total'])));

                (data.filas || []).forEach(function (f) {
                    var vals = [f.descripcion || ''];
                    procs.forEach(function (p) { vals.push(Number(f[p] || 0)); });
                    vals.push(Number(f.Total || 0));
                    var r = wsRc.addRow(vals);
                    var isTot  = f._tipo === 'total_general';
                    var isBold = f._tipo === 'item_bold' || isTot;
                    r.eachCell({ includeEmpty: true }, function (cell, c) {
                        cell.border = BORDER_THIN;
                        if (c >= 2) { cell.numFmt = '#,##0.00'; }
                        if (isTot) {
                            cell.font = { bold: true, color: { argb: 'FFFFFFFF' } };
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1E293B' } };
                        } else if (c === procs.length + 2) {
                            cell.font = { bold: true };
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFB4C6E7' } };
                        } else if (isBold) {
                            cell.font = { bold: true };
                        }
                    });
                });
                autoAjustar(wsRc, 15);
                descargarWorkbook(wb, data.archivo);
                return;
            }

            // CC: Comparación de Costos
            var wsCc = wb.addWorksheet('Datos', { views: [{ state: 'frozen', ySplit: 2 }] });
            var r1 = wsCc.addRow(['', '', '', 'COMPARATIVO', '', 'DETERMINACIÓN DE MARGEN', '', '', '']);
            wsCc.mergeCells('D1:E1');
            wsCc.mergeCells('F1:I1');
            estilizarHeader(r1, 'FF0F254A');
            estilizarHeader(wsCc.addRow([
                'Periodo', 'Sede', 'Proceso', 'Descripción de Productos',
                'Costo Unitario por producción Segun SIC - Kg (CU)',
                'Costo Unitario operativo (Kg)', 'Precio de Venta (PV)',
                'Costo de Venta por Producto - Kg (CV)', 'Margen Bruto Unitario (PV-CV)'
            ]), 'FF1D3A6D');

            (data.filas || []).forEach(function (it) {
                var r = wsCc.addRow([
                    it.PERIODO || '', it.SEDE || '', it.OPERACION || '', it.NOM_PRODUCTO || '',
                    Number(it.CAN_PRECIO_KX || 0), Number(it.COSTO_OPE || 0),
                    Number(it.CAN_PRECIO_FAC || 0), Number(it.COSTO_SAL_KX || 0), Number(it.CAN_MARGEN || 0)
                ]);
                r.eachCell({ includeEmpty: true }, function (cell, c) {
                    cell.border = BORDER_THIN;
                    if (c >= 5) { cell.numFmt = '#,##0.0000'; }
                });
            });
            autoAjustar(wsCc, 15);
            descargarWorkbook(wb, data.archivo);
        }, 80);
    }

    $root.on('click', '.btn-descargar-rc', function (e) {
        e.preventDefault();
        if (!validarFiltros()) { return; }

        if (ultimoPayload && ultimaClaveFilt === claveFiltros()) {
            exportarExcelSegunTipo(ultimoPayload);
            return;
        }

        consultarDatos(this, function (data) {
            exportarExcelSegunTipo(data);
        });
    });
});
