# Procedimientos Almacenados — Costo de Producción y Kardex

Respaldo versionado en Git de los procedimientos almacenados de SQL Server utilizados por el módulo de Costo de Producción y Kardex del SIC (levantamiento de observación de auditoría Valtx — Sección 3.8 y Problema 7 / IN-18).

- **Fecha de exportación:** 2026-12-29 22:33:42
- **Total SPs exportados:** 47

| Procedimiento | Última modificación BD | Invocado por | Líneas |
|---|---|---|---:|
| [`ALM.OBTENER_SALDO_KX`](./ALM.OBTENER_SALDO_KX.sql) | 2026-02-11 17:02:57.967 | CostoCascaraTraits.php, KardexCascaraTraits.php | 58 |
| [`ALM.PA_POBLAR_GASTOS_VINCULADOS_KARDEX`](./ALM.PA_POBLAR_GASTOS_VINCULADOS_KARDEX.sql) | 2026-09-29 11:29:28.197 | KardexGastosVinculadosTraits.php, ProcesarKardexMotorTrait.php | 103 |
| [`dbo.dp_produccion_lineal`](./dbo.dp_produccion_lineal.sql) | 2025-06-04 09:42:40.947 | CostoProduccionTraits.php, KardexCascaraTraits.php | 140 |
| [`dbo.dp_produccion_vertical`](./dbo.dp_produccion_vertical.sql) | 2026-02-17 11:43:06.910 | CostoProduccionTraits.php, KardexCascaraTraits.php | 120 |
| [`dbo.ListarComparacionCostos`](./dbo.ListarComparacionCostos.sql) | 2025-11-08 08:31:01.117 | ResumenCostoTraits.php | 14 |
| [`WEB.APLICAR_ASIENTO_CASCARA`](./WEB.APLICAR_ASIENTO_CASCARA.sql) | 2026-11-04 08:26:11.573 | CostoCascaraTraits.php | 316 |
| [`WEB.APLICAR_ASIENTO_MAQUILA`](./WEB.APLICAR_ASIENTO_MAQUILA.sql) | 2026-12-12 11:07:41.560 | CostoMaquilaTraits.php | 1942 |
| [`WEB.cargarcifproduccion`](./WEB.cargarcifproduccion.sql) | 2026-12-12 11:07:43.020 | dbo.Cif_Produccion (carga mensual CIF) | 157 |
| [`WEB.cargar_cascarilla_kardex`](./WEB.cargar_cascarilla_kardex.sql) | 2026-12-12 11:07:42.753 | ProcesarKardexMotorTrait.php | 53 |
| [`WEB.CONSULTAR_BALANCE_GENERAL_PRUEBA`](./WEB.CONSULTAR_BALANCE_GENERAL_PRUEBA.sql) | 2026-08-25 14:35:58.997 | ValidacionCuentasPTTrait.php, CostoProduccionVs90Traits.php, CostoServicioVs70Traits.php, InventarioVs20Traits.php, Distribucion90Traits.php | 25 |
| [`WEB.COSTO_ENVASE_PRODUCCION`](./WEB.COSTO_ENVASE_PRODUCCION.sql) | 2026-06-01 12:40:49.873 | CostoProduccionRecalculoTraits.php | 30 |
| [`WEB.COSTO_ESTIBA_KX`](./WEB.COSTO_ESTIBA_KX.sql) | 2026-03-17 08:27:41.513 | CostoProduccionRecalculoTraits.php | 30 |
| [`WEB.COSTO_FLETE_KX`](./WEB.COSTO_FLETE_KX.sql) | 2026-03-17 08:20:17.223 | CostoProduccionRecalculoTraits.php | 28 |
| [`WEB.COSTO_PRODUCCION_DET_MES`](./WEB.COSTO_PRODUCCION_DET_MES.sql) | 2026-10-07 02:51:45.917 | CostoProduccionTraits.php | 20 |
| [`WEB.ENERGIA_MES`](./WEB.ENERGIA_MES.sql) | 2025-11-26 04:47:34.710 | CostoProduccionRecalculoTraits.php | 71 |
| [`WEB.guardar_costo_produccion`](./WEB.guardar_costo_produccion.sql) | 2026-10-04 05:48:07.403 | ProcesarKardexHelpersTrait.php | 58 |
| [`WEB.HT_MATERIA_PRIMA_KX`](./WEB.HT_MATERIA_PRIMA_KX.sql) | 2026-05-19 11:47:41.837 | CostoProduccionTraits.php, ResumenCostoTraits.php | 19 |
| [`WEB.HT_MATERIA_PRIMA_PRODUCCION`](./WEB.HT_MATERIA_PRIMA_PRODUCCION.sql) | 2025-11-06 02:00:34.653 | ProcesarKardexMotorTrait.php | 21 |
| [`WEB.KARDEX_MATERIALES_AUXILIARES`](./WEB.KARDEX_MATERIALES_AUXILIARES.sql) | 2026-10-08 22:17:25.650 | KardexCascaraTraits.php | 47 |
| [`WEB.LISTAR_COSTO_ENVASE_PRODUCCION`](./WEB.LISTAR_COSTO_ENVASE_PRODUCCION.sql) | 2026-05-25 04:50:53.957 | CostoProduccionTraits.php | 38 |
| [`WEB.MR_LISTAR_KARDEX_INV_PACAS`](./WEB.MR_LISTAR_KARDEX_INV_PACAS.sql) | 2026-08-24 13:00:15.880 | ProcesarKardexMotorTrait.php | 66 |
| [`WEB.MR_LISTAR_KARDEX_INV_PT`](./WEB.MR_LISTAR_KARDEX_INV_PT.sql) | 2026-12-18 10:11:03.927 | CostoCascaraTraits.php, CostoMaquilaTraits.php, ProcesarKardexMotorTrait.php | 86 |
| [`WEB.ObtenerCostoUnionKx`](./WEB.ObtenerCostoUnionKx.sql) | 2026-11-22 07:25:36.620 | CostoCascaraTraits.php, ProcesarKardexMotorTrait.php | 75 |
| [`WEB.ObtenerCPKardex`](./WEB.ObtenerCPKardex.sql) | 2026-04-07 09:35:02.587 | ProcesarKardexHelpersTrait.php, ResumenCostoTraits.php | 54 |
| [`WEB.ObtenerPorcentajeEnergia`](./WEB.ObtenerPorcentajeEnergia.sql) | 2026-05-19 11:48:55.960 | ProcesarKardexMotorTrait.php, CostoProduccionTraits.php, ResumenCostoTraits.php | 13 |
| [`WEB.ObtenerUltimoPrecio`](./WEB.ObtenerUltimoPrecio.sql) | 2026-02-27 10:01:46.470 | ProcesarKardexMotorTrait.php | 16 |
| [`WEB.obtener_costo_produccion`](./WEB.obtener_costo_produccion.sql) | 2026-03-18 03:40:23.710 | CostoProduccionRecalculoCostoServTraits.php | 25 |
| [`WEB.obtener_servicio_tpl`](./WEB.obtener_servicio_tpl.sql) | 2026-02-04 03:15:50.490 | ProcesarKardexMotorTrait.php | 9 |
| [`WEB.ORDENES_TRANSITO`](./WEB.ORDENES_TRANSITO.sql) | 2026-01-03 10:25:07.063 | InventarioVs20Traits.php | 35 |
| [`WEB.PROCESOS_SALIDA_MAQUILA`](./WEB.PROCESOS_SALIDA_MAQUILA.sql) | 2026-04-08 11:58:37.410 | ProcesarKardexHelpersTrait.php, CostoProduccionTraits.php, ResumenCostoTraits.php | 58 |
| [`WEB.PRODUCCION_PT_INGRESO`](./WEB.PRODUCCION_PT_INGRESO.sql) | 2026-04-08 11:59:44.117 | ProcesarKardexHelpersTrait.php, ResumenCostoTraits.php | 60 |
| [`WEB.PRODUCCION_PT_SUB`](./WEB.PRODUCCION_PT_SUB.sql) | 2026-08-24 11:05:16.190 | CostoProduccionRecalculoTraits.php, ProcesarKardexMotorTrait.php, CostoProduccionTraits.php, ResumenCostoTraits.php | 101 |
| [`WEB.PRODUCCION_PT_SUB_KX`](./WEB.PRODUCCION_PT_SUB_KX.sql) | 2026-05-25 06:47:50.127 | CostoProduccionTraits.php | 50 |
| [`WEB.PRODUCCION_TOTAL_MES`](./WEB.PRODUCCION_TOTAL_MES.sql) | 2025-11-18 18:44:14.200 | CostoProduccionRecalculoTraits.php | 26 |
| [`WEB.PROMEDIO_COSTOS_VINCULADOS`](./WEB.PROMEDIO_COSTOS_VINCULADOS.sql) | 2025-11-17 16:01:44.543 | ProcesarKardexMotorTrait.php | 34 |
| [`WEB.PROMEDIO_DEPRECIACION`](./WEB.PROMEDIO_DEPRECIACION.sql) | 2026-12-12 11:07:43.263 | ProcesarKardexMotorTrait.php, CostoProduccionTraits.php, ResumenCostoTraits.php | 184 |
| [`WEB.PROMEDIO_ENERGIA_PRODUCCION`](./WEB.PROMEDIO_ENERGIA_PRODUCCION.sql) | 2026-02-27 11:59:58.703 | ProcesarKardexMotorTrait.php | 87 |
| [`WEB.PROMEDIO_MANO_OBRA`](./WEB.PROMEDIO_MANO_OBRA.sql) | 2026-04-22 08:31:53.633 | ProcesarKardexMotorTrait.php, CostoProduccionTraits.php, ResumenCostoTraits.php | 124 |
| [`WEB.RESUMEN_RESULTADO_PRODUCCION_KG`](./WEB.RESUMEN_RESULTADO_PRODUCCION_KG.sql) | 2025-11-03 16:15:47.470 | ResumenCostoTraits.php | 18 |
| [`WEB.SERVICIOS_FACTURADOS_KX`](./WEB.SERVICIOS_FACTURADOS_KX.sql) | 2025-11-26 03:28:14.223 | CostoProduccionRecalculoTraits.php | 29 |
| [`WEB.SERVICIOS_FACTURADO_EMPR_SEDE`](./WEB.SERVICIOS_FACTURADO_EMPR_SEDE.sql) | 2026-01-23 16:21:49.400 | ProcesarKardexFondoCommand.php | 12 |
| [`WEB.SERVICIOS_FACTURADO_PORCENTAJE`](./WEB.SERVICIOS_FACTURADO_PORCENTAJE.sql) | 2026-01-19 22:19:25.000 | CostoProduccionRecalculoCostoServTraits.php | 16 |
| [`WEB.servicio_cif_produccion`](./WEB.servicio_cif_produccion.sql) | 2026-12-12 11:07:43.553 | CostoProduccionRecalculoTraits.php, CostoProduccionTraits.php, ResumenCostoTraits.php | 129 |
| [`WEB.VC_SALDO_FINAL`](./WEB.VC_SALDO_FINAL.sql) | 2026-05-18 08:27:18.620 | CostoProduccionTraits.php | 51 |
| [`WEB.VC_SALDO_INICIAL`](./WEB.VC_SALDO_INICIAL.sql) | 2026-04-09 08:36:05.067 | ProcesarKardexHelpersTrait.php, CostoProduccionTraits.php, ResumenCostoTraits.php | 153 |
| [`WEB.VC_VENTAS_KX`](./WEB.VC_VENTAS_KX.sql) | 2025-09-26 11:16:08.040 | CostoProduccionTraits.php | 18 |
| [`WEB.VENTAS_PT_SUB_PRDC`](./WEB.VENTAS_PT_SUB_PRDC.sql) | 2025-09-22 08:28:33.897 | ProcesarKardexMotorTrait.php | 52 |
