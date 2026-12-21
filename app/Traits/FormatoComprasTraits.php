<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Lógica de datos exclusiva de la opción "Registro Compras" (Formato Compras)
 * (gestion-asiento-formato-compras).
 * Migrado de ComprasTraits::obtener_tabla_formato_compras de proyecto/meta.
 */
trait FormatoComprasTraits
{
    /**
     * Ejecuta el SP WEB.LISTAR_FORMATO_ASIENTOS_COMPRAS para el indicador indicado ('E', 'NE', 'PM'),
     * agrega el correlativo ID (1..N) y normaliza tipos numéricos y cadenas.
     */
    private function fc_obtener_tabla_formato_compras(
        string $fechaInicio,
        string $fechaFin,
        string $codEmpresa,
        string $indReporte = 'E'
    ): array {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.LISTAR_FORMATO_ASIENTOS_COMPRAS
                @FECHA_INICIO = ?,
                @FECHA_FIN = ?,
                @COD_EMPRESA = ?,
                @IND_REPORTE = ?'
        );

        $stmt->bindParam(1, $fechaInicio, PDO::PARAM_STR);
        $stmt->bindParam(2, $fechaFin, PDO::PARAM_STR);
        $stmt->bindParam(3, $codEmpresa, PDO::PARAM_STR);
        $stmt->bindParam(4, $indReporte, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $camposNumericos = [
            'BASE_IMPONIBLE_IGV_EXPORTACION',
            'IGV_EXPORTACION',
            'BASE_IMPONIBLE_18',
            'BASE_IMPONIBLE_10',
            'IGV',
            'NACIONALES',
            'IMPORTADAS',
            'OTROS_CARGOS',
            'TOTAL',
            'TIPO_CAMBIO',
        ];
        $numSet = array_flip($camposNumericos);

        $limpio = [];
        foreach ($rows as $index => $r) {
            $fila = ['ID' => $index + 1];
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
