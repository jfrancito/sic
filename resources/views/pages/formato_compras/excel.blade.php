<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
@php
    $columnas = [
        'ID'                             => 'ID',
        'CUENTA_CONTABLE'                => 'CUENTA CONTABLE',
        'TIPO_COMPRA'                    => 'TIPO COMPRA',
        'PERIODO'                        => 'PERIODO',
        'CUO'                            => 'CUO',
        'NRO_ASIENTO'                    => 'NUMERO CORRELATIVO DEL ASIENTO CONTABLE',
        'FECHA_EMISION'                  => 'FECHA DE EMISIÓN DEL COMPROBANTE DE PAGO O DOCUMENTO',
        'FECHA_VENCIMIENTO'              => 'FECHA DE VENCIMIENTO O FECHA DE PAGO',
        'COD_SUNAT_DOCUMENTO'            => 'TIPO CP',
        'SERIE'                          => 'SERIE/CÓDIGO ADUANA CP',
        'NUMERO'                         => 'NUMERO CP',
        'TIPO_DESCRIPCION'               => 'DESCRIPCIÓN CP',
        'COD_SUNAT_TIPO'                 => 'TIPO DOC. PROV.',
        'NUMERO_DOCUMENTO'               => 'NUMERO DOC. PROV.',
        'NOMBRE_EMPRESA'                 => 'APELLIDOS Y NOMBRES, DENOMINACIÓN O RAZÓN SOCIAL PROV.',
        'BASE_IMPONIBLE_IGV_EXPORTACION' => 'BASE IMPONIBLE GRAVADAS Y/O EXPORTACIÓN',
        'IGV_EXPORTACION'                => 'IGV GRAVADAS Y/O EXPORTACIÓN',
        'BASE_IMPONIBLE_18'              => 'BASE IMPONIBLE 18% NO GRAVADAS',
        'BASE_IMPONIBLE_10'              => 'BASE IMPONIBLE 10% NO GRAVADAS',
        'IGV'                            => 'IGV NO GRAVADAS',
        'NACIONALES'                     => 'NACIONALES NO GRAVADAS',
        'IMPORTADAS'                     => 'IMPORTADAS NO GRAVADAS',
        'OTROS_CARGOS'                   => 'OTROS TRIBUTOS Y CARGOS QUE NO FORMAN PARTE DE LA BASE IMPONIBLE',
        'TOTAL'                          => 'IMPORTE TOTAL',
        'TIPO_CAMBIO'                    => 'TIPO DE CAMBIO',
        'FECHA_DOC_MOD'                  => 'FECHA CP REF.',
        'TIPO_DOC_MOD'                   => 'TIPO CP REF.',
        'SERIE_DOC_MOD'                  => 'SERIE CP REF.',
        'COD_DUA'                        => 'CÓDIGO DUA CP REF.',
        'NRO_DOC_MOD'                    => 'N° DEL COMPROBANTE DE PAGO O DOCUMENTO CP REF.',
        'FEC_DEPOSITO'                   => 'FECHA CONSTANCIA DEPOSITO',
        'CONSTANCIA_DEPOSITO'            => 'NUMERO CONSTANCIA DEPOSITO',
        'ESTADO_INDICE'                  => 'ESTADO QUE IDENTIFICA LA OPORTUNIDAD DE LA ANOTACIÓN O INDICACIÓN SI CORRESPONDE A UN AJUSTE',
    ];
    $numericos = [
        'BASE_IMPONIBLE_IGV_EXPORTACION', 'IGV_EXPORTACION', 'BASE_IMPONIBLE_18',
        'BASE_IMPONIBLE_10', 'IGV', 'NACIONALES', 'IMPORTADAS', 'OTROS_CARGOS',
        'TOTAL', 'TIPO_CAMBIO',
    ];
@endphp

<table>
    <thead>
        <tr>
            @foreach($columnas as $campo => $titulo)
                <th style="background:#1d3a6d;border:1px solid #000;color:#fff;font-weight:bold;">{{ $titulo }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($listaasientoscompras as $index => $item)
            <tr>
                @foreach($columnas as $campo => $titulo)
                    @if($campo === 'ID')
                        <td style="border:1px solid #000;text-align:right;">{{ $item['ID'] ?? ($index + 1) }}</td>
                    @elseif(in_array($campo, $numericos, true))
                        <td style="border:1px solid #000;text-align:right;">{{ number_format((float) ($item[$campo] ?? 0), 4, '.', '') }}</td>
                    @else
                        <td style="border:1px solid #000;">{{ $item[$campo] ?? '' }}</td>
                    @endif
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
</body>
</html>
