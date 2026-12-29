<?php

namespace App\Http\Controllers;

use App\Models\ActivoFijo;
use App\Models\Asiento;
use App\Models\AsientoMovimiento;
use App\Models\CategoriaActivoFijo;
use App\Models\ConPeriodo;
use App\Models\DepreciacionActivoFijo;
use App\Models\DepreciacionActivoFijoAnio;
use App\Traits\ActivoFijoTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * DepreciacionActivoFijoController
 * Opción: /depreciacion-activo-fijo/{idopcion}
 * Ejecuta el cálculo de depreciación (simulado o procesado, periodo único o acumulado)
 * y la generación de asientos contables de depreciación.
 */
class DepreciacionActivoFijoController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ActivoFijoTraits;

    private function diasMes(int $mes, int $anio): int
    {
        return cal_days_in_month(CAL_GREGORIAN, max(1, min(12, $mes)), $anio);
    }

    private function diasAnio(int $anio): int
    {
        return (date('L', mktime(0, 0, 0, 1, 1, $anio)) === '1') ? 366 : 365;
    }

    private function compararFechasDias(string $f1, string $f2): int
    {
        $d1 = Carbon::parse($f1)->startOfDay();
        $d2 = Carbon::parse($f2)->startOfDay();
        return (int) $d1->diffInDays($d2, false);
    }

    private function siguienteNroAsiento(string $tabla): string
    {
        $max = DB::table($tabla)->where('NRO_ASIENTO', 'like', 'RJ%')
            ->selectRaw('MAX(SUBSTRING(NRO_ASIENTO, 3, 7)) as id')
            ->value('id');
        return 'RJ' . str_pad((string) ((int) $max + 1), 7, '0', STR_PAD_LEFT);
    }

    private function siguienteCodAsiento(string $tabla): string
    {
        $max = DB::table($tabla)->where('COD_ASIENTO', 'like', 'ICCHAC%')
            ->selectRaw('MAX(SUBSTRING(COD_ASIENTO, 7, 10)) as id')
            ->value('id');
        return 'ICCHAC' . str_pad((string) ((int) $max + 1), 10, '0', STR_PAD_LEFT);
    }

    private function siguienteCodAsientoMov(string $tabla): string
    {
        $max = DB::table($tabla)->where('COD_ASIENTO_MOVIMIENTO', 'like', 'ICCHAM%')
            ->selectRaw('MAX(SUBSTRING(COD_ASIENTO_MOVIMIENTO, 7, 10)) as id')
            ->value('id');
        return 'ICCHAM' . str_pad((string) ((int) $max + 1), 10, '0', STR_PAD_LEFT);
    }

    private function formatearActivosDepreciables(string $empresaId): array
    {
        $rows = $this->af_get_activos_depreciables($empresaId);
        $out  = [];
        foreach ($rows as $idx => $af) {
            $fec = (string) ($af->fecha_inicio_depreciacion ?? '');
            $out[] = [
                'item'                      => $idx + 1,
                'id'                        => trim((string) $af->id),
                'nombre'                    => trim((string) ($af->nombre ?? '')),
                'marca'                     => trim((string) ($af->marca ?? '')),
                'modelo'                    => trim((string) ($af->modelo ?? '')),
                'numero_serie'              => trim((string) ($af->numero_serie ?? '')),
                'cad_recibe'                => trim((string) ($af->CAD_RECIBE ?? '')),
                'cod_recibe'                => trim((string) ($af->COD_RECIBE ?? '')),
                'fecha_inicio_depreciacion' => $fec !== '' ? date('Y-m-d', strtotime($fec)) : '',
                'base_de_calculo'           => round((float) ($af->base_de_calculo ?? 0), 2),
                'depreciacion_acumulada'    => round((float) ($af->depreciacion_acumulada ?? 0), 2),
            ];
        }
        return $out;
    }

    /** Pantalla principal y ejecución POST de depreciación (/depreciacion-activo-fijo/{idopcion}). */
    public function DepreciarActivosFijos(string $idopcion, Request $request)
    {
        @set_time_limit(0);

        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'No tiene permisos para ver esta opción.'], 403)
                : $validarurl;
        }

        View::share('titulo', 'Depreciación de Activos Fijos');

        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));

        if ($request->isMethod('post')) {
            if ($this->user_url($idopcion, 'anadir') !== 'true' && $this->user_url($idopcion, 'modificar') !== 'true') {
                return response()->json(['success' => false, 'message' => 'No tiene permisos para ejecutar la depreciación.'], 403);
            }

            $request->validate([
                'hperiodo_id'   => 'required|string|max:50',
                'hactivosfijos' => 'required|string',
                'calculo'       => 'required|in:unico,ultimo',
                'condicion'     => 'required|in:simulado,procesado',
            ], [
                'hperiodo_id.required'   => 'Seleccione un periodo contable.',
                'hactivosfijos.required' => 'Seleccione al menos un activo fijo.',
            ]);

            $lactivos = json_decode((string) $request->input('hactivosfijos'), true);
            if (!is_array($lactivos) || empty($lactivos)) {
                return response()->json(['success' => false, 'message' => 'Debe seleccionar al menos un activo fijo para depreciar.'], 422);
            }

            $periodo = ConPeriodo::where('COD_PERIODO', '=', trim((string) $request->input('hperiodo_id')))
                ->where('COD_EMPR', '=', $empresaId)
                ->first();

            if (!$periodo) {
                return response()->json(['success' => false, 'message' => 'El periodo seleccionado no es válido para la empresa activa.'], 422);
            }

            try {
                DB::beginTransaction();

                $depreciacionTotal = 0.0;
                $resultadoAsientos = [];
                $activoIds         = array_values(array_unique(array_filter(array_column($lactivos, 'data_cod_activo'))));

                $activosMap       = collect();
                $yaDepreciadosMap = [];
                $depAnioMap       = collect();
                $depFechasAnioMap = [];

                foreach (array_chunk($activoIds, 500) as $chunkIds) {
                    $activosMap = $activosMap->merge(
                        ActivoFijo::with('categoria')
                            ->where('cod_empresa', '=', $empresaId)
                            ->whereIn('id', $chunkIds)
                            ->get()
                            ->keyBy('id')
                    );

                    $yaDepreciadosMap += DepreciacionActivoFijo::whereIn('activo_fijo_id', $chunkIds)
                        ->where('mes', '=', $periodo->COD_MES)
                        ->where('anio', '=', $periodo->COD_ANIO)
                        ->pluck('id', 'activo_fijo_id')
                        ->toArray();

                    $depAnioMap = $depAnioMap->merge(
                        DepreciacionActivoFijoAnio::whereIn('activo_fijo_id', $chunkIds)
                            ->where('anio', '=', $periodo->COD_ANIO)
                            ->get()
                            ->keyBy('activo_fijo_id')
                    );

                    $fechasChunk = DB::table('WEB.depreciacionesactivosfijos')
                        ->selectRaw('activo_fijo_id, MIN(fecha_inicio) as fecha_inicio, MAX(fecha_fin) as fecha_fin')
                        ->whereIn('activo_fijo_id', $chunkIds)
                        ->where('anio', '=', $periodo->COD_ANIO)
                        ->groupBy('activo_fijo_id')
                        ->get();

                    foreach ($fechasChunk as $fc) {
                        $depFechasAnioMap[$fc->activo_fijo_id] = $fc;
                    }
                }

                $maxDepId    = DB::table('WEB.depreciacionesactivosfijos')->max('id');
                $nextDepSeq  = $maxDepId ? ((int) substr(trim((string) $maxDepId), 4) + 1) : 1;
                $maxAnioId   = DB::table('WEB.depreciacionactivosfijosanio')->max('id');
                $nextAnioSeq = $maxAnioId ? ((int) substr(trim((string) $maxAnioId), 4) + 1) : 1;

                $preloaded = [
                    'yaDepreciados'  => $yaDepreciadosMap,
                    'depAnioMap'     => $depAnioMap,
                    'depFechasAnio'  => $depFechasAnioMap,
                    'nextDepSeq'     => $nextDepSeq,
                    'nextAnioSeq'    => $nextAnioSeq,
                    'depInsertBatch' => [],
                ];

                $procesados = 0;
                foreach ($lactivos as $activoItem) {
                    $cod = trim((string) ($activoItem['data_cod_activo'] ?? ''));
                    if ($cod === '') {
                        continue;
                    }
                    $activofijo = $activosMap->get($cod) ?: ActivoFijo::with('categoria')->where('cod_empresa', '=', $empresaId)->find($cod);
                    if (!$activofijo || !$activofijo->categoria) {
                        continue;
                    }
                    $res = $this->depreciar($request, $activofijo, $periodo, $preloaded);
                    $depreciacionTotal += (float) ($res['resultado'] ?? 0);
                    $procesados++;
                }

                if (!empty($preloaded['depInsertBatch'])) {
                    foreach (array_chunk($preloaded['depInsertBatch'], 50) as $depChunk) {
                        DB::table('WEB.depreciacionesactivosfijos')->insert($depChunk);
                    }
                }

                if ($request->input('asientos') === 'on') {
                    $usuarioNom = mb_substr(trim((string) (Session::get('usuario')->id ?? Session::get('usuario')->name ?? Session::get('usuario')->nombre ?? 'SISTEMA')), 0, 20);
                    $ahora      = Carbon::now()->format('Ymd H:i:s');

                    $asientosId = $this->af_encontrar_cod_asiento(
                        $empresaId,
                        'CEN0000000000001',
                        $periodo->COD_PERIODO,
                        'TAS0000000000007',
                        'DEPRECIACION'
                    );
                    $this->af_anular_asientos($asientosId, $usuarioNom, $ahora);

                    $categoriasFijos = CategoriaActivoFijo::where('id', '<>', 'CAF0000000000004')->get();
                    foreach ($categoriasFijos as $cat) {
                        $rpta = $this->generarAsientosAF(trim((string) $cat->id), $periodo, $empresaId, $usuarioNom);
                        if (!empty($rpta['error'])) {
                            DB::rollBack();
                            return response()->json(['success' => false, 'message' => $rpta['mensaje']], 422);
                        }
                        if ((int) ($rpta['cantidad'] ?? 0) > 0) {
                            $resultadoAsientos[] = [
                                'categoria' => trim((string) $cat->nombre),
                                'cantidad'  => (int) $rpta['cantidad'],
                            ];
                        }
                    }

                    if (!$this->existeAsientosAperturaAnio($empresaId, $periodo)) {
                        foreach (['APERTURA', 'SALDO'] as $condAs) {
                            $r = $this->generarAsientosCompraAF($condAs, $periodo, $empresaId, $usuarioNom);
                            if (!empty($r['error'])) {
                                DB::rollBack();
                                return response()->json(['success' => false, 'message' => $r['mensaje']], 422);
                            }
                        }
                    }

                    if (!$this->existeAsientosAdquisicionAnio($empresaId)) {
                        $r = $this->generarAsientosCompraAF('ADQUISICION', $periodo, $empresaId, $usuarioNom);
                        if (!empty($r['error'])) {
                            DB::rollBack();
                            return response()->json(['success' => false, 'message' => $r['mensaje']], 422);
                        }
                    }

                    $rMov = $this->generarAsientosCompraAF('MOVIMIENTO', $periodo, $empresaId, $usuarioNom);
                    if (!empty($rMov['error'])) {
                        DB::rollBack();
                        return response()->json(['success' => false, 'message' => $rMov['mensaje']], 422);
                    }
                }

                DB::commit();

                return response()->json([
                    'success'            => true,
                    'message'            => 'Depreciación (' . strtoupper((string) $request->input('condicion')) . ') ejecutada con éxito.',
                    'procesados'         => $procesados,
                    'monto_total'        => round($depreciacionTotal, 2),
                    'periodo'            => trim((string) $periodo->TXT_CODIGO),
                    'condicion'          => (string) $request->input('condicion'),
                    'resultado_asientos' => $resultadoAsientos,
                    'data'               => $this->formatearActivosDepreciables($empresaId),
                ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
            } catch (\Throwable $e) {
                DB::rollBack();
                Log::error('Error en Depreciación de Activos Fijos', [
                    'empresa_id' => $empresaId,
                    'error'      => $e->getMessage(),
                ]);
                return $this->gn_error_respuesta($e, 'Error al ejecutar la depreciación');
            }
        }

        $anio         = (int) Carbon::now()->year;
        $comboPeriodo = $this->af_combo_periodo_xanio_xempresa($anio, $empresaId, '', 'SELECCIONE OPCION', 12);
        $listaActivos = $this->formatearActivosDepreciables($empresaId);

        return View::make('pages.activos_fijos.depreciacion', [
            'idopcion'      => $idopcion,
            'combo_periodo' => $comboPeriodo,
            'listaactivos'  => $listaActivos,
        ]);
    }

    private function validarPeriodo(string $activo, int $mes, int $anio, string $tipoActivo, int $anioIni, int $mesIni, ?array $yaDepMap = null): array
    {
        $existe = $yaDepMap !== null
            ? isset($yaDepMap[$activo])
            : DepreciacionActivoFijo::where('activo_fijo_id', '=', $activo)->where('mes', '=', $mes)->where('anio', '=', $anio)->exists();

        if ($existe || $tipoActivo === 'COMPUESTO' || $anioIni > $anio || ($anioIni === $anio && $mesIni > $mes)) {
            return ['error' => 1];
        }
        return ['error' => 0];
    }

    private function validarDepreciacionAnioRapido(ActivoFijo $activofijo, ConPeriodo $periodo, string $condicion, array &$preloaded): DepreciacionActivoFijoAnio
    {
        $anio       = (int) $periodo->COD_ANIO;
        $consulta   = $preloaded['depAnioMap']->get($activofijo->id);
        $fechas     = $preloaded['depFechasAnio'][$activofijo->id] ?? null;
        $fechaIni   = $fechas ? $fechas->fecha_inicio : $activofijo->fecha_inicio_depreciacion;
        $fechaFin   = $fechas ? $fechas->fecha_fin : $activofijo->ultima_fecha_depreciacion;
        $usuarioId  = trim((string) (Session::get('usuario')->id ?? ''));

        if (!$consulta) {
            $reg                    = new DepreciacionActivoFijoAnio();
            $reg->id                = 'ACTF' . str_pad((string) ($preloaded['nextAnioSeq']++), 12, '0', STR_PAD_LEFT);
            $reg->activo_fijo_id    = $activofijo->id;
            $reg->anio              = $anio;
            $reg->fecha_inicio      = $fechaIni;
            $reg->fecha_fin         = is_null($fechaFin) ? $activofijo->fecha_inicio_depreciacion : $fechaFin;
            $reg->tasa_depreciacion = $activofijo->categoria->tasa_depreciacion;
            $reg->condicion         = $condicion;
            $reg->activo            = 1;
            $reg->usuario_id        = $usuarioId;
            $reg->save();
            $preloaded['depAnioMap']->put($activofijo->id, $reg);
            return $reg;
        }

        $consulta->fecha_fin  = is_null($fechaFin) ? $activofijo->fecha_inicio_depreciacion : $fechaFin;
        $consulta->condicion  = $condicion;
        $consulta->activo     = 1;
        $consulta->usuario_id = $usuarioId;
        if ($consulta->isDirty()) {
            $consulta->save();
        }
        return $consulta;
    }

    private function depreciar(Request $request, ActivoFijo $activofijo, ConPeriodo $periodo, array &$preloaded): array
    {
        $codEmpresa = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $usuarioId  = trim((string) (Session::get('usuario')->id ?? ''));
        $mes        = (int) $periodo->COD_MES;
        $anio       = (int) $periodo->COD_ANIO;
        $calculo    = (string) $request->input('calculo', 'ultimo');
        $condicion  = (string) $request->input('condicion', 'simulado');

        $tasa         = (float) ($activofijo->categoria->tasa_depreciacion ?? 0);
        $baseCalculo  = (float) ($activofijo->base_de_calculo ?? 0);
        $tipoActivo   = trim((string) ($activofijo->tipo_activo ?? ''));
        $fechaIniDep  = (string) $activofijo->fecha_inicio_depreciacion;
        $depAcum      = (float) ($activofijo->depreciacion_acumulada ?? 0);
        $ultimaFecDep = $activofijo->ultima_fecha_depreciacion;

        if ($calculo === 'unico') {
            $anioIni = (int) date('Y', strtotime($fechaIniDep));
            $mesIni  = (int) date('m', strtotime($fechaIniDep));
            $val     = $this->validarPeriodo($activofijo->id, $mes, $anio, $tipoActivo, $anioIni, $mesIni, $preloaded['yaDepreciados']);
            if ($val['error']) {
                return ['resultado' => 0.0];
            }

            $diasMes    = $this->diasMes($mes, $anio);
            $fecIniPer  = sprintf('%04d-%02d-01', $anio, $mes);
            $fecFinPer  = date('Y-m-t', strtotime($fecIniPer));

            if ($mesIni === $mes && $anioIni === $anio) {
                if ($this->compararFechasDias($fecIniPer, $fechaIniDep) > 0) {
                    $diasMes   = $this->compararFechasDias($fechaIniDep, $fecFinPer) + 1;
                    $fecIniPer = date('Y-m-d', strtotime($fechaIniDep));
                }
            }

            $diasAnio   = $this->diasAnio($anio);
            $montoDep   = (($tasa / $diasAnio) * $baseCalculo * $diasMes) / 100;
            $depAcumAct = $depAcum + $montoDep;
            $estDep     = 'DEPRECIANDOSE';

            if ($depAcumAct >= $baseCalculo) {
                $montoDep   = max(0.0, $baseCalculo - $depAcum);
                $depAcumAct = $baseCalculo;
                $estDep     = 'DEPRECIADO';
            }

            if ($condicion === 'procesado') {
                $depAnio = $this->validarDepreciacionAnioRapido($activofijo, $periodo, $condicion, $preloaded);
                $depId   = 'DEPR' . str_pad((string) ($preloaded['nextDepSeq']++), 12, '0', STR_PAD_LEFT);
                $preloaded['depInsertBatch'][] = [
                    'id'                   => $depId,
                    'activo_fijo_id'       => $activofijo->id,
                    'depreciacion_anio_id' => $depAnio->id,
                    'mes'                  => $mes,
                    'anio'                 => $anio,
                    'tasa_depreciacion'    => number_format($tasa, 2, '.', ''),
                    'monto'                => number_format($montoDep, 4, '.', ''),
                    'fecha_inicio'         => date('Ymd', strtotime($fecIniPer)),
                    'fecha_fin'            => date('Ymd', strtotime($fecFinPer)),
                    'calculo'              => $calculo,
                    'condicion'            => $condicion,
                    'COD_PERIODO'          => $periodo->COD_PERIODO,
                    'usuario_id'           => $usuarioId,
                ];

                $activofijo->estado_depreciacion       = $estDep;
                $activofijo->depreciacion_acumulada    = $depAcumAct;
                $activofijo->ultima_fecha_depreciacion = date('Ymd', strtotime($fecFinPer));
                $activofijo->save();
            }

            return ['resultado' => $montoDep];
        }

        // Modo 'ultimo' (desde última fecha de depreciación hasta el periodo elegido)
        if (!empty($ultimaFecDep)) {
            $fechaIniDep = date('Y-m-d', strtotime('+1 day', strtotime((string) $ultimaFecDep)));
        }
        $anioIni = (int) date('Y', strtotime($fechaIniDep));
        $mesIni  = (int) date('m', strtotime($fechaIniDep));

        $val = $this->validarPeriodo($activofijo->id, $mes, $anio, $tipoActivo, $anioIni, $mesIni);
        if ($val['error']) {
            return ['resultado' => 0.0];
        }

        $depAcumAct = $depAcum;
        $ultimoMonto = 0.0;

        for ($a = $anioIni; $a <= $anio; $a++) {
            $mesCalc = ($a < $anio) ? 12 : $mes;
            $mStart  = ($a > $anioIni) ? 1 : $mesIni;
            $depAnio = ($condicion === 'procesado') ? $this->validarDepreciacionAnioRapido($activofijo, $periodo, $condicion, $preloaded) : null;

            for ($m = $mStart; $m <= $mesCalc; $m++) {
                if (trim((string) $activofijo->estado_depreciacion) === 'DEPRECIADO') {
                    break;
                }
                $valM = $this->validarPeriodo($activofijo->id, $m, $a, $tipoActivo, $a, $mStart);
                if ($valM['error']) {
                    continue;
                }

                $fecIniPer = sprintf('%04d-%02d-01', $a, $m);
                $fecFinPer = date('Y-m-t', strtotime($fecIniPer));
                $diasMes   = $this->diasMes($m, $a);

                if ($a === $anioIni && $m === $mStart && $this->compararFechasDias($fecIniPer, $fechaIniDep) > 0) {
                    $diasMes   = $this->compararFechasDias($fechaIniDep, $fecFinPer) + 1;
                    $fecIniPer = date('Y-m-d', strtotime($fechaIniDep));
                }

                $diasAnio  = $this->diasAnio($a);
                $montoDep  = (($tasa / $diasAnio) * $baseCalculo * $diasMes) / 100;
                $depAcumAct += $montoDep;
                $estDep    = 'DEPRECIANDOSE';

                if ($depAcumAct >= $baseCalculo) {
                    $montoDep   = max(0.0, $baseCalculo - (float) $activofijo->depreciacion_acumulada);
                    $depAcumAct = $baseCalculo;
                    $estDep     = 'DEPRECIADO';
                }

                $ultimoMonto = $montoDep;

                if ($condicion === 'procesado' && $depAnio) {
                    $perAux = ConPeriodo::where('COD_ANIO', '=', $a)
                        ->where('COD_MES', '=', $m)
                        ->where('COD_ESTADO', '=', 1)
                        ->where('COD_EMPR', '=', $codEmpresa)
                        ->first();

                    $depId = 'DEPR' . str_pad((string) ($preloaded['nextDepSeq']++), 12, '0', STR_PAD_LEFT);
                    $preloaded['depInsertBatch'][] = [
                        'id'                   => $depId,
                        'activo_fijo_id'       => $activofijo->id,
                        'depreciacion_anio_id' => $depAnio->id,
                        'mes'                  => $m,
                        'anio'                 => $a,
                        'tasa_depreciacion'    => number_format($tasa, 2, '.', ''),
                        'monto'                => number_format($montoDep, 4, '.', ''),
                        'fecha_inicio'         => date('Ymd', strtotime($fecIniPer)),
                        'fecha_fin'            => date('Ymd', strtotime($fecFinPer)),
                        'calculo'              => $calculo,
                        'condicion'            => $condicion,
                        'COD_PERIODO'          => $perAux ? $perAux->COD_PERIODO : $periodo->COD_PERIODO,
                        'usuario_id'           => $usuarioId,
                    ];

                    $activofijo->estado_depreciacion       = $estDep;
                    $activofijo->depreciacion_acumulada    = $depAcumAct;
                    $activofijo->ultima_fecha_depreciacion = date('Ymd', strtotime($fecFinPer));
                    $activofijo->save();
                }
            }
        }

        return ['resultado' => $ultimoMonto];
    }

    private function generarAsientosAF(string $idcategoria, ConPeriodo $periodo, string $empresaId, string $usuarioNom): array
    {
        $anio       = (int) $periodo->COD_ANIO;
        $mes        = (int) $periodo->COD_MES;
        $tipoCambio = max(0.0001, $this->af_obtener_tipo_cambio());
        $fecAsiento = date('Ymd');
        $fecCrea    = date('Ymd H:i:s');
        $cont       = 0;

        $activosFijos = DB::table('WEB.activosfijos as A')
            ->join('WEB.depreciacionesactivosfijos as D', 'A.id', '=', 'D.activo_fijo_id')
            ->join('WEB.categoriaactivofijo as C', 'A.categoria_activo_fijo_id', '=', 'C.id')
            ->selectRaw('SUM(D.monto) as monto, C.id as catid, C.nombre as catnombre, A.cuenta_debe, A.cuenta_haber')
            ->where('D.mes', '=', $mes)
            ->where('D.anio', '=', $anio)
            ->where('C.id', '=', $idcategoria)
            ->where('A.ESTADO', '=', 'OPERATIVO')
            ->where('A.cod_empresa', '=', $empresaId)
            ->groupBy('C.id', 'C.nombre', 'A.cuenta_debe', 'A.cuenta_haber')
            ->get();

        foreach ($activosFijos as $af) {
            $ctaDebe = DB::table('WEB.cuentacontables')
                ->where('nro_cuenta', '=', $af->cuenta_debe)
                ->where('anio', '=', $anio)
                ->where('empresa_id', '=', $empresaId)
                ->first();
            if (!$ctaDebe) {
                return ['error' => true, 'mensaje' => 'No existe cuenta DEBE (' . $af->cuenta_debe . ') para la categoría: ' . $af->catnombre];
            }

            $ctaHaber = DB::table('WEB.cuentacontables')
                ->where('nro_cuenta', '=', $af->cuenta_haber)
                ->where('anio', '=', $anio)
                ->where('empresa_id', '=', $empresaId)
                ->first();
            if (!$ctaHaber) {
                return ['error' => true, 'mensaje' => 'No existe cuenta HABER (' . $af->cuenta_haber . ') para la categoría: ' . $af->catnombre];
            }

            $glosa     = 'ASIENTO DEPRECIACIÓN ' . $af->catnombre;
            $asientoId = $this->siguienteCodAsiento('WEB.asientos');
            $monto     = (float) $af->monto;

            $lineas = [
                ['cta' => $ctaDebe, 'debe' => $monto, 'haber' => 0.0, 'linea' => 1],
                ['cta' => $ctaHaber, 'debe' => 0.0, 'haber' => $monto, 'linea' => 2],
            ];

            $transDebeNro  = trim((string) ($ctaDebe->cuenta_contable_transferencia_debe ?? ''));
            $transHaberNro = trim((string) ($ctaDebe->cuenta_contable_transferencia_haber ?? ''));
            $totalAsiento  = $monto;

            if ($transDebeNro !== '' && $transHaberNro !== '') {
                $ctaTransDebe = DB::table('WEB.cuentacontables')
                    ->where('nro_cuenta', '=', $transDebeNro)
                    ->where('anio', '=', $anio)
                    ->where('empresa_id', '=', $empresaId)
                    ->first();
                if (!$ctaTransDebe) {
                    return ['error' => true, 'mensaje' => 'No existe cuenta DESTINO DEBE (' . $transDebeNro . ') para la cuenta ' . $af->cuenta_debe];
                }

                $ctaTransHaber = DB::table('WEB.cuentacontables')
                    ->where('nro_cuenta', '=', $transHaberNro)
                    ->where('anio', '=', $anio)
                    ->where('empresa_id', '=', $empresaId)
                    ->first();
                if (!$ctaTransHaber) {
                    return ['error' => true, 'mensaje' => 'No existe cuenta DESTINO HABER (' . $transHaberNro . ') para la cuenta ' . $af->cuenta_debe];
                }

                $lineas[] = ['cta' => $ctaTransDebe, 'debe' => $monto, 'haber' => 0.0, 'linea' => 3];
                $lineas[] = ['cta' => $ctaTransHaber, 'debe' => 0.0, 'haber' => $monto, 'linea' => 4];
                $totalAsiento = $monto * 2;
            }

            $asiento = new Asiento();
            $asiento->COD_ASIENTO                  = $asientoId;
            $asiento->COD_EMPR                     = $empresaId;
            $asiento->COD_CENTRO                   = 'CEN0000000000001';
            $asiento->COD_PERIODO                  = $periodo->COD_PERIODO;
            $asiento->COD_CATEGORIA_TIPO_ASIENTO   = 'TAS0000000000007';
            $asiento->TXT_CATEGORIA_TIPO_ASIENTO   = 'DIARIO';
            $asiento->NRO_ASIENTO                  = $this->siguienteNroAsiento('WEB.asientos');
            $asiento->FEC_ASIENTO                  = $fecAsiento;
            $asiento->TXT_GLOSA                    = $glosa;
            $asiento->COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025';
            $asiento->TXT_CATEGORIA_ESTADO_ASIENTO = 'CONFIRMADO';
            $asiento->COD_CATEGORIA_MONEDA         = 'MON0000000000001';
            $asiento->TXT_CATEGORIA_MONEDA         = 'SOLES';
            $asiento->CAN_TIPO_CAMBIO              = $tipoCambio;
            $asiento->CAN_TOTAL_DEBE               = $totalAsiento;
            $asiento->CAN_TOTAL_HABER              = $totalAsiento;
            $asiento->IND_EXTORNO                  = 0;
            $asiento->IND_ANULADO                  = 0;
            $asiento->TXT_TIPO_REFERENCIA          = 'DEPRECIACION';
            $asiento->COD_USUARIO_CREA_AUD         = $usuarioNom;
            $asiento->FEC_USUARIO_CREA_AUD         = $fecCrea;
            $asiento->COD_USUARIO_MODIF_AUD        = $usuarioNom;
            $asiento->FEC_USUARIO_MODIF_AUD        = $fecCrea;
            $asiento->COD_ESTADO                   = 1;
            $asiento->IND_AFECTO                   = 0;
            $asiento->COND_ASIENTO                 = 'DEPRECIACIÓN';
            $asiento->save();

            foreach ($lineas as $lin) {
                $mov = new AsientoMovimiento();
                $mov->COD_ASIENTO_MOVIMIENTO = $this->siguienteCodAsientoMov('WEB.asientomovimientos');
                $mov->COD_EMPR               = $empresaId;
                $mov->COD_CENTRO             = 'CEN0000000000001';
                $mov->COD_ASIENTO            = $asientoId;
                $mov->COD_CUENTA_CONTABLE    = $lin['cta']->id;
                $mov->TXT_CUENTA_CONTABLE    = $lin['cta']->nro_cuenta;
                $mov->TXT_GLOSA              = $glosa;
                $mov->CAN_DEBE_MN            = $lin['debe'];
                $mov->CAN_HABER_MN           = $lin['haber'];
                $mov->CAN_DEBE_ME            = $lin['debe'] / $tipoCambio;
                $mov->CAN_HABER_ME           = $lin['haber'] / $tipoCambio;
                $mov->NRO_LINEA              = $lin['linea'];
                $mov->IND_EXTORNO            = 0;
                $mov->COD_USUARIO_CREA_AUD   = $usuarioNom;
                $mov->FEC_USUARIO_CREA_AUD   = $fecCrea;
                $mov->COD_USUARIO_MODIF_AUD  = $usuarioNom;
                $mov->FEC_USUARIO_MODIF_AUD  = $fecAsiento;
                $mov->COD_ESTADO             = 1;
                $mov->TXT_TIPO_REFERENCIA    = 'DEPRECIACION';
                $mov->save();
            }

            $cont++;
        }

        return ['error' => false, 'cantidad' => $cont];
    }

    private function generarAsientosCompraAF(string $condicionAsiento, ConPeriodo $periodo, string $empresaId, string $usuarioNom): array
    {
        $anio       = (int) $periodo->COD_ANIO;
        $mes        = (int) $periodo->COD_MES;
        $tipoCambio = max(0.0001, $this->af_obtener_tipo_cambio());
        $fecAsiento = date('Ymd');
        $fecCrea    = date('Ymd H:i:s');

        if ($condicionAsiento === 'APERTURA') {
            $activos = DB::table('WEB.activosfijos as A')
                ->join('WEB.depreciacionesactivosfijos as D', 'A.id', '=', 'D.activo_fijo_id')
                ->join('WEB.categoriaactivofijo as C', 'A.categoria_activo_fijo_id', '=', 'C.id')
                ->join('CMP.DOCUMENTO_CTBLE as DOC', 'A.cod_documento_ctble', '=', 'DOC.COD_DOCUMENTO_CTBLE')
                ->select('A.id', 'A.nombre', 'A.base_de_calculo as monto', 'A.cuenta_debe', 'C.cuenta_haber')
                ->where('DOC.FEC_EMISION', '<', $anio . '-01-01')
                ->where('A.categoria_activo_fijo_id', '<>', 'CAF0000000000004')
                ->where('A.cod_empresa', '=', $empresaId)
                ->groupBy('A.id', 'A.nombre', 'A.base_de_calculo', 'A.cuenta_debe', 'C.cuenta_haber')
                ->get();
        } elseif ($condicionAsiento === 'SALDO') {
            $activos = DB::table('WEB.activosfijos as A')
                ->join('WEB.depreciacionesactivosfijos as D', 'A.id', '=', 'D.activo_fijo_id')
                ->join('WEB.categoriaactivofijo as C', 'A.categoria_activo_fijo_id', '=', 'C.id')
                ->join('CMP.DOCUMENTO_CTBLE as DOC', 'A.cod_documento_ctble', '=', 'DOC.COD_DOCUMENTO_CTBLE')
                ->selectRaw('A.id, A.nombre, SUM(D.monto) as monto, A.cuenta_debe, C.cuenta_haber')
                ->where('DOC.FEC_EMISION', '<', $anio . '-01-01')
                ->where('D.anio', '=', $anio - 1)
                ->where('A.categoria_activo_fijo_id', '<>', 'CAF0000000000004')
                ->where('A.cod_empresa', '=', $empresaId)
                ->groupBy('A.id', 'A.nombre', 'A.cuenta_debe', 'C.cuenta_haber')
                ->get();
        } else {
            $activos = DB::table('WEB.activosfijos as A')
                ->join('WEB.depreciacionesactivosfijos as D', 'A.id', '=', 'D.activo_fijo_id')
                ->join('WEB.categoriaactivofijo as C', 'A.categoria_activo_fijo_id', '=', 'C.id')
                ->selectRaw('A.id, A.nombre, SUM(D.monto) as monto, A.cuenta_debe, C.cuenta_haber')
                ->where('D.mes', '=', $mes)
                ->where('D.anio', '=', $anio)
                ->where('A.categoria_activo_fijo_id', '<>', 'CAF0000000000004')
                ->where('A.cod_empresa', '=', $empresaId)
                ->groupBy('A.id', 'A.nombre', 'A.cuenta_debe', 'C.cuenta_haber')
                ->get();
        }

        if ($activos->isEmpty()) {
            return ['error' => false];
        }

        $cuentasMap = DB::table('WEB.cuentacontables')
            ->select('id', 'nro_cuenta', 'cuenta_contable_transferencia_debe', 'cuenta_contable_transferencia_haber')
            ->where('anio', '=', $anio)
            ->where('empresa_id', '=', $empresaId)
            ->get()
            ->keyBy('nro_cuenta');

        $nroSeq = (int) DB::table('WEB.asientoscompraactivosfijos')->where('NRO_ASIENTO', 'like', 'RJ%')->selectRaw('MAX(SUBSTRING(NRO_ASIENTO,3,7)) as id')->value('id') + 1;
        $codSeq = (int) DB::table('WEB.asientoscompraactivosfijos')->where('COD_ASIENTO', 'like', 'ICCHAC%')->selectRaw('MAX(SUBSTRING(COD_ASIENTO,7,10)) as id')->value('id') + 1;
        $movSeq = (int) DB::table('WEB.asientoscompraactivosfijosmovimientos')->where('COD_ASIENTO_MOVIMIENTO', 'like', 'ICCHAM%')->selectRaw('MAX(SUBSTRING(COD_ASIENTO_MOVIMIENTO,7,10)) as id')->value('id') + 1;

        $asientosBatch = [];
        $movsBatch     = [];

        foreach ($activos as $af) {
            $ctaDebe  = $cuentasMap->get($af->cuenta_debe);
            $ctaHaber = $cuentasMap->get($af->cuenta_haber);
            if (!$ctaDebe) {
                return ['error' => true, 'mensaje' => "No existe cuenta DEBE {$af->cuenta_debe} ({$af->nombre}) para {$condicionAsiento}"];
            }
            if (!$ctaHaber) {
                return ['error' => true, 'mensaje' => "No existe cuenta HABER {$af->cuenta_haber} ({$af->nombre}) para {$condicionAsiento}"];
            }
            $ctaTrDebe  = $cuentasMap->get($ctaDebe->cuenta_contable_transferencia_debe);
            $ctaTrHaber = $cuentasMap->get($ctaDebe->cuenta_contable_transferencia_haber);
            if (!$ctaTrDebe || !$ctaTrHaber) {
                return ['error' => true, 'mensaje' => "Falta cuenta de transferencia destino en {$ctaDebe->nro_cuenta} para {$condicionAsiento}"];
            }

            $glosa     = mb_substr('ASIENTO DEPRECIACIÓN ' . $condicionAsiento . ' ' . $af->nombre, 0, 150);
            $asientoId = 'ICCHAC' . str_pad((string) ($codSeq++), 10, '0', STR_PAD_LEFT);
            $montoMn   = number_format((float) $af->monto, 4, '.', '');
            $montoMe   = number_format((float) $af->monto / $tipoCambio, 4, '.', '');

            $asientosBatch[] = [
                'COD_ASIENTO'                  => $asientoId,
                'COD_EMPR'                     => $empresaId,
                'COD_CENTRO'                   => 'CEN0000000000001',
                'COD_PERIODO'                  => $periodo->COD_PERIODO,
                'COD_CATEGORIA_TIPO_ASIENTO'   => 'TAS0000000000007',
                'TXT_CATEGORIA_TIPO_ASIENTO'   => 'DIARIO',
                'NRO_ASIENTO'                  => 'RJ' . str_pad((string) ($nroSeq++), 7, '0', STR_PAD_LEFT),
                'FEC_ASIENTO'                  => $fecAsiento,
                'TXT_GLOSA'                    => $glosa,
                'COD_CATEGORIA_ESTADO_ASIENTO' => 'IACHTE0000000025',
                'TXT_CATEGORIA_ESTADO_ASIENTO' => 'CONFIRMADO',
                'COD_CATEGORIA_MONEDA'         => 'MON0000000000001',
                'TXT_CATEGORIA_MONEDA'         => 'SOLES',
                'CAN_TIPO_CAMBIO'              => number_format($tipoCambio, 4, '.', ''),
                'CAN_TOTAL_DEBE'               => $montoMn,
                'CAN_TOTAL_HABER'              => $montoMn,
                'IND_EXTORNO'                  => 0,
                'IND_ANULADO'                  => 0,
                'TXT_TIPO_REFERENCIA'          => 'DEPRECIACION',
                'COD_USUARIO_CREA_AUD'         => $usuarioNom,
                'FEC_USUARIO_CREA_AUD'         => $fecCrea,
                'COD_USUARIO_MODIF_AUD'        => $usuarioNom,
                'FEC_USUARIO_MODIF_AUD'        => $fecCrea,
                'COD_ESTADO'                   => 1,
                'IND_AFECTO'                   => 0,
                'COND_ASIENTO'                 => $condicionAsiento,
                'COD_ACTIVO_FIJO'              => $af->id,
            ];

            $baseMov = [
                'COD_EMPR'              => $empresaId,
                'COD_CENTRO'            => 'CEN0000000000001',
                'COD_ASIENTO'           => $asientoId,
                'TXT_GLOSA'             => $glosa,
                'IND_EXTORNO'           => 0,
                'COD_USUARIO_CREA_AUD'  => $usuarioNom,
                'FEC_USUARIO_CREA_AUD'  => $fecCrea,
                'COD_USUARIO_MODIF_AUD' => $usuarioNom,
                'FEC_USUARIO_MODIF_AUD' => $fecAsiento,
                'COD_ESTADO'            => 1,
            ];

            $movsBatch[] = $baseMov + ['COD_ASIENTO_MOVIMIENTO' => 'ICCHAM' . str_pad((string) ($movSeq++), 10, '0', STR_PAD_LEFT), 'COD_CUENTA_CONTABLE' => $ctaDebe->id, 'TXT_CUENTA_CONTABLE' => $ctaDebe->nro_cuenta, 'CAN_DEBE_MN' => $montoMn, 'CAN_HABER_MN' => '0.0000', 'CAN_DEBE_ME' => $montoMe, 'CAN_HABER_ME' => '0.0000', 'NRO_LINEA' => 1];
            $movsBatch[] = $baseMov + ['COD_ASIENTO_MOVIMIENTO' => 'ICCHAM' . str_pad((string) ($movSeq++), 10, '0', STR_PAD_LEFT), 'COD_CUENTA_CONTABLE' => $ctaHaber->id, 'TXT_CUENTA_CONTABLE' => $ctaHaber->nro_cuenta, 'CAN_DEBE_MN' => '0.0000', 'CAN_HABER_MN' => $montoMn, 'CAN_DEBE_ME' => '0.0000', 'CAN_HABER_ME' => $montoMe, 'NRO_LINEA' => 2];
            $movsBatch[] = $baseMov + ['COD_ASIENTO_MOVIMIENTO' => 'ICCHAM' . str_pad((string) ($movSeq++), 10, '0', STR_PAD_LEFT), 'COD_CUENTA_CONTABLE' => $ctaTrDebe->id, 'TXT_CUENTA_CONTABLE' => $ctaTrDebe->nro_cuenta, 'CAN_DEBE_MN' => $montoMn, 'CAN_HABER_MN' => '0.0000', 'CAN_DEBE_ME' => $montoMe, 'CAN_HABER_ME' => '0.0000', 'NRO_LINEA' => 3];
            $movsBatch[] = $baseMov + ['COD_ASIENTO_MOVIMIENTO' => 'ICCHAM' . str_pad((string) ($movSeq++), 10, '0', STR_PAD_LEFT), 'COD_CUENTA_CONTABLE' => $ctaTrHaber->id, 'TXT_CUENTA_CONTABLE' => $ctaTrHaber->nro_cuenta, 'CAN_DEBE_MN' => '0.0000', 'CAN_HABER_MN' => $montoMn, 'CAN_DEBE_ME' => '0.0000', 'CAN_HABER_ME' => $montoMe, 'NRO_LINEA' => 4];
        }

        foreach (array_chunk($asientosBatch, 50) as $chunk) {
            DB::table('WEB.asientoscompraactivosfijos')->insert($chunk);
        }
        foreach (array_chunk($movsBatch, 50) as $chunk) {
            DB::table('WEB.asientoscompraactivosfijosmovimientos')->insert($chunk);
        }

        return ['error' => false];
    }

    private function existeAsientosAperturaAnio(string $empresaId, ConPeriodo $periodo): bool
    {
        return DB::table('WEB.ASIENTOS')
            ->where('COD_EMPR', '=', $empresaId)
            ->whereBetween('FEC_ASIENTO', [$periodo->COD_ANIO . '0101', $periodo->COD_ANIO . '1231'])
            ->where('TXT_TIPO_REFERENCIA', '=', 'DEPRECIACION')
            ->where('COND_ASIENTO', '=', 'APERTURA')
            ->exists();
    }

    private function existeAsientosAdquisicionAnio(string $empresaId): bool
    {
        $anio = date('Y');
        return DB::table('WEB.ASIENTOS')
            ->where('COD_EMPR', '=', $empresaId)
            ->whereBetween('FEC_ASIENTO', [$anio . '0101', $anio . '1231'])
            ->where('TXT_TIPO_REFERENCIA', '=', 'DEPRECIACION')
            ->where('COND_ASIENTO', '=', 'ADQUISICION')
            ->exists();
    }
}
