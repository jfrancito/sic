<div class="modal-header">
    <div class="sic-modal-header-wrap">
        <div class="sic-modal-icon">
            <i class="bi bi-list-ul"></i>
        </div>
        <div class="sic-modal-meta">
            <h5 class="modal-title mb-0">Listado de Asientos</h5>
            <div class="small opacity-75">{{ $nom_empresa }}</div>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
</div>

<div class="modal-body">
    <div class="sic-form-section">
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Fec. Asiento</th>
                        <th>Documento</th>
                        <th>Glosa</th>
                        <th class="text-end">Debe</th>
                        <th class="text-end">Haber</th>
                        <th class="text-center">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($lista_asientos as $item)
                        <tr>
                            <td>{{ $item->COD_ASIENTO }}</td>
                            <td>{{ date('d-m-Y', strtotime($item->FEC_ASIENTO)) }}</td>
                            <td>{{ $item->TXT_CATEGORIA_TIPO_DOCUMENTO }} {{ $item->NRO_SERIE }}-{{ $item->NRO_DOC }}</td>
                            <td class="small">{{ $item->TXT_GLOSA }}</td>
                            <td class="text-end sic-num">{{ number_format((float) $item->CAN_TOTAL_DEBE, 2) }}</td>
                            <td class="text-end sic-num">{{ number_format((float) $item->CAN_TOTAL_HABER, 2) }}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 ver-detalle-asiento"
                                    data-id="{{ $item->COD_ASIENTO }}" title="Ver Detalle">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal-footer sic-modal-footer">
    <div class="sic-modal-footer-hint"></div>
    <div class="sic-modal-footer-actions">
        <button type="button" class="sic-btn sic-btn-soft" data-bs-dismiss="modal">Cerrar</button>
    </div>
</div>
