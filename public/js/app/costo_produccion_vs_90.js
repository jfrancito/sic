/* =========================================================================
   Opción: Costo Producción vs 90 (gestion-costo-produccion-vs-90)
   Migrado desde meta/public/js/opciones/costoproduccionvs90.js
   Exactas 7 columnas en el mismo orden de meta:
     Nro Cuenta | Nombre | Saldo Contable | Costo Calculado |
     Costo Prorrateado | Diferencia | Diferencia (Calc. - Prorr.)
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#costoproduccionvs90');
    if (!$root.length) { return; }

    var $form           = $('#formCostoProduccionVs90');
    var ultimoPayload   = null;
    var ultimaClaveFilt = null;

    function token()    { return $('#token').val(); }
    function idopcion() { return $('#idopcion').val(); }
    function fechaIni() { return $('#fechainicio').val(); }
    function fechaFin() { return $('#fechafin').val(); }

    function claveFiltros() {
        return fechaIni() + '|' + fechaFin();
    }

    function fmtNum(v) {
        var n = Number(v || 0);
        if (isNaN(n)) { return '0.00'; }
        return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function validarFiltros() {
        if (!sicValidarForm($form)) { return false; }
        if (fechaFin() < fechaIni()) {
            Swal.fire({
                icon: 'warning',
                title: 'Rango de fechas inválido',
                text: 'La Fecha Fin no puede ser menor que la Fecha Inicio.',
                confirmButtonColor: '#1d3a6d'
            });
            return false;
        }
        return true;
    }

    function colMonto(title, field, conAlerta) {
        return {
            title: title,
            field: field,
            width: 165,
            hozAlign: 'right',
            cssClass: 'sic-num',
            bottomCalc: 'sum',
            formatter: function (cell) {
                var val = Number(cell.getValue() || 0);
                var el  = cell.getElement();
                el.classList.remove('sic-vs90-warning');
                if (conAlerta && Math.abs(val) >= 0.001) {
                    el.classList.add('sic-vs90-warning');
                }
                return fmtNum(val);
            },
            bottomCalcFormatter: function (cell) {
                return fmtNum(cell.getValue());
            }
        };
    }

    // ── Tabla Tabulator (7 columnas exactas de meta) ─────────────────────
    var tabla = sicCrearTabla('#tablaCostoProduccionVs90', {
        data: [],
        pagination: false,
        height: '62vh',
        layout: 'fitColumns',
        placeholder: 'Presione Buscar para consultar las cuentas Clase 90.',
        columns: [
            { title: 'Nro Cuenta', field: 'nro_cuenta', width: 130, frozen: true, headerFilter: 'input', headerFilterPlaceholder: 'Cuenta…' },
            { title: 'Nombre', field: 'nombre', minWidth: 260, widthGrow: 2.2, headerFilter: 'input', headerFilterPlaceholder: 'Nombre…' },
            colMonto('Saldo Contable', 'saldo_contable', false),
            colMonto('Costo Calculado', 'costo_calculado', false),
            colMonto('Costo Prorrateado', 'costo_prorrateado', false),
            colMonto('Diferencia', 'diferencia', true),
            colMonto('Diferencia (Calc. - Prorr.)', 'diferencia_calc_prorr', true)
        ]
    });

    // Filtro rápido en vivo
    $('#filtro_vs90').on('input', function () {
        if (!tabla) { return; }
        var q = String($(this).val() || '').toLowerCase().trim();
        if (q === '') {
            tabla.clearFilter();
        } else {
            tabla.setFilter(function (d) {
                return String(d.nro_cuenta || '').toLowerCase().indexOf(q) !== -1 ||
                       String(d.nombre || '').toLowerCase().indexOf(q) !== -1;
            });
        }
    });

    // Consulta AJAX reutilizable (para Buscar y Exportar)
    function consultarDatos(btn, onReady) {
        if (!validarFiltros()) { return; }

        sicAjaxPost('/ajax-buscar-costo-produccion-vs-90', {
            _token: token(),
            idopcion: idopcion(),
            fechainicio: fechaIni(),
            fechafin: fechaFin()
        }, {
            mensaje: 'Consultando Costo Producción vs 90…',
            btn: btn,
            onSuccess: function (res) {
                if (!res || !res.success) {
                    Swal.fire({ icon: 'error', title: 'Error', text: (res && res.message) || 'No se pudo consultar el reporte.', confirmButtonColor: '#1d3a6d' });
                    return;
                }
                ultimoPayload   = res;
                ultimaClaveFilt = claveFiltros();

                if (tabla) {
                    tabla.setData(res.data || []);
                }
                $('#filtro_vs90').val('');

                if (typeof onReady === 'function') {
                    onReady(res);
                } else {
                    sicToast('Se cargaron ' + (res.data ? res.data.length : 0) + ' cuentas Clase 90');
                }
            }
        });
    }

    // Botón Buscar
    $root.on('click', '.btn-buscar-vs90', function (e) {
        e.preventDefault();
        consultarDatos(this);
    });

    // Exportación Excel .xlsx real con ExcelJS (estilos corporativos + alertas ámbar)
    function generarExcelVs90(res) {
        if (typeof ExcelJS === 'undefined') {
            sicToast('ExcelJS no está disponible', 'error');
            return;
        }
        abrircargando('Generando archivo Excel (.xlsx)…');

        setTimeout(function () {
            try {
                var wb = new ExcelJS.Workbook();
                wb.creator = 'SIC - Sistema Integral Contable';

                var ws = wb.addWorksheet('Reporte', { views: [{ state: 'frozen', ySplit: 6 }] });

                var r1 = ws.addRow([res.empresa || '']);
                var r2 = ws.addRow(['Costo Producción vs 90']);
                var r3 = ws.addRow(['Del ' + fechaIni() + ' Al ' + fechaFin()]);
                var r4 = ws.addRow(['(Expresado en Soles)']);
                ws.addRow([]);

                ws.mergeCells('A1:G1');
                ws.mergeCells('A2:G2');
                ws.mergeCells('A3:G3');
                ws.mergeCells('A4:G4');

                [r1, r2, r3, r4].forEach(function (r, idx) {
                    r.getCell(1).font = { name: 'Calibri', size: idx < 2 ? 12 : 10.5, bold: true, italic: idx >= 2, color: { argb: 'FF0F254A' } };
                    r.getCell(1).alignment = { horizontal: 'center', vertical: 'middle' };
                });

                var hdr = ws.addRow([
                    'Nro Cuenta', 'Nombre', 'Saldo Contable', 'Costo Calculado',
                    'Costo Prorrateado', 'Diferencia', 'Diferencia (Calc. - Prorr.)'
                ]);
                hdr.height = 26;
                hdr.eachCell(function (cell) {
                    cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1D3A6D' } };
                    cell.alignment = { vertical: 'middle', horizontal: 'center' };
                    cell.border = {
                        top: { style: 'thin', color: { argb: 'FF0F254A' } },
                        bottom: { style: 'medium', color: { argb: 'FFF59E0B' } },
                        left: { style: 'thin', color: { argb: 'FF2E4E87' } },
                        right: { style: 'thin', color: { argb: 'FF2E4E87' } }
                    };
                });

                var thin = {
                    top: { style: 'thin', color: { argb: 'FFE2E8F0' } },
                    bottom: { style: 'thin', color: { argb: 'FFE2E8F0' } },
                    left: { style: 'thin', color: { argb: 'FFE2E8F0' } },
                    right: { style: 'thin', color: { argb: 'FFE2E8F0' } }
                };

                var rows = tabla ? (tabla.getData('active') || []) : (res.data || []);
                var sumS = 0, sumC = 0, sumP = 0, sumD1 = 0, sumD2 = 0;

                rows.forEach(function (it, idx) {
                    var s  = Number(it.saldo_contable || 0);
                    var c  = Number(it.costo_calculado || 0);
                    var p  = Number(it.costo_prorrateado || 0);
                    var d1 = Number(it.diferencia || 0);
                    var d2 = Number(it.diferencia_calc_prorr || 0);
                    sumS += s; sumC += c; sumP += p; sumD1 += d1; sumD2 += d2;

                    var row = ws.addRow([it.nro_cuenta || '', it.nombre || '', s, c, p, d1, d2]);
                    row.height = 20;
                    var esPar = (idx % 2 === 1);

                    row.eachCell({ includeEmpty: true }, function (cell, colN) {
                        cell.font = { name: 'Calibri', size: 10.5, color: { argb: 'FF0F172A' } };
                        cell.border = thin;
                        if (colN >= 3) {
                            cell.numFmt = '#,##0.00';
                            cell.alignment = { vertical: 'middle', horizontal: 'right' };
                        } else {
                            cell.alignment = { vertical: 'middle', horizontal: 'left' };
                        }
                        if (esPar) {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
                        }
                        if ((colN === 6 && Math.abs(d1) >= 0.001) || (colN === 7 && Math.abs(d2) >= 0.001)) {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF6C163' } };
                            cell.font = { name: 'Calibri', size: 10.5, bold: true, color: { argb: 'FF0F172A' } };
                        }
                    });
                });

                var rTot = ws.addRow(['Total', '', sumS, sumC, sumP, sumD1, sumD2]);
                rTot.height = 23;
                rTot.eachCell({ includeEmpty: true }, function (cell, colN) {
                    cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FF0F172A' } };
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFC8C9CA' } };
                    cell.border = thin;
                    if (colN >= 3) {
                        cell.numFmt = '#,##0.00';
                        cell.alignment = { vertical: 'middle', horizontal: 'right' };
                    }
                });

                ws.columns = [
                    { width: 15 }, { width: 46 }, { width: 18 }, { width: 18 },
                    { width: 20 }, { width: 18 }, { width: 24 }
                ];

                var archivo = String(res.archivo || 'COSTO_PRODUCCION_VS_90').replace(/[^A-Za-z0-9_\-\.]/g, '_') + '.xlsx';
                wb.xlsx.writeBuffer().then(function (buffer) {
                    var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                    var url  = window.URL.createObjectURL(blob);
                    var a    = document.createElement('a');
                    a.href = url;
                    a.download = archivo;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    window.URL.revokeObjectURL(url);
                    cerrarcargando();
                    sicToast('Excel (.xlsx) generado correctamente');
                });
            } catch (err) {
                cerrarcargando();
                sicToast('Error al generar Excel: ' + (err.message || err), 'error');
            }
        }, 80);
    }

    // Botón Exportar Excel
    $root.on('click', '.btn-exportar-vs90', function (e) {
        e.preventDefault();
        if (!validarFiltros()) { return; }

        if (ultimoPayload && ultimaClaveFilt === claveFiltros()) {
            generarExcelVs90(ultimoPayload);
            return;
        }

        consultarDatos(this, function (res) {
            generarExcelVs90(res);
        });
    });
});
