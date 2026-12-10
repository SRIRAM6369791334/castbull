@extends('layouts.master')
@section('title')
    Saaluvesa
@endsection

@section('css')
    <link rel="stylesheet" href="{{ URL::asset('assets/libs/gridjs/gridjs.min.css') }}">
    <link rel="stylesheet" href="{{ URL::asset('assets/libs/flatpickr/flatpickr.min.css') }}">
@endsection

@section('content')
    @component('components.breadcrumb')
    @slot('li_1')
    Home
    @endslot
    @slot('title')
    Product Dispatch Orders
    @endslot
    @endcomponent

    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <p style="position: relative;
                                top: 33px;
                                left: 25px;
                                font-weight: bold;">
                    Search:</p>
                <div class="card-body">
                    <div id="table-gridjs"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="DispatchModal" tabindex="-1" aria-labelledby="DispatchModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-md">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="DispatchModalLabel">Dispatch Status </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <form action="#" method="POST" id="changestatus2" novalidate="novalidate">
                        <input type="hidden" name="user_id" id="cusiddiapac">
                        <input type="hidden" name="phone_number" id="cusnum">
                        <div class="row">
                            <div class="col-lg-12 ">
                                <div class="form-group">
                                    <label class="label-control" for="order_id_input2">Order Id*</label>
                                    <input type="text" name="order_id" class="form-control " value="" id="order_id_input2"
                                        readonly>
                                </div>
                            </div>
                            <div class="col-lg-12 ">
                                <div class="form-group">
                                    <label class="label-control" for="customer_name_input2">Customer Name*</label>
                                    <input type="text" name="customer_name" class="form-control " value=""
                                        id="customer_name_input2" readonly>
                                </div>
                            </div>
                            <div class="col-lg-12 ">
                                <div class="form-group">
                                    <label class="label-control" for="add_status_select">Select Status*</label>
                                    <select class="form-select" name="select_status" id="add_status_select2">
                                        <option value="" selected>Select status</option>
                                        <option value="3">Out for Delivery</option>







                                    </select>
                                </div>
                            </div>
                            <!-- <div class="col-lg-12 mt-3" id="tracking_id_container" >
                                    <div class=" form-group">
                                <label class="label-control" for="tracking_id_input">Tracking ID*</label>
                                <input readonly class="form-control" name="tracking_id" id="tracking_id_input"
                                    placeholder="Enter Tracking ID">
                            </div> -->
                        </div>

                </div>


                <div class="text-center">
                    <button class="btn btn-primary mt-3 adddispatch_submit_btn" type="submit">Submit</button>
                </div>
                </form>
            </div>
        </div>
    </div>
    </div>

    {{-- product refund --}}
    <div class="modal fade" id="Refund3Modal" tabindex="-1" aria-labelledby="Refund3ModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-md">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="Refund3ModalLabel">Product Refund Request</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <form action="#" method="POST" id="changestatus3" novalidate="novalidate">
                        <input type="hidden" name="user_id" id="cusid2">
                        <div class="row">
                            <div class="col-lg-12 ">
                                <div class="form-group">
                                    <label class="label-control" for="order_id_input">Order Id*</label>
                                    <input type="text" name="order_id" class="form-control " value="" id="order_id_input3"
                                        readonly>
                                </div>
                            </div>
                            <div class="col-lg-12 ">
                                <div class="form-group">
                                    <label class="label-control" for="customer_name_input">Customer Name*</label>
                                    <input type="text" name="customer_name" class="form-control " value=""
                                        id="customer_name_input3" readonly>
                                </div>
                            </div>
                            <div class="col-lg-12 ">
                                <div class="form-group">
                                    <label class="label-control" for="customer_name_input">Customer Name*</label>
                                    <textarea class="form-control " id="customer_resons_input3" readonly></textarea>
                                </div>
                            </div>

                        </div>


                        <div class="text-center">
                            <button class="btn btn-primary mt-3 reson3_submit_btn" type="submit">Submit</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script src="{{ URL::asset('assets/libs/gridjs/gridjs.min.js') }}"></script>
    <script src="{{ URL::asset('assets/js/app.js') }}"></script>
    <script>
        window.productDispaths = @json($productDispaths);
    </script>
    {{--
    <script src="{{ URL::asset('assets/libs/flatpickr/flatpickr.min.js') }}"></script> --}}

    <script src="{{ URL::asset('assets/js/app/ProductdispatchPage.js') }}?v=2"></script>
@endsection