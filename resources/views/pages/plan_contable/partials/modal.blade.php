<div class="modal-header">
    <div class="sic-modal-header-wrap">
        <div class="sic-modal-icon">
            <i class="ri-booklet-line"></i>
        </div>
        <div>
            <h5 class="modal-title mb-0">
                @if($envio === 'M')
                    {{ $cuenta_contable->nombre }}
                @else
                    Nueva Cuenta Contable
                @endif
            </h5>
            <div class="sic-modal-meta">
                <span class="sic-modal-pill {{ $envio === 'M' ? 'sic-modal-pill-edit' : 'sic-modal-pill-new' }}">
                    <i class="{{ $envio === 'M' ? 'ri-edit-line' : 'ri-add-circle-line' }}"></i>
                    {{ $envio === 'M' ? 'Edición' : 'Nuevo registro' }}
                </span>
                @if($envio === 'M')
                    <span class="sic-modal-pill sic-modal-pill-code">{{ $cuenta_contable->nro_cuenta }}</span>
                @endif
                <span class="sic-modal-subtitle">Plan Contable {{ $anio }}</span>
            </div>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
</div>

<div class="modal-body">
    <ul class="nav sic-tabs-pills" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#pcTabConfiguracion" type="button">
                <i class="ri-settings-3-line me-1"></i> Configuración
            </button>
        </li>
        <li class="nav-item {{ $envio === 'A' ? 'ocultar' : '' }}">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#pcTabDestino" type="button">
                <i class="ri-arrow-left-right-line me-1"></i> Cuentas Destino
            </button>
        </li>
    </ul>

    <div class="tab-content">
        {{-- ── Configuración ───────────────────────────────────────── --}}
        <div class="tab-pane fade show active" id="pcTabConfiguracion">
            <form id="formPcConfiguracion" action="{{ url('/guardar-configuracion-cuenta-contable/' . $idopcion) }}" autocomplete="off" novalidate>
                @csrf
                <input type="hidden" name="cuenta_contable_id" value="{{ $cuenta_contable->id }}">
                <input type="hidden" name="anio" value="{{ $anio }}">
                <input type="hidden" name="envio" id="envio" value="{{ $envio }}">

                <div class="sic-form-section">
                    <div class="sic-form-section-head">
                        <h6 class="sic-form-section-title">
                            <span class="sic-section-icon"><i class="ri-file-list-3-line"></i></span>
                            Datos Principales de la Cuenta
                        </h6>
                        <span class="sic-badge-req">(*) Obligatorios</span>
                    </div>
                    <div class="row">
                        <x-form.input label="NÚMERO CUENTA (*)" name="nro_cuenta" icon="ri-hashtag"
                            :value="$cuenta_contable->nro_cuenta" placeholder="Ej. 104101" col="4"
                            :disabled="$envio === 'M' ? 'readonly' : ''" required="required" />
                        <x-form.input label="DESCRIPCIÓN CUENTA (*)" name="des_cuenta" icon="ri-file-text-line"
                            :value="$cuenta_contable->nombre" placeholder="Nombre de la cuenta contable" col="8" required="required" />
                        <x-form.select label="CUENTA SUPERIOR" name="cuenta_contable_superior" id="cuenta_contable_superior"
                            :options="$combo_cuenta_superior" :value="$nro_cuenta_superior" icon="ri-node-tree" col="12" />
                    </div>
                </div>

                <div class="sic-form-section">
                    <div class="sic-form-section-head">
                        <h6 class="sic-form-section-title">
                            <span class="sic-section-icon"><i class="ri-price-tag-3-line"></i></span>
                            Clasificación Contable y Financiera
                        </h6>
                    </div>
                    <div class="row">
                        <x-form.select label="CLASE (*)" name="clase_id" id="clase_id" :options="$combo_clase"
                            :value="$cuenta_contable->clase_categoria_id" icon="ri-price-tag-3-line" col="4" required="required" />
                        <x-form.select label="TIPO DE SALDO (*)" name="tiposaldo_id" id="tiposaldo_id" :options="$combo_tipo_saldo"
                            :value="$cuenta_contable->tipo_saldo_categoria_id" icon="ri-scales-line" col="4" required="required" />
                        <x-form.select label="TIPO CUENTA (*)" name="tipocuenta_id" id="tipocuenta_id" :options="$combo_tipo_cuenta"
                            :value="$cuenta_contable->tipo_cuenta_categoria_id" icon="ri-bank-line" col="4" required="required" />
                        <x-form.select label="TIPO CUENTA BALANCE" name="tipocuenta_balance_id" id="tipocuenta_balance_id"
                            :options="$combo_tipo_cuenta_balance" :value="$cuenta_contable->tipo_cuenta_balance_id" icon="ri-file-chart-line" col="4" />
                        <x-form.select label="TIPO CUENTA FUNCIÓN" name="tipocuenta_funcion_id" id="tipocuenta_funcion_id"
                            :options="$combo_tipo_cuenta_funcion" :value="$cuenta_contable->tipo_cuenta_funcion_id" icon="ri-function-line" col="4" />
                        <x-form.select label="TIPO CUENTA NATURALEZA" name="tipocuenta_naturaleza_id" id="tipocuenta_naturaleza_id"
                            :options="$combo_tipo_cuenta_naturaleza" :value="$cuenta_contable->tipo_cuenta_naturaleza_id" icon="ri-leaf-line" col="4" />
                        <x-form.select label="TIPO FLUJO EFECTIVO" name="tipoflujo_efectivo_id" id="tipoflujo_efectivo_id"
                            :options="$combo_tipo_flujo_efectivo" :value="$cuenta_contable->tipo_flujo_efectivo_id" icon="ri-exchange-funds-line" col="4" />
                    </div>
                </div>

                {{-- Código migración (oculto, igual que en meta) --}}
                <div class="row ocultar">
                    <x-form.input label="CÓDIGO MIGRACIÓN" name="codigo_migracion" icon="ri-barcode-line"
                        :value="$cuenta_contable->codigo_migracion" placeholder="Código migración" col="6" />
                </div>

                <div class="sic-modal-footer">
                    <span class="sic-modal-footer-hint">
                        <i class="ri-shield-check-line text-success"></i> Los cambios se reordenan automáticamente en el plan contable.
                    </span>
                    <div class="sic-modal-footer-actions">
                        <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="sic-btn sic-btn-save sic-btn-lg">
                            <i class="bi bi-check2-circle"></i> {{ $envio === 'M' ? 'Guardar Cambios' : 'Registrar Cuenta' }}
                        </button>
                    </div>
                </div>
            </form>
        </div>

        {{-- ── Cuentas destino ─────────────────────────────────────── --}}
        <div class="tab-pane fade {{ $envio === 'A' ? 'ocultar' : '' }}" id="pcTabDestino">
            <form id="formPcDestinos" action="{{ url('/guardar-compras-cuenta-contable/' . $idopcion) }}" autocomplete="off" novalidate>
                @csrf
                <input type="hidden" name="cuenta_contable_id" value="{{ $cuenta_contable->id }}">
                <input type="hidden" name="anio" value="{{ $anio }}">

                <div class="sic-form-section">
                    <div class="sic-form-section-head">
                        <h6 class="sic-form-section-title">
                            <span class="sic-section-icon"><i class="ri-arrow-left-right-line"></i></span>
                            Distribución y Cuentas Destino
                        </h6>
                    </div>
                    <div class="row">
                        <x-form.select label="CUENTA DEBE 01" name="cuenta_contable_tran_debe01_id" id="cuenta_contable_tran_debe01_id"
                            :options="$combo_cuenta_tran_debe01" :value="$cuenta_contable->cuenta_contable_transferencia_debe" icon="ri-arrow-right-line" col="6" />
                        <x-form.input label="PORCENTAJE DEBE 01" name="cuenta_contable_por_debe01_id" icon="ri-percent-line"
                            :value="$cuenta_contable->transferencia_debe_porcentaje" placeholder="Porcentaje transferencia debe 01" col="6" />
                        <x-form.select label="CUENTA DEBE 02" name="cuenta_contable_tran_debe02_id" id="cuenta_contable_tran_debe02_id"
                            :options="$combo_cuenta_tran_debe02" :value="$cuenta_contable->cuenta_contable_transferencia_debe02" icon="ri-arrow-right-line" col="6" />
                        <x-form.input label="PORCENTAJE DEBE 02" name="cuenta_contable_por_debe02_id" icon="ri-percent-line"
                            :value="$cuenta_contable->transferencia_debe02_porcentaje" placeholder="Porcentaje transferencia debe 02" col="6" />
                        <x-form.select label="CUENTA DESTINO HABER" name="cuenta_contable_tran_haber_id" id="cuenta_contable_tran_haber_id"
                            :options="$combo_cuenta_tran_haber" :value="$cuenta_contable->cuenta_contable_transferencia_haber" icon="ri-arrow-left-line" col="6" />
                    </div>
                </div>

                <div class="sic-modal-footer">
                    <span class="sic-modal-footer-hint">
                        <i class="ri-information-line text-primary"></i> Configure los destinos automáticos para asientos de compras/gastos.
                    </span>
                    <div class="sic-modal-footer-actions">
                        <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="sic-btn sic-btn-save sic-btn-lg">
                            <i class="bi bi-check2-circle"></i> Guardar Destinos
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
