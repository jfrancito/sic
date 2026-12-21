@php
    $esEdicion = ($asiento_modelo_detalle_id !== '' && isset($asientomodelodetalle) && $asientomodelodetalle !== null);
    $hashAsiento = \App\Facades\Hashids::encode((int) substr(trim((string) $asientomodelo->id), -8));
    $urlGuardar = url('/configurar-asiento-modelo/' . $idopcion . '/' . $hashAsiento);
@endphp

<div class="modal-header">
    <div class="sic-modal-header-wrap">
        <div class="sic-modal-icon">
            <i class="ri-book-2-line"></i>
        </div>
        <div>
            <h5 class="modal-title mb-0">
                {{ trim($asientomodelo->nombre) }}
            </h5>
            <div class="sic-modal-meta">
                <span class="sic-modal-pill {{ $esEdicion ? 'sic-modal-pill-edit' : 'sic-modal-pill-new' }}">
                    <i class="{{ $esEdicion ? 'ri-edit-line' : 'ri-add-circle-line' }}"></i>
                    {{ $esEdicion ? 'Modificar Cuenta' : 'Agregar Cuenta' }}
                </span>
                <span class="sic-modal-pill sic-modal-pill-code">{{ trim($asientomodelo->tipoasiento->NOM_CATEGORIA ?? '') }}</span>
                <span class="sic-modal-pill sic-modal-pill-code">Año {{ $asientomodelo->anio }}</span>
            </div>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
</div>

<div class="modal-body">
    <form id="formAsientoModeloDetalle"
        action="{{ $urlGuardar }}"
        data-modo="{{ $esEdicion ? 'editar' : 'crear' }}"
        data-anio="{{ (int) $asientomodelo->anio }}"
        autocomplete="off"
        novalidate>
        @csrf
        <input type="hidden" name="asiento_modelo_detalle_id" id="asiento_modelo_detalle_id" value="{{ $asiento_modelo_detalle_id }}">

        <div class="sic-form-section">
            <div class="sic-form-section-head">
                <h6 class="sic-form-section-title">
                    <span class="sic-section-icon"><i class="ri-list-settings-line"></i></span>
                    Configuración de Cuenta Contable
                </h6>
                <span class="sic-badge-req">(*) Obligatorios</span>
            </div>

            <div class="row">
                <x-form.select label="NIVEL (*)" name="nivel" id="nivel"
                    :options="$combo_nivel_pc" :value="$defecto_nivel"
                    icon="ri-node-tree" col="6" required="required" />

                <x-form.select label="PARTIDA (*)" name="partida_id" id="partida_id"
                    :options="$combo_partida" :value="$defecto_partida"
                    icon="ri-scales-3-line" col="6" required="required" />

                <x-form.select label="CUENTA CONTABLE (*)" name="cuenta_contable_id" id="cuenta_contable_id"
                    :options="$combo_cuenta" :value="$defecto_cuenta"
                    icon="ri-book-2-line" col="12" required="required" />

                <x-form.input label="ORDEN (*)" name="orden" type="number" icon="ri-sort-number-asc"
                    :value="$max_nro_asientomodelo"
                    placeholder="Orden" col="6" required="required" />

                <x-form.select label="ACTIVO (*)" name="activo" id="activo_detalle"
                    :options="$combo_activo" :value="$defecto_activo"
                    icon="ri-toggle-line" col="6" required="required" />
            </div>
        </div>

        <div class="sic-modal-footer">
            <span class="sic-modal-footer-hint">
                <i class="ri-information-line text-primary"></i>
                Seleccione primero el nivel del plan contable para filtrar las cuentas disponibles.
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
