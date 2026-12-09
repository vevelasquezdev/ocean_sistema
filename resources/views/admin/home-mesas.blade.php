@extends('layouts.app')
@section('titulo')
    Mesas
@endsection

@section('style_view')
    <style>
        /* ===== Modal de pedido (DlgOrdenPedido): solo diseño ===== */
        #DlgOrdenPedido .modal-content {
            border: 0;
        }

        #DlgOrdenPedido .op-header {
            background: #886ab5;
            color: #fff;
            border: 0;
            padding: 14px 18px;
            align-items: center;
        }

        #DlgOrdenPedido .op-header .close {
            color: #fff;
            opacity: .85;
            text-shadow: none;
            font-size: 1.6rem;
        }

        #DlgOrdenPedido .op-header .close:hover {
            opacity: 1;
        }

        #DlgOrdenPedido .op-mesa {
            background: #fff;
            color: #584475;
            border-radius: 12px;
            padding: 4px 14px 6px;
            text-align: center;
            min-width: 86px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .25);
        }

        #DlgOrdenPedido .op-mesa small {
            display: block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            color: #8a7aa8;
        }

        #DlgOrdenPedido .op-mesa input {
            border: 0;
            background: transparent;
            padding: 0;
            width: 70px;
            text-align: center;
            font-size: 32px;
            font-weight: 800;
            line-height: 1;
            color: #d1273c;
            height: auto;
        }

        #DlgOrdenPedido .op-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-left: 14px;
        }

        #DlgOrdenPedido .op-chip {
            background: rgba(255, 255, 255, .14);
            border-radius: 10px;
            padding: 4px 10px;
            min-width: 120px;
        }

        #DlgOrdenPedido .op-chip small {
            display: block;
            font-size: 10px;
            letter-spacing: .8px;
            opacity: .8;
            text-transform: uppercase;
        }

        #DlgOrdenPedido .op-chip small i {
            margin-right: 4px;
        }

        #DlgOrdenPedido .op-chip input {
            border: 0;
            background: transparent;
            color: #fff;
            padding: 0;
            height: auto;
            width: 100%;
            font-weight: 700;
            font-size: 14px;
            box-shadow: none;
        }

        #DlgOrdenPedido .op-chip input::placeholder {
            color: #ffe08a;
            opacity: 1;
        }

        #DlgOrdenPedido .op-chip.op-chip-comanda input {
            font-size: 18px;
            color: #ffe08a;
        }

        #DlgOrdenPedido .modal-body {
            background: #f5f4f9;
            padding: 14px;
        }

        #DlgOrdenPedido .op-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, .08);
            padding: 14px;
            margin-bottom: 12px;
        }

        #DlgOrdenPedido .op-card-title {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .6px;
            color: #584475;
            margin-bottom: 10px;
        }

        #DlgOrdenPedido .op-card-title i {
            margin-right: 6px;
        }

        #DlgOrdenPedido .op-label {
            font-size: 11px;
            font-weight: 700;
            color: #777;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        /* Buscador de producto */
        #DlgOrdenPedido .op-search {
            position: relative;
        }

        #DlgOrdenPedido .op-search>i {
            position: absolute;
            left: 12px;
            top: 12px;
            color: #9a8fb3;
            font-size: 16px;
            pointer-events: none;
            z-index: 2;
        }

        #DlgOrdenPedido .op-search input.typeahead {
            padding-left: 38px;
            height: 42px;
            font-size: 15px;
            font-weight: 600;
            border-radius: 8px;
        }

        #DlgOrdenPedido .op-search .typeahead.dropdown-menu {
            width: 100%;
            max-height: 320px;
            overflow-y: auto;
        }

        #DlgOrdenPedido .op-search .typeahead.dropdown-menu .dropdown-item {
            padding: 8px 12px;
            white-space: normal;
        }

        /* Cantidad +/- */
        #DlgOrdenPedido .op-qty .btn {
            width: 42px;
            font-size: 18px;
            font-weight: 700;
        }

        #DlgOrdenPedido .op-qty input {
            height: 42px;
            text-align: center;
            font-size: 18px;
            font-weight: 800;
        }

        #DlgOrdenPedido .op-qty input::-webkit-outer-spin-button,
        #DlgOrdenPedido .op-qty input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        #DlgOrdenPedido .op-qty input[type=number] {
            -moz-appearance: textfield;
        }

        #DlgOrdenPedido .op-precio {
            height: 42px;
            font-size: 16px;
            font-weight: 700;
            text-align: right;
            background: #f1eff6 !important;
        }

        #DlgOrdenPedido .op-btn-add {
            height: 46px;
            font-size: 16px;
            font-weight: 700;
            border-radius: 8px;
        }

        /* Acciones rápidas */
        #DlgOrdenPedido .op-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        #DlgOrdenPedido .op-actions .btn {
            flex: 1 1 130px;
            border-radius: 10px;
            padding: 9px 8px;
            font-weight: 700;
            font-size: 13px;
            text-align: center;
        }

        #DlgOrdenPedido .op-actions .btn i {
            display: block;
            font-size: 20px;
            margin-bottom: 3px;
        }

        /* Cliente */
        #DlgOrdenPedido .op-cliente.card {
            border-radius: 12px;
            overflow: hidden;
            border: 0;
            box-shadow: 0 1px 4px rgba(0, 0, 0, .08);
        }

        #DlgOrdenPedido .op-cliente .card-header {
            background: #fff;
        }

        #DlgOrdenPedido .op-cliente .card-title {
            color: #584475;
            font-weight: 700;
        }

        /* Tabla de productos */
        #DlgOrdenPedido .op-leyenda {
            font-size: 11px;
            color: #777;
        }

        #DlgOrdenPedido .op-leyenda .badge {
            font-size: 10px;
        }

        #DlgOrdenPedido #tableDynamic_ittems {
            margin-top: 0 !important;
            border-radius: 8px;
            overflow: hidden;
        }

        #DlgOrdenPedido #tableDynamic_ittems thead th {
            background: #ece7f4;
            color: #4a3a66;
            border-color: #ddd5ea;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .4px;
            vertical-align: middle;
        }

        #DlgOrdenPedido #tableDynamic_ittems tbody td {
            vertical-align: middle;
            font-size: 14px;
        }

        #DlgOrdenPedido #tableDynamic_ittems tbody td:nth-child(1) {
            font-weight: 800;
            font-size: 16px;
        }

        #DlgOrdenPedido #tableDynamic_ittems tbody td:nth-child(2) {
            font-weight: 600;
        }

        #DlgOrdenPedido #tableDynamic_ittems tbody td:nth-child(4) {
            font-weight: 700;
        }

        /* Pie con total */
        #DlgOrdenPedido .op-footer {
            background: #fff;
            border-top: 1px solid #e5e1ee;
            padding: 10px 16px;
        }

        #DlgOrdenPedido .op-total-box {
            line-height: 1.15;
        }

        #DlgOrdenPedido .op-total-box .op-total-lbl {
            font-size: 11px;
            font-weight: 700;
            color: #888;
            letter-spacing: .8px;
        }

        #DlgOrdenPedido .op-total-box .op-total {
            font-size: 28px;
            font-weight: 800;
            color: #2e7d32;
        }

        #DlgOrdenPedido .op-total-box .op-sub {
            font-size: 12px;
            color: #888;
        }

        #DlgOrdenPedido .op-total-box .op-sub span {
            font-weight: 700;
            color: #555;
        }

        #DlgOrdenPedido .op-footer .btn {
            font-weight: 700;
            border-radius: 10px;
            padding: 10px 18px;
        }

        #DlgOrdenPedido .op-footer .btn-lg {
            font-size: 15px;
        }

        @media (max-width: 767px) {
            #DlgOrdenPedido .modal-dialog {
                margin: 0;
            }

            #DlgOrdenPedido .op-chips {
                margin-left: 0;
                margin-top: 8px;
                width: 100%;
            }

            #DlgOrdenPedido .op-chip {
                flex: 1 1 45%;
                min-width: 0;
            }

            #DlgOrdenPedido .op-footer {
                flex-wrap: wrap;
            }

            #DlgOrdenPedido .op-footer .op-total-box {
                width: 100%;
                margin-bottom: 8px;
            }

            #DlgOrdenPedido .op-footer .op-botones {
                width: 100%;
                display: flex;
                gap: 6px;
            }

            #DlgOrdenPedido .op-footer .op-botones .btn {
                flex: 1;
                padding: 10px 6px;
            }
        }
    </style>
@endsection


@section('contenido')
    <div class="row">
        <div class="col-md-12 col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2>
                        <span class="fw-300"><i>Mesas</i></span>&nbsp;&nbsp;OceanClub
                    </h2>
                    <div class="panel-toolbar">
                        <button class="btn btn-panel" data-action="panel-collapse" data-toggle="tooltip" data-offset="0,10" data-original-title="Minimizar"></button>
                        <button class="btn btn-panel" data-action="panel-fullscreen" data-toggle="tooltip" data-offset="0,10"
                            data-original-title="Maximizar"></button>
                    </div>
                </div>
                <div class="panel-container show">
                    <div class="panel-content">
                        @foreach ($mesas as $mesa)
                            @if ($mesa->estado == 1 && isset($mesa->id_pedido))
                                <div class="btn-group d-inline-flex flex-column align-items-center" role="group">
                                    <a id="btnGroupVerticalDrop2" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" href="javascript:void(0);"
                                        class="btn btn-warning btn-lg btn-icon position-relative js-waves-off ml-2 mt-4 shadow-lg rounded"
                                        style="width: 67px; height: 67px; font-size: 25px;"
                                        data-template="<div class=&quot;tooltip&quot; role=&quot;tooltip&quot;><div class=&quot;tooltip-inner bg-dark&quot;></div></div>"
                                        data-toggle="tooltip" title="" data-original-title="{{ $mesa->rol }}: {{ $mesa->nombre }}">
                                        <i class="fas fa-utensils" style="position: absolute; top: 57%; left: 50%; transform: translate(-50%, -50%);"></i>
                                        <span class="badge border border-light rounded-pill bg-dark text-white position-absolute"
                                            style="top: 4px; left: 50%; transform: translateX(-50%); font-size: 14px; padding: 2px 7px;">{{ $mesa->id }}</span>
                                        <span class="badge badge-dark badge-pill text-white position-absolute"
                                            style="bottom: 4px; left: 50%; transform: translateX(-50%); max-width: 68px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 11px;"
                                            title="{{ $mesa->nombre }}">
                                            {{ explode(' ', trim($mesa->nombre))[0] }}
                                        </span>
                                    </a>
                                    <div class="dropdown-menu" aria-labelledby="btnGroupVerticalDrop2" x-placement="bottom-start"
                                        style="position: absolute; will-change: top, left; top: 37px; left: 0px;">
                                        <a class="dropdown-item" href="javascript:void(0);"
                                            onclick="OpenPedido({{ $mesa->id }},{{ $mesa->id_pedido }},{{ $mesa->id_user }},'{{ $mesa->rol }}')">Abrir
                                            Mesa</a>
                                    </div>
                                </div>
                            @elseif ($mesa->estado == 1)
                                <div class="btn-group d-inline-flex flex-column align-items-center" role="group">
                                    <a href="javascript:void(0);" class="btn btn-danger btn-lg btn-icon position-relative js-waves-off ml-2 mt-4 shadow-lg rounded"
                                        style="width: 67px; height: 67px; font-size: 25px;"
                                        data-template="<div class=&quot;tooltip&quot; role=&quot;tooltip&quot;><div class=&quot;tooltip-inner bg-dark&quot;></div></div>"
                                        data-toggle="tooltip" title="" data-original-title="Realizando pedido.">
                                        <i class="fas fa-bell" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);"></i>
                                        <span class="badge border border-light rounded-pill bg-success-700 text-white position-absolute"
                                            style="top: 4px; left: 50%; transform: translateX(-50%); font-size: 14px; padding: 2px 7px;">{{ $mesa->id }}</span>
                                        <span class="badge badge-dark badge-pill text-white position-absolute"
                                            style="bottom: 4px; left: 50%; transform: translateX(-50%); max-width: 68px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 11px;"
                                            title="{{ $mesa->nombre }}">
                                            {{ explode(' ', trim($mesa->nombre))[0] }}
                                        </span>
                                    </a>
                                </div>
                            @else
                                <div class="btn-group d-inline-flex flex-column align-items-center" role="group">
                                    <a id="btnGroupVerticalDrop1" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" href="javascript:void(0);"
                                        class="btn btn-outline-primary btn-lg btn-icon position-relative js-waves-off ml-2 mt-4 shadow-sm rounded"
                                        style="width: 67px; height: 67px; font-size: 25px;" title="Mesa Libre">
                                        <i class="fa fa-window-maximize" style="position: absolute; top: 65%; left: 50%; transform: translate(-50%, -50%);"></i>
                                        <span class="badge border border-light rounded-pill bg-success-700 text-white position-absolute"
                                            style="top: 4px; left: 50%; transform: translateX(-50%); font-size: 14px; padding: 2px 7px;">{{ $mesa->id }}</span>
                                    </a>
                                    <div class="dropdown-menu" aria-labelledby="btnGroupVerticalDrop1" x-placement="bottom-start"
                                        style="position: absolute; will-change: top, left; top: 37px; left: 0px;">
                                        <a class="dropdown-item" href="javascript:void(0);"
                                            onclick="OpenModal_temp({{ $mesa->id }},{{ $mesa->estado }})">Ocupar
                                            Mesa</a>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade default-example-modal-right-lg show" id="DlgOrdenPedido" tabindex="-1" role="dialog" style="display: none;" aria-hidden="true"
        data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-dialog-right modal-lg" style="max-width: 950px">
            <div class="modal-content">
                {{-- Encabezado: mesa, comanda, mozo y hora (mismos inputs/ids de siempre) --}}
                <div class="modal-header op-header flex-wrap">
                    <div class="d-flex align-items-center flex-wrap flex-grow-1">
                        <div class="op-mesa">
                            <small>MESA</small>
                            <input id="DlgOrdenPedido_txt_idMesa" type="text" class="form-control text-uppercase" readonly>
                            <div id="error_DlgOrdenPedido_txt_idMesa" class="error_msg text-danger d-none"></div>
                        </div>
                        <div class="op-chips">
                            <div class="op-chip op-chip-comanda">
                                <small><i class="fal fa-hashtag"></i>Comanda</small>
                                <input id="DlgOrdenPedido_txt_id_pedido" type="text" class="form-control text-uppercase" placeholder="NUEVA" readonly>
                                <input type="hidden" id="DlgOrdenPedido_txt_idPedidoTemp">
                            </div>
                            <div class="op-chip">
                                <small><i class="fal fa-user"></i>Mozo</small>
                                <input id="DlgOrdenPedido_txt_id_moso" type="text" class="form-control text-uppercase" value="{!! Auth::user()->name !!}"
                                    readonly>
                                <div id="error_DlgOrdenPedido_txt_id_moso" class="error_msg text-danger d-none"></div>
                                <input type="hidden" id="DlgOrdenPedido_txt_id_user_mesa">
                            </div>
                            <div class="op-chip">
                                <small><i class="fal fa-clock"></i>Fecha y hora</small>
                                <input id="DlgOrdenPedido_txt_fecha" type="text" class="form-control text-uppercase" readonly>
                                <div id="error_DlgOrdenPedido_txt_fecha" class="error_msg text-danger d-none"></div>
                            </div>
                        </div>
                    </div>
                    <button onclick="close_modal();" type="button" class="close ml-2" aria-label="Close">
                        <span aria-hidden="true"><i class="fal fa-times"></i></span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="dlg_form">
                        {{-- 1. Agregar producto --}}
                        <div class="op-card">
                            <div class="op-card-title"><i class="fal fa-cart-plus"></i>Agregar producto</div>
                            <div class="form-row">
                                <div class="col-12 col-md-6 mb-2">
                                    <div class="op-label">Producto</div>
                                    <div class="op-search">
                                        <i class="fal fa-search"></i>
                                        <input type="text" id="DlgOrdenPedido_txt_des_pro" placeholder="Buscar en la carta..."
                                            class="typeahead form-control text-uppercase" autocomplete="off" />
                                    </div>
                                    <input id="hidden_DlgOrdenPedido_id_carta" type="hidden" class="form-control text-uppercase" value="">
                                    <div id="error_DlgOrdenPedido_txt_des_pro" class="error_msg text-danger d-none"></div>
                                </div>
                                <div class="col-6 col-md-3 mb-2">
                                    <div class="op-label">Cantidad</div>
                                    <div class="input-group op-qty">
                                        <div class="input-group-prepend">
                                            <button type="button" class="btn btn-outline-secondary" onclick="opCantidad(-1);" title="Menos">&minus;</button>
                                        </div>
                                        <input id="DlgOrdenPedido_txt_cant" type="number" min="1" step="1"
                                            class="form-control text-uppercase pl-1 pr-1" value="1" required>
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-secondary" onclick="opCantidad(1);" title="Más">+</button>
                                        </div>
                                    </div>
                                    <div id="error_DlgOrdenPedido_txt_cant" class="error_msg text-danger d-none"></div>
                                </div>
                                <div class="col-6 col-md-3 mb-2">
                                    <div class="op-label">Precio unid. S/</div>
                                    <input id="DlgOrdenPedido_txt_pre_pro" type="text" class="form-control text-uppercase op-precio" placeholder="0.00"
                                        readonly>
                                    <div id="error_DlgOrdenPedido_txt_pre_pro" class="error_msg text-danger d-none"></div>
                                </div>
                                <div class="col-12 mt-1">
                                    <button type="button" onclick="add_item();" class="btn btn-success btn-block op-btn-add waves-effect waves-themed">
                                        <i class="fal fa-plus mr-2"></i>Agregar al pedido</button>
                                </div>
                            </div>
                        </div>

                        {{-- 2. Acciones rápidas --}}
                        <div class="op-card py-2">
                            <div class="op-actions">
                                <a href="javascript:void(0);" onclick="realizarPago();" class="btn btn-outline-success waves-effect waves-themed">
                                    <i class="fal fa-dollar-sign"></i>Cobrar
                                </a>
                                <a href="javascript:void(0);" id="btn_print_ticket" onclick="print_ticket();"
                                    class="btn btn-outline-primary waves-effect waves-themed">
                                    <i class="fal fa-print"></i>Imprimir ticket
                                </a>
                                <a href="javascript:void(0);" onclick="descuento();" class="btn btn-outline-info waves-effect waves-themed">
                                    <i class="fal fa-percent"></i>Descuento
                                </a>
                                <a href="javascript:void(0);" onclick="miselaneo();" class="btn btn-outline-warning waves-effect waves-themed">
                                    <i class="fal fa-tag"></i>Misceláneo
                                </a>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="col-md-12 mb-3">
                                <div class="accordion accordion-outline" id="js_demo_accordion-3">
                                    <div class="card op-cliente">
                                        <div class="card-header">
                                            <a href="javascript:void(0);" class="card-title collapsed pt-2 pb-2" data-toggle="collapse"
                                                data-target="#js_demo_accordion-3b" aria-expanded="false">
                                                <i class="fal fa-id-card"></i>&nbsp;&nbsp;Datos del cliente / factura
                                                <small class="text-muted ml-2">(opcional)</small>
                                                <span class="ml-auto">
                                                    <span class="collapsed-reveal">
                                                        <i class="fal fa-minus fs-xl"></i>
                                                    </span>
                                                    <span class="collapsed-hidden">
                                                        <i class="fal fa-plus fs-xl"></i>
                                                    </span>
                                                </span>
                                            </a>
                                        </div>
                                        <div id="js_demo_accordion-3b" class="collapse" data-parent="#js_demo_accordion-3">
                                            <div class="card-body">
                                                <form id="form_cliente">
                                                    <div class="form-row">
                                                        <div class="col-md-4 mb-3">
                                                            <input id="DlgOrdenPedido_txt_id_cli" type="hidden">
                                                            <label class="form-label" for="DlgOrdenPedido_txt_ruc">RUC:<span class="text-danger">*</span></label>
                                                            <input id="DlgOrdenPedido_txt_ruc" type="text" class="form-control text-uppercase">
                                                            <div id="error_DlgOrdenPedido_txt_ruc" class="error_msg_cli text-danger d-none"> </div>
                                                        </div>
                                                        <div class="col-md-8 mb-3">
                                                            <label class="form-label" for="DlgOrdenPedido_txt_raz_soc">Razón social:<span
                                                                    class="text-danger">*</span></label>
                                                            <input id="DlgOrdenPedido_txt_raz_soc" type="text" class="form-control text-uppercase"
                                                                value="">
                                                            <div id="error_DlgOrdenPedido_txt_raz_soc" class="error_msg_cli text-danger d-none"> </div>
                                                        </div>
                                                        <div class="col-md-9 mb-3">
                                                            <label class="form-label" for="DlgOrdenPedido_txt_dir">Dirección:<span
                                                                    class="text-danger">*</span></label>
                                                            <input id="DlgOrdenPedido_txt_dir" type="text" class="form-control text-uppercase"
                                                                value="">
                                                            <div id="error_DlgOrdenPedido_txt_dir" class="error_msg_cli text-danger d-none"> </div>
                                                        </div>
                                                        <div class="col-md-3">
                                                            <button onclick="insert_cliente();" type="button"
                                                                class="btn btn-primary waves-effect waves-themed mt-4">
                                                                Guardar Cliente
                                                            </button>
                                                        </div>
                                                    </div>
                                                </form>
                                            </div>
                                            <div id="error_dlgIngreso_txt_matricula_id" class="error_msg text-danger d-none"> </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- 3. Productos de la mesa --}}
                        <div class="op-card">
                            <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                                <div class="op-card-title mb-1"><i class="fal fa-list-ul"></i>Productos de la mesa</div>
                                <div class="op-leyenda mb-1">
                                    <span class="badge badge-secondary badge-pill">POR ENVIAR</span> aún no llega a barra/cocina &nbsp;
                                    <span class="badge badge-warning badge-pill">EN ESPERA</span>
                                    <span class="badge badge-success badge-pill">LISTO</span>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table id="tableDynamic_ittems" class="table table-bordered table-hover table-striped w-100">
                                    <thead>
                                        <tr>
                                            <th>id</th>
                                            <th>Cant</th>
                                            <th style="min-width: 150px">Producto</th>
                                            <th style="max-width: 35px">P.Unit</th>
                                            <th style="max-width: 35px">Total</th>
                                            <th style="max-width: 25px">Envío</th>
                                            <th>Estado</th>
                                            <th style="min-width: 150px">Comentario</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        </div>
                    </form>
                </div>

                {{-- Pie: total siempre visible + botones --}}
                <div class="modal-footer op-footer d-flex align-items-center justify-content-between">
                    <div class="op-total-box">
                        <div class="op-total-lbl">TOTAL A COBRAR</div>
                        <div class="op-total">S/ <span id="DlgOrdenPedido_txt_ttotal">0.00</span></div>
                        <div class="op-sub">Subtotal S/ <span id="DlgOrdenPedido_txt_subttotal">0.00</span> &middot; IGV 18% S/ <span
                                id="DlgOrdenPedido_txt_igv">0.00</span></div>
                    </div>
                    <div class="op-botones">
                        <button onclick="close_modal();" type="button" class="btn btn-light btn-lg"><i class="fal fa-times mr-1"></i>CERRAR</button>
                        <button id="BtnGuardarpedido" onclick="guardar_pedido();" type="button" class="btn btn-primary btn-lg"><i
                                class="fal fa-paper-plane mr-1"></i>ENVIAR COMANDA</button>
                        <button id="BtnReenviar" onclick="guardar_pedido();" type="button" class="btn btn-primary btn-lg"><i
                                class="fal fa-redo mr-1"></i>REENVIAR COMANDA</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade default-example-modal" id="DldModalPago" tabindex="-1" role="dialog" style="display: none;" aria-hidden="true"
        data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form id="dlg_form_pago">
                    <div class="modal-header">
                        <h5 class="modal-title h4">.: PAGAR CONSUMO :.</h5>
                        <button onclick="close_pago();" type="button" class="close" aria-label="Close">
                            <span aria-hidden="true"><i class="fal fa-times"></i></span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-row pl-3 pr-3">
                            <div class="col-md-3 mb-3">
                                <label class="form-label" for="DldModalPago_txt_caja">Caja: <span class="text-danger">*</span> </label>
                                <select id="DldModalPago_txt_caja" class="form-control jquery_field text-uppercase" required>
                                    <option value="">Selecciona</option>
                                    <option value="1">CAJA_1</option>
                                    <option value="2">CAJA_2</option>
                                    <option value="3">CAJA_3</option>
                                </select>
                                <div id="error_DldModalPago_txt_caja" class="error_msg_pago text-danger d-none"> </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="DldModalPago_txt_razon_social">Razon Social:<span class="text-danger">*</span></label>
                                <input id="DldModalPago_txt_razon_social" type="text" class="form-control text-uppercase">
                                <div id="error_DldModalPago_txt_razon_social" class="error_msg_pago text-danger d-none">
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label" for="DldModalPago_txt_id_pedido">Codigo Comanda:<span class="text-danger">*</span></label>
                                <input id="DldModalPago_txt_id_pedido" type="text" class="form-control text-uppercase"
                                    style="font-weight: bold;font-size: 26px; height: 37px;border: 0px; background: ghostwhite;color: red;" readonly>
                                <div id="error_DldModalPago_txt_id_pedido" class="error_msg_pago text-danger d-none">
                                </div>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label" for="DldModalPago_txt_descripcion">Descripcion: <span class="text-danger">*</span> </label>
                                <input id="DldModalPago_txt_descripcion" type="text" class="form-control jquery_field text-uppercase" required>
                                <div id="error_DldModalPago_txt_descripcion" class="error_msg_pago text-danger d-none">
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="DldModalPago_txt_id_forma_pago">Forma Pago: <span class="text-danger">*</span> </label>
                                <select id="DldModalPago_txt_id_forma_pago" onchange="forma_pago(this.value)" class="form-control jquery_field text-uppercase"
                                    required>
                                    <option value="">Selecciona</option>
                                    @foreach ($formapagos as $formapago)
                                        <option value="{{ $formapago->id }}">{{ $formapago->descripcion }}</option>
                                    @endforeach
                                </select>
                                <div id="error_DldModalPago_txt_id_forma_pago" class="error_msg_pago text-danger d-none">
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="DldModalPago_txt_fch_emi">Fecha-Hora Emision: <span class="text-danger">*</span> </label>
                                <input id="DldModalPago_txt_fch_emi" class="form-control jquery_field" type="text" placeholder=""
                                    data-inputmask="'mask': '99-99-9999 99:99'" value="{{ date('d-m-Y H:i') }}">
                                <span class="help-block">Ejemplo: 25-06-2022 09:45</span>
                                <div id="error_DldModalPago_txt_fch_emi" class="error_msg_pago text-danger d-none"> </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="DldModalPago_txt_monto">Monto Total S/.<span class="text-danger">*</span></label>
                                <input id="DldModalPago_txt_monto" type="text" class="form-control text-uppercase" onkeypress="return isNumberKey(event)"
                                    readonly>
                                <div id="error_DldModalPago_txt_monto" class="error_msg_pago text-danger d-none"> </div>
                            </div>
                            <div id="fp_1" class="col-md-6 mb-3" style="display: none">
                                <label class="form-label" for="DldModalPago_txt_efectivo">monto Efectivo S/.<span class="text-danger">*</span></label>
                                <input id="DldModalPago_txt_efectivo" type="text" class="form-control text-uppercase" onkeypress="return isNumberKey(event)">
                                <div id="error_DldModalPago_txt_efectivo" class="error_msg_pago text-danger d-none">
                                </div>
                            </div>
                            <div id="fp_2" class="col-md-6 mb-3" style="display: none">
                                <label class="form-label" for="DldModalPago_txt_tarjeta">monto Tarjeta S/.<span class="text-danger">*</span></label>
                                <input id="DldModalPago_txt_tarjeta" type="text" class="form-control text-uppercase" onkeypress="return isNumberKey(event)">
                                <div id="error_DldModalPago_txt_tarjeta" class="error_msg_pago text-danger d-none"> </div>
                            </div>
                            <div id="fp_3" class="col-md-6 mb-3" style="display: none">
                                <label class="form-label" for="DldModalPago_txt_yape">monto Yape S/.<span class="text-danger">*</span></label>
                                <input id="DldModalPago_txt_yape" type="text" class="form-control text-uppercase" onkeypress="return isNumberKey(event)">
                                <div id="error_DldModalPago_txt_yape" class="error_msg_pago text-danger d-none"> </div>
                            </div>
                            <div id="fp_4" class="col-md-6 mb-3" style="display: none">
                                <label class="form-label" for="DldModalPago_txt_transferencia">monto Transferencia
                                    S/.<span class="text-danger">*</span></label>
                                <input id="DldModalPago_txt_transferencia" type="text" class="form-control text-uppercase"
                                    onkeypress="return isNumberKey(event)">
                                <div id="error_DldModalPago_txt_transferencia" class="error_msg_pago text-danger d-none">
                                </div>
                            </div>
                            <div id="fp_5" class="col-md-6 mb-3" style="display: none">
                                <label class="form-label" for="DldModalPago_txt_credito">monto Credito S/.<span class="text-danger">*</span></label>
                                <input id="DldModalPago_txt_credito" type="text" class="form-control text-uppercase" onkeypress="return isNumberKey(event)">
                                <div id="error_DldModalPago_txt_credito" class="error_msg_pago text-danger d-none"> </div>
                            </div>
                            <div id="fp_6" class="form-row col-md-12 mb-3" style="display: none">
                                <div class="col-md-6">
                                    <label class="form-label" for="DldModalPago_txt_efectivo2">monto Efectivo S/.<span class="text-danger">*</span></label>
                                    <input id="DldModalPago_txt_efectivo2" type="text" class="form-control text-uppercase"
                                        onkeypress="return isNumberKey(event)">
                                    <div id="error_DldModalPago_txt_efectivo" class="error_msg_pago text-danger d-none">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="DldModalPago_txt_tarjeta2">monto Tarjeta S/.<span class="text-danger">*</span></label>
                                    <input id="DldModalPago_txt_tarjeta2" type="text" class="form-control text-uppercase"
                                        onkeypress="return isNumberKey(event)">
                                    <div id="error_DldModalPago_txt_tarjeta" class="error_msg_pago text-danger d-none">
                                    </div>
                                </div>
                            </div>
                            <div id="fp_7" class="form-row col-md-12 mb-3" style="display: none">
                                <div class="col-md-6">
                                    <label class="form-label" for="DldModalPago_txt_efectivo3">monto Efectivo S/.<span class="text-danger">*</span></label>
                                    <input id="DldModalPago_txt_efectivo3" type="text" class="form-control text-uppercase"
                                        onkeypress="return isNumberKey(event)">
                                    <div id="error_DldModalPago_txt_efectivo" class="error_msg_pago text-danger d-none">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="DldModalPago_txt_yape2">monto Yape S/.<span class="text-danger">*</span></label>
                                    <input id="DldModalPago_txt_yape2" type="text" class="form-control text-uppercase">
                                    <div id="error_DldModalPago_txt_yape" class="error_msg_pago text-danger d-none">
                                    </div>
                                </div>
                            </div>
                            <div id="fp_8" class="form-row col-md-12 mb-3" style="display: none">
                                <div class="col-md-6">
                                    <label class="form-label" for="DldModalPago_txt_efectivo4">monto Efectivo S/.<span class="text-danger">*</span></label>
                                    <input id="DldModalPago_txt_efectivo4" type="text" class="form-control text-uppercase"
                                        onkeypress="return isNumberKey(event)">
                                    <div id="error_DldModalPago_txt_efectivo" class="error_msg_pago text-danger d-none">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="DldModalPago_txt_transferencia2">monto Transferencia
                                        S/.<span class="text-danger">*</span></label>
                                    <input id="DldModalPago_txt_transferencia2" type="text" class="form-control text-uppercase"
                                        onkeypress="return isNumberKey(event)">
                                    <div id="error_DldModalPago_txt_transferencia" class="error_msg_pago text-danger d-none"> </div>
                                </div>
                            </div>
                            <div id="fp_9" class="form-row col-md-12 mb-3" style="display: none">
                                <div class="col-md-6">
                                    <label class="form-label" for="DldModalPago_txt_efectivo5">monto Efectivo S/.<span class="text-danger">*</span></label>
                                    <input id="DldModalPago_txt_efectivo5" type="text" class="form-control text-uppercase"
                                        onkeypress="return isNumberKey(event)">
                                    <div id="error_DldModalPago_txt_efectivo" class="error_msg_pago text-danger d-none">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="DldModalPago_txt_credito2">monto Credito S/.<span class="text-danger">*</span></label>
                                    <input id="DldModalPago_txt_credito2" type="text" class="form-control text-uppercase"
                                        onkeypress="return isNumberKey(event)">
                                    <div id="error_DldModalPago_txt_credito" class="error_msg_pago text-danger d-none">
                                    </div>
                                </div>
                            </div>
                            <div id="fp_10" class="col-md-6 mb-3" style="display: none">
                                <label class="form-label" for="DldModalPago_txt_cupon">monto Cupón S/.<span class="text-danger">*</span></label>
                                <input id="DldModalPago_txt_cupon" type="text" class="form-control text-uppercase" onkeypress="return isNumberKey(event)">
                                <div id="error_DldModalPago_txt_cupon" class="error_msg_pago text-danger d-none"> </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-faded">
                        <button onclick="close_pago();" type="button" class="btn btn-secondary">Cerrar</button>
                        <button onclick="insert_pago_consumo();" type="button" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.datatables.net/plug-ins/1.10.19/api/sum().js"></script>
    <script src="{{ asset('js/pedido.js') }}"></script>
    <script src="{{ asset('js/realizar_pago.js') }}"></script>
    <script>
        window.onbeforeunload = function(e) { /// al actualizar liberar mesa
            MsgDlgLoadAjaxForm("panel-1");
            if ($("#DlgOrdenPedido_txt_id_pedido").val() == "") {
                liberar_mesa_borrar_registros_temp();
            } else {
                borrar_registros_orden_no();
            }
            setTimeout(function() {
                MsgDlgLoadAjaxFinish("panel-1");
            }, 200);
        };
        var id_user = "{!! Auth::user()->id !!}";
        var user_rol = "{!! Auth::user()->rol !!}";
        var user_name = "{!! Auth::user()->name !!}";
        var contador_check_print = 0;



        $(document).ready(function() {

            var seconds = new Date().getSeconds();
            var tseconds = (seconds < 10 ? "0" : "") + seconds;

            var min = new Date().getMinutes();
            var tminu = (min < 10 ? "0" : "") + min;

            var hours = new Date().getHours();
            var thours = (hours < 10 ? "0" : "") + hours;

            var txtDateTime = thours + ":" + tminu + ":" + tseconds;
            var todayDate = new Date().toISOString().slice(0, 10);
            $("#DlgOrdenPedido_txt_fecha").val(todayDate + " " + txtDateTime);


            $("#menu_mesas").addClass("active");

            MsgDlgLoadAjaxForm("dlg_form");
            var table = $('#tableDynamic_ittems').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                },
                ajax: "{{ route('table_pedido_detalle_temp') }}" + "?id_pedido_temp=0&id_mesa=0",
                drawCallback: function() {
                    var sum = $('#tableDynamic_ittems').DataTable().column(4).data().sum();
                    var subtotal = sum / 1.18;
                    var igv = subtotal * 0.18;
                    $('#DlgOrdenPedido_txt_ttotal').html(parseFloat(sum).toFixed(2));
                    $('#DlgOrdenPedido_txt_subttotal').html(parseFloat(subtotal).toFixed(2));
                    $('#DlgOrdenPedido_txt_igv').html(parseFloat(igv).toFixed(2));
                },
                columns: [{
                        data: 'id_detalle',
                        name: 'id_detalle',
                        visible: false,
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'cant',
                        name: 'cant',
                        className: 'text-center'
                    },
                    {
                        data: 'des_pro',
                        name: 'des_pro'
                    },
                    {
                        data: 'pre_pro',
                        name: 'pre_pro',
                        className: 'text-right'
                    },
                    {
                        data: 'pre_tot',
                        name: 'pre_tot',
                        className: 'text-right'
                    },
                    {
                        data: 'orden',
                        name: 'orden',
                        className: 'text-center'
                    },
                    {
                        data: 'est_detalle',
                        name: 'est_detalle',
                        className: 'text-center'
                    },
                    {
                        data: 'comentario',
                        name: 'comentario'
                    },
                    {
                        data: 'action',
                        name: 'action',
                        className: 'text-center',
                        orderable: false,
                        searchable: false
                    }
                ],
                columnDefs: [{
                    targets: 5,
                    render: function(data, type, row) {
                        if (data == "SI") {
                            if (contador_check_print <= 0) {
                                $("#btn_print_ticket").show();
                                contador_check_print = 0;
                            } else {
                                $("#btn_print_ticket").hide();
                            }

                            console.log(contador_check_print);
                            return "<span class='badge badge-info badge-pill'>ENVIADO</span>";

                        } else if (data == "NO") {
                            contador_check_print = contador_check_print + 1;

                            if (contador_check_print <= 0) {
                                $("#btn_print_ticket").show();
                                contador_check_print = 0;
                            } else {
                                $("#btn_print_ticket").hide();
                            }

                            console.log(contador_check_print);
                            return "<span class='badge badge-secondary badge-pill'>POR ENVIAR</span>";
                        } else {
                            $("#btn_print_ticket").hide();
                        }
                    }
                }],
                ordering: false,
                bLengthChange: false,
                searching: false,
                bPaginate: false,
                info: false,
                language: espanol
            });
            setTimeout(function() {
                MsgDlgLoadAjaxFinish("dlg_form");
            }, 300);

        });

        // Solo diseño: botones -/+ de la cantidad (no baja de 1)
        function opCantidad(paso) {
            var actual = parseInt($("#DlgOrdenPedido_txt_cant").val(), 10);
            if (isNaN(actual) || actual < 1) actual = 1;
            $("#DlgOrdenPedido_txt_cant").val(Math.max(1, actual + paso));
        }

        function validarCantidad() {
            var valorCantidad = $.trim($("#DlgOrdenPedido_txt_cant").val());
            var cantidad = Number(valorCantidad);

            if (valorCantidad === "" || !/^\d+$/.test(valorCantidad) ||
                !Number.isSafeInteger(cantidad) || cantidad < 1) {
                $("#DlgOrdenPedido_txt_cant").val(1);
            }
        }

        function guardar_pedido() {
            var id_user = "{!! Auth::user()->id !!}";
            var table = $('#tableDynamic_ittems').DataTable();
            var table_length = table.data().count();
            id_pedido_temp = $("#DlgOrdenPedido_txt_idPedidoTemp").val();
            if (table_length == 0) {
                $("#DlgOrdenPedido_txt_des_pro").focus();
                return maquinge.notificaciones("Tabla productos esta vacia...<br> * Agregue productos a la tabla",
                    'OceanClub', 'warning');
            }

            MsgDlgLoadAjaxForm("dlg_form");
            $.ajax({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                },
                url: 'temp-pedidos/' + id_pedido_temp + '/edit',
                type: 'GET',
                data: {
                    "_token": "{{ csrf_token() }}",
                    id_mesa: $("#DlgOrdenPedido_txt_idMesa").val(),
                    id_user: id_user,
                }
            }).done(function(data) {
                if (data.msg == 0) {
                    maquinge.notificaciones('No hay nada para reenviar...', 'OceanClub', 'warning');
                    MsgDlgLoadAjaxFinish("dlg_form");
                } else {
                    maquinge.notificaciones(data.msg, 'OceanClub', 'info');
                    $("#DlgOrdenPedido_txt_id_pedido").val(data.id_pedido_temp);
                    setTimeout(function() {
                        MsgDlgLoadAjaxFinish("dlg_form");
                        close_modal();
                    }, 1000);
                }

            }).fail(function(data, jqXHR, textStatus, errorThrown) {
                maquinge.notificaciones(textStatus + " <br>* Base de Datos", 'OceanClub', 'error');
                MsgDlgLoadAjaxFinish("dlg_form");
            });
        }

        function add_item() {

            $('.error_msg').addClass('d-none').text('');

            // Validar cantidad solamente al guardar
            var valorCantidad = $.trim($("#DlgOrdenPedido_txt_cant").val());
            var cantidad = Number(valorCantidad);

            if (
                valorCantidad === "" ||
                !/^\d+$/.test(valorCantidad) ||
                !Number.isSafeInteger(cantidad) ||
                cantidad < 1
            ) {
                $("#DlgOrdenPedido_txt_cant").val(1);
                $("#DlgOrdenPedido_txt_cant").focus();
                return maquinge.notificaciones("La cantidad debe ser mayor o igual a 1...", "OceanClub", "warning");
            }

            if ($("#DlgOrdenPedido_txt_des_pro").val() == "" || $("#hidden_DlgOrdenPedido_id_carta").val() == "") {
                $("#DlgOrdenPedido_txt_des_pro").focus();
                return maquinge.notificaciones("Descripcion del producto esta vacia...", 'OceanClub', 'warning');
            }
            MsgDlgLoadAjaxForm("dlg_form");
            $.ajax({
                cache: false,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                },
                url: 'temp-pedidos/create',
                type: 'GET',
                data: {
                    id_pedido_temp: $("#DlgOrdenPedido_txt_idPedidoTemp").val(),
                    cant: $("#DlgOrdenPedido_txt_cant").val(),
                    id_carta: $("#hidden_DlgOrdenPedido_id_carta").val()
                },
            }).done(function(data) {
                id_mesa = $("#DlgOrdenPedido_txt_idMesa").val();
                id_pedido_temp = $("#DlgOrdenPedido_txt_idPedidoTemp").val();
                actualizar_tabla_dinamica(id_pedido_temp, id_mesa, id_user);

                setTimeout(function() {
                    $("#DlgOrdenPedido_txt_cant").val('1');
                    $("#DlgOrdenPedido_txt_des_pro").val('');
                    $("#hidden_DlgOrdenPedido_id_carta").val('');
                    $("#DlgOrdenPedido_txt_pre_pro").val('');
                    MsgDlgLoadAjaxFinish("dlg_form");
                    $("#DlgOrdenPedido_txt_des_pro").focus();
                }, 200);
            }).fail(function(jqXHR, textStatus, errorThrown) {
                maquinge.notificaciones(textStatus + " <br>* Base de Datos", 'OceanClub', 'error');
                initApp.playSound(asset + 'smartadmin/dist/media/sound', 'voice_alert');
                MsgDlgLoadAjaxFinish("dlg_form");
            });
        }

        function del_ittem(id_detalle_temp) {
            id_pedido = $("#DlgOrdenPedido_txt_id_pedido").val();

            $.ajax({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                },
                url: 'check_orden/' + id_detalle_temp,
                type: 'GET',
            }).done(function(data) {
                if (data.msg == "NO") {
                    $.ajax({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                        },
                        url: 'temp-pedidos/' + id_detalle_temp,
                        type: 'DELETE',
                        data: {
                            "_token": "{{ csrf_token() }}",
                            id_detalle_temp: id_detalle_temp,
                            tipo: 'ELIMINAR'
                        },
                    }).done(function(data) {
                        id_pedido_temp = $("#DlgOrdenPedido_txt_idPedidoTemp").val();
                        id_mesa = $("#DlgOrdenPedido_txt_idMesa").val();
                        id_user = $("#DlgOrdenPedido_txt_id_user_mesa").val();
                        actualizar_tabla_dinamica(id_pedido_temp, id_mesa, id_user);
                    }).fail(function(error, jqXHR, textStatus, errorThrown) {
                        var errors = error.responseJSON;
                        if (error.status === 500) {
                            maquinge.notificaciones(errorThrown, 'OceanClub', 'error');
                        }
                    });
                } else {
                    var box = bootbox.prompt({
                        title: "¿Porqué eliminas este registro?",
                        centerVertical: true,
                        callback: function(result) {

                            if (result) {
                                $.ajax({
                                    headers: {
                                        'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                                    },
                                    url: 'temp-pedidos/' + id_detalle_temp,
                                    type: 'DELETE',
                                    data: {
                                        "_token": "{{ csrf_token() }}",
                                        id_detalle_temp: id_detalle_temp,
                                        des_elim: result,
                                        tipo: 'NO_ELIMINAR'
                                    },
                                }).done(function(data) {
                                    id_pedido_temp = $("#DlgOrdenPedido_txt_idPedidoTemp")
                                        .val();
                                    id_mesa = $("#DlgOrdenPedido_txt_idMesa").val();
                                    id_user = $("#DlgOrdenPedido_txt_id_user_mesa").val();
                                    actualizar_tabla_dinamica(id_pedido_temp, id_mesa, id_user);
                                }).fail(function(error, jqXHR, textStatus, errorThrown) {
                                    var errors = error.responseJSON;
                                    if (error.status === 500) {
                                        maquinge.notificaciones(errorThrown, 'OceanClub',
                                            'error');
                                    }
                                });
                            }
                        }
                    });
                    box.on('hidden.bs.modal', function(e) {
                        if ($('.modal.in')) {
                            $('body').addClass('modal-open');
                        }
                    });

                }

            }).fail(function(error, jqXHR, textStatus, errorThrown) {
                var errors = error.responseJSON;
                if (error.status === 500) {
                    maquinge.notificaciones(errorThrown, 'OceanClub', 'error');
                }
            });




        }

        function ocupar_mesa(id_mesa) {
            var id_user = "{!! Auth::user()->id !!}";
            MsgDlgLoadAjaxForm("dlg_form");
            $.ajax({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                },
                url: 'temp-pedidos',
                type: 'POST',
                data: {
                    "_token": "{{ csrf_token() }}",
                    id_pedido_temp: $("#DlgOrdenPedido_txt_idPedidoTemp").val(),
                    id_mesa: id_mesa,
                    id_user: id_user,
                }
            }).done(function(data) {
                setTimeout(function() {
                    $("#DlgOrdenPedido_txt_idPedidoTemp").val(data.id_pedido_temp),
                        MsgDlgLoadAjaxFinish("dlg_form");
                }, 300);
            }).fail(function(data, jqXHR, textStatus, errorThrown) {
                maquinge.notificaciones(textStatus + " <br>* Base de Datos", 'OceanClub', 'error');
                initApp.playSound(asset + 'smartadmin/dist/media/sound', 'voice_alert');
                MsgDlgLoadAjaxFinish("dlg_form");
            });
        }


        function OpenModal_temp(id_mesa, estado) {
            var id_user = "{!! Auth::user()->id !!}";
            MsgDlgLoadAjaxForm("dlg_form");
            $.ajax({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                },
                url: 'mesas/' + id_mesa,
                type: 'GET',
            }).done(function(data) {
                if (data.estado == 1) {
                    maquinge.notificaciones("Mesa ocupada...<br>Actualice la pagina.", 'Sistema', 'warning');
                } else {
                    $("#BtnGuardarpedido").show();
                    $("#BtnReenviar").hide();
                    $("#DlgOrdenPedido").modal('show');
                    $("#DlgOrdenPedido_txt_idMesa").val(id_mesa);
                    id_pedido_temp = $("#DlgOrdenPedido_txt_idPedidoTemp").val();
                    ocupar_mesa(id_mesa);
                    actualizar_tabla_dinamica(id_pedido_temp, id_mesa, id_user); //id_user esta en el app
                }
            }).fail(function(data, jqXHR, textStatus, errorThrown) {
                maquinge.notificaciones(textStatus + " <br>* Base de Datos", 'Sistema', 'error');
                initApp.playSound(asset + 'smartadmin/dist/media/sound', 'voice_alert');
                MsgDlgLoadAjaxFinish("dlg_form");
            });
        }

        function actualizar_tabla_dinamica(id_pedido_temp, id_mesa, id_user) {
            contador_check_print = 0;
            var id_user = "{!! Auth::user()->id !!}";
            $('#tableDynamic_ittems').DataTable().ajax.url("{{ route('table_pedido_detalle_temp') }}" +
                "?id_pedido_temp=" + id_pedido_temp + "&id_mesa=" + id_mesa + "&id_user=" + id_user).load();
        }

        function liberar_mesa_borrar_registros_temp() {
            id_pedido_temp = $("#DlgOrdenPedido_txt_idPedidoTemp").val();
            id_mesa = $("#DlgOrdenPedido_txt_idMesa").val();

            MsgDlgLoadAjaxForm("dlg_form");
            $.ajax({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                },
                url: 'temp-pedidos/' + id_pedido_temp,
                type: 'GET',
                data: {
                    id_mesa: id_mesa
                }
            }).done(function(data) {
                MsgDlgLoadAjaxFinish("dlg_form");
            }).fail(function(jqXHR, textStatus, errorThrown) {
                maquinge.notificaciones(textStatus + " <br>* Base de Datos", 'OceanClub', 'error');
                initApp.playSound(asset + 'smartadmin/dist/media/sound', 'voice_alert');
                MsgDlgLoadAjaxFinish("dlg_form");

            });
        }

        function add_comentario(id_detalle_temp) {

            var box = bootbox.prompt({
                title: "Escribe aqui el comentario...",
                centerVertical: true,
                backdrop: false,
                callback: function(result) {
                    if (result) {
                        $.ajax({
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                            },
                            url: 'add_coment',
                            type: 'GET',
                            data: {
                                id_detalle_temp: id_detalle_temp,
                                comentario: result
                            },
                        }).done(function(data) {
                            id_pedido_temp = $("#DlgOrdenPedido_txt_idPedidoTemp").val();
                            id_mesa = $("#DlgOrdenPedido_txt_idMesa").val();
                            actualizar_tabla_dinamica(id_pedido_temp, id_mesa, id_user);
                            $("body").addClass("modal-open");
                        }).fail(function(error, jqXHR, textStatus, errorThrown) {
                            var errors = error.responseJSON;
                            if (error.status === 500) {
                                maquinge.notificaciones(errorThrown, 'OceanClub', 'error');
                            }
                        });
                    }
                },

            });

            box.on('hidden.bs.modal', function(e) {
                if ($('.modal.in')) {
                    $('body').addClass('modal-open');
                }
            });

        }

        function close_modal() {
            MsgDlgLoadAjaxForm("panel-1");
            if ($("#DlgOrdenPedido_txt_id_pedido").val() == "") {
                liberar_mesa_borrar_registros_temp();
            } else {
                borrar_registros_orden_no();
            }

            setTimeout(function() {
                $("#DlgOrdenPedido").modal('hide');
                $("#dlg_form")[0].reset();
                location.reload();
                MsgDlgLoadAjaxFinish("panel-1");
            }, 1000);
        }

        function borrar_registros_orden_no() { // eliminar pedido orden no
            id_pedido_temp = $("#DlgOrdenPedido_txt_idPedidoTemp").val();

            MsgDlgLoadAjaxForm("dlg_form");
            $.ajax({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                },
                url: 'temp-pedidos/' + id_pedido_temp,
                type: 'PUT',
                data: {
                    "_token": "{{ csrf_token() }}",
                }
            }).done(function(data) {
                MsgDlgLoadAjaxFinish("dlg_form");
            }).fail(function(jqXHR, textStatus, errorThrown) {
                maquinge.notificaciones(textStatus + " <br>* Base de Datos", 'OceanClub', 'error');
                initApp.playSound(asset + 'smartadmin/dist/media/sound', 'voice_alert');
                MsgDlgLoadAjaxFinish("dlg_form");

            });
        }

        function print_ticket(id_pedido) {
            id_ped_temp = id_pedido || $("#DlgOrdenPedido_txt_id_pedido").val();
            window.open('print_ticket/' + id_ped_temp, "width=400,height=500,scrollbars=NO");
        }

        function descuento() {
            if (user_rol == 'ADMINISTRADOR' || user_name == 'SADMIN') { //modal show
                var box2 = bootbox.prompt({
                    title: "Ingresa Monto de Descuento:",
                    centerVertical: true,
                    backdrop: false,
                    callback: function(result) {
                        if (result) {
                            MsgDlgLoadAjaxForm("dlg_form");
                            $.ajax({
                                cache: false,
                                headers: {
                                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                                },
                                url: 'temp-pedidos/create',
                                type: 'GET',
                                data: {
                                    id_pedido_temp: $("#DlgOrdenPedido_txt_idPedidoTemp").val(),
                                    cant: 1,
                                    tipo: 'DESCUENTO',
                                    descuento: result
                                }
                            }).done(function(data) {
                                id_mesa = $("#DlgOrdenPedido_txt_idMesa").val();
                                id_pedido_temp = $("#DlgOrdenPedido_txt_idPedidoTemp").val();
                                actualizar_tabla_dinamica(id_pedido_temp, id_mesa, id_user);

                                setTimeout(function() {
                                    MsgDlgLoadAjaxFinish("dlg_form");
                                }, 200);

                            }).fail(function(jqXHR, textStatus, errorThrown) {
                                maquinge.notificaciones(textStatus + " <br>* Base de Datos",
                                    'OceanClub', 'error');
                                initApp.playSound(asset + 'smartadmin/dist/media/sound', 'voice_alert');
                                MsgDlgLoadAjaxFinish("dlg_form");
                            });
                        }
                    },

                });

                box2.on('hidden.bs.modal', function(e) {
                    if ($('.modal.in')) {
                        $('body').addClass('modal-open');
                    }
                });

            } else {
                return maquinge.notificaciones("No tienes permiso para realizar Descuento...", 'OceanClub', 'warning');
            }
        }

        function miselaneo() {
            var box2 = bootbox.prompt({
                title: "Ingresa el Monto:",
                centerVertical: true,
                backdrop: false,
                callback: function(result) {
                    if (result) {
                        MsgDlgLoadAjaxForm("dlg_form");
                        $.ajax({
                            cache: false,
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                            },
                            url: 'temp-pedidos/create',
                            type: 'GET',
                            data: {
                                id_pedido_temp: $("#DlgOrdenPedido_txt_idPedidoTemp").val(),
                                cant: 1,
                                tipo: 'MISELANEO',
                                miselaneo: result
                            }
                        }).done(function(data) {
                            id_mesa = $("#DlgOrdenPedido_txt_idMesa").val();
                            id_pedido_temp = $("#DlgOrdenPedido_txt_idPedidoTemp").val();
                            actualizar_tabla_dinamica(id_pedido_temp, id_mesa, id_user);

                            setTimeout(function() {
                                MsgDlgLoadAjaxFinish("dlg_form");
                            }, 200);

                        }).fail(function(jqXHR, textStatus, errorThrown) {
                            maquinge.notificaciones(textStatus + " <br>* Base de Datos", 'OceanClub',
                                'error');
                            initApp.playSound(asset + 'smartadmin/dist/media/sound', 'voice_alert');
                            MsgDlgLoadAjaxFinish("dlg_form");
                        });
                    }
                },
            });

            box2.on('hidden.bs.modal', function(e) {
                if ($('.modal.in')) {
                    $('body').addClass('modal-open');
                }
            });
        }


        //BUSCADOR GOOGLE
        $('#DlgOrdenPedido_txt_des_pro').typeahead({
            source: function(query, process) {
                objects = [];
                map = {};
                $.getJSON('productos/' + query, null, function(jsonData) {
                    $.each(jsonData, function(i, object) {
                        map[object.label] = object;
                        objects.push(object.label);
                    });
                    process(objects);
                });
            },
            items: 15,
            minLength: 2,
            delay: 300,
            highlighter: function(item) {
                var regex = new RegExp('(' + this.query + ')', 'gi');
                return item.replace(regex, "<strong>$1</strong>");
            },
            updater: function(item) {
                $('#hidden_DlgOrdenPedido_id_carta').val(map[item].id);
                $('#DlgOrdenPedido_txt_pre_pro').val(map[item].precio);
                return map[item].descripcion;
                $('#DlgOrdenPedido_txt_pre_pro').focus();
            }
        });
    </script>
@endpush
