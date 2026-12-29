/**
 * Catálogo Depreciación Activos Fijos (catalogo-activos-fijos)
 * Motor de tablas: Tabulator (vía sicCrearTabla en general.js)
 */
$(function () {
    'use strict';

    var $root = $('#catalogoActivosFijos');
    if (!$root.length) { return; }

    var token = $('#token').val() || $('meta[name="csrf-token"]').attr('content');
    var tabla = null;

    sicInitSelect2($root);

    function fmtSoles(cell) {
        var v = cell.getValue();
        if (v === null || v === undefined || v === '') { return ''; }
        var n = parseFloat(v);
        if (isNaN(n) || n === 0) { return ''; }
        return 'S/ ' + n.toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function colMes(title, field) {
        return {
            title: title,
            field: field,
            width: 105,
            hozAlign: 'right',
            headerHozAlign: 'right',
            cssClass: 'sic-num',
            formatter: fmtSoles,
            bottomCalc: 'sum',
            bottomCalcParams: { precision: 2 }
        };
    }

    function inicializarTabla() {
        var raw = $('#tablaCatalogoAF').attr('data-datos');
        var datos = [];
        try { datos = raw ? JSON.parse(raw) : []; } catch (e) { datos = []; }

        // Columnas y orden exactos de meta (ajaxlistacatalogo.blade.php):
        // CÓDIGO | NOMBRE | FEC. INICIO DEP. | TASA | SALDO INICIAL | ENE..DIC
        tabla = sicCrearTabla('#tablaCatalogoAF', {
            data: datos,
            placeholder: 'No hay depreciaciones registradas para el año seleccionado.',
            columns: [
                { title: 'CÓDIGO', field: 'item_ple', width: 115, frozen: true },
                { title: 'NOMBRE', field: 'nombre', minWidth: 240, widthGrow: 2 },
                { title: 'FEC. INICIO DEP.', field: 'fecha_inicio', width: 130, hozAlign: 'center', headerHozAlign: 'center' },
                {
                    title: 'TASA',
                    field: 'tasa',
                    width: 85,
                    hozAlign: 'right',
                    headerHozAlign: 'right',
                    formatter: function (cell) { return (cell.getValue() || 0) + '%'; }
                },
                {
                    title: 'SALDO INICIAL',
                    field: 'monto_acumulado',
                    width: 125,
                    hozAlign: 'right',
                    headerHozAlign: 'right',
                    cssClass: 'sic-num',
                    formatter: fmtSoles,
                    bottomCalc: 'sum',
                    bottomCalcParams: { precision: 2 }
                },
                colMes('ENE', 'm1'),
                colMes('FEB', 'm2'),
                colMes('MAR', 'm3'),
                colMes('ABR', 'm4'),
                colMes('MAY', 'm5'),
                colMes('JUN', 'm6'),
                colMes('JUL', 'm7'),
                colMes('AGO', 'm8'),
                colMes('SET', 'm9'),
                colMes('OCT', 'm10'),
                colMes('NOV', 'm11'),
                colMes('DIC', 'm12')
            ]
        });
    }

    function aplicarFiltro() {
        if (!tabla) { return; }
        var q = ($('input[name="filtroCatalogoAF"]').val() || '').toLowerCase().trim();
        if (!q) { tabla.clearFilter(); return; }
        tabla.setFilter(function (d) {
            return String(d.item_ple || '').toLowerCase().indexOf(q) !== -1 ||
                String(d.nombre || '').toLowerCase().indexOf(q) !== -1;
        });
    }

    function cargarPorAnio() {
        var anio = $('#anioCatalogoAF').val();
        if (!anio) {
            sicToast('Seleccione un año', 'warning');
            return;
        }
        sicAjaxPost('/ajaxbuscarcatalogo', {
            _token: token,
            anio: anio
        }, {
            mensaje: 'Cargando catálogo de depreciación…',
            btn: '#btnCargarCatalogoAF',
            onSuccess: function (res) {
                if (res && res.success && tabla) {
                    tabla.replaceData(res.data || []).then(aplicarFiltro);
                    sicToast('Catálogo cargado (' + (res.data ? res.data.length : 0) + ' activos)');
                }
            }
        });
    }

    $('#btnCargarCatalogoAF').on('click', cargarPorAnio);
    $('#anioCatalogoAF').on('change', function () {
        if ($(this).val()) { cargarPorAnio(); }
    });
    $('input[name="filtroCatalogoAF"]').on('input', aplicarFiltro);
    $('#btnExcelCatalogoAF').on('click', function () {
        var anio = $('#anioCatalogoAF').val() || '';
        sicDescargarExcel(tabla, 'Catalogo_Depreciacion_AF_' + anio, 'Catálogo AF');
    });

    inicializarTabla();
});
