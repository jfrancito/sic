<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

/**
 * Lógica de datos exclusiva de la opción "Reporte de Documentos Venta (NCI / NDI)"
 * (gestion-de-nci-ndi).
 * Migrado de NciNdiController de meta.
 */
trait NciNdiTraits
{
    /**
     * Ejecuta USP_REPORTE_DOCUMENTOS_VENTA para el rango de fechas (Ymd) y empresa.
     */
    private function nn_obtener_reporte(string $fechaInicio, string $fechaFin, string $codEmpresa): array
    {
        $fecInicioSp = str_replace('-', '', $fechaInicio);
        $fecFinSp    = str_replace('-', '', $fechaFin);

        $rows = DB::connection('sqlsrv')->select(
            'SET NOCOUNT ON; SET ARITHABORT ON; EXEC USP_REPORTE_DOCUMENTOS_VENTA @FEC_INI = ?, @FEC_FIN = ?, @COD_EMPR = ?',
            [$fecInicioSp, $fecFinSp, $codEmpresa]
        );

        $columnas = [];
        $datos    = [];

        foreach ($rows as $idx => $item) {
            $arr = (array) $item;
            if ($idx === 0) {
                $columnas = array_keys($arr);
            }
            $fila = [];
            foreach ($arr as $k => $v) {
                $fila[$k] = $v === null ? '' : (is_string($v) ? trim($v) : $v);
            }
            $datos[] = $fila;
        }

        return [
            'columnas' => $columnas,
            'data'     => $datos,
        ];
    }
}
