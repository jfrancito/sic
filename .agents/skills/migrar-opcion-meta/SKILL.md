---
name: migrar-opcion-meta
description: Migra una opción del proyecto antiguo (proyecto/meta, Laravel viejo + AdminLTE/Beagle) al nuevo SIC (Laravel 13 + Trezo/Bootstrap 5) con estructura ordenada - un controlador, un trait, vistas, JS propio y CSS compartido versionados con $version. Úsalo cuando el usuario pida "migrar la opción X de meta".
---

# Migrar una opción de `proyecto/meta` a SIC

Referencia de implementación completa: la opción **Plan Contable** (`gestion-plan-contable`).
Copia su estructura; no inventes otra.

## 0. Reglas de oro
1. **Una opción = su propio controlador + su propio trait + sus propias vistas + su propio JS.**
2. **Tablas estándar con Tabulator**: todas las tablas de datos se renderizan con **Tabulator** (ya cargado globalmente en `partials/styles.blade.php` y `partials/scripts.blade.php` con tema Bootstrap 5 + estilos `.sic-tabulator` en `sic-modulos.css`). Nunca tablas HTML planas ni DataTables.
3. **CSS compartido único**: `public/assets/css/sic-modulos.css`. Nunca `<style>` en la vista. Si falta un estilo, se agrega ahí (revisar antes `proyecto/meta/public/css/meta.css` y portar solo lo vigente).
4. **JS en archivo**, nunca `<script>` inline: `public/js/app/<opcion>.js`.
5. **Versión**: todo CSS/JS propio se carga con `?v={{ $version }}` (variable global de `AppServiceProvider::boot` → `View::share('version', ...)`). Al subir esa versión se refrescan CSS y JS en el navegador.
6. **Controles nuevos**: usar `<x-form.input>`, `<x-form.select>` (siempre con `icon="ri-..."` para que no quede el espacio izquierdo vacío y pasando el valor seleccionado con `:value="$sel_..."`, **nunca** `:selected=...`) y `x-form.modal` si aplica, en lugar de `Form::select`/inputs viejos. Siempre dentro de un `.row.g-2.sic-filtros` usando **4 columnas por fila (`col-12 col-sm-6 col-md-3`)** y pasando **`col="12"`** a cada `<x-form.select>` y `<x-form.input>` (porque ambos componentes incluyen `col-lg-6` internamente; sin `col="12"` quedan a la mitad del ancho con espacios en blanco), con labels cortos de una sola línea. (Los `z-index` de `.select2-container` / `.select2-container--open` = `1`, iconos = `5` y `.select2-dropdown` = `1065`, y el `padding-left: 48px !important` de `.select2-selection--single` —igual al `ps-5` de los inputs— ya están garantizados en `general.css` y `sic-modulos.css`; **nunca** sobreescribir `padding-left` de `.select2-selection--single` con valores menores a `48px` en paneles que usen `<x-form.select icon="...">`).
7. **No perder funcionalidad ni inventar elementos**: cada ruta, filtro, botón, panel y acción de `proyecto/meta` debe tener su equivalente exacto (listar, ajax, guardar, anular, eliminar, excel, combos...). **Nunca inventar botones ni controles que no existan en `proyecto/meta`** (ni quitar los existentes). En tablas y reportes, **respetar estrictamente el mismo orden y las mismas columnas visibles que tiene `proyecto/meta`**, sin reordenarlas, sin inventar columnas adicionales y sin quitar ninguna. **Nunca mostrar nombres técnicos de tablas de BD** (como `WEB.asientos`, `dbo.FE_DOCUMENTO`, etc.) en mensajes o alertas visibles al usuario final; usar lenguaje claro de negocio igual que en `meta`.
8. No tocar `proyecto/meta`: solo se lee.

## 1. Analizar la opción en meta
- `routes/web.php` de meta → todas las rutas de la opción (`Route::any('/gestion-...')`).
- `app/Http/Controllers/<X>Controller.php`, `app/Traits/<X>Traits.php`, `app/Modelos/*`.
- Vistas en `resources/views/<carpeta>/` (lista, `ajax/`, `modal/`, `combo/`, `excel/`).
- JS en `public/js/<carpeta>/*.js`.
- Tablas/SP usados (`WEB.*`, `CMP.CATEGORIA`, procedimientos `EXEC WEB.*`).

## 2. Equivalencias meta → SIC
| meta | SIC |
|---|---|
| `Session::get('empresas_meta')->COD_EMPR` | `Session::get('empresa')->COD_EMPR` (`empresa_id` también existe) |
| `Session::get('usuario_meta')->id` | `Session::get('usuario')->id` |
| `$this->funciones->getUrl($idopcion,'Ver')` | `$this->user_url($idopcion, 'ver')` (`ver`/`anadir`/`modificar`/`eliminar`, minúsculas) — devuelve `'true'` o redirect |
| `getCreateIdMaestra` | `$this->gn_crear_id_maestra('WEB.tabla')` (GeneralesTraits, prefijo `1CIX`) |
| `gn_generacion_combo_categoria` / `_array` | `gn_combo_categoria` / `gn_combo_array` (GeneralesTraits) |
| `@extends('template_lateral')` | `@extends('layouts.app')` con `@section('breadcrumb')`, `@section('content')`, `@push('scripts')` |
| `App\Modelos\WEBxxx` | `App\Models\Xxx` (`$table='WEB.xxx'`, `$timestamps=false`, `$incrementing=false`, `$keyType='string'`) |
| `Redirect ... ->with('bienhecho')` | respuesta JSON `{success,message}` + SweetAlert (los guardados son AJAX) |
| `Excel::create` (maatwebsite) | preferir **`.xlsx` real con estilos corporativos SIC** desde Tabulator con `sicDescargarExcel(tabla, 'NOMBRE', 'HOJA')` (usa ExcelJS cargado globalmente: encabezado azul marino `#1d3a6d` con borde dorado, fila congelada, auto-filtro, anchos automáticos, zebra suave, celdas `null` limpias como `""` y respeta filtros); si requiere reporte servidor complejo, usar vista Blade `.xls` con BOM UTF-8 `"\xEF\xBB\xBF" . $html` y `<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />` |
| `ajax_modal(...)` / `ajax_normal(...)` | `$.post(...)` y Bootstrap 5 `bootstrap.Modal` |
| `window.baseUrl` | usar `ruta(path)` = `window.baseUrl + path` |

## 3. Archivos a crear (nombre `<opcion>` en snake_case, `<Opcion>` en StudlyCase)
```
app/Http/Controllers/<Opcion>Controller.php      # use UserTraits, GeneralesTraits, <Opcion>Traits
app/Traits/<Opcion>Traits.php                    # SOLO consultas/lógica de esta opción (métodos prefijo 2-3 letras: pc_...)
app/Models/<Modelo>.php                          # uno por tabla usada
resources/views/pages/<opcion>/lista.blade.php   # página principal
resources/views/pages/<opcion>/partials/*.blade.php   # tabla ajax, modal, combos
resources/views/pages/<opcion>/excel.blade.php   # si exporta
public/js/app/<opcion>.js                        # JS propio de la opción
public/assets/css/sic-modulos.css                # (compartido) solo AGREGAR estilos nuevos
routes/web.php                                   # dentro del grupo middleware ['authaw']
```
`GeneralesTraits` (compartido) solo se amplía con helpers realmente genéricos.

## 4. Convenciones de código
**Controlador**: métodos `actionListar<Opcion>($idopcion, Request)`, `actionAjax...`, `actionGuardar...`. Cada acción valida permisos con `user_url`. Guardados y ajax devuelven `response()->json(['success'=>bool,'message'=>...])` (403 sin permiso, 422 validación, 500 error controlado). `View::share('titulo', '...')` en el listado.
**Seguridad obligatoria en todo INSERT / UPDATE / DELETE**:
1. Validar permisos con `user_url($idopcion, 'anadir' | 'modificar' | 'eliminar')`.
2. Validar campos con `$request->validate(...)` (tipos, longitudes, rangos) y reglas de negocio (ej. duplicados, suma de porcentajes ≤ 100%).
3. **Aislamiento multi-empresa (anti-IDOR)**: toda consulta de lectura/edición/eliminación por `id` debe filtrar también `->where('empresa_id', '=', $empresaId)` de sesión.
4. **Transacción + `try / catch (\Throwable $e)`**: envolver escrituras en `DB::beginTransaction()` → `DB::commit()` y en el `catch`: `DB::rollBack()`, registrar en `Log::error(...)` con contexto (`empresa_id`, `usuario_id`, `error`) y responder con `$this->gn_error_respuesta($e, 'Mensaje base')` (de `GeneralesTraits`: muestra el error exacto cuando `APP_DEBUG=true` para diagnosticar rápido, y mensaje genérico cuando `APP_DEBUG=false` en producción).
5. **Auditoría, fechas SQL Server y rendimiento**: guardar siempre `usuario_crea`/`fecha_crea` en alta y `usuario_mod`/`fecha_mod` en modificación desde `Session::get('usuario')->id` (nunca desde el request). Para campos `datetime` en SQL Server usar siempre `Carbon::now()->format('Ymd H:i:s')` (sin guiones), ya que SQL Server en español (`dmy`) rechaza `Y-m-d H:i:s` cuando el día es > 12. Antes de ejecutar Stored Procedures pesados o masivos, llamar `session_write_close()` (después de leer `empresa` y `usuario`) para no bloquear otras peticiones AJAX, usar **siempre parámetros nombrados (`@param = ?`)** igual que en `meta` (nunca posicionales `?, ?` que pueden desfasarse con el orden real del SP), y pasar `null` (`PDO::PARAM_NULL`) en parámetros opcionales vacíos cuando el SP original de `meta` reciba `NULL`. Si un SP retorna múltiples resultsets, leer secuencialmente con `fetch()` / `fetchAll()` avanzando con `$stmt->nextRowset()` y cerrar con `$stmt->closeCursor()`.

**Vista lista**:
```blade
@extends('layouts.app')
@section('title', '...')
@section('breadcrumb') ... @endsection
@section('content')
  <div class="row" id="<opcion>" data-idopcion="{{ $idopcion }}"> ... </div>
@endsection
@push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="{{ asset('js/app/<opcion>.js?v=' . $version) }}"></script>
@endpush
```
Incluye `<input type="hidden" id="idopcion">`; el token ya existe en el layout como `#token`.

**Tablas con Tabulator (obligatorio)**:
- En la vista `lista.blade.php`: `<div id="tabla<Opcion>" class="sic-tabulator sic-tabulator-compact" data-datos="{{ json_encode($lista, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) }}"></div>` (usar siempre **`sic-tabulator-compact`** para que todas las tablas tengan grilla uniforme con bordes entre columnas, encabezados centrados y filtros de cabecera compactos).
- En el controlador `actionAjaxListar...`: devolver JSON `response()->json(['success' => true, 'data' => $lista], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE)` (importante por caracteres ANSI/SQL Server) para recargar con `tabla.setData(r.data)`.
- En el JS (`public/js/app/<opcion>.js`): inicializar siempre con **`sicCrearTabla(tablaEl, { data, columns, onDblClick, ... })`** (helper global en `general.js` que ya incluye `locale: 'es'`, paginación, `height: '65vh'`, selección con 1 clic `rowClick` y apertura de modal con doble clic `rowDblClick`!).
  - **Mismo orden y columnas exactas de `meta` (obligatorio)**: definir `columns: [...]` en el **mismo orden exacto y con los mismos nombres/campos visibles** que la tabla original de `proyecto/meta` (no mover columnas al inicio ni agregar/quitar columnas). Usar `frozen: true` únicamente si la columna ya es la primera en `meta`, nunca reordenar columnas para congelarlas. Usar siempre **`layout: 'fitColumns'`** definiendo **`minWidth` + `widthGrow`** en cada columna (en lugar de `layout: 'fitData'` con `width` fijos) y `variableHeight: true` con `white-space: normal` en textos largos, para que la tabla ocupe siempre el **100 % del ancho disponible sin dejar espacios en blanco a la derecha** al reducir el zoom (50%–75%) o en pantallas anchas, y haga scroll horizontal limpio solo cuando no quepan los `minWidth`.
  - Columnas numéricas con `hozAlign: 'right'`, `cssClass: 'sic-num'` y `bottomCalc: 'sum'` cuando corresponda totalizar. En reportes/conciliaciones/diagnósticos con muchos registros, usar `pagination: false` para que Tabulator muestre todos los registros (5,000+) con scroll virtual fluido. Si la tabla tiene un segundo pie de totales/netos (como `RESTAS Y DIFERENCIA NETOS`), usar `.sic-footer-totales` calculando el ancho exacto de cada grupo de columnas y sincronizando el scroll horizontal con `.tabulator-tableholder`.
  - **Tarjetas KPI y Resúmenes**: portar exactamente el mismo diseño, posición (ej. debajo de pestañas) y reglas de cálculo/conteo que `proyecto/meta` usando `.sic-resumen-card-*` o `.sic-kpi-grad-*` definidos en `sic-modulos.css`.
  - Si hay jerarquía/árbol (cuentas, niveles): usar `rowFormatter` con `.sic-nivel-1`, `.sic-nivel-2` o `dataTree: true` según el módulo. Si `meta` usa filas expandibles (`child rows` con botón `+`/`-` para mostrar líneas de detalle de un asiento), insertar/remover `.sic-child-row` dentro de `row.getElement()`.
  - Para exportar a Excel `.xlsx` real: usar `sicDescargarExcel(tabla, 'NOMBRE_ARCHIVO', 'HOJA')` (1 hoja) o `sicDescargarExcelMultiHoja([{ nombre: 'Hoja1', tabla: t1 }, ...], 'NOMBRE_ARCHIVO')` si el reporte tiene varias pestañas/hojas. Cuando Tabulator use cabeceras agrupadas con subcolumnas repetidas (ej. `DEUDOR`/`ACREEDOR`), definir `titleDownload` en cada columna hoja para que el Excel exporte encabezados descriptivos únicos.
- **Pestañas premium de alto contraste (obligatorio)**: siempre que una pantalla o modal tenga pestañas, usar `<ul class="nav sic-tabs-pills">` (y `<span class="sic-tab-count">0</span>` si lleva contador). La pestaña activa resalta con degradado azul marino `#1d3a6d → #0f254a`, texto blanco, ícono dorado `#fbbf24`, borde inferior ámbar `#f59e0b` y contador dorado, definido globalmente en `sic-modulos.css`.
- **Modales premium estándar** (clases en `sic-modulos.css`): usar `.sic-modal` (lienzo `#f1f5f9` con animación de entrada), header con `.sic-modal-header-wrap` + `.sic-modal-icon` + `.sic-modal-meta` + pills de estado (`.sic-modal-pill-new` / `.sic-modal-pill-edit` / `.sic-modal-pill-code`), `.sic-tabs-pills` si tiene pestañas, tarjetas blancas `.sic-form-section` + `.sic-form-section-head` + `.sic-section-icon` + `.sic-badge-req`, y pie tipo dock `.sic-modal-footer` con `.sic-modal-footer-hint` y `.sic-modal-footer-actions` (Cancelar `.sic-btn-soft` y Guardar `.sic-btn-save sic-btn-lg`).
- **Botones premium estándar** (definidos en `sic-modulos.css`): usar `.sic-btn` junto con `.sic-btn-primary` (acción principal / agregar), `.sic-btn-soft` (buscar / secundario), `.sic-btn-excel` (exportar), `.sic-btn-save sic-btn-lg` (guardar en modales) y `.sic-btn-danger` (eliminar/anular), dentro de `.sic-toolbar`. Evitar botones `btn-sm` planos de Bootstrap.

**JS**: IIFE con `$(function(){...})`, salir si no existe el contenedor raíz. Usar siempre los helpers globales de `general.js`:
- `sicInitSelect2($ctx, modalEl)`: Select2 con filtro de búsqueda (`minimumResultsForSearch: 0`) y auto-focus en modales. **Importante**: `sicInitSelect2` carga `select2.min.js` de forma asíncrona (`window._sicLoadingSelect2`); si un módulo inicializa un Select2 AJAX propio, debe esperar `window._sicLoadingSelect2.done(...)` cuando `!$.fn.select2` para no lanzar `TypeError: $el.select2 is not a function`.
- `sicCrearTabla(el, opts)` y `sicDescargarExcel(tabla, archivo, hoja)`: Tabulator estándar + exportación `.xlsx` real.
- `sicAjaxPost('/ruta', data, { mensaje, btn, onSuccess })`: POST con loader premium automático (`abrircargando`/`cerrarcargando`), bloqueo de botón, manejo global de errores y redirección automática al login si la sesión expira (`401`/`419`). **Pasar siempre la ruta relativa limpia** (`'/ajax-...'`); `sicAjaxPost` antepone `window.baseUrl` automáticamente (no asumir una función global `ruta()`).
- `sicConfirmar({ title, text, confirmText }, fn)`: confirmación obligatoria antes de cualquier INSERT / UPDATE / DELETE.
- `sicValidarForm($form)`: **validación jQuery obligatoria** en todo `<form>` (usar `novalidate` en el `<form>` y **nunca** `reportValidity()` ni tooltips nativos HTML5). Resalta campos vacíos/inválidos en rojo (incluyendo Select2) y muestra una alerta SweetAlert2 listando los campos faltantes.
- `sicToast(texto, tipo)`: notificación Toast en esquina superior derecha para éxitos y avisos rápidos (dejar SweetAlert modal solo para confirmaciones, validaciones y errores).

**Rutas** (patrón de meta mantenido para no romper menús/permisos):
```php
Route::get('/gestion-<opcion>/{idopcion}', [XController::class,'actionListarX']);
Route::post('/ajax-...', ...); Route::post('/guardar-.../{idopcion}', ...);
```
El `{idopcion}` es el id Hashids de `WEB.opciones` (prefijo `1CIX`); la opción debe existir en `WEB.opciones` con `ind_sic = 1` y en `WEB.rolopciones`.

## 5. Checklist de cierre
- [ ] Todas las rutas de meta tienen equivalente.
- [ ] `php -l` en controlador/trait/modelo; `php artisan route:list --path=<opcion>`.
- [ ] `php artisan view:cache` compila sin errores y luego `php artisan view:clear`.
- [ ] CSS nuevo agregado a `sic-modulos.css`; sin `<style>`/`<script>` inline.
- [ ] CSS/JS con `?v={{ $version }}`.
- [ ] Mensaje final al usuario: qué se migró, qué se unificó (ej. modal único) y qué requiere datos/menú en BD.
