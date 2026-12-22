<?php

namespace App\Traits;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PDO;

trait ReporteFinanciamientoTraits
{
    public function rf_lista_financiamiento(string $fechaInicio, string $fechaFin, string $empresaId): array
    {
        $indTipoOperacion = 'GEN';
        $codTipoPagare = 'TPG0000000000001';
        $fecIniFmt = Carbon::parse($fechaInicio)->format('d-m-Y 00:00:00');
        $fecFinFmt = Carbon::parse($fechaFin)->format('d-m-Y 23:59:59');

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC CON.PAGARE_LISTAR
                @IND_TIPO_OPERACION = ?,
                @COD_EMPR = ?,
                @COD_CATEGORIA_TIPO_PAGARE = ?,
                @FEC_REGISTRO = ?,
                @FEC_REGISTRO_FIN = ?'
        );
        $stmt->bindParam(1, $indTipoOperacion, PDO::PARAM_STR);
        $stmt->bindParam(2, $empresaId, PDO::PARAM_STR);
        $stmt->bindParam(3, $codTipoPagare, PDO::PARAM_STR);
        $stmt->bindParam(4, $fecIniFmt, PDO::PARAM_STR);
        $stmt->bindParam(5, $fecFinFmt, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $rows;
    }

    public function rf_generar_detalles_pagare(array $item, float $dtea, float $capital, string $empresaId): array
    {
        $detalles = [];
        $fechaRegistro = $item['FEC_REGISTRO'];
        $nroPagare = trim((string) $item['NRO_PAGARE']);

        $config = DB::table('FIN_CONFIGURACION')
            ->where('ID_DOCUMENTO', '=', $nroPagare)
            ->where('COD_EMPRESA', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1)
            ->first();

        $fechaVencimiento = ($config && !empty($config->FECHA_PAGO))
            ? $config->FECHA_PAGO
            : $item['FEC_VENCIMIENTO'];

        $fechaActual = Carbon::parse($fechaRegistro);
        $fechaFinMes = Carbon::parse($fechaVencimiento)->startOfMonth();
        $suma = 0.0;
        $contador = 0;
        $fechaIteracion = $fechaActual->copy();

        while ($fechaIteracion <= $fechaFinMes) {
            $esUltimoMes = $fechaIteracion->equalTo($fechaFinMes);
            if ($esUltimoMes) {
                $fechaTranscurridaPago = Carbon::parse($fechaVencimiento);
                $diasSegunPeriodo = $fechaIteracion->diffInDays($fechaTranscurridaPago) + 1;
            } elseif ($contador === 0) {
                $fechaTranscurridaPago = $fechaIteracion->copy()->endOfMonth();
                $diasSegunPeriodo = $fechaIteracion->diffInDays($fechaTranscurridaPago);
            } else {
                $fechaTranscurridaPago = $fechaIteracion->copy()->endOfMonth();
                $diasSegunPeriodo = $fechaIteracion->copy()->startOfMonth()->diffInDays($fechaTranscurridaPago) + 1;
            }

            $participacion = round((($capital + $suma) * pow(1 + ($dtea / 100), $diasSegunPeriodo)) - ($capital + $suma), 2);
            $detalles[] = [
                'FECHA_TRANSCURRIDA'      => $fechaIteracion->format('Y-m-d'),
                'FECHA_TRANSCURRIDA_PAGO' => $fechaTranscurridaPago->format('Y-m-d'),
                'DIAS_SEGUN_PERIODO'      => $diasSegunPeriodo,
                'PARTICIPACION'           => $participacion,
                'SUMA_ACUMULADA'          => $suma,
            ];

            $suma += $participacion;
            $fechaIteracion = $fechaIteracion->copy()->addMonthNoOverflow()->startOfMonth();
            $contador++;
        }

        return $detalles;
    }
}
