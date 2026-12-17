<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
<table>
    <thead>
        <tr>
            @foreach(['AÑO','NRO. CUENTA','NIVEL','NOMBRE','CLASE','TIPO SALDO','TIPO CUENTA','TIPO BALANCE','TIPO FUNCIÓN','TIPO NATURALEZA','TIPO FLUJO EFECTIVO','TRANS. DEBE 01','POR. DEBE 01','TRANS. DEBE 02','POR. DEBE 02','TRANS. HABER'] as $col)
                <th style="background:#0b81bb;border:1px solid #000;text-align:center;color:#fff">{{ $col }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($listacuentacontable as $item)
            <tr>
                @foreach([
                    $item->anio, $item->nro_cuenta, $item->nivel, $item->nombre, $item->nclase, $item->ntiposaldo,
                    $item->ntipocuenta, $item->ntipobalance, $item->ntipofuncion, $item->ntiponaturaleza, $item->ntipoflujo,
                    $item->cuenta_contable_transferencia_debe, $item->transferencia_debe_porcentaje,
                    $item->cuenta_contable_transferencia_debe02, $item->transferencia_debe02_porcentaje,
                    $item->cuenta_contable_transferencia_haber,
                ] as $valor)
                    <td style="border:1px solid #000;text-align:left;color:#000">{{ $valor }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
</body>
</html>
