{{-- JS comun de las pantallas de almacen_v2 --}}
<style>
    /* Colores de alerta por fila (tonos pastel). En td para ganarle al rayado de la tabla. */
    table.dataTable tbody tr.fila-negativo > td { background-color: #fde2e2 !important; }
    table.dataTable tbody tr.fila-minimo > td   { background-color: #fff3c4 !important; }
    table.dataTable tbody tr > td.celda-alerta  { font-weight: bold; text-decoration: underline; }
    .leyenda-v2 { display: inline-flex; align-items: center; margin-right: 12px; font-size: 0.85rem; white-space: nowrap; }
    .leyenda-v2 .muestra { display: inline-block; width: 16px; height: 16px; margin-right: 5px; border: 1px solid #ccc; border-radius: 3px; }
</style>
<script>
    var URL_V2 = "{{ url('almacen-v2') }}";
    var CSRF = "{{ csrf_token() }}";

    // Muestra errores de validacion (422 con errors) junto a cada campo y el msg del servidor
    function mostrar_errores(xhr, prefijo) {
        var r = xhr.responseJSON || {};
        if (r.errors) {
            $.each(r.errors, function(key, value) {
                $('#error_' + prefijo + key).removeClass('d-none').text(value);
            });
        }
        maquinge.notificaciones(r.msg || (r.errors ? 'Revisa los datos del formulario.' : 'Error'), 'Almacen V2', 'error');
        initApp.playSound(asset + 'smartadmin/dist/media/sound', 'voice_alert');
    }

    // Anular un movimiento (pide motivo). Si es transferencia anula las dos partes.
    function anular_movimiento(id, alTerminar) {
        Swal.fire({
            title: "¿Anular el movimiento #" + id + "?",
            text: "El stock se revierte. El registro queda en el historial como ANULADO.",
            input: 'text',
            inputPlaceholder: 'Motivo de la anulación',
            type: "warning",
            showCancelButton: true,
            confirmButtonText: "Anular",
            inputValidator: function(v) { return !v ? 'Indica el motivo' : null; }
        }).then(function(result) {
            if (!result.value) return;
            $.post(URL_V2 + '/movimientos/' + id + '/anular', { "_token": CSRF, motivo: result.value }, function(data) {
                maquinge.notificaciones(data.msg, 'Almacen V2', 'success');
                if (alTerminar) alTerminar();
            }).fail(function(xhr) {
                mostrar_errores(xhr, '');
            });
        });
    }

    // Buscador de productos (typeahead).
    //  getUbicacion(): codigo de ubicacion para traer el stock ('' = sin stock)
    //  alElegir(obj):  {id, descripcion, unidad, area, stock}
    function buscador_productos(selector, getUbicacion, alElegir) {
        var mapa = {};
        $(selector).typeahead({
            source: function(query, process) {
                mapa = {};
                $.getJSON(URL_V2 + '/buscar-producto', { query: query, ubicacion: getUbicacion() }, function(data) {
                    var labels = [];
                    $.each(data, function(i, o) {
                        mapa[o.label] = o;
                        labels.push(o.label);
                    });
                    process(labels);
                });
            },
            items: 15,
            minLength: 2,
            delay: 300,
            updater: function(item) {
                alElegir(mapa[item]);
                return mapa[item].descripcion;
            }
        });
    }
</script>
