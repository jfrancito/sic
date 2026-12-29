/* =========================================================================
   Opción: Gestión de Conciliar Bancas (gestion-de-conciliar-bancas)
   Usa helpers globales SIC (general.js):
   sicCrearTabla, sicDescargarExcel
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#conciliarbancas');
    if (!$root.length) { return; }

    function esc(v) { return $('<span>').text(v === null || v === undefined ? '' : String(v)).html(); }

    var tablaEl    = document.getElementById('tablaConciliarBancas');
    var datos      = [];
    var colsSic    = [];
    var colsOsiris = [];

    try { datos      = JSON.parse(tablaEl.getAttribute('data-datos') || '[]'); } catch (e) {}
    try { colsSic    = JSON.parse(tablaEl.getAttribute('data-cols-sic') || '[]'); } catch (e) {}
    try { colsOsiris = JSON.parse(tablaEl.getAttribute('data-cols-osiris') || '[]'); } catch (e) {}

    // Construir columnas exactamente en el orden de proyecto/meta
    var grupoSicCols = colsSic.map(function (col) {
        var fieldName = 'SIC_' + col;
        var def = {
            title: col,
            field: fieldName,
            minWidth: 110,
            headerFilter: 'input'
        };
        if (fieldName === 'SIC_DEBE') {
            def.hozAlign = 'right';
            def.cssClass = 'sic-num';
            def.formatter = function (cell) {
                var d = cell.getRow().getData();
                var v = cell.getValue();
                if (d._MISMATCH) {
                    return '<span class="sic-mismatch-val">' + esc(v) + '</span>';
                }
                return esc(v);
            };
        }
        return def;
    });

    var grupoOsirisCols = colsOsiris.map(function (col) {
        var fieldName = 'OSIRIS_' + col;
        var def = {
            title: col,
            field: fieldName,
            minWidth: 110,
            headerFilter: 'input'
        };
        if (fieldName === 'OSIRIS_CAN_INGRESO' || fieldName === 'OSIRIS_CAN_EGRESO') {
            def.hozAlign = 'right';
            def.cssClass = 'sic-num';
            def.formatter = function (cell) {
                var d = cell.getRow().getData();
                var v = cell.getValue();
                var tipo = String(d._TIPO_DOC || '');
                var resaltar = d._MISMATCH && (
                    (tipo.indexOf('INGRESO') !== -1 && fieldName === 'OSIRIS_CAN_INGRESO') ||
                    (tipo.indexOf('EGRESO') !== -1 && fieldName === 'OSIRIS_CAN_EGRESO')
                );
                if (resaltar) {
                    return '<span class="sic-mismatch-val">' + esc(v) + '</span>';
                }
                return esc(v);
            };
        }
        return def;
    });

    var columns = [
        {
            title: 'DATA SIC (V_ASIENTO_SIC)',
            cssClass: 'sic-col-group-sic',
            columns: grupoSicCols
        },
        {
            title: 'DATA OSIRIS (V_OSIRIS_BANCO)',
            cssClass: 'sic-col-group-ext',
            columns: grupoOsirisCols
        },
        {
            title: 'RESULTADO CONCILIACION',
            cssClass: 'sic-col-group-dif',
            columns: [
                {
                    title: 'ESTADO RUC',
                    field: 'ESTADO_CONCILIACION',
                    width: 145,
                    hozAlign: 'center',
                    formatter: function (cell) {
                        return '<strong>' + esc(cell.getValue()) + '</strong>';
                    }
                },
                {
                    title: 'DIF OBTENIDA',
                    field: 'DIF_OBTENIDA',
                    width: 120,
                    hozAlign: 'right',
                    cssClass: 'sic-num',
                    formatter: function (cell) {
                        var v = Number(cell.getValue() || 0);
                        var cls = Math.abs(v) > 0.001 ? 'sic-dif-error' : 'sic-dif-ok';
                        return '<span class="' + cls + '">' + v.toFixed(2) + '</span>';
                    }
                }
            ]
        }
    ];

    var tabla = sicCrearTabla(tablaEl, {
        data: datos,
        placeholder: 'No hay registros de conciliación bancaria.',
        rowFormatter: function (row) {
            var d  = row.getData();
            var el = row.getElement();
            el.classList.remove('sic-row-solo-sic', 'sic-row-solo-ext', 'sic-row-desconocido');
            if (d.ESTADO_CONCILIACION === 'SOLO_SIC') { el.classList.add('sic-row-solo-sic'); }
            else if (d.ESTADO_CONCILIACION === 'SOLO_OSIRIS') { el.classList.add('sic-row-solo-ext'); }
            else if (d.ESTADO_CONCILIACION === 'DESCONOCIDO') { el.classList.add('sic-row-desconocido'); }
        },
        columns: columns
    });

    // ── Filtros por estado ──────────────────────────────────────────────
    $root.on('click', '.sic-filter-pill', function () {
        var estado = $(this).attr('data-estado') || 'TODOS';
        $root.find('.sic-filter-pill').removeClass('active');
        $(this).addClass('active');

        if (!tabla) { return; }
        if (estado === 'TODOS') {
            tabla.clearFilter();
        } else {
            tabla.setFilter('ESTADO_CONCILIACION', '=', estado);
        }
    });

    // ── Descargar Excel (.xlsx real) ────────────────────────────────────
    $('#btnDescargarExcelBancas').on('click', function () {
        sicDescargarExcel(tabla, 'Conciliacion_Bancos', 'Conciliacion');
    });
});
