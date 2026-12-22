/* =========================================================================
   Opción: Gestión de Conciliar Cuentas (gestion-de-conciliar-cuentas)
   Usa helpers globales SIC (general.js):
   sicCrearTabla, sicDescargarExcel, sicConfirmar, sicToast, sicErrorAjax
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#conciliarcuentas');
    if (!$root.length) { return; }

    function ruta(path) { return (window.baseUrl || '').replace(/\/$/, '') + path; }
    function esc(v) { return $('<span>').text(v === null || v === undefined ? '' : String(v)).html(); }
    function fmtNum(v) {
        if (v === null || v === undefined || v === '') { return ''; }
        var n = Number(v);
        return isNaN(n) ? esc(v) : n.toFixed(2);
    }

    var tablaUnificadoEl = document.getElementById('tablaConciliarCuentasUnificado');
    var tablaCargadosEl  = document.getElementById('tablaConciliarCuentasCargados');
    var tablaModalEl     = document.getElementById('tablaConciliarCuentasModal');
    var modalEl          = document.getElementById('modalRucDetalle');

    var datosUnificado = [];
    var datosCargados  = [];
    try { datosUnificado = JSON.parse(tablaUnificadoEl.getAttribute('data-datos') || '[]'); } catch (e) {}
    try { datosCargados  = JSON.parse(tablaCargadosEl.getAttribute('data-datos') || '[]'); } catch (e) {}

    var estadoActual = 'TODOS';
    var rucActualModal = '';
    var tablaModal = null;

    function rowFormatterConciliacion(row) {
        var d  = row.getData();
        var el = row.getElement();
        el.classList.remove('sic-row-solo-sic', 'sic-row-solo-ext', 'sic-row-desconocido');
        if (d.ESTADO === 'SOLO_SIC') { el.classList.add('sic-row-solo-sic'); }
        else if (d.ESTADO === 'SOLO_SIEMPRESOFT') { el.classList.add('sic-row-solo-ext'); }
        else if (d.ESTADO === 'DESCONOCIDO') { el.classList.add('sic-row-desconocido'); }
    }

    function columnasUnificado() {
        return [
            {
                title: 'DATA SIC (WEB.asientos)',
                cssClass: 'sic-col-group-sic',
                columns: [
                    {
                        title: 'RUC', field: 'SIC_RUC', width: 115, headerFilter: 'input',
                        formatter: function (cell) {
                            var v = cell.getValue();
                            return v ? '<span class="sic-ruc-sic">' + esc(v) + '</span>' : '';
                        }
                    },
                    { title: 'CLIENTE', field: 'SIC_CLIENTE', minWidth: 190, headerFilter: 'input' },
                    { title: 'FECHA', field: 'SIC_FECHA', width: 105, hozAlign: 'center' },
                    { title: 'NROREF', field: 'SIC_NROREF', width: 130, headerFilter: 'input' },
                    { title: 'DEBE', field: 'SIC_DEBE', width: 105, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue()); } },
                    { title: 'HABER', field: 'SIC_HABER', width: 105, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue()); } }
                ]
            },
            {
                title: 'DATA SIEMPRESOFT (WEB.gvy)',
                cssClass: 'sic-col-group-ext',
                columns: [
                    {
                        title: 'RUC', field: 'SIEMPRESOFT_RUC', width: 115, headerFilter: 'input',
                        formatter: function (cell) {
                            var v = cell.getValue();
                            return v ? '<span class="sic-ruc-ext">' + esc(v) + '</span>' : '';
                        }
                    },
                    { title: 'CLIENTE', field: 'SIEMPRESOFT_CLIENTE', minWidth: 190, headerFilter: 'input' },
                    { title: 'FECHA', field: 'SIEMPRESOFT_FECHA', width: 105, hozAlign: 'center' },
                    { title: 'NROREF', field: 'SIEMPRESOFT_NROREF', width: 130, headerFilter: 'input' },
                    { title: 'DEBE', field: 'SIEMPRESOFT_DEBE', width: 105, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue()); } },
                    { title: 'HABER', field: 'SIEMPRESOFT_HABER', width: 105, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue()); } },
                    { title: 'GLOSA', field: 'SIEMPRESOFT_GLOSA', minWidth: 200, formatter: 'textarea' }
                ]
            },
            {
                title: 'DIFERENCIAS',
                cssClass: 'sic-col-group-dif',
                columns: [
                    {
                        title: 'DIF DEBE', field: 'DIF_DEBE', width: 110, hozAlign: 'right', cssClass: 'sic-num',
                        formatter: function (c) {
                            var v = Number(c.getValue() || 0);
                            var cls = Math.abs(v) > 0.001 ? 'sic-dif-error' : 'sic-dif-ok';
                            return '<span class="' + cls + '">' + v.toFixed(2) + '</span>';
                        }
                    },
                    {
                        title: 'DIF HABER', field: 'DIF_HABER', width: 110, hozAlign: 'right', cssClass: 'sic-num',
                        formatter: function (c) {
                            var v = Number(c.getValue() || 0);
                            var cls = Math.abs(v) > 0.001 ? 'sic-dif-error' : 'sic-dif-ok';
                            return '<span class="' + cls + '">' + v.toFixed(2) + '</span>';
                        }
                    }
                ]
            }
        ];
    }

    var tablaUnificado = sicCrearTabla(tablaUnificadoEl, {
        data: datosUnificado,
        placeholder: 'No hay registros de conciliación para mostrar.',
        rowFormatter: rowFormatterConciliacion,
        onDblClick: function (data) {
            var ruc = (data._RUC || data.SIC_RUC || data.SIEMPRESOFT_RUC || '').toString().trim();
            if (!ruc) { return; }
            abrirModalRuc(ruc);
        },
        columns: columnasUnificado()
    });

    var tablaCargados = sicCrearTabla(tablaCargadosEl, {
        data: datosCargados,
        placeholder: 'No hay datos cargados desde Excel.',
        columns: [
            { title: 'Ano_as', field: 'ANO_AS', width: 80, hozAlign: 'center' },
            { title: 'Compro', field: 'COMPRO', width: 110, headerFilter: 'input' },
            { title: 'Origen', field: 'ORIGEN', width: 90, hozAlign: 'center' },
            { title: 'Cuenta', field: 'CUENTA', width: 110, headerFilter: 'input' },
            { title: 'Ccosto', field: 'CCOSTO', width: 100 },
            { title: 'Coddoc', field: 'CODDOC', width: 90, hozAlign: 'center' },
            { title: 'Nrodoc', field: 'NRODOC', width: 120, headerFilter: 'input' },
            { title: 'Docref', field: 'DOCREF', width: 90, hozAlign: 'center' },
            { title: 'Nroref', field: 'NROREF', width: 130, headerFilter: 'input' },
            { title: 'Fvenci', field: 'FVENCI', width: 115, hozAlign: 'center' },
            { title: 'Idrefe', field: 'IDREFE', width: 100 },
            { title: 'Nomref', field: 'NOMREF', minWidth: 180, headerFilter: 'input' },
            { title: 'Rucref', field: 'RUCREF', width: 115, headerFilter: 'input' },
            { title: 'Glosa', field: 'GLOSA', minWidth: 200 },
            { title: 'Tmovim', field: 'TMOVIM', width: 85, hozAlign: 'center' },
            { title: 'Debe', field: 'DEBE', width: 105, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue()); } },
            { title: 'Haber', field: 'HABER', width: 105, hozAlign: 'right', cssClass: 'sic-num', formatter: function (c) { return fmtNum(c.getValue()); } }
        ]
    });

    // Redibujar Tabulator al cambiar de pestaña
    $(document).on('shown.bs.tab', '#conciliarcuentas [data-bs-toggle="tab"]', function () {
        if (tablaUnificado) { tablaUnificado.redraw(true); }
        if (tablaCargados)  { tablaCargados.redraw(true); }
    });

    // ── Filtros por estado ──────────────────────────────────────────────
    function aplicarFiltroEstado(estado) {
        estadoActual = estado || 'TODOS';
        $root.find('.sic-filter-pill').removeClass('active');
        $root.find('.sic-filter-pill[data-estado="' + estadoActual + '"]').addClass('active');

        if (!tablaUnificado) { return; }
        if (estadoActual === 'TODOS') {
            tablaUnificado.clearFilter();
        } else {
            tablaUnificado.setFilter('ESTADO', '=', estadoActual);
        }
    }

    $root.on('click', '.sic-filter-pill', function () {
        aplicarFiltroEstado($(this).attr('data-estado'));
    });

    function actualizarContadores(listaUnif, listaCarg) {
        var cTodos = listaUnif.length;
        var cSic = 0, cExt = 0, cCoin = 0, cDesc = 0;
        listaUnif.forEach(function (item) {
            if (item.ESTADO === 'SOLO_SIC') { cSic++; }
            else if (item.ESTADO === 'SOLO_SIEMPRESOFT') { cExt++; }
            else if (item.ESTADO === 'COINCIDE') { cCoin++; }
            else { cDesc++; }
        });

        $('#countTabUnificado').text(cTodos);
        $('#countTabCargados').text(listaCarg.length);
        $('#lblCountTodos').text(cTodos);
        $('#lblCountSoloSic').text(cSic);
        $('#lblCountSoloSiempresoft').text(cExt);
        $('#lblCountCoincide').text(cCoin);
        $('#lblCountDesconocido').text(cDesc);
        $('#btnPillDesconocido').toggleClass('ocultar', cDesc === 0);
    }

    // ── Modal Detalle RUC ───────────────────────────────────────────────
    function abrirModalRuc(ruc) {
        rucActualModal = ruc;
        var filasRuc = datosUnificado.filter(function (item) {
            var r = (item._RUC || item.SIC_RUC || item.SIEMPRESOFT_RUC || '').toString().trim();
            return r === ruc;
        });

        if (!filasRuc.length) { return; }

        $('#modalRucDetalleTitle').text('Documentos Asociados');
        $('#modalRucBadge').text('RUC: ' + ruc + ' (' + filasRuc.length + ')');

        bootstrap.Modal.getOrCreateInstance(modalEl).show();

        setTimeout(function () {
            if (!tablaModal) {
                tablaModal = sicCrearTabla(tablaModalEl, {
                    data: filasRuc,
                    height: '55vh',
                    pagination: false,
                    rowFormatter: rowFormatterConciliacion,
                    columns: columnasUnificado()
                });
            } else {
                tablaModal.setData(filasRuc);
                tablaModal.redraw(true);
            }
        }, 180);
    }

    // ── Exportaciones Excel (.xlsx real vía ExcelJS) ────────────────────
    $('#btnDescargarExcelConciliarCuentas').on('click', function () {
        var tabCargadosActivo = $('#tab-datos-cargados').hasClass('active');
        if (tabCargadosActivo) {
            sicDescargarExcel(tablaCargados, 'Datos_Cargados_Conciliacion', 'Datos_Cargados');
        } else {
            sicDescargarExcel(tablaUnificado, 'Reporte_Conciliacion_SIC_SIEMPRESOFT', 'Conciliacion');
        }
    });

    $('#btnDescargarExcelModalRuc').on('click', function () {
        if (!tablaModal) { return; }
        sicDescargarExcel(tablaModal, 'Detalle_RUC_' + (rucActualModal || 'Conciliacion'), 'Detalle_RUC');
    });

    // ── Importar Excel por AJAX con confirmación previa ─────────────────
    $('#formImportConciliarCuentas').on('submit', function (e) {
        e.preventDefault();
        var $form = $(this);
        var fileInput = document.getElementById('formFile');
        if (!fileInput || !fileInput.files || !fileInput.files.length) {
            Swal.fire({
                icon: 'warning',
                title: 'Archivo requerido',
                text: 'Por favor seleccione un archivo Excel (.xlsx) o CSV.',
                confirmButtonColor: '#1d3a6d'
            });
            return;
        }

        sicConfirmar({
            title: '¿Importar archivo de conciliación?',
            text: 'Se reemplazarán los registros cargados previamente para esta empresa con el nuevo archivo.',
            confirmText: 'Sí, importar archivo'
        }, function () {
            var formData = new FormData($form[0]);
            var $btn = $('#btnSubirConciliarCuentas').prop('disabled', true);
            abrircargando('Importando y conciliando archivo Excel…');

            $.ajax({
                url: $form.attr('action') || ruta('/gestion-de-conciliar-cuentas/' + $('#idopcion').val() + '/import'),
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function (r) {
                    cerrarcargando();
                    if (r && r.success) {
                        datosUnificado = r.reporte_conciliado || [];
                        datosCargados  = r.lista_conciliacion || [];
                        if (tablaUnificado) { tablaUnificado.setData(datosUnificado); }
                        if (tablaCargados)  { tablaCargados.setData(datosCargados); }
                        actualizarContadores(datosUnificado, datosCargados);
                        aplicarFiltroEstado('TODOS');
                        fileInput.value = '';
                        sicToast(r.message || 'Excel importado correctamente.', 'success');
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Atención',
                            text: (r && r.message) ? r.message : 'No se pudo importar el archivo.',
                            confirmButtonColor: '#1d3a6d'
                        });
                    }
                },
                error: function (xhr) {
                    cerrarcargando();
                    sicErrorAjax(xhr);
                },
                complete: function () {
                    $btn.prop('disabled', false);
                }
            });
        });
    });
});
