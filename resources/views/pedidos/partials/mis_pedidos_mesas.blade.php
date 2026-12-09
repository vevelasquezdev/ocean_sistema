{{-- Tarjetas de mesas para "Mis pedidos" (solo lectura) --}}
@if ($mesas->isEmpty())
    <div class="alert alert-info">
        <i class="fal fa-info-circle mr-1"></i>
        {{ $esMozo ? 'No tienes mesas abiertas en este momento.' : 'No hay mesas ocupadas.' }}
    </div>
@else
    <div class="row">
        @foreach ($mesas as $m)
            <div class="col-md-6 col-xl-4">
                <div class="panel">
                    <div class="panel-hdr {{ $m->listos ? 'bg-success-50' : '' }}">
                        <h2>
                            <b class="fs-lg">Mesa {{ $m->mesa }}</b>
                            @if (!$esMozo) <small class="ml-2 text-muted">{{ $m->mozo }}</small> @endif
                        </h2>
                        <div class="panel-toolbar">
                            @if ($m->listos)
                                <span class="badge badge-success mr-1" title="Pedidos listos para llevar">{{ $m->listos }} listo(s)</span>
                            @endif
                            @if ($m->espera)
                                <span class="badge badge-warning" title="Pedidos en preparación">{{ $m->espera }} en espera</span>
                            @endif
                        </div>
                    </div>
                    <div class="panel-container show">
                        <div class="panel-content p-0">
                            <div class="d-flex justify-content-between px-3 py-2 border-bottom fs-sm text-muted">
                                <span><i class="fal fa-clock mr-1"></i>
                                    Abierta {{ $m->fecha ? date('h:i a', strtotime($m->fecha)) : '-' }}
                                    @if ($m->minutos !== null) ({{ $m->minutos }} min) @endif
                                </span>
                                <span>Consumo: <b class="text-dark">S/ {{ number_format($m->total, 2) }}</b></span>
                            </div>
                            <table class="table table-sm mb-0">
                                <tbody>
                                    @forelse ($m->items as $it)
                                        @php
                                            if ($it->orden === 'NO') { $badge = 'secondary'; $est = 'SIN ENVIAR'; }
                                            elseif ($it->est_detalle === 'ANULADO') { $badge = 'danger'; $est = 'ANULADO'; }
                                            elseif ($it->est_detalle === 'LISTO') { $badge = 'success'; $est = 'LISTO'; }
                                            else { $badge = 'warning'; $est = 'EN ESPERA'; }
                                            $espera = $est === 'EN ESPERA' ? (int) floor(($ahora - strtotime($it->fechahora_detalle)) / 60) : null;
                                        @endphp
                                        <tr class="{{ $est === 'ANULADO' ? 'fila-anulada' : '' }}">
                                            <td class="text-center fw-700" style="width: 40px">{{ $it->cant }}</td>
                                            <td class="{{ $est === 'ANULADO' ? 'tachado' : '' }}">
                                                {{ $it->des_pro }}
                                                <br><small class="text-muted">
                                                    {{ $it->cocina === 'BARRA' ? 'Barra' : 'Cocina' }}
                                                    &middot; pedido {{ date('h:i a', strtotime($it->fechahora_detalle)) }}
                                                    @if ($it->comentario) &middot; <i>{{ $it->comentario }}</i> @endif
                                                </small>
                                            </td>
                                            <td class="text-right" style="width: 105px">
                                                <span class="badge badge-{{ $badge }}">{{ $est }}</span>
                                                @if ($espera !== null)
                                                    <br><small class="{{ $espera >= 15 ? 'text-danger fw-700' : 'text-muted' }}">{{ $espera }} min</small>
                                                @elseif ($est === 'LISTO' && $it->tiempo_preparacion)
                                                    <br><small class="text-muted">{{ date('h:i a', strtotime($it->tiempo_preparacion)) }}</small>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td class="text-muted text-center">Mesa abierta sin pedidos.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
