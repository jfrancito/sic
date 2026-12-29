@php
    $debeCab  = (float) ($asiento->CAN_TOTAL_DEBE ?? 0);
    $haberCab = (float) ($asiento->CAN_TOTAL_HABER ?? 0);
    $difCab   = abs($debeCab - $haberCab);
    $descuadradoCab = $difCab > 0.01;

    $sumDebeMn  = 0.0;
    $sumHaberMn = 0.0;
    $sumDebeMe  = 0.0;
    $sumHaberMe = 0.0;
    foreach ($movimientos as $m) {
        $sumDebeMn  += (float) ($m->CAN_DEBE_MN ?? 0);
        $sumHaberMn += (float) ($m->CAN_HABER_MN ?? 0);
        $sumDebeMe  += (float) ($m->CAN_DEBE_ME ?? 0);
        $sumHaberMe += (float) ($m->CAN_HABER_ME ?? 0);
    }
    $difReal = abs($sumDebeMn - $sumHaberMn);
@endphp

<div class="sic-form-section" style="border-left: 4px solid {{ $descuadradoCab ? '#dc2626' : '#16a34a' }};">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-2 border-bottom">
        <div>
            <span class="fw-bold text-dark fs-15">Asiento: {{ $asiento->COD_ASIENTO }}</span>
            <span class="ms-2 badge {{ $descuadradoCab ? 'bg-danger' : 'bg-success' }}">
                {{ $descuadradoCab ? 'DESCUADRADO (Dif: S/ ' . number_format($difCab, 2) . ')' : 'CUADRADO' }}
            </span>
        </div>
        <div class="text-muted small">
            <strong>Fecha:</strong> {{ !empty($asiento->FEC_ASIENTO) ? date('d/m/Y', strtotime($asiento->FEC_ASIENTO)) : '—' }}
            &nbsp;|&nbsp;
            <strong>T.C.:</strong> {{ number_format((float) ($asiento->CAN_TIPO_CAMBIO ?? 0), 4) }}
        </div>
    </div>

    <div class="row g-2 mb-2">
        <div class="col-md-3">
            <div class="sic-detail-label">Periodo</div>
            <div class="sic-detail-value">{{ $asiento->TXT_PERIODO ?? ($asiento->COD_PERIODO ?? '—') }}</div>
        </div>
        <div class="col-md-3">
            <div class="sic-detail-label">Tipo Asiento / Moneda</div>
            <div class="sic-detail-value">{{ $asiento->TXT_CATEGORIA_TIPO_ASIENTO ?? '—' }} / {{ $asiento->TXT_CATEGORIA_MONEDA ?? '—' }}</div>
        </div>
        <div class="col-md-6">
            <div class="sic-detail-label">Glosa del Asiento</div>
            <div class="sic-detail-value">{{ $asiento->TXT_GLOSA ?? '—' }}</div>
        </div>
    </div>
</div>

<div class="sic-form-section pb-3">
    <div class="sic-form-section-head d-flex align-items-center gap-2">
        <span class="sic-section-icon"><i class="ri-list-ordered"></i></span>
        <span class="fw-bold text-dark">Movimientos Contables ({{ count($movimientos) }} líneas)</span>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-hover table-sm align-middle mb-0" style="font-size: 12.5px;">
            <thead class="table-dark">
                <tr>
                    <th class="text-center" style="width: 50px;">Lín.</th>
                    <th style="width: 95px;">Cuenta</th>
                    <th>Descripción de la Cuenta</th>
                    <th>Glosa de Línea</th>
                    <th class="text-end" style="width: 115px;">Debe MN (S/)</th>
                    <th class="text-end" style="width: 115px;">Haber MN (S/)</th>
                    <th class="text-end" style="width: 110px;">Debe ME ($)</th>
                    <th class="text-end" style="width: 110px;">Haber ME ($)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($movimientos as $mov)
                    <tr>
                        <td class="text-center">{{ $mov->NRO_LINEA }}</td>
                        <td class="fw-semibold">{{ $mov->TXT_CUENTA_CONTABLE }}</td>
                        <td>{{ $mov->NOMBRE_CUENTA }}</td>
                        <td>{{ $mov->TXT_GLOSA }}</td>
                        <td class="text-end sic-num">{{ number_format((float) $mov->CAN_DEBE_MN, 2) }}</td>
                        <td class="text-end sic-num">{{ number_format((float) $mov->CAN_HABER_MN, 2) }}</td>
                        <td class="text-end sic-num">{{ number_format((float) $mov->CAN_DEBE_ME, 2) }}</td>
                        <td class="text-end sic-num">{{ number_format((float) $mov->CAN_HABER_ME, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-3">Sin movimientos registrados.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="4" class="text-end">
                        TOTALES REALES:
                        @if($difReal > 0.01)
                            <span class="badge bg-danger ms-2">DIFERENCIA MN: S/ {{ number_format($difReal, 2) }}</span>
                        @else
                            <span class="badge bg-success ms-2">CUADRADO</span>
                        @endif
                    </td>
                    <td class="text-end sic-num">{{ number_format($sumDebeMn, 2) }}</td>
                    <td class="text-end sic-num">{{ number_format($sumHaberMn, 2) }}</td>
                    <td class="text-end sic-num">{{ number_format($sumDebeMe, 2) }}</td>
                    <td class="text-end sic-num">{{ number_format($sumHaberMe, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<div class="sic-modal-footer">
    <span class="sic-modal-footer-hint">
        <i class="ri-information-line"></i>
        Total Cabecera: Debe S/ {{ number_format($debeCab, 2) }} | Haber S/ {{ number_format($haberCab, 2) }}
    </span>
    <div class="sic-modal-footer-actions">
        <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">
            <i class="ri-close-line"></i><span>Cerrar</span>
        </button>
    </div>
</div>
