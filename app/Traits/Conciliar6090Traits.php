<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

/**
 * Lógica de negocio y consultas para Gestión de Conciliación 60-90.
 */
trait Conciliar6090Traits
{
    /**
     * Consulta el resumen agrupado desde VW_6090.
     */
    public function c6090_obtener_reporte(): array
    {
        $query = "
            SELECT CTA_6_PR, CTA_9_6_PR, TOTAL_CTA6, ISNULL(TOTAL_CTA9, 0) AS TOTAL_CTA9
            FROM VW_6090
            ORDER BY CTA_6_PR ASC, CTA_9_6_PR ASC
        ";

        return DB::connection('sqlsrv')->select($query);
    }

    /**
     * Agrupa los registros en estructura jerárquica (_children) lista para Tabulator dataTree.
     */
    public function c6090_construir_arbol(array $listaDatos): array
    {
        $agrupado = [];

        foreach ($listaDatos as $item) {
            $cta6 = (string) ($item->CTA_6_PR ?? '');
            $cta9 = (string) ($item->CTA_9_6_PR ?? '');

            if (!isset($agrupado[$cta6])) {
                $agrupado[$cta6] = [
                    'total_cta6' => 0.0,
                    'total_cta9' => 0.0,
                    'detalles'   => [],
                ];
            }

            $agrupado[$cta6]['total_cta6'] += (float) $item->TOTAL_CTA6;
            $agrupado[$cta6]['total_cta9'] += (float) $item->TOTAL_CTA9;

            if (!isset($agrupado[$cta6]['detalles'][$cta9])) {
                $agrupado[$cta6]['detalles'][$cta9] = [
                    'total_cta6' => 0.0,
                    'total_cta9' => 0.0,
                ];
            }

            $agrupado[$cta6]['detalles'][$cta9]['total_cta6'] += (float) $item->TOTAL_CTA6;
            $agrupado[$cta6]['detalles'][$cta9]['total_cta9'] += (float) $item->TOTAL_CTA9;
        }

        $arbol = [];
        foreach ($agrupado as $cta6 => $data) {
            $hijos = [];
            foreach ($data['detalles'] as $cta9 => $det) {
                $t6 = round($det['total_cta6'], 2);
                $t9 = round($det['total_cta9'], 2);
                $hijos[] = [
                    'etiqueta'   => $cta9,
                    'cta6'       => $cta6,
                    'cta9'       => $cta9,
                    'nivel'      => 2,
                    'total_cta6' => $t6,
                    'total_cta9' => $t9,
                    'diferencia' => round($t6 - $t9, 2),
                ];
            }

            $g6 = round($data['total_cta6'], 2);
            $g9 = round($data['total_cta9'], 2);
            $arbol[] = [
                'etiqueta'   => $cta6,
                'cta6'       => $cta6,
                'cta9'       => null,
                'nivel'      => 1,
                'total_cta6' => $g6,
                'total_cta9' => $g9,
                'diferencia' => round($g6 - $g9, 2),
                '_children'  => $hijos,
            ];
        }

        return $arbol;
    }

    /**
     * Obtiene el detalle de registros en VW_6090 para una cuenta 6 (y opcionalmente cuenta 9).
     */
    public function c6090_obtener_detalle(string $cta6, ?string $cta9 = null): array
    {
        $params = [$cta6];
        $where  = 'WHERE CTA_6_PR = ?';

        if ($cta9 !== null && $cta9 !== '') {
            $where   .= ' AND CTA_9_6_PR = ?';
            $params[] = $cta9;
        }

        $query = "SELECT * FROM VW_6090 $where ORDER BY CTA_6_PR, CTA_9_6_PR";

        return DB::connection('sqlsrv')->select($query, $params);
    }
}
