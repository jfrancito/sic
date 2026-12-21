# Actualización URL Plaindumol y Opción "SELECCIONE OPCION" en Selects

- **Fecha:** 2026-12-18 17:33:00
- **Versión de assets (`$version`):** `01.37` → `01.38`

## Prompt del usuario

> EN EL PROCESO DE VERIFICACION OPCION CON URL(/gestion-asiento-planilla) ME SALE EL SIGUIENTE ERROR EL SISTEMA DE PLANILLAS YA NO APUNTA AL SERVIDOR 10.1.0.205 SINO AL http://172.16.1.153:82/plaindumol/ REEMPLAZA EN LOS ARCHIVOS DE LOS PROCESOS QUE ACABAMOS DE MIGRAR DE LA OPCION PRINCIPAL CON URL (gestion-asiento-planilla/) CUALQUIER REFERNCIA DE http://10.1.0.205:8080/plaindumol CON http://172.16.1.153:82/plaindumol (ESTA ES LA URL ACTUAL DEL PROYECTO)  
> PUNTO NUMERO 2 EN TODOS LOS SELECT NO HAY UNA OPCION POR DEFECTO QUE NO TENGA NINGUN VALOR COMO LO TIENEN LOS SELECT DEL PROYECTO META QUE ES SELECCIONE OPCION, AGREGA ESTA OPCION Y SU FUNCIONALIDAD DE LIMPIAR LOS DATOS DEL FILTRO DEL SELECT CUANDO SE SELECIONE LA OPCION (SELECCIONE OPCION) EN TODOS LOS ARCHIVOS QUE HEMOS QUE SE HAN GENERADO POR LA MIGRACION EL DIA DE HOY (Y AÑADE ESTA REGLA DENTRO DEL SKILL DE `.agents/skills/migrar-opcion-meta/SKILL.md`)

---

## Cambios realizados

### 1. Reemplazo de URL del servidor de Planillas (`plaindumol`)
- **`app/Traits/AsientoPlanillaTraits.php`**:
  - Actualizada la URL base por defecto en `ap_buscar_planilla_curl()` de `http://10.1.0.205:8080/plaindumol/api` a `http://172.16.1.153:82/plaindumol/api` (verificada conectividad HTTP 200).
  - Se confirmó con búsqueda global que no quedan referencias restantes a `10.1.0.205:8080` en `app/`, `resources/views/` ni `public/js/app/`.

### 2. Opción seleccionable `SELECCIONE OPCION` (`value=""`) para limpiar filtros en todos los `<select>`
- **`resources/views/components/form/select.blade.php`**:
  - Se retiró `data-placeholder="Seleccione una opción"` en selects simples (manteniéndolo únicamente cuando `$esMultiple` es verdadero). En Select2 v4, tener `data-placeholder` oculta automáticamente la `<option value="">` de la lista desplegable; al retirarlo en selects simples, `SELECCIONE OPCION` aparece siempre visible y seleccionable para limpiar el filtro.
- **Módulo `gestion-asiento-planilla`**:
  - `app/Traits/AsientoPlanillaTraits.php` (`ap_combo_anios`), `app/Http/Controllers/AsientoPlanillaController.php`, `resources/views/pages/asiento_planilla/lista.blade.php` y `public/js/app/asiento_planilla.js`: el filtro de Año inicia en `'' => 'SELECCIONE OPCION'` y al seleccionarlo recarga todos los periodos sin filtrar por año.
- **Módulo `gestion-trabajador-centro-costo`**:
  - `app/Traits/TrabajadorCentroCostoTraits.php` y `app/Http/Controllers/TrabajadorCentroCostoController.php`: todos los combos (`Estado`, `Sede`, `Centro Costo`, `Grupo Centro Costo`, edición masiva de `Distribución` y `Grupo`, y filtros de `Cargo`, `Centro Costo`, `Grupo CC`) usan `'' => 'SELECCIONE OPCION'`; al seleccionarla, `trabajador_centro_costo.js` limpia el filtro correspondiente.
- **Módulo `reporte-servicios-planilla`**:
  - `app/Traits/ReporteServicioPlanillaTraits.php` y `app/Http/Controllers/ReporteServicioPlanillaController.php`: los combos `Empresa`, `Estado Cuenta` y `Cuenta Contable` usan `'' => 'SELECCIONE OPCION'`; al seleccionarla, recargan todos los registros sin restricción de ese filtro.
- **Skill de migración**:
  - `.agents/skills/migrar-opcion-meta/SKILL.md`: se agregó la regla obligatoria de incluir `'' => 'SELECCIONE OPCION'` en todo `<x-form.select>` simple sin `data-placeholder` y limpiar el filtro al seleccionarla.
- **Versión de assets**:
  - `app/Providers/AppServiceProvider.php`: `$version` incrementada a `'01.38'`.

## Verificación
- `php -l` en los 7 archivos PHP modificados: sin errores.
- `php artisan view:cache` y `php artisan view:clear`: compilación correcta.
- Conectividad a `http://172.16.1.153:82/plaindumol/`: HTTP 200.
- Referencias restantes a `10.1.0.205:8080`: `0`.
