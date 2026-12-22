/* =========================================================================
   Opción: Cuadre Modelo (gestion-cuadre-modelo)
   Usa helpers globales SIC (general.js):
   sicCrearTabla, sicDescargarExcel, sicAjaxPost, sicInitSelect2, sicValidarForm, sicToast
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#cuadremodelo');
    if (!$root.length) { return; }

    function token()    { return $('#token').val(); }
    function idopcion() { return $('#idopcion').val(); }
    function esc(v)     { return $('<span>').text(v === null || v === undefined ? '' : String(v)).html(); }
    function fmt4(v)    { return Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 4, maximumFractionDigits: 4 }); }

    sicInitSelect2($root);

    var tablaCuadreEl = document.getElementById('tablaCuadreModelo');
    var tablaValidaEl = document.getElementById('tablaValidaCuadreModelo');
    var tablaCuadre   = null;
    var tablaValida   = null;

    function poblarComboPeriodos(combo) {
        var html = '<option value="">SELECCIONE OPCION</option>';
        $.each(combo || {}, function (k, v) {
            if (String(k) !== '') {
                html += '<option value="' + esc(k) + '">' + esc(v) + '</option>';
            }
        });
        $('#periodo_inicio_id, #periodo_fin_id').html(html).val('');
        limpiarComboModelos();
        sicInitSelect2($root);
    }

    function limpiarComboModelos() {
        $('#asiento_modelo_id').html('<option value="">SELECCIONE OPCION</option>').val('');
    }

    function ocultarPaneles() {
        $('#panelCuadreModelo, #panelValidaCuadreModelo').addClass('ocultar');
    }

    function cargarComboAsientoModelo() {
        var anio = $('#anio').val();
        var pi   = $('#periodo_inicio_id').val();
        var pf   = $('#periodo_fin_id').val();

        if (!anio || !pi || !pf) {
            limpiarComboModelos();
            sicInitSelect2($root);
            return;
        }

        sicAjaxPost('/ajax-combo-asiento-modelo', {
            _token: token(),
            anio: anio,
            periodo_inicio_id: pi,
            periodo_fin_id: pf
        }, {
            mensaje: 'Cargando asientos modelo…',
            onSuccess: function (r) {
                var html = '<option value="">SELECCIONE OPCION</option>';
                if (r && r.success && Array.isArray(r.data)) {
                    r.data.forEach(function (item) {
                        html += '<option value="' + esc(item.ASIENTO_MODELO_ID) + '">' + esc(item.ASIENTO_MODELO_NOMBRE) + '</option>';
                    });
                }
                $('#asiento_modelo_id').html(html).val('');
                sicInitSelect2($root);
            }
        });
    }

    // ── Cambiar año ─────────────────────────────────────────────────────
    $('#anio').on('change', function () {
        var anio = $(this).val();
        ocultarPaneles();
        if (!anio) {
            poblarComboPeriodos({});
            return;
        }
        sicAjaxPost('/ajax-combo-periodo-xanio-xempresa', { _token: token(), anio: anio }, {
            mensaje: 'Cargando periodos…',
            onSuccess: function (r) {
                if (r && r.success) {
                    poblarComboPeriodos(r.data || {});
                }
            }
        });
    });

    // ── Cambiar periodo inicio / fin ────────────────────────────────────
    $('#periodo_inicio_id, #periodo_fin_id').on('change', function () {
        ocultarPaneles();
        cargarComboAsientoModelo();
    });

    // ── Limpiar panel si limpia asiento modelo ──────────────────────────
    $('#asiento_modelo_id').on('change', function () {
        if (!$(this).val()) {
            $('#panelCuadreModelo').addClass('ocultar');
            if (tablaCuadre) { tablaCuadre.setData([]); }
        }
    });

    // ── Inicializar tabla Cuadre por Modelo (5 columnas exactas de meta) ─
    function initTablaCuadre(datos) {
        if (tablaCuadre) {
            tablaCuadre.setData(datos);
            tablaCuadre.redraw(true);
            return;
        }

        tablaCuadre = sicCrearTabla(tablaCuadreEl, {
            data: datos,
            layout: 'fitColumns',
            paginationSize: 100,
            placeholder: 'No se encontraron cuentas para el asiento modelo seleccionado.',
            rowFormatter: function (row) {
                var d  = row.getData();
                var el = row.getElement();
                el.classList.remove('sic-fila-destino');
                if (Number(d.MAX_IND_PRODUCTO) === 2) {
                    el.classList.add('sic-fila-destino');
                }
            },
            onDblClick: function (data) {
                if (!data || !data.nro_cuenta) { return; }
                exportarExcelCuadreModelo(data.nro_cuenta);
            },
            columns: [
                {
                    title: 'NRO CUENTA', field: 'nro_cuenta', minWidth: 140, headerFilter: 'input',
                    bottomCalc: function () { return 'TOTALES:'; }
                },
                { title: 'NOMBRE', field: 'nombre', minWidth: 280, headerFilter: 'input' },
                {
                    title: 'TOTAL DEBE', field: 'TOTAL_DEBE', minWidth: 160, hozAlign: 'right', cssClass: 'sic-num',
                    formatter: function (c) { return fmt4(c.getValue()); },
                    bottomCalc: 'sum', bottomCalcFormatter: function (c) { return fmt4(c.getValue()); }
                },
                {
                    title: 'TOTAL HABER', field: 'TOTAL_HABER', minWidth: 160, hozAlign: 'right', cssClass: 'sic-num',
                    formatter: function (c) { return fmt4(c.getValue()); },
                    bottomCalc: 'sum', bottomCalcFormatter: function (c) { return fmt4(c.getValue()); }
                },
                { title: 'IND PRODUCTO', field: 'MAX_IND_PRODUCTO', width: 130, hozAlign: 'center' }
            ]
        });
    }

    // ── Inicializar tabla Validación Masiva (6 columnas exactas de meta) ─
    function initTablaValida(datos) {
        if (tablaValida) {
            tablaValida.setData(datos);
            tablaValida.redraw(true);
            return;
        }

        tablaValida = sicCrearTabla(tablaValidaEl, {
            data: datos,
            layout: 'fitColumns',
            paginationSize: 25,
            placeholder: 'No se encontraron asientos modelo en el rango de periodos.',
            rowFormatter: function (row) {
                var d  = row.getData();
                var el = row.getElement();
                el.classList.remove('sic-fila-descuadrada', 'sic-fila-cuadrada');
                if (Math.abs(Number(d.DIFERENCIA || 0)) > 0.0001) {
                    el.classList.add('sic-fila-descuadrada');
                } else {
                    el.classList.add('sic-fila-cuadrada');
                }
            },
            onDblClick: function (data) {
                if (!data || !data.ASIENTO_MODELO_ID) { return; }
                $('#asiento_modelo_id').val(data.ASIENTO_MODELO_ID).trigger('change');
                ejecutarGenerarCuadre();
            },
            columns: [
                { title: 'ID MODELO', field: 'ASIENTO_MODELO_ID', minWidth: 140, headerFilter: 'input' },
                { title: 'NOMBRE ASIENTO MODELO', field: 'ASIENTO_MODELO_NOMBRE', minWidth: 260, headerFilter: 'input' },
                { title: 'TOTAL DEBE', field: 'TOTAL_DEBE', minWidth: 140, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmt4(c.getValue()); } },
                { title: 'TOTAL HABER', field: 'TOTAL_HABER', minWidth: 140, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmt4(c.getValue()); } },
                {
                    title: 'DIFERENCIA', field: 'DIFERENCIA', minWidth: 140, hozAlign: 'right', cssClass: 'sic-num',
                    formatter: function (c) { return '<strong>' + fmt4(c.getValue()) + '</strong>'; }
                },
                {
                    title: 'ESTADO', field: 'ESTADO', width: 140, hozAlign: 'center',
                    formatter: function (c) {
                        var v = c.getValue();
                        if (v === 'DESCUADRADO') {
                            return '<span class="badge bg-danger">DESCUADRADO</span>';
                        }
                        return '<span class="badge bg-success">CUADRADO</span>';
                    }
                }
            ]
        });
    }

    // ── Botón GENERAR CUADRE ────────────────────────────────────────────
    function ejecutarGenerarCuadre() {
        var $form = $('#formFiltrosCuadreModelo');
        if (!sicValidarForm($form)) { return; }
        if (!$('#asiento_modelo_id').val()) {
            Swal.fire({ icon: 'warning', title: 'Validación', text: 'Seleccione un asiento modelo.', confirmButtonColor: '#1d3a6d' });
            return;
        }

        sicAjaxPost('/ajax-lista-cuadre-modelo', {
            _token: token(),
            anio: $('#anio').val(),
            periodo_inicio_id: $('#periodo_inicio_id').val(),
            periodo_fin_id: $('#periodo_fin_id').val(),
            asiento_modelo_id: $('#asiento_modelo_id').val(),
            idopcion: idopcion()
        }, {
            mensaje: 'Generando cuadre del modelo…',
            btn: $root.find('.buscarcuadrmodelo'),
            onSuccess: function (r) {
                if (!r || !r.success) {
                    sicToast((r && r.message) || 'No se pudo generar el cuadre.', 'error');
                    return;
                }
                $('#panelValidaCuadreModelo').addClass('ocultar');
                $('#panelCuadreModelo').removeClass('ocultar');
                initTablaCuadre(r.data || []);
            }
        });
    }

    $root.on('click', '.buscarcuadrmodelo', function (e) {
        e.preventDefault();
        ejecutarGenerarCuadre();
    });

    // ── Botón VALIDAR DESCUADRES ────────────────────────────────────────
    $root.on('click', '.validarcuadrmodelo', function (e) {
        e.preventDefault();
        var $form = $('#formFiltrosCuadreModelo');
        if (!sicValidarForm($form)) { return; }

        sicAjaxPost('/ajax-validar-cuadre-modelo', {
            _token: token(),
            anio: $('#anio').val(),
            periodo_inicio_id: $('#periodo_inicio_id').val(),
            periodo_fin_id: $('#periodo_fin_id').val(),
            idopcion: idopcion()
        }, {
            mensaje: 'Validando descuadres en modelos…',
            btn: $(this),
            onSuccess: function (r) {
                if (!r || !r.success) {
                    sicToast((r && r.message) || 'No se pudo validar los modelos.', 'error');
                    return;
                }
                $('#panelCuadreModelo').addClass('ocultar');
                $('#panelValidaCuadreModelo').removeClass('ocultar');
                initTablaValida(r.data || []);
            }
        });
    });

    // ── Botón EXPORTAR EXCEL (consolidado o detalle por doble clic) ─────
    function exportarExcelCuadreModelo(nroCuenta) {
        var anio = $('#anio').val();
        var pi   = $('#periodo_inicio_id').val();
        var pf   = $('#periodo_fin_id').val();
        var mod  = $('#asiento_modelo_id').val();

        if (!anio || !pi || !pf || !mod) {
            Swal.fire({
                icon: 'warning',
                title: 'Validación',
                text: 'Seleccione año, periodo inicio, periodo fin y asiento modelo antes de exportar.',
                confirmButtonColor: '#1d3a6d'
            });
            return;
        }

        // Si es consolidado y la tabla ya tiene datos visibles, exportar con sicDescargarExcel
        if (!nroCuenta && tablaCuadre && !$('#panelCuadreModelo').hasClass('ocultar') && (tablaCuadre.getData() || []).length > 0) {
            sicDescargarExcel(tablaCuadre, 'Consolidado_Cuadre_Modelo', 'Reporte');
            return;
        }

        // Consultar al servidor y exportar .xlsx real vía ExcelJS
        sicAjaxPost('/exportar-excel-cuadre-modelo', {
            _token: token(),
            anio: anio,
            periodo_inicio_id: pi,
            periodo_fin_id: pf,
            asiento_modelo_id: mod,
            nro_cuenta: nroCuenta || '',
            formato: 'json'
        }, {
            mensaje: nroCuenta ? ('Exportando detalle cuenta ' + nroCuenta + '…') : 'Exportando consolidado…',
            onSuccess: function (r) {
                if (!r || !r.success) {
                    sicToast((r && r.message) || 'No se pudo exportar.', 'error');
                    return;
                }
                var rows = r.data || [];
                if (!rows.length) {
                    sicToast('Sin datos para el rango seleccionado.', 'info');
                    return;
                }
                generarXlsxDesdeJson(rows, (r.titulo || 'Cuadre_Modelo') + '.xlsx', 'Reporte', r.tipo === 'detalle');
            }
        });
    }

    $root.on('click', '.exportarcuadrmodelo', function (e) {
        e.preventDefault();
        exportarExcelCuadreModelo(null);
    });

    function generarXlsxDesdeJson(rows, filename, sheetName, esDetalle) {
        if (typeof ExcelJS === 'undefined') {
            sicToast('No se pudo cargar ExcelJS.', 'error');
            return;
        }
        abrircargando('Generando archivo Excel (.xlsx)…');

        setTimeout(function () {
            try {
                var wb = new ExcelJS.Workbook();
                wb.creator = 'SIC - Sistema Integral Contable';
                var ws = wb.addWorksheet((sheetName || 'Reporte').substring(0, 31), { views: [{ state: 'frozen', ySplit: 1 }] });

                var keys = Object.keys(rows[0]);
                var headers = keys.map(function (k) { return k.replace(/_/g, ' ').toUpperCase(); });
                var hdr = ws.addRow(headers);
                hdr.height = 26;
                hdr.eachCell(function (cell) {
                    cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1D3A6D' } };
                    cell.alignment = { vertical: 'middle', horizontal: 'center' };
                    cell.border = { bottom: { style: 'medium', color: { argb: 'FFF59E0B' } } };
                });

                var widths = headers.map(function (h) { return Math.max(h.length + 4, 14); });
                var sumDebe = 0, sumHaber = 0;

                rows.forEach(function (item) {
                    var vals = keys.map(function (k, idx) {
                        var v = item[k];
                        var esNum = k.indexOf('CAN_') !== -1 || k.indexOf('TOTAL_') !== -1;
                        if (esNum && v !== null && v !== undefined && v !== '') {
                            var num = Number(v);
                            if (k === 'CAN_DEBE_MN' || k === 'TOTAL_DEBE') { sumDebe += num; }
                            if (k === 'CAN_HABER_MN' || k === 'TOTAL_HABER') { sumHaber += num; }
                            return num;
                        }
                        if (v === null || v === undefined) { return ''; }
                        var s = String(v).trim();
                        if (s.length + 3 > widths[idx]) { widths[idx] = Math.min(s.length + 3, 45); }
                        return s;
                    });
                    var r = ws.addRow(vals);
                    r.eachCell(function (cell, colIdx) {
                        var k = keys[colIdx - 1] || '';
                        if (k.indexOf('CAN_') !== -1 || k.indexOf('TOTAL_') !== -1) {
                            cell.numFmt = '#,##0.0000';
                            cell.alignment = { horizontal: 'right' };
                        }
                    });
                });

                // Fila de totales generales
                var totRowVals = keys.map(function () { return ''; });
                totRowVals[0] = 'TOTALES GENERALES';
                var idxDebe  = keys.indexOf(esDetalle ? 'CAN_DEBE_MN' : 'TOTAL_DEBE');
                var idxHaber = keys.indexOf(esDetalle ? 'CAN_HABER_MN' : 'TOTAL_HABER');
                if (idxDebe !== -1)  { totRowVals[idxDebe]  = sumDebe; }
                if (idxHaber !== -1) { totRowVals[idxHaber] = sumHaber; }

                var tr = ws.addRow(totRowVals);
                tr.eachCell(function (cell, colIdx) {
                    cell.font = { name: 'Calibri', size: 11, bold: true };
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFE2E8F0' } };
                    if (colIdx - 1 === idxDebe || colIdx - 1 === idxHaber) {
                        cell.numFmt = '#,##0.0000';
                        cell.alignment = { horizontal: 'right' };
                    }
                });

                ws.columns = widths.map(function (w) { return { width: w }; });

                wb.xlsx.writeBuffer().then(function (buf) {
                    var blob = new Blob([buf], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                    var url  = window.URL.createObjectURL(blob);
                    var a    = document.createElement('a');
                    a.href = url;
                    a.download = filename;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    window.URL.revokeObjectURL(url);
                    cerrarcargando();
                });
            } catch (err) {
                cerrarcargando();
                sicToast('Error al generar Excel.', 'error');
            }
        }, 50);
    }
});
