$(function () {
    const $root = $('#reporte_contabilidad_operativo');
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
                bottomCalc: 'sum',
                bottomCalcParams: { precision: 2 },
                bottomCalcFormatter: 'money',
                bottomCalcFormatterParams: { decimal: '.', thousand: ',', precision: 2 },
            };
        }
        return { title: c[0], field: c[1], minWidth: 140 };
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
        $('#rcoTableInfo').text(texto);
    };

    const initTabla = (cols, data) => {
        const el = document.getElementById('tablaOperativo');
        if (!el) return;
        if (tabla) {
            tabla.destroy();
            tabla = null;
        }
        tabla = sicCrearTabla(el, {
            data: data,
            columns: cols.length ? cols : [{ title: 'RESULTADO', field: '_empty' }],
            layout: 'fitData',
            renderHorizontal: 'virtual',
            paginationSize: Number($('#rcoPageSize').val()) || 100,
            paginationSizeSelector: false,
        });
        tabla.on('dataLoaded', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('dataFiltered', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('pageLoaded', function () { setTimeout(actualizarInfo, 0); });
    };

    initTabla([], []);
    actualizarInfo();

    const aplicarFiltro = () => {
        if (!tabla) return;
        const q = ($('#filtroOperativo').val() || '').trim().toLowerCase();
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

    $('#filtroOperativo').on('input search', aplicarFiltro);

    $('#rcoPageSize').on('change', function () {
        if (!tabla) return;
        tabla.setPageSize(Number($(this).val()) || 100);
        actualizarInfo();
    });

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
    });

    $('#btnBuscarOperativo').on('click', function () {
        const $form = $('#formFiltroOperativo');
        if (!sicValidarForm($form)) return;

        sicAjaxPost('/ajax-buscar-reportes-contabilidad-operativo', {
            _token: $('#token').val(),
            idopcion: $('#idopcion').val(),
            periodo_inicio_id: $('#periodo_inicio_id').val(),
            periodo_fin_id: $('#periodo_fin_id').val(),
            reporte_id: $('#reporte_id').val(),
        }, {
            mensaje: 'Consultando reporte contabilidad operativo...',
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

    $('#btnDescargarExcelOperativo').on('click', function () {
        const $form = $('#formFiltroOperativo');
        if (!sicValidarForm($form)) return;
        $form.trigger('submit');
        sicToast('Generando Excel, la descarga iniciará en unos segundos...', 'info');
    });
});
