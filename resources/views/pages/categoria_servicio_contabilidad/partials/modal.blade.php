@php
    $esEdicion = ((int) $ind_registro === 2 && isset($categoriaservicio));
    $estadoActual = $esEdicion ? (string) ((int) $categoriaservicio->COD_ESTADO) : '1';
@endphp

<div class="modal-header">
    <div class="sic-modal-header-wrap">
        <div class="sic-modal-icon">
            <i class="ri-folder-open-line"></i>
        </div>
        <div>
            <h5 class="modal-title mb-0">
                @if($esEdicion)
                    {{ trim($categoriaservicio->NOM_CATEGORIA) }}
                @else
                    Nueva Categoría Servicio Contabilidad
                @endif
            </h5>
            <div class="sic-modal-meta">
                <span class="sic-modal-pill {{ $esEdicion ? 'sic-modal-pill-edit' : 'sic-modal-pill-new' }}">
                    <i class="{{ $esEdicion ? 'ri-edit-line' : 'ri-add-circle-line' }}"></i>
                    {{ $esEdicion ? 'Modificar' : 'Registrar' }}
                </span>
                @if($esEdicion)
                    <span class="sic-modal-pill sic-modal-pill-code">{{ trim($categoriaservicio->COD_CAT_SERV_CONT) }}</span>
                @endif
                <span class="sic-modal-subtitle">Categoría Servicio Contabilidad</span>
            </div>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
</div>

<div class="modal-body">
    <form id="formCategoriaServicioContabilidad" action="{{ url('/ajax-guardar-categoria-servicio-contabilidad') }}" autocomplete="off" novalidate>
        @csrf
        <input type="hidden" name="idopcion" value="{{ $idopcion }}">
        <input type="hidden" name="indicador" id="ind_registro" value="{{ $ind_registro }}">
        <input type="hidden" name="data_categoria_id" id="categoria_servicio_id" value="{{ $esEdicion ? trim($categoriaservicio->COD_CAT_SERV_CONT) : '' }}">

        <div class="sic-form-section">
            <div class="sic-form-section-head">
                <h6 class="sic-form-section-title">
                    <span class="sic-section-icon"><i class="ri-folder-2-line"></i></span>
                    Datos de la Categoría
                </h6>
                <span class="sic-badge-req">(*) Obligatorios</span>
            </div>

            <div class="row">
                <x-form.input label="NOMBRE CATEGORÍA (*)" name="nombre_categoria" icon="ri-folder-2-line"
                    :value="$esEdicion ? trim($categoriaservicio->NOM_CATEGORIA) : ''"
                    placeholder="Nombre Categoría" col="8" required="required" />

                <x-form.select label="ACTIVO (*)" name="estado_categoria" id="estado_categoria"
                    :options="$combo_estado" :value="$estadoActual"
                    icon="ri-toggle-line" col="4" required="required" />
            </div>
        </div>

        <div class="sic-modal-footer">
            <span class="sic-modal-footer-hint">
                <i class="ri-information-line text-primary"></i>
                Las categorías desactivadas ya no podrán editarse posteriormente.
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
