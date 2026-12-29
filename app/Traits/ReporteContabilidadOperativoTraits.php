<?php

namespace App\Traits;

use App\Models\Periodo;
use Illuminate\Support\Facades\DB;
use PDO;

trait ReporteContabilidadOperativoTraits
{
    public function rco_combo_reporte(): array
    {
        return [
            '0' => 'VALIDACION DE COMPRAS',
            '1' => 'VALIDACION DE RxH',
            '2' => 'VALIDACIÓN REV. IGV',
            '3' => 'VALIDACIÓN DE VENTAS',
            '4' => 'VALIDACIÓN BC VS ASIENTOS',
            '5' => 'VALIDACIONES CONSOLIDADAS - EGyP',
        ];
    }

    public function rco_combo_periodo($anio, string $empresaId, string $titulo = 'Seleccione periodo'): array
    {
        $array = Periodo::where('COD_ESTADO', '=', 1)
            ->where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresaId)
            ->orderBy('COD_MES', 'DESC')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->toArray();

        return ['' => $titulo] + $array;
    }

    public function rco_obtener_datos(string $periodoIni, string $periodoFin, string $reporteId): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; SET ARITHABORT ON; EXEC [WEB].[REPORTES_CONTABILIDAD_ASIENTOS_OPERATIVO]
                @COD_PERIODO = ?,
                @COD_PERIODO_FIN = ?,
                @IND_REPORTE = ?'
        );
        $stmt->bindParam(1, $periodoIni, PDO::PARAM_STR);
        $stmt->bindParam(2, $periodoFin, PDO::PARAM_STR);
        $stmt->bindParam(3, $reporteId, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        if ($reporteId === '0' && !empty($rows)) {
            $rows = $this->rco_agregar_usuario_aprobacion($rows);
        }

        return $rows;
    }

    private function rco_agregar_usuario_aprobacion(array $lista): array
    {
        if (empty($lista)) {
            return $lista;
        }

        $userMap = [];

        foreach (DB::table('users')->get(['id', 'name', 'nombre']) as $u) {
            $full = trim((string) ($u->nombre ?: $u->name));
            if (!empty($u->name)) {
                $userMap[trim((string) $u->name)] = $full;
            }
            if (!empty($u->id)) {
                $userMap[trim((string) $u->id)] = $full;
            }
        }

        foreach (DB::table('SGD.USUARIO')->get(['COD_USUARIO', 'NOM_USUARIO', 'NOM_TRABAJADOR']) as $u) {
            $full = trim((string) ($u->NOM_TRABAJADOR ?: $u->NOM_USUARIO));
            if (!empty($u->COD_USUARIO) && !isset($userMap[trim((string) $u->COD_USUARIO)])) {
                $userMap[trim((string) $u->COD_USUARIO)] = $full;
            }
            if (!empty($u->NOM_USUARIO) && !isset($userMap[trim((string) $u->NOM_USUARIO)])) {
                $userMap[trim((string) $u->NOM_USUARIO)] = $full;
            }
        }

        $codAsientos = [];
        foreach ($lista as $item) {
            if (empty($item['COD_USUARIO_CREA_AUD']) && !empty($item['COD_ASIENTO'])) {
                $codAsientos[] = trim((string) $item['COD_ASIENTO']);
            }
        }

        $asientosUserCodes = [];
        if (!empty($codAsientos)) {
            $codAsientos = array_values(array_unique($codAsientos));
            foreach (array_chunk($codAsientos, 1000) as $chunk) {
                $raw = DB::table(DB::raw('[WEB].[asientos] WITH (NOLOCK)'))
                    ->whereIn('COD_ASIENTO', $chunk)
                    ->pluck('COD_USUARIO_CREA_AUD', 'COD_ASIENTO')
                    ->toArray();

                foreach ($raw as $codAsiento => $codUsuario) {
                    $asientosUserCodes[trim((string) $codAsiento)] = trim((string) $codUsuario);
                }
            }
        }

        foreach ($lista as &$item) {
            $asientoId = !empty($item['COD_ASIENTO']) ? trim((string) $item['COD_ASIENTO']) : null;
            $rawCode = !empty($item['COD_USUARIO_CREA_AUD'])
                ? $item['COD_USUARIO_CREA_AUD']
                : ($asientosUserCodes[$asientoId] ?? null);
            $userCode = !empty($rawCode) ? trim((string) $rawCode) : '';

            $item['USUARIO_APROBACION'] = $userMap[$userCode] ?? $userCode;
        }
        unset($item);

        return $lista;
    }

    private function rco_series_invalidas(): array
    {
        return [
            'BAJA ANT', 'RECLASIF', 'EXTORNO', 'AJUSTE', 'G', 'P', 'REGULARI',
            'REV IGV', 'REV FT F', 'ACTIVAC', 'ITF BBVA', 'ITF BCP', 'CARTA 06',
            'CARTA 11', 'CARTA 12', '10.2025', '10.2026',
        ];
    }

    private function rco_paleta_pastel(): array
    {
        return [
            'FFD1D1', 'FFE0B2', 'FFF9C4', 'C8E6C9', 'B2EBF2', 'BBDEFB',
            'C5CAE9', 'D1C4E9', 'F8BBD0', 'E0F2F1', 'E8EAF6', 'FFECB3',
            'F0F4C3', 'DCEDC8', 'E0F7FA', 'FFEBEE',
        ];
    }

    /**
     * Calcula los grupos repetidos (por documento válido o por COD_ASIENTO) y asigna color pastel único.
     */
    private function rco_calcular_duplicados_compras(array $lista): array
    {
        $invalidSeries = $this->rco_series_invalidas();
        $pastelColors = $this->rco_paleta_pastel();

        $asientoCounts = [];
        $docCounts = [];

        foreach ($lista as $item) {
            $ast = trim((string) ($item['COD_ASIENTO'] ?? ''));
            if ($ast !== '') {
                $asientoCounts[$ast] = ($asientoCounts[$ast] ?? 0) + 1;
            }
            $serie = trim((string) ($item['SERIE'] ?? ''));
            $corr = trim((string) ($item['CORRELATIVO'] ?? ''));
            $ruc = trim((string) ($item['RUC_PROVEEDOR'] ?? ''));
            if ($serie !== '' && $corr !== '' && $corr !== '00000000' && $ruc !== '' && !in_array(strtoupper($serie), $invalidSeries, true)) {
                $docKey = $serie . '-' . $corr . '-' . $ruc;
                $docCounts[$docKey] = ($docCounts[$docKey] ?? 0) + 1;
            }
        }

        $colorMap = [];
        $colorIdx = 0;

        foreach ($lista as $item) {
            $groupKey = $this->rco_group_key($item, $invalidSeries, $docCounts, $asientoCounts);
            if ($groupKey !== '' && !isset($colorMap[$groupKey])) {
                $colorMap[$groupKey] = $pastelColors[$colorIdx % count($pastelColors)];
                $colorIdx++;
            }
        }

        return [
            'invalid_series' => $invalidSeries,
            'asiento_counts' => $asientoCounts,
            'doc_counts'     => $docCounts,
            'color_map'      => $colorMap,
        ];
    }

    private function rco_group_key(array $item, array $invalidSeries, array $docCounts, array $asientoCounts): string
    {
        $ast = trim((string) ($item['COD_ASIENTO'] ?? ''));
        $serie = trim((string) ($item['SERIE'] ?? ''));
        $corr = trim((string) ($item['CORRELATIVO'] ?? ''));
        $ruc = trim((string) ($item['RUC_PROVEEDOR'] ?? ''));
        $docKey = ($serie !== '' && $corr !== '' && $corr !== '00000000' && $ruc !== '' && !in_array(strtoupper($serie), $invalidSeries, true))
            ? ($serie . '-' . $corr . '-' . $ruc)
            : '';

        if ($docKey !== '' && ($docCounts[$docKey] ?? 0) > 1) {
            return 'DOC:' . $docKey;
        }
        if ($ast !== '' && ($asientoCounts[$ast] ?? 0) > 1) {
            return 'AST:' . $ast;
        }
        return '';
    }

    /**
     * Transforma los resultados del SP al esquema exacto de cada vista web de meta.
     */
    public function rco_preparar_datos_web(string $reporteId, array $lista): array
    {
        if (empty($lista)) {
            return [];
        }

        if ($reporteId === '0') {
            $dup = $this->rco_calcular_duplicados_compras($lista);
            $out = [];

            foreach ($lista as $item) {
                $groupKey = $this->rco_group_key($item, $dup['invalid_series'], $dup['doc_counts'], $dup['asiento_counts']);
                $isRep = $groupKey !== '' && isset($dup['color_map'][$groupKey]);
                $rowBg = $isRep ? ('#' . $dup['color_map'][$groupKey]) : '';

                $nroCuenta = $item['NRO_CUENTA_CONTABLE']
                    ?? (!empty($item['CTA_60']) ? $item['CTA_60']
                        : (!empty($item['CTA_61_69']) ? $item['CTA_61_69']
                            : (!empty($item['CTA_18']) ? $item['CTA_18']
                                : (!empty($item['CTA_33']) ? $item['CTA_33']
                                    : (!empty($item['CTA_2']) ? $item['CTA_2']
                                        : (!empty($item['CTA_4']) ? $item['CTA_4'] : ''))))));

                $nomCuenta = $item['NOMBRE_CUENTA_CONTABLE']
                    ?? (!empty($item['CTA_60']) ? ($item['NOM_CTA_60'] ?? '')
                        : (!empty($item['CTA_61_69']) ? ($item['NOM_CTA_61_69'] ?? '')
                            : (!empty($item['CTA_18']) ? ($item['NOM_CTA_18'] ?? '')
                                : (!empty($item['CTA_33']) ? ($item['NOM_CTA_33'] ?? '')
                                    : (!empty($item['CTA_2']) ? ($item['NOM_CTA_2'] ?? '')
                                        : (!empty($item['CTA_4']) ? ($item['NOM_CTA_4'] ?? '') : ''))))));

                $debe = (float) ($item['DEBE']
                    ?? (!empty($item['CTA_60']) ? ($item['DEBE_60'] ?? 0)
                        : (!empty($item['CTA_61_69']) ? ($item['DEBE_61_69'] ?? 0)
                            : (!empty($item['CTA_18']) ? ($item['DEBE_18'] ?? 0)
                                : (!empty($item['CTA_33']) ? ($item['DEBE_33'] ?? 0)
                                    : (!empty($item['CTA_2']) ? ($item['DEBE_2'] ?? 0)
                                        : (!empty($item['CTA_4']) ? ($item['DEBE_4'] ?? 0) : 0)))))));

                $haber = (float) ($item['HABER']
                    ?? (!empty($item['CTA_60']) ? ($item['HABER_60'] ?? 0)
                        : (!empty($item['CTA_61_69']) ? ($item['HABER_61_69'] ?? 0)
                            : (!empty($item['CTA_18']) ? ($item['HABER_18'] ?? 0)
                                : (!empty($item['CTA_33']) ? ($item['HABER_33'] ?? 0)
                                    : (!empty($item['CTA_2']) ? ($item['HABER_2'] ?? 0)
                                        : (!empty($item['CTA_4']) ? ($item['HABER_4'] ?? 0) : 0)))))));

                $b18 = (float) ($item['B18'] ?? $item['BASE_IMPONIBLE_18'] ?? 0);
                $b10 = (float) ($item['B10'] ?? $item['BASE_IMPONIBLE_10'] ?? 0);
                $bina = (float) ($item['BINA'] ?? $item['BASE_INAFECTA'] ?? 0);
                $bexo = (float) ($item['BEXO'] ?? $item['BASE_EXONERADA'] ?? 0);
                $igv = (float) ($item['IGV'] ?? $item['TOTAL_IGV'] ?? 0);
                $totalDoc = (float) ($item['TOTAL'] ?? ($b18 + $b10 + $bina + $bexo + $igv));
                $baseImp = (float) ($item['BASE_IMPONIBLE'] ?? (($b18 + $b10 + $bina + $bexo) != 0 ? ($b18 + $b10 + $bina + $bexo) : $totalDoc));

                $ctaDest01 = $item['CTA_DEST_01'] ?? ($item['CTA_9'] ?? '');
                $nomDest01 = $item['NOM_CTA_DEST_01'] ?? ($item['NOM_CTA_9'] ?? '');
                $debeDest01 = (float) ($item['DEBE_DEST_01'] ?? ($item['DEBE_9'] ?? 0));
                $haberDest01 = (float) ($item['HABER_DEST_01'] ?? ($item['HABER_9'] ?? 0));

                $distDest02 = (float) ($item['DIST_DEST_02'] ?? 0);
                $ctaDest02 = $item['CTA_DEST_02'] ?? '';
                $nomDest02 = $item['NOM_CTA_DEST_02'] ?? '';
                $debeDest02 = (float) ($item['DEBE_DEST_02'] ?? 0);
                $haberDest02 = (float) ($item['HABER_DEST_02'] ?? 0);

                $ctaContra = $item['CTA_DEST_HABER'] ?? ($item['CTA_7'] ?? '');
                $nomContra = $item['NOM_CTA_DEST_HABER'] ?? ($item['NOM_CTA_7'] ?? '');
                $debeContra = (float) ($item['DEBE_DEST_HABER'] ?? ($item['DEBE_7'] ?? 0));
                $haberContra = (float) ($item['HABER_DEST_HABER'] ?? ($item['HABER_7'] ?? 0));

                $valDebe = (float) ($item['VALIDACION_DEBE'] ?? ($baseImp - (($debeDest01 + $haberDest01) + ($debeDest02 + $haberDest02))));
                $valHaber = (float) ($item['VALIDACION_HABER'] ?? ((($debeDest01 + $haberDest01) + ($debeDest02 + $haberDest02)) - ($debeContra + $haberContra)));

                $out[] = [
                    'PERIODO'                => $item['PERIODO'] ?? '',
                    'FECHA_EMISION'          => $item['FECHA_EMISION'] ?? '',
                    'TABLA_10'               => $item['TABLA_10'] ?? '',
                    'SERIE'                  => $item['SERIE'] ?? '',
                    'CORRELATIVO'            => $item['CORRELATIVO'] ?? '',
                    'RUC_PROVEEDOR'          => $item['RUC_PROVEEDOR'] ?? '',
                    'PROVEEDOR'              => $item['PROVEEDOR'] ?? '',
                    'DESCRIPCION'            => $item['DESCRIPCION'] ?? $item['OPERACION'] ?? '',
                    'B18'                    => $b18,
                    'B10'                    => $b10,
                    'BINA'                   => $bina,
                    'BEXO'                   => $bexo,
                    'IGV'                    => $igv,
                    'TOTAL'                  => $totalDoc,
                    'NRO_CUENTA_CONTABLE'    => $nroCuenta,
                    'NOMBRE_CUENTA_CONTABLE' => $nomCuenta,
                    'DEBE'                   => $debe,
                    'HABER'                  => $haber,
                    'DIST_DEST_01'           => (float) ($item['DIST_DEST_01'] ?? 0),
                    'CTA_DEST_01'            => $ctaDest01,
                    'NOM_CTA_DEST_01'        => $nomDest01,
                    'DEBE_DEST_01'           => $debeDest01,
                    'HABER_DEST_01'          => $haberDest01,
                    'DIST_DEST_02'           => $distDest02,
                    'CTA_DEST_02'            => $ctaDest02,
                    'NOM_CTA_DEST_02'        => $nomDest02,
                    'DEBE_DEST_02'           => $debeDest02,
                    'HABER_DEST_02'          => $haberDest02,
                    'CTA_DEST_HABER'         => $ctaContra,
                    'NOM_CTA_DEST_HABER'     => $nomContra,
                    'DEBE_DEST_HABER'        => $debeContra,
                    'HABER_DEST_HABER'       => $haberContra,
                    'VALIDACION_DEBE'        => $valDebe,
                    'VALIDACION_HABER'       => $valHaber,
                    'IND_REPARABLE'          => $item['IND_REPARABLE'] ?? '',
                    'IND_REV_REPARABLE'      => $item['IND_REV_REPARABLE'] ?? '',
                    'USUARIO_APROBACION'     => $item['USUARIO_APROBACION'] ?? '',
                    '_is_repetido'           => $isRep,
                    '_row_bg'                => $rowBg,
                ];
            }

            return $out;
        }

        if ($reporteId === '4') {
            $out = [];
            foreach ($lista as $item) {
                $orden = (float) ($item['ORDEN_PR'] ?? 0);
                $primerDecimal = ((int) floor($orden * 10)) % 10;
                $esResumen = ($primerDecimal === 2 || $primerDecimal === 3);

                $out[] = [
                    'COD_CUENTA'           => $esResumen ? '' : ($item['COD_CUENTA'] ?? ''),
                    'NOM_CUENTA'           => $item['NOM_CUENTA'] ?? '',
                    'SUMAS_DEBE_RESULTADO' => (float) ($item['SUMAS_DEBE_RESULTADO'] ?? 0),
                    'SUMAS_HABER_RESULTADO'=> (float) ($item['SUMAS_HABER_RESULTADO'] ?? 0),
                    'COD_CUENTA_BALANCE'   => $esResumen ? '' : ($item['COD_CUENTA_BALANCE'] ?? ''),
                    'NOM_CUENTA_BALANCE'   => $item['NOM_CUENTA_BALANCE'] ?? '',
                    'SUMAS_DEBE_BALANCE'   => (float) ($item['SUMAS_DEBE_BALANCE'] ?? 0),
                    'SUMAS_HABER_BALANCE'  => (float) ($item['SUMAS_HABER_BALANCE'] ?? 0),
                    '_es_resumen'          => $esResumen,
                ];
            }
            return $out;
        }

        // Reportes 1, 2, 3, 5: normalizar columnas numéricas a float
        $numKeys = [
            'BASE_IMPONIBLE', 'BASE_IMPONIBLE_IVAP', 'BASE_INAFECTA_EXONERADA',
            'TOTAL_IGV', 'TOTAL_IVAP', 'TOTAL',
            'DEBE', 'HABER', 'DIST_DEST_01', 'DEBE_DEST_01', 'HABER_DEST_01',
            'DIST_DEST_02', 'DEBE_DEST_02', 'HABER_DEST_02',
            'DEBE_DEST_HABER', 'HABER_DEST_HABER', 'VALIDACION_DEBE', 'VALIDACION_HABER',
            'DEBE_REV', 'HABER_REV', 'VALIDACION',
            'SUMA_ASIENTOS', 'SUMA_BALANCE', 'SUMA_ESTADO',
        ];

        foreach ($lista as &$item) {
            foreach ($numKeys as $k) {
                if (array_key_exists($k, $item)) {
                    $item[$k] = (float) ($item[$k] ?? 0);
                }
            }
        }
        unset($item);

        return $lista;
    }

    public function rco_titulo_reporte(string $reporteId, string $empresa, ?Periodo $periodoIni, ?Periodo $periodoFin): string
    {
        $rango = '';
        if ($periodoIni && $periodoFin) {
            $rango = str_pad((string) $periodoIni->COD_MES, 2, '0', STR_PAD_LEFT) . $periodoIni->COD_ANIO
                . ' - '
                . str_pad((string) $periodoFin->COD_MES, 2, '0', STR_PAD_LEFT) . $periodoFin->COD_ANIO;
        }

        return match ($reporteId) {
            '0' => $empresa . ' - VALIDACIONES DE COMPRAS VERSUS ASIENTOS CONTABLES Y DESTINOS DEL PERIODO ' . $rango,
            '1' => $empresa . ' - VALIDACIONES DE RECIBOS POR HONORARIOS VERSUS ASIENTOS CONTABLES Y DESTINOS DEL PERIODO ' . $rango,
            '2' => $empresa . ' - VALIDACIONES DE REVERSIONES DEL IGV VERSUS ASIENTOS CONTABLES DEL PERIODO ' . $rango,
            '3' => $empresa . ' - VALIDACIONES DE VENTAS VERSUS ASIENTOS CONTABLES DEL PERIODO ' . $rango,
            '4' => $empresa . ' - VALIDACIONES DE OPERACIONES DEL EGyP VERSUS BALANCE DE COMPROBACIÓN DEL PERIODO ' . $rango,
            '5' => $empresa . ' - VALIDACIONES CONSOLIDADAS CON EL ESTADOS DE GANANCIAS Y PERDIDAS ' . $rango,
            default => $empresa . ' - REPORTE CONTABILIDAD OPERATIVO ' . $rango,
        };
    }

    /**
     * Genera el archivo .xlsx exacto de meta para cualquiera de los 6 reportes (streaming ZipArchive).
     */
    public function rco_escribir_xlsx(string $reporteId, array $lista, string $path, string $sheetName, string $titulo): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        if (file_exists($path)) {
            unlink($path);
        }

        $colLetter = static function (int $idx): string {
            $letter = '';
            $n = $idx + 1;
            while ($n > 0) {
                $mod = ($n - 1) % 26;
                $letter = chr(65 + $mod) . $letter;
                $n = intdiv($n - 1, 26);
            }
            return $letter;
        };

        $toExcelDate = static function ($val): ?int {
            $s = trim((string) $val);
            if ($s === '') {
                return null;
            }
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $s, $m)) {
                return (int) (25569 + (gmmktime(0, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1]) / 86400));
            }
            if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})/', $s, $m)) {
                return (int) (25569 + (gmmktime(0, 0, 0, (int) $m[2], (int) $m[1], (int) $m[3]) / 86400));
            }
            $ts = strtotime($s);
            if ($ts !== false) {
                return (int) (25569 + (gmmktime(0, 0, 0, (int) date('m', $ts), (int) date('d', $ts), (int) date('Y', $ts)) / 86400));
            }
            return null;
        };

        $xmlEsc = static fn ($s): string => htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $safeSheet = preg_replace('/[\\\\\\/?*\\[\\]:]/', '', substr($sheetName, 0, 31)) ?: 'Operativo';
        $pastelColors = $this->rco_paleta_pastel();

        // Estilos:
        // 0: normal texto (Calibri 9, borde fino)
        // 1: encabezado azul marino (#1D3A6D, blanco negrita centrado, borde fino)
        // 2: normal número (#,##0.00 derecha, borde fino)
        // 3: normal fecha (yyyy-mm-dd derecha, borde fino)
        // 4: pie totales gris (#E0E0E0, negrita centrado, borde fino)
        // 5: pie totales gris número (#E0E0E0, negrita #,##0.00 derecha, borde fino)
        // 6: fila resumen azul Balance (#6DA1FC, negro negrita centrado, borde fino)
        // 7: fila resumen azul Balance número (#6DA1FC, negro negrita #,##0.00 derecha, borde fino)
        // 8..(8 + 16*3 - 1): para cada color pastel i (0..15):
        //    base = 8 + i*3 → +0 texto, +1 número (#,##0.00), +2 fecha (yyyy-mm-dd)
        $fillsXml = '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1D3A6D"/></patternFill></fill>' // fillId 2
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE0E0E0"/></patternFill></fill>' // fillId 3
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF6DA1FC"/></patternFill></fill>'; // fillId 4

        foreach ($pastelColors as $hex) {
            $fillsXml .= '<fill><patternFill patternType="solid"><fgColor rgb="FF' . $hex . '"/></patternFill></fill>';
        }
        $fillCount = 5 + count($pastelColors);

        $dataBorder = $reporteId === '0' ? '0' : '1';
        $dataApplyBorder = $reporteId === '0' ? '' : ' applyBorder="1"';

        $cellXfsXml = ''
            // 0: texto normal
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="' . $dataBorder . '" xfId="0" applyFont="1"' . $dataApplyBorder . '/>'
            // 1: header azul
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 2: número normal
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="' . $dataBorder . '" xfId="0" applyFont="1"' . $dataApplyBorder . ' applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 3: fecha normal
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="' . $dataBorder . '" xfId="0" applyFont="1"' . $dataApplyBorder . ' applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 4: footer texto
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 5: footer número
            . '<xf numFmtId="164" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 6: resumen azul texto
            . '<xf numFmtId="0" fontId="2" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 7: resumen azul número
            . '<xf numFmtId="164" fontId="2" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>';

        $pastelStyleMap = [];
        foreach ($pastelColors as $idx => $hex) {
            $fillId = 5 + $idx;
            $baseStyle = 8 + ($idx * 3);
            $pastelStyleMap[$hex] = $baseStyle;
            $cellXfsXml .= '<xf numFmtId="0" fontId="0" fillId="' . $fillId . '" borderId="' . $dataBorder . '" xfId="0" applyFont="1" applyFill="1"' . $dataApplyBorder . '/>';
            $cellXfsXml .= '<xf numFmtId="164" fontId="0" fillId="' . $fillId . '" borderId="' . $dataBorder . '" xfId="0" applyFont="1" applyFill="1"' . $dataApplyBorder . ' applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>';
            $cellXfsXml .= '<xf numFmtId="165" fontId="0" fillId="' . $fillId . '" borderId="' . $dataBorder . '" xfId="0" applyFont="1" applyFill="1"' . $dataApplyBorder . ' applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>';
        }
        $xfCount = 8 + (count($pastelColors) * 3);

        $sheetXmlPath = $path . '.sheet.xml';
        $fh = fopen($sheetXmlPath, 'w');
        $merges = [];

        $ySplit = $reporteId === '0' ? 1 : 3;
        fwrite($fh, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . $ySplit . '" topLeftCell="A' . ($ySplit + 1) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetData>');

        $writeCell = static function (int $ci, int $rowNum, $val, string $type, int $style) use ($colLetter, $xmlEsc, $toExcelDate): string {
            $ref = $colLetter($ci) . $rowNum;
            if ($type === 'd') {
                $serial = $toExcelDate($val);
                if ($serial !== null) {
                    return '<c r="' . $ref . '" s="' . $style . '"><v>' . $serial . '</v></c>';
                }
                $s = trim((string) $val);
                return $s === '' ? '<c r="' . $ref . '" s="' . $style . '"/>'
                    : '<c r="' . $ref . '" t="inlineStr" s="' . $style . '"><is><t>' . $xmlEsc($s) . '</t></is></c>';
            }
            if ($type === 'n') {
                if ($val === '' || $val === null) {
                    return '<c r="' . $ref . '" s="' . $style . '"/>';
                }
                return '<c r="' . $ref . '" s="' . $style . '"><v>' . (float) $val . '</v></c>';
            }
            $s = (string) $val;
            if ($s === '') {
                return '<c r="' . $ref . '" s="' . $style . '"/>';
            }
            return '<c r="' . $ref . '" t="inlineStr" s="' . $style . '"><is><t>' . $xmlEsc($s) . '</t></is></c>';
        };

        $writeHeaderRow = static function (int $rowNum, array $titles, int $ht = 22) use ($fh, $colLetter, $xmlEsc): void {
            $xml = '<row r="' . $rowNum . '" ht="' . $ht . '" customHeight="1">';
            foreach ($titles as $ci => $t) {
                $ref = $colLetter($ci) . $rowNum;
                $xml .= '<c r="' . $ref . '" t="inlineStr" s="1"><is><t>' . $xmlEsc($t) . '</t></is></c>';
            }
            $xml .= '</row>';
            fwrite($fh, $xml);
        };

        $writeMergedBanner = static function (int $rowNum, array $groups, int $totalCols, int $ht = 22) use ($fh, $colLetter, $xmlEsc, &$merges): void {
            $xml = '<row r="' . $rowNum . '" ht="' . $ht . '" customHeight="1">';
            $ci = 0;
            foreach ($groups as [$label, $span]) {
                $startRef = $colLetter($ci) . $rowNum;
                $endRef = $colLetter($ci + $span - 1) . $rowNum;
                if ($span > 1) {
                    $merges[] = $startRef . ':' . $endRef;
                }
                $xml .= '<c r="' . $startRef . '" t="inlineStr" s="1"><is><t>' . $xmlEsc($label) . '</t></is></c>';
                for ($k = 1; $k < $span; $k++) {
                    $xml .= '<c r="' . $colLetter($ci + $k) . $rowNum . '" s="1"/>';
                }
                $ci += $span;
            }
            while ($ci < $totalCols) {
                $xml .= '<c r="' . $colLetter($ci) . $rowNum . '" s="1"/>';
                $ci++;
            }
            $xml .= '</row>';
            fwrite($fh, $xml);
        };

        if ($reporteId === '0') {
            $dup = $this->rco_calcular_duplicados_compras($lista);
            $headers = [
                'Periodo', 'Nro CUO', 'Nro Asiento', 'Operación', 'Fecha De Emisión',
                'Tipo Doc. Tabla 10 Sunat', 'Serie', 'Correlativo', 'Ruc Proveedor', 'Proveedor',
                'Base Imponible (18%)', 'Retención Imp. Rta 4ta', 'Base Imponible (10%)',
                'Base Inafecta', 'Base Exonerada', 'Igv', 'Total',
                'Cuenta Contable- 18', 'Descripcion', 'Debe', 'Haber',
                'Cuenta Contable- 33', 'Descripcion', 'Debe', 'Haber',
                'Cuenta Contable- Elem 60', 'Descripcion', 'Debe', 'Haber',
                'Cuenta Contable- 62 -67', 'Descripcion', 'Debe', 'Haber',
                'Cuenta Contable- Elem 2', 'Descripcion', 'Debe', 'Haber',
                'Cuenta Contable- elem 4', 'Descripcion', 'Debe', 'Haber',
                'Cuenta Contable- Elem. 40', 'Descripcion', 'Debe', 'Haber',
                'Cuenta Contable', 'Descripcion', 'Debe', 'Haber',
                'Cuenta Contable', 'Descripcion', 'Debe', 'Haber',
                'Cuenta Contable', 'Descripcion', 'Debe', 'Haber',
                'Usuario Aprobación',
            ];
            $writeHeaderRow(1, $headers, 24);

            $rowNum = 2;
            foreach ($lista as $item) {
                $g = $this->rco_group_key($item, $dup['invalid_series'], $dup['doc_counts'], $dup['asiento_counts']);
                $isRep = $g !== '' && isset($dup['color_map'][$g]);
                $baseStyle = $isRep ? ($pastelStyleMap[$dup['color_map'][$g]] ?? 0) : 0;
                $sTxt = $isRep ? $baseStyle : 0;
                $sNum = $isRep ? ($baseStyle + 1) : 2;
                $sDat = $isRep ? ($baseStyle + 2) : 3;

                $cuoStr = ($item['COD_ASIENTO'] ?? '') . ($isRep ? ' (Repetido)' : '');
                $cells = [
                    [$item['PERIODO'] ?? '', 's'],
                    [$cuoStr, 's'],
                    [$item['CUO'] ?? '', 's'],
                    [$item['OPERACION'] ?? '', 's'],
                    [$item['FECHA_EMISION'] ?? '', 'd'],
                    [$item['TABLA_10'] ?? '', 's'],
                    [$item['SERIE'] ?? '', 's'],
                    [$item['CORRELATIVO'] ?? '', 's'],
                    [$item['RUC_PROVEEDOR'] ?? '', 's'],
                    [$item['PROVEEDOR'] ?? '', 's'],
                    [($item['B18'] ?? 0) != 0 ? (string) $item['B18'] : '', 's'],
                    ['', 's'],
                    [($item['B10'] ?? 0) != 0 ? (string) $item['B10'] : '', 's'],
                    [($item['BINA'] ?? 0) != 0 ? (string) $item['BINA'] : '', 's'],
                    [($item['BEXO'] ?? 0) != 0 ? (string) $item['BEXO'] : '', 's'],
                    [($item['IGV'] ?? 0) != 0 ? (string) $item['IGV'] : '', 's'],
                    [($item['TOTAL'] ?? 0) != 0 ? (string) $item['TOTAL'] : '', 's'],
                    [$item['CTA_18'] ?? '', 's'], [$item['NOM_CTA_18'] ?? '', 's'], [(string) ($item['DEBE_18'] ?? 0), 's'], [(string) ($item['HABER_18'] ?? 0), 's'],
                    [$item['CTA_33'] ?? '', 's'], [$item['NOM_CTA_33'] ?? '', 's'], [(string) ($item['DEBE_33'] ?? 0), 's'], [(string) ($item['HABER_33'] ?? 0), 's'],
                    [$item['CTA_60'] ?? '', 's'], [$item['NOM_CTA_60'] ?? '', 's'], [(string) ($item['DEBE_60'] ?? 0), 's'], [(string) ($item['HABER_60'] ?? 0), 's'],
                    [$item['CTA_61_69'] ?? '', 's'], [$item['NOM_CTA_61_69'] ?? '', 's'], [(string) ($item['DEBE_61_69'] ?? 0), 's'], [(string) ($item['HABER_61_69'] ?? 0), 's'],
                    [$item['CTA_2'] ?? '', 's'], [$item['NOM_CTA_2'] ?? '', 's'], [(string) ($item['DEBE_2'] ?? 0), 's'], [(string) ($item['HABER_2'] ?? 0), 's'],
                    [$item['CTA_4'] ?? '', 's'], [$item['NOM_CTA_4'] ?? '', 's'], [(string) ($item['DEBE_4'] ?? 0), 's'], [(string) ($item['HABER_4'] ?? 0), 's'],
                    [$item['CTA_40'] ?? '', 's'], [$item['NOM_CTA_40'] ?? '', 's'], [(string) ($item['DEBE_40'] ?? 0), 's'], [(string) ($item['HABER_40'] ?? 0), 's'],
                    [$item['CTA_42_43'] ?? '', 's'], [$item['NOM_CTA_42_43'] ?? '', 's'], [(string) ($item['DEBE_42_43'] ?? 0), 's'], [(string) ($item['HABER_42_43'] ?? 0), 's'],
                    [$item['CTA_9'] ?? '', 's'], [$item['NOM_CTA_9'] ?? '', 's'], [(string) ($item['DEBE_9'] ?? 0), 's'], [(string) ($item['HABER_9'] ?? 0), 's'],
                    [$item['CTA_7'] ?? '', 's'], [$item['NOM_CTA_7'] ?? '', 's'], [(string) ($item['DEBE_7'] ?? 0), 's'], [(string) ($item['HABER_7'] ?? 0), 's'],
                    [$item['USUARIO_APROBACION'] ?? '', 's'],
                ];

                $xml = '<row r="' . $rowNum . '">';
                foreach ($cells as $ci => [$val, $type]) {
                    $st = $type === 'n' ? $sNum : ($type === 'd' ? $sDat : $sTxt);
                    $xml .= $writeCell($ci, $rowNum, $val, $type, $st);
                }
                $xml .= '</row>';
                fwrite($fh, $xml);
                $rowNum++;
            }
        } elseif ($reporteId === '1') {
            $writeMergedBanner(1, [[$titulo, 29]], 29, 24);
            $writeMergedBanner(2, [
                ['OPERACIONES DE COMPRA', 9],
                ['DETALLE COMPRA', 4],
                ['DESTINO 01', 5],
                ['DESTINO 02', 5],
                ['CONTRA CUENTA', 4],
                ['VALIDACIÓN', 2],
            ], 29);
            $writeHeaderRow(3, [
                'PERIODO', 'FECHA DE EMISIÓN', 'TIPO DOC. TABLA 10 SUNAT', 'SERIE', 'CORRELATIVO',
                'RUC PROVEEDOR', 'PROVEEDOR', 'DESCRIPCIÓN', 'BASE IMPONIBLE',
                'NRO. CUENTA CONTABLE', 'NOMBRE', 'DEBE', 'HABER',
                '% DISTRIBUCIÓN DESTINO 01', 'CUENTA DE DESTINO 01', 'NOMBRE', 'DEBE', 'HABER',
                '% DISTRIBUCIÓN DESTINO 02', 'CUENTA DE DESTINO 02', 'NOMBRE', 'DEBE', 'HABER',
                'CUENTA CONTRA CUENTA', 'NOMBRE', 'DEBE', 'HABER',
                'VALIDACIÓN DESTINO', 'VALIDACIÓN CONTRA CUENTA',
            ]);

            $tot = ['d' => 0.0, 'h' => 0.0, 'd1' => 0.0, 'h1' => 0.0, 'd2' => 0.0, 'h2' => 0.0, 'dh' => 0.0, 'hh' => 0.0];
            $rowNum = 4;
            foreach ($lista as $item) {
                $cells = [
                    [$item['PERIODO'] ?? '', 's'], [$item['FECHA_EMISION'] ?? '', 'd'],
                    [$item['TABLA_10'] ?? '', 's'], [$item['SERIE'] ?? '', 's'], [$item['CORRELATIVO'] ?? '', 's'],
                    [$item['RUC_PROVEEDOR'] ?? '', 's'], [$item['PROVEEDOR'] ?? '', 's'], [$item['DESCRIPCION'] ?? '', 's'],
                    [$item['BASE_IMPONIBLE'] ?? 0, 'n'],
                    [$item['NRO_CUENTA_CONTABLE'] ?? '', 's'], [$item['NOMBRE_CUENTA_CONTABLE'] ?? '', 's'],
                    [$item['DEBE'] ?? 0, 'n'], [$item['HABER'] ?? 0, 'n'],
                    [$item['DIST_DEST_01'] ?? 0, 'n'], [$item['CTA_DEST_01'] ?? '', 's'], [$item['NOM_CTA_DEST_01'] ?? '', 's'],
                    [$item['DEBE_DEST_01'] ?? 0, 'n'], [$item['HABER_DEST_01'] ?? 0, 'n'],
                    [$item['DIST_DEST_02'] ?? 0, 'n'], [$item['CTA_DEST_02'] ?? '', 's'], [$item['NOM_CTA_DEST_02'] ?? '', 's'],
                    [$item['DEBE_DEST_02'] ?? 0, 'n'], [$item['HABER_DEST_02'] ?? 0, 'n'],
                    [$item['CTA_DEST_HABER'] ?? '', 's'], [$item['NOM_CTA_DEST_HABER'] ?? '', 's'],
                    [$item['DEBE_DEST_HABER'] ?? 0, 'n'], [$item['HABER_DEST_HABER'] ?? 0, 'n'],
                    [$item['VALIDACION_DEBE'] ?? 0, 'n'], [$item['VALIDACION_HABER'] ?? 0, 'n'],
                ];
                $tot['d'] += (float) ($item['DEBE'] ?? 0);
                $tot['h'] += (float) ($item['HABER'] ?? 0);
                $tot['d1'] += (float) ($item['DEBE_DEST_01'] ?? 0);
                $tot['h1'] += (float) ($item['HABER_DEST_01'] ?? 0);
                $tot['d2'] += (float) ($item['DEBE_DEST_02'] ?? 0);
                $tot['h2'] += (float) ($item['HABER_DEST_02'] ?? 0);
                $tot['dh'] += (float) ($item['DEBE_DEST_HABER'] ?? 0);
                $tot['hh'] += (float) ($item['HABER_DEST_HABER'] ?? 0);

                $xml = '<row r="' . $rowNum . '">';
                foreach ($cells as $ci => [$val, $type]) {
                    $xml .= $writeCell($ci, $rowNum, $val, $type, $type === 'n' ? 2 : ($type === 'd' ? 3 : 0));
                }
                $xml .= '</row>';
                fwrite($fh, $xml);
                $rowNum++;
            }

            $merges[] = 'A' . $rowNum . ':K' . $rowNum;
            $xml = '<row r="' . $rowNum . '">';
            $xml .= $writeCell(0, $rowNum, 'TOTALES', 's', 4);
            for ($c = 1; $c <= 10; $c++) {
                $xml .= '<c r="' . $colLetter($c) . $rowNum . '" s="4"/>';
            }
            $xml .= $writeCell(11, $rowNum, $tot['d'], 'n', 5);
            $xml .= $writeCell(12, $rowNum, $tot['h'], 'n', 5);
            for ($c = 13; $c <= 15; $c++) {
                $xml .= '<c r="' . $colLetter($c) . $rowNum . '" s="4"/>';
            }
            $xml .= $writeCell(16, $rowNum, $tot['d1'], 'n', 5);
            $xml .= $writeCell(17, $rowNum, $tot['h1'], 'n', 5);
            for ($c = 18; $c <= 20; $c++) {
                $xml .= '<c r="' . $colLetter($c) . $rowNum . '" s="4"/>';
            }
            $xml .= $writeCell(21, $rowNum, $tot['d2'], 'n', 5);
            $xml .= $writeCell(22, $rowNum, $tot['h2'], 'n', 5);
            for ($c = 23; $c <= 24; $c++) {
                $xml .= '<c r="' . $colLetter($c) . $rowNum . '" s="4"/>';
            }
            $xml .= $writeCell(25, $rowNum, $tot['dh'], 'n', 5);
            $xml .= $writeCell(26, $rowNum, $tot['hh'], 'n', 5);
            $xml .= '<c r="' . $colLetter(27) . $rowNum . '" s="4"/>';
            $xml .= '<c r="' . $colLetter(28) . $rowNum . '" s="4"/>';
            $xml .= '</row>';
            fwrite($fh, $xml);
        } elseif ($reporteId === '2') {
            $writeMergedBanner(1, [[$titulo, 20]], 20, 24);
            $writeMergedBanner(2, [
                ['OPERACIONES DE COMPRA', 11],
                ['DETALLE COMPRA', 4],
                ['REVERSIÓN DEL IGV', 4],
                ['VALIDACIÓN', 1],
            ], 20);
            $writeHeaderRow(3, [
                'PERIODO', 'FECHA EMISIÓN', 'CÓDIGO SUNAT', 'SERIE', 'CORRELATIVO',
                'RUC PROVEEDOR', 'PROVEEDOR', 'DESCRIPCIÓN', 'BASE IMPONIBLE', 'TOTAL IGV', 'TOTAL',
                'CUENTA CONTABLE', 'NOMBRE CUENTA', 'DEBE', 'HABER',
                'CUENTA CONTABLE', 'NOMBRE CUENTA', 'DEBE', 'HABER', 'REVERSION',
            ]);

            $totD = 0.0;
            $totH = 0.0;
            $rowNum = 4;
            foreach ($lista as $item) {
                $cells = [
                    [$item['PERIODO'] ?? '', 's'], [$item['FECHA_EMISION'] ?? '', 'd'],
                    [$item['TABLA_10'] ?? '', 's'], [$item['SERIE'] ?? '', 's'], [$item['CORRELATIVO'] ?? '', 's'],
                    [$item['RUC_PROVEEDOR'] ?? '', 's'], [$item['PROVEEDOR'] ?? '', 's'], [$item['DESCRIPCION'] ?? '', 's'],
                    [$item['BASE_IMPONIBLE'] ?? 0, 'n'], [$item['TOTAL_IGV'] ?? 0, 'n'], [$item['TOTAL'] ?? 0, 'n'],
                    [$item['NRO_CUENTA_CONTABLE'] ?? '', 's'], [$item['NOMBRE_CUENTA_CONTABLE'] ?? '', 's'],
                    [$item['DEBE'] ?? 0, 'n'], [$item['HABER'] ?? 0, 'n'],
                    [$item['NRO_CUENTA_CONTABLE_REV'] ?? '', 's'], [$item['NOMBRE_CUENTA_CONTABLE_REV'] ?? '', 's'],
                    [$item['DEBE_REV'] ?? 0, 'n'], [$item['HABER_REV'] ?? 0, 'n'],
                    [$item['VALIDACION'] ?? 0, 'n'],
                ];
                $totD += (float) ($item['DEBE'] ?? 0);
                $totH += (float) ($item['HABER'] ?? 0);

                $xml = '<row r="' . $rowNum . '">';
                foreach ($cells as $ci => [$val, $type]) {
                    $xml .= $writeCell($ci, $rowNum, $val, $type, $type === 'n' ? 2 : ($type === 'd' ? 3 : 0));
                }
                $xml .= '</row>';
                fwrite($fh, $xml);
                $rowNum++;
            }

            $merges[] = 'A' . $rowNum . ':M' . $rowNum;
            $xml = '<row r="' . $rowNum . '">';
            $xml .= $writeCell(0, $rowNum, 'TOTALES', 's', 4);
            for ($c = 1; $c <= 12; $c++) {
                $xml .= '<c r="' . $colLetter($c) . $rowNum . '" s="4"/>';
            }
            $xml .= $writeCell(13, $rowNum, $totD, 'n', 5);
            $xml .= $writeCell(14, $rowNum, $totH, 'n', 5);
            for ($c = 15; $c <= 19; $c++) {
                $xml .= '<c r="' . $colLetter($c) . $rowNum . '" s="4"/>';
            }
            $xml .= '</row>';
            fwrite($fh, $xml);
        } elseif ($reporteId === '3') {
            $writeMergedBanner(1, [[$titulo, 19]], 19, 24);
            $writeMergedBanner(2, [
                ['OPERACIONES DE VENTA', 14],
                ['DETALLE VENTA', 4],
                ['VALIDACIÓN', 1],
            ], 19);
            $writeHeaderRow(3, [
                'PERIODO', 'FECHA EMISIÓN', 'CÓDIGO SUNAT', 'SERIE', 'CORRELATIVO',
                'RUC PROVEEDOR', 'PROVEEDOR', 'DESCRIPCIÓN',
                'BASE IMPONIBLE IGV', 'BASE IMPONIBLE IVAP', 'BASE IMPONIBLE INAFECTA / EXONERADA',
                'TOTAL IGV', 'TOTAL IVAP', 'TOTAL',
                'CUENTA CONTABLE', 'NOMBRE CUENTA', 'DEBE', 'HABER', 'VENTA',
            ]);

            $totD = 0.0;
            $totH = 0.0;
            $rowNum = 4;
            foreach ($lista as $item) {
                $cells = [
                    [$item['PERIODO'] ?? '', 's'], [$item['FECHA_EMISION'] ?? '', 'd'],
                    [$item['TABLA_10'] ?? '', 's'], [$item['SERIE'] ?? '', 's'], [$item['CORRELATIVO'] ?? '', 's'],
                    [$item['RUC_PROVEEDOR'] ?? '', 's'], [$item['PROVEEDOR'] ?? '', 's'], [$item['DESCRIPCION'] ?? '', 's'],
                    [$item['BASE_IMPONIBLE'] ?? 0, 'n'], [$item['BASE_IMPONIBLE_IVAP'] ?? 0, 'n'],
                    [$item['BASE_INAFECTA_EXONERADA'] ?? 0, 'n'], [$item['TOTAL_IGV'] ?? 0, 'n'],
                    [$item['TOTAL_IVAP'] ?? 0, 'n'], [$item['TOTAL'] ?? 0, 'n'],
                    [$item['NRO_CUENTA_CONTABLE'] ?? '', 's'], [$item['NOMBRE_CUENTA_CONTABLE'] ?? '', 's'],
                    [$item['DEBE'] ?? 0, 'n'], [$item['HABER'] ?? 0, 'n'],
                    [$item['VALIDACION'] ?? 0, 'n'],
                ];
                $totD += (float) ($item['DEBE'] ?? 0);
                $totH += (float) ($item['HABER'] ?? 0);

                $xml = '<row r="' . $rowNum . '">';
                foreach ($cells as $ci => [$val, $type]) {
                    $xml .= $writeCell($ci, $rowNum, $val, $type, $type === 'n' ? 2 : ($type === 'd' ? 3 : 0));
                }
                $xml .= '</row>';
                fwrite($fh, $xml);
                $rowNum++;
            }

            $merges[] = 'A' . $rowNum . ':P' . $rowNum;
            $xml = '<row r="' . $rowNum . '">';
            $xml .= $writeCell(0, $rowNum, 'TOTALES', 's', 4);
            for ($c = 1; $c <= 15; $c++) {
                $xml .= '<c r="' . $colLetter($c) . $rowNum . '" s="4"/>';
            }
            $xml .= $writeCell(16, $rowNum, $totD, 'n', 5);
            $xml .= $writeCell(17, $rowNum, $totH, 'n', 5);
            $xml .= '<c r="' . $colLetter(18) . $rowNum . '" s="4"/>';
            $xml .= '</row>';
            fwrite($fh, $xml);
        } elseif ($reporteId === '4') {
            $writeMergedBanner(1, [[$titulo, 8]], 8, 24);
            $writeMergedBanner(2, [
                ['ASIENTOS CONTABLES', 4],
                ['BALANCE DE COMPROBACIÓN', 4],
            ], 8);
            $writeHeaderRow(3, [
                'CUENTA CONTABLE', 'NOMBRE', 'DEBE', 'HABER',
                'CUENTA CONTABLE', 'NOMBRE', 'DEBE', 'HABER',
            ]);

            $rowNum = 4;
            foreach ($lista as $item) {
                $orden = (float) ($item['ORDEN_PR'] ?? 0);
                $primerDecimal = ((int) floor($orden * 10)) % 10;
                $esResumen = ($primerDecimal === 2 || $primerDecimal === 3);

                $xml = '<row r="' . $rowNum . '">';
                if ($esResumen) {
                    $merges[] = 'A' . $rowNum . ':B' . $rowNum;
                    $merges[] = 'E' . $rowNum . ':F' . $rowNum;
                    $xml .= $writeCell(0, $rowNum, $item['NOM_CUENTA'] ?? '', 's', 6);
                    $xml .= '<c r="B' . $rowNum . '" s="6"/>';
                    $xml .= $writeCell(2, $rowNum, $item['SUMAS_DEBE_RESULTADO'] ?? 0, 'n', 7);
                    $xml .= $writeCell(3, $rowNum, $item['SUMAS_HABER_RESULTADO'] ?? 0, 'n', 7);
                    $xml .= $writeCell(4, $rowNum, $item['NOM_CUENTA_BALANCE'] ?? '', 's', 6);
                    $xml .= '<c r="F' . $rowNum . '" s="6"/>';
                    $xml .= $writeCell(6, $rowNum, $item['SUMAS_DEBE_BALANCE'] ?? 0, 'n', 7);
                    $xml .= $writeCell(7, $rowNum, $item['SUMAS_HABER_BALANCE'] ?? 0, 'n', 7);
                } else {
                    $xml .= $writeCell(0, $rowNum, $item['COD_CUENTA'] ?? '', 's', 0);
                    $xml .= $writeCell(1, $rowNum, $item['NOM_CUENTA'] ?? '', 's', 0);
                    $xml .= $writeCell(2, $rowNum, $item['SUMAS_DEBE_RESULTADO'] ?? 0, 'n', 2);
                    $xml .= $writeCell(3, $rowNum, $item['SUMAS_HABER_RESULTADO'] ?? 0, 'n', 2);
                    $xml .= $writeCell(4, $rowNum, $item['COD_CUENTA_BALANCE'] ?? '', 's', 0);
                    $xml .= $writeCell(5, $rowNum, $item['NOM_CUENTA_BALANCE'] ?? '', 's', 0);
                    $xml .= $writeCell(6, $rowNum, $item['SUMAS_DEBE_BALANCE'] ?? 0, 'n', 2);
                    $xml .= $writeCell(7, $rowNum, $item['SUMAS_HABER_BALANCE'] ?? 0, 'n', 2);
                }
                $xml .= '</row>';
                fwrite($fh, $xml);
                $rowNum++;
            }
        } elseif ($reporteId === '5') {
            $writeMergedBanner(1, [[$titulo, 5]], 5, 24);
            $writeMergedBanner(2, [['VALIDACIONES DE IMPORTES CONSOLIDADOS', 5]], 5);
            $writeHeaderRow(3, [
                'CUENTA CONTABLE', 'NOMBRE', 'ASIENTOS CONTABLES', 'BALANCE DE COMPROBACIÓN', 'EGyP x FUNCIÓN',
            ]);

            $totA = 0.0;
            $totB = 0.0;
            $totE = 0.0;
            $rowNum = 4;
            foreach ($lista as $item) {
                $a = (float) ($item['SUMA_ASIENTOS'] ?? 0);
                $b = (float) ($item['SUMA_BALANCE'] ?? 0);
                $e = (float) ($item['SUMA_ESTADO'] ?? 0);
                $totA += $a;
                $totB += $b;
                $totE += $e;

                $xml = '<row r="' . $rowNum . '">';
                $xml .= $writeCell(0, $rowNum, $item['COD_CUENTA_DOS'] ?? '', 's', 0);
                $xml .= $writeCell(1, $rowNum, $item['NUM_CUENTA_DOS'] ?? '', 's', 0);
                $xml .= $writeCell(2, $rowNum, $a, 'n', 2);
                $xml .= $writeCell(3, $rowNum, $b, 'n', 2);
                $xml .= $writeCell(4, $rowNum, $e, 'n', 2);
                $xml .= '</row>';
                fwrite($fh, $xml);
                $rowNum++;
            }

            $merges[] = 'A' . $rowNum . ':B' . $rowNum;
            $xml = '<row r="' . $rowNum . '">';
            $xml .= $writeCell(0, $rowNum, 'TOTALES', 's', 4);
            $xml .= '<c r="B' . $rowNum . '" s="4"/>';
            $xml .= $writeCell(2, $rowNum, $totA, 'n', 5);
            $xml .= $writeCell(3, $rowNum, $totB, 'n', 5);
            $xml .= $writeCell(4, $rowNum, $totE, 'n', 5);
            $xml .= '</row>';
            fwrite($fh, $xml);
        }

        fwrite($fh, '</sheetData>');
        if (!empty($merges)) {
            fwrite($fh, '<mergeCells count="' . count($merges) . '">');
            foreach ($merges as $m) {
                fwrite($fh, '<mergeCell ref="' . $m . '"/>');
            }
            fwrite($fh, '</mergeCells>');
        }
        fwrite($fh, '</worksheet>');
        fclose($fh);

        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $xmlEsc($safeSheet) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="#,##0.00"/>'
            . '<numFmt numFmtId="165" formatCode="yyyy-mm-dd"/>'
            . '</numFmts>'
            . '<fonts count="3">'
            . '<font><sz val="9"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="9"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="9"/><color rgb="FF070707"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="' . $fillCount . '">' . $fillsXml . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right><top style="thin"><color rgb="FF000000"/></top><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="' . $xfCount . '">' . $cellXfsXml . '</cellXfs>'
            . '</styleSheet>');
        $zip->addFile($sheetXmlPath, 'xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($sheetXmlPath);
    }
}
