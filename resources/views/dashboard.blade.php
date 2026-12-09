@extends('layouts.app')
@section('titulo')
    {{ __('Dashboard') }}
@endsection

@php
    $soles = function ($v) {
        return 'S/ ' . number_format((float) $v, 2);
    };
    $fechaJornada = date('d/m/Y', strtotime($jornada));
@endphp

@section('contenido')
    <style>
        .acceso {
            display: block;
            text-align: center;
            padding: 1.25rem .5rem;
            border-radius: 8px;
            background: #fff;
            border: 1px solid #e5e5e5;
            color: inherit;
            transition: box-shadow .15s, transform .15s;
            height: 100%;
        }

        .acceso:hover {
            text-decoration: none;
            box-shadow: 0 4px 14px rgba(0, 0, 0, .12);
            transform: translateY(-2px);
        }

        .acceso i {
            font-size: 2.4rem;
            display: block;
            margin-bottom: .5rem;
        }

        .acceso span {
            font-weight: 600;
            letter-spacing: .3px;
        }

        .kpi {
            position: relative;
            overflow: hidden;
            border-radius: 8px;
            padding: 1rem 1.1rem;
            color: #fff;
            height: 100%;
        }

        .kpi .valor {
            font-size: 1.9rem;
            font-weight: 600;
            line-height: 1.1;
        }

        .kpi .etiqueta {
            opacity: .9;
            font-size: .85rem;
        }

        .kpi .extra {
            opacity: .85;
            font-size: .78rem;
            margin-top: .25rem;
        }

        .kpi>i {
            position: absolute;
            right: -6px;
            bottom: -10px;
            font-size: 5rem;
            opacity: .15;
        }

        .barra-dato {
            height: 8px;
            border-radius: 4px;
            background: #e9ecef;
        }

        .barra-dato>div {
            height: 8px;
            border-radius: 4px;
        }

        .tabla-dash td,
        .tabla-dash th {
            padding: .45rem .6rem;
            vertical-align: middle;
        }
    </style>

    {{-- ENCABEZADO --}}
    <div class="d-flex flex-wrap align-items-center mb-3">
        <div class="mr-auto">
            <h1 class="subheader-title mb-0">
                <i class="fal fa-home mr-1"></i> Hola, {{ Auth::user()->name }}
                <span class="badge badge-primary fs-sm align-middle ml-1">{{ $rol }}</span>
            </h1>
            <small class="text-muted">Jornada del {{ $fechaJornada }} (desde las 05:00) &middot; actualizado {{ date('h:i a') }}</small>
        </div>
        <button onclick="location.reload();" class="btn btn-sm btn-outline-primary"><i class="fal fa-sync mr-1"></i> Actualizar</button>
    </div>


    {{-- INDICADORES --}}
    <div class="row">
        @if ($ver['dinero'])
            <div class="col-sm-6 col-xl-3 mb-3">
                <div class="kpi bg-success-500">
                    <div class="etiqueta">Ventas de la caja actual</div>
                    <div class="valor">{{ $soles($ventas['ventas']) }}</div>
                    <div class="extra">{{ $ventas['cobros'] }} cobros &middot; ticket promedio {{ $soles($ventas['ticket']) }}</div>
                    <i class="fal fa-dollar-sign"></i>
                </div>
            </div>
        @endif

        @if ($rol === 'MOZO')
            <div class="col-sm-6 col-xl-3 mb-3">
                <div class="kpi bg-primary-500">
                    <div class="etiqueta">Mis mesas ocupadas</div>
                    <div class="valor">{{ count($mesas['mias']) }}</div>
                    <div class="extra">{{ count($mesas['mias']) ? 'Mesas: ' . implode(', ', $mesas['mias']) : 'Ninguna por ahora' }}</div>
                    <i class="fal fa-th-large"></i>
                </div>
            </div>
        @elseif ($ver['mesas'])
            <div class="col-sm-6 col-xl-3 mb-3">
                <div class="kpi bg-primary-500">
                    <div class="etiqueta">Mesas ocupadas</div>
                    <div class="valor">{{ $mesas['ocupadas'] }} <small class="fs-md">/ {{ $mesas['total'] }}</small></div>
                    <div class="extra">{{ $mesas['libres'] }} libres</div>
                    <i class="fal fa-th-large"></i>
                </div>
            </div>
        @endif

        @if ($ver['barra'] || $rol === 'MOZO')
            <div class="col-sm-6 col-xl-3 mb-3">
                <div class="kpi bg-info-500">
                    <div class="etiqueta">{{ $rol === 'MOZO' ? 'Mis pedidos en espera' : 'Pedidos en espera' }} &middot; Barra</div>
                    <div class="valor">{{ $cola['BARRA']['espera'] }}</div>
                    <div class="extra">
                        {{ $cola['BARRA']['listos'] }} listos hoy
                        @if ($cola['BARRA']['min'] !== null)
                            &middot; el más antiguo espera {{ $cola['BARRA']['min'] }} min
                        @endif
                    </div>
                    <i class="fal fa-glass-martini"></i>
                </div>
            </div>
        @endif
        @if ($ver['cocina'] || $rol === 'MOZO')
            <div class="col-sm-6 col-xl-3 mb-3">
                <div class="kpi bg-warning-600">
                    <div class="etiqueta">{{ $rol === 'MOZO' ? 'Mis pedidos en espera' : 'Pedidos en espera' }} &middot; Cocina</div>
                    <div class="valor">{{ $cola['COCINA']['espera'] }}</div>
                    <div class="extra">
                        {{ $cola['COCINA']['listos'] }} listos hoy
                        @if ($cola['COCINA']['min'] !== null)
                            &middot; el más antiguo espera {{ $cola['COCINA']['min'] }} min
                        @endif
                    </div>
                    <i class="fal fa-utensils"></i>
                </div>
            </div>
        @endif

        @if ($ver['almacen'] && !$ver['dinero'])
            <div class="col-sm-6 col-xl-3 mb-3">
                <div class="kpi {{ $almacen['negativos'] ? 'bg-danger-400' : 'bg-fusion-300' }}">
                    <div class="etiqueta">Alertas de almacén</div>
                    <div class="valor">{{ $almacen['negativos'] + $almacen['bajo_minimo'] }}</div>
                    <div class="extra">{{ $almacen['negativos'] }} en negativo &middot; {{ $almacen['bajo_minimo'] }} bajo el mínimo</div>
                    <i class="fal fa-boxes"></i>
                </div>
            </div>
        @endif
    </div>

    <div class="row">
        {{-- CAJA (gerencia con montos, CAJA sin montos) --}}
        @if ($ver['caja_estado'])
            <div class="col-lg-6 col-xl-4">
                <div class="panel">
                    <div class="panel-hdr">
                        <h2><i class="fal fa-money-bill-alt mr-2"></i> Caja</h2>
                    </div>
                    <div class="panel-container show">
                        <div class="panel-content">
                            @if ($caja['abierta'])
                                <p class="mb-2">
                                    <span class="badge badge-success"><i class="fal fa-lock-open mr-1"></i> ABIERTA</span>
                                    desde {{ date('d/m h:i a', strtotime($caja['abierta']->fch_apertura)) }}
                                    por {{ $caja['abierta']->user_apertura }}
                                </p>
                                @if ($ver['dinero'])
                                    <table class="table table-sm tabla-dash mb-0">
                                        <tr>
                                            <td>Monto inicial</td>
                                            <td class="text-right">{{ $soles($caja['abierta']->monto_inicial) }}</td>
                                        </tr>
                                        <tr>
                                            <td>Ventas cobradas</td>
                                            <td class="text-right">{{ $soles($ventas['ventas']) }}</td>
                                        </tr>
                                        <tr>
                                            <td>Egresos</td>
                                            <td class="text-right">- {{ $soles($ventas['egresos']) }}</td>
                                        </tr>
                                        <tr class="fw-700">
                                            <td>Saldo esperado al cierre</td>
                                            <td class="text-right">{{ $soles($ventas['saldo']) }}</td>
                                        </tr>
                                    </table>
                                @else
                                    <p class="text-muted mb-0">Mesas pendientes de cobro: <b>{{ $mesas['ocupadas'] }}</b></p>
                                @endif
                            @else
                                <p class="mb-2"><span class="badge badge-secondary"><i class="fal fa-lock mr-1"></i> CERRADA</span></p>
                                @if ($caja['ultima'])
                                    <p class="text-muted mb-0">
                                        Último cierre: {{ date('d/m h:i a', strtotime($caja['ultima']->fch_cierre)) }} por {{ $caja['ultima']->user_cierre }}
                                        @if ($ver['dinero'])
                                            &middot; total {{ $soles($caja['ultima']->monto_total) }}
                                        @endif
                                    </p>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if ($ver['dinero'])
            {{-- FORMAS DE PAGO --}}
            <div class="col-lg-6 col-xl-4">
                <div class="panel">
                    <div class="panel-hdr">
                        <h2><i class="fal fa-credit-card mr-2"></i> Formas de pago (caja actual)</h2>
                    </div>
                    <div class="panel-container show">
                        <div class="panel-content">
                            @forelse ($ventas['formas'] as $f)
                                @php $pct = $ventas['ventas'] > 0 ? round($f['monto'] * 100 / $ventas['ventas']) : 0; @endphp
                                <div class="d-flex justify-content-between">
                                    <span>{{ $f['nombre'] }}</span>
                                    <span><b>{{ $soles($f['monto']) }}</b> <small class="text-muted">({{ $pct }}%)</small></span>
                                </div>
                                <div class="barra-dato mb-2" title="{{ $f['nombre'] }}: {{ $soles($f['monto']) }} ({{ $pct }}%)">
                                    <div class="bg-success-400" style="width: {{ $pct }}%"></div>
                                </div>
                            @empty
                                <p class="text-muted mb-0">Aún no hay cobros en la caja actual.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- ULTIMOS 7 DIAS --}}
            <div class="col-lg-6 col-xl-4">
                <div class="panel">
                    <div class="panel-hdr">
                        <h2><i class="fal fa-calendar-alt mr-2"></i> Ventas últimos 7 días</h2>
                    </div>
                    <div class="panel-container show">
                        <div class="panel-content">
                            @php $maxDia = max(array_column($semana, 'total')) ?: 1; @endphp
                            @foreach ($semana as $s)
                                <div class="d-flex align-items-center mb-1" title="{{ $s['dia'] }}: {{ $soles($s['total']) }} en {{ $s['cobros'] }} cobros">
                                    <span style="width: 72px" class="fs-sm">{{ $s['dia'] }}</span>
                                    <div class="barra-dato flex-grow-1 mx-2">
                                        <div class="bg-primary-400" style="width: {{ round(($s['total'] * 100) / $maxDia) }}%"></div>
                                    </div>
                                    <span style="width: 95px" class="text-right fs-sm fw-500">{{ $soles($s['total']) }}</span>
                                </div>
                            @endforeach
                            <small class="text-muted">Por jornada (de 05:00 a 05:00), sin anulados.</small>
                        </div>
                    </div>
                </div>
            </div>

            {{-- VENTAS POR MOZO --}}
            <div class="col-lg-6 col-xl-4">
                <div class="panel">
                    <div class="panel-hdr">
                        <h2><i class="fal fa-id-badge mr-2"></i> Ventas por mozo (caja actual)</h2>
                    </div>
                    <div class="panel-container show">
                        <div class="panel-content p-0">
                            <table class="table table-sm table-hover tabla-dash mb-0">
                                <thead class="bg-primary-50">
                                    <tr>
                                        <th>Mozo</th>
                                        <th class="text-center">Cobros</th>
                                        <th class="text-right">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($por_mozo as $m)
                                        <tr>
                                            <td>{{ $m->mozo }}</td>
                                            <td class="text-center">{{ $m->cobros }}</td>
                                            <td class="text-right">{{ $soles($m->total) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-muted text-center">Sin cobros todavía.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TOP PRODUCTOS --}}
            <div class="col-lg-6 col-xl-4">
                <div class="panel">
                    <div class="panel-hdr">
                        <h2><i class="fal fa-trophy mr-2"></i> Más pedidos de la jornada</h2>
                    </div>
                    <div class="panel-container show">
                        <div class="panel-content p-0">
                            <table class="table table-sm table-hover tabla-dash mb-0">
                                <thead class="bg-primary-50">
                                    <tr>
                                        <th>Producto</th>
                                        <th class="text-center">Cant.</th>
                                        <th class="text-right">Importe</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($top as $t)
                                        <tr>
                                            <td>{{ $t->des_pro }} <small class="text-muted">{{ $t->cocina === 'BARRA' ? 'Barra' : 'Cocina' }}</small></td>
                                            <td class="text-center fw-500">{{ $t->cant }}</td>
                                            <td class="text-right">{{ $soles($t->total) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-muted text-center">Sin pedidos en la jornada.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ELIMINADOS --}}
            <div class="col-lg-6 col-xl-4">
                <div class="panel">
                    <div class="panel-hdr">
                        <h2><i class="fal fa-trash-alt mr-2"></i> Eliminados de la jornada</h2>
                        <div class="panel-toolbar"><a href="{{ route('eliminados.index') }}" class="btn btn-xs btn-outline-secondary">Ver todo</a></div>
                    </div>
                    <div class="panel-container show">
                        <div class="panel-content p-0">
                            <div class="px-3 pt-2 pb-1">
                                <b>{{ $eliminados['n'] }}</b> eliminaciones &middot; <b>{{ $eliminados['items'] }}</b> ítems &middot;
                                <b class="{{ $eliminados['monto'] > 0 ? 'text-danger' : '' }}">{{ $soles($eliminados['monto']) }}</b>
                            </div>
                            <table class="table table-sm tabla-dash mb-0">
                                <tbody>
                                    @forelse ($eliminados['ultimos'] as $e)
                                        <tr>
                                            <td class="fs-sm">{{ date('h:i a', strtotime($e->fch_elim)) }}</td>
                                            <td class="fs-sm">Mesa {{ $e->id_mesa }} &middot; {{ $e->cant }} {{ $e->des_pro }}<br>
                                                <small class="text-muted">{{ $e->mozo }} &middot; {{ $e->razon }}</small>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td class="text-muted text-center">Nada eliminado hoy.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- ALERTAS ALMACEN --}}
        @if ($ver['almacen'])
            <div class="col-lg-6 col-xl-4">
                <div class="panel">
                    <div class="panel-hdr">
                        <h2><i class="fal fa-boxes mr-2"></i> Alertas de almacén</h2>
                        @if ($ver['almacen_links'])
                            <div class="panel-toolbar"><a href="{{ route('almv2.stock') }}" class="btn btn-xs btn-outline-secondary">Ir a stock</a></div>
                        @endif
                    </div>
                    <div class="panel-container show">
                        <div class="panel-content p-0">
                            <div class="px-3 pt-2 pb-1">
                                <span class="badge badge-danger"><i class="fal fa-exclamation-triangle mr-1"></i> {{ $almacen['negativos'] }} en negativo</span>
                                <span class="badge badge-warning ml-1"><i class="fal fa-arrow-down mr-1"></i> {{ $almacen['bajo_minimo'] }} bajo el mínimo</span>
                            </div>
                            <table class="table table-sm tabla-dash mb-0">
                                <tbody>
                                    @forelse ($almacen['lista'] as $a)
                                        <tr style="background: {{ $a->tipo === 'negativo' ? '#fde2e2' : '#fff3c4' }}">
                                            <td class="fs-sm">{{ $a->nombre }}<br><small class="text-muted">{{ $a->ubicacion }}</small></td>
                                            <td class="text-right fs-sm">
                                                <b>{{ (float) $a->cantidad }}</b>
                                                @if ((float) $a->minimo > 0)
                                                    <small class="text-muted">/ mín. {{ (float) $a->minimo }}</small>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td class="text-muted text-center">{{ $almacen['ok'] ? 'Todo en orden.' : 'Almacén V2 no disponible.' }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
    {{-- ACCESOS DIRECTOS --}}
    <div class="row">
        @if ($ver['mesas'])
            <div class="col-6 col-md-4 col-xl-2 mb-3">
                <a href="{{ route('vwmesas') }}" class="acceso"><i class="fal fa-th-large color-primary-500"></i><span>Mesas</span></a>
            </div>
        @endif
        @if ($ver['mis_pedidos'])
            <div class="col-6 col-md-4 col-xl-2 mb-3">
                <a href="{{ route('mispedidos') }}" class="acceso"><i class="fal fa-clipboard color-info-500"></i><span>Mis pedidos</span></a>
            </div>
        @endif
        @if ($ver['barra'])
            <div class="col-6 col-md-4 col-xl-2 mb-3">
                <a href="{{ route('barra.index') }}" class="acceso"><i class="fal fa-glass-martini color-info-500"></i><span>Barra</span></a>
            </div>
        @endif
        @if ($ver['cocina'])
            <div class="col-6 col-md-4 col-xl-2 mb-3">
                <a href="{{ route('cocina.index') }}" class="acceso"><i class="fal fa-utensils color-warning-600"></i><span>Cocina</span></a>
            </div>
        @endif
        @if ($ver['caja_link'])
            <div class="col-6 col-md-4 col-xl-2 mb-3">
                <a href="{{ route('apecierrecaja.index') }}" class="acceso"><i class="fal fa-money-bill-alt color-success-500"></i><span>Caja</span></a>
            </div>
        @endif
        @if ($ver['almacen_links'])
            <div class="col-6 col-md-4 col-xl-2 mb-3">
                <a href="{{ route('almv2.stock') }}" class="acceso"><i class="fal fa-boxes color-fusion-300"></i><span>Stock almacén</span></a>
            </div>
            <div class="col-6 col-md-4 col-xl-2 mb-3">
                <a href="{{ route('almv2.salidas') }}" class="acceso"><i class="fal fa-exchange color-fusion-300"></i><span>Transferencias</span></a>
            </div>
        @endif
        @if ($ver['gerencia'])
            <div class="col-6 col-md-4 col-xl-2 mb-3">
                <a href="{{ url('vwreportmovimientos') }}" class="acceso"><i class="fal fa-chart-line color-danger-400"></i><span>Reporte caja</span></a>
            </div>
        @endif
    </div>

    @if ($ver['dinero'])
        <p class="text-muted fs-sm">
            <i class="fal fa-users mr-1"></i> {{ $conteos['usuarios'] }} usuarios activos &middot;
            <i class="fal fa-address-book ml-2 mr-1"></i> {{ $conteos['clientes'] }} clientes registrados
        </p>
    @endif
@endsection

@push('scripts')
    <script>
        // refresca el panel cada 2 minutos mientras la pestana este visible
        setInterval(function() {
            if (!document.hidden) location.reload();
        }, 120000);
    </script>
@endpush
