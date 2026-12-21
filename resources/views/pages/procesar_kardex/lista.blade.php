@extends('layouts.app')

@section('title', 'Procesar Kardex de Costos')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">Procesar Kardex de Costos</h5>
        <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1">
                <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR }}
            </span>
        </div>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Kardex</span></li>
        <li><span>Procesar Kardex</span></li>
    </ul>
</div>
@endsection

@section('content')
<div class="row" id="procesarkardex" data-idopcion="{{ $idopcion }}">
    <input type="hidden" id="idopcion" value="{{ $idopcion }}">

    {{-- Banner de Proceso Activo en Segundo Plano --}}
    <div class="col-12 d-none" id="banner_proceso_activo">
        <div class="sic-pk-banner mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="sic-pk-banner-spin">
                        <i class="bi bi-arrow-repeat sic-pk-spin"></i>
                    </div>
                    <div>
                        <h6 class="mb-1 text-white fw-bold d-flex align-items-center gap-2">
                            <span>Procesamiento de Kardex en Curso</span>
                            <span id="banner_badge_id" class="badge bg-info text-dark">#0</span>
                        </h6>
                        <div class="sic-pk-banner-sub">
                            <span id="banner_empresa_periodo">Empresa: - | Periodo: -</span> &bull;
                            Modalidad: <strong id="banner_tipo_proceso" class="text-info">-</strong>
                        </div>
                    </div>
                </div>
                <div class="text-end">
                    <div class="sic-pk-banner-label">Tiempo Transcurrido</div>
                    <div id="banner_cronometro" class="sic-pk-crono">00:00</div>
                    <button type="button" id="btn_cancelar_banner" class="sic-btn sic-btn-danger btn-sm mt-1 btn-cancelar-proceso" title="Cancelar y detener este proceso activo">
                        <i class="bi bi-x-circle"></i> Cancelar
                    </button>
                </div>
            </div>

            <div class="sic-pk-progress-box mb-2">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                    <span class="text-white fw-semibold small d-flex align-items-center gap-2">
                        <i class="bi bi-play-fill text-success"></i>
                        <span id="banner_paso_contexto">Preparando procesamiento...</span>
                    </span>
                    <span class="d-flex align-items-center gap-2">
                        <span class="sic-pk-banner-label">Avance Global:</span>
                        <span id="banner_porcentaje_num" class="sic-pk-pct">0.0%</span>
                        <span id="banner_etapa_badge" class="badge bg-warning text-dark">INICIO</span>
                    </span>
                </div>

                <div class="progress sic-pk-progress-main mb-2">
                    <div id="banner_barra_progreso" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar"></div>
                </div>

                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <span id="banner_texto_avance" class="sic-pk-banner-detail">Iniciando proceso en segundo plano...</span>
                    <span id="banner_porcentaje_sede" class="sic-pk-pct-sede d-none">Sede: 0.0%</span>
                </div>
                <div id="banner_detalle_sede" class="d-none mt-2">
                    <div class="progress sic-pk-progress-sede">
                        <div id="banner_barra_sede" class="progress-bar bg-success" role="progressbar"></div>
                    </div>
                </div>
            </div>

            <div class="sic-pk-banner-hint">
                <i class="bi bi-info-circle me-1"></i>
                La barra superior muestra el avance total del proceso (0% a 100% sin reinicios). Las sedes con servicios facturados ejecutan una Pasada 2 automática tras el costeo base. Puede navegar sin interrumpir el proceso.
            </div>
        </div>
    </div>

    {{-- Tarjetas de Métricas Rápidas --}}
    <div class="col-12 mb-3">
        <div class="row g-3">
            <div class="col-xl-3 col-sm-6">
                <div class="sic-pk-metric sic-pk-metric-blue">
                    <div>
                        <div class="sic-pk-metric-label">Total Ejecuciones</div>
                        <div id="card_total_procesos" class="sic-pk-metric-val">{{ $totalProcesos }}</div>
                    </div>
                    <div class="sic-pk-metric-icon"><i class="bi bi-layers"></i></div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="sic-pk-metric sic-pk-metric-green">
                    <div>
                        <div class="sic-pk-metric-label">Procesos Exitosos</div>
                        <div id="card_exitosos" class="sic-pk-metric-val text-success">{{ $exitosos }}</div>
                    </div>
                    <div class="sic-pk-metric-icon"><i class="bi bi-check-circle"></i></div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="sic-pk-metric sic-pk-metric-red">
                    <div>
                        <div class="sic-pk-metric-label">Procesos Caídos / Error</div>
                        <div id="card_fallidos" class="sic-pk-metric-val text-danger">{{ $fallidos }}</div>
                    </div>
                    <div class="sic-pk-metric-icon"><i class="bi bi-exclamation-circle"></i></div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="sic-pk-metric sic-pk-metric-purple">
                    <div>
                        <div class="sic-pk-metric-label">Último Proceso</div>
                        <div id="card_ultimo_proceso" class="sic-pk-metric-val sic-pk-metric-val-sm">
                            @if($ultimoProceso)
                                {{ $ultimoProceso->anio }}-{{ str_pad((string) $ultimoProceso->mes, 2, '0', STR_PAD_LEFT) }} ({{ $ultimoProceso->estado }})
                            @else
                                Sin registros
                            @endif
                        </div>
                    </div>
                    <div class="sic-pk-metric-icon"><i class="bi bi-clock-history"></i></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Panel Principal: Filtros e Histórico --}}
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">play_circle</span>
                    <div>
                        <h6 class="sic-panel-title mb-0">Historial de Procesos de Kardex Ejecutados</h6>
                        <small class="text-muted">Ejecución secuencial controlada: <strong>1° Cáscara</strong> y <strong>2° Maquilas</strong> con histórico y auditoría de caídas.</small>
                    </div>
                </div>

                <div class="sic-toolbar">
                    <span class="badge bg-primary px-3 py-2" id="badge_total_filas">0 registros</span>
                    <button type="button" class="sic-btn sic-btn-primary btn-abrir-modal-proceso">
                        <i class="bi bi-play-circle-fill"></i> Ejecutar Proceso de Kardex
                    </button>
                    <button type="button" class="sic-btn sic-btn-soft btn-refrescar-historico">
                        <i class="bi bi-arrow-clockwise"></i> Actualizar
                    </button>
                </div>
            </div>

            <div class="card-body">
                @php
                    $aniosFiltro  = ['TOD' => 'Todos'] + $anios;
                    $mesesFiltro  = ['TOD' => 'Todos'];
                    foreach ($meses as $num => $nom) {
                        $mesesFiltro[$num] = str_pad((string) $num, 2, '0', STR_PAD_LEFT) . ' - ' . $nom;
                    }
                    $tiposFiltro = [
                        'TOD'      => 'Todos',
                        'COMPLETO' => 'Ambos (Cáscara y Maquilas)',
                        'CASCARA'  => 'Solo Cáscara',
                        'MAQUILAS' => 'Solo Maquilas',
                    ];
                    $estadosFiltro = [
                        'TOD'        => 'Todos los estados',
                        'EXITOSO'    => 'Exitoso',
                        'FALLIDO'    => 'Caído / Error',
                        'EN_PROCESO' => 'En Proceso',
                    ];
                @endphp

                <form id="form_filtros_historico" novalidate>
                    <div class="row align-items-end">
                        <x-form.select
                            label="Empresa"
                            name="filtro_cod_empr"
                            id="filtro_cod_empr"
                            icon="ri-building-2-line"
                            :options="$empresas"
                            value="TOD"
                            col="3" />

                        <x-form.select
                            label="Año"
                            name="filtro_anio"
                            id="filtro_anio"
                            icon="ri-calendar-line"
                            :options="$aniosFiltro"
                            :value="$anioActual"
                            col="2" />

                        <x-form.select
                            label="Mes"
                            name="filtro_mes"
                            id="filtro_mes"
                            icon="ri-calendar-event-line"
                            :options="$mesesFiltro"
                            value="TOD"
                            col="2" />

                        <x-form.select
                            label="Tipo Proceso"
                            name="filtro_tipo_proceso"
                            id="filtro_tipo_proceso"
                            icon="ri-flow-chart"
                            :options="$tiposFiltro"
                            value="TOD"
                            col="2" />

                        <x-form.select
                            label="Estado"
                            name="filtro_estado"
                            id="filtro_estado"
                            icon="ri-shield-check-line"
                            :options="$estadosFiltro"
                            value="TOD"
                            col="2" />

                        <div class="col-lg-1 mb-4">
                            <button type="button" id="btn_aplicar_filtro" class="sic-btn sic-btn-primary w-100 justify-content-center">
                                <i class="bi bi-funnel"></i>
                            </button>
                        </div>
                    </div>
                </form>

                <div id="tablaHistoricoKardex" class="sic-tabulator"></div>
            </div>
        </div>
    </div>
</div>

@include('pages.procesar_kardex.partials.modales')
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app/procesar_kardex.js?v=' . $version) }}"></script>
@endpush
