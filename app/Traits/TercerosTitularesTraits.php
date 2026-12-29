<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

/**
 * Lógica de datos exclusiva de la opción "Reporte de Documentos Compra/Venta Terceros Titulares"
 * (gestion-de-terceros-titulares).
 * Migrado de TercerosTitularesController de meta.
 */
trait TercerosTitularesTraits
{
    /**
     * Ejecuta USP_REPORTE_DOCUMENTOS_COMPRA_VENTA para el rango de fechas (Ymd)
     * y devuelve columnas en orden exacto + filas limpias.
     */
    private function tt_obtener_reporte(string $fechaInicio, string $fechaFin): array
    {
        $fecInicioSp = str_replace('-', '', $fechaInicio);
        $fecFinSp    = str_replace('-', '', $fechaFin);

        $rows = DB::connection('sqlsrv')->select(
            'SET NOCOUNT ON; SET ARITHABORT ON; EXEC USP_REPORTE_DOCUMENTOS_COMPRA_VENTA ?, ?',
            [$fecInicioSp, $fecFinSp]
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
