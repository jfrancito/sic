<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

/**
 * Lógica de datos exclusiva de la opción "Reporte de Compras Sin CPE"
 * (gestion-de-compras-sin-cpe).
 * Migrado de ComprasSinCpeController de meta.
 */
trait ComprasSinCpeTraits
{
    /**
     * Consulta los documentos de compras sin CPE con saldo capital > 0 para la empresa en sesión.
     */
    private function csc_obtener_reporte(string $codEmpresa): array
    {
        $sql = "
            SELECT
                EMP.NOM_EMPR,
                CEN.NOM_CENTRO,
                DOC.COD_DOCUMENTO_CTBLE,
                DOC.NRO_SERIE,
                DOC.NRO_DOC,
                DOC.TXT_CATEGORIA_TIPO_DOC AS TIPO_DOC,
                DOC.TXT_EMPR_EMISOR AS EMPR_EMISOR,
                DOC.FEC_EMISION,
                DOC.TXT_CATEGORIA_MONEDA AS MONEDA,
                DOC.CAN_TOTAL,
                SALDO.CAN_SALDO_CAPITAL,
                USU.NOM_TRABAJADOR AS REGISTRADOR_POR
            FROM CMP.DOCUMENTO_CTBLE DOC
            LEFT JOIN STD.EMPRESA EMP ON DOC.COD_EMPR = EMP.COD_EMPR
            LEFT JOIN ALM.CENTRO CEN ON DOC.COD_CENTRO = CEN.COD_CENTRO
            LEFT JOIN SGD.USUARIO USU ON DOC.COD_USUARIO_CREA_AUD = USU.COD_USUARIO
            LEFT JOIN (
                SELECT
                    HB.COD_DOCUMENTO_CTBLE,
                    SUM(
                        CASE
                            WHEN CO.COD_CATEGORIA_MONEDA = 'MON0000000000001'
                                THEN HB.CAN_IMPORTE - ISNULL(HPK.PAGO, 0)
                            ELSE
                                HB.CAN_IMPORTE_ME - ISNULL(HPK.PAGO, 0)
                        END
                    ) AS CAN_SALDO_CAPITAL
                FROM CMP.HABILITACION HB (NOLOCK)
                INNER JOIN CMP.CONTRATO CO (NOLOCK)
                    ON HB.COD_CONTRATO = CO.COD_CONTRATO
                LEFT JOIN (
                    SELECT
                        COD_CONTRATO_ASOC,
                        COD_CULTIVO_ASOC,
                        COD_HABILITACION_ASOC,
                        SUM(CAN_PAGO) AS PAGO
                    FROM CMP.HABILITACION_PAGO (NOLOCK)
                    WHERE COD_ESTADO = 1
                      AND FEC_PAGO <= GETDATE()
                      AND COD_CATEGORIA_TIPO_PAGO IN ('TPH0000000000001', 'TPH0000000000003')
                    GROUP BY COD_CONTRATO_ASOC, COD_CULTIVO_ASOC, COD_HABILITACION_ASOC
                ) HPK
                    ON HPK.COD_CONTRATO_ASOC = HB.COD_CONTRATO
                   AND HPK.COD_CULTIVO_ASOC = HB.COD_CULTIVO
                   AND HPK.COD_HABILITACION_ASOC = HB.COD_HABILITACION
                WHERE HB.COD_ESTADO = 1
                  AND HB.IND_MATERIAL_SERVICIO = 'S'
                  AND HB.IND_AUTORIZACION = 0
                GROUP BY HB.COD_DOCUMENTO_CTBLE
            ) SALDO
                ON DOC.COD_DOCUMENTO_CTBLE = SALDO.COD_DOCUMENTO_CTBLE
            WHERE COD_CATEGORIA_TIPO_DOC IN ('TDO0000000000092', 'TDO0000000000068', 'TDO0000000000069')
              AND DOC.COD_EMPR = ?
              AND SALDO.CAN_SALDO_CAPITAL > 0
        ";

        $rows = DB::connection('sqlsrv')->select($sql, [$codEmpresa]);

        $datos = [];
        foreach ($rows as $item) {
            $datos[] = [
                'NOM_EMPR'            => $item->NOM_EMPR === null ? '' : trim((string) $item->NOM_EMPR),
                'NOM_CENTRO'          => $item->NOM_CENTRO === null ? '' : trim((string) $item->NOM_CENTRO),
                'COD_DOCUMENTO_CTBLE' => $item->COD_DOCUMENTO_CTBLE === null ? '' : trim((string) $item->COD_DOCUMENTO_CTBLE),
                'NRO_SERIE'           => $item->NRO_SERIE === null ? '' : trim((string) $item->NRO_SERIE),
                'NRO_DOC'             => $item->NRO_DOC === null ? '' : trim((string) $item->NRO_DOC),
                'TIPO_DOC'            => $item->TIPO_DOC === null ? '' : trim((string) $item->TIPO_DOC),
                'EMPR_EMISOR'         => $item->EMPR_EMISOR === null ? '' : trim((string) $item->EMPR_EMISOR),
                'FEC_EMISION'         => $item->FEC_EMISION === null ? '' : trim((string) $item->FEC_EMISION),
                'MONEDA'              => $item->MONEDA === null ? '' : trim((string) $item->MONEDA),
                'CAN_TOTAL'           => $item->CAN_TOTAL === null ? 0.0 : round((float) $item->CAN_TOTAL, 4),
                'CAN_SALDO_CAPITAL'   => $item->CAN_SALDO_CAPITAL === null ? 0.0 : round((float) $item->CAN_SALDO_CAPITAL, 4),
                'REGISTRADOR_POR'     => $item->REGISTRADOR_POR === null ? '' : trim((string) $item->REGISTRADOR_POR),
            ];
        }

        return $datos;
    }
}
