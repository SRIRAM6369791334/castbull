<?php

namespace App\Http\Controllers;

use App\Models\ProductOrder;
use App\Models\ProductRefund;
use App\Models\ProductSlot;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductSlotController extends Controller
{
    public function getProductSlots($orderId)
    {
        $productSlots = ProductSlot::query()->with("order.customer.user_addresses", "product", "productVarient")->where("order_id", $orderId)->get()->map(function ($item) {
            $item->delivery_date = Carbon::parse($item->delivery_date)->format('d-M-Y');
            return $item;
        });


        return view("pages.product_slots", compact("productSlots"));
    }

    public function getProductSlotss($orderId)
    {
        $productSlotss = ProductSlot::query()->with("order.customer.user_addresses", "product", "productVarient")->where("order_id", $orderId)->get()->map(function ($item) {
            $item->delivery_date = Carbon::parse($item->delivery_date)->format('d-M-Y');
            return $item;
        });





        return view("pages.orderslot", compact("productSlotss"));
    }


    public function cancelProductSlot(Request $request)
    {
        $data = $request->validate(['product_slot_id' => 'required|integer']);
        $initialSlot = ProductSlot::findOrFail($data['product_slot_id']);

        DB::transaction(function () use ($initialSlot) {
            $order = ProductOrder::where('order_id', $initialSlot->order_id)->lockForUpdate()->firstOrFail();
            $slot = ProductSlot::whereKey($initialSlot->id)->lockForUpdate()->firstOrFail();
            if ((int) $slot->is_cancelled === 1) {
                return;
            }

            abort_unless((int) $slot->is_cancelled === 2
                || ((int) $order->payment_status !== 1 && (int) $slot->delivery_status === 0),
                409, 'This order line is no longer eligible for cancellation.');

            if ($slot->stock_debit) {
                $this->restoreShopStock($slot);
            }

            ProductRefund::firstOrCreate(
                ['order_id' => $slot->order_id, 'slot_id' => $slot->id],
                ['cancelled_by' => 'Admin', 'refund_status' => 0]
            );
            $slot->update(['is_cancelled' => 1, 'delivery_status' => 5]);

            if (!ProductSlot::where('order_id', $order->order_id)
                ->where(fn ($query) => $query->whereNull('is_cancelled')->orWhere('is_cancelled', '!=', 1))->exists()) {
                $order->update(['is_cancelled' => 1, 'delivery_status' => 5]);
            }
        }, 3);

        $productSlots = ProductSlot::with('order.customer.user_addresses', 'product', 'productVarient')
            ->where('order_id', $initialSlot->order_id)->get()->map(function ($slot) {
                $slot->delivery_date = Carbon::parse($slot->delivery_date)->format('d-M-Y');
                return $slot;
            });

        return response()->json(['message' => 'Slot cancelled successfully', 'productSlots' => $productSlots]);
    }

    private function restoreShopStock(ProductSlot $slot): void
    {
        $debit = $slot->stock_debit;
        $quantity = (int) $debit['quantity'];
        $productQuery = DB::table('products')->where('id', $slot->product_id);
        abort_unless($productQuery->lockForUpdate()->first() && $quantity > 0, 409, 'The recorded inventory debit cannot be restored.');

        $stock = null;
        if ($debit['stock_row_id']) {
            $stockQuery = DB::table('productstocks')->where('id', $debit['stock_row_id'])->where('productid', $slot->product_id);
            $stock = $stockQuery->lockForUpdate()->first();
            abort_unless($stock && (int) $stock->salestock >= $quantity, 409, 'The recorded stock is unavailable for restoration.');
            $stockQuery->update([
                'availablestock' => $stock->availablestock + $quantity,
                'salestock' => $stock->salestock - $quantity,
                'last_stockupdate_date' => now(),
            ]);
        }

        if ($debit['variant_id'] && (!$stock || (int) $stock->pro_ver_id === (int) $debit['variant_id'])) {
            $variant = DB::table('product_varient')->where('id', $debit['variant_id'])->where('product_id', $slot->product_id);
            abort_unless($variant->lockForUpdate()->first(), 409, 'The recorded variant is unavailable for restoration.');
            if ($stock) {
                $variant->update(['product_qty' => $stock->availablestock + $quantity, 'updated_at' => now()]);
            } else {
                $variant->increment('product_qty', $quantity, ['updated_at' => now()]);
            }
        }

        $sharedStock = DB::table('productstocks')->where('productid', $slot->product_id)->where('pro_ver_id', 0)
            ->orderBy('id')->value('availablestock');
        if ($sharedStock !== null) {
            $productQuery->update(['product_quantity' => $sharedStock]);
        } else {
            $productQuery->increment('product_quantity', $quantity);
        }
    }

    public function cancelrequests(){
        $requests = DB::table('product_orders')->where('is_cancelled',2)->get();
        return view("pages.cancelproduct", compact("requests"));
    }

    public function approverequest(Request $request){

        $curl = curl_init();
        curl_setopt_array( $curl, array(
            CURLOPT_URL => 'https://apiv2.shiprocket.in/v1/external/auth/login',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS =>'{"email": "thiruvenkatesh.sts@gmail.com","password": "Thiru@123"}',
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json'
            ),
        ) );
        $SR_login_Response = curl_exec( $curl );
        curl_close( $curl );
        $SR_login_Response_out = json_decode( $SR_login_Response );
        $token = $SR_login_Response_out-> {
            'token'}
            ;
            
        $curl = curl_init();

        // GETTING ORDER_ID FROM AJAX
        $order_id = $request->order_id;
        $shiprocket_order_id = DB::table('product_tracking')->where('order_id',$order_id)->first();

        curl_setopt_array($curl, array(
        CURLOPT_URL => 'https://apiv2.shiprocket.in/v1/external/orders/cancel',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS =>'{
        "ids": ['.$shiprocket_order_id->shiprocket_order_id.']
        }',
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json',
            'Authorization: Bearer'.$token
        ),
        ));

        $response = curl_exec($curl);

        curl_close($curl);

        DB::table('product_orders')->where('order_id',$order_id)->update(['is_cancelled'=> 1]);
        DB::table('product_tracking')->where('order_id',$order_id)->update(['tracking_url'=> 0]);

        $pendindRequests = DB::table('product_orders')->where('is_cancelled', 2)->get();

        return response()->json([
            "message" => "Order cancelled Successfully",
            "pendingRequests" => $pendindRequests
        ]);
    }

    // VIEWING THE RETURN REQUESTS
    public function returnrequests(){
        $requests = DB::table('product_tracking')->where('return_requested',1)->get();
        return view("pages.return_product", compact("requests"));
    }
    
    // APPROVE RETURN REQUESTS 
    public function approveReturnRequest(Request $request){

        // SHIPROCKET LOGIN
        $curl = curl_init();
        curl_setopt_array( $curl, array(
            CURLOPT_URL => 'https://apiv2.shiprocket.in/v1/external/auth/login',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS =>'{"email": "thiruvenkatesh.sts@gmail.com","password": "Thiru@123"}',
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json'
            ),
        ) );
        $SR_login_Response = curl_exec( $curl );
        curl_close( $curl );
        $SR_login_Response_out = json_decode( $SR_login_Response );
        $token = $SR_login_Response_out-> {
            'token'}
            ;

        $order_id = $request->order_id;
        $order = DB::table('product_tracking')->where('order_id',$order_id)->get();
        $sip = $order->shiprocket_order_id;

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => "https://apiv2.shiprocket.in/v1/external/orders/show/$sip",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Authorization: Bearer'.$token,
            ),
        ));

        $response = curl_exec($curl);

        $data = json_decode($response);
        $channel_id = $data['data']['channel_id'];
        dd($channel_id);
        curl_close($curl);

        
        $product_order = DB::table('product_orders')->where('order_id',$order_id)->get();
        $product_order_address = DB::table('product_order_user_addresses')->where('order_id',$order_id)->get();
        $user =  DB::table('users')->where('user_id',$order->user_id)->get();

        $get_product = DB::table( 'product_slots' )
            ->join( 'product_orders', 'product_orders.order_id', '=', 'product_slots.order_id' )
            ->join( 'products', 'products.id', '=', 'product_slots.product_id' )
            ->join( 'product_varient', 'product_varient.id', '=', 'product_slots.product_varient_id' )
            ->select( 'product_slots.*', 'product_varient.*', 'product_orders.*', 'products.*', 'products.id as ogid' )
            ->where( 'product_slots.order_id', $order_id )->get();

             $html = '';

            // dd( $get_total );

            // store multiple products for shiprocket

            foreach ( $get_product as $product ) {
                $html .= '{
                    "name": "' . $product->product_name . '",
                    "qc_enable":true,
                    "qc_product_name": "' . $product->product_name . '",
                    "sku": "' . $product->ogid . '",
                    "units": ' . $product->quantity . ',
                    "selling_price": "' . $product->offer_price . '",
                    "discount": "",
                    "qc_brand":"Levi",
                    "qc_product_image":""
                },';
            }

            $html = rtrim( $html, ',' );

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://apiv2.shiprocket.in/v1/external/orders/create/return',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS =>'{
            "order_id": "'.$order->shiprocket_order_id.'",
            "order_date": "'.$product_order->date_ordered_on->format('Y-m-d').'",
            "channel_id": "'.$channel_id.'",
            "pickup_customer_name": "'.$user->name.'",
            "pickup_last_name": "",
            "company_name":"",
            "pickup_address": "'.$product_order_address->address_line_one.'",
            "pickup_address_2": "",
            "pickup_city": "'.$product_order_address->city.'",
            "pickup_state": "'.$product_order_address->state.'",
            "pickup_country": "India",
            "pickup_pincode": '.$product_order_address->pincode.',
            "pickup_email": "'.$user->email.'",
            "pickup_phone": "'.$user->phone_number.'",
            "pickup_isd_code": "91",
            "shipping_customer_name": "Jax", 
            "shipping_last_name": "Doe",
            "shipping_address": "Castle",
            "shipping_address_2": "Bridge",
            "shipping_city": "ghaziabad",
            "shipping_country": "India",
            "shipping_pincode": 201005,
            "shipping_state": "Uttarpardesh",
            "shipping_email": "kumar.abhishek@shiprocket.com",
            "shipping_isd_code": "91",
            "shipping_phone": 8888888888,

            
            "order_items": [
                '.$html.'
            ],
            "payment_method": "PREPAID",
            "total_discount": "0",
            "sub_total": '.$product_order->grand_total_amount.',
            "length": 11,
            "breadth": 11,
            "height": 11,
            "weight": 0.5
            }',
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Authorization: Bearer'.$token,
            ),
        ));

        $response = curl_exec($curl);

        curl_close($curl);

        // GENERATING SEPARATE AWB CODE FOR RETURN ORDERS

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://apiv2.shiprocket.in/v1/external/courier/assign/awb',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS =>'{
            "shipment_id": "'.$order->shiprocket_shipment_id.'",
            "courier_id": "",
            "status": "",
            "is_return": "1"
            }',
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json'
            ),
        ));

        $response = curl_exec($curl);

        curl_close($curl);

    }

    // REJECT RETURN REQUESTS
    public function rejectReturnRequests(Request $request){
        $order_id = $request->order_id;
        DB::table('product_tracking')->where('order_id',$order_id)->update(['return_requested'=> 3]);

        $requests = DB::table('product_tracking')->where('return_requested',1)->get();

        return response()->json([
            "message" => "Return Rejected Successfully",
            "requests" => $requests
        ]);
    }
}
