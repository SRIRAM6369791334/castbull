@extends('layouts.master')
@section('title')
    Saaluvesa
@endsection

@section('css')
    <link rel="stylesheet" href="{{ URL::asset('assets/libs/gridjs/gridjs.min.css') }}">
@endsection


@section('content')
    @component('components.breadcrumb')
    @slot('li_1')
    Home
    @endslot
    @slot('title')
    Orders Reports
    @endslot
    @endcomponent

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title mb-0">Orders Report</h4>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-2">
                            <button id="export-excel" class="btn btn-success w-100">Export Excel</button>
                        </div>
                        <div class="col-md-2">
                            <button id="export-pdf" class="btn btn-danger w-100">Export PDF</button>
                        </div>
                    </div>



                    <div class="row mb-3">
                        <div class="col-md-3">
                            <label for="filter">Filter by:</label>
                            <select id="filter" class="form-control">
                                <option value="this_month" {{ $filter == 'this_month' ? 'selected' : '' }}>This Month
                                </option>
                                <option value="last_month">Last Month</option>
                                <option value="this_week">This Week</option>
                                <option value="custom">Custom Date</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="order-status">Status</label>
                            <select id="order-status" class="form-control">
                                <option value="">All statuses</option>
                                <option value="paid">Paid</option>
                                <option value="pending">Pending</option>
                                <option value="unpaid">Not Paid</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-3 custom-date d-none">
                            <label for="from-date">From:</label>
                            <input type="date" id="from-date" class="form-control">
                        </div>
                        <div class="col-md-3 custom-date d-none">
                            <label for="to-date">To:</label>
                            <input type="date" id="to-date" class="form-control">
                        </div>
                        <div class="col-md-2 custom-date d-none">
                            <label>&nbsp;</label>
                            <button id="apply-filter" class="btn btn-primary w-100">Apply</button>
                        </div>
                    </div>
                    <p id="report-error" class="alert alert-danger d-none" role="alert"></p>
                    <div class="row mb-3" id="summary-section">
                        <div class="col-md-3">
                            <div class="alert alert-info">
                                <strong>Total Orders:</strong> <span
                                    id="total-orders">{{ $initialResults['summary']['total_orders'] ?? 0 }}</span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="alert alert-success">
                                <strong>Total Order Value (INR, excluding cancelled):</strong> <span
                                    id="total-value">{{ number_format($initialResults['summary']['total_value'] ?? 0, 2) }}</span>
                            </div>
                        </div>
                    </div>


                    <div class="table-responsive">
                        <table class="table table-bordered mb-0" id="order-report">
                            <thead>
                                <tr>
                                    <th>S.No</th>
                                    <th>Order ID</th>
                                    <th>Order Date</th>
                                    <th>Customer Name</th>
                                    <th>Country</th>
                                   
                                    <th>Total Items</th>
                                    <th>Total Quantity</th>
                                    <th>Total Value</th>
                                    <th>Payment Method</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @include('pages.partials.order-report-rows', ['orders' => $initialResults['orders']])
                            </tbody>

                        </table>

                    </div>

                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        $(document).ready(function () {
            let requestId = 0;
            let applied = {filter: $('#filter').val(), status: ''};
            const error = $('#report-error');

            function readFilters() {
                const filter = $('#filter').val();
                const from = $('#from-date').val();
                const to = $('#to-date').val();
                if (filter === 'custom' && (!from || !to || from > to)) {
                    error.text('Choose From and To dates in chronological order.').removeClass('d-none');
                    return null;
                }
                return {filter, status: $('#order-status').val(), ...(filter === 'custom' ? {from, to} : {})};
            }

            function loadReport() {
                const id = ++requestId;
                const filters = readFilters();
                if (!filters) return;
                error.addClass('d-none');
                $.ajax({
                    url: '{{ route('order.wise.report.filter') }}',
                    data: filters,
                    success: function (data) {
                        if (id !== requestId) return;
                        $('#order-report tbody').html(data.rows_html);
                        $('#total-orders').text(data.summary.total_orders);
                        $('#total-value').text(Number(data.summary.total_value).toFixed(2));
                        applied = filters;
                    },
                    error: function (xhr) {
                        if (id !== requestId) return;
                        error.text(xhr.responseJSON?.message || 'Could not load the report.').removeClass('d-none');
                    }
                });
            }

            $('#filter').on('change', function () {
                $('.custom-date').toggleClass('d-none', this.value !== 'custom');
                if (this.value === 'custom') {
                    requestId++;
                    error.addClass('d-none');
                } else {
                    loadReport();
                }
            });
            $('#order-status, #apply-filter').on('change click', function (event) {
                if ((this.id === 'order-status' && event.type === 'change') || (this.id === 'apply-filter' && event.type === 'click')) {
                    loadReport();
                }
            });

            $('#export-excel, #export-pdf').on('click', function () {
                const url = this.id === 'export-excel'
                    ? '{{ route('order.wise.report.export.excel') }}'
                    : '{{ route('order.wise.report.export.pdf') }}';
                window.location.href = url + '?' + new URLSearchParams(applied);
            });
        });
    </script>


    <script src="{{ URL::asset('assets/libs/gridjs/gridjs.min.js') }}"></script>
    <script src="{{ URL::asset('assets/js/app.js') }}"></script>
@endsection