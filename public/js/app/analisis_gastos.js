$(function () {
    const $root = $('#analisis_gastos');
    if (!$root.length) return;

    sicInitSelect2($root);

    let tabla = null;

    const buildCols = (rawCols) => (rawCols || []).map(function (c) {
        if (c[2] === 'n') {
            return {
                title: c[0],
                field: c[1],
                hozAlign: 'right',
                cssClass: 'sic-num',
                minWidth: 140,
                formatter: 'money',
                formatterParams: { decimal: '.', thousand: ',', precision: 2 },
            };
        }
        return { title: c[0], field: c[1], minWidth: c[1] === 'NOM_CUENTA' ? 260 : 130 };
    });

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
        $('#agTableInfo').text(texto);
    };

    const initTabla = (cols, data) => {
        const el = document.getElementById('tablaAnalisisGastos');
        if (!el) return;
        if (tabla) {
            tabla.destroy();
            tabla = null;
        }
        tabla = sicCrearTabla(el, {
            data: data,
            columns: cols.length ? cols : [
                { title: 'CUENTA', field: 'NRO_CUENTA', minWidth: 130 },
                { title: 'GLOSA', field: 'NOM_CUENTA', minWidth: 260 },
                { title: 'TOTAL', field: 'TOTAL', hozAlign: 'right', minWidth: 140 },
            ],
            layout: 'fitData',
            renderHorizontal: 'virtual',
            paginationSize: Number($('#agPageSize').val()) || 100,
            paginationSizeSelector: false,
            rowFormatter: function (row) {
                const d = row.getData();
                if (d.ORDEN_AL === 'A') {
                    row.getElement().classList.add('sic-nivel-1');
                } else if (d.ORDEN_AL === 'B' || d.ORDEN_AL === 'C') {
                    row.getElement().classList.add('sic-nivel-2');
                }
            },
        });
        tabla.on('dataLoaded', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('dataFiltered', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('pageLoaded', function () { setTimeout(actualizarInfo, 0); });
    };

    initTabla([], []);
    actualizarInfo();

    const aplicarFiltro = () => {
        if (!tabla) return;
        const q = ($('#filtroAnalisisGastos').val() || '').trim().toLowerCase();
        if (!q) {
            tabla.clearFilter();
            return;
        }
        tabla.setFilter(function (data) {
            return Object.values(data).some(function (v) {
                return v !== null && v !== undefined && String(v).toLowerCase().includes(q);
            });
        });
    };

    $('#filtroAnalisisGastos').on('input search', aplicarFiltro);

    $('#agPageSize').on('change', function () {
        if (!tabla) return;
        tabla.setPageSize(Number($(this).val()) || 100);
        actualizarInfo();
    });

    const cargarCuentas = (nivel, anio) => {
        if (!nivel) return;
        sicAjaxPost('/ajax-combo-cuentacontable-xnivel-gastos', {
            _token: $('#token').val(),
            nivel: nivel,
            anio: anio || new Date().getFullYear(),
        }, {
            mensaje: 'Cargando cuentas contables...',
            onSuccess: function (r) {
                const opciones = r.options || {};
                ['#cuenta_contable_id', '#cuenta_contable_fin_id'].forEach(function (sel) {
                    const $c = $(sel);
                    $c.empty();
                    $.each(opciones, function (val, text) {
                        $c.append(new Option(text, val, false, false));
                    });
                    $c.trigger('change');
                });
            },
        });
    };

    $('#anio').on('change', function () {
        const anio = $(this).val();
        if (!anio) return;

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
                    $s.trigger('change');
                });
            },
        });

        const nivel = $('#nivel').val();
        if (nivel) cargarCuentas(nivel, anio);
    });

    $('#nivel').on('change', function () {
        cargarCuentas($(this).val(), $('#anio').val());
    });

    $('#btnBuscarAnalisisGastos').on('click', function () {
        const $form = $('#formFiltroAnalisisGastos');
        if (!sicValidarForm($form)) return;

        sicAjaxPost('/ajax-analisis-gastos', {
            _token: $('#token').val(),
            idopcion: $('#idopcion').val(),
            anio: $('#anio').val(),
            periodo_inicio_id: $('#periodo_inicio_id').val(),
            periodo_fin_id: $('#periodo_fin_id').val(),
            cuenta_contable_id: $('#cuenta_contable_id').val(),
            cuenta_contable_fin_id: $('#cuenta_contable_fin_id').val(),
        }, {
            mensaje: 'Consultando análisis de gastos...',
            btn: this,
            onSuccess: function (r) {
                const datos = r.data || [];
                initTabla(buildCols(r.columns || []), datos);
                aplicarFiltro();
                setTimeout(actualizarInfo, 50);
                sicToast('Consulta completada (' + datos.length.toLocaleString('en-US') + ' registros).', 'success');
            },
        });
    });

    $('#btnDescargarExcelAg').on('click', function () {
        const $form = $('#formFiltroAnalisisGastos');
        if (!sicValidarForm($form)) return;
        $form.trigger('submit');
        sicToast('Generando Excel, la descarga iniciará en unos segundos...', 'info');
    });
});
