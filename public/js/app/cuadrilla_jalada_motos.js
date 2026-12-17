/* =========================================================================
   Opción: Reporte Cuadrilla Varios y Jalada de Motos
   Ruta:   gestion-de-le-cuadrilla-jalada-motos
   Usa helpers globales SIC (general.js):
   sicCrearTabla, sicDescargarExcel, sicAjaxPost, sicValidarForm, sicToast
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#reportecuadrillajalada');
    if (!$root.length) { return; }

    var $form    = $('#formdescargar');
    var tablaEl  = document.getElementById('tablaCuadrillaJaladaMotos');
    var modalEl  = document.getElementById('modalDetalleCuadrilla');
    var tabla    = null;

    function token()       { return $('#token').val(); }
    function idopcion()    { return $('#idopcion').val(); }
    function fechaInicio() { return $('#fecha_inicio').val(); }
    function fechaFin()    { return $('#fecha_fin').val(); }
    function esc(v)        { return $('<span>').text(v === null || v === undefined ? '' : String(v)).html(); }
    function fmtMonto(num) {
        var n = Number(num || 0);
        return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function badgeEstado(estado) {
        var est = String(estado || '').trim().toUpperCase();
        if (est === 'ACTIVO') {
            return '<span class="sic-badge-estado sic-badge-activo"><i class="bi bi-check-circle-fill"></i> ' + esc(est) + '</span>';
        }
        if (est === 'ANULADO') {
            return '<span class="sic-badge-estado sic-badge-inactivo"><i class="bi bi-x-circle-fill"></i> ' + esc(est) + '</span>';
        }
        if (est === 'PROVISIONADO') {
            return '<span class="sic-badge-estado sic-badge-info"><i class="bi bi-clock-history"></i> ' + esc(est) + '</span>';
        }
        return '<span class="sic-badge-estado sic-badge-neutro">' + esc(est || '—') + '</span>';
    }

    // ── Inicializar Tabulator ───────────────────────────────────────────
    var datosIniciales = [];
    try { datosIniciales = JSON.parse(tablaEl.getAttribute('data-reporte') || '[]'); } catch (e) {}

    tabla = sicCrearTabla(tablaEl, {
        data: datosIniciales,
        placeholder: 'No hay registros en el rango de fechas seleccionado.',
        onDblClick: function (data) {
            mostrarDetalle(data);
        },
        columns: [
            { title: 'EMPRESA', field: 'EMPRESA', minWidth: 210, headerFilter: 'input', headerFilterPlaceholder: 'Empresa…' },
            { title: 'CENTRO', field: 'CENTRO', width: 120, headerFilter: 'input', headerFilterPlaceholder: 'Centro…' },
            { title: 'GRUPO', field: 'GRUPO', width: 130, headerFilter: 'input', headerFilterPlaceholder: 'Grupo…' },
            { title: 'FECHA_DOC', field: 'FECHA_DOC', width: 120, hozAlign: 'center', headerFilter: 'input', headerFilterPlaceholder: 'Fecha…' },
            { title: 'CODIGO_DOC', field: 'CODIGO_DOC', width: 165, headerFilter: 'input', headerFilterPlaceholder: 'Código…' },
            {
                title: 'NRO_DOC', field: 'NRO_DOC', width: 155,
                headerFilter: 'input', headerFilterPlaceholder: 'Nro. doc…',
                formatter: function (cell) {
                    return '<span class="sic-badge-cuenta">' + esc(cell.getValue()) + '</span>';
                }
            },
            {
                title: 'ESTADO', field: 'ESTADO', width: 145, hozAlign: 'center',
                headerFilter: 'input', headerFilterPlaceholder: 'Estado…',
                formatter: function (cell) { return badgeEstado(cell.getValue()); }
            },
            { title: 'PROVEEDOR', field: 'PROVEEDOR', minWidth: 230, headerFilter: 'input', headerFilterPlaceholder: 'Proveedor…' },
            { title: 'SERVICIO', field: 'SERVICIO', minWidth: 260, headerFilter: 'input', headerFilterPlaceholder: 'Servicio…' },
            {
                title: 'IMPORTE', field: 'IMPORTE', width: 135, hozAlign: 'right', cssClass: 'sic-num',
                bottomCalc: 'sum',
                formatter: function (cell) { return fmtMonto(cell.getValue()); },
                bottomCalcFormatter: function (cell) { return fmtMonto(cell.getValue()); }
            },
            { title: 'USUARIO', field: 'USUARIO', minWidth: 190, headerFilter: 'input', headerFilterPlaceholder: 'Usuario…' },
            { title: 'GLOSA', field: 'GLOSA', minWidth: 320, headerFilter: 'input', headerFilterPlaceholder: 'Glosa…' }
        ]
    });

    // ── Validar rango de fechas con alertas personalizadas ──────────────
    function validarFechas() {
        if (!sicValidarForm($form)) { return false; }
        if (fechaFin() < fechaInicio()) {
            $('#fecha_fin').addClass('sic-is-invalid');
            Swal.fire({
                icon: 'warning',
                title: 'Rango de fechas inválido',
                text: 'La Fecha Fin no puede ser menor que la Fecha Inicio.',
                confirmButtonText: 'Entendido',
                confirmButtonColor: '#1d3a6d'
            });
            return false;
        }
        return true;
    }

    // ── Consultar reporte por AJAX ──────────────────────────────────────
    function consultarReporte() {
        if (!validarFechas()) { return; }
        sicAjaxPost('/ajax-lista-reporte-cuadrilla-jalada-motos', {
            _token: token(),
            idopcion: idopcion(),
            fecha_inicio: fechaInicio(),
            fecha_fin: fechaFin()
        }, {
            mensaje: 'Ejecutando reporte de cuadrilla y jalada de motos…',
            btn: $root.find('.buscareporte'),
            onSuccess: function (r) {
                if (r.success && tabla) {
                    tabla.setData(r.data || []);
                    aplicarFiltro();
                    sicToast('Se encontraron ' + (r.data ? r.data.length : 0) + ' registros.', 'success');
                } else {
                    sicToast(r.message || 'No se pudo obtener el reporte.', 'error');
                }
            }
        });
    }

    $root.on('click', '.buscareporte', function (e) {
        e.preventDefault();
        consultarReporte();
    });

    // ── Descargar Excel (.xlsx con estilos corporativos SIC) ────────────
    $root.on('click', '.descargararchivo', function (e) {
        e.preventDefault();
        if (!validarFechas()) { return; }
        var filas = tabla ? (tabla.getData('active') || []) : [];
        if (!filas.length) {
            Swal.fire({
                icon: 'info',
                title: 'Sin datos para exportar',
                text: 'Primero realice una búsqueda con resultados para generar el archivo Excel.',
                confirmButtonColor: '#1d3a6d'
            });
            return;
        }
        var sufijo = (fechaInicio() || '').replace(/-/g, '') + '_' + (fechaFin() || '').replace(/-/g, '');
        sicDescargarExcel(tabla, 'Reporte_Cuadrilla_Jalada_Motos_' + sufijo, 'CUADRILLA MOTOS');
    });

    // ── Filtro global rápido ────────────────────────────────────────────
    function aplicarFiltro() {
        if (!tabla) { return; }
        var q = ($('#filtroCuadrilla').val() || '').toLowerCase().trim();
        if (!q) { tabla.clearFilter(); return; }
        tabla.setFilter(function (d) {
            return ['EMPRESA', 'CENTRO', 'GRUPO', 'FECHA_DOC', 'CODIGO_DOC', 'NRO_DOC', 'ESTADO', 'PROVEEDOR', 'SERVICIO', 'USUARIO', 'GLOSA']
                .some(function (k) { return String(d[k] || '').toLowerCase().indexOf(q) !== -1; });
        });
    }
    $('#filtroCuadrilla').on('input', aplicarFiltro);

    // ── Doble clic: abrir modal con detalle completo del registro ───────
    function mostrarDetalle(d) {
        if (!modalEl) { return; }
        $('#detTituloDoc').text((d.NRO_DOC || 'Documento') + ' · ' + (d.PROVEEDOR || ''));
        $('#detCodigoDoc').text(d.CODIGO_DOC || '—');
        $('#detSubtituloDoc').text((d.EMPRESA || '') + ' · ' + (d.CENTRO || '') + ' · ' + (d.FECHA_DOC || ''));

        var campos = [
            { col: 4, label: 'Nro. Documento', val: d.NRO_DOC },
            { col: 4, label: 'Código Documento', val: d.CODIGO_DOC },
            { col: 4, label: 'Fecha Documento', val: d.FECHA_DOC },
            { col: 4, label: 'Estado', val: d.ESTADO },
            { col: 4, label: 'Grupo / Centro', val: (d.GRUPO || '') + ' / ' + (d.CENTRO || '') },
            { col: 4, label: 'Importe', val: fmtMonto(d.IMPORTE) },
            { col: 6, label: 'Proveedor', val: d.PROVEEDOR },
            { col: 6, label: 'Usuario', val: d.USUARIO },
            { col: 12, label: 'Servicio', val: d.SERVICIO },
            { col: 12, label: 'Glosa', val: d.GLOSA }
        ];

        var html = campos.map(function (c) {
            return '<div class="col-md-' + c.col + ' sic-detail-item">' +
                '<div class="sic-detail-label">' + esc(c.label) + '</div>' +
                '<div class="sic-detail-value">' + (esc(c.val) || '—') + '</div>' +
            '</div>';
        }).join('');

        $('#detContenidoCuadrilla').html(html);
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
});
