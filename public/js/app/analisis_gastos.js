$(function () {
    const $root = $('#analisis_gastos');
    if (!$root.length) return;

    sicInitSelect2($root);

    let tabla = null;

    const moneyFmt = (val) => {
        const n = Number(val || 0);
        return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };

    const buildCols = (periodos, footer) => {
        const footerLabel = footer && footer.NOM_CUENTA ? String(footer.NOM_CUENTA) : 'TOTAL GENERAL';
        const cols = [
            {
                title: 'CUENTA',
                field: 'NRO_CUENTA',
                minWidth: 130,
                bottomCalc: footer ? () => '' : undefined,
            },
            {
                title: 'GLOSA',
                field: 'NOM_CUENTA',
                minWidth: 280,
                bottomCalc: footer ? () => footerLabel : undefined,
            },
        ];

        (periodos || []).forEach(function (p) {
            const key = String(p);
            cols.push({
                title: key,
                field: key,
                hozAlign: 'right',
                cssClass: 'sic-num',
                minWidth: 135,
                formatter: 'money',
                formatterParams: { decimal: '.', thousand: ',', precision: 2 },
                bottomCalc: footer ? () => Number(footer[key] || 0) : undefined,
                bottomCalcFormatter: footer ? (cell) => moneyFmt(cell.getValue()) : undefined,
            });
        });

        cols.push({
            title: 'TOTAL',
            field: 'TOTAL',
            hozAlign: 'right',
            cssClass: 'sic-num',
            minWidth: 145,
            formatter: 'money',
            formatterParams: { decimal: '.', thousand: ',', precision: 2 },
            bottomCalc: footer ? () => Number(footer.TOTAL || 0) : undefined,
            bottomCalcFormatter: footer ? (cell) => moneyFmt(cell.getValue()) : undefined,
        });

        return cols;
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
        $('#agTableInfo').text(texto);
    };

    const initTabla = (periodos, data, footer) => {
        const el = document.getElementById('tablaAnalisisGastos');
        if (!el) return;
        if (tabla) {
            tabla.destroy();
            tabla = null;
        }
        const cols = buildCols(periodos, footer);
        tabla = sicCrearTabla(el, {
            data: data,
            columns: cols,
            layout: (periodos || []).length <= 4 ? 'fitColumns' : 'fitData',
            renderHorizontal: 'virtual',
            paginationSize: Number($('#agPageSize').val()) || 100,
            paginationSizeSelector: false,
            rowFormatter: function (row) {
                const d = row.getData();
                const rowEl = row.getElement();
                if (!d || !rowEl) return;
                if (d.ORDEN_AL === 'A') {
                    rowEl.classList.add('ag-nivel-a');
                } else if (d.ORDEN_AL === 'B') {
                    rowEl.classList.add('ag-nivel-b');
                } else if (d.ORDEN_AL === 'C') {
                    rowEl.classList.add('ag-nivel-c');
                } else if (d.ORDEN_AL === 'D') {
                    rowEl.classList.add('ag-nivel-d');
                }
            },
        });
        tabla.on('dataLoaded', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('dataFiltered', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('pageLoaded', function () { setTimeout(actualizarInfo, 0); });
    };

    initTabla([], [], null);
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

    const validarRangos = () => {
        const $form = $('#formFiltroAnalisisGastos');
        if (!sicValidarForm($form)) return false;

        const cuentaIniText = ($('#cuenta_contable_id option:selected').text() || '').trim();
        const cuentaFinText = ($('#cuenta_contable_fin_id option:selected').text() || '').trim();
        const numIni = parseInt(cuentaIniText.split(/\s+/)[0], 10);
        const numFin = parseInt(cuentaFinText.split(/\s+/)[0], 10);

        if (!isNaN(numIni) && !isNaN(numFin) && numIni > numFin) {
            Swal.fire({
                icon: 'warning',
                title: 'Validación de cuentas',
                text: 'La cuenta de inicio debe ser menor a la cuenta de fin.',
            });
            return false;
        }

        const periodoIniText = ($('#periodo_inicio_id option:selected').text() || '').trim();
        const periodoFinText = ($('#periodo_fin_id option:selected').text() || '').trim();
        const mIni = periodoIniText.match(/\((\d+)\)/);
        const mFin = periodoFinText.match(/\((\d+)\)/);
        if (mIni && mFin && parseInt(mIni[1], 10) > parseInt(mFin[1], 10)) {
            Swal.fire({
                icon: 'warning',
                title: 'Validación de periodos',
                text: 'El periodo inicio debe ser menor al periodo fin.',
            });
            return false;
        }

        return true;
    };

    const cargarCuentas = (nivel, anio) => {
        if (!nivel) {
            ['#cuenta_contable_id', '#cuenta_contable_fin_id'].forEach(function (sel) {
                const $c = $(sel);
                $c.empty().append(new Option('Seleccione cuenta contable', '', true, true)).trigger('change');
            });
            return;
        }
        sicAjaxPost('/ajax-combo-cuentacontable-xnivel-gastos', {
            _token: $('#token').val(),
            nivel: nivel,
            anio: anio || new Date().getFullYear(),
        }, {
            mensaje: 'Cargando cuentas contables...',
            onSuccess: function (r) {
                const opciones = r.options || [];
                ['#cuenta_contable_id', '#cuenta_contable_fin_id'].forEach(function (sel) {
                    const $c = $(sel);
                    $c.empty();
                    if (Array.isArray(opciones)) {
                        opciones.forEach(function (opt) {
                            $c.append(new Option(opt.text, opt.id, false, false));
                        });
                    } else {
                        $.each(opciones, function (val, text) {
                            $c.append(new Option(text, val, false, false));
                        });
                    }
                    $c.val('').trigger('change');
                });
            },
        });
    };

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

        const nivel = $('#nivel').val();
        if (nivel) cargarCuentas(nivel, anio);
    });

    $('#nivel').on('change', function () {
        cargarCuentas($(this).val(), $('#anio').val());
    });

    $('#btnBuscarAnalisisGastos').on('click', function () {
        if (!validarRangos()) return;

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
                initTabla(r.periodos || [], datos, r.footer || null);
                aplicarFiltro();
                setTimeout(actualizarInfo, 50);
                sicToast('Consulta completada (' + datos.length.toLocaleString('en-US') + ' registros).', 'success');
            },
        });
    });

    $('#btnDescargarExcelAg').on('click', function () {
        if (!validarRangos()) return;
        $('#formFiltroAnalisisGastos').trigger('submit');
        sicToast('Generando Excel, la descarga iniciará en unos segundos...', 'info');
    });
});
