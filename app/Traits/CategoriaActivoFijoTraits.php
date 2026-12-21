<?php

namespace App\Traits;

use App\Models\CategoriaActivoFijo;
use Illuminate\Support\Facades\DB;

/**
 * Lógica y consultas exclusivas de Porcentaje de Depreciación (porcentaje-depreciacion).
 * Tabla: WEB.categoriaactivofijo
 * Prefijo de métodos: caf_
 */
trait CategoriaActivoFijoTraits
{
    /**
     * Listado de categorías de activo fijo formateado para Tabulator y Excel.
     */
    public function caf_listar_categorias(): array
    {
        $rows = CategoriaActivoFijo::orderBy('id', 'asc')->get();

        $out = [];
        foreach ($rows as $idx => $item) {
            $tasa   = (float) ($item->tasa_depreciacion ?? 0);
            $depAut = (int) ($item->inddepaut ?? 0);

            $out[] = [
                'item'              => $idx + 1,
                'id'                => trim((string) $item->id),
                'nombre'            => trim((string) ($item->nombre ?? '')),
                'descripcion'       => trim((string) ($item->descripcion ?? '')),
                'cuenta_activo'     => trim((string) ($item->cuenta_activo ?? '')),
                'cuenta_haber'      => trim((string) ($item->cuenta_haber ?? '')),
                'cuenta_debe_admi'  => trim((string) ($item->cuenta_debe_admi ?? '')),
                'cuenta_debe_vtas'  => trim((string) ($item->cuenta_debe_vtas ?? '')),
                'cuenta_debe_prod'  => trim((string) ($item->cuenta_debe_prod ?? '')),
                'inddepaut'         => $depAut,
                'dep_aut_texto'     => $depAut === 1 ? 'SÍ' : 'NO',
                'tasa_depreciacion' => number_format($tasa, 2, '.', ''),
                'tasa_texto'        => number_format($tasa, 2, '.', '') . ' %',
            ];
        }

        return $out;
    }

    /**
     * Combo de cuentas contables activas del año actual (con fallback al último año disponible).
     */
    public function caf_combo_cuentas(string $empresaId, int $anio): array
    {
        $cuentas = DB::table('WEB.cuentacontables')
            ->select('nro_cuenta', 'nombre')
            ->where('empresa_id', '=', $empresaId)
            ->where('anio', '=', $anio)
            ->where('activo', '=', 1)
            ->orderBy('nro_cuenta', 'asc')
            ->get();

        if ($cuentas->isEmpty()) {
            $ultimoAnio = DB::table('WEB.cuentacontables')
                ->where('empresa_id', '=', $empresaId)
                ->where('activo', '=', 1)
                ->max('anio');

            if ($ultimoAnio) {
                $cuentas = DB::table('WEB.cuentacontables')
                    ->select('nro_cuenta', 'nombre')
                    ->where('empresa_id', '=', $empresaId)
                    ->where('anio', '=', $ultimoAnio)
                    ->where('activo', '=', 1)
                    ->orderBy('nro_cuenta', 'asc')
                    ->get();
            }
        }

        $combo = ['' => 'SELECCIONE OPCION'];
        foreach ($cuentas as $c) {
            $nro    = trim((string) $c->nro_cuenta);
            $nombre = trim((string) $c->nombre);
            if (mb_strlen($nombre) > 45) {
                $nombre = mb_substr($nombre, 0, 45) . '...';
            }
            $combo[$nro] = $nro . ' - ' . $nombre;
        }

        return $combo;
    }
}
