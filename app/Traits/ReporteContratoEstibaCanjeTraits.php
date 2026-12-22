<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

/**
 * Lógica de datos exclusiva de la opción "Reporte Contratos Estibas Sin Canje"
 * (gestion-de-contrato-estiba-canje).
 * Migrado de ReporteContratoEstibaCanjeController de meta.
 */
trait ReporteContratoEstibaCanjeTraits
{
    /**
     * Ejecuta WEB.REPORTE_CONTRATOS_ESTIBAS_SIN_CANJE para la empresa y rango de fechas (Ymd).
     */
    private function rce_obtener_reporte(string $codEmpresa, string $fechaInicio, string $fechaFin): array
    {
        DB::connection('sqlsrv')->statement('SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED');

        $fecInicioSp = str_replace('-', '', $fechaInicio);
        $fecFinSp    = str_replace('-', '', $fechaFin);

        $rows = DB::connection('sqlsrv')->select(
            'SET NOCOUNT ON; EXEC WEB.REPORTE_CONTRATOS_ESTIBAS_SIN_CANJE @COD_EMPR = ?, @FEC_INICIO = ?, @FEC_FIN = ?',
            [$codEmpresa, $fecInicioSp, $fecFinSp]
        );

        $datos = [];
        foreach ($rows as $item) {
            $fechaRaw = $item->FECHA ?? '';
            $fechaFmt = $fechaRaw !== '' ? date('d-m-Y', strtotime((string) $fechaRaw)) : '';

            $datos[] = [
                'NOM_CORTO'    => $item->NOM_CORTO === null ? '' : trim((string) $item->NOM_CORTO),
                'CENTRO'       => $item->CENTRO === null ? '' : trim((string) $item->CENTRO),
                'GRUPO'        => $item->GRUPO === null ? '' : trim((string) $item->GRUPO),
                'FECHA'        => $fechaFmt,
                'CODIGO'       => $item->CODIGO === null ? '' : trim((string) $item->CODIGO),
                'NRO_DOC'      => $item->NRO_DOC === null ? '' : trim((string) $item->NRO_DOC),
                'ESTADO'       => $item->ESTADO === null ? '' : trim((string) $item->ESTADO),
                'PROVEEDOR'    => $item->PROVEEDOR === null ? '' : trim((string) $item->PROVEEDOR),
                'SERVICIO'     => $item->SERVICIO === null ? '' : trim((string) $item->SERVICIO),
                'IMPORTE'      => $item->IMPORTE === null ? 0.0 : round((float) $item->IMPORTE, 4),
                'USUARIO'      => $item->USUARIO === null ? '' : trim((string) $item->USUARIO),
                'GLOSA'        => $item->GLOSA === null ? '' : trim((string) $item->GLOSA),
                'IND_MERGE'    => $item->IND_MERGE === null ? '' : trim((string) $item->IND_MERGE),
                'ESTADO_MERGE' => $item->ESTADO_MERGE === null ? '' : trim((string) $item->ESTADO_MERGE),
            ];
        }

        return $datos;
    }
}
