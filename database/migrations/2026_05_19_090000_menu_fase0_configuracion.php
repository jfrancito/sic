<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Migración: Inserción del menú de Configuración Base (Fase 0) con IDs Maestros 1CIX...
     * y asignación de permisos automáticos para el rol de administrador 1CIX00000001.
     */
    public function up(): void
    {
        // 1. Limpieza preventiva
        DB::statement("DELETE FROM [WEB].[opciones] WHERE id IN ('OPC_PERIODOS', 'OPC_MONEDAS', 'OPC_TIPO_CAMBIO')");
        DB::statement("DELETE FROM [WEB].[grupoopciones] WHERE id = 'GRP_CONFIG'");
        
        // Limpiar registros antiguos de rolopciones para las páginas en caso existan
        $viejasOpciones = DB::table('WEB.opciones')
            ->whereIn('pagina', ['gestion-de-periodos', 'gestion-de-monedas', 'gestion-de-tipo-cambio'])
            ->pluck('id')
            ->toArray();

        if (count($viejasOpciones) > 0) {
            DB::table('WEB.rolopciones')->whereIn('opcion_id', $viejasOpciones)->delete();
            DB::table('WEB.opciones')->whereIn('id', $viejasOpciones)->delete();
        }

        // 2. Obtener columnas de las tablas para compatibilidad de INSERT
        $columnasOpciones = array_column(DB::select("
            SELECT column_name FROM information_schema.columns
            WHERE table_schema = 'WEB' AND table_name = 'opciones'
        "), 'column_name');

        $columnasGrupo = array_column(DB::select("
            SELECT column_name FROM information_schema.columns
            WHERE table_schema = 'WEB' AND table_name = 'grupoopciones'
        "), 'column_name');

        $columnasRolOpc = array_column(DB::select("
            SELECT column_name FROM information_schema.columns
            WHERE table_schema = 'WEB' AND table_name = 'rolopciones'
        "), 'column_name');

        // 3. Crear o buscar el Grupo "Configuración"
        $grupoId = DB::table('WEB.grupoopciones')
            ->where('nombre', 'Configuración')
            ->value('id');

        if (!$grupoId) {
            $grupoId = $this->generarIdMaestro('WEB.grupoopciones', '1CIX');
            
            $camposGrupo   = ['id', 'nombre', 'icono', 'icono_va', 'orden', 'activo'];
            $valoresGrupo  = [$grupoId, 'Configuración', 'settings', 'settings', 1, 1];

            if (in_array('descripcion', $columnasGrupo)) {
                $camposGrupo[]  = 'descripcion';
                $valoresGrupo[] = 'Configuración del sistema contable';
            }

            $colsStr = implode(', ', array_map(fn($c) => "[$c]", $camposGrupo));
            $valsStr = implode(', ', array_fill(0, count($valoresGrupo), '?'));

            DB::statement("INSERT INTO [WEB].[grupoopciones] ({$colsStr}) VALUES ({$valsStr})", $valoresGrupo);
        }

        // 4. Inserción de opción y asignación de rolopciones
        $insertarOpcionConPermisos = function (string $nombre, string $pagina) use ($grupoId, $columnasOpciones, $columnasRolOpc) {
            // Verificar si ya existe por página
            $opcionId = DB::table('WEB.opciones')
                ->where('pagina', $pagina)
                ->value('id');

            if (!$opcionId) {
                $opcionId = $this->generarIdMaestro('WEB.opciones', '1CIX');

                $campos  = ['id', 'nombre', 'pagina', 'grupoopcion_id', 'ind_sic', 'activo'];
                $valores = [$opcionId, $nombre, $pagina, $grupoId, 1, 1];

                if (in_array('descripcion', $columnasOpciones)) {
                    $campos[]  = 'descripcion';
                    $valores[] = $nombre;
                }

                $colsStr = implode(', ', array_map(fn($c) => "[$c]", $campos));
                $valsStr = implode(', ', array_fill(0, count($valores), '?'));

                DB::statement("INSERT INTO [WEB].[opciones] ({$colsStr}) VALUES ({$valsStr})", $valores);
            }

            // Asignar permisos en WEB.rolopciones para el rol 1CIX00000001
            $rolId = '1CIX00000001';
            $existePermiso = DB::table('WEB.rolopciones')
                ->where('rol_id', $rolId)
                ->where('opcion_id', $opcionId)
                ->exists();

            if (!$existePermiso) {
                $rolOpcionId = $this->generarIdMaestro('WEB.rolopciones', '1CIX');

                $camposRolOpc = ['id', 'orden', 'ver', 'anadir', 'modificar', 'eliminar', 'todas', 'rol_id', 'opcion_id', 'fecha_crea'];
                
                // En SQL Server usamos GETDATE() directamente en la query en lugar de bindings para la fecha
                $colsStr = implode(', ', array_map(fn($c) => "[$c]", $camposRolOpc));
                
                // Excluimos fecha_crea de los ? placeholders y le inyectamos GETDATE() directamente en el SQL
                $placeholders = array_fill(0, count($valores = [$rolOpcionId, 1, 1, 1, 1, 1, 1, $rolId, $opcionId]), '?');
                $placeholders[] = 'GETDATE()'; // Inyección SQL nativa segura para SQL Server
                $valsStr = implode(', ', $placeholders);

                DB::statement("INSERT INTO [WEB].[rolopciones] ({$colsStr}) VALUES ({$valsStr})", $valores);
            }
        };

        // Insertar secuencialmente con permisos
        $insertarOpcionConPermisos('Períodos',        'gestion-de-periodos');
        $insertarOpcionConPermisos('Monedas',         'gestion-de-monedas');
        $insertarOpcionConPermisos('Tipo de Cambio',  'gestion-de-tipo-cambio');
    }

    /**
     * Genera un nuevo ID Maestro consecutivo con el prefijo dado.
     */
    private function generarIdMaestro(string $tabla, string $prefijo, int $longitud = 12): string
    {
        $ultimo = DB::table($tabla)
            ->where('id', 'LIKE', $prefijo . '%')
            ->orderByRaw("CAST(SUBSTRING(id, 5, 8) AS INT) DESC")
            ->value('id');

        if ($ultimo) {
            $numero = (int) substr($ultimo, 4) + 1;
        } else {
            $numero = 1;
        }

        $longitudNumero = $longitud - strlen($prefijo);
        return $prefijo . str_pad($numero, $longitudNumero, '0', STR_PAD_LEFT);
    }

    public function down(): void
    {
        $opcionesIds = DB::table('WEB.opciones')
            ->whereIn('pagina', ['gestion-de-periodos', 'gestion-de-monedas', 'gestion-de-tipo-cambio'])
            ->pluck('id')
            ->toArray();

        if (count($opcionesIds) > 0) {
            DB::table('WEB.rolopciones')->whereIn('opcion_id', $opcionesIds)->delete();
            DB::table('WEB.opciones')->whereIn('id', $opcionesIds)->delete();
        }
    }
};
