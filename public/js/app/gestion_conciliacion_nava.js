(function () {
    'use strict';

    function ruta(path) {
        return (window.baseUrl || '').replace(/\/$/, '') + path;
    }

    function fmtNum(cell) {
        var val = Number(cell.getValue() || 0);
        return val.toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    $(function () {
        var $root = $('#gestionConciliacionNava');
        if (!$root.length) { return; }

        var idopcion = $root.data('idopcion') || $('#idopcion').val();
        var tabla = null;

        sicInitSelect2($root);

        var columnasConciliacion = [
            { title: 'NAVA_COMPRO',      field: 'NAVA_COMPRO',      minWidth: 110 },
            { title: 'NAVA_FECHA',       field: 'NAVA_FECHA',       minWidth: 95, hozAlign: 'center' },
            { title: 'NAVA_GLOSA',       field: 'NAVA_GLOSA',       minWidth: 180 },
            { title: 'NAVA_NRODOC',      field: 'NAVA_NRODOC',      minWidth: 110 },
            { title: 'NAVA_NROREF',      field: 'NAVA_NROREF',      minWidth: 120 },
            { title: 'NAVA_CUENTA',      field: 'NAVA_CUENTA',      minWidth: 100 },
            { title: 'NAVA_DESCRI',      field: 'NAVA_DESCRI',      minWidth: 160 },
            { title: 'NAVA_NOMORI',      field: 'NAVA_NOMORI',      minWidth: 110 },
            { title: 'NAVA_MES_AS',      field: 'NAVA_MES_AS',      minWidth: 90, hozAlign: 'center' },
            { title: 'NAVA_CCOSTO',      field: 'NAVA_CCOSTO',      minWidth: 95 },
            { title: 'NAVA_CODSCC',      field: 'NAVA_CODSCC',      minWidth: 95 },
            { title: 'NAVA_CODPOS',      field: 'NAVA_CODPOS',      minWidth: 95 },
            { title: 'NAVA_DEBE',        field: 'NAVA_DEBE',        minWidth: 110, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum, bottomCalc: 'sum', bottomCalcFormatter: fmtNum },
            { title: 'NAVA_HABER',       field: 'NAVA_HABER',       minWidth: 110, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum, bottomCalc: 'sum', bottomCalcFormatter: fmtNum },
            { title: 'NAVA_RUCREF',      field: 'NAVA_RUCREF',      minWidth: 115 },
            { title: 'NAVA_MONEDA',      field: 'NAVA_MONEDA',      minWidth: 85, hozAlign: 'center' },
            { title: 'SIC_PERIODO',      field: 'SIC_PERIODO',      minWidth: 95, hozAlign: 'center' },
            { title: 'SIC_CUENTA',       field: 'SIC_CUENTA',       minWidth: 100 },
            { title: 'SIC_MONEDA',       field: 'SIC_MONEDA',       minWidth: 85, hozAlign: 'center' },
            { title: 'SIC_RUC_DNI',      field: 'SIC_RUC_DNI',      minWidth: 115 },
            { title: 'SIC_TIPO_DOC',     field: 'SIC_TIPO_DOC',     minWidth: 95, hozAlign: 'center' },
            { title: 'SIC_SERIE',        field: 'SIC_SERIE',        minWidth: 85 },
            { title: 'SIC_CORRELATIVO',  field: 'SIC_CORRELATIVO',  minWidth: 115 },
            { title: 'SIC_FECHA_VENC',   field: 'SIC_FECHA_VENC',   minWidth: 105, hozAlign: 'center' },
            { title: 'SIC_GLOSA',        field: 'SIC_GLOSA',        minWidth: 180 },
            { title: 'SIC_DEBE',         field: 'SIC_DEBE',         minWidth: 110, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum, bottomCalc: 'sum', bottomCalcFormatter: fmtNum },
            { title: 'SIC_HABER',        field: 'SIC_HABER',        minWidth: 110, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum, bottomCalc: 'sum', bottomCalcFormatter: fmtNum },
            { title: 'SIC_CATEGORIA',    field: 'SIC_CATEGORIA',    minWidth: 110 },
            { title: 'DIFERENCIA_DEBE',  field: 'DIFERENCIA_DEBE',  minWidth: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum, bottomCalc: 'sum', bottomCalcFormatter: fmtNum },
            { title: 'DIFERENCIA_HABER', field: 'DIFERENCIA_HABER', minWidth: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum, bottomCalc: 'sum', bottomCalcFormatter: fmtNum },
            { title: 'ESTADO_FINAL',     field: 'ESTADO_FINAL',     minWidth: 130, hozAlign: 'center' }
        ];

        tabla = sicCrearTabla('#tablaConciliacionNava', {
            data: [],
            columns: columnasConciliacion,
            placeholder: 'Seleccione los filtros y haga clic en "Conciliar Excel" para generar la auditoría.',
            rowFormatter: function (row) {
                var estado = (row.getData().ESTADO_FINAL || '').toUpperCase();
                var el = row.getElement();
                el.classList.remove('sic-row-conciliado', 'sic-row-diferencia', 'sic-row-error');
                if (estado === 'CONCILIADO') {
                    el.classList.add('sic-row-conciliado');
                } else if (estado === 'DIFERENCIA') {
                    el.classList.add('sic-row-diferencia');
                } else if (estado === 'SOLO EN NAVA' || estado === 'SOLO EN SIC') {
                    el.classList.add('sic-row-error');
                }
            }
        });

        function poblarComboPeriodos(anio) {
            var $sel = $('#periodo_id');
            if (!anio) {
                $sel.empty().append('<option value="">SELECCIONE OPCION</option>').val('').trigger('change');
                return;
            }
            sicAjaxPost('/ajax-combo-periodo-xanio-xempresa', {
                _token: $('#token').val(),
                anio: anio
            }, {
                mensaje: 'Cargando períodos…',
                onSuccess: function (res) {
                    $sel.empty();
                    var data = (res && res.data) ? res.data : {};
                    $sel.append($('<option>', { value: '', text: 'SELECCIONE OPCION' }));
                    Object.keys(data).forEach(function (k) {
                        if (k === '') { return; }
                        $sel.append($('<option>', { value: k, text: data[k] }));
                    });
                    $sel.val('').trigger('change');
                }
            });
        }

        function verificarCargaExistente() {
            var anio = $('#anio').val();
            var periodoId = $('#periodo_id').val();
            var tipoAsientoId = $('#tipo_asiento_id').val();

            if (!anio || !periodoId || !tipoAsientoId) {
                $('#btnConciliarTop').prop('disabled', true);
                $('#divVerificarCarga').html('');
                return;
            }

            sicAjaxPost('/ajax-verificar-carga-existente-nava', {
                _token: $('#token').val(),
                anio: anio,
                periodo_id: periodoId,
                tipo_asiento_id: tipoAsientoId
            }, {
                loader: false,
                onSuccess: function (res) {
                    if (res && res.existe) {
                        $('#btnConciliarTop').prop('disabled', false);
                        $('#divVerificarCarga').html(
                            '<div class="sic-nava-status sic-nava-status-ok">' +
                                '<i class="bi bi-check-circle-fill"></i> ' +
                                '<span><strong>¡Data Lista!</strong> Se detectó la ' + $('<span>').text(res.mensaje).html() +
                                ' (' + Number(res.total || 0).toLocaleString('es-PE') + ' registros). Puede conciliar ahora.</span>' +
                            '</div>'
                        );
                    } else {
                        $('#btnConciliarTop').prop('disabled', true);
                        var totalEmp = Number((res && res.total_empresa) || 0);
                        var diag = totalEmp > 0
                            ? ' (Se hallaron ' + totalEmp.toLocaleString('es-PE') + ' registros totales para tu empresa, pero ninguno para estos filtros específicos.)'
                            : ' (No hay registros para esta empresa en la tabla de Nava.)';
                        $('#divVerificarCarga').html(
                            '<div class="sic-nava-status sic-nava-status-warn">' +
                                '<i class="bi bi-exclamation-triangle-fill"></i> ' +
                                '<span><strong>Sin Carga detectada:</strong> Debe subir el archivo Excel para este período antes de conciliar.' +
                                '<small class="d-block opacity-75">' + diag + '</small></span>' +
                            '</div>'
                        );
                    }
                }
            });
        }

        function exportarConciliacionXlsx(rows, nombreArchivo) {
            if (typeof ExcelJS === 'undefined') {
                sicToast('No se pudo cargar ExcelJS para generar el archivo .xlsx.', 'error');
                return;
            }
            abrircargando('Generando Excel de Auditoría (.xlsx)…');
            setTimeout(function () {
                try {
                    var wb = new ExcelJS.Workbook();
                    wb.creator = 'SIC - Sistema Integral Contable';
                    wb.created = new Date();

                    var ws = wb.addWorksheet('Conciliacion Nava', {
                        views: [{ state: 'frozen', ySplit: 1 }]
                    });

                    var headers = columnasConciliacion.map(function (c) { return c.title; });
                    var headerRow = ws.addRow(headers);
                    headerRow.height = 26;

                    headerRow.eachCell(function (cell, colNumber) {
                        var bg = 'FF0F172A';
                        if (colNumber <= 16) { bg = 'FF1F804D'; }
                        else if (colNumber <= 28) { bg = 'FF215273'; }
                        cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: bg } };
                        cell.alignment = { vertical: 'middle', horizontal: 'center' };
                    });

                    var numericCols = { 13: true, 14: true, 26: true, 27: true, 29: true, 30: true };

                    rows.forEach(function (item) {
                        var vals = columnasConciliacion.map(function (c) {
                            var v = item[c.field];
                            return (v === null || v === undefined) ? '' : v;
                        });
                        var r = ws.addRow(vals);
                        r.height = 20;

                        var estado = String(item.ESTADO_FINAL || '').toUpperCase();
                        var bg = null;
                        if (estado === 'CONCILIADO') { bg = 'FFE8F5E9'; }
                        else if (estado === 'DIFERENCIA') { bg = 'FFFFF8E1'; }
                        else { bg = 'FFFFEBEE'; }

                        r.eachCell({ includeEmpty: true }, function (cell, colNumber) {
                            cell.font = { name: 'Calibri', size: 10.5, color: { argb: 'FF0F172A' } };
                            if (bg) {
                                cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: bg } };
                            }
                            if (numericCols[colNumber]) {
                                cell.alignment = { vertical: 'middle', horizontal: 'right' };
                                cell.numFmt = '#,##0.00';
                            } else {
                                cell.alignment = { vertical: 'middle', horizontal: 'left' };
                            }
                        });
                    });

                    columnasConciliacion.forEach(function (c, i) {
                        ws.getColumn(i + 1).width = Math.max(c.title.length + 4, 15);
                    });

                    ws.autoFilter = {
                        from: { row: 1, column: 1 },
                        to: { row: 1, column: columnasConciliacion.length }
                    };

                    wb.xlsx.writeBuffer().then(function (buffer) {
                        var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                        var url = window.URL.createObjectURL(blob);
                        var a = document.createElement('a');
                        a.href = url;
                        a.download = (nombreArchivo || 'AUDITORIA_CONCILIACION_UNIFICADA') + '.xlsx';
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                        window.URL.revokeObjectURL(url);
                        cerrarcargando();
                        sicToast('Excel (.xlsx) de conciliación generado correctamente');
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

        $root.on('change', '#anio', function () {
            poblarComboPeriodos($(this).val());
        });

        $root.on('change', '#periodo_id, #tipo_asiento_id', function () {
            verificarCargaExistente();
        });

        $root.on('click', '.btn-importar-excel', function () {
            var $form = $('#formConciliacionNava');
            if (!sicValidarForm($form)) { return; }

            var fileInput = $('#excel_nava')[0];
            if (!fileInput || !fileInput.files || !fileInput.files.length) {
                sicToast('Seleccione un archivo Excel (.xlsx o .csv) para importar.', 'warning');
                return;
            }

            sicConfirmar({
                title: '¿Importar archivo Excel Nava?',
                text: 'Se reemplazará cualquier carga previa existente para el período y libro seleccionados.',
                confirmText: 'Sí, importar'
            }, function () {
                var fd = new FormData();
                fd.append('_token', $('#token').val());
                fd.append('idopcion', idopcion);
                fd.append('anio', $('#anio').val());
                fd.append('periodo_id', $('#periodo_id').val());
                fd.append('tipo_asiento_id', $('#tipo_asiento_id').val());
                fd.append('excel_nava', fileInput.files[0]);

                abrircargando('Importando archivo Excel de Nava…');
                $.ajax({
                    url: ruta('/ajax-importar-excel-conciliacion-nava'),
                    type: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    success: function (res) {
                        cerrarcargando();
                        if (res && res.success) {
                            sicToast(res.message || 'Archivo importado correctamente.');
                            $('#excel_nava').val('');
                            verificarCargaExistente();
                        } else {
                            sicToast((res && res.message) || 'No se pudo importar el archivo.', 'error');
                        }
                    },
                    error: function (xhr) {
                        cerrarcargando();
                        window.sicErrorAjax(xhr);
                    }
                });
            });
        });

        $root.on('click', '.descargararchivo', function () {
            var $btn = $(this);
            if ($btn.prop('disabled')) { return; }

            var $form = $('#formConciliacionNava');
            if (!sicValidarForm($form)) { return; }

            sicAjaxPost('/descargar-archivo-ple-nava', {
                _token: $('#token').val(),
                idopcion: idopcion,
                anio: $('#anio').val(),
                periodo_id: $('#periodo_id').val(),
                tipo_asiento_id: $('#tipo_asiento_id').val(),
                data_archivo: 'excel'
            }, {
                mensaje: 'Procesando conciliación SIC vs NAVA…',
                btn: $btn,
                onSuccess: function (res) {
                    if (!res || !res.success) {
                        sicToast((res && res.message) || 'Error al conciliar.', 'error');
                        return;
                    }
                    var rows = res.data || [];
                    var resumen = res.resumen || {};

                    $('#kpiConciliados').text(Number(resumen.conciliados || 0).toLocaleString('es-PE'));
                    $('#kpiDiferencias').text(Number(resumen.diferencias || 0).toLocaleString('es-PE'));
                    $('#kpiSoloNava').text(Number(resumen.solo_nava || 0).toLocaleString('es-PE'));
                    $('#kpiSoloSic').text(Number(resumen.solo_sic || 0).toLocaleString('es-PE'));
                    $('#resumenConciliacionNava').removeClass('d-none');

                    if (tabla) {
                        tabla.setData(rows);
                    }

                    exportarConciliacionXlsx(rows, res.nombre_archivo);
                }
            });
        });

        setTimeout(verificarCargaExistente, 350);
    });
})();
