<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

/**
 * Lógica de datos exclusiva de la opción "Reporte de Verificación Compra Venta"
 * (gestion-de-verificacion-compra-venta).
 * Migrado de VerificacionCompraVentaController de meta.
 */
trait VerificacionCompraVentaTraits
{
    /**
     * Consulta los documentos de empresas receptoras entre fecha inicio y fin (Ymd).
     */
    private function vcv_obtener_reporte(string $fechaInicio, string $fechaFin): array
    {
        $fecInicioSp = str_replace('-', '', $fechaInicio);
        $fecFinSp    = str_replace('-', '', $fechaFin);

        $sql = "
            SELECT DISTINCT
                CAT_TIPODOC.NOM_CATEGORIA AS TIPO_DOC,
                EMP_RECP.NRO_DOCUMENTO AS NRO_DOC_EMPRESA,
                EMP_RECP.NOM_EMPR AS NOMBRE_DOC_EMPRESA
            FROM CMP.DOCUMENTO_CTBLE DOC
            LEFT JOIN STD.EMPRESA EMP_RECP ON DOC.COD_EMPR_DOC = EMP_RECP.COD_EMPR
            LEFT JOIN CMP.CATEGORIA CAT_TIPODOC ON EMP_RECP.COD_TIPO_DOCUMENTO = CAT_TIPODOC.COD_CATEGORIA
            WHERE FEC_EMISION BETWEEN ? AND ?
              AND IND_COMPRA_VENTA IN ('V', 'C')
              AND DOC.COD_EMPR IN ('IACHEM0000007086', 'IACHEM0000010394')
              AND DOC.COD_EMPR_DOC <> ''
            ORDER BY EMP_RECP.NOM_EMPR
        ";

        $rows = DB::connection('sqlsrv')->select($sql, [$fecInicioSp, $fecFinSp]);

        $datos = [];
        foreach ($rows as $item) {
            $datos[] = [
                'TIPO_DOC'           => $item->TIPO_DOC === null ? '' : trim((string) $item->TIPO_DOC),
                'NRO_DOC_EMPRESA'    => $item->NRO_DOC_EMPRESA === null ? '' : trim((string) $item->NRO_DOC_EMPRESA),
                'NOMBRE_DOC_EMPRESA' => $item->NOMBRE_DOC_EMPRESA === null ? '' : trim((string) $item->NOMBRE_DOC_EMPRESA),
            ];
        }

        return $datos;
    }
}
