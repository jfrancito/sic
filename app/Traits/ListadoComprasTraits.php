<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

/**
 * Consultas optimizadas para Listado de Compras.
 */
trait ListadoComprasTraits
{
    /**
     * Obtiene el listado de compras (TAS0000000000004) equivalente a WEB.OBTENER_ASIENTOS_DIARIO
     * evitando la subconsulta correlacionada N+1 y el JOIN innecesario a asientomovimientos.
     */
    public function lc_obtener_compras(string $empresaId, string $periodoId, string $codEstado, ?string $serie = null, ?string $documento = null): array
    {
        $tipoAsientoId = 'TAS0000000000004';
        $serieParam    = ($serie !== null && $serie !== '') ? $serie : null;
        $docParam      = ($documento !== null && $documento !== '') ? $documento : null;

        $sql = "
            WITH Refs AS (
                SELECT
                    NRO_SERIE_REF,
                    NRO_DOC_REF,
                    COD_EMPR,
                    COD_CENTRO,
                    MIN(LTRIM(RTRIM(TXT_CATEGORIA_TIPO_DOCUMENTO)) + '/' + NRO_SERIE + ' - ' + NRO_DOC) AS REF_DOC
                FROM WEB.asientos WITH (NOLOCK)
                WHERE COD_EMPR = ?
                  AND COD_ESTADO = 1
                  AND NRO_SERIE_REF IS NOT NULL AND NRO_SERIE_REF <> ''
                  AND NRO_DOC_REF IS NOT NULL AND NRO_DOC_REF <> ''
                GROUP BY NRO_SERIE_REF, NRO_DOC_REF, COD_EMPR, COD_CENTRO
            )
            SELECT
                AST.TXT_CATEGORIA_TIPO_ASIENTO,
                CONVERT(VARCHAR, AST.FEC_ASIENTO, 103) AS FEC_ASIENTO,
                AST.NRO_ASIENTO,
                IIF(AST.TXT_CATEGORIA_TIPO_DOCUMENTO IS NOT NULL AND AST.TXT_CATEGORIA_TIPO_DOCUMENTO <> '',
                    LTRIM(RTRIM(AST.TXT_CATEGORIA_TIPO_DOCUMENTO)) + '/' + AST.NRO_SERIE + ' - ' + AST.NRO_DOC,
                    AST.TXT_CATEGORIA_TIPO_ASIENTO + '/' + AST.NRO_ASIENTO) AS DOCUMENTO,
                AST.COD_ASIENTO,
                AST.TXT_EMPR_CLI,
                IIF(AST.TXT_CATEGORIA_TIPO_DOCUMENTO_REF IS NOT NULL AND AST.TXT_CATEGORIA_TIPO_DOCUMENTO_REF <> '',
                    LTRIM(RTRIM(AST.TXT_CATEGORIA_TIPO_DOCUMENTO_REF)) + '/' + AST.NRO_SERIE_REF + ' - ' + AST.NRO_DOC_REF,
                    AST.TXT_CATEGORIA_TIPO_ASIENTO + '/' + AST.NRO_ASIENTO) AS NRO_REFERENCIA,
                IIF(AST.TXT_CATEGORIA_TIPO_DOCUMENTO IN ('FACTURA', 'BOLETA'), COALESCE(R.REF_DOC, '-'), '-') AS REF_FACTURA,
                '' AS NRO_DUA,
                '' AS FEC_PAGO,
                AST.IND_ANULADO,
                AST.IND_EXTORNO
            FROM WEB.asientos AS AST WITH (NOLOCK)
            LEFT JOIN Refs AS R
                ON R.NRO_SERIE_REF = AST.NRO_SERIE
               AND R.NRO_DOC_REF = AST.NRO_DOC
               AND R.COD_EMPR = AST.COD_EMPR
               AND R.COD_CENTRO = AST.COD_CENTRO
            WHERE AST.COD_ESTADO = 1
              AND AST.COD_EMPR = ?
              AND AST.COD_CATEGORIA_TIPO_ASIENTO = ?
              AND AST.COD_PERIODO = ?
              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = ?
        ";

        $bindings = [
            $empresaId,
            $empresaId,
            $tipoAsientoId,
            $periodoId,
            $codEstado,
        ];

        if ($serieParam !== null) {
            $sql .= ' AND AST.NRO_SERIE = ?';
            $bindings[] = $serieParam;
        }

        if ($docParam !== null) {
            $sql .= ' AND AST.NRO_DOC LIKE ?';
            $bindings[] = '%' . $docParam . '%';
        }

        $rows = DB::connection('sqlsrv')->select($sql, $bindings);

        return array_map(fn ($row) => (array) $row, $rows);
    }
}
