/* =========================================================================
   Opción: Distribución de Costo y Gasto / Trabajador Centro de Costo
   Rutas:
     - /gestion-trabajador-centro-costo/{idopcion}
     - /gestion-configuracion-centro-costo-trabajador/{idopcion}/{idperiodo}
     - /ajax-modificar-cargos-masivo
   Usa helpers globales SIC (general.js):
   sicCrearTabla, sicDescargarExcel, sicAjaxPost, sicConfirmar, sicToast, sicInitSelect2
   ========================================================================= */
$(function () {
    'use strict';

    function token() { return $('#token').val() || $('meta[name="csrf-token"]').attr('content'); }
    function esc(v)  { return $('<span>').text(v === null || v === undefined ? '' : String(v)).html(); }

    // ═══════════════════════════════════════════════════════════════════════
    // 1. LISTA PRINCIPAL DE TRABAJADORES (#trabajadorcentrocosto)
    // ═══════════════════════════════════════════════════════════════════════
    var $rootLista = $('#trabajadorcentrocosto');
    if ($rootLista.length) {
        var idopcionLista = $('#idopcion').val() || $rootLista.attr('data-idopcion') || '';
        var tablaListaEl  = document.getElementById('tablaTrabajadorCentroCosto');
        var modalDetEl    = document.getElementById('modalDetalleTrabajadorCC');
        var tablaLista    = null;

        sicInitSelect2($rootLista);

        function actualizarResumenTrabajadores(filas) {
            var rows    = Array.isArray(filas) ? filas : [];
            var activos = 0;
            var bajas   = 0;

            rows.forEach(function (r) {
                var est = String(r.estadotrabajador || '').toUpperCase();
                if (est.indexOf('BAJA') !== -1) {
                    bajas++;
                } else {
                    activos++;
                }
            });

            $('#cntTrabTotal').text(rows.length);
            $('#cntTrabActivos').text(activos);
            $('#cntTrabBajas').text(bajas);
        }

        var datosIniciales = [];
        try { datosIniciales = JSON.parse(tablaListaEl.getAttribute('data-trabajadores') || '[]'); } catch (e) {}

        // Orden y columnas exactas de meta (alistatrabajadores.blade.php):
        // 1. Item | 2. Dni | 3. Trabajador | 4. Estado Trabajador | 5. Fecha Ingreso |
        // 6. Sede | 7. Gerencia | 8. Area | 9. Cargo | 10. Centro Costo | 11. Centro Costo Conta | 12. Grupo Centro Costo
        tablaLista = sicCrearTabla(tablaListaEl, {
            data: datosIniciales,
            placeholder: 'No se encontraron trabajadores para los filtros seleccionados.',
            rowFormatter: function (row) {
                var d = row.getData();
                var esBaja = String(d.estadotrabajador || '').toUpperCase().indexOf('BAJA') !== -1;
                row.getElement().classList.toggle('sic-row-inactivo', esBaja);
            },
            onDblClick: function (data) {
                mostrarDetalleTrabajador(data);
            },
            columns: [
                {
                    title: 'Item',
                    field: 'item',
                    width: 75,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    frozen: true
                },
                {
                    title: 'Dni',
                    field: 'dni',
                    width: 120,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    headerFilter: 'input',
                    headerFilterPlaceholder: 'DNI…',
                    formatter: function (cell) {
                        return '<span class="sic-badge-cuenta">' + esc(cell.getValue()) + '</span>';
                    }
                },
                {
                    title: 'Trabajador',
                    field: 'trabajador',
                    minWidth: 250,
                    headerFilter: 'input',
                    headerFilterPlaceholder: 'Apellidos y nombres…',
                    formatter: function (cell) {
                        return '<span class="fw-semibold">' + esc(cell.getValue()) + '</span>';
                    }
                },
                {
                    title: 'Estado Trabajador',
                    field: 'estadotrabajador',
                    width: 190,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    headerFilter: 'input',
                    headerFilterPlaceholder: 'Estado…',
                    formatter: function (cell) {
                        var val    = String(cell.getValue() || '').trim();
                        var esBaja = val.toUpperCase().indexOf('BAJA') !== -1;
                        var cls    = esBaja ? 'sic-badge-inactivo' : 'sic-badge-activo';
                        var ico    = esBaja ? 'bi-x-circle-fill' : 'bi-check-circle-fill';
                        return '<span class="sic-badge-estado ' + cls + '"><i class="bi ' + ico + '"></i> ' + esc(val || '—') + '</span>';
                    }
                },
                {
                    title: 'Fecha Ingreso',
                    field: 'fechaingreso',
                    width: 130,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    headerFilter: 'input',
                    headerFilterPlaceholder: 'Fecha…'
                },
                {
                    title: 'Sede',
                    field: 'sede',
                    minWidth: 155,
                    headerFilter: 'input',
                    headerFilterPlaceholder: 'Sede…'
                },
                {
                    title: 'Gerencia',
                    field: 'gerencia',
                    minWidth: 210,
                    headerFilter: 'input',
                    headerFilterPlaceholder: 'Gerencia…'
                },
                {
                    title: 'Area',
                    field: 'area',
                    minWidth: 180,
                    headerFilter: 'input',
                    headerFilterPlaceholder: 'Área…'
                },
                {
                    title: 'Cargo',
                    field: 'cargo',
                    minWidth: 220,
                    headerFilter: 'input',
                    headerFilterPlaceholder: 'Cargo…'
                },
                {
                    title: 'Centro Costo',
                    field: 'centrocosto',
                    minWidth: 170,
                    headerFilter: 'input',
                    headerFilterPlaceholder: 'Centro costo…'
                },
                {
                    title: 'Centro Costo Conta',
                    field: 'CentroCostoConta',
                    minWidth: 175,
                    headerFilter: 'input',
                    headerFilterPlaceholder: 'CC Conta…',
                    formatter: function (cell) {
                        var v = String(cell.getValue() || '').trim();
                        return v !== ''
                            ? '<span class="sic-rsp-cuenta-nro">' + esc(v) + '</span>'
                            : '<span class="sic-rsp-sin-cuenta">—</span>';
                    }
                },
                {
                    title: 'Grupo Centro Costo',
                    field: 'grupocentrocosto',
                    minWidth: 180,
                    headerFilter: 'input',
                    headerFilterPlaceholder: 'Grupo CC…'
                }
            ]
        });

        function aplicarFiltrosLista() {
            if (!tablaLista) { return; }
            var fEstado = ($('#filtro_estado').val() || '').trim();
            var fSede   = ($('#filtro_sede').val() || '').trim();
            var fCc     = ($('#filtro_cc').val() || '').trim();
            var fGrupo  = ($('#filtro_grupo_cc').val() || '').trim();
            var q       = ($('#filtroTrabajadorTexto').val() || '').toLowerCase().trim();

            if (!fEstado && !fSede && !fCc && !fGrupo && !q) {
                tablaLista.clearFilter();
                actualizarResumenTrabajadores(tablaLista.getData());
                return;
            }

            tablaLista.setFilter(function (d) {
                if (fEstado && String(d.estadotrabajador || '') !== fEstado) { return false; }
                if (fSede && String(d.sede || '') !== fSede) { return false; }
                if (fCc && String(d.centrocosto || '') !== fCc) { return false; }
                if (fGrupo && String(d.grupocentrocosto || '') !== fGrupo) { return false; }
                if (q) {
                    return ['dni', 'trabajador', 'estadotrabajador', 'sede', 'gerencia', 'area', 'cargo', 'centrocosto', 'CentroCostoConta', 'grupocentrocosto']
                        .some(function (k) { return String(d[k] || '').toLowerCase().indexOf(q) !== -1; });
                }
                return true;
            });

            actualizarResumenTrabajadores(tablaLista.getData('active'));
        }

        $('#filtro_estado, #filtro_sede, #filtro_cc, #filtro_grupo_cc').on('change', aplicarFiltrosLista);
        $('#filtroTrabajadorTexto').on('input', aplicarFiltrosLista);

        $rootLista.on('click', '.buscartrabajadores', function (e) {
            e.preventDefault();
            sicAjaxPost('/ajax-trabajador-centro-costo', {
                _token: token(),
                idopcion: idopcionLista
            }, {
                mensaje: 'Actualizando lista de trabajadores…',
                btn: $(this),
                onSuccess: function (r) {
                    if (r && r.success && tablaLista) {
                        var filas = r.data || [];
                        tablaLista.setData(filas);
                        aplicarFiltrosLista();
                        sicToast('Lista actualizada (' + filas.length + ' trabajadores).', 'success');
                    } else {
                        sicToast((r && r.message) ? r.message : 'No se pudo cargar la lista.', 'error');
                    }
                }
            });
        });

        $rootLista.on('click', '.descargartrabajadores', function (e) {
            e.preventDefault();
            var filas = tablaLista ? (tablaLista.getData('active') || []) : [];
            if (!filas.length) {
                Swal.fire({
                    icon: 'info',
                    title: 'Sin datos para exportar',
                    text: 'No hay trabajadores visibles para generar el archivo Excel.',
                    confirmButtonColor: '#1d3a6d'
                });
                return;
            }
            sicDescargarExcel(tablaLista, 'Trabajadores_Centro_Costo', 'TRABAJADORES');
        });

        function mostrarDetalleTrabajador(d) {
            if (!modalDetEl || !d) { return; }
            $('#detTrabNombre').text(d.trabajador || 'Trabajador');
            $('#detTrabDni').text('DNI: ' + (d.dni || '—'));
            $('#detTrabCargo').text(d.cargo || 'Distribución de Costo y Gasto');

            var campos = [
                { col: 4, label: 'DNI', val: d.dni },
                { col: 4, label: 'Fecha de Ingreso', val: d.fechaingreso },
                { col: 4, label: 'Estado Trabajador', val: d.estadotrabajador },
                { col: 6, label: 'Sede', val: d.sede },
                { col: 6, label: 'Cargo', val: d.cargo },
                { col: 6, label: 'Gerencia', val: d.gerencia },
                { col: 6, label: 'Área', val: d.area },
                { col: 4, label: 'Centro de Costo', val: d.centrocosto },
                { col: 4, label: 'Centro Costo Contabilidad', val: d.CentroCostoConta },
                { col: 4, label: 'Grupo Centro de Costo', val: d.grupocentrocosto }
            ];

            var html = campos.map(function (c) {
                return '<div class="col-md-' + c.col + ' sic-detail-item">' +
                    '<div class="sic-detail-label">' + esc(c.label) + '</div>' +
                    '<div class="sic-detail-value">' + (esc(c.val) || '—') + '</div>' +
                '</div>';
            }).join('');

            $('#detTrabContenido').html(html);
            bootstrap.Modal.getOrCreateInstance(modalDetEl).show();
        }
    }

    // ═══════════════════════════════════════════════════════════════════════
    // 2. CONFIGURACIÓN CENTRO COSTO POR TRABAJADOR Y PERIODO (#configuraciontrabajadorcc)
    // ═══════════════════════════════════════════════════════════════════════
    var $rootConfig = $('#configuraciontrabajadorcc');
    if ($rootConfig.length) {
        var idopcionCfg   = $('#idopcion').val() || $rootConfig.attr('data-idopcion') || '';
        var idperiodoCfg  = $rootConfig.attr('data-idperiodo') || '';
        var periodoNombre = ($rootConfig.attr('data-periodo-nombre') || 'Periodo').replace(/[^a-zA-Z0-9_\-]/g, '_');
        var tablaCfgEl    = document.getElementById('tablaConfigTrabajadorCC');
        var tablaCfg      = null;

        sicInitSelect2($rootConfig);

        var datosPlanilla = [];
        try { datosPlanilla = JSON.parse(tablaCfgEl.getAttribute('data-planilla') || '[]'); } catch (e) {}

        function actualizarContadorSeleccion() {
            if (!tablaCfg) { return; }
            var sel = tablaCfg.getSelectedData() || [];
            $('#cntSeleccionadosMasivo').text(sel.length);
        }

        // Orden y columnas exactas de meta (listatrabajadorcc.blade.php):
        // 1. Checkbox | 2. Item | 3. Dni | 4. Trabajador | 5. Sede | 6. Cargo | 7. Centro Costo | 8. Grupo Centro Costo | 9. Situacion
        tablaCfg = sicCrearTabla(tablaCfgEl, {
            data: datosPlanilla,
            selectableRows: true,
            initialSort: [{ column: 'cargo', dir: 'asc' }],
            placeholder: 'No se encontró personal de planilla para este periodo.',
            rowFormatter: function (row) {
                var d = row.getData();
                row.getElement().classList.toggle('sic-row-liquidado', Number(d.es_liquidado) === 1);
            },
            columns: [
                {
                    formatter: 'rowSelection',
                    titleFormatter: 'rowSelection',
                    titleFormatterParams: { rowRange: 'active' },
                    width: 48,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    headerSort: false,
                    download: false,
                    cellClick: function (e, cell) {
                        e.stopPropagation();
                        cell.getRow().toggleSelect();
                    }
                },
                {
                    title: 'Item',
                    field: 'item',
                    width: 75,
                    hozAlign: 'center',
                    headerHozAlign: 'center'
                },
                {
                    title: 'Dni',
                    field: 'dni',
                    width: 120,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    headerFilter: 'input',
                    headerFilterPlaceholder: 'DNI…',
                    formatter: function (cell) {
                        return '<span class="sic-badge-cuenta">' + esc(cell.getValue()) + '</span>';
                    }
                },
                {
                    title: 'Trabajador',
                    field: 'trabajador',
                    minWidth: 250,
                    headerFilter: 'input',
                    headerFilterPlaceholder: 'Trabajador…',
                    formatter: function (cell) {
                        return '<span class="fw-semibold">' + esc(cell.getValue()) + '</span>';
                    }
                },
                {
                    title: 'Sede',
                    field: 'sede',
                    minWidth: 150,
                    headerFilter: 'input',
                    headerFilterPlaceholder: 'Sede…'
                },
                {
                    title: 'Cargo',
                    field: 'cargo',
                    minWidth: 220,
                    headerFilter: 'input',
                    headerFilterPlaceholder: 'Cargo…'
                },
                {
                    title: 'Centro Costo',
                    field: 'centro_costo',
                    minWidth: 195,
                    headerFilter: 'input',
                    headerFilterPlaceholder: 'Centro costo…'
                },
                {
                    title: 'Grupo Centro Costo',
                    field: 'grupo_cc',
                    minWidth: 185,
                    headerFilter: 'input',
                    headerFilterPlaceholder: 'Grupo CC…'
                },
                {
                    title: 'Situacion',
                    field: 'situacion',
                    minWidth: 185,
                    hozAlign: 'center',
                    headerHozAlign: 'center',
                    headerFilter: 'input',
                    headerFilterPlaceholder: 'Situación…'
                }
            ]
        });

        if (tablaCfg) {
            tablaCfg.on('rowSelectionChanged', function () {
                actualizarContadorSeleccion();
            });
        }

        function aplicarFiltrosConfig() {
            if (!tablaCfg) { return; }
            var fCargo = ($('#filter_cargo').val() || '').trim();
            var fCc    = ($('#filter_cc').val() || '').trim();
            var fGrupo = ($('#filter_grupocc').val() || '').trim();
            var q      = ($('#filtroConfigTexto').val() || '').toLowerCase().trim();

            if (!fCargo && !fCc && !fGrupo && !q) {
                tablaCfg.clearFilter();
                return;
            }

            tablaCfg.setFilter(function (d) {
                if (fCargo && String(d.cargo || '') !== fCargo) { return false; }
                if (fCc && String(d.centro_costo || '') !== fCc) { return false; }
                if (fGrupo && String(d.grupo_cc || '') !== fGrupo) { return false; }
                if (q) {
                    return ['dni', 'trabajador', 'sede', 'cargo', 'centro_costo', 'grupo_cc', 'situacion']
                        .some(function (k) { return String(d[k] || '').toLowerCase().indexOf(q) !== -1; });
                }
                return true;
            });
        }

        $('#filter_cargo, #filter_cc, #filter_grupocc').on('change', aplicarFiltrosConfig);
        $('#filtroConfigTexto').on('input', aplicarFiltrosConfig);

        function recargarDatosPeriodo(silencioso) {
            sicAjaxPost('/ajax-configuracion-centro-costo-trabajador', {
                _token: token(),
                idopcion: idopcionCfg,
                idperiodo: idperiodoCfg
            }, {
                mensaje: 'Recargando lista actualizada del periodo…',
                onSuccess: function (r) {
                    if (r && r.success && tablaCfg) {
                        var filas = r.data || [];
                        tablaCfg.deselectRow();
                        tablaCfg.setData(filas).then(function () {
                            aplicarFiltrosConfig();
                            actualizarContadorSeleccion();
                        });
                        if (!silencioso) {
                            sicToast('Lista actualizada (' + filas.length + ' trabajadores).', 'success');
                        }
                    } else {
                        sicToast((r && r.message) ? r.message : 'No se pudo recargar la lista.', 'error');
                    }
                }
            });
        }

        $rootConfig.on('click', '.recargarconfigperiodo', function (e) {
            e.preventDefault();
            recargarDatosPeriodo(false);
        });

        $rootConfig.on('click', '.descargarconfigperiodo', function (e) {
            e.preventDefault();
            var filas = tablaCfg ? (tablaCfg.getData('active') || []) : [];
            if (!filas.length) {
                Swal.fire({
                    icon: 'info',
                    title: 'Sin datos para exportar',
                    text: 'No hay registros visibles para generar el archivo Excel.',
                    confirmButtonColor: '#1d3a6d'
                });
                return;
            }
            sicDescargarExcel(tablaCfg, 'Configuracion_Planilla_CC_' + periodoNombre, 'CONFIGURACION CC');
        });

        // ── Modificación masiva de cargos con confirmación SweetAlert2 ──
        $('#btn_bulk_update').on('click', function (e) {
            e.preventDefault();
            if (!tablaCfg) { return; }

            var seleccionados = tablaCfg.getSelectedData() || [];
            if (!seleccionados.length) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Sin trabajadores seleccionados',
                    text: 'Por favor, marque al menos un trabajador en la tabla.',
                    confirmButtonColor: '#1d3a6d'
                });
                return;
            }

            var distribucion = $.trim($('#bulk_distribucion').val() || '');
            var grupo        = $.trim($('#bulk_grupo').val() || '');

            if (distribucion === '' && grupo === '') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Seleccione valores a actualizar',
                    text: 'Seleccione un Centro de Costo (Distribución) o un Grupo Centro Costo para aplicar el cambio.',
                    confirmButtonColor: '#1d3a6d'
                });
                return;
            }

            var cargosUnicos = [];
            seleccionados.forEach(function (item) {
                var c = $.trim(item.cargo || '');
                if (c !== '' && cargosUnicos.indexOf(c) === -1) {
                    cargosUnicos.push(c);
                }
            });

            if (!cargosUnicos.length) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Sin cargos válidos',
                    text: 'Los trabajadores seleccionados no tienen un cargo asignado.',
                    confirmButtonColor: '#1d3a6d'
                });
                return;
            }

            sicConfirmar({
                title: '¿Confirmar modificación masiva?',
                text: 'Se actualizará la configuración de ' + cargosUnicos.length + ' cargo(s) correspondiente(s) a los ' + seleccionados.length + ' trabajador(es) seleccionado(s).',
                icon: 'warning',
                confirmText: 'Sí, modificar cargos'
            }, function () {
                sicAjaxPost('/ajax-modificar-cargos-masivo', {
                    _token: token(),
                    idopcion: idopcionCfg,
                    distribucion: distribucion,
                    grupo_centro_costo: grupo,
                    cargos_ids: cargosUnicos
                }, {
                    mensaje: 'Actualizando cargos seleccionados…',
                    btn: $('#btn_bulk_update'),
                    onSuccess: function (res) {
                        if (res && (res.success || res.result === 'ok')) {
                            sicToast(res.message || 'Cargos actualizados correctamente.', 'success');
                            recargarDatosPeriodo(true);
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Atención',
                                text: (res && (res.message || res.msj)) ? (res.message || res.msj) : 'No se pudieron actualizar los cargos.',
                                confirmButtonColor: '#1d3a6d'
                            });
                        }
                    }
                });
            });
        });
    }
});
