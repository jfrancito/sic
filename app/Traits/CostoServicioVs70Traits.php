<?php

namespace App\Traits;

use DateTime;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * CostoServicioVs70Traits
 * Lógica y consultas SQL Server de la opción gestion-costo-servicio-vs-70
 * (migrada desde CostoServicioVs70Controller de meta).
 */
trait CostoServicioVs70Traits
{
    /** Ejecuta WEB.CONSULTAR_BALANCE_GENERAL_PRUEBA y filtra por nivel (paridad exacta con meta). */
    private function cs70_generar_balance_general(string $codAnio, string $codEmpresa, int $mesIni, int $mesFin, string $envio = 'D', int $nivel = 6): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON;EXEC WEB.CONSULTAR_BALANCE_GENERAL_PRUEBA @COD_ANIO = ?, @COD_EMPRESA = ?, @COD_PERIODO_INI = ?, @COD_PERIODO_FIN = ?, @ENVIO = ?'
        );
        $stmt->bindValue(1, $codAnio, PDO::PARAM_STR);
        $stmt->bindValue(2, $codEmpresa, PDO::PARAM_STR);
        $stmt->bindValue(3, (string) $mesIni, PDO::PARAM_STR);
        $stmt->bindValue(4, (string) $mesFin, PDO::PARAM_STR);
        $stmt->bindValue(5, $envio, PDO::PARAM_STR);
        $stmt->execute();

        $data = $stmt->fetchAll(PDO::FETCH_NUM);

        if ($envio === 'F' || $nivel === 1) {
            return $data;
        }

        $lista = [];
        foreach ($data as $row) {
            if (strlen(trim((string) ($row[0] ?? ''))) === $nivel) {
                $lista[] = $row;
            }
        }

        return $lista;
    }

    /**
     * Calcula el reporte completo Costo Servicio vs 70 (centralizado para Tabulator y Excel).
     */
    public function cs70_obtener_reporte(string $empresaId, string $fechainicio, string $fechafin): array
    {
        $dateIni = DateTime::createFromFormat('Y-m-d', $fechainicio) ?: new DateTime($fechainicio);
        $dateFin = DateTime::createFromFormat('Y-m-d', $fechafin) ?: new DateTime($fechafin);

        $anio   = $dateIni->format('Y');
        $mesIni = (int) $dateIni->format('m');
        $mesFin = (int) $dateFin->format('m');

        // 1. Balance general detallado nivel 6
        $balanceDetalle = $this->cs70_generar_balance_general($anio, $empresaId, $mesIni, $mesFin, 'D', 6);

        // 2. Servicios Facturación por cuenta y sede
        $servData = DB::connection('sqlsrv')->select("
            SELECT NRO_CUENTA, SEDE, SUM(TOTAL_FACTURA) AS total_factura, SUM(MONTO) AS total_monto
            FROM dbo.ServiciosFacturacion (NOLOCK)
            WHERE COD_EMPR = ?
              AND ANIO = ?
              AND MES BETWEEN ? AND ?
            GROUP BY NRO_CUENTA, SEDE
        ", [$empresaId, $anio, $mesIni, $mesFin]);

        $servMap = [];
        foreach ($servData as $row) {
            $cta = trim((string) ($row->NRO_CUENTA ?? ''));
            if ($cta === '') {
                continue;
            }
            if (!isset($servMap[$cta])) {
                $servMap[$cta] = [
                    'total_factura' => 0.0,
                    'total_monto'   => 0.0,
                    'sedes'         => [],
                ];
            }
            $servMap[$cta]['total_factura'] += (float) ($row->total_factura ?? 0);
            $servMap[$cta]['total_monto']   += (float) ($row->total_monto ?? 0);
            if (!empty($row->SEDE) && !in_array($row->SEDE, $servMap[$cta]['sedes'], true)) {
                $servMap[$cta]['sedes'][] = $row->SEDE;
            }
        }

        // 3. Filtrar cuentas que inicien con '70' y contengan 'servicio' en el nombre
        $filas   = [];
        $totales = [
            'sumas_debe'        => 0.0,
            'sumas_haber'       => 0.0,
            'servicio_asignado' => 0.0,
            'costo_servicio'    => 0.0,
        ];

        foreach ($balanceDetalle as $det) {
            $nroCuenta    = trim((string) ($det[0] ?? ''));
            $nombreCuenta = trim((string) ($det[1] ?? ''));

            if (!str_starts_with($nroCuenta, '70') || stripos($nombreCuenta, 'servicio') === false) {
                continue;
            }

            $sumasDebe        = round((float) ($det[4] ?? 0.0), 4);
            $sumasHaber       = round((float) ($det[5] ?? 0.0), 4);
            $servicioAsignado = round((float) ($servMap[$nroCuenta]['total_factura'] ?? 0.0), 4);
            $costoServicio    = round((float) ($servMap[$nroCuenta]['total_monto'] ?? 0.0), 4);
            $centroSede       = isset($servMap[$nroCuenta]) ? implode(', ', $servMap[$nroCuenta]['sedes']) : '';

            $filas[] = [
                'nro_cuenta'        => $nroCuenta,
                'nombre'            => $nombreCuenta,
                'sumas_debe'        => $sumasDebe,
                'sumas_haber'       => $sumasHaber,
                'servicio_asignado' => $servicioAsignado,
                'costo_servicio'    => $costoServicio,
                'sedes'             => $centroSede,
            ];

            $totales['sumas_debe']        += $sumasDebe;
            $totales['sumas_haber']       += $sumasHaber;
            $totales['servicio_asignado'] += $servicioAsignado;
            $totales['costo_servicio']    += $costoServicio;
        }

        foreach ($totales as $k => $v) {
            $totales[$k] = round($v, 4);
        }

        return [
            'filas'       => $filas,
            'totales'     => $totales,
            'fechainicio' => $fechainicio,
            'fechafin'    => $fechafin,
        ];
    }
}
