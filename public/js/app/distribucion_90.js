/* =========================================================================
   Opción: Distribución 90 (gestion-distribucion-90)
   Migrado desde meta/public/js/opciones/distribucion90.js
   Renderiza las 2 tablas exactas de meta en Tabulator + exportación ExcelJS:
     1) Resumen de Elementos del Costo por Proceso y Centro (MP, MO, CIF + TOTAL + TOTAL 90)
     2) Distribución 90 - Servicios Prorrateados vs Procesos (Detalle CIF + TOTAL DISTRIBUIDO)
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#distribucion90');
    if (!$root.length) { return; }

    var $form           = $('#formDistribucion90');
    var tablaElementos  = null;
    var tablaServicios  = null;
    var ultimoPayload   = null;
    var ultimaClaveFilt = null;

    function token()     { return $('#token').val(); }
    function idopcion()  { return $('#idopcion').val(); }
    function codCentro() { return $('#cod_centro').val() || 'TOD'; }
    function fechaIni()  { return $('#fechainicio').val() || ''; }
    function fechaFin()  { return $('#fechafin').val() || ''; }

    function claveFiltros() {
        return [fechaIni(), fechaFin(), codCentro()].join('|');
    }

    function fmtNum(v) {
        var n = Number(v || 0);
        if (isNaN(n)) { n = 0; }
        return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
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

    function destruirTablas() {
        if (tablaElementos) {
            try { tablaElementos.destroy(); } catch (e) { /* noop */ }
            tablaElementos = null;
        }
        if (tablaServicios) {
            try { tablaServicios.destroy(); } catch (e) { /* noop */ }
            tablaServicios = null;
        }
        $('#tablaElementosCosto').empty();
        $('#tablaDistribucionServicios').empty();
    }

    // =========================================================================
    // RENDERIZADO TABLA 1: ELEMENTOS DEL COSTO POR PROCESO Y CENTRO
    // =========================================================================
    function renderizarTablaElementos(elementos, total90) {
        var filas = (elementos && elementos.filas) ? elementos.filas : [];
        if (!filas.length) {
            $('#d90CardElementos').addClass('d-none');
            return;
        }
        $('#d90CardElementos').removeClass('d-none');

        var centrosObj   = elementos.centros || {};
        var centroKeys   = Object.keys(centrosObj);
        var totCentros   = elementos.totales_centros || {};
        var totGen       = elementos.total_general || { mp: 0, mo: 0, cif: 0, total: 0 };

        function fmtCeldaCentro(esTotalCol) {
            return function (cell) {
                var row = cell.getRow().getData() || {};
                var el  = cell.getElement();
                el.classList.remove('sic-d90-val-pos', 'sic-d90-val-neg', 'sic-d90-val-zero', 'sic-d90-col-total');
                if (row._tipo === 'total90') {
                    return '';
                }
                var val = Number(cell.getValue() || 0);
                if (esTotalCol) {
                    el.classList.add('sic-d90-col-total');
                    if (val < 0) { el.classList.add('sic-d90-val-neg'); }
                } else if (row._tipo !== 'total') {
                    if (val < 0) { el.classList.add('sic-d90-val-neg'); }
                    else if (val > 0) { el.classList.add('sic-d90-val-pos'); }
                    else { el.classList.add('sic-d90-val-zero'); }
                }
                return fmtNum(val);
            };
        }

        function fmtCeldaGeneral(esGranTotal) {
            return function (cell) {
                var row = cell.getRow().getData() || {};
                var el  = cell.getElement();
                el.classList.remove(
                    'sic-d90-val-pos', 'sic-d90-val-neg', 'sic-d90-val-zero',
                    'sic-d90-col-grand', 'sic-d90-col-grand-neg',
                    'sic-d90-gran-total', 'sic-d90-gran-total90'
                );
                var val = Number(cell.getValue() || 0);

                if (esGranTotal) {
                    if (row._tipo === 'total') {
                        el.classList.add('sic-d90-gran-total');
                        return 'S/ ' + fmtNum(val);
                    }
                    if (row._tipo === 'total90') {
                        el.classList.add('sic-d90-gran-total90');
                        return 'S/ ' + fmtNum(val);
                    }
                    el.classList.add(val < 0 ? 'sic-d90-col-grand-neg' : 'sic-d90-col-grand');
                    return fmtNum(val);
                }

                if (row._tipo !== 'total' && row._tipo !== 'total90') {
                    if (val < 0) { el.classList.add('sic-d90-val-neg'); }
                    else if (val > 0) { el.classList.add('sic-d90-val-pos'); }
                    else { el.classList.add('sic-d90-val-zero'); }
                }
                return fmtNum(val);
            };
        }

        var cols = [
            {
                title: 'PROCESO',
                field: 'proceso',
                width: 195,
                frozen: true,
                headerSort: false,
                cssClass: 'fw-bold'
            }
        ];

        centroKeys.forEach(function (cId) {
            var cNom   = centrosObj[cId];
            var esAzul = (cNom === 'CHICLAYO' || cNom === 'BELLAVISTA');
            var grpCls = esAzul ? 'sic-d90-grp-azul' : 'sic-d90-grp-verde';
            var subCls = esAzul ? 'sic-d90-sub-azul' : 'sic-d90-sub-verde';

            cols.push({
                title: cNom,
                cssClass: grpCls,
                columns: [
                    { title: 'MP',    field: 'c_' + cId + '_mp',    minWidth: 90,  widthGrow: 1,   hozAlign: 'right', headerSort: false, cssClass: 'sic-num ' + subCls, formatter: fmtCeldaCentro(false) },
                    { title: 'MO',    field: 'c_' + cId + '_mo',    minWidth: 90,  widthGrow: 1,   hozAlign: 'right', headerSort: false, cssClass: 'sic-num ' + subCls, formatter: fmtCeldaCentro(false) },
                    { title: 'CIF',   field: 'c_' + cId + '_cif',   minWidth: 90,  widthGrow: 1,   hozAlign: 'right', headerSort: false, cssClass: 'sic-num ' + subCls, formatter: fmtCeldaCentro(false) },
                    { title: 'TOTAL', field: 'c_' + cId + '_total', minWidth: 100, widthGrow: 1.1, hozAlign: 'right', headerSort: false, cssClass: 'sic-num ' + subCls, formatter: fmtCeldaCentro(true) }
                ]
            });
        });

        cols.push({
            title: 'TOTAL GENERAL',
            columns: [
                { title: 'MP',    field: 'tot_mp',    minWidth: 95,  widthGrow: 1,   hozAlign: 'right', headerSort: false, cssClass: 'sic-num fw-bold', formatter: fmtCeldaGeneral(false) },
                { title: 'MO',    field: 'tot_mo',    minWidth: 95,  widthGrow: 1,   hozAlign: 'right', headerSort: false, cssClass: 'sic-num fw-bold', formatter: fmtCeldaGeneral(false) },
                { title: 'CIF',   field: 'tot_cif',   minWidth: 95,  widthGrow: 1,   hozAlign: 'right', headerSort: false, cssClass: 'sic-num fw-bold', formatter: fmtCeldaGeneral(false) },
                { title: 'TOTAL', field: 'tot_total', minWidth: 115, widthGrow: 1.2, hozAlign: 'right', headerSort: false, cssClass: 'sic-num fw-bold', formatter: fmtCeldaGeneral(true) }
            ]
        });

        // Aplanar datos de filas + filas finales TOTAL y TOTAL 90
        var dataRows = [];
        filas.forEach(function (f) {
            var r = {
                _tipo: 'dato',
                proceso: f.proceso || '',
                tot_mp: Number((f.total && f.total.mp) || 0),
                tot_mo: Number((f.total && f.total.mo) || 0),
                tot_cif: Number((f.total && f.total.cif) || 0),
                tot_total: Number((f.total && f.total.total) || 0)
            };
            centroKeys.forEach(function (cId) {
                var cd = (f.centros && f.centros[cId]) ? f.centros[cId] : { mp: 0, mo: 0, cif: 0, total: 0 };
                r['c_' + cId + '_mp']    = Number(cd.mp || 0);
                r['c_' + cId + '_mo']    = Number(cd.mo || 0);
                r['c_' + cId + '_cif']   = Number(cd.cif || 0);
                r['c_' + cId + '_total'] = Number(cd.total || 0);
            });
            dataRows.push(r);
        });

        var rowTot = {
            _tipo: 'total',
            proceso: 'TOTAL',
            tot_mp: Number(totGen.mp || 0),
            tot_mo: Number(totGen.mo || 0),
            tot_cif: Number(totGen.cif || 0),
            tot_total: Number(totGen.total || 0)
        };
        centroKeys.forEach(function (cId) {
            var tc = totCentros[cId] || { mp: 0, mo: 0, cif: 0, total: 0 };
            rowTot['c_' + cId + '_mp']    = Number(tc.mp || 0);
            rowTot['c_' + cId + '_mo']    = Number(tc.mo || 0);
            rowTot['c_' + cId + '_cif']   = Number(tc.cif || 0);
            rowTot['c_' + cId + '_total'] = Number(tc.total || 0);
        });
        dataRows.push(rowTot);

        if (total90) {
            var row90 = {
                _tipo: 'total90',
                proceso: 'TOTAL 90 (Clase 90)',
                tot_mp: Number(total90.mp || 0),
                tot_mo: Number(total90.mo || 0),
                tot_cif: Number(total90.cif || 0),
                tot_total: Number(total90.total || 0)
            };
            dataRows.push(row90);
        }

        tablaElementos = sicCrearTabla('#tablaElementosCosto', {
            data: dataRows,
            pagination: false,
            height: 'auto',
            maxHeight: '46vh',
            layout: 'fitColumns',
            rowFormatter: function (row) {
                var d  = row.getData() || {};
                var el = row.getElement();
                if (d._tipo === 'total') {
                    el.classList.add('sic-d90-row-total');
                } else if (d._tipo === 'total90') {
                    el.classList.add('sic-d90-row-total90');
                }
            },
            columns: cols
        });
    }

    // =========================================================================
    // RENDERIZADO TABLA 2: DISTRIBUCIÓN 90 - SERVICIOS PRORRATEADOS VS PROCESOS
    // =========================================================================
    function renderizarTablaServicios(distribucion) {
        var servicios = (distribucion && distribucion.servicios) ? distribucion.servicios : [];
        var procesos  = (distribucion && distribucion.procesos)  ? distribucion.procesos  : [];

        if (!servicios.length) {
            $('#d90CardServicios').addClass('d-none');
            return;
        }
        $('#d90CardServicios').removeClass('d-none');

        var cols = [
            {
                title: 'Servicio Prorrateado',
                field: 'servicio',
                width: 260,
                frozen: true,
                cssClass: 'fw-bold',
                bottomCalc: function () { return 'TOTAL DISTRIBUIDO'; }
            }
        ];

        procesos.forEach(function (proc, idx) {
            cols.push({
                title: proc,
                field: 'p_' + idx,
                minWidth: 120,
                widthGrow: 1,
                hozAlign: 'right',
                cssClass: 'sic-num',
                bottomCalc: 'sum',
                formatter: function (cell) {
                    var v  = Number(cell.getValue() || 0);
                    var el = cell.getElement();
                    el.classList.remove('sic-d90-val-pos', 'sic-d90-val-zero');
                    el.classList.add(v > 0 ? 'sic-d90-val-pos' : 'sic-d90-val-zero');
                    return fmtNum(v);
                },
                bottomCalcFormatter: function (cell) {
                    return fmtNum(cell.getValue());
                }
            });
        });

        cols.push({
            title: 'Total Servicio',
            field: 'total',
            minWidth: 135,
            widthGrow: 1.1,
            hozAlign: 'right',
            cssClass: 'sic-num sic-d90-col-total',
            bottomCalc: 'sum',
            formatter: function (cell) {
                return fmtNum(cell.getValue());
            },
            bottomCalcFormatter: function (cell) {
                cell.getElement().classList.add('sic-d90-gran-total');
                return 'S/ ' + fmtNum(cell.getValue());
            }
        });

        var dataRows = servicios.map(function (it) {
            var r = {
                servicio: it.servicio || '',
                total: Number(it.total || 0)
            };
            procesos.forEach(function (proc, idx) {
                r['p_' + idx] = Number((it.valores && it.valores[proc]) || 0);
            });
            return r;
        });

        tablaServicios = sicCrearTabla('#tablaDistribucionServicios', {
            data: dataRows,
            pagination: false,
            height: '52vh',
            layout: 'fitColumns',
            columns: cols
        });
    }

    // Filtro rápido en vivo sobre Tabla 2 (Servicios Prorrateados)
    $('#filtro_d90').on('input', function () {
        if (!tablaServicios) { return; }
        var q = String($(this).val() || '').toLowerCase().trim();
        if (q === '') {
            tablaServicios.clearFilter();
        } else {
            tablaServicios.setFilter(function (d) {
                return String(d.servicio || '').toLowerCase().indexOf(q) !== -1;
            });
        }
    });

    // Consulta AJAX reutilizable (Buscar y Exportar)
    function consultarDatos(btn, onReady) {
        if (!validarFiltros()) { return; }

        sicAjaxPost('/ajax-buscar-distribucion-90', {
            _token: token(),
            idopcion: idopcion(),
            fechainicio: fechaIni(),
            fechafin: fechaFin(),
            cod_centro: codCentro()
        }, {
            mensaje: 'Consultando Distribución 90…',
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
                $('#filtro_d90').val('');

                destruirTablas();

                var hayElem = res.elementos && res.elementos.filas && res.elementos.filas.length > 0;
                var hayServ = res.distribucion && res.distribucion.servicios && res.distribucion.servicios.length > 0;

                if (!hayElem && !hayServ) {
                    $('#d90CardElementos, #d90CardServicios').addClass('d-none');
                    var nota = 'No se encontraron registros para el rango de fechas y centro seleccionados.';
                    if (res.empresa_id === 'IACHEM0000007086' && res.cod_centro === 'CEN0000000000001') {
                        nota += ' Nota para Comercial: Las plantas operativas con producción son BELLAVISTA, RIOJA o LIMA (o seleccione TODOS).';
                    }
                    $('#d90AvisoTexto').text(nota);
                    $('#d90AvisoVacio').removeClass('d-none');
                } else {
                    $('#d90AvisoVacio').addClass('d-none');
                    renderizarTablaElementos(res.elementos, res.total_90);
                    renderizarTablaServicios(res.distribucion);
                }

                if (typeof onReady === 'function') {
                    onReady(res);
                } else {
                    var cntServ = hayServ ? res.distribucion.servicios.length : 0;
                    sicToast('Distribución 90 cargada (' + cntServ + ' servicios)');
                }
            }
        });
    }

    // Enter en campos de fecha dispara Buscar (paridad con meta)
    $('#fechainicio, #fechafin').on('keydown', function (e) {
        if (e.which === 13) {
            e.preventDefault();
            consultarDatos($('.btn-buscar-d90')[0]);
        }
    });

    // Botón Buscar
    $root.on('click', '.btn-buscar-d90', function (e) {
        e.preventDefault();
        consultarDatos(this);
    });

    // =========================================================================
    // EXPORTACIÓN EXCEL (.xlsx con ExcelJS — ambas tablas en hoja Distribucion 90)
    // =========================================================================
    function colLetter(n) {
        var s = '';
        while (n > 0) {
            var m = (n - 1) % 26;
            s = String.fromCharCode(65 + m) + s;
            n = Math.floor((n - 1) / 26);
        }
        return s;
    }

    function generarExcelD90(res) {
        if (typeof ExcelJS === 'undefined') {
            sicToast('ExcelJS no está disponible', 'error');
            return;
        }
        abrircargando('Generando archivo Excel (.xlsx)…');

        setTimeout(function () {
            try {
                var wb = new ExcelJS.Workbook();
                wb.creator = 'SIC - Sistema Integral Contable';

                var ws = wb.addWorksheet('Distribucion 90');

                var elem       = res.elementos || {};
                var dist       = res.distribucion || {};
                var total90    = res.total_90 || null;
                var centrosObj = elem.centros || {};
                var centroKeys = Object.keys(centrosObj);
                var elemFilas  = elem.filas || [];
                var totCentros = elem.totales_centros || {};
                var totGen     = elem.total_general || { mp: 0, mo: 0, cif: 0, total: 0 };
                var procesosT2 = dist.procesos || [];
                var servicios  = dist.servicios || [];
                var totProcT2  = dist.totales_procesos || {};
                var granTotT2  = Number(dist.gran_total || 0);

                var numColsT1 = elemFilas.length ? (centroKeys.length * 4 + 5) : 0;
                var numColsT2 = servicios.length ? (procesosT2.length + 2) : 0;
                var maxCols   = Math.max(numColsT1, numColsT2, 6);
                var maxLetter = colLetter(maxCols);

                var thin = {
                    top:    { style: 'thin', color: { argb: 'FFCBD5E1' } },
                    bottom: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                    left:   { style: 'thin', color: { argb: 'FFCBD5E1' } },
                    right:  { style: 'thin', color: { argb: 'FFCBD5E1' } }
                };

                // Encabezado corporativo
                var r1 = ws.addRow(['DISTRIBUCIÓN 90 Y RESUMEN DE ELEMENTOS DEL COSTO']);
                var r2 = ws.addRow(['EMPRESA: ' + (res.empresa || '') + '   |   SEDE/CENTRO: ' + (res.centro || 'TODOS')]);
                var r3 = ws.addRow(['PERIODO: ' + fmtFechaDisp(res.fechainicio) + ' al ' + fmtFechaDisp(res.fechafin)]);
                ws.addRow([]);

                ws.mergeCells('A1:' + maxLetter + '1');
                ws.mergeCells('A2:' + maxLetter + '2');
                ws.mergeCells('A3:' + maxLetter + '3');

                r1.height = 26;
                r1.getCell(1).font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
                r1.getCell(1).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1D3A6D' } };
                r1.getCell(1).alignment = { horizontal: 'center', vertical: 'middle' };

                [r2, r3].forEach(function (r) {
                    r.getCell(1).font = { name: 'Calibri', size: 10.5, bold: true, italic: true, color: { argb: 'FF0F254A' } };
                    r.getCell(1).alignment = { horizontal: 'left', vertical: 'middle' };
                });

                // ── TABLA 1 ──────────────────────────────────────────────────
                if (elemFilas.length > 0) {
                    var t1End = colLetter(numColsT1);
                    var rT1 = ws.addRow(['1. RESUMEN DE ELEMENTOS DEL COSTO POR PROCESO Y CENTRO (MP: Materia Prima, MO: Mano de Obra, CIF: Servicios Asociados)']);
                    ws.mergeCells('A' + rT1.number + ':' + t1End + rT1.number);
                    rT1.height = 22;
                    rT1.getCell(1).font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FF375623' } };
                    rT1.getCell(1).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFE2EFDA' } };
                    rT1.getCell(1).alignment = { vertical: 'middle', horizontal: 'left' };

                    var hdr1Vals = ['PROCESO'];
                    var hdr2Vals = [''];
                    centroKeys.forEach(function (cId) {
                        hdr1Vals.push(centrosObj[cId], '', '', '');
                        hdr2Vals.push('MP', 'MO', 'CIF', 'TOTAL');
                    });
                    hdr1Vals.push('TOTAL GENERAL', '', '', '');
                    hdr2Vals.push('MP', 'MO', 'CIF', 'TOTAL');

                    var h1 = ws.addRow(hdr1Vals);
                    var h2 = ws.addRow(hdr2Vals);
                    h1.height = 22;
                    h2.height = 20;

                    ws.mergeCells('A' + h1.number + ':A' + h2.number);
                    var colIdx = 2;
                    centroKeys.forEach(function (cId) {
                        var cNom   = centrosObj[cId];
                        var esAzul = (cNom === 'CHICLAYO' || cNom === 'BELLAVISTA');
                        var bgGrp  = esAzul ? 'FFB8CCE4' : 'FFC6D9A0';
                        var bgSub  = esAzul ? 'FFDCE6F1' : 'FFEBF1DE';
                        var fgTxt  = esAzul ? 'FF1F3A60' : 'FF274E13';

                        ws.mergeCells(colLetter(colIdx) + h1.number + ':' + colLetter(colIdx + 3) + h1.number);
                        for (var k = 0; k < 4; k++) {
                            var c1 = h1.getCell(colIdx + k);
                            var c2 = h2.getCell(colIdx + k);
                            c1.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: bgGrp } };
                            c1.font = { name: 'Calibri', size: 10.5, bold: true, color: { argb: fgTxt } };
                            c1.alignment = { horizontal: 'center', vertical: 'middle' };
                            c1.border = thin;

                            c2.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: bgSub } };
                            c2.font = { name: 'Calibri', size: 10, bold: true, color: { argb: fgTxt } };
                            c2.alignment = { horizontal: 'center', vertical: 'middle' };
                            c2.border = thin;
                        }
                        colIdx += 4;
                    });

                    // PROCESO + TOTAL GENERAL
                    [1, colIdx, colIdx + 1, colIdx + 2, colIdx + 3].forEach(function (ci) {
                        var c1 = h1.getCell(ci);
                        c1.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1D3A6D' } };
                        c1.font = { name: 'Calibri', size: 10.5, bold: true, color: { argb: 'FFFFFFFF' } };
                        c1.alignment = { horizontal: 'center', vertical: 'middle' };
                        c1.border = thin;

                        var c2 = h2.getCell(ci);
                        c2.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: ci === 1 ? 'FF1D3A6D' : 'FF2C3E50' } };
                        c2.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFFFFFFF' } };
                        c2.alignment = { horizontal: 'center', vertical: 'middle' };
                        c2.border = thin;
                    });
                    ws.mergeCells(colLetter(colIdx) + h1.number + ':' + colLetter(colIdx + 3) + h1.number);

                    elemFilas.forEach(function (f) {
                        var vals = [f.proceso || ''];
                        centroKeys.forEach(function (cId) {
                            var cd = (f.centros && f.centros[cId]) ? f.centros[cId] : { mp: 0, mo: 0, cif: 0, total: 0 };
                            vals.push(Number(cd.mp || 0), Number(cd.mo || 0), Number(cd.cif || 0), Number(cd.total || 0));
                        });
                        vals.push(
                            Number((f.total && f.total.mp) || 0),
                            Number((f.total && f.total.mo) || 0),
                            Number((f.total && f.total.cif) || 0),
                            Number((f.total && f.total.total) || 0)
                        );

                        var row = ws.addRow(vals);
                        row.height = 19;
                        row.eachCell({ includeEmpty: true }, function (cell, cN) {
                            cell.font = { name: 'Calibri', size: 10, bold: cN === 1 || cN >= numColsT1 - 3, color: { argb: 'FF0F172A' } };
                            cell.border = thin;
                            if (cN === 1) {
                                cell.alignment = { horizontal: 'left', vertical: 'middle' };
                            } else {
                                cell.numFmt = '#,##0.00';
                                cell.alignment = { horizontal: 'right', vertical: 'middle' };
                                if (cN === numColsT1) {
                                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFD1ECF1' } };
                                } else if ((cN - 1) % 4 === 0) {
                                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF1F5F9' } };
                                    cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF0F172A' } };
                                }
                            }
                        });
                    });

                    // Fila TOTAL
                    var totVals = ['TOTAL'];
                    centroKeys.forEach(function (cId) {
                        var tc = totCentros[cId] || { mp: 0, mo: 0, cif: 0, total: 0 };
                        totVals.push(Number(tc.mp || 0), Number(tc.mo || 0), Number(tc.cif || 0), Number(tc.total || 0));
                    });
                    totVals.push(Number(totGen.mp || 0), Number(totGen.mo || 0), Number(totGen.cif || 0), Number(totGen.total || 0));
                    var rTot1 = ws.addRow(totVals);
                    rTot1.height = 22;
                    rTot1.eachCell({ includeEmpty: true }, function (cell, cN) {
                        cell.font = { name: 'Calibri', size: 10.5, bold: true, color: { argb: 'FF0F172A' } };
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: cN === numColsT1 ? 'FFD4EDDA' : 'FFE9ECEF' } };
                        cell.border = thin;
                        if (cN > 1) {
                            cell.numFmt = '#,##0.00';
                            cell.alignment = { horizontal: 'right', vertical: 'middle' };
                        }
                    });

                    // Fila TOTAL 90
                    if (total90) {
                        var r90Vals = ['TOTAL 90', 'Sumatoria Saldo Contable Clase 90 (Costo Producción vs 90)'];
                        for (var pad = 1; pad < centroKeys.length * 4; pad++) { r90Vals.push(''); }
                        r90Vals.push(
                            Number(total90.mp || 0),
                            Number(total90.mo || 0),
                            Number(total90.cif || 0),
                            Number(total90.total || 0)
                        );
                        var rTot90 = ws.addRow(r90Vals);
                        rTot90.height = 22;
                        if (centroKeys.length > 0) {
                            ws.mergeCells('B' + rTot90.number + ':' + colLetter(1 + centroKeys.length * 4) + rTot90.number);
                        }
                        rTot90.eachCell({ includeEmpty: true }, function (cell, cN) {
                            cell.font = {
                                name: 'Calibri',
                                size: 10.5,
                                bold: cN === 1 || cN >= numColsT1 - 3,
                                italic: cN === 2,
                                color: { argb: 'FF1F3A60' }
                            };
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: cN === numColsT1 ? 'FFB8CCE4' : 'FFD9EDF7' } };
                            cell.border = thin;
                            if (cN >= numColsT1 - 3) {
                                cell.numFmt = '#,##0.00';
                                cell.alignment = { horizontal: 'right', vertical: 'middle' };
                            } else if (cN === 2) {
                                cell.alignment = { horizontal: 'right', vertical: 'middle' };
                            }
                        });
                    }

                    ws.addRow([]);
                    ws.addRow([]);
                }

                // ── TABLA 2 ──────────────────────────────────────────────────
                if (servicios.length > 0) {
                    var t2End = colLetter(numColsT2);
                    var rT2 = ws.addRow(['2. DISTRIBUCIÓN 90 - SERVICIOS PRORRATEADOS VS PROCESOS (DETALLE CIF)']);
                    ws.mergeCells('A' + rT2.number + ':' + t2End + rT2.number);
                    rT2.height = 22;
                    rT2.getCell(1).font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FF1F3A60' } };
                    rT2.getCell(1).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFD9E1F2' } };

                    var hdrT2 = ws.addRow(['Servicio Prorrateado'].concat(procesosT2).concat(['Total Servicio']));
                    hdrT2.height = 24;
                    hdrT2.eachCell(function (cell, cN) {
                        cell.font = { name: 'Calibri', size: 10.5, bold: true, color: { argb: 'FFFFFFFF' } };
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1D3A6D' } };
                        cell.alignment = { horizontal: cN === 1 ? 'left' : 'right', vertical: 'middle' };
                        cell.border = {
                            top:    { style: 'thin',   color: { argb: 'FF0F254A' } },
                            bottom: { style: 'medium', color: { argb: 'FFF59E0B' } },
                            left:   { style: 'thin',   color: { argb: 'FF2E4E87' } },
                            right:  { style: 'thin',   color: { argb: 'FF2E4E87' } }
                        };
                    });

                    servicios.forEach(function (it, idx) {
                        var rowVals = [it.servicio || ''];
                        procesosT2.forEach(function (proc) {
                            rowVals.push(Number((it.valores && it.valores[proc]) || 0));
                        });
                        rowVals.push(Number(it.total || 0));

                        var row = ws.addRow(rowVals);
                        row.height = 19;
                        var esPar = (idx % 2 === 1);

                        row.eachCell({ includeEmpty: true }, function (cell, cN) {
                            cell.font = { name: 'Calibri', size: 10, bold: cN === 1 || cN === numColsT2, color: { argb: 'FF0F172A' } };
                            cell.border = thin;
                            if (cN === 1) {
                                cell.alignment = { horizontal: 'left', vertical: 'middle' };
                            } else {
                                cell.numFmt = '#,##0.00';
                                cell.alignment = { horizontal: 'right', vertical: 'middle' };
                            }
                            if (cN === numColsT2) {
                                cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF1F5F9' } };
                            } else if (esPar) {
                                cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
                            }
                        });
                    });

                    var totT2Vals = ['TOTAL DISTRIBUIDO'];
                    procesosT2.forEach(function (proc) {
                        totT2Vals.push(Number(totProcT2[proc] || 0));
                    });
                    totT2Vals.push(granTotT2);

                    var rTot2 = ws.addRow(totT2Vals);
                    rTot2.height = 22;
                    rTot2.eachCell({ includeEmpty: true }, function (cell, cN) {
                        cell.font = { name: 'Calibri', size: 10.5, bold: true, color: { argb: 'FF0F172A' } };
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: cN === numColsT2 ? 'FFD4EDDA' : 'FFE9ECEF' } };
                        cell.border = thin;
                        if (cN > 1) {
                            cell.numFmt = '#,##0.00';
                            cell.alignment = { horizontal: 'right', vertical: 'middle' };
                        }
                    });
                }

                // Anchos de columna
                var colWidths = [{ width: 32 }];
                for (var cw = 2; cw <= maxCols; cw++) {
                    colWidths.push({ width: 16 });
                }
                ws.columns = colWidths;

                var archivo = String(res.archivo || 'DISTRIBUCION_90').replace(/[^A-Za-z0-9_\-\.]/g, '_') + '.xlsx';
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

    // Botón Exportar Excel
    $root.on('click', '.btn-exportar-d90', function (e) {
        e.preventDefault();
        if (!validarFiltros()) { return; }

        if (ultimoPayload && ultimaClaveFilt === claveFiltros()) {
            generarExcelD90(ultimoPayload);
            return;
        }

        consultarDatos(this, function (res) {
            generarExcelD90(res);
        });
    });

    // Carga inicial automática por defecto (paridad exacta con meta)
    if (fechaIni() && fechaFin()) {
        consultarDatos($('.btn-buscar-d90')[0]);
    }
});
