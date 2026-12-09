<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Panel de inicio. Cada rol ve solo lo que le sirve:
 *  - ADMINISTRADOR / ENCARGADO: todo (dinero, ventas, mozos, eliminados, almacen).
 *  - MOZO: sus mesas y sus pedidos.            - BAR / COCINA: su cola de pedidos.
 *  - CAJA: estado de caja y mesas por cobrar (sin montos).
 *  - ALMACEN: alertas de stock del Almacen V2.
 * La "jornada" empieza a las 05:00 (lo de madrugada cuenta para el dia anterior).
 */
class DashboardController extends Controller
{
    const HORA_CORTE = 5;

    public function index()
    {
        $user  = Auth::user();
        $rol   = $user->rol;
        $ver   = $this->permisos($rol);
        $desde = $this->inicioJornada();

        $d = [
            'rol'     => $rol,
            'ver'     => $ver,
            'jornada' => $desde,
            'mesas'   => $this->mesas($rol === 'MOZO' ? $user->id : null),
            'cola'    => $this->colaPedidos($desde, $rol === 'MOZO' ? $user->id : null),
        ];

        if ($ver['caja_estado']) {
            $d['caja'] = $this->estadoCaja();
        }
        if ($ver['dinero']) {
            $d['ventas']    = $this->ventasCajaActual();
            $d['por_mozo']  = $this->ventasPorMozo();
            $d['semana']    = $this->ventasUltimosDias(7);
            $d['top']       = $this->topProductos($desde, 10);
            $d['eliminados'] = $this->eliminados($desde);
            $d['conteos']   = [
                'usuarios' => DB::table('users')->where('active', 1)->count(),
                'clientes' => DB::table('clientes')->count(),
            ];
        }
        if ($ver['almacen']) {
            $d['almacen'] = $this->alertasAlmacen();
        }

        return view('dashboard', $d);
    }

    /** Que bloques ve cada rol. */
    private function permisos($rol)
    {
        $gerencia = in_array($rol, ['ADMINISTRADOR', 'ENCARGADO'], true);
        return [
            'gerencia'       => $gerencia,
            'dinero'         => $gerencia,
            'caja_estado'    => $gerencia || $rol === 'CAJA',
            'almacen'        => in_array($rol, ['ADMINISTRADOR', 'ENCARGADO', 'ALMACEN'], true),
            // las rutas de almacen solo dejan entrar a estos dos
            'almacen_links'  => in_array($rol, ['ADMINISTRADOR', 'ALMACEN'], true),
            'mesas'          => in_array($rol, ['ADMINISTRADOR', 'ENCARGADO', 'MOZO', 'CAJA'], true),
            'mis_pedidos'    => $rol === 'MOZO',
            // mismas reglas que las rutas: cada uno solo su area
            'barra'          => in_array($rol, ['ADMINISTRADOR', 'ENCARGADO', 'CAJA', 'BAR'], true),
            'cocina'         => in_array($rol, ['ADMINISTRADOR', 'ENCARGADO', 'CAJA', 'COCINA'], true),
            'caja_link'      => $gerencia || $rol === 'CAJA',
        ];
    }

    private function inicioJornada()
    {
        $hoy = date('Y-m-d');
        $dia = (int) date('G') < self::HORA_CORTE ? date('Y-m-d', strtotime('-1 day')) : $hoy;
        return $dia . ' ' . sprintf('%02d', self::HORA_CORTE) . ':00:00';
    }

    /** Mesas libres / ocupadas. Con $idMozo: solo las ocupadas por ese mozo. */
    private function mesas($idMozo)
    {
        $r = DB::selectOne("SELECT count(*) FILTER (WHERE estado = 1) AS ocupadas,
                                   count(*) FILTER (WHERE estado = 0) AS libres,
                                   count(*) AS total
                              FROM mesas");
        $mias = null;
        if ($idMozo) {
            $mias = DB::table('mesas')->where('estado', 1)->where('id_user', $idMozo)
                ->orderBy('id')->pluck('id')->all();
        }
        return ['ocupadas' => (int) $r->ocupadas, 'libres' => (int) $r->libres, 'total' => (int) $r->total, 'mias' => $mias];
    }

    /** Pedidos en espera y listos de la jornada, por barra/cocina. */
    private function colaPedidos($desde, $idMozo)
    {
        $q = DB::table('vw_detalle_temp')
            ->selectRaw("CASE WHEN cocina = 'BARRA' THEN 'BARRA' ELSE 'COCINA' END AS lugar,
                         count(*) FILTER (WHERE est_detalle = 'EN ESPERA') AS espera,
                         count(*) FILTER (WHERE est_detalle = 'LISTO') AS listos,
                         min(fechahora_detalle) FILTER (WHERE est_detalle = 'EN ESPERA') AS mas_antiguo")
            ->where('orden', 'SI')
            ->where('fechahora_detalle', '>=', $desde)
            ->groupBy('lugar');
        if ($idMozo) {
            $q->where('id_user', $idMozo);
        }
        $out = ['BARRA' => ['espera' => 0, 'listos' => 0, 'min' => null], 'COCINA' => ['espera' => 0, 'listos' => 0, 'min' => null]];
        foreach ($q->get() as $r) {
            $out[$r->lugar] = [
                'espera' => (int) $r->espera,
                'listos' => (int) $r->listos,
                // minutos que lleva esperando el pedido mas antiguo
                'min'    => $r->mas_antiguo ? (int) floor((time() - strtotime($r->mas_antiguo)) / 60) : null,
            ];
        }
        return $out;
    }

    private function estadoCaja()
    {
        $abierta = DB::table('vw_apertura_cierre')->where('est_ape_cierre', 'ABIERTO')
            ->orderByDesc('id_ape_cierre')->first();
        $ultima = $abierta ? null : DB::table('vw_apertura_cierre')->where('est_ape_cierre', 'CERRADO')
            ->orderByDesc('id_ape_cierre')->first();
        return ['abierta' => $abierta, 'ultima' => $ultima];
    }

    /**
     * Caja actual = movimientos en proceso (estado 0), los mismos que suma el cierre de caja.
     * Ventas = cobros de mesa (id_pedido) positivos; egresos = montos negativos.
     */
    private function ventasCajaActual()
    {
        $r = DB::selectOne("
            SELECT coalesce(sum(monto) FILTER (WHERE id_pedido IS NOT NULL AND monto > 0), 0) AS ventas,
                   count(*)              FILTER (WHERE id_pedido IS NOT NULL AND monto > 0)      AS cobros,
                   coalesce(sum(monto) FILTER (WHERE id_pedido IS NULL AND monto > 0), 0)     AS inicial_otros,
                   coalesce(-sum(monto) FILTER (WHERE monto < 0), 0)                          AS egresos,
                   coalesce(sum(monto), 0)                                                    AS saldo,
                   coalesce(sum(efectivo)      FILTER (WHERE id_pedido IS NOT NULL), 0) AS efectivo,
                   coalesce(sum(tarjeta)       FILTER (WHERE id_pedido IS NOT NULL), 0) AS tarjeta,
                   coalesce(sum(yape)          FILTER (WHERE id_pedido IS NOT NULL), 0) AS yape,
                   coalesce(sum(transferencia) FILTER (WHERE id_pedido IS NOT NULL), 0) AS transferencia,
                   coalesce(sum(credito)       FILTER (WHERE id_pedido IS NOT NULL), 0) AS credito,
                   coalesce(sum(cupon)         FILTER (WHERE id_pedido IS NOT NULL), 0) AS cupon
              FROM movimientos
             WHERE estado = 0");

        $formas = [];
        foreach (['efectivo' => 'Efectivo', 'tarjeta' => 'Tarjeta', 'yape' => 'Yape',
                  'transferencia' => 'Transferencia', 'credito' => 'Crédito', 'cupon' => 'Cupón'] as $k => $txt) {
            if ((float) $r->$k != 0) {
                $formas[] = ['nombre' => $txt, 'monto' => (float) $r->$k];
            }
        }
        usort($formas, function ($a, $b) { return $b['monto'] <=> $a['monto']; });

        $cobros = (int) $r->cobros;
        return [
            'ventas'  => (float) $r->ventas,
            'cobros'  => $cobros,
            'ticket'  => $cobros ? (float) $r->ventas / $cobros : 0,
            'egresos' => (float) $r->egresos,
            'saldo'   => (float) $r->saldo,
            'formas'  => $formas,
        ];
    }

    private function ventasPorMozo()
    {
        return DB::select("
            SELECT coalesce(trim(u.name || ' ' || coalesce(u.surname, '')), 'SIN MOZO') AS mozo,
                   count(*) AS cobros, sum(m.monto) AS total
              FROM movimientos m
              JOIN pedidos_tem p ON p.id = m.id_pedido
              LEFT JOIN users u ON u.id = p.id_user
             WHERE m.estado = 0 AND m.monto > 0
             GROUP BY 1
             ORDER BY total DESC");
    }

    /** Ventas cobradas por jornada (hora de corte), sin anulados. */
    private function ventasUltimosDias($n)
    {
        $rows = DB::select("
            SELECT (fch_emi - make_interval(hours => ?))::date AS dia, sum(monto) AS total, count(*) AS cobros
              FROM movimientos
             WHERE estado <> 2 AND id_pedido IS NOT NULL AND monto > 0
               AND fch_emi >= (current_date - ?::int) + make_interval(hours => ?)
             GROUP BY 1", [self::HORA_CORTE, $n - 1, self::HORA_CORTE]);
        $por = [];
        foreach ($rows as $r) {
            $por[$r->dia] = $r;
        }
        $dias = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
        $hoy = strtotime(substr($this->inicioJornada(), 0, 10));
        $out = [];
        for ($i = $n - 1; $i >= 0; $i--) {
            $f = date('Y-m-d', strtotime("-{$i} day", $hoy));
            $out[] = [
                'dia'    => $dias[date('w', strtotime($f))] . ' ' . date('d/m', strtotime($f)),
                'total'  => isset($por[$f]) ? (float) $por[$f]->total : 0,
                'cobros' => isset($por[$f]) ? (int) $por[$f]->cobros : 0,
            ];
        }
        return $out;
    }

    private function topProductos($desde, $n)
    {
        return DB::select("
            SELECT des_pro, cocina, sum(cant) AS cant, sum(pre_tot) AS total
              FROM vw_detalle_temp
             WHERE fechahora_detalle >= ?
               AND coalesce(est_detalle, '') <> 'ANULADO'
             GROUP BY des_pro, cocina
             ORDER BY cant DESC, total DESC
             LIMIT ?", [$desde, $n]);
    }

    private function eliminados($desde)
    {
        $res = DB::selectOne("SELECT count(*) AS n, coalesce(sum(cant), 0) AS items, coalesce(sum(pre_tot), 0) AS monto
                                FROM eliminados WHERE fch_elim >= ?", [$desde]);
        $ultimos = DB::table('vw_eliminados')->where('fch_elim', '>=', $desde)
            ->orderByDesc('fch_elim')->limit(5)->get();
        return ['n' => (int) $res->n, 'items' => (int) $res->items, 'monto' => (float) $res->monto, 'ultimos' => $ultimos];
    }

    /** Alertas del Almacen V2. Si el esquema no existe, no rompe el panel. */
    private function alertasAlmacen()
    {
        try {
            $r = DB::selectOne("
                SELECT count(*) FILTER (WHERE s.cantidad < 0) AS negativos,
                       count(*) FILTER (WHERE s.cantidad >= 0 AND s.minimo > 0 AND s.cantidad <= s.minimo) AS bajo_minimo
                  FROM almacen_v2.stock s
                  JOIN almacen_v2.productos p ON p.id = s.producto_id AND p.activo");
            $lista = DB::select("
                SELECT p.nombre, u.codigo AS ubicacion, s.cantidad, s.minimo,
                       CASE WHEN s.cantidad < 0 THEN 'negativo' ELSE 'minimo' END AS tipo
                  FROM almacen_v2.stock s
                  JOIN almacen_v2.productos p ON p.id = s.producto_id AND p.activo
                  JOIN almacen_v2.ubicaciones u ON u.id = s.ubicacion_id
                 WHERE s.cantidad < 0 OR (s.minimo > 0 AND s.cantidad <= s.minimo)
                 ORDER BY (s.cantidad < 0) DESC, s.cantidad - s.minimo, p.nombre
                 LIMIT 8");
            return ['ok' => true, 'negativos' => (int) $r->negativos, 'bajo_minimo' => (int) $r->bajo_minimo, 'lista' => $lista];
        } catch (\Throwable $e) {
            return ['ok' => false, 'negativos' => 0, 'bajo_minimo' => 0, 'lista' => []];
        }
    }
}
