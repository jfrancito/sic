<?php

namespace App\Http\Controllers;

use App\Facades\Hashids;
use App\Models\AsientoModelo;
use App\Models\ModeloRegistro;
use App\Traits\GeneralesTraits;
use App\Traits\ModeloRegistroTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * ModeloRegistroController
 * Opción: modelo-registro (migrada desde ModeloRegistroController de meta).
 * Tablas: WEB.modeloregistros, CON.FLUJO_CAJA, CON.ITEM_MOVIMIENTO,
 *         CON.FLUJO_CAJA_ITEM_MOV, WEB.asientomodelos, WEB.asientomodelodetalles,
 *         CON.DOCUMENTOS_FLUJO.
 * Incluye replicación espejo COMER (IACHEM0000007086 / IS_) <-> INTER (IACHEM0000010394 / II_)
 * y replicación multi-empresa para Planilla y Provisión (CON.DOCUMENTOS_FLUJO).
 */
class ModeloRegistroController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ModeloRegistroTraits;

    private const EMPRESA_COMER = 'IACHEM0000007086';
    private const EMPRESA_INTER = 'IACHEM0000010394';

    /** Pantalla principal de Modelo Registro (Tab 1: Modelo Registro, Tab 2: Planilla y Provisión). */
    public function actionListarModeloRegistro(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Modelo Registro');

        $empresaId   = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $listamodels = $this->mr_listar_modelos_registro($empresaId);

        $opcionAsientoModelo   = DB::table('WEB.opciones')->where('pagina', '=', 'gestion-asiento-modelo')->first();
        $idopcionAsientoModelo = $opcionAsientoModelo
            ? Hashids::encode((int) substr(trim((string) $opcionAsientoModelo->id), -8))
            : '';

        $comboOrigen        = $this->mr_ordenar_combo($this->gn_combo_categoria('OPERACION_ORIGEN', 'SELECCIONE OPCION', ''));
        $comboTipoDocumento = $this->mr_ordenar_combo($this->gn_combo_categoria('TIPO_DOCUMENTO', 'SELECCIONE OPCION', ''));
        $comboTipoOperacion = $this->mr_ordenar_combo($this->gn_combo_categoria('TIPO_FLUJO', 'SELECCIONE OPCION', ''));
        $comboTipoFlujo     = ['' => 'SELECCIONE OPCION'];
        $comboItem          = ['' => 'SELECCIONE OPCION'];
        $comboAsientoModelo = $this->mr_combo_asiento_modelo($empresaId);
        $comboActivo        = ['1' => 'Activo', '0' => 'Inactivo'];

        $estadoRecuperado = null;
        if (Session::has('estado_modelo_registro')) {
            $estadoRecuperado = Session::get('estado_modelo_registro');
            Session::forget('estado_modelo_registro');
        }

        return View::make('pages.modelo_registro.lista', [
            'idopcion'                => $idopcion,
            'idopcion_asiento_modelo' => $idopcionAsientoModelo,
            'estado_recuperado'       => $estadoRecuperado,
            'listamodels'             => $listamodels,
            'combo_origen'            => $comboOrigen,
            'combo_tipo_documento'    => $comboTipoDocumento,
            'combo_tipo_operacion'    => $comboTipoOperacion,
            'combo_tipo_flujo'        => $comboTipoFlujo,
            'combo_item'              => $comboItem,
            'combo_asiento_modelo'    => $comboAsientoModelo,
            'combo_activo'            => $comboActivo,
        ]);
    }

    /** Listado JSON para recargar Tabulator de Modelo Registro. */
    public function actionAjaxListarModeloRegistro(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para ver aquí.'], 403);
        }

        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $buscar    = trim((string) $request->input('buscar', ''));

        return response()->json([
            'success' => true,
            'data'    => $this->mr_listar_modelos_registro($empresaId, $buscar),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Alta o modificación inline de Modelo Registro (+ replicación/sincronización espejo COMER <-> INTER).
     */
    public function actionAgregarModeloRegistro(string $idopcion, Request $request)
    {
        $idModeloRegistro = trim((string) $request->input('id_modelo_registro', ''));
        $permiso          = $idModeloRegistro !== '' ? 'modificar' : 'anadir';

        $validarurl = $this->user_url($idopcion, $permiso);
        if ($validarurl !== 'true') {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'No tiene permisos para realizar esta acción.'], 403)
                : $validarurl;
        }

        if ($request->isMethod('get')) {
            return redirect('/modelo-registro/' . $idopcion);
        }

        $request->validate([
            'cod_origen'         => 'required|string|max:50',
            'cod_tipo_documento' => 'nullable|string|max:50',
            'cod_tipo_operacion' => 'required|string|max:50',
            'cod_tipo_flujo'     => 'required|string|max:50',
            'cod_item'           => 'required|string|max:50',
            'cod_asiento_modelo' => 'nullable|string|max:50',
            'activo'             => 'required|in:0,1',
        ], [
            'cod_origen.required'         => 'Seleccione el origen.',
            'cod_tipo_operacion.required' => 'Seleccione el tipo de operación.',
            'cod_tipo_flujo.required'     => 'Seleccione el tipo de flujo.',
            'cod_item.required'           => 'Seleccione el ítem.',
            'activo.required'             => 'Seleccione el estado.',
        ]);

        $codOrigen        = trim((string) $request->input('cod_origen', ''));
        $codTipoDocumento = trim((string) $request->input('cod_tipo_documento', ''));
        $codTipoOperacion = trim((string) $request->input('cod_tipo_operacion', ''));
        $codTipoFlujo     = trim((string) $request->input('cod_tipo_flujo', ''));
        $codItem          = trim((string) $request->input('cod_item', ''));
        $codAsientoModelo = trim((string) $request->input('cod_asiento_modelo', ''));
        $activo           = (int) $request->input('activo', 1);

        $empresaActualId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $usuarioId       = trim((string) (Session::get('usuario')->id ?? ''));
        $ahora           = Carbon::now()->format('Ymd H:i:s');

        try {
            // 1. Validar duplicados en la empresa actual
            if ($this->mr_existe_duplicado(
                $empresaActualId,
                $codOrigen,
                $codTipoDocumento,
                $codTipoOperacion,
                $codItem,
                $codAsientoModelo,
                $idModeloRegistro
            )) {
                return response()->json([
                    'success' => false,
                    'message' => 'Esta combinación de Origen, Tipo Documento, Tipo Operación, Ítem y Asiento Modelo ya se encuentra registrada en esta empresa.',
                ], 422, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
            }

            $origen  = DB::table('CMP.CATEGORIA')->where('COD_CATEGORIA', '=', $codOrigen)->first();
            $tipoDoc = $codTipoDocumento !== ''
                ? DB::table('CMP.CATEGORIA')->where('COD_CATEGORIA', '=', $codTipoDocumento)->first()
                : null;
            $tipoOp  = DB::table('CMP.CATEGORIA')->where('COD_CATEGORIA', '=', $codTipoOperacion)->first();
            $flujo   = DB::table('CON.FLUJO_CAJA')->where('COD_FLUJO_CAJA', '=', $codTipoFlujo)->first();
            $item    = DB::table('CON.ITEM_MOVIMIENTO')
                ->where('COD_EMPR', '=', $empresaActualId)
                ->where('COD_ITEM_MOVIMIENTO', '=', $codItem)
                ->select('TXT_NOMBRE as TXT_ITEM_MOV', 'COD_ITEM_MOVIMIENTO as COD_ITEM_MOV')
                ->first();
            $asientoModelo = $codAsientoModelo !== ''
                ? DB::table('WEB.asientomodelos')
                    ->where('id', '=', $codAsientoModelo)
                    ->where('empresa_id', '=', $empresaActualId)
                    ->first()
                : null;

            DB::beginTransaction();

            // 2. Guardar o modificar en empresa actual (con anti-IDOR en edición)
            if ($idModeloRegistro !== '') {
                $registro = ModeloRegistro::where('ID', '=', $idModeloRegistro)
                    ->where('COD_EMPRESA', '=', $empresaActualId)
                    ->first();

                if (!$registro) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'El modelo de registro no existe en la empresa activa.',
                    ], 404);
                }
            } else {
                $registro     = new ModeloRegistro();
                $registro->ID = $this->gn_crear_id_maestra('WEB.modeloregistros', 'ID');
            }

            $registro->COD_EMPRESA        = $empresaActualId;
            $registro->COD_ORIGEN         = $codOrigen;
            $registro->TXT_ORIGEN         = $origen ? trim((string) $origen->NOM_CATEGORIA) : '';
            $registro->COD_TIPO_DOCUMENTO = $codTipoDocumento;
            $registro->TXT_TIPO_DOCUMENTO = $tipoDoc ? trim((string) $tipoDoc->NOM_CATEGORIA) : '';
            $registro->COD_TIPO_OPERACION = $codTipoOperacion;
            $registro->TXT_TIPO_OPERACION = $tipoOp ? trim((string) $tipoOp->NOM_CATEGORIA) : '';
            $registro->COD_TIPO_FLUJO     = $codTipoFlujo;
            $registro->TXT_TIPO_FLUJO     = $flujo ? trim((string) $flujo->TXT_NOMBRE) : '';
            $registro->COD_ITEM           = $codItem;
            $registro->TXT_ITEM           = $item ? trim((string) $item->TXT_ITEM_MOV) : '';
            $registro->COD_ASIENTO_MODELO = $codAsientoModelo;
            $registro->TXT_ASIENTO_MODELO = $asientoModelo ? trim((string) $asientoModelo->nombre) : '';
            $registro->COD_ESTADO         = $activo;

            if ($idModeloRegistro === '') {
                $registro->FEC_USUARIO_CREA_AUD = $ahora;
                $registro->COD_USUARIO_CREA_AUD = $usuarioId;
            } else {
                $registro->FEC_USUARIO_MODIF_AUD = $ahora;
                $registro->COD_USUARIO_MODIF_AUD = $usuarioId;
            }
            $registro->save();

            // 3. Replicación / sincronización automática en empresa espejo (COMER <-> INTER)
            $mensajeAdicional = '';
            if (in_array($empresaActualId, [self::EMPRESA_COMER, self::EMPRESA_INTER], true)) {
                $empresaDestinoId     = ($empresaActualId === self::EMPRESA_COMER) ? self::EMPRESA_INTER : self::EMPRESA_COMER;
                $nombreEmpresaDestino = ($empresaDestinoId === self::EMPRESA_INTER) ? 'INDUAMERICA INTERNACIONAL' : 'INDUAMERICA COMERCIAL';

                // Buscar Asiento Modelo equivalente (IS_ <-> II_)
                $codAmDestino = '';
                $txtAmDestino = '';
                $nomDestino   = null;
                if ($asientoModelo) {
                    $nomActual = trim((string) $asientoModelo->nombre);
                    if ($empresaActualId === self::EMPRESA_COMER && str_starts_with($nomActual, 'IS_')) {
                        $nomDestino = 'II_' . substr($nomActual, 3);
                    } elseif ($empresaActualId === self::EMPRESA_INTER && str_starts_with($nomActual, 'II_')) {
                        $nomDestino = 'IS_' . substr($nomActual, 3);
                    } else {
                        $nomDestino = $nomActual;
                    }

                    $amDest = DB::table('WEB.asientomodelos')
                        ->where('empresa_id', '=', $empresaDestinoId)
                        ->where('activo', '=', 1)
                        ->where('nombre', '=', $nomDestino)
                        ->first();

                    if ($amDest) {
                        $codAmDestino = trim((string) $amDest->id);
                        $txtAmDestino = trim((string) $amDest->nombre);
                    }
                }

                // Buscar Flujo de Caja equivalente por nombre
                $codFlujoDestino = '';
                $txtFlujoDestino = '';
                if ($flujo) {
                    $flujoDest = DB::table('CON.FLUJO_CAJA')
                        ->where('COD_EMPR', '=', $empresaDestinoId)
                        ->where('COD_ESTADO', '=', 1)
                        ->where(DB::raw('LTRIM(RTRIM(TXT_NOMBRE))'), '=', trim((string) $flujo->TXT_NOMBRE))
                        ->first();

                    if ($flujoDest) {
                        $codFlujoDestino = trim((string) $flujoDest->COD_FLUJO_CAJA);
                        $txtFlujoDestino = trim((string) $flujoDest->TXT_NOMBRE);
                    }
                }

                // Buscar Ítem de Movimiento equivalente por nombre
                $codItemDestino = '';
                $txtItemDestino = '';
                if ($item) {
                    $itemDest = DB::table('CON.ITEM_MOVIMIENTO')
                        ->where('COD_EMPR', '=', $empresaDestinoId)
                        ->where('COD_ESTADO', '=', 1)
                        ->where(DB::raw('LTRIM(RTRIM(TXT_NOMBRE))'), '=', trim((string) $item->TXT_ITEM_MOV))
                        ->first();

                    if ($itemDest) {
                        $codItemDestino = trim((string) $itemDest->COD_ITEM_MOVIMIENTO);
                        $txtItemDestino = trim((string) $itemDest->TXT_NOMBRE);
                    }
                }

                $faltantes = [];
                if ($codAsientoModelo !== '' && $codAmDestino === '') {
                    $faltantes[] = 'Asiento Modelo (' . ($nomDestino ?? 'No encontrado') . ')';
                }
                if ($codTipoFlujo !== '' && $codFlujoDestino === '') {
                    $faltantes[] = 'Tipo Flujo (' . ($flujo ? trim((string) $flujo->TXT_NOMBRE) : '') . ')';
                }
                if ($codItem !== '' && $codItemDestino === '') {
                    $faltantes[] = 'Ítem (' . ($item ? trim((string) $item->TXT_ITEM_MOV) : '') . ')';
                }

                if (!empty($faltantes)) {
                    $mensajeAdicional = ' [Aviso: No se pudo sincronizar automáticamente en ' . $nombreEmpresaDestino . ' porque no se encontró: ' . implode(', ', $faltantes) . ']';
                } else {
                    if ($idModeloRegistro !== '') {
                        $registroEspejo = ModeloRegistro::where('COD_EMPRESA', '=', $empresaDestinoId)
                            ->where('COD_ORIGEN', '=', $codOrigen)
                            ->where('COD_TIPO_OPERACION', '=', $codTipoOperacion)
                            ->where('COD_ITEM', '=', $codItemDestino)
                            ->where('COD_ASIENTO_MODELO', '=', $codAmDestino)
                            ->first();

                        if (!$registroEspejo && $codItemDestino !== '' && $codAmDestino !== '') {
                            $registroEspejo = ModeloRegistro::where('COD_EMPRESA', '=', $empresaDestinoId)
                                ->where('COD_ITEM', '=', $codItemDestino)
                                ->where('COD_ASIENTO_MODELO', '=', $codAmDestino)
                                ->first();
                        }

                        if ($registroEspejo) {
                            $registroEspejo->COD_ORIGEN            = $codOrigen;
                            $registroEspejo->TXT_ORIGEN            = $origen ? trim((string) $origen->NOM_CATEGORIA) : '';
                            $registroEspejo->COD_TIPO_DOCUMENTO    = $codTipoDocumento;
                            $registroEspejo->TXT_TIPO_DOCUMENTO    = $tipoDoc ? trim((string) $tipoDoc->NOM_CATEGORIA) : '';
                            $registroEspejo->COD_TIPO_OPERACION    = $codTipoOperacion;
                            $registroEspejo->TXT_TIPO_OPERACION    = $tipoOp ? trim((string) $tipoOp->NOM_CATEGORIA) : '';
                            $registroEspejo->COD_TIPO_FLUJO        = $codFlujoDestino;
                            $registroEspejo->TXT_TIPO_FLUJO        = $txtFlujoDestino;
                            $registroEspejo->COD_ITEM              = $codItemDestino;
                            $registroEspejo->TXT_ITEM              = $txtItemDestino;
                            $registroEspejo->COD_ASIENTO_MODELO    = $codAmDestino;
                            $registroEspejo->TXT_ASIENTO_MODELO    = $txtAmDestino;
                            $registroEspejo->COD_ESTADO            = $activo;
                            $registroEspejo->FEC_USUARIO_MODIF_AUD = $ahora;
                            $registroEspejo->COD_USUARIO_MODIF_AUD = $usuarioId;
                            $registroEspejo->save();

                            $mensajeAdicional = ' ¡Sincronizado también en ' . $nombreEmpresaDestino . '!';
                        }
                    } else {
                        $yaExisteDestino = $this->mr_existe_duplicado(
                            $empresaDestinoId,
                            $codOrigen,
                            $codTipoDocumento,
                            $codTipoOperacion,
                            $codItemDestino,
                            $codAmDestino
                        );

                        if ($yaExisteDestino) {
                            $mensajeAdicional = ' (Nota: En ' . $nombreEmpresaDestino . ' ya existía previamente este registro).';
                        } else {
                            $registroDest                       = new ModeloRegistro();
                            $registroDest->ID                   = $this->gn_crear_id_maestra('WEB.modeloregistros', 'ID');
                            $registroDest->COD_EMPRESA          = $empresaDestinoId;
                            $registroDest->COD_ORIGEN           = $codOrigen;
                            $registroDest->TXT_ORIGEN           = $origen ? trim((string) $origen->NOM_CATEGORIA) : '';
                            $registroDest->COD_TIPO_DOCUMENTO   = $codTipoDocumento;
                            $registroDest->TXT_TIPO_DOCUMENTO   = $tipoDoc ? trim((string) $tipoDoc->NOM_CATEGORIA) : '';
                            $registroDest->COD_TIPO_OPERACION   = $codTipoOperacion;
                            $registroDest->TXT_TIPO_OPERACION   = $tipoOp ? trim((string) $tipoOp->NOM_CATEGORIA) : '';
                            $registroDest->COD_TIPO_FLUJO       = $codFlujoDestino;
                            $registroDest->TXT_TIPO_FLUJO       = $txtFlujoDestino;
                            $registroDest->COD_ITEM             = $codItemDestino;
                            $registroDest->TXT_ITEM             = $txtItemDestino;
                            $registroDest->COD_ASIENTO_MODELO   = $codAmDestino;
                            $registroDest->TXT_ASIENTO_MODELO   = $txtAmDestino;
                            $registroDest->COD_ESTADO           = $activo;
                            $registroDest->FEC_USUARIO_CREA_AUD = $ahora;
                            $registroDest->COD_USUARIO_CREA_AUD = $usuarioId;
                            $registroDest->save();

                            $mensajeAdicional = ' ¡Replicado exitosamente en ' . $nombreEmpresaDestino . '!';
                        }
                    }
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => ($idModeloRegistro !== '' ? 'Modelo Registro actualizado con éxito.' : 'Modelo Registro guardado con éxito.') . $mensajeAdicional,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error guardando Modelo Registro', [
                'empresa_id' => $empresaActualId,
                'usuario_id' => $usuarioId,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'No se pudo guardar el Modelo Registro');
        }
    }

    /** Ruta de modificación directa (paridad con meta; redirige a la vista principal). */
    public function actionModificarModeloRegistro(string $idopcion, string $idmodeloregistro, Request $request)
    {
        if ($request->isMethod('get')) {
            return redirect('/modelo-registro/' . $idopcion);
        }

        $idDecoded = $this->user_decodificarmaestra($idmodeloregistro, '1CIX') ?: $idmodeloregistro;
        $request->merge(['id_modelo_registro' => $idDecoded]);
        return $this->actionAgregarModeloRegistro($idopcion, $request);
    }

    /** Combo dependiente: Tipo Flujo filtrado por Tipo Operación. */
    public function actionAjaxFiltroFlujo(Request $request)
    {
        try {
            $empresa = Session::get('empresa');
            if (!$empresa) {
                return response()->json(['success' => false, 'message' => 'Sesión expirada.'], 401);
            }

            $codTipoOperacion = trim((string) $request->input('cod_tipo_operacion', ''));
            $flujos           = $this->mr_flujos_por_operacion(trim((string) $empresa->COD_EMPR), $codTipoOperacion);

            return response()->json([
                'success' => true,
                'flujos'  => $flujos,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error cargando combo de flujos', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al cargar los flujos');
        }
    }

    /** Combo dependiente: Ítem filtrado por Tipo Flujo. */
    public function actionAjaxFiltroItem(Request $request)
    {
        try {
            $empresa = Session::get('empresa');
            if (!$empresa) {
                return response()->json(['success' => false, 'message' => 'Sesión expirada.'], 401);
            }

            $codTipoFlujo = trim((string) $request->input('cod_tipo_flujo', ''));
            $items        = $this->mr_items_por_flujo(trim((string) $empresa->COD_EMPR), $codTipoFlujo);

            return response()->json([
                'success' => true,
                'items'   => $items,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error cargando combo de ítems', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al cargar los ítems');
        }
    }

    /** Alterna estado Activo/Inactivo (+ replicación en empresa espejo COMER <-> INTER). */
    public function actionAjaxEstadoModeloRegistro(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'modificar') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para modificar el estado.'], 403);
        }

        $request->validate([
            'id_modelo_registro' => 'required|string|max:50',
        ]);

        $empresaActualId  = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $usuarioId        = trim((string) (Session::get('usuario')->id ?? ''));
        $idModeloRegistro = trim((string) $request->input('id_modelo_registro', ''));
        $ahora            = Carbon::now()->format('Ymd H:i:s');

        try {
            DB::beginTransaction();

            $registro = ModeloRegistro::where('ID', '=', $idModeloRegistro)
                ->where('COD_EMPRESA', '=', $empresaActualId)
                ->first();

            if (!$registro) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Registro no encontrado en la empresa activa.'], 404);
            }

            $nuevoEstado                     = ((int) $registro->COD_ESTADO === 1) ? 0 : 1;
            $registro->COD_ESTADO            = $nuevoEstado;
            $registro->FEC_USUARIO_MODIF_AUD = $ahora;
            $registro->COD_USUARIO_MODIF_AUD = $usuarioId;
            $registro->save();

            // Replicación de estado en la empresa espejo (COMER <-> INTER)
            if (in_array($empresaActualId, [self::EMPRESA_COMER, self::EMPRESA_INTER], true)) {
                $empresaDestinoId = ($empresaActualId === self::EMPRESA_COMER) ? self::EMPRESA_INTER : self::EMPRESA_COMER;

                $nomActual      = trim((string) ($registro->TXT_ASIENTO_MODELO ?? ''));
                $nomBase        = (str_starts_with($nomActual, 'IS_') || str_starts_with($nomActual, 'II_'))
                    ? substr($nomActual, 3)
                    : $nomActual;
                $prefijoDestino = ($empresaDestinoId === self::EMPRESA_INTER) ? 'II_' : 'IS_';
                $nomDestino     = $prefijoDestino . $nomBase;

                $amDest = DB::table('WEB.asientomodelos')
                    ->where('empresa_id', '=', $empresaDestinoId)
                    ->where('nombre', '=', $nomDestino)
                    ->first();

                $itemDest = DB::table('CON.ITEM_MOVIMIENTO')
                    ->where('COD_EMPR', '=', $empresaDestinoId)
                    ->where(DB::raw('LTRIM(RTRIM(TXT_NOMBRE))'), '=', trim((string) ($registro->TXT_ITEM ?? '')))
                    ->first();

                $queryEspejo = ModeloRegistro::where('COD_EMPRESA', '=', $empresaDestinoId)
                    ->where('COD_ORIGEN', '=', $registro->COD_ORIGEN)
                    ->where('COD_TIPO_OPERACION', '=', $registro->COD_TIPO_OPERACION);

                if (trim((string) ($registro->COD_TIPO_DOCUMENTO ?? '')) !== '') {
                    $queryEspejo->where('COD_TIPO_DOCUMENTO', '=', $registro->COD_TIPO_DOCUMENTO);
                } else {
                    $queryEspejo->where(function ($q) {
                        $q->whereNull('COD_TIPO_DOCUMENTO')->orWhere('COD_TIPO_DOCUMENTO', '=', '');
                    });
                }

                if ($itemDest) {
                    $queryEspejo->where('COD_ITEM', '=', $itemDest->COD_ITEM_MOVIMIENTO);
                }
                if ($amDest) {
                    $queryEspejo->where('COD_ASIENTO_MODELO', '=', $amDest->id);
                }

                $registroEspejo = $queryEspejo->first();

                if (!$registroEspejo && $itemDest && $amDest) {
                    $registroEspejo = ModeloRegistro::where('COD_EMPRESA', '=', $empresaDestinoId)
                        ->where('COD_ITEM', '=', $itemDest->COD_ITEM_MOVIMIENTO)
                        ->where('COD_ASIENTO_MODELO', '=', $amDest->id)
                        ->first();
                }

                if ($registroEspejo) {
                    $registroEspejo->COD_ESTADO            = $nuevoEstado;
                    $registroEspejo->FEC_USUARIO_MODIF_AUD = $ahora;
                    $registroEspejo->COD_USUARIO_MODIF_AUD = $usuarioId;
                    $registroEspejo->save();
                }
            }

            DB::commit();

            return response()->json([
                'success'      => true,
                'nuevo_estado' => $nuevoEstado,
                'estado_texto' => $nuevoEstado === 1 ? 'Activo' : 'Inactivo',
                'message'      => 'Estado actualizado a ' . ($nuevoEstado === 1 ? 'Activo' : 'Inactivo') . '.',
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error cambiando estado de Modelo Registro', [
                'empresa_id' => $empresaActualId,
                'usuario_id' => $usuarioId,
                'id'         => $idModeloRegistro,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'No se pudo cambiar el estado');
        }
    }

    /** Elimina un registro de WEB.modeloregistros (scoped por empresa activa). */
    public function actionEliminarModeloRegistro(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'eliminar') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para eliminar aquí.'], 403);
        }

        $request->validate([
            'id_modelo_registro' => 'required|string|max:50',
        ]);

        $empresaId        = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $usuarioId        = trim((string) (Session::get('usuario')->id ?? ''));
        $idModeloRegistro = trim((string) $request->input('id_modelo_registro', ''));

        try {
            DB::beginTransaction();

            $registro = ModeloRegistro::where('ID', '=', $idModeloRegistro)
                ->where('COD_EMPRESA', '=', $empresaId)
                ->first();

            if (!$registro) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Registro no encontrado en la empresa activa.'], 404);
            }

            $registro->delete();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Modelo de registro eliminado con éxito.',
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error eliminando Modelo Registro', [
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
                'id'         => $idModeloRegistro,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'No se pudo eliminar el registro');
        }
    }

    /** Guarda temporalmente el estado del formulario en sesión antes de ir a crear un Asiento Modelo. */
    public function actionGuardarEstadoModeloRegistro(Request $request)
    {
        $datos = [
            'id_modelo_registro' => (string) $request->input('id_modelo_registro', ''),
            'cod_origen'         => (string) $request->input('cod_origen', ''),
            'cod_tipo_documento' => (string) $request->input('cod_tipo_documento', ''),
            'cod_tipo_operacion' => (string) $request->input('cod_tipo_operacion', ''),
            'cod_tipo_flujo'     => (string) $request->input('cod_tipo_flujo', ''),
            'cod_item'           => (string) $request->input('cod_item', ''),
            'activo'             => (string) $request->input('activo', '1'),
            'idopcion_origen'    => (string) $request->input('idopcion_origen', ''),
        ];
        Session::put('estado_modelo_registro', $datos);

        return response()->json(['success' => true]);
    }

    /** Retorna las cuentas contables configuradas para un Asiento Modelo (preview inline y panel inferior). */
    public function actionAjaxDetalleCuentasAsientoModelo(Request $request)
    {
        $empresaId       = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $asientoModeloId = trim((string) $request->input('asiento_modelo_id', ''));

        $asientoModelo = AsientoModelo::where('id', '=', $asientoModeloId)
            ->where('empresa_id', '=', $empresaId)
            ->first();

        $cuentas = $asientoModelo
            ? $this->mr_detalle_cuentas_asiento_modelo($asientoModeloId)
            : [];

        return response()->json([
            'success'       => true,
            'asientomodelo' => $asientoModelo ? trim((string) $asientoModelo->nombre) : '',
            'cuentas'       => $cuentas,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /** Exportación servidor (paridad de ruta con meta; la UI principal exporta .xlsx real vía Tabulator + ExcelJS). */
    public function actionDescargarExcelModeloRegistro(string $idopcion, Request $request)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        $empresaId   = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $buscar      = trim((string) $request->input('buscar', ''));
        $listamodels = $this->mr_listar_modelos_registro($empresaId, $buscar);

        $html = View::make('pages.modelo_registro.excel', [
            'listamodels' => $listamodels,
            'empresa'     => Session::get('empresa')->NOM_EMPR ?? '',
        ])->render();

        $archivo = 'Reporte_Modelo_Registro_' . date('Ymd_His') . '.xls';

        return response("\xEF\xBB\xBF" . $html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $archivo . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    // =========================================================================
    // TAB 2: PLANILLA Y PROVISIÓN (CON.DOCUMENTOS_FLUJO)
    // =========================================================================

    /** Carga los combos de Flujo, Producto (Servicio) y Tipo de Documento para Planilla y Provisión. */
    public function actionAjaxCombosPlanillaProvision(Request $request)
    {
        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));

        $flujos = DB::table('CON.FLUJO_CAJA')
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1)
            ->where('IND_ACTIVO', '=', 1)
            ->select('COD_FLUJO_CAJA', 'TXT_NOMBRE')
            ->orderBy('TXT_NOMBRE')
            ->get()
            ->map(fn($r) => [
                'COD_FLUJO_CAJA' => trim((string) $r->COD_FLUJO_CAJA),
                'TXT_NOMBRE'     => trim((string) $r->TXT_NOMBRE),
            ]);

        $productos = DB::table('ALM.PRODUCTO')
            ->where('IND_MATERIAL_SERVICIO', '=', 'S')
            ->where('COD_ESTADO', '=', 1)
            ->select('COD_PRODUCTO', 'NOM_PRODUCTO')
            ->orderBy('NOM_PRODUCTO')
            ->get()
            ->map(fn($r) => [
                'COD_PRODUCTO' => trim((string) $r->COD_PRODUCTO),
                'NOM_PRODUCTO' => trim((string) $r->NOM_PRODUCTO),
            ]);

        $tiposDocumento = DB::table('CMP.CATEGORIA')
            ->where('TXT_GRUPO', '=', 'TIPO_DOCUMENTO')
            ->where('COD_ESTADO', '=', 1)
            ->select('COD_CATEGORIA', 'NOM_CATEGORIA')
            ->orderBy('NOM_CATEGORIA')
            ->get()
            ->map(fn($r) => [
                'COD_CATEGORIA' => trim((string) $r->COD_CATEGORIA),
                'NOM_CATEGORIA' => trim((string) $r->NOM_CATEGORIA),
            ]);

        return response()->json([
            'success'         => true,
            'flujos'          => $flujos,
            'productos'       => $productos,
            'tipos_documento' => $tiposDocumento,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /** Carga ítems de CON.FLUJO_CAJA_ITEM_MOV según el flujo seleccionado en Planilla y Provisión. */
    public function actionAjaxItemsPorFlujoPlanilla(Request $request)
    {
        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $codFlujo  = trim((string) $request->input('cod_flujo', ''));

        $query = DB::table('CON.FLUJO_CAJA_ITEM_MOV')
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1);

        if ($codFlujo !== '') {
            $query->where('COD_FLUJO_CAJA', '=', $codFlujo);
        }

        $items = $query->select('COD_FLUJO_CAJA_ITEM_MOV', 'TXT_ITEM_MOV')
            ->orderBy('TXT_ITEM_MOV')
            ->get()
            ->map(fn($r) => [
                'COD_FLUJO_CAJA_ITEM_MOV' => trim((string) $r->COD_FLUJO_CAJA_ITEM_MOV),
                'TXT_ITEM_MOV'            => trim((string) $r->TXT_ITEM_MOV),
            ]);

        return response()->json([
            'success' => true,
            'items'   => $items,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /** Listado JSON de CON.DOCUMENTOS_FLUJO para la empresa actual. */
    public function actionAjaxListarDocumentosFlujo(Request $request)
    {
        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));

        return response()->json([
            'success' => true,
            'data'    => $this->mr_listar_documentos_flujo($empresaId),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /** Guarda un registro en CON.DOCUMENTOS_FLUJO y lo replica a todas las empresas activas del sistema. */
    public function actionAjaxGuardarDocumentoFlujo(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'anadir') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para registrar aquí.'], 403);
        }

        $request->validate([
            'cod_flujo'          => 'required|string|max:50',
            'txt_flujo'          => 'required|string|max:250',
            'cod_item'           => 'required|string|max:50',
            'txt_item'           => 'required|string|max:250',
            'cod_producto'       => 'required|string|max:50',
            'txt_producto'       => 'required|string|max:250',
            'cod_tipo_documento' => 'required|string|max:50',
            'txt_tipo_documento' => 'required|string|max:250',
        ], [
            'cod_flujo.required'          => 'Seleccione el flujo.',
            'cod_item.required'           => 'Seleccione el ítem.',
            'cod_producto.required'       => 'Seleccione el producto (servicio).',
            'cod_tipo_documento.required' => 'Seleccione el tipo de documento.',
        ]);

        $codEmprOrig = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $usuarioObj  = Session::get('usuario');
        $usuario     = mb_substr(trim((string) ($usuarioObj->id ?? $usuarioObj->nombre ?? $usuarioObj->name ?? 'SISTEMA')), 0, 20);

        $codFlujo         = trim((string) $request->input('cod_flujo', ''));
        $txtFlujo         = trim((string) $request->input('txt_flujo', ''));
        $codItem          = trim((string) $request->input('cod_item', ''));
        $txtItem          = trim((string) $request->input('txt_item', ''));
        $codProducto      = trim((string) $request->input('cod_producto', ''));
        $txtProducto      = trim((string) $request->input('txt_producto', ''));
        $codTipoDocumento = trim((string) $request->input('cod_tipo_documento', ''));
        $txtTipoDocumento = trim((string) $request->input('txt_tipo_documento', ''));

        $empresas = $this->mr_empresas_sistema($codEmprOrig);
        $ahora    = Carbon::now()->format('Ymd H:i:s');

        try {
            DB::beginTransaction();

            foreach ($empresas as $emp) {
                $flujoEmp = $codFlujo;
                $itemEmp  = $codItem;

                if ($emp !== $codEmprOrig) {
                    $fDest = DB::table('CON.FLUJO_CAJA')
                        ->where('COD_EMPR', '=', $emp)
                        ->where(DB::raw('LTRIM(RTRIM(TXT_NOMBRE))'), '=', $txtFlujo)
                        ->where('COD_ESTADO', '=', 1)
                        ->value('COD_FLUJO_CAJA');
                    if (!$fDest) {
                        continue;
                    }
                    $flujoEmp = trim((string) $fDest);

                    $iDest = DB::table('CON.FLUJO_CAJA_ITEM_MOV')
                        ->where('COD_EMPR', '=', $emp)
                        ->where('COD_FLUJO_CAJA', '=', $flujoEmp)
                        ->where(DB::raw('LTRIM(RTRIM(TXT_ITEM_MOV))'), '=', $txtItem)
                        ->where('COD_ESTADO', '=', 1)
                        ->value('COD_FLUJO_CAJA_ITEM_MOV');
                    if (!$iDest) {
                        continue;
                    }
                    $itemEmp = trim((string) $iDest);
                }

                $existe = DB::table('CON.DOCUMENTOS_FLUJO')
                    ->where('COD_EMPRESA', '=', $emp)
                    ->where('cod_flujo', '=', $flujoEmp)
                    ->where('cod_item', '=', $itemEmp)
                    ->where('cod_producto', '=', $codProducto)
                    ->where('COD_TIPO_DOCUMENTO', '=', $codTipoDocumento)
                    ->where('estado', '=', 1)
                    ->exists();

                if (!$existe) {
                    DB::table('CON.DOCUMENTOS_FLUJO')->insert([
                        'cod_flujo'            => $flujoEmp,
                        'txt_flujo'            => $txtFlujo,
                        'cod_item'             => $itemEmp,
                        'txt_item'             => $txtItem,
                        'cod_producto'         => $codProducto,
                        'txt_producto'         => $txtProducto,
                        'cod_usuario_crea_aud' => $usuario,
                        'fec_usuario_crea_aud' => $ahora,
                        'estado'               => 1,
                        'COD_TIPO_DOCUMENTO'   => $codTipoDocumento,
                        'TXT_TIPO_DOCUMENTO'   => $txtTipoDocumento,
                        'COD_EMPRESA'          => $emp,
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Registro guardado y replicado en las empresas del sistema.',
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error guardando Documento Flujo (Planilla y Provisión)', [
                'empresa_id' => $codEmprOrig,
                'usuario'    => $usuario,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'No se pudo guardar el registro de Planilla y Provisión');
        }
    }

    /** Edita un registro en CON.DOCUMENTOS_FLUJO y replica la modificación en las demás empresas activas. */
    public function actionAjaxEditarDocumentoFlujo(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'modificar') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para modificar aquí.'], 403);
        }

        $request->validate([
            'id'                 => 'required',
            'cod_flujo'          => 'required|string|max:50',
            'txt_flujo'          => 'required|string|max:250',
            'cod_item'           => 'required|string|max:50',
            'txt_item'           => 'required|string|max:250',
            'cod_producto'       => 'required|string|max:50',
            'txt_producto'       => 'required|string|max:250',
            'cod_tipo_documento' => 'required|string|max:50',
            'txt_tipo_documento' => 'required|string|max:250',
        ]);

        $codEmprOrig = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $usuarioObj  = Session::get('usuario');
        $usuario     = mb_substr(trim((string) ($usuarioObj->id ?? $usuarioObj->nombre ?? $usuarioObj->name ?? 'SISTEMA')), 0, 20);

        $id                   = $request->input('id');
        $codFlujo             = trim((string) $request->input('cod_flujo', ''));
        $txtFlujo             = trim((string) $request->input('txt_flujo', ''));
        $codItem              = trim((string) $request->input('cod_item', ''));
        $txtItem              = trim((string) $request->input('txt_item', ''));
        $codProducto          = trim((string) $request->input('cod_producto', ''));
        $txtProducto          = trim((string) $request->input('txt_producto', ''));
        $codTipoDocumento     = trim((string) $request->input('cod_tipo_documento', ''));
        $txtTipoDocumento     = trim((string) $request->input('txt_tipo_documento', ''));
        $origTxtFlujo         = trim((string) $request->input('orig_txt_flujo', ''));
        $origTxtItem          = trim((string) $request->input('orig_txt_item', ''));
        $origCodProducto      = trim((string) $request->input('orig_cod_producto', ''));
        $origCodTipoDocumento = trim((string) $request->input('orig_cod_tipo_documento', ''));

        $empresas = $this->mr_empresas_sistema($codEmprOrig);
        $ahora    = Carbon::now()->format('Ymd H:i:s');

        try {
            DB::beginTransaction();

            foreach ($empresas as $emp) {
                $flujoEmp = $codFlujo;
                $itemEmp  = $codItem;

                if ($emp !== $codEmprOrig) {
                    $fDest = DB::table('CON.FLUJO_CAJA')
                        ->where('COD_EMPR', '=', $emp)
                        ->where(DB::raw('LTRIM(RTRIM(TXT_NOMBRE))'), '=', $txtFlujo)
                        ->where('COD_ESTADO', '=', 1)
                        ->value('COD_FLUJO_CAJA');
                    if (!$fDest) {
                        continue;
                    }
                    $flujoEmp = trim((string) $fDest);

                    $iDest = DB::table('CON.FLUJO_CAJA_ITEM_MOV')
                        ->where('COD_EMPR', '=', $emp)
                        ->where('COD_FLUJO_CAJA', '=', $flujoEmp)
                        ->where(DB::raw('LTRIM(RTRIM(TXT_ITEM_MOV))'), '=', $txtItem)
                        ->where('COD_ESTADO', '=', 1)
                        ->value('COD_FLUJO_CAJA_ITEM_MOV');
                    if (!$iDest) {
                        continue;
                    }
                    $itemEmp = trim((string) $iDest);
                }

                $query = DB::table('CON.DOCUMENTOS_FLUJO')
                    ->where('COD_EMPRESA', '=', $emp)
                    ->where('estado', '=', 1);

                if ($emp === $codEmprOrig && $id) {
                    $query->where('id', '=', $id);
                } else {
                    $query->where('txt_flujo', '=', $origTxtFlujo)
                        ->where('txt_item', '=', $origTxtItem)
                        ->where('cod_producto', '=', $origCodProducto)
                        ->where('COD_TIPO_DOCUMENTO', '=', $origCodTipoDocumento);
                }

                $query->update([
                    'cod_flujo'             => $flujoEmp,
                    'txt_flujo'             => $txtFlujo,
                    'cod_item'              => $itemEmp,
                    'txt_item'              => $txtItem,
                    'cod_producto'          => $codProducto,
                    'txt_producto'          => $txtProducto,
                    'COD_TIPO_DOCUMENTO'    => $codTipoDocumento,
                    'TXT_TIPO_DOCUMENTO'    => $txtTipoDocumento,
                    'cod_usuario_modif_aud' => $usuario,
                    'fec_usuario_modif_aud' => $ahora,
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Registro actualizado y replicado en las empresas del sistema.',
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error editando Documento Flujo (Planilla y Provisión)', [
                'empresa_id' => $codEmprOrig,
                'usuario'    => $usuario,
                'id'         => $id,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'No se pudo actualizar el registro');
        }
    }

    /** Eliminación lógica (estado=0) en CON.DOCUMENTOS_FLUJO replicada a las empresas activas. */
    public function actionAjaxEliminarDocumentoFlujo(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'eliminar') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para eliminar aquí.'], 403);
        }

        $request->validate([
            'id' => 'required',
        ]);

        $codEmprOrig = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $usuarioObj  = Session::get('usuario');
        $usuario     = mb_substr(trim((string) ($usuarioObj->id ?? $usuarioObj->nombre ?? $usuarioObj->name ?? 'SISTEMA')), 0, 20);

        $id               = $request->input('id');
        $txtFlujo         = trim((string) $request->input('txt_flujo', ''));
        $txtItem          = trim((string) $request->input('txt_item', ''));
        $codProducto      = trim((string) $request->input('cod_producto', ''));
        $codTipoDocumento = trim((string) $request->input('cod_tipo_documento', ''));

        $empresas = $this->mr_empresas_sistema($codEmprOrig);
        $ahora    = Carbon::now()->format('Ymd H:i:s');

        try {
            DB::beginTransaction();

            DB::table('CON.DOCUMENTOS_FLUJO')
                ->where('id', '=', $id)
                ->where('COD_EMPRESA', '=', $codEmprOrig)
                ->update([
                    'estado'                => 0,
                    'cod_usuario_modif_aud' => $usuario,
                    'fec_usuario_modif_aud' => $ahora,
                ]);

            foreach ($empresas as $emp) {
                if ($emp === $codEmprOrig) {
                    continue;
                }
                DB::table('CON.DOCUMENTOS_FLUJO')
                    ->where('COD_EMPRESA', '=', $emp)
                    ->where('txt_flujo', '=', $txtFlujo)
                    ->where('txt_item', '=', $txtItem)
                    ->where('cod_producto', '=', $codProducto)
                    ->where('COD_TIPO_DOCUMENTO', '=', $codTipoDocumento)
                    ->where('estado', '=', 1)
                    ->update([
                        'estado'                => 0,
                        'cod_usuario_modif_aud' => $usuario,
                        'fec_usuario_modif_aud' => $ahora,
                    ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Registro eliminado en las empresas del sistema.',
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error eliminando Documento Flujo (Planilla y Provisión)', [
                'empresa_id' => $codEmprOrig,
                'usuario'    => $usuario,
                'id'         => $id,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'No se pudo eliminar el registro');
        }
    }
}
