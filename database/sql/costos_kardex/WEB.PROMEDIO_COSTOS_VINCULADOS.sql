-- ============================================================================
-- Procedimiento : WEB.PROMEDIO_COSTOS_VINCULADOS
-- Exportado el  : 2026-12-29 22:33:41
-- Últ. modif BD : 2025-11-17 16:01:44.543
-- Invocado por  : ProcesarKardexMotorTrait.php
-- ============================================================================

/*
exec WEB.PROMEDIO_COSTOS_VINCULADOS  'IACHEM0000010394',
	 'CEN0000000000001',
	 '20250101' ,
	 '20250131',
	 '2025-01-02 09:02:38', 
	 'PILADO'
*/ 

CREATE PROCEDURE WEB.PROMEDIO_COSTOS_VINCULADOS
(
    @COD_EMPR VARCHAR(16) = '',
    @COD_CENTRO VARCHAR(16) = '',
    @FEC_INI DATE,
    @FEC_FIN DATE,
    @FEC_HORA VARCHAR(50),
    @PROCESO VARCHAR(50) = '',
    @COD_PRODUCCION VARCHAR(50) = ''
)
AS
BEGIN
	
    IF @PROCESO = 'PILADO'
    BEGIN
        -- Primer SELECT (ORDEN + SERVICIOS)
		SELECT * FROM WEB.FN_SERV_CASCARA_PROPOR(@COD_PRODUCCION) 
        UNION ALL
		SELECT * FROM WEB.FN_SERV_MAQUILA_PROPOR(@COD_PRODUCCION)		
    END
    ELSE
    BEGIN       
		SELECT * FROM WEB.FN_SERV_MAQUILA_PROPOR(@COD_PRODUCCION)	
	
    END
END;
