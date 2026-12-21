<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Consultas y SP del módulo Reporte Comparativa Nava SIC Saldos.
 */
trait ReporteComparativaNavaSicTraits
{
    /**
     * Ejecuta [WEB].[REPORTE_COMPARATIVA_NAVA_SIC_SALDOS] y retorna ambos conjuntos de resultados.
     */
    public function cns_obtener_comparativa(string $fechaFin, float $tcVenta, float $tcCompra, string $empresaId): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[REPORTE_COMPARATIVA_NAVA_SIC_SALDOS]
                @FEC_HABILITACION = :fecha_fin,
                @TC_VENTA = :tc_venta,
                @TC_COMPRA = :tc_compra,
                @COD_EMPR = :cod_empresa'
        );

        $stmt->execute([
            ':fecha_fin'   => $fechaFin,
            ':tc_venta'    => $tcVenta,
            ':tc_compra'   => $tcCompra,
            ':cod_empresa' => $empresaId,
        ]);

        $tablas = [];
        do {
            if ($stmt->columnCount() > 0) {
                $tablas[] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        } while ($stmt->nextRowset());

        return [
            'tabla1' => $tablas[0] ?? [],
            'tabla2' => $tablas[1] ?? [],
        ];
    }
}
