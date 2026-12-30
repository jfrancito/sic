<?php

namespace App\Traits\ProcesarKardex;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\SaldoInicialKardex;
use App\Models\AlmRegistroKardex;
use App\Models\WebKardexSaldo;
use App\Models\CostoProduccionDetalle;
use App\Models\DetalleProducto;
use DateTime;
use PDO;

/**
 * Trait CostoCascaraTraits
 * 
 * Gestiona de forma especializada y modular el recálculo y procesamiento
 * del Kardex de Costos enfocado exclusivamente en Materia Prima (Arroz Cáscara).
 */
trait CostoCascaraTraits
{
    /**
     * Procesa exclusivamente los movimientos de inventario de Arroz Cáscara en el Kardex.
     * Filtra por familia FAM0000000000046 o proceso CASCARA / CASCARA_UNION.
     *
     * @param string $cod_empr Código de empresa
     * @param string $cod_centro Código de centro / sede
     * @param string $fecha_ini Fecha inicial del periodo (YYYY-MM-DD)
     * @param string $fecha_fin Fecha final del periodo (YYYY-MM-DD)
     * @param string $esRecalculo Modo de ejecución ("1" = Normal, "2" = Con Facturación)
     * @return int Cantidad de registros de cáscara procesados
     */
    public function LlenarMateriaPrimaKardexCascaraProceso($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $esRecalculo = "1")
    {
        $fec  = new DateTime($fecha_ini);
        $fec2 = new DateTime($fecha_fin);

        $fecha  = date_format($fec, 'd-m-Y');
        $fech22 = date_format($fec2, 'd-m-Y');

        // 1. Obtener todos los movimientos de inventario usando el método base
        if (method_exists($this, 'ListarMovimientoInventario')) {
            $stmt = $this->ListarMovimientoInventario($cod_empr, $cod_centro, $fecha_ini, $fecha_fin);
            $datos_todos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.MR_LISTAR_KARDEX_INV_PT @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?,  @FEC_FIN = ?');
            $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
            $stmt->bindParam(2, $cod_centro, PDO::PARAM_STR);
            $stmt->bindParam(3, $fecha_ini, PDO::PARAM_STR);
            $stmt->bindParam(4, $fecha_fin, PDO::PARAM_STR);
            $stmt->execute();
            $datos_todos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        // 2. FILTRADO EXCLUSIVO: Solo registros correspondientes a Arroz Cáscara (Materia Prima)
        $datos = array_filter($datos_todos, function ($row) {
            $proceso = strtoupper(trim($row["PROCESO"] ?? ''));
            $codFamilia = trim($row["COD_CATEGORIA_FAMILIA"] ?? ($row["COD_FAMILIA"] ?? ''));
            $nomProd = strtoupper(trim($row["NOM_PRODUCTO"] ?? ''));

            // Debe pertenecer a la familia de Arroz Cáscara o contener CASCARA en su nombre
            $esProdMateriaPrima = ($codFamilia === 'FAM0000000000046' || stripos($nomProd, 'CASCARA') !== false);
            if (!$esProdMateriaPrima) {
                return false;
            }

            return (
                in_array($proceso, ['CASCARA', 'CASCARA_UNION', 'CASCARA CONSOLIDADO']) ||
                $codFamilia === 'FAM0000000000046' ||
                stripos($nomProd, 'CASCARA') !== false
            );
        });

        $datos = array_values($datos);
        $total_filas_kx = count($datos);

        echo "<div id='progreso_kx_cascara_{$cod_empr}_{$cod_centro}' style='margin-left:40px;padding:10px;background:#252526;border-left:4px solid #4ec9b0;border-radius:4px;margin-top:5px;font-family:Consolas,monospace;'>";
        echo "🌾 <b>Iniciando procesamiento Kardex Cáscara:</b> Total <b style='color:#4ec9b0;'>$total_filas_kx</b> registros de materia prima a procesar.";
        echo "</div>";
        if (ob_get_level() > 0) { ob_flush(); flush(); }

        if ($total_filas_kx === 0) {
            return 0;
        }

        // 3. Ordenar cronológicamente (Fecha de emisión -> Si es la misma fecha y lote de transferencia, Salida precede a Entrada -> Correlativo físico de inventario COD_REGISTRO_INVENTARIO)
        usort($datos, function ($a, $b) {
            $fA = strtotime($a['FEC_EMISION'] ?? '1970-01-01');
            $fB = strtotime($b['FEC_EMISION'] ?? '1970-01-01');
            if ($fA !== $fB) {
                return $fA <=> $fB;
            }

            $loteA = trim($a['COD_LOTE'] ?? '');
            $loteB = trim($b['COD_LOTE'] ?? '');
            $tipoA = $a['TIPO'] ?? '';
            $tipoB = $b['TIPO'] ?? '';

            // Si comparten el mismo NRO_PROCESO de unión de lotes (ej. CU0148-C26, RUI0045-C26):
            $nroProcA = trim($a['NRO_PROCESO'] ?? '');
            $nroProcB = trim($b['NRO_PROCESO'] ?? '');
            $esUnionProcA = (stripos($a['OPERACION'] ?? '', 'UN') !== false);
            $esUnionProcB = (stripos($b['OPERACION'] ?? '', 'UN') !== false);
            if (!empty($nroProcA) && $nroProcA === $nroProcB && ($esUnionProcA || $esUnionProcB) && $tipoA !== $tipoB) {
                // Las salidas (consumos por unión) DEBEN preceder a la entrada (ingreso por unión)
                // para que el costo de los componentes consumidos determine el costo exacto del lote unido
                return ($tipoA === 'S') ? -1 : 1;
            }

            // Si comparten el mismo lote y uno es entrada y otro salida:
            if (!empty($loteA) && $loteA !== '0000000000000000' && $loteA === $loteB && $tipoA !== $tipoB) {
                $esTransfA = stripos($a['OPERACION'] ?? '', 'TRANSFERENCIA') !== false;
                $esTransfB = stripos($b['OPERACION'] ?? '', 'TRANSFERENCIA') !== false;
                // Para transferencia del mismo lote: salida precede al ingreso
                if ($esTransfA && $esTransfB) {
                    return ($tipoA === 'S') ? -1 : 1;
                }
                // Para unión o producción del mismo lote: entrada precede a salida
                return ($tipoA === 'E') ? -1 : 1;
            }

            return strcmp($a['COD_REGISTRO_INVENTARIO'] ?? '', $b['COD_REGISTRO_INVENTARIO'] ?? '');
        });

        $idx_row_kx = 0;

        // 4. Preparar Sentencias PDO Reutilizables para máximo rendimiento
        $pdo = DB::connection('sqlsrv')->getPdo();

        // 4.1 Consulta de Transferencia de Kardex de Origen (4 JOINs pesados)
        $stmtTransferencia = $pdo->prepare("
            SELECT TOP 1 KX.TIPO_KX, KX.CAN_PRECIO_COSTO
            FROM ALM.REGISTRO_INVENTARIO(NOLOCK) RII
            INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK)     RFI ON RII.COD_ORDEN               = RFI.COD_TABLA
            INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK)     TPL ON RFI.COD_TABLA_ASOC           = TPL.COD_TABLA
            INNER JOIN ALM.REGISTRO_INVENTARIO(NOLOCK) RIS ON TPL.COD_TABLA_ASOC           = RIS.COD_ORDEN
            INNER JOIN ALM.REGISTRO_KARDEX(NOLOCK)      KX  ON RIS.COD_REGISTRO_INVENTARIO = KX.COD_REGISTRO_INVENTARIO
            WHERE RII.COD_REGISTRO_INVENTARIO = ?
              AND KX.COD_ACTIVO = 1
        ");

        // 4.1.1 Búsqueda directa de salida por transferencia por COD_LOTE en ALM.REGISTRO_KARDEX
        $stmtTransfLoteDirecto = $pdo->prepare("
            SELECT TOP 1 KX.TIPO_KX, KX.CAN_PRECIO_COSTO
            FROM ALM.REGISTRO_KARDEX(NOLOCK) KX
            WHERE KX.COD_EMPR = ?
              AND KX.TIPO = 'S'
              AND KX.OPERACION LIKE '%TRANSFERENCIA%'
              AND KX.COD_LOTE = ?
              AND KX.COD_ACTIVO = 1
            ORDER BY KX.FEC_EMISION DESC, KX.COD_REGISTRO_INVENTARIO DESC
        ");

        // Cargar saldos iniciales de cáscara segmentados por proceso para el cálculo continuo en memoria del costo promedio
        // Se obtiene el último saldo activo inmediatamente anterior al inicio del período (fecha < $fecha_ini)
        $rowsIniKx = DB::connection('sqlsrv')->select("
            WITH UltimoSaldo AS (
                SELECT proceso, producto_id, cantidad as cant_ini, total as soles_ini,
                       ROW_NUMBER() OVER(PARTITION BY proceso, producto_id ORDER BY fecha DESC) as rn
                FROM WEB.kardex_saldo WITH(NOLOCK)
                WHERE empresa_id = ? AND centro_id = ? AND proceso IN ('CASCARA', 'CASCARA_UNION')
                  AND fecha < ? AND activo = 1
            )
            SELECT proceso, producto_id, cant_ini, soles_ini
            FROM UltimoSaldo
            WHERE rn = 1
        ", [$cod_empr, $cod_centro, $fecha_ini]);

        // Limpiar saldos del período en WEB.kardex_saldo para regenerarlos limpiamente sin dejar residuos
        DB::connection('sqlsrv')->statement("
            DELETE FROM WEB.kardex_saldo
            WHERE empresa_id = ?
              AND centro_id = ?
              AND proceso IN ('CASCARA', 'CASCARA_UNION')
              AND fecha >= ? AND fecha <= ?
        ", [$cod_empr, $cod_centro, $fecha_ini, $fecha_fin]);

        $runningSaldosKx = [];
        foreach ($rowsIniKx as $rIni) {
            $pId = trim($rIni->producto_id);
            $proc = trim($rIni->proceso);
            $cIni = floatval($rIni->cant_ini);
            $sIni = floatval($rIni->soles_ini);
            $cuIni = $cIni > 0 ? $sIni / $cIni : 0;
            $runningSaldosKx[$pId . '_' . $proc] = [
                'cant'  => $cIni,
                'soles' => $sIni,
                'cu'    => $cuIni,
            ];
            // Mantener fallback general para CASCARA
            if ($proc === 'CASCARA' || !isset($runningSaldosKx[$pId])) {
                $runningSaldosKx[$pId] = [
                    'cant'  => $cIni,
                    'soles' => $sIni,
                    'cu'    => $cuIni,
                ];
            }
        }

        // Precargar mapa de costos de salidas por transferencia para que cada entrada tome exactamente el costo de su salida
        $mapaSalidasTransferencia = [];
        $mapaSalidasTransferenciaRef = [];
        $costosUnionesGeneradas = [];

        // Precargar mapa de lotes generados por unión de lotes
        $lotesUnionDb = DB::connection('sqlsrv')->select("
            SELECT DISTINCT OPL.COD_LOTE
            FROM CMP.ORDEN (NOLOCK) O
            INNER JOIN CMP.ORDEN_PRODUCTO_LOTE (NOLOCK) OPL ON O.COD_ORDEN = OPL.COD_ORDEN
            INNER JOIN CMP.ZONA (NOLOCK) Z ON O.COD_ZONA_COMERCIAL = Z.COD_ZONA
            WHERE O.COD_CATEGORIA_TIPO_ORDEN = 'TOR0000000000004'
              AND Z.IND_ZONA_UNION = 1
              AND O.COD_ESTADO = 1 AND OPL.COD_ESTADO = 1
        ");
        $mapLotesUnion = [];
        foreach ($lotesUnionDb as $lu) {
            $codLu = trim($lu->COD_LOTE ?? '');
            if (!empty($codLu)) {
                $mapLotesUnion[$codLu] = true;
            }
        }

        // 4.2 Procedimiento Almacenado de Costo de Unión
        $stmtUnion = $pdo->prepare('SET NOCOUNT ON;EXEC WEB.ObtenerCostoUnionKx @COD_LOTE = ?');

        // 4.3 Verificación de existencia en ALM.REGISTRO_KARDEX
        $stmtExisteKx = $pdo->prepare("
            SELECT TOP 1 COD_REGISTRO_INVENTARIO
            FROM ALM.REGISTRO_KARDEX (NOLOCK)
            WHERE COD_REGISTRO_INVENTARIO = ?
              AND COD_PRODUCTO = ?
              AND COD_EMPR = ?
              AND COD_CENTRO = ?
              AND COD_ACTIVO = 1
        ");

        // 4.4 Actualización en ALM.REGISTRO_KARDEX
        $stmtUpdateKx = $pdo->prepare("
            UPDATE ALM.REGISTRO_KARDEX SET
                TIPO = ?,
                TIPO_KX = ?,
                MES = ?,
                FEC_EMISION = ?,
                NRO_SERIE = ?,
                NRO_PROCESO = ?,
                OPERACION = ?,
                RUC = ?,
                CLIENTE = ?,
                CAN_PRODUCTO = ?,
                CAN_PRECIO_COSTO = ?,
                NOM_PRODUCTO = ?,
                NOM_CENTRO = ?,
                COD_LOTE = ?,
                COD_ALMACEN = ?,
                COD_PRODUCCION = ?,
                ORDEN_REF = ?,
                FEC_USUARIO_CREADO = ?
            WHERE COD_REGISTRO_INVENTARIO = ?
              AND COD_PRODUCTO = ?
              AND COD_EMPR = ?
              AND COD_CENTRO = ?
              AND COD_ACTIVO = 1
        ");

        // 4.5 Inserción en ALM.REGISTRO_KARDEX
        $stmtInsertKx = $pdo->prepare("
            INSERT INTO ALM.REGISTRO_KARDEX (
                TIPO, TIPO_KX, MES, FEC_EMISION, NRO_SERIE, NRO_PROCESO,
                OPERACION, RUC, CLIENTE, COD_EMPR, COD_CENTRO, CAN_PRODUCTO,
                CAN_PRECIO_COSTO, COD_PRODUCTO, NOM_PRODUCTO, NOM_CENTRO,
                COD_LOTE, COD_ALMACEN, COD_ACTIVO, COD_PRODUCCION, ORDEN_REF, COD_REGISTRO_INVENTARIO, FEC_USUARIO_CREADO
            ) VALUES (
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?, 1, ?, ?, ?, ?
            )
        ");

        // 5. Manejo transaccional para agrupar escrituras en disco
        $dentroDeTransaccion = DB::connection('sqlsrv')->transactionLevel() > 0;
        if (!$dentroDeTransaccion) {
            DB::connection('sqlsrv')->beginTransaction();
        }

        try {
            // 6. Bucle de procesamiento de movimientos de cáscara con sentencias preparadas
            foreach ($datos as $row) {
                $idx_row_kx++;
                $faltan_kx = $total_filas_kx - $idx_row_kx;
                $porcen_kx = $total_filas_kx > 0 ? round(($idx_row_kx / $total_filas_kx) * 100, 1) : 100;

                // Throttling del progreso visual para no degradar el rendimiento con I/O HTTP
                if ($idx_row_kx % 15 === 0 || $idx_row_kx === $total_filas_kx) {
                    if (method_exists($this, 'actualizarAvanceFondo')) {
                        $this->actualizarAvanceFondo($porcen_kx, "Fila {$idx_row_kx} de {$total_filas_kx} ({$porcen_kx}% sede) | Faltan: {$faltan_kx}");
                    }

                    echo "<script>
                        var box = document.getElementById('progreso_kx_cascara_{$cod_empr}_{$cod_centro}');
                        if(box) {
                            box.innerHTML = '🌾 <b>Procesando Kardex Cáscara:</b> Fila <b style=\"color:#dcdcaa;\">{$idx_row_kx}</b> de <b style=\"color:#4ec9b0;\">{$total_filas_kx}</b> ({$porcen_kx}%) | <b>Procesadas:</b> <span style=\"color:#6a9955;\">{$idx_row_kx}</span> | <b>Faltan:</b> <span style=\"color:#f44747;\">{$faltan_kx}</span>';
                        }
                    </script>";
                    if (ob_get_level() > 0) { ob_flush(); flush(); }
                }

                $fecha_operar = (new DateTime($row["FEC_EMISION"]))->format('Y-m-d');

                // Asegurar asignación de proceso Cáscara
                if (empty($row["PROCESO"]) || trim($row["PROCESO"]) === '') {
                    $row["PROCESO"] = 'CASCARA';
                }

                // ENTRADAS DE CÁSCARA
                if ($row["TIPO"] === "E") {
                    // Liquidación de Compra (CLQ): colocar el costo de origen de la liquidación
                    if (($row["COD_OPERACION"] ?? '') === "CLQ" && floatval($row["COSTO_ORI"] ?? 0) > 0) {
                        $row["CAN_PRECIO_COSTO"] = $row["COSTO_ORI"];
                    }

                    // Entrada por Unión de Lotes o Reingreso/Extorno de Lote de Unión
                    $codLote = trim($row["COD_LOTE"] ?? '');
                    $esLoteUnion = (!empty($codLote) && $codLote !== '0000000000000000' && isset($mapLotesUnion[$codLote]));
                    if (stripos($row["OPERACION"] ?? '', 'UNION') !== false || stripos($row["PROCESO"] ?? '', 'UNION') !== false || $esLoteUnion) {
                        $row["PROCESO"] = 'CASCARA_UNION';
                        $costoAsignadoUnion = false;

                        // 1. Prioridad: Costo acumulado en memoria de las salidas del mismo proceso de unión
                        $nroProcEnt = trim($row["NRO_PROCESO"] ?? '');
                        if (!empty($nroProcEnt) && isset($costosUnionesGeneradas[$nroProcEnt]) && $costosUnionesGeneradas[$nroProcEnt]['kg'] > 0) {
                            $row["CAN_PRECIO_COSTO"] = $costosUnionesGeneradas[$nroProcEnt]['soles'] / $costosUnionesGeneradas[$nroProcEnt]['kg'];
                            $costoAsignadoUnion = true;
                        }

                        // 2. Prioridad: Procedimiento almacenado WEB.ObtenerCostoUnionKx
                        if (!$costoAsignadoUnion && !empty($codLote)) {
                            $stmtUnion->execute([$codLote]);
                            $unido = $stmtUnion->fetch(PDO::FETCH_OBJ);
                            $stmtUnion->closeCursor();
                            if ($unido && floatval($unido->CAN_COSTO ?? 0) > 0) {
                                $row["CAN_PRECIO_COSTO"] = $unido->CAN_COSTO;
                                $costoAsignadoUnion = true;
                            }
                        }
                    }

                    // Entrada por Transferencia Local / entre centros (debe tomar el mismo costo de la salida de transferencia)
                    if (stripos($row["OPERACION"] ?? '', 'TRANSFERENCIA') !== false) {
                        $costoAsignadoTr = false;
                        $codLoteTr = trim($row["COD_LOTE"] ?? '');
                        $ordenRefTr = trim($row["ORDEN_REF"] ?? '');

                        // 1. Prioridad: Buscar por ORDEN_REF (cod_reg_produccion) en memoria
                        if (!empty($ordenRefTr) && isset($mapaSalidasTransferenciaRef[$ordenRefTr]) && $mapaSalidasTransferenciaRef[$ordenRefTr] > 0) {
                            $row["CAN_PRECIO_COSTO"] = $mapaSalidasTransferenciaRef[$ordenRefTr];
                            $costoAsignadoTr = true;
                        }

                        // 2. Prioridad Lote: Mapa en memoria de salidas por transferencia del lote de datos actual
                        if (!$costoAsignadoTr && !empty($codLoteTr) && $codLoteTr !== '0000000000000000' && isset($mapaSalidasTransferencia[$codLoteTr]) && $mapaSalidasTransferencia[$codLoteTr] > 0) {
                            $row["CAN_PRECIO_COSTO"] = $mapaSalidasTransferencia[$codLoteTr];
                            $costoAsignadoTr = true;
                        }

                        // 3. Fallback: costo promedio ponderado continuo en memoria del proceso
                        $procEnt = empty($row["PROCESO"]) ? 'CASCARA' : $row["PROCESO"];
                        $pIdEnt = trim($row["COD_PRODUCTO"] ?? '');
                        $keyProcEnt = $pIdEnt . '_' . $procEnt;
                        if (!$costoAsignadoTr && !empty($pIdEnt) && isset($runningSaldosKx[$keyProcEnt]) && $runningSaldosKx[$keyProcEnt]['cu'] > 0) {
                            $row["CAN_PRECIO_COSTO"] = $runningSaldosKx[$keyProcEnt]['cu'];
                            $costoAsignadoTr = true;
                        } elseif (!$costoAsignadoTr && !empty($pIdEnt) && isset($runningSaldosKx[$pIdEnt]) && $runningSaldosKx[$pIdEnt]['cu'] > 0) {
                            $row["CAN_PRECIO_COSTO"] = $runningSaldosKx[$pIdEnt]['cu'];
                            $costoAsignadoTr = true;
                        }

                        // 4. Si no se encontró en memoria, consultar por referencias asociadas de orden
                        if (!$costoAsignadoTr) {
                            $codRegInv = $row["COD_REGISTRO_INVENTARIO"] ?? '';
                            $stmtTransferencia->execute([$codRegInv]);
                            $kxOrigen = $stmtTransferencia->fetch(PDO::FETCH_OBJ);
                            $stmtTransferencia->closeCursor();

                            if ($kxOrigen && floatval($kxOrigen->CAN_PRECIO_COSTO ?? 0) > 0) {
                                $row["CAN_PRECIO_COSTO"] = $kxOrigen->CAN_PRECIO_COSTO;
                                $costoAsignadoTr = true;
                            }
                        }

                        // 5. Fallback directo: buscar en ALM.REGISTRO_KARDEX la salida por transferencia con el mismo COD_LOTE
                        if (!$costoAsignadoTr && !empty($codLoteTr) && $codLoteTr !== '0000000000000000') {
                            $stmtTransfLoteDirecto->execute([$row["COD_EMPR"], $codLoteTr]);
                            $kxSalDirecto = $stmtTransfLoteDirecto->fetch(PDO::FETCH_OBJ);
                            $stmtTransfLoteDirecto->closeCursor();

                            if ($kxSalDirecto && floatval($kxSalDirecto->CAN_PRECIO_COSTO ?? 0) > 0) {
                                $row["CAN_PRECIO_COSTO"] = $kxSalDirecto->CAN_PRECIO_COSTO;
                                $costoAsignadoTr = true;
                            }
                        }

                        // 6. Fallback final: si ya viene con costo desde tb_DatosKardex (igualado por ORDEN_REF)
                        if (!$costoAsignadoTr && floatval($row["CAN_PRECIO_COSTO"] ?? 0) > 0) {
                            $costoAsignadoTr = true;
                        }

                        if ($costoAsignadoTr) {
                            $row["CAN_TOTAL_SOLES"] = round(floatval($row["CAN_PRODUCTO"]) * floatval($row["CAN_PRECIO_COSTO"]), 4);
                        }
                    }

                    // Actualizar costo promedio ponderado continuo en memoria para entradas
                    $pIdEnt = trim($row["COD_PRODUCTO"] ?? '');
                    if (!empty($pIdEnt)) {
                        $procEnt = empty($row["PROCESO"]) ? 'CASCARA' : $row["PROCESO"];
                        $keyProcEnt = $pIdEnt . '_' . $procEnt;
                        if (!isset($runningSaldosKx[$keyProcEnt])) {
                            $runningSaldosKx[$keyProcEnt] = ['cant' => 0, 'soles' => 0, 'cu' => 0];
                        }
                        $canEnt = floatval($row["CAN_PRODUCTO"]);
                        $cuEnt  = floatval($row["CAN_PRECIO_COSTO"]);
                        $runningSaldosKx[$keyProcEnt]['cant']  += $canEnt;
                        $runningSaldosKx[$keyProcEnt]['soles'] += ($canEnt * $cuEnt);
                        $runningSaldosKx[$keyProcEnt]['cu'] = $runningSaldosKx[$keyProcEnt]['cant'] > 0 ? $runningSaldosKx[$keyProcEnt]['soles'] / $runningSaldosKx[$keyProcEnt]['cant'] : 0;
                        if ($procEnt === 'CASCARA') {
                            $runningSaldosKx[$pIdEnt] = $runningSaldosKx[$keyProcEnt];
                        }
                    }

                    // Registrar en ALM.REGISTRO_KARDEX con prepared statement optimizado
                    $this->GuardarRegistroKardexCascaraPdo($row, $stmtExisteKx, $stmtUpdateKx, $stmtInsertKx, $idx_row_kx);

                    // Actualizar saldos de cáscara
                    if (method_exists($this, 'LlenarKardexSaldo')) {
                        $tipoKxFinal = empty($row["PROCESO"]) ? 'CASCARA' : $row["PROCESO"];
                        $this->LlenarKardexSaldo(
                            $row["COD_EMPR"],
                            $row["COD_CENTRO"],
                            $row["COD_PRODUCTO"],
                            $tipoKxFinal,
                            $row["CAN_PRODUCTO"],
                            $row["CAN_PRECIO_COSTO"],
                            $row["FEC_EMISION"]
                        );
                    }
                } 
                // SALIDAS DE CÁSCARA (Consumo Pilado, Salida por Transferencia, Salida por Unión)
                elseif ($row["TIPO"] === "S") {
                    // Obtener costo unitario promedio disponible para el lote o producto
                    $tipoKxSalida = empty($row["PROCESO"]) ? 'CASCARA' : $row["PROCESO"];
                    $pIdSal = trim($row["COD_PRODUCTO"] ?? '');

                    $esUnion = (stripos($row["OPERACION"] ?? '', 'UNIÓN') !== false || stripos($row["OPERACION"] ?? '', 'UNION') !== false);

                    if ($esUnion) {
                        // Salida por Unión de Lotes (CONSUMO POR UNIÓN DE LOTES):
                        // El lote componente residía en CASCARA y se descuenta al costo promedio ponderado del producto
                        $row["PROCESO"] = 'CASCARA';
                        $costoPromedio = 0;
                        $keyProcSal = $pIdSal . '_CASCARA';
                        if (!empty($pIdSal) && isset($runningSaldosKx[$keyProcSal]) && $runningSaldosKx[$keyProcSal]['cu'] > 0) {
                            $costoPromedio = $runningSaldosKx[$keyProcSal]['cu'];
                        } elseif (!empty($pIdSal) && isset($runningSaldosKx[$pIdSal]) && $runningSaldosKx[$pIdSal]['cu'] > 0) {
                            $costoPromedio = $runningSaldosKx[$pIdSal]['cu'];
                        }

                        if ($costoPromedio <= 0) {
                            $saldoKx = DB::connection('sqlsrv')->selectOne("
                                SELECT TOP 1 costo_uni
                                FROM WEB.kardex_saldo WITH(NOLOCK)
                                WHERE empresa_id = ?
                                  AND centro_id = ?
                                  AND producto_id = ?
                                  AND proceso = 'CASCARA'
                                  AND fecha <= ?
                                  AND activo = 1
                                ORDER BY fecha DESC, fec_mod DESC
                            ", [$row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $row["FEC_EMISION"]]);
                            if ($saldoKx && floatval($saldoKx->costo_uni) > 0) {
                                $costoPromedio = floatval($saldoKx->costo_uni);
                            }
                        }

                        if ($costoPromedio > 0) {
                            $row["CAN_PRECIO_COSTO"] = $costoPromedio;
                        }
                        $row["CAN_TOTAL_SOLES"] = round(floatval($row["CAN_PRODUCTO"]) * floatval($row["CAN_PRECIO_COSTO"]), 4);

                        // Acumular en memoria el costo de la salida para el proceso de unión correspondiente
                        $nroProcUnion = trim($row["NRO_PROCESO"] ?? '');
                        if (!empty($nroProcUnion)) {
                            if (!isset($costosUnionesGeneradas[$nroProcUnion])) {
                                $costosUnionesGeneradas[$nroProcUnion] = ['kg' => 0, 'soles' => 0];
                            }
                            $costosUnionesGeneradas[$nroProcUnion]['kg'] += floatval($row["CAN_PRODUCTO"]);
                            $costosUnionesGeneradas[$nroProcUnion]['soles'] += (floatval($row["CAN_PRODUCTO"]) * floatval($row["CAN_PRECIO_COSTO"]));
                        }
                    } else {
                        // Si es salida por consumo a pilado, diferenciar si el lote proviene de una unión o de compra normal
                        if (stripos($row["OPERACION"] ?? '', 'CONSUMO') !== false) {
                            $codLoteSal = trim($row["COD_LOTE"] ?? '');
                            if (!empty($codLoteSal) && isset($mapLotesUnion[$codLoteSal])) {
                                $row["PROCESO"] = 'CASCARA_UNION';
                            } else {
                                $row["PROCESO"] = 'CASCARA';
                            }
                        }

                        // Salidas operativas (CONSUMO PILADO, SALIDA POR TRANSFERENCIA, etc.): toman el costo promedio ponderado actual
                        $costoPromedio = 0;

                        // Prioridad 1: Costo promedio continuo en memoria del proceso
                        $procSal = empty($row["PROCESO"]) ? 'CASCARA' : $row["PROCESO"];
                        $keyProcSal = $pIdSal . '_' . $procSal;
                        if (!empty($pIdSal) && isset($runningSaldosKx[$keyProcSal]) && $runningSaldosKx[$keyProcSal]['cu'] > 0) {
                            $costoPromedio = $runningSaldosKx[$keyProcSal]['cu'];
                        } elseif ($procSal === 'CASCARA' && !empty($pIdSal) && isset($runningSaldosKx[$pIdSal]) && $runningSaldosKx[$pIdSal]['cu'] > 0) {
                            $costoPromedio = $runningSaldosKx[$pIdSal]['cu'];
                        }

                        // Prioridad 2: Consulta directa a WEB.kardex_saldo a la fecha
                        if ($costoPromedio <= 0) {
                            $saldoKx = DB::connection('sqlsrv')->selectOne("
                                SELECT TOP 1 costo_uni
                                FROM WEB.kardex_saldo WITH(NOLOCK)
                                WHERE empresa_id = ?
                                  AND centro_id = ?
                                  AND producto_id = ?
                                  AND proceso = ?
                                  AND fecha <= ?
                                  AND activo = 1
                                ORDER BY fecha DESC, fec_mod DESC
                            ", [$row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $procSal, $row["FEC_EMISION"]]);

                            if (!$saldoKx || floatval($saldoKx->costo_uni) <= 0) {
                                $saldoKx = DB::connection('sqlsrv')->selectOne("
                                    SELECT TOP 1 costo_uni
                                    FROM WEB.kardex_saldo WITH(NOLOCK)
                                    WHERE empresa_id = ?
                                      AND centro_id = ?
                                      AND producto_id = ?
                                      AND proceso = ?
                                      AND activo = 1
                                    ORDER BY fecha DESC, fec_mod DESC
                                ", [$row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $procSal]);
                            }

                            if ($saldoKx && floatval($saldoKx->costo_uni) > 0) {
                                $costoPromedio = floatval($saldoKx->costo_uni);
                            }
                        }

                        if ($costoPromedio > 0) {
                            $row["CAN_PRECIO_COSTO"] = $costoPromedio;
                            $row["CAN_TOTAL_SOLES"]  = round(floatval($row["CAN_PRODUCTO"]) * $costoPromedio, 4);
                        }

                        // Si es salida por transferencia, registrar en el mapa para que su ingreso par use exactamente este costo
                        if (stripos($row["OPERACION"] ?? '', 'TRANSFERENCIA') !== false) {
                            $loteS = trim($row["COD_LOTE"] ?? '');
                            $refS  = trim($row["ORDEN_REF"] ?? '');
                            $costoS = floatval($row["CAN_PRECIO_COSTO"] ?? 0);
                            if (!empty($loteS) && $loteS !== '0000000000000000' && $costoS > 0) {
                                $mapaSalidasTransferencia[$loteS] = $costoS;
                            }
                            if (!empty($refS) && $costoS > 0) {
                                $mapaSalidasTransferenciaRef[$refS] = $costoS;
                            }
                        }
                    }

                    // Actualizar costo promedio ponderado continuo en memoria para salidas
                    if (!empty($pIdSal)) {
                        $procSal = empty($row["PROCESO"]) ? 'CASCARA' : $row["PROCESO"];
                        $keyProcSal = $pIdSal . '_' . $procSal;
                        if (!isset($runningSaldosKx[$keyProcSal])) {
                            $runningSaldosKx[$keyProcSal] = ['cant' => 0, 'soles' => 0, 'cu' => 0];
                        }
                        $canSal = floatval($row["CAN_PRODUCTO"]);
                        $cuSal  = floatval($row["CAN_PRECIO_COSTO"]);
                        $runningSaldosKx[$keyProcSal]['cant']  -= $canSal;
                        $runningSaldosKx[$keyProcSal]['soles'] -= ($canSal * $cuSal);
                        if ($runningSaldosKx[$keyProcSal]['cant'] > 0) {
                            if (!$esUnion) {
                                // En salidas normales a costo ponderado, el costo unitario remanente se mantiene
                                if ($runningSaldosKx[$keyProcSal]['soles'] > 0) {
                                    $runningSaldosKx[$keyProcSal]['cu'] = $runningSaldosKx[$keyProcSal]['soles'] / $runningSaldosKx[$keyProcSal]['cant'];
                                }
                            } else {
                                $runningSaldosKx[$keyProcSal]['cu'] = $runningSaldosKx[$keyProcSal]['soles'] / $runningSaldosKx[$keyProcSal]['cant'];
                            }
                        } else {
                            $runningSaldosKx[$keyProcSal]['cant'] = 0;
                            $runningSaldosKx[$keyProcSal]['soles'] = 0;
                            $runningSaldosKx[$keyProcSal]['cu'] = 0;
                        }
                        if ($procSal === 'CASCARA') {
                            $runningSaldosKx[$pIdSal] = $runningSaldosKx[$keyProcSal];
                        }
                    }

                    // Registrar salida en ALM.REGISTRO_KARDEX con prepared statement optimizado
                    $this->GuardarRegistroKardexCascaraPdo($row, $stmtExisteKx, $stmtUpdateKx, $stmtInsertKx, $idx_row_kx);

                    // Disminuir saldo en kardex saldo
                    if (method_exists($this, 'LlenarKardexSaldo')) {
                        $tipoKxSalidaFinal = empty($row["PROCESO"]) ? 'CASCARA' : $row["PROCESO"];
                        $this->LlenarKardexSaldo(
                            $row["COD_EMPR"],
                            $row["COD_CENTRO"],
                            $row["COD_PRODUCTO"],
                            $tipoKxSalidaFinal,
                            -$row["CAN_PRODUCTO"],
                            $row["CAN_PRECIO_COSTO"],
                            $row["FEC_EMISION"]
                        );
                    }
                }
            }

            if (!$dentroDeTransaccion) {
                DB::connection('sqlsrv')->commit();
            }
        } catch (\Exception $e) {
            if (!$dentroDeTransaccion) {
                DB::connection('sqlsrv')->rollBack();
            }
            throw $e;
        }

        echo "<script>
            var box = document.getElementById('progreso_kx_cascara_{$cod_empr}_{$cod_centro}');
            if(box) {
                box.innerHTML = '🌾 <b>Kardex Cáscara completado:</b> <span style=\"color:#6a9955;\">{$total_filas_kx} registros de cáscara procesados exitosamente.</span>';
            }
        </script>";
        if (ob_get_level() > 0) { ob_flush(); flush(); }

        // 6.5 Sincronizar y conciliar costos de uniones de cáscara (garantiza cero diferencia entre salidas e ingresos)
        $this->SincronizarCostosUnionesCascara($cod_empr, $cod_centro, $fecha_ini, $fecha_fin);

        // 6.6 Sincronizar costos de salidas en ALM.REGISTRO_KARDEX y saldos de cierre del mes en WEB.kardex_saldo
        // Se ejecuta antes del asiento contable para que el consumo (612101 / 241111) tome los costos ya conciliados
        $this->SincronizarCierreMesKardexCascara($cod_empr, $cod_centro, $fecha_ini, $fecha_fin);

        // 7. Generar Asiento Contable Automático de Consumo de Arroz Cáscara (Cuentas 241111 / 612101)
        $this->GenerarAsientoConsumoCascara($cod_empr, $cod_centro, $fecha_ini, $fecha_fin);

        return $total_filas_kx;
    }

    /**
     * Genera el asiento contable de consumo de Arroz Cáscara (Cuentas 241111 / 612101 y destinos 901111 / 791101)
     * invocando el procedimiento almacenado dedicado [WEB].[APLICAR_ASIENTO_CASCARA].
     *
     * @param string $cod_empr Código de empresa
     * @param string $cod_centro Código de centro / sede
     * @param string $fecha_ini Fecha inicial del período (YYYY-MM-DD)
     * @param string $fecha_fin Fecha final del período (YYYY-MM-DD)
     * @param string $cod_usuario Código de usuario que registra (opcional)
     * @return array Resultado de la generación del asiento
     */
    public function GenerarAsientoConsumoCascara($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $cod_usuario = 'AUTOMATICO')
    {
        $nomCentroMapa = ['CEN0000000000001' => 'Chiclayo', 'CEN0000000000002' => 'Lima', 'CEN0000000000004' => 'Rioja', 'CEN0000000000006' => 'Bellavista'];
        $nomSedeTxt = $nomCentroMapa[$cod_centro] ?? $cod_centro;

        if (method_exists($this, 'actualizarAvanceFondo')) {
            $this->actualizarAvanceFondo(92, "Generando asiento contable de consumo Cáscara (Cuentas 241111 / 612101)...");
        }

        $anio = date('Y', strtotime($fecha_ini));
        $mes  = str_pad(date('m', strtotime($fecha_ini)), 2, '0', STR_PAD_LEFT);

        try {
            $resultado = DB::connection('sqlsrv')->select("
                EXEC [WEB].[APLICAR_ASIENTO_CASCARA]
                    @COD_EMPR    = ?,
                    @COD_CENTRO  = ?,
                    @COD_ANIO    = ?,
                    @COD_MES     = ?,
                    @COD_USUARIO = ?
            ", [$cod_empr, $cod_centro, $anio, $mes, $cod_usuario]);

            $codAsiento = '';
            $total = 0.0;
            $estado = 'SIN_MOVIMIENTO';
            $mensaje = '';

            foreach ($resultado as $r) {
                if (!empty($r->COD_ASIENTO)) {
                    $codAsiento = $r->COD_ASIENTO;
                }
                if (!empty($r->ESTADO)) {
                    $estado = $r->ESTADO;
                }
                if (!empty($r->MENSAJE)) {
                    $mensaje = $r->MENSAJE;
                }
                if (isset($r->TOTAL) && floatval($r->TOTAL) > 0) {
                    $total = floatval($r->TOTAL);
                }
            }

            if (!empty($codAsiento)) {
                $estado = 'EXITO';
                if ($total <= 0) {
                    $asientoRow = DB::connection('sqlsrv')->selectOne("SELECT CAN_TOTAL_DEBE FROM WEB.asientos (NOLOCK) WHERE COD_ASIENTO = ?", [$codAsiento]);
                    if ($asientoRow && floatval($asientoRow->CAN_TOTAL_DEBE) > 0) {
                        $total = floatval($asientoRow->CAN_TOTAL_DEBE) / 2;
                    }
                }
            }

            if ($estado === 'EXITO') {
                $montoFormateado = number_format($total, 2, '.', ',');
                echo "<div style='margin-left:40px;padding:8px;background:#1e1e1e;border-left:4px solid #4ec9b0;border-radius:4px;margin-top:4px;font-family:Consolas,monospace;color:#d4d4d4;'>";
                echo "📑 <b>Asiento Cáscara Generado:</b> Asiento <b style='color:#4ec9b0;'>$codAsiento</b> | Cuenta <b>241111</b> (Haber) / <b>612101</b> (Debe) | Monto: <b style='color:#dcdcaa;'>S/ $montoFormateado</b>";
                echo "</div>";
            } elseif ($estado === 'SIN_MOVIMIENTO') {
                echo "<div style='margin-left:40px;padding:6px;background:#1e1e1e;border-left:4px solid #858585;border-radius:4px;margin-top:4px;font-family:Consolas,monospace;color:#9cdcfe;'>";
                echo "ℹ️ <b>Asiento Cáscara:</b> No se registraron salidas de consumo para el período. No se requiere generar asiento.";
                echo "</div>";
            } else {
                echo "<div style='margin-left:40px;padding:6px;background:#1e1e1e;border-left:4px solid #f44747;border-radius:4px;margin-top:4px;font-family:Consolas,monospace;color:#f44747;'>";
                echo "⚠️ <b>Aviso Asiento Cáscara:</b> " . htmlspecialchars($mensaje);
                echo "</div>";
            }
            if (method_exists($this, 'actualizarAvanceFondo')) {
                $msgAsiento = !empty($codAsiento)
                    ? "Asiento contable Cáscara generado ({$codAsiento})."
                    : "Asiento contable Cáscara sincronizado.";
                $this->actualizarAvanceFondo(96, $msgAsiento);
            }

            if (ob_get_level() > 0) { ob_flush(); flush(); }

            return [
                'success'     => ($estado === 'EXITO' || $estado === 'SIN_MOVIMIENTO'),
                'estado'      => $estado,
                'cod_asiento' => $codAsiento,
                'total'       => $total,
                'mensaje'     => $mensaje
            ];
        } catch (\Exception $e) {
            echo "<div style='margin-left:40px;padding:6px;background:#1e1e1e;border-left:4px solid #f44747;border-radius:4px;margin-top:4px;font-family:Consolas,monospace;color:#f44747;'>";
            echo "❌ <b>Error al generar Asiento Cáscara:</b> " . htmlspecialchars($e->getMessage());
            echo "</div>";
            if (method_exists($this, 'actualizarAvanceFondo')) {
                $this->actualizarAvanceFondo(96, "Error al generar asiento contable Cáscara.");
            }

            if (ob_get_level() > 0) { ob_flush(); flush(); }

            return [
                'success' => false,
                'estado'  => 'ERROR',
                'mensaje' => $e->getMessage()
            ];
        }
    }

    /**
     * Guarda o actualiza una fila en ALM.REGISTRO_KARDEX para Arroz Cáscara utilizando
     * sentencias preparadas de PDO ya compiladas para máximo rendimiento.
     */
    public function GuardarRegistroKardexCascaraPdo($row, $stmtExiste, $stmtUpdate, $stmtInsert, $secIndex = 0)
    {
        $tipo_kx = empty($row["PROCESO"]) ? 'CASCARA' : trim($row["PROCESO"]);
        $mes = $row["MES"] ?? date('m', strtotime($row["FEC_EMISION"]));
        $nro_serie = $row["NRO_SERIE"] ?? ($row["NRO_DOC"] ?? '');
        $nro_proceso = $row["NRO_PROCESO"] ?? '';
        $operacion = $row["OPERACION"] ?? '';
        $ruc = $row["RUC"] ?? '';
        $cliente = $row["CLIENTE"] ?? '';
        $can_producto = $row["CAN_PRODUCTO"] ?? 0;
        $can_precio_costo = $row["CAN_PRECIO_COSTO"] ?? 0;
        $nom_producto = $row["NOM_PRODUCTO"] ?? '';
        $nom_centro = $row["NOM_CENTRO"] ?? '';
        $cod_lote = $row["COD_LOTE"] ?? '';
        $cod_almacen = $row["COD_ALMACEN"] ?? '';
        $cod_produccion = $row["COD_PRODUCCION"] ?? '';
        $orden_ref = $row["ORDEN_REF"] ?? '';
        $cod_reg_inv = $row["COD_REGISTRO_INVENTARIO"] ?? '';
        $cod_producto = $row["COD_PRODUCTO"] ?? '';
        $cod_empr = $row["COD_EMPR"] ?? '';
        $cod_centro = $row["COD_CENTRO"] ?? '';
        $tipo = $row["TIPO"] ?? '';
        $fec_emision = $row["FEC_EMISION"] ?? date('Y-m-d');

        // Generar timestamp secuencial coherente con la fecha de emisión y prioridad intradía
        $secOffset = $secIndex % 86400;
        $fec_usuario_creado = date('Y-m-d', strtotime($fec_emision)) . ' ' . sprintf('%02d:%02d:%02d', intdiv($secOffset, 3600), intdiv($secOffset % 3600, 60), $secOffset % 60);

        // 1. Verificar si ya existe el registro con la sentencia preparada
        $stmtExiste->execute([
            $cod_reg_inv,
            $cod_producto,
            $cod_empr,
            $cod_centro
        ]);
        $existe = $stmtExiste->fetch(PDO::FETCH_ASSOC);
        $stmtExiste->closeCursor();

        if ($existe) {
            // 2. Actualizar registro existente
            $stmtUpdate->execute([
                $tipo,
                $tipo_kx,
                $mes,
                $fec_emision,
                $nro_serie,
                $nro_proceso,
                $operacion,
                $ruc,
                $cliente,
                $can_producto,
                $can_precio_costo,
                $nom_producto,
                $nom_centro,
                $cod_lote,
                $cod_almacen,
                $cod_produccion,
                $orden_ref,
                $fec_usuario_creado,
                // WHERE params:
                $cod_reg_inv,
                $cod_producto,
                $cod_empr,
                $cod_centro
            ]);
            $stmtUpdate->closeCursor();
            return true;
        }

        // 3. Insertar nuevo registro
        $stmtInsert->execute([
            $tipo,
            $tipo_kx,
            $mes,
            $fec_emision,
            $nro_serie,
            $nro_proceso,
            $operacion,
            $ruc,
            $cliente,
            $cod_empr,
            $cod_centro,
            $can_producto,
            $can_precio_costo,
            $cod_producto,
            $nom_producto,
            $nom_centro,
            $cod_lote,
            $cod_almacen,
            $cod_produccion,
            $orden_ref,
            $cod_reg_inv,
            $fec_usuario_creado
        ]);
        $stmtInsert->closeCursor();
        return true;
    }

    /**
     * Guarda o actualiza una fila en ALM.REGISTRO_KARDEX para Arroz Cáscara.
     */
    public function GuardarRegistroKardexCascara($row)
    {
        $tipo_kx = empty($row["PROCESO"]) ? 'CASCARA' : trim($row["PROCESO"]);

        $registroExistente = AlmRegistroKardex::where('COD_REGISTRO_INVENTARIO', $row["COD_REGISTRO_INVENTARIO"])
            ->where('COD_PRODUCTO', $row["COD_PRODUCTO"])
            ->where('COD_EMPR', $row["COD_EMPR"])
            ->where('COD_CENTRO', $row["COD_CENTRO"])
            ->where('COD_ACTIVO', 1)
            ->first();

        if ($registroExistente) {
            $registroExistente->TIPO = $row["TIPO"];
            $registroExistente->TIPO_KX = $tipo_kx;
            $registroExistente->MES = $row["MES"] ?? date('m', strtotime($row["FEC_EMISION"]));
            $registroExistente->FEC_EMISION = $row["FEC_EMISION"];
            $registroExistente->OPERACION = $row["OPERACION"];
            $registroExistente->RUC = $row["RUC"] ?? '';
            $registroExistente->CLIENTE = $row["CLIENTE"] ?? '';
            $registroExistente->CAN_PRODUCTO = $row["CAN_PRODUCTO"];
            $registroExistente->CAN_PRECIO_COSTO = $row["CAN_PRECIO_COSTO"];
            $registroExistente->NOM_PRODUCTO = $row["NOM_PRODUCTO"] ?? '';
            $registroExistente->NOM_CENTRO = $row["NOM_CENTRO"] ?? '';
            $registroExistente->COD_LOTE = $row["COD_LOTE"] ?? '';
            $registroExistente->COD_ALMACEN = $row["COD_ALMACEN"] ?? '';
            $registroExistente->save();
            return $registroExistente;
        }

        $registro = new AlmRegistroKardex;
        $registro->TIPO = $row["TIPO"];
        $registro->TIPO_KX = $tipo_kx;
        $registro->MES = $row["MES"] ?? date('m', strtotime($row["FEC_EMISION"]));
        $registro->FEC_EMISION = $row["FEC_EMISION"];
        $registro->NRO_SERIE = $row["NRO_SERIE"] ?? '';
        $registro->NRO_PROCESO = $row["NRO_PROCESO"] ?? '';
        $registro->OPERACION = $row["OPERACION"];
        $registro->RUC = $row["RUC"] ?? '';
        $registro->CLIENTE = $row["CLIENTE"] ?? '';
        $registro->COD_EMPR = $row["COD_EMPR"];
        $registro->COD_CENTRO = $row["COD_CENTRO"];
        $registro->CAN_PRODUCTO = $row["CAN_PRODUCTO"];
        $registro->CAN_PRECIO_COSTO = $row["CAN_PRECIO_COSTO"];
        $registro->COD_PRODUCTO = $row["COD_PRODUCTO"];
        $registro->NOM_PRODUCTO = $row["NOM_PRODUCTO"] ?? '';
        $registro->NOM_CENTRO = $row["NOM_CENTRO"] ?? '';
        $registro->COD_LOTE = $row["COD_LOTE"] ?? '';
        $registro->COD_ALMACEN = $row["COD_ALMACEN"] ?? '';
        $registro->COD_ACTIVO = 1;
        $registro->save();

        return $registro;
    }

    /**
     * Concilia y valida los comprobantes de compras entre ALM.REGISTRO_KARDEX y los asientos contables de la cuenta 201111.
     *
     * @param string $cod_empr Código de empresa
     * @param string $fecha_ini Fecha de inicio (YYYY-MM-DD)
     * @param string $fecha_fin Fecha de fin (YYYY-MM-DD)
     * @return array Resumen y lista detallada de conciliación de comprobantes
     */
    public function ConciliarComprasCuenta201111($cod_empr, $fecha_ini, $fecha_fin)
    {
        // 1. Obtener Compras Operativas directamente desde TB_DATOSKARDEX (previo al procesamiento de kardex)
        $kardex_compras = DB::connection('sqlsrv')->select("
            SELECT 
                t1.COD_EMPR,
                MAX(E.NOM_EMPR) AS NOMBRE_EMPRESA,
                MAX(t1.COD_CENTRO) AS COD_CENTRO,
                MAX(t1.NOM_CENTRO) AS NOM_CENTRO,
                ISNULL(NULLIF(t1.NRO_DOC, ''), 'S/N') AS COMPROBANTE,
                MAX(t1.RUC) AS RUC,
                MAX(t1.CLIENTE) AS PROVEEDOR,
                MIN(CONVERT(VARCHAR, t1.FEC_EMISION, 103)) AS FECHA_EMISION,
                MAX(t1.NOM_PRODUCTO) AS NOM_PRODUCTO,
                MAX(t1.OPERACION) AS OPERACION,
                SUM(CAST(t1.CAN_PRODUCTO AS FLOAT)) AS CANTIDAD,
                SUM(CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(ISNULL(NULLIF(t1.COSTO_ORI, 0), t1.CAN_PRECIO_COSTO) AS FLOAT)) AS TOTAL_SOLES
            FROM TB_DATOSKARDEX(NOLOCK) t1
            LEFT JOIN STD.EMPRESA(NOLOCK) E ON t1.COD_EMPR = E.COD_EMPR
            WHERE t1.COD_EMPR = ?
              AND t1.FEC_EMISION BETWEEN ? AND ?
              AND t1.TIPO = 'E'
              AND t1.PROCESO = 'CASCARA'
              AND t1.COD_OPERACION = 'CLQ'
              AND (t1.NOM_PRODUCTO LIKE '%CASCARA%' OR t1.NOM_PRODUCTO LIKE '%CÁSCARA%')
            GROUP BY t1.COD_EMPR, ISNULL(NULLIF(t1.NRO_DOC, ''), 'S/N')
            ORDER BY MIN(t1.FEC_EMISION) ASC, COMPROBANTE ASC
        ", [$cod_empr, $fecha_ini, $fecha_fin]);

        // 2. Obtener Compras Contables en el Debe de la Cuenta 241111 (Materia Prima Arroz Cáscara)
        $contable_compras = DB::connection('sqlsrv')->select("
            SELECT 
                AST.COD_EMPR,
                MAX(E.NOM_EMPR) AS NOMBRE_EMPRESA,
                ISNULL(NULLIF(ISNULL(AST.NRO_SERIE, '') + '-' + ISNULL(AST.NRO_DOC, ''), '-'), AST.COD_ASIENTO) AS COMPROBANTE,
                MAX(COALESCE(EMP_CLI.NRO_DOCUMENTO, AST.COD_EMPR_CLI)) AS RUC,
                MAX(COALESCE(EMP_CLI.NOM_EMPR, AST.TXT_EMPR_CLI)) AS PROVEEDOR,
                MIN(CONVERT(VARCHAR, AST.FEC_ASIENTO, 103)) AS FECHA_EMISION,
                MIN(AST.NRO_ASIENTO) AS NUMERO_ASIENTO,
                MIN(AST.COD_ASIENTO) AS NRO_LIBRO,
                MIN(ASTMOV.TXT_GLOSA) AS GLOSA,
                MAX(ASTMOV.TXT_CUENTA_CONTABLE) AS CUENTA,
                SUM(ROUND(ASTMOV.CAN_DEBE_MN, 4)) AS DEBE_SOLES
            FROM WEB.asientos (NOLOCK) AS AST
            INNER JOIN WEB.asientomovimientos (NOLOCK) AS ASTMOV ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
            LEFT JOIN STD.EMPRESA (NOLOCK) E ON AST.COD_EMPR = E.COD_EMPR
            LEFT JOIN STD.EMPRESA (NOLOCK) EMP_CLI ON EMP_CLI.COD_EMPR = IIF(ASTMOV.COD_EMPR_CLI_REF IS NULL OR ASTMOV.COD_EMPR_CLI_REF = '', AST.COD_EMPR_CLI, ASTMOV.COD_EMPR_CLI_REF)
            WHERE ASTMOV.TXT_CUENTA_CONTABLE LIKE '241111%'
              AND AST.COD_EMPR = ?
              AND AST.FEC_ASIENTO BETWEEN ? AND ?
              AND AST.COD_ESTADO = 1
              AND ASTMOV.COD_ESTADO = 1
              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
              AND AST.COD_CATEGORIA_TIPO_ASIENTO <> 'TAS0000000000000'
              AND AST.TXT_CATEGORIA_TIPO_ASIENTO NOT LIKE '%APERTURA%'
              AND (AST.TXT_CATEGORIA_TIPO_ASIENTO LIKE '%COMPRA%' OR AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004' OR AST.TXT_CATEGORIA_TIPO_ASIENTO LIKE '%DIARIO%')
              AND ASTMOV.CAN_DEBE_MN > 0
              AND REPLACE(REPLACE(ISNULL(AST.NRO_SERIE, '') + ISNULL(AST.NRO_DOC, ''), '-', ''), '0', '') <> ''
            GROUP BY 
                AST.COD_EMPR,
                ISNULL(NULLIF(ISNULL(AST.NRO_SERIE, '') + '-' + ISNULL(AST.NRO_DOC, ''), '-'), AST.COD_ASIENTO)
            ORDER BY MIN(AST.FEC_ASIENTO) ASC, COMPROBANTE ASC
        ", [$cod_empr, $fecha_ini, $fecha_fin]);

        // Helpers de normalización
        $normalizar_doc = function($doc) {
            $doc = strtoupper(trim((string)$doc));
            if (empty($doc) || $doc === 'S/N') return 'S/N';
            if (preg_match('/^([A-Z0-9]+)[\s\-\_\/]+([0-9]+)$/', $doc, $m)) {
                $correlativo = ltrim($m[2], '0');
                if ($correlativo === '') $correlativo = '0';
                return $m[1] . '-' . $correlativo;
            }
            if (preg_match('/^([A-Z0-9]{4})(0*)([1-9][0-9]*)$/', $doc, $m)) {
                return $m[1] . '-' . $m[3];
            }
            return preg_replace('/[^A-Z0-9]/', '', $doc);
        };

        $normalizar_ruc = function($ruc) {
            $r = preg_replace('/[^0-9]/', '', trim((string)$ruc));
            return (strlen($r) >= 8) ? $r : 'S/RUC';
        };

        // 3. Preparar listas
        $k_list = [];
        $total_kardex = 0.00;
        foreach ($kardex_compras as $k) {
            $k_arr = (array)$k;
            $raw_doc = $k_arr['COMPROBANTE'] ?? '';
            $sub_docs = [];
            foreach (explode(',', $raw_doc) as $p) {
                $n = $normalizar_doc($p);
                if ($n !== '' && $n !== 'S/N') {
                    $sub_docs[] = $n;
                }
            }
            $k_arr['DOC_NORM']   = $normalizar_doc($raw_doc);
            $k_arr['DOCS_NORM']  = array_unique($sub_docs);
            $k_arr['RUC_NORM']   = $normalizar_ruc($k_arr['RUC'] ?? '');
            $k_arr['MATCHED']    = false;
            $total_kardex += floatval($k_arr['TOTAL_SOLES'] ?? 0);
            $k_list[] = $k_arr;
        }

        $c_list = [];
        $total_contable = 0.00;
        foreach ($contable_compras as $c) {
            $c_arr = (array)$c;
            $raw_doc = trim($c_arr['COMPROBANTE'] ?? '');
            // Omitir comprobantes sin correlativo real o documentos dummy de solo ceros (ej. 0000-0000000, 000-0000000)
            if (str_replace(['-', ' ', '0', '/'], '', $raw_doc) === '') {
                continue;
            }
            $c_arr['DOC_NORM'] = $normalizar_doc($raw_doc);
            $c_arr['RUC_NORM'] = $normalizar_ruc($c_arr['RUC'] ?? '');
            $c_arr['MATCHED']  = false;
            $total_contable += floatval($c_arr['DEBE_SOLES'] ?? 0);
            $c_list[] = $c_arr;
        }

        $lista_conciliada = [];
        $cant_coinciden = 0;
        $cant_solo_kardex = 0;
        $cant_solo_contable = 0;

        // PASO 1: Coincidencia de comprobantes (1 a 1 o 1 a N cuando hay múltiples comprobantes en Kardex)
        foreach ($k_list as &$k_item) {
            if ($k_item['MATCHED'] || empty($k_item['DOCS_NORM'])) continue;

            $matches_contables = [];
            foreach ($c_list as &$c_item) {
                if ($c_item['MATCHED']) continue;

                // Match si el documento contable está contenido en la lista de comprobantes del Kardex
                $matchDoc = in_array($c_item['DOC_NORM'], $k_item['DOCS_NORM']) || ($k_item['DOC_NORM'] === $c_item['DOC_NORM']);

                if ($matchDoc) {
                    $c_item['MATCHED'] = true;
                    $matches_contables[] = $c_item;
                }
            }
            unset($c_item);

            if (!empty($matches_contables)) {
                $k_item['MATCHED'] = true;
                $cant_coinciden++;

                // Consolidar todos los comprobantes contables coincidentes
                $debe_consolidado = 0.0;
                $comprobantes_cta = [];
                $asientos_cta = [];
                $libros_cta = [];
                $glosas_cta = [];
                $fecha_cta = $matches_contables[0]['FECHA_EMISION'] ?? '';
                $prov_cta = $matches_contables[0]['PROVEEDOR'] ?? '';
                $ruc_cta = $matches_contables[0]['RUC'] ?? '';
                $cuenta_cta = $matches_contables[0]['CUENTA'] ?? '';

                foreach ($matches_contables as $mc) {
                    $debe_consolidado += floatval($mc['DEBE_SOLES'] ?? 0);
                    if (!empty($mc['COMPROBANTE']) && !in_array($mc['COMPROBANTE'], $comprobantes_cta)) {
                        $comprobantes_cta[] = trim($mc['COMPROBANTE']);
                    }
                    if (!empty($mc['NUMERO_ASIENTO']) && !in_array($mc['NUMERO_ASIENTO'], $asientos_cta)) {
                        $asientos_cta[] = trim($mc['NUMERO_ASIENTO']);
                    }
                    if (!empty($mc['NRO_LIBRO']) && !in_array($mc['NRO_LIBRO'], $libros_cta)) {
                        $libros_cta[] = trim($mc['NRO_LIBRO']);
                    }
                    if (!empty($mc['GLOSA']) && !in_array($mc['GLOSA'], $glosas_cta)) {
                        $glosas_cta[] = trim($mc['GLOSA']);
                    }
                }

                $c_consolidado = [
                    'COD_EMPR'       => $matches_contables[0]['COD_EMPR'] ?? '',
                    'NOMBRE_EMPRESA' => $matches_contables[0]['NOMBRE_EMPRESA'] ?? '',
                    'COMPROBANTE'    => implode(', ', $comprobantes_cta),
                    'RUC'            => $ruc_cta,
                    'PROVEEDOR'      => $prov_cta,
                    'FECHA_EMISION'  => $fecha_cta,
                    'NUMERO_ASIENTO' => implode(', ', array_filter($asientos_cta)),
                    'NRO_LIBRO'      => implode(', ', array_filter($libros_cta)),
                    'GLOSA'          => implode(' | ', array_filter($glosas_cta)),
                    'CUENTA'         => $cuenta_cta,
                    'DEBE_SOLES'     => $debe_consolidado,
                    'ITEMS_AGRUPADOS'=> count($matches_contables),
                    'DETALLE_ITEMS'  => $matches_contables
                ];

                $monto_k = floatval($k_item['TOTAL_SOLES']);
                $diferencia = round($monto_k - $debe_consolidado, 4);

                $lista_conciliada[] = [
                    'comprobante' => $k_item['COMPROBANTE'],
                    'estado_key'  => 'coincide',
                    'kardex'      => $k_item,
                    'contable'    => $c_consolidado,
                    'diferencia'  => $diferencia,
                ];
            }
        }
        unset($k_item);

        // PASO 2: Solo Kardex
        foreach ($k_list as $k_item) {
            if (!$k_item['MATCHED']) {
                $cant_solo_kardex++;
                $lista_conciliada[] = [
                    'comprobante' => $k_item['COMPROBANTE'],
                    'estado_key'  => 'solo_kardex',
                    'kardex'      => $k_item,
                    'contable'    => null,
                    'diferencia'  => round(floatval($k_item['TOTAL_SOLES']), 4),
                ];
            }
        }

        // PASO 3: Solo Contable
        foreach ($c_list as $c_item) {
            if (!$c_item['MATCHED']) {
                $cant_solo_contable++;
                $lista_conciliada[] = [
                    'comprobante' => $c_item['COMPROBANTE'],
                    'estado_key'  => 'solo_contable',
                    'kardex'      => null,
                    'contable'    => $c_item,
                    'diferencia'  => round(-floatval($c_item['DEBE_SOLES']), 4),
                ];
            }
        }

        $diferencia_total = round($total_kardex - $total_contable, 4);

        return [
            'total_kardex'     => $total_kardex,
            'cant_kardex'      => count($kardex_compras),
            'total_contable'   => $total_contable,
            'cant_contable'    => count($contable_compras),
            'diferencia_total' => $diferencia_total,
            'cant_coinciden'   => $cant_coinciden,
            'cant_solo_kardex' => $cant_solo_kardex,
            'cant_solo_contable'=> $cant_solo_contable,
            'lista_conciliada' => $lista_conciliada,
        ];
    }

    /**
     * Sincroniza con precisión exacta los saldos de cierre del mes en WEB.kardex_saldo
     * para arroz cáscara, garantizando que el total en soles del reporte coincida al 100%.
     *
     * @param string $cod_empr
     * @param string $cod_centro
     * @param string $fecha_ini
     * @param string $fecha_fin
     */
    public function SincronizarCierreMesKardexCascara($cod_empr, $cod_centro, $fecha_ini, $fecha_fin)
    {
        try {
            $mes = intval(date('m', strtotime($fecha_ini)));
            $esInicioAnio = (date('m-d', strtotime($fecha_ini)) === '01-01');

            // Si es inicio de año (Enero), precargar el saldo de apertura desde el SP ALM.OBTENER_SALDO_KX
            $g_ini_apertura = [];
            if ($esInicioAnio) {
                try {
                    $stmtApertura = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC ALM.OBTENER_SALDO_KX @EMPRESA = ?, @CENTRO = ?, @FECHA = ?, @NOM_MAQ = ?');
                    $stmtApertura->execute([$cod_empr, $cod_centro, $fecha_ini, 'CASCARA']);
                    $rowsSp = $stmtApertura->fetchAll(\PDO::FETCH_ASSOC);
                    foreach ($rowsSp as $rSp) {
                        $pidSp = trim($rSp['COD_PRODUCTO'] ?? '');
                        if (!empty($pidSp)) {
                            $g_ini_apertura[$pidSp]['stck'] = ($g_ini_apertura[$pidSp]['stck'] ?? 0) + floatval($rSp['CAN_FIN_MAT'] ?? 0);
                            $g_ini_apertura[$pidSp]['soles'] = ($g_ini_apertura[$pidSp]['soles'] ?? 0) + (floatval($rSp['CAN_FIN_MAT'] ?? 0) * floatval($rSp['CAN_COSTO'] ?? 0));
                        }
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Error al precargar saldo de apertura de Cáscara vía ALM.OBTENER_SALDO_KX', [
                        'cod_empr'   => $cod_empr,
                        'cod_centro' => $cod_centro,
                        'fecha_ini'  => $fecha_ini,
                        'error'      => $e->getMessage(),
                    ]);
                }
            }

            foreach (['CASCARA', 'CASCARA_UNION'] as $procesoSync) {
                // Si se va a sincronizar CASCARA_UNION, re-conciliar primero las entradas por unión
                // para asegurar que tomen los costos definitivos ya ajustados en CASCARA
                if ($procesoSync === 'CASCARA_UNION') {
                    $this->SincronizarCostosUnionesCascara($cod_empr, $cod_centro, $fecha_ini, $fecha_fin);
                }

                // 1. Obtener movimientos de cáscara registrados en ALM.REGISTRO_KARDEX ordenados por ID
                $movs = DB::connection('sqlsrv')->select("
                    SELECT COD_PRODUCTO, TIPO, CAN_PRODUCTO, CAN_PRECIO_COSTO, COD_REGISTRO_INVENTARIO, FEC_EMISION, FEC_USUARIO_CREADO, COD_LOTE, OPERACION, ID
                    FROM ALM.REGISTRO_KARDEX WITH(NOLOCK)
                    WHERE COD_EMPR = ? AND COD_CENTRO = ? AND TIPO_KX = ?
                      AND FEC_EMISION >= ? AND FEC_EMISION <= ? AND COD_ACTIVO = 1
                    ORDER BY ID ASC
                ", [$cod_empr, $cod_centro, $procesoSync, $fecha_ini, $fecha_fin]);

                // 2. Obtener saldo inicial de cáscara desde WEB.kardex_saldo inmediatamente anterior a fecha_ini
                $rows_ini = DB::connection('sqlsrv')->select("
                    WITH UltimoSaldo AS (
                        SELECT producto_id, cantidad as cant_ini, total as soles_ini,
                               ROW_NUMBER() OVER(PARTITION BY producto_id ORDER BY fecha DESC) as rn
                        FROM WEB.kardex_saldo WITH(NOLOCK)
                        WHERE empresa_id = ? AND centro_id = ? AND proceso = ?
                          AND fecha < ? AND activo = 1
                    )
                    SELECT producto_id, cant_ini, soles_ini
                    FROM UltimoSaldo
                    WHERE rn = 1
                ", [$cod_empr, $cod_centro, $procesoSync, $fecha_ini]);

                $g_inicial = [];
                foreach ($rows_ini as $ini) {
                    $pid = trim($ini->producto_id);
                    $g_inicial[$pid]['stck'] = floatval($ini->cant_ini);
                    $g_inicial[$pid]['soles'] = floatval($ini->soles_ini);
                }

                // Si es inicio de año (Enero) y proceso principal CASCARA, asegurar que coincida con el saldo inicial del reporte
                if ($esInicioAnio && $procesoSync === 'CASCARA' && !empty($g_ini_apertura)) {
                    foreach ($g_ini_apertura as $pid => $vals) {
                        $g_inicial[$pid]['stck'] = $vals['stck'];
                        $g_inicial[$pid]['soles'] = $vals['soles'];
                    }
                }

                // Agrupar movimientos por producto
                $g_movs = [];
                foreach ($movs as $m) {
                    $g_movs[$m->COD_PRODUCTO][] = $m;
                }

                $todosPids = array_unique(array_merge(array_keys($g_inicial), array_keys($g_movs)));

                foreach ($todosPids as $pid) {
                    $tot_saldo = $g_inicial[$pid]['soles'] ?? 0;
                    $can_saldo = $g_inicial[$pid]['stck'] ?? 0;
                    $cos_ant   = ($can_saldo > 0) ? ($tot_saldo / $can_saldo) : 0;
                    $tot_ant   = $tot_saldo;

                    if (isset($g_movs[$pid])) {
                        $pMovs = $g_movs[$pid];
                        // Ordenar por ID físico idéntico al reporte de cáscara
                        usort($pMovs, function ($a, $b) {
                            if (isset($a->ID) && isset($b->ID)) {
                                return ($a->ID <=> $b->ID);
                            }
                            return 0;
                        });

                        foreach ($pMovs as $item) {
                            $can = floatval($item->CAN_PRODUCTO);
                            $costo = floatval($item->CAN_PRECIO_COSTO);
                            $tipoMov = trim($item->TIPO ?? '');

                            if ($tipoMov === 'E') {
                                $can_saldo += $can;
                                $tot_ent = $can * $costo;
                                $tot_saldo = $tot_ant + $tot_ent;
                                if (abs($can_saldo) < 0.00001) { $can_saldo = 0; $tot_saldo = 0; }
                                if (abs($tot_saldo) < 0.00001) { $tot_saldo = 0; }
                                $cos_saldo = $can_saldo == 0 ? 0 : $tot_saldo / $can_saldo;
                            } else {
                                $can_saldo -= $can;
                                // Para salidas por transferencia, asignar su costo registrado par
                                $esTransfSal = (stripos($item->OPERACION ?? '', 'TRANSFERENCIA') !== false);
                                if ($esTransfSal && floatval($item->CAN_PRECIO_COSTO ?? 0) > 0) {
                                    $cos_sal = floatval($item->CAN_PRECIO_COSTO);
                                    $tot_sal = $can * $cos_sal;
                                } else {
                                    $cos_sal = $cos_ant;
                                    $tot_sal = $can * $cos_sal;
                                }
                                if (abs($can_saldo) < 0.00001) {
                                    $can_saldo = 0;
                                    $tot_sal = $tot_ant;
                                    if ($can > 0 && !$esTransfSal) {
                                        $cos_sal = $tot_sal / $can;
                                    }
                                }
                                $tot_saldo = $tot_ant - $tot_sal;
                                if (abs($tot_saldo) < 0.00001) { $tot_saldo = 0; }
                                $cos_saldo = $can_saldo == 0 ? 0 : $tot_saldo / $can_saldo;

                                // Actualizar el CAN_PRECIO_COSTO de la salida en ALM.REGISTRO_KARDEX cuando difiere del promedio ponderado real
                                // (ej. salidas CONSUMO PILADO tras actualizar el costo de las entradas por unión de lotes)
                                if (!$esTransfSal && $cos_sal > 0 && isset($item->ID) && abs($costo - $cos_sal) > 0.00000001) {
                                    DB::connection('sqlsrv')->statement("
                                        UPDATE ALM.REGISTRO_KARDEX
                                        SET CAN_PRECIO_COSTO = ?
                                        WHERE ID = ?
                                    ", [$cos_sal, $item->ID]);
                                }
                            }
                            $cos_ant = $cos_saldo;
                            $tot_ant = $tot_saldo;
                        }
                    }

                    // Actualizar el último registro dentro del mes en WEB.kardex_saldo (sin alterar cierres de meses previos)
                    $ultimo = DB::connection('sqlsrv')->selectOne("
                        SELECT TOP 1 fecha, cantidad
                        FROM WEB.kardex_saldo
                        WHERE empresa_id = ? AND centro_id = ? AND producto_id = ? AND proceso = ?
                          AND fecha >= ? AND fecha <= ? AND activo = 1
                        ORDER BY fecha DESC
                    ", [$cod_empr, $cod_centro, $pid, $procesoSync, $fecha_ini, $fecha_fin]);

                    if ($ultimo) {
                        $cantFin = floatval($ultimo->cantidad);
                        $totFinal = ($cantFin > 0) ? round($tot_saldo, 4) : 0;
                        $costoUni = ($cantFin > 0) ? ($totFinal / $cantFin) : 0;

                        DB::connection('sqlsrv')->statement("
                            UPDATE WEB.kardex_saldo
                            SET total = ?, costo_uni = ?
                            WHERE empresa_id = ? AND centro_id = ? AND producto_id = ? AND proceso = ?
                              AND fecha = ? AND activo = 1
                        ", [$totFinal, $costoUni, $cod_empr, $cod_centro, $pid, $procesoSync, $ultimo->fecha]);
                    }
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Error en SincronizarCierreMesKardexCascara', [
                'cod_empr'   => $cod_empr ?? '',
                'cod_centro' => $cod_centro ?? '',
                'error'      => $e->getMessage(),
            ]);
        }
    }

    /**
     * Sincroniza y concilia los costos de las entradas por Unión de Lotes de Cáscara
     * garantizando que el costo unitario del ingreso resultante sea exactamente igual
     * al promedio ponderado de las salidas que lo conformaron (Cero Diferencia).
     *
     * @param string $cod_empr Código de empresa
     * @param string $cod_centro Código de centro / sede
     * @param string $fecha_ini Fecha inicial del periodo
     * @param string $fecha_fin Fecha final del periodo
     * @return int Cantidad de uniones sincronizadas
     */
    public function SincronizarCostosUnionesCascara($cod_empr, $cod_centro, $fecha_ini, $fecha_fin)
    {
        try {
            // Buscar todos los ingresos por unión de lotes registrados en el periodo
            $uniones = DB::connection('sqlsrv')->select("
                SELECT COD_REGISTRO_INVENTARIO, COD_LOTE, COD_PRODUCTO, FEC_EMISION, CAN_PRODUCTO, CAN_PRECIO_COSTO, NRO_PROCESO
                FROM ALM.REGISTRO_KARDEX (NOLOCK)
                WHERE COD_EMPR = ?
                  AND COD_CENTRO = ?
                  AND FEC_EMISION BETWEEN ? AND ?
                  AND TIPO = 'E'
                  AND (OPERACION LIKE '%UN%' OR OPERACION LIKE '%UNIÓN%')
                  AND COD_ACTIVO = 1
            ", [$cod_empr, $cod_centro, $fecha_ini, $fecha_fin]);

            if (empty($uniones)) {
                return 0;
            }

            $stmtSpUnion = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ObtenerCostoUnionKx @COD_LOTE = ?');
            $cantSincronizadas = 0;

            foreach ($uniones as $u) {
                $codLoteResultante = trim($u->COD_LOTE ?? '');
                if (empty($codLoteResultante)) {
                    continue;
                }

                // 1. Prioridad: Calcular directamente desde ALM.REGISTRO_KARDEX a partir de las salidas reales registradas (Soles Salida / Kilos Entrada)
                // para garantizar una conciliación matemática exacta de S/ 0.00 entre ingresos y salidas internas
                $salidasDirectas = DB::connection('sqlsrv')->selectOne("
                    SELECT 
                        SUM(CAN_PRODUCTO) as tot_kg,
                        SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) as tot_soles
                    FROM ALM.REGISTRO_KARDEX (NOLOCK)
                    WHERE COD_EMPR = ?
                      AND COD_CENTRO = ?
                      AND TIPO = 'S'
                      AND (OPERACION LIKE '%UN%' OR OPERACION LIKE '%UNIÓN%')
                      AND COD_ACTIVO = 1
                      AND (
                          COD_LOTE IN (
                              SELECT COD_LOTE FROM CMP.ORDEN_PRODUCTO_LOTE (NOLOCK)
                              WHERE TXT_REFERENCIA = ? AND COD_ESTADO = 1
                          )
                          OR (NRO_PROCESO = ? AND NRO_PROCESO <> '')
                      )
                ", [$cod_empr, $cod_centro, $codLoteResultante, $u->NRO_PROCESO]);

                $totKgSal = floatval($salidasDirectas->tot_kg ?? 0);
                $totSolSal = floatval($salidasDirectas->tot_soles ?? 0);
                $costoPonderado = ($totKgSal > 0 && $totSolSal > 0) ? ($totSolSal / $totKgSal) : 0;

                // 2. Fallback defensivo: Si no se encontraron salidas registradas en el kardex, invocar el SP WEB.ObtenerCostoUnionKx
                if ($costoPonderado <= 0) {
                    $stmtSpUnion->execute([$codLoteResultante]);
                    $resSp = $stmtSpUnion->fetch(PDO::FETCH_OBJ);
                    $stmtSpUnion->closeCursor();
                    $costoPonderado = floatval($resSp->CAN_COSTO ?? 0);
                }

                if ($costoPonderado > 0 && abs(floatval($u->CAN_PRECIO_COSTO) - $costoPonderado) > 0.00000001) {
                    // Actualizar el costo de la entrada en ALM.REGISTRO_KARDEX
                    DB::connection('sqlsrv')->statement("
                        UPDATE ALM.REGISTRO_KARDEX
                        SET CAN_PRECIO_COSTO = ?
                        WHERE COD_REGISTRO_INVENTARIO = ?
                          AND COD_PRODUCTO = ?
                          AND COD_EMPR = ?
                          AND COD_CENTRO = ?
                          AND COD_ACTIVO = 1
                    ", [$costoPonderado, $u->COD_REGISTRO_INVENTARIO, $u->COD_PRODUCTO, $cod_empr, $cod_centro]);

                    $cantSincronizadas++;
                }
            }

            return $cantSincronizadas;
        } catch (\Exception $e) {
            Log::warning('Error al sincronizar costos de uniones de cáscara: ' . $e->getMessage());
            return 0;
        }
    }
}


