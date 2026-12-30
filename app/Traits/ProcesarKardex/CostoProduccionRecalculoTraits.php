<?php

namespace App\Traits\ProcesarKardex;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;

use App\Models\SaldoInicialKardex;
use App\Models\WebKardexSaldo;
use App\Models\CostoProduccionDetalle;
use Excel;
use DateTime;
use PDO;

trait CostoProduccionRecalculoTraits
{

    public function ListarEnergiaMes($tipo,$cod_empr,$cod_centro,$fec_ini, $fec_fin, $proceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ENERGIA_MES @TIPO = ?,@COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
          
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $fec_fin ,PDO::PARAM_STR);   
        $stmt->bindParam(6, $proceso ,PDO::PARAM_STR);                 
        $stmt->execute();
        return $stmt;
    }

    public function ListarProduccionPTSUBHC($cod_empr,$cod_centro,$fec_ini, $fec_fin,$codProceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PRODUCCION_PT_SUB @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @COD_PROCESO = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $codProceso ,PDO::PARAM_STR);               
        $stmt->execute();
        return $stmt;
    }

    public function ListarCostoEnvaseBobProduccion($codProduccion){      
        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.COSTO_ENVASE_PRODUCCION @COD_PRODUCCION = ?');                
        $stmt->bindParam(1, $codProduccion  ,PDO::PARAM_STR);             
        $stmt->execute();
        return $stmt;
    }

    public function ListarFleteKx($tipo,$cod_empr,$cod_centro,$fec_ini, $fec_fin){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.COSTO_FLETE_KX @TIPO = ?,@COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?');
                
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $fec_fin ,PDO::PARAM_STR);               
        $stmt->execute();
        return $stmt;
    }

    public function ListarEstibaKx($tipo,$cod_empr,$cod_centro,$fec_ini, $fec_fin){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.COSTO_ESTIBA_KX @TIPO = ?,@COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?');
                
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $fec_fin ,PDO::PARAM_STR);               
        $stmt->execute();
        return $stmt;
    }
    public function ListarProduccionTotalProcesos($tipo,$cod_empr,$cod_centro,$fec_ini, $fec_fin){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PRODUCCION_TOTAL_MES @TIPO = ?,@COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?');
                
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $fec_fin ,PDO::PARAM_STR);               
        $stmt->execute();
        return $stmt;
    }

     public function ListarServiciosFacturacion($tipo,$cod_empr,$cod_centro,$fec_ini, $fec_fin, $proceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.SERVICIOS_FACTURADOS_KX @TIPO = ?,@COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
                
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $fec_fin ,PDO::PARAM_STR);  
        $stmt->bindParam(6, $proceso ,PDO::PARAM_STR);                
        $stmt->execute();
        return $stmt;
    }

     public function ListarMaterialesAuxiliares($tipo = 'I', $cod_empr = '', $cod_centro = '', $fec_ini = '', $fec_fin = '', $proceso = ''){
        $sql = "
            SELECT 
                c.COD_EMPR,
                MONTH(c.FEC_MOV) AS NRO_MES,
                c.COD_CENTRO,
                c.FEC_MOV AS FEC_EMISION_DOC,
                CASE 
                    WHEN CHARINDEX('-', s.SERIE_DOCUMENTO) > 0 THEN LEFT(s.SERIE_DOCUMENTO, CHARINDEX('-', s.SERIE_DOCUMENTO) - 1) 
                    ELSE ISNULL(s.SERIE_DOCUMENTO, '') 
                END AS SERIE_DOC,
                CASE 
                    WHEN CHARINDEX('-', s.SERIE_DOCUMENTO) > 0 THEN SUBSTRING(s.SERIE_DOCUMENTO, CHARINDEX('-', s.SERIE_DOCUMENTO) + 1, LEN(s.SERIE_DOCUMENTO)) 
                    ELSE '' 
                END AS NUMERO_DOC,
                c.COD_PRODUCTO,
                ISNULL(NULLIF(s.NOM_PRODUCTO, ''), ISNULL(p.NOM_PRODUCTO, '')) AS NOM_PRODUCTO,
                c.CANTIDAD_CONSUMIDA AS CAN_PRODUCTO,
                c.CAN_COSTO AS CAN_PRECIO_COSTO,
                (c.CANTIDAD_CONSUMIDA * c.CAN_COSTO) AS CAN_TOTAL_SERV,
                (c.CANTIDAD_CONSUMIDA * c.CAN_COSTO) AS CAN_TOTAL,
                ISNULL(s.NRO_DOCUMENTO, '') AS RUC_PROVEEDOR,
                ISNULL(s.TXT_EMPR_EMISOR, '') AS PROVEEDOR,
                ISNULL(s.SERIE_DOCUMENTO, '') AS FACTURA_ORIGEN_DOC,
                ISNULL(s.NRO_DOCUMENTO, '') AS FACTURA_ORIGEN_RUC,
                ISNULL(s.TXT_EMPR_EMISOR, '') AS FACTURA_ORIGEN_PROVEEDOR,
                ISNULL(NULLIF(s.NOM_PRODUCTO, ''), ISNULL(p.NOM_PRODUCTO, '')) AS GLOSA_DOC,
                'CONSUMO MATERIALES' AS TXT_NOMBRE_SERVICIO,
                c.COD_PRODUCTO AS COD_SERVICIO,
                ISNULL(c.COD_ORDEN, '') AS COD_PRODUCCION,
                'MATERIALES AUXILIARES' AS PROCESO,
                c.PROCESO AS PROCESO_DETALLE
            FROM dbo.tb_ConsumoMatAux(NOLOCK) c
            LEFT JOIN dbo.tb_SaldoDocMatAux(NOLOCK) s ON c.ID_SALDO_DOC = s.ID
            LEFT JOIN ALM.PRODUCTO(NOLOCK) p ON c.COD_PRODUCTO = p.COD_PRODUCTO
            WHERE c.COD_EMPR = ?
              AND c.COD_CENTRO = IIF(? <> '', ?, c.COD_CENTRO)
              AND c.FEC_MOV BETWEEN ? AND ?
              AND ISNULL(REPLACE(c.PROCESO, ' ', ''), '') NOT IN ('GASTOSADMINISTRATIVOS', 'GASTOSVENTAS')
              AND (
                    CASE 
                        WHEN ? = 'IACHEM0000010394' AND ? = 'CEN0000000000002' THEN 'MEZCLAARTESANAL'
                        WHEN REPLACE(c.PROCESO, ' ', '') IN ('CIF', 'ACTIVOS') THEN 'PILADO'
                        ELSE REPLACE(c.PROCESO, ' ', '')
                    END = IIF(? <> '', REPLACE(?, ' ', ''), REPLACE(c.PROCESO, ' ', ''))
              )
            ORDER BY c.FEC_MOV, ISNULL(NULLIF(s.NOM_PRODUCTO, ''), ISNULL(p.NOM_PRODUCTO, ''))
        ";

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare($sql);
        $stmt->execute([$cod_empr, $cod_centro, $cod_centro, $fec_ini, $fec_fin, $cod_empr, $cod_centro, $proceso, $proceso]);
        return $stmt;
    }

     public function ListarServiciosCif($tipo,$cod_empr,$cod_centro,$fec_periodo, $proceso,$fecha_ini= '1900-01-01', $fecha_fin= '1900-01-01'){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC web.servicio_cif_produccion @TIPO = ?,@COD_EMPR = ?,@COD_CENTRO = ?, @FEC_PERIODO = ?, @PROCESO = ?, @FEC_INI = ?, @FEC_FIN = ?');
                
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro  ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_periodo ,PDO::PARAM_STR);  
        $stmt->bindParam(5, $proceso ,PDO::PARAM_STR);                
        $stmt->bindParam(6, $fecha_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(7, $fecha_fin ,PDO::PARAM_STR);                  
        $stmt->execute();
        return $stmt;
    }


    public function RecalcularCostoProduccion_Unitario($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$codProduccion,$fec_emision, 
                                                            $total_kg_producido_todo_mes, $total_kg_producido_mes,$totalsueldopagadomes, $totaldepreciacionmes, $mat_aux_cif, $fle_est_cif, $totalenergiames){

        // Desactivar registros de corridas previas para esta producción en WEB.COSTO_PRODUCCION_DETALLE
        if (!empty($codProduccion)) {
            DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                ->where('produccion_id', $codProduccion)
                ->delete();
        }

        $anio = date("Y", strtotime($fecha_ini));
        $mes = date("m", strtotime($fecha_ini));
        
        $total_flete = 0;
        $total_estiba = 0;


        $periodo =  $anio . $mes;
        $mat_prima              =   $this->ListarMateriaPrimaPromedio($cod_empr,$cod_centro,$fec_hora,$codProceso,$codProduccion);
        static $sevicios_cif_cache = [];
        static $mat_aux_cache = [];
        $cache_key = "{$cod_empr}_{$cod_centro}_{$fecha_ini}_{$fecha_fin}_{$codProceso}";

        if (!isset($sevicios_cif_cache[$cache_key])) {
            $sevicios_cif_cache[$cache_key] = $this->ListarServiciosCif('S',$cod_empr,$cod_centro,$fecha_ini,$codProceso)->fetchAll(PDO::FETCH_ASSOC);
        }
        $sevicios_cif = $sevicios_cif_cache[$cache_key];

        if (!isset($mat_aux_cache[$cache_key])) {
            $mat_aux_cache[$cache_key] = $this->ListarMaterialesAuxiliares('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);
        }
        $mat_aux = $mat_aux_cache[$cache_key];
        
        // Obtenemos envases dde servicos 
        $env_prdc               =   $this->ListarCostoEnvaseBobProduccion($codProduccion); // solo para zonas
        $total_envases = 0;
        $total_bobinas  = 0;
        foreach ($env_prdc as $item) {
            IF($item['TIPO_KX'] == 'ENVASES' ){
                $total_envases += $item['TOTAL'];
            }ELSEIF($item['TIPO_KX'] == 'BOBINAS' ){
                $total_bobinas += $item['TOTAL'];
            }
        }


        // $cos_vincu              =   $this->ListarCostosVinculadoPromedio($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$codProduccion);
        // $mat_aux                =   $this->ListarMaterialesAuxiliares($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        //  $energia                =   $this->ListarEnergiaPromedio('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        // $man_obra               =   $this->ListarManoObraProcesoPromedio('S',$cod_empr,$cod_centro,$periodo,$codProceso);
        // $depreciacion           =   $this->ListarDepreciacionProcesoPromedio('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        // $prdc_mes               =   $this->ListarProduccionPTSUBHora('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        // $prdc_mes_todo          =   $this->ListarProduccionTotalProcesos('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin);
        // $env_prdc               =   $this->ListarCostoEnvaseProduccion($codProduccion);
        
        // $flete               =   $this->ListarFleteKx('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin); // S: solo suma            
        // foreach ($flete as $item) {
        //     $total_flete += $item['TOTAL'];
        // } 
        // $estiba              =   $this->ListarEstibaKx('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin); // S: solo suma
        // foreach ($estiba as $item) {
        //     $total_estiba += $item['TOTAL'];
        // }

    
		$funcion 				 = 	$this;

        // Agrupar productos por categoría
        $g_producto = [];
        $g_productoCV = [];
        $g_venta = [];
        $g_ptsub = [];
        $g_envprdc = [];

        $total_kg_producido = 0;
        $total_mp = 0;
        $total_cv = 0;
        $total_mo = 0;
        $total_inversion = 0;
        
        $total_costo_produccion = 0;
        //$total_kg_producido_mes = 0;
       // $total_kg_producido_todo_mes = 0;
        $total_serv_facturado = 0;

        $dataTotalKg[] = 0;
        $dataTotalPrecio[] = 0;
        
        // foreach ($prdc_mes as $item) {
        //    $total_kg_producido_mes += $item['CAN_KG'];
        // } 

        // foreach ($env_prdc as $item) {
        //     $producto = $item['NOM_PRODUCTO'];
            
        //     if (!isset($g_envprdc[$producto])) {
        //         $g_envprdc[$producto] = 0;
        //     }
        //     $g_envprdc[$producto] += $item['COSTO_ENVASE'];
        // } 

        $nro_item = 0;
        foreach ($mat_prima as $item) {
            // $cod_pro = $item['COD_PRODUCTO'];
            // $cod_cen = $item['COD_CENTRO'];
            // $g_producto[$cod_pro][$cod_cen][] = $item;
            $nro_item += 1;    

            if($item['IND_IN_OUT'] == 'I'){
                // Obtenemos el costo del saldo del kardex al momento
                $costo = $item["costo_uni"];
                $costo_tot = 0;

                //$costo = $item["PRECIO_MERCADO"];
                //$kxs   = $this->ObtenerKardexSaldo($cod_empr,$cod_centro, $item["COD_PRODUCTO"], $codProceso);
                //if($kxs) { $costo = $kxs->costo_uni; }
                if($costo == 0 ) { $costo = $item["PRECIO_MERCADO"]; }

                if($costo == 0 ) { $costo = $item["precio_mer"]; }
                // if ($costo == 0) { 
                //     $costo = $item["precio_mer"] ?? 0; 
                // }

                if($costo == 0 ) {
                    $msgErr = "No se encontró costo de materia prima en kardex saldo (Producción: {$codProduccion} | Empresa: {$cod_empr} | Centro: {$cod_centro} | Producto: " . ($item["COD_PRODUCTO"] ?? '') . " | Proceso: {$codProceso}).";
                    \Illuminate\Support\Facades\Log::error($msgErr);
                    throw new \RuntimeException($msgErr);
                }
                $costo_tot = $item['CAN_KG'] * $costo;
                $total_mp += $costo_tot;
                
                $this->GuardarCostoProduccionDetalle($codProduccion,"CP","MPR",$item['COD_PRODUCTO'],$nro_item,$item['CAN_KG'],$costo,$fec_emision);
                $total_inversion = $total_inversion + $costo_tot; //$item['CAN_PRECIO_COSTO'];
            } else{
                $nombre = $item['NOM_PRODUCTO'];
                if (!isset($dataTotalKg[$nombre])) {
                    $dataTotalKg[$nombre]['can_kg'] = 0;
                    $dataTotalKg[$nombre]['precio_mercado'] = 0;
                    $dataTotalKg[$nombre]['producto_id'] = '';
                }
                $dataTotalKg[$nombre]['can_kg'] += $item['CAN_KG'];
                $dataTotalKg[$nombre]['precio_mercado'] = $item['PRECIO_MERCADO'];
                $dataTotalKg[$nombre]['producto_id'] = $item['COD_PRODUCTO'];

                $this->GuardarCostoProduccionDetalle($codProduccion,"CU","PKG",$item['COD_PRODUCTO'],$nro_item,$dataTotalKg[$nombre]['can_kg'],$item['PRECIO_MERCADO'],$fec_emision);

                $total_kg_producido += $item['CAN_KG'];
            }       
        }    

        // 0. Prorrateo e inserción de Descuento/Materia Prima de Cascarilla si el proceso es PILADO o COMPACTADO (Modo 1)
        $proc_clean_casc = str_replace(' ', '', strtoupper($codProceso));
        if ($proc_clean_casc === 'PILADO' || $proc_clean_casc === 'COMPACTADO') {
            $cod_centro_query = !empty($cod_centro) ? $cod_centro : '';
            $sqlCasc = "
                SELECT ISNULL(SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO), 0) AS COSTO_CASCARILLA 
                FROM ALM.REGISTRO_KARDEX(NOLOCK) 
                WHERE TIPO_KX = 'CASCARILLA'
                  AND TIPO = 'E'
                  AND FEC_EMISION BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
                  AND COD_EMPR = CAST(? AS VARCHAR(16))
                  AND OPERACION IN ('INGRESO PRODUCCION', 'INGRESO DE CASCARILLA PARA COMPACTADO')
                  AND COD_ACTIVO = 1
            ";
            $paramsCasc = [$fecha_ini, $fecha_fin, $cod_empr];
            if ($cod_centro_query !== '') {
                $sqlCasc .= " AND COD_CENTRO = CAST(? AS VARCHAR(16)) ";
                $paramsCasc[] = $cod_centro_query;
            }
            $casc_row = DB::connection('sqlsrv')->select($sqlCasc, $paramsCasc);
            
            $costo_cascarilla_total = !empty($casc_row) ? floatval($casc_row[0]->COSTO_CASCARILLA) : 0.00;
            
            if ($costo_cascarilla_total > 0 && $total_kg_producido_mes > 0) {
                // Prorrateo de cascarilla para esta OP
                $descuento_casc_op = ($costo_cascarilla_total / $total_kg_producido_mes) * $total_kg_producido;
                
                if ($descuento_casc_op > 0) {
                    $nro_item += 1;
                    $costo_unitario_casc_op = $total_kg_producido > 0 ? ($descuento_casc_op / $total_kg_producido) : 0;
                    if ($proc_clean_casc === 'PILADO') {
                        // En PILADO: Registramos como MPR con valor negativo (descuento)
                        $this->GuardarCostoProduccionDetalle(
                            $codProduccion, "CP", "MPR", 'PRD0000000002138', $nro_item, -$total_kg_producido, $costo_unitario_casc_op, $fec_emision
                        );
                        $total_mp -= $descuento_casc_op;
                        $total_inversion -= $descuento_casc_op;
                    } else {
                        // En COMPACTADO: Registramos como MPR con valor positivo (materia prima cascarilla consumida)
                        $this->GuardarCostoProduccionDetalle(
                            $codProduccion, "CP", "MPR", 'PRD0000000002138', $nro_item, $total_kg_producido, $costo_unitario_casc_op, $fec_emision
                        );
                        $total_mp += $descuento_casc_op;
                        $total_inversion += $descuento_casc_op;
                    }
                }
            }
        }
        

        // Procesamos la energia
        // $propocion = 0;
        // foreach ($energia as $item) {    
        //     $propocion += $item['PROPORCION'];
        // }       
        // $total_energia_prod = $propocion * $total_kg_producido;
        // $total_cv = $total_cv + $total_energia_prod;
        // $this->GuardarCostoProduccionDetalle($codProduccion,"CP","ENE","ENERGIA",$nro_item,$total_energia_prod,0);        
        // $total_energia_prod_mes = 0;
        // foreach ($energia as $item) {    
        //     $total_energia_prod_mes += $item['CAN_TOTAL_SOLES'];
        // }       
        $factorEnergia =  $totalenergiames / $total_kg_producido_mes;
        $total_energia_prod = $factorEnergia * $total_kg_producido;
        $total_cv = $total_cv + $total_energia_prod;
        $this->GuardarCostoProduccionDetalle($codProduccion,"CP","ENE","ENERGIA",$nro_item,$total_energia_prod,$factorEnergia,$fec_emision);

        // Procesmos mano de obra vinculados
        // $totalsueldopagadomes = 0;
        // foreach ($man_obra as $item) {
        //     //$propocion += $item['PROPORCION'];
        //     $totalsueldopagadomes += $item['IMPORTE'];
        // }                       
        $factorManoObra =  $totalsueldopagadomes / $total_kg_producido_mes;
        $total_manoobra_prod = $factorManoObra * $total_kg_producido;
        //$total_manoobra_prod = $propocion * $total_kg_producido;
        $total_cv = $total_cv + $total_manoobra_prod;
        $this->GuardarCostoProduccionDetalle($codProduccion,"CP","MNO","MANO_OBRA",$nro_item,$total_manoobra_prod,0,$fec_emision);
      
        // Agregamos Envases
        $tot_envases = $total_envases ?? 0;
        if($tot_envases>0){
            $total_cv = $total_cv + $tot_envases;
            $this->GuardarCostoProduccionDetalle($codProduccion,"CP","ENV","ENVASES",$nro_item,$tot_envases,0,$fec_emision);
        }
        // Agregamos Bobinas
        $tot_bobinas = $total_bobinas ?? 0;
        if($tot_bobinas>0){
            $total_cv = $total_cv + $tot_bobinas;
            $this->GuardarCostoProduccionDetalle($codProduccion,"CP","BOB","BOBINAS",$nro_item,$tot_bobinas,0,$fec_emision);
        }

        // Procesamos depreciacion
        // $totaldepreciacionmes = 0;
        // foreach ($depreciacion as $item) {    
        //     $totaldepreciacionmes += $item['CAN_TOTAL'];
        // }                        
        $factorDepreciacion =  $totaldepreciacionmes / $total_kg_producido_mes;
        $total_depreciacion = $factorDepreciacion * $total_kg_producido;
        //$total_manoobra_prod = $propocion * $total_kg_producido;
        $total_cv = $total_cv + $total_depreciacion;
        $this->GuardarCostoProduccionDetalle($codProduccion,"CP","DEP","DEPRECIACION",$nro_item,$total_depreciacion,0,$fec_emision);


        // Procesmos costos vinculados
        $total_cif = 0;
        $nro_item = 0;
        foreach ($sevicios_cif as $item) {    
            //$total_cif = $total_cif + $item['saldo'];                        
            $factor= $item['saldo'] / $total_kg_producido_mes;
            if (stripos((string)$factor, 'e') !== false) {
                $factor = sprintf('%.10f', $factor);
            }            
            $total_cif = $factor * $total_kg_producido;
            $total_cv = $total_cv + $total_cif;
            $nro_item += 1;    

            $codServ = $item['COD_SERVICIO'] ?? substr($item['nombre'] ?? 'SERVICIO CIF', 0, 16);
            $nomServ = $item['nombre'] ?? 'SERVICIO CIF';
            $this->GuardarCostoProduccionDetalle($codProduccion,"CP","CSV",$codServ,$nro_item,$total_cif,$factor,$fec_emision,$nomServ);
        }   
        
        // foreach ($cos_vincu as $item) {    
        //     $total_cv = $total_cv + $item['CAN_TOTAL_SERV'];
        //     $this->GuardarCostoProduccionDetalle($codProduccion,"CP","CSV",$item['COD_SERVICIO'],$nro_item,$item['CAN_TOTAL_SERV'],0);
        // }   

        // Procesamos materiales auxiliares directos
        $tot_mat_aux = 0;
        foreach ($mat_aux as $item) {    
            $tot_mat_aux += $item['CAN_TOTAL'];
        }           
        $factorMatAux = $total_kg_producido_mes > 0 ? ($tot_mat_aux / $total_kg_producido_mes) : 0;
        if (stripos((string)$factorMatAux, 'e') !== false) {
            $factorMatAux = sprintf('%.10f', $factorMatAux);
        }
        $total_mat_aux = $factorMatAux * $total_kg_producido;

        if ($total_mat_aux > 0) {
            $total_cv += $total_mat_aux;
            $nro_item += 1;
            $this->GuardarCostoProduccionDetalle($codProduccion, "CP", "AUX", "MATERIALES_AUX", $nro_item, $total_mat_aux, $factorMatAux, $fec_emision, "MATERIALES AUXILIARES DIRECTOS");
        }

        // Materiales Auxiliares CIF desglosados (todo lo que sea CIF a PILADO)
        if ($codProceso == 'PILADO' && !empty($mat_aux_cif)) {
            foreach ($mat_aux_cif as $item) {    
                $factorMatAuxCif = $total_kg_producido_mes > 0 ? ($item['saldo'] / $total_kg_producido_mes) : 0;
                if (stripos((string)$factorMatAuxCif, 'e') !== false) {
                    $factorMatAuxCif = sprintf('%.10f', $factorMatAuxCif);
                }            
                $total_mat_aux_cif = $factorMatAuxCif * $total_kg_producido;
                $total_cv += $total_mat_aux_cif;
                $nro_item += 1;
                $nombreMatAuxCif = $item['TXT_NOMBRE_SERVICIO'] ?? ($item['nombre'] ?? 'MAT. AUX. CIF');
                $codMatAux = $item['COD_SERVICIO'] ?? substr($nombreMatAuxCif, 0, 16);
                $this->GuardarCostoProduccionDetalle($codProduccion, "CP", "AUX", $codMatAux, $nro_item, $total_mat_aux_cif, $factorMatAuxCif, $fec_emision, $nombreMatAuxCif);
            }   
        }

        // Flete y Estiba CIF desglosados (se prorratea a todos los procesos excepto COMPACTADO)
        if ($codProceso !== 'COMPACTADO' && !empty($fle_est_cif)) {
            foreach ($fle_est_cif as $item) { 
                $factorFleEstCif = $total_kg_producido_todo_mes > 0 ? ($item['saldo'] / $total_kg_producido_todo_mes) : 0;
                if (stripos((string)$factorFleEstCif, 'e') !== false) {
                    $factorFleEstCif = sprintf('%.10f', $factorFleEstCif);
                }
                $total_fle_est_cif = $factorFleEstCif * $total_kg_producido;
                $total_cv += $total_fle_est_cif;
                $nro_item += 1;
                $nombreFleEstCif = $item['TXT_NOMBRE_SERVICIO'] ?? ($item['nombre'] ?? 'FLETE Y ESTIBA CIF');
                $codFleEst = $item['COD_SERVICIO'] ?? substr($nombreFleEstCif, 0, 16);
                $this->GuardarCostoProduccionDetalle($codProduccion, "CP", "FYE", $codFleEst, $nro_item, $total_fle_est_cif, $factorFleEstCif, $fec_emision, $nombreFleEstCif);
            }   
        }

        // ESTIBAS
        // if ($total_estiba <> 0) {  
        //     $factor =  $total_estiba / $total_kg_producido_todo_mes;
        //     $estiba_proporcion = $factor * $total_kg_producido;
        //     $total_cv += $estiba_proporcion;
        //     $this->GuardarCostoProduccionDetalle($codProduccion,"CP","EST","ESTIBA",$nro_item,$total_estiba,$estiba_proporcion);
        // }
        // // FLETE
        // if ($total_flete <> 0) {  
        //     $factor =  $total_flete / $total_kg_producido_todo_mes;
        //     $flete_proporcion = $factor * $total_kg_producido;
        //     $total_cv += $flete_proporcion;
        //     $this->GuardarCostoProduccionDetalle($codProduccion,"CP","FLE","FLETE",$nro_item,$total_flete,$flete_proporcion);
        // }
        // SERVICIOS FACTURADOS
        // $total_serv_fact =0 ;
        // if ($total_serv_facturado <> 0) {   // no deberia entrar porque ya no se considera
        //     $factor =  $total_serv_facturado / $total_kg_producido_todo_mes;
        //     $serv_fact_proporcion = $factor * $total_kg_producido;
        //     $total_serv_fact += $serv_fact_proporcion;
        //     $this->GuardarCostoProduccionDetalle($codProduccion,"CP","FAC","SERV_FACT",$nro_item,$total_serv_facturado,$serv_fact_proporcion);
        // }


        $total_costo_produccion = $total_mp + $total_cv + $total_mo; 
        //VALIDAMOS SI total_costo_produccion SALE NEGACTIVO, MOSTRAMOS ERROR
        if($total_costo_produccion < 0 ){
            $msgErr = "Error: el costo de producción salió negativo ({$total_costo_produccion}). Empresa: {$cod_empr} - Centro: {$cod_centro} - Proceso: {$codProceso} - Producción: {$codProduccion} (MP: {$total_mp}, CV: {$total_cv}, MO: {$total_mo}).";
            \Illuminate\Support\Facades\Log::error($msgErr);
            throw new \RuntimeException($msgErr);
        }

        // Determinacion Precio de Venta X KG 
        // $data_Venta              =   $this->ListarVentasPTSUBPrdcHora($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$codProduccion);
        // foreach ($data_Venta as $det) {
        //     // $cod_pro = $item['COD_PRODUCTO'];
        //     // $cod_cen = $item['COD_CENTRO'];
        //     // $g_venta[$cod_pro][$cod_cen][] = $item;
        //     $nombre       = $det['TXT_NOMBRE_PRODUCTO'];
        //     $precio_total = $det['CAN_COSTO_TOT'];
        //     $cantidad_venta = $det['PESO_MAT'];

        //     if (!isset($dataTotalPrecio[$nombre])) {
        //         $dataTotalPrecio[$nombre]['cant_producto'] = 0;
        //         $dataTotalPrecio[$nombre]['subtotal'] = 0;
        //         $dataTotalPrecio[$nombre]['total'] = '';
        //     }

        //     $dataTotalPrecio[$nombre]['cant_producto'] += $cantidad_venta;
        //     $dataTotalPrecio[$nombre]['subtotal'] += $precio_total;
        //     $dataTotalPrecio[$nombre]['total'] = $dataTotalPrecio[$nombre]['subtotal'] / $dataTotalPrecio[$nombre]['cant_producto'];   
            
        //     $this->GuardarCostoProduccionDetalle($codProduccion,"CU","PXP",$det['COD_PRODUCTO'],$nro_item,$cantidad_venta,$precio_total);
        // }    
        //dd($dataTotalKg,$dataTotalPrecio );

         $totalVentaxProd = []; // inicializa arreglo para el producto

        foreach($dataTotalKg as $producto => $item){  
            if (is_array($item) && isset($item['producto_id'])) {
             
                $kg = $item['can_kg'] ?? 0;                   
                $precio = $item['precio_mercado'] ?? 0;                       
                
                //if (array_key_exists($producto, $dataTotalPrecio)) {
                // if (isset($dataTotalPrecio[$producto])) {
                //     $datos = $dataTotalPrecio[$producto];
                //     $precio = $datos['total'] ?? 0;
                // }

                if ($precio == 0) { // buscamos la ultima venta des ese producto
                   $pre = $this->ObtemerUltimoPrecio($cod_empr,$cod_centro,$item['producto_id']);                   
                     foreach ($pre as $pobj) {
                        $precio = $pobj['PRE_UNI'];                        
                    }  
                }
                
                //$precio = ($precio == 0) ? 1.1 : $precio; // en caso no entuentre le pongo 1.1 de prueba
                
                if($precio == 0 ) {
                    $msgErr = "No se encontró precio en kardex saldo (Producción: {$codProduccion} | Empresa: {$cod_empr} | Centro: {$cod_centro} | Producto: " . ($item['producto_id'] ?? ($item['COD_PRODUCTO'] ?? '')) . ").";
                    \Illuminate\Support\Facades\Log::error($msgErr, ['item' => $item]);
                    throw new \RuntimeException($msgErr);
                }

                $total = $kg * $precio;   
                if (!isset($totalVentaxProd[$producto])) {
                    $totalVentaxProd[$producto] = 0;
                }
                $totalVentaxProd[$producto] = $total;
                
                $this->GuardarCostoProduccionDetalle($codProduccion,"CU","VTP",$item['producto_id'],$nro_item,$kg,$precio,$fec_emision);
            }
        }

        //$factor = $totalVentaxProd == 0 ? 0 : $total_costo_produccion / array_sum($totalVentaxProd);        
        $sumVentas = is_array($totalVentaxProd) ? array_sum($totalVentaxProd) : 0;
        $factor = $sumVentas == 0 ? 0 : $total_costo_produccion / $sumVentas;

        $this->GuardarCostoProduccionDetalle($codProduccion,"CU","FAC","FACTOR",$nro_item,array_sum($totalVentaxProd),$total_costo_produccion,$fec_emision);
    
        $AjusteVentaxPro = [];                    
        foreach($dataTotalKg as $producto => $item){  
            if (is_array($item) && isset($item['precio_mercado'])) {                                  
                $pre = $factor;
                $ven = $totalVentaxProd[$producto] ?? 0;    
                $total = $pre * $ven;
            
                // Guardar total mensual por producto
                if (!isset($AjusteVentaxPro[$producto])) {
                    $AjusteVentaxPro[$producto] = 0;
                }
                $AjusteVentaxPro[$producto] += $total;
                            
                $this->GuardarCostoProduccionDetalle($codProduccion,"CU","AFV",$item['producto_id'],$nro_item,$pre,$ven,$fec_emision);
            }
        }

        $totalAjuste = array_sum($AjusteVentaxPro); // SUMATORIA PARA HALLAR EL FACTOR Y PRORRRATEAR EL COSTO DE PRODUCCION
        foreach($dataTotalKg as $producto => $item){   

            if (isset($item['producto_id'])) {    

                $pre = $AjusteVentaxPro[$producto] ?? 0;
                $prd_kg = $item['can_kg'] ?? 0;  

                if ($prd_kg == 0) {
                    $total = 0;
                }else{
                    $total = $pre / $prd_kg; 
                }          
                
                $this->GuardarCostoProduccionDetalle($codProduccion,"CU","PKA",$item['producto_id'],$nro_item,$prd_kg,$pre,$fec_emision);

                // factor de venta
                // $factorVenta = $totalVentaxProd[$producto] ?? 0;
                // $factorVenta = $totalAjuste == 0 ? 0 : $factorVenta / $totalAjuste;

                // $prorrateo = $factorVenta * $total_inversion;
                // $this->GuardarCostoProduccionDetalle($codProduccion,"CU","FVT",$item['producto_id'],$nro_item,$factorVenta,$total_inversion);
                

                // recalculamos el precio unitario
                 $costotot_temp = $prd_kg * $total; 
                // $costotot_temp += $prorrateo;
                // $total = $costotot_temp / $prd_kg; // Para guardar el nuevo precio unitario, despues se actualiza
               
                // $this->GuardarCostoProduccionDetalle($codProduccion,"CU","PKP",$item['producto_id'],$nro_item,$costotot_temp,$total);
                
                // Agramos costo de envases
                $cos_env = $g_envprdc[$producto] ?? 0;
                $costotot_temp += $cos_env;
                $this->GuardarCostoProduccionDetalle($codProduccion,"CU","ENV",$item['producto_id'],$nro_item,$cos_env,$total,$fec_emision);

                $total = $costotot_temp / $prd_kg; // nuevo precio unitario
                $this->GuardarCostoProduccionDetalle($codProduccion,"CU","PKE",$item['producto_id'],$nro_item,$costotot_temp,$total,$fec_emision);
 
                //dd($cod_empr,$cod_centro,$item['producto_id'], $codProceso, $fec_emision,$total, $codProduccion);
                
                $this->GuardarCostoMPUnitario($cod_empr,$cod_centro,$item['producto_id'],
                                                        $codProceso,$codProduccion, $fec_emision,$total);
                
                //$this->ActualizarCostoKardexSaldo($cod_empr, $cod_centro, $item["producto_id"], $codProceso, $total);
            }           
            
        }
        
    }

   

}