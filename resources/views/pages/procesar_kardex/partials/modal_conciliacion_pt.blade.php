@php
    $cuentasMeta = [
        '201111' => ['key' => 'cuenta_201111', 'titulo' => 'Cuenta 201111: Mercaderías (Comercialización e Importado)', 'badge' => 'CTA 201111', 'sub' => 'Validación de compras operativas (tb_DatosKardex) vs Debe Contable', 'color' => '#0284c7', 'col4' => 'Proceso Kardex', 'colProd' => 'Producto', 'prefix' => '20', 'btnCls' => 'btn-filtro-conciliacion-201111', 'tblPrefix' => 'tabla_conciliacion_201111_', 'rowCls' => 'fila-conciliacion-201111'],
        '201113' => ['key' => 'cuenta_201113', 'titulo' => 'Cuenta 201113: Mercaderías (Fertilizantes)', 'badge' => 'CTA 201113', 'sub' => 'Compras de Fertilizantes (Omitido en Chiclayo/Lima vs Proceso en Rioja/Bellavista)', 'color' => '#059669', 'col4' => '¿Entra a Kardex?', 'colProd' => 'Producto Fertilizante', 'prefix' => '13', 'btnCls' => 'btn-filtro-conciliacion-201113', 'tblPrefix' => 'tabla_conciliacion_201113_', 'rowCls' => 'fila-conciliacion-201113'],
        '261111' => ['key' => 'cuenta_261111', 'titulo' => 'Cuenta 261111: Envases y Embalajes (Envases / Sacos)', 'badge' => 'CTA 261111', 'sub' => 'Compras de Envases y Sacos ingresantes al Kardex bajo proceso ENVASES', 'color' => '#d97706', 'col4' => '¿Entra a Kardex?', 'colProd' => 'Envase / Saco', 'prefix' => '26', 'btnCls' => 'btn-filtro-conciliacion-261111', 'tblPrefix' => 'tabla_conciliacion_261111_', 'rowCls' => 'fila-conciliacion-261111'],
        '261112' => ['key' => 'cuenta_261112', 'titulo' => 'Cuenta 261112: Envases y Embalajes (Bobinas)', 'badge' => 'CTA 261112', 'sub' => 'Compras de Bobinas ingresantes al Kardex bajo proceso BOBINAS', 'color' => '#6366f1', 'col4' => '¿Entra a Kardex?', 'colProd' => 'Tipo Bobina', 'prefix' => '12', 'btnCls' => 'btn-filtro-conciliacion-261112', 'tblPrefix' => 'tabla_conciliacion_261112_', 'rowCls' => 'fila-conciliacion-261112'],
    ];

    $totalesCuenta = [
        '201111' => ['kardex' => 0, 'contable' => 0, 'diferencia' => 0, 'cuadrado' => true],
        '201113' => ['kardex' => 0, 'contable' => 0, 'diferencia' => 0, 'cuadrado' => true],
        '261111' => ['kardex' => 0, 'contable' => 0, 'diferencia' => 0, 'cuadrado' => true],
        '261112' => ['kardex' => 0, 'contable' => 0, 'diferencia' => 0, 'cuadrado' => true],
        '90'     => ['kardex' => 0, 'contable' => 0, 'diferencia' => 0, 'cuadrado' => true, 'cant_sin_produccion' => 0, 'total_sin_produccion' => 0],
    ];

    foreach ($resultados as $itemEmpr) {
        foreach (['201111', '201113', '261111', '261112'] as $ctaCod) {
            $k = 'cuenta_' . $ctaCod;
            if (isset($itemEmpr[$k])) {
                $totalesCuenta[$ctaCod]['kardex']     += (float) $itemEmpr[$k]['total_kardex'];
                $totalesCuenta[$ctaCod]['contable']   += (float) $itemEmpr[$k]['total_contable'];
                $totalesCuenta[$ctaCod]['diferencia'] += (float) $itemEmpr[$k]['diferencia_total'];
                if (abs((float) $itemEmpr[$k]['diferencia_total']) >= 1) {
                    $totalesCuenta[$ctaCod]['cuadrado'] = false;
                }
            }
        }
        if (isset($itemEmpr['cuenta_90'])) {
            $c90 = $itemEmpr['cuenta_90'];
            $totalesCuenta['90']['kardex']     += (float) $c90['total_operativo'];
            $totalesCuenta['90']['contable']   += (float) ($c90['total_saldo_contable'] ?? ($c90['total_contable_debe'] - ($c90['total_contable_haber'] ?? 0)));
            $totalesCuenta['90']['diferencia']           += (float) $c90['diferencia_total'];
            $totalesCuenta['90']['cant_sin_produccion']  += (int) ($c90['cant_sin_produccion'] ?? 0);
            $totalesCuenta['90']['total_sin_produccion'] += (float) ($c90['total_sin_produccion'] ?? 0);
            if (empty($c90['cuadrado_global'])) {
                $totalesCuenta['90']['cuadrado'] = false;
            }
        }
    }

    $cuentasCuadradas = 0;
    foreach ($totalesCuenta as $tc) {
        if ($tc['cuadrado']) {
            $cuentasCuadradas++;
        }
    }
@endphp

<div class="modal-header">
    <div class="d-flex align-items-center gap-3 position-relative">
        <div class="sic-modal-icon d-flex align-items-center justify-content-center">
            <i class="bi bi-layers"></i>
        </div>
        <div>
            <h5 class="modal-title fw-bold mb-0 text-white">Validación de Cuentas Contables para Producto Terminado (PT)</h5>
            <div class="sic-modal-meta">
                <span class="sic-modal-pill sic-modal-pill-code">5 CUENTAS MONITOREADAS</span>
                <span class="sic-modal-pill {{ $cuentasCuadradas === 5 ? 'sic-modal-pill-new' : 'sic-modal-pill-edit' }}">
                    {{ $cuentasCuadradas }} / 5 Cuadradas
                </span>
                <span class="sic-modal-pill sic-modal-pill-code">
                    Periodo: {{ date('d/m/Y', strtotime($fecha_ini)) }} al {{ date('d/m/Y', strtotime($fecha_fin)) }}
                </span>
            </div>
        </div>
    </div>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
</div>

<div class="modal-body">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div class="small fw-bold text-secondary">
            <i class="bi bi-clipboard-check me-1"></i>RESUMEN DE CUENTAS EVALUADAS:
            @if($cuentasCuadradas < 5)
                <span class="badge bg-danger ms-2">{{ 5 - $cuentasCuadradas }} con Diferencia</span>
            @endif
            @if(($totalesCuenta['90']['cant_sin_produccion'] ?? 0) > 0)
                <span class="badge ms-2" style="background-color: #c2410c; color: #ffffff;" title="Existen registros en Cif_Produccion asignados a un Centro/Proceso sin producción en el periodo. No se prorratearán si no se reasignan antes de procesar.">
                    <i class="bi bi-exclamation-octagon-fill me-1"></i>Observación CIF: {{ $totalesCuenta['90']['cant_sin_produccion'] }} reg. sin producción (S/ {{ number_format($totalesCuenta['90']['total_sin_produccion'], 2) }})
                </span>
            @endif
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="sic-btn sic-btn-soft btn-sm" id="btn-expandir-todo-pt">
                <i class="bi bi-arrows-expand"></i> Expandir Todo
            </button>
            <button type="button" class="sic-btn sic-btn-soft btn-sm" id="btn-contraer-todo-pt">
                <i class="bi bi-arrows-collapse"></i> Contraer Todo
            </button>
        </div>
    </div>

    {{-- Acordeones 1 al 4: Cuentas de Compras (201111, 201113, 261111, 261112) --}}
    @foreach($cuentasMeta as $ctaCod => $meta)
        @php $t = $totalesCuenta[$ctaCod]; @endphp
        <div class="sic-pk-acordeon-card mb-3">
            <div class="acordeon-cuenta-header sic-pk-acordeon-head" style="border-left-color: {{ $meta['color'] }};">
                <div>
                    <div class="fw-bold text-dark d-flex align-items-center gap-2 flex-wrap">
                        <span>{{ $meta['titulo'] }}</span>
                        <span class="badge" style="background: {{ $meta['color'] }};">{{ $meta['badge'] }}</span>
                    </div>
                    <small class="text-muted">{{ $meta['sub'] }}</small>
                </div>
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <div class="text-end small">
                        <div class="text-muted">Kardex: <strong class="text-dark">S/ {{ number_format($t['kardex'], 2) }}</strong></div>
                        <div class="text-muted">Contable: <strong class="text-dark">S/ {{ number_format($t['contable'], 2) }}</strong></div>
                    </div>
                    <div class="text-end small">
                        <div class="text-muted">Diferencia:</div>
                        <strong class="{{ $t['cuadrado'] ? 'text-success' : 'text-danger' }}">S/ {{ number_format($t['diferencia'], 2) }}</strong>
                    </div>
                    <span class="badge {{ $t['cuadrado'] ? 'bg-success' : 'bg-danger' }}">{{ $t['cuadrado'] ? 'CUADRADO' : 'DIFERENCIA' }}</span>
                    <i class="bi bi-chevron-down acordeon-chevron-icon fs-5 text-secondary"></i>
                </div>
            </div>

            <div class="acordeon-cuenta-body sic-pk-acordeon-body d-none">
                @foreach($resultados as $codEmpr => $itemEmpr)
                    @php $res = $itemEmpr[$meta['key']]; @endphp
                    <div class="sic-form-section mb-3">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom pb-2 mb-3">
                            <h6 class="mb-0 fw-bold">
                                <i class="bi bi-building text-primary me-1"></i>{{ $itemEmpr['nom_empr'] }}
                                <span class="badge bg-primary ms-1">{{ $codEmpr }}</span>
                            </h6>
                            <span class="badge {{ abs($res['diferencia_total']) < 1 ? 'bg-success' : 'bg-danger' }}">
                                {{ abs($res['diferencia_total']) < 1 ? 'CUADRADO TOTAL' : 'DIFERENCIA: S/ ' . number_format($res['diferencia_total'], 2) }}
                            </span>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-3 col-sm-6">
                                <div class="sic-iv20-kpi" style="border-left-color: {{ $meta['color'] }};">
                                    <div class="sic-iv20-kpi-label">Total Operativo (tb_DatosKardex)</div>
                                    <div class="sic-iv20-kpi-val">S/ {{ number_format($res['total_kardex'], 2) }}</div>
                                    <div class="sic-iv20-kpi-sub">{{ $res['cant_kardex'] }} compras</div>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="sic-iv20-kpi" style="border-left-color: #7c3aed;">
                                    <div class="sic-iv20-kpi-label">Total Contable (Debe {{ $ctaCod }})</div>
                                    <div class="sic-iv20-kpi-val">S/ {{ number_format($res['total_contable'], 2) }}</div>
                                    <div class="sic-iv20-kpi-sub">{{ $res['cant_contable'] }} asientos</div>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="sic-iv20-kpi" style="border-left-color: {{ abs($res['diferencia_total']) < 1 ? '#10b981' : '#ef4444' }};">
                                    <div class="sic-iv20-kpi-label">Diferencia Neta</div>
                                    <div class="sic-iv20-kpi-val {{ abs($res['diferencia_total']) < 1 ? 'text-success' : 'text-danger' }}">
                                        S/ {{ number_format($res['diferencia_total'], 2) }}
                                    </div>
                                    <div class="sic-iv20-kpi-sub">(tb_DatosKardex - {{ $ctaCod }})</div>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="sic-iv20-kpi" style="border-left-color: #f59e0b;">
                                    <div class="sic-iv20-kpi-label">Resumen</div>
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        <span class="sic-iv20-badge-ok">{{ $res['cant_coinciden'] }} Coinciden</span>
                                        <span class="sic-iv20-badge-warn">{{ $res['cant_solo_kardex'] }} Kardex</span>
                                        <span class="sic-iv20-badge-danger">{{ $res['cant_solo_contable'] }} Contable</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <button type="button" class="sic-iv20-filter-btn active {{ $meta['btnCls'] }}" data-empresa="{{ $codEmpr }}" data-filter="all">
                                Todos ({{ count($res['lista_conciliada']) }})
                            </button>
                            <button type="button" class="sic-iv20-filter-btn {{ $meta['btnCls'] }}" data-empresa="{{ $codEmpr }}" data-filter="coincide">
                                Coinciden ({{ $res['cant_coinciden'] }})
                            </button>
                            <button type="button" class="sic-iv20-filter-btn {{ $meta['btnCls'] }}" data-empresa="{{ $codEmpr }}" data-filter="solo_kardex">
                                Solo Kardex ({{ $res['cant_solo_kardex'] }})
                            </button>
                            <button type="button" class="sic-iv20-filter-btn {{ $meta['btnCls'] }}" data-empresa="{{ $codEmpr }}" data-filter="solo_contable">
                                Solo Cta {{ $ctaCod }} ({{ $res['cant_solo_contable'] }})
                            </button>
                        </div>

                        <div class="table-responsive sic-pk-table-wrap">
                            <table class="table table-sm table-bordered table-striped table-hover mb-0 sic-pk-table" id="{{ $meta['tblPrefix'] . $codEmpr }}">
                                <thead>
                                    <tr>
                                        <th rowspan="2" class="text-center">#</th>
                                        <th rowspan="2" class="text-center">Estado</th>
                                        <th rowspan="2" class="text-center">Comprobante</th>
                                        <th rowspan="2" class="text-center">{{ $meta['col4'] }}</th>
                                        <th colspan="4" class="text-center sic-pk-th-kx">DATOS EN TB_DATOSKARDEX (ALMACÉN)</th>
                                        <th colspan="4" class="text-center sic-pk-th-ct">DATOS EN CONTABILIDAD (DEBE {{ $ctaCod }})</th>
                                        <th rowspan="2" class="text-end">Dif. (S/)</th>
                                    </tr>
                                    <tr>
                                        <th class="sic-pk-th-kx-sub">Centro / Fecha</th>
                                        <th class="sic-pk-th-kx-sub">Proveedor / RUC</th>
                                        <th class="sic-pk-th-kx-sub">{{ $meta['colProd'] }}</th>
                                        <th class="sic-pk-th-kx-sub text-end">Total S/</th>
                                        <th class="sic-pk-th-ct-sub">Fecha Asiento</th>
                                        <th class="sic-pk-th-ct-sub">N° Asiento / Libro</th>
                                        <th class="sic-pk-th-ct-sub">Glosa Contable</th>
                                        <th class="sic-pk-th-ct-sub text-end">Debe S/</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($res['lista_conciliada'] as $idx => $item)
                                        @php
                                            $tipoClase  = 'coincide';
                                            $badgeLabel = 'Coincide';
                                            $badgeCls   = 'sic-iv20-badge-ok';
                                            if (($item['tipo'] ?? '') === 'SOLO_KARDEX') {
                                                $tipoClase  = 'solo_kardex';
                                                $badgeLabel = 'Solo Kardex';
                                                $badgeCls   = 'sic-iv20-badge-warn';
                                            } elseif (($item['tipo'] ?? '') === 'SOLO_CONTABLE') {
                                                $tipoClase  = 'solo_contable';
                                                $badgeLabel = 'Solo ' . $ctaCod;
                                                $badgeCls   = 'sic-iv20-badge-danger';
                                            } elseif (($item['tipo'] ?? '') === 'DIFERENCIA') {
                                                $tipoClase  = 'diferencia';
                                                $badgeLabel = 'Diferencia';
                                                $badgeCls   = 'sic-iv20-badge-danger';
                                            }
                                        @endphp
                                        <tr class="{{ $meta['rowCls'] }} fila-tipo-{{ $meta['prefix'] }}-{{ $tipoClase }}">
                                            <td class="text-center text-muted">{{ $idx + 1 }}</td>
                                            <td class="text-center"><span class="{{ $badgeCls }}">{{ $badgeLabel }}</span></td>
                                            <td class="text-center fw-bold">{{ $item['comprobante'] }}</td>
                                            <td class="text-center">
                                                @if($ctaCod === '201111')
                                                    <span class="sic-iv20-badge-info">{{ $item['proceso_kardex'] ?? '-' }}</span>
                                                @elseif(!empty($item['kardex_omitido']))
                                                    <span class="sic-iv20-badge-warn">OMITIDO X SEDE</span>
                                                @elseif(($item['tipo'] ?? '') === 'SOLO_CONTABLE')
                                                    <span class="text-muted">-</span>
                                                @else
                                                    <span class="sic-iv20-badge-ok">SÍ INGRESA</span>
                                                @endif
                                            </td>
                                            <td>
                                                <strong>{{ $item['kardex_centro'] ?: '-' }}</strong><br>
                                                <small class="text-muted">{{ $item['kardex_fecha'] ?? '' }}</small>
                                            </td>
                                            <td>
                                                <span>{{ \Illuminate\Support\Str::limit($item['kardex_proveedor'] ?? '-', 24) }}</span><br>
                                                <small class="text-muted">RUC: {{ $item['kardex_ruc'] ?: '-' }}</small>
                                            </td>
                                            <td>
                                                <strong>{{ $item['kardex_producto'] ?: '-' }}</strong><br>
                                                @if(($item['kardex_cantidad'] ?? 0) > 0)
                                                    <small class="text-muted">Cant: {{ number_format($item['kardex_cantidad'], 2) }}</small>
                                                @endif
                                            </td>
                                            <td class="text-end fw-bold text-primary">{{ number_format($item['kardex_total'] ?? 0, 2) }}</td>
                                            <td class="text-center">{{ $item['contable_fecha'] ?: '-' }}</td>
                                            <td>
                                                <strong>{{ $item['contable_asiento'] ?: '-' }}</strong><br>
                                                <small class="text-muted">{{ $item['contable_libro'] ?: '' }}</small>
                                            </td>
                                            <td><small title="{{ $item['contable_glosa'] ?? '' }}">{{ \Illuminate\Support\Str::limit($item['contable_glosa'] ?? '-', 36) }}</small></td>
                                            <td class="text-end fw-bold text-purple">{{ number_format($item['contable_total'] ?? 0, 2) }}</td>
                                            <td class="text-end fw-bold {{ abs($item['diferencia'] ?? 0) < 1 ? 'text-success' : 'text-danger' }}">
                                                {{ number_format($item['diferencia'] ?? 0, 2) }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="13" class="text-center text-muted py-3">No se encontraron compras registradas para la Cuenta {{ $ctaCod }}.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr class="table-dark fw-bold">
                                        <td colspan="7" class="text-end">TOTALES ({{ $ctaCod }}):</td>
                                        <td class="text-end">{{ number_format($res['total_kardex'], 2) }}</td>
                                        <td colspan="3"></td>
                                        <td class="text-end">{{ number_format($res['total_contable'], 2) }}</td>
                                        <td class="text-end">{{ number_format($res['diferencia_total'], 2) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach

    {{-- Acordeón 5: Cuenta Clase 90 (Costos de Producción vs Prorrateado) --}}
    @php $t90 = $totalesCuenta['90']; @endphp
    <div class="sic-pk-acordeon-card mb-3">
        <div class="acordeon-cuenta-header sic-pk-acordeon-head" style="border-left-color: #475569;">
            <div>
                <div class="fw-bold text-dark d-flex align-items-center gap-2 flex-wrap">
                    <span>Cuenta Clase 90: Costos vs Prorrateado</span>
                    <span class="badge bg-secondary">CLASE 90</span>
                </div>
                <small class="text-muted">Costos de Producción en Balance (excl. 901111, 901121, 901124, 901125) vs Operativo</small>
            </div>
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <div class="text-end small">
                    <div class="text-muted">Operativo: <strong class="text-dark">S/ {{ number_format($t90['kardex'], 2) }}</strong></div>
                    <div class="text-muted">Contable: <strong class="text-dark">S/ {{ number_format($t90['contable'], 2) }}</strong></div>
                </div>
                <div class="text-end small">
                    <div class="text-muted">Diferencia:</div>
                    <strong class="{{ $t90['cuadrado'] ? 'text-success' : 'text-danger' }}">S/ {{ number_format($t90['diferencia'], 2) }}</strong>
                </div>
                <span class="badge {{ $t90['cuadrado'] ? 'bg-success' : 'bg-danger' }}">{{ $t90['cuadrado'] ? 'CUADRADO' : 'DIFERENCIA' }}</span>
                @if(($t90['cant_sin_produccion'] ?? 0) > 0)
                    <span class="badge" style="background-color: #c2410c; color: #ffffff;" title="CIF asignado a Centro/Proceso sin producción en este mes">
                        <i class="bi bi-exclamation-octagon-fill me-1"></i>{{ $t90['cant_sin_produccion'] }} Sin Prod. (S/ {{ number_format($t90['total_sin_produccion'], 2) }})
                    </span>
                @endif
                <i class="bi bi-chevron-down acordeon-chevron-icon fs-5 text-secondary"></i>
            </div>
        </div>

        <div class="acordeon-cuenta-body sic-pk-acordeon-body d-none">
            @foreach($resultados as $codEmpr => $itemEmpr)
                @php $res90 = $itemEmpr['cuenta_90']; @endphp
                <div class="sic-form-section mb-3">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom pb-2 mb-3">
                        <h6 class="mb-0 fw-bold">
                            <i class="bi bi-building text-primary me-1"></i>{{ $itemEmpr['nom_empr'] }}
                            <span class="badge bg-primary ms-1">{{ $codEmpr }}</span>
                        </h6>
                        <span class="badge {{ $res90['cuadrado_global'] ? 'bg-success' : 'bg-danger' }}">
                            {{ $res90['cuadrado_global'] ? 'CUADRADO TOTAL' : 'DIFERENCIA NETA: S/ ' . number_format($res90['diferencia_total'], 2) }}
                        </span>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-3 col-sm-6">
                            <div class="sic-iv20-kpi" style="border-left-color: #2563eb;">
                                <div class="sic-iv20-kpi-label">Total Saldo Contable</div>
                                <div class="sic-iv20-kpi-val">S/ {{ number_format($res90['total_saldo_contable'] ?? ($res90['total_contable_debe'] - ($res90['total_haber_considerado'] ?? $res90['total_contable_haber'])), 2) }}</div>
                                <div class="sic-iv20-kpi-sub">Debe menos Haber (sin Kardex)</div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="sic-iv20-kpi" style="border-left-color: #7c3aed;">
                                <div class="sic-iv20-kpi-label">Total Operativo (Prorrateado)</div>
                                <div class="sic-iv20-kpi-val">S/ {{ number_format($res90['total_operativo'], 2) }}</div>
                                <div class="sic-iv20-kpi-sub">CIF + MOD + Depreciación</div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="sic-iv20-kpi" style="border-left-color: {{ $res90['cuadrado_global'] ? '#10b981' : '#ef4444' }};">
                                <div class="sic-iv20-kpi-label">Diferencia Neta</div>
                                <div class="sic-iv20-kpi-val {{ $res90['cuadrado_global'] ? 'text-success' : 'text-danger' }}">
                                    S/ {{ number_format($res90['diferencia_total'], 2) }}
                                </div>
                                <div class="sic-iv20-kpi-sub">(Saldo Contable - Prorrateado)</div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="sic-iv20-kpi" style="border-left-color: #f59e0b;">
                                <div class="sic-iv20-kpi-label">Estado de Cuentas</div>
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    <span class="sic-iv20-badge-ok">{{ $res90['cant_coinciden'] }} Cuadradas</span>
                                    <span class="sic-iv20-badge-danger">{{ $res90['cant_diferencias'] }} con Diferencia</span>
                                    @if(!empty($res90['cant_sin_proceso']) && $res90['cant_sin_proceso'] > 0)
                                        <span class="sic-iv20-badge-warn">{{ $res90['cant_sin_proceso'] }} Sin Proceso</span>
                                    @endif
                                    @if(!empty($res90['cant_sin_produccion']) && $res90['cant_sin_produccion'] > 0)
                                        <span class="badge" style="background-color: #c2410c; color: #ffffff; font-size: 11px;" title="Registros en Cif_Produccion asignados a un Centro/Proceso sin producción en el periodo">
                                            <i class="bi bi-exclamation-octagon-fill me-1"></i>{{ $res90['cant_sin_produccion'] }} Sin Producción (S/ {{ number_format($res90['total_sin_produccion'], 2) }})
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Alerta de Observación: CIF asignado a Centro/Proceso sin producción en el periodo --}}
                    @if(!empty($res90['lista_sin_produccion']))
                        <div class="alert alert-warning mb-3 py-2 px-3" style="border-left: 5px solid #c2410c; background-color: #fff7ed; color: #7c2d12; font-size: 12px;">
                            <div class="fw-bold mb-1 d-flex align-items-center gap-2">
                                <i class="bi bi-exclamation-octagon-fill fs-6" style="color: #c2410c;"></i>
                                <span>Observación previa al procesamiento: {{ $res90['cant_sin_produccion'] }} registro(s) en Cif_Produccion (S/ {{ number_format($res90['total_sin_produccion'], 2) }}) están asignados a un Centro/Proceso sin producción en este mes.</span>
                            </div>
                            <div class="mb-1" style="color: #9a3412;">
                                Si procesa sin reasignar estos registros a un proceso activo del centro, quedarán sin prorratear y generarán diferencia en <strong>Costo Producción vs 90 (1G3)</strong> y <strong>Distribución 90 (2WP)</strong>:
                            </div>
                            <ul class="mb-0 ps-3">
                                @foreach($res90['lista_sin_produccion'] as $obsSp)
                                    <li>
                                        <strong>{{ $obsSp['nom_centro'] }} ({{ $obsSp['cod_centro'] }})</strong> — Proceso <strong>{{ $obsSp['proceso'] }}</strong> | Cuenta <strong>{{ $obsSp['nro_cuenta'] }}</strong>: {{ $obsSp['cant'] }} fila(s) por <strong>S/ {{ number_format($obsSp['total'], 2) }}</strong>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <button type="button" class="sic-iv20-filter-btn active btn-filtro-conciliacion-pt" data-empresa="{{ $codEmpr }}" data-filter="all">
                            Todas ({{ count($res90['lista_cuentas']) }})
                        </button>
                        <button type="button" class="sic-iv20-filter-btn btn-filtro-conciliacion-pt" data-empresa="{{ $codEmpr }}" data-filter="coincide">
                            Cuadradas ({{ $res90['cant_coinciden'] }})
                        </button>
                        <button type="button" class="sic-iv20-filter-btn btn-filtro-conciliacion-pt" data-empresa="{{ $codEmpr }}" data-filter="diferencia">
                            Con Diferencia ({{ $res90['cant_diferencias'] }})
                        </button>
                        @if(!empty($res90['cant_sin_proceso']) && $res90['cant_sin_proceso'] > 0)
                            <button type="button" class="sic-iv20-filter-btn btn-filtro-conciliacion-pt" data-empresa="{{ $codEmpr }}" data-filter="sin_proceso">
                                Sin Proceso
                            </button>
                        @endif
                        @if(!empty($res90['cant_sin_produccion']) && $res90['cant_sin_produccion'] > 0)
                            <button type="button" class="sic-iv20-filter-btn btn-filtro-conciliacion-pt" data-empresa="{{ $codEmpr }}" data-filter="sin_produccion" style="background-color: #c2410c; border-color: #c2410c; color: #ffffff;">
                                <i class="bi bi-exclamation-octagon-fill me-1"></i>Sin Producción
                            </button>
                        @endif
                    </div>

                    <div class="table-responsive sic-pk-table-wrap">
                        <table class="table table-sm table-bordered table-striped table-hover mb-0 sic-pk-table" id="tabla_conciliacion_pt_{{ $codEmpr }}">
                            <thead>
                                <tr>
                                    <th class="text-center">#</th>
                                    <th class="text-center">Nro Cuenta</th>
                                    <th>Nombre de Cuenta</th>
                                    <th class="text-end sic-pk-th-kx">Saldo Contable</th>
                                    <th class="text-end sic-pk-th-ct">Costo Prorrateado</th>
                                    <th class="text-end">Diferencia</th>
                                    <th class="text-center">Estado / Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($res90['lista_cuentas'] as $idx => $cta)
                                    <tr class="fila-conciliacion-pt fila-tipo-pt-{{ $cta['cuadrado'] ? 'coincide' : 'diferencia' }} {{ !empty($cta['tiene_sin_proceso']) ? 'fila-tipo-pt-sin_proceso' : '' }} {{ !empty($cta['tiene_sin_produccion']) ? 'fila-tipo-pt-sin_produccion' : '' }}" style="{{ !$cta['cuadrado'] ? 'background-color: #fef2f2;' : (!empty($cta['tiene_sin_produccion']) ? 'background-color: #fff7ed;' : '') }}">
                                        <td class="text-center text-muted">{{ $idx + 1 }}</td>
                                        <td class="text-center fw-bold">{{ $cta['nro_cuenta'] }}</td>
                                        <td>
                                            {{ $cta['nombre_cuenta'] }}
                                            @if(!empty($cta['tiene_sin_proceso']))
                                                <span class="sic-iv20-badge-warn ms-1">Sin Proceso: S/ {{ number_format($cta['saldo_sin_proceso'], 2) }}</span>
                                            @endif
                                            @if(!empty($cta['tiene_sin_produccion']))
                                                @php
                                                    $tooltipSinProd = collect($cta['detalle_sin_produccion'] ?? [])->map(function ($d) {
                                                        return $d['nom_centro'] . ' / ' . $d['proceso'] . ': ' . $d['cant'] . ' reg. (S/ ' . number_format($d['total'], 2) . ')';
                                                    })->implode(' | ');
                                                @endphp
                                                <span class="badge ms-1" style="background-color: #c2410c; color: #ffffff; font-size: 10px;" title="CIF en Centro/Proceso sin producción en el mes: {{ $tooltipSinProd }}">
                                                    <i class="bi bi-exclamation-octagon-fill me-1"></i>Sin Producción: S/ {{ number_format($cta['saldo_sin_produccion'], 2) }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-end fw-bold text-primary">{{ number_format($cta['saldo_contable'] ?? ($cta['sumas_debe'] - $cta['sumas_haber']), 2) }}</td>
                                        <td class="text-end fw-bold text-purple">{{ number_format($cta['costo_prorateado'], 2) }}</td>
                                        <td class="text-end fw-bold {{ $cta['cuadrado'] ? 'text-success' : 'text-danger' }}">{{ number_format($cta['diferencia'], 2) }}</td>
                                        <td class="text-center">
                                            @if($cta['cuadrado'])
                                                <span class="sic-iv20-badge-ok">Coincide</span>
                                                @if(!empty($cta['tiene_sin_produccion']))
                                                    <div class="mt-1">
                                                        <span class="badge" style="background-color: #c2410c; color: #ffffff; font-size: 10px;">Observación: Sin Prod.</span>
                                                    </div>
                                                @endif
                                            @else
                                                @php
                                                    $saldoContableFila  = (float) ($cta['saldo_contable'] ?? ($cta['sumas_debe'] - $cta['sumas_haber']));
                                                    $mostrarEliminarCif = (abs($saldoContableFila) < 0.01) && !empty($cta['tiene_registros_cif']);
                                                @endphp
                                                <div class="d-flex flex-column align-items-center gap-1">
                                                    <span class="sic-iv20-badge-danger">Diferencia</span>
                                                    <div class="d-inline-flex align-items-center justify-content-center gap-1 flex-wrap">
                                                        <button type="button"
                                                                class="btn btn-primary btn-xs py-0 px-2 btn-asignar-cif"
                                                                data-empresa="{{ $codEmpr }}"
                                                                data-nom-empresa="{{ $itemEmpr['nom_empr'] }}"
                                                                data-cuenta="{{ $cta['nro_cuenta'] }}"
                                                                data-nombre="{{ $cta['nombre_cuenta'] }}"
                                                                data-diferencia="{{ $cta['diferencia'] }}"
                                                                data-saldo-contable="{{ $saldoContableFila }}"
                                                                data-costo-prorateado="{{ $cta['costo_prorateado'] }}"
                                                                data-saldo-sin-proceso="{{ $cta['saldo_sin_proceso'] ?? 0 }}"
                                                                data-cant-sin-proceso="{{ $cta['cant_sin_proceso'] ?? 0 }}"
                                                                data-anio="{{ $anio }}"
                                                                data-mes="{{ $mes }}"
                                                                title="Asignar proceso y centro en Cif_Produccion">
                                                            <i class="bi bi-plus-square me-1"></i>Asignar
                                                        </button>
                                                        @if($mostrarEliminarCif)
                                                            <button type="button"
                                                                    class="btn btn-danger btn-xs py-0 px-2 btn-eliminar-cif"
                                                                    data-empresa="{{ $codEmpr }}"
                                                                    data-nom-empresa="{{ $itemEmpr['nom_empr'] }}"
                                                                    data-cuenta="{{ $cta['nro_cuenta'] }}"
                                                                    data-nombre="{{ $cta['nombre_cuenta'] }}"
                                                                    data-costo-prorateado="{{ $cta['costo_prorateado'] }}"
                                                                    data-saldo-sin-proceso="{{ $cta['saldo_sin_proceso'] ?? 0 }}"
                                                                    data-anio="{{ $anio }}"
                                                                    data-mes="{{ $mes }}"
                                                                    title="Eliminar registros de esta cuenta en dbo.Cif_Produccion para el periodo">
                                                                <i class="bi bi-trash me-1"></i>Eliminar CIF
                                                            </button>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-3">No se encontraron cuentas Clase 90 para este periodo.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="table-dark fw-bold">
                                    <td colspan="3" class="text-end">TOTALES:</td>
                                    <td class="text-end">{{ number_format($res90['total_saldo_contable'] ?? ($res90['total_contable_debe'] - $res90['total_contable_haber']), 2) }}</td>
                                    <td class="text-end">{{ number_format($res90['total_operativo'], 2) }}</td>
                                    <td class="text-end">{{ number_format($res90['diferencia_total'], 2) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="sic-modal-footer flex-wrap">
        <div class="sic-modal-footer-hint">
            <i class="bi bi-info-circle"></i>
            <span>Verifique el cuadre de las 5 cuentas de Producto Terminado antes de iniciar Maquilas.</span>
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
