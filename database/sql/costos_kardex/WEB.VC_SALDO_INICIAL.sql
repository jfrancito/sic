-- ============================================================================
-- Procedimiento : WEB.VC_SALDO_INICIAL
-- Exportado el  : 2026-12-29 22:33:42
-- Últ. modif BD : 2026-04-09 08:36:05.067
-- Invocado por  : ProcesarKardexHelpersTrait.php, CostoProduccionTraits.php, ResumenCostoTraits.php
-- ============================================================================

--exec WEB.VC_SALDO_INICIAL 'I', 'IACHEM0000010394','CEN0000000000001','20260101','20260131', 'mezclaartesanal'
--exec WEB.VC_SALDO_INICIAL 'I', 'IACHEM0000010394','CEN0000000000004','20260101','20260131', 'mezclaartesanal'
--exec WEB.VC_SALDO_INICIAL 'I', 'IACHEM0000010394','CEN0000000000002','20260101','20260131', 'mezclaartesanal'
--exec WEB.VC_SALDO_INICIAL 'I', 'IACHEM0000010394','','20260101','20260131', 'mezclaartesanal'

CREATE PROCEDURE WEB.VC_SALDO_INICIAL
(
	 @TIPO VARCHAR(1) = '',
	 @COD_EMPR VARCHAR(16) = '',
	 @COD_CENTRO  VARCHAR(16) = '',
	 @FEC_INI DATE ,
	 @FEC_FIN DATE ,
	 @PROCESO VARCHAR(30) = ''
)
AS
BEGIN 
	IF @TIPO = 'S'
	BEGIN
		;WITH UltimoSaldo AS (
			SELECT 
				T1.PRODUCTO_ID AS COD_PRODUCTO,
				P.NOM_PRODUCTO,
				T1.CANTIDAD AS CAN_KG,
				T1.COSTO_UNI,
				T1.TOTAL AS CAN_SALDO,
				T1.FECHA,
				ROW_NUMBER() OVER (
					PARTITION BY T1.PRODUCTO_ID, T1.CENTRO_ID
					ORDER BY T1.FECHA DESC
				) AS rn
			FROM WEB.KARDEX_SALDO T1 WITH (NOLOCK)
			INNER JOIN ALM.PRODUCTO P WITH (NOLOCK) 
				ON T1.PRODUCTO_ID = P.COD_PRODUCTO
			WHERE 
				T1.EMPRESA_ID = @COD_EMPR
				--AND T1.CENTRO_ID = iif(@COD_CENTRO<>'', @COD_CENTRO, T1.CENTRO_ID)
				AND (@COD_CENTRO = '' OR T1.CENTRO_ID = @COD_CENTRO)
				AND T1.PROCESO = @PROCESO
				AND T1.ACTIVO = 1
				AND T1.FECHA <= @FEC_INI
		)

		SELECT 
			COD_PRODUCTO,
			NOM_PRODUCTO,
			CAN_KG,
			COSTO_UNI,
			CAN_SALDO,
			FECHA
		FROM UltimoSaldo
		WHERE rn = 1
		ORDER BY COD_PRODUCTO;
	END
	ELSE IF @TIPO = 'T'
	BEGIN
		
		;WITH MESES AS (
			SELECT EOMONTH(@FEC_INI) AS FEC_FIN_MES
			UNION ALL
			SELECT EOMONTH(DATEADD(MONTH, 1, FEC_FIN_MES))
			FROM MESES
			WHERE EOMONTH(DATEADD(MONTH, 1, FEC_FIN_MES)) <= EOMONTH(@FEC_FIN)
		)
		SELECT 
			K.PROCESO,
			M.FEC_FIN_MES,
			MONTH(M.FEC_FIN_MES) AS NRO_MES,
			K.TOTAL AS CAN_SALDO
		FROM MESES M
		OUTER APPLY (
			SELECT 	X.proceso, FEC_FIN_MES, sum(x.total) TOTAL FROM (
				SELECT 
					sub.PROCESO,
					sub.TOTAL,
					sub.FEC_FIN_MES
				FROM (
					SELECT 
						T1.PRODUCTO_ID,
						T1.PROCESO,
						T1.TOTAL,
						t1.FECHA,
						ROW_NUMBER() OVER (
							PARTITION BY T1.PRODUCTO_ID, T1.PROCESO, T1.CENTRO_ID
							ORDER BY T1.FECHA DESC       -- el más reciente primero
						) AS rn,
						@FEC_FIN FEC_FIN_MES
					FROM WEB.KARDEX_SALDO T1 WITH (NOLOCK)
					WHERE 
						T1.EMPRESA_ID  = @COD_EMPR
						AND T1.CENTRO_ID = IIF(@COD_CENTRO<>'', @COD_CENTRO, T1.CENTRO_ID) --@COD_CENTRO
						AND T1.PROCESO   = @PROCESO
						AND T1.ACTIVO    = 1
						AND T1.FECHA    <=  M.FEC_FIN_MES-- registros hasta el fin del mes
				) sub
				WHERE sub.rn = 1   -- solo el último snapshot de cada producto
			) X group by X.proceso, FEC_FIN_MES
		) K
		ORDER BY M.FEC_FIN_MES
	END
	ELSE IF @TIPO = 'I'
		BEGIN
			;WITH MESES AS (
				SELECT EOMONTH(@FEC_INI) AS FEC_FIN_MES
				UNION ALL
				SELECT EOMONTH(DATEADD(MONTH, 1, FEC_FIN_MES))
				FROM MESES
				WHERE EOMONTH(DATEADD(MONTH, 1, FEC_FIN_MES)) <= EOMONTH(@FEC_FIN)
			)
			SELECT 
				K.PROCESO,
				M.FEC_FIN_MES,
				MONTH(M.FEC_FIN_MES) AS NRO_MES,
				K.TOTAL AS CAN_SALDO
			FROM MESES M
			OUTER APPLY (
				SELECT 	X.proceso, FEC_FIN_MES, sum(x.total) TOTAL FROM (
					SELECT 
						sub.PROCESO,
						sub.TOTAL,
						sub.FEC_FIN_MES
					FROM (
						SELECT 
							T1.PRODUCTO_ID,
							T1.PROCESO,
							T1.TOTAL,
							t1.FECHA,
							ROW_NUMBER() OVER (
								PARTITION BY T1.PRODUCTO_ID, T1.PROCESO, T1.centro_id
								ORDER BY T1.FECHA DESC       -- el más reciente primero
							) AS rn,
							@FEC_FIN FEC_FIN_MES
						FROM WEB.KARDEX_SALDO T1 WITH (NOLOCK)
						WHERE 
							T1.EMPRESA_ID  = @COD_EMPR
							AND T1.CENTRO_ID = IIF(@COD_CENTRO<>'', @COD_CENTRO, T1.CENTRO_ID)
							AND T1.PROCESO   = @PROCESO
							AND T1.ACTIVO    = 1
							--AND T1.FECHA    <=  M.FEC_FIN_MES-- registros hasta el fin del mes
							AND T1.FECHA < DATEFROMPARTS(
								YEAR(M.FEC_FIN_MES),
								MONTH(M.FEC_FIN_MES),
								1
							)
					) sub
					WHERE sub.rn = 1   -- solo el último snapshot de cada producto
				) X group by X.proceso, FEC_FIN_MES
			) K
			ORDER BY M.FEC_FIN_MES
	

		END


END
