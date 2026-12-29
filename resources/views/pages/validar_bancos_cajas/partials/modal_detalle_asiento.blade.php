<div class="modal-header">
    <div class="sic-modal-header-wrap">
        <div class="sic-modal-icon">
            <i class="bi bi-journal-text"></i>
        </div>
        <div class="sic-modal-meta">
            <h5 class="modal-title mb-0">Detalle de Asiento</h5>
            <div class="d-flex align-items-center gap-2 mt-1">
                <span class="sic-modal-pill-code">{{ $asiento->COD_ASIENTO }}</span>
                <span class="small opacity-75">{{ $asiento->TXT_CATEGORIA_TIPO_ASIENTO }}</span>
            </div>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
</div>

<div class="modal-body">
    <div class="sic-form-section mb-3">
        <div class="row g-2 small">
            <div class="col-md-6">
                <div><strong>Tipo Asiento:</strong> {{ $asiento->TXT_CATEGORIA_TIPO_ASIENTO }}</div>
                <div><strong>Glosa Cabecera:</strong> {{ $asiento->TXT_GLOSA }}</div>
            </div>
            <div class="col-md-6 text-md-end">
                <div><strong>Moneda:</strong> {{ $asiento->TXT_CATEGORIA_MONEDA }}</div>
                <div><strong>Referencia:</strong> {{ $asiento->TXT_REFERENCIA }}</div>
                <div><strong>Fecha:</strong> {{ date('d-m-Y', strtotime($asiento->FEC_ASIENTO)) }}</div>
            </div>
        </div>
    </div>

    <div class="sic-form-section">
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-center">Línea</th>
                        <th>Cuenta</th>
                        <th>Glosa Detalle</th>
                        <th class="text-end">Debe</th>
                        <th class="text-end">Haber</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($detalle as $item)
                        <tr>
                            <td class="text-center">{{ $item->NRO_LINEA }}</td>
                            <td>
                                <strong>{{ $item->TXT_CUENTA_CONTABLE }}</strong>
                                <div class="small text-muted">{{ $item->COD_CUENTA_CONTABLE }}</div>
                            </td>
                            <td class="small">{{ $item->TXT_GLOSA }}</td>
                            <td class="text-end sic-num">{{ number_format((float) $item->CAN_DEBE_MN, 2) }}</td>
                            <td class="text-end sic-num">{{ number_format((float) $item->CAN_HABER_MN, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="3" class="text-end">TOTAL :</td>
                        <td class="text-end sic-num">{{ number_format((float) $asiento->CAN_TOTAL_DEBE, 2) }}</td>
                        <td class="text-end sic-num">{{ number_format((float) $asiento->CAN_TOTAL_HABER, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<div class="modal-footer sic-modal-footer">
    <div class="sic-modal-footer-hint"></div>
    <div class="sic-modal-footer-actions">
        <button type="button" class="sic-btn sic-btn-primary" data-bs-dismiss="modal">Ok, Cerrar</button>
    </div>
</div>
