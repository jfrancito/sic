<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
@php
    $meses = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];
@endphp

<h3>Costo de Producción — {{ $codProceso ?? '' }}</h3>
<table>
    <thead>
        <tr>
            <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Concepto</th>
            @for($i = 1; $i <= 12; $i++)
                <th style="background:#1d3a6d;color:#fff;border:1px solid #000">{{ $meses[$i] }} (S/.)</th>
            @endfor
            <th style="background:#1d3a6d;color:#fff;border:1px solid #000">Total (S/.)</th>
        </tr>
    </thead>
    <tbody>
        @foreach($filas_resumen as $row)
            @php
                $bg = match($row['_tipo']) {
                    'seccion'       => 'background:#e2e8f0;font-weight:bold;',
                    'subseccion'    => 'background:#f8fafc;font-weight:bold;',
                    'descuento'     => 'background:#fee2e2;color:#991b1b;font-weight:bold;',
                    'subtotal'      => 'background:#cbd5e1;font-weight:bold;',
                    'total_general' => 'background:#1e293b;color:#fff;font-weight:bold;',
                    default         => '',
                };
            @endphp
            <tr style="{{ $bg }}">
                <td style="border:1px solid #000">{{ $row['concepto'] }}</td>
                @for($i = 1; $i <= 12; $i++)
                    <td style="border:1px solid #000;text-align:right">
                        {{ $row['m' . $i] !== null ? number_format((float) $row['m' . $i], 2, '.', '') : '' }}
                    </td>
                @endfor
                <td style="border:1px solid #000;text-align:right">
                    {{ $row['total'] !== null ? number_format((float) $row['total'], 2, '.', '') : '' }}
                </td>
            </tr>
        @endforeach
    </tbody>
</table>

<h3>Materia Prima - Consumo Maquila</h3>
<table>
    <thead>
        <tr>
            @foreach(['CONSUMO DEL KARDEX','MES','FECHA DE CONSUMO','NRO_PROCESO','OPERACION','PRODUCTO','CENTRO','LOTE','ALMACÉN','FECHA HORA DE REGISTRO DE OPERACIÓN','KG','COSTO','Cascarilla','COSTO TOTAL'] as $h)
                <th style="background:#ccecff;border:1px solid #000">{{ $h }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($excel_mp as $r)
            <tr>
                @foreach($r as $v)
                    <td style="border:1px solid #000">{{ $v }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>

<h3>Mano Obra</h3>
<table>
    <thead>
        <tr>
            @foreach(['PERIODO','MES','TRABAJADOR','AREA','CARGO','SUELDO TOTAL'] as $h)
                <th style="background:#ccecff;border:1px solid #000">{{ $h }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($excel_mo as $r)
            <tr>
                @foreach($r as $v)
                    <td style="border:1px solid #000">{{ $v }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>

<h3>Costos Indirectos</h3>
<table>
    <thead>
        <tr>
            @foreach(['PROCESO','MES','FECHA EMISIÓN','SERIE','NÚMERO COMPROBANTE','RUC PROVEEDOR','PROVEEDOR','CONCEPTO / SERVICIO','REFERENCIA','MONTO TOTAL (S/)'] as $h)
                <th style="background:#ccecff;border:1px solid #000">{{ $h }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($excel_ci as $r)
            <tr>
                @foreach($r as $v)
                    <td style="border:1px solid #000">{{ $v }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
</body>
</html>
