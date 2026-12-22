/**
 * Reporte de Activos Fijos y Formatos Contables / PLE (reporte-activos-fijos)
 * Motor de tablas: Tabulator (vía sicCrearTabla en general.js)
 */
$(function () {
    'use strict';

    var $root = $('#reporteActivosFijos');
    if (!$root.length) { return; }

    var token = $('#token').val() || $('meta[name="csrf-token"]').attr('content');
    var tabla = null;

    sicInitSelect2($root);

    function fmtNum(cell) {
        return parseFloat(cell.getValue() || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    tabla = sicCrearTabla('#tablaReporteAF', {
        data: [],
        placeholder: 'Seleccione Año y Formato y presione "Vista Previa" para consultar los registros.',
        columns: [
            { title: 'ITEM PLE', field: 'item_ple', width: 115, frozen: true },
            { title: 'CUENTA', field: 'cuenta_activo', width: 105, hozAlign: 'center', headerHozAlign: 'center' },
            { title: 'CATEGORÍA', field: 'categoria', minWidth: 165 },
            { title: 'NOMBRE DEL ACTIVO', field: 'nombre', minWidth: 230, widthGrow: 2 },
            { title: 'FACTURA', field: 'factura', width: 130 },
            { title: 'FEC. INICIO DEP.', field: 'fecha_inicio_depreciacion', width: 125, hozAlign: 'center', headerHozAlign: 'center' },
            { title: 'TASA (%)', field: 'tasa_depreciacion', width: 90, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum },
            { title: 'BASE CÁLCULO', field: 'base_de_calculo', width: 130, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum, bottomCalc: 'sum', bottomCalcParams: { precision: 2 } },
            { title: 'DEP. ACUM. ANT.', field: 'depreciacion_acumulada_anio_anterior', width: 135, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum, bottomCalc: 'sum', bottomCalcParams: { precision: 2 } },
            { title: 'DEP. AÑO', field: 'depreciacion_anio', width: 125, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum, bottomCalc: 'sum', bottomCalcParams: { precision: 2 } },
            { title: 'DEP. ACUM. TOTAL', field: 'depreciacion_acumulada_total', width: 140, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum, bottomCalc: 'sum', bottomCalcParams: { precision: 2 } },
            { title: 'SALDO A DEPRECIAR', field: 'saldo_a_depreciar', width: 145, hozAlign: 'right', headerHozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum, bottomCalc: 'sum', bottomCalcParams: { precision: 2 } }
        ]
    });

    function cargarPreview() {
        var anio    = $('#rep_af_anio').val();
        var formato = $('#rep_af_formato').val();
        if (!anio) {
            sicToast('Seleccione un año', 'warning');
            return;
        }
        sicAjaxPost('/ajax-preview-reporte-activos-fijos', {
            _token: token,
            anio: anio,
            formato: formato
        }, {
            mensaje: 'Consultando reporte de activos fijos…',
            btn: '#btnPreviewReporteAF',
            onSuccess: function (res) {
                if (res && res.success && tabla) {
                    tabla.replaceData(res.data || []);
                    sicToast('Vista previa cargada (' + (res.data ? res.data.length : 0) + ' registros)');
                }
            }
        });
    }

    $('#btnPreviewReporteAF').on('click', cargarPreview);

    function estiloCeldaHeader(cell, bgHex) {
        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF' + bgHex } };
        cell.font = { bold: true, color: { argb: 'FFFFFFFF' }, size: 10, name: 'Calibri' };
        cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
        cell.border = {
            top: { style: 'thin', color: { argb: 'FFD9D9D9' } },
            left: { style: 'thin', color: { argb: 'FFD9D9D9' } },
            bottom: { style: 'thin', color: { argb: 'FFD9D9D9' } },
            right: { style: 'thin', color: { argb: 'FFD9D9D9' } }
        };
    }

    function estiloBorde(cell) {
        cell.border = {
            top: { style: 'thin', color: { argb: 'FFE2E8F0' } },
            left: { style: 'thin', color: { argb: 'FFE2E8F0' } },
            bottom: { style: 'thin', color: { argb: 'FFE2E8F0' } },
            right: { style: 'thin', color: { argb: 'FFE2E8F0' } }
        };
    }

    function generarExcelReal(res) {
        if (typeof ExcelJS === 'undefined') {
            sicToast('ExcelJS no está disponible', 'error');
            return;
        }

        var wb       = new ExcelJS.Workbook();
        var catalogo = res.data || [];
        var resumen  = res.resumen_cuentas || [];
        var mesesEsp = res.meses_esp || {
            1: 'Enero', 2: 'Febrero', 3: 'Marzo', 4: 'Abril',
            5: 'Mayo', 6: 'Junio', 7: 'Julio', 8: 'Agosto',
            9: 'Setiembre', 10: 'Octubre', 11: 'Noviembre', 12: 'Diciembre'
        };
        var empresa  = res.empresa || '';
        var rucEmp   = res.ruc_empresa || '';
        var anio     = res.anio || '';
        var formato  = res.formato || 'control_depreciacion';
        var nombreArchivo = 'Reporte_Activos_Fijos_' + formato.toUpperCase() + '_' + anio + '.xlsx';

        if (formato === 'control_depreciacion') {
            nombreArchivo = 'Control_Activos_Fijos_y_Depreciacion_' + anio + '.xlsx';

            // ── HOJA 1: Regist Activo Fijo ─────────────────────────────────
            var ws1 = wb.addWorksheet('Regist Activo Fijo');
            ws1.addRow(['REGISTRO DE ACTIVOS ' + empresa]);
            ws1.mergeCells('A1:G1');
            ws1.getCell('A1').font = { bold: true, size: 12 };

            ws1.addRow(['RUC: ' + rucEmp + ' | EJERCICIO: ' + anio]);
            ws1.mergeCells('A2:G2');
            ws1.getCell('A2').font = { bold: true, size: 11 };

            var headers1 = [
                'Cuenta', 'Descripcion', 'ITEM PLE', 'RUC', 'FACTURA', 'MODELO/MARCA', 'SERIE/NUMERO', 'PLACA',
                'Centro costo/Gasto', 'Proceso', 'Tipo De Activo', 'Mes', 'Saldo Inicial', 'Adiciones ' + anio,
                'Bajas Ejercicios Anteriores', 'Bajas', 'Valor residual', 'Base de Calculo', 'Fecha De Adq',
                'Fecha De Inicio', 'Tasa', 'Dias a depreciar nuevo mes', 'Saldo Inicial Deprec Acum.'
            ];
            for (var m = 1; m <= 12; m++) { headers1.push(mesesEsp[m] || ('Mes ' + m)); }
            headers1.push('Depreciación ' + anio, 'Depreciación Acumulada', 'Saldo Depr');

            var hRow1 = ws1.addRow(headers1);
            hRow1.height = 28;
            hRow1.eachCell(function (cell, colNum) {
                var bg = '1F4E78';
                if (colNum >= 24 && colNum <= 35) bg = '2E75B6';
                else if (colNum === 36 || colNum === 37) bg = '70AD47';
                else if (colNum === 38) bg = 'C00000';
                estiloCeldaHeader(cell, bg);
            });

            catalogo.forEach(function (a) {
                var modeloMarca = ((a.modelo || '') + ' ' + (a.marca || '')).trim();
                var fila = [
                    a.cuenta_activo || '',
                    a.nombre || '',
                    a.item_ple || '',
                    a.ruc || '',
                    a.factura || '',
                    modeloMarca,
                    a.numero_serie || '',
                    a.placa || '',
                    a.centro_costo || '',
                    a.proceso || '',
                    a.tipo_activo || a.categoria || '',
                    a.mes_adquisicion || '',
                    parseFloat(a.saldo_inicial || 0),
                    parseFloat(a.adquisicion || 0),
                    parseFloat(a.baja_ejercicios_anteriores || 0),
                    parseFloat(a.bajas || 0),
                    parseFloat(a.valor_residual || 0),
                    parseFloat(a.base_de_calculo || 0),
                    a.fecha_adquisicion || '',
                    a.fecha_inicio_depreciacion || '',
                    parseFloat(a.tasa_depreciacion || 0).toFixed(2) + '%',
                    a.Dias_depreciar_nuevo_mes !== undefined ? a.Dias_depreciar_nuevo_mes : (a.dias || 0),
                    parseFloat(a.depreciacion_acumulada_anio_anterior || 0)
                ];
                for (var m = 1; m <= 12; m++) {
                    fila.push(parseFloat((a.meses && a.meses[m]) ? a.meses[m] : 0));
                }
                fila.push(
                    parseFloat(a.depreciacion_anio || 0),
                    parseFloat(a.depreciacion_acumulada_total || 0),
                    parseFloat(a.saldo_a_depreciar || 0)
                );

                var r = ws1.addRow(fila);
                r.eachCell(function (cell, colNum) {
                    estiloBorde(cell);
                    if ([1, 3, 4, 5, 8, 12, 19, 20, 22].indexOf(colNum) !== -1) {
                        cell.alignment = { horizontal: 'center' };
                    } else if ((colNum >= 13 && colNum <= 18) || colNum >= 23) {
                        cell.alignment = { horizontal: 'right' };
                        cell.numFmt = '#,##0.00';
                        if (colNum >= 36) cell.font = { bold: true };
                    } else if (colNum === 21) {
                        cell.alignment = { horizontal: 'right' };
                    }
                });
            });

            ws1.columns.forEach(function (col, idx) {
                col.width = idx === 1 ? 36 : (idx === 5 || idx === 8 || idx === 10 ? 20 : 14);
            });

            // ── HOJA 2: Resumen Activ. ─────────────────────────────────────
            var ws2 = wb.addWorksheet('Resumen Activ.');
            ws2.addRow([empresa]); ws2.mergeCells('A1:F1'); ws2.getCell('A1').font = { bold: true, size: 12 };
            ws2.addRow(['RUC: ' + rucEmp]); ws2.mergeCells('A2:F2'); ws2.getCell('A2').font = { bold: true, size: 11 };
            ws2.addRow(['RESUMEN DE ACTIVOS FIJOS Y DEPRECIACIÓN - EJERCICIO ' + anio]); ws2.mergeCells('A3:F3'); ws2.getCell('A3').font = { bold: true, size: 11 };

            var headers2 = ['Cuenta Activo', 'Glosa / Categoría', 'SALDO INICIAL'];
            for (var m = 1; m <= 12; m++) { headers2.push(mesesEsp[m] || ('Mes ' + m)); }
            headers2.push('TOTAL');

            var hRow2 = ws2.addRow(headers2);
            hRow2.height = 26;
            hRow2.eachCell(function (cell, colNum) {
                var bg = '1F4E78';
                if (colNum >= 4 && colNum <= 15) bg = '2E75B6';
                else if (colNum === 16) bg = '70AD47';
                estiloCeldaHeader(cell, bg);
            });

            var totCols = {};
            for (var m = 1; m <= 12; m++) { totCols[m] = 0; }
            var totSaldoIni = 0, totGeneral = 0;

            resumen.forEach(function (row) {
                var sIni = parseFloat(row.saldo_inicial || 0);
                totSaldoIni += sIni;
                var totFila = sIni;
                var fila2 = [row.cuenta || '', row.glosa || '', sIni];
                for (var m = 1; m <= 12; m++) {
                    var valM = parseFloat((row.meses && row.meses[m]) ? row.meses[m] : 0);
                    totCols[m] += valM;
                    totFila += valM;
                    fila2.push(valM);
                }
                totGeneral += totFila;
                fila2.push(totFila);

                var r2 = ws2.addRow(fila2);
                r2.eachCell(function (cell, colNum) {
                    estiloBorde(cell);
                    if (colNum === 1) {
                        cell.alignment = { horizontal: 'center' };
                        cell.font = { bold: true };
                    } else if (colNum >= 3) {
                        cell.alignment = { horizontal: 'right' };
                        cell.numFmt = '#,##0.00';
                        if (colNum === 16) cell.font = { bold: true };
                    }
                });
            });

            var filaTot = ['TOTAL GENERAL', '', totSaldoIni];
            for (var m = 1; m <= 12; m++) { filaTot.push(totCols[m]); }
            filaTot.push(totGeneral);
            var rTot = ws2.addRow(filaTot);
            ws2.mergeCells('A' + rTot.number + ':B' + rTot.number);
            rTot.eachCell(function (cell, colNum) {
                estiloBorde(cell);
                cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFD9E1F2' } };
                cell.font = { bold: true };
                if (colNum <= 2) cell.alignment = { horizontal: 'center' };
                else {
                    cell.alignment = { horizontal: 'right' };
                    cell.numFmt = '#,##0.00';
                }
            });

            ws2.columns.forEach(function (col, idx) {
                col.width = idx === 1 ? 38 : 15;
            });
        } else if (formato === 'pleuno') {
            nombreArchivo = 'Formato_PLE_7_1_' + anio + '.xlsx';
            var ws = wb.addWorksheet('Formato PLE 7.1');
            var nums = [''];
            for (var i = 1; i <= 37; i++) nums.push(i);
            ws.addRow(nums);
            var hPle1 = ws.addRow([
                'Fila/Col', 'Periodo', 'Periodo Codigo', 'Periodo Registro', 'Catálogo- Ver Tabla 13.',
                'Codigo Activo. Según Campo 04', 'Codigo UNSPSC o GTIN. Ver Tabla 13', 'Tipo Activo. Según campo 06.',
                'Codigo Activo. Ver Tabla 18', 'Cuenta Activo', 'Estado Activo', 'Descripción Activo',
                'Marca', 'Modelo', 'Serie', 'Saldo Inicial', 'Adquis. o Adiciones', 'Mejoras', 'Retiros',
                'Ajustes', 'Revaluacion Voluntaria', 'Revaluacion por Reorganizacion', 'Otras Revaluaciones',
                'Ajuste por Inflación', 'Adquisicion', 'Activado el', 'Metodo Depreciacion',
                'Autorizacion para Cambiar Metodo', 'Tasa Deprec.', 'Depreciacion Acumulada Ej. Anterior',
                'Depreciacion sin Revaluacion', 'Depreciacion de Retiros/bajas', 'Depreciacion de Otros Aj.',
                'Deprec. Revaluacion Volunt.', 'Depreciac. por Reorg. de Sociedades', 'Deprec. de Otras Revaluaciones',
                'Ajuste por Inflac. de la Deprec', 'Estado'
            ]);
            hPle1.eachCell(function (c) { estiloCeldaHeader(c, '1F4E78'); });
            catalogo.forEach(function (a, idx) {
                ws.addRow([
                    idx + 1,
                    String(anio) + '0000',
                    (a.cod_periodo || '') + (a.nro_asiento || ''),
                    (a.cond_asiento === 'APERTURA' ? 'A' : 'M') + (a.nro_asiento || ''),
                    9, a.item_ple || '', '', '', 1, a.cuenta_activo || '', 9, a.nombre || '',
                    a.marca || '', a.modelo || '', a.numero_serie || '',
                    a.cond_asiento === 'APERTURA' ? parseFloat(a.saldo_inicial || 0) : 0,
                    parseInt(a.anio_adquisicion || 0, 10) === parseInt(anio, 10) ? parseFloat(a.adquisicion || 0) : 0,
                    0, 0, 0, 0, 0, 0, 0,
                    a.fecha_adquisicion || '', a.fecha_inicio_depreciacion || '',
                    1, '-', parseFloat(a.tasa_depreciacion || 0),
                    a.cond_asiento === 'SALDO' ? parseFloat(a.depreciacion_acumulada_anio_anterior || 0) : 0,
                    a.cond_asiento === 'MOVIMIENTO' ? parseFloat(a.depreciacion_anio || 0) : 0,
                    0, 0, 0, 0, 0, 0, 1
                ]);
            });
        } else if (formato === 'pletres') {
            nombreArchivo = 'Formato_PLE_7_3_' + anio + '.xlsx';
            var ws3 = wb.addWorksheet('Formato PLE 7.3');
            ws3.addRow(['', 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11]);
            var hPle3 = ws3.addRow([
                'Fila/Col', 'Periodo', 'Periodo Codigo', 'Periodo Registro', 'Catálogo',
                'Codigo Propio del Activo Fijo', 'Fecha Adquisicion', 'Valor de adquisición del Activo Fijo',
                'Ajuste por diferencia de cambio del Activo Fijo', 'Depreciación del ejercicio',
                'Depre.relacionada con otros ajustes', 'Indica el Estado de la Operación'
            ]);
            hPle3.eachCell(function (c) { estiloCeldaHeader(c, '1F4E78'); });
            catalogo.forEach(function (a, idx) {
                ws3.addRow([
                    idx + 1, a.periodo || '', '', '', 9, a.item_ple || '', a.fecha_adquisicion || '',
                    parseFloat(a.adquisicion || 0), parseFloat(a.saldo_inicial || 0),
                    parseFloat(a.depreciacion_anio || 0), 0, 1
                ]);
            });
        } else if (formato === 'plecuatro') {
            nombreArchivo = 'Formato_PLE_7_4_' + anio + '.xlsx';
            var ws4 = wb.addWorksheet('Formato PLE 7.4');
            ws4.addRow(['', 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11]);
            var hPle4 = ws4.addRow([
                'Fila/Col', 'Periodo', 'Periodo Codigo', 'Periodo Registro', 'Catálogo',
                'Codigo Activo', 'Fecha Arrendamiento', 'Codigo Propio del Activo Fijo',
                'Fecha de Inicio del Arrendamiento', 'Número de Cuotas Pactadas',
                'Monto Total del Contrato', 'Indica el Estado de la Operación'
            ]);
            hPle4.eachCell(function (c) { estiloCeldaHeader(c, '1F4E78'); });
            catalogo.forEach(function (a, idx) {
                ws4.addRow([
                    idx + 1, a.periodo || '', '', '', 9, a.item_ple || '', a.fecha_adquisicion || '',
                    a.item_ple || '', a.fecha_adquisicion || '', 1, parseFloat(a.saldo_inicial || 0), 1
                ]);
            });
        }

        wb.xlsx.writeBuffer().then(function (buffer) {
            var blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
            var url = URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = url;
            a.download = nombreArchivo;
            document.body.appendChild(a);
            a.click();
            a.remove();
            URL.revokeObjectURL(url);
        });
    }

    $('#formExportarIATR').on('submit', function (e) {
        if (!sicValidarForm($(this))) {
            e.preventDefault();
            return;
        }
        var extension = $('#rep_af_extension').val();
        if (extension === 'excel') {
            e.preventDefault();
            var anio    = $('#rep_af_anio').val();
            var formato = $('#rep_af_formato').val();
            sicAjaxPost('/ajax-preview-reporte-activos-fijos', {
                _token: token,
                anio: anio,
                formato: formato
            }, {
                mensaje: 'Generando Excel (.xlsx)…',
                btn: '#btnDescargarFormatoAF',
                onSuccess: function (res) {
                    if (res && res.success) {
                        generarExcelReal(res);
                        sicToast('Excel generado correctamente');
                    }
                }
            });
        }
    });
});
