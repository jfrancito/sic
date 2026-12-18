@php
    $tieneCuentaActual = ($nro_cuenta_actual !== '');
@endphp

<div class="modal-header">
    <div class="sic-modal-header-wrap">
        <div class="sic-modal-icon">
            <i class="ri-exchange-dollar-line"></i>
        </div>
        <div>
            <h5 class="modal-title mb-0">Asignar / Cambiar Cuenta de Gasto</h5>
            <div class="sic-modal-meta">
                <span class="sic-modal-pill {{ $tieneCuentaActual ? 'sic-modal-pill-edit' : 'sic-modal-pill-new' }}">
                    <i class="{{ $tieneCuentaActual ? 'ri-edit-line' : 'ri-add-circle-line' }}"></i>
                    {{ $tieneCuentaActual ? 'Cambiar cuenta' : 'Asignar cuenta' }}
                </span>
                <span class="sic-modal-pill sic-modal-pill-code">{{ $cod_producto }}</span>
                <span class="sic-modal-subtitle">Actualización en WEB.SERV_CONT_SERV_OSIRIS</span>
            </div>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
</div>

<div class="modal-body">
    <form id="formCambiarCuentaGasto" action="{{ url('/ajax-guardar-cuenta-gasto') }}" autocomplete="off" novalidate>
        @csrf
        <input type="hidden" name="idopcion" value="{{ $idopcion }}">
        <input type="hidden" name="cod_producto" id="modal_cod_producto" value="{{ $cod_producto }}">
        <input type="hidden" name="cod_empr" id="modal_cod_empr" value="{{ $cod_empr }}">
        <input type="hidden" name="ejercicio" id="modal_ejercicio" value="{{ $ejercicio }}">

        <div class="sic-form-section">
            <div class="sic-form-section-head">
                <h6 class="sic-form-section-title">
                    <span class="sic-section-icon"><i class="ri-file-info-line"></i></span>
                    Información del Servicio en Planilla
                </h6>
                <span class="sic-modal-pill sic-rsp-pill-ejercicio">Ejercicio {{ $ejercicio }}</span>
            </div>

            <div class="row">
                <div class="col-md-12 sic-detail-item">
                    <div class="sic-detail-label">Empresa</div>
                    <div class="sic-detail-value">{{ $nom_empr }} ({{ $cod_empr }})</div>
                </div>
                <div class="col-md-4 sic-detail-item">
                    <div class="sic-detail-label">Código Servicio</div>
                    <div class="sic-detail-value"><span class="sic-badge-cuenta">{{ $cod_producto }}</span></div>
                </div>
                <div class="col-md-8 sic-detail-item">
                    <div class="sic-detail-label">Servicio</div>
                    <div class="sic-detail-value">{{ $servicio }}</div>
                </div>
                <div class="col-md-12 sic-detail-item mb-2">
                    <div class="sic-detail-label">Cuenta de Gasto Actual</div>
                    <div class="sic-detail-value">
                        @if($tieneCuentaActual)
                            <span class="sic-badge-estado sic-badge-activo">
                                <i class="bi bi-check-circle-fill"></i>
                                {{ $nro_cuenta_actual }}{{ $nombre_cuenta_actual !== '' ? ' - ' . $nombre_cuenta_actual : '' }}
                            </span>
                        @else
                            <span class="sic-badge-estado sic-badge-inactivo">
                                <i class="bi bi-exclamation-triangle-fill"></i>
                                Sin Cuenta Asignada
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="sic-form-section">
            <div class="sic-form-section-head">
                <h6 class="sic-form-section-title">
                    <span class="sic-section-icon"><i class="ri-Book-2-line ri-book-2-line"></i></span>
                    Configuración Contable
                </h6>
            </div>

            <div class="row">
                <x-form.select label="Seleccionar Nueva Cuenta de Gasto" name="cuenta_id" id="modal_cuenta_contable_id"
                    :options="$combo_cuentas" :value="$cuenta_actual_id"
                    icon="ri-bank-card-line" col="12" />
            </div>
            <p class="sic-rsp-help-text mb-2">
                <i class="ri-search-eye-line me-1"></i>
                Busque por número de cuenta o descripción (cuentas activas de la empresa para el ejercicio {{ $ejercicio }}).
            </p>
        </div>

        <div class="sic-modal-footer">
            <span class="sic-modal-footer-hint">
                <i class="ri-information-line text-primary"></i>
                Seleccione "-- Sin Cuenta / Quitar Cuenta --" si desea dejar el servicio pendiente.
            </span>
            <div class="sic-modal-footer-actions">
                <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="sic-btn sic-btn-save sic-btn-lg btn-guardar-cuenta-gasto">
                    <i class="bi bi-check2-circle"></i> Guardar Cuenta de Gasto
                </button>
            </div>
        </div>
    </form>
</div>
