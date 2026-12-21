<div class="modal-header">
    <div class="sic-modal-header-wrap">
        <div class="sic-modal-icon">
            <i class="ri-checkbox-multiple-line"></i>
        </div>
        <div>
            <h5 class="modal-title mb-0">Generación de Ajustes</h5>
            <div class="sic-modal-meta">
                @if($periodoactual)
                    <span class="sic-modal-pill sic-modal-pill-code">{{ trim((string) $periodoactual->TXT_CODIGO) }}</span>
                    <span class="sic-modal-subtitle">Año {{ $periodoactual->COD_ANIO }}</span>
                @endif
            </div>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
</div>

<div class="modal-body">
    @if(!empty($mensaje_error))
        <div class="alert alert-danger d-flex align-items-start gap-2 mb-0" role="alert">
            <i class="bi bi-exclamation-octagon-fill fs-5 mt-1"></i>
            <div>
                <div class="fw-semibold">No se pudo completar la verificación</div>
                <div class="small mt-1">{{ $mensaje_error }}</div>
            </div>
        </div>
    @elseif($periodoactual)
        <div class="sic-form-section mb-0">
            <div class="sic-form-section-head">
                <h6 class="sic-form-section-title">
                    <span class="sic-section-icon"><i class="ri-check-double-line"></i></span>
                    Proceso completado
                </h6>
            </div>
            <p class="mb-3 small text-muted">
                Se procesaron <strong>{{ $procesados ?? 0 }}</strong> periodo(s) y actualmente existen
                <strong>{{ $total_registros_anio ?? 0 }}</strong> registros de verificación en el año
                <strong>{{ $periodoactual->COD_ANIO }}</strong>.
            </p>
            <button type="button"
                class="sic-btn sic-btn-excel w-100 justify-content-center btnDescargarVerificacionXlsx"
                data-anio="{{ $periodoactual->COD_ANIO }}"
                data-url="{{ url('/decargar-veificacion-ajuste/' . $periodoactual->COD_ANIO) }}">
                <i class="bi bi-file-earmark-excel"></i>
                Descargar Ajuste del Periodo {{ $periodoactual->COD_ANIO }} (.xlsx)
            </button>
        </div>
    @endif
</div>

<div class="sic-modal-footer">
    <span class="sic-modal-footer-hint">
        <i class="ri-database-2-line text-primary"></i> Tabla <strong>VERIFICACION</strong> actualizada.
    </span>
    <div class="sic-modal-footer-actions">
        <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cerrar</button>
    </div>
</div>
