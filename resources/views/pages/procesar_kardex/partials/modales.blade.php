{{-- Modal 1: Ejecutar Procesamiento de Kardex --}}
<div class="modal fade sic-modal" id="modal-procesar-kardex" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-3 position-relative">
                    <div class="sic-modal-icon d-flex align-items-center justify-content-center">
                        <i class="bi bi-play-circle"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0 text-white">Ejecutar Procesamiento de Kardex</h5>
                        <div class="sic-modal-meta">
                            <span class="sic-modal-pill sic-modal-pill-new">Ejecución en Segundo Plano</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <form method="POST" id="form_procesar_kardex" novalidate>
                    @csrf
                    <div class="sic-cp-hint-op mb-3">
                        <i class="bi bi-info-circle-fill fs-5"></i>
                        <div>
                            <strong>Secuencia de Ejecución Garantizada:</strong>
                            1° <b>Cáscara</b> (Arroz Cáscara - Materia Prima) &rarr; 2° <b>Maquilas</b> (PT y Procesos). Si ocurre un error, se registra automáticamente en el histórico con etapa y detalle técnico.
                        </div>
                    </div>

                    <div class="sic-form-section">
                        <div class="row">
                            @php
                                $mesesModal = [];
                                foreach ($meses as $num => $nom) {
                                    $mesesModal[$num] = str_pad((string) $num, 2, '0', STR_PAD_LEFT) . ' - ' . $nom;
                                }
                                $tiposModal = [
                                    'COMPLETO' => 'Ambos Procesos (1° Cáscara y después Maquilas) - Recomendado',
                                    'CASCARA'  => 'Solo Cáscara (Materia Prima)',
                                    'MAQUILAS' => 'Solo Maquilas (PT y Procesos)',
                                ];
                            @endphp

                            <x-form.select
                                label="Empresa (*)"
                                name="cod_empr"
                                id="modal_cod_empr"
                                icon="ri-building-2-line"
                                :options="$empresas"
                                :value="$cod_empr_sel"
                                col="12"
                                required="required" />

                            <x-form.select
                                label="Año (*)"
                                name="anio"
                                id="modal_anio"
                                icon="ri-calendar-line"
                                :options="$anios"
                                :value="$anioActual"
                                col="6"
                                required="required" />

                            <x-form.select
                                label="Mes (*)"
                                name="mes"
                                id="modal_mes"
                                icon="ri-calendar-event-line"
                                :options="$mesesModal"
                                :value="$mesActual"
                                col="6"
                                required="required" />

                            <x-form.select
                                label="Procesos a Ejecutar (*)"
                                name="tipo_proceso"
                                id="modal_tipo_proceso"
                                icon="ri-flow-chart"
                                :options="$tiposModal"
                                value="COMPLETO"
                                col="12"
                                required="required" />

                            <div class="col-12 mb-3">
                                <div id="alerta_validacion_cascara" class="sic-pk-alert-info d-none">
                                    <i class="bi bi-shield-check"></i>
                                    <span>Al seleccionar <b>Solo Cáscara</b>, se validará la concordancia contable de compras con la <b>Cuenta 241111</b> antes de confirmar la ejecución.</span>
                                </div>
                                <div id="alerta_validacion_maquilas" class="sic-pk-alert-info d-none">
                                    <i class="bi bi-layers"></i>
                                    <span>Al seleccionar <b>Solo Maquilas (PT)</b>, se validarán las 5 cuentas de Producto Terminado (<b>201111, 201113, 261111, 261112 y Clase 90</b>) antes de confirmar la ejecución.</span>
                                </div>
                            </div>

                            <x-form.select
                                label="Centro / Sede (Opcional)"
                                name="cod_centro"
                                id="modal_cod_centro"
                                icon="ri-map-pin-2-line"
                                :options="$centros"
                                value="TOD"
                                col="12" />
                        </div>
                    </div>

                    <div class="sic-modal-footer">
                        <div class="sic-modal-footer-hint">
                            <i class="bi bi-clock"></i>
                            <span>El cálculo continúa aunque cierre esta ventana.</span>
                        </div>
                        <div class="sic-modal-footer-actions">
                            <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal" id="btn_cancelar_modal_procesar">
                                <i class="bi bi-x-lg"></i> Cerrar
                            </button>
                            <button type="button" id="btn_ejecutar_kardex" class="sic-btn sic-btn-save sic-btn-lg">
                                <i class="bi bi-play-fill" id="icono_btn_ejecutar"></i>
                                <span id="texto_btn_ejecutar">Iniciar Procesamiento</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Modal 2: Detalle de Ejecución / Auditoría de Caída --}}
<div class="modal fade sic-modal" id="modal-detalle-proceso" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-3 position-relative">
                    <div class="sic-modal-icon d-flex align-items-center justify-content-center">
                        <i class="bi bi-file-earmark-text"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0 text-white" id="modal_detalle_titulo">Detalle de Ejecución de Kardex</h5>
                        <div class="sic-modal-meta">
                            <span class="sic-modal-pill sic-modal-pill-code" id="det_id">#0</span>
                            <span class="sic-modal-pill sic-modal-pill-edit" id="det_tipo_proceso">-</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="sic-form-section">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="sic-detail-item">
                                <div class="sic-detail-label">Empresa</div>
                                <div class="sic-detail-value" id="det_empresa">-</div>
                            </div>
                            <div class="sic-detail-item">
                                <div class="sic-detail-label">Periodo</div>
                                <div class="sic-detail-value" id="det_periodo">-</div>
                            </div>
                            <div class="sic-detail-item mb-0">
                                <div class="sic-detail-label">Usuario Ejecutor</div>
                                <div class="sic-detail-value" id="det_usuario">-</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="sic-detail-item">
                                <div class="sic-detail-label">Estado</div>
                                <div class="sic-detail-value" id="det_badge_estado">-</div>
                            </div>
                            <div class="sic-detail-item">
                                <div class="sic-detail-label">Etapa del Fallo</div>
                                <div class="sic-detail-value" id="det_etapa_fallo">-</div>
                            </div>
                            <div class="sic-detail-item mb-0">
                                <div class="sic-detail-label">Duración / Fecha Inicio</div>
                                <div class="sic-detail-value"><span id="det_duracion">-</span> · <small class="text-muted" id="det_fecha_inicio">-</small></div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mt-1 mb-3">
                        <div class="col-md-6">
                            <div class="sic-iv20-kpi" style="border-left-color: #10b981;">
                                <div class="sic-iv20-kpi-label">Registros Cáscara</div>
                                <div class="sic-iv20-kpi-val text-success" id="det_reg_cascara">0</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="sic-iv20-kpi" style="border-left-color: #2563eb;">
                                <div class="sic-iv20-kpi-label">Registros Maquilas</div>
                                <div class="sic-iv20-kpi-val text-primary" id="det_reg_maquila">0</div>
                            </div>
                        </div>
                    </div>

                    <div class="sic-detail-item">
                        <div class="sic-detail-label">Mensaje del Sistema</div>
                        <div class="sic-detail-value" id="det_mensaje">-</div>
                    </div>

                    <div class="sic-detail-item d-none" id="contenedor_motivo_error">
                        <div class="sic-detail-label text-danger">Motivo de la Caída / Stack Trace Técnico</div>
                        <pre id="det_motivo_error" class="sic-pk-trace"></pre>
                    </div>
                </div>

                <div class="sic-modal-footer flex-wrap">
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="sic-btn sic-btn-soft btn-abrir-validacion-desde-detalle">
                            <i class="bi bi-check2-square"></i> Validar Compras Cta 241111
                        </button>
                        <button type="button" class="sic-btn sic-btn-primary btn-abrir-validacion-pt-desde-detalle">
                            <i class="bi bi-layers"></i> Validar Cuentas PT (Clase 90)
                        </button>
                    </div>
                    <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg"></i> Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal 3: Conciliación Compras Cuenta 241111 vs Kardex --}}
<div class="modal fade sic-modal" id="modal-conciliacion-compras-201111" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable sic-iv20-modal-dialog">
        <div class="modal-content" id="modal_conciliacion_content">
            <div class="modal-body text-center py-5">
                <div class="spinner-border text-primary" role="status"></div>
                <p class="mt-3 fw-semibold text-secondary mb-0">Cargando conciliación de compras de la Cuenta 241111…</p>
            </div>
        </div>
    </div>
</div>

{{-- Modal 4: Conciliación de Cuentas PT (5 cuentas + Clase 90) --}}
<div class="modal fade sic-modal" id="modal-conciliacion-pt" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable sic-iv20-modal-dialog">
        <div class="modal-content" id="modal_conciliacion_pt_content">
            <div class="modal-body text-center py-5">
                <div class="spinner-border text-primary" role="status"></div>
                <p class="mt-3 fw-semibold text-secondary mb-0">Cargando validación de cuentas para Producto Terminado…</p>
            </div>
        </div>
    </div>
</div>

{{-- Modal 5: Asignar Proceso a Cuenta Clase 90 (Cif_Produccion) --}}
<div class="modal fade sic-modal" id="modal-asignar-cif-produccion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-3 position-relative">
                    <div class="sic-modal-icon d-flex align-items-center justify-content-center">
                        <i class="bi bi-sliders"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0 text-white">Asignar Proceso a Cuenta Clase 90 (Cif Producción)</h5>
                        <div class="sic-modal-meta">
                            <span class="sic-modal-pill sic-modal-pill-code" id="asig_txt_cuenta">-</span>
                            <span class="sic-modal-pill sic-modal-pill-edit" id="asig_txt_nombre">-</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form id="form-asignar-cif-produccion" autocomplete="off" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="cod_empr" id="asig_cod_empr" value="">
                    <input type="hidden" name="anio" id="asig_anio" value="">
                    <input type="hidden" name="mes" id="asig_mes" value="">
                    <input type="hidden" name="cuenta" id="asig_cuenta" value="">
                    <input type="hidden" name="modo" id="asig_modo" value="nuevo">
                    <input type="hidden" name="referencia" id="asig_referencia" value="">

                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <div class="sic-iv20-kpi" style="border-left-color: #0284c7;">
                                <div class="sic-iv20-kpi-label">Saldo Contable</div>
                                <div class="sic-iv20-kpi-val text-primary" id="asig_txt_contable">S/ 0.00</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="sic-iv20-kpi" style="border-left-color: #10b981;">
                                <div class="sic-iv20-kpi-label">Prorrateado Operativo</div>
                                <div class="sic-iv20-kpi-val text-success" id="asig_txt_prorrateado">S/ 0.00</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="sic-iv20-kpi" style="border-left-color: #dc2626;">
                                <div class="sic-iv20-kpi-label">Diferencia a Asignar</div>
                                <div class="sic-iv20-kpi-val text-danger" id="asig_txt_diferencia">S/ 0.00</div>
                            </div>
                        </div>
                    </div>

                    <div id="contenedor-pendientes-sin-proceso" class="sic-pk-alert-warn mb-3 d-none">
                        <label for="asig_sel_pendiente" class="fw-bold small mb-1 d-block">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> Comprobantes sin proceso detectados en Cif_Produccion:
                        </label>
                        <select id="asig_sel_pendiente" class="form-select form-select-sm">
                            <option value="">-- [Crear nuevo registro independiente] --</option>
                        </select>
                        <small class="text-muted d-block mt-1">Seleccione un comprobante existente para asignarle proceso o cree uno independiente.</small>
                    </div>

                    <div class="sic-form-section">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="asig_cod_centro" class="label">Centro de Costo (*)</label>
                                <select id="asig_cod_centro" name="cod_centro" class="form-select" required>
                                    <option value="">-- Seleccione Centro --</option>
                                    <option value="CEN0000000000001">CHICLAYO (PLANTA)</option>
                                    <option value="CEN0000000000002">LIMA</option>
                                    <option value="CEN0000000000004">RIOJA (PLANTA)</option>
                                    <option value="CEN0000000000006">BELLAVISTA (PLANTA)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="asig_proceso" class="label">Proceso Destino (*)</label>
                                <select id="asig_proceso" name="proceso" class="form-select fw-semibold" required>
                                    <option value="">-- Seleccione Proceso --</option>
                                    <option value="PILADO">PILADO</option>
                                    <option value="EMBOLSADO">EMBOLSADO</option>
                                    <option value="AÑEJAMIENTO">AÑEJAMIENTO</option>
                                    <option value="REPROCESO">REPROCESO</option>
                                    <option value="PERMAI">PERMAI</option>
                                    <option value="ENERGIA">ENERGIA</option>
                                    <option value="COMPACTADO">COMPACTADO</option>
                                    <option value="MEZCLAARTESANAL">MEZCLA ARTESANAL</option>
                                    <option value="ORDEN_COMPRA">ORDEN DE COMPRA</option>
                                    <option value="REMUNERACION">REMUNERACION</option>
                                    <option value="OTRO">-- OTRO (Personalizado) --</option>
                                </select>
                            </div>
                            <div class="col-12 d-none" id="div-proceso-otro">
                                <label for="asig_proceso_otro" class="label text-primary">Nombre del Proceso Personalizado (*)</label>
                                <input type="text" id="asig_proceso_otro" class="form-control text-uppercase" placeholder="Ej. MAQUILA, TRANSPORTE, etc.">
                            </div>
                            <div class="col-md-6">
                                <label for="asig_saldo" class="label">Importe / Saldo S/ (*)</label>
                                <div class="input-group">
                                    <span class="input-group-text fw-bold">S/</span>
                                    <input type="number" step="0.01" min="0.01" id="asig_saldo" name="saldo" class="form-control fw-bold" required placeholder="0.00">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="asig_serie_numero" class="label">Serie - Número / Doc</label>
                                <input type="text" id="asig_serie_numero" name="serie_numero" class="form-control text-uppercase" placeholder="Ej. E001-1234 o MANUAL">
                            </div>
                            <div class="col-md-5">
                                <label for="asig_ruc_dni" class="label">RUC / DNI Proveedor</label>
                                <input type="text" id="asig_ruc_dni" name="ruc_dni" class="form-control" maxlength="20" placeholder="20XXXXXXXXX">
                            </div>
                            <div class="col-md-7">
                                <label for="asig_nombre_empresa" class="label">Razón Social Proveedor</label>
                                <input type="text" id="asig_nombre_empresa" name="nombre_empresa" class="form-control text-uppercase" placeholder="Razón social del proveedor">
                            </div>
                            <div class="col-12">
                                <label for="asig_nombre" class="label">Glosa / Concepto del Gasto</label>
                                <input type="text" id="asig_nombre" name="nombre" class="form-control text-uppercase" placeholder="Concepto del gasto CIF">
                            </div>
                        </div>
                    </div>

                    <div class="sic-modal-footer">
                        <div class="sic-modal-footer-hint">
                            <i class="bi bi-database-check"></i>
                            <span>Se guardará en <code>dbo.Cif_Produccion</code> y se recargará la validación.</span>
                        </div>
                        <div class="sic-modal-footer-actions">
                            <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">
                                <i class="bi bi-x-lg"></i> Cancelar
                            </button>
                            <button type="submit" id="btn-guardar-asignacion-cif" class="sic-btn sic-btn-save sic-btn-lg">
                                <i class="bi bi-save"></i> Guardar Asignación
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
