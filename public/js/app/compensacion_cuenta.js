$(function () {
    const $root = $('#compensacion_cuenta');
    if (!$root.length) return;

    sicInitSelect2($root);

    let tablaOp = null;
    let tablaCont = null;
    let soloPendientesActivo = false;
    const seleccionados = new Set();
    const modalEl = document.getElementById('modalDetalleCompensacion');

    const esc = (v) => $('<div>').text(v === null || v === undefined ? '' : String(v)).html();
    const fmtMonto = (v) => Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const fmtTc = (v) => Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
    const fmtFecha = (v) => {
        if (!v) return '';
        const s = String(v).slice(0, 10);
        const m = s.match(/^(\d{4})-(\d{2})-(\d{2})$/);
        return m ? `${m[3]}/${m[2]}/${m[1]}` : s;
    };

    const validarRangoFechas = (ini, fin) => {
        if (!ini || !fin) {
            sicToast('Seleccione las fechas de inicio y fin.', 'warning');
            return false;
        }
        if (ini > fin) {
            sicToast('La Fecha Inicio no puede ser mayor que la Fecha Fin.', 'warning');
            return false;
        }
        return true;
    };

    const actualizarBtnSoloPendientes = (activo) => {
        soloPendientesActivo = !!activo;
        $('#btnSeleccionarSoloPendientes').html(
            soloPendientesActivo
                ? '<i class="ri-filter-off-line"></i> Quitar Solo Pendientes'
                : '<i class="ri-filter-2-line"></i> Seleccionar Solo Pendientes'
        );
    };

    const actualizarContadorSeleccion = () => {
        const cant = seleccionados.size;
        $('#cantCompSel').text(cant.toLocaleString('en-US'));
        $('#btnGenerarSeleccionados').prop('disabled', cant === 0);
        if (cant === 0 && soloPendientesActivo) {
            actualizarBtnSoloPendientes(false);
        }
    };

    const actualizarInfoCont = () => {
        if (!tablaCont) return;
        const total = tablaCont.getDataCount('all') || 0;
        const hayFiltro = tablaCont.getFilters().length > 0;
        const filtrados = hayFiltro ? (tablaCont.getDataCount('active') || 0) : total;
        const page = tablaCont.getPage() || 1;
        const size = tablaCont.getPageSize() || 25;
        const desde = filtrados === 0 ? 0 : ((page - 1) * size) + 1;
        const hasta = Math.min(page * size, filtrados);
        let texto = `Mostrando ${desde.toLocaleString('en-US')} a ${hasta.toLocaleString('en-US')} de ${filtrados.toLocaleString('en-US')} compensaciones`;
        if (hayFiltro && filtrados < total) {
            texto += ` (filtrado de ${total.toLocaleString('en-US')} registros en total)`;
        }
        $('#ccContTableInfo').text(texto);
    };

    const actualizarInfoOp = () => {
        if (!tablaOp) return;
        const total = tablaOp.getDataCount('all') || 0;
        const hayFiltro = tablaOp.getFilters().length > 0;
        const filtrados = hayFiltro ? (tablaOp.getDataCount('active') || 0) : total;
        const page = tablaOp.getPage() || 1;
        const size = tablaOp.getPageSize() || 25;
        const desde = filtrados === 0 ? 0 : ((page - 1) * size) + 1;
        const hasta = Math.min(page * size, filtrados);
        let texto = `Mostrando ${desde.toLocaleString('en-US')} a ${hasta.toLocaleString('en-US')} de ${filtrados.toLocaleString('en-US')} registros`;
        if (hayFiltro && filtrados < total) {
            texto += ` (filtrado de ${total.toLocaleString('en-US')} registros)`;
        }
        $('#ccOpTableInfo').text(texto);
    };

    const badgeTipoClass = (tipo) => {
        if (tipo === 'ANTICIPO_CLIENTE' || tipo === 'ANTICIPO_PROVEEDOR') return 'sic-comp-badge-primary';
        if (tipo === 'VALE_RENDICION' || tipo === 'NC_PROVEEDOR') return 'sic-comp-badge-info';
        if (tipo === 'NCI_VENTA') return 'sic-comp-badge-success';
        if (tipo === 'PLANILLA_PERSONAL') return 'sic-comp-badge-warning';
        return 'sic-comp-badge-default';
    };

    const columnasContables = [
        {
            title: '',
            field: '_sel',
            headerSort: false,
            hozAlign: 'center',
            vertAlign: 'middle',
            width: 46,
            formatter: function (cell) {
                const d = cell.getRow().getData();
                const cod = d.COD_ASIENTO_ORIGEN || '';
                const checked = seleccionados.has(cod) ? 'checked' : '';
                return `<input type="checkbox" class="form-check-input check-compensacion-item" value="${esc(cod)}" data-estado="${esc(d.ESTADO_ASIENTO_WEB || '')}" ${checked}>`;
            },
        },
        {
            title: 'Fecha',
            field: 'FEC_ASIENTO',
            hozAlign: 'center',
            vertAlign: 'middle',
            minWidth: 115,
            formatter: function (cell) {
                const d = cell.getRow().getData();
                return `<div class="lh-sm">
                    <div class="fw-bold">${esc(fmtFecha(d.FEC_ASIENTO))}</div>
                    <div class="sic-comp-sub">${esc(d.TXT_PERIODO || '')}</div>
                </div>`;
            },
        },
        {
            title: 'Asiento Operativo',
            field: 'NRO_ASIENTO_ORIGEN',
            vertAlign: 'middle',
            minWidth: 150,
            formatter: function (cell) {
                const d = cell.getRow().getData();
                return `<div class="lh-sm">
                    <span class="sic-asiento-tag">${esc(d.NRO_ASIENTO_ORIGEN || '')}</span>
                    <div class="sic-comp-sub mt-1">${esc(d.COD_ASIENTO_ORIGEN || '')}</div>
                </div>`;
            },
        },
        {
            title: 'Tipo Compensación',
            field: 'TXT_TIPO_COMPENSACION',
            hozAlign: 'center',
            vertAlign: 'middle',
            minWidth: 175,
            formatter: function (cell) {
                const d = cell.getRow().getData();
                return `<span class="sic-comp-badge ${badgeTipoClass(d.TIPO_COMPENSACION)}">${esc(d.TXT_TIPO_COMPENSACION || '')}</span>`;
            },
        },
        {
            title: 'Tercero (Titular)',
            field: 'NOM_TERCERO',
            vertAlign: 'middle',
            minWidth: 210,
            formatter: function (cell) {
                const d = cell.getRow().getData();
                const ruc = d.RUC_DNI_TERCERO ? `<div class="sic-comp-sub mt-1"><i class="ri-user-3-fill me-1"></i>${esc(d.RUC_DNI_TERCERO)}</div>` : '';
                return `<div class="lh-sm text-wrap">
                    <div class="fw-bold">${esc(d.NOM_TERCERO || '')}</div>
                    ${ruc}
                </div>`;
            },
        },
        {
            title: 'Cruce de Documentos (Debe vs Haber)',
            field: 'DOC_DEBE_NUMERO',
            vertAlign: 'middle',
            minWidth: 250,
            formatter: function (cell) {
                const d = cell.getRow().getData();
                const docD = d.DOC_DEBE_NUMERO ? `<span class="sic-doc-chip">${esc(d.DOC_DEBE_NUMERO)}</span>` : '';
                const docH = d.DOC_HABER_NUMERO ? `<span class="sic-doc-chip">${esc(d.DOC_HABER_NUMERO)}</span>` : '';
                return `<div class="lh-sm text-wrap small">
                    <div><strong class="text-primary">D:</strong> ${esc(d.DOC_DEBE_TIPO || '')} ${docD}</div>
                    <div class="mt-1"><strong class="text-success">H:</strong> ${esc(d.DOC_HABER_TIPO || '')} ${docH}</div>
                </div>`;
            },
        },
        {
            title: 'Monto S/',
            field: 'TOTAL_COMPENSADO_MN',
            hozAlign: 'right',
            vertAlign: 'middle',
            cssClass: 'sic-num',
            minWidth: 120,
            formatter: function (cell) {
                const d = cell.getRow().getData();
                return `<div class="lh-sm">
                    <div class="fw-bold text-primary">${fmtMonto(d.TOTAL_COMPENSADO_MN)}</div>
                    <div class="sic-comp-sub">${esc(d.TXT_MONEDA || 'SOLES')}</div>
                </div>`;
            },
        },
        {
            title: 'Estado Asiento WEB',
            field: 'ESTADO_ASIENTO_WEB',
            hozAlign: 'center',
            vertAlign: 'middle',
            minWidth: 175,
            formatter: function (cell) {
                const d = cell.getRow().getData();
                if (d.ESTADO_ASIENTO_WEB === 'GENERADO') {
                    return `<div class="lh-sm">
                        <span class="sic-estado-pill sic-estado-ok"><i class="ri-checkbox-circle-fill me-1"></i>${esc(d.NRO_ASIENTO_WEB || 'GENERADO')}</span>
                        <div class="sic-comp-sub text-success mt-1">${esc(d.COD_ASIENTO_WEB || '')}</div>
                    </div>`;
                }
                if (d.ESTADO_ASIENTO_WEB === 'OBSERVADO') {
                    return `<div class="lh-sm">
                        <span class="sic-estado-pill sic-estado-obs">DOC. INTERNO (OBSERVADO)</span>
                        <div class="sic-comp-sub text-warning-emphasis mt-1 fw-semibold">Sin Asiento (Requiere Factura)</div>
                    </div>`;
                }
                return `<span class="sic-estado-pill sic-estado-pend"><i class="ri-error-warning-fill me-1"></i>PENDIENTE</span>`;
            },
        },
        {
            title: 'Acciones',
            field: '_acc',
            headerSort: false,
            hozAlign: 'center',
            vertAlign: 'middle',
            minWidth: 155,
            formatter: function (cell) {
                const d = cell.getRow().getData();
                const cod = esc(d.COD_ASIENTO_ORIGEN || '');
                const nro = esc(d.NRO_ASIENTO_ORIGEN || '');
                const btnVer = `<button type="button" class="sic-row-btn sic-row-btn-view btn-ver-detalle-comp" data-cod="${cod}" title="Ver Detalle"><i class="ri-eye-line"></i></button>`;
                if (d.ESTADO_ASIENTO_WEB === 'OBSERVADO') {
                    return `<div class="d-inline-flex flex-wrap justify-content-center gap-1">
                        ${btnVer}
                        <button type="button" class="sic-row-btn sic-row-btn-obs btn-observado-comp"
                                data-cod="${cod}" data-nro="${nro}"
                                data-tipo="${esc(d.TIPO_COMPENSACION || '')}"
                                data-debe="${esc((d.DOC_DEBE_TIPO || '') + ' ' + (d.DOC_DEBE_NUMERO || ''))}"
                                data-haber="${esc((d.DOC_HABER_TIPO || '') + ' ' + (d.DOC_HABER_NUMERO || ''))}"
                                data-estado-txt="${esc(d.TXT_ESTADO_WEB || '')}">
                            Observado
                        </button>
                    </div>`;
                }
                if (d.ESTADO_ASIENTO_WEB === 'GENERADO') {
                    return `<div class="d-inline-flex flex-wrap justify-content-center gap-1">
                        ${btnVer}
                        <button type="button" class="sic-row-btn sic-row-btn-regen btn-generar-ind-comp" data-cod="${cod}" data-nro="${nro}">
                            <i class="ri-refresh-line"></i> Regenerar
                        </button>
                    </div>`;
                }
                return `<div class="d-inline-flex flex-wrap justify-content-center gap-1">
                    ${btnVer}
                    <button type="button" class="sic-row-btn sic-row-btn-gen btn-generar-ind-comp" data-cod="${cod}" data-nro="${nro}">
                        <i class="ri-play-circle-line"></i> Generar
                    </button>
                </div>`;
            },
        },
    ];

    const abrirDetalle = (cod) => {
        if (!cod) return;

        sicAjaxPost('/ajax-ver-detalle-compensacion', {
            _token: $('#token').val(),
            cod_asiento_origen: cod,
        }, {
            mensaje: 'Cargando detalle de compensación...',
            onSuccess: function (r) {
                const ao = r.asiento_origen || {};
                const aw = r.asiento_web || null;
                const movsOrig = r.movimientos_origen || [];
                const movsWeb = r.movimientos_web || [];

                const esSoles = (ao.COD_CATEGORIA_MONEDA === 'MON0000000000001')
                    || String(ao.TXT_CATEGORIA_MONEDA || '').toUpperCase().includes('SOL');
                const monedaTxt = esSoles ? 'SOLES' : 'DOLARES';
                const monedaCls = esSoles ? 'sic-det-badge-soles' : 'sic-det-badge-dolares';

                const bannerEstado = aw
                    ? `<div class="sic-det-alert sic-det-alert-success">
                           <i class="ri-checkbox-circle-fill me-1"></i>
                           <strong>Asiento Contable WEB Generado:</strong>
                           N° Asiento: <strong>${esc(aw.NRO_ASIENTO || '')}</strong> |
                           Código: <code>${esc(aw.COD_ASIENTO || '')}</code> |
                           Fecha: ${esc(fmtFecha(aw.FEC_ASIENTO))} |
                           Estado: <span class="sic-det-badge-estado">${esc(aw.TXT_CATEGORIA_ESTADO_ASIENTO || '')}</span>
                       </div>`
                    : `<div class="sic-det-alert sic-det-alert-warning">
                           <strong>Pendiente de Generar Asiento Contable:</strong>
                           Esta compensación aún no tiene un asiento registrado en el libro diario de la contabilidad web.
                       </div>`;

                let sumDebeOrig = 0;
                let sumHaberOrig = 0;
                let rowsOrigHtml = '';
                movsOrig.forEach(function (mo) {
                    const debe = Number(mo.CAN_DEBE_MN || 0);
                    const haber = Number(mo.CAN_HABER_MN || 0);
                    sumDebeOrig += debe;
                    sumHaberOrig += haber;
                    const docSerie = mo.NRO_DOCUMENTO
                        ? `<span class="sic-det-doc-pill">${esc(mo.NRO_DOCUMENTO)}</span>`
                        : '';
                    const rucTercero = mo.RUC_TERCERO
                        ? `<div class="text-muted small">${esc(mo.RUC_TERCERO)}</div>`
                        : '';
                    rowsOrigHtml += `<tr>
                        <td class="text-center">${esc(mo.NRO_LINEA || '')}</td>
                        <td class="text-center fw-bold sic-det-cta-op">${esc(mo.TXT_CUENTA_CONTABLE || '')}</td>
                        <td>
                            <div class="fw-bold">${esc(mo.NOM_TIPO_DOC || '')}</div>
                            ${docSerie}
                        </td>
                        <td>
                            <div class="fw-bold">${esc(mo.NOM_TERCERO || '')}</div>
                            ${rucTercero}
                        </td>
                        <td class="sic-det-glosa-cell">${esc(mo.TXT_GLOSA || '')}</td>
                        <td class="text-end fw-bold">${fmtMonto(debe)}</td>
                        <td class="text-end fw-bold">${fmtMonto(haber)}</td>
                    </tr>`;
                });

                let tablaWebHtml = '';
                if (aw && movsWeb.length > 0) {
                    let sumDebeWeb = 0;
                    let sumHaberWeb = 0;
                    let rowsWebHtml = '';
                    movsWeb.forEach(function (mw) {
                        const debe = Number(mw.CAN_DEBE_MN || 0);
                        const haber = Number(mw.CAN_HABER_MN || 0);
                        sumDebeWeb += debe;
                        sumHaberWeb += haber;
                        rowsWebHtml += `<tr>
                            <td class="text-center">${esc(mw.NRO_LINEA || '')}</td>
                            <td class="text-center fw-bold sic-det-cta-web">${esc(mw.TXT_CUENTA_CONTABLE || '')}</td>
                            <td>${esc(mw.NOM_CUENTA || '')}</td>
                            <td class="sic-det-glosa-cell">${esc(mw.TXT_GLOSA || '')}</td>
                            <td class="text-end fw-bold">${fmtMonto(debe)}</td>
                            <td class="text-end fw-bold">${fmtMonto(haber)}</td>
                        </tr>`;
                    });

                    tablaWebHtml = `
                        <div class="mt-4">
                            <h6 class="sic-det-section-title">
                                2. Asiento Contable Diario en WEB (${esc(aw.COD_ASIENTO || '')})
                                <span class="sic-det-count-pill sic-det-count-green">${movsWeb.length} líneas</span>
                            </h6>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover sic-det-table mb-0">
                                    <thead class="sic-det-thead-web">
                                        <tr>
                                            <th class="text-center" style="width: 46px;">N°</th>
                                            <th class="text-center" style="width: 90px;">Cuenta</th>
                                            <th>Descripción Cuenta Contable</th>
                                            <th>Glosa Contable</th>
                                            <th class="text-end" style="width: 115px;">Debe S/</th>
                                            <th class="text-end" style="width: 115px;">Haber S/</th>
                                        </tr>
                                    </thead>
                                    <tbody>${rowsWebHtml}</tbody>
                                    <tfoot class="sic-det-tfoot">
                                        <tr>
                                            <td colspan="4" class="text-end">TOTALES ASIENTO WEB:</td>
                                            <td class="text-end sic-det-tot-haber">S/ ${fmtMonto(sumDebeWeb)}</td>
                                            <td class="text-end sic-det-tot-haber">S/ ${fmtMonto(sumHaberWeb)}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>`;
                }

                const html = `
                    <div class="sic-det-summary-card mb-3">
                        <div class="row g-3 align-items-start">
                            <div class="col-12 col-sm-3">
                                <div class="sic-det-label">Asiento Operativo ERP:</div>
                                <div class="sic-det-val-nro">
                                    <strong>${esc(ao.NRO_ASIENTO || cod)}</strong>
                                    <span class="text-muted fw-normal">(${esc(ao.COD_ASIENTO || cod)})</span>
                                </div>
                            </div>
                            <div class="col-12 col-sm-2">
                                <div class="sic-det-label">Fecha Compensación:</div>
                                <div class="fw-bold text-dark">${esc(fmtFecha(ao.FEC_ASIENTO))}</div>
                            </div>
                            <div class="col-12 col-sm-3">
                                <div class="sic-det-label">Moneda / T. Cambio:</div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="sic-det-badge-moneda ${monedaCls}">${monedaTxt}</span>
                                    <span class="text-muted">(T.C. ${fmtTc(ao.CAN_TIPO_CAMBIO)})</span>
                                </div>
                            </div>
                            <div class="col-12 col-sm-4">
                                <div class="sic-det-label">Glosa Operativa:</div>
                                <div class="sic-det-glosa-head">${esc(ao.TXT_GLOSA || '')}</div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">${bannerEstado}</div>

                    <div>
                        <h6 class="sic-det-section-title">
                            1. Documentos y Cuentas Operativas (ERP / Navasoft)
                            <span class="sic-det-count-pill sic-det-count-blue">${movsOrig.length} líneas</span>
                        </h6>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover sic-det-table mb-0">
                                <thead class="sic-det-thead-op">
                                    <tr>
                                        <th class="text-center" style="width: 46px;">N°</th>
                                        <th class="text-center" style="width: 90px;">Cuenta</th>
                                        <th style="width: 195px;">Documento / Serie</th>
                                        <th style="width: 220px;">Tercero (Titular)</th>
                                        <th>Glosa Movimiento</th>
                                        <th class="text-end" style="width: 115px;">Debe S/</th>
                                        <th class="text-end" style="width: 115px;">Haber S/</th>
                                    </tr>
                                </thead>
                                <tbody>${rowsOrigHtml}</tbody>
                                <tfoot class="sic-det-tfoot">
                                    <tr>
                                        <td colspan="5" class="text-end">TOTALES COMPENSACIÓN:</td>
                                        <td class="text-end sic-det-tot-debe">S/ ${fmtMonto(sumDebeOrig)}</td>
                                        <td class="text-end sic-det-tot-haber">S/ ${fmtMonto(sumHaberOrig)}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    ${tablaWebHtml}`;

                $('#bodyDetalleCompensacion').html(html);
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            },
        });
    };

    const sincronizarCheckboxesVisibles = () => {
        $root.find('.check-compensacion-item').each(function () {
            $(this).prop('checked', seleccionados.has($(this).val()));
        });
    };

    tablaCont = sicCrearTabla(document.getElementById('tablaCompContable'), {
        data: [],
        columns: columnasContables,
        layout: 'fitColumns',
        paginationSize: Number($('#ccContPageSize').val()) || 25,
        paginationSizeSelector: false,
        rowFormatter: function (row) {
            const d = row.getData();
            const el = row.getElement();
            if (d.ESTADO_ASIENTO_WEB === 'PENDIENTE' || d.ESTADO_ASIENTO_WEB === 'OBSERVADO') {
                el.classList.add('sic-row-observada');
            }
            const chk = el.querySelector('.check-compensacion-item');
            if (chk) {
                chk.checked = seleccionados.has(d.COD_ASIENTO_ORIGEN || '');
            }
        },
        onDblClick: (d) => abrirDetalle(d && (d.COD_ASIENTO_ORIGEN || d.COD_ASIENTO)),
    });

    if (tablaCont) {
        tablaCont.on('dataLoaded', () => setTimeout(() => { actualizarInfoCont(); sincronizarCheckboxesVisibles(); }, 0));
        tablaCont.on('dataFiltered', () => setTimeout(() => { actualizarInfoCont(); sincronizarCheckboxesVisibles(); }, 0));
        tablaCont.on('dataSorted', () => setTimeout(sincronizarCheckboxesVisibles, 0));
        tablaCont.on('pageLoaded', () => setTimeout(() => { actualizarInfoCont(); sincronizarCheckboxesVisibles(); }, 0));
        tablaCont.on('renderComplete', () => setTimeout(sincronizarCheckboxesVisibles, 0));
    }
    actualizarInfoCont();

    const buildColsDinamicas = (rawCols) => (rawCols || []).map(function (c) {
        if (c[2] === 'n') {
            return {
                title: c[0],
                field: c[1],
                hozAlign: 'right',
                cssClass: 'sic-num',
                minWidth: 135,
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

    const initTablaOp = (cols, data) => {
        const el = document.getElementById('tablaCompOperativa');
        if (!el) return;
        if (tablaOp) {
            tablaOp.destroy();
            tablaOp = null;
        }
        tablaOp = sicCrearTabla(el, {
            data: data,
            columns: cols.length ? cols : [{ title: 'RESULTADO', field: '_empty' }],
            layout: 'fitData',
            renderHorizontal: 'virtual',
            paginationSize: Number($('#ccOpPageSize').val()) || 25,
            paginationSizeSelector: false,
        });
        if (tablaOp) {
            tablaOp.on('dataLoaded', () => setTimeout(actualizarInfoOp, 0));
            tablaOp.on('dataFiltered', () => setTimeout(actualizarInfoOp, 0));
            tablaOp.on('pageLoaded', () => setTimeout(actualizarInfoOp, 0));
        }
    };

    initTablaOp([], []);

    const filtrar = (t, sel) => {
        if (!t) return;
        const q = ($(sel).val() || '').trim().toLowerCase();
        if (!q) { t.clearFilter(); return; }
        t.setFilter(function (data) {
            return Object.values(data).some((v) => v !== null && v !== undefined && String(v).toLowerCase().includes(q));
        });
    };

    $('#filtroCompCont').on('input search', () => filtrar(tablaCont, '#filtroCompCont'));
    $('#filtroCompOp').on('input search', () => filtrar(tablaOp, '#filtroCompOp'));

    $('#ccContPageSize').on('change', function () {
        if (!tablaCont) return;
        tablaCont.setPageSize(Number($(this).val()) || 25);
        actualizarInfoCont();
    });

    $('#ccOpPageSize').on('change', function () {
        if (!tablaOp) return;
        tablaOp.setPageSize(Number($(this).val()) || 25);
        actualizarInfoOp();
    });

    // Selección individual en la grilla
    $root.on('change', '.check-compensacion-item', function () {
        const cod = $(this).val();
        if ($(this).is(':checked')) seleccionados.add(cod);
        else seleccionados.delete(cod);
        actualizarContadorSeleccion();
    });

    // Seleccionar Todos los Registros (activos/filtrados)
    $('#checkTodosComp').on('change', function () {
        const checked = $(this).is(':checked');
        const rows = tablaCont ? (tablaCont.getData('active') || []) : [];
        rows.forEach((d) => {
            if (!d.COD_ASIENTO_ORIGEN) return;
            if (checked) seleccionados.add(d.COD_ASIENTO_ORIGEN);
            else seleccionados.delete(d.COD_ASIENTO_ORIGEN);
        });
        $root.find('.check-compensacion-item').prop('checked', checked);
        actualizarBtnSoloPendientes(false);
        actualizarContadorSeleccion();
    });

    // Seleccionar / Quitar Solo Pendientes
    $('#btnSeleccionarSoloPendientes').on('click', function () {
        if (soloPendientesActivo) {
            seleccionados.clear();
            $root.find('.check-compensacion-item').prop('checked', false);
            $('#checkTodosComp').prop('checked', false);
            actualizarBtnSoloPendientes(false);
            actualizarContadorSeleccion();
            return;
        }

        seleccionados.clear();
        const rows = tablaCont ? (tablaCont.getData('active') || []) : [];
        rows.forEach((d) => {
            if (d.ESTADO_ASIENTO_WEB === 'PENDIENTE' && d.COD_ASIENTO_ORIGEN) {
                seleccionados.add(d.COD_ASIENTO_ORIGEN);
            }
        });
        $root.find('.check-compensacion-item').each(function () {
            $(this).prop('checked', seleccionados.has($(this).val()));
        });
        $('#checkTodosComp').prop('checked', false);
        actualizarBtnSoloPendientes(seleccionados.size > 0);
        actualizarContadorSeleccion();
    });

    // Acciones por fila
    $root.on('click', '.btn-ver-detalle-comp', function (e) {
        e.stopPropagation();
        abrirDetalle($(this).data('cod'));
    });

    $root.on('click', '.btn-observado-comp', function (e) {
        e.stopPropagation();
        const nro = $(this).data('nro');
        const cod = $(this).data('cod');
        const tipo = $(this).data('tipo');
        const docDebe = $(this).data('debe');
        const docHaber = $(this).data('haber');

        let cuerpoHtml = '';
        if (tipo === 'ANTICIPO_CLIENTE') {
            cuerpoHtml = `La compensación operativa <strong>${esc(nro)}</strong> (${esc(cod)}) tiene amortizado el anticipo contra un <strong>Documento Interno de Venta (${esc(docHaber)})</strong> que <strong>aún no cuenta con Factura o Boleta formal emitida</strong> (o el comprobante formal ya fue amortizado).
                <div class="sic-obs-criterio-box">
                    <strong>Criterio Contable y Tributario:</strong><br>
                    No se genera asiento contable de compensación porque las cuentas <code>1212 / 1221 / 1312 / 1321</code> exigen un <strong>Comprobante de Pago Formal Electrónico</strong> (Factura / Boleta electrónica con estado válido en SUNAT).<br><br>
                    Una vez que el área de Ventas emita la Factura/Boleta definitiva vinculada a la Orden de Venta, el sistema detectará el saldo y generará el asiento contable correspondiente.
                </div>`;
        } else if (tipo === 'VALE_RENDICION') {
            cuerpoHtml = `La rendición de vale <strong>${esc(nro)}</strong> (${esc(cod)}) no cuenta con asientos de provisión de gasto registrados en el Libro Diario WEB.
                <div class="sic-obs-criterio-box">
                    <strong>Criterio Contable:</strong><br>
                    No se genera asiento de compensación porque la rendición del vale (cuenta <code>141301</code>) se compensa contra los pasivos de las provisiones de gasto contabilizadas (cuentas <code>4212 / 4312 / 4699</code>).<br><br>
                    Una vez que se registren y confirmen los comprobantes de gasto de la liquidación en el módulo contable WEB, el sistema podrá generar automáticamente la compensación del vale.
                </div>`;
        } else {
            cuerpoHtml = `La compensación operativa <strong>${esc(nro)}</strong> (${esc(cod)}) tiene amortizado el anticipo contra un <strong>Documento Interno provisional (${esc(docDebe)})</strong>.
                <div class="sic-obs-criterio-box">
                    <strong>Criterio Contable y Tributario:</strong><br>
                    No se genera asiento contable de compensación porque las cuentas <code>4212 / 4221 / 4312 / 4321</code> exigen un <strong>Comprobante de Pago Formal</strong> (Factura, Boleta, Recibo por Honorarios, etc.).<br><br>
                    Una vez que el área de Compras registre el comprobante formal definitivo que canjea al documento interno, el sistema generará el asiento contable correspondiente.
                </div>`;
        }

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: '<i class="ri-error-warning-fill text-warning me-1"></i> Compensación sin Asiento Contable (Observada)',
                html: cuerpoHtml,
                confirmButtonText: 'OK',
                buttonsStyling: false,
                width: 440,
                customClass: {
                    popup: 'sic-swal-comp-warning',
                    confirmButton: 'sic-swal-btn-ok',
                },
            });
        } else {
            sicToast('Compensación observada: requiere comprobante formal.', 'warning');
        }
    });

    const generarIndividual = (cod, nro, btn) => {
        if (!cod) return;

        const ejecutarGeneracion = () => {
            sicAjaxPost('/ajax-generar-asiento-compensacion-individual', {
                _token: $('#token').val(),
                idopcion: $('#idopcion').val(),
                cod_asiento_origen: cod,
            }, {
                mensaje: 'Generando asiento contable...',
                btn: btn || null,
                onSuccess: function (r) {
                    if (modalEl) {
                        const inst = bootstrap.Modal.getInstance(modalEl);
                        if (inst) inst.hide();
                    }
                    sicToast(r.message || 'Asiento generado correctamente.', 'success');
                    buscarContables(null);
                },
            });
        };

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: '<i class="ri-play-circle-line text-warning me-1"></i> Confirmar Generación de Asiento Contable',
                html: `¿Desea generar el asiento contable en <strong>WEB.asientos</strong> para la compensación <strong>${esc(nro || cod)}</strong> (${esc(cod)})?<br><br>
                    <small class="text-muted">Se creará un asiento de tipo DIARIO y sus movimientos con las cuentas contables validadas.</small>`,
                showCancelButton: true,
                confirmButtonText: '<i class="ri-check-line me-1"></i> SÍ, GENERAR ASIENTO',
                cancelButtonText: 'CANCELAR',
                buttonsStyling: false,
                width: 450,
                customClass: {
                    popup: 'sic-swal-comp-warning sic-swal-comp-gen-left',
                    confirmButton: 'sic-swal-btn-warn-confirm',
                    cancelButton: 'sic-swal-btn-ok',
                },
            }).then(function (res) {
                if (res.isConfirmed) {
                    ejecutarGeneracion();
                }
            });
        } else {
            sicConfirmar({
                title: 'Confirmar Generación de Asiento Contable',
                text: `¿Desea generar el asiento contable en WEB.asientos para la compensación ${nro || cod} (${cod})?`,
                confirmText: 'Sí, Generar Asiento',
            }, ejecutarGeneracion);
        }
    };

    $root.on('click', '.btn-generar-ind-comp', function (e) {
        e.stopPropagation();
        generarIndividual($(this).data('cod'), $(this).data('nro'), this);
    });

    const actualizarKpis = (res) => {
        const total = Number(res.TOTAL_COMPENSACIONES || 0);
        const generados = Number(res.TOTAL_GENERADOS || 0);
        const pendientes = Number(res.TOTAL_PENDIENTES || 0);
        const observados = Number(res.TOTAL_OBSERVADOS || 0);
        const pct = total > 0 ? ((generados / total) * 100).toFixed(1) : '0.0';

        $('#kpiTotalComp').text(total.toLocaleString('en-US'));
        $('#kpiMontoTotal').text(`Monto Total: S/ ${fmtMonto(res.MONTO_TOTAL_MN)}`);

        $('#kpiGenerados').text(generados.toLocaleString('en-US'));
        $('#kpiMontoGenerado').text(`${pct}% contabilizados (S/ ${fmtMonto(res.MONTO_GENERADO_MN)})`);

        $('#kpiPendientes').text(pendientes.toLocaleString('en-US'));
        $('#kpiMontoPendiente').text(`Monto Pendiente: S/ ${fmtMonto(res.MONTO_PENDIENTE_MN)}`);

        const $cardPend = $('#kpiCardPendientes');
        $cardPend.toggleClass('sic-kpi-pendientes', pendientes > 0);
        $cardPend.toggleClass('sic-kpi-generados', pendientes === 0);

        $('#kpiObservados').text(observados.toLocaleString('en-US'));
        $('#kpiMontoObservado').text(`Monto Observado: S/ ${fmtMonto(res.MONTO_OBSERVADO_MN)}`);

        $('#cantTodasPendientes').text(pendientes.toLocaleString('en-US'));
        $('#btnGenerarTodasPendientes').toggleClass('d-none', pendientes <= 0);
    };

    const buscarContables = (btn) => {
        const ini = $('#cc_fecha_inicio').val();
        const fin = $('#cc_fecha_fin').val();
        if (!validarRangoFechas(ini, fin)) return;

        const tipo = $('#tipo_compensacion').val() || 'TODOS';
        const estado = $('#estado_asiento').val() || 'TODOS';

        sicAjaxPost('/ajax-buscar-compensaciones-contables', {
            _token: $('#token').val(),
            idopcion: $('#idopcion').val(),
            fecha_inicio: ini,
            fecha_fin: fin,
            tipo_compensacion: tipo,
            estado_asiento: estado,
        }, {
            mensaje: 'Consultando Compensaciones y Asientos Contables...',
            btn: btn || null,
            onSuccess: function (r) {
                const datos = r.data || [];
                const res = r.resumen || {};
                seleccionados.clear();
                $('#checkTodosComp').prop('checked', false);
                actualizarContadorSeleccion();

                $('#cntContable').text(datos.length.toLocaleString('en-US'));
                $('#lblCompEvaluadas').text(`Compensaciones Evaluadas (${datos.length.toLocaleString('en-US')} registros)`);
                $('#lblResumenFiltroComp').text(`Tipo: ${tipo} | Estado: ${estado}`);
                actualizarKpis(res);

                tablaCont.replaceData(datos);
                filtrar(tablaCont, '#filtroCompCont');
                setTimeout(actualizarInfoCont, 50);
                if (btn) {
                    sicToast('Consulta completada (' + datos.length.toLocaleString('en-US') + ' registros).', 'success');
                }
            },
        });
    };

    $('#btnBuscarCompCont').on('click', function () {
        if (!sicValidarForm($('#formCompContable'))) return;
        buscarContables(this);
    });

    $('#btnGenerarSeleccionados').on('click', function () {
        const lista = Array.from(seleccionados);
        if (!lista.length) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: '<i class="ri-error-warning-fill text-warning me-1"></i> Atención',
                    html: 'Por favor seleccione al menos una compensación de la lista.',
                    confirmButtonText: 'OK',
                    buttonsStyling: false,
                    width: 420,
                    customClass: { popup: 'sic-swal-comp-warning', confirmButton: 'sic-swal-btn-ok' },
                });
            }
            return;
        }
        const btn = this;
        const ejecutarLote = () => {
            sicAjaxPost('/ajax-generar-asientos-compensacion-lote', {
                _token: $('#token').val(),
                idopcion: $('#idopcion').val(),
                asientos: JSON.stringify(lista),
                fecha_inicio: $('#cc_fecha_inicio').val(),
                fecha_fin: $('#cc_fecha_fin').val(),
                tipo_compensacion: $('#tipo_compensacion').val(),
            }, {
                mensaje: 'Generando asientos en lote. Por favor espere...',
                btn: btn,
                onSuccess: function (r) {
                    sicToast(r.message || 'Lote finalizado correctamente.', 'success');
                    buscarContables(null);
                },
            });
        };

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: '<i class="ri-flashlight-fill text-warning me-1"></i> Confirmar Generación en Lote',
                html: `¿Está seguro de generar los asientos contables para las <strong>${lista.length}</strong> compensaciones seleccionadas?<br><br>
                    <small class="text-muted">Se crearán las partidas contables en WEB.asientos para cada compensación seleccionada.</small>`,
                showCancelButton: true,
                confirmButtonText: `<i class="ri-check-line me-1"></i> PROCESAR ${lista.length} ASIENTOS`,
                cancelButtonText: 'CANCELAR',
                buttonsStyling: false,
                width: 460,
                customClass: {
                    popup: 'sic-swal-comp-warning sic-swal-comp-gen-left',
                    confirmButton: 'sic-swal-btn-warn-confirm',
                    cancelButton: 'sic-swal-btn-ok',
                },
            }).then(function (res) {
                if (res.isConfirmed) ejecutarLote();
            });
        } else {
            sicConfirmar({
                title: 'Confirmar Generación en Lote',
                text: `¿Está seguro de generar los asientos contables para las ${lista.length} compensaciones seleccionadas?`,
                confirmText: `Procesar ${lista.length} Asientos`,
            }, ejecutarLote);
        }
    });

    $('#btnGenerarTodasPendientes').on('click', function () {
        if (!sicValidarForm($('#formCompContable'))) return;
        const btn = this;
        const fecIni = $('#cc_fecha_inicio').val();
        const fecFin = $('#cc_fecha_fin').val();

        const ejecutarTodas = () => {
            sicAjaxPost('/ajax-generar-asientos-compensacion-lote', {
                _token: $('#token').val(),
                idopcion: $('#idopcion').val(),
                asientos: 'TODOS_PENDIENTES',
                fecha_inicio: fecIni,
                fecha_fin: fecFin,
                tipo_compensacion: $('#tipo_compensacion').val(),
            }, {
                mensaje: 'Procesando todas las compensaciones pendientes...',
                btn: btn,
                onSuccess: function (r) {
                    sicToast(r.message || 'Proceso completado.', 'success');
                    buscarContables(null);
                },
            });
        };

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: '<i class="ri-flashlight-fill text-danger me-1"></i> Generar Todas las Compensaciones Pendientes',
                html: `¿Desea generar automáticamente los asientos contables de <strong>TODAS</strong> las compensaciones pendientes del período filtrado (${esc(fecIni)} al ${esc(fecFin)})?<br><br>
                    <small class="text-muted">El proceso auditará e insertará los asientos contables de forma segura.</small>`,
                showCancelButton: true,
                confirmButtonText: '<i class="ri-check-line me-1"></i> SÍ, GENERAR TODAS',
                cancelButtonText: 'CANCELAR',
                buttonsStyling: false,
                width: 470,
                customClass: {
                    popup: 'sic-swal-comp-danger sic-swal-comp-gen-left',
                    confirmButton: 'sic-swal-btn-danger-confirm',
                    cancelButton: 'sic-swal-btn-ok',
                },
            }).then(function (res) {
                if (res.isConfirmed) ejecutarTodas();
            });
        } else {
            sicConfirmar({
                title: 'Generar Todas las Compensaciones Pendientes',
                text: `¿Desea generar automáticamente los asientos contables de TODAS las compensaciones pendientes del período filtrado (${fecIni} al ${fecFin})?`,
                confirmText: 'Sí, Generar Todas',
            }, ejecutarTodas);
        }
    });

    $('#btnBuscarCompOp').on('click', function () {
        const $form = $('#formCompOperativa');
        if (!sicValidarForm($form)) return;
        const ini = $('#fecha_inicio').val();
        const fin = $('#fecha_fin').val();
        if (!validarRangoFechas(ini, fin)) return;

        sicAjaxPost('/ajax-gestion-compensaciones-cuentas', {
            _token: $('#token').val(),
            idopcion: $('#idopcion').val(),
            fecha_inicio: ini,
            fecha_fin: fin,
        }, {
            mensaje: 'Consultando compensaciones operativas...',
            btn: this,
            onSuccess: function (r) {
                const datos = r.data || [];
                $('#cntOperativa').text(datos.length.toLocaleString('en-US'));
                initTablaOp(buildColsDinamicas(r.columns || []), datos);
                filtrar(tablaOp, '#filtroCompOp');
                setTimeout(actualizarInfoOp, 50);
                sicToast('Consulta completada (' + datos.length.toLocaleString('en-US') + ' registros).', 'success');
            },
        });
    });

    $('#btnExcelCompCont').on('click', function () {
        if (!sicValidarForm($('#formCompContable'))) return;
        if (!validarRangoFechas($('#cc_fecha_inicio').val(), $('#cc_fecha_fin').val())) return;
        $('#formCompContable').trigger('submit');
        sicToast('Generando Excel, la descarga iniciará en unos segundos...', 'info');
    });

    $('#btnExcelCompOp').on('click', function () {
        if (!sicValidarForm($('#formCompOperativa'))) return;
        if (!validarRangoFechas($('#fecha_inicio').val(), $('#fecha_fin').val())) return;
        $('#formCompOperativa').trigger('submit');
        sicToast('Generando Excel, la descarga iniciará en unos segundos...', 'info');
    });

    // Clic en tarjetas KPI para filtrar la tabla por estado
    $('.sic-kpi-card').css('cursor', 'pointer').on('click', function () {
        let estado = 'TODOS';
        if ($(this).find('#kpiPendientes').length) { estado = 'PENDIENTE'; }
        else if ($(this).find('#kpiGenerados').length) { estado = 'GENERADO'; }
        else if ($(this).find('#kpiObservados').length) { estado = 'OBSERVADO'; }
        $('#estado_asiento').val(estado).trigger('change');
        buscarContables(null);
    });

    // Carga inicial automática deshabilitada (el usuario presiona Buscar)
    // buscarContables(null);
});
