$(document).ready(function () {
    // ==================== EVENTOS DE ELIMINACIÓN (AL INICIO) ====================
    // Usamos delegación en $(document) para asegurar que funcione incluso si la tabla se redibuja
    $(document).on('click', '.btn-eliminar-boleta', function (e) {
        e.preventDefault();
        const id = $(this).data('id');
        
        if (!id) {
            console.error("No se encontró ID en el botón de eliminación");
            return;
        }

        Swal.fire({
            title: '¿Eliminar boleta?',
            text: "Esta boleta se quitará de la lista de pendientes y no será enviada a SUNAT.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: window.urlEliminarBoleta,
                    type: 'POST',
                    data: {
                        _token: window.csrfToken,
                        id: id
                    },
                    success: function (res) {
                        if (res.success) {
                            Swal.fire('¡Eliminado!', res.message, 'success').then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire('Error', res.message, 'error');
                        }
                    },
                    error: function (xhr) {
                        console.error("Error en AJAX:", xhr);
                        Swal.fire('Error', 'Error de conexión con el servidor.', 'error');
                    }
                });
            }
        });
    });

    // ==================== LIMPIAR TODAS LAS BOLETAS PENDIENTES ====================
    $('#btnLimpiarPendientes').on('click', function () {
        Swal.fire({
            title: '¿Limpiar toda la lista?',
            text: "Se eliminarán todas las boletas pendientes de envío. Esto te permitirá volver a subir el Excel sin dejar huecos en los correlativos.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, limpiar todo',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Limpiando...',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                $.ajax({
                    url: window.urlLimpiarPendientes,
                    type: 'POST',
                    data: { _token: window.csrfToken },
                    success: function (res) {
                        if (res.success) {
                            Swal.fire('¡Listo!', res.message, 'success').then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire('Error', res.message, 'error');
                        }
                    },
                    error: function () {
                        Swal.fire('Error', 'Error de conexión con el servidor.', 'error');
                    }
                });
            }
        });
    });

    // ==================== UPLOAD ZONE (Drag & Drop) ====================
    const uploadZone = $('#uploadZone');
    const fileInput = $('#archivoExcel');
    const btnProcesar = $('#btnProcesar');

    // Drag & Drop
    uploadZone.on('dragover', function (e) {
        e.preventDefault();
        $(this).addClass('dragover');
    });

    uploadZone.on('dragleave drop', function (e) {
        e.preventDefault();
        $(this).removeClass('dragover');
    });

    uploadZone.on('drop', function (e) {
        e.preventDefault();
        const files = e.originalEvent.dataTransfer.files;
        if (files.length > 0) {
            fileInput[0].files = files;
            actualizarZonaCarga(files[0]);
        }
    });

    // Al seleccionar archivo
    fileInput.on('change', function () {
        if (this.files.length > 0) {
            actualizarZonaCarga(this.files[0]);
        }
    });

    function actualizarZonaCarga(file) {
        const validExtensions = ['xlsx', 'xls'];
        const ext = file.name.split('.').pop().toLowerCase();

        if (!validExtensions.includes(ext)) {
            Swal.fire('Archivo no válido', 'Solo se permiten archivos .xlsx o .xls', 'error');
            fileInput.val('');
            return;
        }

        uploadZone.addClass('file-selected');
        $('#uploadIcon').text('check_circle');
        $('#uploadText').text(file.name);
        $('#uploadHint').text((file.size / 1024).toFixed(1) + ' KB — Clic para cambiar archivo');
        btnProcesar.prop('disabled', false);
    }

    // ==================== PROCESAR EXCEL ====================
    btnProcesar.on('click', function () {
        const file = fileInput[0].files[0];
        const serieSeleccionada = $('#serieAsignada').val();

        if (!serieSeleccionada) {
            Swal.fire('Atención', 'Seleccione la Serie a Asignar.', 'warning');
            return;
        }

        if (!file) {
            Swal.fire('Atención', 'Seleccione un archivo Excel primero.', 'warning');
            return;
        }

        Swal.fire({
            title: '¿Procesar Excel?',
            html: `Se leerá el archivo <strong>${file.name}</strong> y se crearán las boletas en el sistema.<br><small class="text-muted">Las boletas quedarán pendientes para enviar por Resumen Diario.</small>`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: '<i class="ri-upload-2-line me-1"></i> Procesar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#1a73e8',
        }).then((result) => {
            if (result.isConfirmed) {
                subirExcel(file);
            }
        });
    });

    function subirExcel(file) {
        const formData = new FormData();
        formData.append('archivo_excel', file);
        formData.append('serie_asignada', $('#serieAsignada').val());
        formData.append('_token', window.csrfToken);

        // Deshabilitar botón y mostrar loading
        btnProcesar.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span> Procesando...');

        $.ajax({
            url: window.urlProcesarExcel,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (res) {
                if (res.success) {
                    let html = `<div class="alert alert-success border-0 mb-0">
                        <i class="ri-check-double-line me-1"></i> ${res.message}
                    </div>`;

                    if (res.errores && res.errores.length > 0) {
                        html += `<div class="alert alert-warning border-0 mt-2 mb-0" style="max-height: 150px; overflow-y: auto; font-size: 12px;">
                            <strong>Advertencias:</strong><br>`;
                        res.errores.forEach(function (err) {
                            html += `• ${err}<br>`;
                        });
                        html += '</div>';
                    }

                    $('#resultadoProceso').html(html).removeClass('d-none');

                    // Recargar la página después de 2s para ver las boletas pendientes
                    setTimeout(function () {
                        window.location.reload();
                    }, 2500);
                } else {
                    let html = `<div class="alert alert-danger border-0 mb-0">
                        <i class="ri-error-warning-line me-1"></i> ${res.message}
                    </div>`;

                    if (res.errores && res.errores.length > 0) {
                        html += `<div class="alert alert-warning border-0 mt-2 mb-0" style="max-height: 150px; overflow-y: auto; font-size: 12px;">
                            <strong>Detalle de errores:</strong><br>`;
                        res.errores.forEach(function (err) {
                            html += `• ${err}<br>`;
                        });
                        html += '</div>';
                    }

                    $('#resultadoProceso').html(html).removeClass('d-none');
                    btnProcesar.prop('disabled', false).html('<i class="material-symbols-outlined">upload_file</i> Procesar Excel');
                }
            },
            error: function (xhr) {
                let msg = 'Error desconocido al procesar el archivo.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                Swal.fire('Error', msg, 'error');
                btnProcesar.prop('disabled', false).html('<i class="material-symbols-outlined">upload_file</i> Procesar Excel');
            }
        });
    }

    // ==================== ENVIAR RESUMEN DIARIO ====================
    $('#btnEnviarResumen').on('click', function () {
        const fechas = window.fechasPendientes || [];
        
        if (fechas.length === 0) {
            Swal.fire('Atención', 'No se encontraron fechas válidas en las boletas pendientes.', 'warning');
            return;
        }

        let htmlContent = '';
        let confirmText = '';
        let defaultDate = fechas[0];

        if (fechas.length === 1) {
            // Solo hay una fecha, la mostramos simple
            const fechaFormateada = new Date(fechas[0] + 'T00:00:00').toLocaleDateString('es-PE');
            htmlContent = `Se enviarán todas las boletas con fecha de emisión: <strong>${fechaFormateada}</strong> a SUNAT.<br>
                           <input type="hidden" id="swalFechaRef" value="${fechas[0]}">`;
            confirmText = '<i class="ri-send-plane-line me-1"></i> Confirmar y Enviar';
        } else {
            // Hay varias fechas, dejamos elegir cuál enviar hoy
            let options = '';
            fechas.forEach(f => {
                const fLabel = new Date(f + 'T00:00:00').toLocaleDateString('es-PE');
                options += `<option value="${f}">${fLabel}</option>`;
            });

            htmlContent = `Se encontraron boletas de múltiples días. <strong>Seleccione cuál desea enviar en este resumen:</strong><br>
                <div class="mt-3">
                    <select id="swalFechaRef" class="form-select">
                        ${options}
                    </select>
                </div>`;
            confirmText = '<i class="ri-send-plane-line me-1"></i> Enviar a SUNAT';
        }

        Swal.fire({
            title: '¿Enviar Resumen Diario?',
            html: htmlContent + `<br><small class="text-muted">Este proceso puede tardar unos segundos.</small>`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: confirmText,
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#43a047',
            preConfirm: () => {
                return document.getElementById('swalFechaRef').value;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                enviarResumenDiario(result.value);
            }
        });
    });

    function enviarResumenDiario(fechaRef) {
        Swal.fire({
            title: 'Enviando a SUNAT...',
            html: 'Por favor espere mientras se procesa el Resumen Diario...',
            allowOutsideClick: false,
            allowEscapeKey: false,
            didOpen: () => { Swal.showLoading(); }
        });

        $.ajax({
            url: window.urlEnviarResumen,
            type: 'POST',
            data: {
                _token: window.csrfToken,
                fecha_referencia: fechaRef
            },
            success: function (res) {
                if (res.success) {
                    Swal.fire({
                        icon: res.estado === 'ACEPTADO' ? 'success' : 'info',
                        title: res.estado === 'ACEPTADO' ? '¡Resumen Aceptado!' : 'Resumen Enviado',
                        html: res.message,
                        confirmButtonColor: '#1a73e8'
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire('Error', res.message, 'error').then(() => {
                        window.location.reload();
                    });
                }
            },
            error: function (xhr) {
                let msg = 'Error de conexión con el servidor.';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                Swal.fire('Error', msg, 'error').then(() => {
                    window.location.reload();
                });
            }
        });
    }

    // ==================== CONSULTAR TICKET DE RESUMEN ====================
    $(document).on('click', '.btn-consultar-ticket', function () {
        const resumenId = $(this).data('id');
        const btn = $(this);

        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        $.ajax({
            url: window.urlConsultarTicketResumen,
            type: 'POST',
            data: {
                _token: window.csrfToken,
                resumen_id: resumenId
            },
            success: function (res) {
                if (res.success) {
                    Swal.fire('¡Actualizado!', res.message, 'success').then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire('Resultado', res.message, 'info');
                    btn.prop('disabled', false).html('<i class="ri-search-line me-1"></i> Consultar');
                }
            },
            error: function () {
                Swal.fire('Error', 'Error de conexión con el servidor.', 'error');
                btn.prop('disabled', false).html('<i class="ri-search-line me-1"></i> Consultar');
            }
        });
    });

    // ==================== RESETEAR RESUMEN RECHAZADO ====================
    $(document).on('click', '.btn-resetear-resumen', function () {
        const resumenId = $(this).data('id');
        
        Swal.fire({
            title: '¿Resetear resumen?',
            text: "Las boletas de este resumen volverán a estar 'Pendientes' para que puedas corregirlas o volver a enviarlas.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, liberar boletas',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Reseteando...',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                $.ajax({
                    url: window.urlResetearResumen,
                    type: 'POST',
                    data: {
                        _token: window.csrfToken,
                        resumen_id: resumenId
                    },
                    success: function (res) {
                        if (res.success) {
                            Swal.fire('¡Listo!', res.message, 'success').then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire('Error', res.message, 'error');
                        }
                    },
                    error: function () {
                        Swal.fire('Error', 'Error de conexión con el servidor.', 'error');
                    }
                });
            }
        });
    });

    // ==================== DATATABLES ====================
    if ($('#resumenesTable').length) {
        $('#resumenesTable').DataTable({
            responsive: true,
            autoWidth: false,
            order: [[0, 'desc']],
            language: window.dtSpanish,
            pageLength: 10,
        });
    }

    if ($('#tablaPendientes').length) {
        $('#tablaPendientes').DataTable({
            responsive: true,
            autoWidth: false,
            order: [[1, 'asc']], // Ordenar por fecha
            language: window.dtSpanish,
            pageLength: 5,
            lengthMenu: [5, 10, 25, 50]
        });
    }
});
