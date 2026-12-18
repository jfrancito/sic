/* =========================================================================
   Opción: Categoría Servicio Contabilidad  (gestion-categoria-servicio-contabilidad)
   Migrado desde meta/public/js/categoriaserviciocontabilidad/categoriaserviciocontabilidad.js
   Respeta el MISMO orden y las MISMAS 3 columnas visibles exactas de meta:
     1) NOMBRE CATEGORÍA
     2) CÓDIGO USUARIO CREACIÓN
     3) CÓDIGO USUARIO MODIFICACIÓN
   ========================================================================= */
$(function () {
    'use strict';

    var $root = $('#categoriaserviciocontabilidad');
    if (!$root.length) { return; }

    var modalEl       = document.getElementById('modalCategoriaServicioContabilidad');
    var $modalContent = $('#modalCategoriaServicioContabilidadContent');
    var tablaEl       = document.getElementById('tablaCategoriaServicioContabilidad');
    var tabla         = null;

    function token()    { return $('#token').val(); }
    function idopcion() { return $('#idopcion').val(); }

    // ── Tabla Tabulator (3 columnas visibles exactas de meta) ───────────
    var datosIniciales = [];
    try { datosIniciales = JSON.parse(tablaEl.getAttribute('data-categorias') || '[]'); } catch (e) {}

    tabla = sicCrearTabla(tablaEl, {
        data: datosIniciales,
        placeholder: 'No se encontraron categorías de servicio de contabilidad.',
        rowFormatter: function (row) {
            var d = row.getData();
            row.getElement().classList.toggle('sic-row-inactivo', Number(d.COD_ESTADO) === 0);
        },
        onDblClick: function (data) {
            if (Number(data.COD_ESTADO) === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Registro inactivo',
                    text: 'LOS REGISTROS ELIMINADOS YA NO PUEDEN SER MODIFICADOS',
                    confirmButtonColor: '#1d3a6d'
                });
                return;
            }
            abrirModal(2, data.COD_CAT_SERV_CONT);
        },
        columns: [
            {
                title: 'NOMBRE CATEGORÍA', field: 'NOM_CATEGORIA', minWidth: 280, frozen: true,
                headerFilter: 'input', headerFilterPlaceholder: 'Buscar categoría…'
            },
            {
                title: 'CÓDIGO USUARIO CREACIÓN', field: 'COD_USUARIO_CREA_AUD', minWidth: 210,
                headerFilter: 'input', headerFilterPlaceholder: 'Usuario creación…'
            },
            {
                title: 'CÓDIGO USUARIO MODIFICACIÓN', field: 'COD_USUARIO_MODIF_AUD', minWidth: 220,
                headerFilter: 'input', headerFilterPlaceholder: 'Usuario modificación…'
            }
        ]
    });

    // ── Listar / buscar ─────────────────────────────────────────────────
    function recargarLista() {
        sicAjaxPost('/ajax-listar-categoria-servicio-contabilidad', {
            _token: token(), idopcion: idopcion()
        }, {
            mensaje: 'Consultando categorías de servicio…',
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

    $root.on('click', '.buscarcategoriaservicio', function (e) { e.preventDefault(); recargarLista(); });

    // ── Descargar Excel (.xlsx con estilos SIC) ─────────────────────────
    $root.on('click', '.descargarcategoriaservicio', function (e) {
        e.preventDefault();
        sicDescargarExcel(tabla, 'CATEGORIA_SERVICIO_CONTABILIDAD', 'CATEGORIAS');
    });

    // ── Filtro global rápido ────────────────────────────────────────────
    function aplicarFiltro() {
        if (!tabla) { return; }
        var q = ($('#filtroCategoriaServicio').val() || '').toLowerCase().trim();
        if (!q) { tabla.clearFilter(); return; }
        tabla.setFilter(function (data) {
            return ['NOM_CATEGORIA', 'COD_USUARIO_CREA_AUD', 'COD_USUARIO_MODIF_AUD']
                .some(function (k) { return String(data[k] || '').toLowerCase().indexOf(q) !== -1; });
        });
    }
    $('#filtroCategoriaServicio').on('input', aplicarFiltro);

    // ── Modal (alta indicador=1 / modificación indicador=2) ─────────────
    function abrirModal(indicador, categoriaId) {
        sicAjaxPost('/ajax-listar-detalle-categoria-servicio-contabilidad', {
            _token: token(),
            idopcion: idopcion(),
            indicador: indicador,
            data_categoria_id: categoriaId || ''
        }, {
            mensaje: 'Cargando formulario de categoría…',
            onSuccess: function (html) {
                $modalContent.html(html);
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
                sicInitSelect2($modalContent, modalEl);
            }
        });
    }

    $root.on('click', '.agregarcategoriaservicio', function (e) {
        e.preventDefault();
        abrirModal(1, '');
    });

    // ── Guardar (con validación jQuery + confirmación previa + Toast) ───
    $(document).on('submit', '#formCategoriaServicioContabilidad', function (e) {
        e.preventDefault();
        var $form = $(this);
        if (!sicValidarForm($form)) { return; }

        var esEdicion   = Number($('#ind_registro').val()) === 2;
        var desactivado = String($('#estado_categoria').val()) === '0';

        var opts = esEdicion
            ? {
                title: desactivado ? '¿Desactivar esta categoría?' : '¿Guardar cambios de la categoría?',
                text: desactivado
                    ? 'Al desactivar la categoría ya no podrá ser modificada posteriormente.'
                    : 'Se actualizará el nombre y estado de la categoría.',
                icon: desactivado ? 'warning' : 'question',
                confirmText: desactivado ? 'Sí, desactivar' : 'Sí, actualizar'
            }
            : {
                title: '¿Registrar nueva categoría?',
                text: 'Se agregará la nueva categoría de servicio contable.',
                confirmText: 'Sí, registrar'
            };

        sicConfirmar(opts, function () {
            sicAjaxPost($form.attr('action'), $form.serialize(), {
                mensaje: 'Guardando categoría…',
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
