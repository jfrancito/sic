<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
@php
    $numColsT1 = !empty($elementos_centros) ? count($elementos_centros) * 4 + 5 : 0;
    $numColsT2 = !empty($procesos) ? count($procesos) + 2 : 0;
    $maxCols   = max($numColsT1, $numColsT2, 6);
@endphp
<body>
    <table border="1">
        <tr>
            <td colspan="{{ $maxCols }}" style="background: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center; font-size: 14px;">
                DISTRIBUCIÓN 90 Y RESUMEN DE ELEMENTOS DEL COSTO
            </td>
        </tr>
        <tr>
            <td colspan="{{ $maxCols }}" style="font-weight: bold; font-style: italic;">
                EMPRESA: {{ $empresa }} &nbsp;&nbsp;|&nbsp;&nbsp; SEDE/CENTRO: {{ $centro }}
            </td>
        </tr>
        <tr>
            <td colspan="{{ $maxCols }}" style="font-weight: bold; font-style: italic;">
                PERIODO: {{ date('d/m/Y', strtotime($fechainicio)) }} al {{ date('d/m/Y', strtotime($fechafin)) }}
            </td>
        </tr>
        <tr><td colspan="{{ $maxCols }}"></td></tr>

        @if(!empty($elementos_filas))
            <tr>
                <td colspan="{{ $numColsT1 }}" style="font-weight: bold; background: #e2efda; color: #375623;">
                    1. RESUMEN DE ELEMENTOS DEL COSTO POR PROCESO Y CENTRO (MP: Materia Prima, MO: Mano de Obra, CIF: Servicios Asociados)
                </td>
            </tr>
            <thead>
                <tr>
                    <th rowspan="2" style="background: #1d3a6d; color: #ffffff; text-align: center;">PROCESO</th>
                    @foreach($elementos_centros as $cId => $cNom)
                        @php
                            $bgCen = ($cNom === 'CHICLAYO' || $cNom === 'BELLAVISTA') ? 'background: #b8cce4; color: #1f3a60;' : 'background: #c6d9a0; color: #274e13;';
                        @endphp
                        <th colspan="4" style="{{ $bgCen }} font-weight: bold; text-align: center;">{{ $cNom }}</th>
                    @endforeach
                    <th colspan="4" style="background: #1d3a6d; color: #ffffff; text-align: center;">TOTAL GENERAL</th>
                </tr>
                <tr>
                    @foreach($elementos_centros as $cId => $cNom)
                        @php
                            $bgSub = ($cNom === 'CHICLAYO' || $cNom === 'BELLAVISTA') ? 'background: #dce6f1; color: #1f3a60;' : 'background: #ebf1de; color: #274e13;';
                        @endphp
                        <th style="{{ $bgSub }} text-align: right;">MP</th>
                        <th style="{{ $bgSub }} text-align: right;">MO</th>
                        <th style="{{ $bgSub }} text-align: right;">CIF</th>
                        <th style="{{ $bgSub }} text-align: right; font-weight: bold;">TOTAL</th>
                    @endforeach
                    <th style="background: #2c3e50; color: #ffffff; text-align: right;">MP</th>
                    <th style="background: #2c3e50; color: #ffffff; text-align: right;">MO</th>
                    <th style="background: #2c3e50; color: #ffffff; text-align: right;">CIF</th>
                    <th style="background: #2c3e50; color: #ffffff; text-align: right; font-weight: bold;">TOTAL</th>
                </tr>
            </thead>
            <tbody>
                @foreach($elementos_filas as $f)
                    <tr>
                        <td style="font-weight: bold;">{{ $f['proceso'] }}</td>
                        @foreach($elementos_centros as $cId => $cNom)
                            @php $cData = $f['centros'][$cId]; @endphp
                            <td style="text-align: right;">{{ number_format($cData['mp'], 2, '.', '') }}</td>
                            <td style="text-align: right;">{{ number_format($cData['mo'], 2, '.', '') }}</td>
                            <td style="text-align: right;">{{ number_format($cData['cif'], 2, '.', '') }}</td>
                            <td style="text-align: right; background: #f1f3f5; font-weight: bold;">{{ number_format($cData['total'], 2, '.', '') }}</td>
                        @endforeach
                        <td style="text-align: right; font-weight: bold;">{{ number_format($f['total']['mp'], 2, '.', '') }}</td>
                        <td style="text-align: right; font-weight: bold;">{{ number_format($f['total']['mo'], 2, '.', '') }}</td>
                        <td style="text-align: right; font-weight: bold;">{{ number_format($f['total']['cif'], 2, '.', '') }}</td>
                        <td style="text-align: right; font-weight: bold; background: #d1ecf1;">{{ number_format($f['total']['total'], 2, '.', '') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background: #e9ecef; font-weight: bold;">
                    <th>TOTAL</th>
                    @foreach($elementos_centros as $cId => $cNom)
                        @php $totC = $totales_centros[$cId]; @endphp
                        <th style="text-align: right;">{{ number_format($totC['mp'], 2, '.', '') }}</th>
                        <th style="text-align: right;">{{ number_format($totC['mo'], 2, '.', '') }}</th>
                        <th style="text-align: right;">{{ number_format($totC['cif'], 2, '.', '') }}</th>
                        <th style="text-align: right; background: #f1f3f5;">{{ number_format($totC['total'], 2, '.', '') }}</th>
                    @endforeach
                    <th style="text-align: right;">{{ number_format($total_general_elem['mp'], 2, '.', '') }}</th>
                    <th style="text-align: right;">{{ number_format($total_general_elem['mo'], 2, '.', '') }}</th>
                    <th style="text-align: right;">{{ number_format($total_general_elem['cif'], 2, '.', '') }}</th>
                    <th style="text-align: right; background: #d4edda;">{{ number_format($total_general_elem['total'], 2, '.', '') }}</th>
                </tr>
                @if(isset($total_90))
                    <tr style="background: #d9edf7; color: #1f3a60; font-weight: bold;">
                        <th>TOTAL 90</th>
                        <th colspan="{{ count($elementos_centros) * 4 }}" style="text-align: right; font-weight: normal; font-style: italic;">
                            Sumatoria Saldo Contable Clase 90 (Costo Producción vs 90)
                        </th>
                        <th style="text-align: right;">{{ number_format($total_90['mp'], 2, '.', '') }}</th>
                        <th style="text-align: right;">{{ number_format($total_90['mo'], 2, '.', '') }}</th>
                        <th style="text-align: right;">{{ number_format($total_90['cif'], 2, '.', '') }}</th>
                        <th style="text-align: right; background: #b8cce4;">{{ number_format($total_90['total'], 2, '.', '') }}</th>
                    </tr>
                @endif
            </tfoot>
            <tr><td colspan="{{ $maxCols }}"></td></tr>
        @endif

        @if(!empty($servicios))
            <tr>
                <td colspan="{{ $numColsT2 }}" style="font-weight: bold; background: #d9e1f2; color: #1f3a60;">
                    2. DISTRIBUCIÓN 90 - SERVICIOS PRORRATEADOS VS PROCESOS (DETALLE CIF)
                </td>
            </tr>
            <thead>
                <tr style="background: #1d3a6d; color: #ffffff; font-weight: bold;">
                    <th style="text-align: left;">Servicio Prorrateado</th>
                    @foreach($procesos as $proc)
                        <th style="text-align: right;">{{ $proc }}</th>
                    @endforeach
                    <th style="text-align: right;">Total Servicio</th>
                </tr>
            </thead>
            <tbody>
                @foreach($servicios as $item)
                    <tr>
                        <td style="font-weight: bold;">{{ $item['servicio'] }}</td>
                        @foreach($procesos as $proc)
                            <td style="text-align: right;">{{ number_format($item['valores'][$proc] ?? 0, 2, '.', '') }}</td>
                        @endforeach
                        <td style="text-align: right; background: #f1f3f5; font-weight: bold;">{{ number_format($item['total'], 2, '.', '') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background: #e9ecef; font-weight: bold;">
                    <th style="text-align: left;">TOTAL DISTRIBUIDO</th>
                    @foreach($procesos as $proc)
                        <th style="text-align: right;">{{ number_format($totales_procesos[$proc] ?? 0, 2, '.', '') }}</th>
                    @endforeach
                    <th style="text-align: right; background: #d4edda;">{{ number_format($gran_total, 2, '.', '') }}</th>
                </tr>
            </tfoot>
        @endif
    </table>
</body>
</html>
