<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * Lógica y consultas exclusivas de Registro de Flujo Caja e Ítem Movimiento (registro-flujo-item).
 * SPs: CON.FLUJO_CAJA_LISTAR, CON.FLUJO_CAJA_IUD, CON.FLUJO_CAJA_ITEM_MOV_LISTAR,
 *      CON.FLUJO_CAJA_ITEM_MOV_IUD, CON.ITEM_MOVIMIENTO_LISTAR, CON.ITEM_MOVIMIENTO_IUD,
 *      CON.ITEM_MOV_CTA_CTBLE_LISTAR, CON.ITEM_MOV_CTA_CTBLE_IUD.
 * Prefijo de métodos: fci_
 */
trait FlujoCajaItemTraits
{
    /** Combo de empresas activas del sistema (STD.EMPRESA). */
    public function fci_combo_empresas(): array
    {
        $rows = DB::table('STD.EMPRESA')
            ->where('COD_ESTADO', '=', 1)
            ->where('IND_SISTEMA', '=', 1)
            ->select('COD_EMPR', 'NOM_EMPR')
            ->orderBy('NOM_EMPR', 'asc')
            ->get();

        $combo = [];
        foreach ($rows as $r) {
            $combo[trim((string) $r->COD_EMPR)] = trim((string) $r->NOM_EMPR);
        }
        return $combo;
    }

    /** Lista de códigos de empresas activas para replicación. */
    public function fci_empresas_activas(string $empresaBase = ''): array
    {
        $empresas = DB::table('STD.EMPRESA')
            ->where('COD_ESTADO', '=', 1)
            ->where('IND_SISTEMA', '=', 1)
            ->pluck('COD_EMPR')
            ->map(fn($v) => trim((string) $v))
            ->toArray();

        if ($empresaBase !== '' && !in_array($empresaBase, $empresas, true)) {
            $empresas[] = $empresaBase;
        }

        return $empresas;
    }

    /** Código de centro de sesión (fallback CEN0000000000001). */
    public function fci_cod_centro(): string
    {
        $centro = '';
        if (Session::has('centro')) {
            $centro = (string) (Session::get('centro')->COD_CENTRO ?? '');
        } elseif (Session::has('centros')) {
            $centro = (string) (Session::get('centros')->COD_CENTRO ?? '');
        }

        return trim($centro) !== '' ? trim($centro) : 'CEN0000000000001';
    }

    /** Usuario actual de sesión para auditoría en SPs. */
    public function fci_cod_usuario(): string
    {
        if (Session::has('usuario')) {
            $u = Session::get('usuario');
            return trim((string) ($u->nombre ?? $u->name ?? $u->usuario ?? $u->id ?? 'SISTEMA'));
        }
        return 'SISTEMA';
    }

    /** Listado de Flujo Caja vía SP CON.FLUJO_CAJA_LISTAR normalizado para Tabulator. */
    public function fci_listar_flujo_caja(string $codEmpr): array
    {
        $lista = DB::select(
            'EXEC CON.FLUJO_CAJA_LISTAR ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?',
            ['GEN', '', $codEmpr, '', '', '', 0, '', '', '', 1, '', -1]
        );

        $out = [];
        foreach ($lista as $row) {
            $mov    = (int) ($row->IND_INGRESO_EGRESO ?? 1);
            $activo = (int) ($row->IND_ACTIVO ?? 0);

            $out[] = [
                'COD_FLUJO_CAJA'       => trim((string) ($row->COD_FLUJO_CAJA ?? '')),
                'COD_EMPR'             => trim((string) ($row->COD_EMPR ?? $codEmpr)),
                'TXT_CODIGO'           => trim((string) ($row->TXT_CODIGO ?? '')),
                'TXT_NOMBRE'           => trim((string) ($row->TXT_NOMBRE ?? '')),
                'TXT_GLOSA'            => trim((string) ($row->TXT_GLOSA ?? '')),
                'COD_TIPO_FLUJO'       => trim((string) ($row->COD_TIPO_FLUJO ?? '')),
                'IND_INGRESO_EGRESO'   => $mov,
                'movimiento_texto'     => $mov === 1 ? 'Ingreso (1)' : 'Salida (-1)',
                'COD_USUARIO_CREA_AUD' => trim((string) ($row->COD_USUARIO_CREA_AUD ?? '')),
                'FEC_USUARIO_CREA_AUD' => trim((string) ($row->FEC_USUARIO_CREA_AUD ?? '')),
                'IND_ACTIVO'           => $activo,
                'COD_ESTADO'           => (int) ($row->COD_ESTADO ?? 1),
                'estado_texto'         => $activo === 1 ? 'Activo' : 'Inactivo',
            ];
        }

        return $out;
    }

    /** Listado de Ítem Movimiento vía SP CON.ITEM_MOVIMIENTO_LISTAR normalizado para Tabulator. */
    public function fci_listar_item_movimiento(string $codEmpr, bool $soloActivos = false): array
    {
        $lista = DB::select(
            'EXEC CON.ITEM_MOVIMIENTO_LISTAR ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?',
            ['GEN', '', $codEmpr, '', '', '', 0, '', '', '', '', '', 1, $soloActivos ? 1 : -1]
        );

        $out = [];
        foreach ($lista as $row) {
            $mov    = (int) ($row->IND_INGRESO_EGRESO ?? 1);
            $activo = (int) ($row->IND_ACTIVO ?? 0);

            $out[] = [
                'COD_ITEM_MOVIMIENTO'  => trim((string) ($row->COD_ITEM_MOVIMIENTO ?? '')),
                'COD_EMPR'             => trim((string) ($row->COD_EMPR ?? $codEmpr)),
                'TXT_CODIGO'           => trim((string) ($row->TXT_CODIGO ?? '')),
                'TXT_NOMBRE'           => trim((string) ($row->TXT_NOMBRE ?? '')),
                'COD_TIPO_ITEM_MOV'    => trim((string) ($row->COD_TIPO_ITEM_MOV ?? '')),
                'TXT_TIPO_ITEM_MOV'    => trim((string) ($row->TXT_TIPO_ITEM_MOV ?? '')),
                'TXT_GLOSA'            => trim((string) ($row->TXT_GLOSA ?? '')),
                'IND_INGRESO_EGRESO'   => $mov,
                'movimiento_texto'     => $mov === 1 ? 'Ingreso (1)' : 'Salida (-1)',
                'COD_USUARIO_CREA_AUD' => trim((string) ($row->COD_USUARIO_CREA_AUD ?? '')),
                'FEC_USUARIO_CREA_AUD' => trim((string) ($row->FEC_USUARIO_CREA_AUD ?? '')),
                'IND_ACTIVO'           => $activo,
                'COD_ESTADO'           => (int) ($row->COD_ESTADO ?? 1),
                'estado_texto'         => $activo === 1 ? 'Activo' : 'Inactivo',
            ];
        }

        return $out;
    }
}
