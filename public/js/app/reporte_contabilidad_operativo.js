$(function () {
    const $root = $('#reporte_contabilidad_operativo');
    if (!$root.length) return;

    sicInitSelect2($root);

    let tabla = null;

    const moneyCol = (title, field, sum = false, minWidth = 125) => {
        const col = {
            title: title,
            field: field,
            hozAlign: 'right',
            cssClass: 'sic-num',
            minWidth: minWidth,
            formatter: 'money',
            formatterParams: { decimal: '.', thousand: ',', precision: 2 },
        };
        if (sum) {
            col.bottomCalc = 'sum';
            col.bottomCalcParams = { precision: 2 };
            col.bottomCalcFormatter = 'money';
            col.bottomCalcFormatterParams = { decimal: '.', thousand: ',', precision: 2 };
        }
        return col;
    };

    const textCol = (title, field, minWidth = 120, hozAlign = 'left') => ({
        title: title,
        field: field,
        minWidth: minWidth,
        hozAlign: hozAlign,
    });

    const getColumnsByReporte = (reporteId) => {
        const id = String(reporteId);

        if (id === '0') {
            return [
                {
                    title: 'OPERACIONES DE COMPRA',
                    columns: [
                        textCol('PERIODO', 'PERIODO', 100),
                        textCol('FECHA DE EMISIÓN', 'FECHA_EMISION', 120, 'center'),
                        textCol('TIPO DOC. TABLA 10 SUNAT', 'TABLA_10', 140, 'center'),
                        textCol('SERIE', 'SERIE', 95),
                        {
                            title: 'CORRELATIVO',
                            field: 'CORRELATIVO',
                            minWidth: 135,
                            formatter: function (cell) {
                                const val = cell.getValue() ?? '';
                                const row = cell.getRow().getData();
                                if (row && row._is_repetido) {
                                    return $('<span>').text(val).html()
                                        + ' <span class="badge-repetido" title="Asiento repetido / distribuido">Rep</span>';
                                }
                                return $('<span>').text(val).html();
                            },
                        },
                        textCol('RUC PROVEEDOR', 'RUC_PROVEEDOR', 125),
                        textCol('PROVEEDOR', 'PROVEEDOR', 220),
                        textCol('DESCRIPCIÓN', 'DESCRIPCION', 220),
                        moneyCol('BASE IMPONIBLE 18', 'B18', true, 135),
                        moneyCol('BASE IMPONIBLE 10', 'B10', true, 135),
                        moneyCol('BASE INAFECTA', 'BINA', true, 125),
                        moneyCol('BASE EXONERADA', 'BEXO', true, 130),
                        moneyCol('TOTAL IGV', 'IGV', true, 120),
                        moneyCol('TOTAL', 'TOTAL', true, 125),
                    ],
                },
                {
                    title: 'DETALLE COMPRA',
                    columns: [
                        textCol('NRO. CUENTA CONTABLE', 'NRO_CUENTA_CONTABLE', 135),
                        textCol('NOMBRE', 'NOMBRE_CUENTA_CONTABLE', 200),
                        moneyCol('DEBE', 'DEBE', true, 120),
                        moneyCol('HABER', 'HABER', true, 120),
                    ],
                },
                {
                    title: 'DESTINO 01',
                    columns: [
                        moneyCol('% DISTRIBUCIÓN DESTINO 01', 'DIST_DEST_01', false, 145),
                        textCol('CUENTA DE DESTINO 01', 'CTA_DEST_01', 135),
                        textCol('NOMBRE', 'NOM_CTA_DEST_01', 180),
                        moneyCol('DEBE', 'DEBE_DEST_01', false, 115),
                        moneyCol('HABER', 'HABER_DEST_01', false, 115),
                    ],
                },
                {
                    title: 'DESTINO 02',
                    columns: [
                        moneyCol('% DISTRIBUCIÓN DESTINO 02', 'DIST_DEST_02', false, 145),
                        textCol('CUENTA DE DESTINO 02', 'CTA_DEST_02', 135),
                        textCol('NOMBRE', 'NOM_CTA_DEST_02', 180),
                        moneyCol('DEBE', 'DEBE_DEST_02', false, 115),
                        moneyCol('HABER', 'HABER_DEST_02', false, 115),
                    ],
                },
                {
                    title: 'CONTRA CUENTA',
                    columns: [
                        textCol('CUENTA CONTRA CUENTA', 'CTA_DEST_HABER', 135),
                        textCol('NOMBRE', 'NOM_CTA_DEST_HABER', 180),
                        moneyCol('DEBE', 'DEBE_DEST_HABER', false, 115),
                        moneyCol('HABER', 'HABER_DEST_HABER', false, 115),
                    ],
                },
                {
                    title: 'VALIDACIÓN',
                    columns: [
                        moneyCol('VALIDACIÓN DESTINO', 'VALIDACION_DEBE', false, 135),
                        moneyCol('VALIDACIÓN CONTRA CUENTA', 'VALIDACION_HABER', false, 150),
                    ],
                },
                {
                    title: 'INDICADOR',
                    columns: [
                        textCol('REPARABLE', 'IND_REPARABLE', 110, 'center'),
                        textCol('REVERSION REPARABLE', 'IND_REV_REPARABLE', 135, 'center'),
                        textCol('USUARIO APROBACIÓN', 'USUARIO_APROBACION', 180),
                    ],
                },
            ];
        }

        if (id === '1') {
            return [
                {
                    title: 'OPERACIONES DE COMPRA',
                    columns: [
                        textCol('PERIODO', 'PERIODO', 100),
                        textCol('FECHA DE EMISIÓN', 'FECHA_EMISION', 120, 'center'),
                        textCol('TIPO DOC. TABLA 10 SUNAT', 'TABLA_10', 140, 'center'),
                        textCol('SERIE', 'SERIE', 95),
                        textCol('CORRELATIVO', 'CORRELATIVO', 115),
                        textCol('RUC PROVEEDOR', 'RUC_PROVEEDOR', 125),
                        textCol('PROVEEDOR', 'PROVEEDOR', 220),
                        textCol('DESCRIPCIÓN', 'DESCRIPCION', 220),
                        moneyCol('BASE IMPONIBLE', 'BASE_IMPONIBLE', false, 130),
                    ],
                },
                {
                    title: 'DETALLE COMPRA',
                    columns: [
                        textCol('NRO. CUENTA CONTABLE', 'NRO_CUENTA_CONTABLE', 135),
                        textCol('NOMBRE', 'NOMBRE_CUENTA_CONTABLE', 200),
                        moneyCol('DEBE', 'DEBE', true, 120),
                        moneyCol('HABER', 'HABER', true, 120),
                    ],
                },
                {
                    title: 'DESTINO 01',
                    columns: [
                        moneyCol('% DISTRIBUCIÓN DESTINO 01', 'DIST_DEST_01', false, 145),
                        textCol('CUENTA DE DESTINO 01', 'CTA_DEST_01', 135),
                        textCol('NOMBRE', 'NOM_CTA_DEST_01', 180),
                        moneyCol('DEBE', 'DEBE_DEST_01', false, 115),
                        moneyCol('HABER', 'HABER_DEST_01', false, 115),
                    ],
                },
                {
                    title: 'DESTINO 02',
                    columns: [
                        moneyCol('% DISTRIBUCIÓN DESTINO 02', 'DIST_DEST_02', false, 145),
                        textCol('CUENTA DE DESTINO 02', 'CTA_DEST_02', 135),
                        textCol('NOMBRE', 'NOM_CTA_DEST_02', 180),
                        moneyCol('DEBE', 'DEBE_DEST_02', false, 115),
                        moneyCol('HABER', 'HABER_DEST_02', false, 115),
                    ],
                },
                {
                    title: 'CONTRA CUENTA',
                    columns: [
                        textCol('CUENTA CONTRA CUENTA', 'CTA_DEST_HABER', 135),
                        textCol('NOMBRE', 'NOM_CTA_DEST_HABER', 180),
                        moneyCol('DEBE', 'DEBE_DEST_HABER', false, 115),
                        moneyCol('HABER', 'HABER_DEST_HABER', false, 115),
                    ],
                },
                {
                    title: 'VALIDACIÓN',
                    columns: [
                        moneyCol('VALIDACIÓN DESTINO', 'VALIDACION_DEBE', false, 135),
                        moneyCol('VALIDACIÓN CONTRA CUENTA', 'VALIDACION_HABER', false, 150),
                    ],
                },
            ];
        }

        if (id === '2') {
            return [
                {
                    title: 'OPERACIONES DE COMPRA',
                    columns: [
                        textCol('PERIODO', 'PERIODO', 100),
                        textCol('FECHA EMISIÓN', 'FECHA_EMISION', 120, 'center'),
                        textCol('CÓDIGO SUNAT', 'TABLA_10', 115, 'center'),
                        textCol('SERIE', 'SERIE', 95),
                        textCol('CORRELATIVO', 'CORRELATIVO', 115),
                        textCol('RUC PROVEEDOR', 'RUC_PROVEEDOR', 125),
                        textCol('PROVEEDOR', 'PROVEEDOR', 220),
                        textCol('DESCRIPCIÓN', 'DESCRIPCION', 220),
                        moneyCol('BASE IMPONIBLE', 'BASE_IMPONIBLE', false, 130),
                        moneyCol('TOTAL IGV', 'TOTAL_IGV', false, 120),
                        moneyCol('TOTAL', 'TOTAL', false, 120),
                    ],
                },
                {
                    title: 'DETALLE COMPRA',
                    columns: [
                        textCol('CUENTA CONTABLE', 'NRO_CUENTA_CONTABLE', 130),
                        textCol('NOMBRE CUENTA', 'NOMBRE_CUENTA_CONTABLE', 200),
                        moneyCol('DEBE', 'DEBE', true, 120),
                        moneyCol('HABER', 'HABER', true, 120),
                    ],
                },
                {
                    title: 'REVERSIÓN DEL IGV',
                    columns: [
                        textCol('CUENTA CONTABLE', 'NRO_CUENTA_CONTABLE_REV', 130),
                        textCol('NOMBRE CUENTA', 'NOMBRE_CUENTA_CONTABLE_REV', 200),
                        moneyCol('DEBE', 'DEBE_REV', false, 120),
                        moneyCol('HABER', 'HABER_REV', false, 120),
                    ],
                },
                {
                    title: 'VALIDACIÓN',
                    columns: [
                        moneyCol('VALIDACIÓN', 'VALIDACION', false, 125),
                    ],
                },
            ];
        }

        if (id === '3') {
            return [
                {
                    title: 'OPERACIONES DE VENTAS',
                    columns: [
                        textCol('PERIODO', 'PERIODO', 100),
                        textCol('FECHA EMISIÓN', 'FECHA_EMISION', 120, 'center'),
                        textCol('CÓDIGO SUNAT', 'TABLA_10', 115, 'center'),
                        textCol('SERIE', 'SERIE', 95),
                        textCol('CORRELATIVO', 'CORRELATIVO', 115),
                        textCol('RUC PROVEEDOR', 'RUC_PROVEEDOR', 125),
                        textCol('PROVEEDOR', 'PROVEEDOR', 220),
                        textCol('DESCRIPCIÓN', 'DESCRIPCION', 220),
                        moneyCol('BASE IMPONIBLE', 'BASE_IMPONIBLE', false, 130),
                        moneyCol('TOTAL IGV', 'TOTAL_IGV', false, 120),
                        moneyCol('TOTAL', 'TOTAL', false, 120),
                    ],
                },
                {
                    title: 'DETALLE VENTA',
                    columns: [
                        textCol('CUENTA CONTABLE', 'NRO_CUENTA_CONTABLE', 130),
                        textCol('NOMBRE CUENTA', 'NOMBRE_CUENTA_CONTABLE', 200),
                        moneyCol('DEBE', 'DEBE', true, 120),
                        moneyCol('HABER', 'HABER', true, 120),
                    ],
                },
                {
                    title: 'VALIDACIÓN',
                    columns: [
                        moneyCol('VALIDACIÓN', 'VALIDACION', false, 125),
                    ],
                },
            ];
        }

        if (id === '4') {
            return [
                {
                    title: 'ASIENTOS CONTABLES',
                    columns: [
                        textCol('CUENTA CONTABLE', 'COD_CUENTA', 130),
                        {
                            title: 'NOMBRE',
                            field: 'NOM_CUENTA',
                            minWidth: 240,
                            formatter: function (cell) {
                                const row = cell.getRow().getData();
                                if (row && row._es_resumen) {
                                    cell.getElement().style.textAlign = 'center';
                                }
                                return $('<span>').text(cell.getValue() ?? '').html();
                            },
                        },
                        moneyCol('DEBE', 'SUMAS_DEBE_RESULTADO', false, 135),
                        moneyCol('HABER', 'SUMAS_HABER_RESULTADO', false, 135),
                    ],
                },
                {
                    title: 'BALANCE DE COMPROBACIÓN',
                    columns: [
                        textCol('NRO. CUENTA', 'COD_CUENTA_BALANCE', 130),
                        {
                            title: 'CUENTA',
                            field: 'NOM_CUENTA_BALANCE',
                            minWidth: 240,
                            formatter: function (cell) {
                                const row = cell.getRow().getData();
                                if (row && row._es_resumen) {
                                    cell.getElement().style.textAlign = 'center';
                                }
                                return $('<span>').text(cell.getValue() ?? '').html();
                            },
                        },
                        moneyCol('DEBE', 'SUMAS_DEBE_BALANCE', false, 135),
                        moneyCol('HABER', 'SUMAS_HABER_BALANCE', false, 135),
                    ],
                },
            ];
        }

        if (id === '5') {
            return [
                {
                    title: 'VALIDACIONES DE IMPORTES CONSOLIDADOS',
                    columns: [
                        textCol('CUENTA CONTABLE', 'COD_CUENTA_DOS', 150),
                        textCol('NOMBRE', 'NUM_CUENTA_DOS', 280),
                        moneyCol('ASIENTOS CONTABLES', 'SUMA_ASIENTOS', true, 175),
                        moneyCol('BALANCE DE COMPROBACIÓN', 'SUMA_BALANCE', true, 195),
                        moneyCol('EGyP x FUNCIÓN', 'SUMA_ESTADO', true, 165),
                    ],
                },
            ];
        }

        return [{ title: 'RESULTADO', field: '_empty' }];
    };

    const actualizarInfo = () => {
        if (!tabla) return;
        const total = tabla.getDataCount('all') || 0;
        const hayFiltro = tabla.getFilters().length > 0;
        const filtrados = hayFiltro ? (tabla.getDataCount('active') || 0) : total;
        const page = tabla.getPage() || 1;
        const size = tabla.getPageSize() || 100;
        const desde = filtrados === 0 ? 0 : ((page - 1) * size) + 1;
        const hasta = Math.min(page * size, filtrados);
        let texto = `Mostrando registros del ${desde.toLocaleString('en-US')} al ${hasta.toLocaleString('en-US')} de un total de ${filtrados.toLocaleString('en-US')} registros`;
        if (hayFiltro && filtrados < total) {
            texto += ` (filtrado de un total de ${total.toLocaleString('en-US')} registros)`;
        }
        $('#rcoTableInfo').text(texto);
    };

    const initTabla = (reporteId, data) => {
        const el = document.getElementById('tablaOperativo');
        if (!el) return;
        if (tabla) {
            tabla.destroy();
            tabla = null;
        }
        const cols = reporteId !== null ? getColumnsByReporte(reporteId) : [{ title: 'RESULTADO', field: '_empty' }];
        const esCompacta = reporteId === '4' || reporteId === '5';

        tabla = sicCrearTabla(el, {
            data: data,
            columns: cols,
            layout: esCompacta ? 'fitColumns' : 'fitData',
            renderHorizontal: 'virtual',
            paginationSize: Number($('#rcoPageSize').val()) || 100,
            paginationSizeSelector: false,
            rowFormatter: function (row) {
                const d = row.getData();
                const rowEl = row.getElement();
                if (!d || !rowEl) return;

                if (d._is_repetido && d._row_bg) {
                    rowEl.classList.add('rco-fila-repetida');
                    rowEl.style.setProperty('background-color', d._row_bg, 'important');
                    rowEl.setAttribute('title', 'Asiento / Documento con distribución en cuentas de Elemento 6');
                }

                if (d._es_resumen) {
                    rowEl.classList.add('rco-fila-resumen');
                }
            },
        });
        tabla.on('dataLoaded', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('dataFiltered', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('pageLoaded', function () { setTimeout(actualizarInfo, 0); });
    };

    initTabla($('#reporte_id').val() || '0', []);
    actualizarInfo();

    const aplicarFiltro = () => {
        if (!tabla) return;
        const q = ($('#filtroOperativo').val() || '').trim().toLowerCase();
        if (!q) {
            tabla.clearFilter();
            return;
        }
        tabla.setFilter(function (data) {
            return Object.entries(data).some(function ([k, v]) {
                if (k.startsWith('_')) return false;
                return v !== null && v !== undefined && String(v).toLowerCase().includes(q);
            });
        });
    };

    $('#filtroOperativo').on('input search', aplicarFiltro);

    $('#rcoPageSize').on('change', function () {
        if (!tabla) return;
        tabla.setPageSize(Number($(this).val()) || 100);
        actualizarInfo();
    });

    $('#anio').on('change', function () {
        const anio = $(this).val();
        if (!anio) {
            ['#periodo_inicio_id', '#periodo_fin_id'].forEach(function (sel) {
                const $s = $(sel);
                $s.empty().append(new Option('Seleccione periodo', '', true, true)).trigger('change');
            });
            return;
        }

        sicAjaxPost('/ajax-combo-periodo-xanio', {
            _token: $('#token').val(),
            anio: anio,
        }, {
            mensaje: 'Cargando periodos...',
            onSuccess: function (r) {
                const opciones = r.periodos || {};
                ['#periodo_inicio_id', '#periodo_fin_id'].forEach(function (sel) {
                    const $s = $(sel);
                    $s.empty();
                    $.each(opciones, function (val, text) {
                        $s.append(new Option(text, val, false, false));
                    });
                    $s.val('').trigger('change');
                });
            },
        });
    });

    $('#btnBuscarOperativo').on('click', function () {
        const $form = $('#formFiltroOperativo');
        if (!sicValidarForm($form)) return;

        const reporteId = $('#reporte_id').val();

        sicAjaxPost('/ajax-buscar-reportes-contabilidad-operativo', {
            _token: $('#token').val(),
            idopcion: $('#idopcion').val(),
            periodo_inicio_id: $('#periodo_inicio_id').val(),
            periodo_fin_id: $('#periodo_fin_id').val(),
            reporte_id: reporteId,
        }, {
            mensaje: 'Consultando reporte contabilidad operativo...',
            btn: this,
            onSuccess: function (r) {
                const datos = r.data || [];
                initTabla(r.reporte_id ?? reporteId, datos);
                aplicarFiltro();
                setTimeout(actualizarInfo, 50);
                sicToast('Consulta completada (' + datos.length.toLocaleString('en-US') + ' registros).', 'success');
            },
        });
    });

    $('#btnDescargarExcelOperativo').on('click', function () {
        const $form = $('#formFiltroOperativo');
        if (!sicValidarForm($form)) return;
        $form.trigger('submit');
        sicToast('Generando Excel, la descarga iniciará en unos segundos...', 'info');
    });
});
