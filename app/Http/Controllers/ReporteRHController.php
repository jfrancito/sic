<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class ReporteRHController extends Controller
{
    use UserTraits, GeneralesTraits;

    public function actionReporteRH($idopcion, Request $request)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Reporte RH Revertidos SUNAT');

        $empresaActual   = Session::get('empresa');
        $empresaId       = $empresaActual ? $empresaActual->COD_EMPR : '';
        $rucEmpresa      = $empresaActual ? trim((string) ($empresaActual->NRO_DOCUMENTO ?? '')) : '';
        $listareporte    = [];
        $mensaje         = '';
        $tipoMensaje     = '';
        $procesado       = false;
        $fechaDesde      = $request->input('fecha_desde', date('Y-m-01'));
        $fechaHasta      = $request->input('fecha_hasta', date('Y-m-d'));
        $modo            = $request->input('modo', 'manual');

        if ($request->isMethod('post')) {
            set_time_limit(0);
            ini_set('memory_limit', '-1');

            try {
                $fileLines = [];

                if ($modo === 'automatico') {
                    $fDesde = Carbon::parse($fechaDesde)->startOfDay();
                    $fHasta = Carbon::parse($fechaHasta)->startOfDay();
                    if ($fDesde->gt($fHasta)) {
                        throw new \RuntimeException('La Fecha Desde no puede ser mayor que la Fecha Hasta.');
                    }
                    if ($fHasta->diffInDays($fDesde) > 31) {
                        throw new \RuntimeException('El rango seleccionado supera el límite máximo permitido por SUNAT (31 días).');
                    }

                    $nodeExe = 'C:\\laragon\\bin\\nodejs\\node-v22\\node.exe';
                    if (!file_exists($nodeExe)) {
                        $nodeExe = 'node';
                    }

                    $scriptPath = base_path('proyecto/meta/scripts/sunat_rh/extraer_rh.js');
                    if (!file_exists($scriptPath)) {
                        $scriptPath = base_path('scripts/sunat_rh/extraer_rh.js');
                    }
                    if (!file_exists($scriptPath)) {
                        throw new \RuntimeException('No se encontró el script de extracción automática SUNAT (extraer_rh.js). Use el modo Manual con el archivo .txt descargado de SUNAT.');
                    }

                    $dStr = $fDesde->format('d/m/Y');
                    $hStr = $fHasta->format('d/m/Y');
                    $cmd  = "\"{$nodeExe}\" \"{$scriptPath}\" --ruc={$rucEmpresa} --desde={$dStr} --hasta={$hStr} --headless=true 2>&1";
                    $output = [];
                    $returnCode = 0;
                    exec($cmd, $output, $returnCode);

                    $resultadoJson = null;
                    for ($i = count($output) - 1; $i >= 0; $i--) {
                        $line = trim($output[$i]);
                        if (substr($line, 0, 1) === '{' && substr($line, -1) === '}') {
                            $decoded = json_decode($line, true);
                            if ($decoded && isset($decoded['success'])) {
                                $resultadoJson = $decoded;
                                break;
                            }
                        }
                    }

                    if (!$resultadoJson || empty($resultadoJson['success'])) {
                        $detalle = $resultadoJson['error'] ?? (count($output) > 0 ? implode(' ', $output) : 'Error desconocido al conectar con SUNAT.');
                        throw new \RuntimeException('Error en sincronización automática con SUNAT: ' . $detalle);
                    }

                    $filePath = $resultadoJson['filePath'] ?? '';
                    if (!$filePath || !file_exists($filePath)) {
                        throw new \RuntimeException('El archivo descargado por SUNAT no se encuentra en el servidor.');
                    }
                    $fileLines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                } else {
                    $request->validate([
                        'select_file' => 'required|file',
                    ], [
                        'select_file.required' => 'Debe seleccionar el archivo .txt descargado de SUNAT.',
                    ]);

                    $file         = $request->file('select_file');
                    $originalName = $file->getClientOriginalName();

                    if ($rucEmpresa !== '' && preg_match('/[0-9]{11}/', $originalName, $matches)) {
                        $rucArchivo = $matches[0];
                        if ($rucArchivo !== $rucEmpresa) {
                            throw new \RuntimeException("El archivo subido ('{$originalName}') corresponde al RUC {$rucArchivo}, pero estás en '{$empresaActual->NOM_EMPR}' (RUC {$rucEmpresa}).");
                        }
                    }

                    $fileLines = file($file->getRealPath(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                }

                if (count($fileLines) <= 1) {
                    throw new \RuntimeException('El reporte de SUNAT no contiene filas de comprobantes.');
                }

                $listareporte = $this->compararSunatConOsiris($fileLines, $empresaId);
                $procesado    = true;
                $cant         = count($listareporte);
                $origenTxt    = $modo === 'automatico' ? 'Sincronización automática con SUNAT' : 'Archivo SUNAT';
                $mensaje      = "{$origenTxt} procesado con éxito. Se encontraron {$cant} discrepancia(s).";
                $tipoMensaje  = $cant > 0 ? 'alert-warning' : 'alert-success';

                if (!empty($listareporte)) {
                    $this->guardarDiscrepanciasEnBD($listareporte, $empresaActual);
                }
            } catch (\Throwable $e) {
                Log::error('Error en ReporteRHController', ['empresa_id' => $empresaId, 'error' => $e->getMessage()]);
                $mensaje     = $e->getMessage();
                $tipoMensaje = 'alert-danger';
            }
        }

        // Actualizar regularizados en OSIRIS
        if ($empresaId !== '') {
            try {
                $ahoraCheck = Carbon::now()->format('Ymd H:i:s');
                DB::statement("
                    UPDATE D
                    SET D.IND_REGULARIZADO = 1,
                        D.FEC_REGULARIZACION = ?,
                        D.ESTADO_OSIRIS = 'REGULARIZADO'
                    FROM WEB.rh_discrepancias D
                    INNER JOIN CMP.DOCUMENTO_CTBLE C ON D.COD_DOCUMENTO_CTBLE = C.COD_DOCUMENTO_CTBLE
                    WHERE D.COD_EMPR = ?
                      AND D.IND_REGULARIZADO = 0
                      AND D.COD_DOCUMENTO_CTBLE IS NOT NULL
                      AND (C.COD_CATEGORIA_ESTADO_DOC_CTBLE <> 'EDC0000000000009' OR C.COD_ESTADO = 0)
                ", [$ahoraCheck, $empresaId]);
            } catch (\Throwable $ignore) {
            }
        }

        $historialRaw = [];
        try {
            $historialRaw = DB::table('WEB.rh_discrepancias')
                ->where('COD_EMPR', $empresaId)
                ->orderBy('FEC_DETECCION', 'DESC')
                ->get();
        } catch (\Throwable $ignore) {
            $historialRaw = [];
        }

        $hoyStr   = Carbon::now()->format('Y-m-d');
        $conteo   = ['hoy' => 0, 'acumulado' => 0, 'regularizado' => 0];
        $historial = [];

        foreach ($historialRaw as $h) {
            $estAud = 'ACUMULADO';
            if ((int) ($h->IND_REGULARIZADO ?? 0) === 1) {
                $estAud = 'REGULARIZADO';
                $conteo['regularizado']++;
            } else {
                $fDet = !empty($h->FEC_DETECCION) ? Carbon::parse($h->FEC_DETECCION)->format('Y-m-d') : '';
                if ($fDet === $hoyStr) {
                    $estAud = 'HOY';
                    $conteo['hoy']++;
                } else {
                    $conteo['acumulado']++;
                }
            }
            $historial[] = [
                'estado_auditoria'    => $estAud,
                'RUC_PROVEEDOR'       => trim((string) ($h->RUC_PROVEEDOR ?? '')),
                'NOM_PROVEEDOR'       => trim((string) ($h->NOM_PROVEEDOR ?? '')),
                'COMPROBANTE'         => trim((string) ($h->SERIE ?? '')) . '-' . trim((string) ($h->NRO_DOC ?? '')),
                'FEC_EMISION'         => !empty($h->FEC_EMISION) ? date('d/m/Y', strtotime((string) $h->FEC_EMISION)) : '-',
                'CAN_TOTAL'           => (float) ($h->CAN_TOTAL ?? 0),
                'ESTADO_SUNAT'        => trim((string) ($h->ESTADO_SUNAT ?? '')),
                'ESTADO_OSIRIS'       => ((int) ($h->IND_REGULARIZADO ?? 0) === 1) ? 'REGULARIZADO' : (trim((string) ($h->ESTADO_OSIRIS ?? '')) ?: 'ENVIADO'),
                'FEC_DETECCION'       => !empty($h->FEC_DETECCION) ? date('d/m/Y H:i', strtotime((string) $h->FEC_DETECCION)) : '-',
                'CANT_NOTIFICACIONES' => (int) ($h->CANT_NOTIFICACIONES ?? 0),
            ];
        }

        return View::make('pages.reporte_rh.lista', [
            'idopcion'                => $idopcion,
            'listareporte'            => $listareporte,
            'historial_discrepancias' => $historial,
            'conteo_historial'        => $conteo,
            'mensaje'                 => $mensaje,
            'tipo_mensaje'            => $tipoMensaje,
            'procesado'               => $procesado,
            'fecha_desde'             => $fechaDesde,
            'fecha_hasta'             => $fechaHasta,
            'modo'                    => $modo,
        ]);
    }

    private function compararSunatConOsiris(array $fileLines, string $empresaId): array
    {
        $sunatDocs = [];
        foreach ($fileLines as $index => $line) {
            if ($index === 0 || strpos($line, 'Fecha de Emisión') !== false || strpos($line, 'Fecha de Emision') !== false) {
                continue;
            }
            $fields = explode('|', $line);
            if (count($fields) < 7) {
                continue;
            }
            $fechaEmision = trim($fields[0]);
            $tipoDoc      = trim($fields[1]);
            $nroDoc       = trim($fields[2]);
            $estado       = trim($fields[3]);
            $rucEmisor    = trim($fields[5]);
            $proveedor    = trim($fields[6]);

            if ($tipoDoc !== 'RH' && $tipoDoc !== '' && stripos($tipoDoc, 'RH') === false && stripos($tipoDoc, 'Recibo') === false) {
                continue;
            }
            $docParts = explode('-', $nroDoc);
            if (count($docParts) !== 2) {
                continue;
            }
            $serie  = trim($docParts[0]);
            $numero = ltrim(trim($docParts[1]), '0');

            $sunatDocs["{$rucEmisor}|{$serie}|{$numero}"] = [
                'estado'        => strtoupper($estado),
                'proveedor'     => $proveedor,
                'fecha_emision' => $fechaEmision,
            ];
        }

        if (empty($sunatDocs)) {
            throw new \RuntimeException('No se encontraron Recibos por Honorarios válidos en el archivo de SUNAT.');
        }

        $timestamps = [];
        foreach ($sunatDocs as $doc) {
            if (!empty($doc['fecha_emision'])) {
                $ts = strtotime(str_replace('/', '-', $doc['fecha_emision']));
                if ($ts !== false) {
                    $timestamps[] = $ts;
                }
            }
        }
        $minFecha = !empty($timestamps) ? date('Ymd 00:00:00', min($timestamps)) : null;
        $maxFecha = !empty($timestamps) ? date('Ymd 23:59:59', max($timestamps)) : null;

        $sql = "
            SELECT
                DC.COD_DOCUMENTO_CTBLE AS CODIGO_SISTEMA,
                EM.NRO_DOCUMENTO AS RUC_PROVEEDOR,
                EM.NOM_EMPR AS NOM_PROVEEDOR,
                DC.NRO_SERIE AS SERIE_SISTEMA,
                DC.NRO_DOC AS NRO_DOC_SISTEMA,
                DC.FEC_EMISION AS FEC_EMISION_SISTEMA,
                DC.CAN_TOTAL AS TOTAL_SISTEMA,
                C_EST.NOM_CATEGORIA AS ESTADO_SISTEMA
            FROM CMP.DOCUMENTO_CTBLE (NOLOCK) DC
            INNER JOIN STD.EMPRESA (NOLOCK) EM ON DC.COD_EMPR_EMISOR = EM.COD_EMPR
            LEFT JOIN CMP.CATEGORIA (NOLOCK) C_EST ON DC.COD_CATEGORIA_ESTADO_DOC_CTBLE = C_EST.COD_CATEGORIA
            WHERE DC.COD_CATEGORIA_TIPO_DOC = 'TDO0000000000002'
              AND DC.COD_ESTADO = 1
              AND DC.COD_CATEGORIA_ESTADO_DOC_CTBLE = 'EDC0000000000009'
              AND DC.COD_EMPR = ?
        ";
        $params = [$empresaId];
        if ($minFecha && $maxFecha) {
            $sql .= ' AND DC.FEC_EMISION >= ? AND DC.FEC_EMISION <= ?';
            $params[] = $minFecha;
            $params[] = $maxFecha;
        }

        $locales = DB::select($sql, $params);
        $out     = [];
        foreach ($locales as $loc) {
            $ruc    = trim((string) $loc->RUC_PROVEEDOR);
            $serie  = trim((string) $loc->SERIE_SISTEMA);
            $numero = ltrim(trim((string) $loc->NRO_DOC_SISTEMA), '0');
            $key    = "{$ruc}|{$serie}|{$numero}";

            if (isset($sunatDocs[$key])) {
                $estSunat   = $sunatDocs[$key]['estado'];
                $esRev      = (strpos($estSunat, 'REVERTIDO') !== false);
                $esAnul     = (strpos($estSunat, 'ANULADO') !== false && strpos($estSunat, 'NO ANULADO') === false);
                if ($esRev || $esAnul) {
                    $out[] = [
                        'CODIGO_SISTEMA'      => $loc->CODIGO_SISTEMA,
                        'RUC_PROVEEDOR'       => $ruc,
                        'NOM_PROVEEDOR'       => trim((string) $loc->NOM_PROVEEDOR),
                        'NRO_DOC_SISTEMA'     => $serie . '-' . trim((string) $loc->NRO_DOC_SISTEMA),
                        'FEC_EMISION_SISTEMA' => !empty($loc->FEC_EMISION_SISTEMA) ? date('d/m/Y', strtotime((string) $loc->FEC_EMISION_SISTEMA)) : '-',
                        'FEC_EMISION_RAW'     => $loc->FEC_EMISION_SISTEMA,
                        'TOTAL_SISTEMA'       => (float) $loc->TOTAL_SISTEMA,
                        'ESTADO_SISTEMA'      => trim((string) ($loc->ESTADO_SISTEMA ?? 'ENVIADO')),
                        'ESTADO_SUNAT'        => $estSunat,
                    ];
                }
            }
        }
        return $out;
    }

    private function guardarDiscrepanciasEnBD(array $listareporte, $empresaActual): void
    {
        $rucEmpresa = trim((string) ($empresaActual->NRO_DOCUMENTO ?? ''));
        $nomEmpresa = trim((string) ($empresaActual->NOM_EMPR ?? ''));
        $empresaId  = $empresaActual->COD_EMPR;
        $ahora      = Carbon::now()->format('Ymd H:i:s');
        $usuario    = Session::get('usuario');
        $usuarioCrea = $usuario ? ($usuario->nombre ?? $usuario->id ?? 'SISTEMA') : 'SISTEMA';

        foreach ($listareporte as $item) {
            $rProv  = trim((string) $item['RUC_PROVEEDOR']);
            $partes = explode('-', (string) $item['NRO_DOC_SISTEMA']);
            $sDoc   = trim($partes[0] ?? '');
            $nDoc   = ltrim(trim($partes[1] ?? ''), '0');

            $existente = DB::table('WEB.rh_discrepancias')
                ->where('RUC_EMPRESA', $rucEmpresa)
                ->where('RUC_PROVEEDOR', $rProv)
                ->where('SERIE', $sDoc)
                ->where('NRO_DOC', $nDoc)
                ->first();

            if (!$existente) {
                $newId = $this->gn_crear_id_maestra('WEB.rh_discrepancias', 'id');
                DB::table('WEB.rh_discrepancias')->insert([
                    'id'                    => $newId,
                    'COD_EMPR'              => $empresaId,
                    'RUC_EMPRESA'           => $rucEmpresa,
                    'NOM_EMPRESA'           => $nomEmpresa,
                    'COD_DOCUMENTO_CTBLE'   => $item['CODIGO_SISTEMA'] ?? null,
                    'RUC_PROVEEDOR'         => $rProv,
                    'NOM_PROVEEDOR'         => $item['NOM_PROVEEDOR'],
                    'SERIE'                 => $sDoc,
                    'NRO_DOC'               => $nDoc,
                    'FEC_EMISION'           => !empty($item['FEC_EMISION_RAW']) ? date('Ymd', strtotime((string) $item['FEC_EMISION_RAW'])) : null,
                    'CAN_TOTAL'             => (float) $item['TOTAL_SISTEMA'],
                    'ESTADO_SUNAT'          => $item['ESTADO_SUNAT'],
                    'ESTADO_OSIRIS'         => 'ENVIADO',
                    'IND_REGULARIZADO'      => 0,
                    'FEC_DETECCION'         => $ahora,
                    'FEC_REGULARIZACION'    => null,
                    'FEC_ULTIMA_EVALUACION' => $ahora,
                    'CANT_NOTIFICACIONES'   => 0,
                    'COD_USUARIO_CREA'      => $usuarioCrea,
                    'FEC_CREA'              => $ahora,
                ]);
            } else {
                DB::table('WEB.rh_discrepancias')
                    ->where('id', $existente->id)
                    ->update([
                        'FEC_ULTIMA_EVALUACION' => $ahora,
                        'ESTADO_OSIRIS'         => 'ENVIADO',
                        'IND_REGULARIZADO'      => 0,
                    ]);
            }
        }
    }
}
