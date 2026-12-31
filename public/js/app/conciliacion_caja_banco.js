$(function () {
    'use strict';

    const $raiz = $('#conciliacion_caja_banco');
    if (!$raiz.length) return;

    function token() { return $('#token').val(); }
    function idopcion() { return $('#idopcion').val(); }
    function modoActual() { return $('#tipo_vista').val() || 'operativo_vs_contable'; }

    sicInitSelect2($raiz);

    // Datos en memoria para filtrado instantáneo entre sub-pestañas
    let datosOperativo = [];
    let datosContable = [];
    let filtroOpActual = 'todos';
    let filtroCtbActual = 'todos';
    let filtroDiagActual = 'todos';
    let diagnosticosMap = {};
    let diagnosticoEjecutado = false;
    const seleccionadosOp = new Set();
    let ultimaOperacionAbierta = null;

    function esFilaSeleccionable(d) {
        return !!(d && d.COD_OPERACION && d.TIPO !== 'SINICIAL' && d.TIPO !== 'ASIENTO_SIN_OP' && (d._cat === 'no_concuerda' || d._cat === 'sin_asiento'));
    }

    function actualizarControlesSeleccionOp() {
        const cant = seleccionadosOp.size;
        $('#cntSeleccionadasOp').text(cant + (cant === 1 ? ' seleccionada' : ' seleccionadas'));
        $('.btn-accion-masiva-op').prop('disabled', cant === 0);
    }

    function num(v) {
        const n = parseFloat(v || 0);
        return isNaN(n) ? 0 : n;
    }

    function fmt4(v) {
        return num(v).toLocaleString('en-US', { minimumFractionDigits: 4, maximumFractionDigits: 4 });
    }

    function fmt2(v) {
        return num(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    const fmtCell4 = function (cell) {
        const v = cell.getValue();
        return v === null || v === undefined || v === '' ? '' : fmt4(v);
    };

    const fmtSaldoRojo = function (cell) {
        const v = num(cell.getValue());
        const txt = fmt4(v);
        return Math.abs(v) > 0.0001
            ? '<span class="text-danger fw-bold">' + txt + '</span>'
            : txt;
    };

    // =========================================================================
    // Tabla Modo 1: Operativo vs Contable (13 columnas exactas de meta)
    // =========================================================================
    const tablaOp = sicCrearTabla(document.getElementById('tablaModoOperativo'), {
        data: [],
        pagination: false,
        placeholder: 'Pulse Buscar para consultar Operativo vs Contable.',
        rowFormatter: function (row) {
            if (row.getData().TIPO === 'SINICIAL') {
                row.getElement().classList.add('sic-fila-apertura');
            }
        },
        columns: [
            {
                title: '',
                field: '_sel',
                width: 42,
                hozAlign: 'center',
                headerSort: false,
                frozen: true,
                formatter: function (cell) {
                    const d = cell.getRow().getData();
                    if (!esFilaSeleccionable(d)) return '';
                    const checked = seleccionadosOp.has(d.COD_OPERACION) ? ' checked' : '';
                    return '<input type="checkbox" class="form-check-input chk-sel-op" data-op="' + d.COD_OPERACION + '"' + checked + '>';
                },
                cellClick: function (e, cell) {
                    const d = cell.getRow().getData();
                    if (!esFilaSeleccionable(d)) return;
                    if (!$(e.target).hasClass('chk-sel-op')) {
                        if (seleccionadosOp.has(d.COD_OPERACION)) seleccionadosOp.delete(d.COD_OPERACION);
                        else seleccionadosOp.add(d.COD_OPERACION);
                        cell.getRow().reformat();
                        actualizarControlesSeleccionOp();
                    }
                }
            },
            { title: '#', field: '_idx', width: 55, hozAlign: 'center', frozen: true },
            { title: 'Moneda', field: 'TXT_CATEGORIA_MONEDA', width: 95, hozAlign: 'center', headerFilter: 'input' },
            { title: 'Cód. Banco', field: 'COD_CAJA_BANCO', width: 135, headerFilter: 'input' },
            { title: 'Nombre Banco / Caja', field: 'TXT_BANCO', minWidth: 180, headerFilter: 'input' },
            { title: 'Cuenta / Ref.', field: 'TXT_REFERENCIA', width: 115, headerFilter: 'input' },
            { title: 'Glosa / Concepto', field: '_GLOSA', minWidth: 220, headerFilter: 'input' },
            {
                title: 'Cod. Operación',
                field: 'COD_OPERACION',
                minWidth: 185,
                headerFilter: 'input',
                bottomCalc: function () { return 'TOTALES:'; },
                bottomCalcFormatter: function (cell) {
                    return '<div class="text-end fw-bold text-dark">' + cell.getValue() + '</div>';
                },
                formatter: function (cell) {
                    const d = cell.getRow().getData();
                    return '<span class="badge ' + d._badgeClass + ' me-1">' + d._estadoLabel + '</span> ' + (d.COD_OPERACION || '');
                }
            },
            {
                title: 'Diagnóstico / Acción',
                field: '_diag_label',
                minWidth: 205,
                headerFilter: 'input',
                formatter: function (cell) {
                    const d = cell.getRow().getData();
                    if (!d._diag_label) return '<span class="text-muted small">—</span>';
                    const titleAttr = d._diag_detalle ? ' title="' + String(d._diag_detalle).replace(/"/g, '&quot;') + '"' : '';
                    return '<span class="badge ' + (d._diag_badge || 'bg-secondary') + '"' + titleAttr + '>' + d._diag_label + '</span>';
                }
            },
            { title: 'Ingreso Op', field: 'CAN_INGRESO', width: 145, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4, bottomCalc: 'sum', bottomCalcFormatter: fmtCell4 },
            { title: 'Egreso Op', field: 'CAN_EGRESO', width: 145, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4, bottomCalc: 'sum', bottomCalcFormatter: fmtCell4 },
            { title: 'Ingreso Ast', field: 'ingreso', width: 145, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4, bottomCalc: 'sum', bottomCalcFormatter: fmtCell4 },
            { title: 'Egreso Ast', field: 'egreso', width: 145, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4, bottomCalc: 'sum', bottomCalcFormatter: fmtCell4 },
            { title: 'Saldo Ingreso', field: 'saldo_i', width: 145, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtSaldoRojo, bottomCalc: 'sum', bottomCalcFormatter: fmtCell4 },
            { title: 'Saldo Egreso', field: 'saldo_e', width: 145, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtSaldoRojo, bottomCalc: 'sum', bottomCalcFormatter: fmtCell4 }
        ],
        onDblClick: function (d) {
            if (d.TIPO !== 'SINICIAL' && d.COD_OPERACION) {
                abrirDetalleOperacion(d.COD_OPERACION);
            }
        }
    });

    function sincronizarScrollFooter(tablaInst, $footerEl) {
        const holder = tablaInst.element.querySelector('.tabulator-tableholder');
        const track = $footerEl.find('.sic-footer-scroll-track')[0];
        if (holder && track) {
            track.style.transform = 'translateX(-' + holder.scrollLeft + 'px)';
        }
    }

    function enlazarScrollFooter(tablaInst, $footerEl) {
        const holder = tablaInst.element.querySelector('.tabulator-tableholder');
        if (holder && !holder.dataset.footerBound) {
            holder.dataset.footerBound = '1';
            holder.addEventListener('scroll', function () {
                sincronizarScrollFooter(tablaInst, $footerEl);
            });
        }
    }

    function anchoColumna(tablaInst, field) {
        const col = tablaInst.getColumn(field);
        return col ? col.getWidth() : 145;
    }

    function actualizarFooterOperativo(rows) {
        const $footer = $('#footerTotalesOperativo');
        if (!rows || !rows.length) {
            $footer.addClass('d-none').empty();
            return;
        }
        const ingOp = rows.reduce((a, x) => a + num(x.CAN_INGRESO), 0);
        const egrOp = rows.reduce((a, x) => a + num(x.CAN_EGRESO), 0);
        const ingAst = rows.reduce((a, x) => a + num(x.ingreso), 0);
        const egrAst = rows.reduce((a, x) => a + num(x.egreso), 0);
        const netoOp = ingOp - egrOp;
        const netoAst = ingAst - egrAst;
        const dif = netoOp - netoAst;
        const difClass = Math.abs(dif) < 0.01 ? 'text-success' : 'text-danger';

        const colsIzq = ['_sel', '_idx', 'TXT_CATEGORIA_MONEDA', 'COD_CAJA_BANCO', 'TXT_BANCO', 'TXT_REFERENCIA', '_GLOSA', 'COD_OPERACION', '_diag_label'];
        const wIzq = colsIzq.reduce((sum, f) => sum + anchoColumna(tablaOp, f), 0);
        const wOp = anchoColumna(tablaOp, 'CAN_INGRESO') + anchoColumna(tablaOp, 'CAN_EGRESO');
        const wAst = anchoColumna(tablaOp, 'ingreso') + anchoColumna(tablaOp, 'egreso');
        const wDif = anchoColumna(tablaOp, 'saldo_i') + anchoColumna(tablaOp, 'saldo_e');

        $footer.removeClass('d-none').html(
            '<div class="sic-footer-scroll-track">' +
                '<div class="sic-footer-cell sic-footer-cell-label" style="width:' + wIzq + 'px">RESTAS Y DIFERENCIA NETOS:</div>' +
                '<div class="sic-footer-cell sic-footer-cell-center" style="width:' + wOp + 'px">Neto Op: ' + fmt4(netoOp) + '</div>' +
                '<div class="sic-footer-cell sic-footer-cell-center" style="width:' + wAst + 'px">Neto Asiento: ' + fmt4(netoAst) + '</div>' +
                '<div class="sic-footer-cell sic-footer-cell-center ' + difClass + '" style="width:' + wDif + 'px">Dif: ' + fmt4(dif) + '</div>' +
            '</div>'
        );

        enlazarScrollFooter(tablaOp, $footer);
        sincronizarScrollFooter(tablaOp, $footer);
    }

    tablaOp.on('dataFiltered', function (filters, rows) {
        actualizarFooterOperativo(rows.map(function (r) { return r.getData(); }));
    });
    tablaOp.on('columnResized', function () {
        actualizarFooterOperativo(tablaOp.getData('active'));
    });

    // =========================================================================
    // Tabla Modo 2: Contable vs Operativo (16 columnas exactas de meta)
    // =========================================================================
    const tablaCtb = sicCrearTabla(document.getElementById('tablaModoContable'), {
        data: [],
        pagination: false,
        placeholder: 'Pulse Buscar para consultar Contable vs Operativo.',
        columns: [
            { title: '#', field: '_idx', width: 55, hozAlign: 'center', frozen: true },
            { title: 'Moneda', field: 'TXT_CATEGORIA_MONEDA', width: 95, hozAlign: 'center', headerFilter: 'input' },
            { title: 'Cód. Asiento', field: 'COD_ASIENTO', width: 150, headerFilter: 'input' },
            { title: 'Fec. Asiento', field: '_FEC_AST', width: 105, hozAlign: 'center', headerFilter: 'input' },
            { title: 'Tipo Asiento', field: 'TXT_TIPO_ASIENTO', width: 125, headerFilter: 'input' },
            { title: 'Cuenta 10', field: 'COD_CUENTA_CONTABLE', width: 105, headerFilter: 'input' },
            { title: 'Caja / Banco', field: 'TXT_BANCO', minWidth: 170, headerFilter: 'input' },
            { title: 'Glosa del Asiento', field: 'TXT_GLOSA', minWidth: 220, headerFilter: 'input' },
            { title: 'Debe Ast', field: 'AST_DEBE', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4, bottomCalc: 'sum', bottomCalcFormatter: fmtCell4 },
            { title: 'Haber Ast', field: 'AST_HABER', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4, bottomCalc: 'sum', bottomCalcFormatter: fmtCell4 },
            { title: 'Ref. Operación', field: '_REF_OP', width: 150, headerFilter: 'input' },
            { title: 'Fec. Op', field: '_FEC_OP', width: 105, hozAlign: 'center', headerFilter: 'input' },
            { title: 'Debe Op', field: 'OP_DEBE', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4, bottomCalc: 'sum', bottomCalcFormatter: fmtCell4 },
            { title: 'Haber Op', field: 'OP_HABER', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4, bottomCalc: 'sum', bottomCalcFormatter: fmtCell4 },
            { title: 'Cant', field: 'CANT_ASIENTOS_REF', width: 70, hozAlign: 'center' },
            {
                title: 'Estado',
                field: 'ESTADO_CONCILIACION',
                width: 145,
                hozAlign: 'center',
                headerFilter: 'input',
                formatter: function (cell) {
                    const v = String(cell.getValue() || '');
                    const map = {
                        CUADRADO: ['bg-success', 'CUADRADO'],
                        MULTIASIENTO_CUADRADO: ['bg-success', 'DESGLOSE OK'],
                        APERTURA: ['bg-info', 'APERTURA'],
                        ASIENTO_DE_MAS: ['bg-danger', 'ASIENTO DE MÁS'],
                        SIN_OPERATIVO: ['bg-warning text-dark', 'SIN OP OSIRIS'],
                        OP_ANULADA: ['bg-dark', 'OP ANULADA'],
                        MONTO_DIFIERE: ['bg-danger', 'DIFIERE'],
                        FECHA_CRUZADA: ['bg-warning text-dark', 'FECHA CRUZADA']
                    };
                    const cfg = map[v] || ['bg-secondary', v];
                    return '<span class="badge ' + cfg[0] + '">' + cfg[1] + '</span>';
                }
            }
        ],
        onDblClick: function (d) {
            const ref = (d.COD_OPERACION && d.COD_OPERACION !== '-') ? d.COD_OPERACION : d.COD_ASIENTO;
            if (ref) abrirDetalleOperacion(ref);
        }
    });

    // =========================================================================
    // Tabla Modo 3A: Resumen por Cuenta Contable (Árbol expandible)
    // =========================================================================
    const tablaCompCuentas = sicCrearTabla(document.getElementById('tablaResumenCuentas'), {
        data: [],
        pagination: false,
        dataTree: true,
        dataTreeStartExpanded: false,
        placeholder: 'Pulse Buscar para generar el Comparativo Balance vs Osiris.',
        columns: [
            { title: 'Cuenta', field: 'cuenta', width: 145, headerFilter: 'input' },
            { title: 'Denominación / Cuenta Contable', field: 'nombre_cuenta', minWidth: 250, headerFilter: 'input' },
            { title: 'Bal. Saldo Ini.', field: 's_ini_contable', width: 125, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4 },
            { title: 'Bal. Debe', field: 'debe_contable', width: 125, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4 },
            { title: 'Bal. Haber', field: 'haber_contable', width: 125, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4 },
            { title: 'Saldo Final Balance', field: 's_fin_contable', width: 140, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4, bottomCalc: 'sum', bottomCalcFormatter: fmtCell4 },
            { title: 'Osiris Saldo Ini.', field: 'tot_ini_osiris_mn', width: 130, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4 },
            { title: 'Osiris Mov. Per.', field: 'tot_mov_osiris_mn', width: 130, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4 },
            { title: 'Saldo Final Osiris', field: 'tot_osiris_mn', width: 140, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4, bottomCalc: 'sum', bottomCalcFormatter: fmtCell4 },
            { title: 'Diferencia', field: 'diferencia', width: 130, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtSaldoRojo, bottomCalc: 'sum', bottomCalcFormatter: fmtCell4 },
            {
                title: 'Estado',
                field: 'estado',
                width: 115,
                hozAlign: 'center',
                formatter: function (cell) {
                    const v = cell.getValue();
                    return v === 'CUADRADO'
                        ? '<span class="badge bg-success">CUADRADO</span>'
                        : '<span class="badge bg-danger">DESCUADRE</span>';
                }
            },
            {
                title: 'Cajas / Acción',
                field: 'cant_cajas',
                width: 115,
                hozAlign: 'center',
                formatter: function (cell) {
                    const d = cell.getRow().getData();
                    if (d.es_hija) {
                        return '<button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 btn-ir-detalle-caja" data-caja="' + d.cod_caja_banco + '" data-ref="' + d.cuenta_ref + '" title="Ver movimientos en Operativo vs Contable"><i class="ri-search-eye-line"></i> Ver</button>';
                    }
                    return '<span class="badge bg-secondary">' + d.cant_cajas + '</span>';
                }
            }
        ]
    });

    // =========================================================================
    // Tabla Modo 3B: Todas las Cajas y Bancos (15 columnas exactas de meta)
    // =========================================================================
    const tablaCompCajas = sicCrearTabla(document.getElementById('tablaTodasCajas'), {
        data: [],
        pagination: false,
        placeholder: 'No hay cajas ni bancos para mostrar.',
        columns: [
            { title: '#', field: '_idx', width: 55, hozAlign: 'center', frozen: true },
            { title: 'Cuenta', field: 'cuenta_contable', width: 105, headerFilter: 'input' },
            { title: 'Código CB', field: 'cod_caja_banco', width: 135, headerFilter: 'input' },
            { title: 'Tipo', field: 'tipo', width: 85, hozAlign: 'center', headerFilter: 'input' },
            { title: 'Banco', field: 'nombre_banco', minWidth: 160, headerFilter: 'input' },
            { title: 'Caja / Nro Cuenta', field: 'nombre_caja', minWidth: 185, headerFilter: 'input' },
            { title: 'Moneda', field: 'moneda', width: 95, hozAlign: 'center', headerFilter: 'input' },
            { title: 'Saldo Inicial', field: 's_ini_osiris_mn', width: 125, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4 },
            { title: 'Ingresos', field: 'per_debe_mn', width: 125, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4, bottomCalc: 'sum', bottomCalcFormatter: fmtCell4 },
            { title: 'Egresos', field: 'per_haber_mn', width: 125, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4, bottomCalc: 'sum', bottomCalcFormatter: fmtCell4 },
            { title: 'Saldo Osiris', field: 's_fin_osiris_mn', width: 130, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4, bottomCalc: 'sum', bottomCalcFormatter: fmtCell4 },
            { title: 'Saldo Balance', field: 's_balance_cuenta', width: 130, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4 },
            { title: 'Diferencia', field: 'diff_individual', width: 125, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtSaldoRojo },
            {
                title: 'Estado',
                field: 'estado_individual',
                width: 110,
                hozAlign: 'center',
                headerFilter: 'input',
                formatter: function (cell) {
                    const v = cell.getValue();
                    return v === 'CUADRADO'
                        ? '<span class="badge bg-success">CUADRADO</span>'
                        : '<span class="badge bg-danger">DESCUADRE</span>';
                }
            },
            {
                title: 'Acción',
                width: 90,
                hozAlign: 'center',
                headerSort: false,
                formatter: function (cell) {
                    const d = cell.getRow().getData();
                    return '<button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 btn-ir-detalle-caja" data-caja="' + d.cod_caja_banco + '" data-ref="' + d.cuenta_contable + '"><i class="ri-search-eye-line"></i> Ver</button>';
                }
            }
        ]
    });

    // =========================================================================
    // Clasificación y Renderizado de Datos + KPIs (idéntico a proyecto/meta)
    // =========================================================================
    function prepararDatosOperativo(raw) {
        return (raw || []).map(function (it, idx) {
            const ingOp = num(it.CAN_INGRESO);
            const egrOp = num(it.CAN_EGRESO);
            const ingAst = num(it.ingreso);
            const egrAst = num(it.egreso);
            const sI = num(it.saldo_i);
            const sE = num(it.saldo_e);
            const tipo = it.TIPO || '';
            const hasOp = Math.abs(ingOp) > 0.0001 || Math.abs(egrOp) > 0.0001;
            const hasAst = Math.abs(ingAst) > 0.0001 || Math.abs(egrAst) > 0.0001;

            let estado = 'CUADRADO';
            let badge = 'bg-success';
            let cat = 'otros';

            if (tipo === 'ASIENTO_SIN_OP') {
                estado = 'SIN OP OSIRIS'; badge = 'bg-dark'; cat = 'asiento_sin_op';
            } else if (Math.abs(sI) < 0.0001 && Math.abs(sE) < 0.0001 && (hasAst || tipo === 'SINICIAL')) {
                estado = tipo === 'SINICIAL' ? 'APERTURA' : 'CUADRADO';
                badge = tipo === 'SINICIAL' ? 'bg-warning text-dark' : 'bg-success';
                cat = 'sin_saldo';
            } else if (hasOp && hasAst && (Math.abs(ingOp - ingAst) > 0.0001 || Math.abs(egrOp - egrAst) > 0.0001)) {
                estado = tipo === 'SINICIAL' ? 'APERTURA' : 'NO CONCUERDA';
                badge = tipo === 'SINICIAL' ? 'bg-warning text-dark' : 'bg-danger';
                cat = 'no_concuerda';
            } else if (hasOp && !hasAst && tipo !== 'SINICIAL') {
                estado = 'SIN ASIENTO'; badge = 'bg-warning text-dark'; cat = 'sin_asiento';
            } else if (tipo === 'SINICIAL') {
                estado = 'APERTURA'; badge = 'bg-warning text-dark';
            }

            return Object.assign({}, it, {
                _idx: idx + 1,
                _GLOSA: it.TXT_GLOSA || it.COD_CONCEPTO_CUENTA || '',
                _estadoLabel: estado,
                _badgeClass: badge,
                _cat: cat,
                _diag_accion: '',
                _diag_label: '',
                _diag_badge: '',
                _diag_detalle: ''
            });
        });
    }

    function aplicarFiltroOperativo(filtro) {
        filtroOpActual = filtro;
        let filtrados = filtro === 'todos'
            ? datosOperativo
            : datosOperativo.filter(function (x) { return x._cat === filtro; });

        if (filtroDiagActual !== 'todos') {
            filtrados = filtrados.filter(function (x) { return x._diag_accion === filtroDiagActual; });
        }

        tablaOp.setData(filtrados);
        actualizarFooterOperativo(filtrados);

        const hayObservados = datosOperativo.some(esFilaSeleccionable);
        $('#barraAccionesMasivasOp').toggleClass('d-none', !hayObservados);
        actualizarControlesSeleccionOp();

        if ((filtro === 'no_concuerda' || filtro === 'sin_asiento') && hayObservados && !diagnosticoEjecutado) {
            ejecutarDiagnosticoObservados();
        }
    }

    function renderFiltrosDiagnostico() {
        const $cont = $('#filtrosDiagnosticoOp');
        if (!diagnosticoEjecutado) {
            $cont.addClass('d-none').empty();
            return;
        }
        const obs = datosOperativo.filter(esFilaSeleccionable);
        const conteo = {};
        obs.forEach(function (x) {
            const a = x._diag_accion || 'OTRO';
            conteo[a] = (conteo[a] || 0) + 1;
        });

        const items = [
            { cod: 'todos', lbl: 'Todos', cls: 'btn-outline-secondary', cnt: obs.length },
            { cod: 'SINCRONIZAR_CUENTA', lbl: 'Sincronizar Cta', cls: 'btn-outline-primary', cnt: conteo['SINCRONIZAR_CUENTA'] || 0 },
            { cod: 'INVERTIR_DEBE_HABER', lbl: 'Invertir D/H', cls: 'btn-outline-warning', cnt: conteo['INVERTIR_DEBE_HABER'] || 0 },
            { cod: 'SINCRONIZAR_Y_INVERTIR', lbl: 'Sincr.+Invertir', cls: 'btn-outline-primary', cnt: conteo['SINCRONIZAR_Y_INVERTIR'] || 0 },
            { cod: 'RECALCULAR_USD', lbl: 'Recalcular USD', cls: 'btn-outline-info', cnt: conteo['RECALCULAR_USD'] || 0 },
            { cod: 'GENERAR_ASIENTO', lbl: 'Generar Asiento', cls: 'btn-outline-success', cnt: conteo['GENERAR_ASIENTO'] || 0 },
            { cod: 'REGENERAR_ASIENTO', lbl: 'Regenerar (Monto)', cls: 'btn-outline-danger', cnt: conteo['REGENERAR_ASIENTO'] || 0 }
        ];

        let html = '';
        items.forEach(function (it) {
            if (it.cod !== 'todos' && it.cnt === 0) return;
            const active = filtroDiagActual === it.cod ? ' active' : '';
            html += '<button type="button" class="btn btn-sm ' + it.cls + active + ' py-0 px-2 btn-filtro-diag" data-diag="' + it.cod + '">' +
                it.lbl + ' <span class="badge bg-dark bg-opacity-75 ms-1">' + it.cnt + '</span></button>';
        });
        $cont.removeClass('d-none').html(html);
    }

    function ejecutarDiagnosticoObservados() {
        const ops = Array.from(new Set(
            datosOperativo.filter(esFilaSeleccionable).map(function (x) { return x.COD_OPERACION; })
        ));
        if (!ops.length) {
            sicToast('No hay operaciones observadas para diagnosticar.', 'info');
            return;
        }

        sicAjaxPost('/ajax-diagnosticar-lote-caja-banco', {
            _token: token(),
            idopcion: idopcion(),
            operaciones: ops
        }, {
            btn: '#btnDiagnosticarObservados',
            mensaje: 'Diagnosticando ' + ops.length + ' operaciones observadas...',
            onSuccess: function (r) {
                diagnosticosMap = r.diagnosticos || {};
                diagnosticoEjecutado = true;
                datosOperativo.forEach(function (x) {
                    const d = diagnosticosMap[x.COD_OPERACION];
                    if (d) {
                        x._diag_accion = d.accion_codigo || '';
                        x._diag_label = d.diagnostico_label || '';
                        x._diag_badge = d.badge_class || 'bg-secondary';
                        x._diag_detalle = d.detalle || '';
                    }
                });
                renderFiltrosDiagnostico();
                aplicarFiltroOperativo(filtroOpActual);
                sicToast('Diagnóstico completado para ' + ops.length + ' operaciones.', 'success');
            }
        });
    }

    function renderKpisOperativo() {
        const ingOp = datosOperativo.reduce((a, x) => a + num(x.CAN_INGRESO), 0);
        const egrOp = datosOperativo.reduce((a, x) => a + num(x.CAN_EGRESO), 0);
        const ingAst = datosOperativo.reduce((a, x) => a + num(x.ingreso), 0);
        const egrAst = datosOperativo.reduce((a, x) => a + num(x.egreso), 0);
        const netoOp = ingOp - egrOp;
        const netoAst = ingAst - egrAst;
        const dif = netoOp - netoAst;
        const ok = Math.abs(dif) < 0.01;

        $('#kpiResumenOperativo').removeClass('d-none').html(
            '<div class="col-12 col-lg-5">' +
                '<div class="sic-resumen-card sic-resumen-card-op">' +
                    '<div class="sic-resumen-title sic-resumen-title-op"><i class="ri-file-list-3-line fs-6"></i> RESUMEN OPERATIVO (CAJA / BANCO)</div>' +
                    '<div class="row text-center">' +
                        '<div class="col-4 border-end"><div class="sic-resumen-lbl">INGRESOS</div><div class="sic-resumen-num sic-num-green">' + fmt2(ingOp) + '</div></div>' +
                        '<div class="col-4 border-end"><div class="sic-resumen-lbl">EGRESOS</div><div class="sic-resumen-num sic-num-red">' + fmt2(egrOp) + '</div></div>' +
                        '<div class="col-4"><div class="sic-resumen-lbl">NETO (RESTA)</div><div class="sic-resumen-num ' + (netoOp >= 0 ? 'sic-num-teal' : 'sic-num-red') + '">' + fmt2(netoOp) + '</div></div>' +
                    '</div>' +
                '</div>' +
            '</div>' +
            '<div class="col-12 col-lg-5">' +
                '<div class="sic-resumen-card sic-resumen-card-ast">' +
                    '<div class="sic-resumen-title sic-resumen-title-ast"><i class="ri-book-2-line fs-6"></i> RESUMEN ASIENTOS (CONTABLE - BALANCE)</div>' +
                    '<div class="row text-center">' +
                        '<div class="col-4 border-end"><div class="sic-resumen-lbl">INGRESOS (DEBE)</div><div class="sic-resumen-num sic-num-green">' + fmt2(ingAst) + '</div></div>' +
                        '<div class="col-4 border-end"><div class="sic-resumen-lbl">EGRESOS (HABER)</div><div class="sic-resumen-num sic-num-red">' + fmt2(egrAst) + '</div></div>' +
                        '<div class="col-4"><div class="sic-resumen-lbl">NETO (RESTA)</div><div class="sic-resumen-num ' + (netoAst >= 0 ? 'sic-num-teal' : 'sic-num-red') + '">' + fmt2(netoAst) + '</div></div>' +
                    '</div>' +
                '</div>' +
            '</div>' +
            '<div class="col-12 col-lg-2">' +
                '<div class="sic-resumen-card ' + (ok ? 'sic-resumen-card-ok' : 'sic-resumen-card-dif') + ' d-flex flex-column justify-content-center align-items-center text-center">' +
                    '<div class="sic-resumen-lbl">DIFERENCIA NETO</div>' +
                    '<div class="sic-resumen-num ' + (ok ? 'sic-num-green' : 'sic-num-orange') + ' fs-6 my-1">' + fmt2(dif) + '</div>' +
                    '<span class="badge ' + (ok ? 'bg-success' : 'bg-warning text-dark') + '">' + (ok ? 'Cuadrado' : 'Diferencia') + '</span>' +
                '</div>' +
            '</div>'
        );

        $('#cntOpTodos').text(datosOperativo.length);
        $('#cntOpSinSaldo').text(datosOperativo.filter(x => x._cat === 'sin_saldo').length);
        $('#cntOpNoConcuerda').text(datosOperativo.filter(x => x._cat === 'no_concuerda').length);
        $('#cntOpSinAsiento').text(datosOperativo.filter(x => x._cat === 'sin_asiento').length);
        $('#cntOpAstSinOp').text(datosOperativo.filter(x => x._cat === 'asiento_sin_op').length);
    }

    function prepararDatosContable(raw) {
        return (raw || []).map(function (it, idx) {
            return Object.assign({}, it, {
                _idx: idx + 1,
                _FEC_AST: it.FEC_ASIENTO ? String(it.FEC_ASIENTO).substring(0, 10) : '',
                _FEC_OP: it.OP_FEC_OPERACION ? String(it.OP_FEC_OPERACION).substring(0, 10) : '',
                _REF_OP: it.COD_OPERACION || it.NRO_REFERENCIA || '-'
            });
        });
    }

    function actualizarFooterContable(rows) {
        const $footer = $('#footerTotalesContable');
        if (!rows || !rows.length) {
            $footer.addClass('d-none').empty();
            return;
        }
        const dAst = rows.reduce((a, x) => a + num(x.AST_DEBE), 0);
        const hAst = rows.reduce((a, x) => a + num(x.AST_HABER), 0);
        const dOp = rows.reduce((a, x) => a + num(x.OP_DEBE), 0);
        const hOp = rows.reduce((a, x) => a + num(x.OP_HABER), 0);
        const netoAst = dAst - hAst;
        const netoOp = dOp - hOp;
        const dif = netoAst - netoOp;
        const difClass = Math.abs(dif) < 0.01 ? 'text-success' : 'text-danger';

        const colsIzq = ['_idx', 'TXT_CATEGORIA_MONEDA', 'COD_ASIENTO', '_FEC_AST', 'TXT_TIPO_ASIENTO', 'COD_CUENTA_CONTABLE', 'TXT_BANCO', 'TXT_GLOSA'];
        const wIzq = colsIzq.reduce((sum, f) => sum + anchoColumna(tablaCtb, f), 0);
        const wAst = anchoColumna(tablaCtb, 'AST_DEBE') + anchoColumna(tablaCtb, 'AST_HABER');
        const wMid = anchoColumna(tablaCtb, '_REF_OP') + anchoColumna(tablaCtb, '_FEC_OP');
        const wOp = anchoColumna(tablaCtb, 'OP_DEBE') + anchoColumna(tablaCtb, 'OP_HABER');
        const wDer = anchoColumna(tablaCtb, 'CANT_ASIENTOS_REF') + anchoColumna(tablaCtb, 'ESTADO_CONCILIACION');

        $footer.removeClass('d-none').html(
            '<div class="sic-footer-scroll-track">' +
                '<div class="sic-footer-cell sic-footer-cell-label" style="width:' + wIzq + 'px">RESTAS Y DIFERENCIA NETOS:</div>' +
                '<div class="sic-footer-cell sic-footer-cell-center" style="width:' + wAst + 'px">Neto Asiento: ' + fmt4(netoAst) + '</div>' +
                '<div class="sic-footer-cell sic-footer-cell-center" style="width:' + wMid + 'px"></div>' +
                '<div class="sic-footer-cell sic-footer-cell-center" style="width:' + wOp + 'px">Neto Op: ' + fmt4(netoOp) + '</div>' +
                '<div class="sic-footer-cell sic-footer-cell-center ' + difClass + '" style="width:' + wDer + 'px">Dif: ' + fmt4(dif) + '</div>' +
            '</div>'
        );

        enlazarScrollFooter(tablaCtb, $footer);
        sincronizarScrollFooter(tablaCtb, $footer);
    }

    tablaCtb.on('dataFiltered', function (filters, rows) {
        actualizarFooterContable(rows.map(function (r) { return r.getData(); }));
    });
    tablaCtb.on('columnResized', function () {
        actualizarFooterContable(tablaCtb.getData('active'));
    });

    function aplicarFiltroContable(filtro) {
        filtroCtbActual = filtro;
        let res = datosContable;
        if (filtro === 'cuadrados') res = datosContable.filter(x => ['CUADRADO', 'MULTIASIENTO_CUADRADO', 'APERTURA'].includes(x.ESTADO_CONCILIACION));
        else if (filtro === 'asiento_de_mas') res = datosContable.filter(x => x.ESTADO_CONCILIACION === 'ASIENTO_DE_MAS');
        else if (filtro === 'sin_operativo') res = datosContable.filter(x => x.ESTADO_CONCILIACION === 'SIN_OPERATIVO');
        else if (filtro === 'op_anulada') res = datosContable.filter(x => x.ESTADO_CONCILIACION === 'OP_ANULADA');
        else if (filtro === 'monto_difiere') res = datosContable.filter(x => x.ESTADO_CONCILIACION === 'MONTO_DIFIERE');
        else if (filtro === 'fecha_cruzada') res = datosContable.filter(x => x.ESTADO_CONCILIACION === 'FECHA_CRUZADA');
        tablaCtb.setData(res);
        actualizarFooterContable(res);
    }

    function renderKpisContable() {
        const dAst = datosContable.reduce((a, x) => a + num(x.AST_DEBE_MN ?? x.AST_DEBE), 0);
        const hAst = datosContable.reduce((a, x) => a + num(x.AST_HABER_MN ?? x.AST_HABER), 0);
        const dOp = datosContable.reduce((a, x) => a + num(x.OP_DEBE_MN ?? x.OP_DEBE), 0);
        const hOp = datosContable.reduce((a, x) => a + num(x.OP_HABER_MN ?? x.OP_HABER), 0);
        const netoAst = dAst - hAst;
        const netoOp = dOp - hOp;
        const deMas = datosContable.filter(x => x.ESTADO_CONCILIACION === 'ASIENTO_DE_MAS').length;
        const sinOp = datosContable.filter(x => x.ESTADO_CONCILIACION === 'SIN_OPERATIVO').length;

        $('#kpiResumenContable').removeClass('d-none').html(
            '<div class="col-12 col-lg-5">' +
                '<div class="sic-resumen-card sic-resumen-card-ast">' +
                    '<div class="sic-resumen-title sic-resumen-title-ast"><i class="ri-book-2-line fs-6"></i> RESUMEN CONTABLE (S/)</div>' +
                    '<div class="row text-center">' +
                        '<div class="col-4 border-end"><div class="sic-resumen-lbl">DEBE</div><div class="sic-resumen-num sic-num-green">' + fmt2(dAst) + '</div></div>' +
                        '<div class="col-4 border-end"><div class="sic-resumen-lbl">HABER</div><div class="sic-resumen-num sic-num-red">' + fmt2(hAst) + '</div></div>' +
                        '<div class="col-4"><div class="sic-resumen-lbl">NETO (RESTA)</div><div class="sic-resumen-num ' + (netoAst >= 0 ? 'sic-num-teal' : 'sic-num-red') + '">' + fmt2(netoAst) + '</div></div>' +
                    '</div>' +
                '</div>' +
            '</div>' +
            '<div class="col-12 col-lg-5">' +
                '<div class="sic-resumen-card sic-resumen-card-op">' +
                    '<div class="sic-resumen-title sic-resumen-title-op"><i class="ri-file-list-3-line fs-6"></i> RESUMEN OPERATIVO CRUZADO (S/)</div>' +
                    '<div class="row text-center">' +
                        '<div class="col-4 border-end"><div class="sic-resumen-lbl">DEBE OP</div><div class="sic-resumen-num sic-num-green">' + fmt2(dOp) + '</div></div>' +
                        '<div class="col-4 border-end"><div class="sic-resumen-lbl">HABER OP</div><div class="sic-resumen-num sic-num-red">' + fmt2(hOp) + '</div></div>' +
                        '<div class="col-4"><div class="sic-resumen-lbl">NETO OP</div><div class="sic-resumen-num ' + (netoOp >= 0 ? 'sic-num-teal' : 'sic-num-red') + '">' + fmt2(netoOp) + '</div></div>' +
                    '</div>' +
                '</div>' +
            '</div>' +
            '<div class="col-12 col-lg-2">' +
                '<div class="sic-resumen-card ' + (deMas === 0 ? 'sic-resumen-card-ok' : 'sic-resumen-card-dif') + ' d-flex flex-column justify-content-center align-items-center text-center">' +
                    '<div class="sic-resumen-lbl">AUDITORÍA VS BALANCE</div>' +
                    '<span class="badge ' + (deMas === 0 ? 'bg-success' : 'bg-danger') + ' my-1">' + (deMas === 0 ? 'Sin Duplicados' : deMas + ' Asiento(s) de Más') + '</span>' +
                    '<small class="text-muted">Sin Op: ' + sinOp + '</small>' +
                '</div>' +
            '</div>'
        );

        $('#cntCtbTodos').text(datosContable.length);
        $('#cntCtbCuadrados').text(datosContable.filter(x => ['CUADRADO', 'MULTIASIENTO_CUADRADO', 'APERTURA'].includes(x.ESTADO_CONCILIACION)).length);
        $('#cntCtbDeMas').text(deMas);
        $('#cntCtbSinOp').text(sinOp);
        $('#cntCtbAnulada').text(datosContable.filter(x => x.ESTADO_CONCILIACION === 'OP_ANULADA').length);
        $('#cntCtbDifiere').text(datosContable.filter(x => x.ESTADO_CONCILIACION === 'MONTO_DIFIERE').length);
        $('#cntCtbFecha').text(datosContable.filter(x => x.ESTADO_CONCILIACION === 'FECHA_CRUZADA').length);
    }

    function renderKpisComparativo(tot) {
        const ok = Math.abs(num(tot.tot_diferencia)) < 0.01;
        $('#kpiResumenComparativo').removeClass('d-none').html(
            '<div class="col-md-3"><div class="sic-resumen-card sic-resumen-card-ast"><div class="sic-resumen-lbl">SALDO BALANCE CONTABLE</div><div class="sic-resumen-num">' + fmt2(tot.tot_balance) + '</div><small class="text-muted">' + tot.total_cuentas + ' cuentas</small></div></div>' +
            '<div class="col-md-3"><div class="sic-resumen-card sic-resumen-card-op"><div class="sic-resumen-lbl">SALDO OSIRIS (OPERATIVO)</div><div class="sic-resumen-num">' + fmt2(tot.tot_osiris) + '</div><small class="text-muted">' + tot.total_cajas + ' cajas/bancos</small></div></div>' +
            '<div class="col-md-3"><div class="sic-resumen-card ' + (ok ? 'sic-resumen-card-ok' : 'sic-resumen-card-dif') + '"><div class="sic-resumen-lbl">DIFERENCIA NETA GLOBAL</div><div class="sic-resumen-num ' + (ok ? 'sic-num-green' : 'sic-num-orange') + '">' + fmt2(tot.tot_diferencia) + '</div></div></div>' +
            '<div class="col-md-3"><div class="sic-resumen-card sic-resumen-card-op"><div class="sic-resumen-lbl">ESTADO DE CUENTAS</div><div class="mt-1"><span class="badge bg-success me-1">' + tot.cuentas_cuadradas + ' OK</span><span class="badge bg-danger">' + tot.cuentas_descuadradas + ' Desc.</span></div><small class="text-muted">Cajas OK: ' + tot.cajas_cuadradas + '/' + tot.total_cajas + '</small></div></div>'
        );
    }

    // =========================================================================
    // Eventos de Filtros, Modos y Búsqueda
    // =========================================================================
    $('#txt_referencia').on('change', function () {
        const ref = $(this).val() || '';
        sicAjaxPost('/ajax-combo-caja-banco-xreferencia', {
            _token: token(),
            txt_referencia: ref
        }, {
            loader: false,
            onSuccess: function (r) {
                const opciones = r.data || {};
                const $cb = $('#cod_caja_banco');
                $cb.empty();
                Object.keys(opciones).forEach(function (k) {
                    $cb.append(new Option(opciones[k], k));
                });
                $cb.trigger('change.select2');
            }
        });
    });

    function buscarConciliacion() {
        const fi = $('#fechainicio').val();
        const ff = $('#fechafin').val();
        if (!fi || !ff) {
            Swal.fire('Validación', 'Seleccione fecha de inicio y fecha fin.', 'warning');
            return;
        }
        if (ff < fi) {
            Swal.fire('Validación', 'La fecha fin debe ser mayor o igual a la fecha de inicio.', 'warning');
            return;
        }

        const modo = modoActual();
        $('#seccion-detalle-operacion').addClass('d-none');

        sicAjaxPost('/ajax-buscar-conciliacion-operacion-caja-banco', {
            _token: token(),
            idopcion: idopcion(),
            fechainicio: fi,
            fechafin: ff,
            cod_centro: $('#cod_centro').val() || '',
            txt_referencia: $('#txt_referencia').val() || '',
            cod_caja_banco: $('#cod_caja_banco').val() || '',
            tipo_vista: modo
        }, {
            btn: '#buscar_conciliacion',
            mensaje: 'Consultando conciliación...',
            onSuccess: function (r) {
                if (modo === 'comparativo_balance_vs_osiris') {
                    const ctas = r.cuentas_comparativo || [];
                    const cajas = (r.lista_todas_cajas || []).map((x, i) => Object.assign({}, x, { _idx: i + 1 }));
                    tablaCompCuentas.setData(ctas);
                    tablaCompCajas.setData(cajas);
                    $('#cntCompCuentas').text(ctas.length);
                    $('#cntCompCajas').text(cajas.length);
                    renderKpisComparativo(r.totales || {});
                } else if (modo === 'contable_vs_operativo') {
                    datosContable = prepararDatosContable(r.data || []);
                    renderKpisContable();
                    aplicarFiltroContable(filtroCtbActual);
                } else {
                    seleccionadosOp.clear();
                    diagnosticosMap = {};
                    diagnosticoEjecutado = false;
                    filtroDiagActual = 'todos';
                    $('#filtrosDiagnosticoOp').addClass('d-none').empty();
                    datosOperativo = prepararDatosOperativo(r.data || []);
                    renderKpisOperativo();
                    aplicarFiltroOperativo(filtroOpActual);
                }
                sicToast('Consulta completada.', 'info');
            }
        });
    }

    $('.btn-tipo-vista').on('click', function () {
        const modo = $(this).data('modo');
        $('.btn-tipo-vista').removeClass('active');
        $(this).addClass('active');
        $('#tipo_vista').val(modo);
        $('#seccion-detalle-operacion').addClass('d-none');

        $('#contenedorModoOperativo').toggleClass('d-none', modo !== 'operativo_vs_contable');
        $('#contenedorModoContable').toggleClass('d-none', modo !== 'contable_vs_operativo');
        $('#contenedorModoComparativo').toggleClass('d-none', modo !== 'comparativo_balance_vs_osiris');

        buscarConciliacion();
    });

    $('.subtab-op').on('click', function () {
        $('.subtab-op').removeClass('active');
        $(this).addClass('active');
        aplicarFiltroOperativo($(this).data('filtro'));
    });

    $('.subtab-ctb').on('click', function () {
        $('.subtab-ctb').removeClass('active');
        $(this).addClass('active');
        aplicarFiltroContable($(this).data('filtro'));
    });

    $('#tab-resumen-cuentas-btn').on('shown.bs.tab', function () {
        $('#toolbarTreeComparativo').removeClass('d-none');
        tablaCompCuentas.redraw(true);
    });
    $('#tab-todas-cajas-btn').on('shown.bs.tab', function () {
        $('#toolbarTreeComparativo').addClass('d-none');
        tablaCompCajas.redraw(true);
    });

    $('.btn-expand-all').on('click', function () {
        tablaCompCuentas.getRows().forEach(function (r) { r.treeExpand(); });
    });
    $('.btn-collapse-all').on('click', function () {
        tablaCompCuentas.getRows().forEach(function (r) { r.treeCollapse(); });
    });

    $(document).on('click', '.btn-ir-detalle-caja', function () {
        const caja = $(this).data('caja') || '';
        const ref = $(this).data('ref') || '';
        if (ref && ref !== 'SIN_CUENTA') {
            $('#txt_referencia').val(ref).trigger('change.select2');
        }
        $('#cod_caja_banco').val(caja).trigger('change.select2');
        $('#btn_modo_operativo').trigger('click');
    });

    $('#buscar_conciliacion').on('click', buscarConciliacion);

    $('#descargar_excel').on('click', function () {
        const modo = modoActual();
        if (modo === 'comparativo_balance_vs_osiris') {
            sicDescargarExcelMultiHoja([
                { nombre: 'Resumen Cuentas', tabla: tablaCompCuentas },
                { nombre: 'Todas las Cajas', tabla: tablaCompCajas }
            ], 'Comparativo_Balance_vs_Osiris');
        } else if (modo === 'contable_vs_operativo') {
            sicDescargarExcel(tablaCtb, 'Conciliacion_Contable_vs_Operativo', 'Contable vs Operativo');
        } else {
            sicDescargarExcel(tablaOp, 'Conciliacion_Operativo_vs_Contable', 'Operativo vs Contable');
        }
    });

    // =========================================================================
    // Detalle Inline y Acciones Correctivas
    // =========================================================================
    function abrirDetalleOperacion(codOperacion) {
        ultimaOperacionAbierta = codOperacion;
        sicAjaxPost('/ajax-detalle-operacion-caja-banco', {
            _token: token(),
            cod_operacion: codOperacion
        }, {
            mensaje: 'Cargando detalle de operación...',
            onSuccess: function (r) {
                if (r.success && r.html) {
                    const $sec = $('#seccion-detalle-operacion');
                    $sec.find('.panel-body-detalle-inline').html(r.html);
                    $sec.removeClass('d-none');
                    $('html, body').animate({ scrollTop: $sec.offset().top - 70 }, 300);
                }
            }
        });
    }

    $('.btn-cerrar-detalle-inline').on('click', function () {
        $('#seccion-detalle-operacion').addClass('d-none');
    });

    $(document).on('click', '.btn-invertir-debe-haber', function () {
        const codAsiento = $(this).data('asiento');
        const codOp = $(this).data('operacion') || ultimaOperacionAbierta;
        sicConfirmar({
            title: '¿Invertir Debe y Haber?',
            text: 'Se intercambiarán los montos Debe y Haber (MN y ME) del asiento ' + codAsiento + '.',
            confirmText: 'Sí, invertir'
        }, function () {
            sicAjaxPost('/ajax-invertir-debe-haber-asiento', {
                _token: token(),
                idopcion: idopcion(),
                cod_asiento: codAsiento
            }, {
                mensaje: 'Invirtiendo Debe y Haber...',
                onSuccess: function (r) {
                    sicToast(r.message || 'Invertido con éxito.', 'success');
                    if (codOp) abrirDetalleOperacion(codOp);
                }
            });
        });
    });

    $(document).on('click', '.btn-sincronizar-cuenta', function () {
        const codAsiento = $(this).data('asiento');
        const codOp = $(this).data('operacion') || ultimaOperacionAbierta;
        sicConfirmar({
            title: '¿Sincronizar Cuenta 10?',
            text: 'Se actualizará la cuenta 10 del asiento ' + codAsiento + ' según TES.CAJA_BANCO.',
            confirmText: 'Sí, sincronizar'
        }, function () {
            sicAjaxPost('/ajax-sincronizar-cuenta-asiento-operativo', {
                _token: token(),
                idopcion: idopcion(),
                cod_asiento: codAsiento,
                cod_operacion: codOp
            }, {
                mensaje: 'Sincronizando cuenta contable...',
                onSuccess: function (r) {
                    sicToast(r.message || 'Cuenta sincronizada.', 'success');
                    if (codOp) abrirDetalleOperacion(codOp);
                }
            });
        });
    });

    $(document).on('click', '.btn-recalcular-dolares', function () {
        const codAsiento = $(this).data('asiento');
        const codOp = $(this).data('operacion') || ultimaOperacionAbierta;
        sicConfirmar({
            title: '¿Recalcular importes en Dólares?',
            text: 'Se recalcularán los montos ME y MN del asiento ' + codAsiento + ' usando TES.OPERACION_CAJA.',
            confirmText: 'Sí, recalcular'
        }, function () {
            sicAjaxPost('/ajax-recalcular-asiento-dolares-operacion', {
                _token: token(),
                idopcion: idopcion(),
                cod_asiento: codAsiento,
                cod_operacion: codOp
            }, {
                mensaje: 'Recalculando dólares...',
                onSuccess: function (r) {
                    sicToast(r.message || 'Recalculado con éxito.', 'success');
                    if (codOp) abrirDetalleOperacion(codOp);
                }
            });
        });
    });

    $(document).on('click', '.btn-cambiar-cuenta-mov', function () {
        const codMov = $(this).data('mov');
        const cuentaActual = $(this).data('cuenta') || '';
        const codOp = $(this).data('operacion') || ultimaOperacionAbierta;

        Swal.fire({
            title: 'Cambiar Cuenta Contable',
            input: 'text',
            inputLabel: 'Nuevo número de cuenta contable',
            inputValue: cuentaActual,
            showCancelButton: true,
            confirmButtonText: 'Guardar',
            cancelButtonText: 'Cancelar',
            inputValidator: function (value) {
                if (!value || !value.trim()) return 'Ingrese un número de cuenta contable.';
            }
        }).then(function (result) {
            if (!result.isConfirmed) return;
            sicAjaxPost('/ajax-cambiar-cuenta-movimiento-asiento', {
                _token: token(),
                idopcion: idopcion(),
                cod_asiento_movimiento: codMov,
                nro_cuenta: result.value.trim()
            }, {
                mensaje: 'Actualizando cuenta...',
                onSuccess: function (r) {
                    sicToast(r.message || 'Cuenta actualizada.', 'success');
                    if (codOp) abrirDetalleOperacion(codOp);
                }
            });
        });
    });

    // =========================================================================
    // Eventos de Selección, Diagnóstico y Acciones Masivas (Modo Operativo)
    // =========================================================================
    $(document).on('change', '.chk-sel-op', function () {
        const codOp = String($(this).data('op') || '');
        if (!codOp) return;
        if ($(this).is(':checked')) seleccionadosOp.add(codOp);
        else seleccionadosOp.delete(codOp);
        actualizarControlesSeleccionOp();
    });

    $('#btnSelecVisiblesOp').on('click', function () {
        tablaOp.getRows('active').forEach(function (row) {
            const d = row.getData();
            if (esFilaSeleccionable(d)) {
                seleccionadosOp.add(d.COD_OPERACION);
                row.reformat();
            }
        });
        actualizarControlesSeleccionOp();
    });

    $('#btnLimpiarSelecOp').on('click', function () {
        seleccionadosOp.clear();
        tablaOp.getRows().forEach(function (row) { row.reformat(); });
        actualizarControlesSeleccionOp();
    });

    $('#btnDiagnosticarObservados').on('click', function () {
        ejecutarDiagnosticoObservados();
    });

    $(document).on('click', '.btn-filtro-diag', function () {
        filtroDiagActual = $(this).data('diag') || 'todos';
        renderFiltrosDiagnostico();
        aplicarFiltroOperativo(filtroOpActual);
    });

    $(document).on('click', '.btn-accion-masiva-op', function () {
        const accion = String($(this).data('accion') || '');
        const ops = Array.from(seleccionadosOp);
        if (!ops.length) {
            Swal.fire('Validación', 'Seleccione al menos una operación observada.', 'warning');
            return;
        }

        const textos = {
            auto: {
                titulo: '¿Ejecutar Auto-Corrección Inteligente?',
                desc: 'Se analizarán y corregirán ' + ops.length + ' operación(es) aplicando a cada una su acción exacta (Sincronizar Cuenta, Invertir D/H, Recalcular USD o Generar/Regenerar Asiento).'
            },
            sincronizar_cuenta: {
                titulo: '¿Sincronizar Cuenta 10 en lote?',
                desc: 'Se actualizará la cuenta 10 de ' + ops.length + ' operación(es) según TES.CAJA_BANCO.'
            },
            invertir_debe_haber: {
                titulo: '¿Invertir Debe y Haber en lote?',
                desc: 'Se invertirá Debe y Haber (MN y ME) en los asientos de ' + ops.length + ' operación(es).'
            },
            recalcular_usd: {
                titulo: '¿Recalcular Dólares (USD) en lote?',
                desc: 'Se recalcularán los montos ME y MN en ' + ops.length + ' operación(es) usando TES.OPERACION_CAJA.'
            },
            generar_regenerar: {
                titulo: '¿Generar / Regenerar Asientos en lote?',
                desc: 'Se generarán los asientos faltantes o se regenerarán los incompletos para ' + ops.length + ' operación(es). Si el SP no logra generar un asiento nuevo, se conservará el anterior (rollback automático).'
            }
        };

        const cfg = textos[accion] || { titulo: '¿Ejecutar acción masiva?', desc: 'Se procesarán ' + ops.length + ' operación(es).' };

        sicConfirmar({
            title: cfg.titulo,
            text: cfg.desc,
            confirmText: 'Sí, procesar (' + ops.length + ')'
        }, function () {
            const CHUNK_SIZE = 40;
            const chunks = [];
            for (let i = 0; i < ops.length; i += CHUNK_SIZE) {
                chunks.push(ops.slice(i, i + CHUNK_SIZE));
            }

            let totExitosos = 0;
            let totOmitidos = 0;
            let totErrores = 0;
            let detallesObs = [];
            let idxChunk = 0;

            function procesarSiguienteChunk() {
                if (idxChunk >= chunks.length) {
                    let htmlObs = '<div class="text-start">' +
                        '<div class="d-flex gap-3 justify-content-center mb-3">' +
                            '<span class="badge bg-success fs-6 px-3 py-2">Corregidas: ' + totExitosos + '</span>' +
                            '<span class="badge bg-secondary fs-6 px-3 py-2">Omitidas: ' + totOmitidos + '</span>' +
                            '<span class="badge bg-danger fs-6 px-3 py-2">Observadas: ' + totErrores + '</span>' +
                        '</div>';

                    if (detallesObs.length) {
                        htmlObs += '<div style="max-height:240px;overflow:auto;"><table class="table table-sm table-bordered small mb-0">' +
                            '<thead><tr><th>Operación</th><th>Acción</th><th>Detalle</th></tr></thead><tbody>';
                        detallesObs.slice(0, 60).forEach(function (d) {
                            htmlObs += '<tr><td><code>' + d.cod_operacion + '</code></td><td>' + (d.accion || '') + '</td><td>' + (d.mensaje || '') + '</td></tr>';
                        });
                        htmlObs += '</tbody></table></div>';
                    }
                    htmlObs += '</div>';

                    Swal.fire({
                        title: 'Proceso Masivo Finalizado',
                        html: htmlObs,
                        icon: totErrores > 0 ? 'warning' : 'success',
                        width: 680,
                        confirmButtonText: 'Aceptar y Actualizar'
                    }).then(function () {
                        buscarConciliacion();
                    });
                    return;
                }

                const lote = chunks[idxChunk];
                const numLote = idxChunk + 1;
                sicAjaxPost('/ajax-accion-masiva-caja-banco', {
                    _token: token(),
                    idopcion: idopcion(),
                    accion: accion,
                    operaciones: lote
                }, {
                    mensaje: 'Procesando lote ' + numLote + ' de ' + chunks.length + ' (' + lote.length + ' ops)...',
                    onSuccess: function (r) {
                        totExitosos += (r.exitosos || 0);
                        totOmitidos += (r.omitidos || 0);
                        totErrores += (r.errores || 0);
                        (r.detalle || []).forEach(function (d) {
                            if (d.estado !== 'ok') detallesObs.push(d);
                        });
                        idxChunk++;
                        procesarSiguienteChunk();
                    }
                });
            }

            procesarSiguienteChunk();
        });
    });
});
