<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style type="text/css">
        table { border-collapse: collapse; font-family: Arial, sans-serif; font-size: 8.5pt; }
        .borderTable { border: 1px solid #BFBFBF; padding: 3px 5px; }
        .num { border: 1px solid #BFBFBF; padding: 3px 5px; text-align: right; mso-number-format: "0.00"; }
        .hdr { background: #0C447C; color: #FFFFFF; font-weight: bold; text-align: center; border: 1px solid #000; padding: 4px; }
        .tot { background: #F9AA38; color: #000000; font-weight: bold; text-align: right; border: 1px solid #000; padding: 4px; mso-number-format: "0.00"; }
    </style>
</head>
<body>
@php
    $fechaIni = (string) ($periodo['fechainicio'] ?? '');
    $mesesLbl = [
        6 => $funcion->ap_orden_mes_anio_reporte($fechaIni, 6),
        5 => $funcion->ap_orden_mes_anio_reporte($fechaIni, 5),
        4 => $funcion->ap_orden_mes_anio_reporte($fechaIni, 4),
        3 => $funcion->ap_orden_mes_anio_reporte($fechaIni, 3),
        2 => $funcion->ap_orden_mes_anio_reporte($fechaIni, 2),
        1 => $funcion->ap_orden_mes_anio_reporte($fechaIni, 1),
    ];
    $camposSum = [
        'parm_horaextra1','parm_horaextra2','parm_horaextra3','parm_horaextra4','parm_horaextra5','parm_horaextra6','parm_prom_he',
        'parm_produccion1','parm_produccion2','parm_produccion3','parm_produccion4','parm_produccion5','parm_produccion6','parm_prom_bono',
        'parm_comision1','parm_comision2','parm_comision3','parm_comision4','parm_comision5','parm_comision6','parm_prom_comi',
        'parm_feriado1','parm_feriado2','parm_feriado3','parm_feriado4','parm_feriado5','parm_feriado6','parm_prom_fe',
        'parm_horanocturno1','parm_horanocturno2','parm_horanocturno3','parm_horanocturno4','parm_horanocturno5','parm_horanocturno6','parm_prom_hnoct',
        'parm_bonifafecta1','parm_bonifafecta2','parm_bonifafecta3','parm_bonifafecta4','parm_bonifafecta5','parm_bonifafecta6','parm_prom_bonifafecta',
        'remuncomputable','jlab_dias_vac','varimporte118',
    ];
    $totales = array_fill_keys($camposSum, 0.0);
@endphp
<table>
    <thead>
        <tr>
            <td colspan="5"></td>
            <td colspan="6" class="hdr">{{ $descripcion_empresa }} - PERIODO: {{ $periodo_codigo }}</td>
            <td colspan="40"></td>
        </tr>
        <tr>
            <td colspan="5"></td>
            <td colspan="6" class="hdr">Reporte de remuneraciones computables para vacaciones</td>
            <td colspan="40"></td>
        </tr>
        <tr>
            <td colspan="5"></td>
            <td colspan="7" class="hdr" style="background:#F9AA38;">HORAS EXTRAS</td>
            <td colspan="7" class="hdr" style="background:#6677F0;">BONOS</td>
            <td colspan="7" class="hdr" style="background:#2C3E50;">COMISIONES</td>
            <td colspan="7" class="hdr" style="background:#7D3C98;">FERIADOS</td>
            <td colspan="7" class="hdr" style="background:#607D8B;">HORAS NOCTURNAS</td>
            <td colspan="7" class="hdr" style="background:#2471A3;">BONIFICACIÓN AFECTA</td>
            <td colspan="4" class="hdr" style="background:#F9AA38;">TOTALES</td>
        </tr>
        <tr>
            <th class="hdr">N°</th>
            <th class="hdr">Trabajador</th>
            <th class="hdr">Dni</th>
            <th class="hdr">F.Ingreso</th>
            <th class="hdr">Básico</th>
            @foreach(['Prom.HoraE', 'Prom.Prod.', 'Prom. Comisión', 'Prom.FE', 'Prom.HNOCT', 'Prom.BF.AF'] as $promLbl)
                @for($m = 6; $m >= 1; $m--)
                    <th class="hdr">{{ $mesesLbl[$m] }}</th>
                @endfor
                <th class="hdr">{{ $promLbl }}</th>
            @endforeach
            <th class="hdr">Remun. Computable</th>
            <th class="hdr">Días Vacaciones</th>
            <th class="hdr">Total PLLA Vacaciones</th>
            <th class="hdr">PERIODO GOZADO</th>
        </tr>
    </thead>
    <tbody>
    @foreach($datos_trabajadores as $index => $item)
        @php
            foreach ($camposSum as $c) {
                $totales[$c] += round((float) ($item[$c] ?? 0), 2);
            }
        @endphp
        <tr>
            <td class="borderTable" style="text-align:center;">{{ $index + 1 }}</td>
            <td class="borderTable">{{ $item['nombretrabajador'] ?? '' }}</td>
            <td class="borderTable" style="text-align:center;">{{ $item['dni_trab'] ?? '' }}&nbsp;</td>
            <td class="borderTable" style="text-align:center;">{{ $item['fechaingreso'] ?? '' }}</td>
            <td class="num">{{ number_format((float) ($item['sueldo_remun'] ?? 0), 2, '.', '') }}</td>
            @foreach($camposSum as $c)
                @php
                    $bg = match($c) {
                        'parm_prom_he' => 'background-color:#FDDDFF;',
                        'parm_prom_bono' => 'background-color:#FFD8AD;',
                        'parm_prom_comi' => 'background-color:#D7FFCD;',
                        'parm_prom_fe' => 'background-color:#A7CCFF;',
                        'parm_prom_hnoct' => 'background-color:#FFF59D;',
                        'parm_prom_bonifafecta' => 'background-color:#CEF6CE;',
                        default => '',
                    };
                @endphp
                <td class="num" style="{{ $bg }}">{{ number_format((float) ($item[$c] ?? 0), 2, '.', '') }}</td>
            @endforeach
            <td class="borderTable">{{ $item['boleta_periodo'] ?? '' }}</td>
        </tr>
    @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="5" class="tot" style="text-align:center;">TOTALES</td>
            @foreach($camposSum as $c)
                <td class="tot">{{ number_format($totales[$c], 2, '.', '') }}</td>
            @endforeach
            <td class="tot"></td>
        </tr>
    </tfoot>
</table>
</body>
</html>
