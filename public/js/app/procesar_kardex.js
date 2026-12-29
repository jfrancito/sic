/* =========================================================================
   Opción: Procesar Kardex de Costos (gestion-procesar-kardex)
   Migrado desde meta/public/js/opciones/procesarkardex.js
   Gestiona:
     - Histórico en Tabulator con filtros, métricas KPI y acciones por fila
     - Ejecución desacoplada en segundo plano (Artisan CLI) con banner vivo,
       cronómetro en tiempo real y polling monotónico (0% -> 100%)
     - Validación previa de Compras Cuenta 241111 (Cáscara)
     - Validación previa de 5 Cuentas PT (201111, 201113, 261111, 261112 y Clase 90)
     - Asignación de procesos en dbo.Cif_Produccion (Clase 90)
     - Cancelación segura con restauración de saldos iniciales
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#procesarkardex');
    if (!$root.length) { return; }

    // -------------------------------------------------------------------------
    // Estado interno del módulo
    // -------------------------------------------------------------------------
    var tablaHistorico           = null;
    var timerInterval            = null;
    var pollingInterval          = null;
    var secondsElapsed           = 0;
    var activeProcessId          = null;
    var ultimoPctGlobalVisual    = 0;
    var listaPendientesCifActual = [];

    // Instancias Bootstrap 5 Modal
    var elModalProcesar = document.getElementById('modal-procesar-kardex');
    var elModalDetalle  = document.getElementById('modal-detalle-proceso');
    var elModalConc24   = document.getElementById('modal-conciliacion-compras-201111');
    var elModalConcPt   = document.getElementById('modal-conciliacion-pt');
    var elModalAsigCif  = document.getElementById('modal-asignar-cif-produccion');

    function getModal(el) {
        return (el && typeof bootstrap !== 'undefined' && bootstrap.Modal)
            ? bootstrap.Modal.getOrCreateInstance(el)
            : null;
    }

    // -------------------------------------------------------------------------
    // Helpers utilitarios
    // -------------------------------------------------------------------------
    function ruta(path) {
        return (window.baseUrl || '').replace(/\/$/, '') + path;
    }

    function token() {
        return $('#token').val() || $('input[name="_token"]').val() || '';
    }

    function idopcion() {
        return $('#idopcion').val() || $root.data('idopcion') || 'opcion';
    }

    function escHtml(str) {
        if (str === null || str === undefined) { return ''; }
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function pad(num, size) {
        var s = String(num === null || num === undefined ? '' : num);
        while (s.length < size) { s = '0' + s; }
        return s;
    }

    function acortarTexto(texto, limite) {
        var str = String(texto || '');
        if (str.length <= limite) { return str; }
        return str.substring(0, limite) + '…';
    }

    function formatearDuracionHMS(segundos) {
        if (segundos === null || segundos === undefined || segundos === '' || isNaN(segundos)) {
            return '00h 00m 00s';
        }
        var total = Math.max(0, Math.round(Number(segundos)));
        var horas = Math.floor(total / 3600);
        var mins  = Math.floor((total % 3600) / 60);
        var secs  = total % 60;
        return pad(horas, 2) + 'h ' + pad(mins, 2) + 'm ' + pad(secs, 2) + 's';
    }

    function fmtEntero(val) {
        var n = Number(val || 0);
        return isNaN(n) ? '0' : n.toLocaleString('en-US');
    }

    function fmtMoneda(val) {
        var n = Number(val || 0);
        if (isNaN(n)) { n = 0; }
        return 'S/ ' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function mostrarAlerta(icon, title, text) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: icon,
                title: title,
                text: text,
                confirmButtonText: 'Aceptar',
                confirmButtonColor: '#1d3a6d'
            });
        } else {
            alert(title + ':\n' + text);
        }
    }

    // -------------------------------------------------------------------------
    // Inicialización de Select2 (filtros principales y modal de ejecución)
    // -------------------------------------------------------------------------
    if (typeof window.sicInitSelect2 === 'function') {
        window.sicInitSelect2($('#form_filtros_historico'));
        if (elModalProcesar) {
            window.sicInitSelect2($(elModalProcesar), elModalProcesar);
        }
    }

    // Limpiar datos temporales al cerrar modales de conciliación para evitar cruces
    if (elModalConc24) {
        elModalConc24.addEventListener('hidden.bs.modal', function () {
            $(elModalConc24).removeData(['cod_empr', 'anio', 'mes']);
        });
    }
    if (elModalConcPt) {
        elModalConcPt.addEventListener('hidden.bs.modal', function () {
            $(elModalConcPt).removeData(['cod_empr', 'anio', 'mes']);
        });
    }

    // -------------------------------------------------------------------------
    // Tabla Tabulator del Histórico (exactas 12 columnas en el orden de meta)
    // -------------------------------------------------------------------------
    function crearTablaHistorico() {
        tablaHistorico = window.sicCrearTabla('#tablaHistoricoKardex', {
            layout: 'fitDataStretch',
            height: '58vh',
            pagination: 'local',
            paginationSize: 15,
            paginationSizeSelector: [10, 15, 25, 50, true],
            placeholder: 'No se encontraron ejecuciones registradas para los filtros seleccionados.',
            initialSort: [{ column: 'id', dir: 'desc' }],
            columns: [
                {
                    title: '# ID',
                    field: 'id',
                    width: 78,
                    hozAlign: 'center',
                    sorter: 'number',
                    formatter: function (cell) {
                        return '<strong>#' + escHtml(cell.getValue()) + '</strong>';
                    }
                },
                {
                    title: 'Fecha / Hora',
                    field: 'fecha_inicio',
                    width: 155,
                    hozAlign: 'center',
                    formatter: function (cell) {
                        var row = cell.getRow().getData() || {};
                        var raw = row.fecha_inicio || row.created_at || '-';
                        return escHtml(String(raw).substring(0, 19));
                    }
                },
                {
                    title: 'Empresa',
                    field: 'nom_empr',
                    minWidth: 220,
                    formatter: function (cell) {
                        var row      = cell.getRow().getData() || {};
                        var nomFull  = row.nom_empr || row.cod_empr || '-';
                        var nomCorto = acortarTexto(nomFull, 30);
                        var sedeHtml = row.nom_centro
                            ? '<div class="small text-muted"><i class="bi bi-geo-alt me-1"></i>' + escHtml(row.nom_centro) + '</div>'
                            : '';
                        return '<span title="' + escHtml(nomFull) + '"><strong>' + escHtml(nomCorto) + '</strong></span>' + sedeHtml;
                    }
                },
                {
                    title: 'Periodo',
                    field: 'anio',
                    width: 105,
                    hozAlign: 'center',
                    formatter: function (cell) {
                        var row = cell.getRow().getData() || {};
                        return '<span class="badge bg-info text-dark">' + escHtml(row.anio) + ' - ' + pad(row.mes, 2) + '</span>';
                    }
                },
                {
                    title: 'Tipo',
                    field: 'tipo_proceso',
                    width: 105,
                    hozAlign: 'center',
                    formatter: function (cell) {
                        var val = cell.getValue();
                        if (val === 'CASCARA') {
                            return '<span class="badge bg-warning text-dark">Cáscara</span>';
                        }
                        if (val === 'MAQUILAS') {
                            return '<span class="badge bg-info text-dark">Maquilas</span>';
                        }
                        return '<span class="badge bg-primary">Ambos</span>';
                    }
                },
                {
                    title: 'Estado',
                    field: 'estado',
                    width: 120,
                    hozAlign: 'center',
                    formatter: function (cell) {
                        var val = cell.getValue();
                        if (val === 'EXITOSO') {
                            return '<span class="sic-pk-badge sic-pk-badge-ok"><i class="bi bi-check-lg"></i> Exitoso</span>';
                        }
                        if (val === 'FALLIDO') {
                            return '<span class="sic-pk-badge sic-pk-badge-err"><i class="bi bi-x-lg"></i> Caído</span>';
                        }
                        return '<span class="sic-pk-badge sic-pk-badge-run"><i class="bi bi-arrow-repeat sic-pk-spin"></i> En Proceso</span>';
                    }
                },
                {
                    title: 'Etapa',
                    field: 'etapa_fallo',
                    width: 145,
                    formatter: function (cell) {
                        var val = cell.getValue();
                        if (val) {
                            return '<span class="text-danger fw-semibold">' + escHtml(val) + '</span>';
                        }
                        return '<span class="text-success fw-semibold">Completo</span>';
                    }
                },
                {
                    title: 'Cáscara',
                    field: 'registros_cascara',
                    width: 100,
                    hozAlign: 'right',
                    sorter: 'number',
                    formatter: function (cell) {
                        return '<span class="text-success fw-semibold">' + fmtEntero(cell.getValue()) + '</span>';
                    }
                },
                {
                    title: 'Maquilas',
                    field: 'registros_maquila',
                    width: 100,
                    hozAlign: 'right',
                    sorter: 'number',
                    formatter: function (cell) {
                        return '<span class="text-primary fw-semibold">' + fmtEntero(cell.getValue()) + '</span>';
                    }
                },
                {
                    title: 'Duración',
                    field: 'tiempo_segundos',
                    width: 115,
                    hozAlign: 'right',
                    sorter: 'number',
                    formatter: function (cell) {
                        var seg = cell.getValue();
                        var tip = seg ? (Number(seg).toFixed(1) + ' s') : '0 s';
                        return '<span title="' + escHtml(tip) + '">' + formatearDuracionHMS(seg) + '</span>';
                    }
                },
                {
                    title: 'Usuario',
                    field: 'nom_usuario',
                    width: 145,
                    formatter: function (cell) {
                        var row = cell.getRow().getData() || {};
                        return '<span class="small text-muted">' + escHtml(row.nom_usuario || row.cod_usuario || 'SISTEMA') + '</span>';
                    }
                },
                {
                    title: 'Acciones',
                    field: '_acciones',
                    width: 150,
                    hozAlign: 'center',
                    headerSort: false,
                    download: false,
                    formatter: function (cell) {
                        var row      = cell.getRow().getData() || {};
                        var esFall   = (row.estado === 'FALLIDO');
                        var esActivo = (row.estado === 'EN_PROCESO');

                        var btnDet = '<button type="button" class="btn btn-sm py-0 px-1 ' + (esFall ? 'btn-danger' : 'btn-outline-secondary') + ' btn-ver-detalle" ' +
                            'data-id="' + escHtml(row.id) + '" title="Ver Detalle / Motivo">' +
                            '<i class="bi ' + (esFall ? 'bi-exclamation-circle' : 'bi-eye') + '"></i></button>';

                        var btnVal = '<button type="button" class="btn btn-sm py-0 px-1 btn-info text-white btn-validar-fila-201111" ' +
                            'data-empr="' + escHtml(row.cod_empr) + '" data-anio="' + escHtml(row.anio) + '" data-mes="' + escHtml(row.mes) + '" ' +
                            'title="Validar Compras Cuenta 241111 vs Kardex">' +
                            '<i class="bi bi-check2-square"></i></button>';

                        var btnRei = '<button type="button" class="btn btn-sm py-0 px-1 btn-primary btn-reintentar-proceso" ' +
                            'data-empr="' + escHtml(row.cod_empr) + '" data-centro="' + escHtml(row.cod_centro || 'TOD') + '" ' +
                            'data-anio="' + escHtml(row.anio) + '" data-mes="' + escHtml(row.mes) + '" ' +
                            'data-tipo="' + escHtml(row.tipo_proceso || 'COMPLETO') + '" title="Reintentar este periodo">' +
                            '<i class="bi bi-arrow-counterclockwise"></i></button>';

                        var btnCan = '<button type="button" class="btn btn-sm py-0 px-1 btn-danger btn-cancelar-proceso" ' +
                            'data-id="' + escHtml(row.id) + '" data-estado="' + escHtml(row.estado) + '" ' +
                            'title="' + escHtml(esActivo ? 'Cancelar y detener este proceso en ejecución' : 'Cancelar Proceso #' + row.id) + '">' +
                            '<i class="bi bi-x-circle"></i></button>';

                        return '<div class="d-inline-flex align-items-center gap-1">' + btnDet + btnVal + btnRei + btnCan + '</div>';
                    }
                }
            ]
        });
    }

    // -------------------------------------------------------------------------
    // Listado histórico y métricas KPI
    // -------------------------------------------------------------------------
    function actualizarMetricas(data) {
        if (!Array.isArray(data)) { return; }
        var total    = data.length;
        var exitosos = 0;
        var fallidos = 0;

        for (var i = 0; i < data.length; i++) {
            if (data[i].estado === 'EXITOSO') { exitosos++; }
            if (data[i].estado === 'FALLIDO') { fallidos++; }
        }

        $('#card_total_procesos').text(total);
        $('#card_exitosos').text(exitosos);
        $('#card_fallidos').text(fallidos);
        $('#badge_total_filas').text(total + (total === 1 ? ' registro' : ' registros'));

        if (total > 0) {
            var ult = data[0];
            $('#card_ultimo_proceso').text(ult.anio + '-' + pad(ult.mes, 2) + ' (' + ult.estado + ')');
        } else {
            $('#card_ultimo_proceso').text('Sin registros');
        }
    }

    function ajaxListarHistorico() {
        var $btn = $('#btn_aplicar_filtro');
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span>');

        $.ajax({
            url: ruta('/procesar-kardex/historico'),
            type: 'GET',
            dataType: 'json',
            data: {
                idopcion:     idopcion(),
                cod_empr:     $('#filtro_cod_empr').val() || 'TOD',
                anio:         $('#filtro_anio').val() || 'TOD',
                mes:          $('#filtro_mes').val() || 'TOD',
                tipo_proceso: $('#filtro_tipo_proceso').val() || 'TOD',
                estado:       $('#filtro_estado').val() || 'TOD'
            },
            success: function (res) {
                $btn.prop('disabled', false).html('<i class="bi bi-funnel"></i>');
                if (res && res.success) {
                    var filas = Array.isArray(res.data) ? res.data : [];
                    if (tablaHistorico) {
                        tablaHistorico.setData(filas);
                    }
                    actualizarMetricas(filas);
                } else {
                    mostrarAlerta('error', 'Error', (res && res.message) ? res.message : 'No se pudo cargar el histórico.');
                }
            },
            error: function (xhr) {
                $btn.prop('disabled', false).html('<i class="bi bi-funnel"></i>');
                if (xhr && (xhr.status === 401 || xhr.status === 419)) {
                    window.sicErrorAjax(xhr);
                }
            }
        });
    }

    // -------------------------------------------------------------------------
    // Monitoreo de proceso activo en segundo plano (banner + cronómetro + polling)
    // -------------------------------------------------------------------------
    function iniciarCronometro() {
        detenerCronometro();
        actualizarTextoCronometro();
        timerInterval = setInterval(function () {
            secondsElapsed++;
            actualizarTextoCronometro();
        }, 1000);
    }

    function actualizarTextoCronometro() {
        if (isNaN(secondsElapsed) || secondsElapsed < 0) { secondsElapsed = 0; }
        var horas = Math.floor(secondsElapsed / 3600);
        var mins  = Math.floor((secondsElapsed % 3600) / 60);
        var secs  = secondsElapsed % 60;
        var texto = (horas > 0 ? pad(horas, 2) + ':' : '') + pad(mins, 2) + ':' + pad(secs, 2);
        $('#banner_cronometro').text(texto);
    }

    function detenerCronometro() {
        if (timerInterval) {
            clearInterval(timerInterval);
            timerInterval = null;
        }
        secondsElapsed = 0;
    }

    function detenerPollingMonitoreo() {
        if (pollingInterval) {
            clearInterval(pollingInterval);
            pollingInterval = null;
        }
    }

    function ocultarBannerProcesoActivo() {
        $('#banner_detalle_sede').addClass('d-none');
        $('#banner_porcentaje_sede').addClass('d-none');
        $('#banner_proceso_activo').addClass('d-none');
    }

    function formatearEtapaBadge(etapa) {
        if (!etapa) { return 'EN CURSO'; }
        var mapa = {
            'INICIO':             'INICIO',
            'PREPARACION_SALDOS': 'PREPARACIÓN',
            'CASCARA':            'CÁSCARA',
            'MAQUILAS':           'MAQUILAS / PT',
            'CIERRE_MES':         'CIERRE DE MES',
            'ASIENTOS_CONTABLES': 'ASIENTOS CONTABLES'
        };
        return mapa[etapa] || String(etapa).replace(/_/g, ' ');
    }

    function actualizarProgresoVisual(mensaje, etapa) {
        var textoBadge = formatearEtapaBadge(etapa);
        if (etapa) {
            $('#banner_etapa_badge').text(textoBadge);
        }
        if (!mensaje) { return; }

        // Formato estructurado del comando Artisan: "[GLOBAL XX.X%] Contexto — Detalle (YY.Y% sede)"
        var matchGlobal = String(mensaje).match(/^\[GLOBAL\s+(\d+(?:\.\d+)?)%\]\s*/i);
        if (matchGlobal && matchGlobal[1]) {
            var pctGlobal = parseFloat(matchGlobal[1]);
            pctGlobal = Math.min(99.9, Math.max(ultimoPctGlobalVisual, pctGlobal));
            ultimoPctGlobalVisual = pctGlobal;

            $('#banner_barra_progreso').css('width', pctGlobal + '%');
            $('#banner_porcentaje_num').text(pctGlobal.toFixed(1) + '%');

            var resto    = String(mensaje).slice(matchGlobal[0].length).trim();
            var contexto = textoBadge;
            var detalle  = resto;

            var sepIdx = resto.indexOf(' — ');
            if (sepIdx !== -1) {
                contexto = resto.substring(0, sepIdx).trim();
                detalle  = resto.substring(sepIdx + 3).trim();
            }

            $('#banner_paso_contexto').text(contexto);
            $('#banner_texto_avance').text(detalle);

            var matchSede = detalle.match(/\((\d+(?:\.\d+)?)%\s*(?:de\s+)?sede\)/i);
            if (matchSede && matchSede[1]) {
                var pctSede = Math.min(100, Math.max(0, parseFloat(matchSede[1])));
                $('#banner_barra_sede').css('width', pctSede + '%');
                $('#banner_porcentaje_sede').text('Sede: ' + pctSede.toFixed(1) + '%').removeClass('d-none');
                $('#banner_detalle_sede').removeClass('d-none');
            } else {
                $('#banner_detalle_sede').addClass('d-none');
                $('#banner_porcentaje_sede').addClass('d-none');
            }
            return;
        }

        // Fallback para mensajes sin prefijo [GLOBAL ...]
        $('#banner_paso_contexto').text(textoBadge);
        $('#banner_texto_avance').text(mensaje);
        $('#banner_detalle_sede').addClass('d-none');
        $('#banner_porcentaje_sede').addClass('d-none');

        var matchLegacy = String(mensaje).match(/\((\d+(?:\.\d+)?)%\)/);
        if (matchLegacy && matchLegacy[1]) {
            var pct = Math.min(100, Math.max(0, parseFloat(matchLegacy[1])));
            $('#banner_barra_progreso').css('width', pct + '%');
            $('#banner_porcentaje_num').text(pct.toFixed(1) + '%');
        } else if (etapa === 'PREPARACION_SALDOS') {
            $('#banner_barra_progreso').css('width', '4%');
            $('#banner_porcentaje_num').text('4.0%');
        } else if (etapa === 'ASIENTOS_CONTABLES') {
            $('#banner_barra_progreso').css('width', '95%');
            $('#banner_porcentaje_num').text('95.0%');
        }
    }

    function mostrarBannerProcesoActivo(p) {
        if (activeProcessId !== p.id) {
            ultimoPctGlobalVisual = 0;
            $('#banner_barra_progreso').css('width', '0%');
            $('#banner_porcentaje_num').text('0.0%');
            $('#banner_paso_contexto').text('Preparando procesamiento...');
            $('#banner_detalle_sede').addClass('d-none');
            $('#banner_porcentaje_sede').addClass('d-none');
        }

        activeProcessId = p.id;
        $('#banner_badge_id').text('#' + p.id);
        $('#btn_cancelar_banner').data('id', p.id).data('estado', 'EN_PROCESO');

        var infoPeriodo = 'Empresa: ' + (p.nom_empr || p.cod_empr) + ' | Periodo: ' + p.anio + '-' + pad(p.mes, 2);
        if (p.nom_centro) {
            infoPeriodo += ' | Sede: ' + p.nom_centro;
        }
        $('#banner_empresa_periodo').text(infoPeriodo);

        var descTipo = (p.tipo_proceso === 'COMPLETO')
            ? 'Ambos (Cáscara y Maquilas)'
            : ((p.tipo_proceso === 'CASCARA') ? 'Solo Cáscara' : 'Solo Maquilas');
        $('#banner_tipo_proceso').text(descTipo);

        actualizarProgresoVisual(p.mensaje || 'Procesando en segundo plano...', p.etapa_fallo || 'EN_PROCESO');

        // Calcular segundos transcurridos desde fecha_inicio
        secondsElapsed = 0;
        if (p.fecha_inicio) {
            var strFecha = String(p.fecha_inicio).trim();
            var parsed   = Date.parse(strFecha);
            if (isNaN(parsed)) { parsed = Date.parse(strFecha.replace(' ', 'T')); }
            if (isNaN(parsed)) { parsed = Date.parse(strFecha.replace(/-/g, '/').replace('T', ' ')); }
            if (!isNaN(parsed)) {
                secondsElapsed = Math.max(0, Math.floor((Date.now() - parsed) / 1000));
            }
        }

        iniciarCronometro();
        $('#banner_proceso_activo').removeClass('d-none');
    }

    function iniciarPollingMonitoreo(id) {
        detenerPollingMonitoreo();

        pollingInterval = setInterval(function () {
            $.ajax({
                url: ruta('/procesar-kardex/detalle/' + encodeURIComponent(id)),
                type: 'GET',
                dataType: 'json',
                data: { idopcion: idopcion() },
                success: function (res) {
                    if (!res || !res.success || !res.data) { return; }
                    var d = res.data;

                    if (d.estado === 'EN_PROCESO') {
                        actualizarProgresoVisual(d.mensaje || 'Procesando en segundo plano...', d.etapa_fallo || 'EN CURSO');
                    } else if (d.estado === 'EXITOSO') {
                        detenerPollingMonitoreo();
                        detenerCronometro();
                        ultimoPctGlobalVisual = 0;
                        activeProcessId       = null;
                        $('#banner_barra_progreso').css('width', '100%');
                        $('#banner_porcentaje_num').text('100.0%');
                        ocultarBannerProcesoActivo();
                        mostrarAlerta('success', '¡Proceso Completado con Éxito!', d.mensaje || 'El procesamiento finalizó correctamente.');
                        ajaxListarHistorico();
                    } else if (d.estado === 'FALLIDO') {
                        detenerPollingMonitoreo();
                        detenerCronometro();
                        ultimoPctGlobalVisual = 0;
                        activeProcessId       = null;
                        ocultarBannerProcesoActivo();
                        mostrarAlerta('error', 'Proceso Caído / Interrumpido', d.mensaje || 'El procesamiento presentó un error.');
                        ajaxListarHistorico();
                        setTimeout(function () {
                            verDetalleProceso(d.id);
                        }, 900);
                    }
                },
                error: function () {
                    // Silencioso en reintentos de polling
                }
            });
        }, 3500);
    }

    function verificarProcesoActivo() {
        $.ajax({
            url: ruta('/procesar-kardex/proceso-activo'),
            type: 'GET',
            dataType: 'json',
            data: { idopcion: idopcion() },
            success: function (res) {
                if (res && res.success && res.data && res.data.estado === 'EN_PROCESO') {
                    mostrarBannerProcesoActivo(res.data);
                    iniciarPollingMonitoreo(res.data.id);
                } else {
                    detenerCronometro();
                    detenerPollingMonitoreo();
                    activeProcessId = null;
                    ocultarBannerProcesoActivo();
                }
            },
            error: function () {
                // Silencioso al iniciar
            }
        });
    }

    // -------------------------------------------------------------------------
    // Modal 1: Configuración y Despacho de Ejecución
    // -------------------------------------------------------------------------
    function actualizarBotonesSegunTipoProceso() {
        var tipo = $('#modal_tipo_proceso').val() || 'COMPLETO';
        if (tipo === 'CASCARA') {
            $('#alerta_validacion_cascara').removeClass('d-none');
            $('#alerta_validacion_maquilas').addClass('d-none');
            $('#icono_btn_ejecutar').attr('class', 'bi bi-check2-square');
            $('#texto_btn_ejecutar').text('Validar y Procesar');
        } else if (tipo === 'MAQUILAS') {
            $('#alerta_validacion_cascara').addClass('d-none');
            $('#alerta_validacion_maquilas').removeClass('d-none');
            $('#icono_btn_ejecutar').attr('class', 'bi bi-check2-square');
            $('#texto_btn_ejecutar').text('Validar y Procesar');
        } else {
            $('#alerta_validacion_cascara').addClass('d-none');
            $('#alerta_validacion_maquilas').addClass('d-none');
            $('#icono_btn_ejecutar').attr('class', 'bi bi-play-fill');
            $('#texto_btn_ejecutar').text('Iniciar Procesamiento');
        }
    }

    function resetModalProcesar() {
        $('#btn_ejecutar_kardex, #btn_cancelar_modal_procesar').prop('disabled', false);
        $('#modal_cod_empr, #modal_anio, #modal_mes, #modal_tipo_proceso, #modal_cod_centro').prop('disabled', false);
        $('#modal_tipo_proceso').val('COMPLETO').trigger('change');
        $('#modal_cod_centro').val('TOD').trigger('change');
        actualizarBotonesSegunTipoProceso();
    }

    function despacharProcesamientoAjax(params) {
        window.sicAjaxPost(ruta('/procesar-kardex/ejecutar'), {
            _token:       token(),
            idopcion:     idopcion(),
            cod_empr:     params.cod_empr,
            anio:         params.anio,
            mes:          params.mes,
            cod_centro:   params.cod_centro || 'TOD',
            tipo_proceso: params.tipo_proceso || 'COMPLETO'
        }, {
            mensaje: 'Despachando proceso de Kardex en segundo plano…',
            onSuccess: function (res) {
                if (res && res.success && res.data) {
                    window.sicToast('Proceso #' + res.data.id + ' iniciado en segundo plano.', 'info');
                    mostrarBannerProcesoActivo(res.data);
                    iniciarPollingMonitoreo(res.data.id);
                    ajaxListarHistorico();
                } else {
                    mostrarAlerta('warning', 'Atención', (res && res.message) ? res.message : 'No se pudo iniciar el proceso.');
                    ajaxListarHistorico();
                }
            }
        });
    }

    function ejecutarProcesamientoKardex() {
        if (!window.sicValidarForm($('#form_procesar_kardex'))) { return; }

        var codEmpr     = $('#modal_cod_empr').val();
        var anio        = $('#modal_anio').val();
        var mes         = $('#modal_mes').val();
        var codCentro   = $('#modal_cod_centro').val() || 'TOD';
        var tipoProceso = $('#modal_tipo_proceso').val() || 'COMPLETO';

        if (tipoProceso === 'CASCARA') {
            window.sicToast('Validando comprobantes de compras contra Cuenta 241111…', 'info');
            abrirModalValidacion201111(codEmpr, anio, mes);
            return;
        }

        if (tipoProceso === 'MAQUILAS') {
            window.sicToast('Validando 5 Cuentas de Producto Terminado (incl. Clase 90)…', 'info');
            abrirModalValidacionCuenta90(codEmpr, anio, mes);
            return;
        }

        // COMPLETO: confirmación directa con SweetAlert2
        var nomEmpresa = $('#modal_cod_empr option:selected').text();
        var nomMes     = $('#modal_mes option:selected').text();

        window.sicConfirmar({
            title: '¿Iniciar Procesamiento de Kardex?',
            text: 'Empresa: ' + nomEmpresa + ' | Periodo: ' + anio + ' - ' + nomMes + ' | Modalidad: Ambos Procesos (1° Cáscara y 2° Maquilas). El cálculo continuará en segundo plano aunque cierre esta ventana.',
            icon: 'question',
            confirmText: 'Sí, iniciar proceso',
            cancelText: 'Cancelar'
        }, function () {
            var m = getModal(elModalProcesar);
            if (m) { m.hide(); }
            despacharProcesamientoAjax({
                cod_empr:     codEmpr,
                anio:         anio,
                mes:          mes,
                cod_centro:   codCentro,
                tipo_proceso: tipoProceso
            });
        });
    }

    // -------------------------------------------------------------------------
    // Modal 2: Detalle de Ejecución / Auditoría de Caída
    // -------------------------------------------------------------------------
    function verDetalleProceso(id) {
        if (!id) { return; }
        window.abrircargando('Consultando detalle del proceso #' + id + '…');

        $.ajax({
            url: ruta('/procesar-kardex/detalle/' + encodeURIComponent(id)),
            type: 'GET',
            dataType: 'json',
            data: { idopcion: idopcion() },
            success: function (res) {
                window.cerrarcargando();
                if (!res || !res.success || !res.data) {
                    mostrarAlerta('error', 'Error', (res && res.message) ? res.message : 'No se pudo obtener el detalle del proceso.');
                    return;
                }

                var d        = res.data;
                var descTipo = (d.tipo_proceso === 'COMPLETO')
                    ? 'Ambos (Cáscara y Maquilas)'
                    : ((d.tipo_proceso === 'CASCARA') ? 'Solo Cáscara' : 'Solo Maquilas');

                $('#det_id').text('#' + d.id);
                $('#det_tipo_proceso').text(descTipo);
                $('#det_empresa').text(d.nom_empr || d.cod_empr || '-');
                $('#det_periodo').text(d.anio + ' - ' + pad(d.mes, 2));
                $('#det_usuario').text(d.nom_usuario || d.cod_usuario || 'SISTEMA');

                $(elModalDetalle)
                    .data('empr', d.cod_empr)
                    .data('anio', d.anio)
                    .data('mes', d.mes);

                if (d.estado === 'EXITOSO') {
                    $('#det_badge_estado').html('<span class="sic-pk-badge sic-pk-badge-ok"><i class="bi bi-check-lg"></i> Exitoso</span>');
                    $('#det_etapa_fallo').html('<span class="text-success fw-semibold">Sin caídas (100% completado)</span>');
                    $('#contenedor_motivo_error').addClass('d-none');
                } else if (d.estado === 'FALLIDO') {
                    $('#det_badge_estado').html('<span class="sic-pk-badge sic-pk-badge-err"><i class="bi bi-x-lg"></i> Caído</span>');
                    $('#det_etapa_fallo').html('<span class="text-danger fw-semibold">' + escHtml(d.etapa_fallo || 'NO ESPECIFICADA') + '</span>');
                    $('#det_motivo_error').text(d.motivo_error || 'No se registró detalle técnico.');
                    $('#contenedor_motivo_error').removeClass('d-none');
                } else {
                    $('#det_badge_estado').html('<span class="sic-pk-badge sic-pk-badge-run"><i class="bi bi-arrow-repeat sic-pk-spin"></i> En Proceso</span>');
                    $('#det_etapa_fallo').text(d.etapa_fallo || 'En ejecución…');
                    $('#contenedor_motivo_error').addClass('d-none');
                }

                var durStr = formatearDuracionHMS(d.tiempo_segundos) +
                    (d.tiempo_segundos ? (' (' + Number(d.tiempo_segundos).toFixed(1) + 's)') : '');
                $('#det_duracion').text(durStr);
                $('#det_fecha_inicio').text(d.fecha_inicio || d.created_at || '-');
                $('#det_reg_cascara').text(fmtEntero(d.registros_cascara));
                $('#det_reg_maquila').text(fmtEntero(d.registros_maquila));
                $('#det_mensaje').text(d.mensaje || 'Sin mensaje adicional.');

                var m = getModal(elModalDetalle);
                if (m) { m.show(); }
            },
            error: function (xhr) {
                window.cerrarcargando();
                window.sicErrorAjax(xhr);
            }
        });
    }

    // -------------------------------------------------------------------------
    // Modal 3: Conciliación Compras Cuenta 241111 (Cáscara)
    // -------------------------------------------------------------------------
    function htmlSpinnerModal(texto) {
        return '<div class="modal-body text-center py-5">' +
            '<div class="spinner-border text-primary" role="status"></div>' +
            '<p class="mt-3 fw-semibold text-secondary mb-0">' + escHtml(texto) + '</p>' +
            '</div>';
    }

    function htmlErrorModal(texto) {
        return '<div class="modal-header">' +
            '<h5 class="modal-title fw-bold text-white">Error de Validación</h5>' +
            '<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>' +
            '</div>' +
            '<div class="modal-body text-center py-5 text-danger">' +
            '<i class="bi bi-exclamation-triangle-fill fs-1"></i>' +
            '<p class="mt-2 fw-semibold mb-0">' + escHtml(texto) + '</p>' +
            '</div>';
    }

    function abrirModalValidacion201111(codEmpr, anio, mes) {
        $(elModalConc24)
            .data('cod_empr', codEmpr)
            .data('anio', anio)
            .data('mes', mes);

        $('#modal_conciliacion_content').html(htmlSpinnerModal('Cargando conciliación de compras de la Cuenta 241111…'));
        var m = getModal(elModalConc24);
        if (m) { m.show(); }

        $.ajax({
            url: ruta('/procesar-kardex/validar-compras-201111'),
            type: 'POST',
            dataType: 'json',
            data: {
                _token:   token(),
                idopcion: idopcion(),
                cod_empr: codEmpr,
                anio:     anio,
                mes:      mes
            },
            success: function (res) {
                if (res && res.success && res.data && res.data.html) {
                    $('#modal_conciliacion_content').html(res.data.html);
                } else {
                    $('#modal_conciliacion_content').html(htmlErrorModal((res && res.message) ? res.message : 'No se pudo cargar la conciliación.'));
                }
            },
            error: function (xhr) {
                var err = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'Error al consultar la conciliación de compras.';
                $('#modal_conciliacion_content').html(htmlErrorModal(err));
            }
        });
    }

    // -------------------------------------------------------------------------
    // Modal 4: Conciliación 5 Cuentas PT (201111, 201113, 261111, 261112, Clase 90)
    // -------------------------------------------------------------------------
    function abrirModalValidacionCuenta90(codEmpr, anio, mes) {
        $(elModalConcPt)
            .data('cod_empr', codEmpr)
            .data('anio', anio)
            .data('mes', mes);

        $('#modal_conciliacion_pt_content').html(htmlSpinnerModal('Consultando Balance General y 5 Cuentas de Producto Terminado (incl. Clase 90)…'));
        var m = getModal(elModalConcPt);
        if (m) { m.show(); }

        $.ajax({
            url: ruta('/procesar-kardex/validar-cuentas-pt'),
            type: 'POST',
            dataType: 'json',
            data: {
                _token:   token(),
                idopcion: idopcion(),
                cod_empr: codEmpr,
                anio:     anio,
                mes:      mes
            },
            success: function (res) {
                if (res && res.success && res.data && res.data.html) {
                    $('#modal_conciliacion_pt_content').html(res.data.html);
                } else {
                    $('#modal_conciliacion_pt_content').html(htmlErrorModal((res && res.message) ? res.message : 'No se pudo cargar la validación de cuentas PT.'));
                }
            },
            error: function (xhr) {
                var err = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'Error al consultar la validación de cuentas para PT.';
                $('#modal_conciliacion_pt_content').html(htmlErrorModal(err));
            }
        });
    }

    // -------------------------------------------------------------------------
    // Cancelación de proceso activo
    // -------------------------------------------------------------------------
    function cancelarProcesoKardex(id, estado) {
        if (!id) { return; }

        if (estado && estado !== 'EN_PROCESO') {
            mostrarAlerta(
                'info',
                'Proceso #' + id + ' ya finalizado',
                'Este proceso ya culminó con estado "' + estado + '" y no se encuentra en ejecución.'
            );
            return;
        }

        window.sicConfirmar({
            title: '¿Cancelar Proceso #' + id + '?',
            text: 'Se detendrá inmediatamente la ejecución en el servidor, se restaurarán los saldos iniciales del periodo y se limpiarán los cálculos parciales.',
            icon: 'warning',
            confirmText: 'Sí, cancelar proceso',
            cancelText: 'No, continuar'
        }, function () {
            window.sicAjaxPost(ruta('/procesar-kardex/cancelar/' + encodeURIComponent(id)), {
                _token:   token(),
                idopcion: idopcion()
            }, {
                mensaje: 'Deteniendo proceso #' + id + ' y restaurando saldos iniciales…',
                onSuccess: function (res) {
                    if (res && res.success) {
                        detenerPollingMonitoreo();
                        detenerCronometro();
                        ultimoPctGlobalVisual = 0;
                        activeProcessId       = null;
                        ocultarBannerProcesoActivo();
                        mostrarAlerta('success', '¡Proceso Cancelado!', res.message || 'El proceso ha sido detenido y los saldos restaurados.');
                        ajaxListarHistorico();
                    } else {
                        mostrarAlerta('warning', 'Atención', (res && res.message) ? res.message : 'No se pudo cancelar el proceso.');
                        ajaxListarHistorico();
                    }
                },
                onError: function (xhr) {
                    window.sicErrorAjax(xhr);
                    ajaxListarHistorico();
                }
            });
        });
    }

    // -------------------------------------------------------------------------
    // Eventos principales de la vista y Tabulator
    // -------------------------------------------------------------------------
    $('#btn_aplicar_filtro').on('click', function (e) {
        e.preventDefault();
        ajaxListarHistorico();
    });

    $root.on('click', '.btn-refrescar-historico', function (e) {
        e.preventDefault();
        ajaxListarHistorico();
        verificarProcesoActivo();
    });

    $root.on('click', '.btn-abrir-modal-proceso', function (e) {
        e.preventDefault();
        resetModalProcesar();
        var m = getModal(elModalProcesar);
        if (m) { m.show(); }
    });

    $('#btn_ejecutar_kardex').on('click', function (e) {
        e.preventDefault();
        ejecutarProcesamientoKardex();
    });

    $('#modal_tipo_proceso').on('change', function () {
        actualizarBotonesSegunTipoProceso();
    });

    // Acciones delegadas en filas del Tabulator
    $('#tablaHistoricoKardex').on('click', '.btn-ver-detalle', function (e) {
        e.stopPropagation();
        verDetalleProceso($(this).data('id'));
    });

    $('#tablaHistoricoKardex').on('click', '.btn-validar-fila-201111', function (e) {
        e.stopPropagation();
        abrirModalValidacion201111($(this).data('empr'), $(this).data('anio'), $(this).data('mes'));
    });

    $('#tablaHistoricoKardex').on('click', '.btn-reintentar-proceso', function (e) {
        e.stopPropagation();
        var codEmpr   = $(this).data('empr');
        var codCentro = $(this).data('centro') || 'TOD';
        var anio      = $(this).data('anio');
        var mes       = $(this).data('mes');
        var tipo      = $(this).data('tipo') || 'COMPLETO';

        resetModalProcesar();
        $('#modal_cod_empr').val(codEmpr).trigger('change');
        $('#modal_anio').val(anio).trigger('change');
        $('#modal_mes').val(mes).trigger('change');
        $('#modal_tipo_proceso').val(tipo).trigger('change');
        $('#modal_cod_centro').val(codCentro).trigger('change');

        var m = getModal(elModalProcesar);
        if (m) { m.show(); }
    });

    // Cancelar desde tabla o desde banner superior
    $(document).on('click', '.btn-cancelar-proceso', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var id     = $(this).data('id') || activeProcessId;
        var estado = $(this).data('estado');
        cancelarProcesoKardex(id, estado);
    });

    // Validaciones desde el modal de detalle
    $(document).on('click', '.btn-abrir-validacion-desde-detalle', function () {
        var codEmpr = $(elModalDetalle).data('empr') || 'TOD';
        var anio    = $(elModalDetalle).data('anio');
        var mes     = $(elModalDetalle).data('mes');
        abrirModalValidacion201111(codEmpr, anio, mes);
    });

    $(document).on('click', '.btn-abrir-validacion-pt-desde-detalle', function () {
        var codEmpr = $(elModalDetalle).data('empr') || 'TOD';
        var anio    = $(elModalDetalle).data('anio');
        var mes     = $(elModalDetalle).data('mes');
        abrirModalValidacionCuenta90(codEmpr, anio, mes);
    });

    // Confirmar y procesar desde cualquiera de los modales de validación
    $(document).on('click', '.btn-confirmar-procesar-desde-validacion', function (e) {
        e.preventDefault();

        var codEmpr     = $(elModalConcPt).data('cod_empr') || $(elModalConc24).data('cod_empr') || $('#modal_cod_empr').val();
        var anio        = $(elModalConcPt).data('anio') || $(elModalConc24).data('anio') || $('#modal_anio').val();
        var mes         = $(elModalConcPt).data('mes') || $(elModalConc24).data('mes') || $('#modal_mes').val();
        var codCentro   = $('#modal_cod_centro').val() || 'TOD';
        var tipoProceso = $('#modal_tipo_proceso').val() || 'COMPLETO';

        if (!codEmpr || !anio || !mes) {
            mostrarAlerta('warning', 'Atención', 'Seleccione la empresa y el periodo a procesar.');
            return;
        }

        var nomEmpresa = $('#modal_cod_empr option[value="' + codEmpr + '"]').text() || codEmpr;
        var descTipo   = (tipoProceso === 'COMPLETO')
            ? 'Ambos Procesos (1° Cáscara y después Maquilas)'
            : ((tipoProceso === 'CASCARA') ? 'Solo Cáscara (Materia Prima)' : 'Solo Maquilas (PT y Procesos)');

        window.sicConfirmar({
            title: '¿Confirmar Procesamiento de Kardex?',
            text: 'Empresa: ' + nomEmpresa + ' | Periodo: ' + anio + '-' + pad(mes, 2) + ' | Modalidad: ' + descTipo + '. El cálculo se ejecutará en segundo plano.',
            icon: 'question',
            confirmText: 'Sí, procesar ahora',
            cancelText: 'Cancelar'
        }, function () {
            var m24 = getModal(elModalConc24);
            var mPt = getModal(elModalConcPt);
            var mPr = getModal(elModalProcesar);
            if (m24) { m24.hide(); }
            if (mPt) { mPt.hide(); }
            if (mPr) { mPr.hide(); }

            despacharProcesamientoAjax({
                cod_empr:     codEmpr,
                anio:         anio,
                mes:          mes,
                cod_centro:   codCentro,
                tipo_proceso: tipoProceso
            });
        });
    });

    // -------------------------------------------------------------------------
    // Acordeones y filtros dentro de los modales de validación (241111 y 5 PT)
    // -------------------------------------------------------------------------
    $(document).on('click', '.acordeon-cuenta-header', function () {
        var $header  = $(this);
        var $card    = $header.closest('.sic-pk-acordeon-card');
        var $body    = $card.find('.acordeon-cuenta-body');
        var $chevron = $header.find('.acordeon-chevron-icon');

        var abrir = $body.hasClass('d-none');
        $body.toggleClass('d-none', !abrir);
        $header.toggleClass('acordeon-abierto', abrir);
        $chevron
            .toggleClass('bi-chevron-down', !abrir)
            .toggleClass('bi-chevron-up', abrir);
    });

    $(document).on('click', '#btn-expandir-todo-pt', function () {
        $('#modal_conciliacion_pt_content .acordeon-cuenta-body').removeClass('d-none');
        $('#modal_conciliacion_pt_content .acordeon-cuenta-header').addClass('acordeon-abierto');
        $('#modal_conciliacion_pt_content .acordeon-chevron-icon')
            .removeClass('bi-chevron-down')
            .addClass('bi-chevron-up');
    });

    $(document).on('click', '#btn-contraer-todo-pt', function () {
        $('#modal_conciliacion_pt_content .acordeon-cuenta-body').addClass('d-none');
        $('#modal_conciliacion_pt_content .acordeon-cuenta-header').removeClass('acordeon-abierto');
        $('#modal_conciliacion_pt_content .acordeon-chevron-icon')
            .removeClass('bi-chevron-up')
            .addClass('bi-chevron-down');
    });

    function registrarFiltroConciliacion(btnClass, tblPrefix, rowClass, tipoPrefix) {
        $(document).on('click', '.' + btnClass, function () {
            var filter  = $(this).data('filter');
            var empresa = $(this).data('empresa');
            $(this).closest('div').find('.' + btnClass).removeClass('active');
            $(this).addClass('active');

            var $tabla = $('#' + tblPrefix + empresa);
            var $filas = $tabla.find('tbody tr.' + rowClass);
            if (filter === 'all') {
                $filas.removeClass('d-none');
            } else {
                $filas.addClass('d-none');
                $tabla.find('tbody tr.' + tipoPrefix + filter).removeClass('d-none');
            }
        });
    }

    registrarFiltroConciliacion('btn-filtro-conciliacion',        'tabla_conciliacion_',        'fila-conciliacion',        'fila-tipo-');
    registrarFiltroConciliacion('btn-filtro-conciliacion-201111', 'tabla_conciliacion_201111_', 'fila-conciliacion-201111', 'fila-tipo-20-');
    registrarFiltroConciliacion('btn-filtro-conciliacion-201113', 'tabla_conciliacion_201113_', 'fila-conciliacion-201113', 'fila-tipo-13-');
    registrarFiltroConciliacion('btn-filtro-conciliacion-261111', 'tabla_conciliacion_261111_', 'fila-conciliacion-261111', 'fila-tipo-26-');
    registrarFiltroConciliacion('btn-filtro-conciliacion-261112', 'tabla_conciliacion_261112_', 'fila-conciliacion-261112', 'fila-tipo-12-');
    registrarFiltroConciliacion('btn-filtro-conciliacion-pt',     'tabla_conciliacion_pt_',     'fila-conciliacion-pt',     'fila-tipo-pt-');

    // -------------------------------------------------------------------------
    // Modal 5: Asignación de Proceso a Cuenta Clase 90 (dbo.Cif_Produccion)
    // -------------------------------------------------------------------------
    $(document).on('click', '.btn-asignar-cif', function (e) {
        e.preventDefault();

        var $btn       = $(this);
        var codEmpr    = $btn.data('empresa') || '';
        var anio       = $btn.data('anio') || '';
        var mes        = $btn.data('mes') || '';
        var cuenta     = $btn.data('cuenta') || '';
        var nombre     = $btn.data('nombre') || '';
        var diferencia = parseFloat($btn.data('diferencia')) || 0;
        var contable   = parseFloat($btn.data('saldo-contable')) || 0;
        var prorrateo  = parseFloat($btn.data('costo-prorateado')) || 0;

        listaPendientesCifActual = [];

        $('#asig_cod_empr').val(codEmpr);
        $('#asig_anio').val(anio);
        $('#asig_mes').val(mes);
        $('#asig_cuenta').val(cuenta);
        $('#asig_modo').val('nuevo');
        $('#asig_referencia').val('');

        $('#asig_txt_cuenta').text(cuenta);
        $('#asig_txt_nombre').text(nombre);
        $('#asig_txt_diferencia').text(fmtMoneda(Math.abs(diferencia)));
        $('#asig_txt_contable').text(fmtMoneda(contable));
        $('#asig_txt_prorrateado').text(fmtMoneda(prorrateo));

        $('#asig_saldo').val(Math.abs(diferencia).toFixed(2));
        $('#asig_serie_numero').val('');
        $('#asig_ruc_dni').val('');
        $('#asig_nombre_empresa').val('');
        $('#asig_nombre').val(nombre);
        $('#asig_proceso').val('');
        $('#asig_proceso_otro').val('');
        $('#div-proceso-otro').addClass('d-none');
        $('#asig_cod_centro').val('CEN0000000000001');

        $('#asig_sel_pendiente').html('<option value="">-- [Crear nuevo registro independiente] --</option>');
        $('#contenedor-pendientes-sin-proceso').addClass('d-none');

        var m = getModal(elModalAsigCif);
        if (m) { m.show(); }

        $.ajax({
            url: ruta('/procesar-kardex/cif-produccion/obtener-pendientes'),
            type: 'GET',
            dataType: 'json',
            data: {
                idopcion: idopcion(),
                cod_empr: codEmpr,
                anio:     anio,
                mes:      mes,
                cuenta:   cuenta
            },
            success: function (res) {
                if (res && res.success && res.data && Array.isArray(res.data.pendientes) && res.data.pendientes.length > 0) {
                    listaPendientesCifActual = res.data.pendientes;
                    var opts = '<option value="">-- [Crear nuevo registro independiente] --</option>';

                    for (var i = 0; i < res.data.pendientes.length; i++) {
                        var item = res.data.pendientes[i];
                        var doc  = item.SERIE_NUMERO ? item.SERIE_NUMERO : (item.referencia ? item.referencia : 'S/N');
                        var prov = item.NOMBRE_EMPRESA ? (' | ' + String(item.NOMBRE_EMPRESA).substring(0, 30)) : '';
                        var mnt  = parseFloat(item.saldo) || 0;
                        opts += '<option value="' + escHtml(item.referencia) + '">Doc: ' + escHtml(doc) + ' (S/ ' + mnt.toFixed(2) + ')' + escHtml(prov) + '</option>';
                    }

                    $('#asig_sel_pendiente').html(opts);
                    $('#contenedor-pendientes-sin-proceso').removeClass('d-none');

                    if (res.data.pendientes.length === 1) {
                        $('#asig_sel_pendiente').val(res.data.pendientes[0].referencia).trigger('change');
                    }
                }
            },
            error: function () {
                // No bloquea el registro manual
            }
        });
    });

    $(document).on('change', '#asig_sel_pendiente', function () {
        var ref = $(this).val();
        if (ref && listaPendientesCifActual.length > 0) {
            var item = listaPendientesCifActual.find(function (p) { return p.referencia === ref; });
            if (item) {
                $('#asig_modo').val('actualizar');
                $('#asig_referencia').val(item.referencia);
                $('#asig_saldo').val((parseFloat(item.saldo) || 0).toFixed(2));
                $('#asig_serie_numero').val(item.SERIE_NUMERO || '');
                $('#asig_ruc_dni').val(item.RUC_DNI || '');
                $('#asig_nombre_empresa').val(item.NOMBRE_EMPRESA || '');
                $('#asig_nombre').val(item.nombre || $('#asig_txt_nombre').text());
                if (item.COD_CENTRO) {
                    $('#asig_cod_centro').val(item.COD_CENTRO);
                }
                return;
            }
        }

        $('#asig_modo').val('nuevo');
        $('#asig_referencia').val('');
        var dif = $('#asig_txt_diferencia').text().replace(/[^\d.]/g, '');
        if (dif) {
            $('#asig_saldo').val(parseFloat(dif).toFixed(2));
        }
        $('#asig_serie_numero').val('');
        $('#asig_ruc_dni').val('');
        $('#asig_nombre_empresa').val('');
        $('#asig_nombre').val($('#asig_txt_nombre').text());
    });

    $(document).on('change', '#asig_proceso', function () {
        if ($(this).val() === 'OTRO') {
            $('#div-proceso-otro').removeClass('d-none');
            $('#asig_proceso_otro').trigger('focus');
        } else {
            $('#div-proceso-otro').addClass('d-none');
        }
    });

    $(document).on('submit', '#form-asignar-cif-produccion', function (e) {
        e.preventDefault();

        var $form = $(this);
        if (!window.sicValidarForm($form)) { return; }

        var codEmpr    = $('#asig_cod_empr').val();
        var anio       = $('#asig_anio').val();
        var mes        = $('#asig_mes').val();
        var cuenta     = $('#asig_cuenta').val();
        var modo       = $('#asig_modo').val() || 'nuevo';
        var referencia = $('#asig_referencia').val() || '';
        var codCentro  = $('#asig_cod_centro').val();
        var proceso    = $('#asig_proceso').val();
        var saldo      = parseFloat($('#asig_saldo').val()) || 0;
        var serieNum   = $.trim($('#asig_serie_numero').val());
        var rucDni     = $.trim($('#asig_ruc_dni').val());
        var nomEmpr    = $.trim($('#asig_nombre_empresa').val());
        var nombre     = $.trim($('#asig_nombre').val());

        if (proceso === 'OTRO') {
            proceso = $.trim($('#asig_proceso_otro').val()).toUpperCase();
            if (!proceso) {
                mostrarAlerta('warning', 'Validación', 'Especifique el nombre del proceso personalizado.');
                $('#asig_proceso_otro').trigger('focus');
                return;
            }
        }

        if (saldo <= 0) {
            mostrarAlerta('warning', 'Validación', 'El importe o saldo debe ser mayor a 0.00.');
            $('#asig_saldo').trigger('focus');
            return;
        }

        var accionTxt = (modo === 'actualizar') ? 'actualizar la asignación' : 'registrar la asignación manual';
        window.sicConfirmar({
            title: '¿Guardar Asignación en Cif Producción?',
            text: 'Se va a ' + accionTxt + ' de la cuenta ' + cuenta + ' al proceso ' + proceso + ' por ' + fmtMoneda(saldo) + '.',
            icon: 'question',
            confirmText: 'Sí, guardar',
            cancelText: 'Cancelar'
        }, function () {
            window.sicAjaxPost(ruta('/procesar-kardex/cif-produccion/guardar-asignacion'), {
                _token:         token(),
                idopcion:       idopcion(),
                cod_empr:       codEmpr,
                anio:           anio,
                mes:            mes,
                cuenta:         cuenta,
                modo:           modo,
                referencia:     referencia,
                cod_centro:     codCentro,
                proceso:        proceso,
                saldo:          saldo,
                serie_numero:   serieNum,
                ruc_dni:        rucDni,
                nombre_empresa: nomEmpr,
                nombre:         nombre
            }, {
                mensaje: 'Guardando asignación en dbo.Cif_Produccion…',
                btn: '#btn-guardar-asignacion-cif',
                onSuccess: function (res) {
                    if (res && res.success) {
                        var m = getModal(elModalAsigCif);
                        if (m) { m.hide(); }
                        window.sicToast(res.message || 'Asignación registrada exitosamente.', 'success');

                        // Recargar el modal de conciliación PT preservando el ámbito original (empresa o TOD)
                        var emprRecarga = $(elModalConcPt).data('cod_empr') || codEmpr;
                        var anioRecarga = $(elModalConcPt).data('anio') || anio;
                        var mesRecarga  = $(elModalConcPt).data('mes') || mes;
                        if (emprRecarga && anioRecarga && mesRecarga) {
                            abrirModalValidacionCuenta90(emprRecarga, anioRecarga, mesRecarga);
                        }
                    } else {
                        mostrarAlerta('error', 'Error al Guardar', (res && res.message) ? res.message : 'No se pudo guardar la asignación.');
                    }
                }
            });
        });
    });

    // Eliminar registros de Cif Producción vía AJAX (cuando Saldo Contable = 0.00)
    $(document).on('click', '.btn-eliminar-cif', function (e) {
        e.preventDefault();

        var $btn         = $(this);
        var codEmpr      = $btn.data('empresa') || '';
        var nomEmpr      = $btn.data('nom-empresa') || codEmpr;
        var anio         = $btn.data('anio') || '';
        var mes          = $btn.data('mes') || '';
        var cuenta       = $btn.data('cuenta') || '';
        var nombre       = $btn.data('nombre') || '';
        var costoPror    = parseFloat($btn.data('costo-prorateado')) || 0;
        var saldoSinProc = parseFloat($btn.data('saldo-sin-proceso')) || 0;
        var montoTotal   = costoPror + saldoSinProc;

        if (!codEmpr || !anio || !mes || !cuenta) {
            mostrarAlerta('warning', 'Validación', 'Faltan datos requeridos para eliminar el registro CIF.');
            return;
        }

        var periodoTxt = anio + '-' + pad(mes, 2);
        var montoTxt   = fmtMoneda(montoTotal);

        window.sicConfirmar({
            title: '¿Eliminar registros CIF?',
            text: 'Se eliminarán los registros de la cuenta ' + cuenta + ' (' + nombre + ') en dbo.Cif_Produccion para ' + nomEmpr + ' (' + periodoTxt + ') por ' + montoTxt + '. ¿Desea continuar?',
            icon: 'warning',
            confirmText: 'Sí, eliminar CIF',
            cancelText: 'Cancelar'
        }, function () {
            window.sicAjaxPost(ruta('/procesar-kardex/cif-produccion/eliminar'), {
                _token:   token(),
                idopcion: idopcion(),
                cod_empr: codEmpr,
                anio:     anio,
                mes:      mes,
                cuenta:   cuenta
            }, {
                mensaje: 'Eliminando registros en dbo.Cif_Produccion…',
                onSuccess: function (res) {
                    if (res && res.success) {
                        window.sicToast(res.message || 'Registros eliminados de Cif_Produccion exitosamente.', 'success');

                        // Recargar el modal de conciliación PT preservando el ámbito original (empresa o TOD)
                        var emprRecarga = $(elModalConcPt).data('cod_empr') || codEmpr;
                        var anioRecarga = $(elModalConcPt).data('anio') || anio;
                        var mesRecarga  = $(elModalConcPt).data('mes') || mes;
                        if (emprRecarga && anioRecarga && mesRecarga) {
                            abrirModalValidacionCuenta90(emprRecarga, anioRecarga, mesRecarga);
                        }
                    } else {
                        mostrarAlerta('error', 'No se pudo eliminar', (res && res.message) ? res.message : 'No se pudo eliminar el registro CIF.');
                    }
                }
            });
        });
    });

    // -------------------------------------------------------------------------
    // Arranque inicial
    // -------------------------------------------------------------------------
    crearTablaHistorico();
    ajaxListarHistorico();
    verificarProcesoActivo();
});
