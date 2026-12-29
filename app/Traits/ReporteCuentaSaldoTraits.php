<?php

namespace App\Traits;

use App\Models\TipoCambio;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Lógica de datos exclusiva de la opción "Cuentas por Cobrar / Pagar - Saldos"
 * (gestion-saldos-cobrar-pagar).
 * Migrado de CuentaSaldosTraits y ReporteCuentaSaldoController de meta.
 */
trait ReporteCuentaSaldoTraits
{
    /**
     * Combo de tipos de cuenta (C = Por Cobrar, P = Por Pagar) según contratos de la empresa.
     */
    private function rcs_combo_tipo_contrato(string $codEmpresa): array
    {
        $rows = DB::connection('sqlsrv')->table('CMP.CONTRATO')
            ->join('CMP.CATEGORIA', 'CMP.CONTRATO.COD_CATEGORIA_TIPO_CONTRATO', '=', 'CMP.CATEGORIA.COD_CATEGORIA')
            ->where('CMP.CONTRATO.COD_EMPR', '=', $codEmpresa)
            ->where('CMP.CONTRATO.COD_CATEGORIA_ESTADO_CONTRATO', '<>', 'ECO0000000000005')
            ->where('CMP.CONTRATO.COD_ESTADO', '=', 1)
            ->selectRaw("DISTINCT
                CMP.CATEGORIA.TXT_TIPO_REFERENCIA AS COD_TIPO_CUENTA,
                CASE
                    WHEN CMP.CATEGORIA.TXT_TIPO_REFERENCIA = 'P' THEN 'CUENTA POR PAGAR - PROVEEDOR'
                    WHEN CMP.CATEGORIA.TXT_TIPO_REFERENCIA = 'C' THEN 'CUENTA POR COBRAR - CLIENTE'
                    ELSE 'NO DEFINIDO - ' + CMP.CATEGORIA.TXT_TIPO_REFERENCIA
                END AS NOM_TIPO_CUENTA")
            ->get();

        $array = [];
        foreach ($rows as $r) {
            $array[trim((string) $r->COD_TIPO_CUENTA)] = trim((string) $r->NOM_TIPO_CUENTA);
        }

        return ['' => 'SELECCIONE OPCION'] + $array;
    }

    /**
     * Combo de centros activos (ALM.CENTRO).
     */
    private function rcs_combo_centro(): array
    {
        $rows = DB::connection('sqlsrv')->table('ALM.CENTRO')
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('NOM_CENTRO', 'asc')
            ->get(['COD_CENTRO', 'NOM_CENTRO']);

        $array = [];
        foreach ($rows as $r) {
            $array[trim((string) $r->COD_CENTRO)] = trim((string) $r->NOM_CENTRO);
        }

        return ['' => 'SELECCIONE OPCION'] + $array;
    }

    /**
     * Obtiene el tipo de cambio para una fecha (formato Ymd para SQL Server).
     * Si no existe para esa fecha exacta, devuelve el último activo.
     */
    private function rcs_obtener_tipo_cambio(string $fecha): array
    {
        $fechaSql = Carbon::parse($fecha)->format('Ymd');

        $tipo = TipoCambio::where('FEC_CAMBIO', '=', $fechaSql)->first();
        if (empty($tipo)) {
            $tipo = TipoCambio::where('COD_ESTADO', 1)->orderBy('FEC_CAMBIO', 'DESC')->first();
        }

        return [
            'FEC_CAMBIO' => $tipo ? trim((string) $tipo->FEC_CAMBIO) : '',
            'CAN_VENTA'  => $tipo ? (float) $tipo->CAN_VENTA : 0.0,
            'CAN_COMPRA' => $tipo ? (float) $tipo->CAN_COMPRA : 0.0,
        ];
    }

    /**
     * Ejecuta RPS.REPORTE_CUENTAS_COBRAR_PAGAR_CONTABILIDAD y divide los resultados
     * en las 4 pestañas exactas de meta: CxC Terceros, CxC Relacionadas, CxP Terceros, CxP Relacionadas.
     */
    private function rcs_generar_reporte(
        string $codEmpresa,
        string $fechaHabilitacion,
        string $tcVenta,
        string $tcCompra,
        string $codCentro,
        string $tipoCuenta,
        bool $forzar = false
    ): array {
        $fecSql = str_replace('-', '', $fechaHabilitacion);

        // Si pide solo 'C' o 'P' y ya existe en caché la consulta general (''), reutilizamos sin re-ejecutar el SP
        $cacheKeyTodos = 'rcs_saldos_' . md5($codEmpresa . '|' . $fecSql . '|' . $tcVenta . '|' . $tcCompra . '|' . $codCentro . '|');
        $cacheKey      = 'rcs_saldos_' . md5($codEmpresa . '|' . $fecSql . '|' . $tcVenta . '|' . $tcCompra . '|' . $codCentro . '|' . $tipoCuenta);

        if (!$forzar && $tipoCuenta !== '' && Cache::has($cacheKeyTodos)) {
            $cachedAll = Cache::get($cacheKeyTodos);
            return [
                'cxc_terceros'     => $tipoCuenta === 'C' ? ($cachedAll['cxc_terceros'] ?? []) : [],
                'cxc_relacionadas' => $tipoCuenta === 'C' ? ($cachedAll['cxc_relacionadas'] ?? []) : [],
                'cxp_terceros'     => $tipoCuenta === 'P' ? ($cachedAll['cxp_terceros'] ?? []) : [],
                'cxp_relacionadas' => $tipoCuenta === 'P' ? ($cachedAll['cxp_relacionadas'] ?? []) : [],
            ];
        }

        if ($forzar) {
            Cache::forget($cacheKey);
            if ($tipoCuenta === '') {
                Cache::forget($cacheKeyTodos);
            }
        }

        return Cache::remember($cacheKey, now()->addMinutes(30), function () use ($codEmpresa, $fecSql, $tcVenta, $tcCompra, $codCentro, $tipoCuenta) {
            $lock = Cache::lock('lock_rps_tbl_general_485', 300);

            return $lock->block(180, function () use ($codEmpresa, $fecSql, $tcVenta, $tcCompra, $codCentro, $tipoCuenta) {
                DB::connection('sqlsrv')->statement('SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED');

                try {
                    DB::connection('sqlsrv')->statement("IF OBJECT_ID('tempdb..##TBL_GENERAL') IS NOT NULL DROP TABLE ##TBL_GENERAL;");
                } catch (\Throwable $ex) {
                    // Silenciar si no existe o está en limpieza
                }

                $responsable  = '';
                $tipoContrato = '';

                $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
                    'SET NOCOUNT ON; EXEC RPS.REPORTE_CUENTAS_COBRAR_PAGAR_CONTABILIDAD
                        @FEC_HABILITACION = ?,
                        @TC_VENTA = ?,
                        @TC_COMPRA = ?,
                        @COD_EMPR = ?,
                        @COD_CENTRO = ?,
                        @COD_RESPONSABLE = ?,
                        @COD_TIPO_CONTRATO = ?,
                        @COD_TIPO_COBRAR_PAGAR = ?'
                );
                $stmt->bindParam(1, $fecSql, PDO::PARAM_STR);
                $stmt->bindParam(2, $tcVenta, PDO::PARAM_STR);
                $stmt->bindParam(3, $tcCompra, PDO::PARAM_STR);
                $stmt->bindParam(4, $codEmpresa, PDO::PARAM_STR);
                $stmt->bindParam(5, $codCentro, PDO::PARAM_STR);
                $stmt->bindParam(6, $responsable, PDO::PARAM_STR);
                $stmt->bindParam(7, $tipoContrato, PDO::PARAM_STR);
                $stmt->bindParam(8, $tipoCuenta, PDO::PARAM_STR);
                $stmt->execute();

                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

                try {
                    DB::connection('sqlsrv')->statement("IF OBJECT_ID('tempdb..##TBL_GENERAL') IS NOT NULL DROP TABLE ##TBL_GENERAL;");
                } catch (\Throwable $ex) {
                    // Silenciar
                }

                $cxcTerceros     = [];
                $cxcRelacionadas = [];
                $cxpTerceros     = [];
                $cxpRelacionadas = [];

                foreach ($rows as $item) {
                    $nroContrato = trim((string) ($item['NRO_CONTRATO'] ?? ''));
                    $contratoFmt = $nroContrato !== ''
                        ? substr($nroContrato, 0, 6) . '-' . (int) substr($nroContrato, 6, 16)
                        : '';

                    $tc           = (float) ($item['Tcambio'] ?? 0);
                    $totDoc       = (float) ($item['TOT_DOC'] ?? 0);
                    $capSaldo     = (float) ($item['CAN_CAPITAL_SALDO'] ?? 0);
                    $capSaldoMe   = (float) ($item['CAN_CAPITAL_SALDO_ME'] ?? 0);
                    $interesSaldo = (float) ($item['CAN_INTERES_SALDO'] ?? 0);
                    $codMoneda    = trim((string) ($item['COD_MONEDA'] ?? ''));
                    $esSoles      = ($codMoneda === 'MON0000000000001');

                    $saldoMnWeb   = round($capSaldo + $interesSaldo, 2);
                    $saldoMeWeb   = round($capSaldoMe + $interesSaldo, 2);

                    $excelSaldoMn = $esSoles ? round($capSaldo, 2) : 0.0;
                    $excelSaldoMe = !$esSoles ? round($capSaldoMe, 2) : 0.0;
                    $excelInteres = round($interesSaldo, 2);
                    $excelTotal   = $esSoles
                        ? round($capSaldo + $interesSaldo, 2)
                        : round(($capSaldoMe * $tc) + $interesSaldo, 2);

                    $fecDocRaw = trim((string) ($item['FecDocumento'] ?? ''));
                    if ($fecDocRaw === '') {
                        $fecDocYmd = '';
                    } elseif (strlen($fecDocRaw) >= 10 && $fecDocRaw[4] === '-' && $fecDocRaw[7] === '-') {
                        $fecDocYmd = substr($fecDocRaw, 0, 10);
                    } else {
                        $ts = strtotime($fecDocRaw);
                        $fecDocYmd = $ts !== false ? date('Y-m-d', $ts) : $fecDocRaw;
                    }

                    $fila = [
                        'NOM_CLIENTE'       => trim((string) ($item['NOM_CLIENTE'] ?? '')),
                        'CONTRATO'          => $contratoFmt,
                        'Centro'            => trim((string) ($item['Centro'] ?? '')),
                        'Tcambio'           => round($tc, 4),
                        'FecDocumento_Emis' => trim((string) ($item['FecDocumento_Emis'] ?? '')),
                        'FecDocumento'      => $fecDocYmd,
                        'TipoDocumento'     => trim((string) ($item['TipoDocumento'] ?? '')),
                        'NroDocumento'      => trim((string) ($item['NroDocumento'] ?? '')),
                        'DOCS'              => trim((string) ($item['DOCS'] ?? '')),
                        'diasTranscurridos' => (int) ($item['diasTranscurridos'] ?? 0),
                        'SIM_MONEDA'        => trim((string) ($item['SIM_MONEDA'] ?? '')),
                        'JEFE_VENTA'        => trim((string) ($item['JEFE_VENTA'] ?? '')),
                        'TIPO_CONTRATO'     => trim((string) ($item['TIPO_CONTRATO'] ?? '')),
                        'TOT_DOC'           => round($totDoc, 2),
                        'SALDO_MN'          => $saldoMnWeb,
                        'SALDO_ME'          => $saldoMeWeb,
                        'idDocumento'       => trim((string) ($item['idDocumento'] ?? '')),
                        'EXCEL_SALDO_MN'    => $excelSaldoMn,
                        'EXCEL_SALDO_ME'    => $excelSaldoMe,
                        'EXCEL_INTERES'     => $excelInteres,
                        'EXCEL_TOTAL_SALDO' => $excelTotal,
                    ];

                    $indRel = trim((string) ($item['IND_REL'] ?? ''));
                    $indCp  = trim((string) ($item['IND_CP'] ?? ''));

                    if ($indRel === 'T' && $indCp === 'C') {
                        $cxcTerceros[] = $fila;
                    } elseif ($indRel === 'R' && $indCp === 'C') {
                        $cxcRelacionadas[] = $fila;
                    } elseif ($indRel === 'T' && $indCp === 'P') {
                        $cxpTerceros[] = $fila;
                    } elseif ($indRel === 'R' && $indCp === 'P') {
                        $cxpRelacionadas[] = $fila;
                    }
                }

                return [
                    'cxc_terceros'     => $cxcTerceros,
                    'cxc_relacionadas' => $cxcRelacionadas,
                    'cxp_terceros'     => $cxpTerceros,
                    'cxp_relacionadas' => $cxpRelacionadas,
                ];
            });
        });
    }
}
