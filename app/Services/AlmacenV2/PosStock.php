<?php

namespace App\Services\AlmacenV2;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Puente entre el POS (barra / cocina / anulaciones) y el esquema almacen_v2.
 *
 * Regla de oro: NUNCA interrumpe al POS. Si almacen_v2 falla (o el esquema
 * aun no existe) se escribe en storage/logs/laravel.log y la venta sigue.
 */
class PosStock
{
    /**
     * Descuenta del almacen_v2 el item marcado como LISTO.
     * Devuelve un texto de aviso (HTML corto) o '' si no hay nada que avisar.
     *
     * @param int         $idDetalle  pedido_detalle_temp.id
     * @param int|null    $mesa       numero de mesa (define la barra)
     * @param string|null $lugar      carta.cocina (COCINA_1 / COCINA_2) para cocina
     */
    public static function consumo($idDetalle, $mesa = null, $lugar = null)
    {
        try {
            $det = DB::table('pedido_detalle_temp')->select('id_pro', 'cant')->where('id', $idDetalle)->first();
            if (!$det) {
                return '';
            }

            $r = DB::transaction(function () use ($idDetalle, $det, $mesa, $lugar) {
                return DB::selectOne(
                    'SELECT * FROM almacen_v2.registrar_pos(?, ?, ?, ?, ?, ?)',
                    [$idDetalle, $det->id_pro, $det->cant, $mesa, $lugar, Auth::id()]
                );
            });

            if ($r && $r->resultado === 'OK' && $r->stock !== null && (float) $r->stock < 0) {
                return 'Stock negativo en ' . $r->ubicacion . ': ' . $r->producto
                     . ' = ' . (float) $r->stock . '<br>Revisar transferencias / conteo.';
            }
            return '';
        } catch (\Throwable $e) {
            Log::warning('almacen_v2 consumo id_detalle=' . $idDetalle . ': ' . $e->getMessage());
            return '';
        }
    }

    /**
     * Devuelve al stock lo descontado por un item LISTO que se anula.
     */
    public static function anular($idDetalle, $motivo = null)
    {
        try {
            DB::transaction(function () use ($idDetalle, $motivo) {
                DB::select(
                    'SELECT almacen_v2.anular_por_ref(?, ?, ?)',
                    [$idDetalle, Auth::id(), $motivo ? mb_substr($motivo, 0, 250) : 'ANULADO EN POS']
                );
            });
        } catch (\Throwable $e) {
            Log::warning('almacen_v2 anular id_detalle=' . $idDetalle . ': ' . $e->getMessage());
        }
    }
}
