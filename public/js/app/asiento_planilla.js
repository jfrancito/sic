/* =========================================================================
   Opción: Asiento Laborales / Planillas
   Ruta principal: /gestion-asiento-planilla/{idopcion}
   Usa helpers globales SIC (general.js):
   sicCrearTabla, sicDescargarExcel, sicAjaxPost, sicConfirmar, sicToast,
   sicInitSelect2, abrircargando, cerrarcargando, ruta
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#asientoplanilla');
    if (!$root.length) { return; }

    var idopcion       = $('#idopcion').val() || $root.attr('data-idopcion') || '';
    var empresaPlaId   = $root.attr('data-empresa-pla') || '';
    var tablaEl        = document.getElementById('tablaAsientoPlanilla');
    var modalAsientoEl = document.getElementById('modalAsientoPlanilla');
    var modalVerifEl   = document.getElementById('modalVerificacionPlanilla');
    var tablaPeriodos  = null;
    var tablaCabModal  = null;
    var tablaDetModal  = null;

    function token() { return $('#token').val() || $('meta[name="csrf-token"]').attr('content'); }
    function ruta(path) { return (window.baseUrl || '').replace(/\/$/, '') + path; }
    function esc(v)  { return $('<span>').text(v === null || v === undefined ? '' : String(v)).html(); }
    function fmtNum(v) {
        var n = parseFloat(v);
        if (isNaN(n)) { n = 0; }
        return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    function fmtFechaDmy(ymd) {
        if (!ymd) { return ''; }
        var p = String(ymd).substring(0, 10).split('-');
        return p.length === 3 ? (p[2] + '-' + p[1] + '-' + p[0]) : ymd;
    }

    sicInitSelect2($root);

    var datosIniciales = [];
    try { datosIniciales = JSON.parse(tablaEl.getAttribute('data-periodos') || '[]'); } catch (e) {}

    // Orden y columnas exactas de meta (alistaplanilla.blade.php):
    // 1. Item | 2. Periodo | 3. Nombre | 4. Año | 5. Mes | 6. Fecha Inicio | 7. Fecha Fin | 8. Opcion
    tablaPeriodos = sicCrearTabla(tablaEl, {
        data: datosIniciales,
        placeholder: 'No se encontraron periodos contables disponibles.',
        columns: [
            {
                title: 'Item',
                field: 'ITEM',
                width: 85,
                hozAlign: 'center',
                headerHozAlign: 'center',
                frozen: true
            },
            {
                title: 'Periodo',
                field: 'TXT_CODIGO',
                width: 135,
                hozAlign: 'center',
                headerHozAlign: 'center',
                headerFilter: 'input',
                headerFilterPlaceholder: 'Periodo…',
                formatter: function (cell) {
                    return '<span class="sic-badge-cuenta">' + esc(cell.getValue()) + '</span>';
                }
            },
            {
                title: 'Nombre',
                field: 'TXT_NOMBRE',
                minWidth: 260,
                widthGrow: 2,
                headerFilter: 'input',
                headerFilterPlaceholder: 'Nombre…',
                formatter: function (cell) {
                    return '<span class="fw-semibold">' + esc(cell.getValue()) + '</span>';
                }
            },
            {
                title: 'Año',
                field: 'COD_ANIO',
                width: 95,
                hozAlign: 'center',
                headerHozAlign: 'center',
                headerFilter: 'input',
                headerFilterPlaceholder: 'Año…'
            },
            {
                title: 'Mes',
                field: 'COD_MES',
                width: 85,
                hozAlign: 'center',
                headerHozAlign: 'center',
                headerFilter: 'input',
                headerFilterPlaceholder: 'Mes…'
            },
            {
                title: 'Fecha Inicio',
                field: 'FEC_INICIO',
                width: 135,
                hozAlign: 'center',
                headerHozAlign: 'center',
                headerFilter: 'input',
                headerFilterPlaceholder: 'Inicio…'
            },
            {
                title: 'Fecha Fin',
                field: 'FEC_FIN',
                width: 135,
                hozAlign: 'center',
                headerHozAlign: 'center',
                headerFilter: 'input',
                headerFilterPlaceholder: 'Fin…'
            },
            {
                title: 'Opcion',
                field: 'COD_PERIODO',
                width: 150,
                hozAlign: 'center',
                headerHozAlign: 'center',
                headerSort: false,
                download: false,
                cssClass: 'sic-ap-col-accion',
                formatter: function (cell) {
                    var d    = cell.getRow().getData();
                    var codP = esc(d.COD_PERIODO);
                    var opt  = esc(idopcion);
                    var empP = esc(empresaPlaId);

                    var urlCC    = ruta('/gestion-configuracion-centro-costo-trabajador/' + opt + '/' + codP);
                    var urlPlame = ruta('/descargar-declaracion-plame/' + opt + '/' + codP);
                    var urlPla   = ruta('/descargar-planilla/' + opt + '/' + codP);
                    var urlVac   = ruta('/descargar-vacaciones/' + opt + '/' + codP + '/' + (empP || '0'));

                    return '' +
                        '<div class="dropdown sic-ap-dropdown">' +
                            '<button type="button" class="sic-btn sic-btn-soft sic-ap-btn-accion dropdown-toggle" ' +
                                'data-bs-toggle="dropdown" data-bs-auto-close="true" ' +
                                'data-bs-popper-config=\'{"strategy":"fixed"}\' aria-expanded="false">' +
                                '<i class="bi bi-gear-fill"></i> Acción' +
                            '</button>' +
                            '<ul class="dropdown-menu dropdown-menu-end sic-ap-menu shadow-sm">' +
                                '<li><a class="dropdown-item" href="' + urlCC + '" target="_blank">' +
                                    '<i class="bi bi-sliders text-primary"></i> Configuración Centro Costo' +
                                '</a></li>' +
                                '<li><hr class="dropdown-divider"></li>' +
                                '<li><a class="dropdown-item crearcuentacontableverificacion" href="#" data_opcion="' + opt + '" data_codperiodo="' + codP + '">' +
                                    '<i class="bi bi-check2-square text-info"></i> Verificación (01)' +
                                '</a></li>' +
                                '<li><a class="dropdown-item crearcuentacontableplanilla" href="#" data_opcion="' + opt + '" data_codperiodo="' + codP + '">' +
                                    '<i class="bi bi-journal-plus text-primary"></i> Crear Asiento Planilla (02)' +
                                '</a></li>' +
                                '<li><a class="dropdown-item crearcuentacontableliquidacion" href="#" data_opcion="' + opt + '" data_codperiodo="' + codP + '">' +
                                    '<i class="bi bi-journal-minus text-warning"></i> Crear Asiento Liquidación (03)' +
                                '</a></li>' +
                                '<li><a class="dropdown-item crearcuentacontablegratificacion" href="#" data_opcion="' + opt + '" data_codperiodo="' + codP + '">' +
                                    '<i class="bi bi-gift text-success"></i> Crear Asiento Gratificación (04)' +
                                '</a></li>' +
                                '<li><a class="dropdown-item crearcuentacontablects" href="#" data_opcion="' + opt + '" data_codperiodo="' + codP + '">' +
                                    '<i class="bi bi-bank text-secondary"></i> Crear Asiento CTS (05)' +
                                '</a></li>' +
                                '<li><a class="dropdown-item crearcuentacontablevacaciones" href="#" data_opcion="' + opt + '" data_codperiodo="' + codP + '">' +
                                    '<i class="bi bi-sun text-warning"></i> Crear Asiento Vacaciones (06)' +
                                '</a></li>' +
                                '<li><hr class="dropdown-divider"></li>' +
                                '<li><a class="dropdown-item descargarPlameXlsx" href="#" data-url="' + urlPlame + '">' +
                                    '<i class="bi bi-file-earmark-excel text-success"></i> Descargar Plame' +
                                '</a></li>' +
                                '<li><a class="dropdown-item descargarPlanillaXlsx" href="#" data-url="' + urlPla + '">' +
                                    '<i class="bi bi-file-earmark-spreadsheet text-success"></i> Descargar Planilla' +
                                '</a></li>' +
                                '<li><a class="dropdown-item descargarVacacionesXlsx" href="#" data-url="' + urlVac + '">' +
                                    '<i class="bi bi-file-earmark-bar-graph text-success"></i> Descargar Vacaciones' +
                                '</a></li>' +
                            '</ul>' +
                        '</div>';
                }
            }
        ]
    });

    function aplicarFiltroRapido() {
        if (!tablaPeriodos) { return; }
        var q = ($('#filtroPeriodoPlanillaTexto').val() || '').toLowerCase().trim();
        if (!q) {
            tablaPeriodos.clearFilter();
            return;
        }
        tablaPeriodos.setFilter(function (d) {
            return ['TXT_CODIGO', 'TXT_NOMBRE', 'COD_ANIO', 'COD_MES', 'FEC_INICIO', 'FEC_FIN']
                .some(function (k) { return String(d[k] || '').toLowerCase().indexOf(q) !== -1; });
        });
    }

    $('#filtroPeriodoPlanillaTexto').on('input', aplicarFiltroRapido);

    function recargarPeriodos(btn) {
        var anio = $('#filtro_anio_planilla').val() || '';
        sicAjaxPost('/ajax-asiento-planilla', {
            _token: token(),
            idopcion: idopcion,
            anio: anio
        }, {
            mensaje: 'Cargando periodos contables…',
            btn: btn || null,
            onSuccess: function (r) {
                if (r && r.success && tablaPeriodos) {
                    var filas = r.data || [];
                    tablaPeriodos.setData(filas).then(function () {
                        aplicarFiltroRapido();
                    });
                    sicToast('Periodos actualizados (' + filas.length + ' registros).', 'success');
                } else {
                    sicToast((r && r.message) ? r.message : 'No se pudo cargar la lista de periodos.', 'error');
                }
            }
        });
    }

    $('#filtro_anio_planilla').on('change', function () {
        recargarPeriodos(null);
    });

    $root.on('click', '.buscarperiodosplanilla', function (e) {
        e.preventDefault();
        recargarPeriodos($(this));
    });

    $root.on('click', '.descargarperiodosplanilla', function (e) {
        e.preventDefault();
        var filas = tablaPeriodos ? (tablaPeriodos.getData('active') || []) : [];
        if (!filas.length) {
            Swal.fire({
                icon: 'info',
                title: 'Sin datos para exportar',
                text: 'No hay periodos visibles para exportar.',
                confirmButtonColor: '#1d3a6d'
            });
            return;
        }
        sicDescargarExcel(tablaPeriodos, 'Periodos_Asientos_Laborales', 'PERIODOS');
    });

    // ═══════════════════════════════════════════════════════════════════════
    // CARGA DE MODALES (01..06)
    // ═══════════════════════════════════════════════════════════════════════
    function abrirModalHtml(urlPath, payload, modalEl, containerSelector, mensajeLoader, afterRender) {
        abrircargando(mensajeLoader || 'Procesando cálculo contable…');
        $.ajax({
            type: 'POST',
            url: ruta(urlPath),
            data: payload,
            success: function (html) {
                cerrarcargando();
                if (typeof html === 'object' && html && html.success === false) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Atención',
                        text: html.message || 'No se pudo procesar la solicitud.',
                        confirmButtonColor: '#1d3a6d'
                    });
                    return;
                }
                $(containerSelector).html(html);
                var instance = bootstrap.Modal.getOrCreateInstance(modalEl);
                instance.show();
                if (typeof afterRender === 'function') {
                    // Esperar que el modal sea visible para que Tabulator calcule anchos correctamente
                    $(modalEl).one('shown.bs.modal', function () {
                        afterRender();
                    });
                }
            },
            error: function (xhr) {
                cerrarcargando();
                if (xhr.status === 401 || xhr.status === 419) {
                    window.location.href = ruta('/login');
                    return;
                }
                var msg = 'Ocurrió un error al consultar el asiento contable.';
                try {
                    var j = JSON.parse(xhr.responseText);
                    if (j && j.message) { msg = j.message; }
                } catch (err) {}
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: msg,
                    confirmButtonColor: '#1d3a6d'
                });
            }
        });
    }

    function inicializarTablasModalAsiento() {
        var cabEl = document.getElementById('tablaCabeceraAsientoModal');
        var detEl = document.getElementById('tablaDetalleAsientoModal');

        if (tablaCabModal) { try { tablaCabModal.destroy(); } catch (e) {} tablaCabModal = null; }
        if (tablaDetModal) { try { tablaDetModal.destroy(); } catch (e) {} tablaDetModal = null; }

        if (cabEl) {
            var dataCab = [];
            try { dataCab = JSON.parse(cabEl.getAttribute('data-cabecera') || '[]'); } catch (e) {}

            // Columnas exactas de meta: Periodo | Fecha | Glosa | Moneda | T.C. | Total Debe | Total Haber
            tablaCabModal = sicCrearTabla(cabEl, {
                data: dataCab,
                height: 'auto',
                pagination: false,
                columns: [
                    { title: 'Periodo', field: 'nombre_periodo', minWidth: 160 },
                    {
                        title: 'Fecha',
                        field: 'fecha',
                        width: 110,
                        hozAlign: 'center',
                        headerHozAlign: 'center',
                        formatter: function (c) { return esc(fmtFechaDmy(c.getValue())); }
                    },
                    { title: 'Glosa', field: 'glosa', minWidth: 210 },
                    { title: 'Moneda', field: 'moneda', width: 95, hozAlign: 'center', headerHozAlign: 'center' },
                    {
                        title: 'T.C.',
                        field: 'tipo_cambio',
                        width: 90,
                        hozAlign: 'right',
                        headerHozAlign: 'right',
                        cssClass: 'sic-num',
                        formatter: function (c) {
                            var n = parseFloat(c.getValue());
                            return isNaN(n) ? '0.000' : n.toFixed(3);
                        }
                    },
                    {
                        title: 'Total Debe',
                        field: 'total_debe',
                        width: 135,
                        hozAlign: 'right',
                        headerHozAlign: 'right',
                        cssClass: 'sic-num fw-semibold',
                        formatter: function (c) { return fmtNum(c.getValue()); }
                    },
                    {
                        title: 'Total Haber',
                        field: 'total_haber',
                        width: 135,
                        hozAlign: 'right',
                        headerHozAlign: 'right',
                        cssClass: 'sic-num fw-semibold',
                        formatter: function (c) { return fmtNum(c.getValue()); }
                    }
                ]
            });
        }

        if (detEl) {
            var dataDet = [];
            try { dataDet = JSON.parse(detEl.getAttribute('data-detalle') || '[]'); } catch (e) {}

            // Columnas exactas de meta: Linea | Cuenta | Glosa | Debe MN | Haber MN | Debe ME | Haber ME
            tablaDetModal = sicCrearTabla(detEl, {
                data: dataDet,
                height: '42vh',
                pagination: false,
                rowFormatter: function (row) {
                    var d = row.getData();
                    var esDestino = String(d.TXT_TIPO_REFERENCIA || '') === 'DESTINO';
                    row.getElement().classList.toggle('sic-ap-row-destino', esDestino);
                },
                columns: [
                    { title: 'Linea', field: 'NRO_LINEA', width: 75, hozAlign: 'center', headerHozAlign: 'center' },
                    {
                        title: 'Cuenta',
                        field: 'TXT_CUENTA_CONTABLE',
                        width: 120,
                        hozAlign: 'center',
                        headerHozAlign: 'center',
                        formatter: function (c) { return '<span class="sic-badge-cuenta">' + esc(c.getValue()) + '</span>'; }
                    },
                    { title: 'Glosa', field: 'TXT_GLOSA', minWidth: 260 },
                    {
                        title: 'Debe MN',
                        field: 'CAN_DEBE_MN',
                        width: 125,
                        hozAlign: 'right',
                        headerHozAlign: 'right',
                        cssClass: 'sic-num',
                        bottomCalc: 'sum',
                        bottomCalcFormatter: function (c) { return fmtNum(c.getValue()); },
                        formatter: function (c) { return fmtNum(c.getValue()); }
                    },
                    {
                        title: 'Haber MN',
                        field: 'CAN_HABER_MN',
                        width: 125,
                        hozAlign: 'right',
                        headerHozAlign: 'right',
                        cssClass: 'sic-num',
                        bottomCalc: 'sum',
                        bottomCalcFormatter: function (c) { return fmtNum(c.getValue()); },
                        formatter: function (c) { return fmtNum(c.getValue()); }
                    },
                    {
                        title: 'Debe ME',
                        field: 'CAN_DEBE_ME',
                        width: 125,
                        hozAlign: 'right',
                        headerHozAlign: 'right',
                        cssClass: 'sic-num',
                        bottomCalc: 'sum',
                        bottomCalcFormatter: function (c) { return fmtNum(c.getValue()); },
                        formatter: function (c) { return fmtNum(c.getValue()); }
                    },
                    {
                        title: 'Haber ME',
                        field: 'CAN_HABER_ME',
                        width: 125,
                        hozAlign: 'right',
                        headerHozAlign: 'right',
                        cssClass: 'sic-num',
                        bottomCalc: 'sum',
                        bottomCalcFormatter: function (c) { return fmtNum(c.getValue()); },
                        formatter: function (c) { return fmtNum(c.getValue()); }
                    }
                ]
            });
        }
    }

    function payloadDesdeLink($el) {
        return {
            _token: token(),
            idopcion: idopcion,
            data_opcion: $el.attr('data_opcion') || idopcion,
            data_codperiodo: $el.attr('data_codperiodo') || ''
        };
    }

    // 01. Verificación
    $(document).on('click', '.crearcuentacontableverificacion', function (e) {
        e.preventDefault();
        abrirModalHtml(
            '/ajax-modal-verificacion-planilla-crear',
            payloadDesdeLink($(this)),
            modalVerifEl,
            '#modalVerificacionPlanillaContainer',
            'Generando verificación y ajustes del periodo…'
        );
    });

    // 02. Planilla
    $(document).on('click', '.crearcuentacontableplanilla', function (e) {
        e.preventDefault();
        abrirModalHtml(
            '/ajax-modal-asiento-planilla-crear',
            payloadDesdeLink($(this)),
            modalAsientoEl,
            '#modalAsientoPlanillaContainer',
            'Calculando Asiento de Planillas…',
            inicializarTablasModalAsiento
        );
    });

    // 03. Liquidación
    $(document).on('click', '.crearcuentacontableliquidacion', function (e) {
        e.preventDefault();
        abrirModalHtml(
            '/ajax-modal-asiento-liquidacion-crear',
            payloadDesdeLink($(this)),
            modalAsientoEl,
            '#modalAsientoPlanillaContainer',
            'Calculando Asiento de Liquidación…',
            inicializarTablasModalAsiento
        );
    });

    // 04. Gratificación
    $(document).on('click', '.crearcuentacontablegratificacion', function (e) {
        e.preventDefault();
        abrirModalHtml(
            '/ajax-modal-asiento-gratificacion-crear',
            payloadDesdeLink($(this)),
            modalAsientoEl,
            '#modalAsientoPlanillaContainer',
            'Calculando Asiento de Gratificación…',
            inicializarTablasModalAsiento
        );
    });

    // 05. CTS
    $(document).on('click', '.crearcuentacontablects', function (e) {
        e.preventDefault();
        abrirModalHtml(
            '/ajax-modal-asiento-cts-crear',
            payloadDesdeLink($(this)),
            modalAsientoEl,
            '#modalAsientoPlanillaContainer',
            'Calculando Asiento de CTS…',
            inicializarTablasModalAsiento
        );
    });

    // 06. Vacaciones
    $(document).on('click', '.crearcuentacontablevacaciones', function (e) {
        e.preventDefault();
        abrirModalHtml(
            '/ajax-modal-asiento-vacaciones-crear',
            payloadDesdeLink($(this)),
            modalAsientoEl,
            '#modalAsientoPlanillaContainer',
            'Calculando Asiento de Vacaciones…',
            inicializarTablasModalAsiento
        );
    });

    // ═══════════════════════════════════════════════════════════════════════
    // EXPORTACIONES .XLSX REALES CON EXCELJS (PLAME, PLANILLA, VACACIONES)
    // ═══════════════════════════════════════════════════════════════════════
    function _apDescargarBufferXlsx(wb, filename) {
        return wb.xlsx.writeBuffer().then(function (buffer) {
            var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
            var objUrl = window.URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = objUrl;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(objUrl);
        });
    }

    function _apEstiloCabecera(row, bgArgb) {
        row.height = 24;
        row.eachCell({ includeEmpty: true }, function (cell) {
            cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFFFFFFF' } };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: bgArgb || 'FF1D3A6D' } };
            cell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: true };
            cell.border = {
                top:    { style: 'thin',   color: { argb: 'FF0F254A' } },
                bottom: { style: 'medium', color: { argb: 'FFF59E0B' } },
                left:   { style: 'thin',   color: { argb: 'FF2E4E87' } },
                right:  { style: 'thin',   color: { argb: 'FF2E4E87' } }
            };
        });
    }

    function _apEstiloTotal(row, bgArgb, fontArgb) {
        row.height = 22;
        row.eachCell({ includeEmpty: true }, function (cell) {
            cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: fontArgb || 'FFFFFFFF' } };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: bgArgb || 'FF1D3A6D' } };
            cell.border = {
                top:    { style: 'thin', color: { argb: 'FF0F172A' } },
                bottom: { style: 'thin', color: { argb: 'FF0F172A' } },
                left:   { style: 'thin', color: { argb: 'FFCBD5E1' } },
                right:  { style: 'thin', color: { argb: 'FFCBD5E1' } }
            };
            if (typeof cell.value === 'number') {
                cell.numFmt = '#,##0.00';
                cell.alignment = { vertical: 'middle', horizontal: 'right' };
            } else {
                cell.alignment = { vertical: 'middle', horizontal: 'left' };
            }
        });
    }

    function _apAplicarEstiloFilaDatos(row, esPar) {
        row.height = 19;
        var thinBorder = {
            top:    { style: 'thin', color: { argb: 'FFE2E8F0' } },
            bottom: { style: 'thin', color: { argb: 'FFE2E8F0' } },
            left:   { style: 'thin', color: { argb: 'FFE2E8F0' } },
            right:  { style: 'thin', color: { argb: 'FFE2E8F0' } }
        };
        row.eachCell({ includeEmpty: true }, function (cell) {
            cell.font = { name: 'Calibri', size: 9.5, color: { argb: 'FF0F172A' } };
            cell.border = thinBorder;
            if (typeof cell.value === 'number') {
                cell.numFmt = '#,##0.00';
                cell.alignment = { vertical: 'middle', horizontal: 'right' };
            } else {
                cell.alignment = { vertical: 'middle', horizontal: 'left' };
            }
            if (esPar) {
                cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
            }
        });
    }

    // 1) Descargar PLAME (.xlsx multi-hoja: Resumen Plame + Consolidado Plame)
    $(document).on('click', '.descargarPlameXlsx', function (e) {
        e.preventDefault();
        var url = $(this).attr('data-url') || '';
        if (!url) { return; }
        if (typeof ExcelJS === 'undefined') {
            sicToast('No se pudo cargar el generador ExcelJS.', 'error');
            return;
        }
        abrircargando('Generando archivo Excel PLAME (.xlsx)…');
        $.ajax({
            type: 'GET',
            url: url,
            dataType: 'json',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function (res) {
                if (!res || !res.success) {
                    cerrarcargando();
                    Swal.fire({ icon: 'warning', title: 'Atención', text: (res && res.message) ? res.message : 'No se pudo generar el PLAME.', confirmButtonColor: '#1d3a6d' });
                    return;
                }
                try {
                    var wb = new ExcelJS.Workbook();
                    wb.creator = 'SIC - Sistema Integral Contable';
                    wb.created = new Date();

                    // Hoja 1: Resumen Plame
                    var ws1 = wb.addWorksheet('Resumen Plame', { views: [{ state: 'frozen', ySplit: 3 }] });
                    var totalCols = (res.cols_resumen || []).length;

                    var r1 = ws1.addRow(['RESUMEN PLAME - ' + (res.fecha || '')]);
                    ws1.mergeCells(1, 1, 1, totalCols);
                    _apEstiloCabecera(r1, 'FF1D3A6D');

                    var r2 = ws1.addRow(new Array(totalCols).fill(''));
                    r2.getCell(1).value  = 'DATOS DEL TRABAJADOR';
                    r2.getCell(9).value  = 'INGRESOS DE PERSONAL ACTIVO, DECLARADOS BAJO PLAME ( S/ )';
                    r2.getCell(33).value = 'INGRESOS DE PERSONAL LIQUIDADO, DECLARADO BAJO PLAME ( S/ )';
                    r2.getCell(40).value = 'DESCUENTOS DECLARADOS BAJO PLAME (- S/ )';
                    r2.getCell(58).value = 'APORTES';
                    ws1.mergeCells(2, 1, 2, 8);
                    ws1.mergeCells(2, 9, 2, 32);
                    ws1.mergeCells(2, 33, 2, 38);
                    ws1.mergeCells(2, 40, 2, 57);
                    ws1.mergeCells(2, 58, 2, totalCols);
                    _apEstiloCabecera(r2, 'FF334155');
                    r2.getCell(9).fill  = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF161574' } };
                    r2.getCell(33).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFC70039' } };
                    r2.getCell(40).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFF5733' } };

                    var r3 = ws1.addRow(res.cols_resumen || []);
                    _apEstiloCabecera(r3, 'FF16A782');

                    (res.filas_planilla || []).forEach(function (fila, idx) {
                        _apAplicarEstiloFilaDatos(ws1.addRow(fila), idx % 2 === 1);
                    });

                    var rTotP = ws1.addRow(res.totales_planilla || []);
                    ws1.mergeCells(rTotP.number, 1, rTotP.number, 8);
                    _apEstiloTotal(rTotP, 'FF1D3A6D', 'FFFFFFFF');

                    var rSecL = ws1.addRow(['LIQUIDACIONES']);
                    ws1.mergeCells(rSecL.number, 1, rSecL.number, totalCols);
                    _apEstiloCabecera(rSecL, 'FFC70039');

                    (res.filas_liquidaciones || []).forEach(function (fila, idx) {
                        _apAplicarEstiloFilaDatos(ws1.addRow(fila), idx % 2 === 1);
                    });

                    var rTotL = ws1.addRow(res.totales_liquidaciones || []);
                    ws1.mergeCells(rTotL.number, 1, rTotL.number, 8);
                    _apEstiloTotal(rTotL, 'FFE2E8F0', 'FF0F172A');

                    for (var ci = 1; ci <= totalCols; ci++) {
                        ws1.getColumn(ci).width = (ci === 2 || ci === 6) ? 34 : (ci === 41 ? 26 : 15);
                    }

                    // Hoja 2: Consolidado Plame
                    var ws2 = wb.addWorksheet('Consolidado Plame');
                    var rp1 = ws2.addRow(['CONSOLIDADO DE PENSIONES']);
                    ws2.mergeCells(rp1.number, 1, rp1.number, 7);
                    _apEstiloCabecera(rp1, 'FF475569');

                    _apEstiloCabecera(ws2.addRow(['CONCEPTOS', 'HABITAT', 'INTEGRA', 'PRIMA', 'PROFUTURO', 'SNP', 'BASE DE CÁLCULO']), 'FF1D3A6D');
                    (res.pensiones_rows || []).forEach(function (f, i) { _apAplicarEstiloFilaDatos(ws2.addRow(f), i % 2 === 1); });

                    var rpLiq = ws2.addRow(['LIQUIDACIONES BBSS']);
                    ws2.mergeCells(rpLiq.number, 1, rpLiq.number, 7);
                    _apEstiloCabecera(rpLiq, 'FF161574');
                    (res.pensiones_liq_rows || []).forEach(function (f, i) { _apAplicarEstiloFilaDatos(ws2.addRow(f), i % 2 === 1); });
                    _apEstiloTotal(ws2.addRow(res.pensiones_totales || []), 'FF1D3A6D', 'FFFFFFFF');

                    ws2.addRow([]);
                    ws2.addRow([]);

                    var rt1 = ws2.addRow(['CONSOLIDADO DE TRIBUTOS PLAME']);
                    ws2.mergeCells(rt1.number, 1, rt1.number, 8);
                    _apEstiloCabecera(rt1, 'FF475569');

                    _apEstiloCabecera(ws2.addRow(['CONCEPTOS', 'SNP', 'ESSALUD', 'VIDA', 'RENTA 5TA', 'RENTA 4TA', 'SENATI', 'BASE DE LBS']), 'FF1D3A6D');
                    (res.tributos_rows || []).forEach(function (f, i) { _apAplicarEstiloFilaDatos(ws2.addRow(f), i % 2 === 1); });

                    var rtLiq = ws2.addRow(['LIQUIDACIONES BBSS']);
                    ws2.mergeCells(rtLiq.number, 1, rtLiq.number, 8);
                    _apEstiloCabecera(rtLiq, 'FF161574');
                    (res.tributos_liq_rows || []).forEach(function (f, i) { _apAplicarEstiloFilaDatos(ws2.addRow(f), i % 2 === 1); });
                    _apEstiloTotal(ws2.addRow(res.tributos_totales || []), 'FF1D3A6D', 'FFFFFFFF');

                    ws2.getColumn(1).width = 44;
                    for (var c2 = 2; c2 <= 8; c2++) { ws2.getColumn(c2).width = 16; }

                    _apDescargarBufferXlsx(wb, res.filename || 'Resumen_Plame.xlsx').then(function () {
                        cerrarcargando();
                        sicToast('Excel PLAME (.xlsx) generado correctamente.');
                    });
                } catch (err) {
                    cerrarcargando();
                    sicToast('Error al generar Excel PLAME: ' + (err.message || err), 'error');
                }
            },
            error: function (xhr) {
                cerrarcargando();
                sicErrorAjax(xhr);
            }
        });
    });

    // 2) Descargar Planilla Mensual (.xlsx)
    $(document).on('click', '.descargarPlanillaXlsx', function (e) {
        e.preventDefault();
        var url = $(this).attr('data-url') || '';
        if (!url) { return; }
        if (typeof ExcelJS === 'undefined') {
            sicToast('No se pudo cargar el generador ExcelJS.', 'error');
            return;
        }
        abrircargando('Generando archivo Excel de Planilla Mensual (.xlsx)…');
        $.ajax({
            type: 'GET',
            url: url,
            dataType: 'json',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function (res) {
                if (!res || !res.success) {
                    cerrarcargando();
                    Swal.fire({ icon: 'warning', title: 'Atención', text: (res && res.message) ? res.message : 'No se pudo generar la Planilla.', confirmButtonColor: '#1d3a6d' });
                    return;
                }
                try {
                    var wb = new ExcelJS.Workbook();
                    wb.creator = 'SIC - Sistema Integral Contable';
                    wb.created = new Date();

                    var ws = wb.addWorksheet(String(res.sheet_name || 'Planilla').substring(0, 31), {
                        views: [{ state: 'frozen', ySplit: 2 }]
                    });

                    var headers = res.headers || [];
                    var rTit = ws.addRow([res.titulo || 'Reporte de Planilla']);
                    ws.mergeCells(1, 1, 1, Math.max(headers.length, 1));
                    _apEstiloCabecera(rTit, 'FF0C447C');

                    var rHdr = ws.addRow(headers);
                    _apEstiloCabecera(rHdr, 'FF1D3A6D');

                    (res.rows || []).forEach(function (fila, idx) {
                        _apAplicarEstiloFilaDatos(ws.addRow(fila), idx % 2 === 1);
                    });

                    var rTot = ws.addRow(res.totals || []);
                    _apEstiloTotal(rTot, 'FF1D3A6D', 'FFFFFFFF');

                    for (var c = 1; c <= headers.length; c++) {
                        ws.getColumn(c).width = (c === 2) ? 36 : (c === 1 ? 8 : (c <= 9 ? 20 : 15));
                    }
                    if (headers.length > 0) {
                        ws.autoFilter = { from: { row: 2, column: 1 }, to: { row: 2, column: headers.length } };
                    }

                    _apDescargarBufferXlsx(wb, res.filename || 'Reporte_Planilla.xlsx').then(function () {
                        cerrarcargando();
                        sicToast('Excel de Planilla (.xlsx) generado correctamente.');
                    });
                } catch (err) {
                    cerrarcargando();
                    sicToast('Error al generar Excel Planilla: ' + (err.message || err), 'error');
                }
            },
            error: function (xhr) {
                cerrarcargando();
                sicErrorAjax(xhr);
            }
        });
    });

    // 3) Descargar Vacaciones (.xlsx)
    $(document).on('click', '.descargarVacacionesXlsx', function (e) {
        e.preventDefault();
        var url = $(this).attr('data-url') || '';
        if (!url) { return; }
        if (typeof ExcelJS === 'undefined') {
            sicToast('No se pudo cargar el generador ExcelJS.', 'error');
            return;
        }
        abrircargando('Generando archivo Excel de Vacaciones (.xlsx)… Puede tardar unos segundos.');
        $.ajax({
            type: 'GET',
            url: url,
            dataType: 'json',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function (res) {
                if (!res || !res.success) {
                    cerrarcargando();
                    Swal.fire({ icon: 'warning', title: 'Atención', text: (res && res.message) ? res.message : 'No se pudo generar el reporte de Vacaciones.', confirmButtonColor: '#1d3a6d' });
                    return;
                }
                try {
                    var wb = new ExcelJS.Workbook();
                    wb.creator = 'SIC - Sistema Integral Contable';
                    wb.created = new Date();

                    var ws = wb.addWorksheet(String(res.sheet_name || 'Vacaciones').substring(0, 31), {
                        views: [{ state: 'frozen', ySplit: 4 }]
                    });

                    var totalCols = 51;
                    var r1 = ws.addRow([res.titulo || 'Reporte Remuneración Vacaciones']);
                    ws.mergeCells(1, 1, 1, totalCols);
                    _apEstiloCabecera(r1, 'FF0C447C');

                    var r2 = ws.addRow([res.subtitulo || 'Reporte de remuneraciones computables para vacaciones']);
                    ws.mergeCells(2, 1, 2, totalCols);
                    _apEstiloCabecera(r2, 'FF1D3A6D');

                    var rGrp = ws.addRow(new Array(totalCols).fill(''));
                    var grupos = [
                        { ini: 6,  fin: 12, lbl: 'HORAS EXTRAS',        bg: 'FFF9AA38' },
                        { ini: 13, fin: 19, lbl: 'BONOS',               bg: 'FF6677F0' },
                        { ini: 20, fin: 26, lbl: 'COMISIONES',          bg: 'FF2C3E50' },
                        { ini: 27, fin: 33, lbl: 'FERIADOS',            bg: 'FF7D3C98' },
                        { ini: 34, fin: 40, lbl: 'HORAS NOCTURNAS',     bg: 'FF607D8B' },
                        { ini: 41, fin: 47, lbl: 'BONIFICACIÓN AFECTA', bg: 'FF2471A3' },
                        { ini: 48, fin: 51, lbl: 'TOTALES',             bg: 'FFF9AA38' }
                    ];
                    _apEstiloCabecera(rGrp, 'FF1D3A6D');
                    grupos.forEach(function (g) {
                        rGrp.getCell(g.ini).value = g.lbl;
                        ws.mergeCells(3, g.ini, 3, g.fin);
                        rGrp.getCell(g.ini).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: g.bg } };
                    });

                    var meses = res.meses_lbl || ['M-6','M-5','M-4','M-3','M-2','M-1'];
                    var hdrs = ['N°', 'Trabajador', 'Dni', 'F.Ingreso', 'Básico'];
                    ['Prom.HoraE', 'Prom.Prod.', 'Prom. Comisión', 'Prom.FE', 'Prom.HNOCT', 'Prom.BF.AF'].forEach(function (p) {
                        meses.forEach(function (m) { hdrs.push(m); });
                        hdrs.push(p);
                    });
                    hdrs.push('Remun. Computable', 'Días Vacaciones', 'Total PLLA Vacaciones', 'PERIODO GOZADO');

                    var rHdr = ws.addRow(hdrs);
                    _apEstiloCabecera(rHdr, 'FF1D3A6D');

                    (res.rows || []).forEach(function (fila, idx) {
                        _apAplicarEstiloFilaDatos(ws.addRow(fila), idx % 2 === 1);
                    });

                    var rTot = ws.addRow(res.totals || []);
                    ws.mergeCells(rTot.number, 1, rTot.number, 5);
                    _apEstiloTotal(rTot, 'FFF9AA38', 'FF0F172A');

                    ws.getColumn(1).width = 7;
                    ws.getColumn(2).width = 36;
                    ws.getColumn(3).width = 13;
                    ws.getColumn(4).width = 13;
                    for (var c = 5; c <= totalCols; c++) { ws.getColumn(c).width = 13; }
                    ws.autoFilter = { from: { row: 4, column: 1 }, to: { row: 4, column: totalCols } };

                    _apDescargarBufferXlsx(wb, res.filename || 'Reporte_REMUN_VAC.xlsx').then(function () {
                        cerrarcargando();
                        sicToast('Excel de Vacaciones (.xlsx) generado correctamente.');
                    });
                } catch (err) {
                    cerrarcargando();
                    sicToast('Error al generar Excel Vacaciones: ' + (err.message || err), 'error');
                }
            },
            error: function (xhr) {
                cerrarcargando();
                sicErrorAjax(xhr);
            }
        });
    });

    // Exportar Verificación de Ajustes en .xlsx real con ExcelJS (estilos corporativos SIC)
    $(document).on('click', '.btnDescargarVerificacionXlsx', function (e) {
        e.preventDefault();
        var $btn = $(this);
        var anio = $btn.attr('data-anio') || '';
        var url  = $btn.attr('data-url') || ruta('/decargar-veificacion-ajuste/' + anio);

        if (typeof ExcelJS === 'undefined') {
            sicToast('No se pudo cargar el generador ExcelJS.', 'error');
            return;
        }

        $btn.prop('disabled', true);
        abrircargando('Generando archivo Excel (.xlsx) de Verificación ' + anio + '…');

        $.ajax({
            type: 'GET',
            url: url,
            dataType: 'json',
            success: function (res) {
                if (!res || !res.success || !Array.isArray(res.data) || !res.data.length) {
                    cerrarcargando();
                    $btn.prop('disabled', false);
                    Swal.fire({
                        icon: 'info',
                        title: 'Sin datos para exportar',
                        text: 'No se encontraron registros de verificación para el año ' + anio + '.',
                        confirmButtonColor: '#1d3a6d'
                    });
                    return;
                }

                try {
                    // Columnas exactas de meta (alistaverificados.blade.php)
                    var cols = [
                        { title: 'MES',                 field: 'TXT_PERIODO',        align: 'center', num: false },
                        { title: 'ESTADO',              field: 'ESTADO',             align: 'center', num: false },
                        { title: 'APELLIDOS Y NOMBRES', field: 'TXT_TRABAJADOR',     align: 'left',   num: false },
                        { title: 'GRATIFICACION',       field: 'GRATIFICACION',      align: 'right',  num: true  },
                        { title: 'BONIFICACION',        field: 'BONIFICACION',       align: 'right',  num: true  },
                        { title: 'TOTAL GRATIFICACION', field: 'TOTALGRATIFICACION', align: 'right',  num: true  },
                        { title: 'CTS',                 field: 'CTS',                align: 'right',  num: true  },
                        { title: 'CENTRO DE COSTOS',    field: 'CENTROCOSTO',        align: 'left',   num: false },
                        { title: 'NOTA',                field: 'NOTA',               align: 'center', num: false },
                        { title: 'SEDE',                field: 'SEDE',               align: 'left',   num: false },
                        { title: 'GRUPO',               field: 'GRUPOCOSTO',         align: 'left',   num: false }
                    ];

                    var wb = new ExcelJS.Workbook();
                    wb.creator = 'SIC - Sistema Integral Contable';
                    wb.created = new Date();

                    var ws = wb.addWorksheet('CONTRATO', { views: [{ state: 'frozen', ySplit: 1 }] });
                    var widths = cols.map(function (c) { return Math.max(c.title.length + 4, 14); });

                    var headerRow = ws.addRow(cols.map(function (c) { return c.title; }));
                    headerRow.height = 26;
                    headerRow.eachCell(function (cell) {
                        cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1D3A6D' } };
                        cell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: false };
                        cell.border = {
                            top:    { style: 'thin',   color: { argb: 'FF0F254A' } },
                            bottom: { style: 'medium', color: { argb: 'FFF59E0B' } },
                            left:   { style: 'thin',   color: { argb: 'FF2E4E87' } },
                            right:  { style: 'thin',   color: { argb: 'FF2E4E87' } }
                        };
                    });

                    var thinBorder = {
                        top:    { style: 'thin', color: { argb: 'FFE2E8F0' } },
                        bottom: { style: 'thin', color: { argb: 'FFE2E8F0' } },
                        left:   { style: 'thin', color: { argb: 'FFE2E8F0' } },
                        right:  { style: 'thin', color: { argb: 'FFE2E8F0' } }
                    };

                    res.data.forEach(function (item, idx) {
                        var vals = cols.map(function (c, ci) {
                            var raw = item[c.field];
                            if (raw === null || raw === undefined) { return ''; }
                            if (c.num) {
                                var n = Number(raw);
                                if (isNaN(n)) { n = 0; }
                                var txtN = n.toFixed(2);
                                if (txtN.length + 4 > widths[ci]) { widths[ci] = Math.min(txtN.length + 4, 24); }
                                return n;
                            }
                            var str = String(raw).trim();
                            if (str.toLowerCase() === 'null') { str = ''; }
                            if (str.length + 3 > widths[ci]) { widths[ci] = Math.min(str.length + 3, 48); }
                            return str;
                        });

                        var r = ws.addRow(vals);
                        r.height = 20;
                        var esPar = (idx % 2 === 1);

                        r.eachCell({ includeEmpty: true }, function (cell, colNumber) {
                            var def = cols[colNumber - 1] || {};
                            cell.font = { name: 'Calibri', size: 10.5, color: { argb: 'FF0F172A' } };
                            cell.alignment = { vertical: 'middle', horizontal: def.align || 'left' };
                            cell.border = thinBorder;
                            if (def.num) {
                                cell.numFmt = '#,##0.00';
                            }
                            if (esPar) {
                                cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
                            }
                        });
                    });

                    widths.forEach(function (w, i) { ws.getColumn(i + 1).width = w; });
                    ws.autoFilter = { from: { row: 1, column: 1 }, to: { row: 1, column: cols.length } };

                    wb.xlsx.writeBuffer().then(function (buffer) {
                        var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                        var objUrl = window.URL.createObjectURL(blob);
                        var a = document.createElement('a');
                        a.href = objUrl;
                        a.download = 'Verificacion_' + anio + '.xlsx';
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                        window.URL.revokeObjectURL(objUrl);
                        cerrarcargando();
                        $btn.prop('disabled', false);
                        sicToast('Excel Verificacion_' + anio + '.xlsx generado correctamente.');
                    }).catch(function (err) {
                        cerrarcargando();
                        $btn.prop('disabled', false);
                        sicToast('Error al generar Excel: ' + (err.message || err), 'error');
                    });
                } catch (err) {
                    cerrarcargando();
                    $btn.prop('disabled', false);
                    sicToast('Error al generar Excel: ' + (err.message || err), 'error');
                }
            },
            error: function (xhr) {
                cerrarcargando();
                $btn.prop('disabled', false);
                sicErrorAjax(xhr);
            }
        });
    });

    // Exportar detalle del asiento desde el modal (.xlsx real)
    $(document).on('click', '#btnExportarDetalleAsiento', function (e) {
        e.preventDefault();
        if (!tablaDetModal) { return; }
        var detEl   = document.getElementById('tablaDetalleAsientoModal');
        var glosa   = (detEl ? (detEl.getAttribute('data-glosa') || 'ASIENTO') : 'ASIENTO').replace(/[^a-zA-Z0-9_\-]/g, '_');
        var perTxt  = (detEl ? (detEl.getAttribute('data-periodo-txt') || '') : '').replace(/[^a-zA-Z0-9_\-]/g, '_');
        sicDescargarExcel(tablaDetModal, glosa + (perTxt ? '_' + perTxt : ''), 'DETALLE ASIENTO');
    });

    // Guardado AJAX del asiento con confirmación SweetAlert2
    $(document).on('submit', '#formGuardarAsientoPlanilla', function (e) {
        e.preventDefault();
        var $form = $(this);
        var url   = $form.attr('action');
        var $btn  = $('#btnGuardarAsientoPlanilla');

        sicConfirmar({
            title: '¿Confirmar registro del asiento?',
            text: 'Si ya existe un asiento activo para este periodo y glosa, será extornado automáticamente antes de registrar el nuevo.',
            icon: 'question',
            confirmText: 'Sí, guardar asiento'
        }, function () {
            sicAjaxPost(url.replace(window.baseUrl || '', ''), $form.serialize(), {
                mensaje: 'Registrando asiento contable…',
                btn: $btn,
                onSuccess: function (res) {
                    if (res && res.success) {
                        var instance = bootstrap.Modal.getInstance(modalAsientoEl);
                        if (instance) { instance.hide(); }
                        sicToast(res.message || 'Asiento contable registrado exitosamente.', 'success');
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'No se pudo guardar',
                            text: (res && res.message) ? res.message : 'Ocurrió un error al registrar el asiento.',
                            confirmButtonColor: '#1d3a6d'
                        });
                    }
                }
            });
        });
    });
});
