$(function () {
    'use strict';

    const $raiz = $('#validacion_retenciones');
    if (!$raiz.length) return;

    const tablaEl = document.getElementById('tablaValidacionRetenciones');
    const modalEl = document.getElementById('modalDetalleAsientosRet');
    const $modalContent = $('#modalDetalleAsientosRetContent');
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

    function fmt3(v) {
        return num(v).toLocaleString('en-US', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
    }

    function fmtFecha(val) {
        if (!val) return '';
        const f = String(val).substring(0, 10).split('-');
        return f.length === 3 ? (f[2] + '/' + f[1] + '/' + f[0]) : val;
    }

    // 12 columnas exactas de proyecto/meta
    const tabla = sicCrearTabla(tablaEl, {
        data: [],
        pagination: false,
        placeholder: 'Pulse Validar Retenciones para ejecutar el diagnóstico.',
        rowFormatter: function (row) {
            if (String(row.getData().ESTADO_VALIDACION || '') !== 'CORRECTO') {
                row.getElement().classList.add('sic-fila-inconsistente');
            }
        },
        columns: [
            { title: '#', field: '_idx', width: 55, hozAlign: 'center', frozen: true },
            {
                title: 'SERIE-NÚMERO',
                field: 'NRO_DOC',
                width: 155,
                hozAlign: 'center',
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
                title: 'PROVEEDOR RETENIDO',
                field: 'TXT_EMPR_RECEPTOR',
                minWidth: 220,
                headerFilter: 'input',
                formatter: function (cell) {
                    const d = cell.getRow().getData();
                    const ruc = d.NRO_RUC_RECEPTOR ? 'RUC: ' + d.NRO_RUC_RECEPTOR : '';
                    const rel = parseInt(d.IND_RELACIONADO || 0, 10) === 1
                        ? ' <span class="badge bg-info text-dark">RELACIONADA</span>'
                        : '';
                    return '<div class="fw-semibold">' + (d.TXT_EMPR_RECEPTOR || '') + '</div>' +
                        '<small class="text-muted">' + ruc + '</small>' + rel;
                }
            },
            { title: 'CENTRO', field: 'NOM_CENTRO', width: 130, headerFilter: 'input' },
            {
                title: 'MONEDA',
                field: 'TXT_MONEDA',
                width: 100,
                hozAlign: 'center',
                headerFilter: 'input',
                formatter: function (cell) {
                    const v = String(cell.getValue() || '').toUpperCase();
                    if (v === 'SOLES') return '<span class="badge bg-success-subtle text-success border border-success-subtle">SOLES</span>';
                    return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle">DÓLARES</span>';
                }
            },
            {
                title: 'T.C.',
                field: 'CAN_TIPO_CAMBIO',
                width: 85,
                hozAlign: 'right',
                cssClass: 'sic-num',
                formatter: function (cell) { return fmt3(cell.getValue()); }
            },
            {
                title: 'TOTAL RET.',
                field: 'CAN_TOTAL',
                width: 120,
                hozAlign: 'right',
                cssClass: 'sic-num',
                formatter: function (cell) {
                    const d = cell.getRow().getData();
                    const pref = String(d.TXT_MONEDA || '').toUpperCase() === 'DOLARES' ? '$ ' : 'S/ ';
                    return pref + fmt2(cell.getValue());
                }
            },
            {
                title: 'MONTO MN (S/)',
                field: 'MONTO_ESPERADO_MN',
                width: 130,
                hozAlign: 'right',
                cssClass: 'sic-num',
                formatter: function (cell) { return 'S/ ' + fmt2(cell.getValue()); },
                bottomCalc: 'sum',
                bottomCalcFormatter: function (cell) { return 'S/ ' + fmt2(cell.getValue()); }
            },
            {
                title: 'ASIENTO DIARIO',
                field: 'COD_ASIENTO',
                width: 180,
                hozAlign: 'center',
                headerFilter: 'input',
                formatter: function (cell) {
                    const d = cell.getRow().getData();
                    const cant = parseInt(d.CANT_ASIENTOS || 0, 10);
                    if (cant === 1) {
                        return '<a href="#" class="badge bg-light text-primary border btn-ver-asiento-modal" data-doc="' + d.COD_DOCUMENTO_CTBLE + '">' + (d.COD_ASIENTO || '') + '</a>' +
                            '<small class="d-block text-muted">Nro: ' + (d.NRO_ASIENTO || '-') + ' | S/ ' + fmt2(d.TOTAL_ASIENTO_DEBE) + '</small>';
                    }
                    if (cant > 1) {
                        return '<span class="badge bg-danger">' + cant + ' DUPLICADOS</span>' +
                            '<small class="d-block text-muted">' + (d.LISTA_ASIENTOS || '') + '</small>';
                    }
                    return '<span class="badge bg-danger">SIN ASIENTO</span>';
                }
            },
            {
                title: 'ESTADO / DIAGNÓSTICO',
                field: 'ESTADO_VALIDACION',
                minWidth: 195,
                hozAlign: 'center',
                headerFilter: 'input',
                formatter: function (cell) {
                    const d = cell.getRow().getData();
                    const est = String(d.ESTADO_VALIDACION || '');
                    const map = {
                        CORRECTO: ['bg-success', 'CORRECTO'],
                        DUPLICADO: ['bg-danger', 'DUPLICADO'],
                        SIN_ASIENTO: ['bg-danger', 'SIN ASIENTO'],
                        DESCUADRADO: ['bg-warning text-dark', 'DESCUADRADO']
                    };
                    const cfg = map[est] || ['bg-secondary', est];
                    const msg = (est !== 'CORRECTO' && d.MENSAJE_ESTADO)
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
                    if (est === 'SIN_ASIENTO') {
                        html += '<button type="button" class="btn btn-sm btn-outline-success py-0 px-2 btn-generar-individual" data-doc="' + d.COD_DOCUMENTO_CTBLE + '" data-serie="' + serie + '" title="Generar asiento"><i class="ri-flashlight-line"></i></button>';
                    }
                    if (est === 'DUPLICADO') {
                        html += '<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 btn-solucionar-duplicados" data-doc="' + d.COD_DOCUMENTO_CTBLE + '" data-serie="' + serie + '" title="Depurar duplicados"><i class="ri-brush-line"></i></button>';
                    }
                    html += '<button type="button" class="btn btn-sm btn-outline-warning py-0 px-2 btn-regenerar-individual" data-doc="' + d.COD_DOCUMENTO_CTBLE + '" data-serie="' + serie + '" title="Regenerar desde cero"><i class="ri-refresh-line"></i></button>';
                    html += '</div>';
                    return html;
                }
            }
        ]
    });

    function renderKpisYBarra(kpi) {
        const tot = parseInt(kpi.total_retenciones || 0, 10);
        const pct = tot > 0 ? ((kpi.total_correctos / tot) * 100).toFixed(1) : '0.0';

        $('#kpiValidacionRet').removeClass('d-none').html(
            '<div class="col-12 col-sm-6 col-lg-3"><div class="sic-kpi-grad sic-kpi-grad-blue" data-kpi="todos" style="cursor:pointer;"><div class="sic-kpi-lbl">Total Retenciones</div><div class="sic-kpi-val">' + tot.toLocaleString() + '</div><div class="sic-kpi-sub">Monto Total: S/ ' + fmt2(kpi.total_monto_retenciones) + '</div><i class="ri-receipt-line sic-kpi-icon"></i></div></div>' +
            '<div class="col-12 col-sm-6 col-lg-3"><div class="sic-kpi-grad sic-kpi-grad-green" data-kpi="correctos" style="cursor:pointer;"><div class="sic-kpi-lbl">Asientos Correctos</div><div class="sic-kpi-val">' + kpi.total_correctos.toLocaleString() + '</div><div class="sic-kpi-sub">' + pct + '% de conformidad total</div><i class="ri-checkbox-circle-line sic-kpi-icon"></i></div></div>' +
            '<div class="col-12 col-sm-4 col-lg-2"><div class="sic-kpi-grad sic-kpi-grad-red" data-kpi="falta" style="cursor:pointer;"><div class="sic-kpi-lbl">Sin Asiento</div><div class="sic-kpi-val">' + kpi.total_sin_asiento.toLocaleString() + '</div><div class="sic-kpi-sub">Pendientes de generar</div><i class="ri-error-warning-line sic-kpi-icon"></i></div></div>' +
            '<div class="col-12 col-sm-4 col-lg-2"><div class="sic-kpi-grad sic-kpi-grad-purple" data-kpi="duplicados" style="cursor:pointer;"><div class="sic-kpi-lbl">Con Duplicados</div><div class="sic-kpi-val">' + kpi.total_duplicados.toLocaleString() + '</div><div class="sic-kpi-sub">Requieren depuración</div><i class="ri-file-copy-2-line sic-kpi-icon"></i></div></div>' +
            '<div class="col-12 col-sm-4 col-lg-2"><div class="sic-kpi-grad sic-kpi-grad-orange" data-kpi="descuadrados" style="cursor:pointer;"><div class="sic-kpi-lbl">Descuadrados / Dif.</div><div class="sic-kpi-val">' + kpi.total_descuadrados.toLocaleString() + '</div><div class="sic-kpi-sub">Diferencia de monto</div><i class="ri-scales-3-line sic-kpi-icon"></i></div></div>'
        );

        $('#kpiValidacionRet').off('click', '.sic-kpi-grad').on('click', '.sic-kpi-grad', function () {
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

        $('#barraMasivaVR').removeClass('d-none');
        $('#lblTotalAnalizadosVR').text('Comprobantes de Retención Analizados: ' + tot + ' registro(s)');

        if (kpi.total_sin_asiento > 0) {
            $('#btnGenerarFaltantesMasivoVR').removeClass('d-none');
            $('#txtGenerarFaltantesMasivoVR').text('Generar Asientos Faltantes (' + kpi.total_sin_asiento + ')');
        } else {
            $('#btnGenerarFaltantesMasivoVR').addClass('d-none');
        }

        if (kpi.total_duplicados > 0) {
            $('#btnDepurarDuplicadosMasivoVR').removeClass('d-none');
            $('#txtDepurarDuplicadosMasivoVR').text('Depurar Duplicados (' + kpi.total_duplicados + ')');
        } else {
            $('#btnDepurarDuplicadosMasivoVR').addClass('d-none');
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

        sicAjaxPost('/ajax-buscar-validacion-retenciones', {
            _token: token(),
            idopcion: idopcion(),
            fecha_inicio: fi,
            fecha_fin: ff,
            estado_validacion: $('#estado_validacion').val() || 'INCONSISTENCIAS'
        }, {
            btn: '#btnBuscarVR',
            mensaje: 'Validando comprobantes de retención...',
            onSuccess: function (r) {
                const data = r.data || [];
                tabla.setData(data);
                if (r.kpi) renderKpisYBarra(r.kpi);
                sicToast('Se analizaron ' + data.length + ' retención(es).', 'info');
            }
        });
    }

    $('#btnBuscarVR').on('click', buscarValidacion);

    $('#btnLimpiarVR').on('click', function () {
        $('#estado_validacion').val('INCONSISTENCIAS').trigger('change.select2');
        tabla.setData([]);
        $('#kpiValidacionRet, #barraMasivaVR').addClass('d-none');
        sicToast('Filtros restablecidos.', 'info');
    });

    $('#btnExcelVR').on('click', function () {
        if (!tabla.getDataCount()) {
            sicToast('No hay registros cargados para exportar.', 'warning');
            return;
        }
        sicDescargarExcel(tabla, 'Validacion_Retenciones', 'Validación Retenciones');
    });

    // Modal detalle
    $(document).on('click', '.btn-ver-asiento-modal', function (e) {
        e.preventDefault();
        const codDoc = $(this).data('doc');
        if (!codDoc) return;

        sicAjaxPost('/ajax-ver-detalle-asientos-retencion', {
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

    // Acciones individuales
    $(document).on('click', '.btn-generar-individual', function () {
        const doc = $(this).data('doc');
        const serie = $(this).data('serie');

        sicConfirmar({
            title: 'Generar Asiento de Retención',
            text: '¿Generar el asiento de diario para el comprobante ' + serie + '?',
            confirmText: 'Generar Asiento'
        }, function () {
            sicAjaxPost('/ajax-generar-asiento-retencion-individual', {
                _token: token(),
                idopcion: idopcion(),
                cod_documento_ctble: doc
            }, {
                mensaje: 'Generando asiento...',
                onSuccess: function (r) {
                    Swal.fire('Éxito', (r.message || 'Generado.') + ' Asientos generados: ' + (r.total_asientos_generados || 0), 'success')
                        .then(buscarValidacion);
                }
            });
        });
    });

    $(document).on('click', '.btn-regenerar-individual', function () {
        const doc = $(this).data('doc');
        const serie = $(this).data('serie');

        sicConfirmar({
            title: 'Regenerar Asiento de Retención',
            text: 'Se inactivará el asiento previo de ' + serie + ' y se regenerará desde cero.',
            confirmText: 'Sí, Regenerar'
        }, function () {
            sicAjaxPost('/ajax-regenerar-asiento-retencion-individual', {
                _token: token(),
                idopcion: idopcion(),
                cod_documento_ctble: doc
            }, {
                mensaje: 'Regenerando asiento...',
                onSuccess: function (r) {
                    Swal.fire('Éxito', r.message || 'Asiento regenerado.', 'success').then(buscarValidacion);
                }
            });
        });
    });

    $(document).on('click', '.btn-solucionar-duplicados', function () {
        const doc = $(this).data('doc');
        const serie = $(this).data('serie');

        sicConfirmar({
            title: 'Depurar Asientos Duplicados',
            text: 'Se inactivarán los asientos duplicados de ' + serie + ', conservando el más reciente.',
            confirmText: 'Depurar Duplicados'
        }, function () {
            sicAjaxPost('/ajax-solucionar-duplicados-retencion', {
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

    // Acciones masivas
    $('#btnGenerarFaltantesMasivoVR').on('click', function () {
        const fi = $('#fecha_inicio').val();
        const ff = $('#fecha_fin').val();
        sicConfirmar({
            title: 'Generación Masiva de Asientos Faltantes',
            text: 'Se generarán todos los asientos de retención faltantes del ' + fi + ' al ' + ff + '.',
            confirmText: 'Generar Faltantes'
        }, function () {
            sicAjaxPost('/ajax-generar-asientos-retenciones-masivo-val', {
                _token: token(),
                idopcion: idopcion(),
                fecha_inicio: fi,
                fecha_fin: ff
            }, {
                btn: '#btnGenerarFaltantesMasivoVR',
                mensaje: 'Generando asientos masivamente...',
                onSuccess: function (r) {
                    Swal.fire('Proceso Completado', (r.message || '') + ' | Asientos generados: ' + (r.total_asientos_generados || 0), 'success')
                        .then(buscarValidacion);
                }
            });
        });
    });

    $('#btnDepurarDuplicadosMasivoVR').on('click', function () {
        const fi = $('#fecha_inicio').val();
        const ff = $('#fecha_fin').val();
        sicConfirmar({
            title: 'Depuración Masiva de Asientos Duplicados',
            text: 'Se depurarán todos los duplicados de retenciones del ' + fi + ' al ' + ff + '.',
            confirmText: 'Depurar Duplicados'
        }, function () {
            sicAjaxPost('/ajax-depurar-duplicados-retenciones-masivo', {
                _token: token(),
                idopcion: idopcion(),
                fecha_inicio: fi,
                fecha_fin: ff
            }, {
                btn: '#btnDepurarDuplicadosMasivoVR',
                mensaje: 'Depurando duplicados masivamente...',
                onSuccess: function (r) {
                    Swal.fire('Depuración Completada', r.message || 'Duplicados depurados.', 'success').then(buscarValidacion);
                }
            });
        });
    });

    $('#btnRegenerarTodoMasivoVR').on('click', function () {
        const fi = $('#fecha_inicio').val();
        const ff = $('#fecha_fin').val();
        sicConfirmar({
            title: '¡ATENCIÓN! Regeneración Completa del Período',
            text: 'Se inactivarán y regenerarán TODOS los asientos de retención del ' + fi + ' al ' + ff + '.',
            confirmText: 'Sí, Regenerar Todo'
        }, function () {
            sicAjaxPost('/ajax-regenerar-asientos-retenciones-masivo-val', {
                _token: token(),
                idopcion: idopcion(),
                fecha_inicio: fi,
                fecha_fin: ff
            }, {
                btn: '#btnRegenerarTodoMasivoVR',
                mensaje: 'Regenerando asientos del período...',
                onSuccess: function (r) {
                    Swal.fire('Regeneración Completada', (r.message || '') + ' | Asientos generados: ' + (r.total_asientos_generados || 0), 'success')
                        .then(buscarValidacion);
                }
            });
        });
    });

    // Carga inicial automática deshabilitada (el usuario presiona Buscar)
    // buscarValidacion();
});
