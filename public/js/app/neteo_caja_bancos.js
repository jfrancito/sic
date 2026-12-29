/**
 * Neteo de Caja y Bancos vs Provisiones
 */
$(function () {
    'use strict';

    var $root = $('#neteoCajaBancosPage');
    if (!$root.length) { return; }

    sicInitSelect2($root);

    function fmtNum2(cell) {
        var n = parseFloat(cell.getValue() || 0);
        return isNaN(n) ? '0.00' : n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    var tabla = sicCrearTabla('#tablaNeteoCajaBancos', {
        data: [],
        layout: 'fitData',
        columns: [
            {
                title: 'DET.', field: 'NRO_PAGOS', width: 55, hozAlign: 'center', headerSort: false,
                formatter: function () {
                    return '<button type="button" class="btn btn-xs btn-primary js-ver-pagos-ncb" title="Ver desglose de pagos"><i class="bi bi-plus-lg"></i></button>';
                }
            },
            {
                title: 'PAGO (CAJA / BANCOS)',
                columns: [
                    { title: 'Asiento Pago', field: 'ASIENTO_PAGO', width: 140 },
                    { title: 'Fecha Pago', field: 'FEC_PAGO', width: 95, hozAlign: 'center' },
                    { title: 'Libro', field: 'AUX_PAGO', width: 95 },
                    { title: 'Cta. Pago', field: 'CTA_PAGO', width: 85, hozAlign: 'center' },
                    { title: 'Debe S/', field: 'DEBE_PAGO', width: 95, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
                    { title: 'Haber S/', field: 'HABER_PAGO', width: 95, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 }
                ]
            },
            {
                title: 'REFERENCIA',
                columns: [
                    { title: 'Doc. Referencia', field: 'DOCUMENTO_REF', width: 145 }
                ]
            },
            {
                title: 'PROVISIÓN ORIGEN (COMPRA / VENTA)',
                columns: [
                    { title: 'Fecha Prov.', field: 'FEC_PROV', width: 95, hozAlign: 'center' },
                    { title: 'Asiento Prov.', field: 'ASIENTO_PROV', width: 140 },
                    { title: 'Comprobante', field: 'COMPROBANTE', width: 140 },
                    { title: 'R.U.C.', field: 'RUC_PROV', width: 105 },
                    { title: 'Razón Social', field: 'ENTIDAD', width: 200 },
                    { title: 'Cta. Prov.', field: 'CTA_PROV', width: 85, hozAlign: 'center' },
                    { title: 'Debe S/', field: 'DEBE_PROV', width: 95, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
                    { title: 'Haber S/', field: 'HABER_PROV', width: 95, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 }
                ]
            },
            {
                title: 'AUDITORÍA DE NETEO Y SALDOS',
                columns: [
                    { title: 'Total Prov. S/', field: 'TOTAL_PROV', width: 110, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
                    { title: 'Total Pagado S/', field: 'TOTAL_PAGADO', width: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
                    { title: 'Saldo Pend. S/', field: 'SALDO_PENDIENTE', width: 110, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum2 },
                    {
                        title: 'Misma Cta?', field: 'ESTADO_CUENTA', width: 115, hozAlign: 'center',
                        formatter: function (cell) {
                            var v = cell.getValue() || '';
                            var st = v === 'CORRECTA'
                                ? 'background:#d1fae5;color:#065f46;border:1px solid #a7f3d0;'
                                : 'background:#fee2e2;color:#991b1b;border:1px solid #fecaca;';
                            return '<span class="badge fw-bold" style="' + st + '">' + v + '</span>';
                        }
                    },
                    { title: 'Estado Neteo', field: 'ESTADO_CANCELACION', width: 190 }
                ]
            }
        ]
    });

    $('#tablaNeteoCajaBancos').on('click', '.js-ver-pagos-ncb', function (e) {
        e.stopPropagation();
        var $btn = $(this);
        var rowEl = $btn.closest('.tabulator-row')[0];
        if (!rowEl) { return; }

        var $existing = $(rowEl).find('.ncb-subtable-wrap');
        if ($existing.length) {
            $existing.remove();
            $btn.removeClass('btn-danger').addClass('btn-primary').html('<i class="bi bi-plus-lg"></i>');
            return;
        }

        var rowData = null;
        tabla.getRows().forEach(function (r) { if (r.getElement() === rowEl) { rowData = r.getData(); } });
        if (!rowData) { return; }

        var pagos = rowData.DETALLE_PAGOS || [];
        var fmt = function (v) { return parseFloat(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
        var totD = 0, totH = 0;
        var rowsHtml = pagos.map(function (p, idx) {
            var d = parseFloat(p.debe || 0), h = parseFloat(p.haber || 0);
            totD += d; totH += h;
            return '<tr>' +
                '<td class="text-center">' + (idx + 1) + '</td>' +
                '<td class="text-center text-nowrap">' + (p.fecha || '-') + '</td>' +
                '<td class="fw-bold text-primary text-nowrap">' + (p.asiento || '-') + '</td>' +
                '<td class="text-center">' + (p.libro || '-') + '</td>' +
                '<td class="text-center"><span class="badge bg-light text-primary border">' + (p.cuenta || '-') + '</span></td>' +
                '<td class="text-end text-nowrap">' + (d > 0 ? fmt(d) : '-') + '</td>' +
                '<td class="text-end text-danger fw-semibold text-nowrap">' + (h > 0 ? fmt(h) : '-') + '</td>' +
                '<td class="small">' + (p.glosa || '') + '</td>' +
                '</tr>';
        }).join('') || '<tr><td colspan="8" class="text-center text-muted py-2">Sin pagos registrados</td></tr>';

        var subHtml = '<div class="ncb-subtable-wrap p-3 bg-light border-top border-bottom" style="white-space:normal;">' +
            '<div class="fw-bold text-primary small mb-2"><i class="bi bi-list-ul me-1"></i>Desglose de Asientos de Caja / Bancos que amortizan el Comprobante (' + pagos.length + ' pago(s) registrados - Total: S/ ' + fmt(totD + totH) + '):</div>' +
            '<div class="table-responsive"><table class="table table-sm table-bordered align-middle mb-0 bg-white">' +
            '<thead style="background:#0f2942;color:#fff;"><tr><th class="text-center">#</th><th class="text-center">Fecha</th><th>Asiento Pago</th><th class="text-center">Libro</th><th class="text-center">Cuenta</th><th class="text-end">Debe S/</th><th class="text-end">Haber S/</th><th>Glosa / Concepto</th></tr></thead>' +
            '<tbody>' + rowsHtml + '</tbody>' +
            '<tfoot class="table-light fw-bold"><tr><td colspan="5" class="text-end">TOTAL PAGOS / AMORTIZACIONES:</td><td class="text-end">' + (totD > 0 ? fmt(totD) : '-') + '</td><td class="text-end text-danger">' + (totH > 0 ? fmt(totH) : '-') + '</td><td></td></tr></tfoot>' +
            '</table></div></div>';

        $btn.removeClass('btn-primary').addClass('btn-danger').html('<i class="bi bi-dash-lg"></i>');
        $(rowEl).append(subHtml);
    });

    $('#ncb_anio').on('change', function () {
        sicAjaxPost(window.baseUrl + '/ajax-combo-periodo-reporte-contable', { anio: $(this).val() || '' }, {
            mensaje: 'Cargando periodos…',
            onSuccess: function (res) {
                var $sel = $('#ncb_periodo_id').empty();
                var opts = res.data || {};
                Object.keys(opts).forEach(function (k) { $sel.append($('<option>', { value: k, text: opts[k] })); });
                $sel.val('').trigger('change');
            }
        });
    });

    $('#btnBuscarNCB').on('click', function () {
        sicAjaxPost(window.baseUrl + '/ajax-neteo-caja-bancos-registros', {
            anio: $('#ncb_anio').val() || '',
            periodo_id: $('#ncb_periodo_id').val() || '',
            tipo_asiento_id: $('#ncb_tipo_asiento').val() || '',
            numero_comprobante: $('#numero_comprobante').val() || $('#ncb_comprobante').val() || '',
            cuenta: $('#cuenta').val() || $('#ncb_cuenta').val() || '',
            codigo_asiento: $('#codigo_asiento').val() || $('#ncb_asiento').val() || '',
            filtro_estado_neteo: $('#ncb_estado_neteo').val() || ''
        }, {
            mensaje: 'Consultando Neteo de Caja y Bancos…',
            btn: $(this),
            onSuccess: function (res) {
                var rows = res.data || [];
                tabla.setData(rows);
                var totDebe = 0, totHaber = 0, totSaldo = 0, disc = 0;
                rows.forEach(function (r) {
                    totDebe += parseFloat(r.DEBE_PAGO || 0);
                    totHaber += parseFloat(r.HABER_PAGO || 0);
                    totSaldo += parseFloat(r.SALDO_PENDIENTE || 0);
                    if ((r.ESTADO_CUENTA || '') !== 'CORRECTA') { disc++; }
                });
                var fmt = function (v) { return v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
                if (!$('#resumenFooterNCB').length) {
                    $('<div id="resumenFooterNCB" class="d-flex flex-wrap justify-content-end gap-4 mt-2 px-3 py-2 bg-light border rounded small fw-bold"></div>').insertAfter('#tablaNeteoCajaBancos');
                }
                $('#resumenFooterNCB').html(
                    '<span>Total Debe Pago S/: <span class="text-primary">' + fmt(totDebe) + '</span></span>' +
                    '<span>Total Haber Pago S/: <span class="text-danger">' + fmt(totHaber) + '</span></span>' +
                    '<span>Saldo Pendiente Acumulado S/: <span class="text-warning">' + fmt(totSaldo) + '</span></span>' +
                    '<span>Cuentas con Discrepancia: <span class="text-danger">' + disc + '</span></span>'
                );
                sicToast('Se encontraron ' + rows.length + ' registro(s).', 'success');
            }
        });
    });

    $('#btnExcelNCB').on('click', function () {
        var rows = tabla.getData() || [];
        if (!rows.length) { sicToast('Sin datos para exportar.', 'warning'); return; }
        if (typeof XLSX === 'undefined') { sicDescargarExcel(tabla, 'Neteo_Caja_Bancos', 'Neteo Caja Bancos'); return; }
        var headers = [
            'Fec. Pago','Asiento Pago','Libro Pago','Cuenta Pago','Debe Pago S/','Haber Pago S/',
            'Doc. Referencial','Fec. Prov.','Asiento Prov.','Comprobante Prov.','R.U.C.','Razón Social',
            'Cuenta Provisión','Debe Prov. S/','Haber Prov. S/','Cobrado/Pagado S/','Saldo Pendiente S/',
            'Misma Cuenta?','Estado Neteo'
        ];
        var aoa = [
            ['REPORTE AUDITORÍA DE NETEO: CAJA Y BANCOS VS PROVISIONES'],
            ['Fecha de Emisión: ' + new Date().toLocaleString()],
            [],
            headers
        ];
        var rowTypes = ['title', 'title', 'blank', 'header'];
        rows.forEach(function (r) {
            aoa.push([
                r.FEC_PAGO || '', r.ASIENTO_PAGO || '', r.AUX_PAGO || '', r.CTA_PAGO || '',
                parseFloat(r.DEBE_PAGO || 0), parseFloat(r.HABER_PAGO || 0),
                r.DOCUMENTO_REF || '', r.FEC_PROV || '', r.ASIENTO_PROV || '', r.COMPROBANTE || '',
                r.RUC_PROV || '', r.ENTIDAD || '', r.CTA_PROV || '',
                parseFloat(r.DEBE_PROV || 0), parseFloat(r.HABER_PROV || 0),
                parseFloat(r.TOTAL_PAGADO || 0), parseFloat(r.SALDO_PENDIENTE || 0),
                (r.ESTADO_CUENTA || '') === 'CORRECTA' ? 'SÍ' : 'DISCREPANCIA',
                r.ESTADO_CANCELACION || ''
            ]);
            rowTypes.push('main');
            var pagos = r.DETALLE_PAGOS || [];
            var totD = 0, totH = 0;
            pagos.forEach(function (p) {
                var pd = parseFloat(p.debe || 0), ph = parseFloat(p.haber || 0);
                totD += pd; totH += ph;
                aoa.push([
                    '  ↳ ' + (p.fecha || ''), p.asiento || '', p.libro || '', p.cuenta || '',
                    pd > 0 ? pd : '', ph > 0 ? ph : '',
                    r.DOCUMENTO_REF || '', p.glosa || '', '', '', '', '', '', '', '', '', '', '', ''
                ]);
                rowTypes.push('sub');
            });
            aoa.push([
                'TOTAL ASIENTO / PAGOS (' + pagos.length + '):', '', '', '',
                totD, totH, 'TOTAL: S/ ' + (totD + totH).toFixed(2),
                r.ESTADO_CANCELACION || '', '', '', '', '', '', '', '', '', '', '', ''
            ]);
            rowTypes.push('total');
        });

        var ws = XLSX.utils.aoa_to_sheet(aoa);
        var borderThin = { style: 'thin', color: { rgb: 'CBD5E1' } };
        var cellBorder = { top: borderThin, bottom: borderThin, left: borderThin, right: borderThin };
        var colWidths = [];
        aoa.forEach(function (row, rIdx) {
            var rt = rowTypes[rIdx];
            row.forEach(function (cell, cIdx) {
                var len = cell === null || cell === undefined ? 0 : String(cell).length;
                if (!colWidths[cIdx] || len + 3 > colWidths[cIdx].wch) { colWidths[cIdx] = { wch: Math.min(Math.max(len + 3, 10), 42) }; }
                var addr = XLSX.utils.encode_cell({ r: rIdx, c: cIdx });
                if (!ws[addr]) { return; }
                if (rt === 'title') {
                    ws[addr].s = { font: { bold: true, sz: 12, color: { rgb: '1D3A6D' } } };
                } else if (rt === 'header') {
                    ws[addr].s = { fill: { fgColor: { rgb: '0F2942' } }, font: { bold: true, color: { rgb: 'FFFFFF' } }, alignment: { horizontal: 'center' }, border: cellBorder };
                } else if (rt === 'total') {
                    ws[addr].s = { fill: { fgColor: { rgb: 'F1F5F9' } }, font: { bold: true }, border: cellBorder };
                } else if (rt === 'main') {
                    var s = { border: cellBorder };
                    if (cIdx === 17 || cIdx === 18) {
                        var ok = (String(row[17]) === 'SÍ' && cIdx === 17) || (String(row[18]).indexOf('NETEADO') !== -1 && cIdx === 18);
                        s.fill = { fgColor: { rgb: ok ? 'D1FAE5' : 'FEE2E2' } };
                        s.font = { bold: true, color: { rgb: ok ? '065F46' : '991B1B' } };
                        s.alignment = { horizontal: 'center' };
                    }
                    ws[addr].s = s;
                } else if (rt === 'sub') {
                    ws[addr].s = { font: { color: { rgb: '475569' } }, border: cellBorder };
                }
            });
        });
        ws['!cols'] = colWidths;
        var wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, 'Neteo Caja Bancos');
        XLSX.writeFile(wb, 'Neteo_Caja_Bancos.xlsx');
    });
});
