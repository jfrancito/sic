/**
 * Libros Contables
 */
$(function () {
    'use strict';

    var $root = $('#librosContablesPage');
    if (!$root.length) { return; }

    sicInitSelect2($root);

    function fmtNum2(cell) {
        var n = parseFloat(cell.getValue() || 0);
        return isNaN(n) ? '0.00' : n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    var tablaDetalle = sicCrearTabla('#tablaLibrosDetalle', {
        data: [],
        layout: 'fitColumns',
        height: 'auto',
        maxHeight: '38vh',
        pagination: false,
        columns: [
            { title: 'Cuenta', field: 'TXT_CUENTA_CONTABLE', width: 90, cssClass: 'fw-bold text-primary' },
            { title: 'Glosa', field: 'TXT_GLOSA', minWidth: 220, widthGrow: 3 },
            {
                title: 'Ds', field: 'CAN_DEBE_MN', width: 55, hozAlign: 'center', formatter: function (cell) {
                    var d = parseFloat(cell.getValue() || 0);
                    return d > 0 ? '<span class="fw-bold text-primary">D</span>' : '<span class="fw-bold text-danger">H</span>';
                }
            },
            { title: 'T_m', field: 'T_M', width: 60, hozAlign: 'center', formatter: function (c) { return c.getValue() || ''; } },
            { title: 'Debe S/', field: 'CAN_DEBE_MN', width: 105, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2, bottomCalc: 'sum', bottomCalcFormatter: fmtNum2 },
            { title: 'Haber S/', field: 'CAN_HABER_MN', width: 105, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2, bottomCalc: 'sum', bottomCalcFormatter: fmtNum2 },
            {
                title: 'DOCUMENTO_REF', field: 'DOCUMENTO_REF', minWidth: 210, formatter: function (cell) {
                    var r = cell.getRow().getData() || {};
                    var ref = (cell.getValue() || '').trim();
                    if (!ref) { return '-'; }
                    if (r.ASIENTO_REF && r.ASIENTO_REF.COD_ASIENTO) {
                        var libroRef = (r.ASIENTO_REF.TXT_CATEGORIA_TIPO_ASIENTO || 'REF').trim();
                        return '<button type="button" class="btn btn-xs btn-outline-primary js-lc-ref" data-asiento="' + r.ASIENTO_REF.COD_ASIENTO + '" title="Ver asiento referenciado (' + r.ASIENTO_REF.COD_ASIENTO + ')">' +
                            '<i class="bi bi-box-arrow-up-right me-1"></i>' + ref + ' <span class="badge bg-primary ms-1">' + libroRef + '</span></button>';
                    }
                    return ref;
                }
            },
            { title: 'C_costo', field: 'C_COSTO', width: 85, hozAlign: 'center', formatter: function (c) { return c.getValue() || '-'; } },
            { title: 'Sub_cc', field: 'SUB_CC', width: 85, hozAlign: 'center', formatter: function (c) { return c.getValue() || '-'; } },
            { title: 'Debe US$', field: 'CAN_DEBE_ME', width: 100, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2, bottomCalc: 'sum', bottomCalcFormatter: fmtNum2 },
            { title: 'Haber US$', field: 'CAN_HABER_ME', width: 100, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2, bottomCalc: 'sum', bottomCalcFormatter: fmtNum2 },
            { title: 'COD_EMPR_CLI_REF', field: 'COD_EMPR_CLI_REF', width: 140, formatter: function (c) { return c.getValue() || '-'; } },
            { title: 'Nombre / Razón Social', field: 'NOM_REF', minWidth: 160, widthGrow: 2, formatter: function (c) { return c.getValue() || ''; } },
            { title: 'RUC', field: 'RUC_REF', width: 110, formatter: function (c) { return c.getValue() || ''; } }
        ]
    });

    var asientosBackup = [];
    var asientoOrigenActual = '';

    function cargarDetalle(codAsiento) {
        if (!codAsiento) { return; }
        asientoOrigenActual = codAsiento;
        sicAjaxPost(window.baseUrl + '/ajax-libros-contables-detalle', { asiento_id: codAsiento }, {
            mensaje: 'Cargando movimientos del asiento…',
            onSuccess: function (res) {
                var a = res.asiento || {};
                $('#tituloDetalleLC').html('<i class="bi bi-list-columns-reverse me-1"></i>Detalle Asiento: <span class="badge bg-primary">' + (a.COD_ASIENTO || codAsiento) + '</span> ' + (a.TXT_GLOSA || ''));
                tablaDetalle.setData(res.data || []);
            }
        });
    }

    var tablaAsientos = sicCrearTabla('#tablaLibrosAsientos', {
        data: [],
        layout: 'fitColumns',
        height: '45vh',
        selectableRows: 1,
        columns: [
            { title: 'CÓD. ASIENTO', field: 'COD_ASIENTO', width: 145 },
            {
                title: 'LIBRO', field: 'LIBRO', width: 115, hozAlign: 'center', formatter: function (cell) {
                    var d = cell.getRow().getData() || {};
                    var v = cell.getValue() || '';
                    return parseInt(d.IND_TIENE_REF_CLICKABLE || 0, 10) === 1
                        ? '<span class="badge bg-primary rounded-pill">' + v + '</span>'
                        : v;
                }
            },
            { title: 'FECHA', field: 'FEC_ASIENTO', width: 95, hozAlign: 'center' },
            { title: 'N° ASIENTO', field: 'NRO_ASIENTO', width: 105 },
            { title: 'TIPO DOCUMENTO', field: 'TIPO_DOCUMENTO', width: 120 },
            { title: 'COMPROBANTE', field: 'COMPROBANTE', width: 150 },
            { title: 'RUC', field: 'RUC_CLI', width: 105 },
            { title: 'RAZÓN SOCIAL', field: 'RAZON_SOCIAL', minWidth: 160, widthGrow: 2 },
            { title: 'GLOSA', field: 'GLOSA', minWidth: 180, widthGrow: 2 },
            { title: 'N° REFERENCIA', field: 'REFERENCIA', width: 135 },
            { title: 'DOC. REFERENCIADO (NC / ND)', field: 'NCND_REF_TXT', width: 160 }
        ],
        onDblClick: function (d, row) {
            if (d && d.COD_ASIENTO) {
                tablaAsientos.deselectRow();
                if (row && row.select) { row.select(); }
                cargarDetalle(d.COD_ASIENTO);
            }
        }
    });

    tablaAsientos.on('rowDblClick', function (e, row) {
        var d = row.getData();
        if (d && d.COD_ASIENTO) {
            tablaAsientos.deselectRow();
            row.select();
            cargarDetalle(d.COD_ASIENTO);
        }
    });

    $('#tablaLibrosDetalle').on('click', '.js-lc-ref', function (e) {
        e.stopPropagation();
        var codRef = $(this).data('asiento');
        if (!codRef) { return; }
        asientosBackup = tablaAsientos.getData() || [];
        var origenTxt = asientoOrigenActual || '';
        sicAjaxPost(window.baseUrl + '/ajax-libros-contables-detalle', { asiento_id: codRef }, {
            mensaje: 'Cargando asiento referenciado…',
            onSuccess: function (res) {
                var a = res.asiento || {};
                var fec = a.FEC_ASIENTO ? String(a.FEC_ASIENTO).substring(0, 10) : '-';
                if (/^\d{4}-\d{2}-\d{2}$/.test(fec)) { var fp = fec.split('-'); fec = fp[2] + '/' + fp[1] + '/' + fp[0]; }
                var comp = ((a.NRO_SERIE || '') + (a.NRO_SERIE && a.NRO_DOC ? '-' : '') + (a.NRO_DOC || '')) || '-';
                var rowRef = {
                    COD_ASIENTO: a.COD_ASIENTO || codRef,
                    LIBRO: a.TXT_CATEGORIA_TIPO_ASIENTO || '-',
                    FEC_ASIENTO: fec,
                    NRO_ASIENTO: a.NRO_ASIENTO || '',
                    TIPO_DOCUMENTO: a.TXT_CATEGORIA_TIPO_DOCUMENTO || '-',
                    COMPROBANTE: comp,
                    RUC_CLI: a.RUC_CLI || '-',
                    RAZON_SOCIAL: a.TXT_EMPR_CLI || '-',
                    GLOSA: a.TXT_GLOSA || '-',
                    REFERENCIA: a.TXT_REFERENCIA || '-',
                    NCND_REF_TXT: '-',
                    IND_TIENE_REF_CLICKABLE: 0
                };
                tablaAsientos.setData([rowRef]);
                $('#tituloDetalleLC').html('<i class="bi bi-list-columns-reverse me-1"></i>Detalle Asiento: <span class="badge bg-primary">' + (a.COD_ASIENTO || codRef) + '</span> ' + (a.TXT_GLOSA || ''));
                tablaDetalle.setData(res.data || []);

                if (!$('#bannerModoRefLC').length) {
                    $('<div id="bannerModoRefLC" class="alert alert-info d-flex justify-content-between align-items-center py-2 px-3 mb-2 border-start border-4 border-primary">' +
                        '<div><span class="badge bg-primary me-2">MODO ASIENTO REFERENCIADO</span>' +
                        '<span id="txtBannerModoRefLC" class="fw-semibold small"></span></div>' +
                        '<button type="button" id="btnVolverCajaLC" class="btn btn-sm btn-primary"><i class="bi bi-arrow-left me-1"></i>Volver a Caja/Bancos</button>' +
                        '</div>').insertBefore('#tablaLibrosAsientos');
                    $(document).on('click', '#btnVolverCajaLC', function () {
                        $('#bannerModoRefLC').addClass('d-none');
                        tablaAsientos.setData(asientosBackup).then(function () {
                            if (asientoOrigenActual) {
                                tablaAsientos.getRows().forEach(function (r) {
                                    if (r.getData().COD_ASIENTO === asientoOrigenActual) { r.select(); }
                                });
                            }
                        });
                        if (asientoOrigenActual) { cargarDetalle(asientoOrigenActual); }
                    });
                }
                $('#txtBannerModoRefLC').text('Viendo ' + rowRef.LIBRO + ' ' + rowRef.COD_ASIENTO + ' (' + comp + ')' + (origenTxt ? ' • Comprobante Origen: ' + origenTxt : ''));
                $('#bannerModoRefLC').removeClass('d-none');
            }
        });
    });

    $('#lc_anio').on('change', function () {
        sicAjaxPost(window.baseUrl + '/ajax-combo-periodo-reporte-contable', { anio: $(this).val() || '' }, {
            mensaje: 'Cargando periodos…',
            onSuccess: function (res) {
                var $sel = $('#lc_periodo_id').empty();
                var opts = res.data || {};
                Object.keys(opts).forEach(function (k) { $sel.append($('<option>', { value: k, text: opts[k] })); });
                $sel.val('').trigger('change');
            }
        });
    });

    $('#btnBuscarLC').on('click', function () {
        sicAjaxPost(window.baseUrl + '/ajax-libros-contables-asientos', {
            anio: $('#lc_anio').val() || '',
            periodo_id: $('#lc_periodo_id').val() || '',
            tipo_asiento_id: $('#lc_tipo_asiento').val() || '',
            dia: $('#lc_dia').val() || '',
            tipo_documento: $('#lc_tipo_documento').val() || '',
            numero_comprobante: $('#lc_numero_comprobante').val() || '',
            codigo_documento: $('#lc_codigo_documento').val() || '',
            cuenta: $('#lc_cuenta').val() || '',
            codigo_asiento: $('#lc_codigo_asiento').val() || ''
        }, {
            mensaje: 'Consultando Libros Contables…',
            btn: $(this),
            onSuccess: function (res) {
                var rows = res.data || [];
                tablaAsientos.setData(rows);
                tablaDetalle.setData([]);
                sicToast('Se encontraron ' + rows.length + ' asiento(s).', 'success');
            }
        });
    });

    function descargarAoaExcel(aoa, filename, headerRowIdx) {
        if (typeof XLSX !== 'undefined') {
            var ws = XLSX.utils.aoa_to_sheet(aoa);
            var colWidths = [];
            var borderThin = { style: 'thin', color: { rgb: 'CBD5E1' } };
            var cellBorder = { top: borderThin, bottom: borderThin, left: borderThin, right: borderThin };
            aoa.forEach(function (row, rIdx) {
                (row || []).forEach(function (cell, cIdx) {
                    var len = cell === null || cell === undefined ? 0 : String(cell).length;
                    if (!colWidths[cIdx] || len + 3 > colWidths[cIdx].wch) {
                        colWidths[cIdx] = { wch: Math.min(Math.max(len + 3, 10), 55) };
                    }
                    var addr = XLSX.utils.encode_cell({ r: rIdx, c: cIdx });
                    if (ws[addr]) {
                        if (rIdx <= 1) {
                            ws[addr].s = { font: { bold: true, sz: 12, color: { rgb: '1D3A6D' } } };
                        } else if (rIdx === headerRowIdx) {
                            ws[addr].s = {
                                fill: { fgColor: { rgb: '1D3A6D' } },
                                font: { bold: true, color: { rgb: 'FFFFFF' } },
                                alignment: { horizontal: 'center', vertical: 'center' },
                                border: cellBorder
                            };
                        } else if (rIdx > headerRowIdx) {
                            var esTotal = (rIdx === aoa.length - 1 && String((row || [])[0] || '') === 'TOTALES:');
                            ws[addr].s = esTotal
                                ? { fill: { fgColor: { rgb: 'FFF3CD' } }, font: { bold: true }, border: cellBorder }
                                : { border: cellBorder };
                        }
                    }
                });
            });
            ws['!cols'] = colWidths;
            var wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, 'Reporte');
            XLSX.writeFile(wb, filename + '.xlsx');
            return;
        }
        var html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="UTF-8"></head><body><table border="1">';
        aoa.forEach(function (row) {
            html += '<tr>';
            (row || []).forEach(function (cell) {
                var v = (cell === null || cell === undefined) ? '' : String(cell).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                html += '<td>' + v + '</td>';
            });
            html += '</tr>';
        });
        html += '</table></body></html>';
        var blob = new Blob(['\ufeff' + html], { type: 'application/vnd.ms-excel;charset=utf-8;' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = filename + '.xls';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    }

    $('#btnExcelLC').on('click', function () {
        sicAjaxPost(window.baseUrl + '/descargar-libros-contables-excel', {
            anio: $('#lc_anio').val() || '',
            periodo_id: $('#lc_periodo_id').val() || '',
            tipo_asiento_id: $('#lc_tipo_asiento').val() || '',
            dia: $('#lc_dia').val() || '',
            tipo_documento: $('#lc_tipo_documento').val() || '',
            numero_comprobante: $('#lc_numero_comprobante').val() || '',
            codigo_documento: $('#lc_codigo_documento').val() || '',
            cuenta: $('#lc_cuenta').val() || '',
            codigo_asiento: $('#lc_codigo_asiento').val() || ''
        }, {
            mensaje: 'Generando Excel…',
            btn: $(this),
            onSuccess: function (res) {
                if (!res || !res.data || !res.data.length) { sicToast('Sin datos para exportar.', 'warning'); return; }
                var aoa = [
                    ['REPORTE DETALLADO DE LIBROS CONTABLES'],
                    ['Fecha de Emisión: ' + new Date().toLocaleString()],
                    [],
                    ['ASIENTO','FECHA','TIPO ASIENTO','TIPO DOCUMENTO','DOCUMENTO','R.U.C.','RAZÓN SOCIAL / TERCERO','CUENTA','GLOSA / DESCRIPCIÓN','D/H','DEBE S/','HABER S/','DEBE US$','HABER US$','C. COSTO','SUB CC','N° REFERENCIA','DOC. REF. (NC/ND)','DOC. REF. MOVIMIENTO']
                ].concat(res.data);
                descargarAoaExcel(aoa, 'Libros_Contables_General', 3);
            }
        });
    });

    $('#btnExcelDetalleLC').on('click', function () {
        if (!asientoOrigenActual) {
            sicToast('Seleccione un asiento primero.', 'warning');
            return;
        }
        sicAjaxPost(window.baseUrl + '/descargar-libros-contables-detalle-excel/' + encodeURIComponent(asientoOrigenActual), {}, {
            mensaje: 'Generando Excel del detalle…',
            btn: $(this),
            onSuccess: function (res) {
                if (!res || !res.rows) { sicToast('Sin datos para exportar.', 'warning'); return; }
                var a = res.asiento || {};
                var aoa = [
                    [res.empresa || ''],
                    ['DETALLE DE ASIENTO CONTABLE / COMPROBANTE'],
                    ['Fecha de Emisión del Reporte: ' + new Date().toLocaleString()],
                    [],
                    ['Libro / Auxiliar:', a.TXT_CATEGORIA_TIPO_ASIENTO || '-', 'N° Asiento / Comprobante:', a.COD_ASIENTO || asientoOrigenActual, 'Fecha Contable:', a.FEC_ASIENTO ? String(a.FEC_ASIENTO).substring(0, 10) : '-'],
                    ['Periodo:', a.NOM_PERIODO || '-', 'Tipo Comprobante:', a.TXT_CATEGORIA_TIPO_DOCUMENTO || '-', 'N° Comprobante:', ((a.NRO_SERIE || '') + (a.NRO_SERIE && a.NRO_DOC ? '-' : '') + (a.NRO_DOC || '')) || '-'],
                    ['RUC / Documento:', a.RUC_CLI || '-', 'Razón Social / Tercero:', a.TXT_EMPR_CLI || '-', 'Moneda / T.C.:', (a.TXT_CATEGORIA_MONEDA || 'SOLES') + ' | T.C: ' + (a.CAN_TIPO_CAMBIO || '1.0000')],
                    ['Glosa General:', a.TXT_GLOSA || '-'],
                    [],
                    ['CUENTA','GLOSA / DESCRIPCIÓN','DS','T_M','DEBE S/','HABER S/','DOCUMENTO_REF','C_COSTO','SUB_CC','DEBE US$','HABER US$','COD_EMPR_CLI_REF','NOMBRE / RAZÓN SOCIAL','RUC']
                ].concat(res.rows).concat([res.totales || []]);
                descargarAoaExcel(aoa, 'Detalle_Asiento_' + asientoOrigenActual, 9);
            }
        });
    });
});
