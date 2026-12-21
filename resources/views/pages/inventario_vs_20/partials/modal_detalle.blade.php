<div class="modal fade sic-modal" id="modalDetalleInventarioVs20" tabindex="-1" aria-labelledby="modalDetalleIv20Titulo" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable sic-iv20-modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-3 position-relative">
                    <div class="sic-modal-icon d-flex align-items-center justify-content-center" id="modalDetalleIv20Icono">
                        <i class="bi bi-list-ul"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0 text-white" id="modalDetalleIv20Titulo">Detalle por Cuenta</h5>
                        <div class="sic-modal-meta" id="modalDetalleIv20Meta"></div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3 mb-3" id="modalDetalleIv20Kpis"></div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div class="d-flex flex-wrap align-items-center gap-2" id="modalDetalleIv20Filtros"></div>
                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <div class="input-group input-group-sm sic-iv20-search-wrap">
                            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" id="filtroModalIv20" class="form-control" placeholder="Buscar en el detalle…">
                        </div>
                        <button type="button" class="sic-btn sic-btn-excel btn-exportar-modal-iv20">
                            <i class="bi bi-file-earmark-excel"></i> Exportar (.xlsx)
                        </button>
                    </div>
                </div>

                <div id="tablaModalDetalleVs20" class="sic-tabulator"></div>

                <div class="sic-modal-footer mt-3">
                    <div class="sic-modal-footer-hint" id="modalDetalleIv20Nota">
                        <i class="bi bi-info-circle"></i>
                        <span>Detalle consultado en tiempo real según el periodo seleccionado.</span>
                    </div>
                    <div class="sic-modal-footer-actions">
                        <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">
                            <i class="bi bi-x-lg"></i> Cerrar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
