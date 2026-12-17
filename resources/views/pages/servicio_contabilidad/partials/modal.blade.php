@php
    $esEdicion = ((int) $ind_registro === 2 && isset($servicio));
    $estadoActual = $esEdicion ? (string) ((int) $servicio->COD_ESTADO) : '1';
@endphp

<div class="modal-header">
    <div class="sic-modal-header-wrap">
        <div class="sic-modal-icon">
            <i class="ri-briefcase-4-line"></i>
        </div>
        <div>
            <h5 class="modal-title mb-0">
                @if($esEdicion)
                    {{ $servicio->NOM_SERVICIO }}
                @else
                    Nuevo Servicio de Contabilidad
                @endif
            </h5>
            <div class="sic-modal-meta">
                <span class="sic-modal-pill {{ $esEdicion ? 'sic-modal-pill-edit' : 'sic-modal-pill-new' }}">
                    <i class="{{ $esEdicion ? 'ri-edit-line' : 'ri-add-circle-line' }}"></i>
                    {{ $esEdicion ? 'Modificar' : 'Nuevo registro' }}
                </span>
                @if($esEdicion)
                    <span class="sic-modal-pill sic-modal-pill-code">{{ trim($servicio->COD_SERV_CONT) }}</span>
                @endif
                <span class="sic-modal-subtitle">Catálogo de Servicios Contables</span>
            </div>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
</div>

<div class="modal-body">
    <form id="formServicioContabilidad" action="{{ url('/ajax-guardar-servicio-contabilidad') }}" autocomplete="off" novalidate>
        @csrf
        <input type="hidden" name="idopcion" value="{{ $idopcion }}">
        <input type="hidden" name="indicador" id="ind_registro" value="{{ $ind_registro }}">
        <input type="hidden" name="data_servicio_id" id="servicio_id" value="{{ $esEdicion ? trim($servicio->COD_SERV_CONT) : '' }}">

        <div class="sic-form-section">
            <div class="sic-form-section-head">
                <h6 class="sic-form-section-title">
                    <span class="sic-section-icon"><i class="ri-file-list-3-line"></i></span>
                    Datos del Servicio Contable
                </h6>
                <span class="sic-badge-req">(*) Obligatorios</span>
            </div>

            <div class="row">
                <x-form.input label="SERVICIO (*)" name="nombre_servicio" icon="ri-briefcase-4-line"
                    :value="$esEdicion ? $servicio->NOM_SERVICIO : ''"
                    placeholder="Ingrese el nombre del servicio" col="12" required="required" />

                <x-form.select label="CATEGORÍA (*)" name="categoria_id" id="categoria_enviar_id"
                    :options="$combo_enviar_categoria_id" :value="$categoria_enviar_id"
                    icon="ri-folder-2-line" col="8" required="required" />

                <x-form.select label="ESTADO (*)" name="estado_servicio" id="estado_servicio"
                    :options="$combo_estado" :value="$estadoActual"
                    icon="ri-toggle-line" col="4" required="required" />
            </div>
        </div>

        <div class="sic-modal-footer">
            <span class="sic-modal-footer-hint">
                <i class="ri-information-line text-primary"></i>
                Los servicios desactivados ya no podrán editarse posteriormente.
            </span>
            <div class="sic-modal-footer-actions">
                <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="sic-btn sic-btn-save sic-btn-lg">
                    <i class="bi bi-check2-circle"></i> {{ $esEdicion ? 'Guardar Cambios' : 'Registrar Servicio' }}
                </button>
            </div>
        </div>
    </form>
</div>
