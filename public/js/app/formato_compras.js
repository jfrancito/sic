/* =========================================================================
   Opción: Registro Compras - Formato Compras (gestion-asiento-formato-compras)
   Migrado desde meta/public/js/compras/asientoformatocompras.js y FormatoComprasController
   Respeta el MISMO orden exacto de las 33 columnas y grupos de proyecto/meta.
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#formatocompras');
    if (!$root.length) { return; }

    var $form        = $('#formdescargar');
    var modalEl      = document.getElementById('modalDetalleFormatoCompras');
    var yaConsultado = false;

    function token()       { return $('#token').val(); }
    function idopcion()    { return $('#idopcion').val(); }
    function fechaInicio() { return $('#startDate').val(); }
    function fechaFin()    { return $('#endDate').val(); }
    function esc(v)        { return $('<span>').text(v === null || v === undefined ? '' : String(v)).html(); }

    function fmtNum(v, dec) {
        var d = dec === undefined ? 4 : dec;
        var n = Number(v || 0);
        return n.toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d });
    }

    function colTexto(title, field, ancho, titleDownload, align) {
        return {
            title: title,
            titleDownload: titleDownload || title,
            field: field,
            width: ancho || 110,
            hozAlign: align || 'left',
            headerWordWrap: true,
            headerFilter: 'input',
            headerFilterPlaceholder: 'Filtrar…'
        };
    }

    function colMonto(title, field, titleDownload, conSuma, ancho) {
        var def = {
            title: title,
            titleDownload: titleDownload || title,
            field: field,
            width: ancho || 112,
            hozAlign: 'right',
            cssClass: 'sic-num',
            headerWordWrap: true,
            excelNumFmt: '0.0000',
            formatter: function (cell) { return fmtNum(cell.getValue(), 4); }
        };
        if (conSuma !== false) {
            def.bottomCalc = 'sum';
            def.bottomCalcFormatter = function (cell) { return fmtNum(cell.getValue(), 4); };
        }
        return def;
    }

    // ── Exactas 33 columnas y grupos jerárquicos de proyecto/meta ───────
    var columnasFormato = [
        {
            title: 'ID',
            titleDownload: 'ID',
            field: 'ID',
            width: 58,
            hozAlign: 'center',
            frozen: true,
            headerWordWrap: true,
            headerFilter: 'input',
            headerFilterPlaceholder: '#'
        },
        colTexto('CUENTA CONTABLE', 'CUENTA_CONTABLE', 88, null, 'center'),
        colTexto('TIPO COMPRA', 'TIPO_COMPRA', 95, null, 'center'),
        colTexto('PERIODO', 'PERIODO', 78, null, 'center'),
        colTexto('CUO', 'CUO', 150, null, 'left'),
        colTexto('NUMERO CORRELATIVO DEL ASIENTO CONTABLE', 'NRO_ASIENTO', 115, null, 'center'),
        colTexto('FECHA DE EMISIÓN DEL COMPROBANTE DE PAGO O DOCUMENTO', 'FECHA_EMISION', 105, null, 'center'),
        colTexto('FECHA DE VENCIMIENTO O FECHA DE PAGO', 'FECHA_VENCIMIENTO', 105, null, 'center'),
        {
            title: 'COMPROBANTE DE PAGO O DOCUMENTO',
            headerWordWrap: true,
            columns: [
                colTexto('TIPO', 'COD_SUNAT_DOCUMENTO', 62, 'TIPO CP', 'center'),
                colTexto('SERIE/CÓDIGO ADUANA', 'SERIE', 88, 'SERIE/CÓDIGO ADUANA CP', 'center'),
                colTexto('NUMERO', 'NUMERO', 95, 'NUMERO CP', 'left'),
                colTexto('DESCRIPCIÓN', 'TIPO_DESCRIPCION', 150, 'DESCRIPCIÓN CP', 'left')
            ]
        },
        {
            title: 'INFORMACIÓN PROVEEDOR',
            headerWordWrap: true,
            columns: [
                {
                    title: 'DOCUMENTO IDENTIDAD',
                    headerWordWrap: true,
                    columns: [
                        colTexto('TIPO', 'COD_SUNAT_TIPO', 60, 'TIPO DOC. PROV.', 'center'),
                        colTexto('NUMERO', 'NUMERO_DOCUMENTO', 108, 'NUMERO DOC. PROV.', 'left')
                    ]
                },
                colTexto(
                    'APELLIDOS Y NOMBRES, DENOMINACIÓN O RAZÓN SOCIAL',
                    'NOMBRE_EMPRESA',
                    220,
                    'APELLIDOS Y NOMBRES, DENOMINACIÓN O RAZÓN SOCIAL PROV.',
                    'left'
                )
            ]
        },
        {
            title: 'ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES GRAVADAS Y/O EXPORTACIÓN',
            headerWordWrap: true,
            columns: [
                colMonto('BASE IMPONIBLE', 'BASE_IMPONIBLE_IGV_EXPORTACION', 'BASE IMPONIBLE GRAVADAS Y/O EXPORTACIÓN', true, 112),
                colMonto('IGV', 'IGV_EXPORTACION', 'IGV GRAVADAS Y/O EXPORTACIÓN', true, 105)
            ]
        },
        {
            title: 'ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES NO GRAVADAS',
            headerWordWrap: true,
            columns: [
                colMonto('BASE IMPONIBLE 18%', 'BASE_IMPONIBLE_18', 'BASE IMPONIBLE 18% NO GRAVADAS', true, 112),
                colMonto('BASE IMPONIBLE 10%', 'BASE_IMPONIBLE_10', 'BASE IMPONIBLE 10% NO GRAVADAS', true, 112),
                colMonto('IGV', 'IGV', 'IGV NO GRAVADAS', true, 105)
            ]
        },
        {
            title: 'VALOR DE LAS ADQUISICIONES NO GRAVADAS',
            headerWordWrap: true,
            columns: [
                colMonto('NACIONALES', 'NACIONALES', 'NACIONALES NO GRAVADAS', true, 108),
                colMonto('IMPORTADAS', 'IMPORTADAS', 'IMPORTADAS NO GRAVADAS', true, 108)
            ]
        },
        colMonto('OTROS TRIBUTOS Y CARGOS QUE NO FORMAN PARTE DE LA BASE IMPONIBLE', 'OTROS_CARGOS', 'OTROS TRIBUTOS Y CARGOS QUE NO FORMAN PARTE DE LA BASE IMPONIBLE', true, 120),
        colMonto('IMPORTE TOTAL', 'TOTAL', 'IMPORTE TOTAL', true, 115),
        colMonto('TIPO DE CAMBIO', 'TIPO_CAMBIO', 'TIPO DE CAMBIO', false, 95),
        {
            title: 'REFERENCIA DEL COMPROBANTE DE PAGO O DOCUMENTO ORIGINAL QUE SE MODIFICA',
            headerWordWrap: true,
            columns: [
                colTexto('FECHA', 'FECHA_DOC_MOD', 92, 'FECHA CP REF.', 'center'),
                colTexto('TIPO', 'TIPO_DOC_MOD', 62, 'TIPO CP REF.', 'center'),
                colTexto('SERIE', 'SERIE_DOC_MOD', 75, 'SERIE CP REF.', 'center'),
                colTexto('CÓDIGO DUA', 'COD_DUA', 80, 'CÓDIGO DUA CP REF.', 'center'),
                colTexto('N° DEL COMPROBANTE DE PAGO O DOCUMENTO', 'NRO_DOC_MOD', 115, 'N° DEL COMPROBANTE DE PAGO O DOCUMENTO CP REF.', 'left')
            ]
        },
        {
            title: 'CONSTANCIA DEPOSITO',
            headerWordWrap: true,
            columns: [
                colTexto('FECHA', 'FEC_DEPOSITO', 92, 'FECHA CONSTANCIA DEPOSITO', 'center'),
                colTexto('NUMERO', 'CONSTANCIA_DEPOSITO', 115, 'NUMERO CONSTANCIA DEPOSITO', 'left')
            ]
        },
        colTexto(
            'ESTADO QUE IDENTIFICA LA OPORTUNIDAD DE LA ANOTACIÓN O INDICACIÓN SI CORRESPONDE A UN AJUSTE',
            'ESTADO_INDICE',
            120,
            null,
            'center'
        )
    ];

    var tabla = sicCrearTabla('#tablaFormatoCompras', {
        data: [],
        layout: 'fitData',
        pagination: false,
        paginationSize: 5000,
        renderVertical: 'virtual',
        placeholder: 'Seleccione rango de fechas y presione Buscar.',
        columns: columnasFormato,
        onDblClick: function (d) { mostrarDetalle(d); }
    });

    // ── Validación de fechas personalizada (sin tooltips nativos HTML5) ─
    function validarFechas() {
        if (!sicValidarForm($form)) { return false; }
        if (fechaFin() < fechaInicio()) {
            $('#endDate').addClass('sic-is-invalid');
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

    // ── Consultar por AJAX ──────────────────────────────────────────────
    function consultarReporte(exportarAlTerminar) {
        if (!validarFechas()) { return; }

        sicAjaxPost('/ajax-asiento-formato-compras', {
            _token: token(),
            idopcion: idopcion(),
            fecha_inicio: fechaInicio(),
            fecha_fin: fechaFin()
        }, {
            mensaje: 'Consultando Registro de Compras…',
            btn: $root.find('.buscarcomprasformato'),
            onSuccess: function (r) {
                if (r.success) {
                    var datos = r.data || [];
                    yaConsultado = true;

                    if (tabla) { tabla.setData(datos); }
                    $('#cntTabEmitidas').text(datos.length);
                    aplicarFiltro();

                    sicToast('Consulta completada (' + datos.length + ' registros).', 'success');

                    if (exportarAlTerminar) {
                        ejecutarDescargaExcel();
                    }
                } else {
                    sicToast(r.message || 'No se pudo obtener el Registro de Compras.', 'error');
                }
            }
        });
    }

    $root.on('click', '.buscarcomprasformato', function (e) {
        e.preventDefault();
        consultarReporte(false);
    });

    // ── Exportar Excel .xlsx real con estilos corporativos SIC ──────────
    function ejecutarDescargaExcel() {
        var activos = tabla ? (tabla.getData('active') || []) : [];
        if (!activos.length) {
            sicToast('No hay registros para exportar en el rango seleccionado.', 'warning');
            return;
        }
        var nombre = 'FormatoAsientosCompras_' + (fechaInicio() || '').replace(/-/g, '') + '_' + (fechaFin() || '').replace(/-/g, '');
        sicDescargarExcel(tabla, nombre, 'Compras Emitidas');
    }

    $root.on('click', '.descargararchivo', function (e) {
        e.preventDefault();
        if (!validarFechas()) { return; }
        if (!yaConsultado) {
            consultarReporte(true);
            return;
        }
        ejecutarDescargaExcel();
    });

    // ── Filtro global rápido en la tabla ────────────────────────────────
    function aplicarFiltro() {
        var q = ($('#filtroFormatoCompras').val() || '').toLowerCase().trim();
        if (!tabla) { return; }
        if (!q) { tabla.clearFilter(); return; }
        tabla.setFilter(function (data) {
            return Object.keys(data).some(function (k) {
                return String(data[k] || '').toLowerCase().indexOf(q) !== -1;
            });
        });
    }
    $('#filtroFormatoCompras').on('input', aplicarFiltro);

    // ── Extraer columnas hoja recursivamente para el modal de detalle ───
    function extraerColumnasHoja(lista) {
        var out = [];
        lista.forEach(function (c) {
            if (c.columns && c.columns.length) {
                out = out.concat(extraerColumnasHoja(c.columns));
            } else if (c.field) {
                out.push(c);
            }
        });
        return out;
    }
    var columnasHoja = extraerColumnasHoja(columnasFormato);

    // ── Doble clic: modal de consulta con todos los campos del registro ─
    function mostrarDetalle(d) {
        if (!modalEl || !d) { return; }
        var doc = [d.SERIE, d.NUMERO].filter(Boolean).join('-') || d.CUO || 'Registro';
        var prov = d.NOMBRE_EMPRESA || '';
        $('#detFcTitulo').text(doc + (prov ? ' · ' + prov : ''));
        $('#detFcCodigo').text(d.CUO || d.NRO_ASIENTO || '—');
        $('#detFcSubtitulo').text('Compras Emitidas · Periodo ' + (d.PERIODO || '—'));

        var html = columnasHoja.map(function (c) {
            var raw = d[c.field];
            var txt;
            if (c.excelNumFmt) {
                txt = fmtNum(raw, 4);
            } else {
                txt = (raw === null || raw === undefined || raw === '') ? '—' : String(raw);
            }
            var ancho = String(txt).length > 38 ? 6 : 4;
            return '<div class="col-md-' + ancho + ' sic-detail-item">' +
                '<div class="sic-detail-label">' + esc(c.titleDownload || c.title) + '</div>' +
                '<div class="sic-detail-value">' + esc(txt) + '</div>' +
            '</div>';
        }).join('');

        $('#detFcContenido').html(html);
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
});
