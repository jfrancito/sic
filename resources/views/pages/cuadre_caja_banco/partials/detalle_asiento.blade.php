<div class="card border shadow-none">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3">
        <div>
            <h6 class="mb-0 fw-bold">
                <i class="bi bi-journal-check text-primary me-1"></i>
                Detalle de Asiento: {{ $asiento->COD_ASIENTO }}
            </h6>
            <small class="text-muted">Referencia: {{ $asiento->TXT_REFERENCIA }} | Fecha: {{ date('d/m/Y', strtotime($asiento->FEC_ASIENTO)) }}</small>
        </div>
        <div class="d-flex gap-3 small">
            <span><strong>Tipo:</strong> {{ $asiento->TXT_CATEGORIA_TIPO_ASIENTO }}</span>
            <span><strong>Moneda:</strong> {{ $asiento->TXT_CATEGORIA_MONEDA }}</span>
        </div>
    </div>
    <div class="card-body p-3">
        <p class="mb-3 small"><strong>Glosa Cabecera:</strong> {{ $asiento->TXT_GLOSA }}</p>

        <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-center">Línea</th>
                        <th>Cuenta Contable</th>
                        <th>Glosa Detalle</th>
                        <th class="text-end">Debe MN</th>
                        <th class="text-end">Haber MN</th>
                        <th class="text-center">Cambiar Cuenta</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($lista_movimientos as $mov)
                        <tr>
                            <td class="text-center">{{ $mov->NRO_LINEA }}</td>
                            <td>
                                <strong>{{ $mov->TXT_CUENTA_CONTABLE }}</strong>
                                <div class="small text-muted">{{ $mov->COD_CUENTA_CONTABLE }}</div>
                            </td>
                            <td class="small">{{ $mov->TXT_GLOSA }}</td>
                            <td class="text-end sic-num">{{ number_format((float) $mov->CAN_DEBE_MN, 2) }}</td>
                            <td class="text-end sic-num">{{ number_format((float) $mov->CAN_HABER_MN, 2) }}</td>
                            <td>
                                @if(!empty($combo_cuentas))
                                    <div class="d-flex gap-1 align-items-center">
                                        <select class="form-select form-select-sm sel-cuenta-cuadre" data-mov="{{ $mov->COD_ASIENTO_MOVIMIENTO }}">
                                            <option value="">SELECCIONE OPCION</option>
                                            @foreach($combo_cuentas as $ctaId => $ctaTxt)
                                                <option value="{{ $ctaId }}" {{ trim((string) $mov->COD_CUENTA_CONTABLE) === trim((string) $ctaId) ? 'selected' : '' }}>
                                                    {{ $ctaTxt }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <button type="button" class="sic-btn sic-btn-save btn-guardar-cuenta-cuadre flex-shrink-0"
                                            data-mov="{{ $mov->COD_ASIENTO_MOVIMIENTO }}">
                                            <i class="bi bi-check-lg"></i>
                                        </button>
                                    </div>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="3" class="text-end">TOTALES:</td>
                        <td class="text-end sic-num">{{ number_format((float) $asiento->CAN_TOTAL_DEBE, 2) }}</td>
                        <td class="text-end sic-num">{{ number_format((float) $asiento->CAN_TOTAL_HABER, 2) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
