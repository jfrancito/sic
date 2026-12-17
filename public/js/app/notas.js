/**
 * notas.js - Módulo compartido para Notas de Crédito (07) y Notas de Débito (08)
 * La variable global `tipoNota` (definida en la vista) determina el tipo de documento.
 * La variable global `appBaseUrl` (definida en la vista) es la URL base del sistema.
 */

let itemsNota = [];

$(document).ready(function () {

    let esNC = (tipoNota === '07');
    let nombreDoc = esNC ? 'Nota de Crédito' : 'Nota de Débito';
    let emitirUrl = esNC ? '/nota-credito/emitir' : '/nota-debito/emitir';

    // ------------- 1. AUTOCOMPLETE COMPROBANTE DE REFERENCIA -------------
    let refTimer;
    $('#buscar_comprobante_ref').on('keyup', function () {
        let q = $(this).val();
        let $resList = $('#ref_results');

        clearTimeout(refTimer);
        if (q.length < 3) {
            $resList.addClass('d-none');
            return;
        }

        refTimer = setTimeout(function () {
            let apiUrl = esNC ? "/api/nota-credito/buscar-comprobante" : "/api/nota-debito/buscar-comprobante";
            $.get(appBaseUrl + apiUrl, { q: q }, function (data) {
                $resList.empty();
                if (data.length > 0) {
                    data.forEach(item => {
                        let textTipo = (item.tipo_comprobante == '01') ? 'FACTURA' : 'BOLETA';
                        let nroDoc = item.serie + '-' + String(item.correlativo).padStart(8, '0');
                        $resList.append(`
                            <a href="javascript:void(0);" class="list-group-item list-group-item-action item-ref"
                                data-id="${item.id}" 
                                data-tipo="${item.tipo_comprobante}" 
                                data-tipotexto="${textTipo}"
                                data-serie="${item.serie}" 
                                data-correlativo="${item.correlativo}"
                                data-total="${item.total}"
                                data-cliente="${item.cliente ? item.cliente.razon_social : 'N/A'}">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-primary">${nroDoc}</span>
                                    <span class="badge bg-light text-dark border">${item.fecha_emision}</span>
                                </div>
                                <div class="small text-muted">${item.cliente ? item.cliente.razon_social : 'CLIENTE VARIOS'}</div>
                                <div class="small fw-bold">${item.simbolo_moneda || 'S/'} ${parseFloat(item.total_moneda_original || item.total).toFixed(2)}</div>
                            </a>
                        `);
                    });
                    $resList.removeClass('d-none');
                } else {
                    $resList.html('<div class="list-group-item text-muted small py-2">No se encontraron comprobantes aceptados</div>').removeClass('d-none');
                }
            });
        }, 350);
    });

    let currentSeriesData = []; // Store correlativos

    // Función para abstraer la carga de series
    function cargarSeriesDisponibles(tipoComprobante) {
        let prefijo = (tipoComprobante == '01') ? 'F' : 'B';
        let apiUrl = esNC ? "/api/nota-credito/obtener-serie" : "/api/nota-debito/obtener-serie";
        let $serieSelect = $('#serie_nota');
        let $correlativoInput = $('#correlativo_nota');

        $serieSelect.empty().append('<option value="" disabled selected>Cargando series...</option>').prop('disabled', true);
        $correlativoInput.val('Cargando...');
        currentSeriesData = [];

        $.get(appBaseUrl + apiUrl, { prefijo: prefijo }, function (res) {
            $serieSelect.empty();
            if (res.success && res.series && res.series.length > 0) {
                currentSeriesData = res.series;
                res.series.forEach((s, idx) => {
                    let selected = idx === 0 ? 'selected' : '';
                    $serieSelect.append(`<option value="${s.serie}" ${selected}>${s.serie}</option>`);
                });
                $serieSelect.prop('disabled', false);
                $serieSelect.trigger('change');
            } else {
                $serieSelect.append('<option value="" disabled selected>SIN SERIE DISPONIBLE</option>');
                $correlativoInput.val('-');
                Swal.fire('Atención', `No tiene una serie activa para Notas de ${esNC ? 'Crédito' : 'Débito'} que empiece con la letra '${prefijo}'. Modifique sus series.`, 'warning');
            }
        });
    }

    // Selección de comprobante
    $(document).on('click', '.item-ref', function () {
        let id = $(this).data('id');
        let tipoComprobante = $(this).data('tipo');
        let nro = $(this).data('serie') + '-' + String($(this).data('correlativo')).padStart(8, '0');

        $('#comprobante_ref_id').val(id);
        $('#buscar_comprobante_ref').val(nro);
        $('#ref_tipo').val($(this).data('tipotexto') + ' ' + nro);
        $('#ref_cliente').val($(this).data('cliente'));
        $('#ref_results').addClass('d-none');

        // Limpiar items previos si cambia la referencia
        itemsNota = [];
        renderTableNC();

        cargarSeriesDisponibles(tipoComprobante);
    });

    // Cargar la serie automáticamente si el formulario ya viene pre-cargado (viene desde Venta -> Nueva Nota)
    let refTipoCarga = $('#ref_tipo').val();
    if (refTipoCarga && refTipoCarga.trim() !== '') {
        let tipoOnLoad = refTipoCarga.includes('FACTURA') ? '01' : (refTipoCarga.includes('BOLETA') ? '03' : null);
        if (tipoOnLoad) {
            cargarSeriesDisponibles(tipoOnLoad);
        }
    }

    $('#serie_nota').on('change', function () {
        let val = $(this).val();
        let serieObj = currentSeriesData.find(s => s.serie === val);
        if (serieObj) {
            $('#correlativo_nota').val(serieObj.correlativo);
        }
    });

    // Cerrar resultados al hacer clic fuera
    $(document).on('click', function (e) {
        if (!$(e.target).closest("#buscar_comprobante_ref, #ref_results").length) {
            $("#ref_results").addClass('d-none');
        }
    });

    // 2. Cargar ítems desde el comprobante original
    $('#btnCargarItems').on('click', function () {
        let refId = $('#comprobante_ref_id').val();
        if (!refId) {
            Swal.fire('Atención', 'Primero seleccione un comprobante de referencia.', 'warning');
            return;
        }

        // Determinar la URL según tipo
        let urlDetalles = esNC ? '/api/nota-credito/detalles' : '/api/nota-debito/detalles';

        $.get(appBaseUrl + urlDetalles, { venta_id: refId }, function (res) {
            if (res.success && res.detalles && res.detalles.length > 0) {
                // ... (items loading code)
                itemsNota = [];
                res.detalles.forEach(det => {
                    let isUSD = (res.venta && res.venta.moneda === 'USD');
                    let precioUnit = parseFloat(isUSD ? det.precio_unitario_original : det.precio_unitario);
                    let valorUnit = isUSD ? (precioUnit / 1.18) : parseFloat(det.valor_unitario);
                    let cant = parseFloat(det.cantidad);
                    let igv = isUSD ? (cant * valorUnit * 0.18) : parseFloat(det.igv);
                    let importe = isUSD ? (cant * precioUnit) : parseFloat(det.total);
                    let tipoAfecta = det.tipo_afectacion || '10';
                    let esItemGratuito = ['11','12','13','14','15','16','17','21','31','32','33','34','35','36'].includes(tipoAfecta);

                    itemsNota.push({
                        producto_id: det.producto_id,
                        descripcion: det.descripcion || ('Producto ' + det.producto_id),
                        cantidad: cant,
                        precio_unitario: esItemGratuito ? 0 : precioUnit,
                        precio_referencial: esItemGratuito ? precioUnit : 0,
                        valor_unitario: esItemGratuito ? 0 : valorUnit,
                        igv: esItemGratuito ? 0 : igv,
                        importe: esItemGratuito ? 0 : importe,
                        tipo_afectacion: tipoAfecta,
                        simbolo: res.simbolo_moneda || 'S/'
                    });
                });
                renderTableNC();
                Swal.fire({
                    toast: true, position: 'top-end', icon: 'success',
                    title: res.detalles.length + ' ítems cargados del comprobante original.',
                    showConfirmButton: false, timer: 2000
                });
            } else {
                let msg = res.message || 'No se encontraron items en el comprobante seleccionado.';
                let icono = res.message ? 'error' : 'info';
                Swal.fire(res.success ? 'Sin datos' : 'Atención', msg, icono);
            }
        });
    });

    // 3. Render table de items
    function renderTableNC() {
        let html = '';
        let totalGravadas = 0, totalExoneradas = 0, totalInafectas = 0, totalGratuitas = 0, totalIGV = 0, totalGeneral = 0;

        if (itemsNota.length === 0) {
            let icon = esNC ? 'assignment_return' : 'trending_up';
            $('#tablaDetallesNC tbody').html('<tr id="rowEmptyNC"><td colspan="6" class="text-center text-muted py-4"><i class="material-symbols-outlined fs-40 d-block mb-2 text-secondary">' + icon + '</i>Sin items cargados</td></tr>');
        } else {
            let motivo = $('#motivo_codigo').val();
            // Deshabilitar campos SOLO si es Nota de Crédito y es anulación total (01) o devolución total (06)
            let readonly = (esNC && (motivo === '01' || motivo === '06')) ? 'readonly' : '';

            itemsNota.forEach((item, index) => {
                let simbolo = item.simbolo || 'S/';
                let esItemGratuito = ['11', '12', '13', '14', '15', '16', '17', '21', '31', '32', '33', '34', '35', '36'].includes(item.tipo_afectacion);
                let badgeGratuito = esItemGratuito ? '<span class="badge bg-success small d-block" style="font-size:10px;">GRATUITO</span>' : '';
                let precioMostrar = esItemGratuito ? (item.precio_referencial || 0) : item.precio_unitario;

                html += `<tr>
                    <td class="text-center">
                        <input type="number" class="form-control form-control-sm text-center fw-bold nc-cant" data-index="${index}" value="${item.cantidad}" min="0.01" step="0.01" style="width:70px;" ${readonly}>
                    </td>
                    <td>
                        <div class="fw-bold">${item.descripcion}</div>
                        ${badgeGratuito}
                        <input type="hidden" class="nc-desc" data-index="${index}" value="${item.descripcion}">
                    </td>
                    <td class="text-end">
                        <div class="${esItemGratuito ? 'text-decoration-line-through text-muted small' : ''}">
                            <input type="number" class="form-control form-control-sm text-end nc-precio" data-index="${index}" value="${precioMostrar.toFixed(2)}" min="0.01" step="0.01" style="width:100px; display:inline-block;" ${readonly}>
                        </div>
                    </td>
                    <td class="text-end text-muted small">${simbolo} ${item.igv.toFixed(2)}</td>
                    <td>
                        <select class="form-select form-select-sm nc-impuesto" data-index="${index}" ${readonly} style="font-size: 10px; padding: 2px 4px;">
                            <option value="10" ${item.tipo_afectacion == '10' ? 'selected' : ''}>GRAVADO</option>
                            <option value="20" ${item.tipo_afectacion == '20' ? 'selected' : ''}>EXONERADO</option>
                            <option value="30" ${item.tipo_afectacion == '30' ? 'selected' : ''}>INAFECTO</option>
                            <option value="11" ${esItemGratuito ? 'selected' : ''}>GRATUITO</option>
                        </select>
                    </td>
                    <td class="text-end fw-bold text-dark">${simbolo} ${item.importe.toFixed(2)}</td>
                    <td class="text-center">
                        <div class="d-flex justify-content-center">
                            <button type="button" class="btn btn-sm btn-outline-primary p-1 me-1 edit-nc-item" data-index="${index}" title="Editar">
                                <i class="material-symbols-outlined fs-16">edit</i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger p-1 rmv-nc-item" data-index="${index}" title="Eliminar">
                                <i class="material-symbols-outlined fs-16">delete</i>
                            </button>
                        </div>
                    </td>
                </tr>`;

                if (esItemGratuito) {
                    totalGratuitas += (precioMostrar * item.cantidad);
                } else if (item.tipo_afectacion === '10') {
                    totalGravadas += (item.valor_unitario * item.cantidad);
                    totalIGV += item.igv;
                } else if (item.tipo_afectacion === '30' || item.tipo_afectacion === '21') {
                    totalInafectas += item.importe;
                } else {
                    totalExoneradas += item.importe;
                }
                totalGeneral += esItemGratuito ? 0 : item.importe;
            });
            $('#tablaDetallesNC tbody').html(html);
        }

        let mainSimbolo = itemsNota.length > 0 ? (itemsNota[0].simbolo || 'S/') : 'S/';
        $('.nc_simbolo').text(mainSimbolo);

        $('#nc_gravadas').text(totalGravadas.toFixed(2));
        $('#nc_exoneradas').text(totalExoneradas.toFixed(2));
        $('#nc_inafectas').text(totalInafectas.toFixed(2));
        $('#nc_igv').text(totalIGV.toFixed(2));
        $('#nc_total').text(totalGeneral.toFixed(2));
        
        if (totalGratuitas > 0) {
            $('#nc_gratuitas').text(totalGratuitas.toFixed(2));
            $('#row_nc_gratuitas').removeClass('d-none');
        } else {
            $('#row_nc_gratuitas').addClass('d-none');
        }
    }

    // 4. Eliminar item de la nota
    $(document).on('click', '.rmv-nc-item', function () {
        itemsNota.splice($(this).data('index'), 1);
        renderTableNC();
    });

    // 5. Actualizar cantidad, precio, impuesto o descripción
    $(document).on('change', '.nc-cant, .nc-precio, .nc-desc, .nc-impuesto', function () {
        let idx = $(this).data('index');
        let item = itemsNota[idx];

        if ($(this).hasClass('nc-desc')) {
            item.descripcion = $(this).val();
        } else if ($(this).hasClass('nc-cant')) {
            let nuevaCant = parseFloat($(this).val());
            if (nuevaCant <= 0 || isNaN(nuevaCant)) { nuevaCant = 1; $(this).val(1); }
            item.cantidad = nuevaCant;
        } else if ($(this).hasClass('nc-impuesto')) {
            item.tipo_afectacion = $(this).val();
            // Recalcular base unitaria según nuevo impuesto
            item.valor_unitario = item.tipo_afectacion === '10' ? item.precio_unitario / 1.18 : item.precio_unitario;
        } else {
            let nuevoPrecio = parseFloat($(this).val());
            if (nuevoPrecio <= 0 || isNaN(nuevoPrecio)) { nuevoPrecio = item.precio_unitario; $(this).val(nuevoPrecio.toFixed(2)); }
            item.precio_unitario = nuevoPrecio;
            // Calcular valor unitario (sin IGV)
            item.valor_unitario = item.tipo_afectacion === '10' ? nuevoPrecio / 1.18 : nuevoPrecio;
        }

        // Recalcular item
        let esItemGratuito = ['11', '12', '13', '14', '15', '16', '17', '21', '31', '32', '33', '34', '35', '36'].includes(item.tipo_afectacion);

        if (esItemGratuito) {
            // Si es gratuito, el precio que el usuario puso se vuelve referencial
            item.precio_referencial = item.precio_unitario || item.precio_referencial || 0;
            item.precio_unitario = 0;
            item.valor_unitario = 0;
            item.igv = 0;
            item.importe = 0;
        } else if (item.tipo_afectacion === '10') {
            item.igv = item.cantidad * item.valor_unitario * 0.18;
            item.importe = item.cantidad * item.precio_unitario;
        } else {
            item.igv = 0;
            item.importe = item.cantidad * item.valor_unitario;
        }
        renderTableNC();
    });

    $(document).on('click', '.edit-nc-item', function () {
        let row = $(this).closest('tr');
        row.find('.nc-cant').focus().select();
        
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 2000,
            timerProgressBar: true
        });
        Toast.fire({
            icon: 'info',
            title: 'Listo para modificar'
        });
    });

    // 5.1 Al cambiar el motivo, refrescar la tabla para habilitar/deshabilitar campos
    $('#motivo_codigo').on('change', function () {
        renderTableNC();
    });

    // 6. Emitir NC/ND
    $('#btnEmitirNC').on('click', function () {
        let refId = $('#comprobante_ref_id').val();
        let motivoCodigo = $('#motivo_codigo').val();
        let motivoDesc = $('#motivo_descripcion').val();
        let serieAsignada = $('#serie_nota').val();

        if (!refId) { Swal.fire('Atención', 'Seleccione un comprobante de referencia.', 'warning'); return; }
        if (!serieAsignada) { Swal.fire('Atención', 'Seleccione la serie para esta Nota.', 'warning'); return; }
        if (!motivoCodigo) { Swal.fire('Atención', 'Seleccione el motivo de la ' + nombreDoc + '.', 'warning'); return; }
        if (!motivoDesc || motivoDesc.trim().length < 3) { Swal.fire('Atención', 'Describa el motivo de la ' + nombreDoc + '.', 'warning'); return; }
        if (itemsNota.length === 0) { Swal.fire('Atención', 'Debe tener al menos un ítem en la nota.', 'warning'); return; }

            let totalStr = $('#nc_total').text();
            let simboloStr = itemsNota.length > 0 ? (itemsNota[0].simbolo || 'S/') : 'S/';
            Swal.fire({
                title: '¿Confirmar Emisión?',
                html: `Se emitirá una <strong>${nombreDoc}</strong> por <strong>${simboloStr} ${totalStr}</strong> a SUNAT.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, Emitir',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: esNC ? '#ffc107' : '#dc3545'
        }).then((result) => {
            if (!result.isConfirmed) return;

            // Mostrar loader global e inmediato
            Swal.showLoading();
            if (typeof window.abrircargando === 'function') {
                window.abrircargando('Firmando XML y enviando a SUNAT...');
            }

            let payload = {
                comprobante_ref_id: refId,
                serie_nota: serieAsignada,
                motivo_codigo: motivoCodigo,
                motivo_descripcion: motivoDesc,
                items: itemsNota
            };

            $.ajax({
                url: appBaseUrl + emitirUrl,
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                data: JSON.stringify(payload),
                contentType: "application/json",
                success: function (res) {
                    if (typeof window.cerrarcargando === 'function') window.cerrarcargando();
                    if (res.success) {
                        let downloadButtons = `
                            <div class="mt-3 p-3 rounded-3" style="background-color: #f8f9fa; border: 1px solid #e9ecef;">
                                <p class="mb-2 text-secondary small fw-bold text-uppercase">Accesos Rápidos:</p>
                                <div class="d-flex flex-wrap justify-content-center gap-2">
                                    <a href="${appBaseUrl}/venta/imprimir/${res.id_cifrado}/a4" target="_blank" class="btn btn-warning d-flex align-items-center gap-2 shadow-sm">
                                        <i class="material-symbols-outlined fs-20">description</i> A4
                                    </a>
                                    <a href="${appBaseUrl}/venta/imprimir/${res.id_cifrado}/ticket" target="_blank" class="btn btn-dark d-flex align-items-center gap-2 shadow-sm">
                                        <i class="material-symbols-outlined fs-20">receipt</i> TICKET
                                    </a>
                                    ${res.wa_url ? `
                                    <a href="${res.wa_url}" target="_blank" class="btn btn-success d-flex align-items-center gap-2 shadow-sm border-0" style="background-color: #25D366;">
                                        <i class="material-symbols-outlined fs-20">chat</i> WHATSAPP
                                    </a>` : ''}
                                    ${res.xml_url ? `
                                    <a href="${res.xml_url}" target="_blank" class="btn btn-primary d-flex align-items-center gap-2 shadow-sm">
                                        <i class="material-symbols-outlined fs-20">code</i> XML
                                    </a>` : ''}
                                    ${res.cdr_url ? `
                                    <a href="${res.cdr_url}" target="_blank" class="btn btn-success d-flex align-items-center gap-2 shadow-sm">
                                        <i class="material-symbols-outlined fs-20">task_alt</i> CDR
                                    </a>` : ''}
                                </div>
                            </div>
                        `;

                        Swal.fire({
                            title: '¡' + nombreDoc + ' Emitida!',
                            html: `<div class="text-start">${res.message}</div> ${downloadButtons}`,
                            icon: 'success',
                            confirmButtonText: 'Emitir Otra',
                            showCancelButton: true,
                            cancelButtonText: 'Cerrar',
                            width: '500px'
                        }).then((r) => {
                            if (r.isConfirmed) window.location.reload();
                        });
                        itemsNota = [];
                        renderTableNC();
                    } else {
                        Swal.fire('Rechazado / Error', res.message, 'error');
                    }
                },
                error: function (err) {
                    if (typeof window.cerrarcargando === 'function') window.cerrarcargando();
                    let msg = 'Error de comunicación con el servidor.';
                    if (err.responseJSON && err.responseJSON.message) msg = err.responseJSON.message;
                    Swal.fire('Error', msg, 'error');
                }
            });
        });
    });

    // Si ya viene un comprobante referenciado (desde la lista de ventas)
    if ($('#comprobante_ref_id').val()) {
        setTimeout(() => {
            $('#btnCargarItems').click();
        }, 500);
    }
});
