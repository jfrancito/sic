<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\ReporteContableTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class ValidacionReparableController extends Controller
{
    use UserTraits, GeneralesTraits, ReporteContableTraits;

    public function actionListarValidacionReparables($idopcion = '')
    {
        if ($idopcion !== '') {
            $validarurl = $this->user_url($idopcion, 'ver');
            if ($validarurl !== 'true') {
                return $validarurl;
            }
        }

        View::share('titulo', 'Validación y Corrección de Asientos Reparables');

        $empresaId    = Session::get('empresa')->COD_EMPR;
        $anio         = (int) date('Y');
        $comboAnio    = $this->gn_combo_array('SELECCIONE OPCION', '', $this->rc_array_anio_cuentas_contable($empresaId));
        $comboPeriodo = $this->rc_combo_periodo_xanio_xempresa($anio, $empresaId);

        $comboEstados = [
            'TODOS'                    => 'Todos los Documentos',
            'DUPLICIDAD_GASTO'         => 'Duplicidad: Compra + Reparable (sin reversión)',
            'REVERSION_HUERFANA'       => 'Reversión Huérfana (sin reparable activo)',
            'REVERSION_HUERFANA_TOTAL' => 'Reversión Huérfana Total',
            'ASIENTOS_DUPLICADOS'      => 'Asientos Duplicados',
            'CORRECTO'                 => 'Correctos',
        ];

        return View::make('pages.validacion_reparable.lista', [
            'idopcion'      => $idopcion,
            'combo_anio_pc' => $comboAnio,
            'combo_periodo' => $comboPeriodo,
            'combo_estados' => $comboEstados,
            'anio'          => $anio,
        ]);
    }

    private function getQueryData(string $codEmpr, $anio, string $periodoId = ''): array
    {
        $sql = "
        WITH TBL_ASIENTOS_GLOBAL AS (
            SELECT
                AST.COD_ASIENTO,
                AST.COD_PERIODO,
                AST.TXT_REFERENCIA,
                AST.COD_CATEGORIA_TIPO_ASIENTO,
                AST.TXT_CATEGORIA_TIPO_ASIENTO,
                AST.TXT_GLOSA,
                AST.FEC_ASIENTO,
                AST.CAN_TOTAL_DEBE,
                AST.CAN_TOTAL_HABER,
                AST.TXT_EMPR_CLI,
                PER.COD_MES,
                PER.COD_ANIO,
                PER.TXT_NOMBRE AS NOM_PERIODO,
                CASE
                    WHEN AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004' AND AST.TXT_GLOSA NOT LIKE '%reparable%' AND AST.TXT_GLOSA NOT LIKE '%reversion%' THEN 'COMPRAS'
                    WHEN AST.TXT_GLOSA LIKE '%reparable%' AND AST.TXT_GLOSA NOT LIKE '%reversion%' THEN 'REPARABLES'
                    WHEN AST.TXT_GLOSA LIKE '%reparable%' AND AST.TXT_GLOSA LIKE '%reversion%' THEN 'REPARABLES_REV'
                    ELSE 'OTROS'
                END AS TIPO_ASIENTO_GRUPO
            FROM WEB.asientos (NOLOCK) AST
            INNER JOIN CON.PERIODO (NOLOCK) PER ON PER.COD_PERIODO = AST.COD_PERIODO
            WHERE AST.TXT_TIPO_REFERENCIA = 'dbo.FE_DOCUMENTO'
              AND AST.COD_ESTADO = 1
              AND PER.COD_EMPR = ?
              AND PER.COD_ANIO = ?
        ),
        TBL_AGRUPACION AS (
            SELECT
                G.TXT_REFERENCIA,
                COUNT(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'COMPRAS' THEN 1 END) AS CANT_COMPRAS,
                COUNT(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'OTROS' THEN 1 END) AS CANT_OTROS,
                COUNT(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'REPARABLES' THEN 1 END) AS CANT_REPARABLES,
                COUNT(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'REPARABLES_REV' THEN 1 END) AS CANT_REPARABLES_REV,
                MAX(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'COMPRAS' THEN G.COD_ASIENTO END) AS COD_ASIENTO_COMPRA,
                MAX(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'OTROS' THEN G.COD_ASIENTO END) AS COD_ASIENTO_OTRO,
                MAX(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'REPARABLES' THEN G.COD_ASIENTO END) AS COD_ASIENTO_REPARABLE,
                MAX(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'REPARABLES_REV' THEN G.COD_ASIENTO END) AS COD_ASIENTO_REPARABLE_REV,
                MAX(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'COMPRAS' THEN G.NOM_PERIODO END) AS PERIODO_COMPRA_NOM,
                MAX(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'OTROS' THEN G.NOM_PERIODO END) AS PERIODO_OTRO_NOM,
                MAX(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'REPARABLES' THEN G.NOM_PERIODO END) AS PERIODO_REPARABLE_NOM,
                MAX(CASE WHEN G.TIPO_ASIENTO_GRUPO = 'REPARABLES_REV' THEN G.NOM_PERIODO END) AS PERIODO_REPARABLE_REV_NOM,
                MAX(G.TXT_EMPR_CLI) AS PROVEEDOR,
                MAX(G.CAN_TOTAL_DEBE) AS TOTAL_DOC,
                MAX(CASE WHEN ? = '' OR G.COD_PERIODO = ? THEN 1 ELSE 0 END) AS TIENE_EN_PERIODO
            FROM TBL_ASIENTOS_GLOBAL G
            GROUP BY G.TXT_REFERENCIA
        )
        SELECT
            A.*,
            FE.SERIE,
            FE.NUMERO,
            FE.FEC_VENTA as FEC_EMISION,
            FE.RZ_PROVEEDOR,
            CASE
                WHEN (A.CANT_COMPRAS >= 1 OR A.CANT_OTROS >= 1) AND A.CANT_REPARABLES >= 1 AND A.CANT_REPARABLES_REV = 0 THEN 'DUPLICIDAD_GASTO'
                WHEN (A.CANT_COMPRAS >= 1 OR A.CANT_OTROS >= 1) AND A.CANT_REPARABLES = 0 AND A.CANT_REPARABLES_REV >= 1 THEN 'REVERSION_HUERFANA'
                WHEN A.CANT_COMPRAS = 0 AND A.CANT_OTROS = 0 AND A.CANT_REPARABLES = 0 AND A.CANT_REPARABLES_REV >= 1 THEN 'REVERSION_HUERFANA_TOTAL'
                WHEN A.CANT_REPARABLES > 1 OR A.CANT_REPARABLES_REV > 1 THEN 'ASIENTOS_DUPLICADOS'
                ELSE 'CORRECTO'
            END AS ESTADO_DIAGNOSTICO,
            CASE
                WHEN (A.CANT_COMPRAS >= 1 OR A.CANT_OTROS >= 1) AND A.CANT_REPARABLES >= 1 AND A.CANT_REPARABLES_REV = 0 THEN A.COD_ASIENTO_REPARABLE
                WHEN (A.CANT_COMPRAS >= 1 OR A.CANT_OTROS >= 1) AND A.CANT_REPARABLES = 0 AND A.CANT_REPARABLES_REV >= 1 THEN A.COD_ASIENTO_REPARABLE_REV
                WHEN A.CANT_COMPRAS = 0 AND A.CANT_OTROS = 0 AND A.CANT_REPARABLES = 0 AND A.CANT_REPARABLES_REV >= 1 THEN A.COD_ASIENTO_REPARABLE_REV
                ELSE ''
            END AS ASIENTO_A_ANULAR,
            CASE
                WHEN (A.CANT_COMPRAS >= 1 OR A.CANT_OTROS >= 1) AND A.CANT_REPARABLES >= 1 AND A.CANT_REPARABLES_REV = 0 THEN 'ANULAR_REPARABLE'
                WHEN (A.CANT_COMPRAS >= 1 OR A.CANT_OTROS >= 1) AND A.CANT_REPARABLES = 0 AND A.CANT_REPARABLES_REV >= 1 THEN 'ANULAR_REVERSION'
                WHEN A.CANT_COMPRAS = 0 AND A.CANT_OTROS = 0 AND A.CANT_REPARABLES = 0 AND A.CANT_REPARABLES_REV >= 1 THEN 'ANULAR_REVERSION'
                ELSE ''
            END AS ACCION_SUGERIDA
        FROM TBL_AGRUPACION A
        LEFT JOIN FE_DOCUMENTO (NOLOCK) FE ON FE.ID_DOCUMENTO = A.TXT_REFERENCIA
        WHERE A.TIENE_EN_PERIODO = 1
        ORDER BY A.TXT_REFERENCIA
        ";

        return DB::connection('sqlsrv')->select($sql, [$codEmpr, $anio, $periodoId, $periodoId]);
    }

    public function actionAjaxListaValidacionReparables(Request $request)
    {
        set_time_limit(0);
        $anio         = trim((string) $request->input('anio', date('Y')));
        $periodoId    = trim((string) $request->input('periodo_id', ''));
        $estadoFiltro = trim((string) $request->input('estado_filtro', 'INCONSISTENTES'));
        $codEmpr      = Session::get('empresa')->COD_EMPR;

        try {
            $todos = $this->getQueryData($codEmpr, $anio, $periodoId);

            $kpis = [
                'total'          => count($todos),
                'correctos'      => 0,
                'duplicidad'     => 0,
                'reversion'      => 0,
                'duplicados'     => 0,
                'inconsistentes' => 0,
            ];

            $rows = [];
            foreach ($todos as $d) {
                $est = $d->ESTADO_DIAGNOSTICO;
                if ($est === 'CORRECTO') { $kpis['correctos']++; }
                elseif ($est === 'DUPLICIDAD_GASTO') { $kpis['duplicidad']++; }
                elseif ($est === 'REVERSION_HUERFANA' || $est === 'REVERSION_HUERFANA_TOTAL') { $kpis['reversion']++; }
                elseif ($est === 'ASIENTOS_DUPLICADOS') { $kpis['duplicados']++; }

                $incluir = match ($estadoFiltro) {
                    'TODOS'              => true,
                    'INCONSISTENTES'     => $est !== 'CORRECTO',
                    'REVERSION_HUERFANA' => in_array($est, ['REVERSION_HUERFANA', 'REVERSION_HUERFANA_TOTAL'], true),
                    default              => $est === $estadoFiltro,
                };
                if (!$incluir) { continue; }

                $rows[] = [
                    'TXT_REFERENCIA'            => trim((string) $d->TXT_REFERENCIA),
                    'SERIE'                     => trim((string) ($d->SERIE ?? '')),
                    'NUMERO'                    => trim((string) ($d->NUMERO ?? '')),
                    'FEC_EMISION'               => !empty($d->FEC_EMISION) ? date('d/m/Y', strtotime((string) $d->FEC_EMISION)) : '-',
                    'PROVEEDOR'                 => trim((string) ($d->RZ_PROVEEDOR ?? $d->PROVEEDOR ?? '')),
                    'COD_ASIENTO_COMPRA'        => trim((string) ($d->COD_ASIENTO_COMPRA ?? $d->COD_ASIENTO_OTRO ?? '')),
                    'PERIODO_COMPRA_NOM'        => trim((string) ($d->PERIODO_COMPRA_NOM ?? $d->PERIODO_OTRO_NOM ?? '')),
                    'COD_ASIENTO_REPARABLE'     => trim((string) ($d->COD_ASIENTO_REPARABLE ?? '')),
                    'PERIODO_REPARABLE_NOM'     => trim((string) ($d->PERIODO_REPARABLE_NOM ?? '')),
                    'COD_ASIENTO_REPARABLE_REV' => trim((string) ($d->COD_ASIENTO_REPARABLE_REV ?? '')),
                    'PERIODO_REPARABLE_REV_NOM' => trim((string) ($d->PERIODO_REPARABLE_REV_NOM ?? '')),
                    'ESTADO_DIAGNOSTICO'        => $est,
                    'ASIENTO_A_ANULAR'          => trim((string) ($d->ASIENTO_A_ANULAR ?? '')),
                    'ACCION_SUGERIDA'           => trim((string) ($d->ACCION_SUGERIDA ?? '')),
                ];
            }
            $kpis['inconsistentes'] = $kpis['duplicidad'] + $kpis['reversion'] + $kpis['duplicados'];

            return response()->json([
                'success' => true,
                'kpis'    => $kpis,
                'data'    => $rows,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en ValidacionReparable', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al consultar validación de reparables.');
        }
    }

    public function actionAjaxAnularAsientoReparable(Request $request)
    {
        $codAsiento = trim((string) $request->input('cod_asiento', ''));
        $codEmpr    = Session::get('empresa')->COD_EMPR;
        $usuarioId  = Session::get('usuario')->id;
        $fechaAud   = Carbon::now()->format('Ymd H:i:s');

        if ($codAsiento === '') {
            return response()->json(['success' => false, 'message' => 'Código de asiento no especificado.'], 422);
        }

        DB::connection('sqlsrv')->beginTransaction();
        try {
            $asiento = DB::connection('sqlsrv')->table('WEB.asientos')
                ->where('COD_ASIENTO', $codAsiento)
                ->where('COD_EMPR', $codEmpr)
                ->first();

            if (!$asiento) {
                DB::connection('sqlsrv')->rollBack();
                return response()->json(['success' => false, 'message' => "El asiento {$codAsiento} no existe."], 404);
            }

            DB::connection('sqlsrv')->table('WEB.asientomovimientos')
                ->where('COD_ASIENTO', $codAsiento)
                ->where('COD_EMPR', $codEmpr)
                ->update([
                    'COD_ESTADO'            => 0,
                    'COD_USUARIO_MODIF_AUD' => $usuarioId,
                    'FEC_USUARIO_MODIF_AUD' => $fechaAud,
                ]);

            DB::connection('sqlsrv')->table('WEB.asientos')
                ->where('COD_ASIENTO', $codAsiento)
                ->where('COD_EMPR', $codEmpr)
                ->update([
                    'COD_ESTADO'            => 0,
                    'IND_ANULADO'           => 1,
                    'COD_USUARIO_MODIF_AUD' => $usuarioId,
                    'FEC_USUARIO_MODIF_AUD' => $fechaAud,
                ]);

            DB::connection('sqlsrv')->commit();
            return response()->json(['success' => true, 'message' => "El asiento {$codAsiento} ha sido anulado correctamente."]);
        } catch (\Throwable $e) {
            DB::connection('sqlsrv')->rollBack();
            Log::error('Error anulando asiento reparable', ['cod_asiento' => $codAsiento, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al anular asiento.');
        }
    }

    public function actionAjaxAnularAsientosReparablesLote(Request $request)
    {
        $asientos  = $request->input('asientos', []);
        $codEmpr   = Session::get('empresa')->COD_EMPR;
        $usuarioId = Session::get('usuario')->id;
        $fechaAud  = Carbon::now()->format('Ymd H:i:s');

        if (empty($asientos) || !is_array($asientos)) {
            return response()->json(['success' => false, 'message' => 'No se seleccionaron asientos para anular.'], 422);
        }

        DB::connection('sqlsrv')->beginTransaction();
        try {
            $count = 0;
            foreach ($asientos as $codAsiento) {
                $codAsiento = trim((string) $codAsiento);
                if ($codAsiento === '') { continue; }

                DB::connection('sqlsrv')->table('WEB.asientomovimientos')
                    ->where('COD_ASIENTO', $codAsiento)
                    ->where('COD_EMPR', $codEmpr)
                    ->where('COD_ESTADO', 1)
                    ->update([
                        'COD_ESTADO'            => 0,
                        'COD_USUARIO_MODIF_AUD' => $usuarioId,
                        'FEC_USUARIO_MODIF_AUD' => $fechaAud,
                    ]);

                $upd = DB::connection('sqlsrv')->table('WEB.asientos')
                    ->where('COD_ASIENTO', $codAsiento)
                    ->where('COD_EMPR', $codEmpr)
                    ->where('COD_ESTADO', 1)
                    ->update([
                        'COD_ESTADO'            => 0,
                        'IND_ANULADO'           => 1,
                        'COD_USUARIO_MODIF_AUD' => $usuarioId,
                        'FEC_USUARIO_MODIF_AUD' => $fechaAud,
                    ]);
                if ($upd > 0) { $count++; }
            }
            DB::connection('sqlsrv')->commit();
            return response()->json(['success' => true, 'message' => "Se anularon con éxito {$count} asiento(s) inconsistente(s)."]);
        } catch (\Throwable $e) {
            DB::connection('sqlsrv')->rollBack();
            Log::error('Error anulando reparables lote', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error durante la anulación por lote.');
        }
    }
}
