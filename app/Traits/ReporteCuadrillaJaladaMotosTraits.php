<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

/**
 * Lógica de datos exclusiva de la opción "Cuadrilla Varios y Jalada de Motos"
 * (gestion-de-le-cuadrilla-jalada-motos).
 * Ejecuta el procedimiento almacenado WEB.REPORTE_CUADRILLA_JALADA_MOTOS.
 */
trait ReporteCuadrillaJaladaMotosTraits
{
    /**
     * Ejecuta el SP WEB.REPORTE_CUADRILLA_JALADA_MOTOS para la empresa y rango de fechas (Y-m-d),
     * normalizando fechas e importes para Tabulator y Excel.
     */
    private function cjm_ejecutar_reporte(string $codEmpresa, string $fechaInicio, string $fechaFin): array
    {
        $fecInicioSp = str_replace('-', '', trim($fechaInicio));
        $fecFinSp    = str_replace('-', '', trim($fechaFin));

        $rows = DB::connection('sqlsrv')->select(
            'SET NOCOUNT ON; EXEC WEB.REPORTE_CUADRILLA_JALADA_MOTOS @COD_EMPR = ?, @FEC_INICIO = ?, @FEC_FIN = ?',
            [$codEmpresa, $fecInicioSp, $fecFinSp]
        );

        $resultado = [];
        foreach ($rows as $item) {
            $fechaRaw = $item->FECHA_DOC ?? null;
            $fechaFmt = '';
            if ($fechaRaw) {
                $ts = strtotime((string) $fechaRaw);
                $fechaFmt = $ts ? date('d-m-Y', $ts) : trim((string) $fechaRaw);
            }

            $resultado[] = [
                'EMPRESA'    => trim((string) ($item->EMPRESA ?? '')),
                'CENTRO'     => trim((string) ($item->CENTRO ?? '')),
                'GRUPO'      => trim((string) ($item->GRUPO ?? '')),
                'FECHA_DOC'  => $fechaFmt,
                'CODIGO_DOC' => trim((string) ($item->CODIGO_DOC ?? '')),
                'NRO_DOC'    => trim((string) ($item->NRO_DOC ?? '')),
                'ESTADO'     => trim((string) ($item->ESTADO ?? '')),
                'PROVEEDOR'  => trim((string) ($item->PROVEEDOR ?? '')),
                'SERVICIO'   => trim((string) ($item->SERVICIO ?? '')),
                'IMPORTE'    => round((float) ($item->IMPORTE ?? 0), 2),
                'USUARIO'    => trim((string) ($item->USUARIO ?? '')),
                'GLOSA'      => trim((string) ($item->GLOSA ?? '')),
            ];
        }

        return $resultado;
    }
}
