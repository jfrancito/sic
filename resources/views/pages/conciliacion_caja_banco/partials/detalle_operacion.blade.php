{{-- Alertas de Anomalías Detectadas con Acciones Correctivas Directas --}}
@if(($anomalias['invertido'] || $anomalias['cuenta_desalineada'] || $anomalias['error_dolares']) && !empty($anomalias['cod_asiento_ref']))
<div class="alert alert-warning border-warning mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <strong class="d-block mb-1"><i class="ri-alert-line me-1"></i> Anomalías detectadas en el asiento {{ $anomalias['cod_asiento_ref'] }}:</strong>
            <ul class="mb-0 small">
                @if($anomalias['invertido'])
                    <li>Inversión Debe / Haber respecto al movimiento operativo de Osiris.</li>
                @endif
                @if($anomalias['cuenta_desalineada'])
                    <li>Cuenta 10 desalineada respecto a la cuenta configurada en Caja/Banco (<strong>{{ $cuenta_esperada }}</strong>).</li>
                @endif
                @if($anomalias['error_dolares'])
                    <li>Diferencia en importes en Dólares (ME) respecto a TES.OPERACION_CAJA.</li>
                @endif
            </ul>
        </div>
        <div class="sic-toolbar">
            @if($anomalias['invertido'])
                <button type="button" class="sic-btn sic-btn-warning btn-invertir-debe-haber" data-asiento="{{ $anomalias['cod_asiento_ref'] }}" data-operacion="{{ $cod_operacion }}">
                    <i class="ri-arrow-left-right-line"></i> <span>Invertir Debe / Haber</span>
                </button>
            @endif
            @if($anomalias['cuenta_desalineada'])
                <button type="button" class="sic-btn sic-btn-primary btn-sincronizar-cuenta" data-asiento="{{ $anomalias['cod_asiento_ref'] }}" data-operacion="{{ $cod_operacion }}">
                    <i class="ri-refresh-line"></i> <span>Sincronizar Cuenta {{ $cuenta_esperada }}</span>
                </button>
            @endif
            @if($anomalias['error_dolares'])
                <button type="button" class="sic-btn sic-btn-danger btn-recalcular-dolares" data-asiento="{{ $anomalias['cod_asiento_ref'] }}" data-operacion="{{ $cod_operacion }}">
                    <i class="ri-money-dollar-circle-line"></i> <span>Recalcular Dólares</span>
                </button>
            @endif
        </div>
    </div>
</div>
@endif

<ul class="nav sic-tabs-pills mb-3" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#detOperativoTab" type="button" role="tab">
            <i class="ri-bank-line me-1"></i> Apartado Operativo (TES.OPERACION_CAJA)
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#detContableTab" type="button" role="tab">
            <i class="ri-book-2-line me-1"></i> Apartado Contable (WEB.asientos)
            <span class="sic-tab-count">{{ count($asientos_contables) }}</span>
        </button>
    </li>
</ul>

<div class="tab-content">
    {{-- APARTADO OPERATIVO --}}
    <div class="tab-pane fade show active" id="detOperativoTab" role="tabpanel">
        @if($operativo)
            <div class="sic-form-section mb-3">
                <div class="row g-3">
                    <div class="col-md-3">
                        <small class="text-muted d-block">Código Operación</small>
                        <span class="fw-bold">{{ $operativo->COD_OPERACION_CAJA }}</span>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Fecha Movimiento</small>
                        <span class="fw-semibold">{{ !empty($operativo->FEC_MOVIMIENTO_CAJABANCO) ? date('d-m-Y', strtotime($operativo->FEC_MOVIMIENTO_CAJABANCO)) : '-' }}</span>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Caja / Banco</small>
                        <span class="fw-semibold">{{ trim(($operativo->TXT_BANCO ?? '') . ' - ' . ($operativo->TXT_CAJA_BANCO ?? ''), ' -') }}</span>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Cuenta Contable Ref.</small>
                        <span class="badge bg-primary">{{ $cuenta_esperada ?: 'Sin cuenta' }}</span>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Moneda / T.C.</small>
                        <span class="fw-semibold">{{ $operativo->TXT_CATEGORIA_MONEDA ?? '-' }} / {{ number_format((float) ($operativo->CAN_TIPO_CAMBIO ?? 0), 4) }}</span>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Debe / Haber MN</small>
                        <span class="fw-semibold">{{ number_format((float) ($operativo->CAN_DEBE_MN ?? 0), 4) }} / {{ number_format((float) ($operativo->CAN_HABER_MN ?? 0), 4) }}</span>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Debe / Haber ME</small>
                        <span class="fw-semibold">{{ number_format((float) ($operativo->CAN_DEBE_ME ?? 0), 4) }} / {{ number_format((float) ($operativo->CAN_HABER_ME ?? 0), 4) }}</span>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Origen</small>
                        <span class="fw-semibold">{{ $operativo->TXT_OPERACION_ORIGEN ?? '-' }}</span>
                    </div>
                    <div class="col-12">
                        <small class="text-muted d-block">Glosa Operativa</small>
                        <span>{{ $operativo->TXT_GLOSA ?? '-' }}</span>
                    </div>
                </div>
            </div>

            @if(count($asiento_operativo_movs) > 0)
                <h6 class="fw-bold mb-2">Asiento Operativo Osiris (CON.ASIENTO_MOVIMIENTO)</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Línea</th>
                                <th>Cuenta</th>
                                <th>Glosa</th>
                                <th class="text-end">Debe MN</th>
                                <th class="text-end">Haber MN</th>
                                <th class="text-end">Debe ME</th>
                                <th class="text-end">Haber ME</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($asiento_operativo_movs as $m)
                                <tr>
                                    <td class="text-center">{{ $m->NRO_LINEA ?? '' }}</td>
                                    <td class="fw-semibold">{{ $m->TXT_CUENTA_CONTABLE ?? ($m->COD_CUENTA_CONTABLE ?? '') }}</td>
                                    <td>{{ $m->TXT_GLOSA ?? '' }}</td>
                                    <td class="text-end">{{ number_format((float) ($m->CAN_DEBE_MN ?? 0), 4) }}</td>
                                    <td class="text-end">{{ number_format((float) ($m->CAN_HABER_MN ?? 0), 4) }}</td>
                                    <td class="text-end">{{ number_format((float) ($m->CAN_DEBE_ME ?? 0), 4) }}</td>
                                    <td class="text-end">{{ number_format((float) ($m->CAN_HABER_ME ?? 0), 4) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @else
            <div class="alert alert-info mb-0">No se encontró un registro operativo en <code>TES.OPERACION_CAJA</code> para el código <strong>{{ $cod_operacion }}</strong>.</div>
        @endif
    </div>

    {{-- APARTADO CONTABLE --}}
    <div class="tab-pane fade" id="detContableTab" role="tabpanel">
        @forelse($asientos_contables as $ast)
            @php $cab = $ast['cabecera']; @endphp
            <div class="sic-form-section mb-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2 pb-2 border-bottom">
                    <div>
                        <span class="badge bg-dark me-1">{{ $cab->COD_ASIENTO }}</span>
                        <span class="fw-semibold">{{ $cab->TXT_CATEGORIA_TIPO_ASIENTO ?? '' }}</span>
                        <small class="text-muted ms-2">Fecha: {{ !empty($cab->FEC_ASIENTO) ? date('d-m-Y', strtotime($cab->FEC_ASIENTO)) : '-' }} | TC: {{ number_format((float) ($cab->CAN_TIPO_CAMBIO ?? 0), 4) }}</small>
                    </div>
                    <div class="sic-toolbar">
                        <button type="button" class="sic-btn sic-btn-warning btn-invertir-debe-haber" data-asiento="{{ trim($cab->COD_ASIENTO) }}" data-operacion="{{ $cod_operacion }}">
                            <i class="ri-arrow-left-right-line"></i> <span>Invertir Debe / Haber</span>
                        </button>
                        @if($operativo && $cuenta_esperada)
                            <button type="button" class="sic-btn sic-btn-primary btn-sincronizar-cuenta" data-asiento="{{ trim($cab->COD_ASIENTO) }}" data-operacion="{{ $cod_operacion }}">
                                <i class="ri-refresh-line"></i> <span>Sincronizar Cta {{ $cuenta_esperada }}</span>
                            </button>
                        @endif
                    </div>
                </div>
                <p class="small text-muted mb-2">{{ $cab->TXT_GLOSA ?? '' }}</p>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Línea</th>
                                <th>Cuenta</th>
                                <th>Glosa</th>
                                <th class="text-end">Debe MN</th>
                                <th class="text-end">Haber MN</th>
                                <th class="text-end">Debe ME</th>
                                <th class="text-end">Haber ME</th>
                                <th class="text-center">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($ast['movimientos'] as $m)
                                <tr>
                                    <td class="text-center">{{ $m->NRO_LINEA }}</td>
                                    <td class="fw-semibold">{{ $m->TXT_CUENTA_CONTABLE }}</td>
                                    <td>{{ $m->TXT_GLOSA }}</td>
                                    <td class="text-end">{{ number_format((float) $m->CAN_DEBE_MN, 4) }}</td>
                                    <td class="text-end">{{ number_format((float) $m->CAN_HABER_MN, 4) }}</td>
                                    <td class="text-end">{{ number_format((float) $m->CAN_DEBE_ME, 4) }}</td>
                                    <td class="text-end">{{ number_format((float) $m->CAN_HABER_ME, 4) }}</td>
                                    <td class="text-center">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary py-0 px-2 btn-cambiar-cuenta-mov"
                                                data-mov="{{ trim($m->COD_ASIENTO_MOVIMIENTO) }}"
                                                data-cuenta="{{ trim($m->TXT_CUENTA_CONTABLE) }}"
                                                data-operacion="{{ $cod_operacion }}"
                                                title="Cambiar cuenta contable">
                                            <i class="ri-edit-line"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="alert alert-warning mb-0">No existen asientos contables en <code>WEB.asientos</code> vinculados a <strong>{{ $cod_operacion }}</strong>.</div>
        @endforelse
    </div>
</div>
