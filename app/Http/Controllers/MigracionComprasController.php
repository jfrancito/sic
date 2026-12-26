<?php

namespace App\Http\Controllers;

use App\Models\Asiento;
use App\Models\Categoria;
use App\Models\ConPeriodo;
use App\Models\PlanContable;
use App\Traits\GeneralesTraits;
use App\Traits\MigracionComprasTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class MigracionComprasController extends Controller
{
    use UserTraits, GeneralesTraits, MigracionComprasTraits;

    public function actionListarComprasRecalcular($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Migración Compras');

        $empresaId = Session::get('empresa')->COD_EMPR;
        $anio      = (int) date('Y');
        $selPeriodo = '';

        $arrayAnioPc      = $this->mc_array_anio_cuentas_contable($empresaId);
        $comboAnioPc      = $this->gn_combo_array('SELECCIONE OPCION', '', $arrayAnioPc);
        $comboPeriodo     = $this->mc_combo_periodo_xanio_xempresa($anio, $empresaId);
        $comboTipoAsiento = $this->gn_combo_categoria('TIPO_ASIENTO', 'SELECCIONE OPCION', '');
        $selTipoAsiento   = 'TAS0000000000007';

        return View::make('pages.migracion_compras.lista', [
            'idopcion'           => $idopcion,
            'listacompras'       => [],
            'combo_anio_pc'      => $comboAnioPc,
            'combo_periodo'      => $comboPeriodo,
            'combo_tipo_asiento' => $comboTipoAsiento,
            'sel_tipo_asiento'   => $selTipoAsiento,
            'anio'               => $anio,
            'sel_periodo'        => $selPeriodo,
        ]);
    }

    public function actionAjaxComboPeriodo(Request $request)
    {
        $anio      = trim((string) $request->input('anio', ''));
        $empresaId = Session::get('empresa')->COD_EMPR;

        $combo = $anio !== ''
            ? $this->mc_combo_periodo_xanio_xempresa($anio, $empresaId)
            : ['' => 'SELECCIONE OPCION'];

        return response()->json([
            'success' => true,
            'data'    => $combo,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionAjaxListarComprasMigracion(Request $request)
    {
        $periodoId = trim((string) $request->input('periodo_id', ''));
        $empresaId = Session::get('empresa')->COD_EMPR;

        if ($periodoId === '') {
            return response()->json(['success' => false, 'message' => 'Seleccione un periodo válido.'], 422);
        }

        try {
            $lista = $this->mc_listar_asientos_migracion($empresaId, $periodoId);

            return response()->json([
                'success' => true,
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error listando migración compras', [
                'empresa_id' => $empresaId,
                'periodo_id' => $periodoId,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al consultar la migración de compras.');
        }
    }

    public function actionMigrarComprasImport($idopcion, Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $validarurl = $this->user_url($idopcion, 'anadir');
        if ($validarurl !== 'true') {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'No tiene permisos para importar compras.'], 403);
            }
            return $validarurl;
        }

        $request->validate([
            'select_file' => 'required|file|mimes:xlsx,csv,txt',
        ], [
            'select_file.required' => 'Debe seleccionar un archivo Excel (.xlsx) o CSV.',
            'select_file.mimes'    => 'El archivo debe tener extensión .xlsx o .csv.',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        $usuarioId = Session::get('usuario')->id;
        $file      = $request->file('select_file');

        try {
            $datos = $this->mc_leer_excel_nativo($file->getRealPath(), $file->getClientOriginalExtension());
        } catch (\Throwable $e) {
            return $this->responderImportacion($request, false, 'Error al leer el archivo: ' . $e->getMessage());
        }

        $datosAgrupados = [];
        foreach ($datos as $fila) {
            $compro = isset($fila['compro']) ? trim((string) $fila['compro']) : '';
            if ($compro !== '') {
                $datosAgrupados[$compro][] = $fila;
            }
        }

        if (empty($datosAgrupados)) {
            return $this->responderImportacion($request, false, 'No se encontraron registros válidos con la columna "compro" en el archivo.');
        }

        $tipoAsientoIdReq = trim((string) $request->input('tipo_asiento_id', 'TAS0000000000007'));
        if ($tipoAsientoIdReq === '') {
            $tipoAsientoIdReq = 'TAS0000000000007';
        }
        $tipoAsiento = Categoria::where('COD_CATEGORIA', '=', $tipoAsientoIdReq)->first();
        $codTipoAsiento = $tipoAsiento ? $tipoAsiento->COD_CATEGORIA : 'TAS0000000000007';
        $desTipoAsiento = $tipoAsiento ? $tipoAsiento->NOM_CATEGORIA : 'DIARIO';

        $tipoMonedaPen = Categoria::where('CODIGO_SUNAT', '=', 'PEN')
            ->where('TXT_GRUPO', '=', 'MONEDA')
            ->where('COD_ESTADO', '=', 1)
            ->first();

        foreach ($datosAgrupados as $codigo => $filasDeAsiento) {
            try {
                DB::beginTransaction();

                $primeraFila = $filasDeAsiento[0];
                $anoAs    = trim((string) ($primeraFila['ano_as'] ?? ''));
                $mesAs    = trim((string) ($primeraFila['mes_as'] ?? ''));
                $diaAs    = trim((string) ($primeraFila['dia_as'] ?? ''));
                $coddoc   = trim((string) ($primeraFila['coddoc'] ?? ''));
                $nrodoc   = trim((string) ($primeraFila['nrodoc'] ?? ''));
                $docref   = trim((string) ($primeraFila['docref'] ?? ''));
                $nroref   = trim((string) ($primeraFila['nroref'] ?? ''));
                $fvenci   = $this->normalizarFechaSqlServer($primeraFila['fvenci'] ?? null);
                $idrefe   = trim((string) ($primeraFila['idrefe'] ?? ''));
                $nomref   = trim((string) ($primeraFila['nomref'] ?? ''));
                $rucref   = trim((string) ($primeraFila['rucref'] ?? ''));
                $moneda   = trim((string) ($primeraFila['moneda'] ?? 'S'));
                $tipcam   = (float) ($primeraFila['tipcam'] ?? 0);
                $detfec   = $this->normalizarFechaSqlServer($primeraFila['detfec'] ?? null);
                $detnro   = trim((string) ($primeraFila['detnro'] ?? ''));
                $detimp   = (float) ($primeraFila['detimp'] ?? 0);
                $dettas   = (float) ($primeraFila['dettas'] ?? 0);
                $nrodoccom = trim((string) ($primeraFila['nrodoccom'] ?? ''));
                $nrodua   = trim((string) ($primeraFila['nrodua'] ?? ''));

                $serieNro    = explode('-', $nrodoc);
                $serieNroRef = explode('-', $nroref);
                $serieFinal  = $serieNro[0] ?? '';
                $nroFinal    = isset($serieNro[1]) ? implode(' ', array_slice($serieNro, 1)) : '';
                $serieFinalRef = $serieNroRef[0] ?? '';
                $nroFinalRef   = isset($serieNroRef[1]) ? implode(' ', array_slice($serieNroRef, 1)) : '';

                $periodo = ConPeriodo::where('COD_ANIO', '=', $anoAs)
                    ->where('COD_MES', '=', $mesAs)
                    ->where('COD_EMPR', '=', $empresaId)
                    ->where('COD_ESTADO', '=', 1)
                    ->first();

                if (!$periodo) {
                    throw new \RuntimeException("No se encontró el periodo {$anoAs}-{$mesAs} para el comprobante {$codigo}.");
                }

                $monedaPenUsd = (strtoupper($moneda) === 'D') ? 'USD' : 'PEN';
                $tipoMonedaConv = Categoria::where('CODIGO_SUNAT', '=', $monedaPenUsd)
                    ->where('TXT_GRUPO', '=', 'MONEDA')
                    ->where('COD_ESTADO', '=', 1)
                    ->first();

                $tipoDoc = DB::table('STD.TIPO_DOCUMENTO')
                    ->where('TXT_INDICADOR', '=', 1)
                    ->where('TXT_CODIGO', '=', $coddoc)
                    ->where('COD_ESTADO', '=', 1)
                    ->first();

                if ($coddoc === '39') {
                    $txtTipoDocCod = $coddoc;
                    $txtTipoDoc    = 'CAJA';
                } else {
                    $txtTipoDocCod = $tipoDoc ? $tipoDoc->COD_TIPO_DOCUMENTO : '';
                    $txtTipoDoc    = $tipoDoc ? $tipoDoc->TXT_TIPO_DOCUMENTO : '';
                }

                $tipoDocRef = DB::table('STD.TIPO_DOCUMENTO')
                    ->where('TXT_INDICADOR', '=', 1)
                    ->where('TXT_CODIGO', '=', $docref)
                    ->where('COD_ESTADO', '=', 1)
                    ->first();

                if ($docref === '39') {
                    $txtTipoDocCodRef = $docref;
                    $txtTipoDocRef    = 'CAJA';
                } else {
                    $txtTipoDocCodRef = $tipoDocRef ? $tipoDocRef->COD_TIPO_DOCUMENTO : '';
                    $txtTipoDocRef    = $tipoDocRef ? $tipoDocRef->TXT_TIPO_DOCUMENTO : '';
                }

                $fechaEmision = Carbon::createFromFormat('d/m/Y', str_pad($diaAs, 2, '0', STR_PAD_LEFT) . '/' . str_pad($mesAs, 2, '0', STR_PAD_LEFT) . '/' . $anoAs)->format('Ymd');
                $nomMonConv   = $tipoMonedaConv ? $tipoMonedaConv->NOM_CATEGORIA : $monedaPenUsd;
                $txtGlosa     = $desTipoAsiento . ': ' . $txtTipoDoc . ' / ' . $nomMonConv . ' / ' . $nrodoc . ' / ' . $nomref;

                $valor  = strtoupper(trim($rucref));
                $numero = (substr($valor, 0, 3) === 'DNI') ? trim(substr($valor, 3)) : $valor;
                $emprProv = DB::table('STD.EMPRESA')
                    ->where('NRO_DOCUMENTO', '=', $numero)
                    ->where('COD_ESTADO', '=', 1)
                    ->first();

                $txtEmprCliCod = $emprProv ? $emprProv->COD_EMPR : $idrefe;
                $txtEmprCli    = $emprProv ? $emprProv->NOM_EMPR : $nomref;

                $codAsiento = $this->mc_ejecutar_asientos_iud(
                    'I', '', $empresaId, 'CEN0000000000001',
                    $periodo->COD_PERIODO, $codTipoAsiento, $desTipoAsiento, '',
                    $fechaEmision, $txtGlosa, 'IACHTE0000000025', 'CONFIRMADO',
                    $tipoMonedaPen ? $tipoMonedaPen->COD_CATEGORIA : '', $tipoMonedaPen ? $tipoMonedaPen->NOM_CATEGORIA : 'SOLES', $tipcam,
                    0.0000, 0.0000, '', '', 0, 'NAVASOFT', 'NAVASOFT', $codigo, 1,
                    $usuarioId, '', '', $txtEmprCliCod, $txtEmprCli,
                    $txtTipoDocCod, $txtTipoDoc, $serieFinal, $nroFinal,
                    $detfec, $detnro, $dettas, $detimp, $txtTipoDocCodRef, $txtTipoDocRef,
                    $serieFinalRef, $nroFinalRef, $fvenci, 0,
                    $tipoMonedaConv ? $tipoMonedaConv->COD_CATEGORIA : '', $nomMonConv
                );

                if (!empty($codAsiento)) {
                    $totalIgv           = 0.0;
                    $totalBaseImponible = 0.0;
                    $totalBaseInafecto  = 0.0;
                    $totalDebe          = 0.0;
                    $totalHaber         = 0.0;
                    $indAsientoIgv      = 0;
                    $indNacImp          = '';

                    foreach ($filasDeAsiento as $det) {
                        $cuentaDet   = trim((string) ($det['cuenta'] ?? ''));
                        $glosaDet    = (string) ($det['glosa'] ?? '');
                        $debeMn      = (float) ($det['debe'] ?? 0);
                        $haberMn     = (float) ($det['haber'] ?? 0);
                        $debeMe      = (float) ($det['debed'] ?? 0);
                        $haberMe     = (float) ($det['haberd'] ?? 0);
                        $ctarefDet   = (string) ($det['ctaref'] ?? '');
                        $ctapteDet   = (string) ($det['ctapte'] ?? '');
                        $destinDet   = trim((string) ($det['destin'] ?? ''));
                        $idcomproDet = (string) ($det['idcompro'] ?? '');
                        $codsunDet   = trim((string) ($det['codsun'] ?? ''));
                        $rucrefDet   = trim((string) ($det['rucref'] ?? ''));
                        $nomrefDet   = (string) ($det['nomref'] ?? '');
                        $idrefeDet   = (string) ($det['idrefe'] ?? '');
                        $osiris      = (string) ($det['osiris'] ?? '');

                        $valDet = strtoupper($rucrefDet);
                        $numDet = (substr($valDet, 0, 3) === 'DNI') ? trim(substr($valDet, 3)) : $valDet;
                        $provDet = DB::table('STD.EMPRESA')
                            ->where('NRO_DOCUMENTO', '=', $numDet)
                            ->where('COD_ESTADO', '=', 1)
                            ->first();

                        $txtEmprCliCodDet = $provDet ? $provDet->COD_EMPR : $idrefeDet;
                        $txtEmprCliDet    = $provDet ? $provDet->NOM_EMPR : $nomrefDet;

                        $indIgv  = '';
                        $porcIgv = 0;
                        $nacImp  = '';
                        $indLinea = 0;

                        if (!preg_match('/^40/', $cuentaDet) && !preg_match('/^42/', $cuentaDet) && !preg_match('/^43/', $cuentaDet)) {
                            switch ($codsunDet) {
                                case '113':
                                    $indIgv = 'AIGV'; $porcIgv = 18; $nacImp = 'N'; $indLinea = 1;
                                    break;
                                case '120':
                                    $indIgv = 'IIGV'; $nacImp = 'N'; $indLinea = 1;
                                    break;
                                case '119':
                                    $indIgv = 'AIGV'; $porcIgv = 18; $nacImp = 'I'; $indLinea = 1;
                                    break;
                                case '122':
                                    $indIgv = 'IIGV'; $nacImp = 'I'; $indLinea = 1;
                                    break;
                            }
                        }

                        if ($nacImp !== '') {
                            $indNacImp = $nacImp;
                        }

                        $cuentaCont = PlanContable::where('nro_cuenta', '=', $cuentaDet)
                            ->where('empresa_id', '=', $empresaId)
                            ->where('anio', '=', $anoAs)
                            ->where('activo', '=', 1)
                            ->first();
                        $txtCuentaCod = $cuentaCont ? $cuentaCont->id : '';

                        if ($destinDet !== '*') {
                            $totalDebe  += $debeMn;
                            $totalHaber += $haberMn;
                        } else {
                            $indLinea = 2;
                        }

                        if (strpos($cuentaDet, '40') === 0) {
                            $totalIgv += ($monedaPenUsd === 'PEN') ? ($debeMn + $haberMn) : ($debeMe + $haberMe);
                            $indAsientoIgv = 1;
                        }

                        if (!preg_match('/^40/', $cuentaDet) && !preg_match('/^42/', $cuentaDet) && !preg_match('/^43/', $cuentaDet)) {
                            if (in_array($codsunDet, ['113', '119'], true)) {
                                $totalBaseImponible += ($monedaPenUsd === 'PEN') ? ($debeMn + $haberMn) : ($debeMe + $haberMe);
                            } elseif (in_array($codsunDet, ['120', '122'], true)) {
                                $totalBaseInafecto += ($monedaPenUsd === 'PEN') ? ($debeMn + $haberMn) : ($debeMe + $haberMe);
                            }
                        }

                        $this->mc_ejecutar_asientos_movimientos_iud([
                            'op'                => 'I',
                            'asientoMovimiento' => '',
                            'empresa'           => $empresaId,
                            'centro'            => 'CEN0000000000001',
                            'asiento'           => $codAsiento,
                            'cuenta'            => $txtCuentaCod,
                            'txtCuenta'         => $cuentaDet,
                            'glosa'             => $glosaDet,
                            'debeMN'            => $debeMn,
                            'haberMN'           => $haberMn,
                            'debeME'            => $debeMe,
                            'haberME'           => $haberMe,
                            'linea'             => $idcomproDet,
                            'codCuo'            => '',
                            'indExtorno'        => 0,
                            'txtTipoReferencia' => $ctarefDet,
                            'txtReferencia'     => $ctapteDet,
                            'codEstado'         => 1,
                            'codUsuario'        => $usuarioId,
                            'codDocCtableRef'   => $indIgv,
                            'codOrdenRef'       => $porcIgv,
                            'indProducto'       => $indLinea,
                            'codProducto'       => $nrodoc,
                            'txtNombreProducto' => $nroref,
                            'codLote'           => $rucrefDet,
                            'nroLineaProducto'  => '',
                            'codEmprCliRef'     => $txtEmprCliCodDet,
                            'txtEmprCliRef'     => $txtEmprCliDet,
                            'documentoRef'      => $osiris,
                        ]);
                    }

                    $asientoCab = Asiento::where('COD_ASIENTO', '=', $codAsiento)->first();
                    if ($asientoCab) {
                        $asientoCab->IND_AFECTO              = $indAsientoIgv;
                        $asientoCab->CAN_TOTAL_DEBE          = $totalDebe;
                        $asientoCab->CAN_TOTAL_HABER         = $totalHaber;
                        $asientoCab->TOTAL_BASE_IMPONIBLE    = $totalBaseImponible;
                        $asientoCab->TOTAL_BASE_IMPONIBLE_10 = 0.0;
                        $asientoCab->TOTAL_BASE_INAFECTA     = $totalBaseInafecto;
                        $asientoCab->TOTAL_BASE_EXONERADA    = 0.0;
                        $asientoCab->TOTAL_IGV               = $totalIgv;
                        $asientoCab->TOTAL_AFECTO_IVAP       = 0.0;
                        $asientoCab->TOTAL_IVAP              = 0.0;
                        $asientoCab->TOTAL_OTROS_IMPUESTOS   = 0.0;
                        $asientoCab->IND_MIGRACION_NAVASOFT  = 1;
                        $asientoCab->COND_ASIENTO            = $nrodoccom;
                        $asientoCab->CODIGO_CONTABLE         = $nrodua;
                        $asientoCab->COD_ASIENTO_PAGO_COBRO  = $indNacImp;
                        $asientoCab->COD_OBJETO_ORIGEN       = $rucref;
                        $asientoCab->save();
                    }
                }

                DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                Log::error('Error importando migración compras', [
                    'empresa_id' => $empresaId,
                    'usuario_id' => $usuarioId,
                    'compro'     => $codigo,
                    'error'      => $e->getMessage(),
                ]);
                return $this->responderImportacion($request, false, 'Error al procesar la importación (' . $codigo . '): ' . $e->getMessage());
            }
        }

        $totalComprobantes = count($datosAgrupados);
        return $this->responderImportacion(
            $request,
            true,
            'La importación de compras finalizó con éxito. Se procesaron ' . $totalComprobantes . ' comprobante(s).'
        );
    }

    /**
     * Normaliza fechas provenientes de Excel/CSV al formato YYYYMMDD seguro para SQL Server.
     */
    private function normalizarFechaSqlServer($valor, string $default = '19010101'): string
    {
        $texto = trim((string) ($valor ?? ''));
        if ($texto === '') {
            return $default;
        }

        if (is_numeric($texto)) {
            $dias = (int) floor((float) $texto);
            if ($dias > 0 && $dias < 100000) {
                return Carbon::create(1899, 12, 30)->addDays($dias)->format('Ymd');
            }
            if (strlen($texto) === 8) {
                try {
                    return Carbon::createFromFormat('Ymd', $texto)->format('Ymd');
                } catch (\Throwable $e) {
                }
            }
        }

        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'Y/m/d', 'Ymd'] as $formato) {
            try {
                return Carbon::createFromFormat($formato, $texto)->format('Ymd');
            } catch (\Throwable $e) {
            }
        }

        try {
            return Carbon::parse($texto)->format('Ymd');
        } catch (\Throwable $e) {
            return $default;
        }
    }

    public function actionDescargarFormatoComprasMigracion()
    {
        $ruta = storage_path('exports/Formato_Migracion_Compras.xlsx');
        if (!file_exists($ruta)) {
            abort(404, 'Formato no encontrado.');
        }
        return response()->download($ruta);
    }

    public function actionDescargarFormatoComprasMigracionMasivo()
    {
        $ruta = storage_path('exports/Formato_Migracion_Asientos.xlsx');
        if (!file_exists($ruta)) {
            abort(404, 'Formato no encontrado.');
        }
        return response()->download($ruta);
    }

    private function responderImportacion(Request $request, bool $ok, string $mensaje)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => $ok, 'message' => $mensaje], $ok ? 200 : 422);
        }
        return redirect()->back()->with($ok ? 'migracion_exito' : 'migracion_error', $mensaje);
    }
}
