<div class="modal-header">
    <div class="d-flex align-items-center gap-3 position-relative">
        <div class="sic-modal-icon d-flex align-items-center justify-content-center">
            <i class="bi bi-check2-circle"></i>
        </div>
        <div>
            <h5 class="modal-title fw-bold mb-0 text-white">Validación y Conciliación de Compras — Cuenta 241111</h5>
            <div class="sic-modal-meta">
                <span class="sic-modal-pill sic-modal-pill-code">CUENTA 241111 (Arroz Cáscara)</span>
                <span class="sic-modal-pill sic-modal-pill-new">
                    Periodo: {{ date('d/m/Y', strtotime($fecha_ini)) }} al {{ date('d/m/Y', strtotime($fecha_fin)) }} ({{ $anio }}-{{ str_pad((string) $mes, 2, '0', STR_PAD_LEFT) }})
                </span>
            </div>
        </div>
    </div>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
</div>

<div class="modal-body">
    @foreach($resultados as $codEmpr => $res)
        <div class="sic-form-section mb-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom pb-2 mb-3">
                <h6 class="mb-0 fw-bold text-dark">
                    <i class="bi bi-building text-primary me-1"></i>{{ $res['nom_empr'] }}
                    <span class="badge bg-primary ms-1">{{ $codEmpr }}</span>
                </h6>
                <span class="badge {{ abs($res['diferencia_total']) < 1 ? 'bg-success' : 'bg-danger' }} px-3 py-2">
                    {{ abs($res['diferencia_total']) < 1 ? 'CUADRADO' : 'DIFERENCIA: S/ ' . number_format($res['diferencia_total'], 2) }}
                </span>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-md-3 col-sm-6">
                    <div class="sic-iv20-kpi" style="border-left-color: #2563eb;">
                        <div class="sic-iv20-kpi-label">Total Operativo (Kardex)</div>
                        <div class="sic-iv20-kpi-val">S/ {{ number_format($res['total_kardex'], 2) }}</div>
                        <div class="sic-iv20-kpi-sub">{{ $res['cant_kardex'] }} comprobante(s)</div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="sic-iv20-kpi" style="border-left-color: #7c3aed;">
                        <div class="sic-iv20-kpi-label">Total Contable (Cta 241111)</div>
                        <div class="sic-iv20-kpi-val">S/ {{ number_format($res['total_contable'], 2) }}</div>
                        <div class="sic-iv20-kpi-sub">{{ $res['cant_contable'] }} asiento(s)</div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="sic-iv20-kpi" style="border-left-color: {{ abs($res['diferencia_total']) < 1 ? '#10b981' : '#ef4444' }};">
                        <div class="sic-iv20-kpi-label">Diferencia Neta</div>
                        <div class="sic-iv20-kpi-val {{ abs($res['diferencia_total']) < 1 ? 'text-success' : 'text-danger' }}">
                            S/ {{ number_format($res['diferencia_total'], 2) }}
                        </div>
                        <div class="sic-iv20-kpi-sub">(Kardex - Cuenta 241111)</div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="sic-iv20-kpi" style="border-left-color: #f59e0b;">
                        <div class="sic-iv20-kpi-label">Resumen Conciliación</div>
                        <div class="d-flex flex-wrap gap-1 mt-1">
                            <span class="sic-iv20-badge-ok">{{ $res['cant_coinciden'] }} Coinciden</span>
                            <span class="sic-iv20-badge-warn">{{ $res['cant_solo_kardex'] }} Solo Kardex</span>
                            <span class="sic-iv20-badge-danger">{{ $res['cant_solo_contable'] }} Solo Cta 241111</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mb-2">
                <button type="button" class="sic-iv20-filter-btn active btn-filtro-conciliacion" data-empresa="{{ $codEmpr }}" data-filter="all">
                    Todos ({{ count($res['lista_conciliada']) }})
                </button>
                <button type="button" class="sic-iv20-filter-btn btn-filtro-conciliacion" data-empresa="{{ $codEmpr }}" data-filter="coincide">
                    Coinciden ({{ $res['cant_coinciden'] }})
                </button>
                <button type="button" class="sic-iv20-filter-btn btn-filtro-conciliacion" data-empresa="{{ $codEmpr }}" data-filter="solo_kardex">
                    Solo en Kardex ({{ $res['cant_solo_kardex'] }})
                </button>
                <button type="button" class="sic-iv20-filter-btn btn-filtro-conciliacion" data-empresa="{{ $codEmpr }}" data-filter="solo_contable">
                    Solo en Cta 241111 ({{ $res['cant_solo_contable'] }})
                </button>
            </div>

            <div class="table-responsive sic-pk-table-wrap">
                <table class="table table-sm table-bordered table-striped table-hover mb-0 sic-pk-table" id="tabla_conciliacion_{{ $codEmpr }}">
                    <thead>
                        <tr>
                            <th rowspan="2" class="text-center">#</th>
                            <th rowspan="2" class="text-center">Estado</th>
                            <th rowspan="2" class="text-center">Comprobante</th>
                            <th colspan="4" class="text-center sic-pk-th-kx">DATOS EN KARDEX (ALMACÉN)</th>
                            <th colspan="4" class="text-center sic-pk-th-ct">DATOS EN CONTABILIDAD (CTA 241111)</th>
                            <th rowspan="2" class="text-end">Dif. (S/)</th>
                        </tr>
                        <tr>
                            <th class="sic-pk-th-kx-sub">Centro</th>
                            <th class="sic-pk-th-kx-sub">Fecha</th>
                            <th class="sic-pk-th-kx-sub">Proveedor / RUC</th>
                            <th class="sic-pk-th-kx-sub text-end">Total Soles</th>
                            <th class="sic-pk-th-ct-sub">Asiento / Libro</th>
                            <th class="sic-pk-th-ct-sub">Fecha</th>
                            <th class="sic-pk-th-ct-sub">Proveedor / Glosa</th>
                            <th class="sic-pk-th-ct-sub text-end">Debe Soles</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($res['lista_conciliada'] as $index => $item)
                            <tr class="fila-conciliacion fila-tipo-{{ $item['estado_key'] }}" data-empresa="{{ $codEmpr }}">
                                <td class="text-center text-muted fw-semibold">{{ $index + 1 }}</td>
                                <td class="text-center">
                                    @if($item['estado_key'] === 'coincide')
                                        <span class="sic-iv20-badge-ok">COINCIDE</span>
                                    @elseif($item['estado_key'] === 'solo_kardex')
                                        <span class="sic-iv20-badge-warn">SOLO KARDEX</span>
                                    @else
                                        <span class="sic-iv20-badge-danger">SOLO CTA 241111</span>
                                    @endif
                                </td>
                                <td class="text-center fw-bold">
                                    {{ $item['comprobante'] }}
                                    @if(isset($item['contable']['ITEMS_AGRUPADOS']) && $item['contable']['ITEMS_AGRUPADOS'] > 1)
                                        <div><span class="sic-iv20-badge-purple">{{ $item['contable']['ITEMS_AGRUPADOS'] }} docs</span></div>
                                    @endif
                                </td>

                                @if($item['kardex'])
                                    <td><span class="badge bg-light text-dark border">{{ $item['kardex']['NOM_CENTRO'] ?? $item['kardex']['COD_CENTRO'] }}</span></td>
                                    <td class="text-center">{{ $item['kardex']['FECHA_EMISION'] }}</td>
                                    <td>
                                        <strong>{{ $item['kardex']['RUC'] ?? '' }}</strong><br>
                                        <small class="text-muted">{{ \Illuminate\Support\Str::limit($item['kardex']['PROVEEDOR'] ?? '', 28) }}</small>
                                    </td>
                                    <td class="text-end fw-bold text-primary">{{ number_format($item['kardex']['TOTAL_SOLES'], 2) }}</td>
                                @else
                                    <td colspan="4" class="text-center text-danger fst-italic bg-danger bg-opacity-10">Sin ingreso registrado en Kardex</td>
                                @endif

                                @if($item['contable'])
                                    <td>
                                        <strong>{{ $item['contable']['NUMERO_ASIENTO'] ?? $item['contable']['NRO_LIBRO'] }}</strong>
                                        @if(!empty($item['contable']['NRO_LIBRO']) && $item['contable']['NRO_LIBRO'] !== ($item['contable']['NUMERO_ASIENTO'] ?? ''))
                                            <small class="d-block text-muted">Libro: {{ $item['contable']['NRO_LIBRO'] }}</small>
                                        @endif
                                    </td>
                                    <td class="text-center">{{ $item['contable']['FECHA_EMISION'] }}</td>
                                    <td>
                                        <strong>{{ $item['contable']['RUC'] ?? '' }}</strong><br>
                                        <small class="text-muted">{{ \Illuminate\Support\Str::limit($item['contable']['PROVEEDOR'] ?? '', 28) }}</small>
                                    </td>
                                    <td class="text-end fw-bold text-purple">{{ number_format($item['contable']['DEBE_SOLES'], 2) }}</td>
                                @else
                                    <td colspan="4" class="text-center text-warning fst-italic bg-warning bg-opacity-10">Sin provisión contable en Cuenta 241111</td>
                                @endif

                                <td class="text-end fw-bold {{ abs($item['diferencia']) < 0.05 ? 'text-success' : 'text-danger' }}">
                                    {{ abs($item['diferencia']) < 0.05 ? '0.00' : number_format($item['diferencia'], 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="text-center text-muted py-4">No se encontraron compras registradas en este periodo para la cuenta 241111.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach

    <div class="sic-modal-footer flex-wrap">
        <div class="sic-modal-footer-hint">
            <i class="bi bi-info-circle"></i>
            <span>Revise la conciliación de compras antes de confirmar el procesamiento.</span>
        </div>
        <div class="sic-modal-footer-actions">
            <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">
                <i class="bi bi-x-lg"></i> Cancelar
            </button>
            <button type="button" class="sic-btn sic-btn-save sic-btn-lg btn-confirmar-procesar-desde-validacion">
                <i class="bi bi-play-circle-fill"></i> Confirmar y Procesar Kardex
            </button>
        </div>
    </div>
</div>
