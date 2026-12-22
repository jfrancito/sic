<?php

namespace App\Traits;

use App\Models\AsientoModeloDetalle;
use App\Models\ModeloRegistro;
use Illuminate\Support\Facades\DB;

/**
 * Lógica y consultas exclusivas de la opción Modelo Registro (modelo-registro).
 * Incluye gestión de WEB.modeloregistros y Planilla y Provisión (CON.DOCUMENTOS_FLUJO).
 * Prefijo de métodos: mr_
 */
trait ModeloRegistroTraits
{
    /**
     * Ordena alfabéticamente un combo preservando la primera opción vacía.
     */
    public function mr_ordenar_combo(array $combo): array
    {
        if (count($combo) <= 1) {
            return $combo;
        }
        $primero = array_slice($combo, 0, 1, true);
        $resto   = array_slice($combo, 1, null, true);
        asort($resto);
        return $primero + $resto;
    }

    /**
     * Combo de asientos modelo activos para la empresa actual.
     */
    public function mr_combo_asiento_modelo(string $empresaId): array
    {
        $lista = DB::table('WEB.asientomodelos')
            ->where('empresa_id', '=', $empresaId)
            ->where('activo', '=', 1)
            ->orderBy('nombre', 'asc')
            ->pluck('nombre', 'id')
            ->toArray();

        $limpio = [];
        foreach ($lista as $k => $v) {
            $limpio[trim((string) $k)] = trim((string) $v);
        }

        return ['' => 'SELECCIONE OPCION'] + $limpio;
    }

    /**
     * Listado de modelos de registro formateados para Tabulator y Excel.
     * Incluye cuentas_resumen (D/H) para exportación Excel.
     */
    public function mr_listar_modelos_registro(string $empresaId, string $buscar = ''): array
    {
        $query = ModeloRegistro::where('COD_EMPRESA', '=', $empresaId);

        $buscar = trim($buscar);
        if ($buscar !== '') {
            $query->where(function ($q) use ($buscar) {
                $q->where('TXT_ORIGEN', 'LIKE', '%' . $buscar . '%')
                    ->orWhere('TXT_TIPO_DOCUMENTO', 'LIKE', '%' . $buscar . '%')
                    ->orWhere('TXT_TIPO_OPERACION', 'LIKE', '%' . $buscar . '%')
                    ->orWhere('TXT_TIPO_FLUJO', 'LIKE', '%' . $buscar . '%')
                    ->orWhere('TXT_ITEM', 'LIKE', '%' . $buscar . '%')
                    ->orWhere('TXT_ASIENTO_MODELO', 'LIKE', '%' . $buscar . '%');
            });
        }

        $registros = $query->get();

        // Precargar cuentas configuradas por asiento modelo (para resumen en Excel)
        $asientoIds = $registros->pluck('COD_ASIENTO_MODELO')
            ->map(fn($v) => trim((string) $v))
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $detallesPorAsiento = [];
        if (!empty($asientoIds)) {
            $detalles = AsientoModeloDetalle::whereIn('asiento_modelo_id', $asientoIds)
                ->where('activo', '=', 1)
                ->with('cuentacontable')
                ->orderBy('orden', 'asc')
                ->get()
                ->groupBy(fn($d) => trim((string) $d->asiento_modelo_id));

            foreach ($detalles as $amId => $listaDet) {
                $partes = [];
                foreach ($listaDet as $det) {
                    $nro  = $det->cuentacontable ? trim((string) $det->cuentacontable->nro_cuenta) : '';
                    $tipo = ($det->partida_id === 'COP0000000000001')
                        ? 'D'
                        : (($det->partida_id === 'COP0000000000002') ? 'H' : '');
                    if ($nro !== '') {
                        $partes[] = $nro . ($tipo !== '' ? ' (' . $tipo . ')' : '');
                    }
                }
                $detallesPorAsiento[$amId] = !empty($partes) ? implode(' | ', $partes) : '-';
            }
        }

        $resultado = [];
        foreach ($registros as $idx => $item) {
            $amId    = trim((string) ($item->COD_ASIENTO_MODELO ?? ''));
            $estado  = (int) ($item->COD_ESTADO ?? 0);
            $resultado[] = [
                'item'               => $idx + 1,
                'id'                 => trim((string) $item->ID),
                'cod_origen'         => trim((string) ($item->COD_ORIGEN ?? '')),
                'txt_origen'         => trim((string) ($item->TXT_ORIGEN ?? '')),
                'cod_tipo_documento' => trim((string) ($item->COD_TIPO_DOCUMENTO ?? '')),
                'txt_tipo_documento' => trim((string) ($item->TXT_TIPO_DOCUMENTO ?? '')),
                'cod_tipo_operacion' => trim((string) ($item->COD_TIPO_OPERACION ?? '')),
                'txt_tipo_operacion' => trim((string) ($item->TXT_TIPO_OPERACION ?? '')),
                'cod_tipo_flujo'     => trim((string) ($item->COD_TIPO_FLUJO ?? '')),
                'txt_tipo_flujo'     => trim((string) ($item->TXT_TIPO_FLUJO ?? '')),
                'cod_item'           => trim((string) ($item->COD_ITEM ?? '')),
                'txt_item'           => trim((string) ($item->TXT_ITEM ?? '')),
                'cod_asiento_modelo' => $amId,
                'txt_asiento_modelo' => trim((string) ($item->TXT_ASIENTO_MODELO ?? '')),
                'cuentas_resumen'    => $detallesPorAsiento[$amId] ?? '-',
                'cod_estado'         => $estado,
                'estado_texto'       => $estado === 1 ? 'Activo' : 'Inactivo',
            ];
        }

        return $resultado;
    }

    /**
     * Flujos de caja activos para una empresa (opcionalmente filtrados por tipo operación).
     */
    public function mr_flujos_por_operacion(string $empresaId, string $codTipoOperacion = ''): array
    {
        $flujos = DB::table('CON.FLUJO_CAJA')
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1)
            ->where('IND_ACTIVO', '=', 1)
            ->when($codTipoOperacion !== '', function ($q) use ($codTipoOperacion) {
                return $q->where('COD_TIPO_FLUJO', '=', $codTipoOperacion);
            })
            ->select('COD_FLUJO_CAJA', 'TXT_NOMBRE', 'IND_INGRESO_EGRESO')
            ->distinct()
            ->orderBy('TXT_NOMBRE', 'asc')
            ->get();

        $out = [];
        foreach ($flujos as $fl) {
            $ie  = trim((string) $fl->IND_INGRESO_EGRESO);
            $ini = $ie === '1' ? '(I)' : ($ie === '-1' ? '(E)' : '(' . $ie . ')');
            $out[] = [
                'COD_FLUJO_CAJA'      => trim((string) $fl->COD_FLUJO_CAJA),
                'TXT_NOMBRE_COMPLETO' => trim((string) $fl->TXT_NOMBRE) . ' ' . $ini,
            ];
        }
        return $out;
    }

    /**
     * Ítems de movimiento activos asociados a un flujo de caja.
     */
    public function mr_items_por_flujo(string $empresaId, string $codTipoFlujo): array
    {
        if ($codTipoFlujo === '') {
            return [];
        }

        $items = DB::table('CON.FLUJO_CAJA_ITEM_MOV as FI')
            ->join('CON.ITEM_MOVIMIENTO as I', 'FI.COD_ITEM_MOV', '=', 'I.COD_ITEM_MOVIMIENTO')
            ->where('FI.COD_EMPR', '=', $empresaId)
            ->where('FI.COD_FLUJO_CAJA', '=', $codTipoFlujo)
            ->where('FI.COD_ESTADO', '=', 1)
            ->where('I.COD_ESTADO', '=', 1)
            ->select('I.COD_ITEM_MOVIMIENTO as COD_ITEM_MOV', 'I.TXT_NOMBRE as TXT_ITEM_MOV')
            ->distinct()
            ->orderBy('I.TXT_NOMBRE', 'asc')
            ->get();

        $out = [];
        foreach ($items as $it) {
            $out[] = [
                'COD_ITEM_MOV' => trim((string) $it->COD_ITEM_MOV),
                'TXT_ITEM_MOV' => trim((string) $it->TXT_ITEM_MOV),
            ];
        }
        return $out;
    }

    /**
     * Verifica si ya existe la combinación en la empresa indicada.
     */
    public function mr_existe_duplicado(
        string $empresaId,
        string $codOrigen,
        string $codTipoDocumento,
        string $codTipoOperacion,
        string $codItem,
        string $codAsientoModelo,
        string $excluirId = ''
    ): bool {
        $q = ModeloRegistro::where('COD_EMPRESA', '=', $empresaId)
            ->where('COD_ORIGEN', '=', $codOrigen)
            ->where('COD_TIPO_OPERACION', '=', $codTipoOperacion);

        if ($codTipoDocumento !== '') {
            $q->where('COD_TIPO_DOCUMENTO', '=', $codTipoDocumento);
        } else {
            $q->where(function ($sub) {
                $sub->whereNull('COD_TIPO_DOCUMENTO')->orWhere('COD_TIPO_DOCUMENTO', '=', '');
            });
        }

        if ($codItem !== '') {
            $q->where('COD_ITEM', '=', $codItem);
        } else {
            $q->where(function ($sub) {
                $sub->whereNull('COD_ITEM')->orWhere('COD_ITEM', '=', '');
            });
        }

        if ($codAsientoModelo !== '') {
            $q->where('COD_ASIENTO_MODELO', '=', $codAsientoModelo);
        } else {
            $q->where(function ($sub) {
                $sub->whereNull('COD_ASIENTO_MODELO')->orWhere('COD_ASIENTO_MODELO', '=', '');
            });
        }

        if ($excluirId !== '') {
            $q->where('ID', '<>', $excluirId);
        }

        return $q->exists();
    }

    /**
     * Detalle de cuentas contables activas de un Asiento Modelo.
     */
    public function mr_detalle_cuentas_asiento_modelo(string $asientoModeloId): array
    {
        if ($asientoModeloId === '') {
            return [];
        }

        $detalles = AsientoModeloDetalle::where('asiento_modelo_id', '=', $asientoModeloId)
            ->where('activo', '=', 1)
            ->orderBy('orden', 'asc')
            ->with('cuentacontable')
            ->get();

        $cuentas = [];
        foreach ($detalles as $item) {
            $nro     = $item->cuentacontable ? trim((string) $item->cuentacontable->nro_cuenta) : '';
            $nombre  = $item->cuentacontable ? trim((string) $item->cuentacontable->nombre) : '';
            $partida = ($item->partida_id === 'COP0000000000001')
                ? 'DEBE'
                : (($item->partida_id === 'COP0000000000002') ? 'HABER' : 'OTRO');

            $cuentas[] = [
                'orden'      => (int) $item->orden,
                'nro_cuenta' => $nro !== '' ? $nro : 'S/N',
                'nombre'     => $nombre !== '' ? $nombre : 'Sin nombre',
                'partida'    => $partida,
                'debe'       => $partida === 'DEBE' ? $nro : '',
                'haber'      => $partida === 'HABER' ? $nro : '',
            ];
        }

        return $cuentas;
    }

    /**
     * Empresas activas del sistema para replicación de CON.DOCUMENTOS_FLUJO.
     */
    public function mr_empresas_sistema(string $empresaActualId): array
    {
        $empresas = DB::table('STD.EMPRESA')
            ->where('COD_ESTADO', '=', 1)
            ->where('IND_SISTEMA', '=', 1)
            ->pluck('COD_EMPR')
            ->map(fn($v) => trim((string) $v))
            ->toArray();

        if (!in_array($empresaActualId, $empresas, true)) {
            $empresas[] = $empresaActualId;
        }

        return $empresas;
    }

    /**
     * Listado de documentos de flujo (Planilla y Provisión) para la empresa actual.
     */
    public function mr_listar_documentos_flujo(string $empresaId): array
    {
        $rows = DB::table('CON.DOCUMENTOS_FLUJO')
            ->where('COD_EMPRESA', '=', $empresaId)
            ->where('estado', '=', 1)
            ->orderBy('id', 'desc')
            ->get();

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id'                   => $r->id,
                'cod_flujo'            => trim((string) ($r->cod_flujo ?? '')),
                'txt_flujo'            => trim((string) ($r->txt_flujo ?? '')),
                'cod_item'             => trim((string) ($r->cod_item ?? '')),
                'txt_item'             => trim((string) ($r->txt_item ?? '')),
                'cod_producto'         => trim((string) ($r->cod_producto ?? '')),
                'txt_producto'         => trim((string) ($r->txt_producto ?? '')),
                'COD_TIPO_DOCUMENTO'   => trim((string) ($r->COD_TIPO_DOCUMENTO ?? '')),
                'TXT_TIPO_DOCUMENTO'   => trim((string) ($r->TXT_TIPO_DOCUMENTO ?? '')),
                'cod_usuario_crea_aud' => trim((string) ($r->cod_usuario_crea_aud ?? '')),
                'fec_usuario_crea_aud' => trim((string) ($r->fec_usuario_crea_aud ?? '')),
            ];
        }

        return $out;
    }
}
