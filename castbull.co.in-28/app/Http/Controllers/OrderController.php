<?php

namespace App\Http\Controllers;

use App\Mail\AdminOrderNotification;
use App\Mail\OrderSuccess;
use App\Models\Cart;
use App\Models\CustomproductDesign;
use App\Models\Product;
use App\Models\ProductOrder;
use App\Services\ShopInventory;
use Illuminate\Validation\ValidationException;
use App\Models\ProductOrderDetail;
use App\Models\ProductOrderUserAddress;
use App\Models\SampleOrderFullDetail;
use App\Models\UserAddress;
use App\Services\PayPalService;
use App\Services\CurrencyService;
use App\Models\BankDetails;
use Razorpay\Api\Api;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    /**
     * Show the checkout page.
     */
    public function checkout()
    {
        $user = Auth::user();
        $sessionId = session()->getId();

        $query = Cart::with(['design', 'sample']);

        if ($user) {
            $query->where('user_id', $user->user_id);
        } else {
            $query->where('session_id', $sessionId);
        }

        $cartItems = $query->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        if ($cartItems->contains(fn (Cart $item) => $item->hasUnavailableSample())) {
            return redirect()->route('cart.index');
        }

        // Addresses only for logged in users
        $addresses = $user ? UserAddress::where('user_id', $user->user_id)->get() : collect([]);
        $defaultAddress = $addresses->firstWhere('id', $user?->user_default_address_id) ?? $addresses->first();

        $subtotal = $cartItems->sum(function($item) {
            return $item->price * $item->product_quantity;
        });

        $currency = session('currency', 'INR');
        $currencyService = app(CurrencyService::class);
        $displayTotal = $currencyService->convert('INR', $currency, $subtotal);
        $lineTotal = $cartItems->sum(fn ($item) => $currencyService->convert('INR', $currency, $item->price * $item->product_quantity));
        $roundingAdjustment = round($displayTotal - $lineTotal, 2);
        $currencySymbol = $currencyService->getSupportedCurrencies()[$currency]['symbol'] ?? '₹';
        $bankDetails = BankDetails::all();

        $totalQuantity = $cartItems->sum('product_quantity');
        $checkoutSetting = \App\Models\CheckoutSetting::first();
        $paypalMaxQty = $checkoutSetting ? $checkoutSetting->paypal_max_quantity : 10;
        $cartReview = $this->cartReview($cartItems);
        $paypalQuote = null;
        if ($totalQuantity <= $paypalMaxQty) {
            try {
                $paypalQuote = $this->paypalQuote($subtotal);
            } catch (\Exception $e) {
                report($e);
            }
        }

        return view('pages.checkout', compact('cartItems', 'addresses', 'defaultAddress', 'subtotal', 'bankDetails', 'totalQuantity', 'paypalMaxQty', 'paypalQuote', 'cartReview', 'roundingAdjustment', 'currencySymbol'));
    }

    /**
     * Handle the order placement and data snapshotting.
     */
    /**
     * Handle the order placement and data snapshotting.
     */
    public function placeOrder(Request $request)
    {
        $user = Auth::user();
        Log::info('Order Placement Started', ['user_id' => $user->user_id, 'payment_method' => $request->payment_method]);
        
        $request->validate([
            'address_id' => 'required|exists:user_addresses,id',
            'payment_method' => 'required|string',
            'printing_method' => 'required|string|in:CTF,DTG',
            'bank_country' => 'required_if:payment_method,mp|nullable|string|exists:bank_details,bank_country',
            'cart_review' => 'nullable|string|size:64',
            'order_notes' => 'nullable|string|max:2000',
            'paypal_order_id' => 'nullable|string',
            'paypal_payer_id' => 'nullable|string',
        ]);

        // Handle PayPal Payment flow
        if ($request->payment_method === 'paypal') {
            return $this->processPayPalOrder($request, $user);
        }

        // Handle COD / Manual Payment flow (Direct from Cart)
        return $this->processDirectOrder($request, $user);
    }

    /**
     * Process Razorpay Order (Post-Payment)
     */
    private function processRazorpayOrder(Request $request, $user)
    {
        $checkoutData = session('checkout_data');

        if (!$checkoutData) {
            return response()->json([
                'success' => false, 
                'message' => 'Session expired or invalid. Please try again.'
            ], 400);
        }

        if (!$request->razorpay_payment_id || !$request->razorpay_order_id || !$request->razorpay_signature) {
             return response()->json([
                'success' => false,
                'message' => 'Invalid payment details'
            ], 422);
        }

        // Update Razorpay Invoice ID if needed (or verify order ID matches)
        if ($checkoutData['razorpay_order_id'] !== $request->razorpay_order_id) {
            return response()->json([
                'success' => false,
                'message' => 'Order ID mismatch.'
            ], 400);
        }

        try {
            $api = new Api(config('services.razorpay.key_id'), config('services.razorpay.key_secret'));
            
            $attributes = [
                'razorpay_order_id' => $request->razorpay_order_id,
                'razorpay_payment_id' => $request->razorpay_payment_id,
                'razorpay_signature' => $request->razorpay_signature
            ];

            $api->utility->verifyPaymentSignature($attributes);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Payment verification failed: ' . $e->getMessage()
            ], 500);
        }

        // Payment Verified. Create Order from Session Data.
        DB::beginTransaction();
        try {
            $cartItems = collect($checkoutData['cart_items']); // Restore collection
            $totalAmount = $checkoutData['total_amount'];
            $addressId = $checkoutData['address_id'];
            
            $address = UserAddress::findOrFail($addressId);
            $stockDebits = $this->deductShopItems($cartItems);

            // 1. Create ProductOrder
            $orderId = $this->generateOrderId();
            $firstItem = $cartItems->first();
            $orderType = 0;
            if (isset($firstItem['product_type']) && $firstItem['product_type'] === 'sample') $orderType = 1;
            elseif (isset($firstItem['product_type']) && $firstItem['product_type'] === 'own') $orderType = 2;

            // Get selected currency info
            $selectedCurrency = session('currency', 'INR');
            $currencyService = app(CurrencyService::class);
            $exchangeRate = $currencyService->getRate('INR', $selectedCurrency);
            $convertedAmount = $currencyService->convert('INR', $selectedCurrency, $totalAmount);

            $order = ProductOrder::create([
                'order_id' => $orderId,
                'user_id' => $user->user_id,
                'total_amount' => $totalAmount,
                'grand_total_amount' => $totalAmount,
                'payment_method' => 'razorpay',
                'payment_status' => 1, // Paid
                'delivery_status' => 0,
                'razorpay_order_id' => $request->razorpay_order_id,
                'razorpay_payment_id' => $request->razorpay_payment_id,
                'order_type' => $orderType,
                'date_ordered_on' => now(),
                'gst_amount' => 0,
                'discount_amount' => 0,
                'delivery_charge' => 0,
                'is_cancelled' => 0,
                'approve_staus' => 0,
                'base_currency' => 'INR',
                'base_amount' => $totalAmount,
                'selected_currency' => $selectedCurrency,
                'converted_amount' => $convertedAmount,
                'exchange_rate' => $exchangeRate,
            ]);

            // 2. Create ProductOrderDetail & Deduct Stock
            foreach ($cartItems as $index => $item) {
                $designSnapshot = null;
                if ($item['product_type'] === 'custom' && isset($item['design_id'])) {
                    $designSnapshot = $this->captureDesignSnapshot($order->order_id, $item);
                }

                \App\Models\ProductOrderDetail::create([
                    'stock_debit' => $stockDebits[$index] ?? null,
                    'order_id' => $order->order_id,
                    'product_id' => $item['product_id'],
                    'product_varient_id' => $item['product_varient_id'] ?? null,
                    'product_name' => $item['product_name'],
                    'product_image' => $item['product_image'],
                    'product_rate' => $item['price'],
                    'quantity' => $item['product_quantity'],
                    'product_total' => $item['price'] * $item['product_quantity'],
                    'size_value' => $item['product_size'],
                    'color_value' => $item['product_color'],
                    'delivery_status' => 0,
                    'approve_staus' => 0,
                    'design_id' => $item['design_id'] ?? null,
                    'snapshot_path' => $designSnapshot['path'] ?? null,
                    'snapshot_json' => isset($designSnapshot['json']) ? json_encode($designSnapshot['json']) : null,
                    'customization_type' => $item['customization_type'] ?? 'none',
                    'customization_method' => $item['customization_method'] ?? 'none',
                    'customization_position' => $item['customization_position'] ?? 'none',
                    'custom_text' => $item['custom_text'] ?? null,
                    'custom_text_color' => $item['custom_text_color'] ?? null,
                    'custom_logo_url' => $item['custom_logo_url'] ?? null,
                    'customization_price' => $item['customization_price'] ?? 0.00,
                    'preview_screenshot_url' => $item['preview_screenshot_url'] ?? null,
                ]);

                // Update Stock
            }

            // 3. Create SampleOrderFullDetail
            $this->createOrderFullDetail($order, $user, $address, $totalAmount, 'razorpay', $request->razorpay_order_id, $request->razorpay_payment_id, $cartItems, $request->printing_method, $request->bank_country);

            // 4. Create ProductOrderUserAddress
            $this->createOrderUserAddress($order, $user, $address);

            // 5. Clear Cart
            Cart::where('user_id', $user->user_id)->delete();
            session()->forget('checkout_data');

            DB::commit();

            // Send order confirmation email
            try {
                Mail::to($user->email)->send(new OrderSuccess($order, $user, $cartItems));
            } catch (\Exception $e) {
                // Log the error but don't fail the order
                \Log::warning('Failed to send order confirmation email: ' . $e->getMessage());
            }

            // Send admin notification email
            try {
                $adminEmail = env('ADMIN_EMAIL', 'ss9819690@gmail.com');
                Mail::to($adminEmail)->send(new AdminOrderNotification($order, $user, $cartItems));
            } catch (\Exception $e) {
                // Log the error but don't fail the order
                \Log::warning('Failed to send admin notification email: ' . $e->getMessage());
            }

            Log::info('Order Placement Completed', ['order_id' => $order->order_id]);

             return response()->json([
                'success' => true,
                'message' => 'Order placed successfully!',
                'order_id' => $order->order_id,
                'redirect' => route('order.success') . '?id=' . $order->order_id
            ]);

        } catch (ValidationException $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->validator->errors()->first()], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Failed to place order: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Capture a frozen snapshot of the design files and JSON
     */
    private function captureDesignSnapshot($orderId, $cartItem)
    {
        try {
            $design = CustomproductDesign::find($cartItem['design_id']);
            if (!$design) return null;

            $snapshotFolder = "order_snapshots/order_{$orderId}/item_{$cartItem['product_id']}";
            $snapshotData = [
                'path' => $snapshotFolder,
                'json' => [
                    'front' => $design->design_json_front,
                    'back' => $design->design_json_back,
                    'chest' => $design->design_json_chest,
                ]
            ];

            // Copy physical files to snapshot folder
            $sides = ['front', 'back', 'chest', 'shoulder', 'right_shoulder', 'left_shoulder'];
            foreach ($sides as $side) {
                $col = "preview_image_{$side}";
                if ($design->$col && Storage::disk('shared')->exists($design->$col)) {
                    $ext = pathinfo($design->$col, PATHINFO_EXTENSION) ?: 'png';
                    $newPath = "{$snapshotFolder}/{$side}.{$ext}";
                    Storage::disk('shared')->copy($design->$col, $newPath);
                }
            }

          // Mark design as ordered
            $design->update(['status' => 'ordered']);

            return $snapshotData;
        } catch (\Exception $e) {
            \Log::error('Snapshot Error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Process PayPal Order (Post-Payment Capture)
     */
    private function processPayPalOrder(Request $request, $user)
    {
        $checkoutData = session('checkout_data');

        if (!$checkoutData) {
            return response()->json([
                'success' => false, 
                'message' => 'Session expired or invalid. Please try again.'
            ], 400);
        }

        if (!$request->paypal_order_id) {
             return response()->json([
                'success' => false,
                'message' => 'Invalid payment details'
            ], 422);
        }

        // Verify PayPal order ID matches
        if ($checkoutData['paypal_order_id'] !== $request->paypal_order_id) {
            return response()->json([
                'success' => false,
                'message' => 'Order ID mismatch.'
            ], 400);
        }

        DB::beginTransaction();
        try {
            $cartItems = collect($checkoutData['cart_items']);
            $totalAmount = $checkoutData['total_amount'];
            $addressId = $checkoutData['address_id'];
            
            $address = UserAddress::findOrFail($addressId);
            $stockDebits = $this->deductShopItems($cartItems);

            // Reject unavailable stock before capturing payment.
            try {
                $captureResult = (new PayPalService())->captureOrder($request->paypal_order_id);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Payment capture failed: ' . $e->getMessage()], 500);
            }

            $payerID = $captureResult['payer']['payer_id'] ?? null;
            $captureID = $captureResult['purchase_units'][0]['payments']['captures'][0]['id'] ?? null;

            // 1. Create ProductOrder
            $orderId = $this->generateOrderId();
            $firstItem = $cartItems->first();
            $orderType = 0;
            if (isset($firstItem['product_type']) && $firstItem['product_type'] === 'sample') $orderType = 1;
            elseif (isset($firstItem['product_type']) && $firstItem['product_type'] === 'own') $orderType = 2;

            $order = ProductOrder::create([
                'order_id' => $orderId,
                'user_id' => $user->user_id,
                'total_amount' => $totalAmount,
                'grand_total_amount' => $totalAmount,
                'payment_method' => 'paypal',
                'payment_status' => 1, // Paid
                'delivery_status' => 0,
                'paypal_payment_id' => $request->paypal_order_id,
                'paypal_payer_id' => $payerID,
                'order_type' => $orderType,
                'date_ordered_on' => now(),
                'gst_amount' => 0,
                'discount_amount' => 0,
                'delivery_charge' => 0,
                'is_cancelled' => 0,
                'approve_staus' => 0,
                'base_currency' => $checkoutData['base_currency'] ?? 'INR',
                'base_amount' => $checkoutData['total_amount'] ?? $totalAmount,
                'selected_currency' => $checkoutData['selected_currency'] ?? 'USD',
                'converted_amount' => $checkoutData['converted_amount'] ?? $totalAmount,
                'exchange_rate' => $checkoutData['exchange_rate'] ?? 1.0,
                'printing_method' => $checkoutData['printing_method'] ?? 'CTF',
                'bank_country' => $checkoutData['bank_country'] ?? null,
                'order_notes' => $checkoutData['order_notes'] ?? null,
            ]);

            // 2. Create ProductOrderDetail & Deduct Stock
            foreach ($cartItems as $index => $item) {
                $designSnapshot = null;
                if ($item['product_type'] === 'custom' && isset($item['design_id'])) {
                    $designSnapshot = $this->captureDesignSnapshot($order->order_id, $item);
                }

                \App\Models\ProductOrderDetail::create([
                    'stock_debit' => $stockDebits[$index] ?? null,
                    'order_id' => $order->order_id,
                    'product_id' => $item['product_id'],
                    'product_varient_id' => $item['product_varient_id'] ?? null,
                    'product_name' => $item['product_name'],
                    'product_image' => $item['product_image'],
                    'product_rate' => $item['price'],
                    'quantity' => $item['product_quantity'],
                    'product_total' => $item['price'] * $item['product_quantity'],
                    'size_value' => $item['product_size'],
                    'color_value' => $item['product_color'],
                    'delivery_status' => 0,
                    'approve_staus' => 0,
                    'design_id' => $item['design_id'] ?? null,
                    'snapshot_path' => $designSnapshot['path'] ?? null,
                    'snapshot_json' => isset($designSnapshot['json']) ? json_encode($designSnapshot['json']) : null,
                    'customization_type' => $item['customization_type'] ?? 'none',
                    'customization_method' => $item['customization_method'] ?? 'none',
                    'customization_position' => $item['customization_position'] ?? 'none',
                    'custom_text' => $item['custom_text'] ?? null,
                    'custom_text_color' => $item['custom_text_color'] ?? null,
                    'custom_logo_url' => $item['custom_logo_url'] ?? null,
                    'customization_price' => $item['customization_price'] ?? 0.00,
                    'preview_screenshot_url' => $item['preview_screenshot_url'] ?? null,
                ]);

            }

            // 3. Create SampleOrderFullDetail
            $this->createOrderFullDetail($order, $user, $address, $totalAmount, 'paypal', $request->paypal_order_id, $payerID, $cartItems, $checkoutData['printing_method'] ?? 'CTF', $checkoutData['bank_country'] ?? null);

            // 4. Create ProductOrderUserAddress
            $this->createOrderUserAddress($order, $user, $address);

            // 5. Clear Cart
            Cart::where('user_id', $user->user_id)->delete();
            session()->forget('checkout_data');

            DB::commit();

            // Send order confirmation email
            try {
                Mail::to($user->email)->send(new OrderSuccess($order, $user, $cartItems));
            } catch (\Exception $e) {
                \Log::warning('Failed to send order confirmation email: ' . $e->getMessage());
            }

            // Send admin notification email
            try {
                $adminEmail = env('ADMIN_EMAIL', 'ss9819690@gmail.com');
                Mail::to($adminEmail)->send(new AdminOrderNotification($order, $user, $cartItems));
            } catch (\Exception $e) {
                \Log::warning('Failed to send admin notification email: ' . $e->getMessage());
            }

            Log::info('Order Placement Completed', ['order_id' => $order->order_id]);

             return response()->json([
                'success' => true,
                'message' => 'Order placed successfully!',
                'order_id' => $order->order_id,
                'redirect' => route('order.success') . '?id=' . $order->order_id
            ]);

        } catch (ValidationException $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->validator->errors()->first()], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Failed to place order: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Process Direct Order (COD/MP) from Cart
     */
    private function processDirectOrder(Request $request, $user)
    {
        DB::beginTransaction();
        try {
            // Serialize submissions from the same customer before reading their cart.
            $user->newQuery()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $cartItems = Cart::where('user_id', $user->user_id)->with('design')->orderBy('id')->lockForUpdate()->get();
            if ($request->filled('cart_review') && !hash_equals($this->cartReview($cartItems), $request->cart_review)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => gt('Your cart changed. Reload checkout and review the current items and total before ordering.'),
                ], 409);
            }
            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Cart is empty.']);
            }

            $qtyError = $this->checkQuantityLimits($cartItems);
            if ($qtyError) {
                throw ValidationException::withMessages(['quantity' => $qtyError]);
            }

            $address = UserAddress::findOrFail($request->address_id);
            $totalAmount = $cartItems->sum(fn ($item) => $item->price * $item->product_quantity);
            $stockDebits = $this->deductShopItems($cartItems);

             // 1. Create ProductOrder
            $orderId = $this->generateOrderId();
            $firstItem = $cartItems->first();
            $orderType = 0;
            if ($firstItem->product_type === 'sample') $orderType = 1;
            elseif ($firstItem->product_type === 'own') $orderType = 2;

            $paymentStatus = match($request->payment_method) {
                'cod' => 2,
                'mp' => 3,
                default => 0
            };

            // Get selected currency info
            $selectedCurrency = session('currency', 'INR');
            $currencyService = app(CurrencyService::class);
            $exchangeRate = $currencyService->getRate('INR', $selectedCurrency);
            $convertedAmount = $currencyService->convert('INR', $selectedCurrency, $totalAmount);

            $order = ProductOrder::create([
                'order_id' => $orderId,
                'user_id' => $user->user_id,
                'total_amount' => $totalAmount,
                'grand_total_amount' => $totalAmount,
                'payment_method' => $request->payment_method,
                'payment_status' => $paymentStatus,
                'delivery_status' => 0,
                'order_type' => $orderType,
                'date_ordered_on' => now(),
                'gst_amount' => 0,
                'discount_amount' => 0,
                'delivery_charge' => 0,
                'is_cancelled' => 0,
                'approve_staus' => 0,
                'base_currency' => 'INR',
                'base_amount' => $totalAmount,
                'selected_currency' => $selectedCurrency,
                'converted_amount' => $convertedAmount,
                'exchange_rate' => $exchangeRate,
                'printing_method' => $request->printing_method,
                'bank_country' => $request->bank_country,
                'order_notes' => $request->order_notes,
            ]);

            // 2. Create Details & Deduct Stock
            foreach ($cartItems as $index => $item) {
                $designSnapshot = null;
                if ($item->product_type === 'custom' && isset($item->design_id)) {
                    $designSnapshot = $this->captureDesignSnapshot($order->order_id, $item->toArray());
                }

                \App\Models\ProductOrderDetail::create([
                    'stock_debit' => $stockDebits[$index] ?? null,
                    'order_id' => $order->order_id,
                    'product_id' => $item->product_id,
                    'product_varient_id' => $item->product_varient_id,
                    'product_name' => $item->product_name,
                    'product_image' => $item->product_image,
                    'product_rate' => $item->price,
                    'quantity' => $item->product_quantity,
                    'product_total' => $item->price * $item->product_quantity,
                    'size_value' => $item->product_size,
                    'color_value' => $item->product_color,
                    'delivery_status' => 0,
                    'approve_staus' => 0,
                    'design_id' => $item->design_id,
                    'snapshot_path' => $designSnapshot['path'] ?? null,
                    'snapshot_json' => isset($designSnapshot['json']) ? json_encode($designSnapshot['json']) : null,
                    'customization_type' => $item->customization_type ?? 'none',
                    'customization_method' => $item->customization_method ?? 'none',
                    'customization_position' => $item->customization_position ?? 'none',
                    'custom_text' => $item->custom_text ?? null,
                    'custom_text_color' => $item->custom_text_color ?? null,
                    'custom_logo_url' => $item->custom_logo_url ?? null,
                    'customization_price' => $item->customization_price ?? 0.00,
                    'preview_screenshot_url' => $item->preview_screenshot_url ?? null,
                ]);

            }

            // 3. Full Details
            $this->createOrderFullDetail($order, $user, $address, $totalAmount, $request->payment_method, null, null, $cartItems, $request->printing_method, $request->bank_country);

            // 4. Address
            $this->createOrderUserAddress($order, $user, $address);

            // 5. Clear Cart
            Cart::where('user_id', $user->user_id)->whereKey($cartItems->modelKeys())->delete();

            DB::commit();

            // Send order confirmation email
            try {
                Mail::to($user->email)->send(new OrderSuccess($order, $user, $cartItems));
            } catch (\Exception $e) {
                // Log the error but don't fail the order
                \Log::warning('Failed to send order confirmation email: ' . $e->getMessage());
            }

            // Send admin notification email
            try {
                $adminEmail = env('ADMIN_EMAIL', 'ss9819690@gmail.com');
                Mail::to($adminEmail)->send(new AdminOrderNotification($order, $user, $cartItems));
            } catch (\Exception $e) {
                // Log the error but don't fail the order
                \Log::warning('Failed to send admin notification email: ' . $e->getMessage());
            }

             return response()->json([
                'success' => true,
                'message' => 'Order placed successfully!',
                'order_id' => $order->order_id,
                'redirect' => route('order.success') . '?id=' . $order->order_id
            ]);

        } catch (ValidationException $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->validator->errors()->first()], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Failed to place order: ' . $e->getMessage()], 500);
        }
    }

    private function checkStock(Cart $item): ?string
    {
        if ($item->product_type !== 'product') {
            return null;
        }

        $product = Product::find($item->product_id);
        if (!$product) {
            return "Product not found: {$item->product_name}";
        }

        try {
            $inventory = app(ShopInventory::class);
            $variant = $inventory->variant($product, $item->product_varient_id);
            $inventory->requireAvailable($item->product_quantity, $inventory->available($product, $variant), $product->product_name);
        } catch (ValidationException $e) {
            return $e->validator->errors()->first();
        }

        return null;
    }

    private function deductShopItems($items): array
    {
        $inventory = app(ShopInventory::class);
        $shopItems = $items->where('product_type', 'product')->sortBy('product_id');
        $debits = [];
        foreach ($shopItems as $index => $item) {
            $debits[$index] = $inventory->deduct(data_get($item, 'product_id'), data_get($item, 'product_varient_id'), (int) data_get($item, 'product_quantity'));
        }

        return $debits;
    }

    private function checkQuantityLimits($cartItems)
    {
        foreach ($cartItems as $item) {
            if ($item->hasUnavailableSample()) {
                return "Some selections for {$item->product_name} are no longer available. Remove the item and choose an available size.";
            }

            if ($item->product_type === 'custom') {
                $product = \App\Models\Customproduct::active()->find($item->product_id);
                if (!$product?->hasAvailableColor($item->product_color)) {
                    return "The colour for {$item->product_name} is no longer available. Remove the item and choose an available colour.";
                }
            }

            $appSetting = get_app_setting($item->product_type);
            if ($appSetting) {
                if ($item->product_quantity < $appSetting->min_quantity) {
                    return "Minimum {$appSetting->min_quantity} units required for {$item->product_name}.";
                }
                if ($appSetting->max_quantity && $item->product_quantity > $appSetting->max_quantity) {
                    return "Maximum {$appSetting->max_quantity} units allowed for {$item->product_name}.";
                }
            }
        }
    }

    private function createOrderFullDetail($order, $user, $address, $totalAmount, $paymentDetails, $rzpOrderId, $rzpPaymentId, $items, $printingMethod = null, $bankCountry = null) {
         // Transform items if it's a collection of models or array of arrays
         $itemsArray = ($items instanceof \Illuminate\Support\Collection) ? $items->toArray() : $items;
 
         SampleOrderFullDetail::create([
                'order_primary_id' => $order->id,
                'order_id' => $order->order_id,
                'user_id' => $user->user_id,
                'user_name' => $user->name,
                'user_email' => $user->email,
                'user_phone' => $user->phone_number,
                'address_username' => $address->address_username,
                'address_phone_number' => $address->address_phone_number,
                'address_line_one' => $address->address_line_one,
                'address_line_two' => $address->address_line_two,
                'landmark' => $address->landmark,
                'city' => $address->city,
                'state' => $address->state,
                'pincode' => $address->pincode,
                'country' => $address->country,
                'address_type_name' => $address->address_type_name,
                'total_amount' => $totalAmount,
                'grand_total_amount' => $totalAmount,
                'payment_method' => $paymentDetails,
                'razorpay_order_id' => $rzpOrderId,
                'razorpay_payment_id' => $rzpPaymentId,
                'printing_method' => $printingMethod,
                'bank_country' => $bankCountry,
                'payment_status_text' => match($paymentDetails) {
                    'razorpay' => 'Paid',
                    'cod' => 'COD',
                    'mp' => 'Bank Transfer - Pending',
                    default => 'paid'
                },
                'order_items' => array_map(function($item) {
                    // If it's a custom design, attach the full "Frozen" design snapshot
                    if (isset($item['product_type']) && $item['product_type'] === 'custom' && isset($item['design'])) {
                        $item['design_snapshot'] = [
                            'front_json' => $item['design']['design_json_front'] ?? null,
                            'back_json' => $item['design']['design_json_json_back'] ?? null,
                            'preview_front' => $item['design']['preview_image_front'] ?? null,
                            'preview_back' => $item['design']['preview_image_back'] ?? null,
                            'layers' => $item['design']['layers'] ?? []
                        ];
                        // Unset the reactive model reference after snapshotting
                        unset($item['design']);
                    }
                    return $item;
                }, $itemsArray),
            ]);
        Log::info('Order Full Detail Created', ['order_id' => $order->order_id, 'items_count' => count($itemsArray)]);
    }

    private function createOrderUserAddress($order, $user, $address) {
        \App\Models\ProductOrderUserAddress::create([
                'user_id' => $user->user_id,
                'order_id' => $order->order_id,
                'address_username' => $address->address_username,
                'address_line_one' => $address->address_line_one,
                'address_line_two' => $address->address_line_two,
                'landmark' => $address->landmark,
                'city' => $address->city,
                'state' => $address->state,
                'pincode' => $address->pincode,
                'country' => $address->country,
                'address_phone_number' => $address->address_phone_number,
                'address_type_id' => $address->address_type_id,
                'address_type_name' => $address->address_type_name,
        ]);
    }

    private function generateOrderId()
    {
        $prefix = 'ORD-SAA-';
        $latestOrder = ProductOrder::where('order_id', 'LIKE', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        if (!$latestOrder) {
            return $prefix . '001';
        }

        $latestOrderId = $latestOrder->order_id;
        $orderNumber = (int) str_replace($prefix, '', $latestOrderId);
        $newOrderNumber = $orderNumber + 1;

        return $prefix . str_pad($newOrderNumber, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Show the order success page.
     */
    public function success(Request $request)
    {
        $orderId = $request->get('id');
        $order = ProductOrder::where('order_id', $orderId)->firstOrFail();
        $details = SampleOrderFullDetail::where('order_id', $orderId)->firstOrFail();

        return view('pages.ordersuccess', compact('order', 'details'));
    }

    /**
     * Show bank account details for manual payment.
     */
    public function showBankDetails(Request $request)
    {
        $orderId = $request->get('order_id');
        $order = null;
        $orderItems = collect();
        $orderCurrency = 'INR';
        $orderTotal = 0;
        $roundingAdjustment = 0;
        $bankDetails = null;
        
        if ($orderId) {
            $order = ProductOrder::where('order_id', $orderId)->where('user_id', $request->user()->user_id)->firstOrFail();
            if ($order) {
                $orderCurrency = $order->receiptCurrency();
                $orderTotal = $order->receiptAmount();
                $rate = $order->receiptRate();
                $orderItems = \App\Models\ProductOrderDetail::where('order_id', $order->order_id)->get();
                foreach ($orderItems as $item) {
                    $item->receipt_amount = round($item->product_total * $rate, 2);
                }
                $roundingAdjustment = round($orderTotal - $orderItems->sum('receipt_amount'), 2);
                // Try from bank_country field first, then fallback to full details
                $country = $order->bank_country;
                if (!$country) {
                    $fullDetail = SampleOrderFullDetail::where('order_primary_id', $order->id)->first();
                    $country = $fullDetail ? ($fullDetail->bank_country ?? $fullDetail->country) : null;
                }

                if ($country) {
                    $country = trim($country);
                    $bankDetails = BankDetails::where('bank_country', 'LIKE', "%{$country}%")->first();
                }
            }
        }

        if (!$bankDetails) {
            $bankDetails = BankDetails::first();
        }
        
        return view('pages.bank-details', compact('order', 'bankDetails', 'orderItems', 'orderCurrency', 'orderTotal', 'roundingAdjustment'));
    }

    /**
     * Create Razorpay order for payment processing.
     */
    public function createRazorpayOrder(Request $request)
    {
        $user = Auth::user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication required'
            ], 401);
        }

        $request->validate([
            'address_id' => 'required|exists:user_addresses,id',
            'printing_method' => 'required|string|in:CTF,DTG',
        ]);

        $cartItems = Cart::where('user_id', $user->user_id)->with('design')->get();
        if ($cartItems->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Cart is empty'
            ], 422);
        }

        // Validate stock
        foreach ($cartItems as $item) {
            $error = $this->checkStock($item);
            if ($error) return response()->json(['success' => false, 'message' => $error], 422);
        }

        // Validate Quantity Limits
        $qtyError = $this->checkQuantityLimits($cartItems);
        if ($qtyError) return response()->json(['success' => false, 'message' => $qtyError], 422);

        $totalAmount = $cartItems->sum(function($item) {
            return $item->price * $item->product_quantity;
        });

        try {
            $api = new Api(config('services.razorpay.key_id'), config('services.razorpay.key_secret'));
            
            $orderData = [
                'receipt' => 'order_rcptid_' . time() . '_' . $user->user_id,
                'amount' => $totalAmount * 100, // amount in paise
                'currency' => 'INR',
                'payment_capture' => 1 // Auto capture
            ];

            $razorpayOrder = $api->order->create($orderData);
            
            // Store checkout data in Session
            session([
                'checkout_data' => [
                    'user_id' => $user->user_id,
                    'cart_items' => $cartItems->toArray(), // store as array
                    'total_amount' => $totalAmount,
                    'address_id' => $request->address_id,
                    'razorpay_order_id' => $razorpayOrder->id,
                    'created_at' => now()
                ]
            ]);

            return response()->json([
                'success' => true,
                'order_id' => $razorpayOrder->id,
                'amount' => $totalAmount,
                'key' => config('services.razorpay.key_id')
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating order: ' . $e->getMessage()
            ], 500);
        }
    }
    /**
     * Get order details for AJAX request.
     */
    public function getDetails($orderId)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $order = ProductOrder::with(['items', 'shippingAddress'])
            ->where('order_id', $orderId)
            ->where('user_id', $user->user_id)
            ->first();

        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Order not found'], 404);
        }

        // Get sample full details early so we can use it for country lookup
        $fullDetail = SampleOrderFullDetail::where('order_primary_id', $order->id)->first();

        // If items are empty in product_slots, try to get from sample_order_full_details
        if ($order->items->isEmpty()) {
            if ($fullDetail && isset($fullDetail->order_items)) {
                // Convert cart items format to product_slots format
                $order->items = collect($fullDetail->order_items)->map(function($item) {
                    // Build full image URL
                    $imageUrl = '';
                    if (!empty($item['product_image'])) {
                        $imageUrl = env('MAIN_URL') . 'images/' . $item['product_image'];
                    }
                    
                    return (object)[
                        'product_name' => $item['product_name'] ?? 'N/A',
                        'product_image' => $imageUrl,
                        'product_rate' => $item['price'] ?? 0,
                        'quantity' => $item['product_quantity'] ?? 1,
                        'product_total' => ($item['price'] ?? 0) * ($item['product_quantity'] ?? 1),
                        'size_value' => $item['product_size'] ?? null,
                        'color_value' => $item['product_color'] ?? null,
                    ];
                });
            }
        }

        // Add formatted strings
        // Add formatted strings to data response
        $order->formatted_date = $order->date_ordered_on ? $order->date_ordered_on->format('d M Y, h:i A') : $order->created_at->format('d M Y, h:i A');
        $order->status_text = $order->delivery_status_text;

        // Convert order to array for JSON response
        $orderData = $order->toArray();
        $orderData['formatted_date'] = $order->formatted_date;
        $orderData['status_text'] = $order->status_text;
        $orderData['status_color'] = $order->status_color;
        $orderData['payment_status_text'] = $order->payment_status_text;
        $orderData['receipt_symbol'] = $order->receiptSymbol();
        $orderData['receipt_rate'] = $order->receiptRate();
        $orderData['receipt_amount'] = $order->receiptAmount();
        $orderData['payment_proof_url'] = $order->payment_proof ? route('order.payment_proof', ['orderId' => $order->order_id]) : null;
        $orderData['can_upload_payment_proof'] = $order->payment_method === 'mp'
            && (int) $order->delivery_status === 0 && (int) $order->payment_status !== 1 && !$order->is_cancelled;
        $orderData['tracking_number'] = DB::table('product_tracking')->where('order_id', $order->order_id)
            ->whereNotNull('awb_code')->where('awb_code', '!=', '')->where('awb_code', '!=', '0')->latest('id')->value('awb_code')
            ?: $order->tracking_id;
        $orderData['payment_method_text'] = $order->payment_method_text;
        $orderData['order_type_text'] = $order->order_type_text;
        
        // Ensure items is an array, not a collection
        if ($order->items instanceof \Illuminate\Support\Collection) {
            $orderData['items'] = $order->items->values()->all();
        }

        // Add dynamic bank details for bank transfer context
        $bankDetails = null;
        $country = $order->bank_country;
        if (!$country && $fullDetail) {
            $country = $fullDetail->bank_country ?? $fullDetail->country;
        }
        if ($country) {
            $country = trim($country);
            $bankDetails = \App\Models\BankDetails::where('bank_country', 'LIKE', "%{$country}%")->first();
        }
        if (!$bankDetails) {
            $bankDetails = \App\Models\BankDetails::first();
        }
        $orderData['bank_details'] = $bankDetails ? $bankDetails->toArray() : null;

        return response()->json([
            'success' => true,
            'order' => $orderData
        ]);
    }

    /**
     * Create PayPal Payment
     */
    public function createPayPalPayment(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'address_id' => 'required|exists:user_addresses,id',
            'quoted_currency' => 'required_with:quoted_amount|string|size:3',
            'quoted_amount' => 'required_with:quoted_currency|decimal:2',
            'cart_review' => 'nullable|string|size:64',
            'order_notes' => 'nullable|string|max:2000',
        ]);

        $cartItems = Cart::where('user_id', $user->user_id)->with('design')->get();
        if ($cartItems->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Cart is empty.'], 422);
        }

        // Validate Stock
        foreach ($cartItems as $item) {
             $error = $this->checkStock($item);
             if ($error) return response()->json(['success' => false, 'message' => $error], 422);
        }

        // Validate Quantity Limits
        $qtyError = $this->checkQuantityLimits($cartItems);
        if ($qtyError) return response()->json(['success' => false, 'message' => $qtyError], 422);

        $totalQuantity = $cartItems->sum('product_quantity');
        $checkoutSetting = \App\Models\CheckoutSetting::first();
        $paypalMaxQty = $checkoutSetting ? $checkoutSetting->paypal_max_quantity : 10;
        if ($totalQuantity > $paypalMaxQty) {
            return response()->json(['success' => false, 'message' => 'PayPal is only available for orders up to ' . $paypalMaxQty . ' items. Please use Bank Transfer.'], 422);
        }

        $totalAmount = $cartItems->sum(function($item) {
            return $item->price * $item->product_quantity;
        });

        try {
            $baseCurrency = 'INR';
            $quote = $this->paypalQuote($totalAmount);
            $selectedCurrency = $quote['currency'];
            $convertedAmount = $quote['amount'];
            $exchangeRate = $quote['rate'];

            if (($request->filled('cart_review') && !hash_equals($this->cartReview($cartItems), $request->cart_review)) || ($request->filled('quoted_amount') && (
                $request->quoted_currency !== $selectedCurrency || $request->quoted_amount !== $convertedAmount
            ))) {
                return response()->json([
                    'success' => false,
                    'message' => gt('The PayPal total changed. Reload checkout and review the new total before paying.'),
                ], 409);
            }

            Log::info('PayPal Amount Conversion', [
                'base_currency' => $baseCurrency,
                'selected_currency' => $selectedCurrency,
                'original_amount_inr' => $totalAmount,
                'exchange_rate' => $exchangeRate,
                'converted_amount' => $convertedAmount,
            ]);

            $returnUrl = route('paypal.execute');
            $cancelUrl = route('paypal.cancel');

            $paypalOrder = (new PayPalService())->createOrder($convertedAmount, $selectedCurrency, $returnUrl, $cancelUrl);

            // Store checkout data in session for capture verification
            $cartItemsArray = $cartItems->map(function($item) {
                return [
                    'product_id' => $item->product_id,
                    'product_varient_id' => $item->product_varient_id,
                    'product_name' => $item->product_name,
                    'product_image' => $item->product_image,
                    'price' => $item->price,
                    'product_quantity' => $item->product_quantity,
                    'product_size' => $item->product_size,
                    'product_color' => $item->product_color,
                    'product_type' => $item->product_type,
                    'design' => $item->design ? $item->design->toArray() : null,
                ];
            })->toArray();

            session([
                'checkout_data' => [
                    'cart_items' => $cartItemsArray,
                    'total_amount' => $totalAmount, // Note: storing base amount for internal checks
                    'base_currency' => $baseCurrency,
                    'selected_currency' => $selectedCurrency,
                    'converted_amount' => $convertedAmount,
                    'exchange_rate' => $exchangeRate,
                    'address_id' => $request->address_id,
                    'printing_method' => $request->printing_method,
                    'paypal_order_id' => $paypalOrder['id'],
                    'order_notes' => $request->order_notes,
                ]
            ]);

            // Find approval URL
            $approvalUrl = collect($paypalOrder['links'])->firstWhere('rel', 'approve')['href'] ?? null;

            return response()->json([
                'success' => true,
                'order_id' => $paypalOrder['id'],
                'approval_url' => $approvalUrl,
                'amount' => $totalAmount,
                'paypal_amount' => $convertedAmount,
                'paypal_currency' => $selectedCurrency,
            ]);

        } catch (\Exception $e) {
            Log::error('PayPal Order Creation Failed', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to create PayPal payment: ' . $e->getMessage()
            ], 500);
        }
    }

    private function cartReview($items): string
    {
        return hash('sha256', json_encode($items->sortBy('id')->map(fn ($item) => [
            $item->id,
            $item->product_quantity,
            $item->price,
            $item->product_size,
            $item->product_color,
            $item->design_id,
        ])->values(), JSON_THROW_ON_ERROR));
    }

    private function paypalQuote(float $totalAmount): array
    {
        $currency = session('currency', 'INR');
        $paypalCurrencies = ['AUD', 'CAD', 'CNY', 'EUR', 'GBP', 'JPY', 'SGD', 'USD'];
        if (!in_array($currency, $paypalCurrencies, true)) {
            $currency = 'USD';
        }

        $rate = app(CurrencyService::class)->getRate('INR', $currency);
        $amount = round($totalAmount * $rate, 2);
        if (!is_finite($amount) || $amount <= 0) {
            throw new \RuntimeException('PayPal conversion amount is unavailable.');
        }

        return ['currency' => $currency, 'amount' => number_format($amount, 2, '.', ''), 'rate' => $rate];
    }

    /**
     * Execute PayPal Payment (Return URL)
     */
    public function executePayPalPayment(Request $request)
    {
        $user = Auth::user();
        $paypalOrderId = $request->query('token');

        if (!$paypalOrderId) {
            return redirect()->route('checkout')->with('error', 'Invalid PayPal response');
        }

        // Redirect to a page that will trigger the capture via AJAX
        return view('pages.paypal-execute', [
            'paypal_order_id' => $paypalOrderId
        ]);
    }

    /**
     * Cancel PayPal Payment
     */
    public function cancelPayPalPayment()
    {
        session()->forget('checkout_data');
        return redirect()->route('checkout')->with('error', 'Payment cancelled');
    }

    /**
     * Upload Payment Proof for Manual Payment
     */
    public function uploadPaymentProof(Request $request)
    {
        $request->validate([
            'order_id' => 'required|string',
            'payment_proof' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120', // Max 5MB
        ]);

        $image = $request->file('payment_proof');
        $filename = Str::uuid().'.'.$image->extension();
        $disk = Storage::disk('payment-proofs');

        try {
            $previous = DB::transaction(function () use ($request, $image, $filename, $disk) {
                $order = ProductOrder::where('order_id', $request->order_id)
                    ->where('user_id', $request->user()->user_id)
                    ->where('payment_method', 'mp')->lockForUpdate()->firstOrFail();

                abort_unless((int) $order->delivery_status === 0 && (int) $order->payment_status !== 1 && !$order->is_cancelled,
                    409, 'This order no longer accepts payment proof.');

                if (!$disk->putFileAs('', $image, $filename)) {
                    throw new \RuntimeException('Could not store payment proof');
                }

                $previous = $order->payment_proof;
                $order->update(['payment_proof' => $filename]);
                return $previous;
            });
        } catch (\Throwable $exception) {
            $disk->delete($filename);
            throw $exception;
        }

        if ($previous && preg_match('/\A[\w-]+\.(?:jpe?g|png|gif|webp)\z/i', $previous)) {
            $disk->delete($previous);
        }

        return response()->json([
            'success' => true,
            'message' => $previous ? 'Payment proof replaced successfully!' : 'Payment proof uploaded successfully!',
            'proof_url' => route('order.payment_proof', ['orderId' => $request->order_id]),
        ]);
    }

    public function paymentProof(Request $request, string $orderId)
    {
        $filename = ProductOrder::where('order_id', $orderId)->where('user_id', $request->user()->user_id)->value('payment_proof');
        abort_unless($filename && preg_match('/\A[\w-]+\.(?:jpe?g|png|gif|webp)\z/i', $filename), 404);

        foreach (['payment-proofs', 'legacy-payment-proofs'] as $name) {
            $disk = Storage::disk($name);
            if ($disk->exists($filename)) {
                return $disk->response($filename, null, [
                    'Cache-Control' => 'private, no-store',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }
        }

        abort(404);
    }
}

