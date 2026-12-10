<?php

namespace App\Http\Controllers;

use App\Models\BulkOrder;
use App\Models\Design;
use App\Mail\BulkOrderApproved;
use App\Mail\BulkOrderRejected;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class BulkOrderController extends Controller
{
    public function index()
    {
        return view('pages.bulk_orders', ['bulkOrders' => $this->listOrders()]);
    }

    public function updateNotes(Request $request, BulkOrder $order)
    {
        $data = $request->validate(['internal_notes' => 'present|nullable|string|max:4000']);
        $order->internal_notes = $data['internal_notes'];
        $order->save();

        return response()->json(['bulkOrders' => $this->listOrders()]);
    }

    public function artwork(BulkOrder $order)
    {
        $path = $this->artworkPath($order);
        abort_unless($path, 404);

        return response()->file($path, ['X-Content-Type-Options' => 'nosniff']);
    }

    private function artworkPath(BulkOrder $order): ?string
    {
        if (!preg_match('~\Abulk_orders/([a-z0-9_.-]+\.(?:jpe?g|png|webp))\z~i', $order->custom_image ?? '', $parts)) {
            return null;
        }

        $disk = Storage::disk('website-bulk-artwork');
        if ($disk->exists($parts[1])) {
            return $disk->path($parts[1]);
        }

        $path = public_path('images/bulk_orders/'.$parts[1]);
        return is_file($path) ? $path : null;
    }

    private function listOrders()
    {
        $orders = BulkOrder::latest()->get();
        $catalogue = Design::whereIn('id', $orders->where('product_type', 'own_design')->pluck('product_id')->filter()->unique())->get()->keyBy('id');

        return $orders->map(function (BulkOrder $order) use ($catalogue) {
            $design = $order->product_type === 'own_design' ? $catalogue->get($order->product_id) : null;
            $order->catalogue_title = $design?->title;
            $order->catalogue_image_url = $design?->image ? asset('images/'.$design->image) : null;
            $order->custom_image_url = $this->artworkPath($order) ? route('bulk-orders.artwork', $order) : null;
            $order->requested_on = $order->created_at?->format('d-m-Y H:i A');
            return $order;
        });
    }

    public function updateStatus(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:bulk_orders,id',
            'status' => 'required|in:1,2',
            'admin_notes' => 'required_if:status,2',
        ]);

        try {
            $bulkOrder = BulkOrder::findOrFail($request->id);
            $bulkOrder->status = $request->status;
            
            if ($request->status == 2) {
                $bulkOrder->admin_notes = $request->admin_notes;
            } else {
                $bulkOrder->admin_notes = null;
            }
            
            $bulkOrder->save();

            // Send Email
            if ($request->status == 1) {
                Mail::to($bulkOrder->email)->send(new BulkOrderApproved($bulkOrder));
            } else {
                Mail::to($bulkOrder->email)->send(new BulkOrderRejected($bulkOrder));
            }

            return response()->json([
                'success' => true,
                'message' => 'Status updated and email sent successfully!',
                'bulkOrders' => $this->listOrders()
            ]);
        } catch (\Exception $e) {
            Log::error('Bulk Order Status Update Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateDetails(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:bulk_orders,id',
            'final_size' => 'nullable|string|max:255',
            'final_color' => 'nullable|string|max:255',
            'final_qty' => 'nullable|integer|min:1',
            'final_rate' => 'nullable|numeric|min:0',
        ]);

        try {
            $bulkOrder = BulkOrder::findOrFail($request->id);
            $bulkOrder->final_size = $request->final_size;
            $bulkOrder->final_color = $request->final_color;
            $bulkOrder->final_qty = $request->final_qty;
            $bulkOrder->final_rate = $request->final_rate;
            $bulkOrder->save();

            return response()->json([
                'success' => true,
                'message' => 'Final details saved successfully!',
                'bulkOrders' => $this->listOrders()
            ]);
        } catch (\Exception $e) {
            Log::error('Bulk Order Details Update Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong: ' . $e->getMessage()
            ], 500);
        }
    }
}
