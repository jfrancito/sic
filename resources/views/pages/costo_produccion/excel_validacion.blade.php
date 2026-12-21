<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
@php
    $meses = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];
    $t = $tablas;
@endphp

<h3>Inventario Inicial</h3>
<table>
    <thead>
        <tr>
            <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Producto</th>
            <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Cantidad (KG)</th>
            <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Valor (S/.)</th>
        </tr>
    </thead>
    <tbody>
        @foreach($t['inventario_inicial'] as $r)
            <tr>
                <td style="border:1px solid #000">{{ $r['producto'] }}</td>
                <td style="border:1px solid #000;text-align:right">{{ number_format((float)$r['kg'], 2, '.', '') }}</td>
                <td style="border:1px solid #000;text-align:right">{{ number_format((float)$r['valor'], 2, '.', '') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

@foreach([
    ['1.- Producción', $t['produccion'], 'S/.'],
    ['Ingreso Transferencia Local', $t['ingreso_transferencia'], 'S/.'],
    ['Otros Ingresos (Ajustes, etc)', $t['otros_ingresos'], 'S/.'],
    ['2.- Productos Vendidos', $t['vendidos'], 'Costo Venta'],
    ['4.- Inventario Final', $t['inventario_final'], 'S/.'],
] as [$secTitulo, $filasSec, $colSub])
    <h3>{{ $secTitulo }}</h3>
    <table>
        <thead>
            <tr>
                <th rowspan="2" style="background:#1d3a6d;color:#fff;border:1px solid #000">Producto</th>
                @for($i = 1; $i <= 12; $i++)
                    <th colspan="2" style="background:#1d3a6d;color:#fff;border:1px solid #000">{{ $meses[$i] }}</th>
                @endfor
            </tr>
            <tr>
                @for($i = 1; $i <= 12; $i++)
                    <th style="background:#334155;color:#fff;border:1px solid #000">Kg</th>
                    <th style="background:#334155;color:#fff;border:1px solid #000">{{ $colSub }}</th>
                @endfor
            </tr>
        </thead>
        <tbody>
            @foreach($filasSec as $r)
                <tr>
                    <td style="border:1px solid #000">{{ $r['producto'] }}</td>
                    @for($i = 1; $i <= 12; $i++)
                        <td style="border:1px solid #000;text-align:right">{{ $r['kg_'.$i] !== null ? number_format((float)$r['kg_'.$i], 2, '.', '') : '-' }}</td>
                        <td style="border:1px solid #000;text-align:right">{{ number_format((float)$r['so_'.$i], 2, '.', '') }}</td>
                    @endfor
                </tr>
            @endforeach
        </tbody>
    </table>
@endforeach

@foreach($t['salidas_maquila'] as $sal)
    <h3>Salidas: {{ $sal['proceso'] }} (S/.)</h3>
    <table>
        <thead>
            <tr>
                <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Producto</th>
                @for($i = 1; $i <= 12; $i++)
                    <th style="background:#1d3a6d;color:#fff;border:1px solid #000">{{ $meses[$i] }}</th>
                @endfor
            </tr>
        </thead>
        <tbody>
            @foreach($sal['rows'] as $r)
                <tr>
                    <td style="border:1px solid #000">{{ $r['producto'] }}</td>
                    @for($i = 1; $i <= 12; $i++)
                        <td style="border:1px solid #000;text-align:right">{{ number_format((float)$r['m'.$i], 2, '.', '') }}</td>
                    @endfor
                </tr>
            @endforeach
        </tbody>
    </table>
@endforeach

@foreach([
    ['Validación 1.- Costo de Producción según Kardex (S/.)', $t['validacion_kardex']],
    ['Validación 2.- Según información extraída: If - Io + Sal + CV (S/.)', $t['validacion_calculo']],
] as [$secTitulo, $filasVal])
    <h3>{{ $secTitulo }}</h3>
    <table>
        <thead>
            <tr>
                <th style="background:#166534;color:#fff;border:1px solid #000">Producto</th>
                @for($i = 1; $i <= 12; $i++)
                    <th style="background:#166534;color:#fff;border:1px solid #000">{{ $meses[$i] }}</th>
                @endfor
            </tr>
        </thead>
        <tbody>
            @foreach($filasVal as $r)
                <tr>
                    <td style="border:1px solid #000">{{ $r['producto'] }}</td>
                    @for($i = 1; $i <= 12; $i++)
                        <td style="border:1px solid #000;text-align:right">{{ number_format((float)$r['m'.$i], 2, '.', '') }}</td>
                    @endfor
                </tr>
            @endforeach
        </tbody>
    </table>
@endforeach
</body>
</html>
