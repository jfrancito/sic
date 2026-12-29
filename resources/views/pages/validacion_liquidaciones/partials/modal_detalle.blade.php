<div class="modal-header sic-modal-header-wrap">
    <div class="d-flex align-items-center gap-3">
        <div class="sic-modal-icon">
            <i class="ri-file-list-3-line"></i>
        </div>
        <div class="sic-modal-meta">
            <h5 class="modal-title mb-0 fw-bold">
                Liquidación {{ trim((string) $documento->NRO_SERIE) }}-{{ trim((string) $documento->NRO_DOC) }}
            </h5>
            <div class="d-flex align-items-center gap-2 mt-1 flex-wrap">
                <span class="sic-modal-pill sic-modal-pill-code">{{ $documento->COD_DOCUMENTO_CTBLE }}</span>
                <span class="sic-modal-pill sic-modal-pill-edit">{{ $documento->NOM_CENTRO ?? 'Sin centro' }}</span>
            </div>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
</div>

<div class="modal-body p-4">
    {{-- Cabecera del Documento --}}
    <div class="sic-form-section mb-4">
        <div class="row g-3">
            <div class="col-md-5">
                <small class="text-muted d-block">Proveedor</small>
                <span class="fw-bold">{{ $documento->TXT_EMPR_EMISOR }}</span>
                @if(!empty($documento->NRO_RUC_EMISOR))
                    <small class="text-muted d-block">RUC: {{ $documento->NRO_RUC_EMISOR }}</small>
                @endif
            </div>
            <div class="col-md-3">
                <small class="text-muted d-block">Fecha Emisión</small>
                <span class="fw-semibold">{{ !empty($documento->FEC_EMISION) ? date('d/m/Y', strtotime($documento->FEC_EMISION)) : '-' }}</span>
            </div>
            <div class="col-md-2">
                <small class="text-muted d-block">Total Liquidación</small>
                <span class="fw-bold text-primary">S/ {{ number_format((float) $documento->CAN_TOTAL, 2) }}</span>
            </div>
            <div class="col-md-2">
                <small class="text-muted d-block">Anticipo</small>
                <span class="fw-bold text-info">
                    {{ (float) $documento->CAN_ANTICIPO > 0 ? 'S/ ' . number_format((float) $documento->CAN_ANTICIPO, 2) : '-' }}
                </span>
            </div>
        </div>
    </div>

    {{-- Asientos Vinculados (Activos e Inactivos) --}}
    @forelse($asientos as $ast)
        @php
            $cab = $ast['cabecera'];
            $movs = $ast['movimientos'];
            $activo = (int) ($cab->COD_ESTADO ?? 0) === 1;
            $cuadradoCab = abs((float) $cab->CAN_TOTAL_DEBE - (float) $cab->CAN_TOTAL_HABER) <= 0.01;
            $sumDebe = 0;
            $sumHaber = 0;
            foreach ($movs as $mv) {
                $sumDebe += (float) $mv->CAN_DEBE_MN;
                $sumHaber += (float) $mv->CAN_HABER_MN;
            }
            $difMov = abs($sumDebe - $sumHaber);
        @endphp
        <div class="sic-form-section mb-3 {{ !$activo ? 'opacity-75 border-danger' : '' }}">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2 pb-2 border-bottom">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge bg-primary">{{ $cab->TXT_CATEGORIA_TIPO_ASIENTO }}</span>
                    <span class="fw-bold">{{ $cab->COD_ASIENTO }}</span>
                    <span class="badge {{ $activo ? 'bg-success' : 'bg-danger' }}">
                        {{ $activo ? 'ACTIVO' : 'INACTIVO / ANULADO' }}
                    </span>
                    <span class="badge {{ $cuadradoCab ? 'bg-success' : 'bg-warning text-dark' }}">
                        {{ $cuadradoCab ? 'CUADRADO' : 'DESCUADRADO' }}
                    </span>
                </div>
                <small class="text-muted">
                    Fecha: <strong>{{ !empty($cab->FEC_ASIENTO) ? date('d/m/Y', strtotime($cab->FEC_ASIENTO)) : '-' }}</strong> |
                    Moneda: <strong>{{ $cab->TXT_CATEGORIA_MONEDA ?? '-' }}</strong> |
                    Total: <strong>S/ {{ number_format((float) $cab->CAN_TOTAL_DEBE, 2) }}</strong>
                </small>
            </div>
            <p class="small text-muted mb-2">{{ $cab->TXT_GLOSA }}</p>

            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center">Lín.</th>
                            <th>Cuenta</th>
                            <th>Descripción de la Cuenta</th>
                            <th>Glosa del Movimiento</th>
                            <th class="text-end">Debe MN (S/)</th>
                            <th class="text-end">Haber MN (S/)</th>
                            <th class="text-end">Debe ME ($)</th>
                            <th class="text-end">Haber ME ($)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($movs as $m)
                            <tr>
                                <td class="text-center">{{ $m->NRO_LINEA }}</td>
                                <td class="fw-semibold">{{ $m->TXT_CUENTA_CONTABLE }}</td>
                                <td>{{ $m->NOM_CUENTA ?? '' }}</td>
                                <td>{{ $m->TXT_GLOSA }}</td>
                                <td class="text-end">{{ (float) $m->CAN_DEBE_MN > 0 ? number_format((float) $m->CAN_DEBE_MN, 2) : '-' }}</td>
                                <td class="text-end">{{ (float) $m->CAN_HABER_MN > 0 ? number_format((float) $m->CAN_HABER_MN, 2) : '-' }}</td>
                                <td class="text-end">{{ (float) $m->CAN_DEBE_ME > 0 ? number_format((float) $m->CAN_DEBE_ME, 2) : '-' }}</td>
                                <td class="text-end">{{ (float) $m->CAN_HABER_ME > 0 ? number_format((float) $m->CAN_HABER_ME, 2) : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="4" class="text-end">TOTALES DEL ASIENTO:</td>
                            <td class="text-end">{{ number_format($sumDebe, 2) }}</td>
                            <td class="text-end">{{ number_format($sumHaber, 2) }}</td>
                            <td colspan="2" class="text-center">
                                @if($difMov < 0.01)
                                    <span class="badge bg-success">CUADRADO</span>
                                @else
                                    <span class="badge bg-danger">DIF: S/ {{ number_format($difMov, 2) }}</span>
                                @endif
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @empty
        <div class="alert alert-danger mb-0 d-flex align-items-center gap-2">
            <i class="ri-error-warning-fill fs-18"></i>
            <div><strong>Atención:</strong> Esta liquidación no tiene ningún asiento contable generado todavía en el sistema.</div>
        </div>
    @endforelse
</div>

<div class="modal-footer sic-modal-footer">
    <div class="sic-modal-footer-hint">
        <i class="ri-information-line me-1"></i>
        Se muestran todos los asientos vinculados (activos e inactivos).
    </div>
    <div class="sic-modal-footer-actions">
        <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">
            <i class="ri-close-line"></i>
            <span>Cerrar</span>
        </button>
    </div>
</div>
