<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

/**
 * Helpers genéricos compartidos por todos los módulos migrados
 * (combos, formatos). La lógica propia de cada opción va en su propio Trait.
 */
trait GeneralesTraits
{
    /**
     * Combo a partir de un array [valor => texto] con un título inicial.
     */
    public function gn_combo_array(string $titulo, string $todo, array $array): array
    {
        if ($todo === 'TODO') {
            return ['' => $titulo, $todo => $todo] + $array;
        }
        return ['' => $titulo] + $array;
    }

    /**
     * Combo a partir de un grupo de CMP.CATEGORIA.
     * Si se pasa $incluirId (ej. en edición), incluye ese registro aunque esté inactivo (COD_ESTADO=0)
     * para que el select no quede vacío al modificar registros históricos.
     */
    public function gn_combo_categoria(string $txt_grupo, string $titulo, string $todo = '', ?string $incluirId = null): array
    {
        $incluirId = trim((string) ($incluirId ?? ''));

        $query = DB::table('CMP.CATEGORIA')
            ->where('TXT_GRUPO', '=', $txt_grupo)
            ->where(function ($q) use ($incluirId) {
                $q->where('COD_ESTADO', '=', 1);
                if ($incluirId !== '') {
                    $q->orWhere('COD_CATEGORIA', '=', $incluirId);
                }
            });

        $array = $query->pluck('NOM_CATEGORIA', 'COD_CATEGORIA')->toArray();

        return $this->gn_combo_array($titulo, $todo, $array);
    }

    /**
     * Combo genérico desde cualquier tabla con COD_ESTADO = 1 (ej. STD.TIPO_DOCUMENTO).
     */
    public function gn_combo_tabla(string $tabla, string $colId, string $colTexto, string $titulo = '', string $todo = ''): array
    {
        $rows = DB::table($tabla)
            ->where('COD_ESTADO', '=', 1)
            ->orderBy($colTexto, 'asc')
            ->get([$colId, $colTexto]);

        $array = [];
        foreach ($rows as $r) {
            $array[trim((string) $r->$colId)] = trim((string) $r->$colTexto);
        }

        if ($titulo === '') {
            return $array;
        }
        return $this->gn_combo_array($titulo, $todo, $array);
    }

    /** Combo estándar Tipo de Cliente (Tercero / Relacionada). */
    public function gn_combo_tipo_cliente(): array
    {
        return [
            ''  => 'Seleccione tipo de cliente',
            '0' => 'Tercero',
            '1' => 'Relacionada',
        ];
    }

    /**
     * Genera un ID maestro estilo 1CIX00000001 (SQL Server) para una tabla.
     */
    public function gn_crear_id_maestra(string $tabla, string $columna = 'id', string $prefijo = '1CIX'): string
    {
        $max   = DB::table($tabla)->selectRaw("max(SUBSTRING($columna,5,8)) as id")->value('id');
        $suma  = (int) $max + 1;
        return $prefijo . str_pad((string) $suma, 8, '0', STR_PAD_LEFT);
    }

    /**
     * Respuesta JSON estándar para excepciones capturadas en try/catch.
     * En desarrollo (APP_DEBUG=true) incluye el detalle exacto del error;
     * en producción (APP_DEBUG=false) muestra solo el mensaje amigable.
     */
    public function gn_error_respuesta(\Throwable $e, string $mensajeBase = 'Ocurrió un error al guardar.'): \Illuminate\Http\JsonResponse
    {
        $detalle = config('app.debug') ? (' — ' . $e->getMessage()) : '';

        return response()->json([
            'success' => false,
            'message' => $mensajeBase . $detalle,
        ], 500, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }
}
