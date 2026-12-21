$(function () {
    const $raiz = $('#registro_diario');
    if (!$raiz.length) return;

    function ruta(path) {
        return (window.baseUrl || '').replace(/\/$/, '') + path;
    }

    const tablaEl = document.getElementById('tablaRegistroDiario');
    const tablaDetalleEl = document.getElementById('tablaAsientoDetalle');
    const $panelAsiento = $('#panelAsientoContable');

    let tablaDetalle = null;
    let periodoPendienteAsiento = null;

    // Inicializar Select2 estándar
    sicInitSelect2($raiz);
    $('#nivel').prop('disabled', true);
    $('#activo').prop('disabled', true);

    // Select2 AJAX para Proveedor / Cliente y Cliente Ref.
    function initSelectEmpresaAjax($el) {
        if (!$.fn.select2) {
            if (!window._sicLoadingSelect2) {
                window._sicLoadingSelect2 = $.getScript('https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js');
            }
            window._sicLoadingSelect2.done(function () {
                initSelectEmpresaAjax($el);
            });
            return;
        }
        if ($el.hasClass('select2-hidden-accessible')) {
            $el.select2('destroy');
        }
        $el.select2({
            width: '100%',
            allowClear: true,
            placeholder: $el.data('placeholder') || 'Escriba RUC o razón social...',
            minimumInputLength: 0,
            ajax: {
                url: ruta('/buscar-empresa'),
                type: 'POST',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        _token: $('#token').val(),
                        busqueda: params.term || ''
                    };
                },
                processResults: function (data) {
                    return { results: Array.isArray(data) ? data : [] };
                }
            }
        });
    }

    initSelectEmpresaAjax($('#empresa_asiento'));
    initSelectEmpresaAjax($('#cliente_id_ref'));

    // =========================================================================
    // Helpers numéricos y de formato
    // =========================================================================
    function redondear4(num) {
        return Math.round((parseFloat(num || 0) + Number.EPSILON) * 10000) / 10000;
    }

    function limpiarNumero(val) {
        if (val === null || val === undefined || val === '') return 0;
        const limpio = String(val).replace(/[$,\s]/g, '');
        const n = parseFloat(limpio);
        return isNaN(n) ? 0 : n;
    }

    function formatear4(num) {
        return redondear4(num).toLocaleString('en-US', {
            minimumFractionDigits: 4,
            maximumFractionDigits: 4
        });
    }

    function limpiarTexto(val) {
        return val === null || val === undefined ? '' : String(val).trim();
    }

    function formatearFechaTabla(cell) {
        const val = cell.getValue();
        if (!val) return '';
        const fecha = String(val).substring(0, 10);
        const partes = fecha.split('-');
        return partes.length === 3 ? (partes[2] + '-' + partes[1] + '-' + partes[0]) : val;
    }

    function setSelectVal($el, val) {
        $el.val(val !== null && val !== undefined ? String(val).trim() : '').trigger('change.select2');
    }

    function setSelectEmpresaVal($el, id, text) {
        const idLimpio = limpiarTexto(id);
        const textLimpio = limpiarTexto(text);
        $el.empty();
        if (idLimpio) {
            const opt = new Option(textLimpio || idLimpio, idLimpio, true, true);
            $el.append(opt).trigger('change');
        } else {
            $el.val(null).trigger('change');
        }
    }

    // =========================================================================
    // Tabla Principal (Tabulator - 10 columnas exactas de meta)
    // =========================================================================
    const datosIniciales = JSON.parse(tablaEl.dataset.datos || '[]');

    const tabla = sicCrearTabla(tablaEl, {
        data: datosIniciales,
        height: '45vh',
        rowFormatter: function (row) {
            const d = row.getData();
            const el = row.getElement();
            if (String(d.IND_EXTORNO) === '1' || String(d.IND_ANULADO) === '1') {
                el.classList.add('table-danger');
            }
        },
        columns: [
            { title: 'TIPO OPERACIÓN', field: 'TXT_CATEGORIA_TIPO_ASIENTO', minWidth: 150, headerFilter: 'input' },
            { title: 'FECHA', field: 'FEC_ASIENTO', width: 110, hozAlign: 'center', formatter: formatearFechaTabla, headerFilter: 'input' },
            { title: 'N° REGISTRO', field: 'NRO_ASIENTO', width: 130, headerFilter: 'input' },
            { title: 'DOCUMENTO', field: 'DOCUMENTO', minWidth: 150, headerFilter: 'input' },
            { title: 'ID REFERENCIA', field: 'COD_ASIENTO', width: 150, headerFilter: 'input' },
            { title: 'RAZÓN SOCIAL', field: 'TXT_EMPR_CLI', minWidth: 220, headerFilter: 'input' },
            { title: 'N° REFERENCIA', field: 'NRO_REFERENCIA', width: 140, headerFilter: 'input' },
            { title: 'NC / ND (REF. FACT.)', field: 'REF_FACTURA', width: 160, headerFilter: 'input' },
            { title: 'N° DUA', field: 'NRO_DUA', width: 120, headerFilter: 'input' },
            { title: 'FECHA PAGO', field: 'FEC_PAGO', width: 120, hozAlign: 'center', formatter: formatearFechaTabla, headerFilter: 'input' }
        ],
        onDblClick: function (rowData) {
            seleccionarYVerAsiento(rowData.COD_ASIENTO);
        }
    });

    // =========================================================================
    // Validaciones en vivo de los filtros (idéntico a meta)
    // =========================================================================
    $('#dia').on('input', function () {
        let val = $(this).val().replace(/[^0-9]/g, '').substring(0, 2);
        $(this).val(val);
        if (val !== '') {
            const n = parseInt(val, 10);
            if (n < 1 || n > 31) {
                $(this).val('');
                sicToast('El día debe estar entre 1 y 31.', 'error');
            }
        }
    });

    $('#serie_numero').on('input', function () {
        const val = $(this).val().toUpperCase().substring(0, 16);
        $(this).val(val);
        if (val === '') {
            $('#lbl_comprobante_error').addClass('d-none');
            return;
        }
        const regex = /^[A-Z0-9]{4}-\d{1,11}$/;
        $('#lbl_comprobante_error').toggleClass('d-none', regex.test(val));
    });

    $('#tipo_documento').on('input', function () {
        $(this).val($(this).val().replace(/[^a-zA-Z]/g, ''));
    });

    $('#codigo_documento').on('input', function () {
        $(this).val($(this).val().replace(/[^a-zA-Z0-9]/g, '').substring(0, 16));
    });

    $('#codigo_asiento').on('input', function () {
        $(this).val($(this).val().toUpperCase().substring(0, 16));
    });

    $('#nro_cuenta').on('input', function () {
        $(this).val($(this).val().replace(/[^0-9]/g, '').substring(0, 6));
    });

    // =========================================================================
    // Combos de Periodo (Filtro principal y Cabecera de Asiento)
    // =========================================================================
    function cargarPeriodos($selectDestino, anio, seleccionarValor) {
        if (!anio) return;
        sicAjaxPost('/ajax-combo-periodo-xanio-xempresa', {
            _token: $('#token').val(),
            anio: anio
        }, {
            mensaje: 'Cargando periodos...',
            onSuccess: function (r) {
                const opciones = r.data || {};
                $selectDestino.empty();
                Object.keys(opciones).forEach(function (k) {
                    $selectDestino.append(new Option(opciones[k], k));
                });
                if (seleccionarValor) {
                    $selectDestino.val(seleccionarValor);
                }
                $selectDestino.trigger('change.select2');
            }
        });
    }

    $('#anio').on('change', function () {
        const anio = $(this).val();
        if (!anio) {
            sicToast('Seleccione un año.', 'warning');
            return;
        }
        cargarPeriodos($('#periodo_id'), anio, '');
    });

    $('#anio_asiento').on('change', function () {
        const anio = $(this).val();
        if (!anio) return;
        const lastAnio = $(this).data('last-loaded-anio');
        if (lastAnio === anio && !periodoPendienteAsiento) return;
        $(this).data('last-loaded-anio', anio);
        const sel = periodoPendienteAsiento || '';
        periodoPendienteAsiento = null;
        cargarPeriodos($('#periodo_asiento'), anio, sel);
    });

    // =========================================================================
    // Buscar Registro Diario y Exportar Excel
    // =========================================================================
    function validarFiltrosBusqueda() {
        const codigoAsiento = $('#codigo_asiento').val().trim();
        if (!codigoAsiento) {
            if (!$('#anio').val()) {
                Swal.fire('Validación', 'Seleccione un año.', 'warning');
                return false;
            }
            if (!$('#periodo_id').val()) {
                Swal.fire('Validación', 'Seleccione un periodo.', 'warning');
                return false;
            }
            if (!$('#tipo_asiento_id').val()) {
                Swal.fire('Validación', 'Seleccione un tipo de libro / asiento.', 'warning');
                return false;
            }
        }
        return true;
    }

    function buscarRegistroDiario() {
        if (!validarFiltrosBusqueda()) return;

        sicAjaxPost('/ajax-registro-diario', {
            _token: $('#token').val(),
            idopcion: $('#idopcion').val(),
            anio: $('#anio').val(),
            periodo_id: $('#periodo_id').val(),
            tipo_asiento_id: $('#tipo_asiento_id').val(),
            dia: $('#dia').val(),
            tipo_documento: $('#tipo_documento').val(),
            numero_comprobante: $('#serie_numero').val(),
            codigo_documento: $('#codigo_documento').val(),
            cuenta: $('#nro_cuenta').val(),
            codigo_asiento: $('#codigo_asiento').val()
        }, {
            btn: $('#btnBuscarRegistroDiario'),
            mensaje: 'Buscando asientos contables...',
            onSuccess: function (r) {
                const data = r.data || [];
                tabla.setData(data);
                sicToast('Se encontraron ' + data.length + ' registros.', 'info');
            }
        });
    }

    $('#btnBuscarRegistroDiario').on('click', buscarRegistroDiario);

    $('#btnDescargarExcel').on('click', function () {
        if (!tabla.getDataCount()) {
            sicToast('No hay datos cargados para exportar.', 'warning');
            return;
        }
        sicDescargarExcel(tabla, 'REGISTRO_DIARIO', 'Asientos Contables');
    });

    // =========================================================================
    // Cargar y Mostrar Panel de Asiento Contable
    // =========================================================================
    function getCabecera() {
        try {
            return JSON.parse($('#asiento_cabecera_compra').val() || '[]');
        } catch (e) {
            return [];
        }
    }

    function setCabecera(arr) {
        $('#asiento_cabecera_compra').val(JSON.stringify(arr || []));
    }

    function getDetalle() {
        try {
            return JSON.parse($('#asiento_detalle_compra').val() || '[]');
        } catch (e) {
            return [];
        }
    }

    function setDetalle(arr) {
        $('#asiento_detalle_compra').val(JSON.stringify(arr || []));
    }

    function seleccionarYVerAsiento(codAsiento) {
        if (!codAsiento) return;
        $('#operacion').val('modificar');
        $('.btn-anular-asiento, .btn-eliminar-asiento').removeClass('d-none');

        sicAjaxPost('/modal-detalle-asiento', {
            _token: $('#token').val(),
            asiento_id: codAsiento
        }, {
            mensaje: 'Cargando asiento contable...',
            onSuccess: function (res) {
                verAsiento(res.asiento, res.asientomovimiento);
            }
        });
    }

    function reordenarYRenumerarDetalle(arrayDetalle) {
        const activos = [];
        const inactivos = [];

        (arrayDetalle || []).forEach(function (item) {
            if (parseInt(item.COD_ESTADO, 10) === 1) {
                activos.push(item);
            } else {
                inactivos.push(item);
            }
        });

        activos.sort(function (a, b) {
            const destA = parseInt(a.IND_PRODUCTO, 10) === 2 ? 1 : 0;
            const destB = parseInt(b.IND_PRODUCTO, 10) === 2 ? 1 : 0;
            if (destA !== destB) return destA - destB;

            const debeA = (limpiarNumero(a.CAN_DEBE_MN) > 0 || limpiarNumero(a.CAN_DEBE_ME) > 0) ? 0 : 1;
            const debeB = (limpiarNumero(b.CAN_DEBE_MN) > 0 || limpiarNumero(b.CAN_DEBE_ME) > 0) ? 0 : 1;
            if (debeA !== debeB) return debeA - debeB;

            return (parseInt(a.NRO_LINEA, 10) || 0) - (parseInt(b.NRO_LINEA, 10) || 0);
        });

        activos.forEach(function (item, idx) {
            item.NRO_LINEA = String(idx + 1);
        });

        return activos.concat(inactivos);
    }

    function recalcularTotalesTributarios(arrayDetalle) {
        const moneda = $('#moneda_asiento').val() || 'MON0000000000001';
        const esSoles = moneda === 'MON0000000000001';

        let base18 = 0, base10 = 0, baseIvap = 0, baseInafecto = 0, baseExonerado = 0, igv = 0, ivap = 0;

        (arrayDetalle || []).forEach(function (item) {
            if (parseInt(item.COD_ESTADO, 10) !== 1) return;

            const monto = esSoles
                ? (limpiarNumero(item.CAN_DEBE_MN) + limpiarNumero(item.CAN_HABER_MN))
                : (limpiarNumero(item.CAN_DEBE_ME) + limpiarNumero(item.CAN_HABER_ME));

            const docRef = limpiarTexto(item.COD_DOC_CTBLE_REF);
            const ordenRef = limpiarTexto(item.COD_ORDEN_REF);
            const cuenta = limpiarTexto(item.TXT_CUENTA_CONTABLE);

            if (docRef === 'AIGV') {
                if (ordenRef === '18') base18 += monto;
                else if (ordenRef === '10' || ordenRef === '10.5') base10 += monto;
            } else if (docRef === 'IIGV' || docRef === 'IIVAP') {
                baseInafecto += monto;
            } else if (docRef === 'EIGV' || docRef === 'EIVAP') {
                baseExonerado += monto;
            } else if (docRef === 'AIVAP' && ordenRef === '4') {
                baseIvap += monto;
            }

            if (/^4011/.test(cuenta)) igv += monto;
            if (/^4018/.test(cuenta)) ivap += monto;
        });

        const total = base18 + base10 + baseIvap + baseInafecto + baseExonerado + igv + ivap;

        $('.col-base-imponible').text(formatear4(base18));
        $('.col-base-imponible-10').text(formatear4(base10));
        $('.col-base-ivap').text(formatear4(baseIvap));
        $('.col-base-inafecto').text(formatear4(baseInafecto));
        $('.col-base-exonerado').text(formatear4(baseExonerado));
        $('.col-igv').text(formatear4(igv));
        $('.col-ivap').text(formatear4(ivap));
        $('.col-total').text(formatear4(total));

        const cab = getCabecera();
        if (cab.length > 0) {
            cab[0].TOTAL_BASE_IMPONIBLE = redondear4(base18);
            cab[0].TOTAL_BASE_IMPONIBLE_10 = redondear4(base10);
            cab[0].TOTAL_AFECTO_IVAP = redondear4(baseIvap);
            cab[0].TOTAL_BASE_INAFECTA = redondear4(baseInafecto);
            cab[0].TOTAL_BASE_EXONERADA = redondear4(baseExonerado);
            cab[0].TOTAL_IGV = redondear4(igv);
            cab[0].TOTAL_IVAP = redondear4(ivap);
            setCabecera(cab);
        }

        return { base18, base10, baseIvap, baseInafecto, baseExonerado, igv, ivap, total };
    }

    function refrescarTablaDetalle(arrayDetalle) {
        const ordenado = reordenarYRenumerarDetalle(arrayDetalle);
        setDetalle(ordenado);

        const activos = ordenado.filter(function (item) {
            return parseInt(item.COD_ESTADO, 10) === 1;
        });

        $('#contadorMovimientos').text(activos.length);

        if (tablaDetalle) {
            tablaDetalle.setData(activos);
            return;
        }

        const fmtNum4 = function (cell) {
            return formatear4(cell.getValue());
        };

        tablaDetalle = sicCrearTabla(tablaDetalleEl, {
            data: activos,
            height: '38vh',
            pagination: false,
            rowFormatter: function (row) {
                const d = row.getData();
                if (parseInt(d.IND_PRODUCTO, 10) === 2) {
                    row.getElement().classList.add('sic-fila-destino');
                }
            },
            columns: [
                { title: '#', field: 'COD_ASIENTO_MOVIMIENTO', width: 145 },
                { title: 'Cuenta', field: 'TXT_CUENTA_CONTABLE', width: 110 },
                { title: 'Descripción', field: 'TXT_GLOSA', minWidth: 220 },
                { title: 'Debe MN', field: 'CAN_DEBE_MN', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum4, bottomCalc: 'sum', bottomCalcFormatter: fmtNum4 },
                { title: 'Haber MN', field: 'CAN_HABER_MN', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum4, bottomCalc: 'sum', bottomCalcFormatter: fmtNum4 },
                { title: 'Debe ME', field: 'CAN_DEBE_ME', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum4, bottomCalc: 'sum', bottomCalcFormatter: fmtNum4 },
                { title: 'Haber ME', field: 'CAN_HABER_ME', width: 120, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtNum4, bottomCalc: 'sum', bottomCalcFormatter: fmtNum4 },
                {
                    title: 'Acciones',
                    width: 110,
                    hozAlign: 'center',
                    headerSort: false,
                    formatter: function (cell) {
                        const d = cell.getRow().getData();
                        if (parseInt(d.IND_PRODUCTO, 10) === 2) {
                            return '<span class="badge bg-light text-primary fw-semibold">Destino</span>';
                        }
                        return '<div class="d-inline-flex gap-1">' +
                            '<button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 editar-cuenta" data-codigo="' + limpiarTexto(d.COD_ASIENTO_MOVIMIENTO) + '" title="Editar"><i class="ri-edit-line"></i></button>' +
                            '<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 eliminar-cuenta" data-codigo="' + limpiarTexto(d.COD_ASIENTO_MOVIMIENTO) + '" title="Eliminar"><i class="ri-delete-bin-line"></i></button>' +
                            '</div>';
                    }
                }
            ]
        });
    }

    function verAsiento(cabData, detData) {
        const arrCab = Array.isArray(cabData) ? cabData : (cabData ? [cabData] : []);
        const arrDet = Array.isArray(detData) ? detData : (detData ? [detData] : []);

        setCabecera(arrCab);
        setDetalle(arrDet);

        const c = arrCab[0] || {};
        const codAsiento = limpiarTexto(c.COD_ASIENTO);

        $('#badgeCodAsiento').text(codAsiento || 'NUEVO');

        // Mostrar panel y activar tab General
        $panelAsiento.removeClass('d-none');
        $('.editarcuentas').addClass('d-none');
        $('.tablageneral').removeClass('d-none');
        bootstrap.Tab.getOrCreateInstance(document.getElementById('tab-general-btn')).show();

        const moneda = (limpiarTexto(c.COD_CATEGORIA_MONEDA) === 'MON0000000000002' || limpiarTexto(c.COD_CATEGORIA_MONEDA_CONVERSION) === 'MON0000000000002')
            ? 'MON0000000000002'
            : 'MON0000000000001';

        const tipoAsiento = limpiarTexto(c.COD_CATEGORIA_TIPO_ASIENTO);
        const fecAsiento = limpiarTexto(c.FEC_ASIENTO).substring(0, 10) || new Date().toISOString().substring(0, 10);
        const anioCab = fecAsiento.substring(0, 4);
        const periodoCab = limpiarTexto(c.COD_PERIODO);

        periodoPendienteAsiento = periodoCab;
        $('#anio_asiento').data('last-loaded-anio', '');
        setSelectVal($('#anio_asiento'), anioCab);
        $('#anio_asiento').trigger('change');

        $('#comprobante_asiento').val(limpiarTexto(c.TXT_REFERENCIA));
        setSelectVal($('#moneda_asiento'), moneda);
        $('#tipo_cambio_asiento').val(formatear4(c.CAN_TIPO_CAMBIO));
        setSelectEmpresaVal($('#empresa_asiento'), c.COD_EMPR_CLI, c.TXT_EMPR_CLI);
        setSelectVal($('#tipo_asiento'), tipoAsiento);
        $('#fecha_asiento').val(fecAsiento);

        setSelectVal($('#tipo_documento_asiento'), c.COD_CATEGORIA_TIPO_DOCUMENTO);
        $('#serie_asiento').val(limpiarTexto(c.NRO_SERIE));
        $('#numero_asiento').val(limpiarTexto(c.NRO_DOC));

        setSelectVal($('#tipo_documento_ref'), c.COD_CATEGORIA_TIPO_DOCUMENTO_REF);
        $('#serie_ref_asiento').val(limpiarTexto(c.NRO_SERIE_REF));
        $('#numero_ref_asiento').val(limpiarTexto(c.NRO_DOC_REF));
        $('#glosa_asiento').val(limpiarTexto(c.TXT_GLOSA));

        // Datos descuento / detracción
        const tipoDesc = limpiarTexto(c.COD_CATEGORIA_TIPO_DETRACCION);
        setSelectVal($('#tipo_descuento_asiento'), tipoDesc);
        $('#const_detraccion_asiento').val(limpiarTexto(c.NRO_DETRACCION));
        const fecDet = limpiarTexto(c.FEC_DETRACCION).substring(0, 10);
        $('#fecha_detraccion_asiento').val(fecDet && fecDet !== '1901-01-01' ? fecDet : '');
        $('#porcentaje_detraccion').val(formatear4(c.CAN_DESCUENTO_DETRACCION));
        $('#total_detraccion_asiento').val(formatear4(c.CAN_TOTAL_DETRACCION));

        const esDetraccion = tipoDesc === 'DCT0000000000002';
        $('#porcentaje_detraccion, #const_detraccion_asiento, #fecha_detraccion_asiento').prop('disabled', !esDetraccion);

        // Totales tributarios y visibilidad
        const esCompraVenta = tipoAsiento === 'TAS0000000000003' || tipoAsiento === 'TAS0000000000004';
        $('#asientototales').toggleClass('d-none', !esCompraVenta);

        const b18 = limpiarNumero(c.TOTAL_BASE_IMPONIBLE);
        const b10 = limpiarNumero(c.TOTAL_BASE_IMPONIBLE_10);
        const bIvap = limpiarNumero(c.TOTAL_AFECTO_IVAP);
        const bInaf = limpiarNumero(c.TOTAL_BASE_INAFECTA);
        const bExo = limpiarNumero(c.TOTAL_BASE_EXONERADA);
        const tIgv = limpiarNumero(c.TOTAL_IGV);
        const tIvap = limpiarNumero(c.TOTAL_IVAP);
        const totalXml = esCompraVenta ? (b18 + b10 + bIvap + bInaf + bExo + tIgv + tIvap) : limpiarNumero(c.CAN_TOTAL_DEBE);

        $('.col-base-imponible').text(formatear4(b18));
        $('.col-base-imponible-10').text(formatear4(b10));
        $('.col-base-ivap').text(formatear4(bIvap));
        $('.col-base-inafecto').text(formatear4(bInaf));
        $('.col-base-exonerado').text(formatear4(bExo));
        $('.col-igv').text(formatear4(tIgv));
        $('.col-ivap').text(formatear4(tIvap));
        $('.col-total').text(formatear4(totalXml));
        $('#total_xml').val(formatear4(totalXml));

        refrescarTablaDetalle(arrDet);

        $('html, body').animate({ scrollTop: $panelAsiento.offset().top - 70 }, 350);
    }

    // Redibujar tabla detalle cuando se abre la pestaña DETALLE
    $('#tab-detalle-btn').on('shown.bs.tab', function () {
        if (tablaDetalle) {
            tablaDetalle.redraw(true);
        }
    });

    // =========================================================================
    // Eventos de Cabecera (Fecha, Moneda, Tipo Cambio, Tipo Asiento, Detracción)
    // =========================================================================
    $('#fecha_asiento').on('change', function () {
        const fecha = $(this).val();
        if (!fecha) return;
        sicAjaxPost('/obtener-periodo-tipo-cambio', {
            _token: $('#token').val(),
            fecha: fecha
        }, {
            mensaje: 'Consultando tipo de cambio y periodo...',
            onSuccess: function (res) {
                $('#tipo_cambio_asiento').val(formatear4(res.tipoCambio));
                const anio = limpiarTexto(res.anio);
                const periodo = limpiarTexto(res.periodo);
                if (anio) {
                    periodoPendienteAsiento = periodo;
                    $('#anio_asiento').data('last-loaded-anio', '');
                    setSelectVal($('#anio_asiento'), anio);
                    $('#anio_asiento').trigger('change');
                }
            }
        });
    });

    $('#tipo_cambio_asiento').on('change', function () {
        const tc = limpiarNumero($(this).val());
        const moneda = $('#moneda_asiento').val();
        if (!moneda || tc === 0) return;

        const det = getDetalle();
        det.forEach(function (item) {
            if (parseInt(item.COD_ESTADO, 10) !== 1) return;
            if (moneda === 'MON0000000000001') {
                item.CAN_DEBE_ME = redondear4(limpiarNumero(item.CAN_DEBE_MN) / tc);
                item.CAN_HABER_ME = redondear4(limpiarNumero(item.CAN_HABER_MN) / tc);
            } else {
                item.CAN_DEBE_MN = redondear4(limpiarNumero(item.CAN_DEBE_ME) * tc);
                item.CAN_HABER_MN = redondear4(limpiarNumero(item.CAN_HABER_ME) * tc);
            }
        });
        refrescarTablaDetalle(det);
    });

    $('#moneda_asiento').on('change', function () {
        const moneda = $(this).val();
        const tc = limpiarNumero($('#tipo_cambio_asiento').val()) || 1;
        const det = getDetalle();

        det.forEach(function (item) {
            if (parseInt(item.COD_ESTADO, 10) !== 1) return;
            if (moneda === 'MON0000000000002' && limpiarNumero(item.CAN_DEBE_ME) === 0 && limpiarNumero(item.CAN_HABER_ME) === 0) {
                item.CAN_DEBE_ME = redondear4(limpiarNumero(item.CAN_DEBE_MN) / tc);
                item.CAN_HABER_ME = redondear4(limpiarNumero(item.CAN_HABER_MN) / tc);
            } else if (moneda === 'MON0000000000001' && limpiarNumero(item.CAN_DEBE_MN) === 0 && limpiarNumero(item.CAN_HABER_MN) === 0) {
                item.CAN_DEBE_MN = redondear4(limpiarNumero(item.CAN_DEBE_ME) * tc);
                item.CAN_HABER_MN = redondear4(limpiarNumero(item.CAN_HABER_ME) * tc);
            }
        });
        refrescarTablaDetalle(det);
    });

    $('#tipo_asiento').on('change', function () {
        const v = $(this).val();
        $('#asientototales').toggleClass('d-none', !(v === 'TAS0000000000003' || v === 'TAS0000000000004'));
    });

    $('#tipo_descuento_asiento').on('change', function () {
        const esDetraccion = $(this).val() === 'DCT0000000000002';
        $('#porcentaje_detraccion, #const_detraccion_asiento, #fecha_detraccion_asiento').prop('disabled', !esDetraccion);
        if (esDetraccion) {
            if (limpiarNumero($('#porcentaje_detraccion').val()) === 0) {
                $('#porcentaje_detraccion').val('1.00');
            }
        } else {
            $('#porcentaje_detraccion').val('0.00');
            $('#total_detraccion_asiento').val('0.00');
        }
    });

    $('#porcentaje_detraccion').on('input change', function () {
        const totalXml = limpiarNumero($('#total_xml').val());
        const porc = limpiarNumero($(this).val());
        $('#total_detraccion_asiento').val(Math.round((totalXml * porc) / 100));
    });

    // =========================================================================
    // Recalcular Decimales Debe - Haber (.diferencia-montos)
    // =========================================================================
    $('.diferencia-montos').on('click', function () {
        const moneda = $('#moneda_asiento').val();
        const tc = limpiarNumero($('#tipo_cambio_asiento').val());
        if (!moneda) {
            Swal.fire('Validación', 'Seleccione una moneda.', 'warning');
            return;
        }
        if (tc === 0) {
            Swal.fire('Validación', 'El tipo de cambio no puede ser 0.', 'warning');
            return;
        }

        const det = getDetalle();
        let sumDebeMN = 0, sumHaberMN = 0, sumDebeME = 0, sumHaberME = 0;

        det.forEach(function (item) {
            if (parseInt(item.COD_ESTADO, 10) !== 1) return;
            sumDebeMN = redondear4(sumDebeMN + limpiarNumero(item.CAN_DEBE_MN));
            sumHaberMN = redondear4(sumHaberMN + limpiarNumero(item.CAN_HABER_MN));
            sumDebeME = redondear4(sumDebeME + limpiarNumero(item.CAN_DEBE_ME));
            sumHaberME = redondear4(sumHaberME + limpiarNumero(item.CAN_HABER_ME));
        });

        const difMN = redondear4(sumHaberMN - sumDebeMN);
        const difME = redondear4(sumHaberME - sumDebeME);
        const totalAsiento = moneda === 'MON0000000000001'
            ? limpiarNumero($('#total_xml').val())
            : redondear4(limpiarNumero($('#total_xml').val()) * tc);

        if (Math.abs(difMN) >= 0.1 || Math.abs(difME) >= 0.1) {
            Swal.fire('Diferencia mayor a 0.10', 'La diferencia entre Debe y Haber supera 0.10 y no puede ajustarse automáticamente.', 'error');
            return;
        }

        if (difMN !== 0) {
            for (let i = 0; i < det.length; i++) {
                const it = det[i];
                if (parseInt(it.COD_ESTADO, 10) !== 1 || /^40/.test(limpiarTexto(it.TXT_CUENTA_CONTABLE))) continue;
                if (totalAsiento !== sumHaberMN && limpiarNumero(it.CAN_HABER_MN) > 0) {
                    it.CAN_HABER_MN = redondear4(limpiarNumero(it.CAN_HABER_MN) - difMN);
                    break;
                } else if (totalAsiento !== sumDebeMN && limpiarNumero(it.CAN_DEBE_MN) > 0) {
                    it.CAN_DEBE_MN = redondear4(limpiarNumero(it.CAN_DEBE_MN) + difMN);
                    break;
                }
            }
        }

        if (difME !== 0) {
            for (let i = 0; i < det.length; i++) {
                const it = det[i];
                if (parseInt(it.COD_ESTADO, 10) !== 1 || /^40/.test(limpiarTexto(it.TXT_CUENTA_CONTABLE))) continue;
                if (sumDebeME !== sumHaberME && limpiarNumero(it.CAN_HABER_ME) > 0) {
                    it.CAN_HABER_ME = redondear4(limpiarNumero(it.CAN_HABER_ME) - difME);
                    break;
                } else if (limpiarNumero(it.CAN_DEBE_ME) > 0) {
                    it.CAN_DEBE_ME = redondear4(limpiarNumero(it.CAN_DEBE_ME) + difME);
                    break;
                }
            }
        }

        refrescarTablaDetalle(det);
        sicToast('Decimales recalculados correctamente.', 'success');
    });

    // =========================================================================
    // Subformulario de Detalle (IGV/IVAP, Agregar, Editar, Eliminar)
    // =========================================================================
    $('#tipo_igv_id').on('change', function () {
        const v = $(this).val();
        const $porc = $('#porc_tipo_igv_id');
        if (v === 'CTI0000000000002' || v === 'CTI0000000000003') {
            setSelectVal($porc, '0');
            $porc.prop('disabled', true);
        } else if (v === 'CTI0000000000001') {
            setSelectVal($porc, '18');
            $porc.prop('disabled', false);
        } else {
            setSelectVal($porc, '');
            $porc.prop('disabled', true);
        }
    });

    $('#tipo_ivap_id').on('change', function () {
        const v = $(this).val();
        const $porc = $('#porc_tipo_ivap_id');
        if (v === 'CTV0000000000002' || v === 'CTV0000000000003') {
            setSelectVal($porc, '0');
            $porc.prop('disabled', true);
        } else if (v === 'CTV0000000000001') {
            setSelectVal($porc, '4');
            $porc.prop('disabled', false);
        } else {
            setSelectVal($porc, '');
            $porc.prop('disabled', true);
        }
    });

    function toggleFormularioDetalle(mostrar) {
        $('.tablageneral').toggleClass('d-none', mostrar);
        $('.editarcuentas').toggleClass('d-none', !mostrar);
        if (!mostrar && tablaDetalle) {
            tablaDetalle.redraw(true);
        }
    }

    $('.btn-regresar-lista').on('click', function () {
        toggleFormularioDetalle(false);
    });

    $('.agregar-linea').on('click', function () {
        const moneda = $('#moneda_asiento').val();
        const tc = limpiarNumero($('#tipo_cambio_asiento').val());
        if (!moneda) {
            Swal.fire('Validación', 'Seleccione una moneda en Datos Generales.', 'warning');
            return;
        }
        if (tc === 0) {
            Swal.fire('Validación', 'El tipo de cambio no puede ser 0.', 'warning');
            return;
        }

        const codigoNuevo = 'ASTMOV' + Date.now().toString().slice(-8);
        setSelectVal($('#cuenta_contable_id'), '');
        setSelectVal($('#partida_id'), '');
        setSelectVal($('#tipo_igv_id'), '');
        setSelectVal($('#porc_tipo_igv_id'), '');
        setSelectVal($('#tipo_ivap_id'), '');
        setSelectVal($('#porc_tipo_ivap_id'), '');
        $('#porc_tipo_igv_id, #porc_tipo_ivap_id').prop('disabled', true);
        setSelectVal($('#activo'), '1');
        setSelectEmpresaVal($('#cliente_id_ref'), '', '');
        $('#documento_ref').val('');
        $('#monto').val('0.0000');

        $('#asiento_id_editar').val(codigoNuevo);
        $('#moneda_id_editar').val(moneda);
        $('#tc_editar').val(tc);

        $('#titulodetalle').text('Registrar Detalle');
        $('.btn-editar-movimiento').addClass('d-none');
        $('.btn-registrar-movimiento').removeClass('d-none');
        toggleFormularioDetalle(true);
    });

    function validarYConstruirMovimiento() {
        const cuentaId = $('#cuenta_contable_id').val();
        const cuentaTexto = $('#cuenta_contable_id option:selected').text().trim();
        const partidaId = $('#partida_id').val();
        const monto = limpiarNumero($('#monto').val());
        const tipoIgv = $('#tipo_igv_id').val() || '';
        const porcIgv = $('#porc_tipo_igv_id').val() || '';
        const tipoIvap = $('#tipo_ivap_id').val() || '';
        const porcIvap = $('#porc_tipo_ivap_id').val() || '';

        if (!cuentaId) {
            Swal.fire('Validación', 'Seleccione una cuenta contable.', 'warning');
            return null;
        }
        if (!partidaId) {
            Swal.fire('Validación', 'Seleccione una partida (Debe / Haber).', 'warning');
            return null;
        }
        if (tipoIgv !== '' && tipoIvap !== '') {
            Swal.fire('Validación', 'No puede seleccionar Tipo IGV y Tipo IVAP simultáneamente.', 'warning');
            return null;
        }

        const mapIgv = { CTI0000000000001: 'AIGV', CTI0000000000002: 'IIGV', CTI0000000000003: 'EIGV' };
        const mapIvap = { CTV0000000000001: 'AIVAP', CTV0000000000002: 'IIVAP', CTV0000000000003: 'EIVAP' };
        const codIgv = mapIgv[tipoIgv] || '';
        const codIvap = mapIvap[tipoIvap] || '';

        if (codIgv === 'AIGV' && (porcIgv === '' || porcIgv === '0')) {
            Swal.fire('Validación', 'Para Afecto IGV debe seleccionar un porcentaje mayor a 0%.', 'warning');
            return null;
        }
        if ((codIgv === 'IIGV' || codIgv === 'EIGV' || codIgv === '') && ['10', '10.5', '18'].includes(porcIgv)) {
            Swal.fire('Validación', 'El porcentaje de IGV no corresponde al tipo seleccionado.', 'warning');
            return null;
        }
        if (codIvap === 'AIVAP' && (porcIvap === '' || porcIvap === '0')) {
            Swal.fire('Validación', 'Para Afecto IVAP debe seleccionar 4%.', 'warning');
            return null;
        }
        if ((codIvap === 'IIVAP' || codIvap === 'EIVAP' || codIvap === '') && porcIvap === '4') {
            Swal.fire('Validación', 'El porcentaje de IVAP no corresponde al tipo seleccionado.', 'warning');
            return null;
        }

        const moneda = $('#moneda_asiento').val() || 'MON0000000000001';
        const tc = limpiarNumero($('#tipo_cambio_asiento').val()) || 1;
        const esSoles = moneda === 'MON0000000000001';
        const esDebe = partidaId === 'COP0000000000001';

        let debeMN = 0, haberMN = 0, debeME = 0, haberME = 0;
        if (esSoles) {
            if (esDebe) { debeMN = redondear4(monto); debeME = redondear4(monto / tc); }
            else { haberMN = redondear4(monto); haberME = redondear4(monto / tc); }
        } else {
            if (esDebe) { debeMN = redondear4(monto * tc); debeME = redondear4(monto); }
            else { haberMN = redondear4(monto * tc); haberME = redondear4(monto); }
        }

        const partesCuenta = cuentaTexto.split(' - ');
        const nroCuenta = (partesCuenta[0] || '').trim();
        const glosaCuenta = (partesCuenta.slice(1).join(' - ') || cuentaTexto).trim();

        const cliRefId = $('#cliente_id_ref').val() || '';
        const cliRefText = ($('#cliente_id_ref option:selected').text() || '').replace(/^\d+\s+/, '').trim();

        return {
            COD_CUENTA_CONTABLE: cuentaId,
            TXT_CUENTA_CONTABLE: nroCuenta,
            TXT_GLOSA: glosaCuenta,
            CAN_DEBE_MN: debeMN,
            CAN_HABER_MN: haberMN,
            CAN_DEBE_ME: debeME,
            CAN_HABER_ME: haberME,
            COD_DOC_CTBLE_REF: codIgv !== '' ? codIgv : codIvap,
            COD_ORDEN_REF: codIgv !== '' ? porcIgv : porcIvap,
            IND_PRODUCTO: (codIgv !== '' || codIvap !== '') ? 1 : 0,
            COD_EMPR_CLI_REF: cliRefId,
            TXT_EMPR_CLI_REF: cliRefText,
            DOCUMENTO_REF: $('#documento_ref').val().trim()
        };
    }

    $('.btn-registrar-movimiento').on('click', function () {
        const mov = validarYConstruirMovimiento();
        if (!mov) return;

        sicConfirmar({
            title: '¿Registrar detalle?',
            text: 'Se agregará la línea contable al asiento.',
            confirmText: 'Sí, registrar'
        }, function () {
            const det = getDetalle();
            const cab = getCabecera()[0] || {};
            det.push(Object.assign({
                COD_ASIENTO_MOVIMIENTO: $('#asiento_id_editar').val(),
                COD_EMPR: cab.COD_EMPR || '',
                COD_CENTRO: cab.COD_CENTRO || 'CEN0000000000001',
                COD_ASIENTO: cab.COD_ASIENTO || '',
                NRO_LINEA: String(det.length + 1),
                COD_CUO: '',
                IND_EXTORNO: 0,
                TXT_TIPO_REFERENCIA: '',
                TXT_REFERENCIA: '',
                COD_ESTADO: '1',
                COD_PRODUCTO: '',
                TXT_NOMBRE_PRODUCTO: '',
                COD_LOTE: '',
                NRO_LINEA_PRODUCTO: '0',
                CODIGO_CONTABLE: ''
            }, mov));

            refrescarTablaDetalle(det);
            recalcularTotalesTributarios(det);
            toggleFormularioDetalle(false);
            sicToast('Movimiento agregado.', 'success');
        });
    });

    $('.btn-editar-movimiento').on('click', function () {
        const mov = validarYConstruirMovimiento();
        if (!mov) return;

        sicConfirmar({
            title: '¿Actualizar detalle?',
            text: 'Se modificará la línea contable seleccionada.',
            confirmText: 'Sí, actualizar'
        }, function () {
            const det = getDetalle();
            const codEditar = limpiarTexto($('#asiento_id_editar').val());

            det.forEach(function (item) {
                if (limpiarTexto(item.COD_ASIENTO_MOVIMIENTO) === codEditar && parseInt(item.COD_ESTADO, 10) === 1) {
                    Object.assign(item, mov, {
                        COD_PRODUCTO: '',
                        TXT_NOMBRE_PRODUCTO: '',
                        COD_LOTE: '',
                        NRO_LINEA_PRODUCTO: '0'
                    });
                }
            });

            refrescarTablaDetalle(det);
            recalcularTotalesTributarios(det);
            toggleFormularioDetalle(false);
            sicToast('Movimiento actualizado.', 'success');
        });
    });

    $(document).on('click', '.editar-cuenta', function () {
        const cod = limpiarTexto($(this).data('codigo'));
        const det = getDetalle();
        const item = det.find(function (x) { return limpiarTexto(x.COD_ASIENTO_MOVIMIENTO) === cod; });
        if (!item) return;

        const moneda = $('#moneda_asiento').val() || 'MON0000000000001';
        const tc = limpiarNumero($('#tipo_cambio_asiento').val()) || 1;
        const esHaber = limpiarNumero(item.CAN_HABER_MN) > 0 || limpiarNumero(item.CAN_HABER_ME) > 0;
        const partida = esHaber ? 'COP0000000000002' : 'COP0000000000001';

        let monto = moneda === 'MON0000000000001'
            ? (limpiarNumero(item.CAN_DEBE_MN) + limpiarNumero(item.CAN_HABER_MN))
            : (limpiarNumero(item.CAN_DEBE_ME) + limpiarNumero(item.CAN_HABER_ME));
        if (moneda === 'MON0000000000002' && monto === 0) {
            monto = redondear4((limpiarNumero(item.CAN_DEBE_MN) + limpiarNumero(item.CAN_HABER_MN)) / tc);
        }

        const docRef = limpiarTexto(item.COD_DOC_CTBLE_REF);
        const ordenRef = limpiarTexto(item.COD_ORDEN_REF);

        const revIgv = { AIGV: 'CTI0000000000001', IIGV: 'CTI0000000000002', EIGV: 'CTI0000000000003' };
        const revIvap = { AIVAP: 'CTV0000000000001', IIVAP: 'CTV0000000000002', EIVAP: 'CTV0000000000003' };

        setSelectVal($('#cuenta_contable_id'), item.COD_CUENTA_CONTABLE);
        setSelectVal($('#partida_id'), partida);
        $('#monto').val(formatear4(monto));

        setSelectVal($('#tipo_igv_id'), revIgv[docRef] || '');
        $('#tipo_igv_id').trigger('change');
        if (revIgv[docRef]) setSelectVal($('#porc_tipo_igv_id'), ordenRef);

        setSelectVal($('#tipo_ivap_id'), revIvap[docRef] || '');
        $('#tipo_ivap_id').trigger('change');
        if (revIvap[docRef]) setSelectVal($('#porc_tipo_ivap_id'), ordenRef);

        setSelectEmpresaVal($('#cliente_id_ref'), item.COD_EMPR_CLI_REF, item.TXT_EMPR_CLI_REF);
        $('#documento_ref').val(limpiarTexto(item.DOCUMENTO_REF));
        $('#asiento_id_editar').val(cod);
        $('#moneda_id_editar').val(moneda);
        $('#tc_editar').val(tc);

        $('#titulodetalle').text('Modificar Detalle');
        $('.btn-registrar-movimiento').addClass('d-none');
        $('.btn-editar-movimiento').removeClass('d-none');
        toggleFormularioDetalle(true);
    });

    $(document).on('click', '.eliminar-cuenta', function () {
        const cod = limpiarTexto($(this).data('codigo'));
        sicConfirmar({
            title: '¿Eliminar línea?',
            text: 'Se quitará esta línea contable del asiento.',
            confirmText: 'Sí, eliminar'
        }, function () {
            const det = getDetalle();
            det.forEach(function (item) {
                if (limpiarTexto(item.COD_ASIENTO_MOVIMIENTO) === cod) {
                    item.COD_ESTADO = '0';
                }
            });
            refrescarTablaDetalle(det);
            recalcularTotalesTributarios(det);
            sicToast('Movimiento eliminado.', 'info');
        });
    });

    // =========================================================================
    // Botones del Panel: Cancelar, Guardar, Anular y Eliminar Asiento
    // =========================================================================
    function cerrarPanelAsiento(refrescarLista) {
        $panelAsiento.addClass('d-none');
        toggleFormularioDetalle(false);
        bootstrap.Tab.getOrCreateInstance(document.getElementById('tab-general-btn')).show();
        if (refrescarLista) {
            buscarRegistroDiario();
        }
    }

    $('.btn-cancelar-asiento').on('click', function () {
        cerrarPanelAsiento(false);
    });

    $('.btn-guardar-asiento').on('click', function (e) {
        e.preventDefault();

        const det = getDetalle();
        const activos = det.filter(function (x) { return parseInt(x.COD_ESTADO, 10) === 1; });

        if (!activos.length) {
            Swal.fire('Validación', 'El asiento debe tener al menos un movimiento activo.', 'warning');
            return;
        }

        // Validar cuentas vacías
        const cuentaInvalida = activos.some(function (x) {
            return !limpiarTexto(x.COD_CUENTA_CONTABLE) && !limpiarTexto(x.TXT_CUENTA_CONTABLE);
        });
        if (cuentaInvalida) {
            Swal.fire('Validación', 'Existen líneas sin cuenta contable asignada.', 'warning');
            return;
        }

        // Validar campos obligatorios de cabecera
        const tipoAsiento = $('#tipo_asiento').val();
        const obligatorios = [
            { id: '#anio_asiento', label: 'Año' },
            { id: '#periodo_asiento', label: 'Periodo' },
            { id: '#moneda_asiento', label: 'Moneda' },
            { id: '#tipo_cambio_asiento', label: 'Tipo Cambio' },
            { id: '#tipo_asiento', label: 'Tipo Asiento' },
            { id: '#fecha_asiento', label: 'Fecha Documento' }
        ];
        if (tipoAsiento === 'TAS0000000000004' || tipoAsiento === 'TAS0000000000003') {
            obligatorios.push(
                { id: '#comprobante_asiento', label: 'Comprobante' },
                { id: '#empresa_asiento', label: 'Proveedor / Cliente' },
                { id: '#tipo_documento_asiento', label: 'Tipo Documento' },
                { id: '#serie_asiento', label: 'Serie Documento' },
                { id: '#numero_asiento', label: 'Nro. Documento' }
            );
        }

        const faltantes = obligatorios.filter(function (c) { return !limpiarTexto($(c.id).val()); });
        if (faltantes.length) {
            Swal.fire('Campos obligatorios', 'Complete: ' + faltantes.map(function (x) { return x.label; }).join(', '), 'warning');
            return;
        }

        // Cuadre Debe - Haber y autoajuste menor a 0.10
        let sumDebeMN = 0, sumHaberMN = 0, sumDebeME = 0, sumHaberME = 0;
        activos.forEach(function (x) {
            sumDebeMN = redondear4(sumDebeMN + limpiarNumero(x.CAN_DEBE_MN));
            sumHaberMN = redondear4(sumHaberMN + limpiarNumero(x.CAN_HABER_MN));
            sumDebeME = redondear4(sumDebeME + limpiarNumero(x.CAN_DEBE_ME));
            sumHaberME = redondear4(sumHaberME + limpiarNumero(x.CAN_HABER_ME));
        });

        const moneda = $('#moneda_asiento').val();
        const difMN = redondear4(Math.abs(sumDebeMN - sumHaberMN));
        const difME = redondear4(Math.abs(sumDebeME - sumHaberME));

        if (moneda === 'MON0000000000002') {
            if (difME > 0.01 || difMN > 0.10) {
                Swal.fire('Asiento descuadrado', 'Diferencia ME: ' + formatear4(difME) + ' | Diferencia MN: ' + formatear4(difMN), 'error');
                return;
            }
            if (difMN > 0 && difMN <= 0.10) {
                const ult = activos[activos.length - 1];
                if (limpiarNumero(ult.CAN_HABER_MN) > 0) ult.CAN_HABER_MN = redondear4(limpiarNumero(ult.CAN_HABER_MN) + (sumDebeMN - sumHaberMN));
                else ult.CAN_DEBE_MN = redondear4(limpiarNumero(ult.CAN_DEBE_MN) - (sumDebeMN - sumHaberMN));
                refrescarTablaDetalle(det);
            }
        } else {
            if (difMN > 0.01 || difME > 0.10) {
                Swal.fire('Asiento descuadrado', 'Diferencia MN: ' + formatear4(difMN) + ' | Diferencia ME: ' + formatear4(difME), 'error');
                return;
            }
            if (difME > 0 && difME <= 0.10) {
                const ult = activos[activos.length - 1];
                if (limpiarNumero(ult.CAN_HABER_ME) > 0) ult.CAN_HABER_ME = redondear4(limpiarNumero(ult.CAN_HABER_ME) + (sumDebeME - sumHaberME));
                else ult.CAN_DEBE_ME = redondear4(limpiarNumero(ult.CAN_DEBE_ME) - (sumDebeME - sumHaberME));
                refrescarTablaDetalle(det);
            }
        }

        // Sincronizar cabecera desde inputs
        recalcularTotalesTributarios(det);
        const cab = getCabecera();
        if (!cab.length) cab.push({});
        const c = cab[0];
        c.COD_PERIODO = $('#periodo_asiento').val();
        c.COD_CATEGORIA_MONEDA = moneda;
        c.COD_CATEGORIA_MONEDA_CONVERSION = moneda;
        c.CAN_TIPO_CAMBIO = limpiarNumero($('#tipo_cambio_asiento').val());
        c.COD_EMPR_CLI = $('#empresa_asiento').val() || '';
        c.TXT_EMPR_CLI = ($('#empresa_asiento option:selected').text() || '').replace(/^\d+\s+/, '').trim();
        c.COD_CATEGORIA_TIPO_ASIENTO = tipoAsiento;
        c.FEC_ASIENTO = $('#fecha_asiento').val() || new Date().toISOString().substring(0, 10);
        c.COD_CATEGORIA_TIPO_DOCUMENTO = $('#tipo_documento_asiento').val() || '';
        c.NRO_SERIE = $('#serie_asiento').val().trim();
        c.NRO_DOC = $('#numero_asiento').val().trim();
        c.COD_CATEGORIA_TIPO_DOCUMENTO_REF = $('#tipo_documento_ref').val() || '';
        c.NRO_SERIE_REF = $('#serie_ref_asiento').val().trim();
        c.NRO_DOC_REF = $('#numero_ref_asiento').val().trim();
        c.TXT_GLOSA = $('#glosa_asiento').val().trim();
        c.TXT_REFERENCIA = ($('#comprobante_asiento').val() || '').split('-')[0].trim();
        c.COD_CATEGORIA_TIPO_DETRACCION = $('#tipo_descuento_asiento').val() || '';
        c.NRO_DETRACCION = $('#const_detraccion_asiento').val().trim();
        c.FEC_DETRACCION = $('#fecha_detraccion_asiento').val() || '1901-01-01';
        c.CAN_DESCUENTO_DETRACCION = limpiarNumero($('#porcentaje_detraccion').val());
        c.CAN_TOTAL_DETRACCION = limpiarNumero($('#total_detraccion_asiento').val());
        setCabecera(cab);

        sicConfirmar({
            title: '¿Guardar cambios del asiento?',
            text: 'Se guardarán la cabecera y los ' + activos.length + ' movimientos activos.',
            confirmText: 'Sí, guardar'
        }, function () {
            sicAjaxPost('/gestion-asiento', {
                _token: $('#token').val(),
                idopcion: $('#idopcion').val(),
                operacion: $('#operacion').val() || 'modificar',
                cabecera: JSON.stringify(cab),
                detalle: JSON.stringify(getDetalle())
            }, {
                btn: $('.btn-guardar-asiento'),
                mensaje: 'Guardando asiento contable...',
                onSuccess: function (res) {
                    Swal.fire('Éxito', res.mensaje || res.message || 'Asiento guardado correctamente.', 'success');
                    cerrarPanelAsiento(true);
                }
            });
        });
    });

    $('.btn-anular-asiento').on('click', function (e) {
        e.preventDefault();
        sicConfirmar({
            title: '¿Confirma la Anulación del Asiento?',
            text: 'Esta acción marcará el asiento como anulado.',
            confirmText: 'Sí, anular'
        }, function () {
            sicAjaxPost('/gestion-asiento', {
                _token: $('#token').val(),
                idopcion: $('#idopcion').val(),
                operacion: 'anular',
                cabecera: JSON.stringify(getCabecera()),
                detalle: JSON.stringify(getDetalle())
            }, {
                btn: $('.btn-anular-asiento'),
                mensaje: 'Anulando asiento contable...',
                onSuccess: function (res) {
                    Swal.fire('Éxito', res.mensaje || res.message || 'Asiento anulado correctamente.', 'success');
                    cerrarPanelAsiento(true);
                }
            });
        });
    });

    $('.btn-eliminar-asiento').on('click', function (e) {
        e.preventDefault();
        const cab = getCabecera();
        const tipoReferencia = cab.length > 0 ? limpiarTexto(cab[0].TXT_TIPO_REFERENCIA) : '';

        function ejecutarEliminacion(opcion) {
            sicAjaxPost('/gestion-asiento', {
                _token: $('#token').val(),
                idopcion: $('#idopcion').val(),
                operacion: 'eliminar',
                opcion_eliminar: opcion,
                cabecera: JSON.stringify(cab),
                detalle: JSON.stringify(getDetalle())
            }, {
                btn: $('.btn-eliminar-asiento'),
                mensaje: 'Eliminando asiento contable...',
                onSuccess: function (res) {
                    Swal.fire('Éxito', res.mensaje || res.message || 'Asiento eliminado correctamente.', 'success');
                    cerrarPanelAsiento(true);
                }
            });
        }

        if (tipoReferencia === 'dbo.FE_DOCUMENTO') {
            Swal.fire({
                title: '¿Confirma la Eliminación del Asiento?',
                text: 'El asiento tiene como referencia un documento de facturación electrónica (dbo.FE_DOCUMENTO). Elija una opción:',
                icon: 'warning',
                showCancelButton: true,
                showDenyButton: true,
                confirmButtonText: 'Extornar toda la operación',
                denyButtonText: 'Regresar a Contabilidad',
                cancelButtonText: 'Cancelar',
                footer: '<button type="button" id="btnEliminarSoloAsiento" class="btn btn-warning btn-sm fw-semibold">Eliminar solo asiento</button>',
                didOpen: function () {
                    document.getElementById('btnEliminarSoloAsiento').addEventListener('click', function () {
                        Swal.close();
                        ejecutarEliminacion('eliminar_solo_asiento');
                    });
                }
            }).then(function (result) {
                if (result.isConfirmed) {
                    ejecutarEliminacion('extornar');
                } else if (result.isDenied) {
                    ejecutarEliminacion('regresar');
                }
            });
        } else {
            sicConfirmar({
                title: '¿Confirma la Eliminación del Asiento?',
                text: 'Esta acción eliminará el asiento contable seleccionado.',
                confirmText: 'Sí, eliminar'
            }, function () {
                ejecutarEliminacion('extornar');
            });
        }
    });
});
