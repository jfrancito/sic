$(function () {
    'use strict';

    const $raiz = $('#validacion_liquidaciones');
    if (!$raiz.length) return;

    const tablaEl = document.getElementById('tablaValidacionLiquidaciones');
    const modalEl = document.getElementById('modalDetalleAsientosLiq');
    const $modalContent = $('#modalDetalleAsientosLiqContent');
    const modalInst = modalEl ? new bootstrap.Modal(modalEl) : null;

    function token() { return $('#token').val(); }
    function idopcion() { return $('#idopcion').val(); }

    sicInitSelect2($raiz);

    function num(v) {
        const n = parseFloat(v || 0);
        return isNaN(n) ? 0 : n;
    }

    function fmt2(v) {
        return num(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function fmtFecha(val) {
        if (!val) return '';
        const f = String(val).substring(0, 10).split('-');
        return f.length === 3 ? (f[2] + '/' + f[1] + '/' + f[0]) : val;
    }

    // 13 columnas exactas de proyecto/meta
    const tabla = sicCrearTabla(tablaEl, {
        data: [],
        pagination: false,
        placeholder: 'Pulse Validar Liquidaciones para ejecutar el diagnóstico.',
        rowFormatter: function (row) {
            const d = row.getData();
            if (String(d.ESTADO_VALIDACION || '') !== 'CORRECTO') {
                row.getElement().classList.add('sic-fila-inconsistente');
            }
        },
        columns: [
            { title: '#', field: '_idx', width: 55, hozAlign: 'center', frozen: true },
            {
                title: 'TIPO',
                field: 'TIPO_LIQUIDACION',
                width: 105,
                hozAlign: 'center',
                headerFilter: 'input',
                formatter: function (cell) {
                    const v = String(cell.getValue() || '').toUpperCase();
                    if (v === 'ANTICIPO') return '<span class="badge bg-primary">ANTICIPO</span>';
                    if (v === 'DEDUCCION') return '<span class="badge" style="background:#7c3aed">DEDUCCIÓN</span>';
                    return '<span class="badge bg-success">NORMAL</span>';
                }
            },
            {
                title: 'SERIE-NÚMERO',
                field: 'NRO_DOC',
                width: 155,
                headerFilter: 'input',
                formatter: function (cell) {
                    const d = cell.getRow().getData();
                    return '<div class="fw-semibold">' + (d.NRO_SERIE || '') + '-' + (d.NRO_DOC || '') + '</div>' +
                        '<small class="text-muted">' + (d.COD_DOCUMENTO_CTBLE || '') + '</small>';
                }
            },
            {
                title: 'FECHA',
                field: 'FEC_EMISION',
                width: 100,
                hozAlign: 'center',
                headerFilter: 'input',
                formatter: function (cell) { return fmtFecha(cell.getValue()); }
            },
            {
                title: 'PROVEEDOR',
                field: 'TXT_EMPR_EMISOR',
                minWidth: 210,
                headerFilter: 'input',
                formatter: function (cell) {
                    const d = cell.getRow().getData();
                    const ruc = d.NRO_RUC_EMISOR ? '<small class="text-muted d-block">RUC: ' + d.NRO_RUC_EMISOR + '</small>' : '';
                    return '<div class="fw-semibold">' + (d.TXT_EMPR_EMISOR || '') + '</div>' + ruc;
                }
            },
            { title: 'CENTRO', field: 'NOM_CENTRO', width: 130, headerFilter: 'input' },
            {
                title: 'TOTAL LIQ.',
                field: 'CAN_TOTAL',
                width: 120,
                hozAlign: 'right',
                cssClass: 'sic-num',
                formatter: function (cell) { return 'S/ ' + fmt2(cell.getValue()); },
                bottomCalc: 'sum',
                bottomCalcFormatter: function (cell) { return 'S/ ' + fmt2(cell.getValue()); }
            },
            {
                title: 'ANTICIPO',
                field: 'CAN_ANTICIPO',
                width: 115,
                hozAlign: 'right',
                cssClass: 'sic-num',
                formatter: function (cell) {
                    const v = num(cell.getValue());
                    return v > 0 ? 'S/ ' + fmt2(v) : '-';
                },
                bottomCalc: 'sum',
                bottomCalcFormatter: function (cell) { return 'S/ ' + fmt2(cell.getValue()); }
            },
            {
                title: 'REQ. / GEN.',
                field: 'CANT_TOTAL_ASIENTOS',
                width: 115,
                hozAlign: 'center',
                formatter: function (cell) {
                    const d = cell.getRow().getData();
                    const est = String(d.ESTADO_VALIDACION || '');
                    const txt = (d.CANT_TOTAL_ASIENTOS || 0) + ' / ' + (d.ASIENTOS_REQUERIDOS || 1);
                    if (est === 'CORRECTO') return '<span class="badge bg-success">' + txt + '</span>';
                    if (est === 'DUPLICADO') return '<span class="badge bg-danger">' + txt + ' (EXCESO)</span>';
                    return '<span class="badge bg-warning text-dark">' + txt + '</span>';
                }
            },
            {
                title: 'ASIENTO COMPRAS',
                field: 'COD_ASIENTO_COMPRAS',
                width: 165,
                headerFilter: 'input',
                formatter: function (cell) {
                    const d = cell.getRow().getData();
                    const cant = parseInt(d.CANT_COMPRAS || 0, 10);
                    if (cant === 1) {
                        return '<a href="#" class="badge bg-light text-primary border btn-ver-asiento-modal" data-doc="' + d.COD_DOCUMENTO_CTBLE + '">' + (d.COD_ASIENTO_COMPRAS || '') + '</a>' +
                            '<small class="d-block text-muted">S/ ' + fmt2(d.TOTAL_ASIENTO_COMPRAS) + '</small>';
                    }
                    if (cant > 1) {
                        return '<span class="badge bg-danger">' + cant + ' DUPLICADOS</span>' +
                            '<small class="d-block text-muted">' + (d.LISTA_ASIENTOS_COMPRAS || '') + '</small>';
                    }
                    return '<span class="badge bg-danger">FALTA</span>';
                }
            },
            {
                title: 'ASIENTO DIARIO',
                field: 'COD_ASIENTO_DIARIO',
                width: 165,
                headerFilter: 'input',
                formatter: function (cell) {
                    const d = cell.getRow().getData();
                    if (parseInt(d.ASIENTOS_REQUERIDOS || 1, 10) === 1) {
                        return '<span class="text-muted small">(No Requiere)</span>';
                    }
                    const cant = parseInt(d.CANT_DIARIO || 0, 10);
                    if (cant === 1) {
                        return '<a href="#" class="badge bg-light text-primary border btn-ver-asiento-modal" data-doc="' + d.COD_DOCUMENTO_CTBLE + '">' + (d.COD_ASIENTO_DIARIO || '') + '</a>' +
                            '<small class="d-block text-muted">S/ ' + fmt2(d.TOTAL_ASIENTO_DIARIO) + '</small>';
                    }
                    if (cant > 1) {
                        return '<span class="badge bg-danger">' + cant + ' DUPLICADOS</span>' +
                            '<small class="d-block text-muted">' + (d.LISTA_ASIENTOS_DIARIO || '') + '</small>';
                    }
                    return '<span class="badge bg-danger">FALTA DIARIO</span>';
                }
            },
            {
                title: 'ESTADO / DIAGNÓSTICO',
                field: 'ESTADO_VALIDACION',
                minWidth: 195,
                headerFilter: 'input',
                formatter: function (cell) {
                    const d = cell.getRow().getData();
                    const est = String(d.ESTADO_VALIDACION || '');
                    const map = {
                        CORRECTO: ['bg-success', 'CORRECTO'],
                        DUPLICADO: ['bg-danger', 'DUPLICADO'],
                        FALTA_DIARIO: ['bg-warning text-dark', 'FALTA DIARIO'],
                        FALTA_COMPRAS: ['bg-warning text-dark', 'FALTA COMPRAS'],
                        SIN_ASIENTOS: ['bg-danger', 'SIN ASIENTOS'],
                        DESCUADRADO: ['bg-warning text-dark', 'DESCUADRADO']
                    };
                    const cfg = map[est] || ['bg-secondary', est];
                    const msg = (est !== 'CORRECTO' && est !== 'SIN_ASIENTOS' && d.MENSAJE_ESTADO)
                        ? '<small class="d-block text-muted mt-1">' + d.MENSAJE_ESTADO + '</small>'
                        : '';
                    return '<span class="badge ' + cfg[0] + '" title="' + (d.MENSAJE_ESTADO || '') + '">' + cfg[1] + '</span>' + msg;
                }
            },
            {
                title: 'ACCIONES',
                width: 155,
                hozAlign: 'center',
                headerSort: false,
                formatter: function (cell) {
                    const d = cell.getRow().getData();
                    const est = String(d.ESTADO_VALIDACION || '');
                    const serie = (d.NRO_SERIE || '') + '-' + (d.NRO_DOC || '');
                    let html = '<div class="d-inline-flex gap-1">';
                    html += '<button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 btn-ver-asiento-modal" data-doc="' + d.COD_DOCUMENTO_CTBLE + '" title="Ver detalle"><i class="ri-eye-line"></i></button>';
                    if (['SIN_ASIENTOS', 'FALTA_DIARIO', 'FALTA_COMPRAS'].includes(est)) {
                        html += '<button type="button" class="btn btn-sm btn-outline-success py-0 px-2 btn-generar-individual" data-doc="' + d.COD_DOCUMENTO_CTBLE + '" data-serie="' + serie + '" data-tipo="' + (d.TIPO_LIQUIDACION || '') + '" title="Generar asiento(s) faltante(s)"><i class="ri-flashlight-line"></i></button>';
                    }
                    if (est === 'DUPLICADO') {
                        html += '<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 btn-solucionar-duplicados" data-doc="' + d.COD_DOCUMENTO_CTBLE + '" data-serie="' + serie + '" title="Depurar duplicados"><i class="ri-brush-line"></i></button>';
                    }
                    html += '<button type="button" class="btn btn-sm btn-outline-warning py-0 px-2 btn-regenerar-individual" data-doc="' + d.COD_DOCUMENTO_CTBLE + '" data-serie="' + serie + '" data-tipo="' + (d.TIPO_LIQUIDACION || '') + '" title="Regenerar desde cero"><i class="ri-refresh-line"></i></button>';
                    html += '</div>';
                    return html;
                }
            }
        ]
    });

    function renderKpisYBarra(kpi) {
        const tot = parseInt(kpi.total_liquidaciones || 0, 10);
        const pct = tot > 0 ? ((kpi.total_correctos / tot) * 100).toFixed(1) : '0.0';

        $('#kpiValidacionLiq').removeClass('d-none').html(
            '<div class="col-12 col-sm-6 col-lg-3"><div class="sic-kpi-grad sic-kpi-grad-blue" data-kpi="todos" style="cursor:pointer;"><div class="sic-kpi-lbl">Total Liquidaciones</div><div class="sic-kpi-val">' + tot.toLocaleString() + '</div><div class="sic-kpi-sub">Anticipos: ' + kpi.total_anticipos + ' | Deduc: ' + kpi.total_deducciones + ' | Normal: ' + kpi.total_estandar + '</div><i class="ri-receipt-line sic-kpi-icon"></i></div></div>' +
            '<div class="col-12 col-sm-6 col-lg-3"><div class="sic-kpi-grad sic-kpi-grad-green" data-kpi="correctos" style="cursor:pointer;"><div class="sic-kpi-lbl">Asientos Correctos</div><div class="sic-kpi-val">' + kpi.total_correctos.toLocaleString() + '</div><div class="sic-kpi-sub">' + pct + '% de conformidad total</div><i class="ri-checkbox-circle-line sic-kpi-icon"></i></div></div>' +
            '<div class="col-12 col-sm-4 col-lg-2"><div class="sic-kpi-grad sic-kpi-grad-red" data-kpi="falta" style="cursor:pointer;"><div class="sic-kpi-lbl">Faltan Asientos</div><div class="sic-kpi-val">' + kpi.total_falta_asientos.toLocaleString() + '</div><div class="sic-kpi-sub">Falta Diario: ' + kpi.total_falta_diario + ' | Sin Ast: ' + kpi.total_sin_asientos + '</div><i class="ri-error-warning-line sic-kpi-icon"></i></div></div>' +
            '<div class="col-12 col-sm-4 col-lg-2"><div class="sic-kpi-grad sic-kpi-grad-purple" data-kpi="duplicados" style="cursor:pointer;"><div class="sic-kpi-lbl">Con Duplicados</div><div class="sic-kpi-val">' + kpi.total_duplicados.toLocaleString() + '</div><div class="sic-kpi-sub">Requieren depuración</div><i class="ri-file-copy-2-line sic-kpi-icon"></i></div></div>' +
            '<div class="col-12 col-sm-4 col-lg-2"><div class="sic-kpi-grad sic-kpi-grad-orange" data-kpi="descuadrados" style="cursor:pointer;"><div class="sic-kpi-lbl">Descuadrados / Dif.</div><div class="sic-kpi-val">' + kpi.total_descuadrados.toLocaleString() + '</div><div class="sic-kpi-sub">Diferencia de monto</div><i class="ri-scales-3-line sic-kpi-icon"></i></div></div>'
        );

        $('#kpiValidacionLiq').off('click', '.sic-kpi-grad').on('click', '.sic-kpi-grad', function () {
            if (!tabla) return;
            const tipo = $(this).data('kpi');
            if (tipo === 'todos') { tabla.clearFilter(); return; }
            tabla.setFilter(function (d) {
                const est = String(d.ESTADO_VALIDACION || d.ESTADO || '').toUpperCase();
                if (tipo === 'correctos') return est.includes('CORRECTO') || est === 'OK';
                if (tipo === 'falta') return est.includes('FALTA') || est.includes('SIN_ASIENTO') || est.includes('SIN ASIENTO');
                if (tipo === 'duplicados') return est.includes('DUPLICADO');
                if (tipo === 'descuadrados') return est.includes('DESCUADRADO') || est.includes('DIF');
                return true;
            });
        });

        $('#barraMasivaVL').removeClass('d-none');

        if (kpi.total_falta_asientos > 0) {
            $('#btnGenerarFaltantesMasivo').removeClass('d-none');
            $('#txtGenerarFaltantesMasivo').text('Generar Asientos Faltantes (' + kpi.total_falta_asientos + ')');
        } else {
            $('#btnGenerarFaltantesMasivo').addClass('d-none');
        }

        if (kpi.total_duplicados > 0) {
            $('#btnDepurarDuplicadosMasivo').removeClass('d-none');
            $('#txtDepurarDuplicadosMasivo').text('Depurar Duplicados (' + kpi.total_duplicados + ')');
        } else {
            $('#btnDepurarDuplicadosMasivo').addClass('d-none');
        }
    }

    function buscarValidacion() {
        const fi = $('#fecha_inicio').val();
        const ff = $('#fecha_fin').val();
        if (!fi || !ff) {
            Swal.fire('Validación', 'Seleccione fecha de inicio y fecha fin.', 'warning');
            return;
        }
        if (ff < fi) {
            Swal.fire('Validación', 'La fecha fin debe ser mayor o igual a la fecha de inicio.', 'warning');
            return;
        }

        sicAjaxPost('/ajax-buscar-validacion-liquidaciones', {
            _token: token(),
            idopcion: idopcion(),
            fecha_inicio: fi,
            fecha_fin: ff,
            tipo_liquidacion: $('#tipo_liquidacion').val() || 'TODOS',
            estado_validacion: $('#estado_validacion').val() || 'INCONSISTENCIAS'
        }, {
            btn: '#btnBuscarVL',
            mensaje: 'Validando liquidaciones de compra...',
            onSuccess: function (r) {
                const data = r.data || [];
                tabla.setData(data);
                if (r.kpi) renderKpisYBarra(r.kpi);
                sicToast('Se analizaron ' + data.length + ' liquidación(es).', 'info');
            }
        });
    }

    // Eventos de cabecera
    $('#btnBuscarVL').on('click', buscarValidacion);

    $('#btnLimpiarVL').on('click', function () {
        $('#tipo_liquidacion').val('TODOS').trigger('change.select2');
        $('#estado_validacion').val('INCONSISTENCIAS').trigger('change.select2');
        tabla.setData([]);
        $('#kpiValidacionLiq, #barraMasivaVL').addClass('d-none');
        sicToast('Filtros restablecidos.', 'info');
    });

    $('#btnExcelVL').on('click', function () {
        if (!tabla.getDataCount()) {
            sicToast('No hay registros cargados para exportar.', 'warning');
            return;
        }
        sicDescargarExcel(tabla, 'Validacion_Liquidaciones', 'Validación Liquidaciones');
    });

    // Modal detalle
    $(document).on('click', '.btn-ver-asiento-modal', function (e) {
        e.preventDefault();
        const codDoc = $(this).data('doc');
        if (!codDoc) return;

        sicAjaxPost('/ajax-ver-detalle-asientos-liquidacion', {
            _token: token(),
            cod_documento_ctble: codDoc
        }, {
            mensaje: 'Cargando detalle de asientos...',
            onSuccess: function (r) {
                if (r.success && r.html) {
                    $modalContent.html(r.html);
                    if (modalInst) modalInst.show();
                }
            }
        });
    });

    // Acciones Individuales
    $(document).on('click', '.btn-generar-individual', function () {
        const doc = $(this).data('doc');
        const serie = $(this).data('serie');
        const tipo = $(this).data('tipo');

        sicConfirmar({
            title: 'Generar Asiento(s) Faltante(s)',
            text: '¿Generar los asientos faltantes para la liquidación ' + serie + ' (' + tipo + ')?',
            confirmText: 'Generar Asiento'
        }, function () {
            sicAjaxPost('/ajax-generar-asiento-liquidacion-individual', {
                _token: token(),
                idopcion: idopcion(),
                cod_documento_ctble: doc
            }, {
                mensaje: 'Generando asiento(s)...',
                onSuccess: function (r) {
                    Swal.fire('Éxito', (r.message || 'Generado correctamente.') + ' Asientos creados: ' + (r.total_asientos_creados || 0), 'success')
                        .then(buscarValidacion);
                }
            });
        });
    });

    $(document).on('click', '.btn-regenerar-individual', function () {
        const doc = $(this).data('doc');
        const serie = $(this).data('serie');
        const tipo = $(this).data('tipo');

        sicConfirmar({
            title: 'Regenerar Asientos desde Cero',
            text: 'Se inactivarán los asientos previos de ' + serie + ' (' + tipo + ') y se regenerarán completamente.',
            confirmText: 'Sí, Regenerar'
        }, function () {
            sicAjaxPost('/ajax-regenerar-asiento-liquidacion-individual', {
                _token: token(),
                idopcion: idopcion(),
                cod_documento_ctble: doc
            }, {
                mensaje: 'Regenerando asientos...',
                onSuccess: function (r) {
                    Swal.fire('Éxito', (r.message || 'Regenerado correctamente.') + ' Asientos creados: ' + (r.total_asientos_creados || 0), 'success')
                        .then(buscarValidacion);
                }
            });
        });
    });

    $(document).on('click', '.btn-solucionar-duplicados', function () {
        const doc = $(this).data('doc');
        const serie = $(this).data('serie');

        sicConfirmar({
            title: 'Depurar Asientos Duplicados',
            text: 'Se inactivarán los asientos duplicados de ' + serie + ', conservando únicamente el más reciente por tipo.',
            confirmText: 'Depurar Duplicados'
        }, function () {
            sicAjaxPost('/ajax-solucionar-duplicados-liquidacion', {
                _token: token(),
                idopcion: idopcion(),
                cod_documento_ctble: doc
            }, {
                mensaje: 'Depurando duplicados...',
                onSuccess: function (r) {
                    Swal.fire('Éxito', r.message || 'Duplicados depurados.', 'success').then(buscarValidacion);
                }
            });
        });
    });

    // Acciones Masivas
    $('#btnGenerarFaltantesMasivo').on('click', function () {
        const fi = $('#fecha_inicio').val();
        const ff = $('#fecha_fin').val();
        sicConfirmar({
            title: 'Generar Asientos Faltantes Masivo',
            text: 'Se generarán los asientos faltantes para todas las liquidaciones del ' + fi + ' al ' + ff + '.',
            confirmText: 'Generar Todos los Faltantes'
        }, function () {
            sicAjaxPost('/ajax-generar-asientos-liquidaciones-masivo-val', {
                _token: token(),
                idopcion: idopcion(),
                fecha_inicio: fi,
                fecha_fin: ff
            }, {
                btn: '#btnGenerarFaltantesMasivo',
                mensaje: 'Generando asientos faltantes masivamente...',
                onSuccess: function (r) {
                    const detalle = 'Procesados: ' + (r.total_procesados || 0) +
                        ' | Anticipos: ' + (r.total_anticipos || 0) +
                        ' | Deducciones: ' + (r.total_deducciones || 0) +
                        ' | Normal: ' + (r.total_estandar || 0) +
                        ' | Asientos creados: ' + (r.total_asientos_creados || 0);
                    Swal.fire('Proceso Masivo Completado', (r.mensaje || '') + '\n' + detalle, 'success').then(buscarValidacion);
                }
            });
        });
    });

    $('#btnDepurarDuplicadosMasivo').on('click', function () {
        const fi = $('#fecha_inicio').val();
        const ff = $('#fecha_fin').val();
        sicConfirmar({
            title: 'Depurar Asientos Duplicados Masivo',
            text: 'Se depurarán todos los duplicados del ' + fi + ' al ' + ff + ', dejando el asiento más reciente por tipo.',
            confirmText: 'Depurar Duplicados Masivo'
        }, function () {
            sicAjaxPost('/ajax-depurar-duplicados-liquidaciones-masivo', {
                _token: token(),
                idopcion: idopcion(),
                fecha_inicio: fi,
                fecha_fin: ff
            }, {
                btn: '#btnDepurarDuplicadosMasivo',
                mensaje: 'Depurando duplicados masivamente...',
                onSuccess: function (r) {
                    Swal.fire('Depuración Completada', r.message || 'Duplicados depurados.', 'success').then(buscarValidacion);
                }
            });
        });
    });

    $('#btnRegenerarTodoMasivo').on('click', function () {
        const fi = $('#fecha_inicio').val();
        const ff = $('#fecha_fin').val();
        sicConfirmar({
            title: '¡ATENCIÓN! Regenerar Todo el Período',
            text: 'Se inactivarán y regenerarán TODOS los asientos de liquidaciones del ' + fi + ' al ' + ff + '.',
            confirmText: 'Sí, Regenerar Todo'
        }, function () {
            sicAjaxPost('/ajax-regenerar-asientos-liquidaciones-masivo-val', {
                _token: token(),
                idopcion: idopcion(),
                fecha_inicio: fi,
                fecha_fin: ff
            }, {
                btn: '#btnRegenerarTodoMasivo',
                mensaje: 'Regenerando asientos del período...',
                onSuccess: function (r) {
                    const detalle = 'Procesados: ' + (r.total_procesados || 0) + ' | Asientos creados: ' + (r.total_asientos_creados || 0);
                    Swal.fire('Regeneración Completada', (r.mensaje || '') + '\n' + detalle, 'success').then(buscarValidacion);
                }
            });
        });
    });

    // Carga inicial automática deshabilitada (el usuario presiona Buscar)
    // buscarValidacion();
});
