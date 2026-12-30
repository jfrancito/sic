-- ============================================================================
-- Procedimiento : WEB.MR_LISTAR_KARDEX_INV_PT
-- Exportado el  : 2026-12-29 22:33:39
-- Últ. modif BD : 2026-12-18 10:11:03.927
-- Invocado por  : CostoCascaraTraits.php, CostoMaquilaTraits.php, ProcesarKardexMotorTrait.php
-- ============================================================================

CREATE PROCEDURE WEB.MR_LISTAR_KARDEX_INV_PT
    (
        @COD_EMPR VARCHAR(16) = '',
        @COD_CENTRO VARCHAR(16) = '',
        @FEC_INI DATE = '20260101' ,
        @FEC_FIN DATE  = '20260228'
    )
    AS
    BEGIN 
        SET NOCOUNT ON;

  


 
     -- 1. OPs de COMPACTADO y sus lotes
        SELECT DISTINCT COD_PRODUCCION 
        INTO #OPs_Comp
        FROM dbo.tb_DatosKardex(nolock)
        WHERE OPERACION = 'COMPACTADO' 
          AND COD_PRODUCCION IS NOT NULL AND COD_PRODUCCION <> '';

   



     SELECT DISTINCT COD_LOTE 
        INTO #Lotes_Comp
        FROM dbo.tb_DatosKardex(nolock)
        WHERE COD_PRODUCCION IN (SELECT COD_PRODUCCION FROM #OPs_Comp)
          AND COD_LOTE IS NOT NULL AND COD_LOTE <> ''
          AND COD_LOTE <> '0000000000000000';

        -- 2. OPs de MEZCLAARTESANAL con entrada de pacas y sus lotes
        SELECT DISTINCT COD_PRODUCCION 
        INTO #OPs_Mezcla_Pacas
        FROM dbo.tb_DatosKardex(nolock)
        WHERE OPERACION IN ('MEZCLAARTESANAL', 'CONSUMO MEZCLAARTESANAL')
          AND TIPO = 'S'
          AND NOM_PRODUCTO LIKE '%pacas%'
          AND COD_PRODUCCION IS NOT NULL AND COD_PRODUCCION <> '';

        SELECT DISTINCT COD_LOTE 
        INTO #Lotes_Mezcla_Pacas
        FROM dbo.tb_DatosKardex(nolock)




        WHERE COD_PRODUCCION IN (SELECT COD_PRODUCCION FROM #OPs_Mezcla_Pacas)
          AND COD_LOTE IS NOT NULL AND COD_LOTE <> ''
          AND COD_LOTE <> '0000000000000000';

        -- 3. Consulta principal con exclusiones
        SELECT *    
		FROM dbo.tb_DatosKardex(nolock) RI
        WHERE RI.COD_EMPR = IIF(@COD_EMPR <> '', @COD_EMPR, RI.COD_EMPR)
          AND RI.COD_EMPR = RI.COD_EMPR_PROPIETARIO
          AND RI.COD_CENTRO = IIF(@COD_CENTRO <> '', @COD_CENTRO, RI.COD_CENTRO)
          AND RI.FEC_EMISION BETWEEN @FEC_INI AND @FEC_FIN
          --AND RI.TIP_CON = 'FER'
          
          -- Excluir operaciones directas
          AND RI.OPERACION NOT IN ('COMPACTADO')
          
          -- Excluir OPs and lotes relacionados a COMPACTADO


 
 
        AND RI.COD_PRODUCCION NOT IN (SELECT COD_PRODUCCION FROM #OPs_Comp)
          AND RI.COD_LOTE NOT IN (SELECT COD_LOTE FROM #Lotes_Comp)
          
          -- Excluir OPs and lotes relacionados a MEZCLAARTESANAL con pacas
          AND RI.COD_PRODUCCION NOT IN (SELECT COD_PRODUCCION FROM #OPs_Mezcla_Pacas)
          AND RI.COD_LOTE NOT IN (SELECT COD_LOTE FROM #Lotes_Mezcla_Pacas)

          --AND RI.NOM_PRODUCTO COLLATE Latin1_General_CI_AI LIKE '%cascara%'

        ORDER BY RI.FEC_EMISION asc, RI.FEC_USUARIO_CREA_AUD asc, RI.COD_REGISTRO_INVENTARIO asc;

        -- Limpieza de tablas temporales
        DROP TABLE #OPs_Comp;
        DROP TABLE #Lotes_Comp;
        DROP TABLE #OPs_Mezcla_Pacas;
        DROP TABLE #Lotes_Mezcla_Pacas;
    END
