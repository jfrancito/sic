@php
    $esDolares = stripos((string) ($documento->MONEDA ?? ''), 'DOL') !== false
        || stripos((string) ($documento->MONEDA ?? ''), 'USD') !== false;
    $simbolo  = $esDolares ? '$ ' : 'S/ ';
    $totalDoc = (float) ($documento->TOTAL_VENTA_ORIG ?? 0);
@endphp

{{-- Cabecera del Comprobante --}}
<div class="sic-form-section">
    <div class="row g-2 mb-2">
        <div class="col-md-4">
            <div class="sic-detail-label">Comprobante</div>
            <div class="sic-detail-value fw-bold text-primary">{{ trim(($documento->SERIE ?? '') . '-' . ($documento->NUMERO ?? '')) }}</div>
        </div>
        <div class="col-md-3">
            <div class="sic-detail-label">Fecha Emisión</div>
            <div class="sic-detail-value">{{ !empty($documento->FEC_VENTA) ? date('d/m/Y', strtotime($documento->FEC_VENTA)) : '—' }}</div>
        </div>
        <div class="col-md-2">
            <div class="sic-detail-label">Moneda</div>
            <div class="sic-detail-value">{{ $esDolares ? 'DÓLARES' : 'SOLES' }}</div>
        </div>
        <div class="col-md-3">
            <div class="sic-detail-label">Total Documento</div>
            <div class="sic-detail-value text-end fw-bold text-success">{{ $simbolo }}{{ number_format($totalDoc, 2) }}</div>
        </div>
        <div class="col-12">
            <div class="sic-detail-label">Proveedor</div>
            <div class="sic-detail-value">{{ $documento->RZ_PROVEEDOR ?? 'SCOTIABANK PERU S.A.A.' }} (RUC: {{ $documento->RUC_PROVEEDOR ?? '20100043140' }})</div>
        </div>
    </div>
</div>

{{-- Conceptos Importados FE_DETALLE_DOCUMENTO --}}
<div class="sic-form-section pb-3">
    <div class="sic-form-section-head d-flex align-items-center gap-2">
        <span class="sic-section-icon"><i class="ri-file-list-2-line"></i></span>
        <span class="fw-bold text-dark">Conceptos Importados del XML (Serie FE02)</span>
    </div>

    <div class="table-responsive mb-2">
        <table class="table table-bordered table-sm align-middle mb-0" style="font-size: 12px;">
            <thead class="table-light">
                <tr>
                    <th class="text-center" style="width: 45px;">#</th>
                    <th>Descripción / Producto</th>
                    <th class="text-end" style="width: 150px;">Importe Registrado</th>
                </tr>
            </thead>
            <tbody>
                @forelse($detalles as $idx => $det)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $det->PRODUCTO ?? '—' }}</td>
                        <td class="text-end sic-num">{{ $simbolo }}{{ number_format((float) ($det->VAL_VENTA_ORIG ?? 0), 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center text-muted">Sin líneas de detalle importadas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="small text-muted">
        <i class="ri-information-line text-primary me-1"></i>
        En comprobantes Scotiabank serie <strong>FE02</strong> el XML puede omitir el importe de intereses financieros en el detalle.
        Ajuste los importes abajo para que la suma iguale exactamente al Total Proveedor.
    </div>
</div>

{{-- Formulario de Desglose --}}
<form id="formDesgloseScotiabank" novalidate>
    <input type="hidden" id="modal_scotia_id_documento" name="id_documento" value="{{ $documento->ID_DOCUMENTO }}">
    <input type="hidden" id="modal_scotia_total_doc" value="{{ number_format($totalDoc, 2, '.', '') }}">
    <input type="hidden" id="modal_scotia_simbolo" value="{{ $simbolo }}">

    <div class="sic-form-section pb-3">
        <div class="sic-form-section-head d-flex align-items-center gap-2">
            <span class="sic-section-icon"><i class="ri-calculator-line"></i></span>
            <span class="fw-bold text-dark">Desglose Contable (Debe)</span>
        </div>

        <div class="row g-2 align-items-end mb-2">
            <div class="col-md-3">
                <label class="label">Cuenta Comisión</label>
                <input type="text" class="form-control bg-light fw-semibold" id="modal_scotia_cta_comision" name="nro_cuenta_comision" value="639101" readonly>
            </div>
            <div class="col-md-5">
                <label class="label">1. Comisión Bancaria</label>
                <input type="text" class="form-control bg-light" value="Portes comision mantenimiento" readonly>
            </div>
            <div class="col-md-4">
                <label class="label">Importe Comisión ({{ trim($simbolo) }})</label>
                <input type="number" step="0.01" min="0" class="form-control text-end fw-semibold input-calculo-scotia" id="modal_scotia_comision" name="monto_comision" value="{{ number_format($monto_comision_sug, 2, '.', '') }}" required>
            </div>
        </div>

        <div class="row g-2 align-items-end mb-2">
            <div class="col-md-3">
                <label class="label">Cuenta Interés</label>
                <input type="text" class="form-control bg-light fw-semibold" id="modal_scotia_cta_interes" name="nro_cuenta_interes" value="673114" readonly>
            </div>
            <div class="col-md-5">
                <label class="label">2. Intereses Adelantados / Financieros</label>
                <input type="text" class="form-control bg-light" value="Gasto por Interes - Banco Scotiabank" readonly>
            </div>
            <div class="col-md-4">
                <label class="label">Importe Interés ({{ trim($simbolo) }})</label>
                <input type="number" step="0.01" min="0" class="form-control text-end fw-semibold input-calculo-scotia" id="modal_scotia_interes" name="monto_interes" value="{{ number_format($monto_interes_sug, 2, '.', '') }}" required>
            </div>
        </div>

        <div class="row g-2 align-items-end mb-3">
            <div class="col-md-3">
                <label class="label">Cuenta ITF</label>
                <input type="text" class="form-control bg-light fw-semibold" id="modal_scotia_cta_itf" name="nro_cuenta_itf" value="641201" readonly>
            </div>
            <div class="col-md-5">
                <label class="label">3. ITF</label>
                <input type="text" class="form-control bg-light" value="Impuesto a las transacciones financieras" readonly>
            </div>
            <div class="col-md-4">
                <label class="label">Importe ITF ({{ trim($simbolo) }})</label>
                <input type="number" step="0.01" min="0" class="form-control text-end fw-semibold input-calculo-scotia" id="modal_scotia_itf" name="monto_itf" value="{{ number_format($monto_itf_sug, 2, '.', '') }}" required>
            </div>
        </div>

        {{-- Bloque de cuadre en vivo --}}
        <div class="p-3 rounded-3 border bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <div class="small text-muted">Total Proveedor (Haber 421201): <strong>{{ $simbolo }}{{ number_format($totalDoc, 2) }}</strong></div>
                <div class="small text-muted">Suma Debe (Comisión + Interés + ITF): <strong id="lblSumaDebeScotia">{{ $simbolo }}{{ number_format($monto_comision_sug + $monto_interes_sug + $monto_itf_sug, 2) }}</strong></div>
            </div>
            <div id="lblEstadoCuadreScotia" class="fw-bold text-success">
                <i class="ri-checkbox-circle-line me-1"></i>CUADRADO PERFECTAMENTE
            </div>
        </div>
    </div>

    <div class="sic-modal-footer">
        <span class="sic-modal-footer-hint">
            <i class="ri-shield-check-line"></i> Tolerancia de cuadre: &lt; 0.05
        </span>
        <div class="sic-modal-footer-actions">
            <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">
                <i class="ri-close-line"></i><span>Cancelar</span>
            </button>
            <button type="button" class="sic-btn sic-btn-save sic-btn-lg" id="btnConfirmarScotiabankDesglose">
                <i class="ri-check-double-line"></i><span>Generar Asiento Desglosado</span>
            </button>
        </div>
    </div>
</form>
