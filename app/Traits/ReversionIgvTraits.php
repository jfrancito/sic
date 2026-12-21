<?php

namespace App\Traits;

use App\Models\Asiento;
use App\Models\AsientoMovimiento;
use App\Models\ConPeriodo;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Lógica y consultas exclusivas de Gestión Reversión IGV (gestion-reversion-igv).
 * SPs: WEB.OBTENER_COMPRAS_REVERSION, WEB.APLICAR_REVERSION_COMPRA_IGV, WEB.ANULAR_ASIENTO.
 * Prefijo de métodos: ri_
 */
trait ReversionIgvTraits
{
    /** Años disponibles en cuentas contables para la empresa. */
    public function ri_array_anios(string $empresaId): array
    {
        $anios = DB::table('WEB.cuentacontables')
            ->where('empresa_id', '=', $empresaId)
            ->where('activo', '=', 1)
            ->select('anio')
            ->distinct()
            ->orderByDesc('anio')
            ->pluck('anio', 'anio')
            ->toArray();

        return $anios;
    }

    /** Combo de periodos por año y empresa. */
    public function ri_combo_periodos(int $anio, string $empresaId): array
    {
        $lista = ConPeriodo::where('COD_ESTADO', '=', 1)
            ->where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresaId)
            ->orderBy('COD_MES', 'asc')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->toArray();

        $out = ['' => 'SELECCIONE OPCION'];
        foreach ($lista as $k => $v) {
            $out[trim((string) $k)] = trim((string) $v);
        }
        return $out;
    }

    /** Ejecuta WEB.OBTENER_COMPRAS_REVERSION y formatea para Tabulator. */
    public function ri_obtener_compras_igv(string $empresaId, string $tipoAsiento, string $periodoId): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.OBTENER_COMPRAS_REVERSION @COD_TIPO_ASIENTO = ?, @COD_EMPR = ?, @COD_PERIODO = ?'
        );
        $stmt->bindValue(1, $tipoAsiento, PDO::PARAM_STR);
        $stmt->bindValue(2, $empresaId, PDO::PARAM_STR);
        $stmt->bindValue(3, $periodoId, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $out  = [];
        foreach ($rows as $idx => $r) {
            $out[] = [
                'item'                        => $idx + 1,
                'COD_ASIENTO'                 => trim((string) ($r['COD_ASIENTO'] ?? '')),
                'COD_ASIENTO_REVERSION'       => trim((string) ($r['COD_ASIENTO_REVERSION'] ?? '')),
                'FEC_ASIENTO'                 => trim((string) ($r['FEC_ASIENTO'] ?? '')),
                'TXT_CATEGORIA_TIPO_DOCUMENTO'=> trim((string) ($r['TXT_CATEGORIA_TIPO_DOCUMENTO'] ?? '')),
                'NRO_DOCUMENTO'               => trim((string) ($r['NRO_SERIE'] ?? '')) . ' - ' . trim((string) ($r['NRO_DOC'] ?? '')),
                'TXT_EMPR_CLI'                => trim((string) ($r['TXT_EMPR_CLI'] ?? '')),
                'TXT_GLOSA'                   => trim((string) ($r['TXT_GLOSA'] ?? '')),
                'TXT_CATEGORIA_MONEDA'        => trim((string) ($r['TXT_CATEGORIA_MONEDA'] ?? '')),
                'TOTAL_IGV'                   => round((float) ($r['TOTAL_IGV'] ?? 0), 2),
                'ESTADO_REVERSION'            => trim((string) ($r['ESTADO_REVERSION'] ?? '')),
            ];
        }
        return $out;
    }

    /** Aplica la reversión de IGV vía SP WEB.APLICAR_REVERSION_COMPRA_IGV. */
    public function ri_revertir_igv_compra(string $codAsiento): bool
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[APLICAR_REVERSION_COMPRA_IGV] @cod_asiento = ?'
        );
        $stmt->bindValue(1, $codAsiento, PDO::PARAM_STR);
        $stmt->execute();
        return true;
    }

    /** Anula la reversión de IGV vía SP WEB.ANULAR_ASIENTO (@tipo_anulacion = 'REV_IGV'). */
    public function ri_anular_reversion(string $codAsiento): bool
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[ANULAR_ASIENTO] @cod_asiento = ?, @tipo_anulacion = ?'
        );
        $stmt->bindValue(1, $codAsiento, PDO::PARAM_STR);
        $stmt->bindValue(2, 'REV_IGV', PDO::PARAM_STR);
        $stmt->execute();
        return true;
    }

    /** Detalle de asiento y movimientos para el modal de inspección. */
    public function ri_detalle_asiento(string $codAsiento, string $empresaId): array
    {
        $asiento = Asiento::where('COD_ASIENTO', '=', $codAsiento)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();

        if (!$asiento) {
            return ['asiento' => null, 'movimientos' => []];
        }

        $movs = AsientoMovimiento::where('COD_ASIENTO', '=', $codAsiento)
            ->where('COD_ESTADO', '=', 1)
            ->orderByRaw('CAST(NRO_LINEA AS INT) ASC')
            ->get()
            ->map(fn($m) => [
                'nro_linea'    => (int) $m->NRO_LINEA,
                'cuenta'       => trim((string) ($m->TXT_CUENTA_CONTABLE ?? '')),
                'glosa'        => trim((string) ($m->TXT_GLOSA ?? '')),
                'debe_mn'      => round((float) ($m->CAN_DEBE_MN ?? 0), 2),
                'haber_mn'     => round((float) ($m->CAN_HABER_MN ?? 0), 2),
                'debe_me'      => round((float) ($m->CAN_DEBE_ME ?? 0), 2),
                'haber_me'     => round((float) ($m->CAN_HABER_ME ?? 0), 2),
            ])
            ->toArray();

        return [
            'asiento' => [
                'cod_asiento' => trim((string) $asiento->COD_ASIENTO),
                'nro_asiento' => trim((string) ($asiento->NRO_ASIENTO ?? '')),
                'fec_asiento' => !empty($asiento->FEC_ASIENTO) ? date('d/m/Y', strtotime((string) $asiento->FEC_ASIENTO)) : '',
                'glosa'       => trim((string) ($asiento->TXT_GLOSA ?? '')),
                'moneda'      => trim((string) ($asiento->TXT_CATEGORIA_MONEDA ?? '')),
                'tipo_cambio' => (float) ($asiento->CAN_TIPO_CAMBIO ?? 0),
                'documento'   => trim((string) ($asiento->NRO_SERIE ?? '')) . ' - ' . trim((string) ($asiento->NRO_DOC ?? '')),
                'proveedor'   => trim((string) ($asiento->TXT_EMPR_CLI ?? '')),
            ],
            'movimientos' => $movs,
        ];
    }
}
