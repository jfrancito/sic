-- ============================================================================
-- Procedimiento : WEB.PRODUCCION_PT_SUB
-- Exportado el  : 2026-12-29 22:33:40
-- Últ. modif BD : 2026-08-24 11:05:16.190
-- Invocado por  : CostoProduccionRecalculoTraits.php, ProcesarKardexMotorTrait.php, CostoProduccionTraits.php, ResumenCostoTraits.php
-- ============================================================================

CREATE PROCEDURE WEB.PRODUCCION_PT_SUB
    (
         @TIPO VARCHAR(1) = '',
         @COD_EMPR VARCHAR(16) = 'IACHEM0000007086',
         @COD_CENTRO VARCHAR(16) = '',
         @FEC_INI DATE = '20250101',
         @FEC_FIN DATE= '20251031',
        @COD_PROCESO VARCHAR(16) = ''
    )
    AS
    BEGIN 
        IF @TIPO = 'S'  -- SUMA
        BEGIN
            select SUM(P.CAN_PRODUCTO) CAN_KG from dbo.tb_DatosKardex(nolock) P
            where FEC_EMISION BETWEEN @FEC_INI AND @FEC_FIN
            AND P.OPERACION = @COD_PROCESO
            AND P.COD_EMPR = @COD_EMPR
            AND P.COD_CENTRO = IIF (@COD_CENTRO<> '', @COD_CENTRO, P.COD_CENTRO)
            AND NOT (  @COD_PROCESO IN ('MEZCLAARTESANAL')
              
			AND P.COD_PRODUCCION IS NOT NULL
                AND P.COD_PRODUCCION <> ''
                AND EXISTS (
                    select 1 from alm.REGISTRO_KARDEX(nolock) RK 
                    where RK.COD_PRODUCCION = P.COD_PRODUCCION
                   and RK.NOM_PRODUCTO like '%pacas%'
                    and RK.TIPO_KX = 'MEZCLAARTESANAL'
                    and RK.COD_PRODUCCION <> ''
                )
            )
        END
        ELSE IF @TIPO = 'T'  -- todos los procesos
        BEGIN
            SELECT P.OPERACION PROCESO, SUM(P.CAN_PRODUCTO) CAN_KG FROM DBO.TB_DATOSKARDEX(NOLOCK) P
            WHERE FEC_EMISION BETWEEN @FEC_INI AND @FEC_FIN
            AND P.OPERACION IN (SELECT REPLACE(NOM_PROCESO,' ','') FROM PRD.PROCESO WHERE COD_ESTADO = 1)
            AND P.COD_EMPR = @COD_EMPR
            AND P.COD_CENTRO = @COD_CENTRO
            AND NOT (
                P.OPERACION IN ('MEZCLAARTESANAL')
                AND P.COD_PRODUCCION IS NOT NULL
                AND P.COD_PRODUCCION <> ''
                AND EXISTS (
                    select 1 from alm.REGISTRO_KARDEX(nolock) RK 
                    where RK.COD_PRODUCCION = P.COD_PRODUCCION
                    and RK.NOM_PRODUCTO like '%pacas%'
                    and RK.TIPO_KX = 'MEZCLAARTESANAL'
                    and RK.COD_PRODUCCION <> ''
                )
            )
            GROUP BY P.OPERACION    
    
    END
        ELSE IF @TIPO = 'M'  -- todos los procesos
        BEGIN
            SELECT  MONTH(P.FEC_EMISION) NRO_MES, SUM(P.CAN_PRODUCTO) CAN_KG FROM DBO.TB_DATOSKARDEX(NOLOCK) P
            WHERE FEC_EMISION BETWEEN @FEC_INI AND @FEC_FIN
            AND P.OPERACION IN (SELECT REPLACE(NOM_PROCESO,' ','') FROM PRD.PROCESO WHERE COD_ESTADO = 1)
            AND P.COD_EMPR = @COD_EMPR
            AND P.COD_CENTRO = IIF (@COD_CENTRO<> '', @COD_CENTRO, P.COD_CENTRO)
            AND NOT (
                P.OPERACION IN ('MEZCLAARTESANAL')
                AND P.COD_PRODUCCION IS NOT NULL
                AND P.COD_PRODUCCION <> ''
                AND EXISTS (
                    select 1 from alm.REGISTRO_KARDEX(nolock) RK 
                 	where RK.COD_PRODUCCION = P.COD_PRODUCCION
                    and RK.NOM_PRODUCTO like '%pacas%'
                    and RK.TIPO_KX = 'MEZCLAARTESANAL'
                    and RK.COD_PRODUCCION <> '
'
                )
            )
            GROUP BY MONTH(P.FEC_EMISION)
        END
        ELSE IF @TIPO = 'I'  -- indivivudal
        BEGIN
            SELECT 
                P.COD_PRODUCCION, P.NRO_PRDC_USU, P.TXT_PROCESO_GEN, P.FEC_PRDC, MONTH(D.FEC_EMISION) NRO_MES, DATENAME(MONTH, D.FEC_EMISION) MES,
                 D.COD_PRODUCTO, D.NOM_PRODUCTO, D.CAN_PRODUCTO CAN_PRODUCTO_COMP,
                P.COD_CENTRO,
                D.CAN_PRODUCTO CAN_KG    
            FROM DBO.TB_DATOSKARDEX(NOLOCK) D
            INNER JOIN PRD.PRODUCCION P ON D.COD_PRODUCCION = P.COD_PRODUCCION
            WHERE FEC_EMISION BETWEEN @FEC_INI AND @FEC_FIN
            AND D.OPERACION = @COD_PROCESO
            AND D.COD_EMPR = @COD_EMPR
            AND D.COD_CENTRO =IIF (@COD_CENTRO<> '', @COD_CENTRO, D.COD_CENTRO)
            AND NOT (
                @COD_PROCESO IN ('MEZCLAARTESANAL')
                AND D.COD_PRODUCCION IS NOT NULL
                AND D.COD_PRODUCCION <> ''
                AND EXISTS (
                    select 1 from alm.REGISTRO_KARDEX(nolock) RK 
                    where RK.COD_PRODUCCION = D.COD_PRODUCCION
                    and RK.NOM_PRODUCTO like '%pacas%'
                    and RK.TIPO_KX = 'MEZCLAARTESANAL'
                    and RK.COD_PRODUCCION <> ''
                )
            )
        END
    END
