<?php

namespace App\Traits\ProcesarKardex;

use Illuminate\Support\Facades\DB;
use PDO;

trait CostoProduccionRecalculoCostoServTraits
{
    public function ListarServiciosFacturacionPorcentaje($cod_empr,$cod_centro,$fec_ini, $fec_fin, $proceso){    

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.SERVICIOS_FACTURADO_PORCENTAJE @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);  
        $stmt->bindParam(5, $proceso ,PDO::PARAM_STR);                
        $stmt->execute();
        return $stmt;
    }


    public function ListarCostoProduccionCalculado($tipo,$cod_empr,$cod_centro,$fec_ini, $fec_fin, $proceso){    

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.obtener_costo_produccion @TIPO = ?, @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
                
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $fec_fin ,PDO::PARAM_STR);  
        $stmt->bindParam(6, $proceso ,PDO::PARAM_STR);                
        $stmt->execute();
        return $stmt;
    }

     public function RecalcularCostoProduccion_Servicios($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$codProduccion,$fec_emision, 
                                                            $total_kg_producido_todo_mes, $total_kg_producido_mes,$totalsueldopagadomes, $totaldepreciacionmes, 
                                                            $mat_aux_cif, $fle_est_cif, $totalenergiames){

        // Desactivar registros de corridas previas para esta producción en WEB.COSTO_PRODUCCION_DETALLE
        if (!empty($codProduccion)) {
            DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                ->where('produccion_id', $codProduccion)
                ->delete();

            DB::table('web.descuento_servicio_facturado')
                ->where('produccion_id', $codProduccion)
                ->delete();
        }

        $anio = date("Y", strtotime($fecha_ini));
        $mes = date("m", strtotime($fecha_ini));
        
        $total_flete = 0;
        $total_estiba = 0;

        $serv_fact              =   $this->ListarServiciosFacturacionPorcentaje($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        
        $total_serv_facturado = 0;
        foreach ($serv_fact as $item) {
            $total_serv_facturado += $item['MONTO'];            
        }

        // No considerar la Materia Prima (MPR) en ningún caso para la distribución del costo de servicios
        $extra_where = " AND t1.tipo_det <> 'MPR'";

        // Obtener el costo total del proceso en el mes de la corrida anterior (cacheado por empresa/centro/periodo/proceso)
        static $costo_proc_total_cache = [];
        $cacheKeyProcTot = "{$cod_empr}|{$cod_centro}|{$fecha_ini}|{$fecha_fin}|{$codProceso}";
        if (!array_key_exists($cacheKeyProcTot, $costo_proc_total_cache)) {
            $costo_proc_row = DB::connection('sqlsrv')->select("
                SELECT SUM(t1.valor) as total
                FROM WEB.costo_produccion_calculado(NOLOCK) t1
                INNER JOIN (
                    SELECT DISTINCT(COD_PRODUCCION) 
                    FROM dbo.tb_DatosKardex(NOLOCK) 
                    WHERE COD_EMPR = CAST(? AS CHAR(16)) AND COD_CENTRO = CAST(? AS CHAR(16))
                      AND FEC_EMISION BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120) AND proceso = ?
                ) as t2 ON t1.produccion_id = t2.COD_PRODUCCION
                WHERE t1.activo = 1 {$extra_where}
            ", [$cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso]);
            $costo_proc_total_cache[$cacheKeyProcTot] = !empty($costo_proc_row) ? floatval($costo_proc_row[0]->total) : 0.00;
        }
        $costo_produccion_total = $costo_proc_total_cache[$cacheKeyProcTot];

        // Obtener el costo total de la orden actual de la corrida anterior (CAST habilita Index Seek)
        $costo_ord_row = DB::connection('sqlsrv')->select("
            SELECT SUM(t1.valor) as total
            FROM web.costo_produccion_calculado(NOLOCK) t1
            WHERE t1.produccion_id = CAST(? AS VARCHAR(16)) AND t1.activo = 1 {$extra_where}
        ", [$codProduccion]);
        $costo_uni_total = !empty($costo_ord_row) ? floatval($costo_ord_row[0]->total) : 0.00;

        $costo_servicio = 0.00;
        if($costo_produccion_total > 0) {
            $factor_costo_produccion = $costo_uni_total / $costo_produccion_total;
            $costo_servicio = $total_serv_facturado * $factor_costo_produccion;
        }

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

        $dataTotalKg = [];
        $dataTotalPrecio = [];
        
        $nro_item = 0;
        foreach ($mat_prima as $item) {
            $nro_item += 1;    

            if($item['IND_IN_OUT'] == 'I'){
                // Obtenemos el costo del saldo del kardex al momento
                $costo = $item["costo_uni"];
                $costo_tot = 0;

                if($costo == 0 ) { $costo = $item["PRECIO_MERCADO"]; }
                if($costo == 0 ) { $costo = $item["precio_mer"]; }
              
                if($costo == 0 ) {
                    $msgErr = "No se encontró costo de materia prima en kardex saldo (Producción: {$codProduccion} | Empresa: {$cod_empr} | Centro: {$cod_centro} | Producto: " . ($item["COD_PRODUCTO"] ?? '') . " | Proceso: {$codProceso}).";
                    \Illuminate\Support\Facades\Log::error($msgErr);
                    throw new \RuntimeException($msgErr);
                }
                $costo_tot = $item['CAN_KG'] * $costo;
                $total_mp += $costo_tot;
                
                $this->GuardarCostoProduccionDetalle($codProduccion,"CP","MPR",$item['COD_PRODUCTO'],$nro_item,$item['CAN_KG'],$costo,$fec_emision);
                $total_inversion = $total_inversion + $costo_tot;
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

        // Descuento / Materia Prima de cascarilla para PILADO y COMPACTADO (solo cuando $esRecalculo = 2)
        $proc_clean_casc = str_replace(' ', '', strtoupper($codProceso));
        if ($proc_clean_casc === 'PILADO' || $proc_clean_casc === 'COMPACTADO') {
            $cod_centro_query = !empty($cod_centro) ? $cod_centro : '';
            static $costo_casc_serv_cache = [];
            $cacheKeyCasc = "{$cod_empr}|{$cod_centro_query}|{$fecha_ini}|{$fecha_fin}";
            if (!array_key_exists($cacheKeyCasc, $costo_casc_serv_cache)) {
                $sqlCasc2 = "
                    SELECT ISNULL(SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO), 0) AS COSTO_CASCARILLA 
                    FROM ALM.REGISTRO_KARDEX(NOLOCK) 
                    WHERE TIPO_KX = 'CASCARILLA'
                      AND TIPO = 'E'
                      AND FEC_EMISION BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
                      AND COD_EMPR = CAST(? AS VARCHAR(16))
                      AND OPERACION IN ('INGRESO PRODUCCION', 'INGRESO DE CASCARILLA PARA COMPACTADO')
                      AND COD_ACTIVO = 1
                ";
                $paramsCasc2 = [$fecha_ini, $fecha_fin, $cod_empr];
                if ($cod_centro_query !== '') {
                    $sqlCasc2 .= " AND COD_CENTRO = CAST(? AS VARCHAR(16)) ";
                    $paramsCasc2[] = $cod_centro_query;
                }
                $casc_row = DB::connection('sqlsrv')->select($sqlCasc2, $paramsCasc2);
                $costo_casc_serv_cache[$cacheKeyCasc] = !empty($casc_row) ? floatval($casc_row[0]->COSTO_CASCARILLA) : 0.00;
            }
            $costo_cascarilla_total = $costo_casc_serv_cache[$cacheKeyCasc];
            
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

        // 1. Calcular montos brutos (antes de descuento) para todos los indirectos y mano de obra
        // Energia
        $factorEnergia =  $total_kg_producido_mes > 0 ? ($totalenergiames / $total_kg_producido_mes) : 0;
        $raw_energia = $factorEnergia * $total_kg_producido;

        // Mano de Obra
        $factorManoObra =  $total_kg_producido_mes > 0 ? ($totalsueldopagadomes / $total_kg_producido_mes) : 0;
        $raw_manoobra = $factorManoObra * $total_kg_producido;
      
        // Envases y Bobinas
        $raw_envases = $total_envases ?? 0;
        $raw_bobinas = $total_bobinas ?? 0;

        // Depreciacion
        $factorDepreciacion =  $total_kg_producido_mes > 0 ? ($totaldepreciacionmes / $total_kg_producido_mes) : 0;
        $raw_depreciacion = $factorDepreciacion * $total_kg_producido;

        // Servicios CIF
        $raw_cif_items = [];
        $raw_cif_total = 0;
        foreach ($sevicios_cif as $item) {    
            $factor = $total_kg_producido_mes > 0 ? ($item['saldo'] / $total_kg_producido_mes) : 0;
            if (stripos((string)$factor, 'e') !== false) {
                $factor = sprintf('%.10f', $factor);
            }            
            $val = $factor * $total_kg_producido;
            $raw_cif_items[] = [
                'nombre' => $item['nombre'],
                'factor' => $factor,
                'valor' => $val
            ];
            $raw_cif_total += $val;
        }   

        // Materiales Auxiliares directos
        $tot_mat_aux = 0;
        foreach ($mat_aux as $item) {    
            $tot_mat_aux += $item['CAN_TOTAL'];
        }           
        $factorMatAux =  $total_kg_producido_mes > 0 ? ($tot_mat_aux / $total_kg_producido_mes) : 0;
        if (stripos((string)$factorMatAux, 'e') !== false) {
            $factorMatAux = sprintf('%.10f', $factorMatAux);
        }
        $raw_mat_aux = $factorMatAux * $total_kg_producido;

        // Materiales Auxiliares CIF desglosados
        $raw_mat_aux_cif_items = [];
        $raw_mat_aux_cif_total = 0;
        if ($codProceso == 'PILADO' && !empty($mat_aux_cif)) {
            foreach ($mat_aux_cif as $item) {    
                $factorItem = $total_kg_producido_mes > 0 ? ($item['saldo'] / $total_kg_producido_mes) : 0;
                if (stripos((string)$factorItem, 'e') !== false) {
                    $factorItem = sprintf('%.10f', $factorItem);
                }            
                $valItem = $factorItem * $total_kg_producido;
                $raw_mat_aux_cif_items[] = [
                    'nombre' => $item['TXT_NOMBRE_SERVICIO'] ?? ($item['nombre'] ?? 'MAT. AUX. CIF'),
                    'factor' => $factorItem,
                    'valor'  => $valItem
                ];
                $raw_mat_aux_cif_total += $valItem;
            }   
        }
        $raw_ambos_mat_aux = $raw_mat_aux + $raw_mat_aux_cif_total;

        // Flete y Estiba CIF desglosados
        $raw_fle_est_cif_items = [];
        $raw_fle_est_cif_total = 0;
        if ($codProceso !== 'COMPACTADO' && !empty($fle_est_cif)) {
            foreach ($fle_est_cif as $item) { 
                $factorItem = $total_kg_producido_todo_mes > 0 ? ($item['saldo'] / $total_kg_producido_todo_mes) : 0;
                if (stripos((string)$factorItem, 'e') !== false) {
                    $factorItem = sprintf('%.10f', $factorItem);
                }
                $valItem = $factorItem * $total_kg_producido;
                $raw_fle_est_cif_items[] = [
                    'nombre' => $item['TXT_NOMBRE_SERVICIO'] ?? ($item['nombre'] ?? 'FLETE Y ESTIBA CIF'),
                    'factor' => $factorItem,
                    'valor'  => $valItem
                ];
                $raw_fle_est_cif_total += $valItem;
            }   
        }

        // 2. Base de descuento solo para ENERGIA, MANO_OBRA y DEPRECIACION
        $base_descuento = $raw_energia + $raw_manoobra + $raw_depreciacion;

        // 3. Hallar el factor de descuento interno
        $factor_interno = ($base_descuento > 0) ? ($costo_servicio / $base_descuento) : 0;
        $factor_interno = min($factor_interno, 1.0); // Evitar que el descuento supere el 100% de los costos elegibles del lote

        $periodo_calc = $anio . sprintf("%02d", (int)$mes);

        // 4. Aplicar descuento a ENERGIA
        $desc_energia = $raw_energia * $factor_interno;
        $final_energia = $raw_energia - $desc_energia;
        $total_cv += $final_energia;
        $this->GuardarCostoProduccionDetalle($codProduccion,"CP","ENE","ENERGIA",$nro_item,$final_energia,$factorEnergia,$fec_emision);
        if ($desc_energia > 0) {
            $this->GuardarDescuentoServicioFacturado(
                $cod_empr, $cod_centro, $periodo_calc, $codProceso, $codProduccion, 'ENERGIA', $desc_energia, $raw_energia, $final_energia, $fec_emision
            );
        }

        // 5. Aplicar descuento a MANO_OBRA
        $desc_manoobra = $raw_manoobra * $factor_interno;
        $final_manoobra = $raw_manoobra - $desc_manoobra;
        $total_cv += $final_manoobra;
        $this->GuardarCostoProduccionDetalle($codProduccion,"CP","MNO","MANO_OBRA",$nro_item,$final_manoobra,0,$fec_emision);
        if ($desc_manoobra > 0) {
            $this->GuardarDescuentoServicioFacturado(
                $cod_empr, $cod_centro, $periodo_calc, $codProceso, $codProduccion, 'MANO_OBRA', $desc_manoobra, $raw_manoobra, $final_manoobra, $fec_emision
            );
        }

        // 6. Envases y Bobinas (sin descuento)
        if ($raw_envases > 0) {
            $total_cv += $raw_envases;
            $this->GuardarCostoProduccionDetalle($codProduccion,"CP","ENV","ENVASES",$nro_item,$raw_envases,0,$fec_emision);
        }

        if ($raw_bobinas > 0) {
            $total_cv += $raw_bobinas;
            $this->GuardarCostoProduccionDetalle($codProduccion,"CP","BOB","BOBINAS",$nro_item,$raw_bobinas,0,$fec_emision);
        }

        // 7. Aplicar descuento a DEPRECIACION
        $desc_depreciacion = $raw_depreciacion * $factor_interno;
        $final_depreciacion = $raw_depreciacion - $desc_depreciacion;
        $total_cv += $final_depreciacion;
        $this->GuardarCostoProduccionDetalle($codProduccion,"CP","DEP","DEPRECIACION",$nro_item,$final_depreciacion,0,$fec_emision);
        if ($desc_depreciacion > 0) {
            $this->GuardarDescuentoServicioFacturado(
                $cod_empr, $cod_centro, $periodo_calc, $codProceso, $codProduccion, 'DEPRECIACION', $desc_depreciacion, $raw_depreciacion, $final_depreciacion, $fec_emision
            );
        }

        // 8. Servicios CIF, Materiales Auxiliares, Flete y Estiba (sin descuento)
        foreach ($raw_cif_items as $cif_item) {
            $total_cv += $cif_item['valor'];
            $nro_item += 1;
            $codServ = $cif_item['COD_SERVICIO'] ?? substr($cif_item['nombre'], 0, 16);
            $this->GuardarCostoProduccionDetalle($codProduccion,"CP","CSV",$codServ,$nro_item,$cif_item['valor'],$cif_item['factor'],$fec_emision,$cif_item['nombre']);
        }

        if ($raw_mat_aux > 0) {
            $total_cv += $raw_mat_aux;
            $nro_item += 1;
            $this->GuardarCostoProduccionDetalle($codProduccion,"CP","AUX","MATERIALES_AUX",$nro_item,$raw_mat_aux,$factorMatAux,$fec_emision,"MATERIALES AUXILIARES DIRECTOS");
        }

        foreach ($raw_mat_aux_cif_items as $mac_item) {
            $total_cv += $mac_item['valor'];
            $nro_item += 1;
            $codMac = $mac_item['COD_SERVICIO'] ?? substr($mac_item['nombre'], 0, 16);
            $this->GuardarCostoProduccionDetalle($codProduccion,"CP","AUX",$codMac,$nro_item,$mac_item['valor'],$mac_item['factor'],$fec_emision,$mac_item['nombre']);
        }

        foreach ($raw_fle_est_cif_items as $fec_item) {
            $total_cv += $fec_item['valor'];
            $nro_item += 1;
            $codFec = $fec_item['COD_SERVICIO'] ?? substr($fec_item['nombre'], 0, 16);
            $this->GuardarCostoProduccionDetalle($codProduccion,"CP","FYE",$codFec,$nro_item,$fec_item['valor'],$fec_item['factor'],$fec_emision,$fec_item['nombre']);
        }

        $total_costo_produccion = $total_mp + $total_cv + $total_mo; 
        if($total_costo_produccion < 0 ){
            $msgErr = "Error: el costo de producción salió negativo ({$total_costo_produccion}). Empresa: {$cod_empr} - Centro: {$cod_centro} - Proceso: {$codProceso} - Producción: {$codProduccion} (MP: {$total_mp}, CV: {$total_cv}, MO: {$total_mo}, ServFact: {$total_serv_facturado}).";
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
                
                if ($precio == 0) { // buscamos la ultima venta des ese producto
                   $pre = $this->ObtemerUltimoPrecio($cod_empr,$cod_centro,$item['producto_id']);                   
                     foreach ($pre as $pobj) {
                        $precio = $pobj['PRE_UNI'];                        
                    }  
                }                
                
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


    // recalcular con servicios facturados
    public function RecalcularCostoProduccion_Servicios_Anterior($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$codProduccion,$fec_emision){

        $anio = date("Y", strtotime($fecha_ini));
        $mes = date("m", strtotime($fecha_ini));
        
        $total_flete = 0;
        $total_estiba = 0;

        $periodo =  $anio . $mes;
        $mat_prima              =   $this->ListarMateriaPrimaPromedio($cod_empr,$cod_centro,$fec_hora,$codProceso,$codProduccion);
        $cos_vincu              =   $this->ListarCostosVinculadoPromedio($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$codProduccion);
        $mat_aux                =   $this->ListarMaterialesAuxiliares('I',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        //$energia                =   $this->ListarEnergiaMes('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        $energia                =   $this->ListarEnergiaPromedio('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        $man_obra               =   $this->ListarManoObraProcesoPromedio('S',$cod_empr,$cod_centro,$periodo,$codProceso);
        $depreciacion           =   $this->ListarDepreciacionProcesoPromedio('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        $prdc_mes               =   $this->ListarProduccionPTSUBHora('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        $prdc_mes_todo          =   $this->ListarProduccionTotalProcesos('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin);
        $env_prdc               =   $this->ListarCostoEnvaseProduccion($codProduccion);
        $serv_fact              =   $this->ListarServiciosFacturacionPorcentaje($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        $costo_produccion_tot   =   $this->ListarCostoProduccionCalculado('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);   // por proceso
        $costo_produccion_uni   =   $this->ListarCostoProduccionCalculado('',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProduccion); // por produccion
        
        $flete               =   $this->ListarFleteKx('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin); // S: solo suma            
        foreach ($flete as $item) {
            $total_flete += $item['TOTAL'];
        } 
        $estiba              =   $this->ListarEstibaKx('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin); // S: solo suma
        foreach ($estiba as $item) {
            $total_estiba += $item['TOTAL'];
        }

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
        $total_kg_producido_mes = 0;
        $total_kg_producido_todo_mes = 0;
        $total_serv_facturado = 0;
        $costo_produccion_total = 0;

        $dataTotalKg[] = 0;
        $dataTotalPrecio[] = 0;
        
        foreach ($prdc_mes as $item) {
           $total_kg_producido_mes += $item['CAN_KG'];
        } 

        foreach ($prdc_mes_todo as $item) {
           $total_kg_producido_todo_mes += $item['CAN_PRODUCTO'];
        } 
        
        // Calculamos Costo de Servicio a Descontar
        $costo_mo = 0;
        $costo_cu = 0;
        $costo_uni_total = 0;
        $costo_servicio = 0;
        
        foreach ($serv_fact as $item) {
            $total_serv_facturado += $item['MONTO'];            
        }
        foreach ($costo_produccion_tot as $item) {
            $costo_produccion_total += $item['valor'];            
        }
        foreach ($costo_produccion_uni as $item) {
            if($item['tipo_det'] == 'MNO'){
                 $costo_mo += $item['valor'];
            }else{
                 $costo_cu += $item['valor']; 
            }         
            $costo_uni_total  += $item['valor']; 
        }

        if($costo_produccion_total > 0) {
            $factor_costo_produccion = $costo_uni_total / $costo_produccion_total;
            $costo_servicio = $total_serv_facturado * $factor_costo_produccion;
        }

        //

        foreach ($env_prdc as $item) {
            $producto = $item['NOM_PRODUCTO'];
            
            if (!isset($g_envprdc[$producto])) {
                $g_envprdc[$producto] = 0;
            }
            $g_envprdc[$producto] += $item['COSTO_ENVASE'];
        } 

        $nro_item = 0;
        foreach ($mat_prima as $item) {
            // $cod_pro = $item['COD_PRODUCTO'];
            // $cod_cen = $item['COD_CENTRO'];
            // $g_producto[$cod_pro][$cod_cen][] = $item;
            $nro_item += 1;    

            if($item['IND_IN_OUT'] == 'I'){
                // Obtenemos el costo del saldo del kardex al momento
                $costo = $item["costo_uni"];

                //$costo = $item["PRECIO_MERCADO"];
                //$kxs   = $this->ObtenerKardexSaldo($cod_empr,$cod_centro, $item["COD_PRODUCTO"], $codProceso);
                //if($kxs) { $costo = $kxs->costo_uni; }
                if($costo == 0 ) { $costo = $item["PRECIO_MERCADO"]; }

                if($costo == 0 ) { $costo = $item["precio_mer"]; }

                if($costo == 0 ) {
                    $msgErr = "No se encontró costo de materia prima en kardex saldo (Producción: {$codProduccion} | Empresa: {$cod_empr} | Centro: {$cod_centro} | Producto: " . ($item["COD_PRODUCTO"] ?? '') . " | Proceso: {$codProceso}).";
                    \Illuminate\Support\Facades\Log::error($msgErr);
                    throw new \RuntimeException($msgErr);
                }
                
                $total_mp += ($item['CAN_KG'] * $costo);
                
                $this->GuardarCostoProduccionDetalle($codProduccion,"CP","MPR",$item['COD_PRODUCTO'],$nro_item,$item['CAN_KG'],$costo);
                $total_inversion = $total_inversion + $item['CAN_PRECIO_COSTO'];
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

                $this->GuardarCostoProduccionDetalle($codProduccion,"CU","PKG",$item['COD_PRODUCTO'],$nro_item,$dataTotalKg[$nombre]['can_kg'],$item['PRECIO_MERCADO']);

                $total_kg_producido += $item['CAN_KG'];
            }       
        }    
        

        // Procesamos la energia    
        // $total_energia_prod_mes = 0;
        // foreach ($energia as $item) {    
        //     $total_energia_prod_mes += $item['CAN_TOTAL_SOLES'];
        // }       
        // $factorEnergia =  $total_energia_prod_mes / $total_kg_producido_mes;
        // $total_energia_prod = $factorEnergia * $total_kg_producido;

        // if($costo_servicio>0){
        //     $fac = $total_energia_prod / $costo_cu;
        //     $imp_descontar = $fac * $costo_servicio;
        //     $total_energia_prod = $total_energia_prod - $imp_descontar;
        // }

        // $total_cv = $total_cv + $total_energia_prod;
        // $this->GuardarCostoProduccionDetalle($codProduccion,"CP","ENE","ENERGIA",$nro_item,$total_energia_prod,$factorEnergia);        
        $propocion = 0;
           $fac = 0;
        foreach ($energia as $item) {    
            $propocion += $item['PROPORCION'];
        }       
        $total_energia_prod = $propocion * $total_kg_producido;        
        if($costo_servicio>0){
            $fac = $total_energia_prod / $costo_cu;
            $imp_descontar = $fac * $costo_servicio;
            $total_energia_prod = $total_energia_prod - $imp_descontar;
        }
        $total_cv = $total_cv + $total_energia_prod;
        $this->GuardarCostoProduccionDetalle($codProduccion,"CP","ENE","ENERGIA",$nro_item,$total_energia_prod,$fac);     


        // Procesmos mano de obra vinculados
        $totalsueldopagadomes = 0;
        foreach ($man_obra as $item) {
            //$propocion += $item['PROPORCION'];
            $totalsueldopagadomes += $item['IMPORTE'];
        }                       
        $factorManoObra =  $totalsueldopagadomes / $total_kg_producido_mes;
        $total_manoobra_prod = $factorManoObra * $total_kg_producido;
        //$total_manoobra_prod = $propocion * $total_kg_producido;
        if($costo_servicio>0){
            $fac = $total_manoobra_prod / $costo_cu;
            $imp_descontar = $fac * $costo_servicio;
            $total_manoobra_prod = $total_manoobra_prod - $imp_descontar;
        }
        $total_cv = $total_cv + $total_manoobra_prod;
        $this->GuardarCostoProduccionDetalle($codProduccion,"CP","MNO","MANO_OBRA",$nro_item,$total_manoobra_prod,0);

        // Procesamos depreciacion
        $totaldepreciacionmes = 0;
        foreach ($depreciacion as $item) {    
            $totaldepreciacionmes += $item['CAN_TOTAL'];
        }                        
        $factorDepreciacion =  $totaldepreciacionmes / $total_kg_producido_mes;
        $total_depreciacion = $factorDepreciacion * $total_kg_producido;
        //$total_manoobra_prod = $propocion * $total_kg_producido;
        if($costo_servicio>0){
            $fac = $total_depreciacion / $costo_cu;
            $imp_descontar = $fac * $costo_servicio;
            $total_depreciacion = $total_depreciacion - $imp_descontar;
        }
        $total_cv = $total_cv + $total_depreciacion;
        $this->GuardarCostoProduccionDetalle($codProduccion,"CP","DEP","DEPRECIACION",$nro_item,$total_depreciacion,0);


        // Procesmos costos vinculados
        foreach ($cos_vincu as $item) {   
            $tot_servicio = $item['CAN_TOTAL_SERV'];
            if($costo_servicio>0){
                $fac = $tot_servicio / $costo_cu;
                $imp_descontar = $fac * $costo_servicio;
                $tot_servicio = $tot_servicio - $imp_descontar;
            }
            $total_cv = $total_cv + $tot_servicio;
            $this->GuardarCostoProduccionDetalle($codProduccion,"CP","CSV",$item['COD_SERVICIO'],$nro_item,$tot_servicio,0);
        }   

        // Procesmos materiales auxiliares
        $tot_mat_aux=0;
        foreach ($mat_aux as $item) {    
            $tot_mat_aux += $item['CAN_TOTAL'];
        }   
        $factorMatAux =  $tot_mat_aux / $total_kg_producido_mes;
        if (stripos((string)$factorMatAux, 'e') !== false) {
            $factorMatAux = sprintf('%.10f', $factorMatAux);
        }
        $total_mat_aux = $factorMatAux * $total_kg_producido;
        if($costo_servicio>0){
            $fac = $total_mat_aux / $costo_cu;
            $imp_descontar = $fac * $costo_servicio;
            $total_mat_aux = $total_mat_aux - $imp_descontar;
        }
        $total_cv = $total_cv + $total_mat_aux;
        $this->GuardarCostoProduccionDetalle($codProduccion,"CP","AUX","MATERIALES AUX",$nro_item,$total_mat_aux,$factorMatAux);
        
        // ESTIBAS
        if ($total_estiba <> 0) {  
            $factor =  $total_estiba / $total_kg_producido_todo_mes;
            $estiba_proporcion = $factor * $total_kg_producido;
            if($costo_servicio>0){
                $fac = $estiba_proporcion / $costo_cu;
                $imp_descontar = $fac * $costo_servicio;
                $estiba_proporcion = $estiba_proporcion - $imp_descontar;
            }
            $total_cv += $estiba_proporcion;
            $this->GuardarCostoProduccionDetalle($codProduccion,"CP","EST","ESTIBA",$nro_item,$total_estiba,$estiba_proporcion);
        }
        // FLETE
        if ($total_flete <> 0) {  
            $factor =  $total_flete / $total_kg_producido_todo_mes;
            $flete_proporcion = $factor * $total_kg_producido;
            if($costo_servicio>0){
                $fac = $flete_proporcion / $costo_cu;
                $imp_descontar = $fac * $costo_servicio;
                $flete_proporcion = $flete_proporcion - $imp_descontar;
            }
            $total_cv += $flete_proporcion;
            $this->GuardarCostoProduccionDetalle($codProduccion,"CP","FLE","FLETE",$nro_item,$total_flete,$flete_proporcion);
        }
        // SERVICIOS FACTURADOS
        /*$total_serv_fact =0 ;
        if ($total_serv_facturado <> 0) {  
            $factor =  $total_serv_facturado / $total_kg_producido_todo_mes;
            $serv_fact_proporcion = $factor * $total_kg_producido;
            $total_serv_fact += $serv_fact_proporcion;
            $this->GuardarCostoProduccionDetalle($codProduccion,"CP","FAC","SERV_FACT",$nro_item,$total_serv_facturado,$serv_fact_proporcion);
        }*/

        $total_costo_produccion = $total_mp + $total_cv + $total_mo; // - $total_serv_fact;
        //VALIDAMOS SI total_costo_produccion SALE NEGACTIVO, MOSTRAMOS ERROR
        if($total_costo_produccion < 0 ){
            $msgErr = "Error: el costo de producción salió negativo ({$total_costo_produccion}). Empresa: {$cod_empr} - Centro: {$cod_centro} - Proceso: {$codProceso} - Producción: {$codProduccion} (MP: {$total_mp}, CV: {$total_cv}, MO: {$total_mo}, ServFact: {$total_serv_fact}).";
            \Illuminate\Support\Facades\Log::error($msgErr);
            throw new \RuntimeException($msgErr);
        }

         $totalVentaxProd = []; // inicializa arreglo para el producto

        foreach($dataTotalKg as $producto => $item){  
            if (is_array($item) && isset($item['producto_id'])) {
             
                $kg = $item['can_kg'] ?? 0;                   
                $precio = $item['precio_mercado'] ?? 0;          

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
                
                $this->GuardarCostoProduccionDetalle($codProduccion,"CU","VTP",$item['producto_id'],$nro_item,$kg,$precio);
            }
        }

        //$factor = $totalVentaxProd == 0 ? 0 : $total_costo_produccion / array_sum($totalVentaxProd);        
        $sumVentas = is_array($totalVentaxProd) ? array_sum($totalVentaxProd) : 0;
        $factor = $sumVentas == 0 ? 0 : $total_costo_produccion / $sumVentas;

        $this->GuardarCostoProduccionDetalle($codProduccion,"CU","FAC","FACTOR",$nro_item,array_sum($totalVentaxProd),$total_costo_produccion);
    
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
                            
                $this->GuardarCostoProduccionDetalle($codProduccion,"CU","AFV",$item['producto_id'],$nro_item,$pre,$ven);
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
                
                $this->GuardarCostoProduccionDetalle($codProduccion,"CU","PKA",$item['producto_id'],$nro_item,$prd_kg,$pre);

                // recalculamos el precio unitario
                 $costotot_temp = $prd_kg * $total; 
                
                // Agramos costo de envases
                $cos_env = $g_envprdc[$producto] ?? 0;
                $costotot_temp += $cos_env;
                $this->GuardarCostoProduccionDetalle($codProduccion,"CU","ENV",$item['producto_id'],$nro_item,$cos_env,$total);

                $total = $costotot_temp / $prd_kg; // nuevo precio unitario
                $this->GuardarCostoProduccionDetalle($codProduccion,"CU","PKE",$item['producto_id'],$nro_item,$costotot_temp,$total);
                 
                $this->GuardarCostoMPUnitario($cod_empr,$cod_centro,$item['producto_id'],
                                                        $codProceso,$codProduccion, $fec_emision,$total);
            }           
            
        }
        
    }

   

}