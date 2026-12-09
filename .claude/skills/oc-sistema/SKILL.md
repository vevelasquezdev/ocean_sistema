---
name: oc-sistema
description: Guía de trabajo para el sistema de restaurante oc_sistema (Laravel 8 + PostgreSQL, Laragon en Windows). Úsala SIEMPRE que se toque cualquier parte de este proyecto: controladores, rutas, vistas Blade, pedidos/POS de mesas, barra, cocina, caja, reportes o el almacén/inventario (entradas, salidas, stock de barras y cocinas, triggers del esquema almacen). También cuando el usuario pregunte "dónde se hace X", pida corregir un bug, agregar una pantalla, un reporte, un comando artisan o una tarea programada en este sistema, aunque no nombre la skill.
---

# oc_sistema — sistema de restaurante

Sistema en producción para un restaurante: el mozo toma pedidos por mesa (POS), barra y cocina los preparan, caja cobra, y el almacén lleva el stock de bebidas/insumos por ubicación. El dueño valida él mismo cada cambio y prefiere **conservar el código que ya funciona**: propone mejoras puntuales, no reescrituras, y explica el porqué de cada cambio.

## Stack

- Laravel 8, PHP 7.3/8, Jetstream + Fortify (login), Livewire 2 (poco usado).
- PostgreSQL (`DB_CONNECTION=pgsql`, base `OC_SISTEMA`). Servidor de producción en PG 11.
- Frontend: plantilla SmartAdmin (`public/smartadmin`), jQuery + `$.ajax`, DataTables del lado servidor con `yajra/laravel-datatables`.
- PDF: `barryvdh/laravel-dompdf` y `codedge/laravel-fpdf` (tickets y reportes de caja). Excel: `maatwebsite/excel`.
- Entorno local: Laragon en Windows (`c:\laragon\www\oc_sistema`). No leas ni muestres `.env` completo: tiene credenciales.

## Cómo está construido (convenciones reales)

- **Casi no hay Eloquent.** Los controladores usan `DB::table('...')` y a veces `DB::select("...")` con SQL crudo. Solo hay modelos para `User`, `Carta`, `Cliente`, `Mesas` y `AperturaCierre`. Sigue el mismo estilo para que el código nuevo sea coherente, pero en SQL crudo usa siempre bindings (`DB::select($sql, [$a, $b])`): hoy hay consultas que concatenan `$request[...]` directamente (inyección SQL), por ejemplo en `BarraController::agrupar_barra_1`.
- **Vistas y tablas leen vistas de PostgreSQL** (`vw_mesas`, `vw_detalle_temp`, `vw_ticket`, `almacen.vw_entradas`, `almacen.vw_salidas`, `almacen.vw_principal_barra`…). Gran parte de la lógica de negocio vive en la base: vistas, triggers y funciones `fn_*`. Antes de cambiar un cálculo en PHP, revisa si en realidad lo hace la base.
- **Patrón de pantalla**: una ruta `vw_xxx` devuelve la vista Blade; otra ruta (`tabla-xxx/{fch?}` o `almacen-xxx/{fch?}`) devuelve JSON para DataTables con `DataTables::of($data)->addIndexColumn()->addColumn('action', ...)->rawColumns([...])->make(true)`. Los botones de acción se arman como HTML dentro del controlador.
- **Rutas**: todas en `routes/web.php`, dentro del grupo `['auth','PreventBackHistory']`. Hay muchas `Route::resource`, y el frontend usa `GET recurso/{id}/edit` para acciones que *modifican* datos (por ejemplo `barra/{id}/edit` marca un pedido como LISTO). No cambies esto sin avisar, porque el JS depende de esas URLs.
- **Vistas Blade**: `@extends('layouts.app')`, `@section('titulo')`, `@section('contenido')`, `@push('scripts')`. Los POST por ajax mandan `"_token": "{{ csrf_token() }}"`.
- **Respuestas ajax**: `response()->json(['msg' => '...'], 200|500)`; el frontend muestra `msg`.
- **Roles**: columna `users.rol` (`ADMINISTRADOR`, `MOZO`, `CAJA`, `BAR`, `COCINA`, `ALMACEN`). El menú cambia según el rol (`resources/views/layouts/aside.blade.php` → `layouts/menu/*.blade.php`). **No hay middleware de roles en las rutas**: cualquier usuario autenticado puede llamar a cualquier URL. Tenlo en cuenta al agregar acciones sensibles.
- **Fechas**: se usa `date('Y-m-d H:i')` con la hora del servidor. Los fines de semana el local atiende pasada la medianoche (movimientos hasta ~04:00), así que "el día" del negocio no siempre coincide con la fecha calendario.

## Mapa de módulos

| Módulo | Controladores (`app/Http/Controllers/`) | Vistas (`resources/views/`) |
|---|---|---|
| Mesas / POS (mozo) | `admin/HomeMesasController`, `admin/TemporalPedidosController`, `admin/PedidosController`, `admin/ClienteController` | `admin/home-mesas` |
| Administración | `admin/CartaController`, `MesasController`, `UserController`, `CategoriasController`, `InCategoriaController`, `EgCategoriaController` | `admin/*` |
| Barra / Cocina (preparación) | `pedidos/BarraController`, `pedidos/CocinaController`, `pedidos/EliminadosController` | `pedidos/*` |
| Caja | `caja/AperturaCierreController`, `MovimientosController`, `IngresosController` | `caja/*` |
| Reportes | `reportes/ReportePedidosController` | `reportes/*` |
| Almacén | `almacen/EntradasController`, `SalidasController`, `ProductosController`, `InventarioBarraController`, `ReportesAlmacenController` | `almacen/*` |

Tablas principales del POS: `carta`, `mesas`, `pedidos_tem`, `pedido_detalle_temp` (detalle; `estado` 0/1 = EN ESPERA/LISTO, `orden` SI/NO), `eliminados`, `clientes`, `forma_pago`.

Rangos de mesa → ubicación (en `BarraController::edit`):
- 1–100 y 201–400 → `BARRA_1`
- 101–150 → `BARRA_2`
- 151–200 → `BARRA_3`

Ojo: `agrupar_barra_1` trata 201–300 como un grupo aparte. Antes de tocar rangos, confirma con el usuario cuál es el correcto.

## Almacén / inventario

Es el área en la que se está trabajando ahora. Antes de tocar entradas, salidas, stock, triggers, el POS que descuenta stock o el comando de recarga, **lee `references/almacen.md`**. Ahí están el flujo exacto, los bugs conocidos con su causa, las decisiones ya tomadas por el usuario y el plan pendiente (esquema nuevo `inventario`). También existe `NOTAS_ALMACEN.md` en la raíz con el traspaso de contexto original.

## Cómo trabajar en este proyecto

1. **Ubica antes de cambiar.** Busca con grep en `routes/web.php`, en el controlador y en el JS de la vista (`@push('scripts')` o `public/js/*.js`), porque la URL que llama el front suele ser la pista más rápida.
2. **Cambios mínimos y explicados.** Muestra el diff y la razón. No reformatees archivos enteros: los archivos tienen finales de línea CRLF/LF mezclados, y git ya muestra diffs enormes por eso.
3. **La base de datos es de producción.** No ejecutes `migrate`, `migrate:fresh`, `db:seed` ni SQL de escritura contra la base sin pedirlo explícitamente. Las migraciones del repo **no** reflejan el esquema real (faltan `almacen.*`, `pedidos_tem`, vistas…). Para probar cambios de esquema, usa una copia local restaurada del backup.
4. **Operaciones que tocan varias tablas** (marcar LISTO + insertar salida, anular pedido + borrar salida): envuélvelas en `DB::transaction(...)`, porque hoy no lo están.
5. **Verifica.** `php artisan route:list`, `php -l archivo.php` y, si hace falta, probar la pantalla en `http://<host-laragon>/`. No hay tests propios: los de `tests/Feature` son los de Jetstream por defecto.
6. **Documentos para el usuario**: en español, con texto de 11 pt como mínimo si se genera un PDF/Word.

## Comandos útiles

```bash
php artisan route:list | grep almacen        # rutas de un módulo
php artisan list inventario                  # comandos propios
php -l app/Http/Controllers/almacen/InventarioBarraController.php
php artisan optimize:clear                    # si las rutas o vistas parecen viejas
```

Las tareas programadas se piensan como **Tareas de Windows** (23:00 y 05:00), no con `schedule:run` (el `Kernel::schedule` está vacío).
