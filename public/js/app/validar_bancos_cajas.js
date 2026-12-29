(function () {
    'use strict';

    function ruta(path) {
        return (window.baseUrl || '').replace(/\/$/, '') + path;
    }

    function fmtNum(val, dec) {
        var d = dec !== undefined ? dec : 2;
        return Number(val || 0).toLocaleString('es-PE', { minimumFractionDigits: d, maximumFractionDigits: d });
    }

    function abrirModalDetalleAsiento(codAsiento) {
        if (!codAsiento) { return; }
        sicAjaxPost('/ajax-modal-detalle-asiento-bancos-cajas', {
            _token: $('#token').val(),
            cod_asiento: codAsiento
        }, {
            mensaje: 'Cargando detalle del asiento…',
            onSuccess: function (res) {
                if (!res || !res.success) {
                    sicToast((res && res.message) || 'No se pudo cargar el detalle.', 'error');
                    return;
                }
                $('#modalDetalleAsientoVbcContent').html(res.html || '');
                var modalEl = document.getElementById('modalDetalleAsientoVbc');
                if (modalEl && window.bootstrap) {
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }
            }
        });
    }

    $(function () {
        // Página independiente /lista-asientos-bancos-cajas
        var $pageListado = $('#listadoAsientosVbcPage');
        if ($pageListado.length) {
            var listaRaw = [];
            try {
                listaRaw = JSON.parse($('#tablaListadoAsientosVbcPage').attr('data-asientos') || '[]');
            } catch (e) { listaRaw = []; }

            var rows = listaRaw.map(function (it) {
                return {
                    COD_ASIENTO: it.COD_ASIENTO || '',
                    FEC_ASIENTO: it.FEC_ASIENTO ? String(it.FEC_ASIENTO).substring(0, 10) : '',
                    DOCUMENTO: (it.TXT_CATEGORIA_TIPO_DOCUMENTO || '') + ' ' + (it.NRO_SERIE || '') + '-' + (it.NRO_DOC || ''),
                    TXT_GLOSA: it.TXT_GLOSA || '',
                    CAN_TOTAL_DEBE: Number(it.CAN_TOTAL_DEBE || 0),
                    CAN_TOTAL_HABER: Number(it.CAN_TOTAL_HABER || 0)
                };
            });

            sicCrearTabla('#tablaListadoAsientosVbcPage', {
                layout: 'fitColumns',
                data: rows,
                columns: [
                    { title: 'Código',       field: 'COD_ASIENTO',     minWidth: 130 },
                    { title: 'Fec. Asiento', field: 'FEC_ASIENTO',     width: 115, hozAlign: 'center' },
                    { title: 'Documento',    field: 'DOCUMENTO',       minWidth: 170 },
                    { title: 'Glosa',        field: 'TXT_GLOSA',       minWidth: 240 },
                    { title: 'Debe',         field: 'CAN_TOTAL_DEBE',  width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 2); } },
                    { title: 'Haber',        field: 'CAN_TOTAL_HABER', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue(), 2); } },
                    {
                        title: 'Acción',
                        field: 'accion',
                        width: 110,
                        hozAlign: 'center',
                        headerSort: false,
                        download: false,
                        formatter: function (c) {
                            var id = c.getRow().getData().COD_ASIENTO;
                            return '<button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 ver-detalle-asiento" data-id="' + id + '"><i class="bi bi-eye"></i> Ver</button>';
                        }
                    }
                ]
            });

            $pageListado.on('click', '.btn-cerrar-pestana', function () { window.close(); });
            $(document).on('click', '.ver-detalle-asiento', function () {
                abrirModalDetalleAsiento($(this).data('id'));
            });
            return;
        }

        var $root = $('#validarBancosCajas');
        if (!$root.length) { return; }

        var idopcion = $root.data('idopcion') || $('#idopcion').val();
        var tablaSaldos = null;
        var tablaAsientos = null;

        sicInitSelect2($root);

        tablaSaldos = sicCrearTabla('#tablaValidarBancosCajas', {
            layout: 'fitColumns',
            data: [],
            pagination: false,
            dataTree: true,
            dataTreeStartExpanded: true,
            placeholder: 'Seleccione año y rango de períodos, luego presione Generar.',
            columns: [
                { title: 'ESTRUCTURA DE CAPITAL Y ACTIVOS', field: 'titulo', minWidth: 340 },
                {
                    title: 'SALDO CONTABLE',
                    field: 'saldo_contable',
                    minWidth: 160,
                    hozAlign: 'right',
                    cssClass: 'sic-num',
                    formatter: function (c) { return fmtNum(c.getValue(), 4); }
                },
                {
                    title: 'SALDO GESTIÓN',
                    field: 'saldo_gestion',
                    minWidth: 160,
                    hozAlign: 'right',
                    cssClass: 'sic-num',
                    formatter: function (c) { return fmtNum(c.getValue(), 4); }
                },
                {
                    title: 'DIFERENCIA',
                    field: 'diferencia',
                    minWidth: 160,
                    hozAlign: 'right',
                    cssClass: 'sic-num',
                    formatter: function (c) {
                        var num = Number(c.getValue() || 0);
                        var cls = Math.abs(num) > 0.01 ? 'text-danger fw-bold' : 'text-success fw-bold';
                        return '<span class="' + cls + '">' + fmtNum(num, 4) + '</span>';
                    }
                }
            ],
            rowFormatter: function (row) {
                var d = row.getData();
                var el = row.getElement();
                el.classList.remove('sic-tree-n1', 'sic-tree-n2', 'sic-tree-n3', 'sic-tree-n4');
                if (d.nivel === 1) { el.classList.add('sic-tree-n1'); }
                else if (d.nivel === 2) { el.classList.add('sic-tree-n2'); }
                else if (d.nivel === 3) { el.classList.add('sic-tree-n3'); }
                else if (d.nivel === 4) { el.classList.add('sic-tree-n4'); }
            },
            onDblClick: function (data) {
                if (!data || Number(data.nivel) !== 4) { return; }
                cargarDetalleAsientos(data);
            }
        });

        tablaAsientos = sicCrearTabla('#tablaAsientosBancosCajas', {
            data: [],
            placeholder: 'Haga doble clic en una fila de nivel 4 en "Validación de Saldos" para ver los asientos aquí.',
            columns: [
                {
                    title: 'LADO CONTABLE (Asientos)',
                    columns: [
                        { title: 'Referencia',      field: 'c_referencia',   minWidth: 120 },
                        { title: 'Empresa/Cliente', field: 'c_empresa',      minWidth: 160 },
                        { title: 'Tipo Doc',        field: 'c_tipo_doc',     minWidth: 120 },
                        { title: 'Serie',           field: 'c_serie',        width: 80, hozAlign: 'center' },
                        { title: 'Número',          field: 'c_numero',       width: 95, hozAlign: 'center' },
                        { title: 'Fec Asiento',     field: 'c_fecha',        width: 100, hozAlign: 'center' },
                        { title: 'Tipo Asiento',    field: 'c_tipo_asiento', minWidth: 115 },
                        {
                            title: 'Monto (Debe)',
                            field: 'c_monto',
                            width: 120,
                            hozAlign: 'right',
                            cssClass: 'sic-num',
                            formatter: function (c) { return fmtNum(c.getValue(), 2); },
                            bottomCalc: 'sum',
                            bottomCalcFormatter: function (c) { return fmtNum(c.getValue(), 2); }
                        }
                    ]
                },
                {
                    title: 'LADO GESTIÓN (Procedimiento)',
                    columns: [
                        { title: 'Cod. Op.',       field: 'g_cod_op', minWidth: 120 },
                        { title: 'Serie Asoc.',    field: 'g_serie',  width: 90, hozAlign: 'center' },
                        { title: 'Doc Asoc.',      field: 'g_doc',    width: 100, hozAlign: 'center' },
                        { title: 'Fec Movimiento', field: 'g_fecha',  width: 110, hozAlign: 'center' },
                        { title: 'Flujo Caja',     field: 'g_flujo',  minWidth: 140 },
                        {
                            title: 'Saldo',
                            field: 'g_saldo',
                            width: 120,
                            hozAlign: 'right',
                            cssClass: 'sic-num',
                            formatter: function (c) { return fmtNum(c.getValue(), 2); },
                            bottomCalc: 'sum',
                            bottomCalcFormatter: function (c) { return fmtNum(c.getValue(), 2); }
                        }
                    ]
                },
                {
                    title: 'INFO',
                    columns: [
                        {
                            title: 'DIF.',
                            field: 'diferencia',
                            width: 115,
                            hozAlign: 'right',
                            cssClass: 'sic-num',
                            formatter: function (c) {
                                var num = Number(c.getValue() || 0);
                                var cls = Math.abs(num) > 0.01 ? 'text-danger fw-bold' : 'text-success fw-bold';
                                return '<span class="' + cls + '">' + fmtNum(num, 2) + '</span>';
                            },
                            bottomCalc: 'sum',
                            bottomCalcFormatter: function (c) { return fmtNum(c.getValue(), 2); }
                        }
                    ]
                }
            ],
            rowFormatter: function (row) {
                var d = row.getData();
                var el = row.getElement();
                el.classList.remove('sic-row-conciliado');
                if (d.es_match) {
                    el.classList.add('sic-row-conciliado');
                }
            },
            onDblClick: function (data) {
                if (data && data.cod_asiento) {
                    abrirModalDetalleAsiento(data.cod_asiento);
                }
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

        function cargarDetalleAsientos(rowData) {
            sicAjaxPost('/ajax-lista-asientos-bancos-cajas', {
                _token: $('#token').val(),
                nivel1: rowData.nivel1,
                nivel2: rowData.nivel2,
                nivel3: rowData.nivel3,
                nom_empresa: rowData.nom_empresa,
                cod_cuenta: rowData.cod_cuenta,
                v_contable: rowData.saldo_contable,
                v_gestion: rowData.saldo_gestion,
                anio: $('#anio').val(),
                periodo_inicio_id: $('#periodo_inicio_id').val(),
                periodo_fin_id: $('#periodo_fin_id').val(),
                idopcion: idopcion
            }, {
                mensaje: 'Cargando cruce de asientos…',
                onSuccess: function (res) {
                    if (!res || !res.success) {
                        sicToast((res && res.message) || 'Error al cargar asientos.', 'error');
                        return;
                    }
                    var rows = res.data || [];
                    var vc = Number(res.v_contable || 0);
                    var vg = Number(res.v_gestion || 0);

                    $('#vbcNombreEmpresa').text('LISTADO DE ASIENTOS: ' + (res.nom_empresa || ''));
                    $('#vbcTotalContable').text(fmtNum(vc, 2));
                    $('#vbcTotalGestion').text(fmtNum(vg, 2));
                    $('#vbcDifOrigen').text(fmtNum(vc - vg, 2));
                    $('#cabeceraAsientosVbc').removeClass('d-none');
                    $('#countAsientosVbc').text(rows.length);

                    $('.btn-filter-asientos').removeClass('sic-btn-primary active').addClass('sic-btn-soft');
                    $('.btn-filter-asientos[data-filter="all"]').removeClass('sic-btn-soft').addClass('sic-btn-primary active');

                    tablaAsientos.clearFilter();
                    tablaAsientos.setData(rows);

                    var tabEl = document.getElementById('tabBtnAsientosVbc');
                    if (tabEl && window.bootstrap) {
                        bootstrap.Tab.getOrCreateInstance(tabEl).show();
                    }
                }
            });
        }

        function exportarResumenXlsx(res) {
            if (typeof ExcelJS === 'undefined') {
                sicToast('No se pudo cargar ExcelJS.', 'error');
                return;
            }
            abrircargando('Generando Excel de Validación (.xlsx)…');
            setTimeout(function () {
                try {
                    var wb = new ExcelJS.Workbook();
                    wb.creator = 'SIC - Sistema Integral Contable';
                    var ws = wb.addWorksheet('Validación', { views: [{ state: 'frozen', ySplit: 3 }] });

                    ws.addRow(['VALIDACIÓN BANCOS CAJAS - ' + (res.empresa || '')]);
                    ws.mergeCells('A1:D1');
                    ws.getCell('A1').font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FF1D3A6D' } };
                    ws.addRow([]);

                    var hr = ws.addRow(['CONCEPTO', 'SALDO CONTABLE', 'SALDO GESTIÓN', 'DIFERENCIA']);
                    hr.height = 24;
                    hr.eachCell(function (c) {
                        c.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                        c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1D3A6D' } };
                        c.alignment = { horizontal: 'center', vertical: 'middle' };
                    });

                    (res.rows || []).forEach(function (it) {
                        var r = ws.addRow([it.concepto || '', Number(it.saldo_contable || 0), Number(it.saldo_gestion || 0), Number(it.diferencia || 0)]);
                        var n = Number(it.nivel || 4);
                        r.eachCell(function (c, idx) {
                            c.font = { name: 'Calibri', size: 10.5, bold: n < 4 };
                            if (idx > 1) { c.numFmt = '#,##0.00'; c.alignment = { horizontal: 'right' }; }
                        });
                    });

                    ws.getColumn(1).width = 52;
                    ws.getColumn(2).width = 20;
                    ws.getColumn(3).width = 20;
                    ws.getColumn(4).width = 20;

                    wb.xlsx.writeBuffer().then(function (buffer) {
                        var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                        var url = window.URL.createObjectURL(blob);
                        var a = document.createElement('a');
                        a.href = url;
                        a.download = (res.nombre_archivo || 'Validacion_Bancos_Cajas') + '.xlsx';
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

        function exportarDetalladoXlsx(res) {
            if (typeof ExcelJS === 'undefined') {
                sicToast('No se pudo cargar ExcelJS.', 'error');
                return;
            }
            abrircargando('Generando Excel Detallado (.xlsx)…');
            setTimeout(function () {
                try {
                    var wb = new ExcelJS.Workbook();
                    wb.creator = 'SIC - Sistema Integral Contable';
                    var ws = wb.addWorksheet('Detalle Horizontal', { views: [{ state: 'frozen', xSplit: 12, ySplit: 1 }] });

                    var cabecera = res.cabecera || [];
                    var filas = res.filas || [];
                    var hr = ws.addRow(cabecera);
                    hr.height = 24;
                    hr.eachCell(function (c) {
                        c.font = { name: 'Calibri', size: 10.5, bold: true, color: { argb: 'FFFFFFFF' } };
                        c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1D3A6D' } };
                        c.alignment = { horizontal: 'center', vertical: 'middle' };
                    });

                    filas.forEach(function (f) {
                        var r = ws.addRow(f);
                        r.eachCell({ includeEmpty: true }, function (c, colNumber) {
                            if (typeof c.value === 'number') {
                                c.numFmt = '#,##0.00';
                                c.alignment = { horizontal: 'right' };
                            }
                            if (colNumber >= 13) {
                                var grupo = Math.floor((colNumber - 13) / 4);
                                var bg = (grupo % 2 === 0) ? 'FFDCE6F1' : 'FFE2EFDA';
                                c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: bg } };
                            }
                        });
                    });

                    for (var i = 1; i <= cabecera.length; i++) {
                        ws.getColumn(i).width = 18;
                    }

                    wb.xlsx.writeBuffer().then(function (buffer) {
                        var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                        var url = window.URL.createObjectURL(blob);
                        var a = document.createElement('a');
                        a.href = url;
                        a.download = (res.nombre_archivo || 'Excel_Detallado_Bancos_Cajas') + '.xlsx';
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                        window.URL.revokeObjectURL(url);
                        cerrarcargando();
                        sicToast('Excel Detallado (.xlsx) generado correctamente');
                    });
                } catch (err) {
                    cerrarcargando();
                    sicToast('Error al generar Excel Detallado: ' + (err.message || err), 'error');
                }
            }, 80);
        }

        $root.on('change', '#anio', function () {
            poblarPeriodos($(this).val());
        });

        $root.on('click', '.buscarvbc', function () {
            var $form = $('#formValidarBancosCajas');
            if (!sicValidarForm($form)) { return; }

            sicAjaxPost('/ajax-buscar-validar-bancos-cajas', {
                _token: $('#token').val(),
                anio: $('#anio').val(),
                periodo_inicio_id: $('#periodo_inicio_id').val(),
                periodo_fin_id: $('#periodo_fin_id').val(),
                idopcion: idopcion
            }, {
                mensaje: 'Generando validación de bancos y cajas…',
                btn: this,
                onSuccess: function (res) {
                    if (!res || !res.success) {
                        sicToast((res && res.message) || 'Error al generar el reporte.', 'error');
                        return;
                    }
                    tablaSaldos.setData(res.data || []);
                    var tabEl = document.getElementById('tabBtnReporteVbc');
                    if (tabEl && window.bootstrap) {
                        bootstrap.Tab.getOrCreateInstance(tabEl).show();
                    }
                    sicToast('Validación generada correctamente');
                }
            });
        });

        $root.on('click', '.exportarvbc', function () {
            var $form = $('#formValidarBancosCajas');
            if (!sicValidarForm($form)) { return; }

            sicAjaxPost('/excel-validar-bancos-cajas/' + encodeURIComponent(idopcion), {
                _token: $('#token').val(),
                anio: $('#anio').val(),
                periodo_inicio_id: $('#periodo_inicio_id').val(),
                periodo_fin_id: $('#periodo_fin_id').val(),
                idopcion: idopcion
            }, {
                mensaje: 'Preparando Excel de validación…',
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

        $root.on('click', '.exportardetalladovbc', function () {
            var $form = $('#formValidarBancosCajas');
            if (!sicValidarForm($form)) { return; }

            sicAjaxPost('/excel-detallado-bancos-cajas/' + encodeURIComponent(idopcion), {
                _token: $('#token').val(),
                anio: $('#anio').val(),
                periodo_inicio_id: $('#periodo_inicio_id').val(),
                periodo_fin_id: $('#periodo_fin_id').val(),
                idopcion: idopcion
            }, {
                mensaje: 'Preparando Excel detallado…',
                btn: this,
                onSuccess: function (res) {
                    if (!res || !res.success) {
                        sicToast((res && res.message) || 'Error al exportar.', 'error');
                        return;
                    }
                    exportarDetalladoXlsx(res);
                }
            });
        });

        $root.on('click', '.btn-filter-asientos', function () {
            var filtro = $(this).data('filter');
            $('.btn-filter-asientos').removeClass('sic-btn-primary active').addClass('sic-btn-soft');
            $(this).removeClass('sic-btn-soft').addClass('sic-btn-primary active');

            if (!tablaAsientos) { return; }
            tablaAsientos.clearFilter();
            if (filtro === 'diff') {
                tablaAsientos.setFilter(function (d) { return Math.abs(Number(d.diferencia || 0)) > 0.01; });
            } else if (filtro === 'missing') {
                tablaAsientos.setFilter(function (d) { return Boolean(d.pendiente); });
            }
        });

        $(document).on('click', '.ver-detalle-asiento', function () {
            abrirModalDetalleAsiento($(this).data('id'));
        });

        $root.on('shown.bs.tab', 'button[data-bs-toggle="tab"]', function (e) {
            if (e.target.id === 'tabBtnAsientosVbc' && tablaAsientos) {
                tablaAsientos.redraw(true);
            } else if (e.target.id === 'tabBtnReporteVbc' && tablaSaldos) {
                tablaSaldos.redraw(true);
            }
        });
    });
})();
