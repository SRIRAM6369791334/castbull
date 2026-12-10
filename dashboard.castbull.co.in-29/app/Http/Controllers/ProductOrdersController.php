<?php

namespace App\Http\Controllers;

use App\Mail\OrderStatusUpdated;
use App\Models\ProductOrder;
use App\Models\ProductSlot;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ProductOrdersController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function index()
    {
        // ->with( 'product', 'orderAddress.area', 'customer' )->whereIn( 'payment_status', [ 1, 2 ] )
        $productOrders =  ProductOrder::query()->with('product', 'orderAddress.area', 'customer', 'useraddress')->where('is_cancelled', '!=', 1)->where('delivery_status', 0)->orderBy('id', 'desc')->get();

        return view('pages.product_orders', compact('productOrders'));
    }


    public function orderStat()
    {
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://apiv2.shiprocket.in/v1/external/auth/login',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => '{"email": "blokert5320@gmail.com","password": "Gokulnath@123"}',
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json'
            ),
        ));
        $SR_login_Response = curl_exec($curl);
        curl_close($curl);
        $SR_login_Response_out = json_decode($SR_login_Response);
        $token = $SR_login_Response_out->{'token'};

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://apiv2.shiprocket.in/v1/external/orders',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Authorization: Bearer' . $token,
            ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);

        $altresponse = json_decode($response);
        // $channelOrderId = $altresponse[ 'data' ][ 0 ][ 'channel_order_id' ];
        // $channelOrders = $altresponse->data[ 0 ];
        if (isset($altresponse->data) && is_array($altresponse->data)) {
            foreach ($altresponse->data as $index => $channelOrder) {
                $channel_order_id = $channelOrder->channel_order_id;
                $channel_customer_name =  $channelOrder->customer_name;
                $channel_customer_email = $channelOrder->customer_email;
                $channel_customer_phone = $channelOrder->customer_phone;
                $channel_total = $channelOrder->total;
                $channel_status = $channelOrder->status;
                $channel_status_code = $channelOrder->status_code;
                $channel_delivered_date = $channelOrder->delivered_date;
                // Add 7 days to the delivered date using strtotime
                $prod = DB::table('product_slots')->where('order_id', $channel_order_id)->first();
                $prodid = DB::table('products')->where('id', $prod->product_id)->first();
                // $return_approval_timestamp = strtotime( $channel_delivered_date . + $prodid->approval_days );
                $return_approval_timestamp = strtotime($channel_delivered_date . '+' . $prodid->approval_days . ' days');
                // Convert the timestamp back to a date string
                $return_approval_date = date('Y-m-d', $return_approval_timestamp);

                DB::table('product_tracking')->where('order_id', $channel_order_id)->update(['delivery_status' => $channel_status_code, 'status' => $channel_status, 'delivered_date' => $channel_delivered_date, 'return_approval_date' => $return_approval_date]);
            }
        } else {
            echo 'No orders found.';
        }
        $finale = $altresponse->data;
        // dd( $finale );

        return view('pages.product_orders1', compact('finale'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */

    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */

    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */

    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */

    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */

    public function destroy($id)
    {
        //
    }

    public function productOrderDeliveryAssign(Request $request)
    {
        $orderId = $request->order_id;
        $deliveryPersonId =  $request->deliver_id;
        $productOrder =   ProductOrder::query()->where('order_id', $orderId)->first();
        $productSlot =  ProductSlot::query()->where('order_id', $orderId);

        if (!$productOrder) {
            return errorResponse('Order Id Not found');
        }

        $productOrder->update([
            'delivery_person_id' => $deliveryPersonId,
            'is_delivery_assigned' => 1
        ]);

        $productSlot->update([
            'deliver_person_id' => $deliveryPersonId
        ]);

        $productOrders =  ProductOrder::query()->with('product', 'orderAddress.area', 'customer')->where('payment_status', 1)->where('delivery_status', 0)->where('is_cancelled', '!=', 1)->get();

        return response()->json([
            'message' => 'Deivery Person assigned Successfully',
            'productOrders' => $productOrders
        ]);
    }

    public function fetchTotalOrders(Request $request)
    {
        try {
            $query = ProductOrder::with('customer')->orderBy('id', 'desc');

            return datatables()->eloquent($query)
                ->addColumn('sno', function ($data) {
                    static $rowNumber = 0;
                    $rowNumber++;
                    $start = request()->input('start', 0);
                    return $start + $rowNumber;
                })
                ->addColumn('orderdate', function ($data) {
                    return $data ? $data->date_ordered_on : '-';
                })
                ->addColumn('orderid', function ($data) {
                    return $data ? $data->order_id : '-';
                })
                ->addColumn('username', function ($data) {
                    return $data->orderAddress->address_username ?? ($data->customer->name ?? '-');
                })
                ->addColumn('total', function ($data) {
                    return $data ? $data->grand_total_amount : '-';
                })

                ->toJson();
            // ->rawColumns(['clientname'])
        } catch (\Throwable $th) {
            Log::error($th);
        }
    }

    private function addOrderImageToZip(\ZipArchive $zip, $url, string $entryName): bool
    {
        $file = $this->orderImagePath($url);
        return $file !== null && $zip->addFile($file, $entryName);
    }

    private function orderImagePath(?string $url): ?string
    {
        if (!$url) {
            return null;
        }

        $path = ltrim(rawurldecode(parse_url($url, PHP_URL_PATH) ?: ''), '/');
        $relative = preg_replace('~\A(?:uploads|storage|public)/~', '', $path);
        if (str_starts_with($relative, 'design-upload/')) {
            $relative = 'user_uploads/'.basename($relative);
        }

        if (!preg_match('~\A(?:[a-z0-9_.-]+/)*[a-z0-9_.-]+\.(?:png|jpe?g|webp|gif)\z~i', $relative)
            || array_intersect(explode('/', $relative), ['.', '..'])) {
            return null;
        }

        $configured = config('filesystems.disks.order-artwork.root');
        $paths = [
            [$configured, $relative],
            [public_path(), $path],
            [public_path(), $relative],
            [public_path('images'), $relative],
            [storage_path('app/public'), $relative],
        ];

        foreach ($paths as [$directory, $relativePath]) {
            $root = realpath($directory);
            $file = $root ? realpath($root.DIRECTORY_SEPARATOR.$relativePath) : false;
            if ($file && str_starts_with($file, $root.DIRECTORY_SEPARATOR) && is_file($file) && @getimagesize($file)) {
                return $file;
            }
        }

        return null;
    }

    private function orderMockupPaths(ProductSlot $slot): array
    {
        $design = $slot->design_id ? DB::table('customproduct_designs')->find($slot->design_id) : null;
        $product = $design ? DB::table('customproducts')->find($design->customproduct_id) : null;
        $screenshots = json_decode($slot->preview_screenshot_url ?? '', true);
        $screenshots = is_array($screenshots) ? $screenshots : ['front' => $slot->preview_screenshot_url];
        $paths = [];

        foreach (['front', 'back', 'right_shoulder', 'left_shoulder'] as $side) {
            $candidates = [
                $design?->{'preview_image_'.$side},
                $screenshots[$side] ?? null,
                $product?->{$side.'_mockup'},
                $side === 'front' ? $slot->product_image : null,
                $design ? 'img/tshirt-'.str_replace('_', '-', $side).'.png' : null,
            ];

            foreach ($candidates as $candidate) {
                $file = $this->orderImagePath($candidate);
                if ($file) {
                    $paths[$side] = $file;
                    break;
                }
            }
        }

        return $paths;
    }

    private function addMockupsToZip(\ZipArchive $zip, ProductSlot $slot, string $folder = ''): void
    {
        foreach ($this->orderMockupPaths($slot) as $side => $file) {
            $name = str_replace(' ', '_', ucwords(str_replace('_', ' ', $side)));
            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            $zip->addFile($file, "{$folder}2_Custom_Mockup_{$name}.{$extension}");
        }
    }

    /**
     * Download Customization Assets ZIP for an Order Item Slot
     */
    public function downloadCustomizationZip($slotId)
    {
        $slot = ProductSlot::find($slotId);

        if (!$slot) {
            abort(404, 'Order item slot not found.');
        }

        $zipName = 'Customization_Order_' . ($slot->order_id ?: $slot->id) . '_Slot_' . $slot->id . '.zip';
        $zipPath = storage_path('app/temp/' . \Illuminate\Support\Str::uuid() . '.zip');

        if (!file_exists(storage_path('app/temp'))) {
            @mkdir(storage_path('app/temp'), 0777, true);
        }

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Could not create ZIP archive.');
        }

        // 1. Add Original Customer Logo (if available)
        if ($slot->custom_logo_url) {
            $ext = pathinfo(parse_url($slot->custom_logo_url, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'png';
            $added = $this->addOrderImageToZip($zip, $slot->custom_logo_url, '1_Original_Customer_Logo.' . $ext);
            if (!$added) {
                $zip->addFromString('1_Original_Customer_Logo_MISSING.txt', "Customer uploaded logo URL: " . $slot->custom_logo_url . "\nFile was not found on local disk or via HTTP.");
            }
        }

        // Add Design Studio uploaded image layers (e.g. pasted logo / dog image)
        if (!empty($slot->design_id)) {
            $layers = DB::table('design_layers')
                ->where('design_id', $slot->design_id)
                ->whereNotNull('source_path')
                ->get();

            $layerIdx = 1;
            foreach ($layers as $layer) {
                if (empty($layer->source_path) || str_starts_with($layer->source_path, 'emoji:')) {
                    continue;
                }
                $ext = pathinfo(parse_url($layer->source_path, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'png';
                $layerTitle = !empty($layer->layer_name) ? preg_replace('/[^A-Za-z0-9_]/', '_', $layer->layer_name) : 'User_Logo_' . $layerIdx;
                $entryName = '1_Uploaded_Logo_' . $layerTitle . '.' . $ext;
                $this->addOrderImageToZip($zip, $layer->source_path, $entryName);
                $layerIdx++;
            }
        }

        $this->addMockupsToZip($zip, $slot);

        // 3. Add Spec Sheet PDF to ZIP
        try {
            $pdfContent = $this->getSpecSheetPdfContent($slot);
            if ($pdfContent) {
                $zip->addFromString('3_Specsheet.pdf', $pdfContent);
            }
        } catch (\Exception $e) {}

        // 4. Add Customization Specifications TXT File
        $specsText = "=========================================================\n";
        $specsText .= "SAALUVESA - CUSTOM EMBROIDERY & PRINTING SPECIFICATIONS\n";
        $specsText .= "=========================================================\n\n";
        $specsText .= "Order ID: " . ($slot->order_id ?: $slot->id) . "\n";
        $specsText .= "Item Name: " . $slot->product_name . "\n";
        $specsText .= "Size: " . ($slot->size_value ?: 'N/A') . " | Color: " . ($slot->color_value ?: 'N/A') . "\n";
        $specsText .= "Quantity: " . $slot->quantity . "\n";
        $specsText .= "---------------------------------------------------------\n";
        $specsText .= "CUSTOMIZATION DETAILS:\n";
        $specsText .= "---------------------------------------------------------\n";
        $specsText .= "Technique / Method: " . strtoupper($slot->customization_method ?: $slot->customization_type ?: 'CUSTOM PRINT') . "\n";
        $specsText .= "Placement Position: " . strtoupper($slot->customization_position ?: 'FRONT') . "\n";
        $specsText .= "Custom Text: " . ($slot->custom_text ?: 'N/A') . "\n";
        $specsText .= "Text Color: " . ($slot->custom_text_color ?: 'Standard') . "\n";
        $specsText .= "Customization Price: $" . number_format($slot->customization_price, 2) . "\n";
        $specsText .= "=========================================================\n";

        $zip->addFromString('4_Specifications.txt', $specsText);
        $zip->close();

        return response()->download($zipPath, $zipName)->deleteFileAfterSend(true);
    }

    /**
     * Download All Customization Artworks ZIP for an entire Order
     */
    public function downloadOrderCustomizationZip($orderId)
    {
        // Handle Bulk Orders specifically
        if (\Illuminate\Support\Str::startsWith($orderId, 'ORD-SAA-BULK-')) {
            $bulkOrderRawId = str_replace('ORD-SAA-BULK-', '', $orderId);
            $bulkOrder = \App\Models\BulkOrder::find((int)$bulkOrderRawId);

            if (!$bulkOrder || empty($bulkOrder->custom_image)) {
                abort(404, 'No customization artworks found for this bulk order.');
            }

            $zipName = 'BulkOrder_' . $orderId . '_Assets.zip';
            $zipPath = storage_path('app/temp/' . \Illuminate\Support\Str::uuid() . '.zip');

            if (!file_exists(storage_path('app/temp'))) {
                @mkdir(storage_path('app/temp'), 0777, true);
            }

            $zip = new \ZipArchive();
            if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                abort(500, 'Could not create ZIP archive.');
            }

            $imageUrl = asset('images/' . $bulkOrder->custom_image);
            $ext = pathinfo(parse_url($imageUrl, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'png';
            $this->addOrderImageToZip($zip, $imageUrl, 'Bulk_Order_Custom_Image.' . $ext);

            $zip->close();
            return response()->download($zipPath, $zipName)->deleteFileAfterSend(true);
        }

        $slots = ProductSlot::where('order_id', $orderId)->get();

        if ($slots->isEmpty()) {
            $order = ProductOrder::where('order_id', $orderId)->orWhere('id', $orderId)->first();
            if ($order) {
                $slots = ProductSlot::where('order_id', $order->order_id)->orWhere('order_id', $order->id)->get();
            }
        }

        if ($slots->isEmpty()) {
            abort(404, 'No customization artworks found for this order.');
        }

        $zipName = 'Order_' . $orderId . '_All_Artworks.zip';
        $zipPath = storage_path('app/temp/' . \Illuminate\Support\Str::uuid() . '.zip');

        if (!file_exists(storage_path('app/temp'))) {
            @mkdir(storage_path('app/temp'), 0777, true);
        }

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Could not create ZIP archive.');
        }

        foreach ($slots as $slot) {
            $cleanName = preg_replace('/[^A-Za-z0-9_]/', '_', $slot->product_name ?: 'Item');
            $subfolder = "Slot_{$slot->id}_{$cleanName}/";

            // 1. Add Original Customer Logo
            if ($slot->custom_logo_url) {
                $ext = pathinfo(parse_url($slot->custom_logo_url, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'png';
                $added = $this->addOrderImageToZip($zip, $slot->custom_logo_url, $subfolder . '1_Original_Customer_Logo.' . $ext);
                if (!$added) {
                    $zip->addFromString($subfolder . '1_Original_Customer_Logo_MISSING.txt', "Customer uploaded logo URL: " . $slot->custom_logo_url . "\nFile was not found on local disk or via HTTP.");
                }
            }

            // Add Design Studio uploaded image layers (e.g. pasted logo / dog image)
            if (!empty($slot->design_id)) {
                $layers = DB::table('design_layers')
                    ->where('design_id', $slot->design_id)
                    ->whereNotNull('source_path')
                    ->get();

                $layerIdx = 1;
                foreach ($layers as $layer) {
                    if (empty($layer->source_path) || str_starts_with($layer->source_path, 'emoji:')) {
                        continue;
                    }
                    $ext = pathinfo(parse_url($layer->source_path, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'png';
                    $layerTitle = !empty($layer->layer_name) ? preg_replace('/[^A-Za-z0-9_]/', '_', $layer->layer_name) : 'User_Logo_' . $layerIdx;
                    $entryName = $subfolder . '1_Uploaded_Logo_' . $layerTitle . '.' . $ext;
                    $this->addOrderImageToZip($zip, $layer->source_path, $entryName);
                    $layerIdx++;
                }
            }

            $this->addMockupsToZip($zip, $slot, $subfolder);

            // 3. Add Spec Sheet PDF to ZIP
            try {
                $pdfContent = $this->getSpecSheetPdfContent($slot);
                if ($pdfContent) {
                    $zip->addFromString("{$subfolder}3_Specsheet.pdf", $pdfContent);
                }
            } catch (\Exception $e) {}

            // 4. Customization Specs TXT
            $specsText = "=========================================================\n";
            $specsText .= "SAALUVESA - CUSTOM EMBROIDERY & PRINTING SPECIFICATIONS\n";
            $specsText .= "=========================================================\n\n";
            $specsText .= "Order ID: " . ($slot->order_id ?: $slot->id) . "\n";
            $specsText .= "Item Name: " . $slot->product_name . "\n";
            $specsText .= "Size: " . ($slot->size_value ?: 'N/A') . " | Color: " . ($slot->color_value ?: 'N/A') . "\n";
            $specsText .= "Quantity: " . $slot->quantity . "\n";
            $specsText .= "---------------------------------------------------------\n";
            $specsText .= "CUSTOMIZATION DETAILS:\n";
            $specsText .= "---------------------------------------------------------\n";
            $specsText .= "Technique / Method: " . strtoupper($slot->customization_method ?: $slot->customization_type ?: 'CUSTOM PRINT') . "\n";
            $specsText .= "Placement Position: " . strtoupper($slot->customization_position ?: 'FRONT') . "\n";
            $specsText .= "Custom Text: " . ($slot->custom_text ?: 'N/A') . "\n";
            $specsText .= "Text Color: " . ($slot->custom_text_color ?: 'Standard') . "\n";
            $specsText .= "Customization Price: $" . number_format($slot->customization_price, 2) . "\n";
            $specsText .= "=========================================================\n";

            $zip->addFromString("{$subfolder}4_Specifications.txt", $specsText);
        }

        $zip->close();

        return response()->download($zipPath, $zipName)->deleteFileAfterSend(true);
    }

    /**
     * Download or view Spec Sheet PDF for an Order Item Slot
     */
    public function downloadSpecSheetPdf($slotId)
    {
        $slot = ProductSlot::find($slotId);
        if (!$slot) {
            abort(404, 'Order item slot not found.');
        }

        $pdfContent = $this->getSpecSheetPdfContent($slot);

        if ($pdfContent) {
            return response($pdfContent, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="SpecSheet_Slot_' . $slot->id . '.pdf"'
            ]);
        }

        abort(500, 'Could not generate SpecSheet PDF.');
    }

    /**
     * Generate raw binary PDF content for a SpecSheet
     */
    private function getSpecSheetPdfContent($slot)
    {
        $mockupBase64 = '';
        $mockupViews = [];
        foreach ($this->orderMockupPaths($slot) as $side => $file) {
            $bytes = file_get_contents($file);
            $mime = mime_content_type($file);
            if ($bytes !== false && $mime) {
                $mockupViews[$side] = "data:{$mime};base64,".base64_encode($bytes);
            }
        }

        $html = view('artworks.specsheet', compact('slot', 'mockupBase64', 'mockupViews'))->render();

        if (class_exists('\Barryvdh\DomPDF\Facade\Pdf')) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('a4', 'portrait');
            return $pdf->output();
        }

        return null;
    }
}
