<?php

namespace App\Traits;

use DateTime;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * InventarioVs20Traits
 * Lógica de negocio y consultas SQL Server exclusivas de la opción Inventario vs 20
 * (gestion-inventario-vs-20), migrada desde InventarioVs20Controller de meta.
 */
trait InventarioVs20Traits
{
    /** Catálogo de nombres de cuentas del reporte y sus modales. */
    private function iv20_nombres_cuentas(): array
    {
        return [
            '201111' => 'Producto Terminado Y Subproducto-Mercadería',
            '201113' => 'Fertilizantes-Mercadería',
            '201118' => 'Mercadería',
            '211111' => 'PRODUCTO TERMINADO - PILADO',
            '221102' => 'Pacas y Cascarilla',
            '241111' => 'Arroz Cáscara',
            '251101' => 'Materiales Auxiliares',
            '251102' => 'CANASTAS NAVIDEÑAS Y OBSEQUIOS',
            '252101' => 'Suministros',
            '253101' => 'Repuestos',
            '261111' => 'Envases',
            '261112' => 'Bobinas',
            '261115' => 'Sacos Segunda',
            '262101' => 'Embalajes',
            '284101' => 'Arroz Cascara Tránsito',
        ];
    }

    /** Mapa de tipos de Kardex por cuenta contable. */
    private function iv20_mapa_tipos_kx(): array
    {
        return [
            '261111' => ['ENVASES', 'COMPRAS_ENVASES', 'COMPRA_ENVASES'],
            '261112' => ['BOBINAS'],
            '241111' => ['CASCARA', 'CASCARA_UNION'],
            '284101' => ['CASCARA', 'CASCARA_UNION'],
            '211111' => [
                'PILADO', 'AÑEJAMIENTO', 'REPROCESO', 'EMBOLSADO',
                'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL', 'TEMPORAL',
                'TEMPORAL_PILADO', 'TEMPORAL_REPROCESO',
                'TEMPORAL_MEZCLAINDUSTRIAL', 'TEMPORAL_MEZCLAARTESANAL',
            ],
            '201111' => ['COMERCIALIZACION', 'IMPORTACION'],
            '201113' => ['FERTILIZANTES'],
            '221102' => ['CASCARILLA', 'COMPACTADO'],
            '261115' => ['COSECHEROS'],
        ];
    }

    /** Mapa de familias de producto por cuenta contable. */
    private function iv20_mapa_familias(): array
    {
        return [
            '251101' => ['FAM0000000000005', 'FAM0000000000076'],
            '252101' => ['FAM0000000000002'],
            '253101' => ['FAM0000000000064'],
            '262101' => ['FAM0000000000068'],
        ];
    }

    /** Ejecuta WEB.CONSULTAR_BALANCE_GENERAL_PRUEBA y filtra por nivel (exacto a meta). */
    private function iv20_generar_balance_general(
        string $codAnio,
        string $codEmpresa,
        int $mesIni,
        int $mesFin,
        string $envio = 'D',
        int $nivel = 6
    ): array {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON;EXEC WEB.CONSULTAR_BALANCE_GENERAL_PRUEBA @COD_ANIO = ?, @COD_EMPRESA = ?, @COD_PERIODO_INI = ?, @COD_PERIODO_FIN = ?, @ENVIO = ?'
        );
        $stmt->bindValue(1, $codAnio, PDO::PARAM_STR);
        $stmt->bindValue(2, $codEmpresa, PDO::PARAM_STR);
        $stmt->bindValue(3, (string) $mesIni, PDO::PARAM_STR);
        $stmt->bindValue(4, (string) $mesFin, PDO::PARAM_STR);
        $stmt->bindValue(5, $envio, PDO::PARAM_STR);
        $stmt->execute();

        $data = $stmt->fetchAll(PDO::FETCH_NUM);

        if ($envio === 'F' || $nivel === 1) {
            return $data;
        }

        $lista = [];
        foreach ($data as $row) {
            if (strlen(trim((string) ($row[0] ?? ''))) === $nivel) {
                $lista[] = $row;
            }
        }

        return $lista;
    }

    /**
     * Construye el mapa de Balance de Comprobación aplicando deducción de excedentes
     * y el asiento especial de saldo inicial para empresa comercial (IACHEM0000007086).
     */
    private function iv20_construir_mapa_bc(string $empresaId, string $fechafin): array
    {
        $dateFin = DateTime::createFromFormat('Y-m-d', $fechafin) ?: new DateTime($fechafin);
        $anio    = $dateFin->format('Y');
        $mesFin  = (int) $dateFin->format('m');

        $detalleBc = $this->iv20_generar_balance_general($anio, $empresaId, 1, $mesFin, 'D', 6);

        $mapaExcedentes = [
            '201111' => '201116',
            '201113' => '201117',
            '211111' => '211117',
            '241111' => '241112',
            '261111' => '261113',
            '261112' => '261116',
        ];

        $bcRaw = [];
        foreach ($detalleBc as $det) {
            $bcRaw[trim((string) ($det[0] ?? ''))] = $det;
        }

        $bcMap = [];
        foreach ($detalleBc as $det) {
            $cta       = trim((string) ($det[0] ?? ''));
            $nombreCta = trim((string) ($det[1] ?? ''));
            $iniBruto  = (float) ($det[2] ?? 0.0) - (float) ($det[3] ?? 0.0);
            $ctaExc    = $mapaExcedentes[$cta] ?? null;
            $montoExc  = 0.0;

            if ($ctaExc && isset($bcRaw[$ctaExc])) {
                $montoExc = max(
                    (float) ($bcRaw[$ctaExc][2] ?? 0.0),
                    (float) ($bcRaw[$ctaExc][4] ?? 0.0),
                    (float) ($bcRaw[$ctaExc][6] ?? 0.0)
                );
            }

            $solesIniContable = max(0.0, $iniBruto - $montoExc);

            $bcMap[$cta] = [
                'nombre'             => $nombreCta,
                'soles_ini_contable' => $solesIniContable,
                'soles_debe'         => (float) ($det[4] ?? 0.0),
                'soles_haber'        => (float) ($det[5] ?? 0.0),
                'soles_bc'           => (float) ($det[6] ?? 0.0),
                'soles_eeff'         => (float) ($det[8] ?? 0.0),
            ];
        }

        // Asiento especial de saldo inicial para empresa comercial (IACHEM0000007086)
        if ($empresaId === 'IACHEM0000007086') {
            $asiento201111 = DB::connection('sqlsrv')->selectOne("
                SELECT SUM(ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN) AS saldo_ini
                FROM WEB.asientomovimientos (NOLOCK) ASTMOV
                INNER JOIN WEB.asientos (NOLOCK) AST ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
                WHERE AST.COD_EMPR = ?
                  AND AST.COD_ASIENTO = 'ASCBLB0000000252'
                  AND AST.COD_ESTADO = 1
                  AND ASTMOV.COD_ESTADO = 1
                  AND ASTMOV.TXT_CUENTA_CONTABLE LIKE '201111%'
            ", [$empresaId]);

            $monto201111 = ($asiento201111 && $asiento201111->saldo_ini !== null)
                ? (float) $asiento201111->saldo_ini
                : 0.0;

            if (isset($bcMap['201111'])) {
                $bcMap['201111']['soles_ini_contable'] += $monto201111;
            } else {
                $bcMap['201111'] = [
                    'nombre'             => 'Producto Terminado Y Subproducto-Mercadería',
                    'soles_ini_contable' => $monto201111,
                    'soles_debe'         => 0.0,
                    'soles_haber'        => 0.0,
                    'soles_bc'           => 0.0,
                    'soles_eeff'         => 0.0,
                ];
            }
        }

        return $bcMap;
    }

    /** Ejecuta el cálculo completo del cuadro comparativo Inventario vs 20. */
    public function iv20_obtener_comparativa(string $empresaId, string $fechainicio, string $fechafin): array
    {
        $bcMap = $this->iv20_construir_mapa_bc($empresaId, $fechafin);

        $comprasContablesMap = $this->iv20_obtener_compras_contables($fechainicio, $fechafin, $empresaId);
        $salidasContablesMap = $this->iv20_obtener_salidas_contables_desglose($fechainicio, $fechafin, $empresaId);

        $cuentas = [
            '201111' => ['nombre' => 'Producto Terminado Y Subproducto-Mercadería', 'tipo' => 'mercaderia'],
            '201113' => ['nombre' => 'Fertilizantes-Mercadería', 'tipo' => 'fertilizante_merc'],
            '201118' => ['nombre' => 'Mercadería', 'tipo' => 'mercaderia_201118'],
            '211111' => ['nombre' => 'PRODUCTO TERMINADO - PILADO', 'tipo' => 'pilado'],
            '221102' => ['nombre' => 'Pacas y Cascarilla', 'tipo' => 'pacas_cascarilla'],
            '241111' => ['nombre' => 'Arroz Cáscara', 'tipo' => 'arroz_cascara'],
            '251101' => ['nombre' => 'Materiales Auxiliares', 'tipo' => 'materiales_aux'],
            '251102' => ['nombre' => 'CANASTAS NAVIDEÑAS Y OBSEQUIOS', 'tipo' => 'canastas'],
            '252101' => ['nombre' => 'Suministros', 'tipo' => 'suministros'],
            '253101' => ['nombre' => 'Repuestos', 'tipo' => 'repuestos'],
            '261111' => ['nombre' => 'Envases', 'tipo' => 'envases'],
            '261112' => ['nombre' => 'Bobinas', 'tipo' => 'bobinas'],
            '261115' => ['nombre' => 'Sacos Segunda', 'tipo' => 'sacos_segunda'],
            '262101' => ['nombre' => 'Embalajes', 'tipo' => 'embalajes'],
        ];

        $result = [];

        foreach ($cuentas as $cta => $info) {
            $unidades      = 0.0;
            $solesIni      = 0.0;
            $solesCompras  = 0.0;
            $solesInternos = 0.0;
            $solesIngresos = 0.0;
            $solesVentas   = 0.0;
            $solesInternas = 0.0;
            $solesSalidas  = 0.0;
            $solesHt       = 0.0;

            switch ($info['tipo']) {
                case 'mercaderia':
                    $res = $this->iv20_obtener_saldo_kardex($fechafin, $empresaId, '', ['COMERCIALIZACION', 'IMPORTACION'], false, false, false, '', false, false, false, $fechainicio);
                    $unidades      = $res['unidades'];
                    $solesIni      = $res['soles_ini'];
                    $solesCompras  = $res['soles_compras_periodo'];
                    $solesInternos = $res['soles_internos_periodo'];
                    $solesIngresos = $res['soles_ingresos'];
                    $solesVentas   = $res['soles_ventas_periodo'];
                    $solesInternas = $res['soles_internas_periodo'];
                    $solesSalidas  = $res['soles_salidas'];
                    $solesHt       = $res['soles'];
                    break;

                case 'fertilizante_merc':
                    $res = $this->iv20_obtener_saldo_kardex($fechafin, $empresaId, '', ['FERTILIZANTES'], false, false, false, '', false, false, false, $fechainicio);
                    $unidades      = $res['unidades'];
                    $solesIni      = $res['soles_ini'];
                    $solesCompras  = $res['soles_compras_periodo'];
                    $solesInternos = $res['soles_internos_periodo'];
                    $solesIngresos = $res['soles_ingresos'];
                    $solesVentas   = $res['soles_ventas_periodo'];
                    $solesInternas = $res['soles_internas_periodo'];
                    $solesSalidas  = $res['soles_salidas'];
                    $solesHt       = $res['soles'];
                    break;

                case 'mercaderia_201118':
                case 'canastas':
                    break;

                case 'pilado':
                    $res = $this->iv20_obtener_saldo_kardex(
                        $fechafin,
                        $empresaId,
                        '',
                        ['PILADO', 'AÑEJAMIENTO', 'REPROCESO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL', 'TEMPORAL', 'TEMPORAL_PILADO', 'TEMPORAL_REPROCESO', 'TEMPORAL_MEZCLAINDUSTRIAL', 'TEMPORAL_MEZCLAARTESANAL'],
                        false,
                        false,
                        true,
                        '',
                        true,
                        true,
                        false,
                        $fechainicio
                    );
                    $unidades = $res['unidades'];
                    $solesIni = $res['soles_ini'];
                    $valorAgregadoInternos = $res['soles_internos_periodo'] - $res['soles_internas_periodo'];
                    $solesCompras  = $res['soles_compras_periodo'] + $valorAgregadoInternos;
                    $solesInternos = 0.0;
                    $solesIngresos = $solesCompras;
                    $solesVentas   = $res['soles_ventas_periodo'];
                    $solesInternas = 0.0;
                    $solesSalidas  = $res['soles_ventas'];
                    $solesHt       = $res['soles'];
                    break;

                case 'pacas_cascarilla':
                    $res = $this->iv20_obtener_saldo_kardex($fechafin, $empresaId, '', ['CASCARILLA', 'COMPACTADO'], false, false, false, '', false, false, false, $fechainicio);
                    $unidades      = $res['unidades'];
                    $solesIni      = $res['soles_ini'];
                    $solesCompras  = $res['soles_compras_periodo'];
                    $solesInternos = $res['soles_internos_periodo'];
                    $solesIngresos = $res['soles_ingresos'];
                    $solesVentas   = $res['soles_ventas_periodo'];
                    $solesInternas = $res['soles_internas_periodo'];
                    $solesSalidas  = $res['soles_salidas'];
                    $solesHt       = $res['soles'];
                    break;

                case 'arroz_cascara':
                    $res = $this->iv20_obtener_saldo_kardex($fechafin, $empresaId, '', ['CASCARA', 'CASCARA_UNION'], true, false, false, '', false, false, true, $fechainicio);
                    $unidades      = $res['unidades'];
                    $solesIni      = $res['soles_ini'];
                    $solesCompras  = $res['soles_compras_periodo'];
                    $solesInternos = $res['soles_internos_periodo'];
                    $solesIngresos = $res['soles_ingresos'];
                    $solesVentas   = $res['soles_ventas_periodo'];
                    $solesInternas = $res['soles_internas_periodo'];
                    $solesSalidas  = $res['soles_salidas'];
                    $solesHt       = $res['soles'];
                    break;

                case 'materiales_aux':
                    $res1 = $this->iv20_obtener_saldo_kardex($fechafin, $empresaId, 'FAM0000000000005', [], false, false, false, '', false, false, false, $fechainicio);
                    $res2 = $this->iv20_obtener_saldo_kardex($fechafin, $empresaId, 'FAM0000000000076', [], false, false, false, '', false, false, false, $fechainicio);

                    $saldoIniMatAux = DB::connection('sqlsrv')->selectOne("
                        SELECT
                            SUM(CAN_PRODUCTO_ORI) AS unidades_ini,
                            SUM(CAN_PRODUCTO_ORI * CAN_COSTO) AS soles_ini
                        FROM dbo.tb_SaldoDocMatAux (NOLOCK)
                        WHERE COD_EMPR = ?
                          AND PERIODO = '0 INVENTARIO INICIAL'
                    ", [$empresaId]);

                    $unidadesIniMat = (float) ($saldoIniMatAux->unidades_ini ?? 0.0);
                    $solesIniMat    = (float) ($saldoIniMatAux->soles_ini ?? 0.0);

                    $fecIniYmd = date('Ymd', strtotime($fechainicio));
                    $fecFinYmd = date('Ymd', strtotime($fechafin));

                    $comprasMatAux = DB::connection('sqlsrv')->selectOne("
                        SELECT
                            SUM(CAN_PRODUCTO_ORI) AS unidades_compras,
                            SUM(CAN_PRODUCTO_ORI * CAN_COSTO) AS soles_compras
                        FROM dbo.tb_SaldoDocMatAux (NOLOCK)
                        WHERE COD_EMPR = ?
                          AND FEC_EMISION BETWEEN ? AND ?
                    ", [$empresaId, $fecIniYmd, $fecFinYmd]);

                    $unidadesComprasMat = (float) ($comprasMatAux->unidades_compras ?? 0.0);
                    $solesComprasMat    = (float) ($comprasMatAux->soles_compras ?? 0.0);

                    $consumoMatAux = DB::connection('sqlsrv')->selectOne("
                        SELECT
                            SUM(CANTIDAD_CONSUMIDA) AS unidades_consumo,
                            SUM(CANTIDAD_CONSUMIDA * CAN_COSTO) AS soles_consumo
                        FROM dbo.tb_ConsumoMatAux (NOLOCK)
                        WHERE COD_EMPR = ?
                          AND FEC_MOV BETWEEN ? AND ?
                    ", [$empresaId, $fecIniYmd, $fecFinYmd]);

                    $unidadesConsumoMat = (float) ($consumoMatAux->unidades_consumo ?? 0.0);
                    $solesConsumoMat    = (float) ($consumoMatAux->soles_consumo ?? 0.0);

                    $unidades      = $unidadesIniMat + $unidadesComprasMat + ($res1['unidades'] + $res2['unidades']) - $unidadesConsumoMat;
                    $solesIni      = $solesIniMat + ($res1['soles_ini'] + $res2['soles_ini']);
                    $solesCompras  = $solesComprasMat;
                    $solesInternos = $res1['soles_internos_periodo'] + $res2['soles_internos_periodo'];
                    $solesIngresos = $solesCompras + ($res1['soles_internos'] + $res2['soles_internos']);
                    $solesVentas   = $solesConsumoMat;
                    $solesInternas = $res1['soles_internas_periodo'] + $res2['soles_internas_periodo'];
                    $solesSalidas  = $solesVentas + ($res1['soles_internas'] + $res2['soles_internas']);
                    $solesHt       = $solesIni + $solesIngresos - $solesSalidas;
                    break;

                case 'suministros':
                    $res = $this->iv20_obtener_saldo_kardex($fechafin, $empresaId, 'FAM0000000000002', [], false, false, false, '', false, false, false, $fechainicio);
                    $unidades      = $res['unidades'];
                    $solesIni      = $res['soles_ini'];
                    $solesCompras  = $res['soles_compras_periodo'];
                    $solesInternos = $res['soles_internos_periodo'];
                    $solesIngresos = $res['soles_ingresos'];
                    $solesVentas   = $res['soles_ventas_periodo'];
                    $solesInternas = $res['soles_internas_periodo'];
                    $solesSalidas  = $res['soles_salidas'];
                    $solesHt       = $res['soles'];
                    break;

                case 'repuestos':
                    $res = $this->iv20_obtener_saldo_kardex($fechafin, $empresaId, 'FAM0000000000064', [], false, false, false, '', false, false, false, $fechainicio);
                    $unidades      = $res['unidades'];
                    $solesIni      = $res['soles_ini'];
                    $solesCompras  = $res['soles_compras_periodo'];
                    $solesInternos = $res['soles_internos_periodo'];
                    $solesIngresos = $res['soles_ingresos'];
                    $solesVentas   = $res['soles_ventas_periodo'];
                    $solesInternas = $res['soles_internas_periodo'];
                    $solesSalidas  = $res['soles_salidas'];
                    $solesHt       = $res['soles'];
                    break;

                case 'envases':
                    $res = $this->iv20_obtener_saldo_kardex($fechafin, $empresaId, '', ['ENVASES', 'COMPRAS_ENVASES', 'COMPRA_ENVASES'], false, false, false, '', false, false, false, $fechainicio);
                    $unidades      = $res['unidades'];
                    $solesIni      = $res['soles_ini'];
                    $solesCompras  = $res['soles_compras_periodo'];
                    $solesInternos = $res['soles_internos_periodo'];
                    $solesIngresos = $res['soles_ingresos'];
                    $solesVentas   = $res['soles_ventas_periodo'];
                    $solesInternas = $res['soles_internas_periodo'];
                    $solesSalidas  = $res['soles_salidas'];
                    $solesHt       = $res['soles'];
                    break;

                case 'bobinas':
                    $res = $this->iv20_obtener_saldo_kardex($fechafin, $empresaId, '', ['BOBINAS'], false, false, false, 'FAM0000000000068', false, false, false, $fechainicio);
                    $unidades      = $res['unidades'];
                    $solesIni      = $res['soles_ini'];
                    $solesCompras  = $res['soles_compras_periodo'];
                    $solesInternos = $res['soles_internos_periodo'];
                    $solesIngresos = $res['soles_ingresos'];
                    $solesVentas   = $res['soles_ventas_periodo'];
                    $solesInternas = $res['soles_internas_periodo'];
                    $solesSalidas  = $res['soles_salidas'];
                    $solesHt       = $res['soles'];
                    break;

                case 'sacos_segunda':
                    $res = $this->iv20_obtener_saldo_kardex($fechafin, $empresaId, '', ['COSECHEROS'], false, false, false, '', false, false, false, $fechainicio);
                    $unidades      = $res['unidades'];
                    $solesIni      = $res['soles_ini'];
                    $solesCompras  = $res['soles_compras_periodo'];
                    $solesInternos = $res['soles_internos_periodo'];
                    $solesIngresos = $res['soles_ingresos'];
                    $solesVentas   = $res['soles_ventas_periodo'];
                    $solesInternas = $res['soles_internas_periodo'];
                    $solesSalidas  = $res['soles_salidas'];
                    $solesHt       = $res['soles'];
                    break;

                case 'embalajes':
                    $res = $this->iv20_obtener_saldo_kardex($fechafin, $empresaId, 'FAM0000000000068', [], false, false, false, '', false, false, false, $fechainicio);
                    $unidades      = $res['unidades'];
                    $solesIni      = $res['soles_ini'];
                    $solesCompras  = $res['soles_compras_periodo'];
                    $solesInternos = $res['soles_internos_periodo'];
                    $solesIngresos = $res['soles_ingresos'];
                    $solesVentas   = $res['soles_ventas_periodo'];
                    $solesInternas = $res['soles_internas_periodo'];
                    $solesSalidas  = $res['soles_salidas'];
                    $solesHt       = $res['soles'];
                    break;
            }

            $solesIniContable         = isset($bcMap[$cta]) ? $bcMap[$cta]['soles_ini_contable'] : 0.0;
            $solesContableDebe        = isset($comprasContablesMap[$cta]) ? $comprasContablesMap[$cta] : 0.0;
            $solesContableHaber       = isset($bcMap[$cta]) ? $bcMap[$cta]['soles_haber'] : 0.0;
            $solesContableSalidaKx    = isset($salidasContablesMap[$cta]) ? $salidasContablesMap[$cta]['soles_contable_salida_kx'] : 0.0;
            $solesContableSalidaOtros = isset($salidasContablesMap[$cta]) ? $salidasContablesMap[$cta]['soles_contable_salida_otros'] : 0.0;
            $solesBc                  = isset($bcMap[$cta]) ? $bcMap[$cta]['soles_bc'] : 0.0;
            $solesEeff                = isset($bcMap[$cta]) ? $bcMap[$cta]['soles_eeff'] : 0.0;

            $diferenciaBc   = $solesHt - $solesBc;
            $diferenciaEeff = $solesHt - $solesEeff;
            $nombreFinal    = (!empty($bcMap[$cta]['nombre'])) ? $bcMap[$cta]['nombre'] : $info['nombre'];

            $result[] = [
                'nro_cuenta'                  => $cta,
                'nombre'                      => $nombreFinal,
                'unidades'                    => $unidades,
                'soles_ini'                   => $solesIni,
                'soles_compras'               => $solesCompras,
                'soles_internos'              => $solesInternos,
                'soles_ingresos'              => $solesIngresos,
                'soles_ventas'                => $solesVentas,
                'soles_internas'              => $solesInternas,
                'soles_salidas'               => $solesSalidas,
                'soles_ht'                    => $solesHt,
                'soles_ini_contable'          => $solesIniContable,
                'soles_contable_debe'         => $solesContableDebe,
                'soles_contable_salida_kx'    => $solesContableSalidaKx,
                'soles_contable_salida_otros' => $solesContableSalidaOtros,
                'soles_contable_haber'        => $solesContableHaber,
                'soles_bc'                    => $solesBc,
                'soles_eeff'                  => $solesEeff,
                'diferencia_bc'               => $diferenciaBc,
                'diferencia_eeff'             => $diferenciaEeff,
            ];
        }

        return $result;
    }

    /** Calcula saldo inicial, ingresos/salidas y saldo acumulado de Kardex. */
    private function iv20_obtener_saldo_kardex(
        string $fechaHasta,
        string $codEmpr,
        string $familiaId = '',
        array $tipoKxArray = [],
        bool $excluirTransito = false,
        bool $soloTransito = false,
        bool $incluirSacos50 = false,
        string $excluirFamiliaId = '',
        bool $considerarPiladoComoCompra = false,
        bool $soloVentasEnSalidaKardex = false,
        bool $esArrozCascara = false,
        string $fechaDesdeInternos = ''
    ): array {
        $anio       = (int) date('Y', strtotime($fechaHasta));
        $fecInvIni  = ($anio - 1) . '-12-31';
        $fecIniAnio = $anio . '-01-01';

        // 1. Saldo inicial al 31-Dic del año anterior
        $queryIni = "
            SELECT
                SUM(t1.cantidad) AS unidades_ini,
                SUM(t1.total) AS soles_ini
            FROM WEB.kardex_saldo (NOLOCK) t1
            INNER JOIN ALM.PRODUCTO (NOLOCK) t2 ON t1.producto_id = t2.COD_PRODUCTO
            WHERE t1.empresa_id = ?
              AND t1.fecha = CONVERT(DATE, ?, 120)
              AND t1.activo = 1
        ";
        $paramsIni = [$codEmpr, $fecInvIni];

        if ($familiaId !== '') {
            $queryIni .= " AND t2.COD_CATEGORIA_FAMILIA = ?";
            $paramsIni[] = $familiaId;
        }
        if ($excluirFamiliaId !== '') {
            $queryIni .= " AND (t2.COD_CATEGORIA_FAMILIA IS NULL OR t2.COD_CATEGORIA_FAMILIA <> ?)";
            $paramsIni[] = $excluirFamiliaId;
        }
        if (!empty($tipoKxArray)) {
            $ph = implode(',', array_fill(0, count($tipoKxArray), '?'));
            $queryIni .= " AND t1.proceso IN ($ph)";
            foreach ($tipoKxArray as $tkx) {
                $paramsIni[] = $tkx;
            }
        }

        $rowIni      = DB::connection('sqlsrv')->selectOne($queryIni, $paramsIni);
        $unidadesIni = (float) ($rowIni->unidades_ini ?? 0.0);
        $solesIni    = (float) ($rowIni->soles_ini ?? 0.0);

        // 2. Movimientos acumulados del año en ALM.REGISTRO_KARDEX
        $condCompras = "((t1.OPERACION LIKE '%COMPRA%' OR t1.OPERACION = 'FACTURA' OR t1.OPERACION LIKE '%GASTO VINCULADO%') AND t1.NRO_SERIE IS NOT NULL AND LTRIM(RTRIM(t1.NRO_SERIE)) <> '')";
        $exprSolesEnt = "(CASE WHEN CAST(t1.CAN_PRODUCTO AS FLOAT) = 0 AND (t1.COD_LOTE LIKE '%_SRV%' OR t1.OPERACION LIKE '%GASTO VINCULADO%') THEN CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) END)";
        if ($considerarPiladoComoCompra) {
            $condCompras = "($condCompras OR LTRIM(RTRIM(t1.OPERACION)) = 'PILADO' OR (t1.OPERACION LIKE '%NOTA%' AND t1.TIPO = 'E'))";
        }

        $filtroTransferenciaCascara = ($esArrozCascara || in_array('CASCARA', $tipoKxArray, true))
            ? " AND t1.OPERACION NOT LIKE '%TRANSFERENCIA%'"
            : '';
        $condVentas = "(((t1.NRO_SERIE IS NOT NULL AND LTRIM(RTRIM(t1.NRO_SERIE)) <> ''" . $filtroTransferenciaCascara . ") OR (t1.OPERACION LIKE '%VENTA%')) OR (t1.OPERACION LIKE '%CONSUMO%' AND t1.OPERACION NOT LIKE '%UNIÓN%' AND t1.OPERACION NOT LIKE '%UNION%'))";
        if ($soloVentasEnSalidaKardex) {
            $condVentas = "(t1.OPERACION LIKE '%VENTA%')";
        }

        $selectInternosPeriodo = '';
        $paramsMov             = [];
        if ($fechaDesdeInternos !== '') {
            $selectInternosPeriodo = ",
                SUM(CASE WHEN t1.FEC_EMISION >= CONVERT(DATE, ?, 120) AND t1.TIPO = 'E' AND $condCompras THEN $exprSolesEnt ELSE 0 END) AS soles_compras_periodo,
                SUM(CASE WHEN t1.FEC_EMISION >= CONVERT(DATE, ?, 120) AND t1.TIPO = 'E' AND NOT $condCompras THEN $exprSolesEnt ELSE 0 END) AS soles_internos_periodo,
                SUM(CASE WHEN t1.FEC_EMISION >= CONVERT(DATE, ?, 120) AND t1.TIPO = 'S' AND $condVentas THEN CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS soles_ventas_periodo,
                SUM(CASE WHEN t1.FEC_EMISION >= CONVERT(DATE, ?, 120) AND t1.TIPO = 'S' AND NOT $condVentas THEN CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS soles_internas_periodo";
            $paramsMov[] = $fechaDesdeInternos;
            $paramsMov[] = $fechaDesdeInternos;
            $paramsMov[] = $fechaDesdeInternos;
            $paramsMov[] = $fechaDesdeInternos;
        }

        $queryMov = "
            SELECT
                SUM(CASE WHEN t1.TIPO = 'E' THEN CAST(t1.CAN_PRODUCTO AS FLOAT)
                         WHEN t1.TIPO = 'S' THEN -CAST(t1.CAN_PRODUCTO AS FLOAT)
                         ELSE 0 END) AS unidades_mov,
                SUM(CASE WHEN t1.TIPO = 'E' AND $condCompras THEN $exprSolesEnt ELSE 0 END) AS soles_compras,
                SUM(CASE WHEN t1.TIPO = 'E' AND NOT $condCompras THEN $exprSolesEnt ELSE 0 END) AS soles_internos,
                SUM(CASE WHEN t1.TIPO = 'E' THEN $exprSolesEnt ELSE 0 END) AS soles_ingresos,
                SUM(CASE WHEN t1.TIPO = 'S' AND $condVentas THEN CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS soles_ventas,
                SUM(CASE WHEN t1.TIPO = 'S' AND NOT $condVentas THEN CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS soles_internas,
                SUM(CASE WHEN t1.TIPO = 'S' THEN CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS soles_salidas
                $selectInternosPeriodo
            FROM ALM.REGISTRO_KARDEX (NOLOCK) t1
            INNER JOIN ALM.PRODUCTO (NOLOCK) t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
            LEFT JOIN ALM.ALMACEN (NOLOCK) A ON t1.COD_ALMACEN = A.COD_ALMACEN
            WHERE t1.COD_EMPR = ?
              AND t1.FEC_EMISION BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
              AND t1.COD_ACTIVO = 1
        ";
        $paramsMov[] = $codEmpr;
        $paramsMov[] = $fecIniAnio;
        $paramsMov[] = $fechaHasta;

        if ($familiaId !== '') {
            $queryMov .= " AND t2.COD_CATEGORIA_FAMILIA = ?";
            $paramsMov[] = $familiaId;
        }
        if ($excluirFamiliaId !== '') {
            $queryMov .= " AND (t2.COD_CATEGORIA_FAMILIA IS NULL OR t2.COD_CATEGORIA_FAMILIA <> ?)";
            $paramsMov[] = $excluirFamiliaId;
        }
        if (!empty($tipoKxArray)) {
            $ph = implode(',', array_fill(0, count($tipoKxArray), '?'));
            $queryMov .= " AND t1.TIPO_KX IN ($ph)";
            foreach ($tipoKxArray as $tkx) {
                $paramsMov[] = $tkx;
            }
        }
        if ($excluirTransito) {
            $queryMov .= " AND ISNULL(A.NOM_ALMACEN, '') NOT LIKE '%TRANSITO%'";
        }
        if ($soloTransito) {
            $queryMov .= " AND ISNULL(A.NOM_ALMACEN, '') LIKE '%TRANSITO%'";
        }

        $rowMov               = DB::connection('sqlsrv')->selectOne($queryMov, $paramsMov);
        $unidadesMov          = (float) ($rowMov->unidades_mov ?? 0.0);
        $solesCompras         = (float) ($rowMov->soles_compras ?? 0.0);
        $solesComprasPeriodo  = ($fechaDesdeInternos !== '') ? (float) ($rowMov->soles_compras_periodo ?? 0.0) : $solesCompras;
        $solesInternos        = (float) ($rowMov->soles_internos ?? 0.0);
        $solesInternosPeriodo = ($fechaDesdeInternos !== '') ? (float) ($rowMov->soles_internos_periodo ?? 0.0) : $solesInternos;
        $solesIngresos        = (float) ($rowMov->soles_ingresos ?? 0.0);
        $solesVentas          = (float) ($rowMov->soles_ventas ?? 0.0);
        $solesVentasPeriodo   = ($fechaDesdeInternos !== '') ? (float) ($rowMov->soles_ventas_periodo ?? 0.0) : $solesVentas;
        $solesInternas        = (float) ($rowMov->soles_internas ?? 0.0);
        $solesInternasPeriodo = ($fechaDesdeInternos !== '') ? (float) ($rowMov->soles_internas_periodo ?? 0.0) : $solesInternas;
        $solesSalidas         = (float) ($rowMov->soles_salidas ?? 0.0);

        $unidades = $unidadesIni + $unidadesMov;
        $soles    = $solesIni + ($solesIngresos - $solesSalidas);

        // 3. Sacos de 50 kg (para Arroz Pilado)
        if ($incluirSacos50) {
            $querySacosIni = "
                SELECT SUM(t1.cantidad * t2.CAN_PESO_MATERIAL / 50) AS sacos_ini
                FROM WEB.kardex_saldo (NOLOCK) t1
                INNER JOIN ALM.PRODUCTO (NOLOCK) t2 ON t1.producto_id = t2.COD_PRODUCTO
                WHERE t1.empresa_id = ?
                  AND t1.fecha = CONVERT(DATE, ?, 120)
                  AND t1.activo = 1
                  AND t2.COD_CATEGORIA_FAMILIA = 'FAM0000000000008'
            ";
            $paramsSacosIni = [$codEmpr, $fecInvIni];
            if (!empty($tipoKxArray)) {
                $ph = implode(',', array_fill(0, count($tipoKxArray), '?'));
                $querySacosIni .= " AND t1.proceso IN ($ph)";
                foreach ($tipoKxArray as $tkx) {
                    $paramsSacosIni[] = $tkx;
                }
            }
            $rowSacosIni = DB::connection('sqlsrv')->selectOne($querySacosIni, $paramsSacosIni);
            $sacosIni    = (float) ($rowSacosIni->sacos_ini ?? 0.0);

            $querySacosMov = "
                SELECT SUM(CASE WHEN t1.TIPO = 'E' THEN CAST(t1.CAN_PRODUCTO AS FLOAT) ELSE -CAST(t1.CAN_PRODUCTO AS FLOAT) END * CAST(t2.CAN_PESO_MATERIAL AS FLOAT) / 50) AS sacos_mov
                FROM ALM.REGISTRO_KARDEX (NOLOCK) t1
                INNER JOIN ALM.PRODUCTO (NOLOCK) t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
                LEFT JOIN ALM.ALMACEN (NOLOCK) A ON t1.COD_ALMACEN = A.COD_ALMACEN
                WHERE t1.COD_EMPR = ?
                  AND t1.FEC_EMISION BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
                  AND t1.COD_ACTIVO = 1
                  AND t2.COD_CATEGORIA_FAMILIA = 'FAM0000000000008'
            ";
            $paramsSacosMov = [$codEmpr, $fecIniAnio, $fechaHasta];
            if (!empty($tipoKxArray)) {
                $ph = implode(',', array_fill(0, count($tipoKxArray), '?'));
                $querySacosMov .= " AND t1.TIPO_KX IN ($ph)";
                foreach ($tipoKxArray as $tkx) {
                    $paramsSacosMov[] = $tkx;
                }
            }
            if ($excluirTransito) {
                $querySacosMov .= " AND ISNULL(A.NOM_ALMACEN, '') NOT LIKE '%TRANSITO%'";
            }
            if ($soloTransito) {
                $querySacosMov .= " AND ISNULL(A.NOM_ALMACEN, '') LIKE '%TRANSITO%'";
            }
            $rowSacosMov = DB::connection('sqlsrv')->selectOne($querySacosMov, $paramsSacosMov);
            $sacosMov    = (float) ($rowSacosMov->sacos_mov ?? 0.0);

            $unidades = $sacosIni + $sacosMov;
        }

        return [
            'unidades'               => $unidades,
            'soles_ini'              => $solesIni,
            'soles_compras'          => $solesCompras,
            'soles_compras_periodo'  => $solesComprasPeriodo,
            'soles_internos'         => $solesInternos,
            'soles_internos_periodo' => $solesInternosPeriodo,
            'soles_ingresos'         => $solesIngresos,
            'soles_ventas'           => $solesVentas,
            'soles_ventas_periodo'   => $solesVentasPeriodo,
            'soles_internas'         => $solesInternas,
            'soles_internas_periodo' => $solesInternasPeriodo,
            'soles_salidas'          => $solesSalidas,
            'soles'                  => $soles,
        ];
    }

    /** Órdenes en tránsito para cuenta 284101 (SP WEB.ORDENES_TRANSITO). */
    private function iv20_listar_ordenes_transito(string $fechaHasta, string $codEmpr, string $familia): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON;EXEC WEB.ORDENES_TRANSITO @FECHA = ?, @COD_EMPR = ?, @COD_FAMILIA = ?'
        );
        $stmt->bindValue(1, $fechaHasta, PDO::PARAM_STR);
        $stmt->bindValue(2, $codEmpr, PDO::PARAM_STR);
        $stmt->bindValue(3, $familia, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Compras contables con comprobante válido + caso especial cuenta 211111. */
    private function iv20_obtener_compras_contables(string $fechaInicio, string $fechaFin, string $codEmpr): array
    {
        $rows = DB::connection('sqlsrv')->select("
            SELECT
                LEFT(ASTMOV.TXT_CUENTA_CONTABLE, 6) AS CUENTA,
                SUM(ROUND(ASTMOV.CAN_DEBE_MN, 4)) AS TOTAL_COMPRAS
            FROM WEB.asientos (NOLOCK) AST
            INNER JOIN WEB.asientomovimientos (NOLOCK) ASTMOV ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
            WHERE AST.COD_EMPR = ?
              AND AST.FEC_ASIENTO BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
              AND AST.COD_ESTADO = 1
              AND ASTMOV.COD_ESTADO = 1
              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
              AND (AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004' OR AST.TXT_CATEGORIA_TIPO_ASIENTO LIKE '%COMPRA%' OR AST.TXT_CATEGORIA_TIPO_ASIENTO LIKE '%DIARIO%')
              AND AST.NRO_SERIE IS NOT NULL AND LTRIM(RTRIM(AST.NRO_SERIE)) <> '' AND LTRIM(RTRIM(AST.NRO_SERIE)) <> 'S/N'
              AND AST.NRO_DOC IS NOT NULL AND LTRIM(RTRIM(AST.NRO_DOC)) <> ''
              AND AST.COD_ASIENTO <> 'ASCBLB0000000252'
              AND REPLACE(REPLACE(ISNULL(AST.NRO_SERIE, '') + ISNULL(AST.NRO_DOC, ''), '-', ''), '0', '') <> ''
              AND ASTMOV.CAN_DEBE_MN > 0
            GROUP BY LEFT(ASTMOV.TXT_CUENTA_CONTABLE, 6)
        ", [$codEmpr, $fechaInicio, $fechaFin]);

        $comprasMap = [];
        foreach ($rows as $row) {
            $comprasMap[trim((string) $row->CUENTA)] = (float) $row->TOTAL_COMPRAS;
        }

        // Cuenta 211111: DEBE excluyendo apertura
        $row211111 = DB::connection('sqlsrv')->selectOne("
            SELECT SUM(ROUND(ASTMOV.CAN_DEBE_MN, 4)) AS TOTAL_COMPRAS_211111
            FROM WEB.asientos (NOLOCK) AST
            INNER JOIN WEB.asientomovimientos (NOLOCK) ASTMOV ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
            WHERE AST.COD_EMPR = ?
              AND AST.FEC_ASIENTO BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
              AND AST.COD_ESTADO = 1
              AND ASTMOV.COD_ESTADO = 1
              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
              AND ASTMOV.TXT_CUENTA_CONTABLE LIKE '211111%'
              AND AST.COD_CATEGORIA_TIPO_ASIENTO <> 'TAS0000000000000'
              AND AST.TXT_CATEGORIA_TIPO_ASIENTO NOT LIKE '%APERTURA%'
              AND ASTMOV.CAN_DEBE_MN > 0
        ", [$codEmpr, $fechaInicio, $fechaFin]);

        if ($row211111 && $row211111->TOTAL_COMPRAS_211111 !== null) {
            $comprasMap['211111'] = (float) $row211111->TOTAL_COMPRAS_211111;
        }

        return $comprasMap;
    }

    /** Desglose de salidas contables (Haber): Salida Kx vs Salida Otros. */
    private function iv20_obtener_salidas_contables_desglose(string $fechaInicio, string $fechaFin, string $codEmpr): array
    {
        $rows = DB::connection('sqlsrv')->select("
            SELECT
                LEFT(ASTMOV.TXT_CUENTA_CONTABLE, 6) AS CUENTA,
                SUM(CASE WHEN AST.COD_ASIENTO LIKE 'ASCBIV%'
                           OR AST.TXT_TIPO_REFERENCIA = 'OPERACION'
                           OR AST.TXT_GLOSA LIKE '%ASIENTO INVENTARIO%'
                           OR AST.COD_USUARIO_CREA_AUD = 'AUTOMATICO'
                         THEN CAST(ASTMOV.CAN_HABER_MN AS FLOAT) ELSE 0 END) AS HABER_KX,
                SUM(CASE WHEN NOT (AST.COD_ASIENTO LIKE 'ASCBIV%'
                           OR AST.TXT_TIPO_REFERENCIA = 'OPERACION'
                           OR AST.TXT_GLOSA LIKE '%ASIENTO INVENTARIO%'
                           OR AST.COD_USUARIO_CREA_AUD = 'AUTOMATICO')
                         THEN CAST(ASTMOV.CAN_HABER_MN AS FLOAT) ELSE 0 END) AS HABER_OTROS
            FROM WEB.asientos (NOLOCK) AST
            INNER JOIN WEB.asientomovimientos (NOLOCK) ASTMOV ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
            WHERE AST.COD_EMPR = ?
              AND AST.FEC_ASIENTO BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
              AND AST.COD_ESTADO = 1
              AND ASTMOV.COD_ESTADO = 1
              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
              AND ASTMOV.CAN_HABER_MN > 0
            GROUP BY LEFT(ASTMOV.TXT_CUENTA_CONTABLE, 6)
        ", [$codEmpr, $fechaInicio, $fechaFin]);

        $salidasMap = [];
        foreach ($rows as $row) {
            $salidasMap[trim((string) $row->CUENTA)] = [
                'soles_contable_salida_kx'    => (float) $row->HABER_KX,
                'soles_contable_salida_otros' => (float) $row->HABER_OTROS,
            ];
        }

        return $salidasMap;
    }

    /** Modal 1: Conciliación Comparativa de Compras por cuenta (1-a-1 y 1-a-N). */
    public function iv20_detalle_compras(string $cuenta, string $fechainicio, string $fechafin, string $empresaId, string $nombreEmpresa): array
    {
        $nombresCuentas = $this->iv20_nombres_cuentas();
        $nombreCuenta   = $nombresCuentas[$cuenta] ?? 'Inventario / Suministros';
        $mapaTiposKx    = $this->iv20_mapa_tipos_kx();
        $mapaFamilias   = $this->iv20_mapa_familias();

        $condComprasBase  = "((t1.OPERACION LIKE '%COMPRA%' OR t1.OPERACION = 'FACTURA' OR t1.OPERACION LIKE '%GASTO VINCULADO%') AND t1.NRO_SERIE IS NOT NULL AND LTRIM(RTRIM(t1.NRO_SERIE)) <> '')";
        $condComprasModal = ($cuenta === '211111')
            ? "($condComprasBase OR LTRIM(RTRIM(t1.OPERACION)) = 'PILADO' OR (t1.OPERACION LIKE '%NOTA%' AND t1.TIPO = 'E'))"
            : $condComprasBase;

        if ($cuenta === '251101') {
            $fecIniYmd     = date('Ymd', strtotime($fechainicio));
            $fecFinYmd     = date('Ymd', strtotime($fechafin));
            $kardexCompras = DB::connection('sqlsrv')->select("
                SELECT
                    t1.COD_EMPR,
                    E.NOM_EMPR AS NOMBRE_EMPRESA,
                    t1.COD_CENTRO,
                    C.NOM_CENTRO,
                    ISNULL(NULLIF(t1.SERIE_DOCUMENTO, ''), 'S/N') AS COMPROBANTE,
                    ISNULL(t1.NRO_DOCUMENTO, '') AS RUC,
                    ISNULL(t1.TXT_EMPR_EMISOR, '') AS PROVEEDOR,
                    CONVERT(VARCHAR, t1.FEC_EMISION, 103) AS FECHA_EMISION,
                    SUM(CAST(t1.CAN_PRODUCTO_ORI AS FLOAT)) AS CANTIDAD,
                    SUM(CAST(t1.CAN_PRODUCTO_ORI AS FLOAT) * CAST(t1.CAN_COSTO AS FLOAT)) AS TOTAL_SOLES
                FROM dbo.tb_SaldoDocMatAux (NOLOCK) t1
                LEFT JOIN STD.EMPRESA (NOLOCK) E ON t1.COD_EMPR = E.COD_EMPR
                LEFT JOIN ALM.CENTRO (NOLOCK) C ON t1.COD_CENTRO = C.COD_CENTRO
                WHERE t1.COD_EMPR = ?
                  AND t1.FEC_EMISION BETWEEN ? AND ?
                GROUP BY t1.COD_EMPR, E.NOM_EMPR, t1.COD_CENTRO, C.NOM_CENTRO,
                         ISNULL(NULLIF(t1.SERIE_DOCUMENTO, ''), 'S/N'), t1.NRO_DOCUMENTO, t1.TXT_EMPR_EMISOR, t1.FEC_EMISION
                ORDER BY t1.FEC_EMISION ASC
            ", [$empresaId, $fecIniYmd, $fecFinYmd]);
        } else {
            $comprobanteExpr = ($cuenta === '211111')
                ? "ISNULL(NULLIF(t1.NRO_SERIE, ''), ISNULL(NULLIF(t1.NRO_PROCESO, ''), 'S/N'))"
                : "ISNULL(NULLIF(t1.NRO_SERIE, ''), 'S/N')";
            $proveedorExpr = ($cuenta === '211111')
                ? "ISNULL(NULLIF(LTRIM(RTRIM(t1.NRO_PROCESO)), ''), ISNULL(t1.CLIENTE, 'S/P'))"
                : "t1.CLIENTE";

            $queryKardex = "
                SELECT
                    t1.COD_EMPR,
                    E.NOM_EMPR AS NOMBRE_EMPRESA,
                    t1.COD_CENTRO,
                    C.NOM_CENTRO,
                    $comprobanteExpr AS COMPROBANTE,
                    t1.RUC,
                    $proveedorExpr AS PROVEEDOR,
                    CONVERT(VARCHAR, t1.FEC_EMISION, 103) AS FECHA_EMISION,
                    SUM(CASE WHEN t1.TIPO = 'S' THEN -CAST(t1.CAN_PRODUCTO AS FLOAT) ELSE CAST(t1.CAN_PRODUCTO AS FLOAT) END) AS CANTIDAD,
                    SUM(CASE WHEN t1.TIPO = 'S' THEN -CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT)
                             WHEN CAST(t1.CAN_PRODUCTO AS FLOAT) = 0 AND (t1.COD_LOTE LIKE '%_SRV%' OR t1.OPERACION LIKE '%GASTO VINCULADO%') THEN CAST(t1.CAN_PRECIO_COSTO AS FLOAT)
                             ELSE CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) END) AS TOTAL_SOLES
                FROM ALM.REGISTRO_KARDEX (NOLOCK) t1
                LEFT JOIN STD.EMPRESA (NOLOCK) E ON t1.COD_EMPR = E.COD_EMPR
                LEFT JOIN ALM.CENTRO (NOLOCK) C ON t1.COD_CENTRO = C.COD_CENTRO
                INNER JOIN ALM.PRODUCTO (NOLOCK) t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
                LEFT JOIN ALM.ALMACEN (NOLOCK) A ON t1.COD_ALMACEN = A.COD_ALMACEN
                WHERE t1.COD_EMPR = ?
                  AND t1.FEC_EMISION BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
                  AND t1.COD_ACTIVO = 1
                  AND t1.TIPO = 'E'
                  AND $condComprasModal
            ";
            $paramsKardex = [$empresaId, $fechainicio, $fechafin];

            if (isset($mapaTiposKx[$cuenta])) {
                $ph = implode(',', array_fill(0, count($mapaTiposKx[$cuenta]), '?'));
                $queryKardex .= " AND t1.TIPO_KX IN ($ph)";
                foreach ($mapaTiposKx[$cuenta] as $tkx) {
                    $paramsKardex[] = $tkx;
                }
                if ($cuenta === '261112') {
                    $queryKardex .= " AND (t2.COD_CATEGORIA_FAMILIA IS NULL OR t2.COD_CATEGORIA_FAMILIA <> ?)";
                    $paramsKardex[] = 'FAM0000000000068';
                }
                if ($cuenta === '241111') {
                    $queryKardex .= " AND ISNULL(A.NOM_ALMACEN, '') NOT LIKE '%TRANSITO%'";
                } elseif ($cuenta === '284101') {
                    $queryKardex .= " AND ISNULL(A.NOM_ALMACEN, '') LIKE '%TRANSITO%'";
                }
            } elseif (isset($mapaFamilias[$cuenta])) {
                $ph = implode(',', array_fill(0, count($mapaFamilias[$cuenta]), '?'));
                $queryKardex .= " AND t2.COD_CATEGORIA_FAMILIA IN ($ph)";
                foreach ($mapaFamilias[$cuenta] as $fam) {
                    $paramsKardex[] = $fam;
                }
            }

            $queryKardex .= "
                GROUP BY t1.COD_EMPR, E.NOM_EMPR, t1.COD_CENTRO, C.NOM_CENTRO,
                         $comprobanteExpr, t1.RUC, $proveedorExpr, t1.FEC_EMISION
                ORDER BY t1.FEC_EMISION ASC
            ";
            $kardexCompras = DB::connection('sqlsrv')->select($queryKardex, $paramsKardex);
        }

        // Cuenta 211111: Valor agregado consolidado por transformaciones internas
        if ($cuenta === '211111') {
            $condComprasVa = str_replace('t1.', 'k.', $condComprasModal);
            $ph211         = implode(',', array_fill(0, count($mapaTiposKx['211111']), '?'));
            $paramsVa      = array_merge([$empresaId, $fechainicio, $fechafin], $mapaTiposKx['211111']);
            $vaRow         = DB::connection('sqlsrv')->selectOne("
                SELECT
                    SUM(CASE WHEN k.TIPO = 'E' AND NOT $condComprasVa THEN CAST(k.CAN_PRODUCTO AS FLOAT) * CAST(k.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS ING_INT,
                    SUM(CASE WHEN k.TIPO = 'S' AND NOT (k.OPERACION LIKE '%VENTA%') THEN CAST(k.CAN_PRODUCTO AS FLOAT) * CAST(k.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS SAL_INT,
                    SUM(CASE WHEN k.TIPO = 'E' AND NOT $condComprasVa THEN CAST(k.CAN_PRODUCTO AS FLOAT) ELSE 0 END) AS CANT_ING,
                    SUM(CASE WHEN k.TIPO = 'S' AND NOT (k.OPERACION LIKE '%VENTA%') THEN CAST(k.CAN_PRODUCTO AS FLOAT) ELSE 0 END) AS CANT_SAL
                FROM ALM.REGISTRO_KARDEX (NOLOCK) k
                INNER JOIN ALM.PRODUCTO (NOLOCK) p ON k.COD_PRODUCTO = p.COD_PRODUCTO
                WHERE k.COD_EMPR = ?
                  AND k.FEC_EMISION BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
                  AND k.COD_ACTIVO = 1
                  AND k.TIPO_KX IN ($ph211)
            ", $paramsVa);

            if ($vaRow) {
                $netoSoles = (float) ($vaRow->ING_INT ?? 0) - (float) ($vaRow->SAL_INT ?? 0);
                $netoCant  = (float) ($vaRow->CANT_ING ?? 0) - (float) ($vaRow->CANT_SAL ?? 0);
                if (abs($netoSoles) > 0.001) {
                    $kardexCompras[] = (object) [
                        'COD_EMPR'       => $empresaId,
                        'NOMBRE_EMPRESA' => $nombreEmpresa,
                        'COD_CENTRO'     => '',
                        'NOM_CENTRO'     => 'CONSOLIDADO',
                        'COMPROBANTE'    => 'VALOR AGREGADO PROCESOS',
                        'RUC'            => '20600004027',
                        'PROVEEDOR'      => 'VALOR AGREGADO TRANSFORMACIONES (REPROCESO / MEZCLAS / AÑEJAMIENTO)',
                        'FECHA_EMISION'  => date('d/m/Y', strtotime($fechafin)),
                        'CANTIDAD'       => $netoCant,
                        'TOTAL_SOLES'    => $netoSoles,
                    ];
                }
            }
        }

        // Compras contables agrupadas por comprobante
        $condDocContable = ($cuenta === '211111')
            ? '1=1'
            : "REPLACE(REPLACE(ISNULL(AST.NRO_SERIE, '') + ISNULL(AST.NRO_DOC, ''), '-', ''), '0', '') <> ''";
        $comprobanteField = ($cuenta === '211111')
            ? "ISNULL(NULLIF(ISNULL(AST.NRO_SERIE, '') + '-' + ISNULL(AST.NRO_DOC, ''), '-'), AST.NRO_ASIENTO)"
            : "ISNULL(NULLIF(ISNULL(AST.NRO_SERIE, '') + '-' + ISNULL(AST.NRO_DOC, ''), '-'), AST.COD_ASIENTO)";

        $contableCompras = DB::connection('sqlsrv')->select("
            SELECT
                AST.COD_EMPR,
                MAX(E.NOM_EMPR) AS NOMBRE_EMPRESA,
                $comprobanteField AS COMPROBANTE,
                MAX(COALESCE(EMP_CLI.NRO_DOCUMENTO, AST.COD_EMPR_CLI)) AS RUC,
                MAX(COALESCE(EMP_CLI.NOM_EMPR, AST.TXT_EMPR_CLI)) AS PROVEEDOR,
                MIN(CONVERT(VARCHAR, AST.FEC_ASIENTO, 103)) AS FECHA_EMISION,
                MIN(AST.NRO_ASIENTO) AS NUMERO_ASIENTO,
                MIN(AST.COD_ASIENTO) AS NRO_LIBRO,
                MIN(ASTMOV.TXT_GLOSA) AS GLOSA,
                SUM(ROUND(ASTMOV.CAN_DEBE_MN, 4)) AS DEBE_SOLES
            FROM WEB.asientos (NOLOCK) AS AST
            INNER JOIN WEB.asientomovimientos (NOLOCK) AS ASTMOV ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
            LEFT JOIN STD.EMPRESA (NOLOCK) E ON AST.COD_EMPR = E.COD_EMPR
            LEFT JOIN STD.EMPRESA (NOLOCK) EMP_CLI ON EMP_CLI.COD_EMPR = IIF(ASTMOV.COD_EMPR_CLI_REF IS NULL OR ASTMOV.COD_EMPR_CLI_REF = '', AST.COD_EMPR_CLI, ASTMOV.COD_EMPR_CLI_REF)
            WHERE ASTMOV.TXT_CUENTA_CONTABLE LIKE ?
              AND AST.COD_EMPR = ?
              AND AST.FEC_ASIENTO BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
              AND AST.COD_ESTADO = 1
              AND ASTMOV.COD_ESTADO = 1
              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
              AND AST.COD_CATEGORIA_TIPO_ASIENTO <> 'TAS0000000000000'
              AND AST.TXT_CATEGORIA_TIPO_ASIENTO NOT LIKE '%APERTURA%'
              AND (AST.TXT_CATEGORIA_TIPO_ASIENTO LIKE '%COMPRA%' OR AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004' OR AST.TXT_CATEGORIA_TIPO_ASIENTO LIKE '%DIARIO%' OR ? = '211111')
              AND AST.COD_ASIENTO <> 'ASCBLB0000000252'
              AND $condDocContable
              AND ASTMOV.CAN_DEBE_MN > 0
            GROUP BY AST.COD_EMPR, $comprobanteField
            ORDER BY MIN(AST.FEC_ASIENTO) ASC, COMPROBANTE ASC
        ", [$cuenta . '%', $empresaId, $fechainicio, $fechafin, $cuenta]);

        $normalizarDoc = function (string $doc): string {
            $doc = strtoupper(trim($doc));
            if ($doc === '' || $doc === 'S/N') {
                return 'S/N';
            }
            if (preg_match('/^([A-Z0-9]+)[\s\-\_\/]+([0-9]+)$/', $doc, $m)) {
                $correlativo = ltrim($m[2], '0');
                return $m[1] . '-' . ($correlativo === '' ? '0' : $correlativo);
            }
            if (preg_match('/^([A-Z0-9]{4})(0*)([1-9][0-9]*)$/', $doc, $m)) {
                return $m[1] . '-' . $m[3];
            }
            return (string) preg_replace('/[^A-Z0-9]/', '', $doc);
        };

        $kList       = [];
        $totalKardex = 0.0;
        foreach ($kardexCompras as $k) {
            $kArr    = (array) $k;
            $rawDoc  = (string) ($kArr['COMPROBANTE'] ?? '');
            $subDocs = [];
            foreach (explode(',', $rawDoc) as $p) {
                $n = $normalizarDoc($p);
                if ($n !== '' && $n !== 'S/N') {
                    $subDocs[] = $n;
                }
            }
            $kArr['DOC_NORM']  = $normalizarDoc($rawDoc);
            $kArr['DOCS_NORM'] = array_values(array_unique($subDocs));
            $kArr['MATCHED']   = false;
            $totalKardex      += (float) ($kArr['TOTAL_SOLES'] ?? 0.0);
            $kList[]           = $kArr;
        }

        $cList         = [];
        $totalContable = 0.0;
        foreach ($contableCompras as $c) {
            $cArr   = (array) $c;
            $rawDoc = trim((string) ($cArr['COMPROBANTE'] ?? ''));
            if (str_replace(['-', ' ', '0', '/'], '', $rawDoc) === '') {
                continue;
            }
            $subDocsC = [];
            foreach (explode(',', $rawDoc) as $p) {
                $n = $normalizarDoc($p);
                if ($n !== '' && $n !== 'S/N') {
                    $subDocsC[] = $n;
                }
            }
            $cArr['DOC_NORM']  = $normalizarDoc($rawDoc);
            $cArr['DOCS_NORM'] = array_values(array_unique($subDocsC));
            $cArr['MATCHED']   = false;
            $totalContable    += (float) ($cArr['DEBE_SOLES'] ?? 0.0);
            $cList[]           = $cArr;
        }

        $filas            = [];
        $cantCoinciden    = 0;
        $cantSoloKardex   = 0;
        $cantSoloContable = 0;

        // Conciliación 1-a-1 y 1-a-N
        foreach ($kList as &$kItem) {
            if ($kItem['MATCHED'] || ($kItem['DOC_NORM'] === 'S/N' && empty($kItem['DOCS_NORM']))) {
                continue;
            }

            $matches = [];
            foreach ($cList as &$cItem) {
                if ($cItem['MATCHED']) {
                    continue;
                }
                $matchDoc = ($kItem['DOC_NORM'] !== 'S/N' && $kItem['DOC_NORM'] === $cItem['DOC_NORM'])
                    || (!empty($kItem['DOCS_NORM']) && in_array($cItem['DOC_NORM'], $kItem['DOCS_NORM'], true))
                    || (!empty($cItem['DOCS_NORM']) && in_array($kItem['DOC_NORM'], $cItem['DOCS_NORM'], true))
                    || (!empty($kItem['DOCS_NORM']) && !empty($cItem['DOCS_NORM']) && count(array_intersect($kItem['DOCS_NORM'], $cItem['DOCS_NORM'])) > 0);

                if ($matchDoc) {
                    $cItem['MATCHED'] = true;
                    $matches[]        = $cItem;
                }
            }
            unset($cItem);

            if (!empty($matches)) {
                $kItem['MATCHED'] = true;
                $cantCoinciden++;

                $debeCons   = 0.0;
                $compsCta   = [];
                $asientos   = [];
                $libros     = [];
                $glosas     = [];

                foreach ($matches as $mc) {
                    $debeCons += (float) ($mc['DEBE_SOLES'] ?? 0.0);
                    $cComp     = trim((string) ($mc['COMPROBANTE'] ?? ''));
                    $cAsiento  = trim((string) ($mc['NUMERO_ASIENTO'] ?? ''));
                    $cLibro    = trim((string) ($mc['NRO_LIBRO'] ?? ''));
                    $cGlosa    = trim((string) ($mc['GLOSA'] ?? ''));
                    if ($cComp !== '' && !in_array($cComp, $compsCta, true)) { $compsCta[] = $cComp; }
                    if ($cAsiento !== '' && !in_array($cAsiento, $asientos, true)) { $asientos[] = $cAsiento; }
                    if ($cLibro !== '' && !in_array($cLibro, $libros, true)) { $libros[] = $cLibro; }
                    if ($cGlosa !== '' && !in_array($cGlosa, $glosas, true)) { $glosas[] = $cGlosa; }
                }

                $montoK = (float) ($kItem['TOTAL_SOLES'] ?? 0.0);
                $filas[] = [
                    'nro'              => count($filas) + 1,
                    'estado_key'       => 'coincide',
                    'estado_label'     => 'COINCIDE',
                    'comprobante'      => (string) ($kItem['COMPROBANTE'] ?? ''),
                    'items_agrupados'  => count($matches),
                    'docs_contables'   => implode(', ', $compsCta),
                    'k_centro'         => (string) ($kItem['NOM_CENTRO'] ?? ''),
                    'k_fecha'          => (string) ($kItem['FECHA_EMISION'] ?? ''),
                    'k_ruc'            => trim((string) ($kItem['RUC'] ?? '')),
                    'k_proveedor'      => (string) ($kItem['PROVEEDOR'] ?? ''),
                    'k_total_soles'    => $montoK,
                    'c_asiento'        => implode(', ', $asientos),
                    'c_libro'          => implode(', ', $libros),
                    'c_fecha'          => (string) ($matches[0]['FECHA_EMISION'] ?? ''),
                    'c_ruc'            => trim((string) ($matches[0]['RUC'] ?? '')),
                    'c_proveedor'      => (string) ($matches[0]['PROVEEDOR'] ?? ''),
                    'c_glosa'          => implode(' | ', $glosas),
                    'c_debe_soles'     => $debeCons,
                    'diferencia'       => round($montoK - $debeCons, 4),
                ];
            }
        }
        unset($kItem);

        foreach ($kList as $kItem) {
            if (!$kItem['MATCHED']) {
                $cantSoloKardex++;
                $montoK = (float) ($kItem['TOTAL_SOLES'] ?? 0.0);
                $filas[] = [
                    'nro'             => count($filas) + 1,
                    'estado_key'      => 'solo_kardex',
                    'estado_label'    => 'SOLO KARDEX',
                    'comprobante'     => (string) ($kItem['COMPROBANTE'] ?? ''),
                    'items_agrupados' => 0,
                    'docs_contables'  => '',
                    'k_centro'        => (string) ($kItem['NOM_CENTRO'] ?? ''),
                    'k_fecha'         => (string) ($kItem['FECHA_EMISION'] ?? ''),
                    'k_ruc'           => trim((string) ($kItem['RUC'] ?? '')),
                    'k_proveedor'     => (string) ($kItem['PROVEEDOR'] ?? ''),
                    'k_total_soles'   => $montoK,
                    'c_asiento'       => '',
                    'c_libro'         => '',
                    'c_fecha'         => '',
                    'c_ruc'           => '',
                    'c_proveedor'     => '',
                    'c_glosa'         => '',
                    'c_debe_soles'    => 0.0,
                    'diferencia'      => round($montoK, 4),
                ];
            }
        }

        foreach ($cList as $cItem) {
            if (!$cItem['MATCHED']) {
                $cantSoloContable++;
                $montoC = (float) ($cItem['DEBE_SOLES'] ?? 0.0);
                $filas[] = [
                    'nro'             => count($filas) + 1,
                    'estado_key'      => 'solo_contable',
                    'estado_label'    => 'SOLO CONTABLE',
                    'comprobante'     => (string) ($cItem['COMPROBANTE'] ?? ''),
                    'items_agrupados' => 1,
                    'docs_contables'  => (string) ($cItem['COMPROBANTE'] ?? ''),
                    'k_centro'        => '',
                    'k_fecha'         => '',
                    'k_ruc'           => '',
                    'k_proveedor'     => '',
                    'k_total_soles'   => 0.0,
                    'c_asiento'       => (string) ($cItem['NUMERO_ASIENTO'] ?? ''),
                    'c_libro'         => (string) ($cItem['NRO_LIBRO'] ?? ''),
                    'c_fecha'         => (string) ($cItem['FECHA_EMISION'] ?? ''),
                    'c_ruc'           => trim((string) ($cItem['RUC'] ?? '')),
                    'c_proveedor'     => (string) ($cItem['PROVEEDOR'] ?? ''),
                    'c_glosa'         => (string) ($cItem['GLOSA'] ?? ''),
                    'c_debe_soles'    => $montoC,
                    'diferencia'      => round(-$montoC, 4),
                ];
            }
        }

        return [
            'nro_cuenta'         => $cuenta,
            'nombre_cuenta'      => $nombreCuenta,
            'nombre_empresa'     => $nombreEmpresa,
            'fechainicio'        => $fechainicio,
            'fechafin'           => $fechafin,
            'total_kardex'       => $totalKardex,
            'cant_kardex'        => count($kardexCompras),
            'total_contable'     => $totalContable,
            'cant_contable'      => count($contableCompras),
            'diferencia_total'   => round($totalKardex - $totalContable, 4),
            'cant_coinciden'     => $cantCoinciden,
            'cant_solo_kardex'   => $cantSoloKardex,
            'cant_solo_contable' => $cantSoloContable,
            'filas'              => $filas,
        ];
    }

    /** Modal 2: Detalle de Salidas por Ventas y Consumos. */
    public function iv20_detalle_ventas(string $cuenta, string $fechainicio, string $fechafin, string $empresaId, string $nombreEmpresa): array
    {
        $nombresCuentas = $this->iv20_nombres_cuentas();
        $nombreCuenta   = $nombresCuentas[$cuenta] ?? 'Inventario / Ventas';
        $mapaTiposKx    = $this->iv20_mapa_tipos_kx();
        $mapaFamilias   = $this->iv20_mapa_familias();

        if ($cuenta === '251101') {
            $fecIniYmd    = date('Ymd', strtotime($fechainicio));
            $fecFinYmd    = date('Ymd', strtotime($fechafin));
            $kardexVentas = DB::connection('sqlsrv')->select("
                SELECT
                    t1.COD_EMPR,
                    E.NOM_EMPR AS NOMBRE_EMPRESA,
                    t1.COD_CENTRO,
                    C.NOM_CENTRO,
                    'CONSUMO' AS TIPO_KX,
                    t1.COD_REGISTRO_INVENTARIO,
                    t1.COD_ORDEN AS COD_LOTE,
                    ISNULL(t1.PROCESO, 'CONSUMO') AS OPERACION,
                    ISNULL(NULLIF(t1.COD_ORDEN, ''), 'S/N') AS COMPROBANTE,
                    '-' AS RUC,
                    ISNULL(P.NOM_PRODUCTO, t1.COD_PRODUCTO) AS CLIENTE,
                    CONVERT(VARCHAR, t1.FEC_MOV, 103) AS FECHA_EMISION,
                    SUM(CAST(t1.CANTIDAD_CONSUMIDA AS FLOAT)) AS CANTIDAD,
                    SUM(CAST(t1.CANTIDAD_CONSUMIDA AS FLOAT) * CAST(t1.CAN_COSTO AS FLOAT)) AS TOTAL_SOLES
                FROM dbo.tb_ConsumoMatAux (NOLOCK) t1
                LEFT JOIN STD.EMPRESA (NOLOCK) E ON t1.COD_EMPR = E.COD_EMPR
                LEFT JOIN ALM.CENTRO (NOLOCK) C ON t1.COD_CENTRO = C.COD_CENTRO
                LEFT JOIN ALM.PRODUCTO (NOLOCK) P ON t1.COD_PRODUCTO = P.COD_PRODUCTO
                WHERE t1.COD_EMPR = ?
                  AND t1.FEC_MOV BETWEEN ? AND ?
                GROUP BY t1.COD_EMPR, E.NOM_EMPR, t1.COD_CENTRO, C.NOM_CENTRO,
                         t1.COD_REGISTRO_INVENTARIO, t1.COD_ORDEN, t1.PROCESO,
                         P.NOM_PRODUCTO, t1.COD_PRODUCTO, t1.FEC_MOV
                ORDER BY t1.FEC_MOV ASC
            ", [$empresaId, $fecIniYmd, $fecFinYmd]);
        } else {
            $condVenta = ($cuenta === '211111')
                ? "(t1.OPERACION LIKE '%VENTA%')"
                : ($cuenta === '241111'
                    ? "((t1.NRO_SERIE IS NOT NULL AND LTRIM(RTRIM(t1.NRO_SERIE)) <> '' AND t1.OPERACION NOT LIKE '%TRANSFERENCIA%') OR (t1.OPERACION LIKE '%VENTA%') OR (t1.OPERACION LIKE '%CONSUMO%' AND t1.OPERACION NOT LIKE '%UNIÓN%' AND t1.OPERACION NOT LIKE '%UNION%'))"
                    : "((t1.NRO_SERIE IS NOT NULL AND LTRIM(RTRIM(t1.NRO_SERIE)) <> '') OR (t1.OPERACION LIKE '%VENTA%') OR (t1.OPERACION LIKE '%CONSUMO%' AND t1.OPERACION NOT LIKE '%UNIÓN%' AND t1.OPERACION NOT LIKE '%UNION%'))");

            $queryVentas = "
                SELECT
                    t1.COD_EMPR,
                    E.NOM_EMPR AS NOMBRE_EMPRESA,
                    t1.COD_CENTRO,
                    C.NOM_CENTRO,
                    t1.TIPO_KX,
                    t1.COD_REGISTRO_INVENTARIO,
                    t1.COD_LOTE,
                    t1.OPERACION,
                    ISNULL(NULLIF(LTRIM(RTRIM(t1.NRO_SERIE)), ''), 'S/N') AS COMPROBANTE,
                    ISNULL(NULLIF(LTRIM(RTRIM(t1.RUC)), ''), '-') AS RUC,
                    ISNULL(NULLIF(LTRIM(RTRIM(t1.CLIENTE)), ''), 'CONSUMO INTERNO') AS CLIENTE,
                    CONVERT(VARCHAR, t1.FEC_EMISION, 103) AS FECHA_EMISION,
                    SUM(CASE WHEN t1.TIPO = 'E' THEN -CAST(t1.CAN_PRODUCTO AS FLOAT) ELSE CAST(t1.CAN_PRODUCTO AS FLOAT) END) AS CANTIDAD,
                    SUM(CASE WHEN t1.TIPO = 'E' THEN -CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) END) AS TOTAL_SOLES
                FROM ALM.REGISTRO_KARDEX (NOLOCK) t1
                LEFT JOIN STD.EMPRESA (NOLOCK) E ON t1.COD_EMPR = E.COD_EMPR
                LEFT JOIN ALM.CENTRO (NOLOCK) C ON t1.COD_CENTRO = C.COD_CENTRO
                LEFT JOIN ALM.PRODUCTO (NOLOCK) t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
                WHERE t1.COD_EMPR = ?
                  AND t1.FEC_EMISION BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
                  AND t1.COD_ACTIVO = 1
                  AND t1.TIPO = 'S'
                  AND $condVenta
            ";
            $paramsVentas = [$empresaId, $fechainicio, $fechafin];

            if (isset($mapaTiposKx[$cuenta])) {
                $ph = implode(',', array_fill(0, count($mapaTiposKx[$cuenta]), '?'));
                $queryVentas .= " AND t1.TIPO_KX IN ($ph)";
                foreach ($mapaTiposKx[$cuenta] as $tkx) {
                    $paramsVentas[] = $tkx;
                }
                if ($cuenta === '261112') {
                    $queryVentas .= " AND (t2.COD_CATEGORIA_FAMILIA IS NULL OR t2.COD_CATEGORIA_FAMILIA <> ?)";
                    $paramsVentas[] = 'FAM0000000000068';
                }
            } elseif (isset($mapaFamilias[$cuenta])) {
                $ph = implode(',', array_fill(0, count($mapaFamilias[$cuenta]), '?'));
                $queryVentas .= " AND t2.COD_CATEGORIA_FAMILIA IN ($ph)";
                foreach ($mapaFamilias[$cuenta] as $fam) {
                    $paramsVentas[] = $fam;
                }
            }

            $queryVentas .= "
                GROUP BY t1.COD_EMPR, E.NOM_EMPR, t1.COD_CENTRO, C.NOM_CENTRO,
                         t1.TIPO_KX, t1.COD_REGISTRO_INVENTARIO, t1.COD_LOTE, t1.OPERACION,
                         t1.NRO_SERIE, t1.RUC, t1.CLIENTE, t1.FEC_EMISION
                ORDER BY t1.FEC_EMISION ASC, t1.OPERACION ASC, t1.NRO_SERIE ASC
            ";
            $kardexVentas = DB::connection('sqlsrv')->select($queryVentas, $paramsVentas);
        }

        $filas         = [];
        $totalUnidades = 0.0;
        $totalSoles    = 0.0;

        foreach ($kardexVentas as $idx => $v) {
            $cant  = (float) ($v->CANTIDAD ?? 0.0);
            $soles = (float) ($v->TOTAL_SOLES ?? 0.0);
            $totalUnidades += $cant;
            $totalSoles    += $soles;
            $operacion = (string) ($v->OPERACION ?? '');

            $filas[] = [
                'nro'                => $idx + 1,
                'tipo_kx'            => trim((string) ($v->TIPO_KX ?? '')) ?: '-',
                'cod_reg_inventario' => trim((string) ($v->COD_REGISTRO_INVENTARIO ?? '')) ?: '-',
                'cod_lote'           => trim((string) ($v->COD_LOTE ?? '')) ?: '-',
                'centro'             => (string) ($v->NOM_CENTRO ?? $v->COD_CENTRO ?? '-'),
                'fecha'              => (string) ($v->FECHA_EMISION ?? ''),
                'operacion'          => $operacion,
                'es_consumo'         => str_contains(strtoupper($operacion), 'CONSUMO'),
                'comprobante'        => (string) ($v->COMPROBANTE ?? 'S/N'),
                'ruc'                => (string) ($v->RUC ?? '-'),
                'cliente'            => (string) ($v->CLIENTE ?? '-'),
                'cantidad'           => $cant,
                'total_soles'        => $soles,
            ];
        }

        return [
            'nro_cuenta'        => $cuenta,
            'nombre_cuenta'     => $nombreCuenta,
            'nombre_empresa'    => $nombreEmpresa,
            'fechainicio'       => $fechainicio,
            'fechafin'          => $fechafin,
            'total_unidades'    => $totalUnidades,
            'total_soles'       => $totalSoles,
            'cant_comprobantes' => count($filas),
            'filas'             => $filas,
        ];
    }

    /** Modal 3: Detalle de Ingresos Internos (incluye Tránsito para cuenta 284101). */
    public function iv20_detalle_ingresos_internos(string $cuenta, string $fechainicio, string $fechafin, string $empresaId, string $nombreEmpresa): array
    {
        $nombresCuentas = $this->iv20_nombres_cuentas();
        $nombreCuenta   = $nombresCuentas[$cuenta] ?? 'Inventario / Ingresos Internos';
        $mapaTiposKx    = $this->iv20_mapa_tipos_kx();
        $mapaFamilias   = $this->iv20_mapa_familias();

        $queryInternos = "
            SELECT
                t1.COD_EMPR,
                E.NOM_EMPR AS NOMBRE_EMPRESA,
                t1.COD_CENTRO,
                C.NOM_CENTRO,
                t1.TIPO_KX,
                t1.COD_REGISTRO_INVENTARIO,
                t1.COD_LOTE,
                t1.OPERACION,
                ISNULL(NULLIF(t1.NRO_SERIE, ''), 'S/N') AS COMPROBANTE,
                ISNULL(t1.CLIENTE, 'INTERNO') AS CLIENTE_ORIGEN,
                CONVERT(VARCHAR, t1.FEC_EMISION, 103) AS FECHA_EMISION,
                SUM(CASE WHEN t1.TIPO = 'E' THEN -CAST(t1.CAN_PRODUCTO AS FLOAT) ELSE CAST(t1.CAN_PRODUCTO AS FLOAT) END) AS CANTIDAD,
                SUM(CASE WHEN t1.TIPO = 'E' THEN -CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) END) AS TOTAL_SOLES
            FROM ALM.REGISTRO_KARDEX (NOLOCK) t1
            LEFT JOIN STD.EMPRESA (NOLOCK) E ON t1.COD_EMPR = E.COD_EMPR
            LEFT JOIN ALM.CENTRO (NOLOCK) C ON t1.COD_CENTRO = C.COD_CENTRO
            LEFT JOIN ALM.PRODUCTO (NOLOCK) t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
            WHERE t1.COD_EMPR = ?
              AND t1.FEC_EMISION BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
              AND t1.COD_ACTIVO = 1
              AND t1.TIPO = 'E'
              AND NOT ((t1.OPERACION LIKE '%COMPRA%' OR t1.OPERACION = 'FACTURA')
                       AND t1.NRO_SERIE IS NOT NULL AND LTRIM(RTRIM(t1.NRO_SERIE)) <> '')
              " . ($cuenta === '211111' ? " AND LTRIM(RTRIM(t1.OPERACION)) <> 'PILADO' AND t1.OPERACION NOT LIKE '%NOTA%' " : '') . "
        ";
        $params = [$empresaId, $fechainicio, $fechafin];

        if (isset($mapaTiposKx[$cuenta])) {
            $ph = implode(',', array_fill(0, count($mapaTiposKx[$cuenta]), '?'));
            $queryInternos .= " AND t1.TIPO_KX IN ($ph)";
            foreach ($mapaTiposKx[$cuenta] as $tkx) {
                $params[] = $tkx;
            }
            if ($cuenta === '261112') {
                $queryInternos .= " AND (t2.COD_CATEGORIA_FAMILIA IS NULL OR t2.COD_CATEGORIA_FAMILIA <> ?)";
                $params[] = 'FAM0000000000068';
            }
        } elseif (isset($mapaFamilias[$cuenta])) {
            $ph = implode(',', array_fill(0, count($mapaFamilias[$cuenta]), '?'));
            $queryInternos .= " AND t2.COD_CATEGORIA_FAMILIA IN ($ph)";
            foreach ($mapaFamilias[$cuenta] as $fam) {
                $params[] = $fam;
            }
        }

        $queryInternos .= "
            GROUP BY t1.COD_EMPR, E.NOM_EMPR, t1.COD_CENTRO, C.NOM_CENTRO,
                     t1.TIPO_KX, t1.COD_REGISTRO_INVENTARIO, t1.COD_LOTE,
                     t1.OPERACION, ISNULL(NULLIF(t1.NRO_SERIE, ''), 'S/N'), ISNULL(t1.CLIENTE, 'INTERNO'), t1.FEC_EMISION
            ORDER BY t1.FEC_EMISION ASC, t1.OPERACION ASC
        ";

        $rows          = DB::connection('sqlsrv')->select($queryInternos, $params);
        $filas         = [];
        $totalUnidades = 0.0;
        $totalSoles    = 0.0;

        foreach ($rows as $row) {
            $cant  = (float) ($row->CANTIDAD ?? 0.0);
            $soles = (float) ($row->TOTAL_SOLES ?? 0.0);
            $totalUnidades += $cant;
            $totalSoles    += $soles;

            $filas[] = [
                'nro'                => count($filas) + 1,
                'kardex'             => trim((string) ($row->TIPO_KX ?? '')) ?: '-',
                'cod_reg_inventario' => trim((string) ($row->COD_REGISTRO_INVENTARIO ?? '')) ?: '-',
                'cod_lote'           => trim((string) ($row->COD_LOTE ?? '')) ?: '-',
                'tipo_origen'        => 'KARDEX',
                'centro'             => (string) ($row->NOM_CENTRO ?? $row->COD_CENTRO ?? '-'),
                'fecha'              => (string) ($row->FECHA_EMISION ?? ''),
                'operacion'          => (string) ($row->OPERACION ?? ''),
                'documento'          => (string) ($row->COMPROBANTE ?? 'S/N'),
                'detalle'            => (string) ($row->CLIENTE_ORIGEN ?? 'INTERNO'),
                'cantidad'           => $cant,
                'total_soles'        => $soles,
            ];
        }

        if ($cuenta === '284101') {
            $transito = $this->iv20_listar_ordenes_transito($fechafin, $empresaId, 'FAM0000000000046');
            foreach ($transito as $t) {
                $cant  = (float) ($t['CAN_PRODUCTO'] ?? 0.0);
                $soles = (float) ($t['COSTO_TOTAL'] ?? 0.0);
                $totalUnidades += $cant;
                $totalSoles    += $soles;

                $fec  = !empty($t['FEC_ORDEN']) ? date('d/m/Y', strtotime((string) $t['FEC_ORDEN'])) : '-';
                $guia = !empty($t['TXT_GRR']) ? trim(rtrim((string) $t['TXT_GRR'], ',')) : (string) ($t['COD_ORDEN'] ?? '-');
                $det  = !empty($t['NOM_PRODUCTO']) ? (string) $t['NOM_PRODUCTO'] : 'Tránsito Cáscara';
                $ruta = ($t['ORIGEN'] ?? '') . ' -> ' . ($t['DESTINO'] ?? '');

                $filas[] = [
                    'nro'                => count($filas) + 1,
                    'kardex'             => 'TRANSITO',
                    'cod_reg_inventario' => (string) ($t['COD_ORDEN'] ?? '-'),
                    'cod_lote'           => '-',
                    'tipo_origen'        => 'TRANSITO',
                    'centro'             => $ruta,
                    'fecha'              => $fec,
                    'operacion'          => 'TRANSITO - ORDEN',
                    'documento'          => $guia,
                    'detalle'            => $det,
                    'cantidad'           => $cant,
                    'total_soles'        => $soles,
                ];
            }
        }

        return [
            'nro_cuenta'     => $cuenta,
            'nombre_cuenta'  => $nombreCuenta,
            'nombre_empresa' => $nombreEmpresa,
            'fechainicio'    => $fechainicio,
            'fechafin'       => $fechafin,
            'total_unidades' => $totalUnidades,
            'total_soles'    => $totalSoles,
            'cant_registros' => count($filas),
            'filas'          => $filas,
        ];
    }

    /** Modal 4: Detalle de Salidas Internas por cuenta. */
    public function iv20_detalle_salidas_internas(string $cuenta, string $fechainicio, string $fechafin, string $empresaId, string $nombreEmpresa): array
    {
        $nombresCuentas = $this->iv20_nombres_cuentas();
        $nombreCuenta   = $nombresCuentas[$cuenta] ?? 'Inventario / Salidas Internas';
        $mapaTiposKx    = $this->iv20_mapa_tipos_kx();
        $mapaFamilias   = $this->iv20_mapa_familias();

        $condExclVenta = ($cuenta === '211111')
            ? "NOT (t1.OPERACION LIKE '%VENTA%')"
            : ($cuenta === '241111'
                ? "NOT ((t1.NRO_SERIE IS NOT NULL AND LTRIM(RTRIM(t1.NRO_SERIE)) <> '' AND t1.OPERACION NOT LIKE '%TRANSFERENCIA%') OR (t1.OPERACION LIKE '%VENTA%') OR (t1.OPERACION LIKE '%CONSUMO%' AND t1.OPERACION NOT LIKE '%UNIÓN%' AND t1.OPERACION NOT LIKE '%UNION%'))"
                : "NOT ((t1.NRO_SERIE IS NOT NULL AND LTRIM(RTRIM(t1.NRO_SERIE)) <> '') OR (t1.OPERACION LIKE '%VENTA%') OR (t1.OPERACION LIKE '%CONSUMO%' AND t1.OPERACION NOT LIKE '%UNIÓN%' AND t1.OPERACION NOT LIKE '%UNION%'))");

        $queryInternas = "
            SELECT
                t1.COD_EMPR,
                E.NOM_EMPR AS NOMBRE_EMPRESA,
                t1.COD_CENTRO,
                C.NOM_CENTRO,
                t1.TIPO_KX,
                t1.COD_REGISTRO_INVENTARIO,
                t1.COD_LOTE,
                t1.OPERACION,
                ISNULL(NULLIF(t1.NRO_SERIE, ''), 'S/N') AS COMPROBANTE,
                ISNULL(t1.CLIENTE, 'INTERNO') AS CLIENTE_DESTINO,
                CONVERT(VARCHAR, t1.FEC_EMISION, 103) AS FECHA_EMISION,
                SUM(CASE WHEN t1.TIPO = 'E' THEN -CAST(t1.CAN_PRODUCTO AS FLOAT) ELSE CAST(t1.CAN_PRODUCTO AS FLOAT) END) AS CANTIDAD,
                SUM(CASE WHEN t1.TIPO = 'E' THEN -CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) END) AS TOTAL_SOLES
            FROM ALM.REGISTRO_KARDEX (NOLOCK) t1
            LEFT JOIN STD.EMPRESA (NOLOCK) E ON t1.COD_EMPR = E.COD_EMPR
            LEFT JOIN ALM.CENTRO (NOLOCK) C ON t1.COD_CENTRO = C.COD_CENTRO
            LEFT JOIN ALM.PRODUCTO (NOLOCK) t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
            WHERE t1.COD_EMPR = ?
              AND t1.FEC_EMISION BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
              AND t1.COD_ACTIVO = 1
              AND t1.TIPO = 'S'
              AND $condExclVenta
        ";
        $params = [$empresaId, $fechainicio, $fechafin];

        if (isset($mapaTiposKx[$cuenta])) {
            $ph = implode(',', array_fill(0, count($mapaTiposKx[$cuenta]), '?'));
            $queryInternas .= " AND t1.TIPO_KX IN ($ph)";
            foreach ($mapaTiposKx[$cuenta] as $tkx) {
                $params[] = $tkx;
            }
            if ($cuenta === '261112') {
                $queryInternas .= " AND (t2.COD_CATEGORIA_FAMILIA IS NULL OR t2.COD_CATEGORIA_FAMILIA <> ?)";
                $params[] = 'FAM0000000000068';
            }
        } elseif (isset($mapaFamilias[$cuenta])) {
            $ph = implode(',', array_fill(0, count($mapaFamilias[$cuenta]), '?'));
            $queryInternas .= " AND t2.COD_CATEGORIA_FAMILIA IN ($ph)";
            foreach ($mapaFamilias[$cuenta] as $fam) {
                $params[] = $fam;
            }
        }

        $queryInternas .= "
            GROUP BY t1.COD_EMPR, E.NOM_EMPR, t1.COD_CENTRO, C.NOM_CENTRO,
                     t1.TIPO_KX, t1.COD_REGISTRO_INVENTARIO, t1.COD_LOTE,
                     t1.OPERACION, ISNULL(NULLIF(t1.NRO_SERIE, ''), 'S/N'), ISNULL(t1.CLIENTE, 'INTERNO'), t1.FEC_EMISION
            ORDER BY t1.FEC_EMISION ASC, t1.OPERACION ASC
        ";

        $rows          = DB::connection('sqlsrv')->select($queryInternas, $params);
        $filas         = [];
        $totalUnidades = 0.0;
        $totalSoles    = 0.0;

        foreach ($rows as $idx => $row) {
            $cant  = (float) ($row->CANTIDAD ?? 0.0);
            $soles = (float) ($row->TOTAL_SOLES ?? 0.0);
            $totalUnidades += $cant;
            $totalSoles    += $soles;

            $filas[] = [
                'nro'                => $idx + 1,
                'kardex'             => trim((string) ($row->TIPO_KX ?? '')) ?: '-',
                'cod_reg_inventario' => trim((string) ($row->COD_REGISTRO_INVENTARIO ?? '')) ?: '-',
                'cod_lote'           => trim((string) ($row->COD_LOTE ?? '')) ?: '-',
                'centro'             => (string) ($row->NOM_CENTRO ?? $row->COD_CENTRO ?? '-'),
                'fecha'              => (string) ($row->FECHA_EMISION ?? ''),
                'operacion'          => (string) ($row->OPERACION ?? ''),
                'documento'          => (string) ($row->COMPROBANTE ?? 'S/N'),
                'detalle'            => (string) ($row->CLIENTE_DESTINO ?? 'INTERNO'),
                'cantidad'           => $cant,
                'total_soles'        => $soles,
            ];
        }

        return [
            'nro_cuenta'     => $cuenta,
            'nombre_cuenta'  => $nombreCuenta,
            'nombre_empresa' => $nombreEmpresa,
            'fechainicio'    => $fechainicio,
            'fechafin'       => $fechafin,
            'total_unidades' => $totalUnidades,
            'total_soles'    => $totalSoles,
            'cant_registros' => count($filas),
            'filas'          => $filas,
        ];
    }

    /** Modal 5: Detalle de Salidas Contables (Haber: Kx vs Otros). */
    public function iv20_detalle_salidas_contables(
        string $cuenta,
        string $tipoSalida,
        string $fechainicio,
        string $fechafin,
        string $empresaId,
        string $nombreEmpresa
    ): array {
        $nombresCuentas = $this->iv20_nombres_cuentas();
        $nombreCuenta   = $nombresCuentas[$cuenta] ?? 'Inventario / Salidas Contables';

        $filtroTipo = '';
        $tituloTipo = 'Detalle de Salidas Contables (Haber)';
        if ($tipoSalida === 'kx') {
            $filtroTipo = " AND (AST.COD_ASIENTO LIKE 'ASCBIV%'
                                  OR AST.TXT_TIPO_REFERENCIA = 'OPERACION'
                                  OR AST.TXT_GLOSA LIKE '%ASIENTO INVENTARIO%'
                                  OR AST.COD_USUARIO_CREA_AUD = 'AUTOMATICO') ";
            $tituloTipo = 'Detalle de Salidas Contables por Kardex (Salida Kx)';
        } elseif ($tipoSalida === 'otros') {
            $filtroTipo = " AND NOT (AST.COD_ASIENTO LIKE 'ASCBIV%'
                                      OR AST.TXT_TIPO_REFERENCIA = 'OPERACION'
                                      OR AST.TXT_GLOSA LIKE '%ASIENTO INVENTARIO%'
                                      OR AST.COD_USUARIO_CREA_AUD = 'AUTOMATICO') ";
            $tituloTipo = 'Detalle de Otras Salidas Contables (Salida Otros)';
        }

        $rows = DB::connection('sqlsrv')->select("
            SELECT
                AST.COD_ASIENTO,
                AST.NRO_ASIENTO,
                AST.FEC_ASIENTO,
                CONVERT(VARCHAR, AST.FEC_ASIENTO, 103) AS FECHA,
                ISNULL(AST.TXT_CATEGORIA_TIPO_ASIENTO, 'DIARIO') AS TIPO_ASIENTO,
                ISNULL(NULLIF(LTRIM(RTRIM(AST.NRO_SERIE)), '') + '-' + LTRIM(RTRIM(AST.NRO_DOC)), 'S/N') AS COMPROBANTE,
                ISNULL(NULLIF(LTRIM(RTRIM(AST.TXT_GLOSA)), ''), ISNULL(ASTMOV.TXT_GLOSA, '-')) AS GLOSA,
                ASTMOV.TXT_CUENTA_CONTABLE,
                CAST(ASTMOV.CAN_HABER_MN AS FLOAT) AS HABER,
                CASE WHEN AST.COD_ASIENTO LIKE 'ASCBIV%'
                       OR AST.TXT_TIPO_REFERENCIA = 'OPERACION'
                       OR AST.TXT_GLOSA LIKE '%ASIENTO INVENTARIO%'
                       OR AST.COD_USUARIO_CREA_AUD = 'AUTOMATICO'
                     THEN 1 ELSE 0 END AS ES_KARDEX
            FROM WEB.asientos (NOLOCK) AST
            INNER JOIN WEB.asientomovimientos (NOLOCK) ASTMOV ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
            WHERE AST.COD_EMPR = ?
              AND AST.FEC_ASIENTO BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
              AND AST.COD_ESTADO = 1
              AND ASTMOV.COD_ESTADO = 1
              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
              AND ASTMOV.TXT_CUENTA_CONTABLE LIKE ?
              AND ASTMOV.CAN_HABER_MN > 0
              $filtroTipo
            ORDER BY AST.FEC_ASIENTO ASC, AST.COD_ASIENTO ASC
        ", [$empresaId, $fechainicio, $fechafin, $cuenta . '%']);

        $filas      = [];
        $totalHaber = 0.0;

        foreach ($rows as $idx => $row) {
            $haber = (float) ($row->HABER ?? 0.0);
            $totalHaber += $haber;
            $esKardex = ((int) ($row->ES_KARDEX ?? 0)) === 1;

            $filas[] = [
                'nro'          => $idx + 1,
                'fecha'        => (string) ($row->FECHA ?? ''),
                'cod_asiento'  => (string) ($row->COD_ASIENTO ?? ''),
                'nro_asiento'  => (string) ($row->NRO_ASIENTO ?? ''),
                'es_kardex'    => $esKardex,
                'origen'       => $esKardex ? 'KARDEX' : 'OTROS',
                'tipo_asiento' => (string) ($row->TIPO_ASIENTO ?? 'DIARIO'),
                'comprobante'  => (string) ($row->COMPROBANTE ?? 'S/N'),
                'glosa'        => (string) ($row->GLOSA ?? '-'),
                'haber'        => $haber,
            ];
        }

        return [
            'nro_cuenta'     => $cuenta,
            'nombre_cuenta'  => $nombreCuenta,
            'nombre_empresa' => $nombreEmpresa,
            'fechainicio'    => $fechainicio,
            'fechafin'       => $fechafin,
            'tipo_salida'    => $tipoSalida,
            'titulo_tipo'    => $tituloTipo,
            'total_haber'    => $totalHaber,
            'cant_registros' => count($filas),
            'filas'          => $filas,
        ];
    }
}
