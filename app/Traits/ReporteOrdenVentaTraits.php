<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Lógica de datos exclusiva de la opción "Reporte Orden de Venta"
 * (gestion-reporte-orden-ventas).
 * Migrado de ReporteVentaTraits::obtener_tabla_orden_ventas de meta.
 */
trait ReporteOrdenVentaTraits
{
    /**
     * Ejecuta WEB.REPORTE_DIV_CON_SIN_CPE para el indicador indicado ('PA', 'PB' o 'R')
     * y limpia espacios/nulos respetando tipos numéricos.
     */
    private function rov_obtener_tabla(string $fechaInicio, string $fechaFin, string $codEmpresa, string $indReporte): array
    {
        $codCentro = '';
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.REPORTE_DIV_CON_SIN_CPE
                @CODEMPRESA = ?,
                @FECHAINI = ?,
                @FECHAFIN = ?,
                @CODCENTRO = ?,
                @IND_REPORTE = ?'
        );
        $stmt->bindParam(1, $codEmpresa, PDO::PARAM_STR);
        $stmt->bindParam(2, $fechaInicio, PDO::PARAM_STR);
        $stmt->bindParam(3, $fechaFin, PDO::PARAM_STR);
        $stmt->bindParam(4, $codCentro, PDO::PARAM_STR);
        $stmt->bindParam(5, $indReporte, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $camposNumericos = [
            'IMPORTE_DIV', 'IMPORTE_NCI', 'IMPORTE_CPE', 'SALDO_DIV_SIN_CPE',
            'IMPORTE_COBRADO', 'IMPORTE_POR_COBRAR', 'BASE_IMPONIBLE', 'IGV',
            'TOTAL', 'TOTAL_FB', 'CANTIDAD', 'CANTIDAD_ATENDIDA', 'POR_ATENDER',
        ];
        $numSet = array_flip($camposNumericos);

        $limpio = [];
        foreach ($rows as $r) {
            if (trim((string) ($r['NRO_OV'] ?? '')) === 'IICHVR0000060873') {
                continue;
            }
            $fila = [];
            foreach ($r as $k => $v) {
                if (isset($numSet[$k])) {
                    $fila[$k] = ($v === null || $v === '') ? 0.0 : round((float) $v, 4);
                } else {
                    $fila[$k] = $v === null ? '' : trim((string) $v);
                }
            }
            $limpio[] = $fila;
        }

        return $limpio;
    }
}
