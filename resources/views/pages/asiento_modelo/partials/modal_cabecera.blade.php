@php
    $esEdicion = isset($asientomodelo) && $asientomodelo !== null;
    $urlAccion = $esEdicion
        ? url('/modificar-asiento-modelo/' . $idopcion . '/' . $hash_id)
        : url('/agregar-asiento-modelo/' . $idopcion);
    $empresaCod = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
    $esEmpresaEspejo = in_array($empresaCod, ['IACHEM0000007086', 'IACHEM0000010394'], true);
@endphp

<div class="modal-header">
    <div class="sic-modal-header-wrap">
        <div class="sic-modal-icon">
            <i class="ri-file-list-3-line"></i>
        </div>
        <div>
            <h5 class="modal-title mb-0">
                @if($esEdicion)
                    {{ trim($asientomodelo->nombre) }}
                @else
                    Crear Asiento Modelo
                @endif
            </h5>
            <div class="sic-modal-meta">
                <span class="sic-modal-pill {{ $esEdicion ? 'sic-modal-pill-edit' : 'sic-modal-pill-new' }}">
                    <i class="{{ $esEdicion ? 'ri-edit-line' : 'ri-add-circle-line' }}"></i>
                    {{ $esEdicion ? 'Modificar' : 'Registrar' }}
                </span>
                <span class="sic-modal-pill sic-modal-pill-code">Año {{ $anio }}</span>
                @if($esEdicion)
                    <span class="sic-modal-pill sic-modal-pill-code">{{ trim($asientomodelo->id) }}</span>
                @endif
                <span class="sic-modal-subtitle">Asiento Modelo</span>
            </div>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
</div>

<div class="modal-body">
    <form id="formAsientoModelo" action="{{ $urlAccion }}" data-modo="{{ $esEdicion ? 'editar' : 'crear' }}" autocomplete="off" novalidate>
        @csrf
        <input type="hidden" name="anio" value="{{ $anio }}">

        <div class="sic-form-section">
            <div class="sic-form-section-head">
                <h6 class="sic-form-section-title">
                    <span class="sic-section-icon"><i class="ri-draft-line"></i></span>
                    Identificación y Operación
                </h6>
                <span class="sic-badge-req">(*) Obligatorios</span>
            </div>

            <div class="row">
                <x-form.input label="NOMBRES (*)" name="nombre" icon="ri-file-list-3-line"
                    :value="$esEdicion ? trim($asientomodelo->nombre) : ''"
                    placeholder="Nombre del asiento modelo" col="6" required="required" />

                <x-form.input label="DESCRIPCIÓN" name="descripcion" icon="ri-align-left"
                    :value="$esEdicion ? trim((string) ($asientomodelo->alias ?? '')) : ''"
                    placeholder="Descripción o alias (opcional)" col="6" />

                <x-form.select label="TIPO DE ASIENTO (*)" name="tipo_asiento_id" id="modal_tipo_asiento_id"
                    :options="$combo_tipo_asiento"
                    :value="$esEdicion ? trim((string) $asientomodelo->tipo_asiento_id) : ''"
                    icon="ri-exchange-funds-line" col="4" required="required" />

                <x-form.select label="MONEDA (*)" name="moneda_id" id="modal_moneda_id"
                    :options="$combo_moneda"
                    :value="$esEdicion ? trim((string) $asientomodelo->moneda_id) : ''"
                    icon="ri-coins-line" col="4" required="required" />

                <x-form.select label="TIPO CLIENTE (*)" name="tipo_cliente" id="modal_tipo_cliente"
                    :options="$combo_tipo_cliente"
                    :value="$esEdicion ? trim((string) $asientomodelo->tipo_cliente) : ''"
                    icon="ri-user-shared-line" col="4" required="required" />
            </div>
        </div>

        <div class="sic-form-section">
            <div class="sic-form-section-head">
                <h6 class="sic-form-section-title">
                    <span class="sic-section-icon"><i class="ri-settings-4-line"></i></span>
                    Parámetros Tributarios y Documentos
                </h6>
            </div>

            <div class="row">
                <x-form.select label="TIPO IGV" name="tipo_igv_id" id="modal_tipo_igv_id"
                    :options="$combo_tipo_igv"
                    :value="$esEdicion ? trim((string) ($asientomodelo->tipo_igv_id ?? '')) : ''"
                    icon="ri-percent-line" col="4" />

                <x-form.select label="TIPO IVAP" name="tipo_ivap_id" id="modal_tipo_ivap_id"
                    :options="$combo_tipo_ivap"
                    :value="$esEdicion ? trim((string) ($asientomodelo->tipo_ivap_id ?? '')) : ''"
                    icon="ri-seedling-line" col="4" />

                <x-form.select label="PAGO O COBRO" name="pago_cobro_id" id="modal_pago_cobro_id"
                    :options="$combo_pago_cobro"
                    :value="$esEdicion ? trim((string) ($asientomodelo->pago_cobro_id ?? '')) : ''"
                    icon="ri-bank-card-line" col="4" />

                <x-form.select label="TIPO DOCUMENTO (*)" name="tipo_documento[]" id="tipo_documento"
                    :options="$combo_tipo_documento"
                    :value="$selected_tipo_documento"
                    multiple="multiple"
                    icon="ri-file-copy-2-line" col="{{ $esEdicion ? 8 : 12 }}" required="required" />

                @if($esEdicion)
                    <x-form.select label="ACTIVO (*)" name="activo" id="activo_cabecera"
                        :options="$combo_activo"
                        :value="(string) ((int) $asientomodelo->activo)"
                        icon="ri-toggle-line" col="4" required="required" />
                @endif
            </div>
        </div>

        <div class="sic-modal-footer">
            <span class="sic-modal-footer-hint">
                <i class="ri-information-line text-primary"></i>
                @if($esEmpresaEspejo)
                    Sincronización espejo automática activa entre Induamerica Comercial (IS_) e Internacional (II_).
                @else
                    Seleccione uno o varios tipos de documento asociados al asiento modelo.
                @endif
            </span>
            <div class="sic-modal-footer-actions">
                <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="sic-btn sic-btn-save sic-btn-lg">
                    <i class="bi bi-check2-circle"></i> {{ $esEdicion ? 'Guardar Cambios' : 'Guardar' }}
                </button>
            </div>
        </div>
    </form>
</div>
