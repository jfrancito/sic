$(function () {
    const $root = $('#movimiento_cuenta');
    if (!$root.length) return;

    sicInitSelect2($root);
    $('#digitos').attr({ min: 2, max: 10, step: 1 });

    let tabla = null;

    const getDecimales = () => {
        const d = parseInt($('#digitos').val(), 10);
        if (isNaN(d) || d < 2) return 2;
        return Math.min(d, 10);
    };

    const crearColumnas = (precision) => {
        const numCol = (title, field) => ({
            title: title,
            field: field,
            hozAlign: 'right',
            cssClass: 'sic-num',
            minWidth: 145,
            formatter: 'money',
            formatterParams: { decimal: '.', thousand: ',', precision: precision },
            bottomCalc: 'sum',
            bottomCalcParams: { precision: precision },
            bottomCalcFormatter: 'money',
            bottomCalcFormatterParams: { decimal: '.', thousand: ',', precision: precision },
        });

        return [
            { title: 'ID', field: 'ID', hozAlign: 'center', width: 70 },
            { title: 'FECHA EMISIÓN', field: 'FECHA_EMISION', minWidth: 125 },
            { title: 'FECHA VENCIMIENTO', field: 'FECHA_VENCIMIENTO', minWidth: 145 },
            { title: 'FECHA PAGO', field: 'FECHA_PAGO', minWidth: 120 },
            { title: 'CÓDIGO DE ASIENTO', field: 'COD_ASIENTO', minWidth: 160 },
            { title: 'NÚMERO DE REGISTRO', field: 'NUMERO_ASIENTO', minWidth: 145 },
            { title: 'CUENTA', field: 'CUENTA_CONTABLE', minWidth: 120 },
            { title: 'TIPO DOCUMENTO', field: 'COD_SUNAT_DOCUMENTO', minWidth: 135 },
            { title: 'NÚMERO DE DOCUMENTO', field: 'SERIE_NUMERO', minWidth: 165 },
            { title: 'RAZÓN SOCIAL', field: 'NOMBRE_EMPRESA', minWidth: 230 },
            { title: 'RUC', field: 'NUMERO_DOCUMENTO', minWidth: 125 },
            { title: 'GLOSA', field: 'GLOSA', minWidth: 240 },
            numCol('DEBE SOLES', 'DEBE_SOLES'),
            numCol('HABER SOLES', 'HABER_SOLES'),
            numCol('DEBE DÓLARES', 'DEBE_DOLARES'),
            numCol('HABER DÓLARES', 'HABER_DOLARES'),
            { title: 'CUENTA IMPUTABLE', field: 'CUENTA_IMPUTABLE', minWidth: 155 },
            { title: 'CUENTA PUENTE', field: 'CUENTA_PUENTE', minWidth: 140 },
            { title: 'MONEDA', field: 'MONEDA', minWidth: 100 },
        ];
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
        $('#mcTableInfo').text(texto);
    };

    const initTabla = (data, precision) => {
        const el = document.getElementById('tablaMovimientoCuenta');
        if (!el) return;
        if (tabla) {
            tabla.destroy();
            tabla = null;
        }
        tabla = sicCrearTabla(el, {
            data: data,
            columns: crearColumnas(precision),
            layout: 'fitData',
            renderHorizontal: 'virtual',
            paginationSize: Number($('#mcPageSize').val()) || 100,
            paginationSizeSelector: false,
        });
        tabla.on('dataLoaded', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('dataFiltered', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('pageLoaded', function () { setTimeout(actualizarInfo, 0); });
    };

    initTabla([], getDecimales());
    actualizarInfo();

    const aplicarFiltro = () => {
        if (!tabla) return;
        const q = ($('#filtroMovimientoCuenta').val() || '').trim().toLowerCase();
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

    $('#filtroMovimientoCuenta').on('input search', aplicarFiltro);

    $('#mcPageSize').on('change', function () {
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
                    $s.trigger('change');
                });
            },
        });

        const nivel = $('#nivel').val();
        if (nivel) {
            cargarCuentasPorNivel(nivel, anio);
        }
    });

    const cargarCuentasPorNivel = (nivel, anio) => {
        sicAjaxPost('/ajax-combo-cuentacontable-xnivel', {
            _token: $('#token').val(),
            nivel: nivel,
            anio: anio || new Date().getFullYear(),
        }, {
            mensaje: 'Cargando cuentas contables...',
            onSuccess: function (r) {
                const opciones = r.options || {};
                const $c = $('#cuenta_contable_id');
                $c.empty();
                $.each(opciones, function (val, text) {
                    $c.append(new Option(text, val, false, false));
                });
                $c.trigger('change');
            },
        });
    };

    $('#nivel').on('change', function () {
        const nivel = $(this).val();
        if (!nivel) return;
        cargarCuentasPorNivel(nivel, $('#anio').val());
    });

    $('#btnBuscarMovimientoCuenta').on('click', function () {
        const $form = $('#formFiltroMovimientoCuenta');
        if (!sicValidarForm($form)) return;

        const digitos = parseInt($('#digitos').val(), 10);
        if (isNaN(digitos) || digitos < 2 || digitos > 10) {
            sicToast('La cantidad de decimales debe estar entre 2 y 10.', 'warning');
            return;
        }

        sicAjaxPost('/ajax-movimiento-cuenta', {
            _token: $('#token').val(),
            idopcion: $('#idopcion').val(),
            anio: $('#anio').val(),
            fecha_inicio: $('#periodo_inicio_id').val(),
            fecha_fin: $('#periodo_fin_id').val(),
            nro_cuenta: $('#cuenta_contable_id').val(),
            decimales: digitos,
        }, {
            mensaje: 'Consultando movimientos de cuenta...',
            btn: this,
            onSuccess: function (r) {
                const datos = r.data || [];
                initTabla(datos, digitos);
                aplicarFiltro();
                setTimeout(actualizarInfo, 50);
                sicToast('Consulta completada (' + datos.length.toLocaleString('en-US') + ' registros).', 'success');
            },
        });
    });

    $('#btnDescargarExcelMc').on('click', function () {
        const $form = $('#formFiltroMovimientoCuenta');
        if (!sicValidarForm($form)) return;

        const digitos = parseInt($('#digitos').val(), 10);
        if (isNaN(digitos) || digitos < 2 || digitos > 10) {
            sicToast('La cantidad de decimales debe estar entre 2 y 10.', 'warning');
            return;
        }

        $form.trigger('submit');
        sicToast('Generando Excel, la descarga iniciará en unos segundos...', 'info');
    });
});
