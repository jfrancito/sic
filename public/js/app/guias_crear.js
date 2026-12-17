
$(document).ready(function() {
    // Referencias a Modales
    const modalComprobantesEl = document.getElementById('modalBuscarComprobantes');
    const modalProductosEl = document.getElementById('modalBuscarProductos');
    
    // Inicializar instancias si existen
    const modalComprobantes = modalComprobantesEl ? bootstrap.Modal.getOrCreateInstance(modalComprobantesEl) : null;
    const modalProductos = modalProductosEl ? bootstrap.Modal.getOrCreateInstance(modalProductosEl) : null;

    // --- UBIGEOS WITH SELECT2 ---
    $('.select2-ubigeo').select2({
        theme: 'bootstrap-5',
        dropdownParent: $('body'),
        placeholder: 'Buscar Dept / Prov / Ubigeo Distrito',
        allowClear: true,
        width: '100%',
        ajax: {
            url: window.paramsGuia.urlBuscarUbigeo,
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return { q: params.term };
            },
            processResults: function (data) {
                return { results: data };
            },
            cache: true
        },
        minimumInputLength: 3,
        language: {
            inputTooShort: function() { return "Ingresa 3 o más caracteres"; },
            noResults: function() { return "No se encontraron ubigeos"; },
            searching: function() { return "Buscando..."; }
        }
    });

    // --- SERIE → AUTOCARGAR SEDE (PUNTO DE PARTIDA) ---
    function cargarSedeDeSerie() {
        let $opt = $('#seriePrincipal option:selected');
        let ubigeo = $opt.data('sede-ubigeo');
        let dir = $opt.data('sede-dir');
        let nombre = $opt.data('sede-nombre');
        let correlativo = $opt.data('correlativo');

        if (ubigeo && dir) {
            // Cargar ubigeo en Select2 del campo partida
            $.get(window.paramsGuia.urlBuscarUbigeo, { id: ubigeo }, function(data) {
                if (data && data.id) {
                    let opt = new Option(data.text, data.id, true, true);
                    $('#ubigeo_partida').append(opt).trigger('change');
                }
            });
            // Cargar dirección
            $('input[name="direccion_partida"]').val(dir);
            $('#txtSedeNombre').text('📍 Sede: ' + (nombre || ''));
        }

        if (correlativo) {
            $('#correlativoPrincipal').val(correlativo);
        }
    }

    $('#seriePrincipal').on('change', cargarSedeDeSerie);
    // Cargar al inicio
    setTimeout(cargarSedeDeSerie, 400);

    // --- VALIDACIÓN FECHA TRASLADO ---
    $('#fecha_traslado').on('change', function() {
        let fechaHoy = new Date();
        fechaHoy.setHours(0,0,0,0);
        let fechaSeleccionada = new Date($(this).val() + 'T00:00:00');
        if (fechaSeleccionada < fechaHoy) {
            $('#msgFechaTraslado').text('⚠ La fecha de traslado no puede ser anterior a hoy').css('color','#e63946');
            $(this).addClass('is-invalid');
        } else {
            $('#msgFechaTraslado').text('');
            $(this).removeClass('is-invalid');
        }
    });

    // --- BÚSQUEDA DE CLIENTE (DESTINATARIO) ---
    var clienteTimer;
    $('#nro_doc_cliente').on('keyup', function() {
        let q = $(this).val().trim();
        let $resList = $('#cliente_results');

        // Autodetección rápida de tipo por longitud
        if (q.length === 8) {
            $('select[name="tipo_doc_cliente"]').val('1');
        } else if (q.length === 11) {
            $('select[name="tipo_doc_cliente"]').val('6');
        }

        clearTimeout(clienteTimer);

        if (q.length < 3) {
            $resList.addClass('d-none');
            return;
        }

        clienteTimer = setTimeout(function () {
            $.get(window.paramsGuia.urlBuscarCliente, { q: q }, function (data) {
                $resList.empty();
                if (data.length > 0) {
                    data.forEach(item => {
                        $resList.append(`
                            <a href="javascript:void(0);" class="list-group-item list-group-item-action item-cliente"
                                data-id="${item.id}" 
                                data-num="${item.numero_documento}" 
                                data-tipo="${item.tipo_documento}" 
                                data-nom="${item.razon_social}"
                                data-dir="${item.direccion || ''}"
                                data-ubigeo="${item.ubigeo || ''}"
                                data-licencia="${item.licencia || ''}"
                                data-locales='${Array.isArray(item.establecimientos) ? JSON.stringify(item.establecimientos) : (item.establecimientos || "[]")}'>
                                <div class="fw-bold">${item.numero_documento}</div>
                                <small class="text-muted">${item.razon_social}</small>
                            </a>
                        `);
                    });
                    $resList.removeClass('d-none');
                } else {
                    $resList.html('<div class="list-group-item text-muted small py-2">No se encontraron resultados</div>').removeClass('d-none');
                }
            });
        }, 350);
    });

    let currentClienteLocales = [];
    let currentClienteInfo = {};

    // Función para asignar datos del cliente seleccionado
    function seleccionarCliente(cliente) {
        $('input[name="nro_doc_cliente"]').val(cliente.numero_documento);
        $('select[name="tipo_doc_cliente"]').val(cliente.tipo_documento).trigger('change');
        $('input[name="razon_social_cliente"]').val(cliente.razon_social);
        
        // SIEMPRE LLENAR DIRECCIÓN FISCAL POR DEFECTO
        if (cliente.direccion) {
            $('input[name="direccion_llegada"]').val(cliente.direccion);
        }
        if (cliente.ubigeo) {
            window.setSelect2Value('#ubigeo_llegada', cliente.ubigeo);
        }

        // Guardar información para el botón manual
        currentClienteInfo = {
            direccion: cliente.direccion,
            ubigeo: cliente.ubigeo
        };
        
        let locales = [];
        try {
            if (typeof cliente.establecimientos === 'string') {
                locales = JSON.parse(cliente.establecimientos);
            } else if (Array.isArray(cliente.establecimientos)) {
                locales = cliente.establecimientos;
            }
        } catch (e) { locales = []; }

        currentClienteLocales = locales;

        // Mostrar/Ocultar botón de locales anexos
        if (locales.length > 0 && cliente.tipo_documento == '6') {
            $('#btnVerLocalesAnexos').removeClass('d-none');
            
            // OPCIONAL: Notificar al usuario que hay locales disponibles (Toast discreto)
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000
            });
            Toast.fire({ icon: 'info', title: 'Este cliente tiene locales anexos disponibles.' });
        } else {
            $('#btnVerLocalesAnexos').addClass('d-none');
        }

        // Si tiene licencia (útil si el cliente es también conductor)
        if (cliente.licencia) {
            $('#licencia_conductor').val(cliente.licencia);
        }

        $('#cliente_results').addClass('d-none');
    }

    // Acción del botón manual de sedes propias
    $('#btnVerMisSedes').on('click', function() {
        let sedes = window.paramsGuia.misSedes || [];
        if (sedes.length === 0) {
            Swal.fire('Atención', 'No tienes sedes registradas en tu empresa.', 'info');
            return;
        }

        let optionsHtml = `<div class="list-group text-start">`;
        sedes.forEach(s => {
            optionsHtml += `<button type="button" class="list-group-item list-group-item-action item-sede-propia" data-dir="${s.direccion}" data-ubigeo="${s.ubigeo}">
                <div class="fw-bold"><i class="ri-community-line text-info"></i> ${s.nombre}</div>
                <small class="text-muted">${s.direccion}</small>
            </button>`;
        });
        optionsHtml += `</div>`;

        Swal.fire({
            title: 'Seleccione Punto de Partida',
            html: `Seleccione una de las sedes de su empresa:<br>${optionsHtml}`,
            showConfirmButton: false,
            width: '600px'
        });
    });

    // Manejador para la selección de sede propia
    $(document).on('click', '.item-sede-propia', function() {
        let dir = $(this).data('dir');
        let ubi = $(this).data('ubigeo');
        
        $('input[name="direccion_partida"]').val(dir);
        if (ubi) {
            $.get(window.paramsGuia.urlBuscarUbigeo, { id: ubi }, function(data) {
                if (data && data.id) {
                    let opt = new Option(data.text, data.id, true, true);
                    $('#ubigeo_partida').empty().append(opt).trigger('change');
                }
            });
        }
        Swal.close();
    });

    // Acción del botón manual de locales anexos
    $('#btnVerLocalesAnexos').on('click', function() {
        if (currentClienteLocales.length === 0) return;

        let optionsHtml = `<div class="list-group text-start" id="listadoLocalesSwal">
            <button type="button" class="list-group-item list-group-item-action item-local" data-dir="${currentClienteInfo.direccion}" data-ubigeo="${currentClienteInfo.ubigeo}">
                <div class="fw-bold"><i class="ri-government-line text-primary"></i> 0000 - DIRECCIÓN FISCAL</div>
                <small class="text-muted">${currentClienteInfo.direccion}</small>
            </button>`;
        
        currentClienteLocales.forEach(l => {
            let ubi = (l.ubigeo && l.ubigeo.length > 0) ? l.ubigeo[l.ubigeo.length - 1] : '';
            optionsHtml += `<button type="button" class="list-group-item list-group-item-action item-local" data-dir="${l.direccion}" data-ubigeo="${ubi}">
                <div class="fw-bold"><i class="ri-map-pin-2-line text-success"></i> ${l.codigo || 'ANEXO'} - ${l.nombre || 'LOCAL ANEXO'}</div>
                <small class="text-muted">${l.direccion}</small>
            </button>`;
        });
        optionsHtml += `</div>`;

        Swal.fire({
            title: 'Seleccione Punto de Llegada',
            html: `
                <div class="mb-3">
                    <input type="text" id="buscarLocalSwal" class="form-control" placeholder="Filtrar por dirección o código...">
                </div>
                <div style="max-height: 400px; overflow-y: auto; border: 1px solid #eee; border-radius: 8px;">
                    ${optionsHtml}
                </div>
            `,
            showConfirmButton: false,
            width: '600px',
            didOpen: () => {
                const searchInput = document.getElementById('buscarLocalSwal');
                const listItems = document.querySelectorAll('#listadoLocalesSwal .item-local');
                
                searchInput.addEventListener('input', function() {
                    const filter = this.value.toLowerCase();
                    listItems.forEach(item => {
                        const text = item.textContent.toLowerCase();
                        if (text.includes(filter)) {
                            item.style.setProperty('display', 'block', 'important');
                        } else {
                            item.style.setProperty('display', 'none', 'important');
                        }
                    });
                });
                // Focus al buscador
                searchInput.focus();
            }
        });
    });

    // Manejador para la selección del local (delegado para que funcione con el modal)
    $(document).on('click', '.item-local', function() {
        let dir = $(this).data('dir');
        let ubi = $(this).data('ubigeo');
        $('input[name="direccion_llegada"]').val(dir);
        if (ubi) window.setSelect2Value('#ubigeo_llegada', ubi);
        Swal.close();
    });

    // Elegir cliente del autocomplete
    $(document).on('click', '.item-cliente', function () {
        let cliente = {
            id: $(this).data('id'),
            numero_documento: $(this).data('num'),
            tipo_documento: $(this).data('tipo'),
            razon_social: $(this).data('nom'),
            direccion: $(this).data('dir'),
            ubigeo: $(this).data('ubigeo'),
            licencia: $(this).data('licencia'),
            establecimientos: $(this).data('locales')
        };
        seleccionarCliente(cliente);
    });

    // Cerrar resultados al hacer clic fuera
    $(document).on('click', function (e) {
        if (!$(e.target).closest("#nro_doc_cliente, #cliente_results").length) {
            $("#cliente_results").addClass('d-none');
        }
    });

    // Acción de búsqueda unificada (Ahora solo existe btn_consultar_api)


    // --- CONSULTA RUC/DNI EN TIEMPO REAL (NUEVO) ---
    $('#btn_consultar_api').on('click', function() {
        let doc = $('#nro_doc_cliente').val().trim();
        if (doc.length !== 8 && doc.length !== 11) {
            Swal.fire('Atención', 'El número de documento debe tener 8 (DNI) u 11 (RUC) caracteres.', 'warning');
            return;
        }

        let tipo = (doc.length === 11) ? '6' : '1';
        let $btn = $(this);
        let oldHtml = $btn.html();
        
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');
        
        $.get(appBaseUrl + '/api/consultar-doc', { tipo: tipo, num: doc, save: 1 }, function(res) {
            $btn.prop('disabled', false).html(oldHtml);
            
            if (res.success) {
                let cliente = {
                    id: res.id,
                    numero_documento: doc,
                    tipo_documento: tipo,
                    razon_social: res.nombre,
                    direccion: res.direccion || '',
                    ubigeo: res.ubigeo || '',
                    licencia: res.licencia || '',
                    establecimientos: res.establecimientos || []
                };
                seleccionarCliente(cliente);
            } else {
                Swal.fire('Atención', res.message, 'info');
            }
        }).fail(function() {
            $btn.prop('disabled', false).html(oldHtml);
            Swal.fire('Error', 'No se pudo conectar con el servicio de consulta.', 'error');
        });
    });

    // --- CONSULTA DNI CONDUCTOR EN TIEMPO REAL ---
    $('#btn_consultar_api_cond').on('click', function() {
        let doc = $('#dni_conductor').val().trim();
        if (doc.length !== 8) {
            Swal.fire('Atención', 'El DNI debe tener 8 caracteres.', 'warning');
            return;
        }

        let $btn = $(this);
        let oldHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');
        
        $.get(appBaseUrl + '/api/consultar-doc', { tipo: '1', num: doc, save: 1 }, function(res) {
            $btn.prop('disabled', false).html(oldHtml);
            if (res.success) {
                $('#nombre_conductor').val(res.nombre);
                
                // Si el API ya trajo la licencia (ahora el backend lo hace automático y busca en DB local primero)
                if (res.licencia) {
                    $('#licencia_conductor').val(res.licencia);
                    Swal.fire({ 
                        icon: 'success', 
                        title: 'Datos Obtenidos', 
                        text: res.nombre + ' - Lic: ' + res.licencia,
                        toast: true, position: 'top-end', showConfirmButton: false, timer: 3000 
                    });
                } else {
                    Swal.fire({ icon: 'success', title: 'Conductor encontrado', text: res.nombre, toast: true, position: 'top-end', showConfirmButton: false, timer: 2000 });
                }
            } else {
                Swal.fire('Atención', res.message, 'info');
            }
        }).fail(function() {
            $btn.prop('disabled', false).html(oldHtml);
            Swal.fire('Error', 'No se pudo conectar con el servicio de consulta.', 'error');
        });
    });


    // --- CONSULTA MTC PLACA EN TIEMPO REAL ---
    function performMtcQuery(inputSelector, targetTucSelector, btnSelector, updateMtcRegistro = true) {
        let placa = $(inputSelector).val().trim();
        if (placa.length < 6) {
            Swal.fire('Atención', 'Ingrese una placa válida.', 'warning');
            return;
        }

        let $btn = $(btnSelector);
        let oldHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');
        
        $.get(appBaseUrl + '/api/consultar-mtc', { tipo: 'placa', valor: placa }, function(res) {
            $btn.prop('disabled', false).html(oldHtml);
            console.log("Respuesta MTC cruda:", res);
            if (res.success && res.encontrado) {
                let info = "";
                if (res.datos && Object.keys(res.datos).length > 0) {
                    info = Object.values(res.datos).join(' | ');
                    
                    // Buscar en todos los valores de 'datos' alguno que tenga el formato "CODIGO - NOMBRE"
                    Object.values(res.datos).forEach(val => {
                        if (typeof val === 'string' && val.includes(' - ')) {
                            let partes = val.split(' - ');
                            let posibleCodigo = partes[0].trim();
                            // Los códigos MTC suelen ser alfanuméricos de más de 6 caracteres
                            if (posibleCodigo.length >= 6 && !posibleCodigo.includes(' ')) {
                                if (updateMtcRegistro) {
                                    $('#nro_registro_mtc').val(posibleCodigo);
                                }
                            }
                        }
                    });
                }

                if (res.vehiculos && res.vehiculos.length > 0) {
                    let v = res.vehiculos[0];
                    // El backend ahora normaliza a 'Certificado' cualquier columna que parezca ser el TUC
                    let tuc = v['Certificado'] || v['Nro. Certificado'] || v['Certificado de Habilitación'] || "";
                    if (tuc) {
                        $(targetTucSelector).val(tuc);
                        info = "TUC Encontrado: " + tuc;
                    }
                }

                Swal.fire({
                    icon: 'success',
                    title: 'MTC: Vehículo Validado',
                    text: info || 'Datos obtenidos correctamente',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 4000
                });
            } else {
                Swal.fire('Atención', res.message || 'No se encontró información en el MTC.', 'info');
            }
        }).fail(function() {
            $btn.prop('disabled', false).html(oldHtml);
            Swal.fire('Error', 'No se pudo conectar con el portal del MTC.', 'error');
        });
    }

    $('#btn_consultar_mtc').on('click', function() {
        performMtcQuery('#placa_vehiculo', '#tuse_principal', '#btn_consultar_mtc');
    });

    $('#btn_consultar_mtc_carreta').on('click', function() {
        performMtcQuery('#placa_carreta', '#tuse_secundario', '#btn_consultar_mtc_carreta', false);
    });

    // --- CONSULTA RUC TRANSPORTISTA EN TIEMPO REAL ---
    $('#btn_consultar_api_transp').on('click', function() {
        let doc = $('#ruc_transportista').val().trim();
        if (doc.length !== 11) {
            Swal.fire('Atención', 'El RUC debe tener 11 caracteres.', 'warning');
            return;
        }

        let $btn = $(this);
        let oldHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');
        
        $.get(appBaseUrl + '/api/consultar-doc', { tipo: '6', num: doc, save: 1 }, function(res) {
            $btn.prop('disabled', false).html(oldHtml);
            if (res.success) {
                $('#razon_social_transportista').val(res.nombre);
                Swal.fire({ icon: 'success', title: 'Transportista encontrado', text: res.nombre, toast: true, position: 'top-end', showConfirmButton: false, timer: 2000 });
            } else {
                Swal.fire('Atención', res.message, 'info');
            }
        }).fail(function() {
            $btn.prop('disabled', false).html(oldHtml);
            Swal.fire('Error', 'No se pudo conectar con el servicio de consulta.', 'error');
        });
    });

    // --- BÚSQUEDA DE COMPROBANTES (MODAL) ---
    $('#btnFiltrarComprobantes').on('click', function() {
        let btn = $(this);
        btn.html('<span class="spinner-border spinner-border-sm"></span>');
        
        let params = {
            desde: $('#filterDesde').val(),
            hasta: $('#filterHasta').val(),
            q: $('#filterQ').val(),
            empresa_id: window.paramsGuia.empresa_id
        };

        $.get(window.paramsGuia.urlBuscarComprobante, params, function(data) {
            btn.html('<i class="ri-search-2-line"></i>');
            let ruc_actual = $('input[name="nro_doc_cliente"]').val();
            let html = '';
            
            if (data.length == 0) {
                html = '<tr><td colspan="5" class="text-center text-muted py-4">No se encontraron resultados.</td></tr>';
            } else {
                data.forEach(function(item) {
                    let incompatible = (ruc_actual && item.cliente.numero_documento != ruc_actual);
                    let alreadyIn = ($(`.item-doc[data-id="${item.id}"]`).length > 0);
                    
                    let btnHtml = '';
                    if (alreadyIn) {
                        btnHtml = '<span class="badge bg-secondary-subtle text-secondary px-2">YA AGREGADO</span>';
                    } else if (incompatible) {
                        btnHtml = `<button type="button" class="btn btn-sm btn-outline-danger border-0" 
                                    onclick="Swal.fire({icon: 'warning', title: 'Cliente incompatible', text: 'Este comprobante (RUC ${item.cliente.numero_documento}) no coincide con el cliente actual (${ruc_actual}).', confirmButtonColor: '#3085d6'})">
                                    <i class="ri-error-warning-line"></i>
                                   </button>`;
                    } else {
                        // Usamos window.asociarDocumento para asegurar visibilidad global
                        btnHtml = `<button type="button" class="btn btn-sm btn-success" onclick="asociarDocumento('${item.id}', '${item.serie}-${String(item.correlativo).padStart(8, '0')}', '${item.cliente.tipo_documento}', '${item.cliente.numero_documento}', '${item.cliente.razon_social}', '${item.cliente.direccion}')">Seleccionar</button>`;
                    }

                    html += `<tr>
                        <td>${item.fecha_emision}</td>
                        <td class="fw-bold">${item.serie}-${String(item.correlativo).padStart(8, '0')}</td>
                        <td>${item.cliente.razon_social}</td>
                        <td class="text-end fw-bold">S/ ${item.total}</td>
                        <td class="text-center">${btnHtml}</td>
                    </tr>`;
                });
            }
            $('#tableSelectComprobantes tbody').html(html);
        });
    });

    // --- AGREGAR ÍTEM MANUAL (PRODUCTOS) ---
    $('#btnAgregarItemManual').on('click', function() {
        if (modalProductos) modalProductos.show();
    });

    $('#inputSearchProd').on('keyup', function() {
        let q = $(this).val();
        if (q.length < 2) return;
        
        $.get(window.paramsGuia.urlBuscarProducto, { q: q }, function(data) {
            let html = '';
            let items = data.items || [];
            items.forEach(function(p) {
                let subp = p.subpartida_nacional || '';
                let uni = p.unidad_medida || 'NIU';
                html += `<a href="javascript:void(0)" class="list-group-item list-group-item-action py-3" 
                            onclick="addManualRow('${p.codigo}', '${p.descripcion}', '${p.id}', '${p.peso || 0}', '${subp}', '${uni}')">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><strong>${p.codigo}</strong> - ${p.descripcion} <br><small class="text-muted">Subpartida: ${subp || 'N/A'} | U.M: ${uni}</small></span>
                                <i class="ri-add-circle-line fs-20 text-success"></i>
                            </div>
                        </a>`;
            });
            $('#resProd').html(html);
        });
    });

    // Manejar cambio de motivo de traslado
    $('#motivo_traslado').on('change', function() {
        let val = $(this).val();
        if (val == '18') { // Emisor Itinerante
            let ruc = $(this).data('mi-ruc');
            let razon = $(this).data('mi-razon');
            $('select[name="tipo_doc_cliente"]').val('6').trigger('change').css('pointer-events', 'none').css('background', '#e9ecef');
            $('input[name="nro_doc_cliente"]').val(ruc).prop('readonly', true).css('background', '#e9ecef');
            $('input[name="razon_social_cliente"]').val(razon).prop('readonly', true).css('background', '#e9ecef');
            $('#btnBuscarCliente').prop('disabled', true);
        } else {
            $('select[name="tipo_doc_cliente"]').css('pointer-events', '').css('background', '');
            $('input[name="nro_doc_cliente"]').prop('readonly', false).css('background', '');
            $('input[name="razon_social_cliente"]').prop('readonly', false).css('background', '');
            $('#btnBuscarCliente').prop('disabled', false);
        }
    });
    
    // Disparar validación inicial por si viene preseleccionada
    setTimeout(() => { $('#motivo_traslado').trigger('change'); }, 500);

    // Manejar cambio de modalidad
    $('#modalidadTraslado').on('change', function() {
        let val = $(this).val();
        if (val == '01') { // PÚBLICO
            $('#panelPrivado').hide();
            $('#panelPublico').fadeIn();
            $('#divIndVehicTransp').fadeIn();
            $('#label_mtc').text('Nro. Registro MTC (Transportista)');
            $('#nro_registro_mtc').next('small').text('Indispensable si el transportista tiene flota registrada');
        } else { // PRIVADO
            $('#panelPublico').hide();
            $('#panelPrivado').fadeIn();
            $('#divIndVehicTransp').hide();
            $('#ind_vehiculo_transp').prop('checked', false);
            $('#label_mtc').text('Nro. Registro MTC (Emisor)');
            $('#nro_registro_mtc').next('small').text('Indispensable si transportante con flota propia');
        }
    });

    // Indicador especial para mostrar datos de chofer en Público
    $('#ind_vehiculo_transp').on('change', function() {
        if ($(this).is(':checked')) {
            $('#panelPrivado').fadeIn();
        } else {
            if ($('#modalidadTraslado').val() == '01') {
                $('#panelPrivado').fadeOut();
            }
        }
    });

    // --- BÚSQUEDA DE CONDUCTOR (AUTOCOMPLETE) ---
    $('#dni_conductor').on('keyup', function() {
        let q = $(this).val().trim();
        if (q.length < 3) {
            $('#conductor_results').empty();
            return;
        }

        clearTimeout(clienteTimer);
        clienteTimer = setTimeout(() => {
            $.get(window.paramsGuia.urlBuscarCliente, { q: q }, function(data) {
                let html = '';
                if (data && data.length > 0) {
                    data.forEach(c => {
                        html += `
                            <div class="autocomplete-item p-2 border-bottom cursor-pointer item-conductor" 
                                 data-dni="${c.numero_documento}" 
                                 data-nombre="${c.razon_social}"
                                 data-direccion="${c.direccion || ''}"
                                 data-licencia="${c.licencia || ''}">
                                <div class="fw-bold fs-13">${c.numero_documento}</div>
                                <div class="text-muted fs-11">${c.razon_social}</div>
                            </div>`;
                    });
                }
                $('#conductor_results').html(html);
            });
        }, 300);
    });

    $(document).on('click', '.item-conductor', function() {
        let dni = $(this).data('dni');
        let nombre = $(this).data('nombre');
        let licencia = $(this).data('licencia');
        $('#dni_conductor').val(dni);
        $('#nombre_conductor').val(nombre);
        if(licencia) $('#licencia_conductor').val(licencia);
        $('#conductor_results').empty();
        
        Swal.fire({
            icon: 'success',
            title: 'Conductor seleccionado',
            text: nombre,
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 2000
        });
    });

    // --- BÚSQUEDA DE TRANSPORTISTA (AUTOCOMPLETE) ---
    $('#ruc_transportista').on('keyup', function() {
        let q = $(this).val().trim();
        if (q.length < 3) {
            $('#transportista_results').empty();
            return;
        }

        clearTimeout(clienteTimer);
        clienteTimer = setTimeout(() => {
            $.get(window.paramsGuia.urlBuscarCliente, { q: q }, function(data) {
                let html = '';
                if (data && data.length > 0) {
                    data.forEach(c => {
                        html += `
                            <div class="autocomplete-item p-2 border-bottom cursor-pointer item-transportista" 
                                 data-ruc="${c.numero_documento}" 
                                 data-nombre="${c.razon_social}"
                                 data-locales='${c.establecimientos || "[]"}'>
                                <div class="fw-bold fs-13">${c.numero_documento}</div>
                                <div class="text-muted fs-11">${c.razon_social}</div>
                            </div>`;
                    });
                }
                $('#transportista_results').html(html);
            });
        }, 300);
    });

    $(document).on('click', '.item-transportista', function() {
        let ruc = $(this).data('ruc');
        let nombre = $(this).data('nombre');
        $('#ruc_transportista').val(ruc);
        $('#razon_social_transportista').val(nombre);
        $('#transportista_results').empty();

        Swal.fire({
            icon: 'success',
            title: 'Transportista seleccionado',
            text: nombre,
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 2000
        });
    });

    // Ocultar resultados al hacer clic fuera
    $(document).on('click', function(e) {
        if (!$(e.target).closest('#dni_conductor, #conductor_results').length) {
            $('#conductor_results').empty();
        }
        if (!$(e.target).closest('#ruc_transportista, #transportista_results').length) {
            $('#transportista_results').empty();
        }
    });

    // Botones Buscar Manuales (actualizados para llenar campos de nombre)
    $('#btnBuscarConductor').on('click', function() {
        let nroDoc = $('#dni_conductor').val().trim();
        if (nroDoc.length < 8) {
            Swal.fire('Atención', 'Ingrese al menos 8 dígitos.', 'warning');
            return;
        }

        let btn = $(this);
        let origHtml = btn.html();
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        $.get(window.paramsGuia.urlBuscarCliente, { q: nroDoc }, function(data) {
            btn.prop('disabled', false).html(origHtml);
            if (data && data.length > 0) {
                let c = data[0];
                $('#nombre_conductor').val(c.razon_social);
                Swal.fire('Conductor Encontrado', c.razon_social, 'success');
            } else {
                Swal.fire('No registrado', 'No se encontró en la base de datos local.', 'info');
            }
        });
    });

    $('#btnBuscarTransportista').on('click', function() {
        let nroDoc = $('#ruc_transportista').val().trim();
        if (nroDoc.length < 11) {
            Swal.fire('Atención', 'Ingrese 11 dígitos para RUC.', 'warning');
            return;
        }

        let btn = $(this);
        let origHtml = btn.html();
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        $.get(window.paramsGuia.urlBuscarCliente, { q: nroDoc }, function(data) {
            btn.prop('disabled', false).html(origHtml);
            if (data && data.length > 0) {
                let c = data[0];
                $('#razon_social_transportista').val(c.razon_social);
                Swal.fire('Transportista Encontrado', c.razon_social, 'success');
            } else {
                Swal.fire('No registrado', 'No se encontró en la base de datos local.', 'info');
            }
        });
    });

    // Eliminar item de la tabla
    $(document).on('click', '.btn-remove-item', function() {
        $(this).closest('tr').fadeOut(300, function() {
            $(this).remove();
            if ($('#tableItems tbody tr').not('#rowEmpty').length == 0) {
                if ($('#rowEmpty').length == 0) {
                    $('#tableItems tbody').html('<tr id="rowEmpty"><td colspan="4" class="text-center text-muted py-4">Agregue artículos manualmente o desde una factura.</td></tr>');
                }
            }
        });
    });

    $(document).on('click', '.btn-edit-item', function() {
        let row = $(this).closest('tr');
        row.find('input[name="item_cantidad[]"]').focus().select();
        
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

    // Eliminar documento asociado y sus productos vinculados
    $(document).on('click', '.btn-remove-doc', function() {
        let parent = $(this).closest('.item-doc');
        let docId = parent.data('id');
        
        // 1. Obtener los productos que trajo este documento desde el cache
        let itemsAVirar = window.docCache[docId] || [];
        
        itemsAVirar.forEach(function(it) {
            let row = $(`input[name="item_codigo[]"][value="${it.codigo}"]`).closest('tr');
            if (row.length > 0) {
                let inputCant = row.find('input[name="item_cantidad[]"]');
                let currentCant = parseFloat(inputCant.val()) || 0;
                let newCant = currentCant - parseFloat(it.cantidad);
                
                if (newCant <= 0) {
                    row.remove();
                } else {
                    inputCant.val(newCant.toFixed(3));
                    row.addClass('bg-danger-subtle');
                    setTimeout(() => row.removeClass('bg-danger-subtle'), 1000);
                }
            }
        });

        // 2. Limpiar cache y eliminar badge
        delete window.docCache[docId];
        parent.remove();

        if ($('#listaDocumentosAsociados .item-doc').length == 0) {
            $('#emptyDocs').removeClass('d-none');
            // Si no hay documentos y no hay items manuales (identificados por no tener titulo 'Factura' o similar si lo deseamos)
            // Por ahora dejamos los manuales intactos
        }
    });

    // --- VALIDACIÓN Y ENVÍO DEL FORMULARIO ---
    $('#formNuevaGuia, #formEditarGuia').on('submit', function(e) {
        e.preventDefault();
        const form = this;

        // 1. Validar Destinatario
        if (!$('input[name="razon_social_cliente"]').val()) {
            Swal.fire('Atención', 'Debe buscar y seleccionar un destinatario válido.', 'warning');
            return;
        }

        // 2. Validar Datos de Envío
        const modalidad = $('select[name="modalidad_traslado"]').val() || $('#modalidad_traslado').val();

        if (modalidad == '02') {
            if (!$('input[name="dni_conductor"]').val()) {
                Swal.fire('Atención', 'Debe ingresar el DNI del conductor.', 'warning'); return;
            }
            if (!$('input[name="licencia_conductor"]').val()) {
                Swal.fire('Atención', 'Debe ingresar el N° de Licencia del conductor.', 'warning'); return;
            }
            if (!$('input[name="placa_vehiculo"]').val()) {
                Swal.fire('Atención', 'Debe ingresar la Placa del vehículo.', 'warning'); return;
            }
        }

        if (!$('#ubigeo_partida').val()) {
            Swal.fire('Atención', 'Debe seleccionar el Ubigeo de Partida.', 'warning');
            return;
        }

        if (!$('input[name="direccion_partida"]').val()) {
            Swal.fire('Atención', 'Debe ingresar la Dirección de Partida.', 'warning');
            return;
        }
        if (!$('#ubigeo_llegada').val()) {
            Swal.fire('Atención', 'Debe seleccionar el Ubigeo de Llegada.', 'warning');
            return;
        }
        if (!$('input[name="direccion_llegada"]').val()) {
            Swal.fire('Atención', 'Debe ingresar la Dirección de Llegada.', 'warning');
            return;
        }

        // 3. Validar Ítems
        if ($('#tableItems tbody tr').not('#rowEmpty').length === 0) {
            Swal.fire('Atención', 'Debe agregar al menos un artículo para trasladar.', 'warning');
            return;
        }

        // 4. Validar Peso y Bultos
        let peso = parseFloat($('input[name="peso_total"]').val()) || 0;
        if (peso <= 0) {
            Swal.fire('Atención', 'El Peso Total Bruto debe ser mayor a 0.', 'warning');
            return;
        }

        // Si todo está bien, confirmar y enviar
        const isEdit = $(form).attr('id') === 'formEditarGuia';

        Swal.fire({
            title: isEdit ? '¿Actualizar y Reenviar Guía?' : '¿Emitir Guía Electrónica?',
            text: isEdit ? "Se corregirá y enviará la información a la SUNAT." : "Se enviará la información a la SUNAT.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
            confirmButtonText: isEdit ? 'Sí, Reenviar' : 'Sí, Emitir',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Procesando...',
                    text: 'Enviando comprobante a SUNAT...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                let formData = new FormData(form);
                $.ajax({
                    url: $(form).attr('action'),
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        if (res.success) {
                            let downloadButtons = `
                                <div class="mt-3 p-3 rounded-3" style="background-color: #f8f9fa; border: 1px solid #e9ecef;">
                                    <p class="mb-2 text-secondary small fw-bold text-uppercase">Accesos Rápidos:</p>
                                    <div class="d-flex justify-content-center gap-2">
                                        <a href="${appBaseUrl}/guia/imprimir/${res.id_cifrado}" target="_blank" class="btn btn-warning d-flex align-items-center gap-2 shadow-sm">
                                            <i class="material-symbols-outlined fs-20">print</i> PDF
                                        </a>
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
                                icon: 'success',
                                title: '¡Guía Emitida!',
                                html: `<div class="text-start">${res.message}</div> ${downloadButtons}`,
                                showCancelButton: true,
                                confirmButtonText: 'Emitir Otra',
                                cancelButtonText: 'Ir al Listado',
                                width: '500px'
                            }).then((r) => {
                                if (r.isConfirmed) {
                                    window.location.reload();
                                } else {
                                    window.location.href = `${appBaseUrl}/gestion-de-guias/${$('input[name="idopcion"]').val()}`;
                                }
                            });
                        } else {
                            Swal.fire('Error', res.message, 'error');
                        }
                    },
                    error: function(err) {
                        let msg = 'Error de comunicación con el servidor.';
                        if (err.responseJSON && err.responseJSON.message) msg = err.responseJSON.message;
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }
        });
    });
});

// Cache global para recordar qué trajo cada documento
window.docCache = {};

// Funciones globales para ser llamadas desde onclick
window.asociarDocumento = function(id, numero, tipoDoc, nroDoc, razonSocial, direccion) {
    // 1. Validar duplicados
    if ($(`.item-doc[data-id="${id}"]`).length > 0) {
        Swal.fire({
            icon: 'info',
            title: 'Documento ya asociado',
            text: 'Este comprobante ya se encuentra en la lista de documentos relacionados.',
            confirmButtonColor: '#3085d6'
        });
        return;
    }

    let inputRuc = $('input[name="nro_doc_cliente"]');
    if (inputRuc.val() && inputRuc.val() != nroDoc) {
        Swal.fire({
            icon: 'error',
            title: '¡Error de Asociación!',
            text: 'No se pueden mezclar documentos de diferentes clientes en una misma guía.',
            confirmButtonColor: '#d33',
            confirmButtonText: 'Entendido'
        });
        return;
    }

    $('select[name="tipo_doc_cliente"]').val(tipoDoc);
    $('input[name="nro_doc_cliente"]').val(nroDoc);
    $('input[name="razon_social_cliente"]').val(razonSocial);
    $('input[name="direccion_llegada"]').val(direccion);

    let htmlDoc = `<div class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 px-3 py-2 rounded-pill d-flex align-items-center gap-2 item-doc" data-id="${id}">
                        <span><i class="ri-article-line"></i> ${numero}</span>
                        <input type="hidden" name="ventas_asociadas[]" value="${id}">
                        <i class="ri-close-line cursor-pointer btn-remove-doc"></i>
                    </div>`;
    $('#listaDocumentosAsociados').append(htmlDoc);
    $('#emptyDocs').addClass('d-none');
    
    // Cerrar modal
    const modalEl = document.getElementById('modalBuscarComprobantes');
    if (modalEl) {
        const inst = bootstrap.Modal.getInstance(modalEl);
        if (inst) inst.hide();
    }

    importarItems(id);
};

window.addManualRow = function(codigo, descripcion, productoId = null, peso = 0, subpartida = '', unidad = 'NIU') {
    if ($('#rowEmpty').length) {
        $('#tableItems tbody').empty();
    }

    // Lógica de agrupación: Buscar si el código ya existe
    let existingRow = $(`input[name="item_codigo[]"][value="${codigo}"]`).closest('tr');
    if (existingRow.length > 0) {
        let inputCant = existingRow.find('input[name="item_cantidad[]"]');
        let currentCant = parseFloat(inputCant.val()) || 0;
        let newCant = currentCant + 1;
        inputCant.val(newCant.toFixed(3));

        // Actualizar peso de la fila
        let inputPesoItem = existingRow.find('.input-peso-item');
        let pesoUnitario = parseFloat(peso) || 0;
        inputPesoItem.val((newCant * pesoUnitario).toFixed(3));
        
        // Efecto visual de resaltado
        existingRow.addClass('bg-success-subtle');
        setTimeout(() => existingRow.removeClass('bg-success-subtle'), 1500);
    } else {
        let inputProdId = productoId ? `<input type="hidden" name="item_producto_id[]" value="${productoId}">` : '';

        let row = `<tr>
            <td>
                ${inputProdId}
                <input type="text" name="item_codigo[]" class="form-control form-control-sm border-0 bg-light" value="${codigo}" readonly title="Cód: ${codigo}">
            </td>
            <td><input type="text" name="item_subpartida[]" class="form-control form-control-sm border-0 text-center bg-light text-primary fw-bold" value="${subpartida}" readonly tabindex="-1" placeholder="-"></td>
            <td><input type="text" name="item_descripcion[]" class="form-control form-control-sm border-0 bg-light text-wrap" value="${descripcion}" title="Edite si es necesario"></td>
            <td><input type="text" name="item_unidad[]" class="form-control form-control-sm text-center fw-bold bg-light border-0" value="${unidad}" readonly tabindex="-1"></td>
            <td><input type="number" name="item_cantidad[]" step="0.01" class="form-control form-control-sm text-center fw-bold input-cant-item" value="1.000" data-peso-u="0"></td>
            <td><input type="number" name="item_peso[]" step="0.001" class="form-control form-control-sm text-center fw-bold input-peso-item" value="0.000" placeholder="0.000"></td>
            <td class="text-end">
                <div class="d-flex justify-content-end">
                    <button type="button" class="btn btn-sm btn-outline-primary border-0 btn-edit-item me-1"><i class="ri-edit-line"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-danger border-0 btn-remove-item"><i class="ri-delete-bin-line"></i></button>
                </div>
            </td>
        </tr>`;
        $('#tableItems tbody').append(row);
    }
    
    // Cerrar modal
    const modalEl = document.getElementById('modalBuscarProductos');
    if (modalEl) {
        const inst = bootstrap.Modal.getInstance(modalEl);
        if (inst) inst.hide();
    }
    
    $('#inputSearchProd').val('');
    $('#resProd').empty();
};

window.importarItems = function(ventaId) {
    $.get(window.paramsGuia.urlVentaDetalles, { venta_id: ventaId }, function(data) {
        if (data.success) {
            // Guardar en cache para poder restar si se elimina el doc
            window.docCache[ventaId] = data.detalles;

            if ($('#rowEmpty').length) {
                $('#tableItems tbody').empty();
            }

            data.detalles.forEach(function(it) {
                // Lógica de agrupación: Buscar si el código ya existe
                let existingRow = $(`input[name="item_codigo[]"][value="${it.codigo}"]`).closest('tr');
                
                if (existingRow.length > 0) {
                    let inputCant = existingRow.find('input[name="item_cantidad[]"]');
                    let currentCant = parseFloat(inputCant.val()) || 0;
                    let addedCant = parseFloat(it.cantidad) || 0;
                    let newCant = currentCant + addedCant;
                    inputCant.val(newCant.toFixed(3));
                    
                    // Actualizar peso
                    let inputPesoItem = existingRow.find('.input-peso-item');
                    let pesoUnitario = parseFloat(it.peso) || 0;
                    inputPesoItem.val((newCant * pesoUnitario).toFixed(3));

                    // Efecto visual de resaltado
                    existingRow.addClass('bg-primary-subtle');
                    setTimeout(() => existingRow.removeClass('bg-primary-subtle'), 2000);
                } else {
                    let subpartidaNac = it.producto ? (it.producto.subpartida_nacional || '') : '';
                    let unidadMedida = it.producto ? (it.producto.unidad_medida || 'NIU') : (it.unidad_medida || 'NIU');
                    let row = `<tr>
                        <td>
                            <input type="hidden" name="item_producto_id[]" value="${it.producto_id || ''}">
                            <input type="text" name="item_codigo[]" class="form-control form-control-sm border-0 bg-light" value="${it.codigo}" readonly title="Cód: ${it.codigo}">
                        </td>
                        <td><input type="text" name="item_subpartida[]" class="form-control form-control-sm border-0 text-center bg-light text-primary fw-bold" value="${subpartidaNac}" readonly tabindex="-1" placeholder="-"></td>
                        <td><input type="text" name="item_descripcion[]" class="form-control form-control-sm border-0 bg-light" value="${it.descripcion}"></td>
                        <td><input type="text" name="item_unidad[]" class="form-control form-control-sm text-center fw-bold bg-light border-0" value="${unidadMedida}" readonly tabindex="-1"></td>
                        <td><input type="number" name="item_cantidad[]" step="0.001" class="form-control form-control-sm text-center fw-bold input-cant-item" value="${it.cantidad}" data-peso-u="${it.peso || 0}"></td>
                        <td><input type="number" name="item_peso[]" step="0.001" class="form-control form-control-sm text-center fw-bold input-peso-item" value="${(parseFloat(it.cantidad) * parseFloat(it.peso || 0)).toFixed(3)}" placeholder="0.000"></td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end">
                                <button type="button" class="btn btn-sm btn-outline-primary border-0 btn-edit-item me-1"><i class="ri-edit-line"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-danger border-0 btn-remove-item"><i class="ri-delete-bin-line"></i></button>
                            </div>
                        </td>
                    </tr>`;
                    $('#tableItems tbody').append(row);
                }
            });
            
            Swal.fire({
                icon: 'success',
                title: 'Ítems procesados',
                text: `${data.detalles.length} artículos analizados y agrupados según corresponda.`,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 4000
            });
        }
    });
};

window.setSelect2Value = function(selector, id) {
    let select = $(selector);
    $.get(window.paramsGuia.urlBuscarUbigeo, { id: id }, function(data) {
        if (data) {
            let newOption = new Option(data.text, data.id, true, true);
            select.append(newOption).trigger('change');
        }
    });
};

// Carga inicial si hay datos
$(document).ready(function() {
    // Si ya viene con dirección de llegada (ej: de una venta), intentar cargar su ubigeo si lo tenemos
    let initialUbigeoLlegada = window.paramsGuia.clienteUbigeo;
    if (initialUbigeoLlegada) {
        window.setSelect2Value('#ubigeo_llegada', initialUbigeoLlegada);
    }

    let initialUbigeoPartida = window.paramsGuia.sedeUbigeo;
    if (initialUbigeoPartida) {
        window.setSelect2Value('#ubigeo_partida', initialUbigeoPartida);
    }
});

function calcTotalPeso() {
    let total = 0;
    $('.input-peso-item').each(function() {
        let v = parseFloat($(this).val()) || 0;
        total += v;
    });
    $('input[name="peso_total"]').val(total.toFixed(3));
}

$(document).on('input', '.input-peso-item', function() {
    calcTotalPeso();
});

$(document).on('input', '.input-cant-item', function() {
    let row = $(this).closest('tr');
    let cant = parseFloat($(this).val()) || 0;
    let pesoU = parseFloat($(this).data('peso-u')) || 0;
    row.find('.input-peso-item').val((cant * pesoU).toFixed(3));
    calcTotalPeso();
});

$(document).on('click', '.btn-remove-item', function() {
    $(this).closest('tr').remove();
    if ($('#tableItems tbody tr').length === 0) {
        $('#tableItems tbody').html('<tr id="rowEmpty"><td colspan="5" class="text-center text-muted py-4">Agregue artículos manualmente o desde una factura.</td></tr>');
    }
    calcTotalPeso();
});
