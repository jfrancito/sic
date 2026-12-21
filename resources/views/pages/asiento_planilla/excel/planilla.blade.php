<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style type="text/css">
        table { border-collapse: collapse; font-family: Calibri, Arial, sans-serif; font-size: 9pt; }
        .hdr { background: #0C447C; color: #FFFFFF; font-weight: bold; text-align: center; border: 1px solid #000; padding: 4px; }
        .borderTable { border: 1px solid #BFBFBF; padding: 3px 5px; }
        .num { border: 1px solid #BFBFBF; padding: 3px 5px; text-align: right; mso-number-format: "0.00"; }
        .tot { background: #E2E8F0; font-weight: bold; border: 1px solid #000; padding: 4px; text-align: right; mso-number-format: "0.00"; }
    </style>
</head>
<body>
@php
    $mapResum = [];
    foreach ($datosListaResumTrab as $r) {
        if (isset($r['id_buscar'])) { $mapResum[$r['id_buscar']] = (float) ($r['cantdias'] ?? 0); }
    }
    $mapHExtras = [];
    foreach ($datosListaHExtrasTrab as $h) {
        if (isset($h['id_buscar'])) { $mapHExtras[$h['id_buscar']] = $h; }
    }
    $mapTrabPla = [];
    foreach ($datosListaTrabPla as $tp) {
        if (isset($tp['id_buscar'])) { $mapTrabPla[$tp['id_buscar']] = (float) ($tp['rubmonto'] ?? 0); }
    }
    $mapSumTotal = [];
    foreach ($datosListaTrabPlaSumTotal as $st) {
        if (isset($st['id_buscar'])) { $mapSumTotal[$st['id_buscar']] = (float) ($st['totalrubmonto'] ?? 0); }
    }
    $ultimoPlanillaId = '';
@endphp
<table>
    <thead>
        <tr>
            <td colspan="3"></td>
            <td colspan="6" class="hdr">Reporte de planilla {{ $periodo_codigo }} - {{ $abreviatura_empresa }}</td>
            <td colspan="71"></td>
        </tr>
        <tr>
            <th class="hdr">N°</th>
            <th class="hdr">APELLIDOS Y NOMBRES</th>
            <th class="hdr">DNI</th>
            <th class="hdr">FECHA. NACIM.</th>
            <th class="hdr">FECHA. INGRESO</th>
            <th class="hdr">SEDE</th>
            <th class="hdr">GERENCIA</th>
            <th class="hdr">AREA</th>
            <th class="hdr">CARGO</th>
            <th class="hdr">REM. BÁSICA</th>
            <th class="hdr">BASE</th>
            <th class="hdr">HORAS LABORADAS</th>
            <th class="hdr">DÍAS NO LABOR</th>
            <th class="hdr">LIC GOCE HABER</th>
            <th class="hdr">LIC SIN GOCE HABER</th>
            <th class="hdr">DÍAS DE VACAC.</th>
            <th class="hdr">LICENCIA POR PATERNIDAD</th>
            <th class="hdr">FALTAS</th>
            <th class="hdr">DÍAS DE DESCA MEDICO</th>
            <th class="hdr">SUBSIDIO MATERNIDAD</th>
            <th class="hdr">SUBSIDIO INCAP</th>
            <th class="hdr">SANCION DISCIPLINARIA</th>
            <th class="hdr">Nº HR 25%</th>
            <th class="hdr">Nº HR 35%</th>
            <th class="hdr">H. NOCTURNO</th>
            <th class="hdr">Nº DE FERIADO LAB.(HORAS)</th>
            @foreach($l_ingresos as $item1)
                <th class="hdr">{{ $item1['descrpreporte'] ?? '' }}</th>
            @endforeach
            <th class="hdr">TOTAL REM. PERIODO</th>
            <th class="hdr">AFP - ONP</th>
            @foreach($l_aporte_tra as $item2)
                <th class="hdr">{{ $item2['descrpreporte'] ?? '' }}</th>
            @endforeach
            @foreach($l_tr_descuento as $item3)
                <th class="hdr">{{ $item3['descrpreporte'] ?? '' }}</th>
            @endforeach
            <th class="hdr">TOTAL DEDUCCIÓN</th>
            <th class="hdr">NETO</th>
            @foreach($l_aporte_emp as $item4)
                @php $porcent = (($item4['codigortps'] ?? '') == 807) ? $VALOR_PORC_SENT : ''; @endphp
                <th class="hdr">{{ $item4['descrpreporte'] ?? '' }} {{ $porcent }}</th>
            @endforeach
            <th class="hdr">CUSSP AFP</th>
            <th class="hdr">CUENTA DE HABERES</th>
            <th class="hdr">BANCO DE HABERES</th>
            <th class="hdr">OBRERO Y/O EMPLEADO</th>
            <th class="hdr">ESTADO DE PAGO</th>
            <th class="hdr">REMUNERACIONES PACTADAS</th>
            <th class="hdr">BASE PARA AFP</th>
            <th class="hdr">INASISTENCIA</th>
            <th class="hdr">REMUNERACION PLAME</th>
            <th class="hdr">CENTRO COSTO</th>
            <th class="hdr">CARGO ID</th>
        </tr>
    </thead>
    <tbody>
    @php
        $tot = [
            'rembasica' => 0, 'diasbase' => 0, 'hlab' => 0, 'diasNoLab' => 0,
            'l06' => 0, 'l07' => 0, 'l08' => 0, 'l09' => 0, 'l10' => 0,
            'l11' => 0, 'l12' => 0, 'l13' => 0, 'l14' => 0,
            'baseafp' => 0, 'inasistencia' => 0, 'remunplame' => 0,
        ];
    @endphp
    @foreach($listatrabajadores as $index => $item)
        @php
            $plaId  = $item['planilla_id'] ?? '';
            $trabId = $item['trabajador_id'] ?? '';
            $ultimoPlanillaId = $plaId;
            $imp06 = $mapResum["{$plaId}-{$trabId}-26"] ?? 0.0;
            $imp07 = $mapResum["{$plaId}-{$trabId}-05"] ?? 0.0;
            $imp08 = $mapResum["{$plaId}-{$trabId}-23"] ?? 0.0;
            $imp09 = $mapResum["{$plaId}-{$trabId}-28"] ?? 0.0;
            $imp10 = $mapResum["{$plaId}-{$trabId}-07"] ?? 0.0;
            $imp11 = $mapResum["{$plaId}-{$trabId}-20"] ?? 0.0;
            $imp12 = $mapResum["{$plaId}-{$trabId}-22"] ?? 0.0;
            $imp13 = $mapResum["{$plaId}-{$trabId}-21"] ?? 0.0;
            $imp14 = $mapResum["{$plaId}-{$trabId}-01"] ?? 0.0;
            $sumDiasNoLab = $imp06 + $imp07 + $imp08 + $imp09 + $imp10 + $imp11 + $imp12 + $imp13 + $imp14;

            $heRow    = $mapHExtras["{$plaId}-{$trabId}"] ?? null;
            $cantHE25 = $heRow ? ((float) ($heRow['HE25'] ?? 0) / 60) : 0.0;
            $cantHE35 = $heRow ? ((float) ($heRow['HE35'] ?? 0) / 60) : 0.0;
            $cantHENT = $heRow ? ((float) ($heRow['HNOCT'] ?? 0) / 60) : 0.0;
            $cantHEFE = $heRow ? ((float) ($heRow['HFER'] ?? 0) / 60) : 0.0;

            $sumIng = 0.0; $imp121 = 0.0; $sumAporte = 0.0; $sumDeduc = 0.0; $sumBaseAfp = 0.0;
            $regPen = (($item['dlab_reg_pension_id'] ?? '') === 'PRMAECEN000000000001')
                ? ''
                : (((int) ($item['dlab_emp_seg_mixt'] ?? 0) === 1) ? 'MIXTA' : 'FLUJO');
        @endphp
        <tr>
            <td class="borderTable">{{ $index + 1 }}</td>
            <td class="borderTable">{{ trim(($item['appat'] ?? '') . ' ' . ($item['apmat'] ?? '') . ' ' . ($item['nomt'] ?? '')) }}</td>
            <td class="borderTable">{{ trim((string) ($item['trab_num_doc'] ?? '')) }}&nbsp;</td>
            <td class="borderTable">{{ $item['fechanacimiento'] ?? '' }}</td>
            <td class="borderTable">{{ $item['fechaingreso'] ?? '' }}</td>
            <td class="borderTable">{{ $item['dlab_centro'] ?? '' }}</td>
            <td class="borderTable">{{ $item['dlab_gerencia'] ?? '' }}</td>
            <td class="borderTable">{{ $item['dlab_area'] ?? '' }}</td>
            <td class="borderTable">{{ $item['dlab_nomb_cargo'] ?? '' }}</td>
            <td class="num">{{ number_format((float) ($item['remuneracion'] ?? 0), 2, '.', '') }}</td>
            <td class="num">{{ $item['jlab_basedias'] ?? 0 }}</td>
            <td class="num">{{ $item['jlab_horas_lab'] ?? 0 }}</td>
            <td class="num">{{ $sumDiasNoLab }}</td>
            <td class="num">{{ $imp06 }}</td>
            <td class="num">{{ $imp07 }}</td>
            <td class="num">{{ $imp08 }}</td>
            <td class="num">{{ $imp09 }}</td>
            <td class="num">{{ $imp10 }}</td>
            <td class="num">{{ $imp11 }}</td>
            <td class="num">{{ $imp12 }}</td>
            <td class="num">{{ $imp13 }}</td>
            <td class="num">{{ $imp14 }}</td>
            <td class="num">{{ number_format($cantHE25, 2, '.', '') }}</td>
            <td class="num">{{ number_format($cantHE35, 2, '.', '') }}</td>
            <td class="num">{{ number_format($cantHENT, 2, '.', '') }}</td>
            <td class="num">{{ number_format($cantHEFE, 2, '.', '') }}</td>

            @foreach($l_ingresos as $item2)
                @php
                    $imp = $mapTrabPla["{$plaId}-{$trabId}-" . ($item2['id'] ?? '')] ?? 0.0;
                    $sumIng += $imp;
                    if (($item2['codigortps'] ?? '') === '121') { $imp121 += $imp; }
                @endphp
                <td class="num">{{ number_format($imp, 2, '.', '') }}</td>
            @endforeach
            <td class="num">{{ number_format($sumIng, 2, '.', '') }}</td>

            <td class="borderTable">{{ trim(($item['dlab_reg_pension'] ?? '') . ' ' . $regPen) }}</td>
            @foreach($l_aporte_tra as $item3)
                @php
                    $imp = $mapTrabPla["{$plaId}-{$trabId}-" . ($item3['id'] ?? '')] ?? 0.0;
                    $sumAporte += $imp;
                @endphp
                <td class="num">{{ number_format($imp, 2, '.', '') }}</td>
            @endforeach

            @foreach($l_tr_descuento as $item4)
                @php
                    $imp = $mapTrabPla["{$plaId}-{$trabId}-" . ($item4['id'] ?? '')] ?? 0.0;
                    $sumDeduc += $imp;
                @endphp
                <td class="num">{{ number_format($imp, 2, '.', '') }}</td>
            @endforeach
            @php $totAporteDeduc = $sumAporte + $sumDeduc; $totalNeto = $sumIng - $totAporteDeduc; @endphp
            <td class="num">{{ number_format($totAporteDeduc, 2, '.', '') }}</td>
            <td class="num">{{ number_format($totalNeto, 2, '.', '') }}</td>

            @foreach($l_aporte_emp as $item5)
                @php $imp = $mapTrabPla["{$plaId}-{$trabId}-" . ($item5['id'] ?? '')] ?? 0.0; @endphp
                <td class="num">{{ number_format($imp, 2, '.', '') }}</td>
            @endforeach

            <td class="borderTable">{{ $item['trab_cuspp'] ?? '' }}&nbsp;</td>
            <td class="borderTable">{{ $item['dlab_num_cuenta'] ?? '' }}&nbsp;</td>
            <td class="borderTable">{{ $item['dlab_entidadfinanciera'] ?? '' }}</td>
            <td class="borderTable">{{ $item['dlab_nomb_tipt'] ?? '' }}</td>
            <td class="borderTable"></td>
            <td class="num">{{ $item['remunpactada'] ?? 0 }}</td>

            @foreach($l_ingrBaseAFP as $item30)
                @php $sumBaseAfp += ($mapTrabPla["{$plaId}-{$trabId}-" . ($item30['id'] ?? '')] ?? 0.0); @endphp
            @endforeach
            @php
                $impInasist = ((float) ($item['remuneracion'] ?? 0) / 30) * ($imp07 + $imp10 + $imp14);
                $impPlame   = $imp121 + $impInasist;

                $tot['rembasica'] += (float) ($item['remuneracion'] ?? 0);
                $tot['diasbase']  += (float) ($item['jlab_basedias'] ?? 0);
                $tot['hlab']      += (float) ($item['jlab_horas_lab'] ?? 0);
                $tot['diasNoLab'] += $sumDiasNoLab;
                $tot['l06'] += $imp06; $tot['l07'] += $imp07; $tot['l08'] += $imp08; $tot['l09'] += $imp09; $tot['l10'] += $imp10;
                $tot['l11'] += $imp11; $tot['l12'] += $imp12; $tot['l13'] += $imp13; $tot['l14'] += $imp14;
                $tot['baseafp'] += $sumBaseAfp; $tot['inasistencia'] += $impInasist; $tot['remunplame'] += $impPlame;
            @endphp
            <td class="num">{{ number_format($sumBaseAfp, 2, '.', '') }}</td>
            <td class="num">{{ number_format($impInasist, 2, '.', '') }}</td>
            <td class="num">{{ number_format($impPlame, 2, '.', '') }}</td>
            <td class="borderTable">{{ $item['GrupoCentroCosto'] ?? '' }}</td>
            <td class="borderTable">{{ $item['cargo_id'] ?? '' }}</td>
        </tr>
    @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="8" class="tot"></td>
            <td class="tot">TOTAL</td>
            <td class="tot">{{ number_format($tot['rembasica'], 2, '.', '') }}</td>
            <td class="tot">{{ number_format($tot['diasbase'], 2, '.', '') }}</td>
            <td class="tot">{{ number_format($tot['hlab'], 2, '.', '') }}</td>
            <td class="tot">{{ number_format($tot['diasNoLab'], 2, '.', '') }}</td>
            <td class="tot">{{ number_format($tot['l06'], 2, '.', '') }}</td>
            <td class="tot">{{ number_format($tot['l07'], 2, '.', '') }}</td>
            <td class="tot">{{ number_format($tot['l08'], 2, '.', '') }}</td>
            <td class="tot">{{ number_format($tot['l09'], 2, '.', '') }}</td>
            <td class="tot">{{ number_format($tot['l10'], 2, '.', '') }}</td>
            <td class="tot">{{ number_format($tot['l11'], 2, '.', '') }}</td>
            <td class="tot">{{ number_format($tot['l12'], 2, '.', '') }}</td>
            <td class="tot">{{ number_format($tot['l13'], 2, '.', '') }}</td>
            <td class="tot">{{ number_format($tot['l14'], 2, '.', '') }}</td>
            @php
                $heSum = $datosSumTotalHExtrasTrab[0] ?? null;
                $st25  = $heSum ? ((float) ($heSum['STHE25'] ?? 0) / 60) : 0.0;
                $st35  = $heSum ? ((float) ($heSum['STHE35'] ?? 0) / 60) : 0.0;
                $stNt  = $heSum ? ((float) ($heSum['STHNOCT'] ?? 0) / 60) : 0.0;
                $stFe  = $heSum ? ((float) ($heSum['STHFER'] ?? 0) / 60) : 0.0;
                $totIng = 0.0; $totAp = 0.0; $totDed = 0.0;
            @endphp
            <td class="tot">{{ number_format($st25, 2, '.', '') }}</td>
            <td class="tot">{{ number_format($st35, 2, '.', '') }}</td>
            <td class="tot">{{ number_format($stNt, 2, '.', '') }}</td>
            <td class="tot">{{ number_format($stFe, 2, '.', '') }}</td>
            @foreach($l_ingresos as $item21)
                @php $v = $mapSumTotal["{$ultimoPlanillaId}-" . ($item21['id'] ?? '')] ?? 0.0; $totIng += $v; @endphp
                <td class="tot">{{ number_format($v, 2, '.', '') }}</td>
            @endforeach
            <td class="tot">{{ number_format($totIng, 2, '.', '') }}</td>
            <td class="tot"></td>
            @foreach($l_aporte_tra as $item11)
                @php $v = $mapSumTotal["{$ultimoPlanillaId}-" . ($item11['id'] ?? '')] ?? 0.0; $totAp += $v; @endphp
                <td class="tot">{{ number_format($v, 2, '.', '') }}</td>
            @endforeach
            @foreach($l_tr_descuento as $item22)
                @php $v = $mapSumTotal["{$ultimoPlanillaId}-" . ($item22['id'] ?? '')] ?? 0.0; $totDed += $v; @endphp
                <td class="tot">{{ number_format($v, 2, '.', '') }}</td>
            @endforeach
            @php $totApDed = $totAp + $totDed; @endphp
            <td class="tot">{{ number_format($totApDed, 2, '.', '') }}</td>
            <td class="tot">{{ number_format($totIng - $totApDed, 2, '.', '') }}</td>
            @foreach($l_aporte_emp as $item23)
                @php $v = $mapSumTotal["{$ultimoPlanillaId}-" . ($item23['id'] ?? '')] ?? 0.0; @endphp
                <td class="tot">{{ number_format($v, 2, '.', '') }}</td>
            @endforeach
            <td class="tot"></td><td class="tot"></td><td class="tot"></td><td class="tot"></td><td class="tot"></td><td class="tot"></td>
            <td class="tot">{{ number_format($tot['baseafp'], 2, '.', '') }}</td>
            <td class="tot">{{ number_format($tot['inasistencia'], 2, '.', '') }}</td>
            <td class="tot">{{ number_format($tot['remunplame'], 2, '.', '') }}</td>
            <td class="tot"></td><td class="tot"></td>
        </tr>
    </tfoot>
</table>
</body>
</html>
