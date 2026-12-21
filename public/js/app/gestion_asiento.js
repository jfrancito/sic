$(function () {
    'use strict';

    const $raiz = $('#gestion_asiento');
    if (!$raiz.length) return;

    const tablaEl = document.getElementById('tablaDetalleAsientoLibre');
    let detalleAsiento = [];
    let ultimaLinea = 0;

    function token() { return $('#token').val(); }
    function idopcion() { return $('#idopcion').val(); }
    function ruta(path) { return (window.baseUrl || '').replace(/\/$/, '') + path; }

    function limpiarNumero(val) {
        if (val === null || val === undefined || val === '') return 0;
        const n = parseFloat(String(val).replace(/[$,\s]/g, ''));
        return isNaN(n) ? 0 : n;
    }

    function fmt4(val) {
        const n = limpiarNumero(val);
        return n.toLocaleString('en-US', {
            minimumFractionDigits: 4,
            maximumFractionDigits: 4
        });
    }

    sicInitSelect2($raiz);

    // Select2 AJAX asíncrono esperando window._sicLoadingSelect2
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
            placeholder: $el.data('placeholder') || 'Buscar RUC o razón social...',
            minimumInputLength: 0,
            ajax: {
                url: ruta('/buscar-empresa'),
                type: 'POST',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        _token: token(),
                        busqueda: params.term || ''
                    };
                },
                processResults: function (data) {
                    return { results: Array.isArray(data) ? data : [] };
                }
            }
        });
    }

    initSelectEmpresaAjax($('#cliente_id'));
    initSelectEmpresaAjax($('#cliente_id_ref'));

    // =========================================================================
    // Tabla Tabulator (9 columnas exactas de meta)
    // =========================================================================
    const fmtCell4 = function (cell) {
        return fmt4(cell.getValue());
    };

    const tabla = sicCrearTabla(tablaEl, {
        data: [],
        layout: 'fitColumns',
        height: '32vh',
        pagination: false,
        placeholder: 'Agregue líneas contables en la sección inferior.',
        columns: [
            { title: 'LINEA', field: 'nro_linea', minWidth: 65, hozAlign: 'center' },
            { title: 'CUENTA', field: 'nro_cuenta', minWidth: 100 },
            { title: 'GLOSA', field: 'nombre', minWidth: 200 },
            { title: 'PARTIDA', field: 'nombre_partida', minWidth: 95, hozAlign: 'center' },
            { title: 'DEBE', field: 'montod', minWidth: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4, bottomCalc: 'sum', bottomCalcFormatter: fmtCell4 },
            { title: 'HABER', field: 'montoh', minWidth: 115, hozAlign: 'right', cssClass: 'sic-num', formatter: fmtCell4, bottomCalc: 'sum', bottomCalcFormatter: fmtCell4 },
            { title: 'CLIENTE', field: 'empresa_ref', minWidth: 160 },
            { title: 'DOCUMENTO REF.', field: 'documento_ref', minWidth: 130 },
            {
                title: 'ACCIÓN',
                minWidth: 80,
                hozAlign: 'center',
                headerSort: false,
                formatter: function (cell) {
                    const d = cell.getRow().getData();
                    return '<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 eliminar-detalle-asiento" data-linea="' + d.ultimalinea + '" title="Eliminar"><i class="ri-close-line"></i></button>';
                }
            }
        ]
    });

    function sincronizarTablaYBalance() {
        const filas = detalleAsiento.map(function (item, idx) {
            return Object.assign({}, item, { nro_linea: idx + 1 });
        });
        tabla.setData(filas);
        $('#array_detalle_asiento').val(JSON.stringify(detalleAsiento));

        const totalDebe = Math.round(detalleAsiento.reduce(function (acc, it) { return acc + limpiarNumero(it.montod); }, 0) * 100) / 100;
        const totalHaber = Math.round(detalleAsiento.reduce(function (acc, it) { return acc + limpiarNumero(it.montoh); }, 0) * 100) / 100;
        const dif = Math.round(Math.abs(totalDebe - totalHaber) * 100) / 100;

        const $badge = $('#badgeEstadoBalance');
        $badge.removeClass('bg-secondary bg-success bg-danger');

        if (!detalleAsiento.length) {
            $badge.addClass('bg-secondary').text('Sin movimientos');
        } else if (dif === 0) {
            $badge.addClass('bg-success').text('✔ BALANCEADO');
        } else {
            $badge.addClass('bg-danger').text('✖ DESCUADRADO (Dif: ' + dif.toFixed(2) + ')');
        }

        return {
            valido: detalleAsiento.length > 0 && totalDebe > 0 && dif === 0,
            debe: totalDebe,
            haber: totalHaber,
            diferencia: dif
        };
    }

    // =========================================================================
    // Eventos dinámicos de Cabecera
    // =========================================================================
    $('#anio').on('change', function () {
        const anio = $(this).val();
        if (!anio) return;
        sicAjaxPost('/ajax-combo-periodo-xanio-xempresa', {
            _token: token(),
            anio: anio
        }, {
            mensaje: 'Cargando periodos...',
            onSuccess: function (r) {
                const opciones = r.data || {};
                const $sel = $('#periodo_id');
                $sel.empty();
                Object.keys(opciones).forEach(function (k) {
                    $sel.append(new Option(opciones[k], k));
                });
                $sel.trigger('change.select2');
            }
        });
    });

    $('#tipo_documento').on('change', function () {
        const tipoDoc = $(this).val() || '';
        sicAjaxPost('/ajax-combo-tipo-documento-referencia-xtipodocumento', {
            _token: token(),
            tipo_documento: tipoDoc
        }, {
            loader: false,
            onSuccess: function (r) {
                const opciones = r.data || {};
                const $sel = $('#tipo_documento_referencia');
                $sel.empty();
                Object.keys(opciones).forEach(function (k) {
                    $sel.append(new Option(opciones[k], k));
                });
                $sel.trigger('change.select2');
            }
        });
    });

    $('#fechadocumento').on('change', function () {
        const fecha = $(this).val();
        if (!fecha) return;
        sicAjaxPost('/ajax-input-tipo-cambio', {
            _token: token(),
            fechadocumento: fecha
        }, {
            loader: false,
            onSuccess: function (r) {
                if (r.success && r.tipocambio !== undefined) {
                    $('#tipocambio').val(r.tipocambio);
                }
            }
        });
    });

    // =========================================================================
    // Agregar y Eliminar líneas de detalle
    // =========================================================================
    $('#btnInsertarDetalle').on('click', function () {
        const nivel = $('#nivel').val() || '6';
        const partidaId = $('#partida_id').val();
        const cuentaId = $('#cuenta_contable_id').val();
        const monto = limpiarNumero($('#monto').val());

        if (!partidaId) {
            Swal.fire('Validación', 'Seleccione una partida (Debe / Haber).', 'warning');
            return;
        }
        if (!cuentaId) {
            Swal.fire('Validación', 'Seleccione una cuenta contable.', 'warning');
            return;
        }
        if (monto <= 0) {
            Swal.fire('Validación', 'Ingrese un monto mayor a 0.', 'warning');
            return;
        }

        ultimaLinea++;
        $('#ultimalinea').val(ultimaLinea);

        sicAjaxPost('/ajax-agregar-detalle-asiento', {
            _token: token(),
            nivel: nivel,
            partida_id: partidaId,
            cuenta_contable_id: cuentaId,
            monto: monto,
            ultimalinea: ultimaLinea,
            cliente_id_ref: $('#cliente_id_ref').val() || '',
            documento_ref: $('#documento_ref').val().trim()
        }, {
            btn: '#btnInsertarDetalle',
            mensaje: 'Agregando línea...',
            onSuccess: function (r) {
                if (r.success && r.item) {
                    detalleAsiento.push(r.item);
                    sincronizarTablaYBalance();

                    $('#monto').val('');
                    $('#documento_ref').val('');
                    $('#partida_id').val('').trigger('change.select2');
                    $('#cuenta_contable_id').val('').trigger('change.select2');
                    $('#cliente_id_ref').val(null).trigger('change');
                    sicToast('Línea agregada al detalle.', 'success');
                }
            }
        });
    });

    $(document).on('click', '.eliminar-detalle-asiento', function () {
        const linea = parseInt($(this).data('linea'), 10);
        detalleAsiento = detalleAsiento.filter(function (it) {
            return parseInt(it.ultimalinea, 10) !== linea;
        });
        sincronizarTablaYBalance();
        sicToast('Línea eliminada.', 'info');
    });

    // =========================================================================
    // Guardar Asiento Libre
    // =========================================================================
    $('#btnGuardarAsientoLibre').on('click', function () {
        const $form = $('#formasiento');
        if (!sicValidarForm($form)) {
            return;
        }

        const balance = sincronizarTablaYBalance();
        if (!detalleAsiento.length) {
            Swal.fire('Validación', 'Debe agregar al menos una línea en el detalle del asiento.', 'warning');
            return;
        }
        if (!balance.valido) {
            Swal.fire(
                'Asiento Descuadrado',
                'Debe: ' + balance.debe.toFixed(2) + ' | Haber: ' + balance.haber.toFixed(2) + ' | Diferencia: ' + balance.diferencia.toFixed(2),
                'error'
            );
            return;
        }

        sicConfirmar({
            title: '¿Guardar Asiento Libre?',
            text: 'Se registrará el asiento contable con ' + detalleAsiento.length + ' línea(s) por un total de ' + balance.debe.toFixed(2) + '.',
            confirmText: 'Sí, guardar'
        }, function () {
            sicAjaxPost('/gestion-asiento/' + encodeURIComponent(idopcion()), {
                _token: token(),
                anio: $('#anio').val(),
                periodo_id: $('#periodo_id').val(),
                tipo_asiento_id: $('#tipo_asiento_id').val(),
                moneda_id: $('#moneda_id').val(),
                tipocambio: limpiarNumero($('#tipocambio').val()),
                cliente_id: $('#cliente_id').val(),
                tipo_documento: $('#tipo_documento').val() || '',
                serie: $('#serie').val().trim(),
                nrocomprobante: $('#nrocomprobante').val().trim(),
                fechadocumento: $('#fechadocumento').val(),
                fechavencimiento: $('#fechavencimiento').val(),
                glosa: $('#glosa').val().trim(),
                tipo_documento_referencia: $('#tipo_documento_referencia').val() || '',
                seriereferencia: $('#seriereferencia').val().trim(),
                nrocomprobantereferencia: $('#nrocomprobantereferencia').val().trim(),
                fechareferencia: $('#fechareferencia').val(),
                pagocobro: $('#pagocobro').val(),
                array_detalle_asiento: JSON.stringify(detalleAsiento)
            }, {
                btn: '#btnGuardarAsientoLibre',
                mensaje: 'Registrando asiento libre...',
                onSuccess: function (r) {
                    if (r.success) {
                        Swal.fire('Éxito', r.message || 'Asiento registrado con éxito.', 'success');
                        // Limpiar formulario para un nuevo asiento
                        detalleAsiento = [];
                        ultimaLinea = 0;
                        $('#ultimalinea').val('0');
                        $('#serie, #nrocomprobante, #glosa, #seriereferencia, #nrocomprobantereferencia, #fechavencimiento, #fechareferencia, #monto, #documento_ref').val('');
                        $('#cliente_id, #cliente_id_ref').val(null).trigger('change');
                        $('#tipo_documento, #tipo_documento_referencia').val('').trigger('change.select2');
                        sincronizarTablaYBalance();
                    } else {
                        Swal.fire('Error', r.message || 'No se pudo registrar el asiento.', 'error');
                    }
                }
            });
        });
    });
});
