<?php

namespace App\Traits;

use App\Models\CajaBanco;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Consultas, SPs y correcciones contables para Conciliación Operaciones Caja Banco.
 */
trait ConciliacionCajaBancoTraits
{
    /**
     * Combo de centros activos (ALM.CENTRO).
     */
    public function ccb_combo_centro(): array
    {
        $centros = DB::table('ALM.CENTRO')
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('NOM_CENTRO', 'asc')
            ->pluck('NOM_CENTRO', 'COD_CENTRO')
            ->toArray();

        return ['' => 'TODOS'] + $centros;
    }

    /**
     * Combo de cajas y bancos filtrable por cuenta contable de referencia.
     */
    public function ccb_combo_caja_banco(string $empresaId, string $txtReferencia = ''): array
    {
        $query = CajaBanco::where('COD_EMPR', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1);

        if ($txtReferencia !== '') {
            $query->where('TXT_REFERENCIA', '=', $txtReferencia);
        }

        $cajasBancos = $query->orderBy('TXT_BANCO', 'asc')
            ->orderBy('TXT_CAJA_BANCO', 'asc')
            ->get();

        $combo = ['' => 'TODOS'];
        foreach ($cajasBancos as $cb) {
            $banco = trim((string) $cb->TXT_BANCO);
            $caja  = trim((string) $cb->TXT_CAJA_BANCO);
            $combo[trim((string) $cb->COD_CAJA_BANCO)] = ($banco !== '' ? $banco . ' - ' : '') . $caja;
        }

        return $combo;
    }

    /**
     * Combo de cuentas contables referenciadas en TES.CAJA_BANCO.
     */
    public function ccb_combo_cuenta_contable(string $empresaId): array
    {
        $cuentasRef = CajaBanco::where('COD_EMPR', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1)
            ->whereNotNull('TXT_REFERENCIA')
            ->where('TXT_REFERENCIA', '<>', '')
            ->get();

        $combo      = ['' => 'TODOS'];
        $procesadas = [];

        foreach ($cuentasRef as $cb) {
            $ref = trim((string) $cb->TXT_REFERENCIA);
            if ($ref !== '' && !isset($procesadas[$ref])) {
                $procesadas[$ref] = true;
                $cc = DB::table('WEB.cuentacontables')
                    ->where('nro_cuenta', '=', $ref)
                    ->where(function ($q) use ($empresaId) {
                        $q->where('empresa_id', '=', $empresaId)
                            ->orWhereNull('empresa_id')
                            ->orWhere('empresa_id', '=', '');
                    })
                    ->orderBy('anio', 'desc')
                    ->first();

                $nombre = $cc ? trim((string) $cc->nombre) : '';
                if ($nombre === '') {
                    $banco  = trim((string) $cb->TXT_BANCO);
                    $nombre = trim(($banco !== '' ? $banco . ' - ' : '') . (string) $cb->TXT_CAJA_BANCO);
                }
                $combo[$ref] = $ref . ' - ' . $nombre;
            }
        }

        ksort($combo);
        return $combo;
    }

    /**
     * Ejecuta el modo Operativo vs Contable.
     */
    public function ccb_operativo_vs_contable(string $empresaId, string $fechaIni, string $fechaFin, string $codCentro, string $codCajaBanco, string $txtReferencia): array
    {
        $rows = DB::connection('sqlsrv')->select(
            'SET NOCOUNT ON; EXEC WEB.SP_GESTION_CONCILIACION_OPERACION_CAJA_BANCO
                @COD_EMPR = ?,
                @PERIODO_INI = ?,
                @PERIODO_FIN = ?,
                @COD_CENTRO = ?,
                @COD_CONCEPTO_CUENTA = ?,
                @TXT_REFERENCIA = ?',
            [$empresaId, $fechaIni, $fechaFin, $codCentro, $codCajaBanco, $txtReferencia]
        );

        return array_map(fn ($r) => (array) $r, $rows);
    }

    /**
     * Ejecuta el modo Contable vs Operativo.
     */
    public function ccb_contable_vs_operativo(string $empresaId, string $fechaIni, string $fechaFin, string $codCentro, string $codCajaBanco, string $txtReferencia): array
    {
        $rows = DB::connection('sqlsrv')->select(
            'SET NOCOUNT ON; EXEC WEB.SP_GESTION_CONCILIACION_CONTABLE_VS_OPERATIVO
                @COD_EMPR = ?,
                @PERIODO_INI = ?,
                @PERIODO_FIN = ?,
                @COD_CENTRO = ?,
                @COD_CONCEPTO_CUENTA = ?,
                @TXT_REFERENCIA = ?',
            [$empresaId, $fechaIni, $fechaFin, $codCentro, $codCajaBanco, $txtReferencia]
        );

        return array_map(fn ($r) => (array) $r, $rows);
    }

    /**
     * Calcula el Comparativo Balance de Comprobación vs Osiris (Cajas y Bancos).
     */
    public function ccb_comparativo_balance_vs_osiris(string $empresaId, string $fechaIni, string $fechaFin, string $codCentro = '', string $txtReferencia = '', string $codCajaBanco = ''): array
    {
        $anio   = (int) date('Y', strtotime($fechaIni));
        $mesIni = (int) date('m', strtotime($fechaIni));
        $mesFin = (int) date('m', strtotime($fechaFin));

        // 1. Balance de Comprobación
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            "SET NOCOUNT ON; EXEC WEB.CONSULTAR_BALANCE_GENERAL_PRUEBA
                @COD_ANIO = ?, @COD_EMPRESA = ?, @COD_PERIODO_INI = ?, @COD_PERIODO_FIN = ?, @ENVIO = 'D'"
        );
        $stmt->bindValue(1, $anio, PDO::PARAM_INT);
        $stmt->bindValue(2, $empresaId, PDO::PARAM_STR);
        $stmt->bindValue(3, $mesIni, PDO::PARAM_INT);
        $stmt->bindValue(4, $mesFin, PDO::PARAM_INT);
        $stmt->execute();
        $bcRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $bcMap = [];
        foreach ($bcRows as $r) {
            $cta = trim((string) ($r['NRO_CUENTA'] ?? ($r['CUENTA'] ?? '')));
            if (strlen($cta) < 6 || (!str_starts_with($cta, '10') && !str_starts_with($cta, '4699'))) {
                continue;
            }
            $sIniDeudor   = (float) ($r['SALDO_INCIAL_DEUDOR'] ?? ($r['SALDO_INICIAL_DEUDOR'] ?? 0));
            $sIniAcreedor = (float) ($r['SALDO_INICIAL_ACREEDOR'] ?? 0);
            $sFinDeudor   = (float) ($r['SALDO_FINAL_DEUDOR'] ?? 0);
            $sFinAcreedor = (float) ($r['SALDO_FINAL_ACREEDOR'] ?? 0);

            $bcMap[$cta] = [
                'nombre'         => trim((string) ($r['NOMBRE'] ?? ($r['TXT_CUENTA'] ?? ''))),
                's_ini_contable' => $sIniDeudor - $sIniAcreedor,
                'debe_contable'  => (float) ($r['SUMAS_DEBE'] ?? 0),
                'haber_contable' => (float) ($r['SUMAS_HABER'] ?? 0),
                's_fin_contable' => $sFinDeudor - $sFinAcreedor,
            ];
        }

        // 2. Saldos iniciales Osiris (< fechaIni)
        $sqlIni = "
            SELECT COD_CAJA_BANCO,
                   SUM(CAN_DEBE_MN) AS ini_debe_mn,
                   SUM(CAN_HABER_MN) AS ini_haber_mn,
                   SUM(CAN_DEBE_ME) AS ini_debe_me,
                   SUM(CAN_HABER_ME) AS ini_haber_me
            FROM TES.OPERACION_CAJA WITH (NOLOCK)
            WHERE COD_ESTADO = 1
              AND COD_CATEGORIA_ESTADO NOT IN ('EOC0000000000004')
              AND COD_EMPR = ?
              AND FEC_MOVIMIENTO_CAJABANCO < ?
        ";
        $bindIni = [$empresaId, $fechaIni];
        if ($codCentro !== '') {
            $sqlIni .= ' AND COD_CENTRO = ?';
            $bindIni[] = $codCentro;
        }
        $sqlIni .= ' GROUP BY COD_CAJA_BANCO';

        $iniMap = [];
        foreach (DB::connection('sqlsrv')->select($sqlIni, $bindIni) as $r) {
            $iniMap[trim((string) $r->COD_CAJA_BANCO)] = $r;
        }

        // 3. Movimientos del periodo Osiris (BETWEEN fechaIni AND fechaFin)
        $sqlPer = "
            SELECT COD_CAJA_BANCO,
                   SUM(CAN_DEBE_MN) AS per_debe_mn,
                   SUM(CAN_HABER_MN) AS per_haber_mn,
                   SUM(CAN_DEBE_ME) AS per_debe_me,
                   SUM(CAN_HABER_ME) AS per_haber_me
            FROM TES.OPERACION_CAJA WITH (NOLOCK)
            WHERE COD_ESTADO = 1
              AND COD_CATEGORIA_ESTADO NOT IN ('EOC0000000000004')
              AND COD_EMPR = ?
              AND FEC_MOVIMIENTO_CAJABANCO BETWEEN ? AND ?
        ";
        $bindPer = [$empresaId, $fechaIni, $fechaFin];
        if ($codCentro !== '') {
            $sqlPer .= ' AND COD_CENTRO = ?';
            $bindPer[] = $codCentro;
        }
        $sqlPer .= ' GROUP BY COD_CAJA_BANCO';

        $perMap = [];
        foreach (DB::connection('sqlsrv')->select($sqlPer, $bindPer) as $r) {
            $perMap[trim((string) $r->COD_CAJA_BANCO)] = $r;
        }

        // 4. Catálogo de Cajas y Bancos
        $sqlCb = "
            SELECT CB.COD_CAJA_BANCO, CB.TXT_BANCO, CB.TXT_CAJA_BANCO, CB.TXT_NRO_CCI,
                   CB.IND_CAJA, CB.IND_BANCO, CB.TXT_CATEGORIA_MONEDA,
                   COALESCE(NULLIF(RTRIM(CC.nro_cuenta), ''), RTRIM(CB.TXT_REFERENCIA)) AS TXT_REFERENCIA
            FROM TES.CAJA_BANCO AS CB WITH (NOLOCK)
            LEFT JOIN WEB.cuentacontables AS CC WITH (NOLOCK) ON CC.id = CB.TXT_TIPO_REFERENCIA
            WHERE CB.COD_EMPR = ? AND CB.COD_ESTADO = 1
        ";
        $bindCb = [$empresaId];
        if ($codCajaBanco !== '') {
            $sqlCb .= ' AND CB.COD_CAJA_BANCO = ?';
            $bindCb[] = $codCajaBanco;
        }
        if ($txtReferencia !== '') {
            $sqlCb .= " AND COALESCE(NULLIF(RTRIM(CC.nro_cuenta), ''), RTRIM(CB.TXT_REFERENCIA)) LIKE ?";
            $bindCb[] = '%' . $txtReferencia . '%';
        }
        $sqlCb .= ' ORDER BY TXT_REFERENCIA, CB.TXT_BANCO, CB.TXT_CAJA_BANCO';

        $cajas = DB::connection('sqlsrv')->select($sqlCb, $bindCb);

        $cuentasMap     = [];
        $listaTodasCaja = [];
        $cajasCuadradas = 0;

        foreach ($cajas as $cb) {
            $codCb   = trim((string) $cb->COD_CAJA_BANCO);
            $cta     = trim((string) ($cb->TXT_REFERENCIA ?? ''));
            $ctaKey  = $cta !== '' ? $cta : 'SIN_CUENTA';
            $moneda  = trim((string) ($cb->TXT_CATEGORIA_MONEDA ?? 'SOLES'));
            $esDolar = stripos($moneda, 'DOLAR') !== false || stripos($moneda, 'USD') !== false;

            $ini = $iniMap[$codCb] ?? null;
            $per = $perMap[$codCb] ?? null;

            $sIniMn  = $ini ? ((float) $ini->ini_debe_mn - (float) $ini->ini_haber_mn) : 0.0;
            $sIniMe  = $ini ? ((float) $ini->ini_debe_me - (float) $ini->ini_haber_me) : 0.0;
            $pDebeMn = $per ? (float) $per->per_debe_mn : 0.0;
            $pHabMn  = $per ? (float) $per->per_haber_mn : 0.0;
            $pDebeMe = $per ? (float) $per->per_debe_me : 0.0;
            $pHabMe  = $per ? (float) $per->per_haber_me : 0.0;
            $sFinMn  = $sIniMn + ($pDebeMn - $pHabMn);
            $sFinMe  = $sIniMe + ($pDebeMe - $pHabMe);

            $balCuenta = $bcMap[$ctaKey]['s_fin_contable'] ?? 0.0;
            $diffInd   = $balCuenta - $sFinMn;
            $estadoInd = abs($diffInd) < 0.01 ? 'CUADRADO' : 'DESCUADRE';
            if ($estadoInd === 'CUADRADO') {
                $cajasCuadradas++;
            }

            $cajaItem = [
                'cuenta_contable'  => $ctaKey,
                'cod_caja_banco'   => $codCb,
                'tipo'             => ((string) $cb->IND_CAJA === '1') ? 'CAJA' : 'BANCO',
                'nombre_banco'     => trim((string) ($cb->TXT_BANCO ?? '')),
                'nombre_caja'      => trim((string) ($cb->TXT_CAJA_BANCO ?? '')),
                'nro_cci'          => trim((string) ($cb->TXT_NRO_CCI ?? '')),
                'moneda'           => $moneda,
                'is_dolar'         => $esDolar,
                's_ini_osiris_mn'  => round($sIniMn, 4),
                'per_debe_mn'      => round($pDebeMn, 4),
                'per_haber_mn'     => round($pHabMn, 4),
                'mov_periodo_mn'   => round($pDebeMn - $pHabMn, 4),
                's_fin_osiris_mn'  => round($sFinMn, 4),
                's_fin_osiris_me'  => round($sFinMe, 4),
                's_balance_cuenta' => round($balCuenta, 4),
                'diff_individual'  => round($diffInd, 4),
                'estado_individual' => $estadoInd,
            ];

            $listaTodasCaja[] = $cajaItem;

            if (!isset($cuentasMap[$ctaKey])) {
                $bc = $bcMap[$ctaKey] ?? null;
                $cuentasMap[$ctaKey] = [
                    'cuenta'           => $ctaKey,
                    'nombre_cuenta'    => $bc ? $bc['nombre'] : ($ctaKey === 'SIN_CUENTA' ? 'SIN CUENTA ASIGNADA' : ''),
                    's_ini_contable'   => $bc ? round($bc['s_ini_contable'], 4) : 0.0,
                    'debe_contable'    => $bc ? round($bc['debe_contable'], 4) : 0.0,
                    'haber_contable'   => $bc ? round($bc['haber_contable'], 4) : 0.0,
                    's_fin_contable'   => $bc ? round($bc['s_fin_contable'], 4) : 0.0,
                    'tot_ini_osiris_mn' => 0.0,
                    'tot_mov_osiris_mn' => 0.0,
                    'tot_osiris_mn'    => 0.0,
                    'diferencia'       => 0.0,
                    'estado'           => 'CUADRADO',
                    'cant_cajas'       => 0,
                    '_children'        => [],
                ];
            }

            $cuentasMap[$ctaKey]['tot_ini_osiris_mn'] = round($cuentasMap[$ctaKey]['tot_ini_osiris_mn'] + $sIniMn, 4);
            $cuentasMap[$ctaKey]['tot_mov_osiris_mn'] = round($cuentasMap[$ctaKey]['tot_mov_osiris_mn'] + ($pDebeMn - $pHabMn), 4);
            $cuentasMap[$ctaKey]['tot_osiris_mn']     = round($cuentasMap[$ctaKey]['tot_osiris_mn'] + $sFinMn, 4);
            $cuentasMap[$ctaKey]['cant_cajas']++;
            $cuentasMap[$ctaKey]['_children'][] = [
                'es_hija'           => true,
                'cuenta'            => $codCb,
                'cod_caja_banco'    => $codCb,
                'cuenta_ref'        => $ctaKey,
                'nombre_cuenta'     => '[' . $cajaItem['tipo'] . '] ' . ($cajaItem['nombre_banco'] !== '' ? $cajaItem['nombre_banco'] . ' - ' : '') . $cajaItem['nombre_caja'],
                's_ini_contable'    => null,
                'debe_contable'     => null,
                'haber_contable'    => null,
                's_fin_contable'    => null,
                'tot_ini_osiris_mn' => $cajaItem['s_ini_osiris_mn'],
                'tot_mov_osiris_mn' => $cajaItem['mov_periodo_mn'],
                'tot_osiris_mn'     => $cajaItem['s_fin_osiris_mn'],
                'diferencia'        => $cajaItem['diff_individual'],
                'estado'            => $cajaItem['estado_individual'],
                'cant_cajas'        => $cajaItem['moneda'],
            ];
        }

        // Agregar cuentas del balance que no tienen caja asociada (cuando no se filtra por caja)
        if ($codCajaBanco === '') {
            foreach ($bcMap as $cta => $bc) {
                if (isset($cuentasMap[$cta])) {
                    continue;
                }
                if ($txtReferencia !== '' && stripos($cta, $txtReferencia) === false) {
                    continue;
                }
                $cuentasMap[$cta] = [
                    'cuenta'            => $cta,
                    'nombre_cuenta'     => $bc['nombre'],
                    's_ini_contable'    => round($bc['s_ini_contable'], 4),
                    'debe_contable'     => round($bc['debe_contable'], 4),
                    'haber_contable'    => round($bc['haber_contable'], 4),
                    's_fin_contable'    => round($bc['s_fin_contable'], 4),
                    'tot_ini_osiris_mn' => 0.0,
                    'tot_mov_osiris_mn' => 0.0,
                    'tot_osiris_mn'     => 0.0,
                    'diferencia'        => 0.0,
                    'estado'            => 'CUADRADO',
                    'cant_cajas'        => 0,
                    '_children'         => [],
                ];
            }
        }

        ksort($cuentasMap);

        $totBalance    = 0.0;
        $totOsiris     = 0.0;
        $ctasCuadradas = 0;
        $ctasDescuad   = 0;

        foreach ($cuentasMap as &$item) {
            $item['diferencia'] = round($item['s_fin_contable'] - $item['tot_osiris_mn'], 4);
            $item['estado']     = abs($item['diferencia']) < 0.01 ? 'CUADRADO' : 'DESCUADRE';
            $totBalance        += $item['s_fin_contable'];
            $totOsiris         += $item['tot_osiris_mn'];
            if ($item['estado'] === 'CUADRADO') {
                $ctasCuadradas++;
            } else {
                $ctasDescuad++;
            }
        }
        unset($item);

        return [
            'cuentas_comparativo' => array_values($cuentasMap),
            'lista_todas_cajas'   => $listaTodasCaja,
            'totales'             => [
                'tot_balance'          => round($totBalance, 4),
                'tot_osiris'           => round($totOsiris, 4),
                'tot_diferencia'       => round($totBalance - $totOsiris, 4),
                'total_cuentas'        => count($cuentasMap),
                'cuentas_cuadradas'    => $ctasCuadradas,
                'cuentas_descuadradas' => $ctasDescuad,
                'total_cajas'          => count($listaTodasCaja),
                'cajas_cuadradas'      => $cajasCuadradas,
            ],
        ];
    }

    /**
     * Obtiene el detalle operativo y contable de una operación de caja/banco y detecta anomalías.
     */
    public function ccb_detalle_operacion(string $codOperacion, string $empresaId): array
    {
        $operativo = DB::table('TES.OPERACION_CAJA as OC')
            ->leftJoin('TES.CAJA_BANCO as CC', function ($join) {
                $join->on('CC.COD_EMPR', '=', 'OC.COD_EMPR')
                    ->on('CC.COD_CAJA_BANCO', '=', 'OC.COD_CAJA_BANCO');
            })
            ->leftJoin('CMP.CATEGORIA as CAT', 'CAT.COD_CATEGORIA', '=', 'OC.COD_CATEGORIA_OPERACION_ORIGEN')
            ->where('OC.COD_OPERACION_CAJA', '=', $codOperacion)
            ->where('OC.COD_EMPR', '=', $empresaId)
            ->select(
                'OC.*',
                'CC.TXT_BANCO',
                'CC.TXT_CAJA_BANCO',
                'CC.TXT_REFERENCIA as CUENTA_CONTABLE_OP',
                'CAT.NOM_CATEGORIA as TXT_OPERACION_ORIGEN'
            )
            ->first();

        $asientoOperativoMovs = [];
        if ($operativo && !empty($operativo->COD_ASIENTO)) {
            $asientoOperativoMovs = DB::table('CON.ASIENTO_MOVIMIENTO')
                ->where('COD_ASIENTO', '=', $operativo->COD_ASIENTO)
                ->orderBy('NRO_LINEA', 'asc')
                ->get()
                ->toArray();
        }

        $asientos = DB::table('WEB.asientos')
            ->where('TXT_REFERENCIA', '=', $codOperacion)
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1)
            ->get();

        if ($asientos->isEmpty()) {
            $asientos = DB::table('WEB.asientos')
                ->where('COD_ASIENTO', '=', $codOperacion)
                ->where('COD_EMPR', '=', $empresaId)
                ->where('COD_ESTADO', '=', 1)
                ->get();
        }

        $asientosConMovs = [];
        $cuentaEsperada  = $operativo ? trim((string) ($operativo->CUENTA_CONTABLE_OP ?? '')) : '';
        $opDebeMn        = $operativo ? (float) ($operativo->CAN_DEBE_MN ?? 0) : 0.0;
        $opHaberMn       = $operativo ? (float) ($operativo->CAN_HABER_MN ?? 0) : 0.0;
        $opDebeMe        = $operativo ? (float) ($operativo->CAN_DEBE_ME ?? 0) : 0.0;
        $opHaberMe       = $operativo ? (float) ($operativo->CAN_HABER_ME ?? 0) : 0.0;
        $esDolarOp       = $operativo && (stripos((string) ($operativo->TXT_CATEGORIA_MONEDA ?? ''), 'DOLAR') !== false || (string) ($operativo->COD_CATEGORIA_MONEDA ?? '') === 'MON0000000000002');

        $anomalias = [
            'invertido'        => false,
            'cuenta_desalineada' => false,
            'error_dolares'    => false,
            'cod_asiento_ref'  => null,
        ];

        foreach ($asientos as $ast) {
            $movs = DB::table('WEB.asientomovimientos')
                ->where('COD_ASIENTO', '=', $ast->COD_ASIENTO)
                ->where('COD_EMPR', '=', $empresaId)
                ->where('COD_ESTADO', '=', 1)
                ->orderBy('NRO_LINEA', 'asc')
                ->get();

            $sumDebe10Mn  = 0.0;
            $sumHaber10Mn = 0.0;
            $sumDebe10Me  = 0.0;
            $sumHaber10Me = 0.0;

            foreach ($movs as $m) {
                $cta = trim((string) ($m->TXT_CUENTA_CONTABLE ?? ''));
                if (str_starts_with($cta, '10')) {
                    $sumDebe10Mn  += (float) $m->CAN_DEBE_MN;
                    $sumHaber10Mn += (float) $m->CAN_HABER_MN;
                    $sumDebe10Me  += (float) $m->CAN_DEBE_ME;
                    $sumHaber10Me += (float) $m->CAN_HABER_ME;

                    if ($cuentaEsperada !== '' && $cta !== $cuentaEsperada) {
                        $anomalias['cuenta_desalineada'] = true;
                        $anomalias['cod_asiento_ref']    = trim((string) $ast->COD_ASIENTO);
                    }
                }
            }

            if ($operativo) {
                if (($opDebeMn > 0.01 && $sumHaber10Mn > 0.01 && abs($opDebeMn - $sumHaber10Mn) < 0.05 && $sumDebe10Mn < 0.01) ||
                    ($opHaberMn > 0.01 && $sumDebe10Mn > 0.01 && abs($opHaberMn - $sumDebe10Mn) < 0.05 && $sumHaber10Mn < 0.01)) {
                    $anomalias['invertido']       = true;
                    $anomalias['cod_asiento_ref'] = trim((string) $ast->COD_ASIENTO);
                }

                if ($esDolarOp && ($opDebeMe > 0.01 || $opHaberMe > 0.01)) {
                    $realMe = max($opDebeMe, $opHaberMe);
                    $astMe  = max($sumDebe10Me, $sumHaber10Me);
                    if ($astMe > 0.01 && abs($realMe - $astMe) > 0.05) {
                        $anomalias['error_dolares']   = true;
                        $anomalias['cod_asiento_ref'] = trim((string) $ast->COD_ASIENTO);
                    }
                }
            }

            $asientosConMovs[] = [
                'cabecera'    => $ast,
                'movimientos' => $movs,
            ];
        }

        return [
            'operativo'              => $operativo,
            'asiento_operativo_movs' => $asientoOperativoMovs,
            'asientos_contables'     => $asientosConMovs,
            'cuenta_esperada'        => $cuentaEsperada,
            'anomalias'              => $anomalias,
        ];
    }

    /**
     * Formatea la fecha actual para SQL Server (Ymd H:i:s).
     */
    public function ccb_ahora_sql(): string
    {
        return Carbon::now()->format('Ymd H:i:s');
    }
}
