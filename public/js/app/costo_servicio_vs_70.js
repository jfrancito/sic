/* =========================================================================
   Opción: Costo Servicio vs 70 (gestion-costo-servicio-vs-70)
   Migrado desde meta/public/js/opciones/costoserviciovs70.js
   Exactas 6 columnas en el mismo orden de meta:
     Nro Cuenta | Nombre | Sumas Debe | Sumas Haber |
     Servicio Asignado | Costo Servicio
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#costoserviciovs70');
    if (!$root.length) { return; }

    var $form           = $('#formCostoServicioVs70');
    var ultimoPayload   = null;
    var ultimaClaveFilt = null;

    function token()    { return $('#token').val(); }
    function idopcion() { return $('#idopcion').val(); }
    function fechaIni() { return $('#fechainicio').val(); }
    function fechaFin() { return $('#fechafin').val(); }

    function claveFiltros() {
        return fechaIni() + '|' + fechaFin();
    }

    function round2(v) {
        var n = Number(v || 0);
        if (isNaN(n)) { return 0; }
        return Math.round(n * 100) / 100;
    }

    function fmtNum(v) {
        var n = Number(v || 0);
        if (isNaN(n)) { return '0.00'; }
        return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // Regla exacta de resaltado verde de meta entre Sumas Haber y Servicio Asignado
    function evaluarReglaVerde(sumasHaber, servicioAsignado) {
        var haber    = round2(sumasHaber);
        var asignado = round2(servicioAsignado);
        var iguales  = (haber === asignado);

        return {
            pintarHaber:    iguales || (!iguales && haber !== 0 && asignado === 0),
            pintarAsignado: iguales || (!iguales && asignado !== 0 && haber === 0)
        };
    }

    // Suma los valores activos de Sumas Haber y Servicio Asignado para la fila Total
    function obtenerTotalesActivos(table) {
        var rows = (table && typeof table.getData === 'function') ? (table.getData('active') || []) : [];
        var totHaber = 0;
        var totAsignado = 0;

        for (var i = 0; i < rows.length; i++) {
            totHaber    += Number(rows[i].sumas_haber || 0);
            totAsignado += Number(rows[i].servicio_asignado || 0);
        }

        return {
            cantidad: rows.length,
            haber:    totHaber,
            asignado: totAsignado
        };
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

    function colMonto(title, field, tipoVerde) {
        return {
            title: title,
            field: field,
            width: 170,
            hozAlign: 'right',
            cssClass: 'sic-num',
            bottomCalc: 'sum',
            formatter: function (cell) {
                var val = Number(cell.getValue() || 0);
                var el  = cell.getElement();
                el.classList.remove('sic-vs70-ok');

                if (tipoVerde) {
                    var rowData = cell.getRow().getData() || {};
                    var regla   = evaluarReglaVerde(rowData.sumas_haber, rowData.servicio_asignado);
                    if ((tipoVerde === 'haber' && regla.pintarHaber) ||
                        (tipoVerde === 'asignado' && regla.pintarAsignado)) {
                        el.classList.add('sic-vs70-ok');
                    }
                }
                return fmtNum(val);
            },
            bottomCalcFormatter: function (cell) {
                var el = cell.getElement();
                el.classList.remove('sic-vs70-ok');

                if (tipoVerde) {
                    var tots = obtenerTotalesActivos(cell.getTable());
                    if (tots.cantidad > 0) {
                        var reglaTot = evaluarReglaVerde(tots.haber, tots.asignado);
                        if ((tipoVerde === 'haber' && reglaTot.pintarHaber) ||
                            (tipoVerde === 'asignado' && reglaTot.pintarAsignado)) {
                            el.classList.add('sic-vs70-ok');
                        }
                    }
                }
                return fmtNum(cell.getValue());
            }
        };
    }

    // ── Tabla Tabulator (6 columnas exactas de meta) ─────────────────────
    var tabla = sicCrearTabla('#tablaCostoServicioVs70', {
        data: [],
        pagination: false,
        height: '62vh',
        layout: 'fitColumns',
        placeholder: 'Presione Buscar para consultar las cuentas Clase 70 de servicios.',
        columns: [
            { title: 'Nro Cuenta', field: 'nro_cuenta', width: 130, frozen: true, headerFilter: 'input', headerFilterPlaceholder: 'Cuenta…' },
            { title: 'Nombre', field: 'nombre', minWidth: 260, widthGrow: 2.2, headerFilter: 'input', headerFilterPlaceholder: 'Nombre…' },
            colMonto('Sumas Debe', 'sumas_debe', null),
            colMonto('Sumas Haber', 'sumas_haber', 'haber'),
            colMonto('Servicio Asignado', 'servicio_asignado', 'asignado'),
            colMonto('Costo Servicio', 'costo_servicio', null)
        ]
    });

    // Filtro rápido en vivo
    $('#filtro_vs70').on('input', function () {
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

        sicAjaxPost('/ajax-buscar-costo-servicio-vs-70', {
            _token: token(),
            idopcion: idopcion(),
            fechainicio: fechaIni(),
            fechafin: fechaFin()
        }, {
            mensaje: 'Consultando Costo Servicio vs 70…',
            btn: btn,
            onSuccess: function (res) {
                if (!res || !res.success) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: (res && res.message) || 'No se pudo consultar el reporte.',
                        confirmButtonColor: '#1d3a6d'
                    });
                    return;
                }
                ultimoPayload   = res;
                ultimaClaveFilt = claveFiltros();

                if (tabla) {
                    tabla.setData(res.data || []);
                }
                $('#filtro_vs70').val('');

                if (typeof onReady === 'function') {
                    onReady(res);
                } else {
                    sicToast('Se cargaron ' + (res.data ? res.data.length : 0) + ' cuentas de servicio (Clase 70)');
                }
            }
        });
    }

    // Botón Buscar
    $root.on('click', '.btn-buscar-vs70', function (e) {
        e.preventDefault();
        consultarDatos(this);
    });

    // Exportación Excel .xlsx real con ExcelJS (estilos corporativos + regla verde de meta)
    function generarExcelVs70(res) {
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
                var r2 = ws.addRow(['Costo Servicio vs 70']);
                var r3 = ws.addRow(['Del ' + fechaIni() + ' Al ' + fechaFin()]);
                var r4 = ws.addRow(['(Expresado en Soles)']);
                ws.addRow([]);

                ws.mergeCells('A1:F1');
                ws.mergeCells('A2:F2');
                ws.mergeCells('A3:F3');
                ws.mergeCells('A4:F4');

                [r1, r2, r3, r4].forEach(function (r, idx) {
                    r.getCell(1).font = {
                        name: 'Calibri',
                        size: idx < 2 ? 12 : 10.5,
                        bold: true,
                        italic: idx >= 2,
                        color: { argb: 'FF0F254A' }
                    };
                    r.getCell(1).alignment = { horizontal: 'center', vertical: 'middle' };
                });

                var hdr = ws.addRow([
                    'Nro Cuenta', 'Nombre', 'Sumas Debe', 'Sumas Haber',
                    'Servicio Asignado', 'Costo Servicio'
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
                var sumD = 0, sumH = 0, sumA = 0, sumC = 0;

                rows.forEach(function (it, idx) {
                    var d = Number(it.sumas_debe || 0);
                    var h = Number(it.sumas_haber || 0);
                    var a = Number(it.servicio_asignado || 0);
                    var c = Number(it.costo_servicio || 0);
                    sumD += d; sumH += h; sumA += a; sumC += c;

                    var regla = evaluarReglaVerde(h, a);
                    var row   = ws.addRow([it.nro_cuenta || '', it.nombre || '', d, h, a, c]);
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
                        if ((colN === 4 && regla.pintarHaber) || (colN === 5 && regla.pintarAsignado)) {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFC3E6CB' } };
                            cell.font = { name: 'Calibri', size: 10.5, bold: true, color: { argb: 'FF155724' } };
                        }
                    });
                });

                var reglaTot = evaluarReglaVerde(sumH, sumA);
                var rTot = ws.addRow(['Total', '', sumD, sumH, sumA, sumC]);
                rTot.height = 23;
                rTot.eachCell({ includeEmpty: true }, function (cell, colN) {
                    cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FF0F172A' } };
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFC8C9CA' } };
                    cell.border = thin;
                    if (colN >= 3) {
                        cell.numFmt = '#,##0.00';
                        cell.alignment = { vertical: 'middle', horizontal: 'right' };
                    }
                    if ((colN === 4 && reglaTot.pintarHaber) || (colN === 5 && reglaTot.pintarAsignado)) {
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFC3E6CB' } };
                        cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FF155724' } };
                    }
                });

                ws.columns = [
                    { width: 15 }, { width: 46 }, { width: 18 },
                    { width: 18 }, { width: 20 }, { width: 18 }
                ];

                var archivo = String(res.archivo || 'COSTO_SERVICIO_VS_70').replace(/[^A-Za-z0-9_\-\.]/g, '_') + '.xlsx';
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
    $root.on('click', '.btn-exportar-vs70', function (e) {
        e.preventDefault();
        if (!validarFiltros()) { return; }

        if (ultimoPayload && ultimaClaveFilt === claveFiltros()) {
            generarExcelVs70(ultimoPayload);
            return;
        }

        consultarDatos(this, function (res) {
            generarExcelVs70(res);
        });
    });
});
