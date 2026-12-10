<style>
    body,
    table {
        font-family: 'DejaVu Sans', sans-serif;
    }

    td.report-order-id,
    td.report-order-date {
        white-space: nowrap;
    }
</style>

<table>
    <thead>
        <tr>
            <th>S.No</th>
            <th>Order ID</th>
            <th>Order Date</th>
            <th>Customer Name</th>
            <th>Country</th>
            <!--<th>Mobile</th>-->
            <th>Total Items</th>
            <th>Total Quantity</th>
            <th>Currency</th>
            <th>Total Value</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($results as $index => $order)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td class="report-order-id">{{ $order->order_id }}</td>
                <td class="report-order-date">{{ \Carbon\Carbon::parse($order->date_ordered_on)->format('d-m-Y') }}</td>
                <td>{{ $order->customer_name ?? 'N/A' }}</td>
                <td>{{ $order->country ?? '-' }}</td>
                <!--<td>{{ $order->phone_number ?? 'N/A' }}</td>-->
                <td>{{ $order->total_items }}</td>
                <td>{{ $order->total_quantity }}</td>
                <td>{{ $order->display_currency }}</td>
                <td>{{ number_format($order->display_amount, 2, '.', '') }}</td>
                <td>{{ $order->status_label }}</td>
                {{-- <td>{{ $order->payment_status ?? 'N/A' }}</td> --}}
            </tr>
        @empty
            <tr>
                <td colspan="10" class="text-center">No Data Found</td>
            </tr>
        @endforelse
    </tbody>
</table>
