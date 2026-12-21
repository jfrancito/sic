$(function () {
    const $root = $('#compensacion_cuenta');
    if (!$root.length) return;

    sicInitSelect2($root);

    let tablaOp = null;
    let tablaCont = null;
    let codAsientoSeleccionado = '';
    const seleccionados = new Set();
    const modalEl = document.getElementById('modalDetalleCompensacion');

    const esc = (v) => $('<div>').text(v === null || v === undefined ? '' : String(v)).html();
    const fmtMonto = (v) => Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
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

    const actualizarContadorSeleccion = () => {
        const cant = seleccionados.size;
        $('#cantCompSel').text(cant.toLocaleString('en-US'));
        $('#btnGenerarSeleccionados').prop('disabled', cant === 0);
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
        codAsientoSeleccionado = cod;

        sicAjaxPost('/ajax-ver-detalle-compensacion', {
            _token: $('#token').val(),
            cod_asiento_origen: cod,
        }, {
            mensaje: 'Cargando detalle de compensación...',
            onSuccess: function (r) {
                $('#lblCodAsientoOrigen').text(cod);
                const ao = r.asiento_origen || {};
                const aw = r.asiento_web || null;
                const movsOrig = r.movimientos_origen || [];
                const movsWeb = r.movimientos_web || [];

                const renderTablaMov = (rows, esWeb) => {
                    if (!rows.length) return '<p class="text-muted small mb-0">Sin movimientos registrados.</p>';
                    let html = '<div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead><tr>'
                        + '<th>#</th><th>Cuenta</th><th>Glosa</th><th class="text-end">Debe MN</th><th class="text-end">Haber MN</th>'
                        + '<th>' + (esWeb ? 'Doc. Ref' : 'Documento / Tercero') + '</th></tr></thead><tbody>';
                    rows.forEach(function (m) {
                        const ref = esWeb
                            ? (m.DOCUMENTO_REF || '')
                            : [m.NOM_TIPO_DOC, m.NRO_DOCUMENTO, m.NOM_TERCERO].filter(Boolean).join(' - ');
                        html += `<tr>
                            <td>${esc(m.NRO_LINEA || '')}</td>
                            <td>${esc(m.TXT_CUENTA_CONTABLE || '')} ${m.NOM_CUENTA ? '- ' + esc(m.NOM_CUENTA) : ''}</td>
                            <td>${esc(m.TXT_GLOSA || '')}</td>
                            <td class="text-end">${fmtMonto(m.CAN_DEBE_MN)}</td>
                            <td class="text-end">${fmtMonto(m.CAN_HABER_MN)}</td>
                            <td>${esc(ref)}</td>
                        </tr>`;
                    });
                    html += '</tbody></table></div>';
                    return html;
                };

                const html = `
                    <div class="sic-form-section mb-3">
                        <div class="sic-form-section-head">
                            <h6 class="sic-form-section-title">Asiento Operativo Origen (${esc(ao.NRO_ASIENTO || cod)}) — ${esc(fmtFecha(ao.FEC_ASIENTO))}</h6>
                        </div>
                        <p class="small mb-2"><strong>Glosa:</strong> ${esc(ao.TXT_GLOSA || '-')}</p>
                        ${renderTablaMov(movsOrig, false)}
                    </div>
                    <div class="sic-form-section">
                        <div class="sic-form-section-head">
                            <h6 class="sic-form-section-title">Asiento Contable WEB ${aw ? '(' + esc(aw.NRO_ASIENTO || aw.COD_ASIENTO) + ')' : '(No generado)'}</h6>
                        </div>
                        ${renderTablaMov(movsWeb, true)}
                    </div>`;

                $('#bodyDetalleCompensacion').html(html);
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            },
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
            if (d.ESTADO_ASIENTO_WEB === 'PENDIENTE' || d.ESTADO_ASIENTO_WEB === 'OBSERVADO') {
                row.getElement().classList.add('sic-row-observada');
            }
        },
        onDblClick: (d) => abrirDetalle(d && (d.COD_ASIENTO_ORIGEN || d.COD_ASIENTO)),
    });

    if (tablaCont) {
        tablaCont.on('dataLoaded', () => setTimeout(actualizarInfoCont, 0));
        tablaCont.on('dataFiltered', () => setTimeout(actualizarInfoCont, 0));
        tablaCont.on('pageLoaded', () => setTimeout(actualizarInfoCont, 0));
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
        actualizarContadorSeleccion();
    });

    // Seleccionar Solo Pendientes
    $('#btnSeleccionarSoloPendientes').on('click', function () {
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
        const txtEstado = $(this).data('estado-txt');

        let html = '';
        if (tipo === 'ANTICIPO_CLIENTE') {
            html = `La compensación operativa <strong>${esc(nro)}</strong> (${esc(cod)}) tiene amortizado el anticipo contra un <strong>Documento Interno de Venta (${esc(docHaber)})</strong> que aún no cuenta con Factura o Boleta formal emitida.`;
        } else {
            html = `La compensación operativa <strong>${esc(nro)}</strong> (${esc(cod)}) involucra un documento interno u observado.<br><br>`
                + `<strong>Debe:</strong> ${esc(docDebe)}<br><strong>Haber:</strong> ${esc(docHaber)}<br>`
                + (txtEstado ? `<br><span class="text-warning-emphasis">${esc(txtEstado)}</span>` : '');
        }
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'warning', title: 'Compensación Observada (Sin Asiento)', html: html, confirmButtonText: 'Entendido' });
        } else {
            sicToast('Compensación observada: requiere comprobante formal.', 'warning');
        }
    });

    const generarIndividual = (cod, nro, btn) => {
        if (!cod) return;
        sicConfirmar({
            title: 'Generar / Regenerar Asiento WEB',
            text: `¿Desea generar o regenerar el asiento contable WEB para la compensación ${nro || cod}?`,
            confirmText: 'Sí, generar',
        }, function () {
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
        });
    };

    $root.on('click', '.btn-generar-ind-comp', function (e) {
        e.stopPropagation();
        generarIndividual($(this).data('cod'), $(this).data('nro'), this);
    });

    $('#btnGenerarIndividualModal').on('click', function () {
        generarIndividual(codAsientoSeleccionado, codAsientoSeleccionado, this);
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
        if (!lista.length) return;
        const btn = this;
        sicConfirmar({
            title: 'Generar Asientos Seleccionados',
            text: `¿Desea generar / regenerar los ${lista.length} asientos contables seleccionados?`,
            confirmText: 'Sí, generar seleccionados',
        }, function () {
            sicAjaxPost('/ajax-generar-asientos-compensacion-lote', {
                _token: $('#token').val(),
                idopcion: $('#idopcion').val(),
                asientos: JSON.stringify(lista),
                fecha_inicio: $('#cc_fecha_inicio').val(),
                fecha_fin: $('#cc_fecha_fin').val(),
                tipo_compensacion: $('#tipo_compensacion').val(),
            }, {
                mensaje: 'Generando asientos seleccionados...',
                btn: btn,
                onSuccess: function (r) {
                    sicToast(r.message || 'Proceso completado.', 'success');
                    buscarContables(null);
                },
            });
        });
    });

    $('#btnGenerarTodasPendientes').on('click', function () {
        if (!sicValidarForm($('#formCompContable'))) return;
        const btn = this;
        sicConfirmar({
            title: 'Generar Todas las Pendientes',
            text: '¿Desea generar todos los asientos contables de compensación pendientes para el período filtrado?',
            confirmText: 'Sí, generar todas',
        }, function () {
            sicAjaxPost('/ajax-generar-asientos-compensacion-lote', {
                _token: $('#token').val(),
                idopcion: $('#idopcion').val(),
                asientos: 'TODOS_PENDIENTES',
                fecha_inicio: $('#cc_fecha_inicio').val(),
                fecha_fin: $('#cc_fecha_fin').val(),
                tipo_compensacion: $('#tipo_compensacion').val(),
            }, {
                mensaje: 'Generando todas las compensaciones pendientes...',
                btn: btn,
                onSuccess: function (r) {
                    sicToast(r.message || 'Proceso completado.', 'success');
                    buscarContables(null);
                },
            });
        });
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

    // Carga inicial automática (igual que en el SIC actual)
    buscarContables(null);
});
