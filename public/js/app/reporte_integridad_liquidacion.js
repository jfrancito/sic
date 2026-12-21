$(function () {
    const $root = $('#reporte_integridad_liquidacion');
    if (!$root.length) return;

    sicInitSelect2($root);

    const numCol = (title, field) => ({
        title: title,
        field: field,
        hozAlign: 'right',
        cssClass: 'sic-num',
        minWidth: 145,
        formatter: 'money',
        formatterParams: { decimal: '.', thousand: ',', precision: 6 },
        bottomCalc: 'sum',
        bottomCalcParams: { precision: 6 },
        bottomCalcFormatter: 'money',
        bottomCalcFormatterParams: { decimal: '.', thousand: ',', precision: 6 },
    });

    const columns = [
        { title: 'INDICADOR', field: 'INDIC', minWidth: 110 },
        { title: 'FECHA DOCUMENTO', field: 'FEC_DOC', hozAlign: 'center', minWidth: 140 },
        { title: 'TIPO DOCUMENTO', field: 'TIPO_DOC_FORMAL', minWidth: 145 },
        { title: 'NOMBRE CENTRO', field: 'NOM_CENTRO', minWidth: 155 },
        { title: 'NUMERO SERIE', field: 'NRO_SERIE_FORMAL', minWidth: 120 },
        { title: 'NUMERO DOCUMENTO', field: 'NRO_DOC_FORMAL', minWidth: 150 },
        { title: 'PROVEEDOR INTERNO', field: 'TXT_EMPRESA', minWidth: 210 },
        { title: 'PROVEEDOR FACTURADO', field: 'EMPR_DOC_FORMAL', minWidth: 210 },
        { title: 'RUC PROVEEDOR FACTURADO', field: 'NRO_RUC_FORMAL', minWidth: 175 },
        { title: 'MEDIO DE PAGO', field: 'NOM_MEDIO_PAGO', minWidth: 145 },
        { title: 'FECHA DE OPERACIÓN', field: 'FEC_OPERACION', hozAlign: 'center', minWidth: 150 },
        { title: 'CAJA / BANCO', field: 'NOM_CAJA_BANCO', minWidth: 165 },
        { title: 'SERIE NI', field: 'TXT_SERIE_NI', minWidth: 105 },
        { title: 'NUMERO NI', field: 'TXT_NUMERO_NI', minWidth: 120 },
        numCol('CANTIDAD PRODUCTO', 'CAN_PRODUCTO'),
        numCol('PRECIO UNIT. IGV', 'CAN_PRECIO_UNIT_IGV'),
        numCol('TOTAL IMPORTE', 'CAN_IMPORTE'),
        { title: 'NOMBRE PRODUCTO', field: 'TXT_NOMBRE_PRODUCTO', minWidth: 200 },
        { title: 'GLOSA', field: 'TXT_GLOSA', minWidth: 220 },
        { title: 'CÓDIGO DOCUMENTO', field: 'CODIGO', minWidth: 160 },
        { title: 'ESTADO DOCUMENTO', field: 'ESTADO', minWidth: 145 },
        numCol('TOTAL DOCUMENTO', 'TOTAL_DOCUMENTO'),
        numCol('TOTAL ANTICIPO', 'TOTAL_ANTICIPO_DOC'),
        { title: 'CÓDIGO ASIENTO', field: 'COD_ASIENTO', minWidth: 160 },
        numCol('TOTAL ASIENTO', 'TOTAL_ASIENTO'),
        { title: 'PERIODO ASIENTO', field: 'PERIODO_ASIENTO', minWidth: 140 },
        { title: 'FECHA ASIENTO', field: 'FEC_ASIENTO', hozAlign: 'center', minWidth: 135 },
    ];

    const esSinAsiento = (d) => !d.COD_ASIENTO || String(d.COD_ASIENTO).trim() === '';

    let filtroAsiento = 'todos';

    const actualizarContadores = (datos) => {
        const lista = Array.isArray(datos) ? datos : [];
        let sin = 0;
        for (let i = 0; i < lista.length; i++) {
            if (esSinAsiento(lista[i])) sin++;
        }
        const total = lista.length;
        const con = total - sin;
        $('#ilCountTodos').text(total.toLocaleString('en-US'));
        $('#ilCountConAsiento').text(con.toLocaleString('en-US'));
        $('#ilCountSinAsiento').text(sin.toLocaleString('en-US'));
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
        $('#ilTableInfo').text(texto);
    };

    const tabla = sicCrearTabla(document.getElementById('tablaIntegridadLiq'), {
        data: [],
        columns: columns,
        layout: 'fitData',
        renderHorizontal: 'virtual',
        paginationSize: Number($('#ilPageSize').val()) || 100,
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
        const q = ($('#filtroIntegridadLiq').val() || '').trim().toLowerCase();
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

    $('#filtroIntegridadLiq').on('input search', aplicarFiltro);

    $('#ilPageSize').on('change', function () {
        if (!tabla) return;
        tabla.setPageSize(Number($(this).val()) || 100);
        actualizarInfo();
    });

    const consultarLista = (btn) => {
        const $form = $('#formFiltroIntegridadLiq');
        if (!sicValidarForm($form)) return;

        sicAjaxPost('/ajax-lista-reporte-integridad-liquidacion', {
            _token: $('#token').val(),
            idopcion: $('#idopcion').val(),
            fecha_inicio: $('#startDate').val(),
            fecha_fin: $('#endDate').val(),
        }, {
            mensaje: 'Consultando integridad de liquidación...',
            btn: btn || null,
            onSuccess: function (r) {
                const datos = r.data || [];
                actualizarContadores(datos);
                tabla.replaceData(datos);
                aplicarFiltro();
                setTimeout(actualizarInfo, 50);
                sicToast('Consulta completada (' + datos.length.toLocaleString('en-US') + ' registros).', 'success');
            },
        });
    };

    const ejecutarProcesoAsientos = (btn, regenerar) => {
        const $form = $('#formFiltroIntegridadLiq');
        if (!sicValidarForm($form)) return;

        const fechaInicio = $('#startDate').val();
        const fechaFin = $('#endDate').val();

        const config = regenerar
            ? {
                title: 'Regenerar Todos los Asientos',
                text: `¡ATENCIÓN! ¿Está seguro de REGENERAR TODOS los asientos de liquidaciones entre ${fechaInicio} y ${fechaFin}? Esta acción inactivará los asientos previos existentes en este rango y los volverá a crear con las nuevas reglas contables (anticipos, deducciones y estándar).`,
                confirmText: 'Sí, regenerar todos',
                mensajeCarga: 'Regenerando todos los asientos de liquidación...',
            }
            : {
                title: 'Generar Asientos Faltantes',
                text: `¿Está seguro de generar los asientos contables de todas las liquidaciones faltantes entre ${fechaInicio} y ${fechaFin}? Se procesarán automáticamente anticipos, deducciones y liquidaciones estándar.`,
                confirmText: 'Sí, generar faltantes',
                mensajeCarga: 'Generando asientos faltantes de liquidación...',
            };

        sicConfirmar({
            title: config.title,
            text: config.text,
            confirmText: config.confirmText,
        }, function () {
            sicAjaxPost('/ajax-generar-asientos-masivo-liquidacion', {
                _token: $('#token').val(),
                idopcion: $('#idopcion').val(),
                fecha_inicio: fechaInicio,
                fecha_fin: fechaFin,
                regenerar: regenerar ? 1 : 0,
            }, {
                mensaje: config.mensajeCarga,
                btn: btn,
                onSuccess: function (r) {
                    const res = r.resultado || {};
                    const detalle =
                        `Liquidaciones Procesadas: ${res.total_procesados ?? 0}\n` +
                        `- Anticipos: ${res.total_anticipos ?? 0}\n` +
                        `- Deducciones: ${res.total_deducciones ?? 0}\n` +
                        `- Estándar: ${res.total_estandar ?? 0}\n` +
                        `Total Asientos Creados: ${res.total_asientos_creados ?? 0}`;

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: r.message || 'Proceso completado',
                            html: `<pre class="text-start mb-0 small" style="white-space:pre-wrap;">${detalle}</pre>`,
                            confirmButtonText: 'Aceptar',
                        });
                    } else {
                        sicToast(r.message || 'Asientos procesados correctamente.', 'success');
                    }
                    consultarLista(null);
                },
            });
        });
    };

    $('#btnBuscarIntegridadLiq').on('click', function () {
        consultarLista(this);
    });

    $('#btnGenerarAsientosLiq').on('click', function () {
        ejecutarProcesoAsientos(this, false);
    });

    $('#btnRegenerarAsientosLiq').on('click', function () {
        ejecutarProcesoAsientos(this, true);
    });

    $('#btnDescargarExcelIl').on('click', function () {
        const $form = $('#formFiltroIntegridadLiq');
        if (!sicValidarForm($form)) return;
        $form.trigger('submit');
        sicToast('Generando Excel, la descarga iniciará en unos segundos...', 'info');
    });
});
