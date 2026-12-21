<div class="modal-header">
    <div class="sic-modal-header-wrap">
        <div class="sic-modal-icon">
            <i class="ri-file-list-3-line"></i>
        </div>
        <div>
            <h5 class="modal-title mb-0">{{ $glosa }}</h5>
            <div class="sic-modal-meta">
                @if($periodo)
                    <span class="sic-modal-pill sic-modal-pill-code">{{ trim((string) $periodo->TXT_CODIGO) }}</span>
                    <span class="sic-modal-subtitle">{{ trim((string) $periodo->TXT_NOMBRE) }}</span>
                @endif
                @if(!empty($asiento_previo))
                    <span class="sic-modal-pill sic-modal-pill-edit">
                        <i class="ri-refresh-line"></i> Reemplazará asiento {{ $asiento_previo }}
                    </span>
                @else
                    <span class="sic-modal-pill sic-modal-pill-new">
                        <i class="ri-add-circle-line"></i> Nuevo asiento
                    </span>
                @endif
            </div>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
</div>

<div class="modal-body">
    @if(!empty($mensaje_error))
        <div class="alert alert-danger d-flex align-items-start gap-2 mb-3" role="alert">
            <i class="bi bi-exclamation-octagon-fill fs-5 mt-1"></i>
            <div>
                <div class="fw-semibold">No se pudo generar la vista previa del asiento</div>
                <div class="small mt-1">{{ $mensaje_error }}</div>
            </div>
        </div>
    @elseif(count($listacc) > 0)
        <div class="alert alert-danger mb-3" role="alert">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <div class="fw-semibold d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>Cargos sin Centro de Costo ({{ count($listacc) }})</span>
                </div>
                @if($periodo)
                    <a href="{{ url('/gestion-configuracion-centro-costo-trabajador/' . $idopcion . '/' . trim((string) $periodo->COD_PERIODO)) }}"
                        target="_blank" class="sic-btn sic-btn-primary">
                        <i class="bi bi-sliders"></i> Configurar Centros de Costo
                    </a>
                @endif
            </div>
            <ul class="mb-0 ps-3 small">
                @foreach($listacc as $cargo)
                    <li>{{ $cargo }}</li>
                @endforeach
            </ul>
        </div>
    @elseif(count($array_cabecera) > 0)
        @if(!empty($asiento_previo))
            <div class="alert alert-warning d-flex align-items-center gap-2 mb-3 py-2 small" role="alert">
                <i class="bi bi-info-circle-fill"></i>
                <span>Ya existe un asiento activo (<strong>{{ $asiento_previo }}</strong>) para este periodo y glosa. Al guardar, el anterior será extornado automáticamente y se registrará el nuevo.</span>
            </div>
        @endif

        <div class="sic-form-section">
            <div class="sic-form-section-head">
                <h6 class="sic-form-section-title">
                    <span class="sic-section-icon"><i class="ri-bookmark-line"></i></span>
                    Cabecera del Asiento
                </h6>
            </div>
            <div id="tablaCabeceraAsientoModal" class="sic-tabulator sic-ap-modal-table"
                data-cabecera="{{ json_encode($array_cabecera, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>
        </div>

        <div class="sic-form-section mb-0">
            <div class="sic-form-section-head">
                <h6 class="sic-form-section-title">
                    <span class="sic-section-icon"><i class="ri-table-line"></i></span>
                    Detalle de Movimientos Contables ({{ count($array_detalle) }} líneas)
                </h6>
                <button type="button" class="sic-btn sic-btn-excel" id="btnExportarDetalleAsiento">
                    <i class="bi bi-file-earmark-excel"></i> Exportar Detalle
                </button>
            </div>
            <div id="tablaDetalleAsientoModal" class="sic-tabulator sic-ap-modal-table"
                data-detalle="{{ json_encode($array_detalle, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"
                data-glosa="{{ $glosa }}"
                data-periodo-txt="{{ $periodo ? trim((string) $periodo->TXT_CODIGO) : '' }}"></div>
        </div>
    @else
        <div class="alert alert-danger d-flex align-items-center gap-2 mb-0" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            <span>No se puede exportar reportes en este periodo, porque la Planilla no ha sido consolidada y enviada.</span>
        </div>
    @endif
</div>

@if($periodo && empty($mensaje_error) && count($listacc) === 0 && count($array_cabecera) > 0 && count($array_detalle) > 0)
    <form method="POST" id="formGuardarAsientoPlanilla" novalidate
        action="{{ url('/planilla-guardar-data/' . $idopcion) }}">
        @csrf
        <input type="hidden" name="array_cabecera" id="array_cabecera"
            value="{{ json_encode($array_cabecera, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}">
        <input type="hidden" name="array_detalle" id="array_detalle"
            value="{{ json_encode($array_detalle, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}">
        <input type="hidden" name="periodog_id" id="periodog_id" value="{{ trim((string) $periodo->COD_PERIODO) }}">

        <div class="sic-modal-footer">
            <span class="sic-modal-footer-hint">
                <i class="ri-shield-check-line text-primary"></i>
                Se registrará en <strong>WEB.asientos</strong> y <strong>WEB.asientomovimientos</strong> bajo transacción.
            </span>
            <div class="sic-modal-footer-actions">
                <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="sic-btn sic-btn-save sic-btn-lg" id="btnGuardarAsientoPlanilla">
                    <i class="bi bi-check2-circle"></i> Guardar Asiento
                </button>
            </div>
        </div>
    </form>
@else
    <div class="sic-modal-footer">
        <span class="sic-modal-footer-hint">
            <i class="ri-information-line text-primary"></i> Verifique los requisitos del periodo antes de registrar el asiento.
        </span>
        <div class="sic-modal-footer-actions">
            <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cerrar</button>
        </div>
    </div>
@endif
