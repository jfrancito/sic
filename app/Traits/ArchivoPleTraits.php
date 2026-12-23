<?php

namespace App\Traits;

use App\Models\Periodo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use PDO;

trait ArchivoPleTraits
{
    public function ple_combo_libro(string $titulo = 'Seleccione Libro Contable'): array
    {
        return [
            ''   => $titulo,
            'LV' => 'LIBRO VENTAS',
            'LC' => 'LIBRO COMPRAS',
            'LD' => 'LIBRO DIARIO',
            'LM' => 'LIBRO MAYOR',
            'PC' => 'PLAN CONTABLE',
        ];
    }

    public function ple_combo_periodo_xanio_xempresa($anio, string $empresaId, string $titulo = 'Seleccione periodo'): array
    {
        $array = Periodo::where('COD_ESTADO', '=', 1)
            ->where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresaId)
            ->orderBy('COD_MES', 'DESC')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->toArray();

        return ['' => $titulo] + $array;
    }

    public function ple_periodos_rango($anio, string $empresaId, string $periodoInicioId, string $periodoFinId)
    {
        $inicio = Periodo::where('COD_PERIODO', '=', $periodoInicioId)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();
        $fin = Periodo::where('COD_PERIODO', '=', $periodoFinId)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();

        if (!$inicio || !$fin) {
            return collect();
        }

        return Periodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_MES', '>=', $inicio->COD_MES)
            ->where('COD_MES', '<=', $fin->COD_MES)
            ->orderBy('COD_MES', 'asc')
            ->get();
    }

    public function ple_listar_compras(string $empresaId, $periodosRango): array
    {
        $lista = [];
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.LISTAR_FORMATO_ASIENTOS_COMPRAS_PLE @COD_PERIODO = ?, @COD_EMPRESA = ?'
        );
        $stmt->bindParam(2, $empresaId, PDO::PARAM_STR);

        foreach ($periodosRango as $p) {
            $codPeriodo = $p->COD_PERIODO;
            $stmt->bindParam(1, $codPeriodo, PDO::PARAM_STR);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($rows) {
                array_push($lista, ...$rows);
            }
            $stmt->closeCursor();
        }

        return $lista;
    }

    public function ple_listar_ventas(string $empresaId, $periodosRango, string $documento = 'TODOS'): array
    {
        $tranGratuita = trim($documento) !== 'TODOS' ? '1' : '0';
        $lista = [];
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.LISTAR_FORMATO_ASIENTOS_VENTAS_PLE @COD_PERIODO = ?, @COD_EMPRESA = ?, @IND_TG = ?'
        );
        $stmt->bindParam(2, $empresaId, PDO::PARAM_STR);
        $stmt->bindParam(3, $tranGratuita, PDO::PARAM_STR);

        foreach ($periodosRango as $p) {
            $codPeriodo = $p->COD_PERIODO;
            $stmt->bindParam(1, $codPeriodo, PDO::PARAM_STR);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($rows) {
                usort($rows, static function (array $a, array $b): int {
                    $cmpFecha = strcmp(
                        trim((string) ($a['fecha_emision'] ?? '')),
                        trim((string) ($b['fecha_emision'] ?? ''))
                    );
                    if ($cmpFecha !== 0) {
                        return $cmpFecha;
                    }

                    return strcmp(
                        trim((string) ($a['codigo_unico_operacion'] ?? '')),
                        trim((string) ($b['codigo_unico_operacion'] ?? ''))
                    );
                });
                array_push($lista, ...$rows);
            }
            $stmt->closeCursor();
        }

        return $lista;
    }

    public function ple_listar_diario_mayor(string $empresaId, $periodosRango, string $tipoLibro): array
    {
        $lista = [];
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?, @COD_EMPRESA = ?, @IND_LIBRO = ?'
        );
        $stmt->bindParam(2, $empresaId, PDO::PARAM_STR);
        $stmt->bindParam(3, $tipoLibro, PDO::PARAM_STR);

        if ($tipoLibro === 'PC') {
            $first = $periodosRango->first();
            if ($first) {
                $codPeriodo = $first->COD_PERIODO;
                $stmt->bindParam(1, $codPeriodo, PDO::PARAM_STR);
                $stmt->execute();
                $lista = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $stmt->closeCursor();
            }
            return $lista;
        }

        foreach ($periodosRango as $p) {
            $codPeriodo = $p->COD_PERIODO;
            $stmt->bindParam(1, $codPeriodo, PDO::PARAM_STR);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($rows) {
                array_push($lista, ...$rows);
            }
            $stmt->closeCursor();
        }

        return $lista;
    }

    public function ple_ruc_empresa(?string $empresaId = null): string
    {
        $empresa = Session::get('empresa');
        $ruc = trim((string) ($empresa->NRO_DOCUMENTO ?? ''));
        if ($ruc !== '') {
            return $ruc;
        }

        $codEmpr = $empresaId ?: trim((string) ($empresa->COD_EMPR ?? ''));
        if ($codEmpr === '') {
            return '';
        }

        return trim((string) (DB::table('STD.EMPRESA')
            ->where('COD_EMPR', '=', $codEmpr)
            ->value('NRO_DOCUMENTO') ?? ''));
    }

    public function ple_crear_nombre(string $tipoLibro, $anio, $mes): string
    {
        $ruc = $this->ple_ruc_empresa();
        $prefijo = 'LE' . $ruc . $anio . $mes . '00';

        return match ($tipoLibro) {
            'LC' => $prefijo . '080100001111',
            'LV' => $prefijo . '140100001111',
            'LD' => $prefijo . '000501001111',
            'LM' => $prefijo . '000601001111',
            'PC' => $prefijo . '000503001111',
            default => $prefijo . '000000001111',
        };
    }

    public function ple_escribir_txt(string $tipoLibro, array $lista, string $path): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        if (file_exists($path)) {
            unlink($path);
        }

        $camposPorLibro = [
            'LC' => [
                'periodo', 'codigo_unico_operacion', 'correlativo_asiento', 'fecha_emision', 'fecha_vencimiento',
                'tipo_comprobante', 'nro_serie', 'anio_emision_dua', 'nro_documento', 'campo_10',
                'tipo_documento_identidad', 'documento_identidad', 'nombre_cliente',
                'valor_14', 'valor_15', 'valor_16', 'valor_17', 'valor_18', 'valor_19', 'valor_20',
                'valor_21', 'valor_22', 'valor_23', 'valor_24', 'valor_25', 'valor_26', 'valor_27',
                'valor_28', 'valor_29', 'valor_30', 'valor_31', 'valor_32', 'valor_33', 'valor_34',
                'valor_35', 'valor_36', 'valor_37', 'valor_38', 'valor_39', 'valor_40', 'valor_41',
                'valor_42', 'valor_43', 'valor_44',
            ],
            'LV' => [
                'periodo', 'codigo_unico_operacion', 'correlativo_asiento', 'fecha_emision', 'fecha_vencimiento',
                'tipo_comprobante', 'nro_serie', 'nro_documento', 'registro_tickets',
                'tipo_documento_identidad', 'documento_identidad', 'nombre_cliente',
                'valor_facturado_exportacion', 'base_imponible_gravada', 'descuento_base_imponible',
                'impuesto_generl_ventas', 'descuento_impuesto_generl_ventas',
                'importe_total_operacion_exonerada', 'importe_total_operacion_inafecta',
                'impuesto_selectivo_consumo', 'base_imponible_operacion_gravada_impuesto_operacion_gravada',
                'impuesto_venta_arroz_pilado', 'impuesto_consumo_bolsa_plastico',
                'otros_conceptos', 'importe_total_comprobnte_pago', 'codigo_moneda', 'tipo_cambio',
                'fecha_emision_comprobante_pago_modifica', 'tipo_comprobante_pago_modifica',
                'nro_serie_modifica', 'nro_documento_modifica', 'identificacion_contrato',
                'inconsistencia_tipo_cambio', 'indicador_comprobante_pago',
                'estado_indica_oportunidad_anotacion', 'campo_libre_utilizacion',
            ],
            'LD' => [
                'periodo_01', 'correlativo_02', 'codigo_03', 'cuenta_04', 'codigo_unidad_05',
                'centro_costo_06', 'moneda_07', 'identidad_cliente_08', 'documento_cliente_09',
                'tipo_documento_10', 'nro_serie_11', 'nro_correlativo_12', 'fecha_emision_13',
                'fecha_vencimiento_14', 'fecha_emision_15', 'glosa_16', 'referencia_glosa_17',
                'debe_18', 'haber_19', 'datoestructurado_20', 'campo_21', 'campo_22',
            ],
            'LM' => [
                'periodo_01', 'correlativo_02', 'codigo_03', 'cuenta_04', 'codigo_unidad_05',
                'centro_costo_06', 'moneda_07', 'identidad_cliente_08', 'documento_cliente_09',
                'tipo_documento_10', 'nro_serie_11', 'nro_correlativo_12', 'fecha_emision_13',
                'fecha_vencimiento_14', 'fecha_emision_15', 'glosa_16', 'referencia_glosa_17',
                'debe_18', 'haber_19', 'datoestructurado_20', 'campo_21', 'campo_22',
            ],
            'PC' => [
                'periodo_01', 'cuenta_02', 'nombre_cuenta_03', 'valor_04', 'valor_05',
                'valor_06', 'valor_07', 'valor_08', 'valor_09',
            ],
        ];

        $camposDec2 = [
            'valor_14', 'valor_15', 'valor_16', 'valor_17', 'valor_18', 'valor_19',
            'valor_20', 'valor_21', 'valor_22', 'valor_23', 'valor_24', 'valor_25',
            'valor_facturado_exportacion', 'base_imponible_gravada', 'descuento_base_imponible',
            'impuesto_generl_ventas', 'descuento_impuesto_generl_ventas',
            'importe_total_operacion_exonerada', 'importe_total_operacion_inafecta',
            'impuesto_selectivo_consumo', 'base_imponible_operacion_gravada_impuesto_operacion_gravada',
            'impuesto_venta_arroz_pilado', 'impuesto_consumo_bolsa_plastico',
            'otros_conceptos', 'importe_total_comprobnte_pago',
            'debe_18', 'haber_19',
        ];
        $camposDec3 = ['valor_27', 'tipo_cambio'];

        $campos = $camposPorLibro[$tipoLibro] ?? [];
        $file = fopen($path, 'w');
        foreach ($lista as $item) {
            $valores = [];
            foreach ($campos as $campo) {
                $val = $item[$campo] ?? '';
                if (in_array($campo, $camposDec2, true)) {
                    $val = number_format((float) $val, 2, '.', '');
                } elseif (in_array($campo, $camposDec3, true)) {
                    $val = number_format((float) $val, 3, '.', '');
                }
                $valores[] = $val;
            }
            fwrite($file, implode('|', $valores) . PHP_EOL);
        }
        fclose($file);
    }

    public function ple_escribir_xlsx(string $tipoLibro, array $lista, string $path): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        if (file_exists($path)) {
            unlink($path);
        }

        $columnasPorLibro = [
            'LC' => [
                ['PERIODO', 'periodo', 's'],
                ['CUO', 'codigo_unico_operacion', 's'],
                ['NUMERO CORRELATIVO DEL ASIENTO CONTABLE', 'correlativo_asiento', 's'],
                ['FECHA DE EMISIÓN DEL COMPROBANTE DE PAGO O DOCUMENTO', 'fecha_emision', 's'],
                ['FECHA DE VENCIMIENTO O FECHA DE PAGO', 'fecha_vencimiento', 's'],
                ['TIPO COMPROBANTE DE PAGO O DOCUMENTO', 'tipo_comprobante', 's'],
                ['SERIE/CÓDIGO ADUANA COMPROBANTE DE PAGO O DOCUMENTO', 'nro_serie', 's'],
                ['VALOR 08 COMPROBANTE DE PAGO O DOCUMENTO', 'anio_emision_dua', 's'],
                ['NUMERO COMPROBANTE DE PAGO O DOCUMENTO', 'nro_documento', 's'],
                ['VALOR 10 COMPROBANTE DE PAGO O DOCUMENTO', 'campo_10', 's'],
                ['TIPO PROVEEDOR', 'tipo_documento_identidad', 's'],
                ['NUMERO PROVEEDOR', 'documento_identidad', 's'],
                ['APELLIDOS Y NOMBRES, DENOMINACIÓN O RAZÓN SOCIAL PROVEEDOR', 'nombre_cliente', 's'],
                ['BASE IMPONIBLE ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES GRAVADAS Y/O EXPORTACIÓN', 'valor_14', 'n'],
                ['IGV ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES GRAVADAS Y/O EXPORTACIÓN', 'valor_15', 'n'],
                ['BASE IMPONIBLE GRAVADAS DESTINADAS A GRAVADAS Y/O EXPORTACIÓN Y NO GRAVADAS', 'valor_16', 'n'],
                ['IGV GRAVADAS DESTINADAS A GRAVADAS Y/O EXPORTACIÓN Y NO GRAVADAS', 'valor_17', 'n'],
                ['BASE IMPONIBLE ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES NO GRAVADAS', 'valor_18', 'n'],
                ['IGV ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES NO GRAVADAS', 'valor_19', 'n'],
                ['VALOR DE LAS ADQUISICIONES NO GRAVADAS NACIONALES', 'valor_20', 'n'],
                ['VALOR DE LAS ADQUISICIONES NO GRAVADAS IMPORTADAS', 'valor_21', 'n'],
                ['ISC', 'valor_22', 'n'],
                ['ICBP', 'valor_23', 'n'],
                ['DE LA BASE IMPONIBLE', 'valor_24', 'n'],
                ['IMPORTE TOTAL', 'valor_25', 'n'],
                ['MONEDA', 'valor_26', 's'],
                ['TIPO DE CAMBIO', 'valor_27', 'n'],
                ['FECHA REFERENCIA DEL COMPROBANTE DE PAGO O DOCUMENTO ORIGINAL QUE SE MODIFICA', 'valor_28', 's'],
                ['TIPO REFERENCIA DEL COMPROBANTE DE PAGO O DOCUMENTO ORIGINAL QUE SE MODIFICA', 'valor_29', 's'],
                ['SERIE REFERENCIA DEL COMPROBANTE DE PAGO O DOCUMENTO ORIGINAL QUE SE MODIFICA', 'valor_30', 's'],
                ['CÓDIGO DUA REFERENCIA DEL COMPROBANTE DE PAGO O DOCUMENTO ORIGINAL QUE SE MODIFICA', 'valor_31', 's'],
                ['N° DEL COMPROBANTE DE PAGO O DOCUMENTO REFERENCIA', 'valor_32', 's'],
                ['FECHA CONSTANCIA DEPOSITO', 'valor_33', 's'],
                ['NUMERO CONSTANCIA DEPOSITO', 'valor_34', 's'],
                ['ESTADO QUE IDENTIFICA LA OPORTUNIDAD DE LA ANOTACIÓN O INDICACIÓN SI CORRESPONDE A UN AJUSTE', 'valor_43', 's'],
            ],
            'LV' => [
                ['PERIODO', 'periodo', 's'],
                ['CÓDIGO ÚNICO DE LA OPERACIÓN', 'codigo_unico_operacion', 's'],
                ['CORRELATIVO', 'correlativo_asiento', 's'],
                ['FECHA DE EMISIÓN', 'fecha_emision', 's'],
                ['FECHA DE VENCIMIENTO', 'fecha_vencimiento', 's'],
                ['TIPO DE COMPROBANTE', 'tipo_comprobante', 's'],
                ['NRO SERIE', 'nro_serie', 's'],
                ['NRO COMPROBANTE', 'nro_documento', 's'],
                ['REGISTRO DE TICKETS', 'registro_tickets', 's'],
                ['TIPO DE DOCUMENTO IDENTIDAD', 'tipo_documento_identidad', 's'],
                ['DOCUMENTO IDENTIDAD', 'documento_identidad', 's'],
                ['NOMBRE DEL CLIENTE', 'nombre_cliente', 's'],
                ['VALOR FACTURADO DE LA EXPORTACIÓN', 'valor_facturado_exportacion', 'n'],
                ['BASE IMPONIBLE DE LA OPERACIÓN GRAVADA', 'base_imponible_gravada', 'n'],
                ['DESCUENTO DE LA BASE GRAVADA', 'descuento_base_imponible', 'n'],
                ['IMPUESTO GENERAL A LAS VENTAS', 'impuesto_generl_ventas', 'n'],
                ['DESCUENTO DEL IMPUESTO GENERAL A LAS VENTAS', 'descuento_impuesto_generl_ventas', 'n'],
                ['IMPORTE TOTAL DE LA OPERACIÓN EXONERADA', 'importe_total_operacion_exonerada', 'n'],
                ['IMPORTE TOTAL DE LA OPERACIÓN INAFECTA', 'importe_total_operacion_inafecta', 'n'],
                ['IMPUESTO SELECTIVO AL CONSUMO', 'impuesto_selectivo_consumo', 'n'],
                ['BASE IMPONIBLE DE LA OPERACIÓN GRAVADA CON EL IMPUESTO', 'base_imponible_operacion_gravada_impuesto_operacion_gravada', 'n'],
                ['IMPUESTO DE LA VENTA DE ARROZ PILADO', 'impuesto_venta_arroz_pilado', 'n'],
                ['IMPUESTO AL CONSUMO DE BOLSA PLÁSTICO', 'impuesto_consumo_bolsa_plastico', 'n'],
                ['OTROS CONCEPTOS', 'otros_conceptos', 'n'],
                ['IMPORTE TOTAL DEL COMPROBANTE DE PAGO', 'importe_total_comprobnte_pago', 'n'],
                ['CÓDIGO MONEDA', 'codigo_moneda', 's'],
                ['TIPO DE CAMBIO', 'tipo_cambio', 'n'],
                ['FECHA EMISIÓN DEL COMPROBANTE DE PAGO MODIFICA', 'fecha_emision_comprobante_pago_modifica', 's'],
                ['TIPO DEL COMPROBANTE DE PAGO MODIFICA', 'tipo_comprobante_pago_modifica', 's'],
                ['NRO SERIE MODIFICA', 'nro_serie_modifica', 's'],
                ['NRO COMPROBANTE MODIFICA', 'nro_documento_modifica', 's'],
                ['ESTADO QUE INDICA LA OPORTUNIDAD DE ANOTACIÓN', 'estado_indica_oportunidad_anotacion', 's'],
            ],
            'LD' => [
                ['PERIODO', 'periodo_01', 's'],
                ['CUO', 'correlativo_02', 's'],
                ['CORRELATIVO DE ASIENTO', 'codigo_03', 's'],
                ['CUENTA', 'cuenta_04', 's'],
                ['-', 'codigo_unidad_05', 's'],
                ['-', 'centro_costo_06', 's'],
                ['MONEDA', 'moneda_07', 's'],
                ['TIPO DOCUMENTO IDENTIDAD', 'identidad_cliente_08', 's'],
                ['RUC DOCUMENTO IDENTIDAD', 'documento_cliente_09', 's'],
                ['NOMBRE IDENTIDAD', 'NOMBRE_EMPRESA', 's'],
                ['TIPO COMPROBANTE DE PAGO', 'tipo_documento_10', 's'],
                ['SERIE COMPROBANTE DE PAGO', 'nro_serie_11', 's'],
                ['NUMERO COMPROBANTE DE PAGO', 'nro_correlativo_12', 's'],
                ['EMISIÓN DEL COMPROBANTE', 'fecha_emision_13', 's'],
                ['FECHA DE DOCUMENTO', 'fecha_vencimiento_14', 's'],
                ['VENCIMIENTO DEL COMPROBANTE', 'fecha_emision_15', 's'],
                ['GLOSA', 'glosa_16', 's'],
                ['REFERENCIA', 'referencia_glosa_17', 's'],
                ['SALDO DEUDOR', 'debe_18', 'n'],
                ['SALDO ACREEDOR', 'haber_19', 'n'],
                ['-', 'datoestructurado_20', 's'],
                ['ESTADO', 'campo_21', 's'],
            ],
            'LM' => [
                ['PERIODO', 'periodo_01', 's'],
                ['CUO', 'correlativo_02', 's'],
                ['CORRELATIVO DE ASIENTO', 'codigo_03', 's'],
                ['CUENTA', 'cuenta_04', 's'],
                ['-', 'codigo_unidad_05', 's'],
                ['-', 'centro_costo_06', 's'],
                ['MONEDA', 'moneda_07', 's'],
                ['TIPO DOCUMENTO IDENTIDAD', 'identidad_cliente_08', 's'],
                ['RUC DOCUMENTO IDENTIDAD', 'documento_cliente_09', 's'],
                ['NOMBRE IDENTIDAD', 'NOMBRE_EMPRESA', 's'],
                ['TIPO COMPROBANTE DE PAGO', 'tipo_documento_10', 's'],
                ['SERIE COMPROBANTE DE PAGO', 'nro_serie_11', 's'],
                ['NUMERO COMPROBANTE DE PAGO', 'nro_correlativo_12', 's'],
                ['EMISIÓN DEL COMPROBANTE', 'fecha_emision_13', 's'],
                ['FECHA DE DOCUMENTO', 'fecha_vencimiento_14', 's'],
                ['VENCIMIENTO DEL COMPROBANTE', 'fecha_emision_15', 's'],
                ['GLOSA', 'glosa_16', 's'],
                ['REFERENCIA', 'referencia_glosa_17', 's'],
                ['SALDO DEUDOR', 'debe_18', 'n'],
                ['SALDO ACREEDOR', 'haber_19', 'n'],
                ['-', 'datoestructurado_20', 's'],
                ['ESTADO', 'campo_21', 's'],
            ],
            'PC' => [
                ['PERIODO', 'periodo_01', 's'],
                ['CÓDIGO DE LA CUENTA', 'cuenta_02', 's'],
                ['DESCRIPCIÓN DE LA CUENTA', 'nombre_cuenta_03', 's'],
                ['CÓDIGO DE CUENTA', 'valor_04', 's'],
                ['DESCRIPCIÓN DEL PLAN DE CUENTAS', 'valor_05', 's'],
                ['CÓDIGO DE LA CUENTA CONTABLE CORPORATIVO', 'valor_06', 's'],
                ['DESCRIPCIÓN DE LA CUENTA CORPORATIVO', 'valor_07', 's'],
                ['ESTADO', 'valor_08', 's'],
                ['CAMPO LIBRE', 'valor_09', 's'],
            ],
        ];

        $cols = $columnasPorLibro[$tipoLibro] ?? [];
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

        $sheetXmlPath = $path . '.sheet.xml';
        $fh = fopen($sheetXmlPath, 'w');
        fwrite($fh, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetData>');

        $headerXml = '<row r="1" ht="24" customHeight="1">';
        foreach ($cols as $ci => $col) {
            $ref = $colLetter($ci) . '1';
            $title = htmlspecialchars($col[0], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $headerXml .= '<c r="' . $ref . '" t="inlineStr" s="1"><is><t>' . $title . '</t></is></c>';
        }
        $headerXml .= '</row>';
        fwrite($fh, $headerXml);

        $rowNum = 2;
        foreach ($lista as $item) {
            $rowXml = '<row r="' . $rowNum . '">';
            foreach ($cols as $ci => $col) {
                $ref = $colLetter($ci) . $rowNum;
                $raw = $item[$col[1]] ?? '';
                $str = trim((string) $raw);
                if ($str === '' || strcasecmp($str, 'null') === 0) {
                    continue;
                }
                if ($col[2] === 'n' && is_numeric($str)) {
                    $rowXml .= '<c r="' . $ref . '" s="2"><v>' . (float) $str . '</v></c>';
                } else {
                    $safe = htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $rowXml .= '<c r="' . $ref . '" t="inlineStr"><is><t>' . $safe . '</t></is></c>';
                }
            }
            $rowXml .= '</row>';
            fwrite($fh, $rowXml);
            $rowNum++;
        }

        fwrite($fh, '</sheetData></worksheet>');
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
            . '<sheets><sheet name="PLE_' . $tipoLibro . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts>'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1D3A6D"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FF2E4E87"/></left><right style="thin"><color rgb="FF2E4E87"/></right><top style="thin"><color rgb="FF0F254A"/></top><bottom style="medium"><color rgb="FFF59E0B"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="3">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>');
        $zip->addFile($sheetXmlPath, 'xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($sheetXmlPath);
    }
}
