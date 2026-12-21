<?php

namespace App\Traits;

use App\Models\TipoCambio;
use SimpleXMLElement;
use ZipArchive;

/**
 * Lógica de negocio y helpers para Configuración de Tipo de Cambio.
 */
trait ConfiguracionTipoCambioTraits
{
    /**
     * Retorna el arreglo de meses del año en español.
     */
    public function tc_array_meses(): array
    {
        return [
            1  => 'ENERO',
            2  => 'FEBRERO',
            3  => 'MARZO',
            4  => 'ABRIL',
            5  => 'MAYO',
            6  => 'JUNIO',
            7  => 'JULIO',
            8  => 'AGOSTO',
            9  => 'SETIEMBRE',
            10 => 'OCTUBRE',
            11 => 'NOVIEMBRE',
            12 => 'DICIEMBRE',
        ];
    }

    /**
     * Genera el combo de meses para filtros.
     */
    public function tc_combo_meses(string $titulo = 'Seleccione mes'): array
    {
        return ['' => $titulo] + $this->tc_array_meses();
    }

    /**
     * Lista los tipos de cambio de un año y mes formateados para Tabulator.
     */
    public function tc_listar_por_anio_mes(int $anio, int $mes): array
    {
        $meses = $this->tc_array_meses();
        $rows  = TipoCambio::where('NRO_ANIO', '=', $anio)
            ->where('NRO_MES', '=', $mes)
            ->orderBy('FEC_CAMBIO', 'asc')
            ->get();

        return $rows->map(function (TipoCambio $item) use ($meses) {
            $ts = strtotime((string) $item->FEC_CAMBIO);
            return [
                'FEC_CAMBIO_RAW' => $ts ? date('Y-m-d', $ts) : '',
                'FECHA'          => $ts ? date('d-m-Y', $ts) : '',
                'DIA'            => $ts ? date('d', $ts) : '',
                'MES'            => $meses[(int) $item->NRO_MES] ?? '',
                'NRO_ANIO'       => (int) $item->NRO_ANIO,
                'CAN_COMPRA'     => (float) $item->CAN_COMPRA,
                'CAN_VENTA'      => (float) $item->CAN_VENTA,
                'CAN_COMPRA_SBS' => (float) $item->CAN_COMPRA_SBS,
                'CAN_VENTA_SBS'  => (float) $item->CAN_VENTA_SBS,
                '_editado'       => false,
            ];
        })->values()->toArray();
    }

    /**
     * Lee filas de un archivo .xlsx o .csv y las retorna como arreglos asociativos con cabeceras normalizadas.
     */
    public function tc_leer_archivo_excel(string $path, string $extension): array
    {
        $ext = strtolower($extension);
        if ($ext === 'csv') {
            return $this->tc_leer_csv($path);
        }

        return $this->tc_leer_xlsx($path);
    }

    /**
     * Lee un archivo CSV y retorna filas asociativas.
     */
    private function tc_leer_csv(string $path): array
    {
        $filas = [];
        if (($handle = fopen($path, 'r')) === false) {
            return [];
        }

        $headers = null;
        while (($row = fgetcsv($handle, 0, ',')) !== false) {
            if (count($row) === 1 && strpos((string) $row[0], ';') !== false) {
                $row = str_getcsv((string) $row[0], ';');
            }
            if ($headers === null) {
                $headers = array_map(fn ($h) => $this->tc_normalizar_cabecera((string) $h), $row);
                continue;
            }
            $assoc = [];
            foreach ($headers as $idx => $h) {
                if ($h !== '') {
                    $assoc[$h] = $row[$idx] ?? null;
                }
            }
            $filas[] = $assoc;
        }
        fclose($handle);

        return $filas;
    }

    /**
     * Lee un archivo XLSX usando ZipArchive y SimpleXML sin dependencias externas.
     */
    private function tc_leer_xlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('No se pudo abrir el archivo Excel (.xlsx).');
        }

        $sharedStrings = [];
        $sharedXml     = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $xml = new SimpleXMLElement($sharedXml);
            foreach ($xml->si as $si) {
                if (isset($si->t)) {
                    $sharedStrings[] = (string) $si->t;
                } else {
                    $texto = '';
                    foreach ($si->r as $r) {
                        $texto .= (string) $r->t;
                    }
                    $sharedStrings[] = $texto;
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            return [];
        }

        $sheet   = new SimpleXMLElement($sheetXml);
        $rawRows = [];

        foreach ($sheet->sheetData->row as $row) {
            $fila = [];
            foreach ($row->c as $c) {
                $ref   = (string) $c['r'];
                $col   = preg_replace('/[0-9]+/', '', $ref);
                $idx   = $this->tc_columna_a_indice($col);
                $tipo  = (string) $c['t'];
                $valor = isset($c->v) ? (string) $c->v : '';

                if ($tipo === 's' && isset($sharedStrings[(int) $valor])) {
                    $valor = $sharedStrings[(int) $valor];
                } elseif ($tipo === 'inlineStr' && isset($c->is->t)) {
                    $valor = (string) $c->is->t;
                }

                $fila[$idx] = $valor;
            }
            if (!empty($fila)) {
                $rawRows[] = $fila;
            }
        }

        if (count($rawRows) < 2) {
            return [];
        }

        $headers = [];
        foreach ($rawRows[0] as $idx => $h) {
            $headers[$idx] = $this->tc_normalizar_cabecera((string) $h);
        }

        $resultado = [];
        for ($i = 1; $i < count($rawRows); $i++) {
            $assoc = [];
            foreach ($headers as $idx => $h) {
                if ($h !== '') {
                    $assoc[$h] = $rawRows[$i][$idx] ?? null;
                }
            }
            $resultado[] = $assoc;
        }

        return $resultado;
    }

    /**
     * Convierte columna Excel (A, B, AA) a índice entero base 0.
     */
    private function tc_columna_a_indice(string $col): int
    {
        $col = strtoupper($col);
        $num = 0;
        for ($i = 0; $i < strlen($col); $i++) {
            $num = $num * 26 + (ord($col[$i]) - ord('A') + 1);
        }
        return $num - 1;
    }

    /**
     * Normaliza nombres de cabecera a snake_case ASCII.
     */
    private function tc_normalizar_cabecera(string $texto): string
    {
        $texto = preg_replace('/^\xEF\xBB\xBF/', '', $texto);
        $texto = mb_strtolower(trim($texto), 'UTF-8');
        $texto = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'n'], $texto);
        $texto = preg_replace('/[^a-z0-9]+/', '_', $texto);
        return trim((string) $texto, '_');
    }

    /**
     * Convierte una fecha Excel serial o cadena de fecha a timestamp Unix.
     */
    public function tc_parsear_fecha_excel($valor): ?int
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        if (is_numeric($valor)) {
            $serial = (float) $valor;
            if ($serial > 20000) {
                return (int) round(($serial - 25569) * 86400);
            }
        }
        $texto = str_replace('/', '-', trim((string) $valor));
        $ts    = strtotime($texto);
        return $ts !== false ? $ts : null;
    }
}
