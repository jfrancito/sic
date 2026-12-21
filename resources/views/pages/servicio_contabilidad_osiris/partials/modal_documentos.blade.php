<div class="modal-header">
    <div class="d-flex align-items-center gap-3 position-relative">
        <div class="sic-modal-icon d-flex align-items-center justify-content-center">
            <i class="bi bi-file-earmark-spreadsheet"></i>
        </div>
        <div>
            <h5 class="modal-title fw-bold mb-0 text-white">Documentos Asociados</h5>
            <div class="sic-modal-meta">
                <span class="sic-modal-pill sic-modal-pill-code">{{ trim((string) ($serviciometa->COD_PRODUCTO ?? '')) }}</span>
                <span class="sic-modal-pill sic-modal-pill-new">{{ count($documentos) }} documento(s)</span>
            </div>
        </div>
    </div>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
</div>

<div class="modal-body">
    <div class="sic-summary-strip">
        <div class="sic-summary-chip">
            <i class="bi bi-folder2 text-primary"></i>
            <span>Categoría Osiris: <strong>{{ trim((string) ($serviciometa->TXT_CATEGORIA_PRODUCTO ?? '-')) ?: '-' }}</strong></span>
        </div>
        <div class="sic-summary-chip">
            <i class="bi bi-box text-primary"></i>
            <span>Subfamilia / Servicio Osiris: <strong>{{ trim((string) ($serviciometa->TXT_PRODUCTO ?? '-')) ?: '-' }}</strong></span>
        </div>
        <div class="sic-summary-chip">
            <i class="bi bi-tags text-primary"></i>
            <span>Categoría Contabilidad: <strong>{{ trim((string) ($serviciometa->TXT_CAT_SERV_CONT ?? '-')) ?: '-' }}</strong></span>
        </div>
        <div class="sic-summary-chip">
            <i class="bi bi-diagram-2 text-primary"></i>
            <span>Producto Contabilidad: <strong>{{ trim((string) ($serviciometa->TXT_SERV_CONT ?? '-')) ?: '-' }}</strong></span>
        </div>
    </div>

    <div class="d-flex justify-content-end mb-2">
        <button type="button" class="sic-btn sic-btn-excel btn-exportar-docs-osiris">
            <i class="bi bi-file-earmark-excel"></i> Exportar Excel (.xlsx)
        </button>
    </div>

    <div id="tablaDocumentosAsociadosOsiris"
         class="sic-tabulator"
         data-datos="{{ json_encode($documentos, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>

    <div class="sic-modal-footer mt-3">
        <div class="sic-modal-footer-hint">
            <i class="bi bi-info-circle"></i>
            <span>Documentos contables vinculados al producto/servicio seleccionado.</span>
        </div>
        <div class="sic-modal-footer-actions">
            <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">
                <i class="bi bi-x-lg"></i> Cerrar
            </button>
        </div>
    </div>
</div>
