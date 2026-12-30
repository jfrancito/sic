-- ============================================================================
-- Procedimiento : WEB.obtener_servicio_tpl
-- Exportado el  : 2026-12-29 22:33:40
-- Últ. modif BD : 2026-02-04 03:15:50.490
-- Invocado por  : ProcesarKardexMotorTrait.php
-- ============================================================================

create procedure web.obtener_servicio_tpl(
	@cod_orden char(16)
)
as
SELECT T2.* FROM CMP.REFERENCIA_ASOC(NOLOCK) T1
INNER JOIN CMP.DETALLE_PRODUCTO(NOLOCK) T2 ON T1.COD_TABLA_ASOC = T2.COD_TABLA
WHERE T1.COD_TABLA = @cod_orden
AND T1.COD_TABLA_ASOC LIKE '%TPL%'
AND T2.IND_MATERIAL_SERVICIO = 'S'
AND T1.COD_ESTADO = 1 AND T2.COD_ESTADO = 1
