<?php

namespace App\Traits;

use App\Models\CajaBanco;
use Illuminate\Support\Facades\DB;

/**
 * Consultas y lógica de negocio para la opción Asociar Banco y Caja.
 */
trait AsociarBancoCajaTraits
{
    /**
     * Retorna el listado de cajas y bancos activos de la empresa con su cuenta contable asociada.
     */
    public function abc_lista_banco_caja(string $empresaId): array
    {
        $registros = CajaBanco::with('cuentacontable')
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1)
            ->get();

        return $registros->map(function (CajaBanco $item) {
            $bancoNombre = ((string) $item->IND_CAJA === '1')
                ? trim((string) $item->TXT_CAJA_BANCO)
                : trim((string) $item->TXT_BANCO);

            $cuentaAsociada = '';
            if (!empty($item->TXT_TIPO_REFERENCIA) && $item->cuentacontable) {
                $cuentaAsociada = trim((string) $item->cuentacontable->nro_cuenta) . ' - ' . trim((string) $item->cuentacontable->nombre);
            }

            return [
                'COD_CAJA_BANCO'      => trim((string) $item->COD_CAJA_BANCO),
                'BANCO'               => $bancoNombre,
                'TXT_NRO_CCI'         => trim((string) $item->TXT_NRO_CCI),
                'IND_CAJA'            => $item->IND_CAJA,
                'IND_BANCO'           => $item->IND_BANCO,
                'TXT_TIPO_REFERENCIA' => trim((string) $item->TXT_TIPO_REFERENCIA),
                'CUENTA_ASOCIADA'     => $cuentaAsociada,
            ];
        })->values()->toArray();
    }

    /**
     * Genera el combo de cuentas contables nivel 6 del año actual y empresa activa.
     */
    public function abc_combo_cuenta_contable(string $empresaId, string $anio): array
    {
        $cuentas = DB::table('WEB.cuentacontables')
            ->where('activo', '=', 1)
            ->where('nivel', '=', 6)
            ->where('empresa_id', '=', $empresaId)
            ->where('anio', '=', $anio)
            ->orderBy('nro_cuenta', 'asc')
            ->select(DB::raw("(nro_cuenta + ' - ' + nombre) as nro_cuenta, id"))
            ->pluck('nro_cuenta', 'id')
            ->toArray();

        return ['' => 'Seleccione una cuenta'] + $cuentas;
    }
}
