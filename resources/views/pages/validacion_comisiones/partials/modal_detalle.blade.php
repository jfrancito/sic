@php
    $esDolares = stripos((string) ($documento->MONEDA ?? ''), 'DOL') !== false
        || stripos((string) ($documento->MONEDA ?? ''), 'USD') !== false;
    $simbolo = $esDolares ? '$ ' : 'S/ ';
@endphp

{{-- Cabecera del Documento --}}
<div class="sic-form-section">
    <div class="sic-form-section-head d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="sic-section-icon"><i class="ri-bill-line"></i></span>
            <span class="fw-bold text-dark">Comprobante: {{ trim(($documento->SERIE ?? '') . '-' . ($documento->NUMERO ?? '')) }}</span>
        </div>
        <span class="badge {{ $esDolares ? 'bg-primary' : 'bg-success' }}">{{ $esDolares ? 'DÓLARES' : 'SOLES' }}</span>
    </div>

    <div class="row g-2 mb-2">
        <div class="col-md-3">
            <div class="sic-detail-label">ID Documento</div>
            <div class="sic-detail-value">{{ $documento->ID_DOCUMENTO }}</div>
        </div>
        <div class="col-md-2">
            <div class="sic-detail-label">Fecha Emisión</div>
            <div class="sic-detail-value">{{ !empty($documento->FEC_VENTA) ? date('d/m/Y', strtotime($documento->FEC_VENTA)) : '—' }}</div>
        </div>
        <div class="col-md-5">
            <div class="sic-detail-label">Banco / Proveedor</div>
            <div class="sic-detail-value">{{ $documento->RZ_PROVEEDOR ?? '—' }} (RUC: {{ $documento->RUC_PROVEEDOR ?? '—' }})</div>
        </div>
        <div class="col-md-2">
            <div class="sic-detail-label">Total Documento</div>
            <div class="sic-detail-value text-end fw-bold text-success">{{ $simbolo }}{{ number_format((float) ($documento->TOTAL_VENTA_ORIG ?? 0), 2) }}</div>
        </div>
    </div>
</div>

{{-- Conceptos FE_DETALLE_DOCUMENTO --}}
<div class="sic-form-section pb-3">
    <div class="sic-form-section-head d-flex align-items-center gap-2">
        <span class="sic-section-icon"><i class="ri-list-check-2"></i></span>
        <span class="fw-bold text-dark">Conceptos del Comprobante ({{ count($detalles) }})</span>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-sm align-middle mb-0" style="font-size: 12px;">
            <thead class="table-light">
                <tr>
                    <th class="text-center" style="width: 45px;">#</th>
                    <th>Descripción / Producto</th>
                    <th class="text-end" style="width: 85px;">Cant.</th>
                    <th class="text-end" style="width: 110px;">P. Unit</th>
                    <th class="text-end" style="width: 120px;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @forelse($detalles as $idx => $det)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $det->PRODUCTO ?? '—' }}</td>
                        <td class="text-end sic-num">{{ number_format((float) ($det->CANTIDAD ?? 1), 2) }}</td>
                        <td class="text-end sic-num">{{ number_format((float) ($det->PRECIO_UNIT_ORIG ?? ($det->VAL_VENTA_ORIG ?? 0)), 2) }}</td>
                        <td class="text-end sic-num fw-semibold">{{ number_format((float) ($det->VAL_VENTA_ORIG ?? 0), 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-2">Sin líneas de detalle registradas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Paneles de Asientos Contables --}}
@forelse($asientos as $item)
    @php
        $ast = $item['cabecera'];
        $movs = $item['movimientos'];
        $esActivo = ((int) ($ast->COD_ESTADO ?? 0)) === 1;
        $sumDebe = 0.0;
        $sumHaber = 0.0;
        foreach ($movs as $m) {
            $sumDebe += (float) ($m->CAN_DEBE_MN ?? 0);
            $sumHaber += (float) ($m->CAN_HABER_MN ?? 0);
        }
        $dif = abs($sumDebe - $sumHaber);
    @endphp
    <div class="sic-form-section pb-3" style="border-left: 4px solid {{ $esActivo ? '#16a34a' : '#94a3b8' }};">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2 pb-2 border-bottom">
            <div>
                <span class="badge {{ $esActivo ? 'bg-success' : 'bg-secondary' }} me-2">
                    {{ $esActivo ? 'ACTIVO (VIGENTE)' : 'INACTIVO' }}
                </span>
                <strong class="text-dark">{{ $ast->COD_ASIENTO }}</strong>
                <span class="text-muted small ms-2">Nro: {{ $ast->NRO_ASIENTO ?? '—' }}</span>
                <span class="text-muted small ms-2">| {{ $ast->TXT_CATEGORIA_TIPO_ASIENTO ?? '' }} ({{ $ast->COD_CATEGORIA_TIPO_ASIENTO ?? '' }})</span>
            </div>
            <div class="text-muted small">
                <strong>Fecha:</strong> {{ !empty($ast->FEC_ASIENTO) ? date('d/m/Y', strtotime($ast->FEC_ASIENTO)) : '—' }}
            </div>
        </div>
        @if(!empty($ast->TXT_GLOSA))
            <div class="small text-muted mb-2"><strong>Glosa:</strong> {{ $ast->TXT_GLOSA }}</div>
        @endif

        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0" style="font-size: 12px;">
                <thead class="table-dark">
                    <tr>
                        <th class="text-center" style="width: 45px;">Lín.</th>
                        <th style="width: 90px;">Cuenta</th>
                        <th>Denominación de la Cuenta</th>
                        <th>Glosa del Movimiento</th>
                        <th class="text-end" style="width: 115px;">Debe MN</th>
                        <th class="text-end" style="width: 115px;">Haber MN</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($movs as $m)
                        @php $esDestino = ((int) ($m->IND_PRODUCTO ?? 0)) === 2; @endphp
                        <tr class="{{ $esDestino ? 'table-light fst-italic text-muted' : '' }}">
                            <td class="text-center">{{ $m->NRO_LINEA }}</td>
                            <td class="fw-semibold">{{ $m->TXT_CUENTA_CONTABLE }}</td>
                            <td>
                                {{ $m->NOM_CUENTA ?? ($m->TXT_NOMBRE_PRODUCTO ?? '—') }}
                                @if($esDestino)
                                    <span class="badge bg-secondary ms-1" style="font-size: 10px;">DESTINO</span>
                                @endif
                            </td>
                            <td>{{ $m->TXT_GLOSA }}</td>
                            <td class="text-end sic-num">{{ number_format((float) ($m->CAN_DEBE_MN ?? 0), 2) }}</td>
                            <td class="text-end sic-num">{{ number_format((float) ($m->CAN_HABER_MN ?? 0), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="4" class="text-end">
                            TOTALES DEL ASIENTO:
                            @if($dif < 0.01)
                                <span class="badge bg-success ms-2">ASIENTO CUADRADO</span>
                            @else
                                <span class="badge bg-danger ms-2">DESCUADRE (Diferencia: S/ {{ number_format($dif, 2) }})</span>
                            @endif
                        </td>
                        <td class="text-end sic-num">{{ number_format($sumDebe, 2) }}</td>
                        <td class="text-end sic-num">{{ number_format($sumHaber, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@empty
    <div class="alert alert-warning mb-3">
        <i class="ri-alert-line me-1"></i> Este comprobante de comisión no cuenta con asientos contables registrados.
    </div>
@endforelse

<div class="sic-modal-footer">
    <span class="sic-modal-footer-hint">
        <i class="ri-information-line"></i> Referencia: dbo.FE_DOCUMENTO ({{ $documento->ID_DOCUMENTO }})
    </span>
    <div class="sic-modal-footer-actions">
        <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">
            <i class="ri-close-line"></i><span>Cerrar</span>
        </button>
    </div>
</div>
