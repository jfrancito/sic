(function () {
    'use strict';

    function ruta(path) {
        return (window.baseUrl || '').replace(/\/$/, '') + path;
    }

    function fmtNum2(cell) {
        var v = cell.getValue();
        if (v === null || v === undefined || v === '') { return ''; }
        return Number(v).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    $(function () {
        var $root = $('#sfCuentaSaldo');
        if (!$root.length) { return; }

        var idopcion = $root.data('idopcion') || $('#idopcion').val();
        var tabla = null;
        var preloadXhr = null;
        var tieneDatos = false;

        sicInitSelect2($root);

        tabla = sicCrearTabla('#tablaCuentaSaldo', {
            layout: 'fitColumns',
            data: [],
            pagination: false,
            dataTree: true,
            dataTreeStartExpanded: false,
            dataTreeFilter: true,
            placeholder: 'Seleccione año y rango de períodos, luego presione Generar.',
            columns: [
                { title: 'Estructura / Entidad', field: 'titulo',      minWidth: 320 },
                { title: 'Saldo Contable',       field: 'monto_view',  minWidth: 140, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
                { title: 'DIV Saldos',           field: 'div_saldos',  minWidth: 140, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
                { title: 'Pagar Saldo 485',      field: 'pagar_485',   minWidth: 140, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
                { title: 'SALDO TOTAL',          field: 'saldo_total', minWidth: 140, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
                {
                    title: 'Diferencia',
                    field: 'diferencia',
                    minWidth: 140,
                    hozAlign: 'right',
                    cssClass: 'sic-num',
                    formatter: function (cell) {
                        var v = cell.getValue();
                        if (v === null || v === undefined || v === '') { return ''; }
                        var num = Number(v);
                        var txt = num.toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                        var cls = Math.abs(num) > 0.01 ? 'text-danger fw-bold' : 'text-success fw-bold';
                        return '<span class="' + cls + '">' + txt + '</span>';
                    }
                }
            ],
            rowFormatter: function (row) {
                var d = row.getData();
                var el = row.getElement();
                el.classList.remove('sic-tree-n1', 'sic-tree-n2', 'sic-tree-n3', 'sic-tree-n4', 'sic-row-diferencia');
                if (d.nivel === 1) { el.classList.add('sic-tree-n1'); }
                else if (d.nivel === 2) { el.classList.add('sic-tree-n2'); }
                else if (d.nivel === 3) { el.classList.add('sic-tree-n3'); }
                else if (d.nivel === 4) {
                    el.classList.add('sic-tree-n4');
                    if (Math.abs(Number(d.diferencia || 0)) > 0.01) {
                        el.classList.add('sic-row-diferencia');
                    }
                }
            },
            onDblClick: function (data) {
                if (!data || Number(data.nivel) !== 4 || !data.empresa) { return; }
                descargarDetalleEmpresa(data.empresa, data.nivel1 || '');
            }
        });

        function poblarPeriodos(anio) {
            var $ini = $('#periodo_inicio_id');
            var $fin = $('#periodo_fin_id');
            if (!anio) {
                $ini.empty().append('<option value="">SELECCIONE OPCION</option>').val('').trigger('change');
                $fin.empty().append('<option value="">SELECCIONE OPCION</option>').val('').trigger('change');
                return;
            }
            sicAjaxPost('/ajax-combo-periodo-xanio-xempresa', {
                _token: $('#token').val(),
                anio: anio
            }, {
                mensaje: 'Cargando períodos…',
                onSuccess: function (res) {
                    var data = (res && res.data) ? res.data : {};
                    [$ini, $fin].forEach(function ($sel) {
                        $sel.empty().append($('<option>', { value: '', text: 'SELECCIONE OPCION' }));
                        Object.keys(data).forEach(function (k) {
                            if (k === '') { return; }
                            $sel.append($('<option>', { value: k, text: data[k] }));
                        });
                        $sel.val('').trigger('change');
                    });
                }
            });
        }

        function preloadDivSaldos() {
            var pIni = $('#periodo_inicio_id').val();
            var pFin = $('#periodo_fin_id').val();
            if (!pFin) { return; }
            if (preloadXhr) { preloadXhr.abort(); }

            preloadXhr = $.ajax({
                type: 'POST',
                url: ruta('/ajax-preload-situacion-financiera-cuenta-saldo'),
                data: {
                    _token: $('#token').val(),
                    periodo_inicio_id: pIni,
                    periodo_fin_id: pFin
                }
            });
        }

        function exportarResumenXlsx(res) {
            if (typeof ExcelJS === 'undefined') {
                sicToast('No se pudo cargar ExcelJS.', 'error');
                return;
            }
            abrircargando('Generando Excel (.xlsx)…');
            setTimeout(function () {
                try {
                    var wb = new ExcelJS.Workbook();
                    wb.creator = 'SIC - Sistema Integral Contable';
                    var ws = wb.addWorksheet('Cuenta Saldo', { views: [{ state: 'frozen', ySplit: 4 }] });

                    ws.addRow([res.titulo || '']);
                    ws.addRow([res.subtitulo || '']);
                    ws.addRow([]);
                    ws.mergeCells('A1:F1');
                    ws.mergeCells('A2:F2');
                    ws.getCell('A1').font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FF1D3A6D' } };
                    ws.getCell('A1').alignment = { horizontal: 'center' };
                    ws.getCell('A2').font = { name: 'Calibri', size: 11, italic: true };
                    ws.getCell('A2').alignment = { horizontal: 'center' };

                    var headerRow = ws.addRow(['Estructura / Entidad', 'Saldo Contable', 'DIV Saldos', 'Pagar Saldo 485', 'SALDO TOTAL', 'Diferencia']);
                    headerRow.height = 24;
                    headerRow.eachCell(function (cell) {
                        cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1D3A6D' } };
                        cell.alignment = { vertical: 'middle', horizontal: 'center' };
                    });

                    (res.rows || []).forEach(function (item) {
                        var r = ws.addRow([
                            item.titulo || '',
                            item.monto_view !== '' ? Number(item.monto_view) : '',
                            item.div_saldos !== '' ? Number(item.div_saldos) : '',
                            item.pagar_485 !== '' ? Number(item.pagar_485) : '',
                            item.saldo_total !== '' ? Number(item.saldo_total) : '',
                            item.diferencia !== '' ? Number(item.diferencia) : ''
                        ]);
                        r.height = 20;
                        var n = Number(item.nivel || 4);
                        r.eachCell({ includeEmpty: true }, function (cell, colNumber) {
                            cell.font = { name: 'Calibri', size: 10.5, bold: n < 4, color: { argb: n === 1 ? 'FFFFFFFF' : 'FF0F172A' } };
                            if (n === 1) {
                                cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0F172A' } };
                            } else if (n === 2) {
                                cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFE2E8F0' } };
                            } else if (n === 3) {
                                cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFDBEAFE' } };
                            }
                            if (colNumber > 1) {
                                cell.alignment = { vertical: 'middle', horizontal: 'right' };
                                if (typeof cell.value === 'number') { cell.numFmt = '#,##0.00'; }
                            }
                        });
                    });

                    ws.getColumn(1).width = 50;
                    for (var i = 2; i <= 6; i++) { ws.getColumn(i).width = 18; }

                    wb.xlsx.writeBuffer().then(function (buffer) {
                        var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                        var url = window.URL.createObjectURL(blob);
                        var a = document.createElement('a');
                        a.href = url;
                        a.download = (res.nombre_archivo || 'SF_CUENTA_SALDO') + '.xlsx';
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

        function descargarDetalleEmpresa(nomEmpresa, nivel1) {
            sicAjaxPost('/descargar-detalle-comparativo-empresa-excel', {
                _token: $('#token').val(),
                anio: $('#anio').val(),
                periodo_inicio_id: $('#periodo_inicio_id').val(),
                periodo_fin_id: $('#periodo_fin_id').val(),
                nom_empresa: nomEmpresa,
                nivel1: nivel1
            }, {
                mensaje: 'Obteniendo detalle comparativo de ' + nomEmpresa + '…',
                onSuccess: function (res) {
                    if (!res || !res.success) {
                        sicToast((res && res.message) || 'No se encontraron documentos.', 'warning');
                        return;
                    }
                    exportarDetalleEmpresaXlsx(res);
                }
            });
        }

        function exportarDetalleEmpresaXlsx(res) {
            if (typeof ExcelJS === 'undefined') {
                sicToast('No se pudo cargar ExcelJS.', 'error');
                return;
            }
            abrircargando('Generando Excel comparativo (.xlsx)…');
            setTimeout(function () {
                try {
                    var wb = new ExcelJS.Workbook();
                    wb.creator = 'SIC - Sistema Integral Contable';

                    // Hoja 1: DIV Saldos
                    var ws1 = wb.addWorksheet('DIV Saldos', { views: [{ state: 'frozen', ySplit: 2 }] });
                    ws1.addRow(['DETALLE DE SALDOS - ' + String(res.nom_empresa || '').toUpperCase()]);
                    ws1.mergeCells('A1:P1');
                    ws1.getCell('A1').font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
                    ws1.getCell('A1').fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF065F46' } };
                    ws1.getCell('A1').alignment = { horizontal: 'center', vertical: 'middle' };

                    var h1 = ['TITULAR DIV', 'NRO. CONTRATO', 'NRO. DIV', 'FECHA DIV', 'TIPO DOC', 'SERIE', 'NRO DOC', 'FECHA DOC',
                        'IMPORTE DIV', 'COBRADO', 'POR COBRAR', 'TOTAL DOC', 'TOTAL NC', 'TOTAL ND', 'CAN AMORTIZADO', 'POR COBRAR DOC'];
                    var hr1 = ws1.addRow(h1);
                    hr1.height = 24;
                    hr1.eachCell(function (c, idx) {
                        c.font = { name: 'Calibri', size: 10.5, bold: true, color: { argb: 'FFFFFFFF' } };
                        c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: idx >= 12 ? 'FF047857' : 'FF10B981' } };
                        c.alignment = { horizontal: 'center', vertical: 'middle' };
                    });

                    (res.detalle_pa || []).forEach(function (it) {
                        var r = ws1.addRow([
                            it.TITULAR_DIV || '', it.NRO_CONTRATO || '', it.NRO_DIV || '', it.FECHA_DIV || '',
                            it.TXT_CATEGORIA_TIPO_DOC || '', it.NRO_SERIE || '', it.NRO_DOC || '', it.FECHA_DOC || '',
                            Number(it.IMPORTE_DIV || 0), Number(it.COBRADO || 0), Number(it.POR_COBRAR || 0),
                            Number(it.TOTAL_DOC || 0), Number(it.TOTAL_NC || 0), Number(it.TOTAL_ND || 0),
                            Number(it.CAN_AMORTIZADO || 0), Number(it.POR_COBRAR_DOC || 0)
                        ]);
                        r.eachCell(function (c, idx) {
                            if (idx >= 9) { c.numFmt = '#,##0.00'; c.alignment = { horizontal: 'right' }; }
                        });
                    });
                    for (var i = 1; i <= 16; i++) { ws1.getColumn(i).width = i === 1 ? 34 : 16; }

                    // Hoja 2: Pagar Saldo 485
                    var ws2 = wb.addWorksheet('Pagar Saldo 485', { views: [{ state: 'frozen', ySplit: 2 }] });
                    ws2.addRow(['DETALLE DE SALDOS CUENTAS POR PAGAR (485) - ' + String(res.nom_empresa || '').toUpperCase()]);
                    ws2.mergeCells('A1:U1');
                    ws2.getCell('A1').font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
                    ws2.getCell('A1').fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1E3A8A' } };
                    ws2.getCell('A1').alignment = { horizontal: 'center', vertical: 'middle' };

                    var h2 = ['TIPO DOC', 'NRO. DOCUMENTO', 'FECHA DOC', 'MONEDA', 'TCAMBIO', 'CAPITAL SALDO', 'INTERES SALDO',
                        'MONTO PAGAR (485)', 'NRO. CONTRATO', 'TIPO CONTRATO', 'CENTRO', 'CANAL VENTA', 'SUB CANAL',
                        'JEFE VENTA', 'ZONA COMERCIAL', 'COD. CLIENTE', 'NOM. CLIENTE', 'IND. MORA', 'IND. REL', 'IND. CP', 'DIAS TRANSC.'];
                    var hr2 = ws2.addRow(h2);
                    hr2.height = 24;
                    hr2.eachCell(function (c) {
                        c.font = { name: 'Calibri', size: 10.5, bold: true, color: { argb: 'FFFFFFFF' } };
                        c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF3B82F6' } };
                        c.alignment = { horizontal: 'center', vertical: 'middle' };
                    });

                    (res.detalle_485 || []).forEach(function (it) {
                        var r = ws2.addRow([
                            it.TipoDocumento || '', it.NroDocumento || '', it.FecDocumento || '', it.SIM_MONEDA || '',
                            Number(it.Tcambio || 0), Number(it.CAN_CAPITAL_SALDO || 0), Number(it.CAN_INTERES_SALDO || 0),
                            Number(it.MONTO_485 || 0), it.NRO_CONTRATO || '', it.TIPO_CONTRATO || '', it.Centro || '',
                            it.CANAL_VENTA || '', it.SUB_CANAL || '', it.JEFE_VENTA || '', it.ZONA_COMERCIAL || '',
                            it.COD_EMPR_CLIENTE || '', it.NOM_CLIENTE || '', it.IND_MOR || '', it.IND_REL || '',
                            it.IND_CP || '', it.diasTranscurridos || ''
                        ]);
                        r.eachCell(function (c, idx) {
                            if (idx >= 5 && idx <= 8) { c.numFmt = '#,##0.00'; c.alignment = { horizontal: 'right' }; }
                        });
                    });
                    for (var j = 1; j <= 21; j++) { ws2.getColumn(j).width = j === 17 ? 34 : 16; }

                    wb.xlsx.writeBuffer().then(function (buffer) {
                        var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                        var url = window.URL.createObjectURL(blob);
                        var a = document.createElement('a');
                        a.href = url;
                        a.download = (res.nombre_archivo || 'SALDOS_DETALLE') + '.xlsx';
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                        window.URL.revokeObjectURL(url);
                        cerrarcargando();
                        sicToast('Excel comparativo (.xlsx) generado correctamente');
                    });
                } catch (err) {
                    cerrarcargando();
                    sicToast('Error al generar Excel: ' + (err.message || err), 'error');
                }
            }, 80);
        }

        $root.on('change', '#anio', function () {
            poblarPeriodos($(this).val());
        });

        $root.on('change', '#periodo_inicio_id, #periodo_fin_id', function () {
            preloadDivSaldos();
        });

        $root.on('input', '#filtroCuentaSaldo', function () {
            var q = String($(this).val() || '').trim().toLowerCase();
            if (!tabla) { return; }
            if (q === '') {
                tabla.clearFilter();
            } else {
                tabla.setFilter(function (data) {
                    return String(data.titulo || '').toLowerCase().indexOf(q) !== -1;
                });
            }
        });

        $root.on('click', '.buscarcsc', function () {
            var $form = $('#formCuentaSaldo');
            if (!sicValidarForm($form)) { return; }

            sicAjaxPost('/ajax-buscar-situacion-financiera-cuenta-saldo', {
                _token: $('#token').val(),
                anio: $('#anio').val(),
                periodo_inicio_id: $('#periodo_inicio_id').val(),
                periodo_fin_id: $('#periodo_fin_id').val(),
                idopcion: idopcion
            }, {
                mensaje: 'Generando Situación Financiera Cuenta Saldo…',
                btn: this,
                onSuccess: function (res) {
                    if (!res || !res.success) {
                        sicToast((res && res.message) || 'Error al generar el reporte.', 'error');
                        return;
                    }
                    tieneDatos = true;
                    tabla.setData(res.data || []);
                    sicToast('Reporte generado correctamente');
                }
            });
        });

        $root.on('click', '.descargararchivo', function () {
            var $form = $('#formCuentaSaldo');
            if (!sicValidarForm($form)) { return; }
            if (!tieneDatos) {
                sicToast('Primero debe generar el reporte en pantalla antes de descargar el Excel.', 'warning');
                return;
            }

            sicAjaxPost('/descargar-situacion-financiera-cuenta-saldo-excel', {
                _token: $('#token').val(),
                anio: $('#anio').val(),
                periodo_inicio_id: $('#periodo_inicio_id').val(),
                periodo_fin_id: $('#periodo_fin_id').val(),
                idopcion: idopcion
            }, {
                mensaje: 'Preparando archivo Excel…',
                btn: this,
                onSuccess: function (res) {
                    if (!res || !res.success) {
                        sicToast((res && res.message) || 'Error al exportar.', 'error');
                        return;
                    }
                    exportarResumenXlsx(res);
                }
            });
        });
    });
})();
