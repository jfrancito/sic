$(document).ready(function () {
    if ($("#ventasTable").length) {
        let table = $('#ventasTable').DataTable({
            responsive: true,
            autoWidth: false,
            order: [[0, 'desc']],
            language: window.dtSpanish
        });

        $('#filterTipo').on('change', function () {
            table.column(1).search(this.value).draw();
        });

        $('#filterEstado').on('change', function () {
            table.column(3).search(this.value).draw();
        });

        $('#filterDesde, #filterHasta').on('change', function () {
            table.draw();
        });

        // Aplicar filtros al cargar si ya tienen valor (por defecto hoy)
        if ($('#filterDesde').val() || $('#filterHasta').val()) {
            table.draw();
        }
    }

    // Modal para ver notas asociadas
    $(document).on('click', '.btn-ver-notas', function () {
        let id = $(this).data('id');
        let nro = $(this).data('numero');

        $('#modalNotasAsociadas').modal('show');
        $('#modalNotasLabel').text('Notas asociadas a ' + nro);
        $('#bodyNotasAsociadas').html('<div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div></div>');

        $.get(window.urlNotasAsociadas, { venta_id: id }, function (res) {
            if (res.success && res.notas.length > 0) {
                let html = '<div class="table-responsive"><table class="table table-sm align-middle">';
                html += '<thead class="bg-light"><tr><th>Documento</th><th>Tipo</th><th>Fecha</th><th>Monto</th><th>Estado</th><th class="text-center">Docs</th></tr></thead>';
                html += '<tbody>';
                res.notas.forEach(n => {
                    let badgeClass = n.estado === 'ACEPTADO' ? 'bg-success' : (n.estado === 'RECHAZADO' ? 'bg-danger' : 'bg-warning text-dark');
                    html += `<tr>
                        <td class="fw-bold">${n.numero}</td>
                        <td><small>${n.tipo}</small></td>
                        <td>${n.fecha}</td>
                        <td class="fw-bold text-dark text-nowrap">${n.simbolo_moneda || 'S/'} ${n.monto_original || n.monto}</td>
                        <td><span class="badge ${badgeClass} fs-10">${n.estado}</span></td>
                        <td class="text-center">
                            ${n.xml ? `<a href="${n.xml}" target="_blank" class="text-primary me-2" title="Descargar XML"><i class="ri-file-code-line fs-18"></i></a>` : ''}
                            ${n.cdr ? `<a href="${n.cdr}" target="_blank" class="text-success" title="Descargar CDR"><i class="ri-checkbox-circle-line fs-18"></i></a>` : ''}
                        </td>
                    </tr>`;
                });
                html += '</tbody></table></div>';
                $('#bodyNotasAsociadas').html(html);
            } else {
                $('#bodyNotasAsociadas').html('<div class="alert alert-info border-0 mb-0">No se encontraron notas asociadas.</div>');
            }
        });
    });
});

function resetFilters() {
    $('#filterTipo').val('').trigger('change');
    $('#filterEstado').val('').trigger('change');

    let hoy = new Date();
    let yyyy = hoy.getFullYear();
    let mm = String(hoy.getMonth() + 1).padStart(2, '0');
    let dd = String(hoy.getDate()).padStart(2, '0');
    let fechaHoy = `${yyyy}-${mm}-${dd}`;

    $('#filterDesde').val(fechaHoy);
    $('#filterHasta').val(fechaHoy);
    if (typeof $.fn.DataTable !== 'undefined' && $("#ventasTable").length) {
        let table = $('#ventasTable').DataTable();
        table.search('');
        table.columns().search('');
        table.draw();
    }
}

function verDetalle(id) {
    $('#modalDetalleVenta').modal('show');
    $('#modalBody').html('<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><p class="mt-2 text-secondary">Cargando...</p></div>');

    $.get(window.urlVentaDetalles, { id: id }, function (res) {
        if (res.success) {
            const v = res.venta;
            const nroDoc = v.serie + '-' + String(v.correlativo).padStart(8, '0');
            const tipoDoc = v.tipo_comprobante == '01' ? 'FACTURA' : v.tipo_comprobante == '03' ? 'BOLETA' : v.tipo_comprobante == '07' ? 'NOTA DE CRÉDITO' : 'NOTA DE DÉBITO';

            let estadoBadge = '';
            if (v.estado_sunat === 'ACEPTADO') {
                estadoBadge = '<span class="badge bg-success px-3 py-2" style="font-size:13px;"><i class="ri-check-line me-1"></i>ACEPTADO</span>';
            } else if (v.estado_sunat === 'ANULADO') {
                estadoBadge = '<span class="badge bg-dark px-3 py-2" style="font-size:13px;"><i class="ri-forbid-line me-1"></i>ANULADO</span>';
            } else if (v.estado_sunat === 'RECHAZADO') {
                estadoBadge = '<span class="badge bg-danger px-3 py-2" style="font-size:13px;"><i class="ri-close-line me-1"></i>RECHAZADO</span>';
            } else if (v.estado_sunat === 'BAJA_EN_PROCESO') {
                estadoBadge = '<span class="badge bg-info px-3 py-2" style="font-size:13px;"><i class="ri-history-line me-1"></i>EN PROCESO</span>';
            } else {
                estadoBadge = '<span class="badge bg-warning text-dark px-3 py-2" style="font-size:13px;">' + v.estado_sunat + '</span>';
            }

            let colorTitulo = v.tipo_comprobante == '01' ? '#4de1ff' : v.tipo_comprobante == '03' ? '#ffca28' : '#fff';

            $('#modalTitle').html('<span style="color: ' + colorTitulo + '">' + tipoDoc + '</span> ELECTRÓNICA');
            $('#modalSubtitle').html('<span style="font-size:15px; font-weight:600; opacity: 0.9;">' + nroDoc + '</span>');

            let html = `
                <div style="padding: 24px 28px 0;">
                    <div class="row g-3 mb-4">
                        <div class="col-md-7">
                            <div style="background: #f0f4fa; border-radius: 10px; padding: 18px 20px; height: 100%; border: 1px solid #dce3ed;">
                                <div style="font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: #4a6fa5; font-weight: 700; margin-bottom: 10px;">
                                    <i class="ri-user-3-line me-1"></i> Datos del Cliente
                                </div>
                                <div style="font-size: 17px; font-weight: 700; color: #1a1a2e; margin-bottom: 6px;">
                                    ${v.cliente ? v.cliente.razon_social : 'CLIENTE VARIOS'}
                                </div>
                                <div style="font-size: 14px; color: #3d5a80; font-weight: 500;">
                                    ${v.cliente ? (v.cliente.tipo_documento == '6' ? 'RUC' : 'DNI') + ': <strong>' + v.cliente.numero_documento + '</strong>' : '-'}
                                </div>
                                ${v.cliente && v.cliente.direccion ? '<div style="font-size: 13px; color: #6b7b8d; margin-top: 6px;">📍 ' + v.cliente.direccion + '</div>' : ''}
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div style="background: #f0f4fa; border-radius: 10px; padding: 18px 20px; height: 100%; border: 1px solid #dce3ed;">
                                <div style="font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: #4a6fa5; font-weight: 700; margin-bottom: 10px;">
                                    <i class="ri-file-text-line me-1"></i> Información
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span style="font-size: 13px; color: #3d5a80; font-weight: 500;">Estado</span>
                                    ${estadoBadge}
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span style="font-size: 13px; color: #3d5a80;">Fecha</span>
                                    <span style="font-size: 14px; font-weight: 600; color: #1a1a2e;">${v.fecha_emision.split('-').reverse().join('-')}</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span style="font-size: 13px; color: #3d5a80;">Moneda</span>
                                    <span style="font-size: 14px; font-weight: 600; color: #1a1a2e;">${v.moneda === 'PEN' ? 'Soles (PEN)' : 'Dólares (USD)'}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="padding: 0 28px;">
                    <table class="table mb-0" style="font-size: 14px;">
                        <thead>
                            <tr style="background: #1a3b6e; color: #fff;">
                                <th style="padding: 12px 14px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600; border: 0;" class="text-center" width="8%">Cant.</th>
                                <th style="padding: 12px 14px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600; border: 0;">Descripción</th>
                                <th style="padding: 12px 14px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600; border: 0;" class="text-end" width="18%">P. Unit</th>
                                <th style="padding: 12px 14px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600; border: 0;" class="text-end" width="15%">IGV</th>
                                <th style="padding: 12px 14px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600; border: 0;" class="text-end" width="18%">Importe</th>
                            </tr>
                        </thead>
                        <tbody>`;

            const simbolo = v.simbolo_moneda || 'S/';
            res.detalles.forEach((d, i) => {
                const bg = i % 2 === 0 ? '#fff' : '#f5f7fb';
                html += `
                    <tr style="background: ${bg};">
                        <td style="padding: 11px 14px; border-bottom: 1px solid #e5eaf0; font-size: 14px;" class="text-center">${parseFloat(d.cantidad).toFixed(0)}</td>
                        <td style="padding: 11px 14px; border-bottom: 1px solid #e5eaf0; font-weight: 600; font-size: 14px; color: #1a1a2e;">${d.producto ? d.producto.descripcion : d.producto_id}</td>
                        <td style="padding: 11px 14px; border-bottom: 1px solid #e5eaf0; font-size: 14px;" class="text-end">${simbolo} ${parseFloat(d.precio_unitario_original || d.precio_unitario).toFixed(2)}</td>
                        <td style="padding: 11px 14px; border-bottom: 1px solid #e5eaf0; font-size: 14px;" class="text-end">${simbolo} ${parseFloat(d.igv_original || d.igv).toFixed(2)}</td>
                        <td style="padding: 11px 14px; border-bottom: 1px solid #e5eaf0; font-weight: 700; font-size: 14px; color: #1a1a2e;" class="text-end">${simbolo} ${parseFloat(d.total_original || d.total).toFixed(2)}</td>
                    </tr>`;

            });

            html += `
                        </tbody>
                    </table>
                </div>

                <div style="background: linear-gradient(135deg, #e8eef6 0%, #dce5f1 100%); padding: 22px 28px; margin-top: 0;">
                    <div class="d-flex justify-content-end">
                        <div style="width: 300px;">
                            <div class="d-flex justify-content-between mb-2" style="font-size: 14px; color: #3d5a80;">
                                <span>Op. Gravadas</span>
                                <span style="font-weight: 600;">${simbolo} ${parseFloat(v.ope_gravadas_original || v.ope_gravadas).toFixed(2)}</span>
                            </div>
                            ${parseFloat(v.ope_exoneradas_original || v.ope_exoneradas) > 0 ? `<div class="d-flex justify-content-between mb-2" style="font-size: 14px; color: #3d5a80;"><span>Op. Exoneradas</span><span style="font-weight: 600;">${simbolo} ${parseFloat(v.ope_exoneradas_original || v.ope_exoneradas).toFixed(2)}</span></div>` : ''}
                            <div class="d-flex justify-content-between mb-3" style="font-size: 14px; color: #3d5a80;">
                                <span>I.G.V. (18%)</span>
                                <span style="font-weight: 600;">${simbolo} ${parseFloat(v.igv_original || v.igv).toFixed(2)}</span>
                            </div>
                            <div class="d-flex justify-content-between pt-3" style="border-top: 3px solid #1a3b6e; font-size: 20px; font-weight: 800; color: #1a3b6e;">
                                <span>TOTAL</span>
                                <span>${simbolo} ${parseFloat(v.moneda == 'USD' ? v.total_moneda_original : v.total).toFixed(2)}</span>
                            </div>
                        </div>

                    </div>
                </div>
                ${v.mensaje_sunat ? '<div style="padding: 16px 28px 18px; border-top: 1px solid #dce3ed; background: #fafbfc;"><div style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; color: #4a6fa5; font-weight: 700; margin-bottom: 6px;"><i class="ri-government-line me-1"></i> Respuesta SUNAT</div><div style="font-size: 13px; color: #6b7b8d; line-height: 1.5;">' + v.mensaje_sunat + '</div></div>' : ''}
            `;

            $('#modalBody').html(html);
        } else {
            $('#modalBody').html('<div class="alert alert-danger m-4">Error al cargar el detalle.</div>');
        }
    });
}

function anularComprobante(id) {
    Swal.fire({
        title: 'Comunicación de Baja',
        html: `
            <p class="text-start mb-3">Se enviará una <strong>Comunicación de Baja</strong> a SUNAT para anular este comprobante.</p>
            <div class="mb-3 text-start">
                <label class="form-label fw-bold">Motivo de anulación <span class="text-danger">*</span></label>
                <input type="text" id="swal-motivo" class="form-control" placeholder="Ej: Error en el monto, Documento duplicado..." value="ANULACION DE COMPROBANTE">
            </div>
            <div class="alert alert-warning text-start mb-0" style="font-size: 13px;">
                <i class="ri-error-warning-line"></i> Esta acción es <strong>irreversible</strong>. El comprobante quedará como ANULADO ante SUNAT.
            </div>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: '<i class="ri-delete-bin-line"></i> Sí, Anular en SUNAT',
        cancelButtonText: 'Cancelar',
        showLoaderOnConfirm: true,
        preConfirm: () => {
            const motivo = document.getElementById('swal-motivo').value;
            if (!motivo || motivo.trim() === '') {
                Swal.showValidationMessage('Debes ingresar un motivo de anulación');
                return false;
            }
            return $.ajax({
                url: window.urlVentaAnular,
                type: 'POST',
                data: {
                    _token: window.csrfToken,
                    venta_id: id,
                    motivo: motivo
                },
                dataType: 'json'
            }).then(res => {
                return res;
            }).catch(err => {
                Swal.showValidationMessage('Error de conexión con el servidor.');
            });
        },
        allowOutsideClick: () => !Swal.isLoading()
    }).then((result) => {
        if (result.isConfirmed && result.value) {
            const res = result.value;
            if (res.success) {
                Swal.fire({
                    icon: 'success',
                    title: '¡Comprobante Anulado!',
                    text: res.message,
                    confirmButtonText: 'Aceptar'
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Rechazado / Error',
                    text: res.message,
                    confirmButtonText: 'Aceptar'
                });
            }
        }
    });
}

function consultarTicket(id) {
    Swal.fire({
        title: 'Consultando SUNAT',
        text: 'Estamos verificando el estado del ticket de baja...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
            $.ajax({
                url: window.urlConsultarTicket,
                type: 'POST',
                data: {
                    _token: window.csrfToken,
                    venta_id: id
                },
                dataType: 'json',
                success: function (res) {
                    if (res.success) {
                        Swal.fire('¡Éxito!', res.message, 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Aún en Proceso', res.message, 'info');
                    }
                },
                error: function () {
                    Swal.fire('Error', 'No se pudo conectar con el servidor.', 'error');
                }
            });
        }
    });
}
