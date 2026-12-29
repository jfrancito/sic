<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

/**
 * Lógica de negocio y consultas para Gestión de Conciliar Bancas (OSIRIS vs SIC).
 */
trait ConciliarBancasTraits
{
    /**
     * Obtiene las columnas dinámicas y datos conciliados entre V_ASIENTO_SIC y V_OSIRIS_BANCO.
     */
    public function cb_obtener_conciliacion_bancas(): array
    {
        $colsSicRaw = DB::connection('sqlsrv')->select("
            SELECT c.name FROM sys.columns c
            JOIN sys.views v ON c.object_id = v.object_id
            WHERE v.name = 'V_ASIENTO_SIC'
            ORDER BY c.column_id ASC
        ");

        $selectSic = [];
        $colsSic   = [];
        foreach ($colsSicRaw as $c) {
            $selectSic[] = "A.[" . $c->name . "] AS SIC_" . $c->name;
            $colsSic[]   = $c->name;
        }

        $colsOsirisRaw = DB::connection('sqlsrv')->select("
            SELECT c.name FROM sys.columns c
            JOIN sys.views v ON c.object_id = v.object_id
            WHERE v.name = 'V_OSIRIS_BANCO'
            ORDER BY c.column_id ASC
        ");

        $selectOsiris = [];
        $colsOsiris   = [];
        foreach ($colsOsirisRaw as $c) {
            $selectOsiris[] = "E.[" . $c->name . "] AS OSIRIS_" . $c->name;
            $colsOsiris[]   = $c->name;
        }

        if (empty($selectSic) || empty($selectOsiris)) {
            return [
                'data'        => [],
                'cols_sic'    => $colsSic,
                'cols_osiris' => $colsOsiris,
            ];
        }

        $selectClause = implode(', ', $selectSic) . ', ' . implode(', ', $selectOsiris);

        $query = "
            SELECT
                $selectClause,
                CASE
                    WHEN A.TXT_REFERENCIA IS NOT NULL AND E.COD_OPERACION_CAJA IS NOT NULL THEN 'COINCIDE'
                    WHEN A.TXT_REFERENCIA IS NOT NULL AND E.COD_OPERACION_CAJA IS NULL THEN 'SOLO_SIC'
                    WHEN A.TXT_REFERENCIA IS NULL AND E.COD_OPERACION_CAJA IS NOT NULL THEN 'SOLO_OSIRIS'
                    ELSE 'DESCONOCIDO'
                END AS ESTADO_CONCILIACION
            FROM V_ASIENTO_SIC A
            FULL OUTER JOIN V_OSIRIS_BANCO E ON A.TXT_REFERENCIA = E.COD_OPERACION_CAJA
            ORDER BY ESTADO_CONCILIACION ASC, COALESCE(A.TXT_REFERENCIA, E.COD_OPERACION_CAJA) ASC
        ";

        $rows = DB::connection('sqlsrv')->select($query);

        $data = array_map(function ($item) {
            $row      = (array) $item;
            $mismatch = false;
            $tipoDoc  = '';
            $diferencia = 0.0;

            if (isset($item->SIC_TXT_CATEGORIA_TIPO_DOCUMENTO)) {
                $tipoDoc     = strtoupper(trim((string) $item->SIC_TXT_CATEGORIA_TIPO_DOCUMENTO));
                $montoSic    = isset($item->SIC_DEBE) ? (float) $item->SIC_DEBE : 0.0;
                $montoOsiris = 0.0;

                if (strpos($tipoDoc, 'INGRESO') !== false) {
                    $montoOsiris = isset($item->OSIRIS_CAN_INGRESO) ? (float) $item->OSIRIS_CAN_INGRESO : 0.0;
                    if (round($montoSic, 2) !== round($montoOsiris, 2)) {
                        $mismatch = true;
                    }
                } elseif (strpos($tipoDoc, 'EGRESO') !== false) {
                    $montoOsiris = isset($item->OSIRIS_CAN_EGRESO) ? (float) $item->OSIRIS_CAN_EGRESO : 0.0;
                    if (round($montoSic, 2) !== round($montoOsiris, 2)) {
                        $mismatch = true;
                    }
                }
                $diferencia = round($montoSic - $montoOsiris, 2);
            }

            $row['DIF_OBTENIDA'] = $diferencia;
            $row['_MISMATCH']    = $mismatch;
            $row['_TIPO_DOC']    = $tipoDoc;

            return $row;
        }, $rows);

        return [
            'data'        => $data,
            'cols_sic'    => $colsSic,
            'cols_osiris' => $colsOsiris,
        ];
    }
}
