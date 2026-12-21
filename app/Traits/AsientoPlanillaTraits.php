<?php

namespace App\Traits;

use App\Models\Asiento;
use App\Models\AsientoModelo;
use App\Models\AsientoMovimiento;
use App\Models\ConPeriodo;
use App\Models\PeriodoPlanilla;
use App\Models\PlanContable;
use App\Models\PlanillaCts;
use App\Models\PlanillaCtsDetalle;
use App\Models\PlanillaGratificacion;
use App\Models\PlaPlanillaH;
use App\Models\PlanillaTrabajadorDetalle;
use App\Models\RemuneracionPlanilla;
use App\Models\TipoCambio;
use App\Models\Trabajador;
use App\Models\TrabajadorCentroCosto;
use App\Models\VerificacionPlanilla;
use Carbon\Carbon;
use DateTime;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use PDO;

/**
 * AsientoPlanillaTraits
 * Lógica de negocio, cálculos contables y persistencia exclusiva para la opción:
 * gestion-asiento-planilla (Asiento Laborales).
 */
trait AsientoPlanillaTraits
{
    /**
     * Equivalencia COD_EMPR (Osiris/SIC) -> codempresa (BDPLAINDUMOL / Planillas).
     */
    private function ap_planilla_cod_empresa(string $codEmprOsiris): string
    {
        $codEmprOsiris = trim($codEmprOsiris);
        if ($codEmprOsiris === 'IACHEM0000007086') { // COMERCIAL
            return 'PRMAECEN000000000004';
        }
        if ($codEmprOsiris === 'IACHEM0000010394') { // INTERNACIONAL
            return 'PRMAECEN000000000003';
        }
        return '';
    }

    /**
     * Lista de periodos contables desde 2025 para la tabla principal (respeta las 8 columnas de meta).
     */
    private function ap_listar_periodos(string $codEmprOsiris, string $anioFiltro = ''): array
    {
        $query = ConPeriodo::where('COD_EMPR', '=', trim($codEmprOsiris))
            ->where('COD_ANIO', '>=', 2025);

        $anioFiltro = trim($anioFiltro);
        if ($anioFiltro !== '' && $anioFiltro !== 'TODO') {
            $query->where('COD_ANIO', '=', (int) $anioFiltro);
        }

        $periodos = $query
            ->orderBy('COD_ANIO', 'desc')
            ->orderBy('COD_MES', 'desc')
            ->get();

        $resultado = [];
        foreach ($periodos as $index => $p) {
            $fecIni = trim((string) ($p->FEC_INICIO ?? ''));
            $fecFin = trim((string) ($p->FEC_FIN ?? ''));

            $resultado[] = [
                'ITEM'        => $index + 1,
                'COD_PERIODO' => trim((string) $p->COD_PERIODO),
                'TXT_CODIGO'  => trim((string) $p->TXT_CODIGO),
                'TXT_NOMBRE'  => trim((string) $p->TXT_NOMBRE),
                'COD_ANIO'    => (int) $p->COD_ANIO,
                'COD_MES'     => (int) $p->COD_MES,
                'FEC_INICIO'  => $fecIni !== '' ? substr($fecIni, 0, 10) : '',
                'FEC_FIN'     => $fecFin !== '' ? substr($fecFin, 0, 10) : '',
            ];
        }

        return $resultado;
    }

    /**
     * Combo de años disponibles (>= 2025) para el filtro superior.
     */
    private function ap_combo_anios(string $codEmprOsiris): array
    {
        $anios = ConPeriodo::where('COD_EMPR', '=', trim($codEmprOsiris))
            ->where('COD_ANIO', '>=', 2025)
            ->select('COD_ANIO')
            ->distinct()
            ->orderBy('COD_ANIO', 'desc')
            ->pluck('COD_ANIO')
            ->toArray();

        $combo = ['' => 'SELECCIONE OPCION'];
        foreach ($anios as $anio) {
            $a = trim((string) $anio);
            if ($a !== '') {
                $combo[$a] = $a;
            }
        }
        return $combo;
    }

    /**
     * Obtiene un periodo contable validando aislamiento multi-empresa (anti-IDOR).
     */
    private function ap_obtener_periodo_contable(string $idperiodo, string $codEmprOsiris): ?ConPeriodo
    {
        return ConPeriodo::where('COD_PERIODO', '=', trim($idperiodo))
            ->where('COD_EMPR', '=', trim($codEmprOsiris))
            ->first();
    }

    /**
     * Obtiene el periodo equivalente en BDPLAINDUMOL (sqlsrv_p).
     */
    private function ap_obtener_periodo_planilla(ConPeriodo $periodo, string $empresaPlanilla): ?PeriodoPlanilla
    {
        if ($empresaPlanilla === '') {
            return null;
        }
        return PeriodoPlanilla::where('anio', '=', (int) $periodo->COD_ANIO)
            ->where('mes', '=', (int) $periodo->COD_MES)
            ->where('codempresa', '=', $empresaPlanilla)
            ->first();
    }

    /**
     * Obtiene la cabecera de planilla consolidada y enviada (estado PRMAECEN000000000008).
     */
    private function ap_obtener_planilla_consolidada(string $periodoPlaId, string $empresaPlanilla): ?PlaPlanillaH
    {
        if ($periodoPlaId === '' || $empresaPlanilla === '') {
            return null;
        }
        return PlaPlanillaH::where('codempresa', '=', $empresaPlanilla)
            ->where('periodo_id', '=', $periodoPlaId)
            ->where('importe', '>', 0)
            ->where('estado_id', '=', 'PRMAECEN000000000008')
            ->where('activo', '=', 1)
            ->first();
    }

    /**
     * Consulta segura al API externo de Planillas (plaindumol) con timeouts finitos.
     */
    private function ap_buscar_planilla_curl(string $endpointRelativo): array
    {
        $baseUrl = rtrim((string) env('PLAINDUMOL_API_URL', 'http://172.16.1.153:82/plaindumol/api'), '/');
        $url     = $baseUrl . '/' . ltrim($endpointRelativo, '/');

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING       => '',
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 90,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST  => 'GET',
        ]);

        $response = curl_exec($curl);
        $errNo    = curl_errno($curl);
        $errMsg   = curl_error($curl);
        $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($response === false || $errNo !== 0) {
            throw new \RuntimeException(
                "No se pudo conectar al servicio de Planillas ({$baseUrl}). Detalle: {$errMsg}"
            );
        }

        if ($httpCode >= 400) {
            throw new \RuntimeException(
                "El servicio de Planillas respondió con HTTP {$httpCode} al consultar: {$endpointRelativo}"
            );
        }

        $decoded = json_decode((string) $response, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException(
                'El servicio de Planillas devolvió una respuesta JSON inválida o vacía.'
            );
        }

        return $decoded;
    }

    /**
     * Formatea mes anterior estilo 'Ene-25', 'Feb-25' para encabezados del Excel de Vacaciones.
     */
    public function ap_orden_mes_anio_reporte(string $fechaMes, int $orden): string
    {
        if (trim($fechaMes) === '') {
            return '-';
        }
        $mesesAbrev = [
            1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
            5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
            9 => 'Set', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
        ];
        $dt  = Carbon::parse($fechaMes)->subMonthsNoOverflow($orden);
        $mes = (int) $dt->format('n');
        return ($mesesAbrev[$mes] ?? 'Mes') . '-' . $dt->format('y');
    }

    /**
     * Obtiene tipo de cambio normal (CAN_VENTA / CAN_COMPRA_SBS) usando fecha ISO Ymd para SQL Server.
     */
    private function ap_tipo_cambio(string $fecha): TipoCambio
    {
        $fecIso = Carbon::parse($fecha)->format('Ymd');
        $tc     = TipoCambio::where('FEC_CAMBIO', '=', $fecIso)->first();
        if (!$tc) {
            $tc = TipoCambio::where('FEC_CAMBIO', '<=', $fecIso)
                ->orderBy('FEC_CAMBIO', 'DESC')
                ->first();
        }
        if (!$tc || (float) $tc->CAN_VENTA <= 0) {
            throw new \RuntimeException('No se encontró Tipo de Cambio válido (CAN_VENTA) para la fecha ' . substr($fecha, 0, 10) . '.');
        }
        return $tc;
    }

    /**
     * Obtiene tipo de cambio SBS (CAN_VENTA_SBS) para Liquidaciones usando fecha ISO Ymd.
     */
    private function ap_tipo_cambio_sbs(string $fecha): TipoCambio
    {
        $fecIso = Carbon::parse($fecha)->format('Ymd');
        $tc     = TipoCambio::where('FEC_CAMBIO', '=', $fecIso)
            ->whereNotNull('CAN_VENTA_SBS')
            ->where('CAN_VENTA_SBS', '>', 0)
            ->first();
        if (!$tc) {
            $tc = TipoCambio::where('FEC_CAMBIO', '<=', $fecIso)
                ->whereNotNull('CAN_VENTA_SBS')
                ->where('CAN_VENTA_SBS', '>', 0)
                ->orderBy('FEC_CAMBIO', 'DESC')
                ->first();
        }
        if (!$tc || (float) $tc->CAN_VENTA_SBS <= 0) {
            throw new \RuntimeException('No se encontró Tipo de Cambio SBS válido (CAN_VENTA_SBS) para la fecha ' . substr($fecha, 0, 10) . '.');
        }
        return $tc;
    }

    /**
     * Factor de días de vacaciones para trabajadores de medio tiempo (regla original de meta).
     */
    private function ap_buscar_trabajadores_medio_tiempo(string $dni, float $multiploDias): float
    {
        if (trim($dni) === '41998574') {
            return 0.5;
        }
        return $multiploDias;
    }

    /**
     * Valida cargos sin centro de costo en objetos devueltos por SP (Planilla / Liquidación).
     */
    private function ap_validar_centro_costo_objetos(array $datosplanilla): array
    {
        $cargos = [];
        foreach ($datosplanilla as $row) {
            $cc = trim((string) ($row->CentroCosto ?? ''));
            if ($cc === '') {
                $cargo = trim((string) ($row->Cargo ?? ''));
                if ($cargo !== '') {
                    $cargos[] = $cargo;
                }
            }
        }
        return array_values(array_unique($cargos));
    }

    /**
     * Valida cargos sin centro de costo en array calculado (Gratificación / CTS).
     */
    private function ap_validar_centro_costo_array(array $datosplanilla): array
    {
        $cargos = [];
        foreach ($datosplanilla as $row) {
            $cc = trim((string) ($row['CentroCosto'] ?? ''));
            if ($cc === '') {
                $cargo = trim((string) ($row['Cargo'] ?? ''));
                if ($cargo !== '') {
                    $cargos[] = $cargo;
                }
            }
        }
        return array_values(array_unique($cargos));
    }

    /**
     * Valida cargos sin centro de costo en respuesta API de Vacaciones.
     */
    private function ap_validar_centro_costo_vacaciones(array $valoresPlanillaVa): array
    {
        $cargos = [];
        foreach ($valoresPlanillaVa as $grupo) {
            if (!is_array($grupo)) {
                continue;
            }
            foreach ($grupo as $value) {
                if (!is_array($value)) {
                    continue;
                }
                $cc = trim((string) ($value['CentroCosto'] ?? ''));
                if ($cc === '') {
                    $cargo = trim((string) ($value['Cargo'] ?? ''));
                    if ($cargo !== '') {
                        $cargos[] = $cargo;
                    }
                }
            }
        }
        return array_values(array_unique($cargos));
    }

    /**
     * Obtiene cuentas contables de nivel 6 asociadas a un Asiento Modelo y filtro de cuenta.
     */
    private function ap_cuentas_modelo(int $anio, string $codEmpr, string $nombreModelo, string $patronCuenta, bool $exacto = false): Collection
    {
        $modelo = AsientoModelo::where('anio', '=', $anio)
            ->where('nombre', '=', $nombreModelo)
            ->where('empresa_id', '=', $codEmpr)
            ->first();

        if (!$modelo) {
            return collect();
        }

        $query = PlanContable::join('WEB.asientomodelodetalles', 'WEB.asientomodelodetalles.cuenta_contable_id', '=', 'WEB.cuentacontables.id')
            ->where('WEB.cuentacontables.anio', '=', $anio)
            ->where('WEB.asientomodelodetalles.empresa_id', '=', $codEmpr)
            ->where('WEB.asientomodelodetalles.asiento_modelo_id', '=', $modelo->id)
            ->where('WEB.cuentacontables.nivel', '=', '6');

        if ($exacto) {
            $query->where('WEB.asientomodelodetalles.nro_cuenta', '=', $patronCuenta);
        } else {
            $query->where('WEB.asientomodelodetalles.nro_cuenta', 'like', $patronCuenta);
        }

        return $query
            ->select(DB::raw('WEB.cuentacontables.*, WEB.asientomodelodetalles.orden as orden_det'))
            ->orderBy('WEB.asientomodelodetalles.orden', 'asc')
            ->get();
    }

    /**
     * Estructura estándar de una línea de detalle de asiento contable.
     */
    private function ap_array_asiento_detalle(
        string $codEmpr,
        string $codCuenta,
        string $nroCuenta,
        string $glosa,
        float $debeMn,
        float $haberMn,
        float $debeMe,
        float $haberMe,
        int $linea,
        string $tipoRef = '',
        string $referencia = '',
        string $destinoDebe = '',
        string $destinoHaber = ''
    ): array {
        $usuarioNombre = trim((string) (Session::get('usuario')->name ?? Session::get('usuario')->nombre ?? ''));

        return [
            'IND_TIPO_OPERACION'   => 'I',
            'COD_EMPR'             => trim($codEmpr),
            'COD_CENTRO'           => 'CEN0000000000001',
            'COD_CUENTA_CONTABLE'  => trim($codCuenta),
            'TXT_CUENTA_CONTABLE'  => trim($nroCuenta),
            'TXT_GLOSA'            => trim($glosa),
            'CAN_DEBE_MN'          => round($debeMn, 4),
            'CAN_HABER_MN'         => round($haberMn, 4),
            'CAN_DEBE_ME'          => round($debeMe, 4),
            'CAN_HABER_ME'         => round($haberMe, 4),
            'NRO_LINEA'            => $linea,
            'COD_CUO'              => '',
            'IND_EXTORNO'          => 0,
            'TXT_TIPO_REFERENCIA'  => $tipoRef,
            'TXT_REFERENCIA'       => $referencia,
            'TXT_DESTINO_DEBE'     => trim($destinoDebe),
            'TXT_DESTINO_HABER'    => trim($destinoHaber),
            'COD_ESTADO'           => 1,
            'COD_USUARIO_REGISTRO' => $usuarioNombre,
            'COD_DOC_CTBLE_REF'    => '',
            'COD_ORDEN_REF'        => '',
        ];
    }

    /**
     * Genera líneas automáticas de cuentas destino (elemento 9 vs 79).
     */
    private function ap_generar_destinos(ConPeriodo $periodo, string $codEmpr, array $arrayDetalle, int $linea): array
    {
        $lineasConDestino = array_filter($arrayDetalle, function ($item) {
            return trim((string) ($item['TXT_DESTINO_DEBE'] ?? '')) !== ''
                && trim((string) ($item['TXT_DESTINO_HABER'] ?? '')) !== '';
        });

        foreach ($lineasConDestino as $item) {
            $ctaDebe = PlanContable::where('anio', '=', $periodo->COD_ANIO)
                ->where('empresa_id', '=', $codEmpr)
                ->where('nro_cuenta', '=', trim((string) $item['TXT_DESTINO_DEBE']))
                ->first();

            $ctaHaber = PlanContable::where('anio', '=', $periodo->COD_ANIO)
                ->where('empresa_id', '=', $codEmpr)
                ->where('nro_cuenta', '=', trim((string) $item['TXT_DESTINO_HABER']))
                ->first();

            if ($ctaDebe) {
                $arrayDetalle[] = $this->ap_array_asiento_detalle(
                    $codEmpr,
                    (string) $ctaDebe->id,
                    (string) $ctaDebe->nro_cuenta,
                    (string) $ctaDebe->nombre,
                    (float) $item['CAN_DEBE_MN'],
                    0.0,
                    (float) $item['CAN_DEBE_ME'],
                    0.0,
                    $linea++,
                    'DESTINO',
                    (string) $item['TXT_CUENTA_CONTABLE']
                );
            }

            if ($ctaHaber) {
                $arrayDetalle[] = $this->ap_array_asiento_detalle(
                    $codEmpr,
                    (string) $ctaHaber->id,
                    (string) $ctaHaber->nro_cuenta,
                    (string) $ctaHaber->nombre,
                    0.0,
                    (float) $item['CAN_DEBE_MN'],
                    0.0,
                    (float) $item['CAN_DEBE_ME'],
                    $linea++,
                    'DESTINO',
                    (string) $item['TXT_CUENTA_CONTABLE']
                );
            }
        }

        return [$linea, $arrayDetalle];
    }

    /**
     * Genera el resumen de cabecera del asiento contable (excluyendo líneas DESTINO del total cabecera, igual que meta).
     */
    private function ap_cabecera_asiento_planilla(ConPeriodo $periodo, string $codEmpr, array $arrayDetalle, TipoCambio $tc, string $glosa): array
    {
        $totalDebeMn  = 0.0;
        $totalHaberMn = 0.0;

        foreach ($arrayDetalle as $det) {
            if (($det['TXT_TIPO_REFERENCIA'] ?? '') !== 'DESTINO') {
                $totalDebeMn  += (float) ($det['CAN_DEBE_MN'] ?? 0);
                $totalHaberMn += (float) ($det['CAN_HABER_MN'] ?? 0);
            }
        }

        return [[
            'periodo_id'      => trim((string) $periodo->COD_PERIODO),
            'nombre_periodo'  => trim((string) $periodo->TXT_NOMBRE),
            'fecha'           => substr(trim((string) $periodo->FEC_FIN), 0, 10),
            'empresa_id'      => trim($codEmpr),
            'glosa'           => $glosa,
            'tipo_referencia' => '',
            'tipo_cambio'     => (float) ($tc->CAN_COMPRA_SBS ?? $tc->CAN_VENTA ?? 0),
            'moneda_id'       => 'MON0000000000001',
            'moneda'          => 'SOLES',
            'total_debe'      => round($totalDebeMn, 4),
            'total_haber'     => round($totalHaberMn, 4),
        ]];
    }

    /**
     * Helper para determinar el GrupoCentroCosto asociado a una cuenta 62xx01 (VENTAS), 62xx02 (ADMINISTRATIVO) o resto (PRODUCCION).
     */
    private function ap_grupo_cc_por_cuenta(string $nroCuenta, string $ctaVentas, string $ctaAdmin): string
    {
        $nro = trim($nroCuenta);
        if ($nro === $ctaAdmin) {
            return 'ADMINISTRATIVO';
        }
        if ($nro === $ctaVentas) {
            return 'VENTAS';
        }
        return 'PRODUCCION';
    }

    /* =========================================================================
     * 02. ASIENTO DE PLANILLAS (PROV_HABERES_PLANILLA)
     * ========================================================================= */

    private function ap_calcular_asiento_planilla(array $datosplanilla, ConPeriodo $periodo, string $codEmpr, TipoCambio $tc): array
    {
        $modelo = 'PROV_HABERES_PLANILLA';
        $anio   = (int) $periodo->COD_ANIO;
        $tcVal  = (float) $tc->CAN_VENTA;
        $linea  = 1;
        $det    = [];
        $col    = collect($datosplanilla);

        // 1. Sueldos (6211%)
        foreach ($this->ap_cuentas_modelo($anio, $codEmpr, $modelo, '6211%') as $item) {
            $cc = $this->ap_grupo_cc_por_cuenta((string) $item->nro_cuenta, '621101', '621102');
            $filtrados = ($cc !== 'PRODUCCION')
                ? $col->filter(fn($r) => ($r->GrupoCentroCosto ?? '') === $cc)
                : $col->filter(fn($r) => !in_array($r->GrupoCentroCosto ?? '', ['VENTAS', 'ADMINISTRATIVO'], true));

            $total = $filtrados->reduce(function ($carry, $r) {
                return $carry
                    + ((float) $r->I + (float) $r->J + (float) $r->K + (float) $r->L + (float) $r->M + (float) $r->N + (float) $r->O + (float) $r->P)
                    + ((float) $r->T + (float) $r->U + (float) $r->V + (float) $r->W + (float) $r->X + (float) $r->Y + (float) $r->Z)
                    - ((float) $r->BC - (float) $r->W);
            }, 0.0);

            if ($total > 0) {
                $det[] = $this->ap_array_asiento_detalle(
                    $codEmpr, (string) $item->id, (string) $item->nro_cuenta,
                    trim((string) $item->nombre) . ' (' . $cc . ')',
                    $total, 0.0, $total / $tcVal, 0.0, $linea++,
                    '', '', (string) $item->cuenta_contable_transferencia_debe, (string) $item->cuenta_contable_transferencia_haber
                );
            }
        }

        // 2. EsSalud gasto (6271%)
        foreach ($this->ap_cuentas_modelo($anio, $codEmpr, $modelo, '6271%') as $item) {
            $cc = $this->ap_grupo_cc_por_cuenta((string) $item->nro_cuenta, '627101', '627102');
            $filtrados = ($cc !== 'PRODUCCION')
                ? $col->filter(fn($r) => ($r->GrupoCentroCosto ?? '') === $cc)
                : $col->filter(fn($r) => !in_array($r->GrupoCentroCosto ?? '', ['VENTAS', 'ADMINISTRATIVO'], true));

            $total = $filtrados->reduce(fn($c, $r) => $c + (float) $r->BF, 0.0);
            if ($total > 0) {
                $det[] = $this->ap_array_asiento_detalle(
                    $codEmpr, (string) $item->id, (string) $item->nro_cuenta,
                    trim((string) $item->nombre) . ' (' . $cc . ')',
                    $total, 0.0, $total / $tcVal, 0.0, $linea++,
                    '', '', (string) $item->cuenta_contable_transferencia_debe, (string) $item->cuenta_contable_transferencia_haber
                );
            }
        }

        // 3. Senati gasto (6277%)
        foreach ($this->ap_cuentas_modelo($anio, $codEmpr, $modelo, '6277%') as $item) {
            $cc = (trim((string) $item->nro_cuenta) === '627702') ? 'ADMINISTRATIVO' : 'PRODUCCION';
            $filtrados = ($cc !== 'PRODUCCION')
                ? $col->filter(fn($r) => ($r->GrupoCentroCosto ?? '') === $cc)
                : $col->filter(fn($r) => !in_array($r->GrupoCentroCosto ?? '', ['ADMINISTRATIVO'], true));

            $total = $filtrados->reduce(fn($c, $r) => $c + (float) $r->BG, 0.0);
            if ($total > 0) {
                $det[] = $this->ap_array_asiento_detalle(
                    $codEmpr, (string) $item->id, (string) $item->nro_cuenta,
                    trim((string) $item->nombre) . ' (' . $cc . ')',
                    $total, 0.0, $total / $tcVal, 0.0, $linea++,
                    '', '', (string) $item->cuenta_contable_transferencia_debe, (string) $item->cuenta_contable_transferencia_haber
                );
            }
        }

        // 4. Vacaciones pagadas en planilla (4115% -> Debe)
        foreach ($this->ap_cuentas_modelo($anio, $codEmpr, $modelo, '4115%') as $item) {
            $total = $col->reduce(fn($c, $r) => $c + (float) $r->S, 0.0);
            if ($total > 0) {
                $det[] = $this->ap_array_asiento_detalle(
                    $codEmpr, (string) $item->id, (string) $item->nro_cuenta, (string) $item->nombre,
                    $total, 0.0, $total / $tcVal, 0.0, $linea++,
                    '', '', (string) $item->cuenta_contable_transferencia_debe, (string) $item->cuenta_contable_transferencia_haber
                );
            }
        }

        // 5. Conceptos de Haber y Debe directos (mismo orden exacto de PlanillaController::actionAjaxModalListarCrearPlanilla)
        $reglasSimples = [
            ['patron' => '401731%', 'exacto' => false, 'lado' => 'H', 'fn' => fn($r) => (float) $r->AR],
            ['patron' => '403101%', 'exacto' => false, 'lado' => 'H', 'fn' => fn($r) => (float) $r->BF],
            ['patron' => '403201%', 'exacto' => false, 'lado' => 'H', 'fn' => fn($r) => (strpos((string) $r->AN, 'ONP') !== false) ? (float) $r->AM : 0.0],
            ['patron' => '403301',  'exacto' => true,  'lado' => 'H', 'fn' => fn($r) => (float) $r->BG],
            ['patron' => '403901%', 'exacto' => false, 'lado' => 'H', 'fn' => fn($r) => (float) $r->AU],
            ['patron' => '417104%', 'exacto' => false, 'lado' => 'H', 'fn' => fn($r) => (strpos((string) $r->AN, 'HABITAT') !== false) ? ((float) $r->AO + (float) $r->AP + (float) $r->AQ) : 0.0],
            ['patron' => '417103%', 'exacto' => false, 'lado' => 'H', 'fn' => fn($r) => (strpos((string) $r->AN, 'INTEGRA') !== false) ? ((float) $r->AO + (float) $r->AP + (float) $r->AQ) : 0.0],
            ['patron' => '417102%', 'exacto' => false, 'lado' => 'H', 'fn' => fn($r) => (strpos((string) $r->AN, 'PROFUTURO') !== false) ? ((float) $r->AO + (float) $r->AP + (float) $r->AQ) : 0.0],
            ['patron' => '417101%', 'exacto' => false, 'lado' => 'H', 'fn' => fn($r) => (strpos((string) $r->AN, 'PRIMA') !== false) ? ((float) $r->AO + (float) $r->AP + (float) $r->AQ) : 0.0],
            ['patron' => '469901%', 'exacto' => false, 'lado' => 'H', 'fn' => fn($r) => (float) $r->AV],
            ['patron' => '469902',  'exacto' => true,  'lado' => 'H', 'fn' => fn($r) => (float) $r->AX + (float) $r->AY],
            ['patron' => '469903%', 'exacto' => false, 'lado' => 'H', 'fn' => fn($r) => (float) $r->AT],
            ['patron' => '469904%', 'exacto' => false, 'lado' => 'H', 'fn' => fn($r) => (float) $r->AW + (float) $r->AY2],
            ['patron' => '461101%', 'exacto' => false, 'lado' => 'H', 'fn' => fn($r) => (float) $r->AS],
            ['patron' => '411101%', 'exacto' => false, 'lado' => 'H', 'fn' => fn($r) => (float) $r->BE - (float) $r->AD - (float) $r->AB - (float) $r->AC - (float) $r->AD2],
            ['patron' => '141201%', 'exacto' => false, 'lado' => 'H', 'fn' => fn($r) => (float) $r->BB],
            ['patron' => '141101%', 'exacto' => false, 'lado' => 'H', 'fn' => fn($r) => (float) $r->AZ],
            ['patron' => '169201',  'exacto' => true,  'lado' => 'D', 'fn' => fn($r) => (float) $r->R + (float) $r->Q],
        ];

        foreach ($reglasSimples as $regla) {
            foreach ($this->ap_cuentas_modelo($anio, $codEmpr, $modelo, $regla['patron'], $regla['exacto']) as $item) {
                $fn    = $regla['fn'];
                $total = $col->reduce(fn($c, $r) => $c + $fn($r), 0.0);
                if ($total > 0) {
                    $esDebe = ($regla['lado'] === 'D');
                    $det[]  = $this->ap_array_asiento_detalle(
                        $codEmpr, (string) $item->id, (string) $item->nro_cuenta, (string) $item->nombre,
                        $esDebe ? $total : 0.0,
                        $esDebe ? 0.0 : $total,
                        $esDebe ? ($total / $tcVal) : 0.0,
                        $esDebe ? 0.0 : ($total / $tcVal),
                        $linea++,
                        '', '', (string) $item->cuenta_contable_transferencia_debe, (string) $item->cuenta_contable_transferencia_haber
                    );
                }
            }
        }

        [$linea, $det] = $this->ap_generar_destinos($periodo, $codEmpr, $det, $linea);
        $cab           = $this->ap_cabecera_asiento_planilla($periodo, $codEmpr, $det, $tc, 'ASIENTO DE PLANILLAS');

        return ['cabecera' => $cab, 'detalle' => $det];
    }

    /* =========================================================================
     * 03. ASIENTO DE LIQUIDACION (PROV_HABERES_LIQUIDACION)
     * ========================================================================= */

    private function ap_calcular_asiento_liquidacion(array $datosplanilla, ConPeriodo $periodo, string $codEmpr, TipoCambio $tc): array
    {
        $modelo = 'PROV_HABERES_LIQUIDACION';
        $anio   = (int) $periodo->COD_ANIO;
        $tcVal  = (float) $tc->CAN_VENTA_SBS;
        $linea  = 1;
        $det    = [];
        $col    = collect($datosplanilla);

        // 1. Sueldos Liquidación (6211%)
        foreach ($this->ap_cuentas_modelo($anio, $codEmpr, $modelo, '6211%') as $item) {
            $cc = $this->ap_grupo_cc_por_cuenta((string) $item->nro_cuenta, '621101', '621102');
            $filtrados = ($cc !== 'PRODUCCION')
                ? $col->filter(fn($r) => ($r->GrupoCentroCosto ?? '') === $cc)
                : $col->filter(fn($r) => !in_array($r->GrupoCentroCosto ?? '', ['VENTAS', 'ADMINISTRATIVO'], true));

            $total = $filtrados->reduce(function ($carry, $r) {
                return $carry
                    + ((float) $r->I + (float) $r->J + (float) $r->K + (float) $r->L + (float) $r->M + (float) $r->N + (float) $r->O + (float) $r->P)
                    + ((float) $r->T + (float) $r->U + (float) $r->V + (float) $r->W + (float) $r->X + (float) $r->Y + (float) $r->Z)
                    - ((float) $r->BC - (float) $r->W);
            }, 0.0);

            if ($total > 0) {
                $det[] = $this->ap_array_asiento_detalle(
                    $codEmpr, (string) $item->id, (string) $item->nro_cuenta,
                    trim((string) $item->nombre) . ' (' . $cc . ')',
                    $total, 0.0, $total / $tcVal, 0.0, $linea++,
                    '', '', (string) $item->cuenta_contable_transferencia_debe, (string) $item->cuenta_contable_transferencia_haber
                );
            }
        }

        // 2. EsSalud Liquidación (6271%)
        foreach ($this->ap_cuentas_modelo($anio, $codEmpr, $modelo, '6271%') as $item) {
            $cc = $this->ap_grupo_cc_por_cuenta((string) $item->nro_cuenta, '627101', '627102');
            $filtrados = ($cc !== 'PRODUCCION')
                ? $col->filter(fn($r) => ($r->GrupoCentroCosto ?? '') === $cc)
                : $col->filter(fn($r) => !in_array($r->GrupoCentroCosto ?? '', ['VENTAS', 'ADMINISTRATIVO'], true));

            $total = $filtrados->reduce(fn($c, $r) => $c + (float) $r->BF, 0.0);
            if ($total > 0) {
                $det[] = $this->ap_array_asiento_detalle(
                    $codEmpr, (string) $item->id, (string) $item->nro_cuenta,
                    trim((string) $item->nombre) . ' (' . $cc . ')',
                    $total, 0.0, $total / $tcVal, 0.0, $linea++,
                    '', '', (string) $item->cuenta_contable_transferencia_debe, (string) $item->cuenta_contable_transferencia_haber
                );
            }
        }

        // 3. Provisiones revertidas y obligaciones por pagar (mismo orden exacto de meta)
        $reglasLiq = [
            ['patron' => '4115%',   'lado' => 'D', 'fn' => fn($r) => (float) $r->AG + (float) $r->AH],
            ['patron' => '4151%',   'lado' => 'D', 'fn' => fn($r) => (float) $r->AI],
            ['patron' => '4114%',   'lado' => 'D', 'fn' => fn($r) => (float) $r->AJ + (float) $r->AK],
            ['patron' => '401731%', 'lado' => 'H', 'fn' => fn($r) => (float) $r->AR],
            ['patron' => '403101%', 'lado' => 'H', 'fn' => fn($r) => (float) $r->BF],
            ['patron' => '403201%', 'lado' => 'H', 'fn' => fn($r) => (strpos((string) $r->AN, 'ONP') !== false) ? (float) $r->AM : 0.0],
            ['patron' => '417103%', 'lado' => 'H', 'fn' => fn($r) => (strpos((string) $r->AN, 'INTEGRA') !== false) ? ((float) $r->AO + (float) $r->AP + (float) $r->AQ) : 0.0],
            ['patron' => '419101%', 'lado' => 'H', 'fn' => fn($r) => (float) $r->BE],
            ['patron' => '141101%', 'lado' => 'H', 'fn' => fn($r) => (float) $r->AZ + (float) $r->AX],
            ['patron' => '403901%', 'lado' => 'H', 'fn' => fn($r) => (float) $r->AU],
            ['patron' => '417104%', 'lado' => 'H', 'fn' => fn($r) => (strpos((string) $r->AN, 'HABITAT') !== false) ? ((float) $r->AO + (float) $r->AP + (float) $r->AQ) : 0.0],
            ['patron' => '417102%', 'lado' => 'H', 'fn' => fn($r) => (strpos((string) $r->AN, 'PROFUTURO') !== false) ? ((float) $r->AO + (float) $r->AP + (float) $r->AQ) : 0.0],
            ['patron' => '417101%', 'lado' => 'H', 'fn' => fn($r) => (strpos((string) $r->AN, 'PRIMA') !== false) ? ((float) $r->AO + (float) $r->AP + (float) $r->AQ) : 0.0],
        ];

        foreach ($reglasLiq as $regla) {
            foreach ($this->ap_cuentas_modelo($anio, $codEmpr, $modelo, $regla['patron']) as $item) {
                $fn    = $regla['fn'];
                $total = $col->reduce(fn($c, $r) => $c + $fn($r), 0.0);
                if ($total > 0) {
                    $esDebe = ($regla['lado'] === 'D');
                    $det[]  = $this->ap_array_asiento_detalle(
                        $codEmpr, (string) $item->id, (string) $item->nro_cuenta, (string) $item->nombre,
                        $esDebe ? $total : 0.0,
                        $esDebe ? 0.0 : $total,
                        $esDebe ? ($total / $tcVal) : 0.0,
                        $esDebe ? 0.0 : ($total / $tcVal),
                        $linea++,
                        '', '', (string) $item->cuenta_contable_transferencia_debe, (string) $item->cuenta_contable_transferencia_haber
                    );
                }
            }
        }

        [$linea, $det] = $this->ap_generar_destinos($periodo, $codEmpr, $det, $linea);
        $cab           = $this->ap_cabecera_asiento_planilla($periodo, $codEmpr, $det, $tc, 'ASIENTO DE LIQUIDACION');

        return ['cabecera' => $cab, 'detalle' => $det];
    }

    /* =========================================================================
     * MATRIZ DE CALCULO DESDE API PLANTILLA 02 (GRATIFICACION, CTS, VERIFICACION)
     * ========================================================================= */

    /**
     * Obtiene mapa vigente de cargos (distribucion y grupo_centro_costo) desde sqlsrv_p (BDPLAINDUMOL)
     * para garantizar consistencia con "Configuración Centro Costo por Trabajador".
     */
    private function ap_mapa_cargos_bd(string $empresaPlanilla): array
    {
        $porId   = [];
        $porDesc = [];

        if (trim($empresaPlanilla) === '') {
            return ['por_id' => $porId, 'por_desc' => $porDesc];
        }

        $cargos = DB::connection('sqlsrv_p')
            ->table('cargos')
            ->where('codempresa', '=', trim($empresaPlanilla))
            ->get(['id', 'descripcion', 'distribucion', 'grupo_centro_costo']);

        foreach ($cargos as $c) {
            $id   = trim((string) ($c->id ?? ''));
            $desc = mb_strtoupper(trim((string) ($c->descripcion ?? '')), 'UTF-8');
            $info = [
                'distribucion'       => trim((string) ($c->distribucion ?? '')),
                'grupo_centro_costo' => trim((string) ($c->grupo_centro_costo ?? '')),
            ];
            if ($id !== '') {
                $porId[$id] = $info;
            }
            if ($desc !== '') {
                if (!isset($porDesc[$desc]) || ($porDesc[$desc]['distribucion'] === '' && $info['distribucion'] !== '')) {
                    $porDesc[$desc] = $info;
                }
            }
        }

        return ['por_id' => $porId, 'por_desc' => $porDesc];
    }

    /**
     * Enriquece la lista de vacaciones del API con distribucion y grupo_centro_costo vigentes en BDPLAINDUMOL.
     */
    private function ap_enriquecer_vacaciones_centros_costo(array $valoresPlanillaVa, string $empresaPlanilla): array
    {
        if (empty($valoresPlanillaVa['listadata']) || !is_array($valoresPlanillaVa['listadata'])) {
            return $valoresPlanillaVa;
        }

        $mapa = $this->ap_mapa_cargos_bd($empresaPlanilla);
        foreach ($valoresPlanillaVa['listadata'] as &$row) {
            if (!is_array($row)) {
                continue;
            }
            $cargoId  = trim((string) ($row['cargo_id'] ?? ''));
            $cargoTxt = mb_strtoupper(trim((string) ($row['Cargo'] ?? '')), 'UTF-8');
            $info     = ($cargoId !== '' && isset($mapa['por_id'][$cargoId]))
                ? $mapa['por_id'][$cargoId]
                : ($cargoTxt !== '' && isset($mapa['por_desc'][$cargoTxt]) ? $mapa['por_desc'][$cargoTxt] : null);

            if ($info) {
                if ($info['distribucion'] !== '') {
                    $row['CentroCosto'] = $info['distribucion'];
                }
                if ($info['grupo_centro_costo'] !== '') {
                    $row['GrupoCentroCosto'] = $info['grupo_centro_costo'];
                }
            }
        }
        unset($row);

        return $valoresPlanillaVa;
    }

    private function ap_array_calculo(array $valoresPlanilla, string $empresaPlanilla = ''): array
    {
        $listatrabajadores     = $valoresPlanilla['listatrabajadores'] ?? [];
        $datosListaTrabPla     = $valoresPlanilla['datosListaTrabPla'] ?? [];
        $l_ingresos            = $valoresPlanilla['l_ingresos'] ?? [];
        $datosListaResumTrab   = $valoresPlanilla['datosListaResumTrab'] ?? [];
        $datosListaHExtrasTrab = $valoresPlanilla['datosListaHExtrasTrab'] ?? [];
        $mapaCargosBd          = $this->ap_mapa_cargos_bd($empresaPlanilla);

        // Indexar por id_buscar para O(1) y evitar O(N^2) con array_search
        $mapResum = [];
        foreach ($datosListaResumTrab as $r) {
            if (isset($r['id_buscar'])) {
                $mapResum[$r['id_buscar']] = (float) ($r['cantdias'] ?? 0);
            }
        }
        $mapHExtras = [];
        foreach ($datosListaHExtrasTrab as $h) {
            if (isset($h['id_buscar'])) {
                $mapHExtras[$h['id_buscar']] = $h;
            }
        }
        $mapTrabPla = [];
        foreach ($datosListaTrabPla as $tp) {
            if (isset($tp['id_buscar'])) {
                $mapTrabPla[$tp['id_buscar']] = (float) ($tp['rubmonto'] ?? 0);
            }
        }

        $clavesAA_AS = [];
        for ($i = 0; $i <= 18; $i++) {
            $clavesAA_AS[] = 'A' . chr(65 + $i);
        }

        $resultado = [];
        foreach ($listatrabajadores as $idxTrab => $item) {
            $plaId  = $item['planilla_id'] ?? '';
            $trabId = $item['trabajador_id'] ?? '';

            $imp06 = $mapResum["{$plaId}-{$trabId}-26"] ?? 0.0;
            $imp07 = $mapResum["{$plaId}-{$trabId}-05"] ?? 0.0;
            $imp08 = $mapResum["{$plaId}-{$trabId}-23"] ?? 0.0;
            $imp09 = $mapResum["{$plaId}-{$trabId}-28"] ?? 0.0;
            $imp10 = $mapResum["{$plaId}-{$trabId}-07"] ?? 0.0;
            $imp11 = $mapResum["{$plaId}-{$trabId}-20"] ?? 0.0;
            $imp12 = $mapResum["{$plaId}-{$trabId}-22"] ?? 0.0;
            $imp13 = $mapResum["{$plaId}-{$trabId}-21"] ?? 0.0;
            $imp14 = $mapResum["{$plaId}-{$trabId}-01"] ?? 0.0;

            $sumDiasNoLab = $imp06 + $imp07 + $imp08 + $imp09 + $imp10 + $imp11 + $imp12 + $imp13 + $imp14;

            $heRow    = $mapHExtras["{$plaId}-{$trabId}"] ?? null;
            $cantHE25 = $heRow ? ((float) ($heRow['HE25'] ?? 0) / 60.0) : 0.0;
            $cantHE35 = $heRow ? ((float) ($heRow['HE35'] ?? 0) / 60.0) : 0.0;
            $cantHENT = $heRow ? ((float) ($heRow['HNOCT'] ?? 0) / 60.0) : 0.0;
            $cantHEFE = $heRow ? ((float) ($heRow['HFER'] ?? 0) / 60.0) : 0.0;

            $ingresosCols  = [];
            foreach ($clavesAA_AS as $k) {
                $ingresosCols[$k] = 0.0;
            }
            $sumImporteIng = 0.0;
            $indexClave    = 0;

            foreach ($l_ingresos as $item2) {
                $rubId      = $item2['id'] ?? '';
                $importePla = $mapTrabPla["{$plaId}-{$trabId}-{$rubId}"] ?? 0.0;
                if ($indexClave < count($clavesAA_AS)) {
                    $ingresosCols[$clavesAA_AS[$indexClave]] = $importePla;
                    $indexClave++;
                }
                $sumImporteIng += $importePla;
            }

            $fila = [
                'A' => $idxTrab + 1,
                'B' => trim(($item['appat'] ?? '') . ' ' . ($item['apmat'] ?? '') . ' ' . ($item['nomt'] ?? '')),
                'C' => $item['trab_num_doc'] ?? '',
                'D' => $item['fechanacimiento'] ?? '',
                'E' => $item['fechaingreso'] ?? '',
                'F' => $item['dlab_centro'] ?? '',
                'G' => $item['dlab_gerencia'] ?? '',
                'H' => $item['dlab_area'] ?? '',
                'I' => $item['dlab_nomb_cargo'] ?? '',
                'J' => (float) ($item['remuneracion'] ?? 0),
                'K' => (float) ($item['jlab_basedias'] ?? 0),
                'L' => (float) ($item['jlab_horas_lab'] ?? 0),
                'M' => $sumDiasNoLab,
                'N' => $imp06,
                'O' => $imp07,
                'P' => $imp08,
                'Q' => $imp09,
                'R' => $imp10,
                'S' => $imp11,
                'T' => $imp12,
                'U' => $imp13,
                'V' => $imp14,
                'W' => $cantHE25,
                'X' => $cantHE35,
                'Y' => $cantHENT,
                'Z' => $cantHEFE,
            ] + $ingresosCols;

            $cargoIdFila   = trim((string) ($item['cargo_id'] ?? ''));
            $cargoDescFila = mb_strtoupper(trim((string) ($item['Cargo'] ?? '')), 'UTF-8');
            $cargoBdInfo   = ($cargoIdFila !== '' && isset($mapaCargosBd['por_id'][$cargoIdFila]))
                ? $mapaCargosBd['por_id'][$cargoIdFila]
                : ($cargoDescFila !== '' && isset($mapaCargosBd['por_desc'][$cargoDescFila]) ? $mapaCargosBd['por_desc'][$cargoDescFila] : null);

            $centroCostoRes = ($cargoBdInfo && $cargoBdInfo['distribucion'] !== '')
                ? $cargoBdInfo['distribucion']
                : trim((string) ($item['distribucion'] ?? ''));
            $grupoCcRes = ($cargoBdInfo && $cargoBdInfo['grupo_centro_costo'] !== '')
                ? $cargoBdInfo['grupo_centro_costo']
                : trim((string) ($item['grupo_centro_costo'] ?? ''));

            $fila['AT']               = $sumImporteIng;
            $fila['GrupoCentroCosto'] = $grupoCcRes;
            $fila['CentroCosto']      = $centroCostoRes;
            $fila['Sede']             = $item['Sede'] ?? '';
            $fila['Cargo']            = $item['Cargo'] ?? '';
            $fila['fechaingreso']     = $item['fechaingreso'] ?? '';

            $resultado[] = $fila;
        }

        return $resultado;
    }

    /**
     * Obtiene la colección de ajustes de VERIFICACION cruzados con grupo_centro_costo de BDPLAINDUMOL.
     */
    private function ap_obtener_ajustes_verificacion(ConPeriodo $periodo, string $codEmpr, string $empresaPlanilla): Collection
    {
        $verificaciones = VerificacionPlanilla::where('TXT_ANIO', '=', $periodo->COD_ANIO)
            ->select('COD_TRABAJADOR', 'GRATIFICACION', 'BONIFICACION', 'CTS')
            ->where('EMPRESA_ID', '=', $codEmpr)
            ->where('TXT_PERIODO', '=', $periodo->COD_ANIO . $periodo->COD_MES)
            ->where('NOTA', '=', 'AJUSTE' . $periodo->COD_MES)
            ->get();

        $dnis = $verificaciones->pluck('COD_TRABAJADOR')->unique()->filter()->values()->all();
        if (empty($dnis) || $empresaPlanilla === '') {
            return $verificaciones->map(function ($item) {
                $item->grupo_centro_costo = null;
                return $item;
            });
        }

        $trabajadores = TrabajadorCentroCosto::whereIn('dni', $dnis)
            ->where('codempresa', '=', $empresaPlanilla)
            ->select('dni', 'grupo_centro_costo')
            ->get()
            ->keyBy('dni');

        return $verificaciones->map(function ($item) use ($trabajadores) {
            $trab = $trabajadores->get($item->COD_TRABAJADOR);
            $item->grupo_centro_costo = $trab ? $trab->grupo_centro_costo : null;
            return $item;
        });
    }

    /* =========================================================================
     * 04. ASIENTO DE GRATIFICACION (PROV_HABERES_GRATIFICACION)
     * ========================================================================= */

    private function ap_calcular_asiento_gratificacion(
        array $datosplanilla,
        ConPeriodo $periodo,
        string $codEmpr,
        TipoCambio $tc,
        Collection $listaajustes
    ): array {
        $modelo = 'PROV_HABERES_GRATIFICACION';
        $anio   = (int) $periodo->COD_ANIO;
        $tcVal  = (float) $tc->CAN_VENTA;
        $linea  = 1;
        $det    = [];

        $sumarRmItem = function (array $p): float {
            return (float) ($p['AA'] ?? 0) + (float) ($p['AB'] ?? 0) + (float) ($p['AC'] ?? 0) + (float) ($p['AD'] ?? 0)
                + (float) ($p['AE'] ?? 0) + (float) ($p['AF'] ?? 0) + (float) ($p['AG'] ?? 0) + (float) ($p['AH'] ?? 0)
                + (float) ($p['AI'] ?? 0) + (float) ($p['AJ'] ?? 0) + (float) ($p['AK'] ?? 0) + (float) ($p['AL'] ?? 0)
                + (float) ($p['AM'] ?? 0) + (float) ($p['AN'] ?? 0) + (float) ($p['AO'] ?? 0);
        };
        $sumarDiasItem = function (array $p): float {
            return (float) ($p['K'] ?? 0) + (float) ($p['N'] ?? 0) + (float) ($p['P'] ?? 0) + (float) ($p['Q'] ?? 0)
                + (float) ($p['S'] ?? 0) + (float) ($p['U'] ?? 0) + (float) ($p['T'] ?? 0);
        };

        // 1. Gratificación (6214%)
        foreach ($this->ap_cuentas_modelo($anio, $codEmpr, $modelo, '6214%') as $item) {
            $cc    = $this->ap_grupo_cc_por_cuenta((string) $item->nro_cuenta, '621401', '621402');
            $total = 0.0;

            foreach ($datosplanilla as $p) {
                $pertenece = ($cc !== 'PRODUCCION')
                    ? (($p['GrupoCentroCosto'] ?? '') === $cc)
                    : !in_array($p['GrupoCentroCosto'] ?? '', ['VENTAS', 'ADMINISTRATIVO'], true);
                if ($pertenece) {
                    $total += ($sumarRmItem($p) / 180.0) * $sumarDiasItem($p);
                }
            }

            $ajusteGrati = (float) $listaajustes
                ->filter(fn($aj) => ($aj->grupo_centro_costo ?? '') === $cc && isset($aj->GRATIFICACION))
                ->sum('GRATIFICACION');

            $total += $ajusteGrati;

            if ($total > 0) {
                $det[] = $this->ap_array_asiento_detalle(
                    $codEmpr, (string) $item->id, (string) $item->nro_cuenta,
                    trim((string) $item->nombre) . ' (' . $cc . ')',
                    $total, 0.0, $total / $tcVal, 0.0, $linea++,
                    '', '', (string) $item->cuenta_contable_transferencia_debe, (string) $item->cuenta_contable_transferencia_haber
                );
            }
        }

        // 2. Bonificación extraordinaria 9% (6221%)
        foreach ($this->ap_cuentas_modelo($anio, $codEmpr, $modelo, '6221%') as $item) {
            $cc    = $this->ap_grupo_cc_por_cuenta((string) $item->nro_cuenta, '622101', '622102');
            $total = 0.0;

            foreach ($datosplanilla as $p) {
                $pertenece = ($cc !== 'PRODUCCION')
                    ? (($p['GrupoCentroCosto'] ?? '') === $cc)
                    : !in_array($p['GrupoCentroCosto'] ?? '', ['VENTAS', 'ADMINISTRATIVO'], true);
                if ($pertenece) {
                    $total += ($sumarRmItem($p) / 180.0) * $sumarDiasItem($p);
                }
            }

            $ajusteGrati = (float) $listaajustes
                ->filter(fn($aj) => ($aj->grupo_centro_costo ?? '') === $cc && isset($aj->GRATIFICACION))
                ->sum('GRATIFICACION');

            $total = ($total + $ajusteGrati) * 0.09;

            if ($total > 0) {
                $det[] = $this->ap_array_asiento_detalle(
                    $codEmpr, (string) $item->id, (string) $item->nro_cuenta,
                    trim((string) $item->nombre) . ' (' . $cc . ')',
                    $total, 0.0, $total / $tcVal, 0.0, $linea++,
                    '', '', (string) $item->cuenta_contable_transferencia_debe, (string) $item->cuenta_contable_transferencia_haber
                );
            }
        }

        // 3. Gratificaciones por pagar (411401% -> Haber por el total Debe acumulado)
        $ctaPagar = $this->ap_cuentas_modelo($anio, $codEmpr, $modelo, '411401%')->first();
        $totalDebe = array_reduce($det, fn($c, $d) => $c + (float) $d['CAN_DEBE_MN'], 0.0);
        if ($ctaPagar && $totalDebe > 0) {
            $det[] = $this->ap_array_asiento_detalle(
                $codEmpr, (string) $ctaPagar->id, (string) $ctaPagar->nro_cuenta, (string) $ctaPagar->nombre,
                0.0, $totalDebe, 0.0, $totalDebe / $tcVal, $linea++,
                '', '', (string) $ctaPagar->cuenta_contable_transferencia_debe, (string) $ctaPagar->cuenta_contable_transferencia_haber
            );
        }

        [$linea, $det] = $this->ap_generar_destinos($periodo, $codEmpr, $det, $linea);
        $cab           = $this->ap_cabecera_asiento_planilla($periodo, $codEmpr, $det, $tc, 'ASIENTO DE GRATIFICACION');

        return ['cabecera' => $cab, 'detalle' => $det];
    }

    /* =========================================================================
     * 05. ASIENTO DE CTS (PROV_HABERES_CTS)
     * ========================================================================= */

    private function ap_calcular_asiento_cts(
        array $datosplanilla,
        ConPeriodo $periodo,
        string $codEmpr,
        TipoCambio $tc,
        ?PlanillaGratificacion $planillaGratificacion,
        Collection $listaajustes
    ): array {
        $modelo = 'PROV_HABERES_CTS';
        $anio   = (int) $periodo->COD_ANIO;
        $tcVal  = (float) $tc->CAN_VENTA;
        $linea  = 1;
        $det    = [];

        $dnis     = array_values(array_filter(array_column($datosplanilla, 'C')));
        $mapGrati = [];

        if ($planillaGratificacion && !empty($dnis)) {
            $lgratificaciones = DB::connection('sqlsrv_p')->table('planillagratificacionesdetalles')
                ->join('trabajadores', 'trabajadores.id', '=', 'planillagratificacionesdetalles.trabajador_id')
                ->join('cargos', 'cargos.id', '=', 'trabajadores.cargo_id')
                ->join('centrocostos', 'centrocostos.id', '=', 'cargos.centrocostos_id')
                ->where('planillagratificacionesdetalles.activo', '=', 1)
                ->whereIn('trabajadores.dni', $dnis)
                ->where('planillagratificacionesdetalles.planillagratificacion_id', '=', $planillaGratificacion->id)
                ->select(
                    'planillagratificacionesdetalles.netototal',
                    'planillagratificacionesdetalles.importe',
                    'planillagratificacionesdetalles.total',
                    'planillagratificacionesdetalles.dni'
                )
                ->get();

            foreach ($lgratificaciones as $g) {
                $dniKey = trim((string) $g->dni);
                if (!isset($mapGrati[$dniKey])) {
                    $mapGrati[$dniKey] = (float) $g->importe;
                }
            }
        }

        foreach ($datosplanilla as &$persona) {
            $dniKey               = trim((string) ($persona['C'] ?? ''));
            $persona['netototal'] = $mapGrati[$dniKey] ?? 0.0;
        }
        unset($persona);

        // 1. Gasto CTS (6291%)
        foreach ($this->ap_cuentas_modelo($anio, $codEmpr, $modelo, '6291%') as $item) {
            $cc    = $this->ap_grupo_cc_por_cuenta((string) $item->nro_cuenta, '629101', '629102');
            $total = 0.0;

            foreach ($datosplanilla as $p) {
                $pertenece = ($cc !== 'PRODUCCION')
                    ? (($p['GrupoCentroCosto'] ?? '') === $cc)
                    : !in_array($p['GrupoCentroCosto'] ?? '', ['VENTAS', 'ADMINISTRATIVO'], true);

                if ($pertenece) {
                    $rm = (float) ($p['AA'] ?? 0) + (float) ($p['AB'] ?? 0) + (float) ($p['AC'] ?? 0) + (float) ($p['AD'] ?? 0)
                        + (float) ($p['AE'] ?? 0) + (float) ($p['AF'] ?? 0) + (float) ($p['AG'] ?? 0) + (float) ($p['AH'] ?? 0)
                        + (float) ($p['AI'] ?? 0) + (float) ($p['AJ'] ?? 0) + (float) ($p['AK'] ?? 0) + (float) ($p['AL'] ?? 0)
                        + (float) ($p['AM'] ?? 0) + (float) ($p['AN'] ?? 0) + (float) ($p['AO'] ?? 0);

                    $dias = (float) ($p['K'] ?? 0) + (float) ($p['N'] ?? 0) + (float) ($p['P'] ?? 0) + (float) ($p['Q'] ?? 0)
                        + (float) ($p['S'] ?? 0) + (float) ($p['U'] ?? 0) + (float) ($p['T'] ?? 0);

                    $total += (($rm + ((float) $p['netototal'] / 6.0)) / 360.0) * $dias;
                }
            }

            $ajusteCts = (float) $listaajustes
                ->filter(fn($aj) => ($aj->grupo_centro_costo ?? '') === $cc && isset($aj->CTS))
                ->sum('CTS');

            $total += $ajusteCts;

            if ($total > 0) {
                $det[] = $this->ap_array_asiento_detalle(
                    $codEmpr, (string) $item->id, (string) $item->nro_cuenta,
                    trim((string) $item->nombre) . ' (' . $cc . ')',
                    $total, 0.0, $total / $tcVal, 0.0, $linea++,
                    '', '', (string) $item->cuenta_contable_transferencia_debe, (string) $item->cuenta_contable_transferencia_haber
                );
            }
        }

        // 2. CTS por pagar (415101% -> Haber)
        $ctaPagar  = $this->ap_cuentas_modelo($anio, $codEmpr, $modelo, '415101%')->first();
        $totalDebe = array_reduce($det, fn($c, $d) => $c + (float) $d['CAN_DEBE_MN'], 0.0);
        if ($ctaPagar && $totalDebe > 0) {
            $det[] = $this->ap_array_asiento_detalle(
                $codEmpr, (string) $ctaPagar->id, (string) $ctaPagar->nro_cuenta, (string) $ctaPagar->nombre,
                0.0, $totalDebe, 0.0, $totalDebe / $tcVal, $linea++,
                '', '', (string) $ctaPagar->cuenta_contable_transferencia_debe, (string) $ctaPagar->cuenta_contable_transferencia_haber
            );
        }

        [$linea, $det] = $this->ap_generar_destinos($periodo, $codEmpr, $det, $linea);
        $cab           = $this->ap_cabecera_asiento_planilla($periodo, $codEmpr, $det, $tc, 'ASIENTO DE CTS');

        return ['cabecera' => $cab, 'detalle' => $det];
    }

    /* =========================================================================
     * 06. ASIENTO DE VACACIONES (PROV_HABERES_VACACIONES)
     * ========================================================================= */

    private function ap_calcular_asiento_vacaciones(
        array $valoresPlanillaVa,
        array $noEnArray02,
        ConPeriodo $periodo,
        string $codEmpr,
        TipoCambio $tc,
        PeriodoPlanilla $periodoPla,
        string $empresaPlanilla
    ): array {
        $modelo    = 'PROV_HABERES_VACACIONES';
        $anio      = (int) $periodo->COD_ANIO;
        $tcVal     = (float) $tc->CAN_VENTA;
        $linea     = 1;
        $det       = [];
        $listaData = $valoresPlanillaVa['listadata'] ?? [];

        // 1. Vacaciones devengadas (6215%)
        foreach ($this->ap_cuentas_modelo($anio, $codEmpr, $modelo, '6215%') as $item) {
            $cc = $this->ap_grupo_cc_por_cuenta((string) $item->nro_cuenta, '621501', '621502');

            $activosFiltrados = array_values(array_filter($listaData, function ($itemf1) use ($cc) {
                if (!isset($itemf1['GrupoCentroCosto'])) {
                    return false;
                }
                return ($cc !== 'PRODUCCION')
                    ? ($itemf1['GrupoCentroCosto'] === $cc)
                    : !in_array($itemf1['GrupoCentroCosto'], ['VENTAS', 'ADMINISTRATIVO'], true);
            }));

            $total = 0.0;
            foreach ($activosFiltrados as $itemsi) {
                $multiploDias = $this->ap_buscar_trabajadores_medio_tiempo((string) ($itemsi['dni_trab'] ?? ''), 2.5);
                if (!empty($itemsi['fechaingreso'])) {
                    $date = new DateTime((string) $itemsi['fechaingreso']);
                    if ((int) $periodoPla->anio === (int) $date->format('Y') && (int) $periodoPla->mes === (int) $date->format('m')) {
                        $ultimoDiaMes  = $date->format('Y-m-t');
                        $fechaActual   = new DateTime((string) $itemsi['fechaingreso']);
                        $fechaFinalMes = new DateTime($ultimoDiaMes);
                        $diferencia    = $fechaFinalMes->diff($fechaActual)->days;
                        $multiploDias  = round(2.5 / 30 * $diferencia, 2);
                    }
                }
                if (isset($itemsi['remuncomputable'])) {
                    $sueldo  = (float) $itemsi['remuncomputable'];
                    $calculo = ($sueldo / 30.0) * $multiploDias;
                    $total  += round($calculo, 2);
                }
            }

            $liqFiltrados = array_values(array_filter($noEnArray02, function ($itemf) use ($cc) {
                if (!isset($itemf->GrupoCentroCosto)) {
                    return false;
                }
                return ($cc !== 'PRODUCCION')
                    ? ($itemf->GrupoCentroCosto === $cc)
                    : !in_array($itemf->GrupoCentroCosto, ['VENTAS', 'ADMINISTRATIVO'], true);
            }));

            foreach ($liqFiltrados as $itemno) {
                $datei = new DateTime((string) $itemno->D);
                $datee = new DateTime((string) $itemno->E);

                if ((int) $periodoPla->anio !== (int) $datei->format('Y') || (int) $periodoPla->mes !== (int) $datei->format('m')) {
                    $dateInicioMes = (clone $datee)->modify('first day of this month')->format('Y-m-d');
                    $diferencia    = (new DateTime((string) $itemno->E))->diff(new DateTime($dateInicioMes))->days;
                    $multiploDias  = round(2.5 / 30 * $diferencia, 2);

                    $mesAnterior   = (int) $periodoPla->mes - 1;
                    $anioAnterior  = (int) $periodoPla->anio;
                    if ($mesAnterior <= 0) {
                        $mesAnterior  = 12;
                        $anioAnterior = $anioAnterior - 1;
                    }
                    $fechaInicioAnte = $anioAnterior . '-' . $mesAnterior . '-01';

                    $trabajador = Trabajador::where('codempresa', '=', $empresaPlanilla)
                        ->where('dni', '=', $itemno->C)
                        ->first();

                    if ($trabajador) {
                        $remuneracion = RemuneracionPlanilla::where('codempresa', '=', $empresaPlanilla)
                            ->where('trabajador_id', '=', $trabajador->id)
                            ->first();

                        if ($remuneracion) {
                            $endpoint        = "obetener-remuneracion-computable-api/{$trabajador->id}/{$remuneracion->importe}/{$itemno->D}/{$fechaInicioAnte}/{$empresaPlanilla}";
                            $remunComputable = $this->ap_buscar_planilla_curl($endpoint);

                            if (isset($remunComputable['remuncomputable'])) {
                                $asigFam = PlanillaTrabajadorDetalle::where('trabajador_id', '=', $trabajador->id)
                                    ->where('codigortps', '=', '201')
                                    ->orderBy('ctrl_user_ins', 'desc')
                                    ->first();

                                $sueldo = (float) $remunComputable['remuncomputable'];
                                if ($asigFam !== null) {
                                    $sueldo += (float) $asigFam->rubmonto;
                                }
                                $calculo = ($sueldo / 30.0) * $multiploDias;
                                $total  += round($calculo, 2);
                            }
                        }
                    }
                }
            }

            if ($total > 0) {
                $det[] = $this->ap_array_asiento_detalle(
                    $codEmpr, (string) $item->id, (string) $item->nro_cuenta,
                    trim((string) $item->nombre) . ' (' . $cc . ')',
                    $total, 0.0, $total / $tcVal, 0.0, $linea++,
                    '', '', (string) $item->cuenta_contable_transferencia_debe, (string) $item->cuenta_contable_transferencia_haber
                );
            }
        }

        // 2. Vacaciones por pagar (411501% -> Haber)
        $ctaPagar  = $this->ap_cuentas_modelo($anio, $codEmpr, $modelo, '411501%')->first();
        $totalDebe = array_reduce($det, fn($c, $d) => $c + (float) $d['CAN_DEBE_MN'], 0.0);
        if ($ctaPagar && $totalDebe > 0) {
            $det[] = $this->ap_array_asiento_detalle(
                $codEmpr, (string) $ctaPagar->id, (string) $ctaPagar->nro_cuenta, (string) $ctaPagar->nombre,
                0.0, $totalDebe, 0.0, $totalDebe / $tcVal, $linea++,
                '', '', (string) $ctaPagar->cuenta_contable_transferencia_debe, (string) $ctaPagar->cuenta_contable_transferencia_haber
            );
        }

        [$linea, $det] = $this->ap_generar_destinos($periodo, $codEmpr, $det, $linea);
        $cab           = $this->ap_cabecera_asiento_planilla($periodo, $codEmpr, $det, $tc, 'ASIENTO DE VACACIONES');

        return ['cabecera' => $cab, 'detalle' => $det];
    }

    /* =========================================================================
     * 01. VERIFICACION Y GENERACION DE AJUSTES (TABLA VERIFICACION)
     * ========================================================================= */

    private function ap_procesar_verificacion_periodo(
        array $datosplanilla,
        ConPeriodo $periodo,
        ?PlanillaGratificacion $planillaGratificacion,
        ConPeriodo $periodoActual,
        array $datosplanillali,
        string $empresaPlanilla,
        string $codEmpr,
        string $idperiodoOriginal
    ): void {
        $anio = (int) $periodoActual->COD_ANIO;
        $dnis = array_values(array_filter(array_column($datosplanilla, 'C')));

        $lgratificaciones = [];
        if ($planillaGratificacion && !empty($dnis)) {
            $lgratificaciones = DB::connection('sqlsrv_p')->table('planillagratificacionesdetalles')
                ->join('trabajadores', 'trabajadores.id', '=', 'planillagratificacionesdetalles.trabajador_id')
                ->join('cargos', 'cargos.id', '=', 'trabajadores.cargo_id')
                ->join('centrocostos', 'centrocostos.id', '=', 'cargos.centrocostos_id')
                ->where('planillagratificacionesdetalles.activo', '=', 1)
                ->whereIn('trabajadores.dni', $dnis)
                ->where('planillagratificacionesdetalles.planillagratificacion_id', '=', $planillaGratificacion->id)
                ->select(
                    'planillagratificacionesdetalles.netototal',
                    'planillagratificacionesdetalles.total',
                    'planillagratificacionesdetalles.importe',
                    'planillagratificacionesdetalles.dni'
                )
                ->get()
                ->toArray();
        }

        $swcts       = 0;
        $planillacts = null;
        if ((int) $periodoActual->COD_MES === 5 || (int) $periodoActual->COD_MES === 11) {
            $periodoP = PeriodoPlanilla::where('anio', '=', $anio)
                ->where('mes', '=', (int) $periodoActual->COD_MES)
                ->where('codempresa', '=', $empresaPlanilla)
                ->first();
            if ($periodoP) {
                $planillacts = PlanillaCts::where('periodo_id', '=', $periodoP->id)
                    ->where('activo', '=', 1)
                    ->first();
                if ($planillacts) {
                    $swcts = 1;
                }
            }
        }

        $swmesgrati = 0;
        if ((int) $periodo->COD_ANIO === $anio && ((int) $periodoActual->COD_MES === 7 || (int) $periodoActual->COD_MES === 12)) {
            $swmesgrati = 1;
        }

        $insertarVerificacion = function (array $campos): void {
            $v                    = new VerificacionPlanilla();
            $v->COD_PERIODO       = $campos['COD_PERIODO'];
            $v->TXT_PERIODO       = $campos['TXT_PERIODO'];
            $v->ESTADO            = $campos['ESTADO'];
            $v->COD_TRABAJADOR    = $campos['COD_TRABAJADOR'];
            $v->TXT_TRABAJADOR    = $campos['TXT_TRABAJADOR'];
            $v->GRATIFICACION     = $campos['GRATIFICACION'];
            $v->BONIFICACION      = $campos['BONIFICACION'];
            $v->TOTALGRATIFICACION = $campos['TOTALGRATIFICACION'];
            $v->CTS               = $campos['CTS'];
            $v->CENTROCOSTO       = $campos['CENTROCOSTO'];
            $v->NOTA              = $campos['NOTA'];
            $v->SEDE              = $campos['SEDE'];
            $v->TXT_ANIO          = $campos['TXT_ANIO'];
            $v->GRUPOCOSTO        = $campos['GRUPOCOSTO'];
            $v->EMPRESA_ID        = $campos['EMPRESA_ID'];
            $v->save();
        };

        // 1. PAGO Y AJUSTE DE GRATIFICACION (meses 7 y 12)
        if ($swmesgrati === 1) {
            $listagratificacion = DB::connection('sqlsrv_p')
                ->table('planillagratificaciones as pg')
                ->select(
                    'pgd.*',
                    'c.distribucion',
                    'c.grupo_centro_costo',
                    DB::raw("CASE WHEN ISNULL(c.Sede,'') = 'ADMIN' THEN c.Sede ELSE locales.nombre END AS Sede"),
                    't.apellidopaterno as appat',
                    't.apellidomaterno as apmat',
                    't.dni',
                    't.nombres as nomt'
                )
                ->join('planillagratificacionesdetalles as pgd', 'pg.id', '=', 'pgd.planillagratificacion_id')
                ->join('trabajadores as t', 't.id', '=', 'pgd.trabajador_id')
                ->join('cargos as c', 'c.id', '=', 't.cargo_id')
                ->join('locales', 'locales.id', '=', 't.local_id')
                ->where('pg.anio', '=', $periodoActual->COD_ANIO)
                ->where('pg.codempresa', '=', $empresaPlanilla)
                ->where('pg.activo', '=', 1)
                ->where('pgd.activo', '=', 1)
                ->where('pgd.indpendiente', '=', 0)
                ->get();

            foreach ($listagratificacion as $itempla) {
                $imp  = -abs((float) $itempla->importe);
                $bono = -abs((float) $itempla->bonoextra);
                $insertarVerificacion([
                    'COD_PERIODO'        => $periodo->COD_PERIODO,
                    'TXT_PERIODO'        => $periodo->COD_ANIO . $periodo->COD_MES,
                    'ESTADO'             => 'ACTIVO',
                    'COD_TRABAJADOR'     => $itempla->dni,
                    'TXT_TRABAJADOR'     => trim($itempla->appat . ' ' . $itempla->apmat . ' ' . $itempla->nomt),
                    'GRATIFICACION'      => $imp,
                    'BONIFICACION'       => $bono,
                    'TOTALGRATIFICACION' => $imp + $bono,
                    'CTS'                => 0,
                    'CENTROCOSTO'        => $itempla->distribucion,
                    'NOTA'               => 'PAGOGRATI',
                    'SEDE'               => $itempla->Sede,
                    'TXT_ANIO'           => $anio,
                    'GRUPOCOSTO'         => $itempla->grupo_centro_costo,
                    'EMPRESA_ID'         => $codEmpr,
                ]);
            }

            $ajustegrati = DB::table('VERIFICACION')
                ->select('COD_TRABAJADOR', 'TXT_TRABAJADOR', DB::raw('SUM(GRATIFICACION) as GRATIFICACION'), DB::raw('SUM(BONIFICACION) as BONIFICACION'))
                ->where('TXT_ANIO', '=', $periodoActual->COD_ANIO)
                ->where('TXT_PERIODO', '<=', $periodoActual->COD_ANIO . $periodoActual->COD_MES)
                ->where('EMPRESA_ID', '=', $codEmpr)
                ->groupBy('COD_TRABAJADOR', 'TXT_TRABAJADOR')
                ->havingRaw('SUM(GRATIFICACION) <> 0 OR SUM(BONIFICACION) <> 0')
                ->get();

            foreach ($ajustegrati as $itempla) {
                $trabajadorlist = DB::table('VERIFICACION')
                    ->where('COD_TRABAJADOR', '=', $itempla->COD_TRABAJADOR)
                    ->where('EMPRESA_ID', '=', $codEmpr)
                    ->orderBy('TXT_PERIODO', 'DESC')
                    ->first();

                if ($trabajadorlist) {
                    $g = (float) $itempla->GRATIFICACION * -1;
                    $b = (float) $itempla->BONIFICACION * -1;
                    $insertarVerificacion([
                        'COD_PERIODO'        => $periodoActual->COD_PERIODO,
                        'TXT_PERIODO'        => $periodoActual->COD_ANIO . $periodoActual->COD_MES,
                        'ESTADO'             => 'ACTIVO',
                        'COD_TRABAJADOR'     => $itempla->COD_TRABAJADOR,
                        'TXT_TRABAJADOR'     => $itempla->TXT_TRABAJADOR,
                        'GRATIFICACION'      => $g,
                        'BONIFICACION'       => $b,
                        'TOTALGRATIFICACION' => $g + $b,
                        'CTS'                => 0,
                        'CENTROCOSTO'        => $trabajadorlist->CENTROCOSTO,
                        'NOTA'               => 'AJUSTEGRATI',
                        'SEDE'               => $trabajadorlist->SEDE,
                        'TXT_ANIO'           => $trabajadorlist->TXT_ANIO,
                        'GRUPOCOSTO'         => $trabajadorlist->GRUPOCOSTO,
                        'EMPRESA_ID'         => $codEmpr,
                    ]);
                }
            }
        }

        // 2. PAGO Y AJUSTE DE CTS (meses 5 y 11)
        if ($swcts === 1 && $planillacts) {
            foreach ($datosplanilla as $itempla) {
                $dni = $itempla['C'];
                $pagodetalle = PlanillaCtsDetalle::where('planillacts_id', '=', $planillacts->id)
                    ->where('indpendiente', '=', 0)
                    ->where('dni', '=', $dni)
                    ->first();

                if ($pagodetalle !== null) {
                    $insertarVerificacion([
                        'COD_PERIODO'        => $periodo->COD_PERIODO,
                        'TXT_PERIODO'        => $periodo->COD_ANIO . $periodo->COD_MES,
                        'ESTADO'             => 'ACTIVO',
                        'COD_TRABAJADOR'     => $dni,
                        'TXT_TRABAJADOR'     => $itempla['B'],
                        'GRATIFICACION'      => 0,
                        'BONIFICACION'       => 0,
                        'TOTALGRATIFICACION' => 0,
                        'CTS'                => -abs((float) $pagodetalle->netototal),
                        'CENTROCOSTO'        => $itempla['CentroCosto'],
                        'NOTA'               => 'PAGOCTS',
                        'SEDE'               => $itempla['Sede'],
                        'TXT_ANIO'           => $anio,
                        'GRUPOCOSTO'         => $itempla['GrupoCentroCosto'],
                        'EMPRESA_ID'         => $codEmpr,
                    ]);

                    $sumaCTSa = (float) VerificacionPlanilla::where('COD_TRABAJADOR', '=', $dni)
                        ->where('TXT_ANIO', '=', $anio)
                        ->where('EMPRESA_ID', '=', $codEmpr)
                        ->where('TXT_PERIODO', '<=', $periodo->COD_ANIO . $periodo->COD_MES)
                        ->sum('CTS');

                    if ($sumaCTSa != 0.0) {
                        $insertarVerificacion([
                            'COD_PERIODO'        => $periodo->COD_PERIODO,
                            'TXT_PERIODO'        => $periodo->COD_ANIO . $periodo->COD_MES,
                            'ESTADO'             => 'ACTIVO',
                            'COD_TRABAJADOR'     => $dni,
                            'TXT_TRABAJADOR'     => $itempla['B'],
                            'GRATIFICACION'      => 0,
                            'BONIFICACION'       => 0,
                            'TOTALGRATIFICACION' => 0,
                            'CTS'                => $sumaCTSa * -1,
                            'CENTROCOSTO'        => $itempla['CentroCosto'],
                            'NOTA'               => 'AJUSTECTS',
                            'SEDE'               => $itempla['Sede'],
                            'TXT_ANIO'           => $anio,
                            'GRUPOCOSTO'         => $itempla['GrupoCentroCosto'],
                            'EMPRESA_ID'         => $codEmpr,
                        ]);
                    }
                }
            }

            $ajustects = DB::table('VERIFICACION')
                ->select('COD_TRABAJADOR', 'TXT_TRABAJADOR', DB::raw('SUM(CTS) as CTS'))
                ->where('TXT_ANIO', '=', $periodoActual->COD_ANIO)
                ->where('TXT_PERIODO', '<=', $periodoActual->COD_ANIO . $periodoActual->COD_MES)
                ->where('EMPRESA_ID', '=', $codEmpr)
                ->whereNotIn('COD_TRABAJADOR', function ($query) use ($periodoActual, $codEmpr) {
                    $query->select('COD_TRABAJADOR')
                        ->from('VERIFICACION')
                        ->where('TXT_PERIODO', '=', $periodoActual->COD_ANIO . $periodoActual->COD_MES)
                        ->where('EMPRESA_ID', '=', $codEmpr)
                        ->where('NOTA', 'like', '%AJUSTECTS%');
                })
                ->whereNotIn('COD_TRABAJADOR', function ($query) use ($periodoActual, $codEmpr) {
                    $query->select('COD_TRABAJADOR')
                        ->from('VERIFICACION')
                        ->where('NOTA', 'like', '%LBS%')
                        ->where('EMPRESA_ID', '=', $codEmpr)
                        ->where('TXT_PERIODO', '<=', $periodoActual->COD_ANIO . $periodoActual->COD_MES);
                })
                ->groupBy('COD_TRABAJADOR', 'TXT_TRABAJADOR')
                ->havingRaw('SUM(CTS) > 0')
                ->get();

            foreach ($ajustects as $itempla) {
                $trabajadorlist = DB::table('VERIFICACION')
                    ->where('COD_TRABAJADOR', '=', $itempla->COD_TRABAJADOR)
                    ->where('EMPRESA_ID', '=', $codEmpr)
                    ->orderBy('TXT_PERIODO', 'DESC')
                    ->first();

                if ($trabajadorlist) {
                    $insertarVerificacion([
                        'COD_PERIODO'        => $periodoActual->COD_PERIODO,
                        'TXT_PERIODO'        => $periodoActual->COD_ANIO . $periodoActual->COD_MES,
                        'ESTADO'             => 'ACTIVO',
                        'COD_TRABAJADOR'     => $itempla->COD_TRABAJADOR,
                        'TXT_TRABAJADOR'     => $itempla->TXT_TRABAJADOR,
                        'GRATIFICACION'      => 0,
                        'BONIFICACION'       => 0,
                        'TOTALGRATIFICACION' => 0,
                        'CTS'                => (float) $itempla->CTS * -1,
                        'CENTROCOSTO'        => $trabajadorlist->CENTROCOSTO,
                        'NOTA'               => 'AJUSTECTS',
                        'SEDE'               => $trabajadorlist->SEDE,
                        'TXT_ANIO'           => $trabajadorlist->TXT_ANIO,
                        'GRUPOCOSTO'         => $trabajadorlist->GRUPOCOSTO,
                        'EMPRESA_ID'         => $codEmpr,
                    ]);
                }
            }
        }

        // 3. Mapear netototal de gratificación anterior
        foreach ($datosplanilla as &$persona) {
            $encontrado = false;
            foreach ($lgratificaciones as $valorNeto) {
                if ($persona['C'] === $valorNeto->dni) {
                    $persona['netototal'] = $valorNeto->importe;
                    if ($empresaPlanilla === 'PRMAECEN000000000003' && ($periodoActual->COD_ANIO . $periodoActual->COD_MES) <= '20255') {
                        $persona['netototal'] = $valorNeto->netototal;
                    }
                    $encontrado = true;
                    break;
                }
            }
            if (!$encontrado) {
                $persona['netototal'] = 0;
            }
        }
        unset($persona);

        // 4. DEVENGUE Y DEVENGUE-AJUSTE
        $codAnioMesActual = (int) ($periodoActual->COD_ANIO . $periodoActual->COD_MES);
        foreach ($datosplanilla as $itempla) {
            if ($codAnioMesActual <= 20255 && $empresaPlanilla !== 'PRMAECEN000000000003') {
                $rm = $itempla['AA'] + $itempla['AB'] + $itempla['AC'] + $itempla['AD'] + $itempla['AE']
                    + $itempla['AG'] + $itempla['AH'] + $itempla['AI'] + $itempla['AJ'] + $itempla['AK'] + $itempla['AL']
                    + ($itempla['AN'] / 6);
            } else {
                $rm = $itempla['AA'] + $itempla['AB'] + $itempla['AC'] + $itempla['AD'] + $itempla['AE'] + $itempla['AF']
                    + $itempla['AG'] + $itempla['AH'] + $itempla['AI'] + $itempla['AJ'] + $itempla['AK'] + $itempla['AL']
                    + $itempla['AM'] + $itempla['AN'] + $itempla['AO'];
            }

            $gratidet = ($codAnioMesActual <= 20255)
                ? ((float) $itempla['K'] + (float) $itempla['N'] + (float) $itempla['P'] + (float) $itempla['S'] + (float) $itempla['U'] + (float) $itempla['V'])
                : ((float) $itempla['K'] + (float) $itempla['N'] + (float) $itempla['P'] + (float) $itempla['Q'] + (float) $itempla['S'] + (float) $itempla['T'] + (float) $itempla['U']);

            $totalgrat = ((float) $rm / 180.0) * $gratidet;
            $totalboni = $totalgrat * 0.09;

            $rmcts = $itempla['AA'] + $itempla['AB'] + $itempla['AC'] + $itempla['AD'] + $itempla['AE']
                + $itempla['AG'] + $itempla['AH'] + $itempla['AI'] + $itempla['AJ'] + $itempla['AK'] + $itempla['AL']
                + ($itempla['AN'] / 6);

            $ctssuma = ($codAnioMesActual <= 20255)
                ? ((float) $itempla['K'] + (float) $itempla['N'] + (float) $itempla['P'] + (float) $itempla['Q'] + (float) $itempla['S'] + (float) $itempla['U'] + (float) $itempla['V'])
                : ((float) $itempla['K'] + (float) $itempla['N'] + (float) $itempla['P'] + (float) $itempla['Q'] + (float) $itempla['S'] + (float) $itempla['T'] + (float) $itempla['U']);

            $baseCts  = ($codAnioMesActual <= 20255 && $empresaPlanilla !== 'PRMAECEN000000000003') ? (float) $rmcts : (float) $rm;
            $totalcts = (($baseCts + round((float) $itempla['netototal'], 2) / 6.0) / 360.0) * $ctssuma;

            if ((int) $periodo->COD_ANIO !== $anio) {
                $totalgrat = 0;
                $totalboni = 0;
            }

            $insertarVerificacion([
                'COD_PERIODO'        => $periodo->COD_PERIODO,
                'TXT_PERIODO'        => $periodo->COD_ANIO . $periodo->COD_MES,
                'ESTADO'             => 'ACTIVO',
                'COD_TRABAJADOR'     => $itempla['C'],
                'TXT_TRABAJADOR'     => $itempla['B'],
                'GRATIFICACION'      => $totalgrat,
                'BONIFICACION'       => $totalboni,
                'TOTALGRATIFICACION' => $totalgrat + $totalboni,
                'CTS'                => $totalcts,
                'CENTROCOSTO'        => $itempla['CentroCosto'],
                'NOTA'               => 'DEVENGUE',
                'SEDE'               => $itempla['Sede'],
                'TXT_ANIO'           => $anio,
                'GRUPOCOSTO'         => $itempla['GrupoCentroCosto'],
                'EMPRESA_ID'         => $codEmpr,
            ]);

            $fechaIngreso = trim((string) ($itempla['fechaingreso'] ?? ''));
            if ((int) $periodo->COD_ANIO !== (int) $periodoActual->COD_ANIO && (int) $periodo->COD_MES === 12 && $fechaIngreso !== '') {
                $partes = explode('-', substr($fechaIngreso, 0, 10));
                if (count($partes) === 3) {
                    [$anoIng, $mesIng, $diaIng] = [(int) $partes[0], (int) $partes[1], (int) $partes[2]];
                    if ($anoIng === (int) $periodo->COD_ANIO && ($mesIng > 12 || ($mesIng === 12 && $diaIng > 1))) {
                        $insertarVerificacion([
                            'COD_PERIODO'        => $periodo->COD_PERIODO,
                            'TXT_PERIODO'        => $periodo->COD_ANIO . $periodo->COD_MES,
                            'ESTADO'             => 'ACTIVO',
                            'COD_TRABAJADOR'     => $itempla['C'],
                            'TXT_TRABAJADOR'     => $itempla['B'],
                            'GRATIFICACION'      => $totalgrat,
                            'BONIFICACION'       => $totalboni,
                            'TOTALGRATIFICACION' => $totalgrat + $totalboni,
                            'CTS'                => $totalcts * -1,
                            'CENTROCOSTO'        => $itempla['CentroCosto'],
                            'NOTA'               => 'DEVENGUE-AJUSTE',
                            'SEDE'               => $itempla['Sede'],
                            'TXT_ANIO'           => $anio,
                            'GRUPOCOSTO'         => $itempla['GrupoCentroCosto'],
                            'EMPRESA_ID'         => $codEmpr,
                        ]);
                    }
                }
            }
        }

        // 5. LIQUIDACIONES (LBS y AJUSTE<MES>)
        foreach ($datosplanillali as $itempla) {
            $totalcts  = (float) $itempla->AI;
            $totalgrat = (float) $itempla->AJ;
            $totalboni = (float) $itempla->AK;
            $dni       = $itempla->C;

            DB::table('VERIFICACION')
                ->where('COD_PERIODO', '=', $idperiodoOriginal)
                ->where('COD_TRABAJADOR', '=', $dni)
                ->where('EMPRESA_ID', '=', $codEmpr)
                ->where('NOTA', '=', 'PAGOCTS')
                ->delete();

            if ($totalcts > 0) {
                $insertarVerificacion([
                    'COD_PERIODO'        => $periodo->COD_PERIODO,
                    'TXT_PERIODO'        => $periodo->COD_ANIO . $periodo->COD_MES,
                    'ESTADO'             => 'BAJA',
                    'COD_TRABAJADOR'     => $dni,
                    'TXT_TRABAJADOR'     => $itempla->B,
                    'GRATIFICACION'      => -abs($totalgrat),
                    'BONIFICACION'       => -abs($totalboni),
                    'TOTALGRATIFICACION' => -abs($totalgrat) + -abs($totalboni),
                    'CTS'                => -abs($totalcts),
                    'CENTROCOSTO'        => $itempla->CentroCosto,
                    'NOTA'               => 'LBS',
                    'SEDE'               => $itempla->Sede,
                    'TXT_ANIO'           => $anio,
                    'GRUPOCOSTO'         => $itempla->GrupoCentroCosto,
                    'EMPRESA_ID'         => $codEmpr,
                ]);
            }

            $sumaCTS = (float) VerificacionPlanilla::where('COD_TRABAJADOR', '=', $dni)
                ->where('TXT_ANIO', '=', $anio)
                ->where('EMPRESA_ID', '=', $codEmpr)
                ->where('TXT_PERIODO', '<=', $periodo->COD_ANIO . $periodo->COD_MES)
                ->sum('CTS');

            $sumaGRA = (float) VerificacionPlanilla::where('COD_TRABAJADOR', '=', $dni)
                ->where('TXT_ANIO', '=', $anio)
                ->where('EMPRESA_ID', '=', $codEmpr)
                ->where('TXT_PERIODO', '<=', $periodo->COD_ANIO . $periodo->COD_MES)
                ->sum('GRATIFICACION');

            $sumaBON = (float) VerificacionPlanilla::where('COD_TRABAJADOR', '=', $dni)
                ->where('TXT_ANIO', '=', $anio)
                ->where('EMPRESA_ID', '=', $codEmpr)
                ->where('TXT_PERIODO', '<=', $periodo->COD_ANIO . $periodo->COD_MES)
                ->sum('BONIFICACION');

            $fechaIngreso = trim((string) ($itempla->D ?? ''));
            $partes       = explode('-', substr($fechaIngreso, 0, 10));
            if (count($partes) === 3) {
                $fAnio = (int) $partes[0];
                $fMes  = (int) $partes[1];
                if (($fAnio . $fMes) !== ($periodo->COD_ANIO . (int) $periodo->COD_MES) && $sumaCTS != 0.0) {
                    $insertarVerificacion([
                        'COD_PERIODO'        => $periodo->COD_PERIODO,
                        'TXT_PERIODO'        => $periodo->COD_ANIO . $periodo->COD_MES,
                        'ESTADO'             => 'BAJA',
                        'COD_TRABAJADOR'     => $dni,
                        'TXT_TRABAJADOR'     => $itempla->B,
                        'GRATIFICACION'      => $sumaGRA * -1,
                        'BONIFICACION'       => $sumaBON * -1,
                        'TOTALGRATIFICACION' => ($sumaGRA * -1) + ($sumaBON * -1),
                        'CTS'                => $sumaCTS * -1,
                        'CENTROCOSTO'        => $itempla->CentroCosto,
                        'NOTA'               => 'AJUSTE' . $periodo->COD_MES,
                        'SEDE'               => $itempla->Sede,
                        'TXT_ANIO'           => $anio,
                        'GRUPOCOSTO'         => $itempla->GrupoCentroCosto,
                        'EMPRESA_ID'         => $codEmpr,
                    ]);
                }
            }
        }
    }

    /* =========================================================================
     * PERSISTENCIA EN SQL SERVER (WEB.ASIENTOS_IUD_PREFIJO / MOVIMIENTOS)
     * ========================================================================= */

    private function ap_encontrar_cod_asiento_existente(
        string $empresaId,
        string $centroId,
        string $periodoId,
        string $tipoAsientoId,
        string $tipoReferencia,
        string $glosa
    ): string {
        $asiento = Asiento::where('COD_EMPR', '=', $empresaId)
            ->where('COD_CENTRO', '=', $centroId)
            ->where('COD_PERIODO', '=', $periodoId)
            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $tipoAsientoId)
            ->where('TXT_TIPO_REFERENCIA', '=', $tipoReferencia)
            ->where('COD_ESTADO', '=', 1)
            ->where('TXT_GLOSA', '=', $glosa)
            ->orderBy('FEC_USUARIO_CREA_AUD', 'DESC')
            ->first();

        return $asiento ? trim((string) $asiento->COD_ASIENTO) : '';
    }

    private function ap_anular_asiento_existente(string $asientoId, string $empresaId, string $usuarioAudit): void
    {
        if (trim($asientoId) === '') {
            return;
        }

        $fechaIso = Carbon::now()->format('Ymd H:i:s');

        Asiento::where('COD_ASIENTO', '=', $asientoId)
            ->where('COD_EMPR', '=', $empresaId)
            ->update([
                'COD_CATEGORIA_ESTADO_ASIENTO' => 'IACHTE0000000024',
                'TXT_CATEGORIA_ESTADO_ASIENTO' => 'EXTORNADO',
                'COD_USUARIO_MODIF_AUD'        => $usuarioAudit,
                'FEC_USUARIO_MODIF_AUD'        => $fechaIso,
                'COD_ESTADO'                   => '0',
            ]);

        AsientoMovimiento::where('COD_ASIENTO', '=', $asientoId)
            ->where('COD_EMPR', '=', $empresaId)
            ->update([
                'COD_USUARIO_MODIF_AUD' => $usuarioAudit,
                'FEC_USUARIO_MODIF_AUD' => $fechaIso,
                'COD_ESTADO'            => '0',
            ]);
    }

    private function ap_crear_asiento_cabecera_sp(array $params): string
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ASIENTOS_IUD_PREFIJO
            @IND_TIPO_OPERACION = ?,
            @COD_ASIENTO = ?,
            @COD_EMPR = ?,
            @COD_CENTRO = ?,
            @COD_PERIODO = ?,
            @COD_CATEGORIA_TIPO_ASIENTO = ?,
            @TXT_CATEGORIA_TIPO_ASIENTO = ?,
            @NRO_ASIENTO = ?,
            @FEC_ASIENTO = ?,
            @TXT_GLOSA = ?,
            @COD_CATEGORIA_ESTADO_ASIENTO = ?,
            @TXT_CATEGORIA_ESTADO_ASIENTO = ?,
            @COD_CATEGORIA_MONEDA = ?,
            @TXT_CATEGORIA_MONEDA = ?,
            @CAN_TIPO_CAMBIO = ?,
            @CAN_TOTAL_DEBE = ?,
            @CAN_TOTAL_HABER = ?,
            @COD_ASIENTO_EXTORNO = ?,
            @COD_ASIENTO_EXTORNADO = ?,
            @IND_EXTORNO = ?,
            @COD_ASIENTO_MODELO = ?,
            @TXT_TIPO_REFERENCIA = ?,
            @TXT_REFERENCIA = ?,
            @COD_ESTADO = ?,
            @COD_USUARIO_REGISTRO = ?,
            @COD_MOTIVO_EXTORNO = ?,
            @GLOSA_EXTORNO = ?,
            @COD_EMPR_CLI = ?,
            @TXT_EMPR_CLI = ?,
            @COD_CATEGORIA_TIPO_DOCUMENTO = ?,
            @TXT_CATEGORIA_TIPO_DOCUMENTO = ?,
            @NRO_SERIE = ?,
            @NRO_DOC = ?,
            @FEC_DETRACCION = ?,
            @NRO_DETRACCION = ?,
            @CAN_DESCUENTO_DETRACCION = ?,
            @CAN_TOTAL_DETRACCION = ?,
            @COD_CATEGORIA_TIPO_DOCUMENTO_REF = ?,
            @TXT_CATEGORIA_TIPO_DOCUMENTO_REF = ?,
            @NRO_SERIE_REF = ?,
            @NRO_DOC_REF = ?,
            @FEC_VENCIMIENTO = ?,
            @IND_AFECTO = ?,
            @PREFIJO = ?');

        $codAsiento = $params['COD_ASIENTO'];

        $valores = [
            1  => $params['IND_TIPO_OPERACION'],
            3  => $params['COD_EMPR'],
            4  => $params['COD_CENTRO'],
            5  => $params['COD_PERIODO'],
            6  => $params['COD_CATEGORIA_TIPO_ASIENTO'],
            7  => $params['TXT_CATEGORIA_TIPO_ASIENTO'],
            8  => $params['NRO_ASIENTO'],
            9  => $params['FEC_ASIENTO'],
            10 => $params['TXT_GLOSA'],
            11 => $params['COD_CATEGORIA_ESTADO_ASIENTO'],
            12 => $params['TXT_CATEGORIA_ESTADO_ASIENTO'],
            13 => $params['COD_CATEGORIA_MONEDA'],
            14 => $params['TXT_CATEGORIA_MONEDA'],
            15 => (string) $params['CAN_TIPO_CAMBIO'],
            16 => (string) $params['CAN_TOTAL_DEBE'],
            17 => (string) $params['CAN_TOTAL_HABER'],
            18 => $params['COD_ASIENTO_EXTORNO'],
            19 => $params['COD_ASIENTO_EXTORNADO'],
            20 => (string) $params['IND_EXTORNO'],
            21 => $params['COD_ASIENTO_MODELO'],
            22 => $params['TXT_TIPO_REFERENCIA'],
            23 => $params['TXT_REFERENCIA'],
            24 => (string) $params['COD_ESTADO'],
            25 => $params['COD_USUARIO_REGISTRO'],
            26 => $params['COD_MOTIVO_EXTORNO'],
            27 => $params['GLOSA_EXTORNO'],
            28 => $params['COD_EMPR_CLI'],
            29 => $params['TXT_EMPR_CLI'],
            30 => $params['COD_CATEGORIA_TIPO_DOCUMENTO'],
            31 => $params['TXT_CATEGORIA_TIPO_DOCUMENTO'],
            32 => $params['NRO_SERIE'],
            33 => $params['NRO_DOC'],
            34 => $params['FEC_DETRACCION'],
            35 => $params['NRO_DETRACCION'],
            36 => (string) $params['CAN_DESCUENTO_DETRACCION'],
            37 => (string) $params['CAN_TOTAL_DETRACCION'],
            38 => $params['COD_CATEGORIA_TIPO_DOCUMENTO_REF'],
            39 => $params['TXT_CATEGORIA_TIPO_DOCUMENTO_REF'],
            40 => $params['NRO_SERIE_REF'],
            41 => $params['NRO_DOC_REF'],
            42 => $params['FEC_VENCIMIENTO'],
            43 => (string) $params['IND_AFECTO'],
            44 => $params['PREFIJO'],
        ];

        $stmt->bindParam(2, $codAsiento, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 16);
        foreach ($valores as $pos => &$val) {
            $stmt->bindParam($pos, $val, PDO::PARAM_STR);
        }
        unset($val);

        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_NUM);

        return trim((string) ($row[0] ?? $codAsiento));
    }

    private function ap_crear_asiento_detalle_sp(array $params): string
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ASIENTO_MOVIMIENTOS_IUD_PREFIJO
            @IND_TIPO_OPERACION = ?,
            @COD_ASIENTO_MOVIMIENTO = ?,
            @COD_EMPR = ?,
            @COD_CENTRO = ?,
            @COD_ASIENTO = ?,
            @COD_CUENTA_CONTABLE = ?,
            @TXT_CUENTA_CONTABLE = ?,
            @TXT_GLOSA = ?,
            @CAN_DEBE_MN = ?,
            @CAN_HABER_MN = ?,
            @CAN_DEBE_ME = ?,
            @CAN_HABER_ME = ?,
            @NRO_LINEA = ?,
            @COD_CUO = ?,
            @IND_EXTORNO = ?,
            @TXT_TIPO_REFERENCIA = ?,
            @TXT_REFERENCIA = ?,
            @COD_ESTADO = ?,
            @COD_USUARIO_REGISTRO = ?,
            @COD_DOC_CTBLE_REF = ?,
            @COD_ORDEN_REF = ?,
            @IND_PRODUCTO = ?,
            @COD_PRODUCTO = ?,
            @TXT_NOMBRE_PRODUCTO = ?,
            @COD_LOTE = ?,
            @NRO_LINEA_PRODUCTO = ?,
            @COD_EMPR_CLI_REF = ?,
            @TXT_EMPR_CLI_REF = ?,
            @DOCUMENTO_REF = ?,
            @PREFIJO = ?');

        $codMov = $params['COD_ASIENTO_MOVIMIENTO'];

        $valores = [
            1  => $params['IND_TIPO_OPERACION'],
            3  => $params['COD_EMPR'],
            4  => $params['COD_CENTRO'],
            5  => $params['COD_ASIENTO'],
            6  => $params['COD_CUENTA_CONTABLE'],
            7  => $params['TXT_CUENTA_CONTABLE'],
            8  => $params['TXT_GLOSA'],
            9  => (string) $params['CAN_DEBE_MN'],
            10 => (string) $params['CAN_HABER_MN'],
            11 => (string) $params['CAN_DEBE_ME'],
            12 => (string) $params['CAN_HABER_ME'],
            13 => (string) $params['NRO_LINEA'],
            14 => $params['COD_CUO'],
            15 => (string) $params['IND_EXTORNO'],
            16 => $params['TXT_TIPO_REFERENCIA'],
            17 => $params['TXT_REFERENCIA'],
            18 => (string) $params['COD_ESTADO'],
            19 => $params['COD_USUARIO_REGISTRO'],
            20 => $params['COD_DOC_CTBLE_REF'],
            21 => $params['COD_ORDEN_REF'],
            22 => (string) $params['IND_PRODUCTO'],
            23 => $params['COD_PRODUCTO'],
            24 => $params['TXT_NOMBRE_PRODUCTO'],
            25 => $params['COD_LOTE'],
            26 => (string) $params['NRO_LINEA_PRODUCTO'],
            27 => $params['COD_EMPR_CLI_REF'],
            28 => $params['TXT_EMPR_CLI_REF'],
            29 => $params['DOCUMENTO_REF'],
            30 => $params['PREFIJO'],
        ];

        $stmt->bindParam(2, $codMov, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 16);
        foreach ($valores as $pos => &$val) {
            $stmt->bindParam($pos, $val, PDO::PARAM_STR);
        }
        unset($val);

        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_NUM);

        return trim((string) ($row[0] ?? $codMov));
    }

    /* =========================================================================
     * PAYLOADS JSON PARA EXPORTACION .XLSX REAL CON EXCELJS (PLAME, PLANILLA, VACACIONES)
     * ========================================================================= */

    private function ap_armar_payload_plame(
        array $datosplanilla,
        array $datosliquidaciones,
        array $pensiones,
        array $tributos,
        $reintegros,
        $ajustes,
        $excesos,
        $epss,
        $inafectos,
        $rentacuarta,
        string $fecha
    ): array {
        $num = fn($v) => is_numeric($v) ? round((float) $v, 2) : 0.0;
        $str = fn($v) => trim((string) ($v ?? ''));

        $colsResumen = [
            'PERIODO','APELLIDOS Y NOMBRES','DNI','FECHA INGRESO','FECHA CESE','CARGO','DIAS VACACIONES','REMUNERACIÓN BÁSICA',
            'REMUNERACIÓN PLAME','ASIGNACIÓN FAMILIAR','25%','35%','HORARIO NOCTURNO','REINTEGRO','LICENCIA CON GOCE','FERIADO',
            'SUBSIDIO MATERINIDAD','SUBSIDIO INCAPACIDAD','VACACIONES','MOVILIDAD / COND.TRAB','REFRIGERIO','BONIF INAFECTA',
            'OBSEQUIO','BONIF REGULAR','BONIF AFECTA','COMISIONES','PRÉSTAMOS','GRATIFICACIONES','BONIF GRATIFICACIÓN','CTS',
            'UTILIDADES','CANT GRACIOSA','REMUNERACIÓN','VACACIONES TRUNCAS','VACACIONES','CTS TRUNCAS','GRATIFICACIONES TRUNCAS',
            'BONIFICACIONES TRUNCAS','TOTAL REM. PERIODO','ONP','AFP','AFP A.O.','AFP C.V.','AFP P.S.','RENTA 5TA',
            'RETENCIÓN JUDICIAL','BAN BIF','ESSALUD VIDA','EPS','ONCOSALUD','OTROS DSCTOS','CONVENIO COMEDOR','SEGURO RIMAC',
            'PRÉSTAMOS','CANASTA','ADELANTOS','INASISTENCIAS','TOTAL DEDUCCIÓN','NETO','ESSALUD 9%','SENATI 0.75%','SALUD',
            'PENSIONES','VIDA LEY',
        ];

        $camposNum = [
            'I','J','K','L','M','N','O','P','Q','R','S','T','U','V','W','X','Y','Z',
            'AA','AB','AC','AD','AD2','AE','AF','AG','AH','AI','AJ','AK','AL','AM',
            'AO','AP','AQ','AR','AS','AT','AU','AV','AW','AX','AY','AY2','AZ',
            'BA','BB','BC','BD','BE','BF','BG','BH','BI','BJ',
        ];

        $totPla = array_fill(0, count($camposNum), 0.0);
        $filasPla = [];
        foreach ($datosplanilla as $item) {
            $fila = [
                $str($item->A ?? ''), $str($item->B ?? ''), $str($item->C ?? ''), $str($item->D ?? ''),
                $str($item->E ?? ''), $str($item->F ?? ''), $num($item->G ?? 0), $num($item->H ?? 0),
            ];
            foreach ($camposNum as $idx => $campo) {
                $val = $num($item->$campo ?? 0);
                $totPla[$idx] = round($totPla[$idx] + $val, 2);
                $fila[] = $val;
                if ($campo === 'AM') {
                    $fila[] = $str($item->AN ?? '');
                }
            }
            $filasPla[] = $fila;
        }

        $rowTotPla = ['TOTALES PLANILLA', '', '', '', '', '', '', ''];
        foreach ($camposNum as $idx => $campo) {
            $rowTotPla[] = $totPla[$idx];
            if ($campo === 'AM') {
                $rowTotPla[] = '';
            }
        }

        $totLiq = array_fill(0, count($camposNum), 0.0);
        $filasLiq = [];
        foreach ($datosliquidaciones as $item) {
            $fila = [
                $str($item->A ?? ''), $str($item->B ?? ''), $str($item->C ?? ''), $str($item->D ?? ''),
                $str($item->E ?? ''), $str($item->F ?? ''), $num($item->G ?? 0), $num($item->H ?? 0),
            ];
            foreach ($camposNum as $idx => $campo) {
                $val = ($campo === 'AF') ? 0.0 : $num($item->$campo ?? 0);
                $totLiq[$idx] = round($totLiq[$idx] + $val, 2);
                $fila[] = $val;
                if ($campo === 'AM') {
                    $fila[] = $str($item->AN ?? '');
                }
            }
            $filasLiq[] = $fila;
        }

        $rowTotLiq = ['TOTALES LIQUIDACIONES', '', '', '', '', '', '', ''];
        foreach ($camposNum as $idx => $campo) {
            $rowTotLiq[] = $totLiq[$idx];
            if ($campo === 'AM') {
                $rowTotLiq[] = '';
            }
        }

        // Consolidado Pensiones
        $penRows = [
            ['PLANILLA PROCESADA ' . $fecha, $num($pensiones[0] ?? 0), $num($pensiones[1] ?? 0), $num($pensiones[2] ?? 0), $num($pensiones[3] ?? 0), $num($pensiones[4] ?? 0), 0.0],
            ['REINTEGRO AFP', $reintegros ? $num($reintegros->monto1) : 0.0, $reintegros ? $num($reintegros->monto2) : 0.0, $reintegros ? $num($reintegros->monto3) : 0.0, $reintegros ? $num($reintegros->monto4) : 0.0, $reintegros ? $num($reintegros->monto5) : 0.0, 0.0],
            ['AJUSTE AFP - PLANILLA ERRADA', $ajustes ? $num($ajustes->monto1) : 0.0, $ajustes ? $num($ajustes->monto2) : 0.0, $ajustes ? $num($ajustes->monto3) : 0.0, $ajustes ? $num($ajustes->monto4) : 0.0, $ajustes ? $num($ajustes->monto5) : 0.0, 0.0],
            ['EXCESO DE DESCUENTOS DE APORTES', $excesos ? $num($excesos->monto1) : 0.0, $excesos ? $num($excesos->monto2) : 0.0, $excesos ? $num($excesos->monto3) : 0.0, $excesos ? $num($excesos->monto4) : 0.0, $excesos ? $num($excesos->monto5) : 0.0, 0.0],
        ];
        $penLiqRows = [];
        foreach ($datosliquidaciones as $item) {
            $an  = $str($item->AN ?? '');
            $afp = $num(($item->AO ?? 0) + ($item->AP ?? 0) + ($item->AQ ?? 0));
            $penLiqRows[] = [
                $str($item->B ?? ''),
                $an === 'SPP HABITAT' ? $afp : 0.0,
                $an === 'SPP INTEGRA' ? $afp : 0.0,
                $an === 'SPP PRIMA' ? $afp : 0.0,
                $an === 'SPP PROFUTURO' ? $afp : 0.0,
                $an === 'DL 19990 - SIST NAC DE PENS - ONP' ? $num($item->AM ?? 0) : 0.0,
                $num($item->AF ?? 0),
            ];
        }
        $totPen = ['TOTALES', 0.0, 0.0, 0.0, 0.0, 0.0, 0.0];
        foreach (array_merge($penRows, $penLiqRows) as $r) {
            for ($k = 1; $k <= 6; $k++) {
                $totPen[$k] = round($totPen[$k] + $r[$k], 2);
            }
        }

        // Consolidado Tributos
        $renta4 = $num(($tributos[4] ?? 0) + ($rentacuarta ? ($rentacuarta->monto5 ?? 0) : 0));
        $triRows = [
            ['PLANILLA PROCESADA ' . $fecha, $num($tributos[0] ?? 0), $num($tributos[1] ?? 0), $num($tributos[2] ?? 0), $num($tributos[3] ?? 0), $renta4, $num($tributos[5] ?? 0), 0.0],
            ['CRÉDITO EPS', $epss ? $num($epss->monto1) : 0.0, $epss ? $num($epss->monto2) : 0.0, $epss ? $num($epss->monto3) : 0.0, $epss ? $num($epss->monto4) : 0.0, $epss ? $num($epss->monto5) : 0.0, $epss ? $num($epss->monto6) : 0.0, 0.0],
            ['AJUSTE BONO INAFECTO', $inafectos ? $num($inafectos->monto1) : 0.0, $inafectos ? $num($inafectos->monto2) : 0.0, $inafectos ? $num($inafectos->monto3) : 0.0, $inafectos ? $num($inafectos->monto4) : 0.0, $inafectos ? $num($inafectos->monto5) : 0.0, $inafectos ? $num($inafectos->monto6) : 0.0, 0.0],
        ];
        $triLiqRows = [];
        foreach ($datosliquidaciones as $item) {
            $triLiqRows[] = [
                $str($item->B ?? ''),
                $str($item->AN ?? '') === 'DL 19990 - SIST NAC DE PENS - ONP' ? $num($item->AM ?? 0) : 0.0,
                $num($item->BF ?? 0),
                $num($item->AU ?? 0),
                $num($item->AR ?? 0),
                0.0,
                $num($item->BG ?? 0),
                $num($item->AF ?? 0),
            ];
        }
        $totTri = ['TOTAL PROVISIONADO', 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0];
        foreach (array_merge($triRows, $triLiqRows) as $r) {
            for ($k = 1; $k <= 7; $k++) {
                $totTri[$k] = round($totTri[$k] + $r[$k], 2);
            }
        }

        return [
            'filename'             => 'Resumen_Plame_004_' . Carbon::now()->format('Y-m-d') . '.xlsx',
            'fecha'                => $fecha,
            'cols_resumen'         => $colsResumen,
            'filas_planilla'       => $filasPla,
            'totales_planilla'     => $rowTotPla,
            'filas_liquidaciones'  => $filasLiq,
            'totales_liquidaciones'=> $rowTotLiq,
            'pensiones_rows'       => $penRows,
            'pensiones_liq_rows'   => $penLiqRows,
            'pensiones_totales'    => $totPen,
            'tributos_rows'        => $triRows,
            'tributos_liq_rows'    => $triLiqRows,
            'tributos_totales'     => $totTri,
        ];
    }

    private function ap_armar_payload_planilla(array $valoresPlanilla, string $periodoCodigoDefault): array
    {
        $listatrabajadores         = $valoresPlanilla['listatrabajadores'] ?? [];
        $datosListaTrabPla         = $valoresPlanilla['datosListaTrabPla'] ?? [];
        $l_ingresos                = $valoresPlanilla['l_ingresos'] ?? [];
        $l_aporte_tra              = $valoresPlanilla['l_aporte_tra'] ?? [];
        $l_tr_descuento            = $valoresPlanilla['l_tr_descuento'] ?? [];
        $l_aporte_emp              = $valoresPlanilla['l_aporte_emp'] ?? [];
        $datosListaResumTrab       = $valoresPlanilla['datosListaResumTrab'] ?? [];
        $datosListaHExtrasTrab     = $valoresPlanilla['datosListaHExtrasTrab'] ?? [];
        $abreviaturaEmpresa        = (string) ($valoresPlanilla['abreviatura_empresa'] ?? '');
        $planillaH                 = $valoresPlanilla['planillaH'] ?? [];
        $datosListaTrabPlaSumTotal = $valoresPlanilla['datosListaTrabPlaSumTotal'] ?? [];
        $datosSumTotalHExtrasTrab  = $valoresPlanilla['datosSumTotalHExtrasTrab'] ?? [];
        $l_ingrBaseAFP             = $valoresPlanilla['l_ingrBaseAFP'] ?? [];
        $valorPorcSent             = (string) ($valoresPlanilla['VALOR_PORC_SENT'] ?? '');

        $periodoCodigo = trim((string) ($planillaH['periodocodigo'] ?? $periodoCodigoDefault));
        $codigoPla     = trim((string) ($planillaH['codigo'] ?? ''));

        $mapResum = [];
        foreach ($datosListaResumTrab as $r) {
            if (isset($r['id_buscar'])) { $mapResum[$r['id_buscar']] = (float) ($r['cantdias'] ?? 0); }
        }
        $mapHExtras = [];
        foreach ($datosListaHExtrasTrab as $h) {
            if (isset($h['id_buscar'])) { $mapHExtras[$h['id_buscar']] = $h; }
        }
        $mapTrabPla = [];
        foreach ($datosListaTrabPla as $tp) {
            if (isset($tp['id_buscar'])) { $mapTrabPla[$tp['id_buscar']] = (float) ($tp['rubmonto'] ?? 0); }
        }
        $mapSumTotal = [];
        foreach ($datosListaTrabPlaSumTotal as $st) {
            if (isset($st['id_buscar'])) { $mapSumTotal[$st['id_buscar']] = (float) ($st['totalrubmonto'] ?? 0); }
        }

        $headers = [
            'N°', 'APELLIDOS Y NOMBRES', 'DNI', 'FECHA. NACIM.', 'FECHA. INGRESO',
            'SEDE', 'GERENCIA', 'AREA', 'CARGO', 'REM. BÁSICA',
            'BASE', 'HORAS LABORADAS', 'DÍAS NO LABOR', 'LIC GOCE HABER', 'LIC SIN GOCE HABER',
            'DÍAS DE VACAC.', 'LICENCIA POR PATERNIDAD', 'FALTAS', 'DÍAS DE DESCA MEDICO',
            'SUBSIDIO MATERNIDAD', 'SUBSIDIO INCAP', 'SANCION DISCIPLINARIA',
            'Nº HR 25%', 'Nº HR 35%', 'H. NOCTURNO', 'Nº DE FERIADO LAB.(HORAS)',
        ];
        foreach ($l_ingresos as $i1) { $headers[] = (string) ($i1['descrpreporte'] ?? ''); }
        $headers[] = 'TOTAL REM. PERIODO';
        $headers[] = 'AFP - ONP';
        foreach ($l_aporte_tra as $i2) { $headers[] = (string) ($i2['descrpreporte'] ?? ''); }
        foreach ($l_tr_descuento as $i3) { $headers[] = (string) ($i3['descrpreporte'] ?? ''); }
        $headers[] = 'TOTAL DEDUCCIÓN';
        $headers[] = 'NETO';
        foreach ($l_aporte_emp as $i4) {
            $porc = (($i4['codigortps'] ?? '') == 807) ? (' ' . $valorPorcSent) : '';
            $headers[] = trim((string) ($i4['descrpreporte'] ?? '') . $porc);
        }
        array_push(
            $headers,
            'CUSSP AFP', 'CUENTA DE HABERES', 'BANCO DE HABERES', 'OBRERO Y/O EMPLEADO',
            'ESTADO DE PAGO', 'REMUNERACIONES PACTADAS', 'BASE PARA AFP', 'INASISTENCIA',
            'REMUNERACION PLAME', 'CENTRO COSTO', 'CARGO ID'
        );

        $tot = [
            'rembasica' => 0.0, 'diasbase' => 0.0, 'hlab' => 0.0, 'diasNoLab' => 0.0,
            'l06' => 0.0, 'l07' => 0.0, 'l08' => 0.0, 'l09' => 0.0, 'l10' => 0.0,
            'l11' => 0.0, 'l12' => 0.0, 'l13' => 0.0, 'l14' => 0.0,
            'baseafp' => 0.0, 'inasistencia' => 0.0, 'remunplame' => 0.0,
        ];
        $rows = [];
        $ultimoPlaId = '';

        foreach ($listatrabajadores as $index => $item) {
            $plaId  = (string) ($item['planilla_id'] ?? '');
            $trabId = (string) ($item['trabajador_id'] ?? '');
            $ultimoPlaId = $plaId;

            $imp06 = $mapResum["{$plaId}-{$trabId}-26"] ?? 0.0;
            $imp07 = $mapResum["{$plaId}-{$trabId}-05"] ?? 0.0;
            $imp08 = $mapResum["{$plaId}-{$trabId}-23"] ?? 0.0;
            $imp09 = $mapResum["{$plaId}-{$trabId}-28"] ?? 0.0;
            $imp10 = $mapResum["{$plaId}-{$trabId}-07"] ?? 0.0;
            $imp11 = $mapResum["{$plaId}-{$trabId}-20"] ?? 0.0;
            $imp12 = $mapResum["{$plaId}-{$trabId}-22"] ?? 0.0;
            $imp13 = $mapResum["{$plaId}-{$trabId}-21"] ?? 0.0;
            $imp14 = $mapResum["{$plaId}-{$trabId}-01"] ?? 0.0;
            $sumDiasNoLab = $imp06 + $imp07 + $imp08 + $imp09 + $imp10 + $imp11 + $imp12 + $imp13 + $imp14;

            $heRow = $mapHExtras["{$plaId}-{$trabId}"] ?? null;
            $he25  = $heRow ? round(((float) ($heRow['HE25'] ?? 0)) / 60, 2) : 0.0;
            $he35  = $heRow ? round(((float) ($heRow['HE35'] ?? 0)) / 60, 2) : 0.0;
            $heNt  = $heRow ? round(((float) ($heRow['HNOCT'] ?? 0)) / 60, 2) : 0.0;
            $heFe  = $heRow ? round(((float) ($heRow['HFER'] ?? 0)) / 60, 2) : 0.0;

            $remBas = round((float) ($item['remuneracion'] ?? 0), 2);
            $dBase  = round((float) ($item['jlab_basedias'] ?? 0), 2);
            $hLab   = round((float) ($item['jlab_horas_lab'] ?? 0), 2);

            $fila = [
                $index + 1,
                trim(($item['appat'] ?? '') . ' ' . ($item['apmat'] ?? '') . ' ' . ($item['nomt'] ?? '')),
                trim((string) ($item['trab_num_doc'] ?? '')),
                trim((string) ($item['fechanacimiento'] ?? '')),
                trim((string) ($item['fechaingreso'] ?? '')),
                trim((string) ($item['dlab_centro'] ?? '')),
                trim((string) ($item['dlab_gerencia'] ?? '')),
                trim((string) ($item['dlab_area'] ?? '')),
                trim((string) ($item['dlab_nomb_cargo'] ?? '')),
                $remBas, $dBase, $hLab, round($sumDiasNoLab, 2),
                round($imp06, 2), round($imp07, 2), round($imp08, 2), round($imp09, 2), round($imp10, 2),
                round($imp11, 2), round($imp12, 2), round($imp13, 2), round($imp14, 2),
                $he25, $he35, $heNt, $heFe,
            ];

            $sumIng = 0.0; $imp121 = 0.0;
            foreach ($l_ingresos as $item2) {
                $imp = round($mapTrabPla["{$plaId}-{$trabId}-" . ($item2['id'] ?? '')] ?? 0.0, 2);
                $fila[] = $imp;
                $sumIng += $imp;
                if (($item2['codigortps'] ?? '') === '121') { $imp121 += $imp; }
            }
            $fila[] = round($sumIng, 2);

            $regPen = (($item['dlab_reg_pension_id'] ?? '') === 'PRMAECEN000000000001')
                ? ''
                : (((int) ($item['dlab_emp_seg_mixt'] ?? 0) === 1) ? 'MIXTA' : 'FLUJO');
            $fila[] = trim(($item['dlab_reg_pension'] ?? '') . ' ' . $regPen);

            $sumAporte = 0.0;
            foreach ($l_aporte_tra as $item3) {
                $imp = round($mapTrabPla["{$plaId}-{$trabId}-" . ($item3['id'] ?? '')] ?? 0.0, 2);
                $fila[] = $imp;
                $sumAporte += $imp;
            }
            $sumDeduc = 0.0;
            foreach ($l_tr_descuento as $item4) {
                $imp = round($mapTrabPla["{$plaId}-{$trabId}-" . ($item4['id'] ?? '')] ?? 0.0, 2);
                $fila[] = $imp;
                $sumDeduc += $imp;
            }
            $totApDed = round($sumAporte + $sumDeduc, 2);
            $fila[]   = $totApDed;
            $fila[]   = round($sumIng - $totApDed, 2);

            foreach ($l_aporte_emp as $item5) {
                $fila[] = round($mapTrabPla["{$plaId}-{$trabId}-" . ($item5['id'] ?? '')] ?? 0.0, 2);
            }

            $sumBaseAfp = 0.0;
            foreach ($l_ingrBaseAFP as $item30) {
                $sumBaseAfp += ($mapTrabPla["{$plaId}-{$trabId}-" . ($item30['id'] ?? '')] ?? 0.0);
            }
            $impInasist = ($remBas / 30.0) * ($imp07 + $imp10 + $imp14);
            $impPlame   = $imp121 + $impInasist;

            array_push(
                $fila,
                trim((string) ($item['trab_cuspp'] ?? '')),
                trim((string) ($item['dlab_num_cuenta'] ?? '')),
                trim((string) ($item['dlab_entidadfinanciera'] ?? '')),
                trim((string) ($item['dlab_nomb_tipt'] ?? '')),
                '',
                round((float) ($item['remunpactada'] ?? 0), 2),
                round($sumBaseAfp, 2),
                round($impInasist, 2),
                round($impPlame, 2),
                trim((string) ($item['GrupoCentroCosto'] ?? '')),
                trim((string) ($item['cargo_id'] ?? ''))
            );

            $tot['rembasica'] += $remBas; $tot['diasbase'] += $dBase; $tot['hlab'] += $hLab; $tot['diasNoLab'] += $sumDiasNoLab;
            $tot['l06'] += $imp06; $tot['l07'] += $imp07; $tot['l08'] += $imp08; $tot['l09'] += $imp09; $tot['l10'] += $imp10;
            $tot['l11'] += $imp11; $tot['l12'] += $imp12; $tot['l13'] += $imp13; $tot['l14'] += $imp14;
            $tot['baseafp'] += $sumBaseAfp; $tot['inasistencia'] += $impInasist; $tot['remunplame'] += $impPlame;

            $rows[] = $fila;
        }

        $heSum = $datosSumTotalHExtrasTrab[0] ?? null;
        $totals = [
            '', '', '', '', '', '', '', '', 'TOTAL',
            round($tot['rembasica'], 2), round($tot['diasbase'], 2), round($tot['hlab'], 2), round($tot['diasNoLab'], 2),
            round($tot['l06'], 2), round($tot['l07'], 2), round($tot['l08'], 2), round($tot['l09'], 2), round($tot['l10'], 2),
            round($tot['l11'], 2), round($tot['l12'], 2), round($tot['l13'], 2), round($tot['l14'], 2),
            $heSum ? round(((float) ($heSum['STHE25'] ?? 0)) / 60, 2) : 0.0,
            $heSum ? round(((float) ($heSum['STHE35'] ?? 0)) / 60, 2) : 0.0,
            $heSum ? round(((float) ($heSum['STHNOCT'] ?? 0)) / 60, 2) : 0.0,
            $heSum ? round(((float) ($heSum['STHFER'] ?? 0)) / 60, 2) : 0.0,
        ];
        $totIng = 0.0;
        foreach ($l_ingresos as $i21) {
            $v = round($mapSumTotal["{$ultimoPlaId}-" . ($i21['id'] ?? '')] ?? 0.0, 2);
            $totals[] = $v; $totIng += $v;
        }
        $totals[] = round($totIng, 2);
        $totals[] = '';
        $totAp = 0.0;
        foreach ($l_aporte_tra as $i11) {
            $v = round($mapSumTotal["{$ultimoPlaId}-" . ($i11['id'] ?? '')] ?? 0.0, 2);
            $totals[] = $v; $totAp += $v;
        }
        $totDed = 0.0;
        foreach ($l_tr_descuento as $i22) {
            $v = round($mapSumTotal["{$ultimoPlaId}-" . ($i22['id'] ?? '')] ?? 0.0, 2);
            $totals[] = $v; $totDed += $v;
        }
        $totApDed = round($totAp + $totDed, 2);
        $totals[] = $totApDed;
        $totals[] = round($totIng - $totApDed, 2);
        foreach ($l_aporte_emp as $i23) {
            $totals[] = round($mapSumTotal["{$ultimoPlaId}-" . ($i23['id'] ?? '')] ?? 0.0, 2);
        }
        array_push(
            $totals,
            '', '', '', '', '', '',
            round($tot['baseafp'], 2), round($tot['inasistencia'], 2), round($tot['remunplame'], 2), '', ''
        );

        return [
            'filename'   => "Reporte_Planilla_{$periodoCodigo}" . ($codigoPla !== '' ? "_{$codigoPla}" : '') . '.xlsx',
            'sheet_name' => 'Reporte Planilla ' . $periodoCodigo,
            'titulo'     => "Reporte de planilla {$periodoCodigo} - {$abreviaturaEmpresa}",
            'headers'    => $headers,
            'rows'       => $rows,
            'totals'     => $totals,
        ];
    }

    private function ap_armar_payload_vacaciones(array $valoresPlanilla, string $periodoCodigoDefault, string $descripcionEmpresa): array
    {
        $datosTrabajadores = $valoresPlanilla['datos_trabajadores'] ?? [];
        $planillaH         = $valoresPlanilla['planillaH'] ?? [];
        $periodoApi        = $valoresPlanilla['periodo'] ?? [];
        $periodoCodigo     = trim((string) ($planillaH['periodocodigo'] ?? $periodoCodigoDefault));
        $fechaIni          = (string) ($periodoApi['fechainicio'] ?? '');

        $mesesLbl = [
            $this->ap_orden_mes_anio_reporte($fechaIni, 6),
            $this->ap_orden_mes_anio_reporte($fechaIni, 5),
            $this->ap_orden_mes_anio_reporte($fechaIni, 4),
            $this->ap_orden_mes_anio_reporte($fechaIni, 3),
            $this->ap_orden_mes_anio_reporte($fechaIni, 2),
            $this->ap_orden_mes_anio_reporte($fechaIni, 1),
        ];

        $camposNum = [
            'parm_horaextra1','parm_horaextra2','parm_horaextra3','parm_horaextra4','parm_horaextra5','parm_horaextra6','parm_prom_he',
            'parm_produccion1','parm_produccion2','parm_produccion3','parm_produccion4','parm_produccion5','parm_produccion6','parm_prom_bono',
            'parm_comision1','parm_comision2','parm_comision3','parm_comision4','parm_comision5','parm_comision6','parm_prom_comi',
            'parm_feriado1','parm_feriado2','parm_feriado3','parm_feriado4','parm_feriado5','parm_feriado6','parm_prom_fe',
            'parm_horanocturno1','parm_horanocturno2','parm_horanocturno3','parm_horanocturno4','parm_horanocturno5','parm_horanocturno6','parm_prom_hnoct',
            'parm_bonifafecta1','parm_bonifafecta2','parm_bonifafecta3','parm_bonifafecta4','parm_bonifafecta5','parm_bonifafecta6','parm_prom_bonifafecta',
            'remuncomputable','jlab_dias_vac','varimporte118',
        ];

        $sum = array_fill_keys($camposNum, 0.0);
        $rows = [];
        foreach ($datosTrabajadores as $idx => $item) {
            $fila = [
                $idx + 1,
                trim((string) ($item['nombretrabajador'] ?? '')),
                trim((string) ($item['dni_trab'] ?? '')),
                trim((string) ($item['fechaingreso'] ?? '')),
                round((float) ($item['sueldo_remun'] ?? 0), 2),
            ];
            foreach ($camposNum as $c) {
                $v = round((float) ($item[$c] ?? 0), 2);
                $sum[$c] = round($sum[$c] + $v, 2);
                $fila[] = $v;
            }
            $fila[] = trim((string) ($item['boleta_periodo'] ?? ''));
            $rows[] = $fila;
        }

        $totals = ['TOTALES', '', '', '', ''];
        foreach ($camposNum as $c) {
            $totals[] = $sum[$c];
        }
        $totals[] = '';

        return [
            'filename'   => "Reporte_REMUN_VAC_{$periodoCodigo}.xlsx",
            'sheet_name' => 'RP02 - ' . $periodoCodigo,
            'titulo'     => "{$descripcionEmpresa} - PERIODO: {$periodoCodigo}",
            'subtitulo'  => 'Reporte de remuneraciones computables para vacaciones',
            'meses_lbl'  => $mesesLbl,
            'rows'       => $rows,
            'totals'     => $totals,
        ];
    }
}
