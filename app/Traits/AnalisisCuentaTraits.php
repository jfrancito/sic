<?php

namespace App\Traits;

use App\Models\Empresa;
use App\Models\PlanContable;
use Illuminate\Support\Facades\DB;
use PDO;

trait AnalisisCuentaTraits
{
    public function ac_combo_analisis(): array
    {
        return [
            'AD' => 'Análisis Detallado (Cargos y Abonos)',
            'AN' => 'Análisis Normal',
            'VR' => 'Vale Rendir',
        ];
    }

    public function ac_combo_orden(): array
    {
        return [
            'C' => 'Ordenar X Código Referencia',
            'N' => 'Ordenar X Nombre Referencia',
        ];
    }

    public function ac_array_nivel_cuentas(string $empresaId): array
    {
        return PlanContable::where('empresa_id', '=', $empresaId)
            ->where('activo', '=', 1)
            ->orderBy('nivel', 'asc')
            ->groupBy('nivel')
            ->pluck('nivel', 'nivel')
            ->toArray();
    }

    public function ac_array_cuentas_sinnivel(string $empresaId, $anio): array
    {
        return PlanContable::where('empresa_id', '=', $empresaId)
            ->where('anio', '=', $anio)
            ->where('activo', '=', 1)
            ->orderBy('id', 'asc')
            ->select(DB::raw("nro_cuenta + ' - ' + nombre as nro_cuenta_nombre, id"))
            ->pluck('nro_cuenta_nombre', 'id')
            ->toArray();
    }

    public function ac_buscar_empresas(string $q): array
    {
        return Empresa::where('COD_ESTADO', '=', 1)
            ->whereRaw("NRO_DOCUMENTO + ' ' + NOM_EMPR LIKE ?", ["%{$q}%"])
            ->selectRaw("COD_EMPR as id, (NRO_DOCUMENTO + ' ' + NOM_EMPR) as text, NOM_EMPR as nom_empr")
            ->limit(50)
            ->get()
            ->toArray();
    }

    public function ac_obtener_analisis_cuenta(
        string $anio,
        string $mes,
        string $indDelAl,
        string $empresaId,
        string $nroCuentas,
        string $indEmpresa,
        string $codEmpresaIni,
        string $codEmpresaFin,
        string $codMoneda,
        string $ordenReporte,
        string $indAnalisis
    ): array {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.ANALISIS_XREFERENCIA_XDOCUMENTO
                @ANIO = ?,
                @MES = ?,
                @IND_DEL_AL = ?,
                @COD_EMPRESA = ?,
                @NRO_CUENTAS = ?,
                @IND_CLIENTE_PROVEEDOR = ?,
                @COD_CLIPROV_INI = ?,
                @COD_CLIPROV_FIN = ?,
                @COD_MONEDA = ?,
                @ORDEN_REPORTE = ?,
                @IND_ANALISIS = ?'
        );

        $stmt->bindParam(1, $anio, PDO::PARAM_STR);
        $stmt->bindParam(2, $mes, PDO::PARAM_STR);
        $stmt->bindParam(3, $indDelAl, PDO::PARAM_STR);
        $stmt->bindParam(4, $empresaId, PDO::PARAM_STR);
        $stmt->bindParam(5, $nroCuentas, PDO::PARAM_STR);
        $stmt->bindParam(6, $indEmpresa, PDO::PARAM_STR);
        $stmt->bindParam(7, $codEmpresaIni, PDO::PARAM_STR);
        $stmt->bindParam(8, $codEmpresaFin, PDO::PARAM_STR);
        $stmt->bindParam(9, $codMoneda, PDO::PARAM_STR);
        $stmt->bindParam(10, $ordenReporte, PDO::PARAM_STR);
        $stmt->bindParam(11, $indAnalisis, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $rows;
    }

    public function ac_columnas_excel(string $indAnalisis): array
    {
        if ($indAnalisis === 'AD') {
            return [
                ['PERIODO', 'PERIODO', 's'],
                ['CUENTA', 'CUENTA_CONTABLE', 's'],
                ['CODIGO', 'COD_ASIENTO', 's'],
                ['FECHA ASIENTO', 'FEC_ASIENTO', 's'],
                ['SERIE', 'SERIE', 's'],
                ['NUMERO', 'NUMERO', 's'],
                ['SERIE REF.', 'SERIE_REF', 's'],
                ['NUMERO REF.', 'NUMERO_REF', 's'],
                ['CLIENTE', 'CLIENTE', 's'],
                ['DEBE', 'DEBE', 'n'],
                ['HABER', 'HABER', 'n'],
                ['SALDO', 'SALDO', 'n'],
                ['DETALLE MOVIMIENTO', 'DETALLE_MOVIMIENTO', 's'],
                ['CLIENTE PRINCIPAL', 'EMPR_TITULAR', 's'],
                ['CLIENTE SECUNDARIO', 'EMPR_SECUNDARIA', 's'],
                ['CLIENTE TERCERO', 'EMPR_TERCERA', 's'],
            ];
        }

        if ($indAnalisis === 'VR') {
            return [
                ['TRABAJADOR', 'NOM_TRABAJADOR', 's'],
                ['TIPO DE CPE / NRO DE DOC', 'NRO_DOC', 's'],
                ['LIBRO', 'LIBRO', 's'],
                ['FECHA', 'FECHA', 's'],
                ['TIPO DE OP / NRO OP', 'NRO_OP', 's'],
                ['CODIGO', 'CODIGO', 's'],
                ['NRO REF', 'NRO_REF', 's'],
                ['GLOSA', 'GLOSA', 's'],
                ['CUENTA CONTABLE', 'CUENTA_CONTABLE', 's'],
                ['DESCRIPCION CUENTA', 'DESCRIPCION_CUENTA', 's'],
                ['DEBE', 'DEBE', 'n'],
                ['HABER', 'HABER', 'n'],
                ['SALDO', 'SALDO', 'n'],
            ];
        }

        return [
            ['PERIODO', 'PERIODO', 's'],
            ['FECHA EMISION', 'FECHA', 's'],
            ['NRO. LIBRO', 'NRO_LIBRO', 's'],
            ['NUMERO ASIENTO', 'NUMERO_ASIENTO', 's'],
            ['TIPO DOC. PAGO', 'TIPO_DOC_PAGO', 's'],
            ['NRO. DOC. PAGO', 'NRO_DOC_PAGO', 's'],
            ['COD. SUNAT DOCUMENTO', 'COD_SUNAT_DOCUMENTO', 's'],
            ['SERIE NUMERO', 'SERIE_NUMERO', 's'],
            ['CUENTA CONTABLE', 'CUENTA_CONTABLE', 's'],
            ['NOMBRE EMPRESA', 'NOMBRE_EMPRESA', 's'],
            ['NUMERO DOCUMENTO', 'NUMERO_DOCUMENTO', 's'],
            ['TIPO CAMBIO', 'TIPO_CAMBIO', 'n'],
            ['MONEDA', 'MONEDA', 's'],
            ['DEBE SOLES', 'DEBE_SOLES', 'n'],
            ['HABER SOLES', 'HABER_SOLES', 'n'],
            ['DEBE DOLARES', 'DEBE_DOLARES', 'n'],
            ['HABER DOLARES', 'HABER_DOLARES', 'n'],
            ['CENTRO COSTO', 'CENTRO_COSTO', 's'],
            ['GLOSA', 'GLOSA', 's'],
            ['CENTRO COSTO DESCRIPCION', 'CENTRO_COSTO_DESCRIPCION', 's'],
            ['COD. POS', 'COD_POS', 's'],
            ['NOMBRE EMPR.', 'NOMBRE_EMPR', 's'],
            ['RUC', 'RUC', 's'],
            ['ORIGEN ORI', 'ORIGEN_ORI', 's'],
            ['COMPRO ORI', 'COMPRO_ORI', 's'],
            ['MES ORI', 'MES_ORI', 's'],
            ['FECHA MOV', 'FECHA_MOV', 's'],
            ['FECHA EMISION', 'FECHA_EMISION', 's'],
            ['FECHA VENCIMIENTO', 'FECHA_VENCIMIENTO', 's'],
            ['FECHA DOC', 'FECHA_DOC', 's'],
            ['SALDO', 'SALDO', 'n'],
            ['SALDO US', 'SALDO_US', 'n'],
            ['TIPO CAMBIO FINAL', 'TIPO_CAMBIO_FINAL', 'n'],
            ['CLIENTE PRINCIPAL', 'EMPR_TITULAR', 's'],
            ['CLIENTE SECUNDARIO', 'EMPR_SECUNDARIA', 's'],
            ['CLIENTE TERCERO', 'EMPR_TERCERA', 's'],
        ];
    }
}
