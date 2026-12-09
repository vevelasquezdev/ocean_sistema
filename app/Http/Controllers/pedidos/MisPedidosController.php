<?php

namespace App\Http\Controllers\pedidos;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * "Mis pedidos": el MOZO ve, solo para consulta, el estado de los pedidos de
 * las mesas que tiene abiertas. No puede cambiar estados (eso es de barra/cocina).
 * ADMINISTRADOR / ENCARGADO ven todas las mesas ocupadas, con el nombre del mozo.
 */
class MisPedidosController extends Controller
{
    public function index()
    {
        return view('pedidos.mis_pedidos', ['esMozo' => Auth::user()->rol === 'MOZO']);
    }

    /** HTML con las tarjetas de mesas (la vista lo recarga cada 20 segundos). */
    public function contenido()
    {
        $esMozo = Auth::user()->rol === 'MOZO';

        $q = DB::table('mesas as m')
            ->join('pedidos_tem as p', 'p.id', '=', 'm.id_pedido')
            ->leftJoin('users as u', 'u.id', '=', 'p.id_user')
            ->where('m.estado', 1)
            ->select('m.id as mesa', 'p.id as id_pedido', 'p.fecha', DB::raw("trim(u.name || ' ' || coalesce(u.surname, '')) as mozo"))
            ->orderBy('m.id');
        if ($esMozo) {
            $q->where('p.id_user', Auth::id());
        }
        $mesas = $q->get();

        $items = collect();
        if ($mesas->count()) {
            $items = DB::table('vw_detalle_temp')
                ->whereIn('id', $mesas->pluck('id_pedido')->all())
                ->orderBy('id_detalle')
                ->get()
                ->groupBy('id');
        }

        $ahora = time();
        foreach ($mesas as $m) {
            $lista = $items->get($m->id_pedido, collect());
            $m->items     = $lista;
            $m->sin_enviar = $lista->where('orden', 'NO')->count();
            $m->espera    = $lista->where('orden', 'SI')->where('est_detalle', 'EN ESPERA')->count();
            $m->listos    = $lista->where('est_detalle', 'LISTO')->count();
            $m->total     = $lista->where('est_detalle', '!=', 'ANULADO')->sum('pre_tot'); // anulados no suman
            $m->minutos   = $m->fecha ? (int) floor(($ahora - strtotime($m->fecha)) / 60) : null;
        }

        return view('pedidos.partials.mis_pedidos_mesas', ['mesas' => $mesas, 'esMozo' => $esMozo, 'ahora' => $ahora]);
    }
}
