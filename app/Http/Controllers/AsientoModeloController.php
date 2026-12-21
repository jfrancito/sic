<?php

namespace App\Http\Controllers;

use App\Models\AsientoModelo;
use App\Models\AsientoModeloDetalle;
use App\Models\PlanContable;
use App\Traits\AsientoModeloTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * AsientoModeloController
 * Opción: gestion-asiento-modelo (migrada desde AsientoModeloController de meta).
 * Tablas: WEB.asientomodelos, WEB.asientomodelodetalles, WEB.asientomodeloreferencias.
 * Incluye replicación espejo automática COMER (IACHEM0000007086 / IS_) <-> INTER (IACHEM0000010394 / II_).
 */
class AsientoModeloController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use AsientoModeloTraits;

    private const EMPRESA_COMER = 'IACHEM0000007086';
    private const EMPRESA_INTER = 'IACHEM0000010394';

    /** Pantalla principal de Asiento Modelo. */
    public function actionListarAsientoModelo(string $idopcion, Request $request)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Asiento Modelo');

        $empresaId       = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $selTipoAsiento  = 'TODO';
        $arrayAnioPc     = $this->am_array_anios($empresaId);
        if (empty($arrayAnioPc)) {
            $anioActual  = (int) Carbon::now()->year;
            $arrayAnioPc = [$anioActual => $anioActual];
        }

        $anioActual = (int) Carbon::now()->year;
        $anio       = isset($arrayAnioPc[$anioActual]) ? $anioActual : (int) array_key_first($arrayAnioPc);

        $comboAnioPc       = $this->gn_combo_array('Seleccione año', '', $arrayAnioPc);
        $comboTipoAsiento  = $this->gn_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', 'TODO');
        $listamodeloasiento = $this->am_lista_asiento_modelo($empresaId, $selTipoAsiento, $anio);

        return View::make('pages.asiento_modelo.lista', [
            'idopcion'           => $idopcion,
            'listamodeloasiento' => $listamodeloasiento,
            'combo_tipo_asiento' => $comboTipoAsiento,
            'combo_anio_pc'      => $comboAnioPc,
            'anio'               => $anio,
            'sel_tipo_asiento'   => $selTipoAsiento,
            'abrir_nuevo'        => (string) $request->query('abrir_nuevo', ''),
            'editar_hash'        => (string) $request->query('editar_hash', ''),
        ]);
    }

    /** Listado JSON de asientos modelo filtrados por año y tipo de operación. */
    public function actionAjaxListarAsientoModelo(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para ver aquí.'], 403);
        }

        $empresaId     = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $tipoAsientoId = trim((string) $request->input('tipo_asiento_id', 'TODO'));
        if ($tipoAsientoId === '') {
            $tipoAsientoId = 'TODO';
        }
        $anio = (int) $request->input('anio', Carbon::now()->year);

        return response()->json([
            'success' => true,
            'data'    => $this->am_lista_asiento_modelo($empresaId, $tipoAsientoId, $anio),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /** Contenido HTML del modal para crear o modificar cabecera de Asiento Modelo. */
    public function actionAjaxModalAsientoModelo(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos.'], 403);
        }

        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $hashId    = trim((string) $request->input('hash_id', ''));
        $anio      = (int) $request->input('anio', Carbon::now()->year);

        $asientomodelo         = null;
        $selectedTipoDocumento = [];

        if ($hashId !== '') {
            $idDecoded = $this->user_decodificarmaestra($hashId, '1CIX');
            if (!$idDecoded) {
                return response()->json(['success' => false, 'message' => 'Identificador de asiento modelo inválido.'], 422);
            }

            $asientomodelo = AsientoModelo::where('id', '=', $idDecoded)
                ->where('empresa_id', '=', $empresaId)
                ->first();

            if (!$asientomodelo) {
                return response()->json(['success' => false, 'message' => 'El asiento modelo no existe en la empresa activa.'], 404);
            }

            $anio                  = (int) $asientomodelo->anio;
            $selectedTipoDocumento = $this->am_obtener_referencias('TIPO_DOCUMENTO', trim((string) $asientomodelo->id));
        }

        return View::make('pages.asiento_modelo.partials.modal_cabecera', [
            'idopcion'                => $idopcion,
            'hash_id'                 => $hashId,
            'anio'                    => $anio,
            'asientomodelo'           => $asientomodelo,
            'combo_moneda'            => $this->gn_combo_categoria('MONEDA', 'Seleccione moneda', '', $asientomodelo?->moneda_id),
            'combo_tipo_asiento'      => $this->gn_combo_categoria('TIPO_ASIENTO', 'Seleccione tipo asiento', '', $asientomodelo?->tipo_asiento_id),
            'combo_tipo_cliente'      => $this->gn_combo_tipo_cliente(),
            'combo_tipo_documento'    => $this->gn_combo_tabla('STD.TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO', 'TXT_TIPO_DOCUMENTO'),
            'combo_tipo_igv'          => $this->gn_combo_categoria('CONTABILIDAD_IGV', 'Seleccione tipo IGV', '', $asientomodelo?->tipo_igv_id),
            'combo_tipo_ivap'         => $this->gn_combo_categoria('CONTABILIDAD_IVAP', 'Seleccione tipo IVAP', '', $asientomodelo?->tipo_ivap_id),
            'combo_pago_cobro'        => $this->gn_combo_categoria('ENTIDAD_PAGO_COBRO', 'Seleccione pago o cobro', '', $asientomodelo?->pago_cobro_id),
            'selected_tipo_documento' => $selectedTipoDocumento,
            'combo_activo'            => ['1' => 'ACTIVADO', '0' => 'DESACTIVADO'],
        ]);
    }

    /** Alta de Asiento Modelo (+ replicación espejo en COMER <-> INTER). */
    public function actionAgregarAsientoModelo(string $idopcion, Request $request)
    {
        $validarurl = $this->user_url($idopcion, 'anadir');
        if ($validarurl !== 'true') {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'No tiene permisos para registrar asientos modelo.'], 403)
                : $validarurl;
        }

        if ($request->isMethod('get')) {
            return redirect('/gestion-asiento-modelo/' . $idopcion . '?abrir_nuevo=1');
        }

        $request->validate([
            'nombre'           => 'required|string|max:200',
            'descripcion'      => 'nullable|string|max:250',
            'tipo_asiento_id'  => 'required|string',
            'moneda_id'        => 'required|string',
            'tipo_cliente'     => 'required|in:0,1',
            'tipo_igv_id'      => 'nullable|string',
            'tipo_ivap_id'     => 'nullable|string',
            'pago_cobro_id'    => 'nullable|string',
            'tipo_documento'   => 'required|array|min:1',
            'tipo_documento.*' => 'required|string',
            'anio'             => 'nullable|integer|min:2000|max:2100',
        ], [
            'nombre.required'          => 'Ingrese el nombre del asiento modelo.',
            'tipo_asiento_id.required' => 'Seleccione el tipo de asiento.',
            'moneda_id.required'       => 'Seleccione la moneda.',
            'tipo_cliente.required'    => 'Seleccione el tipo de cliente.',
            'tipo_documento.required'  => 'Seleccione al menos un tipo de documento.',
            'tipo_documento.min'       => 'Seleccione al menos un tipo de documento.',
        ]);

        $empresaId     = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $usuarioId     = trim((string) (Session::get('usuario')->id ?? ''));
        $ahora         = Carbon::now()->format('Ymd H:i:s');
        $anio          = (int) ($request->input('anio') ?: Carbon::now()->year);
        $nombreInput   = trim((string) $request->input('nombre'));
        $descripcionIn = trim((string) $request->input('descripcion', ''));
        $tipoAsientoId = trim((string) $request->input('tipo_asiento_id'));
        $monedaId      = trim((string) $request->input('moneda_id'));
        $tipoCliente   = trim((string) $request->input('tipo_cliente'));
        $tipoIgvId     = trim((string) $request->input('tipo_igv_id', '')) ?: null;
        $tipoIvapId    = trim((string) $request->input('tipo_ivap_id', '')) ?: null;
        $pagoCobroId   = trim((string) $request->input('pago_cobro_id', '')) ?: null;
        $tipoDocumento = (array) $request->input('tipo_documento', []);

        $nombreBase    = $this->am_nombre_base($nombreInput);
        $prefijoActual = $this->am_prefijo_empresa($empresaId);
        $nombre        = $prefijoActual . $nombreBase;
        $descripcion   = ($descripcionIn === '' || $descripcionIn === $nombreInput) ? $nombre : $descripcionIn;

        DB::beginTransaction();
        try {
            $existeActual = AsientoModelo::where('empresa_id', '=', $empresaId)
                ->where('anio', '=', $anio)
                ->where('nombre', '=', $nombre)
                ->exists();

            if ($existeActual) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'El Asiento Modelo "' . $nombre . '" ya se encuentra registrado en esta empresa para el año ' . $anio . '.',
                ], 422);
            }

            $idAsientoModelo = $this->gn_crear_id_maestra('WEB.asientomodelos', 'id');

            $cabecera                  = new AsientoModelo();
            $cabecera->id              = $idAsientoModelo;
            $cabecera->nombre          = $nombre;
            $cabecera->alias           = $descripcion;
            $cabecera->tipo_asiento_id = $tipoAsientoId;
            $cabecera->tipo_cliente    = $tipoCliente;
            $cabecera->moneda_id       = $monedaId;
            $cabecera->tipo_igv_id     = $tipoIgvId;
            $cabecera->tipo_ivap_id    = $tipoIvapId;
            $cabecera->pago_cobro_id   = $pagoCobroId;
            $cabecera->anio            = $anio;
            $cabecera->activo          = 1;
            $cabecera->empresa_id      = $empresaId;
            $cabecera->fecha_crea      = $ahora;
            $cabecera->usuario_crea    = $usuarioId;
            $cabecera->save();

            $this->am_guardar_referencias($tipoDocumento, 'TIPO_DOCUMENTO', $idAsientoModelo, $empresaId, $usuarioId, $ahora);

            // Replicación automática en empresa espejo (COMER <-> INTER)
            $mensajeAdicional = '';
            if (in_array($empresaId, [self::EMPRESA_COMER, self::EMPRESA_INTER], true)) {
                $empresaDestinoId     = ($empresaId === self::EMPRESA_COMER) ? self::EMPRESA_INTER : self::EMPRESA_COMER;
                $nombreEmpresaDestino = ($empresaDestinoId === self::EMPRESA_INTER) ? 'INDUAMERICA INTERNACIONAL' : 'INDUAMERICA COMERCIAL';
                $prefijoDestino       = $this->am_prefijo_empresa($empresaDestinoId);
                $nombreDestino        = $prefijoDestino . $nombreBase;

                $existeDestino = AsientoModelo::where('empresa_id', '=', $empresaDestinoId)
                    ->where('anio', '=', $anio)
                    ->where('nombre', '=', $nombreDestino)
                    ->exists();

                if ($existeDestino) {
                    $mensajeAdicional = ' (Nota: En ' . $nombreEmpresaDestino . ' ya existía ' . $nombreDestino . ').';
                } else {
                    $idAsientoDest = $this->gn_crear_id_maestra('WEB.asientomodelos', 'id');

                    $cabeceraDest                  = new AsientoModelo();
                    $cabeceraDest->id              = $idAsientoDest;
                    $cabeceraDest->nombre          = $nombreDestino;
                    $cabeceraDest->alias           = $nombreDestino;
                    $cabeceraDest->tipo_asiento_id = $tipoAsientoId;
                    $cabeceraDest->tipo_cliente    = $tipoCliente;
                    $cabeceraDest->moneda_id       = $monedaId;
                    $cabeceraDest->tipo_igv_id     = $tipoIgvId;
                    $cabeceraDest->tipo_ivap_id    = $tipoIvapId;
                    $cabeceraDest->pago_cobro_id   = $pagoCobroId;
                    $cabeceraDest->anio            = $anio;
                    $cabeceraDest->activo          = 1;
                    $cabeceraDest->empresa_id      = $empresaDestinoId;
                    $cabeceraDest->fecha_crea      = $ahora;
                    $cabeceraDest->usuario_crea    = $usuarioId;
                    $cabeceraDest->save();

                    $this->am_guardar_referencias($tipoDocumento, 'TIPO_DOCUMENTO', $idAsientoDest, $empresaDestinoId, $usuarioId, $ahora);

                    $mensajeAdicional = ' ¡Replicado exitosamente en ' . $nombreEmpresaDestino . ' como ' . $nombreDestino . '!';
                }
            }

            DB::commit();

            $redirectUrl = null;
            if (Session::has('estado_modelo_registro')) {
                $estado = Session::get('estado_modelo_registro');
                if (!empty($estado['idopcion_origen'])) {
                    $redirectUrl = url('/modelo-registro/' . $estado['idopcion_origen']);
                }
            }

            return response()->json([
                'success'  => true,
                'message'  => 'Asiento Modelo "' . $nombre . '" registrado con éxito.' . $mensajeAdicional,
                'redirect' => $redirectUrl,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error registrando Asiento Modelo', [
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
                'nombre'     => $nombre,
                'anio'       => $anio,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'No se pudo registrar el asiento modelo');
        }
    }

    /** Modificación de Asiento Modelo (+ sincronización espejo en COMER <-> INTER). */
    public function actionModificarAsientoModelo(string $idopcion, string $idasientomodelo, Request $request)
    {
        $validarurl = $this->user_url($idopcion, 'modificar');
        if ($validarurl !== 'true') {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'No tiene permisos para modificar asientos modelo.'], 403)
                : $validarurl;
        }

        if ($request->isMethod('get')) {
            return redirect('/gestion-asiento-modelo/' . $idopcion . '?editar_hash=' . urlencode($idasientomodelo));
        }

        $idDecoded = $this->user_decodificarmaestra($idasientomodelo, '1CIX');
        if (!$idDecoded) {
            return response()->json(['success' => false, 'message' => 'Identificador de asiento modelo inválido.'], 422);
        }

        $request->validate([
            'nombre'           => 'required|string|max:200',
            'descripcion'      => 'nullable|string|max:250',
            'tipo_asiento_id'  => 'required|string',
            'moneda_id'        => 'required|string',
            'tipo_cliente'     => 'required|in:0,1',
            'tipo_igv_id'      => 'nullable|string',
            'tipo_ivap_id'     => 'nullable|string',
            'pago_cobro_id'    => 'nullable|string',
            'tipo_documento'   => 'required|array|min:1',
            'tipo_documento.*' => 'required|string',
            'activo'           => 'required|in:0,1',
        ], [
            'nombre.required'          => 'Ingrese el nombre del asiento modelo.',
            'tipo_asiento_id.required' => 'Seleccione el tipo de asiento.',
            'moneda_id.required'       => 'Seleccione la moneda.',
            'tipo_cliente.required'    => 'Seleccione el tipo de cliente.',
            'tipo_documento.required'  => 'Seleccione al menos un tipo de documento.',
            'tipo_documento.min'       => 'Seleccione al menos un tipo de documento.',
            'activo.required'          => 'Seleccione el estado del asiento modelo.',
        ]);

        $empresaId     = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $usuarioId     = trim((string) (Session::get('usuario')->id ?? ''));
        $ahora         = Carbon::now()->format('Ymd H:i:s');
        $nombreInput   = trim((string) $request->input('nombre'));
        $descripcionIn = trim((string) $request->input('descripcion', ''));
        $tipoAsientoId = trim((string) $request->input('tipo_asiento_id'));
        $monedaId      = trim((string) $request->input('moneda_id'));
        $tipoCliente   = trim((string) $request->input('tipo_cliente'));
        $tipoIgvId     = trim((string) $request->input('tipo_igv_id', '')) ?: null;
        $tipoIvapId    = trim((string) $request->input('tipo_ivap_id', '')) ?: null;
        $pagoCobroId   = trim((string) $request->input('pago_cobro_id', '')) ?: null;
        $activo        = (int) $request->input('activo', 1);
        $tipoDocumento = (array) $request->input('tipo_documento', []);

        $nombreBase    = $this->am_nombre_base($nombreInput);
        $prefijoActual = $this->am_prefijo_empresa($empresaId);
        $nombre        = $prefijoActual . $nombreBase;
        $descripcion   = ($descripcionIn === '' || $descripcionIn === $nombreInput) ? $nombre : $descripcionIn;

        DB::beginTransaction();
        try {
            $cabecera = AsientoModelo::where('id', '=', $idDecoded)
                ->where('empresa_id', '=', $empresaId)
                ->first();

            if (!$cabecera) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'El asiento modelo no pertenece a la empresa activa.'], 404);
            }

            $duplicado = AsientoModelo::where('empresa_id', '=', $empresaId)
                ->where('anio', '=', (int) $cabecera->anio)
                ->where('nombre', '=', $nombre)
                ->whereRaw('RTRIM(id) <> ?', [trim((string) $cabecera->id)])
                ->exists();

            if ($duplicado) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe otro Asiento Modelo con el nombre "' . $nombre . '" en este año.',
                ], 422);
            }

            $nombreBaseAnterior = $this->am_nombre_base((string) $cabecera->nombre);

            $cabecera->nombre          = $nombre;
            $cabecera->alias           = $descripcion;
            $cabecera->tipo_asiento_id = $tipoAsientoId;
            $cabecera->moneda_id       = $monedaId;
            $cabecera->tipo_cliente    = $tipoCliente;
            $cabecera->tipo_igv_id     = $tipoIgvId;
            $cabecera->tipo_ivap_id    = $tipoIvapId;
            $cabecera->pago_cobro_id   = $pagoCobroId;
            $cabecera->activo          = $activo;
            $cabecera->fecha_mod       = $ahora;
            $cabecera->usuario_mod     = $usuarioId;
            $cabecera->save();

            $this->am_guardar_referencias($tipoDocumento, 'TIPO_DOCUMENTO', trim((string) $cabecera->id), $empresaId, $usuarioId, $ahora);

            // Sincronización en empresa espejo (COMER <-> INTER)
            $mensajeAdicional = '';
            if (in_array($empresaId, [self::EMPRESA_COMER, self::EMPRESA_INTER], true)) {
                $empresaDestinoId      = ($empresaId === self::EMPRESA_COMER) ? self::EMPRESA_INTER : self::EMPRESA_COMER;
                $nombreEmpresaDestino  = ($empresaDestinoId === self::EMPRESA_INTER) ? 'INDUAMERICA INTERNACIONAL' : 'INDUAMERICA COMERCIAL';
                $prefijoDestino        = $this->am_prefijo_empresa($empresaDestinoId);
                $nombreDestinoAnterior = $prefijoDestino . $nombreBaseAnterior;
                $nombreDestinoNuevo    = $prefijoDestino . $nombreBase;

                $cabeceraDest = AsientoModelo::where('empresa_id', '=', $empresaDestinoId)
                    ->where('anio', '=', (int) $cabecera->anio)
                    ->where(function ($q) use ($nombreDestinoAnterior, $nombreDestinoNuevo) {
                        $q->where('nombre', '=', $nombreDestinoAnterior)
                          ->orWhere('nombre', '=', $nombreDestinoNuevo);
                    })
                    ->first();

                if ($cabeceraDest) {
                    $cabeceraDest->nombre          = $nombreDestinoNuevo;
                    $cabeceraDest->alias           = $nombreDestinoNuevo;
                    $cabeceraDest->tipo_asiento_id = $tipoAsientoId;
                    $cabeceraDest->moneda_id       = $monedaId;
                    $cabeceraDest->tipo_cliente    = $tipoCliente;
                    $cabeceraDest->tipo_igv_id     = $tipoIgvId;
                    $cabeceraDest->tipo_ivap_id    = $tipoIvapId;
                    $cabeceraDest->pago_cobro_id   = $pagoCobroId;
                    $cabeceraDest->activo          = $activo;
                    $cabeceraDest->fecha_mod       = $ahora;
                    $cabeceraDest->usuario_mod     = $usuarioId;
                    $cabeceraDest->save();

                    $this->am_guardar_referencias($tipoDocumento, 'TIPO_DOCUMENTO', trim((string) $cabeceraDest->id), $empresaDestinoId, $usuarioId, $ahora);

                    $mensajeAdicional = ' ¡Sincronizado también en ' . $nombreEmpresaDestino . ' como ' . $nombreDestinoNuevo . '!';
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Asiento Modelo "' . $nombre . '" modificado con éxito.' . $mensajeAdicional,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error modificando Asiento Modelo', [
                'empresa_id'        => $empresaId,
                'usuario_id'        => $usuarioId,
                'asiento_modelo_id' => $idDecoded,
                'error'             => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'No se pudo modificar el asiento modelo');
        }
    }

    /** Pantalla (GET) y guardado AJAX (POST) del detalle de cuentas de un Asiento Modelo. */
    public function actionConfigurarAsientoModelo(string $idopcion, string $idasientomodelo, Request $request)
    {
        $hashAsiento = $idasientomodelo;
        $idDecoded   = $this->user_decodificarmaestra($idasientomodelo, '1CIX');
        $empresaId   = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));

        if (!$idDecoded) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Identificador de asiento modelo inválido.'], 422)
                : redirect('/gestion-asiento-modelo/' . $idopcion)->with('errorurl', 'Identificador de asiento modelo inválido.');
        }

        if ($request->isMethod('get')) {
            $validarurl = $this->user_url($idopcion, 'ver');
            if ($validarurl !== 'true') {
                return $validarurl;
            }

            $asientomodelo = AsientoModelo::with(['moneda', 'tipoasiento'])
                ->where('id', '=', $idDecoded)
                ->where('empresa_id', '=', $empresaId)
                ->first();

            if (!$asientomodelo) {
                return redirect('/gestion-asiento-modelo/' . $idopcion)
                    ->with('errorurl', 'El asiento modelo no existe en la empresa activa.');
            }

            View::share('titulo', 'Configurar Asiento Modelo');

            return View::make('pages.asiento_modelo.configurar', [
                'idopcion'                  => $idopcion,
                'hash_asiento'              => $hashAsiento,
                'asientomodelo'             => $asientomodelo,
                'listaasientomodelodetalle' => $this->am_lista_asiento_modelo_detalle(trim((string) $asientomodelo->id)),
            ]);
        }

        // Guardado por POST (alta o modificación de cuenta en el detalle)
        $detalleId = trim((string) $request->input('asiento_modelo_detalle_id', ''));
        $esNuevo   = ($detalleId === '');
        $permiso   = $esNuevo ? 'anadir' : 'modificar';

        if ($this->user_url($idopcion, $permiso) !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para realizar esta acción.'], 403);
        }

        $request->validate([
            'cuenta_contable_id' => 'required|string',
            'partida_id'         => 'required|string',
            'orden'              => 'required|integer|min:1|max:9999',
            'activo'             => 'required|in:0,1',
        ], [
            'cuenta_contable_id.required' => 'Seleccione la cuenta contable.',
            'partida_id.required'         => 'Seleccione la partida (Debe / Haber).',
            'orden.required'              => 'Ingrese el número de orden.',
            'orden.integer'               => 'El orden debe ser un número entero.',
            'activo.required'             => 'Seleccione el estado.',
        ]);

        $usuarioId        = trim((string) (Session::get('usuario')->id ?? ''));
        $ahora            = Carbon::now()->format('Ymd H:i:s');
        $cuentaContableId = trim((string) $request->input('cuenta_contable_id'));
        $partidaId        = trim((string) $request->input('partida_id'));
        $orden            = (int) $request->input('orden');
        $activo           = (int) $request->input('activo', 1);

        DB::beginTransaction();
        try {
            $asientomodelo = AsientoModelo::where('id', '=', $idDecoded)
                ->where('empresa_id', '=', $empresaId)
                ->first();

            if (!$asientomodelo) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'El asiento modelo no existe en la empresa activa.'], 404);
            }

            $cuentacontable = PlanContable::where('id', '=', $cuentaContableId)
                ->where('empresa_id', '=', $empresaId)
                ->first();

            if (!$cuentacontable) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'La cuenta contable seleccionada no pertenece a la empresa activa.'], 422);
            }

            $asientoIdTrim    = trim((string) $asientomodelo->id);
            $mensajeAdicional = '';

            if ($esNuevo) {
                $existeDetalle = AsientoModeloDetalle::where('asiento_modelo_id', '=', $asientoIdTrim)
                    ->where('empresa_id', '=', $empresaId)
                    ->where('activo', '=', 1)
                    ->where(function ($q) use ($orden, $cuentaContableId) {
                        $q->where('orden', '=', $orden)
                          ->orWhere('cuenta_contable_id', '=', $cuentaContableId);
                    })
                    ->exists();

                if ($existeDetalle) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'La cuenta contable o el número de orden ' . $orden . ' ya se encuentra registrado como activo en este Asiento Modelo.',
                    ], 422);
                }

                $detalle                     = new AsientoModeloDetalle();
                $detalle->id                 = $this->gn_crear_id_maestra('WEB.asientomodelodetalles', 'id');
                $detalle->orden              = $orden;
                $detalle->moneda_id          = $asientomodelo->moneda_id;
                $detalle->cuenta_contable_id = $cuentaContableId;
                $detalle->asiento_modelo_id  = $asientoIdTrim;
                $detalle->partida_id         = $partidaId;
                $detalle->activo             = $activo;
                $detalle->empresa_id         = $empresaId;
                $detalle->fecha_crea         = $ahora;
                $detalle->usuario_crea       = $usuarioId;
                $detalle->save();

                // Replicar detalle en empresa espejo (COMER <-> INTER)
                if (in_array($empresaId, [self::EMPRESA_COMER, self::EMPRESA_INTER], true)) {
                    $empresaDestinoId     = ($empresaId === self::EMPRESA_COMER) ? self::EMPRESA_INTER : self::EMPRESA_COMER;
                    $nombreEmpresaDestino = ($empresaDestinoId === self::EMPRESA_INTER) ? 'INDUAMERICA INTERNACIONAL' : 'INDUAMERICA COMERCIAL';
                    $nomDestino           = $this->am_prefijo_empresa($empresaDestinoId) . $this->am_nombre_base((string) $asientomodelo->nombre);

                    $asientoDestino = AsientoModelo::where('empresa_id', '=', $empresaDestinoId)
                        ->where('anio', '=', (int) $asientomodelo->anio)
                        ->where('nombre', '=', $nomDestino)
                        ->first();

                    if ($asientoDestino) {
                        $cuentaDestino = PlanContable::where('empresa_id', '=', $empresaDestinoId)
                            ->where('nro_cuenta', '=', trim((string) $cuentacontable->nro_cuenta))
                            ->where('anio', '=', (int) $asientoDestino->anio)
                            ->first();

                        if ($cuentaDestino) {
                            $existeDetDest = AsientoModeloDetalle::where('asiento_modelo_id', '=', trim((string) $asientoDestino->id))
                                ->where(function ($q) use ($orden, $cuentaDestino) {
                                    $q->where('orden', '=', $orden)
                                      ->orWhere('cuenta_contable_id', '=', trim((string) $cuentaDestino->id));
                                })
                                ->first();

                            if ($existeDetDest) {
                                $existeDetDest->orden              = $orden;
                                $existeDetDest->moneda_id          = $asientoDestino->moneda_id;
                                $existeDetDest->cuenta_contable_id = trim((string) $cuentaDestino->id);
                                $existeDetDest->partida_id         = $partidaId;
                                $existeDetDest->activo             = $activo;
                                $existeDetDest->fecha_mod          = $ahora;
                                $existeDetDest->usuario_mod        = $usuarioId;
                                $existeDetDest->save();
                            } else {
                                $detDest                     = new AsientoModeloDetalle();
                                $detDest->id                 = $this->gn_crear_id_maestra('WEB.asientomodelodetalles', 'id');
                                $detDest->orden              = $orden;
                                $detDest->moneda_id          = $asientoDestino->moneda_id;
                                $detDest->cuenta_contable_id = trim((string) $cuentaDestino->id);
                                $detDest->asiento_modelo_id  = trim((string) $asientoDestino->id);
                                $detDest->partida_id         = $partidaId;
                                $detDest->activo             = $activo;
                                $detDest->empresa_id         = $empresaDestinoId;
                                $detDest->fecha_crea         = $ahora;
                                $detDest->usuario_crea       = $usuarioId;
                                $detDest->save();
                            }
                            $mensajeAdicional = ' ¡Replicado en ' . $nombreEmpresaDestino . '!';
                        } else {
                            $mensajeAdicional = ' (Aviso: No se encontró la cuenta ' . trim((string) $cuentacontable->nro_cuenta) . ' en ' . $nombreEmpresaDestino . ' para el año ' . $asientoDestino->anio . ').';
                        }
                    }
                }
            } else {
                $detalle = AsientoModeloDetalle::where('id', '=', $detalleId)
                    ->where('asiento_modelo_id', '=', $asientoIdTrim)
                    ->first();

                if (!$detalle) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => 'El registro de detalle no existe.'], 404);
                }

                if ($activo === 1) {
                    $duplicado = AsientoModeloDetalle::where('asiento_modelo_id', '=', $asientoIdTrim)
                        ->where('empresa_id', '=', $empresaId)
                        ->where('activo', '=', 1)
                        ->whereRaw('RTRIM(id) <> ?', [trim((string) $detalle->id)])
                        ->where(function ($q) use ($orden, $cuentaContableId) {
                            $q->where('orden', '=', $orden)
                              ->orWhere('cuenta_contable_id', '=', $cuentaContableId);
                        })
                        ->exists();

                    if ($duplicado) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => 'Ya existe otra línea activa con la misma cuenta contable o el orden ' . $orden . '.',
                        ], 422);
                    }
                }

                $ordenAnterior               = (int) $detalle->orden;
                $detalle->orden              = $orden;
                $detalle->moneda_id          = $asientomodelo->moneda_id;
                $detalle->cuenta_contable_id = $cuentaContableId;
                $detalle->partida_id         = $partidaId;
                $detalle->activo             = $activo;
                $detalle->fecha_mod          = $ahora;
                $detalle->usuario_mod        = $usuarioId;
                $detalle->save();

                // Sincronizar edición en empresa espejo (COMER <-> INTER)
                if (in_array($empresaId, [self::EMPRESA_COMER, self::EMPRESA_INTER], true)) {
                    $empresaDestinoId     = ($empresaId === self::EMPRESA_COMER) ? self::EMPRESA_INTER : self::EMPRESA_COMER;
                    $nombreEmpresaDestino = ($empresaDestinoId === self::EMPRESA_INTER) ? 'INDUAMERICA INTERNACIONAL' : 'INDUAMERICA COMERCIAL';
                    $nomDestino           = $this->am_prefijo_empresa($empresaDestinoId) . $this->am_nombre_base((string) $asientomodelo->nombre);

                    $asientoDestino = AsientoModelo::where('empresa_id', '=', $empresaDestinoId)
                        ->where('anio', '=', (int) $asientomodelo->anio)
                        ->where('nombre', '=', $nomDestino)
                        ->first();

                    if ($asientoDestino) {
                        $cuentaDestino = PlanContable::where('empresa_id', '=', $empresaDestinoId)
                            ->where('nro_cuenta', '=', trim((string) $cuentacontable->nro_cuenta))
                            ->where('anio', '=', (int) $asientoDestino->anio)
                            ->first();

                        if ($cuentaDestino) {
                            $detalleDest = AsientoModeloDetalle::where('asiento_modelo_id', '=', trim((string) $asientoDestino->id))
                                ->where(function ($q) use ($ordenAnterior, $orden, $cuentaDestino) {
                                    $q->where('orden', '=', $ordenAnterior)
                                      ->orWhere('orden', '=', $orden)
                                      ->orWhere('cuenta_contable_id', '=', trim((string) $cuentaDestino->id));
                                })
                                ->first();

                            if ($detalleDest) {
                                $detalleDest->orden              = $orden;
                                $detalleDest->moneda_id          = $asientoDestino->moneda_id;
                                $detalleDest->cuenta_contable_id = trim((string) $cuentaDestino->id);
                                $detalleDest->partida_id         = $partidaId;
                                $detalleDest->activo             = $activo;
                                $detalleDest->fecha_mod          = $ahora;
                                $detalleDest->usuario_mod        = $usuarioId;
                                $detalleDest->save();

                                $mensajeAdicional = ' ¡Sincronizado también en ' . $nombreEmpresaDestino . '!';
                            }
                        }
                    }
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Cuenta contable "' . trim((string) $cuentacontable->nombre) . '" procesada con éxito.' . $mensajeAdicional,
                'data'    => $this->am_lista_asiento_modelo_detalle($asientoIdTrim),
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error configurando detalle de Asiento Modelo', [
                'empresa_id'        => $empresaId,
                'usuario_id'        => $usuarioId,
                'asiento_modelo_id' => $idDecoded,
                'detalle_id'        => $detalleId,
                'error'             => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'No se pudo guardar la cuenta contable del asiento modelo');
        }
    }

    /** Modal AJAX para agregar cuenta contable al detalle del Asiento Modelo. */
    public function actionAjaxModalConfiguracionAsientoModelo(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos.'], 403);
        }

        $empresaId         = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $asientoContableId = trim((string) $request->input('asiento_contable_id', ''));

        $asientomodelo = AsientoModelo::with(['tipoasiento'])
            ->where('id', '=', $asientoContableId)
            ->where('empresa_id', '=', $empresaId)
            ->first();

        if (!$asientomodelo) {
            return response()->json(['success' => false, 'message' => 'El asiento modelo no existe en la empresa activa.'], 404);
        }

        $anio         = (int) $asientomodelo->anio;
        $arrayNivelPc = $this->am_array_niveles_cuenta($empresaId, $anio);
        $maxOrden     = (int) AsientoModeloDetalle::where('asiento_modelo_id', '=', trim((string) $asientomodelo->id))
            ->where('activo', '=', 1)
            ->max('orden');

        return View::make('pages.asiento_modelo.partials.modal_detalle', [
            'idopcion'                  => $idopcion,
            'asientomodelo'             => $asientomodelo,
            'asientomodelodetalle'      => null,
            'asiento_modelo_detalle_id' => '',
            'combo_nivel_pc'            => $this->gn_combo_array('Seleccione nivel', '', $arrayNivelPc),
            'combo_cuenta'              => $this->gn_combo_array('Seleccione cuenta contable', '', []),
            'combo_partida'             => $this->gn_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', ''),
            'combo_activo'              => ['1' => 'ACTIVADO', '0' => 'DESACTIVADO'],
            'defecto_nivel'             => '',
            'defecto_cuenta'            => '',
            'defecto_partida'           => '',
            'defecto_activo'            => '1',
            'max_nro_asientomodelo'     => $maxOrden + 1,
        ]);
    }

    /** Modal AJAX para modificar una cuenta contable del detalle del Asiento Modelo. */
    public function actionAjaxModalModificarConfiguracionAsientoModelo(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos.'], 403);
        }

        $empresaId         = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $asientoContableId = trim((string) $request->input('asiento_modelo_id', ''));
        $detalleId         = trim((string) $request->input('asiento_modelo_detalle_id', ''));

        $asientomodelo = AsientoModelo::with(['tipoasiento'])
            ->where('id', '=', $asientoContableId)
            ->where('empresa_id', '=', $empresaId)
            ->first();

        if (!$asientomodelo) {
            return response()->json(['success' => false, 'message' => 'El asiento modelo no existe en la empresa activa.'], 404);
        }

        $asientomodelodetalle = AsientoModeloDetalle::with(['cuentacontable'])
            ->where('id', '=', $detalleId)
            ->where('asiento_modelo_id', '=', trim((string) $asientomodelo->id))
            ->first();

        if (!$asientomodelodetalle) {
            return response()->json(['success' => false, 'message' => 'La línea del asiento modelo no existe.'], 404);
        }

        $anio         = (int) $asientomodelo->anio;
        $defectoNivel = $asientomodelodetalle->cuentacontable ? (string) $asientomodelodetalle->cuentacontable->nivel : '';
        $arrayNivelPc = $this->am_array_niveles_cuenta($empresaId, $anio);
        $arrayCuenta  = $defectoNivel !== ''
            ? $this->am_cuentas_por_nivel($empresaId, $defectoNivel, $anio)
            : [];

        return View::make('pages.asiento_modelo.partials.modal_detalle', [
            'idopcion'                  => $idopcion,
            'asientomodelo'             => $asientomodelo,
            'asientomodelodetalle'      => $asientomodelodetalle,
            'asiento_modelo_detalle_id' => trim((string) $asientomodelodetalle->id),
            'combo_nivel_pc'            => $this->gn_combo_array('Seleccione nivel', '', $arrayNivelPc),
            'combo_cuenta'              => $this->gn_combo_array('Seleccione cuenta contable', '', $arrayCuenta),
            'combo_partida'             => $this->gn_combo_categoria('CONTABILIDAD_PARTIDA', 'Seleccione partida', '', $asientomodelodetalle->partida_id),
            'combo_activo'              => ['1' => 'ACTIVADO', '0' => 'DESACTIVADO'],
            'defecto_nivel'             => $defectoNivel,
            'defecto_cuenta'            => trim((string) $asientomodelodetalle->cuenta_contable_id),
            'defecto_partida'           => trim((string) $asientomodelodetalle->partida_id),
            'defecto_activo'            => (string) ((int) $asientomodelodetalle->activo),
            'max_nro_asientomodelo'     => (int) $asientomodelodetalle->orden,
        ]);
    }

    /** Combo JSON de cuentas contables activas por nivel y año para el modal de detalle. */
    public function actionAjaxComboCuentaNivel(Request $request)
    {
        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $nivel     = trim((string) $request->input('nivel', ''));
        $anio      = (int) ($request->input('anio') ?: Carbon::now()->year);

        $items = [];
        if ($nivel !== '' && $empresaId !== '') {
            foreach ($this->am_cuentas_por_nivel($empresaId, $nivel, $anio) as $id => $texto) {
                $items[] = [
                    'id'   => $id,
                    'text' => $texto,
                ];
            }
        }

        return response()->json([
            'success' => true,
            'items'   => $items,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }
}
