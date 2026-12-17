<?php

namespace App\Traits;

use App\Models\PlanContable;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Lógica de datos exclusiva de la opción "Plan Contable".
 * (Migrado de PlanContableTraits de meta; solo lo que usa esta opción.)
 */
trait PlanContableTraits
{
    /** Lista de cuentas con los nombres de sus categorías. */
    private function pc_lista_cuentas_contable($empresa_id, $anio)
    {
        return PlanContable::leftJoin('CMP.CATEGORIA as clase', 'clase.COD_CATEGORIA', '=', 'WEB.cuentacontables.clase_categoria_id')
            ->leftJoin('CMP.CATEGORIA as tiposaldo', 'tiposaldo.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_saldo_categoria_id')
            ->leftJoin('CMP.CATEGORIA as tipocuenta', 'tipocuenta.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_categoria_id')
            ->leftJoin('CMP.CATEGORIA as tipobalance', 'tipobalance.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_balance_id')
            ->leftJoin('CMP.CATEGORIA as tipofuncion', 'tipofuncion.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_funcion_id')
            ->leftJoin('CMP.CATEGORIA as tiponaturaleza', 'tiponaturaleza.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_naturaleza_id')
            ->leftJoin('CMP.CATEGORIA as tipoflujo', 'tipoflujo.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_flujo_efectivo_id')
            ->where('WEB.cuentacontables.empresa_id', '=', $empresa_id)
            ->where('WEB.cuentacontables.anio', '=', $anio)
            ->where('WEB.cuentacontables.activo', '=', 1)
            ->select(
                'WEB.cuentacontables.*',
                'clase.NOM_CATEGORIA as nclase',
                'tiposaldo.NOM_CATEGORIA as ntiposaldo',
                'tipocuenta.NOM_CATEGORIA as ntipocuenta',
                'tipobalance.NOM_CATEGORIA as ntipobalance',
                'tipofuncion.NOM_CATEGORIA as ntipofuncion',
                'tiponaturaleza.NOM_CATEGORIA as ntiponaturaleza',
                'tipoflujo.NOM_CATEGORIA as ntipoflujo'
            )
            ->orderBy('WEB.cuentacontables.orden', 'asc')
            ->get();
    }

    /** Años con plan contable para la empresa [anio => anio]. */
    private function pc_array_anio_cuentas_contable($empresa_id): array
    {
        return PlanContable::where('empresa_id', '=', $empresa_id)
            ->where('activo', '=', 1)
            ->groupBy('anio')
            ->orderBy('anio', 'desc')
            ->pluck('anio', 'anio')
            ->toArray();
    }

    /** [id => "nro - nombre"] de las cuentas de un nivel. */
    private function pc_array_nro_cuentas_nombre_xnivel($empresa_id, $nivel, $anio): array
    {
        return PlanContable::where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->where('nivel', '=', $nivel)
            ->where('activo', '=', 1)
            ->orderBy('id', 'asc')
            ->select(DB::raw("nro_cuenta + ' - ' + nombre as nro_cuenta_nombre, id"))
            ->pluck('nro_cuenta_nombre', 'id')
            ->toArray();
    }

    /** [nro_cuenta => "nro nombre"] de todas las cuentas activas del año. */
    private function pc_array_nro_cuenta_nro_cuenta($empresa_id, $anio): array
    {
        return PlanContable::where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->where('activo', '=', 1)
            ->orderBy('orden', 'asc')
            ->select(DB::raw("nro_cuenta + ' ' + nombre as nro_cuenta_nombre, nro_cuenta"))
            ->pluck('nro_cuenta_nombre', 'nro_cuenta')
            ->toArray();
    }

    /** Busca la cuenta superior (por nro_cuenta) de la empresa y año; devuelve su id o ''. */
    private function pc_id_cuenta_superior($nro_cuenta_superior, $empresa_id, ?int $anio = null): string
    {
        $nro = trim((string) ($nro_cuenta_superior ?? ''));
        if ($nro === '') {
            return '';
        }
        $query = PlanContable::where('nro_cuenta', '=', $nro)
            ->where('empresa_id', '=', $empresa_id)
            ->where('activo', '=', 1);
        if ($anio !== null) {
            $query->where('anio', '=', $anio);
        }
        $superior = $query->first();

        return $superior ? $superior->id : '';
    }

    /** Devuelve el nro_cuenta de la cuenta superior de una cuenta (para precargar el combo). */
    private function pc_nro_cuenta_superior(PlanContable $cuenta, $empresa_id, $anio): string
    {
        $sup = trim((string) ($cuenta->cuenta_contable_superior_id ?? ''));
        if ($sup === '') {
            return '';
        }
        $superior = PlanContable::where('nro_cuenta', '=', $sup)
            ->where('empresa_id', '=', $empresa_id)
            ->where('anio', '=', $anio)
            ->where('activo', '=', 1)
            ->first();
        if (is_null($superior)) {
            $superior = PlanContable::where('id', '=', $sup)->first();
        }
        return $superior ? trim((string) $superior->nro_cuenta) : '';
    }

    /** Ejecuta el SP que reordena el plan contable. */
    private function pc_reordenar_plan_contable($cod_anio, $cod_empresa): int
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON;EXEC WEB.REORDENAR_PLAN_CONTABLE @COD_ANIO = ?, @COD_EMPRESA = ?'
        );
        $stmt->bindParam(1, $cod_anio, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empresa, PDO::PARAM_STR);
        $stmt->execute();

        return 1;
    }
}
