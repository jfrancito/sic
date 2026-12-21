/**
 * Formularios de Activos Fijos (Transferir, Modificar, Obra, Compuesto)
 */
$(function () {
    'use strict';

    var $root = $('#formActivoFijoPage');
    if (!$root.length) { return; }

    sicInitSelect2($root);
    $('#producto_cat').prop('disabled', true);

    function syncNombreTrabajador() {
        var $sel = $('#trab_asigna_bien');
        if ($sel.length && $('#cad_trab_asigna_bien').length) {
            var val = $sel.val() || '';
            var txt = val ? $sel.find('option:selected').text().trim() : '';
            $('#cad_trab_asigna_bien').val(txt);
        }
    }

    $('#trab_asigna_bien').on('change', syncNombreTrabajador);
    syncNombreTrabajador();

    function actualizarVisibilidadDatosCompra() {
        var $cat = $('#producto_cat');
        var $ids = $('#idtiposactivosdatoscompra');
        var $sec = $('#seccionDatosCompraDetalle');
        if (!$cat.length || !$ids.length || !$sec.length) { return; }

        var validValues = ($ids.val() || '').split(',').map(function (v) { return v.trim(); }).filter(Boolean);
        var selectedValue = String($cat.val() || '').trim();
        var canproducto = parseInt($('#canproducto').val() || '1', 10);
        var esCompuesto = ($('#tipo_activo').val() || '').toUpperCase() === 'COMPUESTO';
        var mostrar = validValues.indexOf(selectedValue) !== -1 && !(esCompuesto && canproducto > 1);

        if (mostrar) {
            $sec.show();
        } else {
            $sec.hide();
        }

        if (canproducto === 1) {
            $sec.find('input[name="marca"], input[name="modelo"], input[name="numero_serie"], input[name="descripcion"]').prop('required', mostrar);
        }
    }

    $('#producto_cat, #tipo_activo').on('change', actualizarVisibilidadDatosCompra);
    actualizarVisibilidadDatosCompra();

    $('.js-next-tab-af').on('click', function () {
        var target = $(this).data('target');
        if (target && $(target).length) {
            bootstrap.Tab.getOrCreateInstance($(target)[0]).show();
        }
    });

    function recalcularCompuesto() {
        var $tabla = $('#tablaItemsCompuesto');
        if (!$tabla.length) { return; }

        var totalItems = $tabla.find('.js-row-item-compuesto').length;
        var selItems = 0;
        var totalMonto = 0;
        var cuartoUit = parseFloat($('#cuarto_uit_ref').val() || '1337.50');

        $tabla.find('.js-row-item-compuesto').each(function () {
            var $row = $(this);
            var checked = $row.find('.js-chk-item-compuesto').is(':checked');
            var precio = parseFloat($row.data('precio') || '0');
            var cant = parseFloat($row.find('.js-cant-compuesto').val() || '0');
            if (isNaN(cant) || cant < 0) { cant = 0; }
            var sub = precio * cant;

            $row.find('.js-subtotal-compuesto').text('S/ ' + sub.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
            if (checked) {
                selItems++;
                totalMonto += sub;
            }
        });

        $('#lblItemsSelCompuesto').text(selItems + '/' + totalItems);
        $('#lblTotalCompuesto').text('S/ ' + totalMonto.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));

        var $badge = $('#badgeControlUitCompuesto');
        if (totalMonto >= cuartoUit) {
            $badge.removeClass('bg-warning text-dark').addClass('bg-success text-white').text('Supera 1/4 UIT');
        } else {
            $badge.removeClass('bg-success text-white').addClass('bg-warning text-dark').text('Menor a 1/4 UIT (Válido solo como parte de Obra/Mejora)');
        }
    }

    if ($('#tablaItemsCompuesto').length) {
        $('#chkAllItemsCompuesto').on('change', function () {
            var checked = $(this).is(':checked');
            $('.js-chk-item-compuesto').prop('checked', checked);
            recalcularCompuesto();
        });

        $('#btnToggleTodosCompuesto').on('click', function () {
            var allChecked = $('.js-chk-item-compuesto:checked').length === $('.js-chk-item-compuesto').length;
            $('.js-chk-item-compuesto, #chkAllItemsCompuesto').prop('checked', !allChecked);
            recalcularCompuesto();
        });

        $('#tablaItemsCompuesto').on('change input', '.js-chk-item-compuesto, .js-cant-compuesto', recalcularCompuesto);
        recalcularCompuesto();
    }

    $('#formActivoFijo').on('submit', function (e) {
        e.preventDefault();
        var form = this;
        if (!sicValidarForm($(form))) { return; }
        syncNombreTrabajador();
        sicConfirmar({
            title: '¿Confirmar operación?',
            text: 'Se guardarán los datos del activo fijo.',
            confirmText: 'Sí, guardar'
        }, function () {
            abrircargando('Guardando activo fijo…');
            form.submit();
        });
    });
});
