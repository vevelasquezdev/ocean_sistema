@extends('layouts.app')
@section('titulo')
    Mis pedidos
@endsection

@section('contenido')
    <div class="d-flex flex-wrap align-items-center mb-3">
        <div class="mr-auto">
            <h1 class="subheader-title mb-0"><i class="fal fa-clipboard mr-1"></i> {{ $esMozo ? 'Mis pedidos' : 'Pedidos por mesa' }}</h1>
            <small class="text-muted">
                {{ $esMozo ? 'Estado de los pedidos de tus mesas abiertas.' : 'Todas las mesas ocupadas.' }}
                Se actualiza solo cada 20 segundos &middot; <span id="hora_act"></span>
            </small>
        </div>
        <button onclick="cargar();" class="btn btn-sm btn-outline-primary"><i class="fal fa-sync mr-1"></i> Actualizar</button>
    </div>

    <div class="mb-3">
        <span class="badge badge-secondary">SIN ENVIAR</span> <small class="text-muted mr-2">aún no enviado a barra/cocina</small>
        <span class="badge badge-warning">EN ESPERA</span> <small class="text-muted mr-2">preparándose</small>
        <span class="badge badge-success">LISTO</span> <small class="text-muted mr-2">para llevar a la mesa</small>
        <span class="badge badge-danger">ANULADO</span> <small class="text-muted">no se cobra</small>
    </div>
    <style>
        tr.fila-anulada > td { background: #fde2e2 !important; color: #a1001c; }
        td.tachado { text-decoration: line-through; }
    </style>

    <div id="contenido_mesas">
        <div class="text-center text-muted p-5"><i class="fal fa-spinner fa-spin mr-1"></i> Cargando...</div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            $("#menu_mis_pedidos").addClass("active");
            cargar();
            setInterval(function() { if (!document.hidden) cargar(); }, 20000);
        });

        function cargar() {
            $.get("{{ url('mis-pedidos/contenido') }}", function(html) {
                $('#contenido_mesas').html(html);
                $('#hora_act').text('actualizado ' + new Date().toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit' }));
            }).fail(function() {
                maquinge.notificaciones('No se pudo actualizar. Revisa la conexión.', 'Mis pedidos', 'error');
            });
        }
    </script>
@endpush
