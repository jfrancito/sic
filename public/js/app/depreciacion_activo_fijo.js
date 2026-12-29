/**
 * Depreciación de Activos Fijos (depreciacion-activo-fijo)
 * Motor de tablas: Tabulator (vía sicCrearTabla en general.js)
 */
$(function () {
    'use strict';

    var $root = $('#depreciacionActivoFijo');
    if (!$root.length) { return; }

    var token        = $('#token').val() || $('meta[name="csrf-token"]').attr('content');
    var idopcion     = $root.data('idopcion') || $('#idopcion').val();
    var tabla        = null;
    var seleccionados = {};

    sicInitSelect2($root);

    function escapeHtml(str) {
        return $('<span>').text(str == null ? '' : String(str)).html();
    }

    function actualizarBadgeSeleccion() {
        var n = Object.keys(seleccionados).length;
        $('#badgeSeleccionDeprec').text(n + (n === 1 ? ' activo seleccionado' : ' activos seleccionados'));
    }

    function inicializarTabla() {
        var raw   = $('#tablaDepreciacionAF').attr('data-datos');
        var datos = [];
        try { datos = raw ? JSON.parse(raw) : []; } catch (e) { datos = []; }

        // Columnas exactas de meta (ajaxlistadepreciacion.blade.php):
        // # | ACTIVO | ASIGNADO | FECHA_DEPRECIACION | BASE_CALCULO | DEPRECIACION | [Checkbox]
        tabla = sicCrearTabla('#tablaDepreciacionAF', {
            data: datos,
            layout: 'fitColumns',
            placeholder: 'No hay activos fijos pendientes de depreciación.',
            columns: [
                { title: '#', field: 'item', width: 58, hozAlign: 'center', headerHozAlign: 'center' },
                {
                    title: 'ACTIVO',
                    field: 'nombre',
                    minWidth: 280,
                    widthGrow: 2,
                    formatter: function (cell) {
                        var d = cell.getRow().getData();
                        var extra = [];
                        if (d.marca) { extra.push('Marca: ' + escapeHtml(d.marca)); }
                        if (d.modelo) { extra.push('Modelo: ' + escapeHtml(d.modelo)); }
                        if (d.numero_serie) { extra.push('Serie: ' + escapeHtml(d.numero_serie)); }
                        return '<div class="fw-semibold">' + escapeHtml(d.nombre) + '</div>' +
                            (extra.length ? '<small class="text-muted">' + extra.join(' · ') + '</small>' : '');
                    }
                },
                {
                    title: 'ASIGNADO',
                    field: 'cad_recibe',
                    minWidth: 210,
                    widthGrow: 1,
                    formatter: function (cell) {
                        var d = cell.getRow().getData();
                        return '<div>' + escapeHtml(d.cad_recibe || '-') + '</div>' +
                            (d.cod_recibe ? '<small class="text-muted">DOI: ' + escapeHtml(d.cod_recibe) + '</small>' : '');
                    }
                },
                { title: 'FECHA_DEPRECIACION', field: 'fecha_inicio_depreciacion', width: 155, hozAlign: 'center', headerHozAlign: 'center' },
                {
                    title: 'BASE_CALCULO',
                    field: 'base_de_calculo',
                    width: 135,
                    hozAlign: 'right',
                    headerHozAlign: 'right',
                    cssClass: 'sic-num',
                    bottomCalc: 'sum',
                    bottomCalcParams: { precision: 2 },
                    formatter: function (cell) {
                        return parseFloat(cell.getValue() || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    }
                },
                {
                    title: 'DEPRECIACION',
                    field: 'depreciacion_acumulada',
                    width: 135,
                    hozAlign: 'right',
                    headerHozAlign: 'right',
                    cssClass: 'sic-num',
                    bottomCalc: 'sum',
                    bottomCalcParams: { precision: 2 },
                    formatter: function (cell) {
                        return parseFloat(cell.getValue() || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    }
                },
                {
                    title: 'SEL.',
                    field: 'id',
                    width: 68,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    headerSort: false,
                    download: false,
                    formatter: function (cell) {
                        var id  = String(cell.getValue() || '');
                        var chk = seleccionados[id] ? ' checked' : '';
                        return '<input type="checkbox" class="js-chk-deprec" data-id="' + escapeHtml(id) + '"' + chk + '>';
                    }
                }
            ]
        });
    }

    $('#tablaDepreciacionAF').on('change', '.js-chk-deprec', function (e) {
        e.stopPropagation();
        var id = String($(this).data('id') || '');
        if (this.checked) { seleccionados[id] = true; }
        else { delete seleccionados[id]; }
        actualizarBadgeSeleccion();
    });

    $('#btnSeleccionarTodosDeprec').on('click', function () {
        if (!tabla) { return; }
        (tabla.getData('active') || []).forEach(function (r) {
            seleccionados[String(r.id)] = true;
        });
        tabla.redraw(true);
        actualizarBadgeSeleccion();
    });

    $('#btnLimpiarSeleccionDeprec').on('click', function () {
        seleccionados = {};
        if (tabla) { tabla.redraw(true); }
        actualizarBadgeSeleccion();
    });

    $('input[name="filtroDeprecAF"]').on('input', function () {
        if (!tabla) { return; }
        var q = ($(this).val() || '').toLowerCase().trim();
        if (!q) { tabla.clearFilter(); return; }
        tabla.setFilter(function (d) {
            return ['nombre', 'marca', 'modelo', 'numero_serie', 'cad_recibe', 'cod_recibe', 'fecha_inicio_depreciacion']
                .some(function (k) { return String(d[k] || '').toLowerCase().indexOf(q) !== -1; });
        });
    });

    $('#formDepreciarAF').on('submit', function (e) {
        e.preventDefault();
        if (!sicValidarForm($(this))) { return; }

        var ids = Object.keys(seleccionados);
        if (ids.length === 0) {
            sicToast('Seleccione al menos un activo fijo en la tabla.', 'warning');
            return;
        }

        var condicion = $('#dep_condicion').val();
        var calculo   = $('#dep_calculo').val();
        var periodo   = $('#dep_periodo_id').val();
        var asientos  = $('#dep_asientos').is(':checked') ? 'on' : '';

        sicConfirmar({
            title: condicion === 'procesado' ? '¿Procesar depreciación?' : '¿Simular depreciación?',
            text: 'Se ejecutará sobre ' + ids.length + ' activo(s) seleccionado(s)' + (asientos ? ' y se generarán asientos contables.' : '.'),
            icon: condicion === 'procesado' ? 'warning' : 'question',
            confirmText: 'Sí, ejecutar'
        }, function () {
            var payloadActivos = ids.map(function (id) { return { data_cod_activo: id }; });

            sicAjaxPost('/depreciacion-activo-fijo/' + encodeURIComponent(idopcion), {
                _token: token,
                hperiodo_id: periodo,
                hactivosfijos: JSON.stringify(payloadActivos),
                calculo: calculo,
                condicion: condicion,
                asientos: asientos
            }, {
                mensaje: 'Ejecutando depreciación de activos fijos…',
                btn: '#btnProcesarDeprec',
                onSuccess: function (res) {
                    if (res && res.success) {
                        var monto = parseFloat(res.monto_total || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                        var htmlDetalle = '<p class="mb-2"><strong>Periodo:</strong> ' + escapeHtml(res.periodo) +
                            ' · <strong>Condición:</strong> ' + escapeHtml(String(res.condicion || '').toUpperCase()) + '</p>' +
                            '<p class="mb-2"><strong>Activos evaluados:</strong> ' + (res.procesados || 0) +
                            ' · <strong>Monto total depreciado:</strong> S/ ' + monto + '</p>';

                        if (res.resultado_asientos && res.resultado_asientos.length) {
                            htmlDetalle += '<hr><div class="text-start small"><strong>Asientos generados:</strong><ul class="mb-0 mt-1">';
                            res.resultado_asientos.forEach(function (a) {
                                htmlDetalle += '<li>' + escapeHtml(a.categoria) + ': ' + a.cantidad + ' asiento(s)</li>';
                            });
                            htmlDetalle += '</ul></div>';
                        }

                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Depreciación completada',
                                html: htmlDetalle,
                                confirmButtonColor: '#1d3a6d'
                            });
                        } else {
                            sicToast(res.message || 'Depreciación completada');
                        }

                        if (tabla && res.data) {
                            seleccionados = {};
                            tabla.replaceData(res.data);
                            actualizarBadgeSeleccion();
                        }
                    }
                }
            });
        });
    });

    $('#btnExcelDeprecAF').on('click', function () {
        sicDescargarExcel(tabla, 'Activos_Depreciables', 'Activos Fijos');
    });

    inicializarTabla();
});
