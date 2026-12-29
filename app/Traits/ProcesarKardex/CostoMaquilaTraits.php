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
 * Trait CostoMaquilaTraits
 * 
 * Gestiona de forma especializada y modular el recálculo y procesamiento
 * del Kardex de Costos para Productos Terminados (PT) y Procesos de Maquila
 * (Pilado, Mezcla Artesanal, Mezcla Industrial, Reproceso, Embolsado, Añejamiento, Compactado).
 */
trait CostoMaquilaTraits
{
    /**
     * Procesa exclusivamente los movimientos de inventario de Producto Terminado y Maquilas.
     * Excluye los movimientos de compra y entrada de cáscara bruta procesados previamente.
     *
     * @param string $cod_empr Código de empresa
     * @param string $cod_centro Código de centro / sede
     * @param string $fecha_ini Fecha inicial del periodo (YYYY-MM-DD)
     * @param string $fecha_fin Fecha final del periodo (YYYY-MM-DD)
     * @param string $esRecalculo Modo de ejecución ("1" = Normal, "2" = Con Facturación)
     * @return int Cantidad de registros de PT/Maquila procesados
     */
    public function LlenarMateriaPrimaKardexMaquilaProceso($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $esRecalculo = "1")
    {
        $fec  = new DateTime($fecha_ini);
        $fec2 = new DateTime($fecha_fin);

        $fecha  = date_format($fec, 'd-m-Y');
        $fech22 = date_format($fec2, 'd-m-Y');

        // 1. Obtener todos los movimientos de inventario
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

        // 2. FILTRADO EXCLUSIVO: Solo registros correspondientes a PT / Maquilas (excluye cáscara)
        $datos = array_filter($datos_todos, function ($row) {
            $proceso = strtoupper(trim($row["PROCESO"] ?? ''));
            $codFamilia = trim($row["COD_CATEGORIA_FAMILIA"] ?? ($row["COD_FAMILIA"] ?? ''));
            $nomProd = strtoupper(trim($row["NOM_PRODUCTO"] ?? ''));

            $esCascara = (
                in_array($proceso, ['CASCARA', 'CASCARA_UNION', 'CASCARA CONSOLIDADO']) ||
                $codFamilia === 'FAM0000000000046' ||
                (stripos($nomProd, 'ARROZ CASCARA') !== false && stripos($nomProd, 'CASCARILLA') === false)
            );

            return !$esCascara;
        });

        $datos = array_values($datos);

        // 2.0 PRECARGA EN MEMORIA PARA TRANSFERENCIAS LOCALES (evita N+1 de >1,500 consultas con VARCHAR(MAX) sobre tb_DatosKardex)
        $mapaOrdenRefTransfLocal = [];
        $mapaSalidasTransfLocal  = [];
        $hayTransfLocalIngreso   = false;
        foreach ($datos as $rCheckTl) {
            if (strtoupper(trim($rCheckTl["TIPO"] ?? '')) === 'E' && stripos((string) ($rCheckTl["OPERACION"] ?? ''), 'TRANSFERENCIA LOCAL') !== false) {
                $hayTransfLocalIngreso = true;
                break;
            }
        }
        if ($hayTransfLocalIngreso) {
            // Precargar ORDEN_REF faltantes desde tb_DatosKardex en 1 sola consulta acotada por empresa/centro/periodo
            $rowsRefTl = DB::connection('sqlsrv')->select("
                SELECT LTRIM(RTRIM(COD_REGISTRO_INVENTARIO)) AS COD_REG, LTRIM(RTRIM(ORDEN_REF)) AS ORDEN_REF
                FROM dbo.tb_DatosKardex WITH (NOLOCK)
                WHERE COD_EMPR = CAST(? AS CHAR(16))
                  AND COD_CENTRO = CAST(? AS CHAR(16))
                  AND FEC_EMISION BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
                  AND TIPO = 'E'
                  AND OPERACION LIKE '%TRANSFERENCIA LOCAL%'
                  AND ISNULL(ORDEN_REF, '') <> ''
            ", [$cod_empr, $cod_centro, $fecha_ini, $fecha_fin]);
            foreach ($rowsRefTl as $rr) {
                $mapaOrdenRefTransfLocal[$rr->COD_REG] = $rr->ORDEN_REF;
            }

            // Precargar salidas ya registradas en ALM.REGISTRO_KARDEX para transferencias locales del periodo en 1 sola consulta
            $rowsSalTl = DB::connection('sqlsrv')->select("
                SELECT
                    LTRIM(RTRIM(R.ORDEN_REF)) AS ORDEN_REF,
                    LTRIM(RTRIM(R.COD_PRODUCTO)) AS COD_PRODUCTO,
                    LTRIM(RTRIM(R.TIPO_KX)) AS TIPO_KX,
                    MAX(CAST(R.CAN_PRECIO_COSTO AS FLOAT)) AS CAN_PRECIO_COSTO
                FROM ALM.REGISTRO_KARDEX R WITH (NOLOCK)
                WHERE R.COD_EMPR = CAST(? AS VARCHAR(16))
                  AND R.FEC_EMISION BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
                  AND R.TIPO = 'S'
                  AND R.COD_ACTIVO = 1
                  AND R.OPERACION LIKE '%TRANSFERENCIA LOCAL%'
                  AND ISNULL(R.ORDEN_REF, '') <> ''
                  AND ISNULL(LTRIM(RTRIM(R.TIPO_KX)), '') <> ''
                  AND LTRIM(RTRIM(R.TIPO_KX)) NOT LIKE 'TRANSITO_%'
                GROUP BY LTRIM(RTRIM(R.ORDEN_REF)), LTRIM(RTRIM(R.COD_PRODUCTO)), LTRIM(RTRIM(R.TIPO_KX))
            ", [$cod_empr, $fecha_ini, $fecha_fin]);
            foreach ($rowsSalTl as $rs) {
                $claveTl = $rs->ORDEN_REF . '|' . $rs->COD_PRODUCTO;
                $mapaSalidasTransfLocal[$claveTl][] = $rs;
            }
        }

        // 2.1 RESOLUCIÓN DE TIPO_KX PARA INGRESOS POR NOTA DE CRÉDITO Y ASIGNACIÓN MANUAL (KX_MANUAL)
        foreach ($datos as &$row) {
            // Prioridad absoluta: Si se especificó KX_MANUAL manualmente en tb_DatosKardex
            if (!empty($row["KX_MANUAL"])) {
                $kxManual = trim($row["KX_MANUAL"]);
                $row["PROCESO"] = $kxManual;
                $row["TIPO_KX"] = $kxManual;
                $row["ASIGNADO_PROCESO"] = true;
                continue;
            }

            $tipo = strtoupper(trim($row["TIPO"] ?? ''));
            $operacion = strtoupper(trim($row["OPERACION"] ?? ''));

            if ($tipo === 'E' && (stripos($operacion, 'NOTA DE CREDITO') !== false || stripos($operacion, 'NOTA DE CRÉDITO') !== false)) {
                $codRegInv = trim($row["COD_REGISTRO_INVENTARIO"] ?? '');
                if (!empty($codRegInv)) {
                    $esLimaMaq = (trim($row["COD_CENTRO"] ?? $cod_centro) === 'CEN0000000000002' || trim($row["COD_CENTRO"] ?? $cod_centro) === 'CEN000000000002');
                    $filtroKxLimaMaq = $esLimaMaq ? "AND R.TIPO_KX <> 'PILADO'" : "";

                    $resOri = DB::connection('sqlsrv')->selectOne("
                        SELECT TOP 1 TX.TIPO_KX AS KARDEX_ORI
                        FROM TB_DATOSKARDEX(NOLOCK) T1
                        INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK) T2 ON T1.COD_ORDEN = T2.COD_TABLA
                        INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK) T3 ON T2.COD_TABLA_ASOC = T3.COD_TABLA AND (T3.COD_TABLA_ASOC LIKE '%FC%' OR T3.COD_TABLA_ASOC LIKE '%BL%')
                        INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK) T4 ON T3.COD_TABLA_ASOC = T4.COD_TABLA AND T4.COD_TABLA_ASOC LIKE '%OS%'
                        OUTER APPLY (
                            SELECT TOP 1 R.TIPO_KX FROM ALM.REGISTRO_KARDEX(NOLOCK) R
                            INNER JOIN TB_DATOSKARDEX(NOLOCK) D ON R.COD_REGISTRO_INVENTARIO = D.COD_REGISTRO_INVENTARIO
                            WHERE D.COD_ORDEN = T4.COD_TABLA_ASOC
                              AND R.COD_PRODUCTO = T1.COD_PRODUCTO
                              AND R.COD_ACTIVO = 1
                              AND R.TIPO_KX IS NOT NULL
                              AND R.TIPO_KX <> '' {$filtroKxLimaMaq}
                        ) AS TX
                        WHERE T1.COD_REGISTRO_INVENTARIO = CAST(? AS VARCHAR(16))
                          AND TX.TIPO_KX IS NOT NULL
                          AND TX.TIPO_KX <> ''
                        ORDER BY TX.TIPO_KX DESC
                    ", [$codRegInv]);

                    if ($resOri && !empty($resOri->KARDEX_ORI)) {
                        $kardexOri = trim($resOri->KARDEX_ORI);
                        $row["PROCESO"] = $kardexOri;
                        $row["TIPO_KX"] = $kardexOri;
                        $row["ASIGNADO_PROCESO"] = true;
                    }
                }
            }

            // 2.2 RESOLUCIÓN DE TIPO_KX PARA INGRESOS POR TRANSFERENCIA LOCAL (búsqueda O(1) sobre caché precargada)
            if ($tipo === 'E' && stripos($operacion, 'TRANSFERENCIA LOCAL') !== false) {
                $ordenRef = trim($row["ORDEN_REF"] ?? '');
                $codRegInv = trim($row["COD_REGISTRO_INVENTARIO"] ?? '');
                if (empty($ordenRef) && !empty($codRegInv) && isset($mapaOrdenRefTransfLocal[$codRegInv])) {
                    $ordenRef = $mapaOrdenRefTransfLocal[$codRegInv];
                    $row["ORDEN_REF"] = $ordenRef;
                }
                if (!empty($ordenRef)) {
                    $codProd = trim($row["COD_PRODUCTO"] ?? '');
                    $claveTl = $ordenRef . '|' . $codProd;
                    $resSalidas = isset($mapaSalidasTransfLocal[$claveTl]) ? $mapaSalidasTransfLocal[$claveTl] : [];

                    // Solo pre-asignar proceso único cuando la salida pertenece a un único TIPO_KX;
                    // si la salida fue dividida en 2+ procesos, delegar la división exacta a LlenarMateriaPrimaKardex.
                    if (count($resSalidas) === 1 && !empty($resSalidas[0]->TIPO_KX)) {
                        $kardexOri = trim($resSalidas[0]->TIPO_KX);
                        $row["PROCESO"] = $kardexOri;
                        $row["TIPO_KX"] = $kardexOri;
                        $row["ASIGNADO_PROCESO"] = true;
                        if (floatval($resSalidas[0]->CAN_PRECIO_COSTO) > 0) {
                            $row["CAN_PRECIO_COSTO"] = floatval($resSalidas[0]->CAN_PRECIO_COSTO);
                        }
                    }
                }
            }
        }
        unset($row);

        $total_filas_kx = count($datos);

        echo "<div id='progreso_kx_maquila_{$cod_empr}_{$cod_centro}' style='margin-left:40px;padding:10px;background:#252526;border-left:4px solid #569cd6;border-radius:4px;margin-top:5px;font-family:Consolas,monospace;'>";
        echo "🏭 <b>Iniciando procesamiento Kardex PT / Maquilas:</b> Total <b style='color:#569cd6;'>$total_filas_kx</b> registros a costear (excluyendo Arroz Cáscara ya procesado).";
        echo "</div>";
        if (ob_get_level() > 0) { ob_flush(); flush(); }

        if ($total_filas_kx === 0) {
            return 0;
        }

        // 3. Ejecutar el cálculo y costeo delegado al método base pasando los datos filtrados exclusivos de PT y Maquilas
        if (method_exists($this, 'LlenarMateriaPrimaKardex')) {
            // Se ejecuta pasando exclusivamente los datos de PT/Maquila (evitando duplicar o re-procesar cáscara)
            $this->LlenarMateriaPrimaKardex($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $esRecalculo, $datos);
        }

        // Notificar en banner avance que culminó el Kardex de la sede (conserva etapa actual)
        if (method_exists($this, 'actualizarAvanceFondo')) {
            $this->actualizarAvanceFondo(95, "Kardex finalizado ({$total_filas_kx} registros). Sincronizando asientos de sede...");
        }

        // 4. Generar Asientos Contables Automáticos para PT y Maquilas (excluye cáscara)
        $this->GenerarAsientosKardexMaquila($cod_empr, $cod_centro, $fecha_ini, $fecha_fin);

        echo "<script>
            var box = document.getElementById('progreso_kx_maquila_{$cod_empr}_{$cod_centro}');
            if(box) {
                box.innerHTML = '🏭 <b>Kardex PT / Maquilas completado:</b> <span style=\"color:#6a9955;\">{$total_filas_kx} registros procesados exitosamente.</span>';
            }
        </script>";
        if (ob_get_level() > 0) { ob_flush(); flush(); }

        return $total_filas_kx;
    }

    /**
     * Genera los asientos contables de Kardex para Productos Terminados y Maquilas
     * (Envases, Bobinas, Materiales, Servicios, Producción y Costo de Ventas PT/Subproductos)
     * invocando el procedimiento almacenado dedicado [WEB].[APLICAR_ASIENTO_MAQUILA].
     * Excluye expresamente el concepto 0 (Arroz Cáscara) ya procesado en CostoCascaraTraits.
     *
     * @param string $cod_empr Código de empresa
     * @param string $cod_centro Código de centro / sede
     * @param string $fecha_ini Fecha inicial del período (YYYY-MM-DD)
     * @param string $fecha_fin Fecha final del período (YYYY-MM-DD)
     * @param string $cod_usuario Código de usuario que registra (opcional)
     * @return array Resumen de la generación de asientos
     */
    public function GenerarAsientosKardexMaquila($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $cod_usuario = 'AUTOMATICO')
    {
        $nomCentroMapa = ['CEN0000000000001' => 'Chiclayo', 'CEN0000000000002' => 'Lima', 'CEN0000000000004' => 'Rioja', 'CEN0000000000006' => 'Bellavista'];
        $nomSedeTxt = $nomCentroMapa[$cod_centro] ?? $cod_centro;

        if (method_exists($this, 'actualizarAvanceFondo')) {
            $this->actualizarAvanceFondo(50, "Generando asientos contables automáticos (PT y Maquilas)...");
        }

        $anio = date('Y', strtotime($fecha_ini));
        $mes  = str_pad(date('m', strtotime($fecha_ini)), 2, '0', STR_PAD_LEFT);

        echo "<div style='margin-left:40px;padding:6px 8px;background:#1e1e1e;border-left:4px solid #569cd6;border-radius:4px;margin-top:3px;font-family:Consolas,monospace;color:#9cdcfe;font-size:12px;'>";
        echo "🔄 <b>Sincronizando Asientos PT / Maquilas:</b> Actualizando asientos del centro y período (anulación preventiva de anteriores para evitar duplicidad)...";
        echo "</div>";
        if (ob_get_level() > 0) { ob_flush(); flush(); }

        try {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("
                SET NOCOUNT ON;
                EXEC [WEB].[APLICAR_ASIENTO_MAQUILA]
                    @COD_EMPR    = ?,
                    @COD_CENTRO  = ?,
                    @COD_ANIO    = ?,
                    @COD_MES     = ?,
                    @COD_USUARIO = ?
            ");
            $stmt->execute([$cod_empr, $cod_centro, $anio, $mes, $cod_usuario]);

            $all_resultsets = [];
            do {
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($rows)) {
                    $all_resultsets[] = $rows;
                }
            } while ($stmt->nextRowset());

            $filas = end($all_resultsets) ?: [];
            $generados = 0;

            foreach ($filas as $r) {
                $estado     = $r['ESTADO'] ?? '';
                $operacion  = $r['OPERACION'] ?? '';
                $codAsiento = $r['COD_ASIENTO'] ?? '';
                $total      = floatval($r['TOTAL'] ?? 0);
                $mensaje    = $r['MENSAJE'] ?? '';

                if ($estado === 'GENERADO' && !empty($codAsiento)) {
                    $generados++;
                    $montoFormateado = number_format($total, 2, '.', ',');
                    echo "<div style='margin-left:40px;padding:6px 8px;background:#1e1e1e;border-left:4px solid #4ec9b0;border-radius:4px;margin-top:3px;font-family:Consolas,monospace;color:#d4d4d4;font-size:12px;'>";
                    echo "📑 <b>Asiento {$operacion} Generado:</b> Asiento <b style='color:#4ec9b0;'>{$codAsiento}</b> | Monto: <b style='color:#dcdcaa;'>S/ {$montoFormateado}</b>";
                    echo "</div>";
                } elseif ($estado === 'ERROR') {
                    echo "<div style='margin-left:40px;padding:6px 8px;background:#1e1e1e;border-left:4px solid #f44747;border-radius:4px;margin-top:3px;font-family:Consolas,monospace;color:#f44747;font-size:12px;'>";
                    echo "⚠️ <b>Error Asiento {$operacion}:</b> " . htmlspecialchars($mensaje);
                    echo "</div>";
                }
            }

            if ($generados === 0) {
                echo "<div style='margin-left:40px;padding:6px 8px;background:#1e1e1e;border-left:4px solid #858585;border-radius:4px;margin-top:3px;font-family:Consolas,monospace;color:#9cdcfe;font-size:12px;'>";
                echo "ℹ️ <b>Asientos PT / Maquilas:</b> No se registraron nuevos movimientos valorizados para asentar en este centro/período.";
                echo "</div>";
            }

            if (method_exists($this, 'actualizarAvanceFondo')) {
                $msgAsientos = $generados > 0
                    ? "Asientos contables generados exitosamente ({$generados} asientos)."
                    : "Asientos contables sincronizados (sin nuevos asientos pendientes).";
                $this->actualizarAvanceFondo(95, $msgAsientos);
            }

            if (ob_get_level() > 0) { ob_flush(); flush(); }

            return [
                'success'   => true,
                'generados' => $generados,
                'detalles'  => $filas
            ];

        } catch (\Exception $e) {
            echo "<div style='margin-left:40px;padding:6px 8px;background:#1e1e1e;border-left:4px solid #f44747;border-radius:4px;margin-top:3px;font-family:Consolas,monospace;color:#f44747;font-size:12px;'>";
            echo "❌ <b>Error al ejecutar Asientos PT/Maquila:</b> " . htmlspecialchars($e->getMessage());
            echo "</div>";
            if (ob_get_level() > 0) { ob_flush(); flush(); }

            return [
                'success' => false,
                'estado'  => 'ERROR',
                'mensaje' => $e->getMessage()
            ];
        }
    }
}

