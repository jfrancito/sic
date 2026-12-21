<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\PlanContable;
use App\Traits\GeneralesTraits;
use App\Traits\GestionAsientoTraits;
use App\Traits\PlanContableTraits;
use App\Traits\RegistroDiarioTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para la opción Gestión de Asientos Libres (gestion-asiento).
 */
class GestionAsientoController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use PlanContableTraits;
    use RegistroDiarioTraits;
    use GestionAsientoTraits;

    /**
     * Muestra la pantalla para crear un asiento contable libre.
     */
    public function actionGestionarAsiento($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'anadir');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Agregar Asiento');

        $empresaId = Session::get('empresa')->COD_EMPR;
        $anio      = date('Y');
        $fechaHoy  = date('Y-m-d');

        $arrayAnioPc        = $this->pc_array_anio_cuentas_contable($empresaId);
        $comboAnioPc        = $this->gn_combo_array('Seleccione año', '', $arrayAnioPc);
        $comboPeriodo       = $this->rd_combo_periodo_xanio_xempresa($anio, $empresaId, '', 'Seleccione periodo');
        $comboTipoAsiento   = $this->gn_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '');
        $comboMoneda        = $this->gn_combo_categoria('MONEDA', 'Seleccione moneda', '');
        $comboTipoDocumento = $this->rd_combo_tipo_documento_sunat('Seleccione tipo documento');
        $comboTipoDocRef    = ['' => 'Seleccione tipo documento'];

        $arrayNivelPc = $this->rd_array_nivel_cuentas_contable($empresaId, $anio);
        $comboNivelPc = $this->gn_combo_array('Seleccione nivel', '', $arrayNivelPc);

        $arrayCuenta  = $this->pc_array_nro_cuentas_nombre_xnivel($empresaId, '6', $anio);
        $comboCuenta  = $this->gn_combo_array('Seleccione cuenta contable', '', $arrayCuenta);
        $comboPartida = $this->gn_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '');

        $tcActual    = $this->ga_obtener_tipo_cambio($fechaHoy);
        $tipoCambio  = $tcActual ? number_format((float) $tcActual->CAN_VENTA_SBS, 4, '.', '') : '0.0000';

        return view('pages.gestion_asiento.lista', [
            'idopcion'             => $idopcion,
            'anio'                 => $anio,
            'fecha'                => $fechaHoy,
            'tipo_cambio'          => $tipoCambio,
            'combo_anio_pc'        => $comboAnioPc,
            'combo_periodo'        => $comboPeriodo,
            'combo_tipo_asiento'   => $comboTipoAsiento,
            'combo_moneda'         => $comboMoneda,
            'combo_tipo_documento' => $comboTipoDocumento,
            'combo_tipo_doc_ref'   => $comboTipoDocRef,
            'combo_nivel_pc'       => $comboNivelPc,
            'combo_cuenta'         => $comboCuenta,
            'combo_partida'        => $comboPartida,
        ]);
    }

    /**
     * Retorna el tipo de cambio SBS para una fecha de documento vía AJAX.
     */
    public function actionAjaxInputTipoCambio(Request $request)
    {
        $fecha = (string) $request->input('fechadocumento', date('Y-m-d'));
        $tc    = $this->ga_obtener_tipo_cambio($fecha);

        return response()->json([
            'success'    => true,
            'tipocambio' => $tc ? number_format((float) $tc->CAN_VENTA_SBS, 4, '.', '') : '0.0000',
        ]);
    }

    /**
     * Retorna las opciones del combo de tipo documento de referencia según el tipo de documento.
     */
    public function actionAjaxComboDocumentoReferencia(Request $request)
    {
        $tipoDoc = (string) $request->input('tipo_documento', '');
        $combo   = $this->ga_combo_documento_referencia($tipoDoc);

        return response()->json([
            'success' => true,
            'data'    => $combo,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Agrega una línea al arreglo de detalle del asiento libre y devuelve los datos enriquecidos.
     */
    public function actionAjaxAgregarDetalleAsiento(Request $request)
    {
        $request->validate([
            'nivel'              => 'required',
            'partida_id'         => 'required|string',
            'cuenta_contable_id' => 'required|string',
            'monto'              => 'required|numeric|gt:0',
            'ultimalinea'        => 'required|integer|min:1',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        $cuenta    = PlanContable::where('id', '=', (string) $request->input('cuenta_contable_id'))
            ->where('empresa_id', '=', $empresaId)
            ->first();

        if (is_null($cuenta)) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró la cuenta contable seleccionada.',
            ], 404);
        }

        $partida   = Categoria::where('COD_CATEGORIA', '=', (string) $request->input('partida_id'))->first();
        $clienteId = (string) $request->input('cliente_id_ref', '');
        $empresaRef = $clienteId !== ''
            ? DB::table('STD.EMPRESA')->where('COD_EMPR', '=', $clienteId)->first()
            : null;

        $monto  = (float) $request->input('monto');
        $esDebe = (string) $request->input('partida_id') === 'COP0000000000001';

        $item = [
            'nivel'              => (string) $request->input('nivel'),
            'partida_id'         => (string) $request->input('partida_id'),
            'cuenta_contable_id' => $cuenta->id,
            'nro_cuenta'         => trim((string) $cuenta->nro_cuenta),
            'nombre'             => trim((string) $cuenta->nombre),
            'montod'             => $esDebe ? $monto : 0.0,
            'montoh'             => $esDebe ? 0.0 : $monto,
            'nombre_partida'     => $partida ? trim((string) $partida->NOM_CATEGORIA) : '',
            'ultimalinea'        => (int) $request->input('ultimalinea'),
            'empresa_ref'        => $empresaRef ? trim((string) $empresaRef->NOM_EMPR) : '',
            'cod_empresa_ref'    => $empresaRef ? trim((string) $empresaRef->COD_EMPR) : '',
            'documento_ref'      => trim((string) $request->input('documento_ref', '')),
        ];

        return response()->json([
            'success' => true,
            'item'    => $item,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Guarda el asiento libre completo (cabecera, detalle, destinos y totales).
     */
    public function actionGuardarAsientoLibre($idopcion, Request $request)
    {
        if ($this->user_url($idopcion, 'anadir') !== 'true') {
            return response()->json([
                'success' => false,
                'message' => 'No tiene permisos para registrar asientos.',
            ], 403);
        }

        $request->validate([
            'anio'                  => 'required|integer|min:2000|max:2100',
            'periodo_id'            => 'required|string',
            'tipo_asiento_id'       => 'required|string',
            'moneda_id'             => 'required|string',
            'tipocambio'            => 'required|numeric|gt:0',
            'cliente_id'            => 'required|string',
            'fechadocumento'        => 'required|date',
            'glosa'                 => 'required|string|max:500',
            'array_detalle_asiento' => 'required|string',
        ]);

        $detalle = json_decode((string) $request->input('array_detalle_asiento'), true);
        if (!is_array($detalle) || count($detalle) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Debe agregar al menos una línea al detalle del asiento.',
            ], 422);
        }

        $totalDebe  = round(array_sum(array_column($detalle, 'montod')), 2);
        $totalHaber = round(array_sum(array_column($detalle, 'montoh')), 2);
        if ($totalDebe <= 0 || $totalDebe !== $totalHaber) {
            return response()->json([
                'success' => false,
                'message' => 'El asiento está descuadrado (Debe: ' . number_format($totalDebe, 2) . ' | Haber: ' . number_format($totalHaber, 2) . ').',
            ], 422);
        }

        $empresaId = Session::get('empresa')->COD_EMPR;
        $usuarioId = Session::get('usuario')->id;
        $centroId  = 'CEN0000000000001';

        try {
            DB::beginTransaction();

            $tipoAsiento = Categoria::where('COD_CATEGORIA', '=', (string) $request->input('tipo_asiento_id'))->first();
            $moneda      = Categoria::where('COD_CATEGORIA', '=', (string) $request->input('moneda_id'))->first();
            $cliente     = DB::table('STD.EMPRESA')->where('COD_EMPR', '=', (string) $request->input('cliente_id'))->first();

            $tipoDocId  = (string) $request->input('tipo_documento', '');
            $tipoDoc    = $tipoDocId !== '' ? DB::table('STD.TIPO_DOCUMENTO')->where('COD_TIPO_DOCUMENTO', '=', $tipoDocId)->first() : null;
            $codTipoDoc = $tipoDoc ? $tipoDoc->COD_TIPO_DOCUMENTO : 'TDO0000000000083';
            $txtTipoDoc = $tipoDoc ? trim((string) $tipoDoc->TXT_TIPO_DOCUMENTO) : 'OTROS DOCUMENTOS';

            $tipoDocRefId  = (string) $request->input('tipo_documento_referencia', '');
            $tipoDocRef    = $tipoDocRefId !== '' ? DB::table('STD.TIPO_DOCUMENTO')->where('COD_TIPO_DOCUMENTO', '=', $tipoDocRefId)->first() : null;
            $codTipoDocRef = $tipoDocRef ? $tipoDocRef->COD_TIPO_DOCUMENTO : '';
            $txtTipoDocRef = $tipoDocRef ? trim((string) $tipoDocRef->TXT_TIPO_DOCUMENTO) : '';

            $serie          = trim((string) $request->input('serie', ''));
            $nroComprobante = trim((string) $request->input('nrocomprobante', ''));
            if ($nroComprobante !== '') {
                $nroComprobante = str_pad($nroComprobante, 7, '0', STR_PAD_LEFT);
            }

            $serieRef          = trim((string) $request->input('seriereferencia', ''));
            $nroComprobanteRef = trim((string) $request->input('nrocomprobantereferencia', ''));
            if ($nroComprobanteRef !== '') {
                $nroComprobanteRef = str_pad($nroComprobanteRef, 7, '0', STR_PAD_LEFT);
            }

            $nomTipoAsiento = $tipoAsiento ? trim((string) $tipoAsiento->NOM_CATEGORIA) : '';
            $nomCliente     = $cliente ? trim((string) $cliente->NOM_EMPR) : '';
            $glosaFinal     = $nomTipoAsiento . ' : ' . $txtTipoDoc . ' ' . $serie . ' ' . $nroComprobante . ' // ' . $nomCliente . ' // ' . trim((string) $request->input('glosa'));

            $fechaDoc   = (string) $request->input('fechadocumento');
            $tipoCambio = (float) $request->input('tipocambio');
            $monedaId   = (string) $request->input('moneda_id');

            $codAsiento = $this->ga_crear_asiento_contable([
                'IND_TIPO_OPERACION'               => 'I',
                'COD_ASIENTO'                      => '',
                'COD_EMPR'                         => $empresaId,
                'COD_CENTRO'                       => $centroId,
                'COD_PERIODO'                      => (string) $request->input('periodo_id'),
                'COD_CATEGORIA_TIPO_ASIENTO'       => $tipoAsiento ? $tipoAsiento->COD_CATEGORIA : (string) $request->input('tipo_asiento_id'),
                'TXT_CATEGORIA_TIPO_ASIENTO'       => $nomTipoAsiento,
                'NRO_ASIENTO'                      => '',
                'FEC_ASIENTO'                      => $fechaDoc,
                'TXT_GLOSA'                        => $glosaFinal,
                'COD_CATEGORIA_ESTADO_ASIENTO'     => 'IACHTE0000000025',
                'TXT_CATEGORIA_ESTADO_ASIENTO'     => 'CONFIRMADO',
                'COD_CATEGORIA_MONEDA'             => $moneda ? $moneda->COD_CATEGORIA : $monedaId,
                'TXT_CATEGORIA_MONEDA'             => $moneda ? trim((string) $moneda->NOM_CATEGORIA) : '',
                'CAN_TIPO_CAMBIO'                  => $tipoCambio,
                'CAN_TOTAL_DEBE'                   => $totalDebe,
                'CAN_TOTAL_HABER'                  => $totalHaber,
                'COD_ASIENTO_EXTORNO'              => '',
                'COD_ASIENTO_EXTORNADO'            => '',
                'IND_EXTORNO'                      => 0,
                'COD_ASIENTO_MODELO'               => '',
                'TXT_TIPO_REFERENCIA'              => 'SIC',
                'TXT_REFERENCIA'                   => 'ASIENTOS LIBRES',
                'COD_ESTADO'                       => 1,
                'COD_USUARIO_REGISTRO'             => $usuarioId,
                'COD_MOTIVO_EXTORNO'               => '',
                'GLOSA_EXTORNO'                    => '',
                'COD_EMPR_CLI'                     => $cliente ? $cliente->COD_EMPR : (string) $request->input('cliente_id'),
                'TXT_EMPR_CLI'                     => $nomCliente,
                'COD_CATEGORIA_TIPO_DOCUMENTO'     => $codTipoDoc,
                'TXT_CATEGORIA_TIPO_DOCUMENTO'     => $txtTipoDoc,
                'NRO_SERIE'                        => $serie,
                'NRO_DOC'                          => $nroComprobante,
                'FEC_DETRACCION'                   => '1901-01-01',
                'NRO_DETRACCION'                   => '',
                'CAN_DESCUENTO_DETRACCION'         => 0,
                'CAN_TOTAL_DETRACCION'             => 0,
                'COD_CATEGORIA_TIPO_DOCUMENTO_REF' => $codTipoDocRef,
                'TXT_CATEGORIA_TIPO_DOCUMENTO_REF' => $txtTipoDocRef,
                'NRO_SERIE_REF'                    => $serieRef,
                'NRO_DOC_REF'                      => $nroComprobanteRef,
                'FEC_VENCIMIENTO'                  => $fechaDoc,
                'IND_AFECTO'                       => 0,
                'COD_CATEGORIA_MONEDA_CONVERSION'  => $moneda ? $moneda->COD_CATEGORIA : $monedaId,
                'TXT_CATEGORIA_MONEDA_CONVERSION'  => $moneda ? trim((string) $moneda->NOM_CATEGORIA) : '',
            ]);

            if (empty($codAsiento)) {
                throw new \RuntimeException('No se pudo generar el código de asiento.');
            }

            foreach ($detalle as $idx => $item) {
                $montod = (float) ($item['montod'] ?? 0);
                $montoh = (float) ($item['montoh'] ?? 0);

                if ($monedaId === 'MON0000000000001') {
                    $debeMN  = $montod;
                    $haberMN = $montoh;
                    $debeME  = round($montod / $tipoCambio, 4);
                    $haberME = round($montoh / $tipoCambio, 4);
                } else {
                    $debeMN  = round($montod * $tipoCambio, 4);
                    $haberMN = round($montoh * $tipoCambio, 4);
                    $debeME  = $montod;
                    $haberME = $montoh;
                }

                $this->ga_crear_detalle_asiento_contable([
                    'op'                => 'I',
                    'asientoMovimiento' => '',
                    'empresa'           => $empresaId,
                    'centro'            => $centroId,
                    'asiento'           => $codAsiento,
                    'cuenta'            => (string) ($item['cuenta_contable_id'] ?? ''),
                    'txtCuenta'         => (string) ($item['nro_cuenta'] ?? ''),
                    'glosa'             => (string) ($item['nombre'] ?? ''),
                    'debeMN'            => $debeMN,
                    'haberMN'           => $haberMN,
                    'debeME'            => $debeME,
                    'haberME'           => $haberME,
                    'linea'             => $idx + 1,
                    'codCuo'            => '',
                    'indExtorno'        => 0,
                    'txtTipoReferencia' => 'SIC',
                    'txtReferencia'     => 'ASIENTOS LIBRES',
                    'codEstado'         => 1,
                    'codUsuario'        => $usuarioId,
                    'codDocCtableRef'   => '',
                    'codOrdenRef'       => '',
                    'indProducto'       => 0,
                    'codProducto'       => '',
                    'txtNombreProducto' => '',
                    'codLote'           => '',
                    'nroLineaProducto'  => '0',
                    'codEmprCliRef'     => (string) ($item['cod_empresa_ref'] ?? ''),
                    'txtEmprCliRef'     => (string) ($item['empresa_ref'] ?? ''),
                    'documentoRef'      => (string) ($item['documento_ref'] ?? ''),
                ]);
            }

            $anioAsiento = date('Y', strtotime($fechaDoc));
            $this->ga_post_procesar_asiento($anioAsiento, $empresaId, $codAsiento, $usuarioId);

            DB::commit();

            return response()->json([
                'success'     => true,
                'cod_asiento' => $codAsiento,
                'message'     => 'Asiento ' . $codAsiento . ' registrado con éxito.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al registrar asiento libre', [
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error al registrar el asiento libre.');
        }
    }
}
