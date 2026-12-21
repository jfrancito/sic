@php
    $tituloBanco = ((string) $cajabanco->IND_CAJA === '1')
        ? trim((string) $cajabanco->TXT_CAJA_BANCO)
        : trim((string) $cajabanco->TXT_BANCO);
@endphp

<div class="modal-header sic-modal-header-wrap">
    <div class="d-flex align-items-center gap-3">
        <div class="sic-modal-icon">
            <i class="ri-bank-line"></i>
        </div>
        <div class="sic-modal-meta">
            <h5 class="modal-title mb-0 fw-bold">{{ $tituloBanco }}</h5>
            <div class="d-flex align-items-center gap-2 mt-1 flex-wrap">
                <span class="sic-modal-pill sic-modal-pill-code">{{ trim((string) $cajabanco->TXT_NRO_CCI) ?: 'Sin Nro. Cuenta' }}</span>
                <span class="sic-modal-pill sic-modal-pill-edit">{{ (string) $cajabanco->IND_CAJA === '1' ? 'Caja' : 'Banco' }}</span>
            </div>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
</div>

<form id="formAsociarBancoCaja" novalidate>
    <div class="modal-body p-4">
        <input type="hidden" name="caja_banco_id" value="{{ $cajabanco->COD_CAJA_BANCO }}">

        <ul class="nav sic-tabs-pills mb-3" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabConfiguracionCB" type="button" role="tab">
                    <i class="ri-settings-3-line me-1"></i> Configuración
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="tabConfiguracionCB" role="tabpanel">
                <div class="sic-form-section">
                    <div class="sic-form-section-head mb-3">
                        <div class="sic-section-icon">
                            <i class="ri-links-line"></i>
                        </div>
                        <h6 class="mb-0 fw-semibold">Asociar caja y banco</h6>
                        <span class="sic-badge-req ms-auto">Obligatorio</span>
                    </div>

                    <div class="row g-2 sic-filtros">
                        <div class="col-12">
                            <x-form.select
                                col="12"
                                id="cuenta_contable_id"
                                name="cuenta_contable_id"
                                label="Caja y banco"
                                icon="ri-bank-card-line"
                                :options="$combo_cuenta_contable"
                                :value="trim((string) $cajabanco->TXT_TIPO_REFERENCIA)"
                                required="required"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal-footer sic-modal-footer">
        <div class="sic-modal-footer-hint">
            <i class="ri-information-line me-1"></i>
            Seleccione la cuenta contable nivel 6 correspondiente.
        </div>
        <div class="sic-modal-footer-actions">
            <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">
                <i class="ri-close-line"></i>
                <span>Cancelar</span>
            </button>
            <button type="submit" class="sic-btn sic-btn-save sic-btn-lg" id="btnGuardarAsociacionCB">
                <i class="ri-save-3-line"></i>
                <span>Guardar</span>
            </button>
        </div>
    </div>
</form>
