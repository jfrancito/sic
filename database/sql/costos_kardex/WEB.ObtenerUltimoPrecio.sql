-- ============================================================================
-- Procedimiento : WEB.ObtenerUltimoPrecio
-- Exportado el  : 2026-12-29 22:33:40
-- Últ. modif BD : 2026-02-27 10:01:46.470
-- Invocado por  : ProcesarKardexMotorTrait.php
-- ============================================================================

CREATE procedure WEB.ObtenerUltimoPrecio(
	 @empresa_id varchar(16)='',
	@centro_id varchar(16)= '',
	@producto_id varchar(16)=''
)
as
SELECT TOP 1 t1.*, ROUND(T1.CAN_PRECIO_UNIT_IGV / p.CAN_PESO_MATERIAL, 4) PRE_UNI 
FROM CMP.DETALLE_PRODUCTO(NOLOCK) T1
INNER JOIN CMP.DOCUMENTO_CTBLE(NOLOCK) T2 ON T1.COD_TABLA = T2.COD_DOCUMENTO_CTBLE
INNER JOIN ALM.PRODUCTO(NOLOCK) P ON T1.COD_PRODUCTO = P.COD_PRODUCTO
WHERE  T2.COD_ESTADO = 1
and t2.COD_EMPR = @empresa_id
and t2.COD_CENTRO = @centro_id
and t1.COD_PRODUCTO = @producto_id
AND COD_CATEGORIA_TIPO_DOC IN ('TDO0000000000001', 'TDO0000000000003')
AND T2.COD_CATEGORIA_ESTADO_DOC_CTBLE = 'EDC0000000000003'
ORDER BY T2.FEC_EMISION DESC
