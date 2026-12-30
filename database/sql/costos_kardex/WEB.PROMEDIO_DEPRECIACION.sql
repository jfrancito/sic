-- ============================================================================
-- Procedimiento : WEB.PROMEDIO_DEPRECIACION
-- Exportado el  : 2026-12-29 22:33:41
-- Últ. modif BD : 2026-12-12 11:07:43.263
-- Invocado por  : ProcesarKardexMotorTrait.php, CostoProduccionTraits.php, ResumenCostoTraits.php
-- ============================================================================

CREATE PROCEDURE WEB.PROMEDIO_DEPRECIACION
(		
	@TIPO CHAR(1)='S',
	@COD_EMPR VARCHAR(16) = 'IACHEM0000010394',
	@COD_CENTRO VARCHAR(16) = 'CEN0000000000001',
	@FEC_INI DATE = '20260101',
	@FEC_FIN DATE = '20260131',
	@PROCESO VARCHAR(50) = 'PILADO'
)
AS
BEGIN

IF(@TIPO = 'S')
BEGIN

	IF(@COD_EMPR = 'IACHEM0000010394')
	BEGIN
		SELECT SUM(monto) CAN_TOTAL
		FROM [WEB].[depreciacionesactivosfijos] (NOLOCK) t1
		LEFT JOIN [WEB].[activosfijos] (NOLOCK) t2 ON t2.id = t1.activo_fijo_id
		
		CROSS APPLY (
			SELECT CASE 
				WHEN UPPER(REPLACE(t2.proceso,' ','')) = 'SECADO' THEN 'PILADO'
				ELSE UPPER(REPLACE(t2.proceso,' ',''))
			END PROCESO
		) P
		
		WHERE t1.fecha_inicio BETWEEN @FEC_INI AND @FEC_FIN
		AND LTRIM(RTRIM(T2.centro_costo)) COLLATE Latin1_General_CI_AI = 'Produccion'
		AND P.PROCESO = @PROCESO
		AND t2.cod_empresa = @COD_EMPR
		AND t2.cod_centro = @COD_CENTRO
		
	END
	ELSE
	BEGIN
		SELECT SUM(monto) CAN_TOTAL
		FROM [WEB].[depreciacionesactivosfijos] (NOLOCK) t1
		LEFT JOIN [WEB].[activosfijos] (NOLOCK) t2 ON t2.id = t1.activo_fijo_id
		
		CROSS APPLY (
			SELECT CASE 
				WHEN UPPER(REPLACE(t2.proceso,' ','')) = 'SECADO' THEN 'PILADO'
				ELSE UPPER(REPLACE(t2.proceso,' ',''))
			END PROCESO
		) P
		
		WHERE t1.fecha_inicio BETWEEN @FEC_INI AND @FEC_FIN
		AND LTRIM(RTRIM(T2.centro_costo)) COLLATE Latin1_General_CI_AI = 'Produccion'
		AND P.PROCESO = @PROCESO
		AND t2.cod_empresa = @COD_EMPR
		AND t2.centro_data = @COD_CENTRO
	END

END


ELSE IF(@TIPO = 'T')
BEGIN

	IF(@COD_EMPR = 'IACHEM0000010394')
	BEGIN
		SELECT 
			P.PROCESO,
			SUM(monto) CAN_TOTAL
		FROM [WEB].[depreciacionesactivosfijos] (NOLOCK) t1
		LEFT JOIN [WEB].[activosfijos] (NOLOCK) t2 ON t2.id = t1.activo_fijo_id
		
		CROSS APPLY (
			SELECT CASE 
				WHEN UPPER(REPLACE(t2.proceso,' ','')) = 'SECADO' THEN 'PILADO'
				ELSE UPPER(REPLACE(t2.proceso,' ',''))
			END PROCESO
		) P
		
		WHERE t1.fecha_inicio BETWEEN @FEC_INI AND @FEC_FIN
		AND LTRIM(RTRIM(T2.centro_costo)) COLLATE Latin1_General_CI_AI = 'Produccion'
		AND t2.cod_empresa = @COD_EMPR
		AND t2.cod_centro = @COD_CENTRO
		
		GROUP BY P.PROCESO
	END
	ELSE
	BEGIN
		SELECT 
			P.PROCESO,
			SUM(monto) CAN_TOTAL
		FROM [WEB].[depreciacionesactivosfijos] (NOLOCK) t1
		LEFT JOIN [WEB].[activosfijos] (NOLOCK) t2 ON t2.id = t1.activo_fijo_id
		
		CROSS APPLY (
			SELECT CASE 
				WHEN UPPER(REPLACE(t2.proceso,' ','')) = 'SECADO' THEN 'PILADO'
				ELSE UPPER(REPLACE(t2.proceso,' ',''))
			END PROCESO
		) P
		
		WHERE t1.fecha_inicio BETWEEN @FEC_INI AND @FEC_FIN
		AND LTRIM(RTRIM(T2.centro_costo)) COLLATE Latin1_General_CI_AI = 'Produccion'
		AND t2.cod_empresa = @COD_EMPR
		AND t2.centro_data = @COD_CENTRO
	
		GROUP BY P.PROCESO
	END

END


ELSE IF(@TIPO = 'I')
BEGIN

	IF(@COD_EMPR = 'IACHEM0000010394')
	BEGIN
		SELECT 
			'DPR000000000001' COD_SERVICIO,
			'DEPRECIACIÓN DE ACTIVO FIJO' TXT_NOMBRE_PRODUCTO,
			monto CAN_TOTAL,
			T2.COD_CENTRO,
			t1.fecha_FIN FEC_SERVICIO,
			t2.NOMBRE REFERENCIA,
			'SOLES' MONEDA,
			0 CAN_TIPO_CAMBIO,
			t2.tipo_activo DOC,
			'' FEC_EMISION_DOC,
			t1.mes NRO_MES,
			0 CAN_PORCENTAJE

		FROM [WEB].[depreciacionesactivosfijos] (NOLOCK) t1
		LEFT JOIN [WEB].[activosfijos] (NOLOCK) t2 ON t2.id = t1.activo_fijo_id
		
		CROSS APPLY (
			SELECT CASE 
				WHEN UPPER(REPLACE(t2.proceso,' ','')) = 'SECADO' THEN 'PILADO'
				ELSE UPPER(REPLACE(t2.proceso,' ',''))
			END PROCESO
		) P
		
		WHERE t1.fecha_inicio BETWEEN @FEC_INI AND @FEC_FIN
		AND LTRIM(RTRIM(T2.centro_costo)) COLLATE Latin1_General_CI_AI = 'Produccion'
		AND P.PROCESO = @PROCESO
		AND t2.cod_empresa = @COD_EMPR
		AND t2.cod_centro = iif( @COD_CENTRO <> '', @COD_CENTRO, t2.COD_CENTRO)
	END
	ELSE
	BEGIN
		SELECT 
			'DPR000000000001' AS COD_SERVICIO,
			'DEPRECIACIÓN DE ACTIVO FIJO' AS TXT_NOMBRE_PRODUCTO,
			monto AS CAN_TOTAL,
			T2.COD_CENTRO,
			t1.fecha_FIN AS FEC_SERVICIO,
			t2.NOMBRE AS REFERENCIA,
			'SOLES' AS MONEDA,
			0 AS CAN_TIPO_CAMBIO,
			t2.tipo_activo AS DOC,
			'' AS FEC_EMISION_DOC,
			t1.mes AS NRO_MES,
			0 AS CAN_PORCENTAJE

		FROM [WEB].[depreciacionesactivosfijos] t1 WITH(NOLOCK)
		LEFT JOIN [WEB].[activosfijos] t2 WITH(NOLOCK) 
			ON t2.id = t1.activo_fijo_id

		CROSS APPLY (
			SELECT CASE 
				WHEN UPPER(REPLACE(t2.proceso,' ','')) = 'SECADO' THEN 'PILADO'
				ELSE UPPER(REPLACE(t2.proceso,' ',''))
			END AS PROCESO
		) P

		WHERE t1.fecha_inicio BETWEEN @FEC_INI AND @FEC_FIN
		  AND LTRIM(RTRIM(T2.centro_costo)) COLLATE Latin1_General_CI_AI = 'Produccion'
		  AND P.PROCESO = @PROCESO
		  AND t2.cod_empresa = @COD_EMPR
		  AND (
				@COD_CENTRO IS NULL 
				OR @COD_CENTRO = '' 
				OR t2.centro_data = @COD_CENTRO
			  )
	END

END

END
