/* =========================================================================
   Opción: Saldos Kardex por Procesos a la Fecha (gestion-saldo-kardex-procesos)
   Migrado desde meta/public/js/opciones/saldokardexprocesos.js
   Exactas 8 columnas en el mismo orden de meta:
     N° | Proceso / Tipo Kardex | Código Producto | Nombre Producto |
     Serie - N° Doc | Saldo Cantidad | Costo Unit. (S/) | Saldo Total (S/)
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#saldokardexprocesos');
    if (!$root.length) { return; }

    var $form           = $('#formSaldoKardexProcesos');
    var ultimoPayload   = null;
    var ultimaClaveFilt = null;

    // Inicializar Select2 estándar del SIC en los combos de filtros
    if (typeof sicInitSelect2 === 'function') {
        sicInitSelect2($root);
    }

    function token()      { return $('#token').val(); }
    function idopcion()   { return $('#idopcion').val(); }
    function codEmpr()    { return $('#cod_empr').val() || ''; }
    function codCentro()  { return $('#cod_centro').val() || ''; }
    function procesoVal() { return $('#proceso').val() || 'TODOS'; }
    function fechaHasta() { return $('#fechahasta').val() || ''; }

    function claveFiltros() {
        return [codEmpr(), codCentro(), procesoVal(), fechaHasta()].join('|');
    }

    function escHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function fmtNum(v, dec) {
        var n = Number(v || 0);
        if (isNaN(n)) { n = 0; }
        return n.toLocaleString('en-US', {
            minimumFractionDigits: dec,
            maximumFractionDigits: dec
        });
    }

    function sanearNombreHoja(nombre, usados) {
        var base = String(nombre || '')
            .replace(/[\\\/\?\*\:\[\]]/g, '_')
            .trim()
            .substring(0, 30);
        if (!base) { base = 'PROCESO'; }

        var candidato = base;
        var contador  = 1;
        while (usados[candidato.toLowerCase()]) {
            candidato = base.substring(0, 26) + '_' + contador;
            contador++;
        }
        usados[candidato.toLowerCase()] = true;
        return candidato;
    }

    function validarFiltros() {
        return sicValidarForm($form);
    }

    // ── Tabla Tabulator (8 columnas exactas de meta) ─────────────────────
    var tabla = sicCrearTabla('#tablaSaldoKardexProcesos', {
        data: [],
        pagination: 'local',
        paginationSize: 25,
        paginationSizeSelector: [25, 50, 100, 250, true],
        height: '62vh',
        layout: 'fitColumns',
        placeholder: 'Haga clic en "Buscar Saldos" para cargar los saldos de Kardex a la fecha seleccionada.',
        columns: [
            {
                title: 'N°',
                field: 'nro',
                width: 65,
                hozAlign: 'center',
                frozen: true
            },
            {
                title: 'Proceso / Tipo Kardex',
                field: 'proceso',
                width: 195,
                hozAlign: 'center',
                headerFilter: 'input',
                headerFilterPlaceholder: 'Proceso…',
                formatter: function (cell) {
                    var val = cell.getValue() || '';
                    return '<span class="sic-skp-badge">' + escHtml(val) + '</span>';
                }
            },
            {
                title: 'Código Producto',
                field: 'producto_id',
                width: 145,
                hozAlign: 'center',
                cssClass: 'sic-skp-code',
                headerFilter: 'input',
                headerFilterPlaceholder: 'Código…'
            },
            {
                title: 'Nombre Producto',
                field: 'nom_producto',
                minWidth: 240,
                widthGrow: 2.2,
                headerFilter: 'input',
                headerFilterPlaceholder: 'Producto…'
            },
            {
                title: 'Serie - N° Doc',
                field: 'documento',
                width: 140,
                hozAlign: 'center',
                cssClass: 'sic-skp-doc',
                headerFilter: 'input',
                headerFilterPlaceholder: 'Serie-Doc…'
            },
            {
                title: 'Saldo Cantidad',
                field: 'cantidad',
                width: 150,
                hozAlign: 'right',
                cssClass: 'sic-num sic-skp-cant',
                bottomCalc: 'sum',
                formatter: function (cell) {
                    return fmtNum(cell.getValue(), 4);
                },
                bottomCalcFormatter: function (cell) {
                    return fmtNum(cell.getValue(), 4);
                }
            },
            {
                title: 'Costo Unit. (S/)',
                field: 'costo_unit',
                width: 145,
                hozAlign: 'right',
                cssClass: 'sic-num',
                formatter: function (cell) {
                    return 'S/ ' + fmtNum(cell.getValue(), 4);
                },
                bottomCalc: function () {
                    return '-';
                },
                bottomCalcFormatter: function () {
                    return '-';
                }
            },
            {
                title: 'Saldo Total (S/)',
                field: 'total',
                width: 165,
                hozAlign: 'right',
                cssClass: 'sic-num sic-skp-total',
                bottomCalc: 'sum',
                formatter: function (cell) {
                    return 'S/ ' + fmtNum(cell.getValue(), 2);
                },
                bottomCalcFormatter: function (cell) {
                    return 'S/ ' + fmtNum(cell.getValue(), 2);
                }
            }
        ]
    });

    // Filtro rápido en vivo sobre Proceso, Código, Nombre y Documento
    $('#filtro_skp').on('input', function () {
        if (!tabla) { return; }
        var q = String($(this).val() || '').toLowerCase().trim();
        if (q === '') {
            tabla.clearFilter();
        } else {
            tabla.setFilter(function (d) {
                return String(d.proceso || '').toLowerCase().indexOf(q) !== -1 ||
                       String(d.producto_id || '').toLowerCase().indexOf(q) !== -1 ||
                       String(d.nom_producto || '').toLowerCase().indexOf(q) !== -1 ||
                       String(d.documento || '').toLowerCase().indexOf(q) !== -1;
            });
        }
    });

    // Consulta AJAX reutilizable (para Buscar Saldos y Exportar Excel)
    function consultarDatos(btn, onReady) {
        if (!validarFiltros()) { return; }

        sicAjaxPost('/ajax-buscar-saldo-kardex-procesos', {
            _token: token(),
            idopcion: idopcion(),
            cod_empr: codEmpr(),
            cod_centro: codCentro(),
            proceso: procesoVal(),
            fechahasta: fechaHasta()
        }, {
            mensaje: 'Consultando Saldos Kardex por Procesos…',
            btn: btn,
            onSuccess: function (res) {
                if (!res || !res.success) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: (res && res.message) || 'No se pudo consultar los saldos de Kardex.',
                        confirmButtonColor: '#1d3a6d'
                    });
                    return;
                }

                ultimoPayload   = res;
                ultimaClaveFilt = claveFiltros();

                if (tabla) {
                    tabla.setData(res.data || []);
                }
                $('#filtro_skp').val('');

                if (typeof onReady === 'function') {
                    onReady(res);
                } else {
                    sicToast('Se cargaron ' + (res.data ? res.data.length : 0) + ' registros de saldo');
                }
            }
        });
    }

    // Botón Buscar Saldos
    $root.on('click', '.btn-buscar-skp', function (e) {
        e.preventDefault();
        consultarDatos(this);
    });

    // Helpers de estilo ExcelJS
    var thinBorder = {
        top:    { style: 'thin', color: { argb: 'FFE2E8F0' } },
        bottom: { style: 'thin', color: { argb: 'FFE2E8F0' } },
        left:   { style: 'thin', color: { argb: 'FFE2E8F0' } },
        right:  { style: 'thin', color: { argb: 'FFE2E8F0' } }
    };

    function aplicarEncabezadoHoja(ws, titulo, subtitulo, columnas, colFinalLetra) {
        var r1 = ws.addRow([titulo]);
        var r2 = ws.addRow([subtitulo]);
        ws.addRow([]);

        ws.mergeCells('A1:' + colFinalLetra + '1');
        ws.mergeCells('A2:' + colFinalLetra + '2');

        r1.getCell(1).font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FF0F254A' } };
        r1.getCell(1).alignment = { horizontal: 'center', vertical: 'middle' };
        r1.height = 24;

        r2.getCell(1).font = { name: 'Calibri', size: 10.5, bold: true, italic: true, color: { argb: 'FF334155' } };
        r2.getCell(1).alignment = { horizontal: 'center', vertical: 'middle' };
        r2.height = 20;

        var hdr = ws.addRow(columnas);
        hdr.height = 26;
        hdr.eachCell(function (cell) {
            cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1D3A6D' } };
            cell.alignment = { vertical: 'middle', horizontal: 'center' };
            cell.border = {
                top:    { style: 'thin',   color: { argb: 'FF0F254A' } },
                bottom: { style: 'medium', color: { argb: 'FFF59E0B' } },
                left:   { style: 'thin',   color: { argb: 'FF2E4E87' } },
                right:  { style: 'thin',   color: { argb: 'FF2E4E87' } }
            };
        });
    }

    function construirHojaResumen(wb, nombreHoja, resumen, empresa, fechaDisp) {
        var ws = wb.addWorksheet(nombreHoja, { views: [{ state: 'frozen', ySplit: 4 }] });
        var subtitulo = 'EMPRESA: ' + empresa + ' | FECHA HASTA: ' + fechaDisp + ' | PROCESO: TODOS LOS PROCESOS';

        aplicarEncabezadoHoja(
            ws,
            'REPORTE RESUMEN DE SALDOS KARDEX POR PROCESOS A LA FECHA',
            subtitulo,
            ['N°', 'Proceso / Tipo Kardex', 'N° Registros', 'Saldo Cantidad Total', 'Saldo Total (S/)'],
            'E'
        );

        var totProds = 0, totCant = 0, totSoles = 0;

        resumen.forEach(function (item, idx) {
            var prods = Number(item.cant_productos || 0);
            var cant  = Number(item.total_cantidad || 0);
            var soles = Number(item.total_soles || 0);
            totProds += prods;
            totCant  += cant;
            totSoles += soles;

            var row = ws.addRow([idx + 1, item.proceso || '', prods, cant, soles]);
            row.height = 20;
            var esPar = (idx % 2 === 1);

            row.eachCell({ includeEmpty: true }, function (cell, colN) {
                cell.font = { name: 'Calibri', size: 10.5, color: { argb: 'FF0F172A' } };
                cell.border = thinBorder;
                if (esPar) {
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
                }
                if (colN === 1 || colN === 2) {
                    cell.alignment = { vertical: 'middle', horizontal: 'center' };
                } else if (colN === 3) {
                    cell.numFmt = '#,##0';
                    cell.alignment = { vertical: 'middle', horizontal: 'center' };
                } else if (colN === 4) {
                    cell.numFmt = '#,##0.0000';
                    cell.alignment = { vertical: 'middle', horizontal: 'right' };
                } else if (colN === 5) {
                    cell.numFmt = '#,##0.00';
                    cell.alignment = { vertical: 'middle', horizontal: 'right' };
                }
            });
        });

        var rTot = ws.addRow(['TOTAL GENERAL:', '', totProds, totCant, totSoles]);
        ws.mergeCells('A' + rTot.number + ':B' + rTot.number);
        rTot.height = 23;
        rTot.eachCell({ includeEmpty: true }, function (cell, colN) {
            cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FF0F172A' } };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFC8C9CA' } };
            cell.border = thinBorder;
            if (colN <= 2) {
                cell.alignment = { vertical: 'middle', horizontal: 'right' };
            } else if (colN === 3) {
                cell.numFmt = '#,##0';
                cell.alignment = { vertical: 'middle', horizontal: 'center' };
            } else if (colN === 4) {
                cell.numFmt = '#,##0.0000';
                cell.alignment = { vertical: 'middle', horizontal: 'right' };
            } else if (colN === 5) {
                cell.numFmt = '#,##0.00';
                cell.alignment = { vertical: 'middle', horizontal: 'right' };
            }
        });

        ws.columns = [
            { width: 10 },
            { width: 32 },
            { width: 18 },
            { width: 24 },
            { width: 24 }
        ];
    }

    function construirHojaDetalle(wb, nombreHoja, items, empresa, fechaDisp, nombreProceso) {
        var ws = wb.addWorksheet(nombreHoja, { views: [{ state: 'frozen', ySplit: 4 }] });
        var subtitulo = 'EMPRESA: ' + empresa + ' | FECHA HASTA: ' + fechaDisp + ' | PROCESO: ' + nombreProceso;

        aplicarEncabezadoHoja(
            ws,
            'REPORTE DE SALDOS KARDEX POR PROCESOS A LA FECHA',
            subtitulo,
            [
                'N°', 'Proceso / Tipo Kardex', 'Código Producto', 'Nombre Producto',
                'Serie - N° Doc', 'Saldo Cantidad', 'Costo Unit. (S/)', 'Saldo Total (S/)'
            ],
            'H'
        );

        var totCant = 0, totSoles = 0;

        items.forEach(function (it, idx) {
            var cant   = Number(it.cantidad || 0);
            var soles  = Number(it.total || 0);
            var costoU = (cant !== 0) ? (soles / cant) : 0;
            totCant  += cant;
            totSoles += soles;

            var row = ws.addRow([
                idx + 1,
                it.proceso || '',
                it.producto_id || '',
                it.nom_producto || '',
                it.documento || '-',
                cant,
                costoU,
                soles
            ]);
            row.height = 20;
            var esPar = (idx % 2 === 1);

            row.eachCell({ includeEmpty: true }, function (cell, colN) {
                cell.font = { name: 'Calibri', size: 10.5, color: { argb: 'FF0F172A' } };
                cell.border = thinBorder;
                if (esPar) {
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
                }
                if (colN === 1 || colN === 2 || colN === 3 || colN === 5) {
                    cell.alignment = { vertical: 'middle', horizontal: 'center' };
                } else if (colN === 4) {
                    cell.alignment = { vertical: 'middle', horizontal: 'left' };
                } else if (colN === 6 || colN === 7) {
                    cell.numFmt = '#,##0.0000';
                    cell.alignment = { vertical: 'middle', horizontal: 'right' };
                } else if (colN === 8) {
                    cell.numFmt = '#,##0.00';
                    cell.alignment = { vertical: 'middle', horizontal: 'right' };
                }
            });
        });

        var rTot = ws.addRow(['TOTAL GENERAL:', '', '', '', '', totCant, '-', totSoles]);
        ws.mergeCells('A' + rTot.number + ':E' + rTot.number);
        rTot.height = 23;
        rTot.eachCell({ includeEmpty: true }, function (cell, colN) {
            cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FF0F172A' } };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFC8C9CA' } };
            cell.border = thinBorder;
            if (colN <= 5 || colN === 7) {
                cell.alignment = { vertical: 'middle', horizontal: 'right' };
            } else if (colN === 6) {
                cell.numFmt = '#,##0.0000';
                cell.alignment = { vertical: 'middle', horizontal: 'right' };
            } else if (colN === 8) {
                cell.numFmt = '#,##0.00';
                cell.alignment = { vertical: 'middle', horizontal: 'right' };
            }
        });

        ws.columns = [
            { width: 8 },
            { width: 24 },
            { width: 18 },
            { width: 46 },
            { width: 18 },
            { width: 20 },
            { width: 18 },
            { width: 22 }
        ];
    }

    // Exportación Excel .xlsx real con ExcelJS (reproduce multi-hoja exacta de meta)
    function generarExcelSkp(res) {
        if (typeof ExcelJS === 'undefined') {
            sicToast('ExcelJS no está disponible', 'error');
            return;
        }
        abrircargando('Generando archivo Excel (.xlsx)…');

        setTimeout(function () {
            try {
                var wb = new ExcelJS.Workbook();
                wb.creator = 'SIC - Sistema Integral Contable';

                var empresa   = res.empresa || '';
                var fechaDisp = res.fechahasta_disp || fechaHasta();
                var proc      = res.proceso || procesoVal();
                var rows      = tabla ? (tabla.getData('active') || []) : (res.data || []);

                if (proc === 'TODOS' || proc === 'TODOS LOS PROCESOS') {
                    var grupos  = {};
                    var orden   = [];
                    var resumen = [];

                    rows.forEach(function (it) {
                        var prcKey = String(it.proceso || '').trim() || 'OTROS';
                        if (!grupos[prcKey]) {
                            grupos[prcKey] = {
                                proceso: prcKey,
                                items: [],
                                cant_productos: 0,
                                total_cantidad: 0,
                                total_soles: 0
                            };
                            orden.push(prcKey);
                        }
                        grupos[prcKey].items.push(it);
                        grupos[prcKey].cant_productos++;
                        grupos[prcKey].total_cantidad += Number(it.cantidad || 0);
                        grupos[prcKey].total_soles    += Number(it.total || 0);
                    });

                    orden.forEach(function (k) {
                        resumen.push({
                            proceso:        grupos[k].proceso,
                            cant_productos: grupos[k].cant_productos,
                            total_cantidad: grupos[k].total_cantidad,
                            total_soles:    grupos[k].total_soles
                        });
                    });

                    // Hoja 1: Resumen General por Proceso
                    construirHojaResumen(wb, 'TODOS', resumen, empresa, fechaDisp);

                    // Hojas siguientes: 1 hoja independiente por cada proceso
                    var usados = { todos: true };
                    orden.forEach(function (nombreProceso) {
                        var sheetName = sanearNombreHoja(nombreProceso, usados);
                        construirHojaDetalle(wb, sheetName, grupos[nombreProceso].items, empresa, fechaDisp, nombreProceso);
                    });
                } else {
                    var usadosSingle = {};
                    var nombreHoja   = sanearNombreHoja(proc || 'Saldos', usadosSingle);
                    construirHojaDetalle(wb, nombreHoja, rows, empresa, fechaDisp, proc);
                }

                var archivo = String(res.archivo || 'SALDOS_KARDEX_PROCESOS').replace(/[^A-Za-z0-9_\-\.]/g, '_') + '.xlsx';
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
    $root.on('click', '.btn-exportar-skp', function (e) {
        e.preventDefault();
        if (!validarFiltros()) { return; }

        if (ultimoPayload && ultimaClaveFilt === claveFiltros()) {
            generarExcelSkp(ultimoPayload);
            return;
        }

        consultarDatos(this, function (res) {
            generarExcelSkp(res);
        });
    });
});
