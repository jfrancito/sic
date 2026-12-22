$(function () {
    const $root = $('#reporte_integridad_ventas');
    if (!$root.length) return;

    sicInitSelect2($root);

    const numCol = (title, field) => ({
        title: title,
        field: field,
        hozAlign: 'right',
        cssClass: 'sic-num',
        minWidth: 140,
        formatter: 'money',
        formatterParams: { decimal: '.', thousand: ',', precision: 6 },
        bottomCalc: 'sum',
        bottomCalcParams: { precision: 6 },
        bottomCalcFormatter: 'money',
        bottomCalcFormatterParams: { decimal: '.', thousand: ',', precision: 6 },
    });

    const columns = [
        { title: 'CÓDIGO ORDEN VENTA', field: 'COD_ORDEN', minWidth: 165 },
        { title: 'FECHA ORDEN VENTA', field: 'FEC_ORDEN', hozAlign: 'center', minWidth: 145 },
        { title: 'TIPO ORDEN VENTA', field: 'TXT_CATEGORIA_TIPO_ORDEN', minWidth: 155 },
        { title: 'ESTADO ORDEN VENTA', field: 'TXT_CATEGORIA_ESTADO_ORDEN', minWidth: 155 },
        { title: 'NOMBRE CENTRO', field: 'NOM_CENTRO', minWidth: 155 },
        { title: 'CLIENTE', field: 'TXT_EMPR_CLIENTE', minWidth: 230 },
        numCol('SUB TOTAL', 'CAN_SUB_TOTAL'),
        numCol('IMPUESTO VENTA', 'CAN_IMPUESTO_VTA'),
        numCol('TOTAL', 'CAN_TOTAL'),
        { title: 'FACTURAS', field: 'FACTURA', minWidth: 160 },
        { title: 'FACTURAS SIC', field: 'FACTURA_META', minWidth: 160 },
        { title: 'BOLETAS', field: 'BOLETAS', minWidth: 160 },
        { title: 'BOLETAS SIC', field: 'BOLETAS_META', minWidth: 160 },
    ];

    const contarPartes = (v) => String(v || '').split(',,').length;
    const esSinAsiento = (d) =>
        contarPartes(d.FACTURA) > contarPartes(d.FACTURA_META) ||
        contarPartes(d.BOLETAS) > contarPartes(d.BOLETAS_META);

    let filtroAsiento = 'todos';

    const actualizarContadores = (datos) => {
        const lista = Array.isArray(datos) ? datos : [];
        let sin = 0;
        for (let i = 0; i < lista.length; i++) {
            if (esSinAsiento(lista[i])) sin++;
        }
        const total = lista.length;
        const con = total - sin;
        $('#ivCountTodos').text(total.toLocaleString('en-US'));
        $('#ivCountConAsiento').text(con.toLocaleString('en-US'));
        $('#ivCountSinAsiento').text(sin.toLocaleString('en-US'));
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
        $('#ivTableInfo').text(texto);
    };

    const tabla = sicCrearTabla(document.getElementById('tablaIntegridadVentas'), {
        data: [],
        columns: columns,
        layout: 'fitData',
        renderHorizontal: 'virtual',
        paginationSize: Number($('#ivPageSize').val()) || 100,
        paginationSizeSelector: false,
        rowFormatter: function (row) {
            const d = row.getData();
            if (esSinAsiento(d)) {
                row.getElement().style.backgroundColor = '#fde2e2';
                row.getElement().style.color = '#7f1d1d';
            }
        },
    });

    if (tabla) {
        tabla.on('dataLoaded', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('dataFiltered', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('pageLoaded', function () { setTimeout(actualizarInfo, 0); });
    }
    actualizarInfo();

    const aplicarFiltro = () => {
        if (!tabla) return;
        const q = ($('#filtroIntegridadVentas').val() || '').trim().toLowerCase();
        if (!q && filtroAsiento === 'todos') {
            tabla.clearFilter();
            return;
        }
        tabla.setFilter(function (data) {
            if (filtroAsiento === 'sin' && !esSinAsiento(data)) return false;
            if (filtroAsiento === 'con' && esSinAsiento(data)) return false;
            if (!q) return true;
            return Object.values(data).some(function (v) {
                return v !== null && v !== undefined && String(v).toLowerCase().includes(q);
            });
        });
    };

    $root.on('click', '.sic-asiento-pill', function () {
        const valor = $(this).data('asiento');
        if (valor !== 'todos' && filtroAsiento === valor) {
            filtroAsiento = 'todos';
        } else {
            filtroAsiento = valor;
        }
        $root.find('.sic-asiento-pill').removeClass('active');
        $root.find(`.sic-asiento-pill[data-asiento="${filtroAsiento}"]`).addClass('active');
        aplicarFiltro();
        setTimeout(actualizarInfo, 0);
    });

    $('#filtroIntegridadVentas').on('input search', aplicarFiltro);

    $('#ivPageSize').on('change', function () {
        if (!tabla) return;
        tabla.setPageSize(Number($(this).val()) || 100);
        actualizarInfo();
    });

    $('#btnBuscarIntegridadVentas').on('click', function () {
        const $form = $('#formFiltroIntegridadVentas');
        if (!sicValidarForm($form)) return;

        sicAjaxPost('/ajax-lista-reporte-integridad-ventas', {
            _token: $('#token').val(),
            idopcion: $('#idopcion').val(),
            fecha_inicio: $('#startDate').val(),
            fecha_fin: $('#endDate').val(),
        }, {
            mensaje: 'Consultando integridad de ventas...',
            btn: this,
            onSuccess: function (r) {
                const datos = r.data || [];
                actualizarContadores(datos);
                tabla.replaceData(datos);
                aplicarFiltro();
                setTimeout(actualizarInfo, 50);
                sicToast('Consulta completada (' + datos.length.toLocaleString('en-US') + ' registros).', 'success');
            },
        });
    });

    $('#btnDescargarExcelIv').on('click', function () {
        const $form = $('#formFiltroIntegridadVentas');
        if (!sicValidarForm($form)) return;
        $form.trigger('submit');
        sicToast('Generando Excel, la descarga iniciará en unos segundos...', 'info');
    });
});
