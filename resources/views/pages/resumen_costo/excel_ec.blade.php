<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
@php
    $meses = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];
@endphp

<h2>ECUACIONES DE COSTO DE VENTA ({{ $fecha_ini }} AL {{ $fecha_fin }})</h2>

@foreach($bloques_proceso as $bloque)
    <h3>{{ $bloque['proceso'] }}</h3>
    <table>
        <thead>
            <tr>
                <th style="background:#c9c9c9;border:1px solid #000">Descripción</th>
                @for($m = 1; $m <= 12; $m++)
                    <th style="background:#c9c9c9;border:1px solid #000">{{ $meses[$m] }}</th>
                @endfor
            </tr>
        </thead>
        <tbody>
            @foreach($bloque['filas'] as $r)
                <tr>
                    <td style="background:#fce4d6;border:1px solid #000">{{ $r['descripcion'] }}</td>
                    @for($m = 1; $m <= 12; $m++)
                        @php
                            $est = $r['_estados']['m'.$m] ?? '';
                            $sty = 'text-align:right;border:1px solid #000;';
                            if ($est === 'ok')    { $sty .= 'background:#c6efce;color:#006100;font-weight:bold;'; }
                            if ($est === 'error') { $sty .= 'background:#ffc7ce;color:#9c0006;font-weight:bold;'; }
                        @endphp
                        <td style="{{ $sty }}">{{ number_format((float)$r['m'.$m], 4, '.', '') }}</td>
                    @endfor
                </tr>
            @endforeach
        </tbody>
    </table>
    <br>
@endforeach

<h3>COSTO DE VENTA</h3>
<table>
    <thead>
        <tr>
            <th style="background:#c9c9c9;border:1px solid #000">Proceso</th>
            @for($m = 1; $m <= 12; $m++)
                <th style="background:#c9c9c9;border:1px solid #000">{{ $meses[$m] }}</th>
            @endfor
        </tr>
    </thead>
    <tbody>
        @foreach($tabla_cv as $r)
            <tr>
                <td style="background:{{ $r['_tipo']==='total_cv' ? '#f4b084' : '#fce4d6' }};font-weight:bold;border:1px solid #000">{{ $r['descripcion'] }}</td>
                @for($m = 1; $m <= 12; $m++)
                    <td style="text-align:right;border:1px solid #000;{{ $r['_tipo']==='total_cv' ? 'background:#f4b084;font-weight:bold;' : '' }}">{{ number_format((float)$r['m'.$m], 4, '.', '') }}</td>
                @endfor
            </tr>
        @endforeach
    </tbody>
</table>
<br>

<h3>RESUMEN DE COSTO DE ARROZ</h3>
<table>
    <thead>
        <tr>
            <th style="background:#c9c9c9;border:1px solid #000">Descripción</th>
            @for($m = 1; $m <= 12; $m++)
                <th style="background:#c9c9c9;border:1px solid #000">{{ $meses[$m] }}</th>
            @endfor
        </tr>
    </thead>
    <tbody>
        @foreach($tabla_resumen_arroz as $r)
            <tr>
                <td style="background:#fce4d6;border:1px solid #000">{{ $r['descripcion'] }}</td>
                @for($m = 1; $m <= 12; $m++)
                    <td style="text-align:right;border:1px solid #000">{{ number_format((float)$r['m'.$m], 4, '.', '') }}</td>
                @endfor
            </tr>
        @endforeach
    </tbody>
</table>
<br>

<h3>ECUACIÓN DE COSTO</h3>
<table>
    <thead>
        <tr>
            <th style="background:#c9c9c9;border:1px solid #000">Descripción</th>
            @for($m = 1; $m <= 12; $m++)
                <th style="background:#c9c9c9;border:1px solid #000">{{ $meses[$m] }}</th>
            @endfor
        </tr>
    </thead>
    <tbody>
        @foreach($tabla_ecuacion as $r)
            <tr>
                <td style="background:#fce4d6;font-weight:bold;border:1px solid #000">{{ $r['descripcion'] }}</td>
                @for($m = 1; $m <= 12; $m++)
                    @php
                        $est = $r['_estados']['m'.$m] ?? '';
                        $sty = 'text-align:right;border:1px solid #000;';
                        if ($est === 'ok')    { $sty .= 'background:#c6efce;color:#006100;font-weight:bold;'; }
                        if ($est === 'error') { $sty .= 'background:#ffc7ce;color:#9c0006;font-weight:bold;'; }
                    @endphp
                    <td style="{{ $sty }}">{{ number_format((float)$r['m'.$m], 4, '.', '') }}</td>
                @endfor
            </tr>
        @endforeach
    </tbody>
</table>
</body>
</html>
