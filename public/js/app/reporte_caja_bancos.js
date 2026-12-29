$(function () {
    const $root = $('#reporte_caja_bancos');
    if (!$root.length) return;

    sicInitSelect2($root);

    let cabeceraActual = null;
    let detalleActual = [];

    const esc = (v) => $('<div>').text(v === null || v === undefined ? '' : String(v)).html();
    const fmt2 = (v) => Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const fmt4 = (v) => Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 4, maximumFractionDigits: 4 });
    const redondear4 = (n) => Math.round((Number(n) || 0) * 10000) / 10000;

    const setSelectSeguro = ($sel, val) => {
        const v = val !== null && val !== undefined ? String(val).trim() : '';
        if (v !== '' && $sel.find('option[value="' + v.replace(/"/g, '\\"') + '"]').length) {
            $sel.val(v).trigger('change.select2');
        } else {
            $sel.val('').trigger('change.select2');
        }
    };

    const actualizarEstadoDescuento = () => {
        const tipoDesc = ($('#rcb_tipo_descuento_asiento').val() || '').trim();
        const habilitar = tipoDesc === 'DCT0000000000002';
        $('#rcb_const_detraccion_asiento').prop('disabled', !habilitar);
        $('#rcb_fecha_detraccion_asiento').prop('disabled', !habilitar);
        $('#rcb_porcentaje_detraccion').prop('disabled', !habilitar);
        $('#rcb_total_detraccion_asiento').prop('disabled', true);
        if (!habilitar) {
            $('#rcb_const_detraccion_asiento').val('');
            $('#rcb_fecha_detraccion_asiento').val('');
            $('#rcb_porcentaje_detraccion').val('0.00');
            $('#rcb_total_detraccion_asiento').val('0.00');
        } else if (!Number($('#rcb_porcentaje_detraccion').val())) {
            $('#rcb_porcentaje_detraccion').val('1.00');
        }
    };

    // Select2 AJAX para Proveedor y Cliente/Proveedor Ref. dentro del panel ASIENTO
    const initEmpresaAjax = (selector, placeholder) => {
        if (!$.fn.select2) {
            setTimeout(() => initEmpresaAjax(selector, placeholder), 150);
            return;
        }
        const $emp = $(selector);
        if (!$emp.length) return;
        if ($emp.hasClass('select2-hidden-accessible')) {
            $emp.select2('destroy');
        }
        $emp.select2({
            width: '100%',
            allowClear: true,
            placeholder: placeholder,
            minimumInputLength: 0,
            ajax: {
                url: (window.baseUrl || '').replace(/\/$/, '') + '/buscar-empresa',
                type: 'POST',
                dataType: 'json',
                delay: 250,
                data: (params) => ({ _token: $('#token').val(), busqueda: params.term || '' }),
                processResults: (data) => ({ results: Array.isArray(data) ? data : [] }),
                cache: true,
            },
            language: {
                noResults: () => 'No se encontraron resultados',
                searching: () => 'Buscando…',
            },
        });
    };
    initEmpresaAjax('#rcb_empresa_asiento', 'Buscar proveedor...');
    initEmpresaAjax('#rcb_det_cliente_ref', 'Buscar cliente / proveedor...');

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

    const columns = [
        { title: 'EMPRESA', field: 'EMPRESA_SISTEMA', minWidth: 170 },
        { title: 'CENTRO', field: 'NOM_CENTRO', minWidth: 145 },
        { title: 'CATEGORIA OPERACION ORIGEN', field: 'NOM_CAT_OP_ORIGEN', minWidth: 195 },
        { title: 'TIPO CUENTA', field: 'TIPO_CUENTA', minWidth: 130 },
        { title: 'CAJA / BANCO', field: 'NOM_BANCO_CAJA', minWidth: 190 },
        { title: 'NRO. CUENTA CCI', field: 'TXT_NRO_CCI', minWidth: 165 },
        { title: 'FECHA REGISTRO', field: 'FEC_REGISTO_CAJABANCO', hozAlign: 'center', minWidth: 135 },
        { title: 'FECHA MOVIMIENTO', field: 'FEC_MOVIMIENTO_CAJABANCO', hozAlign: 'center', minWidth: 145 },
        { title: 'COD. OPERACIÓN', field: 'COD_OPERACION', minWidth: 155 },
        { title: 'NRO. OPERACIÓN', field: 'NRO_OPERACION', minWidth: 140 },
        { title: 'MONEDA', field: 'MONEDA', minWidth: 95 },
        { title: 'TIPO OPERACIÓN CAJA', field: 'TIPO', minWidth: 165 },
        numCol('CAN. INGRESO', 'CAN_INGRESO'),
        numCol('CAN. EGRESO', 'CAN_EGRESO'),
        numCol('CAN. SALDO', 'CAN_SALDO'),
        { title: 'FLUJO CAJA', field: 'FLUJO_CAJA', minWidth: 165 },
        { title: 'ITEM MOVIMIENTO', field: 'ITEM_MOVIMIENTO', minWidth: 145 },
        { title: 'CONCEPTO CONCILIACIÓN', field: 'CONCEPTO_CONCILIACION', minWidth: 185 },
        { title: 'DESCRIPCIÓN', field: 'DESCRIPCION', minWidth: 220 },
        { title: 'GLOSA', field: 'TXT_GLOSA', minWidth: 220 },
        { title: 'EMPRESA AFECTA', field: 'EMPR_AFECTA', minWidth: 210 },
        { title: 'COD. DOCUMENTO', field: 'COD_DOCUMENTO', minWidth: 155 },
        { title: 'COD. TIPO DOCUMENTO', field: 'COD_TIPO_DOCUMENTO', minWidth: 160 },
        { title: 'DOCUMENTOS', field: 'DOCUMENTO', minWidth: 160 },
        { title: 'USUARIO CREACIÓN', field: 'USUARIOCREACION', minWidth: 150 },
        { title: 'COD. ASIENTO', field: 'COD_ASIENTO_DOC', minWidth: 155 },
    ];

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
        $('#rcbTableInfo').text(texto + ' (clic en una fila para ver/editar el asiento)');
    };

    const renderDetalleAsiento = () => {
        const $tbody = $('#rcbTablaDetalleAsiento tbody');
        $tbody.empty();
        let totDMn = 0, totHMn = 0, totDMe = 0, totHMe = 0;

        const activos = detalleActual.filter((m) => Number(m.COD_ESTADO ?? 1) === 1);
        const limite = Number($('#rcbDetPageSize').val()) || 5000;

        if (!activos.length) {
            $tbody.html('<tr><td colspan="8" class="text-center text-muted py-3">Ningún dato disponible en esta tabla</td></tr>');
            $('#rcbDetTableInfo').text('Mostrando registros del 0 al 0 de un total de 0 registros');
        } else {
            let mostrados = 0;
            detalleActual.forEach((m, idx) => {
                if (Number(m.COD_ESTADO ?? 1) !== 1) return;
                const dMn = Number(m.CAN_DEBE_MN || 0);
                const hMn = Number(m.CAN_HABER_MN || 0);
                const dMe = Number(m.CAN_DEBE_ME || 0);
                const hMe = Number(m.CAN_HABER_ME || 0);
                totDMn += dMn;
                totHMn += hMn;
                totDMe += dMe;
                totHMe += hMe;

                if (mostrados < limite) {
                    mostrados++;
                    $tbody.append(`
                        <tr data-idx="${idx}">
                            <td class="text-center">${mostrados}</td>
                            <td class="fw-semibold">${esc(m.TXT_CUENTA_CONTABLE || '')}</td>
                            <td>${esc(m.TXT_GLOSA || '')}</td>
                            <td class="text-end">${fmt4(dMn)}</td>
                            <td class="text-end">${fmt4(hMn)}</td>
                            <td class="text-end">${fmt4(dMe)}</td>
                            <td class="text-end">${fmt4(hMe)}</td>
                            <td class="text-center">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="sic-row-btn sic-row-btn-view rcb-det-editar" data-idx="${idx}" title="Editar línea">
                                        <i class="ri-pencil-line"></i>
                                    </button>
                                    <button type="button" class="sic-row-btn sic-btn-danger rcb-det-eliminar" data-idx="${idx}" title="Eliminar línea">
                                        <i class="ri-delete-bin-line"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `);
                }
            });
            $('#rcbDetTableInfo').text(`Mostrando registros del 1 al ${mostrados} de un total de ${activos.length} registros`);
        }

        $('#rcbTotDebeMn').text(fmt4(totDMn));
        $('#rcbTotHaberMn').text(fmt4(totHMn));
        $('#rcbTotDebeMe').text(fmt4(totDMe));
        $('#rcbTotHaberMe').text(fmt4(totHMe));
    };

    const recalcularTotalesDetalle = () => {
        let totDMn = 0, totHMn = 0, totDMe = 0, totHMe = 0;
        detalleActual.forEach((m) => {
            if (Number(m.COD_ESTADO ?? 1) !== 1) return;
            totDMn += Number(m.CAN_DEBE_MN || 0);
            totHMn += Number(m.CAN_HABER_MN || 0);
            totDMe += Number(m.CAN_DEBE_ME || 0);
            totHMe += Number(m.CAN_HABER_ME || 0);
        });
        $('#rcbTotDebeMn').text(fmt4(totDMn));
        $('#rcbTotHaberMn').text(fmt4(totHMn));
        $('#rcbTotDebeMe').text(fmt4(totDMe));
        $('#rcbTotHaberMe').text(fmt4(totHMe));
    };

    $('#rcbDetPageSize').on('change', renderDetalleAsiento);

    // Reglas dinámicas de % IGV y % IVAP (idénticas al SIC actual)
    $('#rcb_det_tipo_igv').on('change', function () {
        const val = $(this).val();
        const $porc = $('#rcb_det_porc_igv');
        if (val === 'CTI0000000000001') {
            $porc.prop('disabled', false);
            setSelectSeguro($porc, '18');
        } else if (val === 'CTI0000000000002' || val === 'CTI0000000000003') {
            $porc.prop('disabled', true);
            setSelectSeguro($porc, '0');
        } else {
            $porc.prop('disabled', true);
            setSelectSeguro($porc, '');
        }
    });

    $('#rcb_det_tipo_ivap').on('change', function () {
        const val = $(this).val();
        const $porc = $('#rcb_det_porc_ivap');
        if (val === 'CTV0000000000001') {
            $porc.prop('disabled', false);
            setSelectSeguro($porc, '4');
        } else if (val === 'CTV0000000000002' || val === 'CTV0000000000003') {
            $porc.prop('disabled', true);
            setSelectSeguro($porc, '0');
        } else {
            $porc.prop('disabled', true);
            setSelectSeguro($porc, '');
        }
    });

    const mostrarFormDetalle = (esEdicion) => {
        $('#rcbTituloDetalle').text(esEdicion ? 'Modificar Detalle' : 'Registrar Detalle');
        $('#btnRcbRegistrarDetalle').toggleClass('d-none', esEdicion);
        $('#btnRcbEditarDetalle').toggleClass('d-none', !esEdicion);
        $('#rcbTablaGeneralWrap').toggle('slow');
        $('#rcbEditarDetalleWrap').toggle('slow');
    };

    $('#btnRcbRegresarDetalle').on('click', function () {
        $('#rcbTablaGeneralWrap').toggle('slow');
        $('#rcbEditarDetalleWrap').toggle('slow');
    });

    $('#rcbTablaDetalleAsiento').on('click', '.rcb-det-eliminar', function () {
        const idx = Number($(this).data('idx'));
        if (!detalleActual[idx]) return;
        if (detalleActual[idx].COD_ASIENTO_MOVIMIENTO) {
            detalleActual[idx].COD_ESTADO = 0;
        } else {
            detalleActual.splice(idx, 1);
        }
        renderDetalleAsiento();
    });

    $('#btnRcbAgregarDetalle').on('click', function () {
        const moneda = ($('#rcb_moneda_asiento').val() || '').trim();
        const tc = Number($('#rcb_tipo_cambio_asiento').val()) || 0;
        if (!moneda) {
            sicToast('No hay moneda seleccionada.', 'warning');
            return;
        }
        if (tc <= 0) {
            sicToast('El tipo de cambio no puede ser 0.', 'warning');
            return;
        }

        $('#rcbDetEditIdx').val('');
        setSelectSeguro($('#rcb_det_nivel'), '6');
        setSelectSeguro($('#rcb_det_partida_id'), '');
        setSelectSeguro($('#rcb_det_cuenta_id'), '');
        $('#rcb_det_monto').val('');
        setSelectSeguro($('#rcb_det_tipo_igv'), '');
        $('#rcb_det_tipo_igv').trigger('change');
        setSelectSeguro($('#rcb_det_tipo_ivap'), '');
        $('#rcb_det_tipo_ivap').trigger('change');
        setSelectSeguro($('#rcb_det_activo'), '1');
        $('#rcb_det_cliente_ref').empty().val('').trigger('change');
        $('#rcb_det_doc_ref').val('');

        mostrarFormDetalle(false);
    });

    $('#rcbTablaDetalleAsiento').on('click', '.rcb-det-editar', function () {
        const idx = Number($(this).data('idx'));
        const m = detalleActual[idx];
        if (!m) return;

        const moneda = ($('#rcb_moneda_asiento').val() || '').trim();
        const esSoles = moneda === 'MON0000000000001';
        const esDebe = Number(m.CAN_DEBE_MN || 0) > 0 || Number(m.CAN_DEBE_ME || 0) > 0;
        const monto = esSoles
            ? (esDebe ? Number(m.CAN_DEBE_MN || 0) : Number(m.CAN_HABER_MN || 0))
            : (esDebe ? Number(m.CAN_DEBE_ME || 0) : Number(m.CAN_HABER_ME || 0));

        $('#rcbDetEditIdx').val(idx);
        setSelectSeguro($('#rcb_det_nivel'), '6');
        setSelectSeguro($('#rcb_det_partida_id'), esDebe ? 'COP0000000000001' : 'COP0000000000002');
        setSelectSeguro($('#rcb_det_cuenta_id'), m.COD_CUENTA_CONTABLE || '');
        $('#rcb_det_monto').val(monto.toFixed(4));

        const refTipo = String(m.COD_DOC_CTBLE_REF || '').trim();
        const mapIgv = { AIGV: 'CTI0000000000001', IIGV: 'CTI0000000000002', EIGV: 'CTI0000000000003' };
        const mapIvap = { AIVAP: 'CTV0000000000001', IIVAP: 'CTV0000000000002', EIVAP: 'CTV0000000000003' };

        setSelectSeguro($('#rcb_det_tipo_igv'), mapIgv[refTipo] || '');
        $('#rcb_det_tipo_igv').trigger('change');
        if (mapIgv[refTipo] && m.COD_ORDEN_REF) {
            setSelectSeguro($('#rcb_det_porc_igv'), String(m.COD_ORDEN_REF));
        }

        setSelectSeguro($('#rcb_det_tipo_ivap'), mapIvap[refTipo] || '');
        $('#rcb_det_tipo_ivap').trigger('change');
        if (mapIvap[refTipo] && m.COD_ORDEN_REF) {
            setSelectSeguro($('#rcb_det_porc_ivap'), String(m.COD_ORDEN_REF));
        }

        setSelectSeguro($('#rcb_det_activo'), String(m.COD_ESTADO ?? '1'));
        const $cli = $('#rcb_det_cliente_ref').empty();
        if (m.COD_EMPR_CLI_REF) {
            $cli.append(new Option(m.TXT_EMPR_CLI_REF || m.COD_EMPR_CLI_REF, m.COD_EMPR_CLI_REF, true, true)).trigger('change');
        } else {
            $cli.val('').trigger('change');
        }
        $('#rcb_det_doc_ref').val(m.DOCUMENTO_REF || '');

        mostrarFormDetalle(true);
    });

    const guardarLineaDetalle = (esEdicion) => {
        const cuentaId = ($('#rcb_det_cuenta_id').val() || '').trim();
        const partidaId = ($('#rcb_det_partida_id').val() || '').trim();
        const tipoIgv = ($('#rcb_det_tipo_igv').val() || '').trim();
        const porcIgv = ($('#rcb_det_porc_igv').val() || '').trim();
        const tipoIvap = ($('#rcb_det_tipo_ivap').val() || '').trim();
        const porcIvap = ($('#rcb_det_porc_ivap').val() || '').trim();
        const monto = Number($('#rcb_det_monto').val()) || 0;
        const moneda = ($('#rcb_moneda_asiento').val() || '').trim();
        const tc = Number($('#rcb_tipo_cambio_asiento').val()) || 1;

        if (tipoIgv !== '' && tipoIvap !== '') {
            sicToast('La línea no puede estar afecta a IGV e IVAP al mismo tiempo.', 'warning');
            return;
        }
        if (!cuentaId) {
            sicToast('Seleccione una cuenta contable.', 'warning');
            return;
        }
        if (!partidaId) {
            sicToast('Seleccione una partida.', 'warning');
            return;
        }

        const mapIgvCod = { CTI0000000000001: 'AIGV', CTI0000000000002: 'IIGV', CTI0000000000003: 'EIGV' };
        const mapIvapCod = { CTV0000000000001: 'AIVAP', CTV0000000000002: 'IIVAP', CTV0000000000003: 'EIVAP' };
        const codIgv = mapIgvCod[tipoIgv] || '';
        const codIvap = mapIvapCod[tipoIvap] || '';

        if (codIgv === 'AIGV' && (!porcIgv || porcIgv === '0')) {
            sicToast('Seleccionó Afecto IGV, debe indicar porcentaje de IGV.', 'warning');
            return;
        }
        if (codIvap === 'AIVAP' && (!porcIvap || porcIvap === '0')) {
            sicToast('Seleccionó Afecto IVAP, debe indicar porcentaje de IVAP.', 'warning');
            return;
        }

        const txtCuentaFull = ($('#rcb_det_cuenta_id option:selected').text() || '').trim();
        const partes = txtCuentaFull.split(' - ');
        const nroCuenta = (partes[0] || '').trim();
        const glosaCuenta = partes.slice(1).join(' - ').trim() || txtCuentaFull;

        const esDebe = partidaId === 'COP0000000000001';
        let dMn = 0, hMn = 0, dMe = 0, hMe = 0;
        if (moneda === 'MON0000000000001') {
            if (esDebe) { dMn = redondear4(monto); dMe = redondear4(monto / tc); }
            else { hMn = redondear4(monto); hMe = redondear4(monto / tc); }
        } else {
            if (esDebe) { dMn = redondear4(monto * tc); dMe = redondear4(monto); }
            else { hMn = redondear4(monto * tc); hMe = redondear4(monto); }
        }

        const codRefTipo = codIgv || codIvap;
        const ordenRef = codIgv ? porcIgv : (codIvap ? porcIvap : '');
        const cliRefId = ($('#rcb_det_cliente_ref').val() || '').trim();
        const cliRefTxt = cliRefId ? ($('#rcb_det_cliente_ref option:selected').text() || '').trim() : '';
        const docRef = ($('#rcb_det_doc_ref').val() || '').trim();

        const baseObj = esEdicion && detalleActual[Number($('#rcbDetEditIdx').val())]
            ? Object.assign({}, detalleActual[Number($('#rcbDetEditIdx').val())])
            : { COD_ASIENTO_MOVIMIENTO: '' };

        const movActualizado = Object.assign(baseObj, {
            COD_CUENTA_CONTABLE: cuentaId,
            TXT_CUENTA_CONTABLE: nroCuenta,
            TXT_GLOSA: glosaCuenta,
            CAN_DEBE_MN: dMn,
            CAN_HABER_MN: hMn,
            CAN_DEBE_ME: dMe,
            CAN_HABER_ME: hMe,
            COD_ESTADO: Number($('#rcb_det_activo').val() || 1),
            COD_DOC_CTBLE_REF: codRefTipo,
            COD_ORDEN_REF: ordenRef,
            IND_PRODUCTO: codRefTipo !== '' ? 1 : 0,
            COD_EMPR_CLI_REF: cliRefId,
            TXT_EMPR_CLI_REF: cliRefTxt,
            DOCUMENTO_REF: docRef,
        });

        if (esEdicion) {
            detalleActual[Number($('#rcbDetEditIdx').val())] = movActualizado;
        } else {
            detalleActual.push(movActualizado);
        }

        renderDetalleAsiento();
        $('#rcbTablaGeneralWrap').toggle('slow');
        $('#rcbEditarDetalleWrap').toggle('slow');
        sicToast(esEdicion ? 'Detalle actualizado.' : 'Detalle agregado correctamente.', 'success');
    };

    $('#btnRcbRegistrarDetalle').on('click', () => guardarLineaDetalle(false));
    $('#btnRcbEditarDetalle').on('click', () => guardarLineaDetalle(true));

    $('#btnRcbRecalcularDecimales').on('click', function () {
        recalcularTotalesDetalle();
        const moneda = ($('#rcb_moneda_asiento').val() || '').trim();
        const tc = Number($('#rcb_tipo_cambio_asiento').val()) || 0;
        if (!moneda) {
            sicToast('No hay moneda seleccionada.', 'warning');
            return;
        }
        if (tc <= 0) {
            sicToast('El tipo de cambio no puede ser 0.', 'warning');
            return;
        }

        const activos = detalleActual.filter((m) => Number(m.COD_ESTADO ?? 1) === 1);
        if (!activos.length) {
            sicToast('No hay líneas de detalle para recalcular.', 'warning');
            return;
        }

        let totDMn = 0, totHMn = 0;
        activos.forEach((m) => {
            totDMn += Number(m.CAN_DEBE_MN || 0);
            totHMn += Number(m.CAN_HABER_MN || 0);
        });
        totDMn = redondear4(totDMn);
        totHMn = redondear4(totHMn);
        const diff = redondear4(totHMn - totDMn);

        if (diff === 0) {
            sicToast('El asiento ya se encuentra cuadrado (Debe MN = Haber MN).', 'info');
            return;
        }
        if (Math.abs(diff) >= 0.1) {
            sicToast(`La diferencia (${diff.toFixed(4)}) supera el margen de redondeo (0.10).`, 'warning');
            return;
        }

        const objetivo = activos.find((m) => !/^40/.test(String(m.TXT_CUENTA_CONTABLE || '')) && Number(m.CAN_HABER_MN || 0) > 0)
            || activos.find((m) => !/^40/.test(String(m.TXT_CUENTA_CONTABLE || '')) && Number(m.CAN_DEBE_MN || 0) > 0)
            || activos[0];

        if (Number(objetivo.CAN_HABER_MN || 0) > 0) {
            objetivo.CAN_HABER_MN = redondear4(Number(objetivo.CAN_HABER_MN) - diff);
            objetivo.CAN_HABER_ME = redondear4(objetivo.CAN_HABER_MN / tc);
        } else {
            objetivo.CAN_DEBE_MN = redondear4(Number(objetivo.CAN_DEBE_MN) + diff);
            objetivo.CAN_DEBE_ME = redondear4(objetivo.CAN_DEBE_MN / tc);
        }

        renderDetalleAsiento();
        sicToast('Decimales recalculados y cuadrados correctamente.', 'success');
    });

    $('#rcb_tipo_descuento_asiento').on('change', actualizarEstadoDescuento);

    const poblarPanelAsiento = (asiento, movs, esNuevo) => {
        cabeceraActual = Object.assign({}, asiento || {});
        detalleActual = Array.isArray(movs) ? movs.map((m) => Object.assign({}, m)) : [];

        $('#rcbOperacionAsiento').val(esNuevo ? 'insertar' : 'modificar');
        $('#btnRcbAnularAsiento').toggleClass('d-none', esNuevo);
        $('#btnRcbEliminarAsiento').toggleClass('d-none', esNuevo);

        const fecAsiento = (cabeceraActual.FEC_ASIENTO || '').toString().slice(0, 10) || $('#startDate').val();
        const anio = fecAsiento ? fecAsiento.slice(0, 4) : String(new Date().getFullYear());

        setSelectSeguro($('#rcb_anio_asiento'), anio);
        if (cabeceraActual.COD_PERIODO) {
            if (!$('#rcb_periodo_asiento option[value="' + cabeceraActual.COD_PERIODO + '"]').length) {
                $('#rcb_periodo_asiento').append(new Option(cabeceraActual.COD_PERIODO, cabeceraActual.COD_PERIODO, true, true));
            }
            setSelectSeguro($('#rcb_periodo_asiento'), cabeceraActual.COD_PERIODO);
        } else {
            setSelectSeguro($('#rcb_periodo_asiento'), '');
        }
        $('#rcb_comprobante_asiento').val(
            (cabeceraActual.TXT_REFERENCIA || cabeceraActual.NRO_ASIENTO || cabeceraActual.COD_ASIENTO || cabeceraActual.NRO_DOC || '').toString().trim()
        );
        setSelectSeguro($('#rcb_moneda_asiento'), cabeceraActual.COD_CATEGORIA_MONEDA);
        $('#rcb_tipo_cambio_asiento').val(Number(cabeceraActual.CAN_TIPO_CAMBIO || 0).toFixed(4));

        const $emp = $('#rcb_empresa_asiento');
        $emp.empty();
        if (cabeceraActual.COD_EMPR_CLI) {
            const opt = new Option(cabeceraActual.TXT_EMPR_CLI || cabeceraActual.COD_EMPR_CLI, cabeceraActual.COD_EMPR_CLI, true, true);
            $emp.append(opt).trigger('change');
        } else {
            $emp.val('').trigger('change');
        }

        setSelectSeguro($('#rcb_tipo_asiento'), cabeceraActual.COD_CATEGORIA_TIPO_ASIENTO);
        $('#rcb_fecha_asiento').val(fecAsiento);
        setSelectSeguro($('#rcb_tipo_documento_asiento'), cabeceraActual.COD_CATEGORIA_TIPO_DOCUMENTO);
        $('#rcb_serie_asiento').val((cabeceraActual.NRO_SERIE || '').toString().trim());
        $('#rcb_numero_asiento').val((cabeceraActual.NRO_DOC || '').toString().trim());
        setSelectSeguro($('#rcb_tipo_documento_ref'), cabeceraActual.COD_CATEGORIA_TIPO_DOCUMENTO_REF);
        $('#rcb_serie_ref_asiento').val((cabeceraActual.NRO_SERIE_REF || '').toString().trim());
        $('#rcb_numero_ref_asiento').val((cabeceraActual.NRO_DOC_REF || '').toString().trim());
        $('#rcb_glosa_asiento').val((cabeceraActual.TXT_GLOSA || '').toString().trim());
        const totalXml = Number(cabeceraActual.CAN_TOTAL_DEBE || cabeceraActual.CAN_TOTAL_HABER || 0);
        $('#rcb_total_xml').val(fmt4(totalXml));

        // Tab Descuento
        setSelectSeguro($('#rcb_tipo_descuento_asiento'), cabeceraActual.COD_CATEGORIA_TIPO_DETRACCION);
        actualizarEstadoDescuento();
        if (($('#rcb_tipo_descuento_asiento').val() || '') === 'DCT0000000000002') {
            $('#rcb_const_detraccion_asiento').val((cabeceraActual.NRO_DETRACCION || '').toString().trim());
            const fecDet = (cabeceraActual.FEC_DETRACCION || '').toString().slice(0, 10);
            $('#rcb_fecha_detraccion_asiento').val(fecDet && fecDet !== '1901-01-01' ? fecDet : '');
            $('#rcb_porcentaje_detraccion').val(Number(cabeceraActual.CAN_DESCUENTO_DETRACCION || 0).toFixed(2));
            $('#rcb_total_detraccion_asiento').val(Number(cabeceraActual.CAN_TOTAL_DETRACCION || 0).toFixed(2));
        }

        renderDetalleAsiento();

        // Asegurar que la vista de tabla detalle esté visible (y no el sub-panel de edición)
        $('#rcbEditarDetalleWrap').hide();
        $('#rcbTablaGeneralWrap').show();

        // Activar tab DATOS GENERALES y mostrar panel
        bootstrap.Tab.getOrCreateInstance(document.getElementById('rcb-tab-general-btn')).show();
        $('#rcbMultiAsientosWrap').addClass('d-none');
        $('#rcbPanelAsiento').removeClass('d-none');
        document.getElementById('rcbPanelAsiento').scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    const cargarAsiento = (asientoId, operacionId) => {
        const esNuevo = !asientoId;
        sicAjaxPost('/ajax-modal-detalle-asiento-caja-bancos', {
            _token: $('#token').val(),
            asiento_id: asientoId || '',
            operacion_id: operacionId || '',
        }, {
            mensaje: 'Cargando asiento...',
            onSuccess: function (r) {
                if (!r.asiento || Object.keys(r.asiento).length === 0) {
                    sicToast('No se encontró información de asiento para este movimiento.', 'warning');
                    return;
                }
                poblarPanelAsiento(r.asiento, r.asientomovimiento || [], esNuevo);
            },
        });
    };

    const tabla = sicCrearTabla(document.getElementById('tablaCajaBancos'), {
        data: [],
        columns: columns,
        layout: 'fitData',
        renderHorizontal: 'virtual',
        paginationSize: Number($('#rcbPageSize').val()) || 100,
        paginationSizeSelector: false,
    });

    if (tabla) {
        tabla.on('dataLoaded', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('dataFiltered', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('pageLoaded', function () { setTimeout(actualizarInfo, 0); });
        tabla.on('rowClick', function (e, row) {
            $('#tablaCajaBancos .tabulator-row.sic-row-selected').removeClass('sic-row-selected');
            row.getElement().classList.add('sic-row-selected');

            const d = row.getData() || {};
            const codAsientoStr = String(d.COD_ASIENTO_DOC || '').trim();
            const operacionId = String(d.COD_OPERACION || '').trim();
            const listaAsientos = codAsientoStr ? codAsientoStr.split(',').map((s) => s.trim()).filter(Boolean) : [];

            if (listaAsientos.length > 1) {
                $('#rcbPanelAsiento').addClass('d-none');
                const $tb = $('#rcbTablaMultiAsientos tbody').empty();
                listaAsientos.forEach((asiento) => {
                    $tb.append(`
                        <tr>
                            <td class="fw-semibold">${esc(asiento)}</td>
                            <td class="text-center">
                                <button type="button" class="sic-btn sic-btn-primary btn-sm rcb-ver-asiento-multi"
                                        data-asiento="${esc(asiento)}" data-operacion="${esc(operacionId)}">
                                    <i class="ri-eye-line"></i> Ver Asiento
                                </button>
                            </td>
                        </tr>
                    `);
                });
                $('#rcbMultiAsientosWrap').removeClass('d-none');
                document.getElementById('rcbMultiAsientosWrap').scrollIntoView({ behavior: 'smooth', block: 'start' });
            } else {
                cargarAsiento(listaAsientos[0] || '', operacionId);
            }
        });
    }
    actualizarInfo();

    $root.on('click', '.rcb-ver-asiento-multi', function () {
        cargarAsiento($(this).data('asiento'), $(this).data('operacion'));
    });

    $('#btnCerrarMultiAsientos').on('click', function () {
        $('#rcbMultiAsientosWrap').addClass('d-none');
    });

    $('#btnRcbCancelarAsiento').on('click', function () {
        $('#rcbPanelAsiento').addClass('d-none');
        $('#tablaCajaBancos .tabulator-row.sic-row-selected').removeClass('sic-row-selected');
    });

    $('#rcb_fecha_asiento').on('change', function () {
        const fecha = $(this).val();
        if (!fecha) return;
        sicAjaxPost('/ajax-periodo-tipo-cambio-caja-bancos', {
            _token: $('#token').val(),
            fecha: fecha,
        }, {
            mensaje: 'Actualizando periodo y tipo de cambio...',
            onSuccess: function (r) {
                if (r.anio) $('#rcb_anio_asiento').val(r.anio).trigger('change.select2');
                if (r.periodos) {
                    const $p = $('#rcb_periodo_asiento').empty();
                    $.each(r.periodos, (val, text) => $p.append(new Option(text, val, false, false)));
                    if (r.periodo) $p.val(r.periodo);
                    $p.trigger('change.select2');
                }
                if (r.tipoCambio !== undefined) {
                    $('#rcb_tipo_cambio_asiento').val(Number(r.tipoCambio || 0).toFixed(4));
                }
            },
        });
    });

    $('#rcb_porcentaje_detraccion').on('input change', function () {
        const pct = Number($(this).val()) || 0;
        const tot = Number(String($('#rcb_total_xml').val() || '0').replace(/,/g, '')) || 0;
        $('#rcb_total_detraccion_asiento').val(((tot * pct) / 100).toFixed(2));
    });

    const recolectarCabecera = () => {
        const c = Object.assign({}, cabeceraActual || {});
        c.COD_PERIODO = $('#rcb_periodo_asiento').val() || c.COD_PERIODO || '';
        c.COD_CATEGORIA_MONEDA = $('#rcb_moneda_asiento').val() || c.COD_CATEGORIA_MONEDA || '';
        c.TXT_CATEGORIA_MONEDA = $('#rcb_moneda_asiento option:selected').text() || c.TXT_CATEGORIA_MONEDA || '';
        c.CAN_TIPO_CAMBIO = Number($('#rcb_tipo_cambio_asiento').val()) || 0;
        c.COD_EMPR_CLI = $('#rcb_empresa_asiento').val() || c.COD_EMPR_CLI || '';
        c.TXT_EMPR_CLI = $('#rcb_empresa_asiento option:selected').text() || c.TXT_EMPR_CLI || '';
        c.COD_CATEGORIA_TIPO_ASIENTO = $('#rcb_tipo_asiento').val() || c.COD_CATEGORIA_TIPO_ASIENTO || '';
        c.TXT_CATEGORIA_TIPO_ASIENTO = $('#rcb_tipo_asiento option:selected').text() || c.TXT_CATEGORIA_TIPO_ASIENTO || '';
        c.FEC_ASIENTO = $('#rcb_fecha_asiento').val() || c.FEC_ASIENTO || '';
        c.COD_CATEGORIA_TIPO_DOCUMENTO = $('#rcb_tipo_documento_asiento').val() || c.COD_CATEGORIA_TIPO_DOCUMENTO || '';
        c.TXT_CATEGORIA_TIPO_DOCUMENTO = $('#rcb_tipo_documento_asiento option:selected').text() || c.TXT_CATEGORIA_TIPO_DOCUMENTO || '';
        c.NRO_SERIE = $('#rcb_serie_asiento').val() || '';
        c.NRO_DOC = $('#rcb_numero_asiento').val() || '';
        c.COD_CATEGORIA_TIPO_DOCUMENTO_REF = $('#rcb_tipo_documento_ref').val() || '';
        c.TXT_CATEGORIA_TIPO_DOCUMENTO_REF = $('#rcb_tipo_documento_ref').val() ? ($('#rcb_tipo_documento_ref option:selected').text() || '') : '';
        c.NRO_SERIE_REF = $('#rcb_serie_ref_asiento').val() || '';
        c.NRO_DOC_REF = $('#rcb_numero_ref_asiento').val() || '';
        c.TXT_GLOSA = $('#rcb_glosa_asiento').val() || '';
        c.COD_CATEGORIA_TIPO_DETRACCION = $('#rcb_tipo_descuento_asiento').val() || '';
        c.NRO_DETRACCION = $('#rcb_const_detraccion_asiento').val() || '';
        c.FEC_DETRACCION = $('#rcb_fecha_detraccion_asiento').val() || '1901-01-01';
        c.CAN_DESCUENTO_DETRACCION = Number($('#rcb_porcentaje_detraccion').val()) || 0;
        c.CAN_TOTAL_DETRACCION = Number($('#rcb_total_detraccion_asiento').val()) || 0;
        return c;
    };

    const ejecutarAccionAsiento = (operacion, titulo, texto, btn) => {
        recalcularTotalesDetalle();
        const cab = recolectarCabecera();
        sicConfirmar({ title: titulo, text: texto, confirmText: 'Sí, continuar' }, function () {
            sicAjaxPost('/ajax-guardar-asiento-caja-bancos', {
                _token: $('#token').val(),
                idopcion: $('#idopcion').val(),
                operacion: operacion,
                cabecera: JSON.stringify(cab),
                detalle: JSON.stringify(detalleActual),
            }, {
                mensaje: 'Procesando asiento...',
                btn: btn,
                onSuccess: function (r) {
                    sicToast(r.message || 'Operación completada.', 'success');
                    $('#rcbPanelAsiento').addClass('d-none');
                    $('#btnBuscarCajaBancos').trigger('click');
                },
            });
        });
    };

    $('#btnRcbGuardarAsiento').on('click', function () {
        const op = $('#rcbOperacionAsiento').val() || 'modificar';
        ejecutarAccionAsiento(op, 'Guardar Asiento', '¿Desea guardar los cambios del asiento?', this);
    });

    $('#btnRcbAnularAsiento').on('click', function () {
        ejecutarAccionAsiento('anular', 'Anular Asiento', '¿Está seguro de anular este asiento?', this);
    });

    $('#btnRcbEliminarAsiento').on('click', function () {
        ejecutarAccionAsiento('eliminar', 'Eliminar Asiento', '¿Está seguro de eliminar este asiento?', this);
    });

    const aplicarFiltro = () => {
        if (!tabla) return;
        const q = ($('#filtroCajaBancos').val() || '').trim().toLowerCase();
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

    $('#filtroCajaBancos').on('input search', aplicarFiltro);

    $('#rcbPageSize').on('change', function () {
        if (!tabla) return;
        tabla.setPageSize(Number($(this).val()) || 100);
        actualizarInfo();
    });

    const recargarCajasBancos = () => {
        sicAjaxPost('/cargar-caja-banco-centro', {
            _token: $('#token').val(),
            centro: $('#centro').val() || '',
            tipo: $('input[name="tipo"]:checked').val() || 'opt_caja',
        }, {
            mensaje: 'Cargando cajas / bancos...',
            onSuccess: function (r) {
                const opciones = r.options || {};
                const $caja = $('#caja');
                $caja.empty();
                $.each(opciones, function (val, text) {
                    const esTodos = val === 'TODOS';
                    $caja.append(new Option(text, val, esTodos, esTodos));
                });
                $caja.val('TODOS').trigger('change');
            },
        });
    };

    $('#centro').on('change', recargarCajasBancos);
    $('input[name="tipo"]').on('change', recargarCajasBancos);

    $('#btnBuscarCajaBancos').on('click', function () {
        const $form = $('#formFiltroCajaBancos');
        if (!sicValidarForm($form)) return;
        $('#rcbPanelAsiento').addClass('d-none');
        $('#rcbMultiAsientosWrap').addClass('d-none');

        sicAjaxPost('/ajax-reporte-caja-bancos', {
            _token: $('#token').val(),
            idopcion: $('#idopcion').val(),
            startDate: $('#startDate').val(),
            endDate: $('#endDate').val(),
            tipo: $('input[name="tipo"]:checked').val() || 'opt_caja',
            centro: $('#centro').val() || '',
            caja: $('#caja').val() || '',
        }, {
            mensaje: 'Consultando movimientos de caja / bancos...',
            btn: this,
            onSuccess: function (r) {
                const datos = r.data || [];
                tabla.replaceData(datos);
                aplicarFiltro();
                setTimeout(actualizarInfo, 50);
                sicToast('Consulta completada (' + datos.length.toLocaleString('en-US') + ' registros).', 'success');
            },
        });
    });

    $('#btnDescargarExcelCb').on('click', function () {
        const $form = $('#formFiltroCajaBancos');
        if (!sicValidarForm($form)) return;
        $form.trigger('submit');
        sicToast('Generando Excel, la descarga iniciará en unos segundos...', 'info');
    });
});
