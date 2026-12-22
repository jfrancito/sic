<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
    @if(count($listadatos) === 0)
        <table>
            <tr><td>Sin datos para el rango seleccionado</td></tr>
        </table>
    @else
        @php
            $headers = array_keys($listadatos[0]);
            $colCount = count($headers);
        @endphp
        <table border="1">
            <thead>
                <tr>
                    <th colspan="{{ $colCount }}" style="background-color: #1d3a6d; color: #ffffff; font-size: 14px; font-weight: bold;">
                        {{ strtoupper(str_replace('_', ' ', $titulo)) }}
                    </th>
                </tr>
                <tr>
                    <th colspan="{{ $colCount }}" style="text-align: right; font-size: 10px;">
                        Fecha de Generación: {{ date('d/m/Y H:i:s') }}
                    </th>
                </tr>
                <tr>
                    @foreach($headers as $h)
                        <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold;">
                            {{ strtoupper(str_replace('_', ' ', $h)) }}
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($listadatos as $fila)
                    <tr>
                        @foreach($fila as $val)
                            <td>{{ $val }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
