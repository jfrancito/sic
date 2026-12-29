@extends('layouts.app')

@section('title', $modo === 'registrar' ? 'Transferencia de Activo Fijo' : 'Modificar Activo Fijo')

@section('breadcrumb')
<div class="breadcrumb-card mb-4 d-sm-flex align-items-center justify-content-between">
    <div>
        <h5 class="mb-0">{{ $modo === 'registrar' ? 'Transferencia de Activo Fijo' : 'Modificar Activo Fijo' }}</h5>
        <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-2 py-1 mt-1">
            <i class="bi bi-building me-1"></i>{{ Session::get('empresa')->NOM_EMPR ?? '' }}
        </span>
    </div>
    <ul class="breadcrumb-nav ps-0 mb-0 list-unstyled d-flex align-items-center">
        <li><a href="{{ url('/bienvenido') }}"><i class="material-symbols-outlined">home</i></a></li>
        <li><span>Activos Fijos</span></li>
        <li><span>{{ $modo === 'registrar' ? 'Transferir Activo' : 'Modificar Activo' }}</span></li>
    </ul>
</div>
@endsection

@section('content')
@php
    $esRegistro  = $modo === 'registrar';
    $af          = $activofijo ?? null;
    $prod        = $producto ?? null;
    $cantReg     = (int) ($cantidad_productos ?? 1);
    $formAction  = $esRegistro
        ? url('/registrar-activo-fijo/' . $idopcion . '/' . ($prod->COD_PRODUCTO ?? '') . '/' . ($prod->COD_DOCUMENTO_CTBLE ?? '') . '/' . $cantReg)
        : url('/modificar-activo-fijo/' . $idopcion . '/' . ($af->id ?? ''));
    $volverUrl   = $esRegistro
        ? url('/gestion-almacen-activos/' . $idopcion)
        : url('/gestion-almacen-activos-transferidos/' . $idopcion);
    $soloLectura = !$esRegistro && trim((string) ($af->estado_depreciacion ?? '')) !== 'SIN DEPRECIAR';
@endphp

<div class="row" id="formActivoFijoPage">
    <div class="col-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="material-symbols-outlined text-primary">inventory</span>
                    <h6 class="sic-panel-title">{{ $esRegistro ? 'Transferencia de Activo Fijo' : ('Detalle / Edición — ' . ($af->item_ple ?? '')) }}</h6>
                </div>
                <a href="{{ $volverUrl }}" class="sic-btn sic-btn-soft">
                    <i class="bi bi-arrow-left"></i> Volver
                </a>
            </div>

            <div class="card-body">
                @if(Session::has('errorurl'))
                    <div class="alert alert-danger">{{ Session::get('errorurl') }}</div>
                @endif

                <form method="POST" action="{{ $formAction }}" id="formActivoFijo" novalidate>
                    @csrf
                    @if($esRegistro && $prod)
                        <input type="hidden" name="codproducto" value="{{ $prod->COD_PRODUCTO ?? '' }}">
                        <input type="hidden" name="coddocumentoctble" value="{{ $prod->COD_DOCUMENTO_CTBLE ?? '' }}">
                        <input type="hidden" name="codtabla" value="{{ $prod->COD_TABLA_AF ?? ($prod->COD_TABLA ?? '') }}">
                        <input type="hidden" name="codtablaasoc" value="{{ $prod->COD_TABLA_ASOC ?? '' }}">
                        <input type="hidden" name="hruc_empresa" value="{{ $prod->NRO_DOCUMENTO ?? '' }}">
                        <input type="hidden" name="hfactura" value="{{ trim((string) ($prod->NRO_SERIE ?? '')) . '-' . trim((string) ($prod->NRO_DOC ?? '')) }}">
                        <input type="hidden" name="hfechaemision" value="{{ substr((string) ($prod->FEC_EMISION ?? ''), 0, 10) }}">
                        <input type="hidden" name="hproveedor" value="{{ $prod->NOM_EMPR ?? '' }}">
                        <input type="hidden" name="canproducto" id="canproducto" value="{{ $cantReg }}">
                        <input type="hidden" name="idtiposactivosdatoscompra" id="idtiposactivosdatoscompra" value="{{ $idcategoriasdatoscompra ?? '' }}">
                        <input type="hidden" name="cad_trab_asigna_bien" id="cad_trab_asigna_bien" value="">
                    @endif

                    {{-- Pestañas equivalentes a meta --}}
                    <ul class="nav sic-tabs-pills mb-4" id="tabsFormActivoFijo" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="tab-btn-af-gen" data-bs-toggle="tab"
                                data-bs-target="#tab-af-general" type="button" role="tab">
                                <i class="bi bi-info-circle"></i>
                                <span>Información General</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-btn-af-comp" data-bs-toggle="tab"
                                data-bs-target="#tab-af-compra" type="button" role="tab">
                                <i class="bi bi-receipt"></i>
                                <span>Información de Compra</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-btn-af-dep" data-bs-toggle="tab"
                                data-bs-target="#tab-af-depreciacion" type="button" role="tab">
                                <i class="bi bi-graph-down-arrow"></i>
                                <span>Información de Depreciación</span>
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        {{-- ==================== TAB 1: INFORMACIÓN GENERAL ==================== --}}
                        <div class="tab-pane fade show active" id="tab-af-general" role="tabpanel">
                            @if($esRegistro && $prod)
                                <div class="sic-summary-strip mb-3">
                                    <span class="sic-summary-chip"><strong>Código de Producto:</strong> {{ $prod->COD_PRODUCTO ?? '-' }}</span>
                                    <span class="sic-summary-chip"><strong>Nombre de Producto:</strong> {{ $prod->NOM_PRODUCTO ?? '-' }}</span>
                                </div>

                                <div class="sic-summary-strip mb-3">
                                    <span class="sic-summary-chip"><strong>Total Factura:</strong> {{ number_format((float) ($prod->STOCK ?? 0), 0) }} unidades</span>
                                    <span class="sic-summary-chip"><strong>Cantidad a Registrar Ahora:</strong> {{ number_format($cantReg, 0) }} unidades</span>
                                    <span class="sic-summary-chip"><strong>Saldo Pendiente en Almacén:</strong> {{ number_format(max(0, (float) ($prod->CAN_PRODUCTO ?? 0) - $cantReg), 0) }} unidades</span>
                                </div>

                                <div class="sic-summary-strip mb-3">
                                    <span class="sic-summary-chip"><strong>Origen:</strong> MANUAL</span>
                                    <span class="sic-summary-chip"><strong>Creado:</strong> {{ date('d-m-Y') }}</span>
                                    <span class="sic-summary-chip"><strong>Modificado:</strong> {{ date('d-m-Y') }}</span>
                                </div>

                                @if(isset($cuarto_uit))
                                    @php
                                        $precioUnit = (float) ($prod->CAN_PRECIO_UNIT ?? 0);
                                        $superaUit  = $precioUnit >= (float) $cuarto_uit;
                                    @endphp
                                    <div class="alert {{ $superaUit ? 'alert-success' : 'alert-warning' }} py-2 px-3 small mb-3">
                                        <i class="bi {{ $superaUit ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' }} me-1"></i>
                                        <strong>Control 1/4 UIT:</strong> El precio unitario (S/ {{ number_format($precioUnit, 2) }})
                                        {{ $superaUit ? 'supera' : 'es menor a' }} 1/4 de UIT vigente (S/ {{ number_format((float) $cuarto_uit, 2) }}).
                                    </div>
                                @endif
                            @endif

                            <div class="sic-form-section mb-4">
                                <div class="row">
                                    <x-form.input label="Item PLE" name="itemple" id="itemple" icon="ri-barcode-line"
                                        :value="$esRegistro ? (is_array($item_ple) ? ($item_ple[0] ?? '') : $item_ple) : ($af->item_ple ?? '')"
                                        col="3" readonly="readonly" />

                                    <x-form.input label="Nombre del Activo (*)" name="nomproducto" id="nomproducto" icon="ri-edit-line"
                                        :value="$esRegistro ? ($prod->NOM_PRODUCTO ?? '') : ($af->nombre ?? '')"
                                        col="6" required="required" />

                                    <x-form.input label="Tipo Activo" name="tipoactivo_display" id="tipoactivo_display"
                                        :value="$esRegistro ? 'INDIVIDUAL' : ($af->tipo_activo ?? 'INDIVIDUAL')"
                                        icon="ri-layers-line" col="3" readonly="readonly" />
                                    <input type="hidden" name="tipoactivo" id="tipoactivo" value="{{ $esRegistro ? 'INDIVIDUAL' : ($af->tipo_activo ?? 'INDIVIDUAL') }}">
                                </div>

                                <div class="row">
                                    <x-form.select label="Categoría Activo Fijo (*)" name="producto_cat_display" id="producto_cat"
                                        :options="$combo_categoria_activo_fijo"
                                        :value="$esRegistro ? ($producto_cat ?? '') : ($af->categoria_activo_fijo_id ?? '')"
                                        icon="ri-folder-3-line" col="4" disabled="disabled" />
                                    <input type="hidden" name="producto_cat" value="{{ $esRegistro ? ($producto_cat ?? '') : ($af->categoria_activo_fijo_id ?? '') }}">

                                    <x-form.select label="Asignado A (*)" name="trab_asigna_bien" id="trab_asigna_bien"
                                        :options="$combo_trabajadores"
                                        :value="$esRegistro ? '' : ($af->COD_RECIBE ?? '')"
                                        icon="ri-user-line" col="4" required="required" />

                                    <x-form.select label="Estado" name="estado" id="estado"
                                        :options="$combo_estado"
                                        :value="$esRegistro ? 'OPERATIVO' : ($af->estado ?? 'OPERATIVO')"
                                        icon="ri-checkbox-circle-line" col="4" />
                                </div>

                                <div class="row">
                                    <x-form.select label="Estado de Conservación" name="estadoconservacion" id="estadoconservacion"
                                        :options="$combo_estado_conservacion"
                                        :value="$esRegistro ? 'BUENO' : ($af->estado_conservacion ?? 'BUENO')"
                                        icon="ri-shield-check-line" col="4" />

                                    <x-form.input label="Observación" name="observacion" id="observacion" icon="ri-chat-3-line"
                                        :value="$esRegistro ? '' : ($af->observacion ?? '')" col="8" />
                                </div>

                                <div class="d-flex justify-content-end mt-2">
                                    <button type="button" class="sic-btn sic-btn-primary js-next-tab-af" data-target="#tab-btn-af-comp">
                                        Siguiente: Compra <i class="bi bi-chevron-right"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- ==================== TAB 2: INFORMACIÓN DE COMPRA ==================== --}}
                        <div class="tab-pane fade" id="tab-af-compra" role="tabpanel">
                            @if($esRegistro && $prod)
                                <div class="sic-summary-strip mb-3">
                                    <span class="sic-summary-chip"><strong>RUC Proveedor:</strong> {{ $prod->NRO_DOCUMENTO ?? '-' }}</span>
                                    <span class="sic-summary-chip"><strong>Razón Social:</strong> {{ $prod->NOM_EMPR ?? '-' }}</span>
                                    <span class="sic-summary-chip"><strong>Factura:</strong> {{ ($prod->NRO_SERIE ?? '') . '-' . ($prod->NRO_DOC ?? '') }}</span>
                                    <span class="sic-summary-chip"><strong>Fec. Adquisición:</strong> {{ !empty($prod->FEC_EMISION) ? date('d/m/Y', strtotime($prod->FEC_EMISION)) : '-' }}</span>
                                    <span class="sic-summary-chip"><strong>Precio (No Inc. IGV):</strong> S/ {{ number_format((float) ($prod->CAN_PRECIO_UNIT ?? 0), 4, '.', '') }}</span>
                                </div>
                            @elseif($af)
                                <div class="sic-summary-strip mb-3">
                                    <span class="sic-summary-chip"><strong>RUC:</strong> {{ $af->ruc_empresa ?? '-' }}</span>
                                    <span class="sic-summary-chip"><strong>Proveedor:</strong> {{ $af->proveedor ?? '-' }}</span>
                                    <span class="sic-summary-chip"><strong>Factura:</strong> {{ $af->factura ?? '-' }}</span>
                                </div>
                            @endif

                            <div class="sic-form-section mb-4">
                                <div id="seccionDatosCompraDetalle" class="datos-series">
                                @if($esRegistro && $cantReg > 1)
                                    @for($i = 0; $i < $cantReg; $i++)
                                        <div class="border rounded p-3 mb-3 bg-light">
                                            <div class="fw-bold text-primary mb-2">Unidad #{{ $i + 1 }} — PLE: {{ is_array($item_ple) ? ($item_ple[$i] ?? '') : $item_ple }}</div>
                                            <input type="hidden" name="itemples[]" value="{{ is_array($item_ple) ? ($item_ple[$i] ?? '') : $item_ple }}">
                                            <div class="row">
                                                <x-form.input label="Marca" name="marca[]" icon="ri-price-tag-line" value="" col="3" />
                                                <x-form.input label="Modelo" name="modelo[]" icon="ri-cpu-line" value="" col="3" />
                                                <x-form.input label="N° Serie" name="numero_serie[]" icon="ri-barcode-box-line" value="" col="3" />
                                                <x-form.input label="Descripción" name="descripcion[]" icon="ri-file-text-line" value="" col="3" />
                                            </div>
                                        </div>
                                    @endfor
                                @else
                                    <div class="row">
                                        <x-form.input label="Marca" name="marca" icon="ri-price-tag-line"
                                            :value="$esRegistro ? '' : ($af->marca ?? '')" col="3" />
                                        <x-form.input label="Modelo" name="modelo" icon="ri-cpu-line"
                                            :value="$esRegistro ? '' : ($af->modelo ?? '')" col="3" />
                                        <x-form.input label="N° Serie" name="numero_serie" icon="ri-barcode-box-line"
                                            :value="$esRegistro ? '' : ($af->numero_serie ?? '')" col="3" />
                                        <x-form.input label="Descripción" name="descripcion" icon="ri-file-text-line"
                                            :value="$esRegistro ? '' : ($af->descripcion ?? '')" col="3" />
                                    </div>
                                @endif
                                </div>

                                <div class="d-flex justify-content-end mt-2">
                                    <button type="button" class="sic-btn sic-btn-primary js-next-tab-af" data-target="#tab-btn-af-dep">
                                        Siguiente: Depreciación <i class="bi bi-chevron-right"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- ==================== TAB 3: INFORMACIÓN DE DEPRECIACIÓN ==================== --}}
                        <div class="tab-pane fade" id="tab-af-depreciacion" role="tabpanel">
                            <div class="sic-form-section mb-4">
                                <div class="row">
                                    <x-form.input label="Base de Cálculo (S/) (*)" name="basedecalculo" id="basedecalculo" type="number" step="0.01"
                                        icon="ri-money-dollar-circle-line"
                                        :value="$esRegistro ? number_format((float) ($prod->CAN_PRECIO_UNIT ?? 0), 2, '.', '') : number_format((float) ($af->base_de_calculo ?? 0), 2, '.', '')"
                                        col="3" required="required" />

                                    <x-form.input label="Saldo Inicial Deprec. Acum." name="saldoiniciodepreciacionacumulada" id="saldoiniciodepreciacionacumulada"
                                        type="number" step="0.01" icon="ri-funds-line"
                                        :value="$esRegistro ? '0.00' : number_format((float) ($af->saldo_inicio_depreciacion_acumulada ?? 0), 2, '.', '')"
                                        col="3" />

                                    <x-form.input label="Fecha Inicio Depreciación" name="fechainiciodepreciacion" id="fechainiciodepreciacion"
                                        type="date" icon="ri-calendar-event-line"
                                        :value="$esRegistro ? date('Y-m-d') : (!empty($af->fecha_inicio_depreciacion) ? date('Y-m-d', strtotime($af->fecha_inicio_depreciacion)) : '')"
                                        col="3" />
                                </div>
                            </div>
                            @if(!$soloLectura)
                                <div class="d-flex justify-content-end gap-2 mt-3">
                                    <a href="{{ $volverUrl }}" class="sic-btn sic-btn-soft">Cancelar</a>
                                    <button type="submit" class="sic-btn sic-btn-save sic-btn-lg">
                                        <i class="bi bi-check2-circle"></i> {{ $esRegistro ? 'Transferir Activo' : 'Guardar Cambios' }}
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/app/activo_fijo_form.js?v=' . $version) }}"></script>
@endpush
