<?php

namespace App\Http\Controllers;

// OrderwiseController.php

use App\Models\ProductSlot;
use App\Models\ProductOrder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Exports\OrderReportExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class OrderController extends Controller
{
    public function paymentProof(Request $request, string $orderId)
    {
        $filename = ProductOrder::where('order_id', $orderId)->value('payment_proof');
        abort_unless($filename && preg_match('/\A[\w-]+\.(?:jpe?g|png|gif|webp)\z/i', $filename), 404);

        foreach (['payment-proofs', 'legacy-payment-proofs', 'legacy-website-payment-proofs'] as $name) {
            if (!config("filesystems.disks.$name.root")) {
                continue;
            }
            $disk = Storage::disk($name);
            if ($disk->exists($filename)) {
                $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];
                return $request->boolean('download')
                    ? $disk->download($filename, null, $headers)
                    : $disk->response($filename, null, $headers);
            }
        }

        abort(404);
    }

    public function orderwisereport()
    {
        $filter = 'this_month';
        $initialResults = $this->getFilteredOrderDataFromDates($filter);
        return view('pages.orderwisereport', compact('filter', 'initialResults'));
    }

    public function filterorderWiseReport(Request $request)
    {
        $results = $this->getFilteredOrderData($request);
        $results['rows_html'] = view('pages.partials.order-report-rows', ['orders' => $results['orders']])->render();
        return response()->json($results);
    }

    public function exportExcel(Request $request)
    {
        $results = $this->getFilteredOrderData($request);
        return Excel::download(new OrderReportExport($results['orders']), 'OrderWiseReport.xlsx');
    }

    public function exportPDF(Request $request)
    {
        $results = $this->getFilteredOrderData($request);
        $pdf = Pdf::loadView('exports.orderwise', ['results' => $results['orders']])->setPaper('a4', 'landscape');
        return $pdf->download('OrderWiseReport.pdf');
    }

    private function getFilteredOrderData(Request $request)
    {
        $filters = $request->validate([
            'filter' => 'nullable|in:this_month,last_month,this_week,custom',
            'from' => 'nullable|required_if:filter,custom|date_format:Y-m-d',
            'to' => 'nullable|required_if:filter,custom|date_format:Y-m-d|after_or_equal:from',
            'status' => 'nullable|in:paid,pending,unpaid,cancelled',
        ]);

        return $this->getFilteredOrderDataFromDates(
            $filters['filter'] ?? 'this_month',
            $filters['from'] ?? null,
            $filters['to'] ?? null,
            $filters['status'] ?? null,
        );
    }

    private function getFilteredOrderDataFromDates($filter, $from = null, $to = null, $status = null)
    {
        $now = Carbon::now();
        $query = DB::table('product_orders')
            ->leftJoin('users', 'users.user_id', '=', 'product_orders.user_id')
            ->leftJoin('product_order_user_addresses', 'product_order_user_addresses.order_id', '=', 'product_orders.order_id')
            ->select(
                'product_orders.id',
                'product_orders.order_id',
                'product_orders.date_ordered_on',
                'product_orders.grand_total_amount',
                'product_orders.base_currency',
                'product_orders.base_amount',
                'product_orders.selected_currency',
                'product_orders.converted_amount',
                'product_orders.is_cancelled',
                'product_orders.payment_status',
                'product_orders.payment_method',
                'product_orders.order_type',
                'users.name as user_name',
                'product_order_user_addresses.address_username',
                'product_order_user_addresses.country',
                'users.phone_number',
                DB::raw('(SELECT COUNT(*) FROM product_slots WHERE product_slots.order_id = product_orders.order_id OR product_slots.order_id = CAST(product_orders.id AS CHAR)) as total_items'),
                DB::raw('(SELECT SUM(quantity) FROM product_slots WHERE product_slots.order_id = product_orders.order_id OR product_slots.order_id = CAST(product_orders.id AS CHAR)) as total_quantity')
            );
        
        // Map customer_name dynamically in next step or use COALESCE
        $query->addSelect(DB::raw('COALESCE(product_order_user_addresses.address_username, users.name, "N/A") as customer_name'));

        // Apply date filters
        if ($filter === 'this_month') {
            $query->whereBetween('date_ordered_on', [
                $now->copy()->startOfMonth()->toDateString(),
                $now->copy()->endOfMonth()->toDateString()
            ]);
        } elseif ($filter === 'last_month') {
            $query->whereBetween('date_ordered_on', [
                $now->copy()->subMonth()->startOfMonth()->toDateString(),
                $now->copy()->subMonth()->endOfMonth()->toDateString()
            ]);
        } elseif ($filter === 'this_week') {
            $query->whereBetween('date_ordered_on', [
                $now->copy()->startOfWeek()->toDateString(),
                $now->copy()->endOfWeek()->toDateString()
            ]);
        } elseif ($filter === 'custom' && $from && $to) {
            $query->whereBetween('date_ordered_on', [
                Carbon::parse($from)->startOfDay()->toDateTimeString(),
                Carbon::parse($to)->endOfDay()->toDateTimeString()
            ]);
        }

        if ($status === 'cancelled') {
            $query->where('product_orders.is_cancelled', 1);
        } elseif ($status !== null) {
            $query->where(fn ($query) => $query->whereNull('product_orders.is_cancelled')->orWhere('product_orders.is_cancelled', '!=', 1));
            if ($status === 'unpaid') {
                $query->where(fn ($query) => $query->whereNull('product_orders.payment_status')->orWhereNotIn('product_orders.payment_status', [1, 3]));
            } else {
                $query->where('product_orders.payment_status', $status === 'paid' ? 1 : 3);
            }
        }

        $orders = $query->orderByDesc('date_ordered_on')->orderByDesc('product_orders.id')->get();

        foreach ($orders as $order) {
            $hasCustom = \Illuminate\Support\Facades\DB::table('product_slots')
                ->where(function($q) use ($order) {
                    $q->where('order_id', $order->order_id)
                      ->orWhere('order_id', (string)$order->id);
                })
                ->whereNotNull('design_id')
                ->exists();
            $order->has_custom_design = $hasCustom;
            $order->display_currency = $order->converted_amount !== null && $order->selected_currency
                ? $order->selected_currency : ($order->base_currency ?: 'INR');
            $order->display_amount = $order->converted_amount ?? $order->base_amount ?? $order->grand_total_amount;
            $order->status_label = (int) $order->is_cancelled === 1 ? 'Cancelled' : match ((int) $order->payment_status) {
                1 => 'Paid',
                3 => 'Pending',
                default => 'Not Paid',
            };
        }

        $summary = [
            'total_orders' => $orders->count(),
            'total_value' => $orders->reject(fn ($order) => (int) $order->is_cancelled === 1)
                ->sum(fn ($order) => $order->base_amount ?? $order->grand_total_amount)
        ];

        return [
            'orders' => $orders,
            'summary' => $summary
        ];
    }
    public function showInvoice($orderId)
    {
        try {
            $order = ProductOrder::with(['customer', 'orderAddress.state'])
                ->where('order_id', $orderId)
                ->orWhere('id', $orderId)
                ->first();
            if (!$order) {
                return back()->with('error', 'Order not found.');
            }

            // Fetch all product slots for the given order with relationships
            $products = ProductSlot::with([
                'product',
                'productVarient',
                'productOrder.customer.user_addresses',
                'productOrder.orderAddress',
                'productOrder.orderAddress.state'
            ])->whereIn('order_id', [$order->id, (string)$order->order_id])
              ->where(function($q) { $q->where('is_cancelled', '!=', 1)->orWhereNull('is_cancelled'); })
              ->get();

            return view('invoicePages.product_orders_invoice', compact('products'));
        } catch (\Throwable $th) {
            // Optional: Log or handle error
            return back()->with('error', 'Something went wrong while generating the invoice.');
        }
    }
}
