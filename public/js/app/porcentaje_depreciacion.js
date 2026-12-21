/**
 * Configuración de Porcentaje de Depreciación (porcentaje-depreciacion)
 * Tabla: WEB.categoriaactivofijo
 * Motor de tablas: Tabulator (vía sicCrearTabla en general.js)
 */
$(function () {
    'use strict';

    var $root = $('#porcentajedepreciacion');
    if (!$root.length) { return; }

    var token    = $('#token').val() || $('meta[name="csrf-token"]').attr('content');
    var idopcion = $root.data('idopcion') || $('#idopcion').val();
    var modalEl  = document.getElementById('modalEditarCuentasCategoria');
    var bsModal  = modalEl ? bootstrap.Modal.getOrCreateInstance(modalEl) : null;
    var tabla    = null;

    function escapeHtml(str) {
        return $('<span>').text(str == null ? '' : String(str)).html();
    }

    function fmtCuenta(cell) {
        var v = String(cell.getValue() || '').trim();
        return v !== ''
            ? '<span class="sic-badge-cuenta">' + escapeHtml(v) + '</span>'
            : '<span class="text-muted">-</span>';
    }

    // Inicializar Select2 dentro del modal
    if (modalEl) {
        sicInitSelect2($(modalEl), modalEl);
    }

    function inicializarTabla() {
        var $el = $('#tablaPorcentajeDepreciacion');
        if (!$el.length) { return; }

        var datos = [];
        try {
            var raw = $el.attr('data-datos');
            datos = raw ? JSON.parse(raw) : [];
        } catch (e) { datos = []; }

        // Columnas y orden exactos de meta (alistaporcentajedepreciacion.blade.php):
        // 1. # | 2. CÓDIGO | 3. CATEGORÍA ACTIVO FIJO | 4. DESCRIPCIÓN | 5. CTA. ACTIVO | 6. CTA. HABER (DEP.)
        // 7. CTA. ADMI | 8. CTA. VTAS | 9. CTA. PROD | 10. DEP. AUT. | 11. TASA DEPR. (%) | 12. EDITAR
        tabla = sicCrearTabla('#tablaPorcentajeDepreciacion', {
            data: datos,
            placeholder: 'No se encontraron categorías de activo fijo.',
            onDblClick: function (d) {
                abrirModalEditar(d);
            },
            columns: [
                { title: '#', field: 'item', width: 58, hozAlign: 'center', headerHozAlign: 'center' },
                {
                    title: 'CÓDIGO',
                    field: 'id',
                    width: 140,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    formatter: function (cell) {
                        return '<span class="sic-badge-cuenta">' + escapeHtml(cell.getValue()) + '</span>';
                    }
                },
                {
                    title: 'CATEGORÍA ACTIVO FIJO',
                    field: 'nombre',
                    minWidth: 210,
                    widthGrow: 1,
                    formatter: function (cell) {
                        return '<span class="fw-semibold">' + escapeHtml(cell.getValue()) + '</span>';
                    }
                },
                { title: 'DESCRIPCIÓN', field: 'descripcion', minWidth: 200, widthGrow: 1 },
                { title: 'CTA. ACTIVO', field: 'cuenta_activo', width: 115, hozAlign: 'center', headerHozAlign: 'center', formatter: fmtCuenta },
                { title: 'CTA. HABER (DEP.)', field: 'cuenta_haber', width: 135, hozAlign: 'center', headerHozAlign: 'center', formatter: fmtCuenta },
                { title: 'CTA. ADMI', field: 'cuenta_debe_admi', width: 110, hozAlign: 'center', headerHozAlign: 'center', formatter: fmtCuenta },
                { title: 'CTA. VTAS', field: 'cuenta_debe_vtas', width: 110, hozAlign: 'center', headerHozAlign: 'center', formatter: fmtCuenta },
                { title: 'CTA. PROD', field: 'cuenta_debe_prod', width: 110, hozAlign: 'center', headerHozAlign: 'center', formatter: fmtCuenta },
                {
                    title: 'DEP. AUT.',
                    field: 'dep_aut_texto',
                    width: 95,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    formatter: function (cell) {
                        var si  = Number(cell.getRow().getData().inddepaut) === 1;
                        var cls = si ? 'sic-badge-activo' : 'sic-badge-neutro';
                        return '<span class="sic-badge-estado ' + cls + '">' + (si ? 'SÍ' : 'NO') + '</span>';
                    }
                },
                {
                    title: 'TASA DEPR. (%)',
                    field: 'tasa_depreciacion',
                    width: 130,
                    hozAlign: 'right',
                    headerHozAlign: 'right',
                    cssClass: 'sic-num',
                    formatter: function (cell) {
                        var v = parseFloat(cell.getValue() || 0).toFixed(2);
                        return '<span class="fw-bold">' + v + ' %</span>';
                    }
                },
                {
                    title: 'EDITAR',
                    field: 'id',
                    width: 95,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    headerSort: false,
                    download: false,
                    formatter: function (cell) {
                        var id = escapeHtml(cell.getValue());
                        return '<button type="button" class="sic-btn-xs sic-btn-xs-edit js-editar-categoria" data-id="' + id + '" title="Editar cuentas y tasa">' +
                            '<i class="bi bi-pencil-square"></i> Editar' +
                        '</button>';
                    }
                }
            ]
        });
    }

    function aplicarFiltro() {
        if (!tabla) { return; }
        var q = ($('input[name="filtroPorcentajeDepreciacion"]').val() || '').toLowerCase().trim();
        if (!q) { tabla.clearFilter(); return; }
        tabla.setFilter(function (d) {
            return ['id', 'nombre', 'descripcion', 'cuenta_activo', 'cuenta_haber', 'cuenta_debe_admi', 'cuenta_debe_vtas', 'cuenta_debe_prod', 'dep_aut_texto', 'tasa_depreciacion']
                .some(function (k) { return String(d[k] || '').toLowerCase().indexOf(q) !== -1; });
        });
    }

    function abrirModalEditar(d) {
        if (!d || !bsModal) { return; }

        $('#modal_cat_id').val(d.id || '');
        $('#modalCatCodigoPill').text(d.id || '');
        $('#modalCatNombrePill').text(d.nombre || '');

        $('#modal_cuenta_activo').val(d.cuenta_activo || '').trigger('change.select2');
        $('#modal_cuenta_haber').val(d.cuenta_haber || '').trigger('change.select2');
        $('#modal_cuenta_debe_admi').val(d.cuenta_debe_admi || '').trigger('change.select2');
        $('#modal_cuenta_debe_vtas').val(d.cuenta_debe_vtas || '').trigger('change.select2');
        $('#modal_cuenta_debe_prod').val(d.cuenta_debe_prod || '').trigger('change.select2');
        $('#modal_tasa_depreciacion').val(parseFloat(d.tasa_depreciacion || 0).toFixed(2));
        $('#formEditarCuentasCategoria .sic-is-invalid').removeClass('sic-is-invalid');

        bsModal.show();
    }

    function recargarTabla(silencioso) {
        sicAjaxPost('/ajax-listar-porcentaje-depreciacion', {
            _token: token,
            idopcion: idopcion
        }, {
            mensaje: 'Sincronizando categorías de activo fijo…',
            loader: !silencioso,
            onSuccess: function (res) {
                if (res && res.success && tabla) {
                    tabla.replaceData(res.data || []).then(aplicarFiltro);
                    if (!silencioso) {
                        sicToast('Datos sincronizados (' + (res.data ? res.data.length : 0) + ' categorías)');
                    }
                }
            }
        });
    }

    $('#tablaPorcentajeDepreciacion').on('click', '.js-editar-categoria', function (e) {
        e.stopPropagation();
        var id = String($(this).data('id') || '');
        if (!tabla) { return; }
        var row = tabla.getData().find(function (r) { return String(r.id) === id; });
        if (row) { abrirModalEditar(row); }
    });

    $('#formEditarCuentasCategoria').on('submit', function (e) {
        e.preventDefault();
        var $form = $(this);
        if (!sicValidarForm($form)) { return; }

        var tasa = parseFloat(String($('#modal_tasa_depreciacion').val() || '').replace(/,/g, ''));
        if (isNaN(tasa) || tasa < 0 || tasa > 100) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Validación',
                    text: 'La tasa de depreciación debe estar entre 0% y 100%.',
                    confirmButtonColor: '#1d3a6d'
                });
            }
            return;
        }

        sicConfirmar({
            title: '¿Guardar configuración?',
            text: 'Se actualizarán las cuentas contables y la tasa de depreciación (' + tasa.toFixed(2) + '%) de esta categoría.',
            confirmText: 'Sí, guardar'
        }, function () {
            var item = {
                id: $('#modal_cat_id').val(),
                tasa_depreciacion: tasa.toFixed(2),
                cuenta_activo: $('#modal_cuenta_activo').val() || '',
                cuenta_haber: $('#modal_cuenta_haber').val() || '',
                cuenta_debe_admi: $('#modal_cuenta_debe_admi').val() || '',
                cuenta_debe_vtas: $('#modal_cuenta_debe_vtas').val() || '',
                cuenta_debe_prod: $('#modal_cuenta_debe_prod').val() || ''
            };

            sicAjaxPost('/ajax-guardar-porcentaje-depreciacion', {
                _token: token,
                idopcion: idopcion,
                data_depreciacion: [item]
            }, {
                mensaje: 'Guardando porcentajes de depreciación…',
                btn: '#btnGuardarCuentasModal',
                onSuccess: function (res) {
                    if (res && res.success) {
                        if (bsModal) { bsModal.hide(); }
                        if (tabla && res.data) {
                            tabla.replaceData(res.data).then(aplicarFiltro);
                        }
                        sicToast(res.message || 'Actualizado correctamente');
                    }
                }
            });
        });
    });

    $('#btnRecargarDepreciacion').on('click', function () {
        recargarTabla(false);
    });

    $('#btnExcelDepreciacion').on('click', function () {
        sicDescargarExcel(tabla, 'Porcentajes_Depreciacion_Activo_Fijo', 'Tasas de Depreciación');
    });

    $('input[name="filtroPorcentajeDepreciacion"]').on('input', aplicarFiltro);

    inicializarTabla();
});
