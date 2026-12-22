<?php

namespace App\Traits;

use App\Models\Categoria;
use App\Models\CategoriaServicioContabilidad;
use App\Models\PlanContable;
use App\Models\Producto;
use App\Models\ServContServOsiris;
use App\Models\ServicioContabilidad;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * ServicioContabilidadOsirisTraits
 * Lógica de datos y persistencia exclusiva de la opción
 * "Servicio Contabilidad - Osiris" (gestion-servicio-contabilidad-osiris).
 * Migrado desde ConfiguracionServicioContabilidadTraits y GeneralesTraits de meta.
 */
trait ServicioContabilidadOsirisTraits
{
    /** Retorna los años disponibles del plan contable para la empresa activa. */
    private function sco_array_anios_plan_contable(string $empresaId): array
    {
        $rows = PlanContable::where('empresa_id', '=', $empresaId)
            ->where('activo', '=', 1)
            ->select('anio')
            ->distinct()
            ->orderBy('anio', 'desc')
            ->pluck('anio')
            ->toArray();

        $out = [];
        foreach ($rows as $anio) {
            $a = (string) (int) $anio;
            if ($a !== '' && $a !== '0') {
                $out[$a] = $a;
            }
        }

        $actual = (string) Carbon::now()->year;
        if (!isset($out[$actual])) {
            $out = [$actual => $actual] + $out;
        }

        return $out;
    }

    /** Combo de cuentas contables activas ("nro_cuenta nombre") para empresa y año. */
    private function sco_array_cuentas_contables(string $empresaId, int $anio): array
    {
        $rows = PlanContable::where('empresa_id', '=', $empresaId)
            ->where('anio', '=', $anio)
            ->where('activo', '=', 1)
            ->orderBy('nro_cuenta', 'asc')
            ->get(['id', 'nro_cuenta', 'nombre']);

        $out = [];
        foreach ($rows as $r) {
            $id = trim((string) $r->id);
            $out[$id] = trim((string) $r->nro_cuenta) . ' ' . trim((string) $r->nombre);
        }

        return $out;
    }

    /** Categorías activas de Servicio Contabilidad (incluye opcionalmente $incluirId al editar). */
    private function sco_array_categorias_servicio(?string $incluirId = null): array
    {
        $incluirId = trim((string) ($incluirId ?? ''));

        $rows = CategoriaServicioContabilidad::where(function ($q) use ($incluirId) {
                $q->where('COD_ESTADO', '=', 1);
                if ($incluirId !== '') {
                    $q->orWhereRaw('RTRIM(COD_CAT_SERV_CONT) = ?', [$incluirId]);
                }
            })
            ->orderBy('COD_CAT_SERV_CONT', 'asc')
            ->get(['COD_CAT_SERV_CONT', 'NOM_CATEGORIA']);

        $out = [];
        foreach ($rows as $r) {
            $out[trim((string) $r->COD_CAT_SERV_CONT)] = trim((string) $r->NOM_CATEGORIA);
        }

        return $out;
    }

    /** Servicios activos de Servicio Contabilidad filtrados por categoría. */
    private function sco_array_servicios_contabilidad(?string $codCategoria, ?string $incluirId = null): array
    {
        $codCategoria = trim((string) ($codCategoria ?? ''));
        $incluirId    = trim((string) ($incluirId ?? ''));

        if ($codCategoria === '') {
            return [];
        }

        $rows = ServicioContabilidad::whereRaw('RTRIM(COD_CAT_SERV_CONT) = ?', [$codCategoria])
            ->where(function ($q) use ($incluirId) {
                $q->where('COD_ESTADO', '=', 1);
                if ($incluirId !== '') {
                    $q->orWhereRaw('RTRIM(COD_SERV_CONT) = ?', [$incluirId]);
                }
            })
            ->orderBy('COD_SERV_CONT', 'asc')
            ->get(['COD_SERV_CONT', 'NOM_SERVICIO']);

        $out = [];
        foreach ($rows as $r) {
            $out[trim((string) $r->COD_SERV_CONT)] = trim((string) $r->NOM_SERVICIO);
        }

        return $out;
    }

    /** Categorías de CMP.CATEGORIA filtradas por TXT_GRUPO. */
    private function sco_array_cmp_categoria(string $txtGrupo): array
    {
        $rows = DB::table('CMP.CATEGORIA')
            ->where('COD_ESTADO', '=', 1)
            ->where('TXT_GRUPO', '=', $txtGrupo)
            ->orderBy('NOM_CATEGORIA', 'asc')
            ->get(['COD_CATEGORIA', 'NOM_CATEGORIA']);

        $out = [];
        foreach ($rows as $r) {
            $out[trim((string) $r->COD_CATEGORIA)] = trim((string) $r->NOM_CATEGORIA);
        }

        return $out;
    }

    /** Subfamilias de CMP.CATEGORIA filtradas por TXT_GRUPO y COD_CATEGORIA_SUP (familia). */
    private function sco_array_subfamilias_por_familia(string $txtGrupo, ?string $familiaId): array
    {
        $familiaId = trim((string) ($familiaId ?? ''));
        if ($familiaId === '') {
            return [];
        }

        $rows = DB::table('CMP.CATEGORIA')
            ->where('COD_ESTADO', '=', 1)
            ->where('TXT_GRUPO', '=', $txtGrupo)
            ->whereRaw('RTRIM(COD_CATEGORIA_SUP) = ?', [$familiaId])
            ->orderBy('NOM_CATEGORIA', 'asc')
            ->get(['COD_CATEGORIA', 'NOM_CATEGORIA']);

        $out = [];
        foreach ($rows as $r) {
            $out[trim((string) $r->COD_CATEGORIA)] = trim((string) $r->NOM_CATEGORIA);
        }

        return $out;
    }

    /** Servicios Osiris (ALM.PRODUCTO con IND_MATERIAL_SERVICIO = 'S') filtrados por categoría servicio. */
    private function sco_array_servicios_osiris_categoria(?string $codCategoria): array
    {
        $codCategoria = trim((string) ($codCategoria ?? ''));
        if ($codCategoria === '') {
            return [];
        }

        $rows = Producto::where('COD_ESTADO', '=', 1)
            ->where('IND_MATERIAL_SERVICIO', '=', 'S')
            ->whereRaw('RTRIM(COD_CATEGORIA_SERVICIO) = ?', [$codCategoria])
            ->orderBy('COD_PRODUCTO', 'asc')
            ->get(['COD_PRODUCTO', 'NOM_PRODUCTO']);

        $out = [];
        foreach ($rows as $r) {
            $out[trim((string) $r->COD_PRODUCTO)] = trim((string) $r->NOM_PRODUCTO);
        }

        return $out;
    }

    /** Normaliza una fila de WEB.SERV_CONT_SERV_OSIRIS (o SP) a array limpio para Tabulator. */
    private function sco_normalizar_fila($item): array
    {
        $g = static function ($prop) use ($item): string {
            return trim((string) ($item->{$prop} ?? ''));
        };

        return [
            'COD_SERV_CONT_SERV_OSIRIS'              => $g('COD_SERV_CONT_SERV_OSIRIS'),
            'COD_TIPO_PRODUCTO'                      => $g('COD_TIPO_PRODUCTO'),
            'TXT_TIPO_PRODUCTO'                      => $g('TXT_TIPO_PRODUCTO'),
            'COD_CATEGORIA_PRODUCTO'                 => $g('COD_CATEGORIA_PRODUCTO'),
            'TXT_CATEGORIA_PRODUCTO'                 => $g('TXT_CATEGORIA_PRODUCTO'),
            'COD_PRODUCTO'                           => $g('COD_PRODUCTO'),
            'TXT_PRODUCTO'                           => $g('TXT_PRODUCTO'),
            'COD_CAT_SERV_CONT'                      => $g('COD_CAT_SERV_CONT'),
            'TXT_CAT_SERV_CONT'                      => $g('TXT_CAT_SERV_CONT'),
            'COD_SERV_CONT'                          => $g('COD_SERV_CONT'),
            'TXT_SERV_CONT'                          => $g('TXT_SERV_CONT'),
            'COD_EMPR'                               => $g('COD_EMPR'),
            'EJERCICIO'                              => (int) ($item->EJERCICIO ?? 0),
            'GLOSA'                                  => $g('GLOSA'),
            'COD_CUENTA_VENTA_TERCERO'               => $g('COD_CUENTA_VENTA_TERCERO'),
            'NRO_CUENTA_VENTA_TERCERO'               => $g('NRO_CUENTA_VENTA_TERCERO'),
            'COD_CUENTA_VENTA_TERCERO_NO_EMITIDA'    => $g('COD_CUENTA_VENTA_TERCERO_NO_EMITIDA'),
            'NRO_CUENTA_VENTA_TERCERO_NO_EMITIDA'    => $g('NRO_CUENTA_VENTA_TERCERO_NO_EMITIDA'),
            'COD_CUENTA_VENTA_RELACIONADO'           => $g('COD_CUENTA_VENTA_RELACIONADO'),
            'NRO_CUENTA_VENTA_RELACIONADO'           => $g('NRO_CUENTA_VENTA_RELACIONADO'),
            'COD_CUENTA_VENTA_RELACIONADO_NO_EMITIDA'=> $g('COD_CUENTA_VENTA_RELACIONADO_NO_EMITIDA'),
            'NRO_CUENTA_VENTA_RELACIONADO_NO_EMITIDA'=> $g('NRO_CUENTA_VENTA_RELACIONADO_NO_EMITIDA'),
            'COD_CUENTA_COMPRA'                      => $g('COD_CUENTA_COMPRA'),
            'NRO_CUENTA_COMPRA'                      => $g('NRO_CUENTA_COMPRA'),
            'COD_CUENTA_GASTO'                       => $g('COD_CUENTA_GASTO'),
            'NRO_CUENTA_GASTO'                       => $g('NRO_CUENTA_GASTO'),
            'COD_CUENTA_GASTO_NO_EMITIDA'            => $g('COD_CUENTA_GASTO_NO_EMITIDA'),
            'NRO_CUENTA_GASTO_NO_EMITIDA'            => $g('NRO_CUENTA_GASTO_NO_EMITIDA'),
            'COD_CUENTA_COSTO'                       => $g('COD_CUENTA_COSTO'),
            'NRO_CUENTA_COSTO'                       => $g('NRO_CUENTA_COSTO'),
            'COD_CUENTA_COSTO_NO_EMITIDA'            => $g('COD_CUENTA_COSTO_NO_EMITIDA'),
            'NRO_CUENTA_COSTO_NO_EMITIDA'            => $g('NRO_CUENTA_COSTO_NO_EMITIDA'),
            'COD_CUENTA_EXISTENCIA'                  => $g('COD_CUENTA_EXISTENCIA'),
            'NRO_CUENTA_EXISTENCIA'                  => $g('NRO_CUENTA_EXISTENCIA'),
            'COD_CUENTA_EXISTENCIA_NO_EMITIDA'       => $g('COD_CUENTA_EXISTENCIA_NO_EMITIDA'),
            'NRO_CUENTA_EXISTENCIA_NO_EMITIDA'       => $g('NRO_CUENTA_EXISTENCIA_NO_EMITIDA'),
            'COD_CUENTA_COSTO_VENTA'                 => $g('COD_CUENTA_COSTO_VENTA'),
            'NRO_CUENTA_COSTO_VENTA'                 => $g('NRO_CUENTA_COSTO_VENTA'),
            'COD_CUENTA_COSTO_VENTA_NO_EMITIDA'      => $g('COD_CUENTA_COSTO_VENTA_NO_EMITIDA'),
            'NRO_CUENTA_COSTO_VENTA_NO_EMITIDA'      => $g('NRO_CUENTA_COSTO_VENTA_NO_EMITIDA'),
            'COD_CUENTA_CONSUMO'                     => $g('COD_CUENTA_CONSUMO'),
            'NRO_CUENTA_CONSUMO'                     => $g('NRO_CUENTA_CONSUMO'),
            'COD_ESTADO'                             => (int) ($item->COD_ESTADO ?? 1),
            'IND_ESTIBA'                             => (int) ($item->IND_ESTIBA ?? 0),
            'IND_TRANSPORTE'                         => (int) ($item->IND_TRANSPORTE ?? 0),
            'IND_CENTRO_COSTO'                       => (int) ($item->IND_CENTRO_COSTO ?? 0),
            'IND_ENERGIA'                            => (int) ($item->IND_ENERGIA ?? 0),
        ];
    }

    /** Listado principal filtrado desde WEB.SERV_CONT_SERV_OSIRIS. */
    private function sco_listar_todo(
        string $codMaterial,
        string $codFamilia,
        string $codSubfamilia,
        string $codCategoria,
        string $codServicio,
        string $empresaId,
        int $anio
    ): array {
        $q = ServContServOsiris::where('COD_EMPR', '=', $empresaId)
            ->where('EJERCICIO', '=', $anio);

        if ($codMaterial !== '') {
            $q->whereRaw('RTRIM(COD_TIPO_PRODUCTO) = ?', [$codMaterial]);
        }
        if ($codFamilia !== '') {
            $q->whereRaw('RTRIM(COD_CATEGORIA_PRODUCTO) = ?', [$codFamilia]);
        }
        if ($codSubfamilia !== '') {
            $q->whereRaw('RTRIM(COD_PRODUCTO) = ?', [$codSubfamilia]);
        }
        if ($codCategoria !== '') {
            $q->whereRaw('RTRIM(COD_CAT_SERV_CONT) = ?', [$codCategoria]);
        }
        if ($codServicio !== '') {
            $q->whereRaw('RTRIM(COD_SERV_CONT) = ?', [$codServicio]);
        }

        $rows = $q->orderBy('TXT_PRODUCTO', 'asc')->get();

        $out = [];
        foreach ($rows as $r) {
            $out[] = $this->sco_normalizar_fila($r);
        }

        return $out;
    }

    /** Obtiene un registro por ID aislado por empresa activa (anti-IDOR). */
    private function sco_obtener_registro(string $id, string $empresaId): ?ServContServOsiris
    {
        $id = trim($id);
        if ($id === '') {
            return null;
        }

        return ServContServOsiris::whereRaw('RTRIM(COD_SERV_CONT_SERV_OSIRIS) = ?', [$id])
            ->where('COD_EMPR', '=', $empresaId)
            ->first();
    }

    /** Ejecuta SP WEB.LISTA_SUBFAMILIA_SERVICIO_MODELO_SIN_CONFIGURAR (por periodo). */
    private function sco_sp_lista_por_periodo(string $indCompraVenta, string $indProductoModelo, string $codPeriodo, string $empresaId): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.LISTA_SUBFAMILIA_SERVICIO_MODELO_SIN_CONFIGURAR @IND_COMPRA_VENTA = ?, @IND_PRODUCTO_MODELO = ?, @COD_PERIODO = ?, @COD_EMPR = ?'
        );
        $stmt->bindValue(1, $indCompraVenta, PDO::PARAM_STR);
        $stmt->bindValue(2, $indProductoModelo, PDO::PARAM_STR);
        $stmt->bindValue(3, $codPeriodo, PDO::PARAM_STR);
        $stmt->bindValue(4, $empresaId, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_OBJ);
        $out  = [];
        foreach ($rows as $r) {
            $out[] = $this->sco_normalizar_fila($r);
        }

        return $out;
    }

    /** Ejecuta SP WEB.LISTA_SUBFAMILIA_SERVICIO_MODELO_SIN_CONFIGURAR_ANIO (por año). */
    private function sco_sp_lista_por_anio(string $indCompraVenta, string $indProductoModelo, int $anio, string $empresaId): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.LISTA_SUBFAMILIA_SERVICIO_MODELO_SIN_CONFIGURAR_ANIO @IND_COMPRA_VENTA = ?, @IND_PRODUCTO_MODELO = ?, @COD_ANIO = ?, @COD_EMPR = ?'
        );
        $stmt->bindValue(1, $indCompraVenta, PDO::PARAM_STR);
        $stmt->bindValue(2, $indProductoModelo, PDO::PARAM_STR);
        $stmt->bindValue(3, (string) $anio, PDO::PARAM_STR);
        $stmt->bindValue(4, $empresaId, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_OBJ);
        $out  = [];
        foreach ($rows as $r) {
            $out[] = $this->sco_normalizar_fila($r);
        }

        return $out;
    }

    /** Ejecuta SP WEB.LISTA_SUBFAMILIA_SERVICIO_MODELO_SIN_CONFIGURAR en modo 'D' (documentos asociados). */
    private function sco_sp_documentos_asociados(string $indCompraVenta, string $codPeriodo, string $codProducto, string $empresaId): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.LISTA_SUBFAMILIA_SERVICIO_MODELO_SIN_CONFIGURAR @IND_COMPRA_VENTA = ?, @IND_PRODUCTO_MODELO = ?, @COD_PERIODO = ?, @COD_EMPR = ?, @COD_PRODUCTO = ?'
        );
        $stmt->bindValue(1, $indCompraVenta, PDO::PARAM_STR);
        $stmt->bindValue(2, 'D', PDO::PARAM_STR);
        $stmt->bindValue(3, $codPeriodo, PDO::PARAM_STR);
        $stmt->bindValue(4, $empresaId, PDO::PARAM_STR);
        $stmt->bindValue(5, $codProducto, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_OBJ);
        $out  = [];
        foreach ($rows as $r) {
            $out[] = [
                'TXT_CATEGORIA_TIPO_ASIENTO' => trim((string) ($r->TXT_CATEGORIA_TIPO_ASIENTO ?? '')),
                'TXT_CATEGORIA_TIPO_DOC'     => trim((string) ($r->TXT_CATEGORIA_TIPO_DOC ?? '')),
                'DOC_NRO'                    => trim((string) ($r->DOC_NRO ?? '')),
                'TXT_NOMBRE_PRODUCTO'        => trim((string) ($r->TXT_NOMBRE_PRODUCTO ?? '')),
            ];
        }

        return $out;
    }

    /** Obtiene cuenta destino de Centro de Costo (CCC) desde CMP.CATEGORIA + WEB.cuentacontables. */
    private function sco_destino_costo_ccc(string $empresaId, string $nroCuentaCompra, string $centro, int $anio): array
    {
        if (trim($nroCuentaCompra) === '') {
            return ['id' => '', 'nro_orden' => 0];
        }

        $row = Categoria::select('WEB.cuentacontables.id AS TXT_TIPO_REFERENCIA', 'CMP.CATEGORIA.NRO_ORDEN')
            ->join('WEB.cuentacontables', function ($join) use ($empresaId, $anio) {
                $join->on('WEB.cuentacontables.nro_cuenta', '=', 'CMP.CATEGORIA.COD_CTBLE')
                    ->where('WEB.cuentacontables.activo', '=', 1)
                    ->where('WEB.cuentacontables.empresa_id', '=', $empresaId)
                    ->where('WEB.cuentacontables.anio', '=', $anio);
            })
            ->where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
            ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $empresaId)
            ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CCC')
            ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', $centro)
            ->where('CMP.CATEGORIA.COD_CATEGORIA_SUP', '=', trim($nroCuentaCompra))
            ->first();

        return [
            'id'        => $row ? trim((string) $row->TXT_TIPO_REFERENCIA) : '',
            'nro_orden' => $row && $row->NRO_ORDEN !== null ? (int) $row->NRO_ORDEN : 0,
        ];
    }

    /** Obtiene cuenta destino (CEE / CGE / CGT) por COD_CTBLE o por COD_CATEGORIA_SUP ($esNoEmitido=true). */
    private function sco_destino_categoria(string $empresaId, string $prefijo, string $abreviatura, int $anio, bool $esNoEmitido = false): array
    {
        $colJoin = $esNoEmitido ? 'CMP.CATEGORIA.COD_CATEGORIA_SUP' : 'CMP.CATEGORIA.COD_CTBLE';

        $row = Categoria::select('WEB.cuentacontables.id AS TXT_TIPO_REFERENCIA', 'CMP.CATEGORIA.NRO_ORDEN')
            ->join('WEB.cuentacontables', function ($join) use ($empresaId, $anio, $colJoin) {
                $join->on('WEB.cuentacontables.nro_cuenta', '=', $colJoin)
                    ->where('WEB.cuentacontables.activo', '=', 1)
                    ->where('WEB.cuentacontables.empresa_id', '=', $empresaId)
                    ->where('WEB.cuentacontables.anio', '=', $anio);
            })
            ->where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
            ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $empresaId)
            ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', $prefijo)
            ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', $abreviatura)
            ->first();

        return [
            'id'        => $row ? trim((string) $row->TXT_TIPO_REFERENCIA) : '',
            'nro_orden' => $row && $row->NRO_ORDEN !== null ? (int) $row->NRO_ORDEN : 0,
        ];
    }

    /** Carga todos los destinos contables (CCC, CEE, CGE, CGT) para precargar el modal. */
    private function sco_cargar_destinos_modal(string $empresaId, int $anio, string $nroCuentaCompra = ''): array
    {
        return [
            'cat_admin'                          => $this->sco_destino_costo_ccc($empresaId, $nroCuentaCompra, 'ADMINISTRACION', $anio),
            'cat_venta'                          => $this->sco_destino_costo_ccc($empresaId, $nroCuentaCompra, 'VENTA', $anio),
            'cat_prod'                           => $this->sco_destino_costo_ccc($empresaId, $nroCuentaCompra, 'PRODUCCION', $anio),
            'cat_energia_prod'                   => $this->sco_destino_categoria($empresaId, 'CEE', 'PRODUCCION', $anio),
            'cat_energia_admi'                   => $this->sco_destino_categoria($empresaId, 'CEE', 'ADMINISTRACION', $anio),
            // Transporte (CGT)
            'cat_gasto_transporte_suministros'   => $this->sco_destino_categoria($empresaId, 'CGT', 'GMS', $anio),
            'cat_costo_transporte_suministros'   => $this->sco_destino_categoria($empresaId, 'CGT', 'CMS', $anio),
            'cat_gasto_transporte_fertilizantes' => $this->sco_destino_categoria($empresaId, 'CGT', 'GFA', $anio),
            'cat_costo_transporte_fertilizantes' => $this->sco_destino_categoria($empresaId, 'CGT', 'CFA', $anio),
            'cat_gasto_transporte_envases'       => $this->sco_destino_categoria($empresaId, 'CGT', 'GEE', $anio),
            'cat_costo_transporte_envases'       => $this->sco_destino_categoria($empresaId, 'CGT', 'CEE', $anio),
            'cat_gasto_transporte_pacas'         => $this->sco_destino_categoria($empresaId, 'CGT', 'GCP', $anio),
            'cat_costo_transporte_pacas'         => $this->sco_destino_categoria($empresaId, 'CGT', 'CCP', $anio),
            'cat_gasto_transporte_pt'            => $this->sco_destino_categoria($empresaId, 'CGT', 'GPT', $anio),
            'cat_costo_transporte_pt'            => $this->sco_destino_categoria($empresaId, 'CGT', 'CPT', $anio),
            'cat_gasto_transporte_cascara'       => $this->sco_destino_categoria($empresaId, 'CGT', 'GCA', $anio),
            'cat_costo_transporte_cascara'       => $this->sco_destino_categoria($empresaId, 'CGT', 'CCA', $anio),
            'cat_gasto_transporte_ne'            => $this->sco_destino_categoria($empresaId, 'CGT', 'GCA', $anio, true),
            'cat_costo_transporte_ne'            => $this->sco_destino_categoria($empresaId, 'CGT', 'CCA', $anio, true),
            // Estiba (CGE)
            'cat_gasto_suministros'              => $this->sco_destino_categoria($empresaId, 'CGE', 'GMS', $anio),
            'cat_costo_suministros'              => $this->sco_destino_categoria($empresaId, 'CGE', 'CMS', $anio),
            'cat_gasto_fertilizantes'            => $this->sco_destino_categoria($empresaId, 'CGE', 'GFA', $anio),
            'cat_costo_fertilizantes'            => $this->sco_destino_categoria($empresaId, 'CGE', 'CFA', $anio),
            'cat_gasto_envases'                  => $this->sco_destino_categoria($empresaId, 'CGE', 'GEE', $anio),
            'cat_costo_envases'                  => $this->sco_destino_categoria($empresaId, 'CGE', 'CEE', $anio),
            'cat_gasto_pacas'                    => $this->sco_destino_categoria($empresaId, 'CGE', 'GCP', $anio),
            'cat_costo_pacas'                    => $this->sco_destino_categoria($empresaId, 'CGE', 'CCP', $anio),
            'cat_gasto_pt'                       => $this->sco_destino_categoria($empresaId, 'CGE', 'GPT', $anio),
            'cat_costo_pt'                       => $this->sco_destino_categoria($empresaId, 'CGE', 'CPT', $anio),
            'cat_gasto_cascara'                  => $this->sco_destino_categoria($empresaId, 'CGE', 'GCA', $anio),
            'cat_costo_cascara'                  => $this->sco_destino_categoria($empresaId, 'CGE', 'CCA', $anio),
            'cat_gasto_ne'                       => $this->sco_destino_categoria($empresaId, 'CGE', 'GCA', $anio, true),
            'cat_costo_ne'                       => $this->sco_destino_categoria($empresaId, 'CGE', 'CCA', $anio, true),
        ];
    }

    /** Busca una cuenta contable por ID y retorna ['nro' => ..., 'nombre' => ...]. */
    private function sco_resolver_cuenta(?string $cuentaId): array
    {
        $id = trim((string) ($cuentaId ?? ''));
        if ($id === '') {
            return ['id' => '', 'nro' => '', 'nombre' => ''];
        }

        $cuenta = PlanContable::whereRaw('RTRIM(id) = ?', [$id])->first(['id', 'nro_cuenta', 'nombre']);
        if (!$cuenta) {
            return ['id' => '', 'nro' => '', 'nombre' => ''];
        }

        return [
            'id'     => trim((string) $cuenta->id),
            'nro'    => trim((string) $cuenta->nro_cuenta),
            'nombre' => trim((string) $cuenta->nombre),
        ];
    }

    /** Actualiza un registro de CMP.CATEGORIA para Estiba (CGE) o Transporte (CGT). */
    private function sco_actualizar_categoria_estiba_transporte(
        string $empresaId,
        string $prefijo,
        string $abreviatura,
        array $cuentaDestino,
        string $nroCuentaNe,
        string $usuarioId,
        string $ahora
    ): void {
        if ($nroCuentaNe === '' || $cuentaDestino['nro'] === '') {
            return;
        }

        $cat = Categoria::where('COD_ESTADO', '=', 1)
            ->where('TXT_REFERENCIA', '=', $empresaId)
            ->where('TXT_PREFIJO', '=', $prefijo)
            ->where('TXT_ABREVIATURA', '=', $abreviatura)
            ->first();

        if (!$cat) {
            return;
        }

        $cat->NOM_CATEGORIA         = mb_strtoupper($cuentaDestino['nombre'], 'UTF-8');
        $cat->COD_CTBLE             = $cuentaDestino['nro'];
        $cat->COD_CATEGORIA_SUP     = $nroCuentaNe;
        $cat->COD_USUARIO_MODIF_AUD = $usuarioId;
        $cat->FEC_USUARIO_MODIF_AUD = $ahora;
        $cat->save();
    }

    /** Inserta o actualiza un registro CCC en CMP.CATEGORIA para Centro de Costo. */
    private function sco_upsert_categoria_ccc(
        string $empresaId,
        string $nroCuentaPrincipal,
        string $abreviatura,
        array $cuentaDestino,
        int &$contadorCcc,
        string $usuarioId,
        string $ahora
    ): void {
        if ($cuentaDestino['nro'] === '' || $nroCuentaPrincipal === '') {
            return;
        }

        $cat = Categoria::where('COD_ESTADO', '=', 1)
            ->where('TXT_REFERENCIA', '=', $empresaId)
            ->where('TXT_PREFIJO', '=', 'CCC')
            ->where('COD_CATEGORIA_SUP', '=', $nroCuentaPrincipal)
            ->where('COD_CTBLE', '=', $cuentaDestino['nro'])
            ->first();

        if (!$cat) {
            $contadorCcc++;
            $cat = new Categoria();
            $cat->COD_CATEGORIA        = 'CCC' . str_pad((string) $contadorCcc, 13, '0', STR_PAD_LEFT);
            $cat->TXT_GRUPO            = 'CUENTA_CENTRO_COSTO_ASIENTO';
            $cat->TXT_PREFIJO          = 'CCC';
            $cat->COD_CATEGORIA_SUP    = $nroCuentaPrincipal;
            $cat->NOM_CATEGORIA        = mb_strtoupper($cuentaDestino['nombre'], 'UTF-8');
            $cat->TXT_ABREVIATURA      = $abreviatura;
            $cat->TXT_GLOSA            = 'REGISTRO AUTOMATICO';
            $cat->COD_CTBLE            = $cuentaDestino['nro'];
            $cat->TXT_REFERENCIA       = $empresaId;
            $cat->IND_GEN_ASIENTO      = 0;
            $cat->IND_DOCUMENTO_VAL    = 1;
            $cat->COD_USUARIO_CREA_AUD = $usuarioId;
            $cat->FEC_USUARIO_CREA_AUD = $ahora;
            $cat->COD_ESTADO           = 1;
            $cat->IND_ACTIVO           = 1;
        } else {
            $cat->NOM_CATEGORIA         = mb_strtoupper($cuentaDestino['nombre'], 'UTF-8');
            $cat->COD_USUARIO_MODIF_AUD = $usuarioId;
            $cat->FEC_USUARIO_MODIF_AUD = $ahora;
        }

        $cat->save();
    }

    /** Actualiza un registro CEE en CMP.CATEGORIA para Energía Eléctrica. */
    private function sco_actualizar_categoria_energia(
        string $empresaId,
        string $abreviatura,
        array $cuentaDestino,
        int $porcentaje,
        string $usuarioId,
        string $ahora
    ): void {
        if ($cuentaDestino['nro'] === '' || $porcentaje <= 0) {
            return;
        }

        $cat = Categoria::where('COD_ESTADO', '=', 1)
            ->where('TXT_REFERENCIA', '=', $empresaId)
            ->where('TXT_PREFIJO', '=', 'CEE')
            ->where('TXT_ABREVIATURA', '=', $abreviatura)
            ->first();

        if (!$cat) {
            return;
        }

        $cat->NOM_CATEGORIA         = mb_strtoupper($cuentaDestino['nombre'], 'UTF-8');
        $cat->COD_CTBLE             = $cuentaDestino['nro'];
        $cat->NRO_ORDEN             = $porcentaje;
        $cat->COD_USUARIO_MODIF_AUD = $usuarioId;
        $cat->FEC_USUARIO_MODIF_AUD = $ahora;
        $cat->save();
    }

    /**
     * Guarda (alta=1 / modificación=2 / baja=3) un registro en WEB.SERV_CONT_SERV_OSIRIS
     * y sincroniza sus destinos contables en CMP.CATEGORIA según el indicador elegido.
     */
    private function sco_guardar_configuracion(array $p, string $empresaId, string $usuarioId): ServContServOsiris
    {
        $ahora         = Carbon::now()->format('Ymd H:i:s');
        $indGenerar    = (int) ($p['indicador'] ?? 1);
        $codIndicador  = (int) ($p['indicador_elemento'] ?? 4);
        $codEstado     = (int) ($p['estado_servicio'] ?? 1);
        $anio          = (int) ($p['anio'] ?? Carbon::now()->year);
        $codRegistro   = trim((string) ($p['data_servicio_contabilidad_osiris_id'] ?? ''));
        $codProductoIn = trim((string) ($p['subfamilia_id'] ?? ''));
        $codServicioIn = trim((string) ($p['servicio_enviar_id'] ?? ''));
        $codCatIn      = trim((string) ($p['categoria_enviar_id'] ?? ''));
        $codFamiliaIn  = trim((string) ($p['familia_id'] ?? ''));
        $codMaterialIn = trim((string) ($p['tipo_producto_id'] ?? ''));

        $c = static fn (string $k): string => trim((string) ($p[$k] ?? ''));

        $indEstiba      = $codIndicador === 0 ? 1 : 0;
        $indTransporte  = $codIndicador === 1 ? 1 : 0;
        $indCentroCosto = $codIndicador === 2 ? 1 : 0;
        $indEnergia     = $codIndicador === 3 ? 1 : 0;

        $ctaCompraId  = $c('cuenta_contable_compra_id');
        $ctaGastoNeId = $c('cuenta_contable_gasto_no_emitido_id');
        $ctaCostoNeId = $c('cuenta_contable_costo_no_emitido_id');

        // Ajustar cuentas principales derivadas según indicador (paridad exacta con meta)
        if ($codIndicador === 0) {
            // Estiba
            $ctaCostoNeId = $c('cuenta_contable_costo_ne_id');
            $ctaGastoNeId = $c('cuenta_contable_gasto_ne_id');
            foreach ([
                'cuenta_contable_costo_cascara_id', 'cuenta_contable_gasto_cascara_id',
                'cuenta_contable_costo_pt_id', 'cuenta_contable_gasto_pt_id',
                'cuenta_contable_costo_pacas_id', 'cuenta_contable_gasto_pacas_id',
                'cuenta_contable_costo_envases_id', 'cuenta_contable_gasto_envases_id',
                'cuenta_contable_costo_fertilizantes_id', 'cuenta_contable_gasto_fertilizantes_id',
                'cuenta_contable_costo_suministros_id', 'cuenta_contable_gasto_suministros_id',
            ] as $k) {
                if ($c($k) !== '') {
                    $ctaCompraId = $c($k);
                    break;
                }
            }
        } elseif ($codIndicador === 1) {
            // Transporte
            $ctaCostoNeId = $c('cuenta_contable_costo_transporte_ne_id');
            $ctaGastoNeId = $c('cuenta_contable_gasto_transporte_ne_id');
            foreach ([
                'cuenta_contable_costo_transporte_cascara_id', 'cuenta_contable_gasto_transporte_cascara_id',
                'cuenta_contable_costo_transporte_pt_id', 'cuenta_contable_gasto_transporte_pt_id',
                'cuenta_contable_costo_transporte_pacas_id', 'cuenta_contable_gasto_transporte_pacas_id',
                'cuenta_contable_costo_transporte_envases_id', 'cuenta_contable_gasto_transporte_envases_id',
                'cuenta_contable_costo_transporte_fertilizantes_id', 'cuenta_contable_gasto_transporte_fertilizantes_id',
                'cuenta_contable_costo_transporte_suministros_id', 'cuenta_contable_gasto_transporte_suministros_id',
            ] as $k) {
                if ($c($k) !== '') {
                    $ctaCompraId = $c($k);
                    break;
                }
            }
        } elseif ($codIndicador === 2) {
            // Centro de Costo
            foreach ([
                'cuenta_contable_compra_gasto_admin_id',
                'cuenta_contable_compra_gasto_venta_id',
                'cuenta_contable_compra_gasto_prod_id',
            ] as $k) {
                if ($c($k) !== '') {
                    $ctaCompraId = $c($k);
                    break;
                }
            }
        } elseif ($codIndicador === 3) {
            // Energía Eléctrica
            if ($c('cuenta_contable_energia_prod_id') !== '') {
                $ctaCompraId = $c('cuenta_contable_energia_prod_id');
            } elseif ($c('cuenta_contable_energia_admi_id') !== '') {
                $ctaCompraId = $c('cuenta_contable_energia_admi_id');
            }
        }

        // Resolver producto/subfamilia, servicio, categoría, familia y material
        $prodObj = Producto::whereRaw('RTRIM(COD_PRODUCTO) = ?', [$codProductoIn])->first();
        if ($prodObj) {
            $codProducto = trim((string) $prodObj->COD_PRODUCTO);
            $nomProducto = trim((string) $prodObj->NOM_PRODUCTO);
        } else {
            $catProd = Categoria::whereRaw('RTRIM(COD_CATEGORIA) = ?', [$codProductoIn])->first();
            $codProducto = $catProd ? trim((string) $catProd->COD_CATEGORIA) : $codProductoIn;
            $nomProducto = $catProd ? trim((string) $catProd->NOM_CATEGORIA) : '';
        }

        $servObj    = ServicioContabilidad::whereRaw('RTRIM(COD_SERV_CONT) = ?', [$codServicioIn])->first();
        $catServObj = CategoriaServicioContabilidad::whereRaw('RTRIM(COD_CAT_SERV_CONT) = ?', [$codCatIn])->first();
        $famObj     = Categoria::whereRaw('RTRIM(COD_CATEGORIA) = ?', [$codFamiliaIn])->first();
        $matObj     = Categoria::whereRaw('RTRIM(COD_CATEGORIA) = ?', [$codMaterialIn])->first();

        $codCategoria = $catServObj ? trim((string) $catServObj->COD_CAT_SERV_CONT) : '';
        $nomCategoria = $catServObj ? trim((string) $catServObj->NOM_CATEGORIA) : '';
        $codServicio  = $servObj ? trim((string) $servObj->COD_SERV_CONT) : '';
        $nomServicio  = $servObj ? trim((string) $servObj->NOM_SERVICIO) : '';
        $codFamilia   = $famObj ? trim((string) $famObj->COD_CATEGORIA) : '';
        $nomFamilia   = $famObj ? trim((string) $famObj->NOM_CATEGORIA) : '';
        $codMaterial  = $matObj ? trim((string) $matObj->COD_CATEGORIA) : '';
        $nomMaterial  = $matObj ? trim((string) $matObj->NOM_CATEGORIA) : '';

        // Resolver cuentas principales
        $rel          = $this->sco_resolver_cuenta($c('cuenta_contable_rel_id'));
        $ter          = $this->sco_resolver_cuenta($c('cuenta_contable_ter_id'));
        $compra       = $this->sco_resolver_cuenta($ctaCompraId);
        $existNe      = $this->sco_resolver_cuenta($c('cuenta_contable_existencia_ne_id'));
        $exist        = $this->sco_resolver_cuenta($c('cuenta_contable_existencia_id'));
        $gasto        = $this->sco_resolver_cuenta($c('cuenta_contable_gasto_id'));
        $costo        = $this->sco_resolver_cuenta($c('cuenta_contable_costo_id'));
        $consumo      = $this->sco_resolver_cuenta($c('cuenta_contable_consumo_id'));
        $costoVtaNe   = $this->sco_resolver_cuenta($c('cuenta_contable_costo_venta_ne_id'));
        $terNe        = $this->sco_resolver_cuenta($c('cuenta_contable_ter_ne_id'));
        $relNe        = $this->sco_resolver_cuenta($c('cuenta_contable_rel_ne_id'));
        $costoVta     = $this->sco_resolver_cuenta($c('cuenta_contable_costo_venta_id'));
        $gastoNe      = $this->sco_resolver_cuenta($ctaGastoNeId);
        $costoNe      = $this->sco_resolver_cuenta($ctaCostoNeId);

        // Sincronizar destinos en CMP.CATEGORIA según indicador
        if ($codIndicador === 0) {
            $estCostoNe = $this->sco_resolver_cuenta($c('cuenta_contable_costo_ne_id'));
            $estGastoNe = $this->sco_resolver_cuenta($c('cuenta_contable_gasto_ne_id'));
            $paresCosto = [
                'CCA' => 'cuenta_contable_costo_cascara_id',
                'CPT' => 'cuenta_contable_costo_pt_id',
                'CCP' => 'cuenta_contable_costo_pacas_id',
                'CEE' => 'cuenta_contable_costo_envases_id',
                'CFA' => 'cuenta_contable_costo_fertilizantes_id',
                'CMS' => 'cuenta_contable_costo_suministros_id',
            ];
            foreach ($paresCosto as $abrev => $campo) {
                if ($estCostoNe['nro'] !== '') {
                    $this->sco_actualizar_categoria_estiba_transporte($empresaId, 'CGE', $abrev, $this->sco_resolver_cuenta($c($campo)), $costoNe['nro'], $usuarioId, $ahora);
                }
            }
            $paresGasto = [
                'GCA' => 'cuenta_contable_gasto_cascara_id',
                'GPT' => 'cuenta_contable_gasto_pt_id',
                'GCP' => 'cuenta_contable_gasto_pacas_id',
                'GEE' => 'cuenta_contable_gasto_envases_id',
                'GFA' => 'cuenta_contable_gasto_fertilizantes_id',
                'GMS' => 'cuenta_contable_gasto_suministros_id',
            ];
            foreach ($paresGasto as $abrev => $campo) {
                if ($estGastoNe['nro'] !== '') {
                    $this->sco_actualizar_categoria_estiba_transporte($empresaId, 'CGE', $abrev, $this->sco_resolver_cuenta($c($campo)), $gastoNe['nro'], $usuarioId, $ahora);
                }
            }
        } elseif ($codIndicador === 1) {
            $trCostoNe = $this->sco_resolver_cuenta($c('cuenta_contable_costo_transporte_ne_id'));
            $trGastoNe = $this->sco_resolver_cuenta($c('cuenta_contable_gasto_transporte_ne_id'));
            $paresCostoTr = [
                'CCA' => 'cuenta_contable_costo_transporte_cascara_id',
                'CPT' => 'cuenta_contable_costo_transporte_pt_id',
                'CCP' => 'cuenta_contable_costo_transporte_pacas_id',
                'CEE' => 'cuenta_contable_costo_transporte_envases_id',
                'CFA' => 'cuenta_contable_costo_transporte_fertilizantes_id',
                'CMS' => 'cuenta_contable_costo_transporte_suministros_id',
            ];
            foreach ($paresCostoTr as $abrev => $campo) {
                if ($trCostoNe['nro'] !== '') {
                    $this->sco_actualizar_categoria_estiba_transporte($empresaId, 'CGT', $abrev, $this->sco_resolver_cuenta($c($campo)), $trCostoNe['nro'], $usuarioId, $ahora);
                }
            }
            $paresGastoTr = [
                'GCA' => 'cuenta_contable_gasto_transporte_cascara_id',
                'GPT' => 'cuenta_contable_gasto_transporte_pt_id',
                'GCP' => 'cuenta_contable_gasto_transporte_pacas_id',
                'GEE' => 'cuenta_contable_gasto_transporte_envases_id',
                'GFA' => 'cuenta_contable_gasto_transporte_fertilizantes_id',
                'GMS' => 'cuenta_contable_gasto_transporte_suministros_id',
            ];
            foreach ($paresGastoTr as $abrev => $campo) {
                if ($trGastoNe['nro'] !== '') {
                    $this->sco_actualizar_categoria_estiba_transporte($empresaId, 'CGT', $abrev, $this->sco_resolver_cuenta($c($campo)), $trGastoNe['nro'], $usuarioId, $ahora);
                }
            }
        } elseif ($codIndicador === 2) {
            $ctaAdm = $this->sco_resolver_cuenta($c('cuenta_contable_compra_gasto_admin_id'));
            $ctaVta = $this->sco_resolver_cuenta($c('cuenta_contable_compra_gasto_venta_id'));
            $ctaPrd = $this->sco_resolver_cuenta($c('cuenta_contable_compra_gasto_prod_id'));
            $nroPrincipal = $ctaAdm['nro'] !== '' ? $ctaAdm['nro'] : ($ctaVta['nro'] !== '' ? $ctaVta['nro'] : $ctaPrd['nro']);

            $contadorCcc = Categoria::where('TXT_PREFIJO', '=', 'CCC')->count();
            $this->sco_upsert_categoria_ccc($empresaId, $nroPrincipal, 'ADMINISTRACION', $ctaAdm, $contadorCcc, $usuarioId, $ahora);
            $this->sco_upsert_categoria_ccc($empresaId, $nroPrincipal, 'VENTA', $ctaVta, $contadorCcc, $usuarioId, $ahora);
            $this->sco_upsert_categoria_ccc($empresaId, $nroPrincipal, 'PRODUCCION', $ctaPrd, $contadorCcc, $usuarioId, $ahora);
        } elseif ($codIndicador === 3) {
            $ctaEneProd = $this->sco_resolver_cuenta($c('cuenta_contable_energia_prod_id'));
            $ctaEneAdmi = $this->sco_resolver_cuenta($c('cuenta_contable_energia_admi_id'));
            $pctProd    = (int) ($p['porcentaje_producccion'] ?? 0);
            $pctAdmi    = (int) ($p['porcentaje_administracion'] ?? 0);
            $this->sco_actualizar_categoria_energia($empresaId, 'PRODUCCION', $ctaEneProd, $pctProd, $usuarioId, $ahora);
            $this->sco_actualizar_categoria_energia($empresaId, 'ADMINISTRACION', $ctaEneAdmi, $pctAdmi, $usuarioId, $ahora);
        }

        // Persistir en WEB.SERV_CONT_SERV_OSIRIS
        $llenar = static function (ServContServOsiris $bean) use (
            $codCategoria, $nomCategoria, $codServicio, $nomServicio,
            $codProducto, $nomProducto, $empresaId, $anio,
            $codMaterial, $nomMaterial, $codFamilia, $nomFamilia,
            $rel, $ter, $compra, $gasto, $costo, $exist, $costoVta, $consumo,
            $terNe, $relNe, $existNe, $costoVtaNe, $gastoNe, $costoNe,
            $indEstiba, $indTransporte, $indCentroCosto, $indEnergia
        ): void {
            $bean->COD_CAT_SERV_CONT                        = $codCategoria;
            $bean->TXT_CAT_SERV_CONT                        = $nomCategoria;
            $bean->COD_SERV_CONT                            = $codServicio;
            $bean->TXT_SERV_CONT                            = $nomServicio;
            $bean->COD_PRODUCTO                             = $codProducto;
            $bean->TXT_PRODUCTO                             = $nomProducto;
            $bean->COD_EMPR                                 = $empresaId;
            $bean->EJERCICIO                                = $anio;
            $bean->COD_TIPO_PRODUCTO                        = $codMaterial;
            $bean->TXT_TIPO_PRODUCTO                        = $nomMaterial;
            $bean->COD_CATEGORIA_PRODUCTO                   = $codFamilia;
            $bean->TXT_CATEGORIA_PRODUCTO                   = $nomFamilia;

            $bean->COD_CUENTA_VENTA_RELACIONADO             = $rel['id'];
            $bean->COD_CUENTA_VENTA_TERCERO                 = $ter['id'];
            $bean->COD_CUENTA_COMPRA                        = $compra['id'];
            $bean->COD_CUENTA_GASTO                         = $gasto['id'];
            $bean->COD_CUENTA_COSTO                         = $costo['id'];
            $bean->COD_CUENTA_EXISTENCIA                    = $exist['id'];
            $bean->COD_CUENTA_COSTO_VENTA                   = $costoVta['id'];
            $bean->COD_CUENTA_CONSUMO                       = $consumo['id'];
            $bean->COD_CUENTA_VENTA_TERCERO_NO_EMITIDA      = $terNe['id'];
            $bean->COD_CUENTA_VENTA_RELACIONADO_NO_EMITIDA  = $relNe['id'];
            $bean->COD_CUENTA_EXISTENCIA_NO_EMITIDA         = $existNe['id'];
            $bean->COD_CUENTA_COSTO_VENTA_NO_EMITIDA        = $costoVtaNe['id'];
            $bean->COD_CUENTA_GASTO_NO_EMITIDA              = $gastoNe['id'];
            $bean->COD_CUENTA_COSTO_NO_EMITIDA              = $costoNe['id'];

            $bean->NRO_CUENTA_VENTA_RELACIONADO             = $rel['nro'];
            $bean->NRO_CUENTA_VENTA_TERCERO                 = $ter['nro'];
            $bean->NRO_CUENTA_COMPRA                        = $compra['nro'];
            $bean->NRO_CUENTA_GASTO                         = $gasto['nro'];
            $bean->NRO_CUENTA_COSTO                         = $costo['nro'];
            $bean->NRO_CUENTA_EXISTENCIA                    = $exist['nro'];
            $bean->NRO_CUENTA_COSTO_VENTA                   = $costoVta['nro'];
            $bean->NRO_CUENTA_CONSUMO                       = $consumo['nro'];
            $bean->NRO_CUENTA_VENTA_TERCERO_NO_EMITIDA      = $terNe['nro'];
            $bean->NRO_CUENTA_VENTA_RELACIONADO_NO_EMITIDA  = $relNe['nro'];
            $bean->NRO_CUENTA_EXISTENCIA_NO_EMITIDA         = $existNe['nro'];
            $bean->NRO_CUENTA_COSTO_VENTA_NO_EMITIDA        = $costoVtaNe['nro'];
            $bean->NRO_CUENTA_GASTO_NO_EMITIDA              = $gastoNe['nro'];
            $bean->NRO_CUENTA_COSTO_NO_EMITIDA              = $costoNe['nro'];

            $bean->IND_ESTIBA                               = $indEstiba;
            $bean->IND_TRANSPORTE                           = $indTransporte;
            $bean->IND_CENTRO_COSTO                         = $indCentroCosto;
            $bean->IND_ENERGIA                              = $indEnergia;
        };

        if ($indGenerar === 1) {
            $existente = ServContServOsiris::whereRaw('RTRIM(COD_CAT_SERV_CONT) = ?', [$codCategoria])
                ->whereRaw('RTRIM(COD_PRODUCTO) = ?', [$codProducto])
                ->where('COD_EMPR', '=', $empresaId)
                ->where('EJERCICIO', '=', $anio)
                ->where('COD_ESTADO', '=', 1)
                ->first();

            if ($existente) {
                throw new \RuntimeException('Ya existe una configuración activa para este producto/subfamilia y categoría en el año ' . $anio . '.');
            }

            $bean = new ServContServOsiris();
            $bean->COD_SERV_CONT_SERV_OSIRIS = $this->gn_crear_id_maestra('WEB.SERV_CONT_SERV_OSIRIS', 'COD_SERV_CONT_SERV_OSIRIS');
            $llenar($bean);
            $bean->COD_USUARIO_CREA_AUD = $usuarioId;
            $bean->FEC_USUARIO_CREA_AUD = $ahora;
            $bean->COD_ESTADO           = $codEstado;
            $bean->save();

            return $bean;
        }

        $bean = $this->sco_obtener_registro($codRegistro, $empresaId);
        if (!$bean) {
            throw new \RuntimeException('El registro que intenta modificar no existe o no pertenece a la empresa activa.');
        }

        if ($indGenerar === 3) {
            $bean->COD_ESTADO = 0;
        } else {
            $llenar($bean);
            $bean->COD_ESTADO = $codEstado;
        }

        $bean->COD_USUARIO_MODIF_AUD = $usuarioId;
        $bean->FEC_USUARIO_MODIF_AUD = $ahora;
        $bean->save();

        return $bean;
    }
}
