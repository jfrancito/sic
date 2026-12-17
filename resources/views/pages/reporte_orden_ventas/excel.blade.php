<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
@php
    $colsPa = ['CENTRO_OV','TIPO_PRODUCTO','ESTADO_OV','FECHA_DIV','NRO_DIV','IMPORTE_DIV','IMPORTE_NCI','IMPORTE_CPE','SALDO_DIV_SIN_CPE','IMPORTE_COBRADO','IMPORTE_POR_COBRAR','FECHA_OV','USUARIO_OV','NRO_OV','TITULAR','DOC_IDENTIDAD','BASE_IMPONIBLE','IGV','TOTAL','PRODUCTOS','USUARIOS_OS','GRR','BOLETAS','FACTURAS','ESTABLECIMIENTO','USUARIO_EMITIR'];
    $colsPb = [
        'CENTRO_OV' => 'CENTRO_OV', 'TIPO_PRODUCTO' => 'TIPO_PRODUCTO', 'ESTADO_OV' => 'ESTADO_OV',
        'FECHA_DIV' => 'FECHA_DIV', 'NRO_DIV' => 'NRO_DIV', 'IMPORTE_DIV' => 'IMPORTE_DIV',
        'IMPORTE_NCI' => 'IMPORTE_NCI', 'IMPORTE_CPE' => 'IMPORTE_CPE', 'SALDO_DIV_SIN_CPE' => 'SALDO_DIV_SIN_CPE',
        'IMPORTE_COBRADO' => 'IMPORTE_COBRADO', 'IMPORTE_POR_COBRAR' => 'IMPORTE_POR_COBRAR',
        'FECHA_OV' => 'FECHA_OV', 'USUARIO_OV' => 'USUARIO_OV', 'NRO_OV' => 'NRO_OV',
        'TITULAR' => 'TITULAR', 'DOC_IDENTIDAD' => 'DOC_IDENTIDAD', 'BASE_IMPONIBLE' => 'BASE_IMPONIBLE',
        'IGV' => 'IGV', 'TOTAL' => 'TOTAL', 'PRODUCTOS' => 'PRODUCTOS', 'USUARIOS_OS' => 'USUARIOS_OS',
        'DOCUMENTO_FB' => 'DOCUMENTO CONTABLE', 'FECHA_FB' => 'FECHA DOCUMENTO',
        'EMPRESA_FB' => 'EMPRESA EMISION', 'EMPRESA_ALT_FB' => 'EMPRESA ALTERNA', 'TOTAL_FB' => 'TOTAL DOCUMENTO',
        'ESTABLECIMIENTO' => 'ESTABLECIMIENTO', 'USUARIO_EMITIR' => 'USUARIO_EMITIR',
    ];
    $colsR = ['EMPRESA','SEDE','COD_ORDEN','NRO_DIV','FEC_OV','ESTADO_OV','CLIENTE','PRODUCTO','CANTIDAD','CANTIDAD_ATENDIDA','POR_ATENDER'];
@endphp

<h4>DIV Con o Sin CPE</h4>
<table>
    <thead>
        <tr>
            @foreach($colsPa as $c)
                <th style="background:#1d3a6d;border:1px solid #000;color:#fff">{{ $c }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($listadivsinconcpe as $row)
            <tr>
                @foreach($colsPa as $c)
                    <td style="border:1px solid #000">{{ $row[$c] ?? '' }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>

<h4>DIV Con o Sin CPE Pago</h4>
<table>
    <thead>
        <tr>
            @foreach($colsPb as $field => $title)
                <th style="background:#1d3a6d;border:1px solid #000;color:#fff">{{ $title }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($listadivsinconcpea as $row)
            <tr>
                @foreach($colsPb as $field => $title)
                    <td style="border:1px solid #000">{{ $row[$field] ?? '' }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>

<h4>OV Contra OS</h4>
<table>
    <thead>
        <tr>
            @foreach($colsR as $c)
                <th style="background:#1d3a6d;border:1px solid #000;color:#fff">{{ $c }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($listadivcontraos as $row)
            <tr>
                @foreach($colsR as $c)
                    <td style="border:1px solid #000">{{ $row[$c] ?? '' }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
</body>
</html>
