$(function () {
    const $root = $('#archivo_ple');
    if (!$root.length) return;

    sicInitSelect2($root);

    let tabla = null;
    let tipoActual = '';
    let tipoTabla = '';

    const numCol = (title, field) => ({
        title: title,
        field: field,
        hozAlign: 'right',
        cssClass: 'sic-num',
        minWidth: 140,
        formatter: 'money',
        formatterParams: { decimal: '.', thousand: ',', precision: 2 },
        bottomCalc: 'sum',
        bottomCalcParams: { precision: 2 },
        bottomCalcFormatter: 'money',
        bottomCalcFormatterParams: { decimal: '.', thousand: ',', precision: 2 },
    });

    const columnasPorTipo = {
        LC: [
            { title: 'PERIODO', field: 'periodo' },
            { title: 'CUO', field: 'codigo_unico_operacion' },
            { title: 'NUMERO CORRELATIVO DEL ASIENTO CONTABLE', field: 'correlativo_asiento' },
            { title: 'FECHA DE EMISIÓN DEL COMPROBANTE DE PAGO O DOCUMENTO', field: 'fecha_emision' },
            { title: 'FECHA DE VENCIMIENTO O FECHA DE PAGO', field: 'fecha_vencimiento' },
            { title: 'TIPO COMPROBANTE DE PAGO O DOCUMENTO', field: 'tipo_comprobante' },
            { title: 'SERIE/CÓDIGO ADUANA COMPROBANTE DE PAGO O DOCUMENTO', field: 'nro_serie' },
            { title: 'VALOR 08 COMPROBANTE DE PAGO O DOCUMENTO', field: 'anio_emision_dua' },
            { title: 'NUMERO COMPROBANTE DE PAGO O DOCUMENTO', field: 'nro_documento' },
            { title: 'VALOR 10 COMPROBANTE DE PAGO O DOCUMENTO', field: 'campo_10' },
            { title: 'TIPO PROVEEDOR', field: 'tipo_documento_identidad' },
            { title: 'NUMERO PROVEEDOR', field: 'documento_identidad' },
            { title: 'APELLIDOS Y NOMBRES, DENOMINACIÓN O RAZÓN SOCIAL PROVEEDOR', field: 'nombre_cliente' },
            numCol('BASE IMPONIBLE ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES GRAVADAS Y/O EXPORTACIÓN', 'valor_14'),
            numCol('IGV ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES GRAVADAS Y/O EXPORTACIÓN', 'valor_15'),
            numCol('BASE IMPONIBLE GRAVADAS DESTINADAS A GRAVADAS Y/O EXPORTACIÓN Y NO GRAVADAS', 'valor_16'),
            numCol('IGV GRAVADAS DESTINADAS A GRAVADAS Y/O EXPORTACIÓN Y NO GRAVADAS', 'valor_17'),
            numCol('BASE IMPONIBLE ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES NO GRAVADAS', 'valor_18'),
            numCol('IGV ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES NO GRAVADAS', 'valor_19'),
            numCol('VALOR DE LAS ADQUISICIONES NO GRAVADAS NACIONALES', 'valor_20'),
            numCol('VALOR DE LAS ADQUISICIONES NO GRAVADAS IMPORTADAS', 'valor_21'),
            numCol('ISC', 'valor_22'),
            numCol('ICBP', 'valor_23'),
            numCol('DE LA BASE IMPONIBLE', 'valor_24'),
            numCol('IMPORTE TOTAL', 'valor_25'),
            { title: 'MONEDA', field: 'valor_26' },
            { title: 'TIPO DE CAMBIO', field: 'valor_27', hozAlign: 'right' },
            { title: 'FECHA REFERENCIA DEL COMPROBANTE DE PAGO O DOCUMENTO ORIGINAL QUE SE MODIFICA', field: 'valor_28' },
            { title: 'TIPO REFERENCIA DEL COMPROBANTE DE PAGO O DOCUMENTO ORIGINAL QUE SE MODIFICA', field: 'valor_29' },
            { title: 'SERIE REFERENCIA DEL COMPROBANTE DE PAGO O DOCUMENTO ORIGINAL QUE SE MODIFICA', field: 'valor_30' },
            { title: 'CÓDIGO DUA REFERENCIA DEL COMPROBANTE DE PAGO O DOCUMENTO ORIGINAL QUE SE MODIFICA', field: 'valor_31' },
            { title: 'N° DEL COMPROBANTE DE PAGO O DOCUMENTO REFERENCIA', field: 'valor_32' },
            { title: 'FECHA CONSTANCIA DEPOSITO', field: 'valor_33' },
            { title: 'NUMERO CONSTANCIA DEPOSITO', field: 'valor_34' },
            { title: 'VALOR 34', field: 'valor_35', download: false },
            { title: 'VALOR 35', field: 'valor_36', download: false },
            { title: 'VALOR 36', field: 'valor_37', download: false },
            { title: 'VALOR 37', field: 'valor_38', download: false },
            { title: 'VALOR 38', field: 'valor_39', download: false },
            { title: 'VALOR 39', field: 'valor_40', download: false },
            { title: 'VALOR 40', field: 'valor_41', download: false },
            { title: 'VALOR 41', field: 'valor_42', download: false },
            { title: 'ESTADO QUE IDENTIFICA LA OPORTUNIDAD DE LA ANOTACIÓN O INDICACIÓN SI CORRESPONDE A UN AJUSTE', field: 'valor_43' },
            { title: 'LIBRE UTILIZACIÓN', field: 'valor_44', download: false },
        ],
        LV: [
            { title: 'PERIODO', field: 'periodo' },
            { title: 'CÓDIGO ÚNICO DE LA OPERACIÓN', field: 'codigo_unico_operacion' },
            { title: 'CORRELATIVO', field: 'correlativo_asiento' },
            { title: 'FECHA DE EMISIÓN', field: 'fecha_emision' },
            { title: 'FECHA DE VENCIMIENTO', field: 'fecha_vencimiento' },
            { title: 'TIPO DE COMPROBANTE', field: 'tipo_comprobante' },
            { title: 'NRO SERIE', field: 'nro_serie' },
            { title: 'NRO COMPROBANTE', field: 'nro_documento' },
            { title: 'REGISTRO DE TICKETS', field: 'registro_tickets' },
            { title: 'TIPO DE DOCUMENTO IDENTIDAD', field: 'tipo_documento_identidad' },
            { title: 'DOCUMENTO IDENTIDAD', field: 'documento_identidad' },
            { title: 'NOMBRE DEL CLIENTE', field: 'nombre_cliente' },
            numCol('VALOR FACTURADO DE LA EXPORTACIÓN', 'valor_facturado_exportacion'),
            numCol('BASE IMPONIBLE DE LA OPERACIÓN GRAVADA', 'base_imponible_gravada'),
            numCol('DESCUENTO DE LA BASE GRAVADA', 'descuento_base_imponible'),
            numCol('IMPUESTO GENERAL A LAS VENTAS', 'impuesto_generl_ventas'),
            numCol('DESCUENTO DEL IMPUESTO GENERAL A LAS VENTAS', 'descuento_impuesto_generl_ventas'),
            numCol('IMPORTE TOTAL DE LA OPERACIÓN EXONERADA', 'importe_total_operacion_exonerada'),
            numCol('IMPORTE TOTAL DE LA OPERACIÓN INAFECTA', 'importe_total_operacion_inafecta'),
            numCol('IMPUESTO SELECTIVO AL CONSUMO', 'impuesto_selectivo_consumo'),
            numCol('BASE IMPONIBLE DE LA OPERACIÓN GRAVADA CON EL IMPUESTO', 'base_imponible_operacion_gravada_impuesto_operacion_gravada'),
            numCol('IMPUESTO DE LA VENTA DE ARROZ PILADO', 'impuesto_venta_arroz_pilado'),
            numCol('IMPUESTO AL CONSUMO DE BOLSA PLÁSTICO', 'impuesto_consumo_bolsa_plastico'),
            numCol('OTROS CONCEPTOS', 'otros_conceptos'),
            numCol('IMPORTE TOTAL DEL COMPROBANTE DE PAGO', 'importe_total_comprobnte_pago'),
            { title: 'CÓDIGO MONEDA', field: 'codigo_moneda' },
            { title: 'TIPO DE CAMBIO', field: 'tipo_cambio', hozAlign: 'right' },
            { title: 'FECHA EMISIÓN DEL COMPROBANTE DE PAGO MODIFICA', field: 'fecha_emision_comprobante_pago_modifica' },
            { title: 'TIPO DEL COMPROBANTE DE PAGO MODIFICA', field: 'tipo_comprobante_pago_modifica' },
            { title: 'NRO SERIE MODIFICA', field: 'nro_serie_modifica' },
            { title: 'NRO COMPROBANTE MODIFICA', field: 'nro_documento_modifica' },
            { title: 'IDENTIFICACIÓN DEL CONTRATO', field: 'identificacion_contrato', download: false },
            { title: 'INCONSISTENCIA TIPO DE CAMBIO', field: 'inconsistencia_tipo_cambio', download: false },
            { title: 'INDICADOR DEL COMPROBANTE DE PAGO', field: 'indicador_comprobante_pago', download: false },
            { title: 'ESTADO QUE INDICA LA OPORTUNIDAD DE ANOTACIÓN', field: 'estado_indica_oportunidad_anotacion' },
            { title: 'CAMPO LIBRE UTILIZACIÓN', field: 'campo_libre_utilizacion', download: false },
        ],
        LD: [
            { title: 'PERIODO', field: 'periodo_01' },
            { title: 'CUO', field: 'correlativo_02' },
            { title: 'CORRELATIVO DE ASIENTO', field: 'codigo_03' },
            { title: 'CUENTA', field: 'cuenta_04' },
            { title: '-', field: 'codigo_unidad_05' },
            { title: '-', field: 'centro_costo_06' },
            { title: 'MONEDA', field: 'moneda_07' },
            { title: 'TIPO DOCUMENTO IDENTIDAD', field: 'identidad_cliente_08' },
            { title: 'RUC DOCUMENTO IDENTIDAD', field: 'documento_cliente_09' },
            { title: 'NOMBRE IDENTIDAD', field: 'NOMBRE_EMPRESA' },
            { title: 'TIPO COMPROBANTE DE PAGO', field: 'tipo_documento_10' },
            { title: 'SERIE COMPROBANTE DE PAGO', field: 'nro_serie_11' },
            { title: 'NUMERO COMPROBANTE DE PAGO', field: 'nro_correlativo_12' },
            { title: 'EMISIÓN DEL COMPROBANTE', field: 'fecha_emision_13' },
            { title: 'FECHA DE DOCUMENTO', field: 'fecha_vencimiento_14' },
            { title: 'VENCIMIENTO DEL COMPROBANTE', field: 'fecha_emision_15' },
            { title: 'GLOSA', field: 'glosa_16' },
            { title: 'REFERENCIA', field: 'referencia_glosa_17' },
            numCol('SALDO DEUDOR', 'debe_18'),
            numCol('SALDO ACREEDOR', 'haber_19'),
            { title: '-', field: 'datoestructurado_20' },
            { title: 'ESTADO', field: 'campo_21' },
        ],
        LM: [
            { title: 'PERIODO', field: 'periodo_01' },
            { title: 'CUO', field: 'correlativo_02' },
            { title: 'CORRELATIVO DE ASIENTO', field: 'codigo_03' },
            { title: 'CUENTA', field: 'cuenta_04' },
            { title: '-', field: 'codigo_unidad_05' },
            { title: '-', field: 'centro_costo_06' },
            { title: 'MONEDA', field: 'moneda_07' },
            { title: 'TIPO DOCUMENTO IDENTIDAD', field: 'identidad_cliente_08' },
            { title: 'RUC DOCUMENTO IDENTIDAD', field: 'documento_cliente_09' },
            { title: 'NOMBRE IDENTIDAD', field: 'NOMBRE_EMPRESA' },
            { title: 'TIPO COMPROBANTE DE PAGO', field: 'tipo_documento_10' },
            { title: 'SERIE COMPROBANTE DE PAGO', field: 'nro_serie_11' },
            { title: 'NUMERO COMPROBANTE DE PAGO', field: 'nro_correlativo_12' },
            { title: 'EMISIÓN DEL COMPROBANTE', field: 'fecha_emision_13' },
            { title: 'FECHA DE DOCUMENTO', field: 'fecha_vencimiento_14' },
            { title: 'VENCIMIENTO DEL COMPROBANTE', field: 'fecha_emision_15' },
            { title: 'GLOSA', field: 'glosa_16' },
            { title: 'REFERENCIA', field: 'referencia_glosa_17' },
            numCol('SALDO DEUDOR', 'debe_18'),
            numCol('SALDO ACREEDOR', 'haber_19'),
            { title: '-', field: 'datoestructurado_20' },
            { title: 'ESTADO', field: 'campo_21' },
        ],
        PC: [
            { title: 'PERIODO', field: 'periodo_01' },
            { title: 'CÓDIGO DE LA CUENTA', field: 'cuenta_02' },
            { title: 'DESCRIPCIÓN DE LA CUENTA', field: 'nombre_cuenta_03' },
            { title: 'CÓDIGO DE CUENTA', field: 'valor_04' },
            { title: 'DESCRIPCIÓN DEL PLAN DE CUENTAS', field: 'valor_05' },
            { title: 'CÓDIGO DE LA CUENTA CONTABLE CORPORATIVO', field: 'valor_06' },
            { title: 'DESCRIPCIÓN DE LA CUENTA CORPORATIVO', field: 'valor_07' },
            { title: 'ESTADO', field: 'valor_08' },
            { title: 'CAMPO LIBRE', field: 'valor_09' },
        ],
    };

    const actualizarInfo = () => {
        if (!tabla) return;
        const total = tabla.getDataCount('all') || 0;
        const hayFiltro = tabla.getFilters().length > 0;
        const filtrados = hayFiltro ? (tabla.getDataCount('active') || 0) : total;
        const page = tabla.getPage() || 1;
        const size = tabla.getPageSize() || 100;
        const desde = filtrados === 0 ? 0 : ((page - 1) * size) + 1;
        const hasta = Math.min(page * size, filtrados);
        let texto = `Mostrando registros del ${desde.toLocaleString('en-US')} al ${hasta.toLocaleString('en-US')} de un total de ${filtrados.toLocaleString('en-US')} registros`;
        if (hayFiltro && filtrados < total) {
            texto += ` (filtrado de un total de ${total.toLocaleString('en-US')} registros)`;
        }
        $('#pleTableInfo').text(texto);
    };

    const initTabla = (cols, data, tipo) => {
        const el = document.getElementById('tablaArchivoPle');
        if (!el) return;
        if (tabla && tipoTabla === (tipo || 'LC')) {
            tabla.replaceData(data);
            return;
        }
        if (tabla) {
            tabla.destroy();
            tabla = null;
        }
        tipoTabla = tipo || 'LC';
        tabla = sicCrearTabla(el, {
            data: data,
            columns: cols,
            layout: 'fitData',
            renderHorizontal: 'virtual',
            paginationSize: Number($('#plePageSize').val()) || 100,
            paginationSizeSelector: false,
        });
        tabla.on('dataLoaded', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('dataFiltered', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('pageLoaded', function () { setTimeout(actualizarInfo, 0); });
    };

    initTabla(columnasPorTipo.LC, [], 'LC');
    actualizarInfo();

    $('#plePageSize').on('change', function () {
        if (!tabla) return;
        tabla.setPageSize(Number($(this).val()) || 100);
        actualizarInfo();
    });

    const aplicarFiltro = () => {
        if (!tabla) return;
        const q = ($('#filtroArchivoPle').val() || '').trim().toLowerCase();
        if (!q) {
            tabla.clearFilter();
            return;
        }
        tabla.setFilter(function (data) {
            return Object.values(data).some(function (v) {
                return v !== null && v !== undefined && String(v).toLowerCase().includes(q);
            });
        });
    };

    $('#filtroArchivoPle').on('input search', aplicarFiltro);

    $('#anio').on('change', function () {
        const anio = $(this).val();
        if (!anio) return;

        sicAjaxPost('/ajax-combo-periodo-xanio', {
            _token: $('#token').val(),
            anio: anio,
        }, {
            mensaje: 'Cargando periodos...',
            onSuccess: function (r) {
                const opciones = r.periodos || {};
                ['#periodo_inicio_id', '#periodo_fin_id'].forEach(function (sel) {
                    const $s = $(sel);
                    $s.empty();
                    $.each(opciones, function (val, text) {
                        $s.append(new Option(text, val, false, false));
                    });
                    $s.trigger('change');
                });
            },
        });
    });

    $('#btnBuscarPle').on('click', async function () {
        const $form = $('#formFiltroPle');
        if (!sicValidarForm($form)) return;

        const btn = this;
        const tipo = $('#tipo_asiento_id').val();
        const cols = columnasPorTipo[tipo] || columnasPorTipo.LC;
        const token = $('#token').val();
        const anio = $('#anio').val();
        const periodoInicioId = $('#periodo_inicio_id').val();
        const periodoFinId = $('#periodo_fin_id').val();
        const documento = $('#documento').val();
        const idopcion = $('#idopcion').val();

        $(btn).prop('disabled', true);
        abrircargando('Obteniendo periodos...');

        try {
            const respPeriodos = await $.post((window.baseUrl || '').replace(/\/$/, '') + '/ajax-periodos-rango-ple', {
                _token: token,
                anio: anio,
                periodo_inicio_id: periodoInicioId,
                periodo_fin_id: periodoFinId,
            });

            if (!respPeriodos || !respPeriodos.success) {
                cerrarcargando();
                sicToast((respPeriodos && respPeriodos.message) || 'No se encontraron periodos.', 'warning');
                return;
            }

            const periodos = tipo === 'PC' ? [respPeriodos.periodos[0]] : (respPeriodos.periodos || []);
            const acumulado = [];

            for (let i = 0; i < periodos.length; i++) {
                const p = periodos[i];
                abrircargando(`Consultando ${p.TXT_NOMBRE} (${i + 1} de ${periodos.length})...`);

                const r = await $.post((window.baseUrl || '').replace(/\/$/, '') + '/ajax-buscar-lista-ple', {
                    _token: token,
                    anio: anio,
                    periodo_inicio_id: p.COD_PERIODO,
                    periodo_fin_id: p.COD_PERIODO,
                    tipo_asiento_id: tipo,
                    documento: documento,
                    idopcion: idopcion,
                });

                if (r && r.success && Array.isArray(r.data)) {
                    for (let j = 0; j < r.data.length; j++) {
                        acumulado.push(r.data[j]);
                    }
                }
            }

            cerrarcargando();
            tipoActual = tipo;
            initTabla(cols, acumulado, tipoActual);
            aplicarFiltro();
            setTimeout(actualizarInfo, 50);
            sicToast('Consulta completada (' + acumulado.length.toLocaleString('en-US') + ' registros).', 'success');
        } catch (xhr) {
            cerrarcargando();
            window.sicErrorAjax(xhr);
        } finally {
            $(btn).prop('disabled', false);
        }
    });

    $('#btnDescargarTxt').on('click', function () {
        const $form = $('#formFiltroPle');
        if (!sicValidarForm($form)) return;
        $('#data_archivo').val('ple');
        $form.trigger('submit');
    });

    $('#btnDescargarExcel').on('click', function () {
        if (!tabla || !tabla.getDataCount('all')) {
            sicToast('Primero realice una búsqueda con resultados.', 'warning');
            return;
        }
        const total = tabla.getDataCount('all') || 0;
        if (total > 15000) {
            const $form = $('#formFiltroPle');
            if (!sicValidarForm($form)) return;
            $('#data_archivo').val('excel');
            $form.trigger('submit');
            sicToast('Generando Excel en segundo plano, la descarga iniciará en unos segundos...', 'info');
            return;
        }
        const tipo = tipoActual || $('#tipo_asiento_id').val() || 'PLE';
        const anio = $('#anio').val() || '';
        sicDescargarExcel(tabla, 'PLE_' + tipo + '_' + anio, 'PLE_' + tipo);
    });
});
