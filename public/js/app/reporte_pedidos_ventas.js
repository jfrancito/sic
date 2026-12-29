/**
 * Módulo: Reporte Pedidos - Ventas (Pedido -> OV -> OS)
 */
(function () {
    'use strict';

    $(function () {
        var $root = $('#reportePedidosVentas');
        if (!$root.length) { return; }

        sicInitSelect2($root);

        var tablaPV = null;

        function escHtml(str) {
            return $('<span>').text(str === null || str === undefined ? '' : String(str)).html();
        }

        function fmtNum4(val) {
            var n = parseFloat(val);
            if (isNaN(n)) { n = 0; }
            return n.toLocaleString('en-US', { minimumFractionDigits: 4, maximumFractionDigits: 4 });
        }

        function fmtFechaDMY(val) {
            if (!val) { return ''; }
            var s = String(val).substring(0, 10);
            var p = s.split('-');
            if (p.length === 3) { return p[2] + '-' + p[1] + '-' + p[0]; }
            return s;
        }

        function renderDocumentosVenta(val) {
            if (!val) { return ''; }
            var docs = String(val)
                .split('/')
                .map(function (s) { return s.trim(); })
                .filter(function (s) { return s !== ''; });

            if (!docs.length) { return ''; }

            var lineas = [];
            for (var i = 0; i < docs.length; i += 4) {
                var chunk = docs.slice(i, i + 4).map(function (d) {
                    return '<span class="sic-badge-doc">' + escHtml(d) + '</span>';
                }).join(' ');
                lineas.push('<div class="mb-1">' + chunk + '</div>');
            }
            return '<div style="white-space:normal;line-height:1.4;">' + lineas.join('') + '</div>';
        }

        function renderTabla(rows) {
            var dataNorm = (rows || []).map(function (r) {
                return $.extend({}, r, {
                    cantidad: parseFloat(r.cantidad || 0),
                    cantidad_ov: parseFloat(r.cantidad_ov || 0),
                    cantidad_salida: parseFloat(r.cantidad_salida || 0)
                });
            });

            var cols = [
                {
                    title: 'PEDIDO',
                    cssClass: 'sic-grp-pedido',
                    columns: [
                        {
                            title: 'Vendedor', titleDownload: 'VENDEDOR', field: 'vendedor', minWidth: 140, widthGrow: 1.3, headerFilter: 'input',
                            formatter: function (cell) {
                                return '<span class="fw-medium">' + escHtml(cell.getValue()) + '</span>';
                            }
                        },
                        {
                            title: 'Nro. Pedido', titleDownload: 'NRO. PEDIDO', field: 'nro_pedido', minWidth: 115, widthGrow: 1, hozAlign: 'center', headerFilter: 'input',
                            formatter: function (cell) {
                                var v = cell.getValue();
                                return v ? '<span class="sic-badge-pedido">' + escHtml(v) + '</span>' : '';
                            }
                        },
                        {
                            title: 'Fecha Pedido', titleDownload: 'FECHA PEDIDO', field: 'fecha_pedido', minWidth: 98, widthGrow: 0.9, hozAlign: 'center', headerFilter: 'input',
                            formatter: function (cell) { return fmtFechaDMY(cell.getValue()); }
                        },
                        {
                            title: 'Cliente', titleDownload: 'CLIENTE', field: 'cliente', minWidth: 200, widthGrow: 2, headerFilter: 'input', variableHeight: true,
                            formatter: function (cell) {
                                return '<div class="fw-semibold" style="color:#1e293b;white-space:normal;line-height:1.25;">' + escHtml(cell.getValue()) + '</div>';
                            }
                        },
                        {
                            title: 'Cantidad', titleDownload: 'CANTIDAD PEDIDO', field: 'cantidad', minWidth: 100, widthGrow: 1, hozAlign: 'right', sorter: 'number', cssClass: 'sic-num',
                            formatter: function (cell) {
                                return '<span class="fw-bold" style="color:#1d4ed8;">' + fmtNum4(cell.getValue()) + '</span>';
                            }
                        }
                    ]
                },
                {
                    title: 'OV',
                    cssClass: 'sic-grp-ov',
                    columns: [
                        {
                            title: 'Nro. de OV', titleDownload: 'NRO. DE OV', field: 'nro_orden_venta', minWidth: 125, widthGrow: 1.1, hozAlign: 'center', headerFilter: 'input',
                            formatter: function (cell) {
                                var v = cell.getValue();
                                return v ? '<span class="sic-badge-ov">' + escHtml(v) + '</span>' : '';
                            }
                        },
                        {
                            title: 'Fecha de OV', titleDownload: 'FECHA DE OV', field: 'fec_orden', minWidth: 98, widthGrow: 0.9, hozAlign: 'center', headerFilter: 'input',
                            formatter: function (cell) { return fmtFechaDMY(cell.getValue()); }
                        },
                        {
                            title: 'Usuario', titleDownload: 'USUARIO OV', field: 'usuario_crea_orden', minWidth: 115, widthGrow: 1.1, headerFilter: 'input'
                        },
                        {
                            title: 'Cantidad', titleDownload: 'CANTIDAD OV', field: 'cantidad_ov', minWidth: 100, widthGrow: 1, hozAlign: 'right', sorter: 'number', cssClass: 'sic-num',
                            formatter: function (cell) {
                                return '<span class="fw-bold" style="color:#15803d;">' + fmtNum4(cell.getValue()) + '</span>';
                            }
                        },
                        {
                            title: 'Producto', titleDownload: 'PRODUCTO', field: 'producto', minWidth: 220, widthGrow: 2.2, headerFilter: 'input', variableHeight: true,
                            formatter: function (cell) {
                                return '<div style="white-space:normal;line-height:1.3;">' + escHtml(cell.getValue()) + '</div>';
                            }
                        }
                    ]
                },
                {
                    title: 'OS',
                    cssClass: 'sic-grp-os',
                    columns: [
                        {
                            title: 'Nro. Salida', titleDownload: 'NRO. SALIDA', field: 'nro_salida', minWidth: 125, widthGrow: 1.1, hozAlign: 'center', headerFilter: 'input',
                            formatter: function (cell) {
                                var v = cell.getValue();
                                return v ? '<span class="sic-badge-os">' + escHtml(v) + '</span>' : '';
                            }
                        },
                        {
                            title: 'Fecha Despacho', titleDownload: 'FECHA DESPACHO', field: 'fec_salida', minWidth: 102, widthGrow: 0.9, hozAlign: 'center', headerFilter: 'input',
                            formatter: function (cell) { return fmtFechaDMY(cell.getValue()); }
                        },
                        {
                            title: 'Usuario', titleDownload: 'USUARIO OS', field: 'usuario_crea_salida', minWidth: 115, widthGrow: 1.1, headerFilter: 'input'
                        },
                        {
                            title: 'Cantidad Entregada', titleDownload: 'CANTIDAD ENTREGADA', field: 'cantidad_salida', minWidth: 115, widthGrow: 1, hozAlign: 'right', sorter: 'number', cssClass: 'sic-num',
                            formatter: function (cell) {
                                return '<span class="fw-bold" style="color:#c2410c;">' + fmtNum4(cell.getValue()) + '</span>';
                            }
                        },
                        {
                            title: 'GRR o Factura / Boleta', titleDownload: 'GRR O FACTURA / BOLETA', field: 'documentos_venta', minWidth: 250, widthGrow: 2.4, headerFilter: 'input', variableHeight: true,
                            formatter: function (cell) { return renderDocumentosVenta(cell.getValue()); }
                        }
                    ]
                }
            ];

            if (tablaPV) {
                tablaPV.replaceData(dataNorm);
            } else {
                tablaPV = sicCrearTabla('#tblPedidosVentas', {
                    data: dataNorm,
                    columns: cols,
                    pagination: true,
                    paginationSize: 25,
                    paginationSizeSelector: [10, 25, 50, 100, true],
                    height: '65vh',
                    layout: 'fitColumns',
                    placeholder: 'No se encontraron registros para los filtros seleccionados.'
                });
            }
        }

        function consultarPedidosVentas() {
            var fechaIni = $('#startDate').val();
            var fechaFin = $('#endDate').val();
            var codEmpr  = $('#cod_empr').val() || '';

            if (!fechaIni) {
                sicToast('Seleccione una fecha de inicio.', 'warning');
                return;
            }
            if (!fechaFin) {
                sicToast('Seleccione una fecha fin.', 'warning');
                return;
            }
            if (fechaIni > fechaFin) {
                sicToast('La fecha inicio no puede ser mayor que la fecha fin.', 'warning');
                return;
            }

            sicAjaxPost('/ajax-buscar-pedidos-ventas', {
                _token: $('#token').val(),
                idopcion: $('#idopcion').val(),
                fecha_inicio: fechaIni,
                fecha_fin: fechaFin,
                cod_empr: codEmpr
            }, {
                mensaje: 'Consultando reporte de Pedidos y Ventas...',
                btn: '#btnConsultarPedidosVentas',
                onSuccess: function (res) {
                    if (!res || !res.success) {
                        sicToast((res && res.message) || 'No se pudo generar el reporte.', 'error');
                        return;
                    }
                    $('#estadoInicialPedidosVentas').addClass('d-none');
                    $('#contenedorTablaPedidosVentas').removeClass('d-none');
                    $('#btnExcelPedidosVentas').prop('disabled', false);

                    renderTabla(res.data || []);
                }
            });
        }

        $('#btnConsultarPedidosVentas').on('click', consultarPedidosVentas);

        $('#btnExcelPedidosVentas').on('click', function () {
            if (!tablaPV) {
                sicToast('Primero consulte los datos para exportar a Excel.', 'warning');
                return;
            }
            var hoy = new Date().toISOString().slice(0, 10).replace(/-/g, '');
            sicDescargarExcel(tablaPV, 'Reporte_Pedidos_Ventas_' + hoy, 'Pedidos Ventas');
        });
    });
})();
