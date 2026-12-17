/* =========================================================================
   Opción: Servicio Contabilidad  (gestion-servicio-contabilidad)
   Migrado desde meta/public/js/categoriaserviciocontabilidad/categoriaserviciocontabilidad.js
   Usa helpers globales SIC (general.js):
   sicCrearTabla, sicDescargarExcel, sicAjaxPost, sicValidarForm, sicConfirmar, sicToast, sicInitSelect2
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#serviciocontabilidad');
    if (!$root.length) { return; }

    var modalEl       = document.getElementById('modalServicioContabilidad');
    var $modalContent = $('#modalServicioContabilidadContent');
    var tablaEl       = document.getElementById('tablaServicioContabilidad');
    var tabla         = null;

    function token()     { return $('#token').val(); }
    function idopcion()  { return $('#idopcion').val(); }
    function categoria() { return $('#categoria').val() || ''; }

    sicInitSelect2($root);

    // ── Tabla Tabulator estandarizada ───────────────────────────────────
    var datosIniciales = [];
    try { datosIniciales = JSON.parse(tablaEl.getAttribute('data-servicios') || '[]'); } catch (e) {}

    tabla = sicCrearTabla(tablaEl, {
        data: datosIniciales,
        placeholder: 'No se encontraron servicios de contabilidad.',
        rowFormatter: function (row) {
            var d = row.getData();
            var el = row.getElement();
            el.classList.toggle('sic-row-inactivo', Number(d.COD_ESTADO) === 0);
        },
        onDblClick: function (data) {
            if (Number(data.COD_ESTADO) === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Registro desactivado',
                    text: 'Los registros desactivados ya no pueden ser modificados.',
                    confirmButtonColor: '#1d3a6d'
                });
                return;
            }
            abrirModal(2, data.COD_SERV_CONT);
        },
        columns: [
            {
                title: 'CÓDIGO', field: 'COD_SERV_CONT', width: 145, frozen: true,
                headerFilter: 'input', headerFilterPlaceholder: 'Código…',
                formatter: function (cell) {
                    var v = cell.getValue() || '';
                    return '<span class="sic-badge-cuenta">' + $('<span>').text(v).html() + '</span>';
                }
            },
            {
                title: 'NOMBRE CATEGORÍA', field: 'TXT_CAT_SERV_CONT', minWidth: 220,
                headerFilter: 'input', headerFilterPlaceholder: 'Categoría…'
            },
            {
                title: 'NOMBRE SERVICIO', field: 'NOM_SERVICIO', minWidth: 280, frozen: true,
                headerFilter: 'input', headerFilterPlaceholder: 'Buscar servicio…'
            },
            {
                title: 'ESTADO', field: 'COD_ESTADO', width: 130, hozAlign: 'center',
                formatter: function (cell) {
                    var activo = Number(cell.getValue()) === 1;
                    return activo
                        ? '<span class="sic-badge-estado sic-badge-activo"><i class="bi bi-check-circle-fill"></i> Activo</span>'
                        : '<span class="sic-badge-estado sic-badge-inactivo"><i class="bi bi-x-circle-fill"></i> Desactivado</span>';
                }
            },
            {
                title: 'USUARIO CREACIÓN', field: 'COD_USUARIO_CREA_AUD', minWidth: 165,
                formatter: function (cell) {
                    var d = cell.getRow().getData();
                    return $('<span>').text(d.TXT_USUARIO_CREA || d.COD_USUARIO_CREA_AUD || '').html();
                }
            },
            {
                title: 'USUARIO MODIFICACIÓN', field: 'COD_USUARIO_MODIF_AUD', minWidth: 175,
                formatter: function (cell) {
                    var d = cell.getRow().getData();
                    return $('<span>').text(d.TXT_USUARIO_MODIF || d.COD_USUARIO_MODIF_AUD || '').html();
                }
            }
        ]
    });

    // ── Listar / buscar ─────────────────────────────────────────────────
    function recargarLista() {
        sicAjaxPost('/ajax-listar-servicio-contabilidad', {
            _token: token(), idopcion: idopcion(), categoria: categoria()
        }, {
            mensaje: 'Consultando servicios de contabilidad…',
            onSuccess: function (r) {
                if (r.success && tabla) {
                    tabla.setData(r.data || []);
                    aplicarFiltro();
                } else {
                    sicToast(r.message || 'No se pudo cargar la lista.', 'error');
                }
            }
        });
    }

    $root.on('click', '.buscarservicio', function (e) { e.preventDefault(); recargarLista(); });
    $('#categoria').on('change', recargarLista);

    // ── Descargar Excel (.xlsx con estilos SIC) ─────────────────────────
    $root.on('click', '.descargarservicio', function (e) {
        e.preventDefault();
        sicDescargarExcel(tabla, 'SERVICIOS_CONTABILIDAD', 'SERVICIOS');
    });

    // ── Filtro global rápido sobre Tabulator ────────────────────────────
    function aplicarFiltro() {
        if (!tabla) { return; }
        var q = ($('#filtroServicioContabilidad').val() || '').toLowerCase().trim();
        if (!q) { tabla.clearFilter(); return; }
        tabla.setFilter(function (data) {
            return ['COD_SERV_CONT', 'TXT_CAT_SERV_CONT', 'NOM_SERVICIO', 'TXT_USUARIO_CREA', 'COD_USUARIO_CREA_AUD', 'TXT_USUARIO_MODIF', 'COD_USUARIO_MODIF_AUD']
                .some(function (k) { return String(data[k] || '').toLowerCase().indexOf(q) !== -1; });
        });
    }
    $('#filtroServicioContabilidad').on('input', aplicarFiltro);

    // ── Modal (alta indicador=1 / modificación indicador=2) ─────────────
    function abrirModal(indicador, servicioId) {
        sicAjaxPost('/ajax-listar-detalle-servicio-contabilidad', {
            _token: token(),
            idopcion: idopcion(),
            indicador: indicador,
            data_servicio_id: servicioId || ''
        }, {
            mensaje: 'Cargando formulario de servicio…',
            onSuccess: function (html) {
                $modalContent.html(html);
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
                sicInitSelect2($modalContent, modalEl);
            }
        });
    }

    $root.on('click', '.agregarservicio', function (e) {
        e.preventDefault();
        abrirModal(1, '');
    });

    // ── Guardar (con validación jQuery + confirmación previa + Toast) ───
    $(document).on('submit', '#formServicioContabilidad', function (e) {
        e.preventDefault();
        var $form = $(this);
        if (!sicValidarForm($form)) { return; }

        var esEdicion   = Number($('#ind_registro').val()) === 2;
        var desactivado = String($('#estado_servicio').val()) === '0';

        var opts = esEdicion
            ? {
                title: desactivado ? '¿Desactivar este servicio?' : '¿Guardar cambios del servicio?',
                text: desactivado
                    ? 'Al desactivar el servicio ya no podrá ser modificado posteriormente.'
                    : 'Se actualizarán los datos del servicio de contabilidad.',
                icon: desactivado ? 'warning' : 'question',
                confirmText: desactivado ? 'Sí, desactivar' : 'Sí, actualizar'
            }
            : {
                title: '¿Registrar nuevo servicio?',
                text: 'Se agregará el servicio al catálogo de contabilidad.',
                confirmText: 'Sí, registrar'
            };

        sicConfirmar(opts, function () {
            sicAjaxPost($form.attr('action'), $form.serialize(), {
                mensaje: 'Guardando servicio…',
                btn: $form.find('button[type=submit]'),
                onSuccess: function (r) {
                    if (r.success) {
                        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                        sicToast(r.message, 'success');
                        recargarLista();
                    } else {
                        Swal.fire({ icon: 'error', title: 'Atención', text: r.message || 'No se pudo guardar.', confirmButtonColor: '#1d3a6d' });
                    }
                }
            });
        });
    });
});
