(function () {
    'use strict';

    function ruta(path) {
        return (window.baseUrl || '').replace(/\/$/, '') + path;
    }

    function fmtNum4(cell) {
        var v = cell.getValue();
        if (v === null || v === undefined || v === '') { return ''; }
        return Number(v).toLocaleString('es-PE', { minimumFractionDigits: 4, maximumFractionDigits: 4 });
    }

    $(function () {
        var $root = $('#situacionFinancieraNava');
        if (!$root.length) { return; }

        var idopcion = $root.data('idopcion') || $('#idopcion').val();
        var tablaReporte = null;
        var tablaExcel = null;

        sicInitSelect2($root);

        function inicializarTablaExcel(datos) {
            if (tablaExcel) {
                tablaExcel.setData(datos || []);
                return;
            }
            tablaExcel = sicCrearTabla('#tablaDatosExcelNava', {
                layout: 'fitColumns',
                data: datos || [],
                pagination: false,
                placeholder: 'No hay datos del Excel importado.',
                columns: [
                    { title: 'NOMBRE EXCEL', field: 'NOMBRE', minWidth: 260 },
                    { title: 'MONTO EXCEL',  field: 'MONTO',  minWidth: 160, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum4 }
                ]
            });
        }

        function inicializarTablaReporte(periodos, datos) {
            var usarScroll = (periodos || []).length + 3 > 8;
            var cols = [
                { title: 'ESTADO DE SITUACIÓN FINANCIERA NAVA', field: 'TITULO', minWidth: 280, frozen: usarScroll }
            ];

            (periodos || []).forEach(function (p) {
                cols.push({
                    title: p.label,
                    field: p.cod,
                    minWidth: 140,
                    hozAlign: 'right',
                    cssClass: 'sic-num',
                    formatter: fmtNum4
                });
            });

            cols.push({ title: 'TOTAL', field: 'TOTAL', minWidth: 145, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum4 });
            cols.push({ title: 'EXCEL', field: 'EXCEL', minWidth: 145, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum4 });

            if (tablaReporte) {
                tablaReporte.destroy();
                tablaReporte = null;
            }

            tablaReporte = sicCrearTabla('#tablaSfNava', {
                layout: cols.length <= 8 ? 'fitColumns' : 'fitDataStretch',
                data: datos || [],
                pagination: false,
                placeholder: 'Seleccione los filtros, adjunte el Excel y haga clic en Generar.',
                columns: cols,
                rowFormatter: function (row) {
                    var d = row.getData();
                    var el = row.getElement();
                    var cab = String(d.IND_CAB || '');
                    el.classList.remove('sic-sf-cab-b', 'sic-sf-cab-c', 'sic-sf-cab-d', 'sic-sf-cab-f', 'sic-sf-cab-gh', 'sic-row-conciliado');

                    if (cab === 'B') { el.classList.add('sic-sf-cab-b'); }
                    else if (cab === 'C') { el.classList.add('sic-sf-cab-c'); }
                    else if (cab === 'D') { el.classList.add('sic-sf-cab-d'); }
                    else if (cab === 'F') { el.classList.add('sic-sf-cab-f'); }
                    else if (cab === 'G' || cab === 'H') { el.classList.add('sic-sf-cab-gh'); }

                    if (d.MATCH_EXCEL) {
                        el.classList.add('sic-row-conciliado');
                    }
                }
            });
        }

        function poblarPeriodos(anio) {
            var $ini = $('#periodo_inicio_id');
            var $fin = $('#periodo_fin_id');

            if (!anio) {
                $ini.empty().append(new Option('SELECCIONE OPCION', '')).val('').trigger('change.select2');
                $fin.empty().append(new Option('SELECCIONE OPCION', '')).val('').trigger('change.select2');
                return;
            }

            sicAjaxPost('/ajax-combo-periodo-xanio-xempresa', {
                _token: $('#token').val() || $('meta[name="csrf-token"]').attr('content'),
                anio: anio
            }, {
                mensaje: 'Cargando períodos…',
                onSuccess: function (res) {
                    var data = (res && res.data) ? res.data : {};
                    [$ini, $fin].forEach(function ($sel) {
                        $sel.empty().append(new Option('SELECCIONE OPCION', ''));
                        Object.keys(data).forEach(function (k) {
                            if (k === '') { return; }
                            $sel.append(new Option(data[k], k));
                        });
                        $sel.val('').trigger('change.select2');
                    });
                }
            });
        }

        $root.on('change', '#anio', function () {
            poblarPeriodos($(this).val());
        });

        try { inicializarTablaReporte([], []); } catch (e) { console.error(e); }
        try { inicializarTablaExcel([]); } catch (e) { console.error(e); }

        function exportarMultiHojaSf(res) {
            if (typeof ExcelJS === 'undefined') {
                sicToast('No se pudo cargar ExcelJS para generar el archivo .xlsx.', 'error');
                return;
            }
            abrircargando('Generando Excel (.xlsx) Situación Financiera Nava…');
            setTimeout(function () {
                try {
                    var wb = new ExcelJS.Workbook();
                    wb.creator = 'SIC - Sistema Integral Contable';
                    wb.created = new Date();

                    var periodos = res.periodos || [];
                    var hojas = res.hojas || [];

                    hojas.forEach(function (hoja) {
                        var ws = wb.addWorksheet(String(hoja.nombre || 'Hoja').substring(0, 31), {
                            views: [{ state: 'frozen', ySplit: 5 }]
                        });

                        var totalCols = periodos.length + 3;
                        ws.addRow([res.empresa || '']);
                        ws.addRow([hoja.titulo || 'ESTADO DE SITUACIÓN FINANCIERA NAVA']);
                        ws.addRow([res.subtitulo || '']);
                        ws.addRow([]);

                        for (var rIdx = 1; rIdx <= 3; rIdx++) {
                            ws.mergeCells(rIdx, 1, rIdx, totalCols);
                            var c = ws.getCell(rIdx, 1);
                            c.font = { name: 'Calibri', size: rIdx === 1 ? 13 : 11, bold: true, color: { argb: 'FF1D3A6D' } };
                            c.alignment = { horizontal: 'center', vertical: 'middle' };
                        }

                        var headers = ['CONCEPTO'];
                        periodos.forEach(function (p) { headers.push(p.label); });
                        headers.push('TOTAL', 'EXCEL');

                        var headerRow = ws.addRow(headers);
                        headerRow.height = 24;
                        headerRow.eachCell(function (cell) {
                            cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1D3A6D' } };
                            cell.alignment = { vertical: 'middle', horizontal: 'center' };
                        });

                        (hoja.rows || []).forEach(function (item) {
                            var vals = [item.TITULO || ''];
                            periodos.forEach(function (p) {
                                vals.push(item[p.cod] !== null && item[p.cod] !== undefined ? Number(item[p.cod]) : '');
                            });
                            vals.push(item.TOTAL !== null && item.TOTAL !== undefined ? Number(item.TOTAL) : '');
                            vals.push(item.EXCEL !== null && item.EXCEL !== undefined ? Number(item.EXCEL) : '');

                            var r = ws.addRow(vals);
                            r.height = 20;
                            var cab = String(item.IND_CAB || '');
                            var esBold = ['B', 'C', 'D', 'F', 'G', 'H'].indexOf(cab) !== -1;

                            r.eachCell({ includeEmpty: true }, function (cell, colNumber) {
                                cell.font = { name: 'Calibri', size: 10.5, bold: esBold, color: { argb: 'FF0F172A' } };
                                if (colNumber > 1) {
                                    cell.alignment = { vertical: 'middle', horizontal: 'right' };
                                    if (typeof cell.value === 'number') {
                                        cell.numFmt = '#,##0.00';
                                    }
                                } else {
                                    cell.alignment = { vertical: 'middle', horizontal: 'left' };
                                }
                                if (item.MATCH_EXCEL) {
                                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFE8F5E9' } };
                                } else if (cab === 'B' || cab === 'G' || cab === 'H') {
                                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFDBEAFE' } };
                                } else if (cab === 'C' || cab === 'F') {
                                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF1F5F9' } };
                                }
                            });
                        });

                        ws.getColumn(1).width = 48;
                        for (var ci = 2; ci <= totalCols; ci++) {
                            ws.getColumn(ci).width = 18;
                        }
                    });

                    wb.xlsx.writeBuffer().then(function (buffer) {
                        var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                        var url = window.URL.createObjectURL(blob);
                        var a = document.createElement('a');
                        a.href = url;
                        a.download = (res.nombre_archivo || 'SITUACION_FINANCIERA_NAVA') + '.xlsx';
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                        window.URL.revokeObjectURL(url);
                        cerrarcargando();
                        sicToast('Excel (.xlsx) generado correctamente');
                    }).catch(function (err) {
                        cerrarcargando();
                        sicToast('Error al generar Excel: ' + (err.message || err), 'error');
                    });
                } catch (err) {
                    cerrarcargando();
                    sicToast('Error al generar Excel: ' + (err.message || err), 'error');
                }
            }, 80);
        }

        $root.on('click', '.buscarsf', function () {
            var $form = $('#formSfNava');
            if (!sicValidarForm($form)) { return; }

            var fileInput = $('#file_excel')[0];
            if (!fileInput || !fileInput.files || !fileInput.files.length) {
                sicToast('Debe importar un archivo Excel antes de buscar.', 'warning');
                return;
            }

            var fd = new FormData();
            fd.append('_token', $('#token').val());
            fd.append('idopcion', idopcion);
            fd.append('anio', $('#anio').val());
            fd.append('periodo_inicio_id', $('#periodo_inicio_id').val());
            fd.append('periodo_fin_id', $('#periodo_fin_id').val());
            fd.append('reporte', $('#reporte').val());
            fd.append('file_excel', fileInput.files[0]);

            abrircargando('Generando Estado de Situación Financiera Nava…');
            $.ajax({
                url: ruta('/ajax-buscar-situacion-financiera-nava'),
                type: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                success: function (res) {
                    cerrarcargando();
                    if (!res || !res.success) {
                        sicToast((res && res.message) || 'No se pudo generar el reporte.', 'error');
                        return;
                    }
                    var repRows = res.reporte || [];
                    var excRows = res.datos_excel || [];
                    $('#countReporteSf').text(repRows.length);
                    $('#countExcelSf').text(excRows.length);

                    inicializarTablaReporte(res.periodos || [], repRows);
                    inicializarTablaExcel(excRows);

                    var tabEl = document.getElementById('tabBtnReporteSf');
                    if (tabEl && window.bootstrap) {
                        bootstrap.Tab.getOrCreateInstance(tabEl).show();
                    }
                    sicToast('Reporte generado correctamente');
                },
                error: function (xhr) {
                    cerrarcargando();
                    window.sicErrorAjax(xhr);
                }
            });
        });

        $root.on('click', '.descargararchivo', function () {
            var $form = $('#formSfNava');
            if (!sicValidarForm($form)) { return; }

            var fileInput = $('#file_excel')[0];
            if (!fileInput || !fileInput.files || !fileInput.files.length) {
                sicToast('Debe importar un archivo Excel antes de descargar.', 'warning');
                return;
            }

            var fd = new FormData();
            fd.append('_token', $('#token').val());
            fd.append('idopcion', idopcion);
            fd.append('anio', $('#anio').val());
            fd.append('periodo_inicio_id', $('#periodo_inicio_id').val());
            fd.append('periodo_fin_id', $('#periodo_fin_id').val());
            fd.append('reporte', $('#reporte').val());
            fd.append('file_excel', fileInput.files[0]);

            abrircargando('Preparando datos para Excel…');
            $.ajax({
                url: ruta('/descargar-situacion-financiera-nava-excel'),
                type: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                success: function (res) {
                    cerrarcargando();
                    if (!res || !res.success) {
                        sicToast((res && res.message) || 'No se pudo exportar el Excel.', 'error');
                        return;
                    }
                    exportarMultiHojaSf(res);
                },
                error: function (xhr) {
                    cerrarcargando();
                    window.sicErrorAjax(xhr);
                }
            });
        });

        // Redibujar Tabulator al cambiar pestaña
        $root.on('shown.bs.tab', 'button[data-bs-toggle="tab"]', function (e) {
            if (e.target.id === 'tabBtnExcelSf' && tablaExcel) {
                tablaExcel.redraw(true);
            } else if (e.target.id === 'tabBtnReporteSf' && tablaReporte) {
                tablaReporte.redraw(true);
            }
        });
    });
})();
