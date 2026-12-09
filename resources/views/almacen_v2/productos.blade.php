@extends('layouts.app')
@section('titulo')
    Almacen V2 - Productos
@endsection

@section('contenido')
    <div class="row">
        <div class="col-md-12 col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2>Almacen - Productos</h2>
                </div>
                <div class="panel-container show">
                    <div class="panel-content">
                        <div class="alert alert-info">
                            Cada producto se vincula a un item de la <b>carta</b> por su código (no por el nombre).
                            Desactiva lo que no se controla por stock.
                        </div>
                        <div class="form-row mb-3">
                            <div class="col-auto">
                                <button onclick="OpenModal();" type="button" class="btn btn-primary">Nuevo producto</button>
                            </div>
                            <div class="col-auto">
                                <button onclick="importar('BARRA');" type="button" class="btn btn-success">Importar desde carta (Barra)</button>
                            </div>
                            <div class="col-auto">
                                <button onclick="importar('COCINA');" type="button" class="btn btn-outline-success">Importar desde carta (Cocina)</button>
                            </div>
                            <div class="col-auto d-flex align-items-center ml-3">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="ver_inactivos"
                                        onchange="$('#tablaProductos').DataTable().ajax.reload();">
                                    <label class="custom-control-label" for="ver_inactivos">Mostrar productos desactivados</label>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table id="tablaProductos" class="table table-bordered table-hover table-striped w-100">
                                <thead class="bg-primary-600">
                                    <tr>
                                        <th>ID</th>
                                        <th>Producto</th>
                                        <th>Unidad</th>
                                        <th>Área</th>
                                        <th>Carta vinculada</th>
                                        <th>Stock total</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="DlgProducto" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="dlg_form" onsubmit="return false;">
                    <div class="modal-header">
                        <h5 class="modal-title h4">.: PRODUCTO :.</h5>
                        <button onclick="close_modal();" type="button" class="close" aria-label="Close">
                            <span aria-hidden="true"><i class="fal fa-times"></i></span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="Dlg_id">
                        <div class="form-row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label" for="Dlg_carta">Item de carta (vínculo):</label>
                                <input type="hidden" id="Dlg_id_carta">
                                <div class="input-group">
                                    <input id="Dlg_carta" type="text" class="form-control text-uppercase" autocomplete="off"
                                        placeholder="Escribe para buscar en la carta">
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-secondary" type="button" onclick="quitar_carta();" title="Quitar vínculo">X</button>
                                    </div>
                                </div>
                                <div id="error_Dlg_id_carta" class="error_msg text-danger d-none"></div>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label" for="Dlg_nombre">Nombre:<span class="text-danger">*</span></label>
                                <input id="Dlg_nombre" type="text" class="form-control text-uppercase">
                                <div id="error_Dlg_nombre" class="error_msg text-danger d-none"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="Dlg_unidad">Unidad:<span class="text-danger">*</span></label>
                                <select id="Dlg_unidad" class="form-control">
                                    <option value="Unid.">Unid.</option>
                                </select>
                                <div id="error_Dlg_unidad" class="error_msg text-danger d-none"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="Dlg_area">Área:<span class="text-danger">*</span></label>
                                <select id="Dlg_area" class="form-control">
                                    <option value="BARRA">BARRA</option>
                                    <option value="COCINA">COCINA</option>
                                </select>
                                <div id="error_Dlg_area" class="error_msg text-danger d-none"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button onclick="close_modal();" type="button" class="btn btn-secondary">Cerrar</button>
                        <button onclick="guardar();" type="button" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @include('almacen_v2.partials.comun')
    <script>
        $(function() {
            $("#menu_almv2").addClass("active open");
            $("#submenu_almv2_productos").addClass("active");

            $('#tablaProductos').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                ajax: {
                    url: URL_V2 + "/productos/tabla",
                    data: function(d) {
                        d.inactivos = $('#ver_inactivos').is(':checked') ? 1 : 0;
                    }
                },
                columns: [{
                        data: 'id',
                        className: 'text-center'
                    },
                    {
                        data: 'nombre'
                    },
                    {
                        data: 'unidad'
                    },
                    {
                        data: 'area'
                    },
                    {
                        data: 'carta_txt',
                        name: 'carta'
                    },
                    {
                        data: 'stock_total',
                        className: 'text-center',
                        searchable: false
                    },
                    {
                        data: 'estado',
                        searchable: false
                    },
                    {
                        data: 'action',
                        searchable: false
                    },
                ],
                dom: dom_buttons_table,
                buttons: [{
                    extend: 'excelHtml5',
                    text: 'Excel',
                    className: 'btn-outline-success btn-sm mr-1',
                    exportOptions: {
                        columns: [0, 1, 2, 3, 5]
                    }
                }],
                lengthMenu: [
                    [50, 100, -1],
                    [50, 100, "All"]
                ],
                language: espanol,
                ordering: false,
            });
        });

        function recargar() {
            $('#tablaProductos').DataTable().ajax.reload(null, false);
        }

        function OpenModal() {
            close_modal();
            $("#DlgProducto").modal('show');
        }

        function close_modal() {
            $("#DlgProducto").modal('hide');
            $('.error_msg').addClass('d-none').text('');
            $("#dlg_form")[0].reset();
            $("#Dlg_id, #Dlg_id_carta").val('');
            $("#Dlg_area").prop('disabled', false);
        }

        function quitar_carta() {
            $("#Dlg_id_carta, #Dlg_carta").val('');
        }

        function guardar() {
            $('.error_msg').addClass('d-none').text('');
            MsgDlgLoadAjaxForm("dlg_form");
            $.ajax({
                url: URL_V2 + '/productos',
                type: 'POST',
                data: {
                    "_token": CSRF,
                    id: $("#Dlg_id").val(),
                    nombre: $("#Dlg_nombre").val(),
                    unidad: $("#Dlg_unidad").val(),
                    area: $("#Dlg_area").val(),
                    id_carta: $("#Dlg_id_carta").val()
                }
            }).done(function(data) {
                maquinge.notificaciones(data.msg, 'Almacen V2', 'success');
                recargar();
                MsgDlgLoadAjaxFinish("dlg_form");
                close_modal();
            }).fail(function(xhr) {
                mostrar_errores(xhr, 'Dlg_');
                MsgDlgLoadAjaxFinish("dlg_form");
            });
        }

        function getdata(id) {
            $.get(URL_V2 + '/productos/' + id + '/edit', function(p) {
                close_modal();
                $("#Dlg_id").val(p.id);
                $("#Dlg_nombre").val(p.nombre);
                $("#Dlg_unidad").val(p.unidad);
                $("#Dlg_area").val(p.area);
                $("#Dlg_id_carta").val(p.id_carta || '');
                $("#Dlg_carta").val(p.carta || '');
                $("#DlgProducto").modal('show');
            }).fail(function(xhr) {
                mostrar_errores(xhr, 'Dlg_');
            });
        }

        function toggle_activo(id) {
            $.post(URL_V2 + '/productos/' + id + '/activo', {
                "_token": CSRF
            }, function(data) {
                maquinge.notificaciones(data.msg, 'Almacen V2', 'success');
                recargar();
            }).fail(function(xhr) {
                mostrar_errores(xhr, 'Dlg_');
            });
        }

        function importar(area) {
            Swal.fire({
                title: "¿Importar productos de " + area + " desde la carta?",
                text: "Crea los que falten y vincula los que tengan el mismo nombre. No borra nada.",
                type: "question",
                showCancelButton: true,
                confirmButtonText: "Importar"
            }).then(function(result) {
                if (!result.value) return;
                $.post(URL_V2 + '/productos/importar-carta', {
                    "_token": CSRF,
                    area: area
                }, function(data) {
                    maquinge.notificaciones(data.msg, 'Almacen V2', 'success');
                    recargar();
                }).fail(function(xhr) {
                    mostrar_errores(xhr, 'Dlg_');
                });
            });
        }

        // Buscador de carta
        $('#Dlg_carta').typeahead({
            source: function(query, process) {
                objects = [];
                map = {};
                $.getJSON(URL_V2 + '/buscar-carta', {
                    query: query
                }, function(jsonData) {
                    $.each(jsonData, function(i, o) {
                        map[o.label] = o;
                        objects.push(o.label);
                    });
                    process(objects);
                });
            },
            items: 15,
            minLength: 2,
            delay: 300,
            updater: function(item) {
                var o = map[item];
                $('#Dlg_id_carta').val(o.id);
                if ($('#Dlg_nombre').val() == '') {
                    $('#Dlg_nombre').val(o.descripcion);
                }
                $('#Dlg_area').val(o.lugar == 'BARRA' ? 'BARRA' : 'COCINA');
                return o.descripcion;
            }
        });
    </script>
@endpush
