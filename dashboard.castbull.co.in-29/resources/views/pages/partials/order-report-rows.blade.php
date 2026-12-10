@forelse ($orders as $index => $order)
    <tr>
        <td>{{ $index + 1 }}</td>
        <td>{{ $order->order_id }}</td>
        <td>{{ \Carbon\Carbon::parse($order->date_ordered_on)->format('d-m-Y') }}</td>
        <td>{{ $order->customer_name ?? 'N/A' }}</td>
        <td>{{ $order->country ?? '-' }}</td>
        <td>{{ $order->total_items }}</td>
        <td>{{ $order->total_quantity }}</td>
        <td>{{ $order->display_currency }} {{ number_format($order->display_amount, 2) }}</td>
        <td>{{ match ($order->payment_method) {
            'paypal' => 'PayPal', 'razorpay' => 'Razorpay', 'mp' => 'Bank Transfer', 'cod' => 'Cash on Delivery',
            default => $order->payment_method ?? 'N/A',
        } }}</td>
        <td>{{ $order->status_label }}</td>
        <td>
            <a href="{{ url('viewProductdetail/' . $order->order_id) }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm" title="View Details">
                <i class="bx bx-show"></i>
            </a>
            <button type="button" class="btn btn-info btn-sm" title="Generate Documents" data-bs-toggle="modal" data-bs-target="#exportDocModal" onclick="setExportOrderId(@js($order->order_id))">
                <i class="bx bx-receipt"></i>
            </button>
        </td>
    </tr>
@empty
    <tr><td colspan="11" class="text-center">No Data Found</td></tr>
@endforelse
