<?php

namespace App\Http\Controllers\almacen_v2;

use Illuminate\Support\Facades\DB;

/**
 * Utilidades comunes de los controladores de almacen_v2.
 */
trait AlmacenV2Helpers
{
    /** Codigos de ubicacion validos, por area. */
    protected function ubicaciones($area = null)
    {
        $q = DB::table('almacen_v2.ubicaciones')->where('activa', true)->orderBy('id');
        if ($area) {
            $q->where('area', $area);
        }
        return $q->get();        
    }

    /** Dia operativo de hoy segun hora_corte (Y-m-d). */
    protected function hoy()
    {
        return DB::selectOne('SELECT almacen_v2.fn_hoy()::text AS d')->d;
    }

    /** 'd-m-Y' (datepicker) -> 'Y-m-d'. Sin fecha = dia operativo de hoy. */
    protected function dia($fch)
    {
        return $fch ? date('Y-m-d', strtotime($fch)) : $this->hoy();
    }

    /**
     * Convierte la excepcion de PostgreSQL en un mensaje corto para el usuario.
     * Las funciones de almacen_v2 lanzan mensajes con prefijo: STOCK_INSUFICIENTE: ...
     */
    protected function msgError(\Throwable $e)
    {
        $m = $e->getMessage();
        if (preg_match('/((?:STOCK_INSUFICIENTE|CANTIDAD_INVALIDA|TRANSFERENCIA|AREA_DISTINTA|UBICACION_INVALIDA|UBICACION_INACTIVA|PRODUCTO_NO_EXISTE|TIPO_INVALIDO|MOVIMIENTO_[A-Z_]+):[^\n]*?)(?:\s+CONTEXT:|\s+\(SQL:|\n|$)/', $m, $x)) {
            return $x[1];
        }
        if (strpos($m, '23505') !== false) {
            return 'Registro duplicado: ya existe un producto con ese nombre o ese item de carta ya esta vinculado.';
        }
        return 'Error de base de datos.';
    }

    protected function badgeEstado($estado, $motivo = null)
    {
        if ($estado === 'ANULADO') {
            $t = htmlspecialchars((string) $motivo, ENT_QUOTES);
            return "<span class='badge badge-danger' title='{$t}'>ANULADO</span>";
        }
        return "<span class='badge badge-success'>ACTIVO</span>";
    }
}
