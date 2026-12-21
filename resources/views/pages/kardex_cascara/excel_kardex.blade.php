<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
@php
    $meses = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];
@endphp

<h2>Kardex de Existencias — {{ $cod_proceso }} ({{ $fecha_inicio }} al {{ $fecha_fin }})</h2>

@foreach($productos as $prod)
    <h3>{{ $prod['nom_producto'] }}</h3>
    <table>
        <thead>
            <tr>
                <th colspan="11" style="background:#1d3a6d;color:#fff;border:1px solid #000">DATOS</th>
                <th colspan="3" style="background:#1d3a6d;color:#fff;border:1px solid #000">PRODUCCION</th>
                <th colspan="3" style="background:#1d3a6d;color:#fff;border:1px solid #000">SALIDAS</th>
                <th colspan="3" style="background:#1d3a6d;color:#fff;border:1px solid #000">INVENTARIO</th>
            </tr>
            <tr>
                @foreach(['MES','FECHA','CENTRO','DOCUMENTO','N PROCESO','OPERACION','PRODUCTO','LOTE','ORDEN COMPRA','RUC','CLIENTE','CANTIDAD','COSTO UNITARIO','COSTO TOTAL','CANTIDAD','COSTO UNITARIO','COSTO TOTAL','CANTIDAD','COSTO UNITARIO','COSTO TOTAL'] as $h)
                    <th style="background:#334155;color:#fff;border:1px solid #000">{{ $h }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($prod['filas'] as $f)
                <tr>
                    <td style="border:1px solid #000">{{ $f['MES'] }}</td>
                    <td style="border:1px solid #000">{{ $f['FECHA'] }}</td>
                    <td style="border:1px solid #000">{{ $f['CENTRO'] }}</td>
                    <td style="border:1px solid #000">{{ $f['DOCUMENTO'] }}</td>
                    <td style="border:1px solid #000">{{ $f['N_PROCESO'] }}</td>
                    <td style="border:1px solid #000">{{ $f['OPERACION'] }}</td>
                    <td style="border:1px solid #000">{{ $f['PRODUCTO'] }}</td>
                    <td style="border:1px solid #000">{{ $f['LOTE'] }}</td>
                    <td style="border:1px solid #000">{{ $f['ORDEN_COMPRA'] }}</td>
                    <td style="border:1px solid #000">{{ $f['RUC'] }}</td>
                    <td style="border:1px solid #000">{{ $f['CLIENTE'] }}</td>
                    <td style="border:1px solid #000;text-align:right">{{ $f['ENT_CANT'] ?? '' }}</td>
                    <td style="border:1px solid #000;text-align:right">{{ $f['ENT_CU'] ?? '' }}</td>
                    <td style="border:1px solid #000;text-align:right">{{ $f['ENT_TOT'] ?? '' }}</td>
                    <td style="border:1px solid #000;text-align:right">{{ $f['SAL_CANT'] ?? '' }}</td>
                    <td style="border:1px solid #000;text-align:right">{{ $f['SAL_CU'] ?? '' }}</td>
                    <td style="border:1px solid #000;text-align:right">{{ $f['SAL_TOT'] ?? '' }}</td>
                    <td style="border:1px solid #000;text-align:right">{{ $f['INV_CANT'] }}</td>
                    <td style="border:1px solid #000;text-align:right">{{ $f['INV_CU'] }}</td>
                    <td style="border:1px solid #000;text-align:right">{{ $f['INV_TOT'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endforeach

@php
    $bloquesResumen = $es_cascara
        ? [['RESUMEN SOLES', $resumen_soles], ['RESUMEN KG', $resumen_kg]]
        : [['RESUMEN PT (SOLES)', $resumen_pt]];
@endphp

@foreach($bloquesResumen as [$titRes, $filasRes])
    <h3>{{ $titRes }}</h3>
    <table>
        <thead>
            <tr>
                <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Concepto</th>
                <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Producto / Variedad</th>
                @for($i = 1; $i <= 12; $i++)
                    <th style="background:#1d3a6d;color:#fff;border:1px solid #000">{{ $meses[$i] }}</th>
                @endfor
            </tr>
        </thead>
        <tbody>
            @foreach($filasRes as $r)
                <tr>
                    <td style="border:1px solid #000">{{ $r['concepto'] }}</td>
                    <td style="border:1px solid #000">{{ $r['producto'] }}</td>
                    @for($i = 1; $i <= 12; $i++)
                        <td style="border:1px solid #000;text-align:right">{{ $r['m'.$i] !== null ? number_format((float)$r['m'.$i], 4, '.', '') : '-' }}</td>
                    @endfor
                </tr>
            @endforeach
        </tbody>
    </table>
@endforeach
</body>
</html>
