<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Product;
use App\Services\ShopInventory;
use App\Models\Sample;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    /**
     * Display the cart page.
     */
    public function index()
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
        $hasUnavailableSample = $cartItems->contains(fn (Cart $item) => $item->hasUnavailableSample());
        return view('pages.cart', compact('cartItems', 'hasUnavailableSample'));
    }

    /**
     * Add a sample or product to the cart.
     */
    public function addToCart(Request $request)
    {
        \Log::info('Cart Add Started', [
            'type'      => $request->type,
            'id'        => $request->id,
            'design_id' => $request->design_id,
            'body'      => $request->all(),
        ]);

        $request->validate([
            'id'        => 'nullable|integer',          // not required for custom type
            'type'      => 'required|string|in:sample,own,custom,product',
            'quantity'  => 'nullable|integer|min:1',
            'product_varient_id' => 'nullable|integer|min:1',
            'size'      => 'nullable|string',
            'color'     => 'nullable|string',
            'design_id' => 'nullable|integer|exists:customproduct_designs,id',
        ]);

        $user = Auth::user();
        $userId = $user ? $user->user_id : null;
        $sessionId = session()->getId();

        $productId = $request->id;
        $type = $request->type;
        $quantity = $request->quantity ?? 1;

        $variant = null;
        if ($type === 'custom') {
            if ($request->design_id) {
                // Custom design product from Studio
                $design = \App\Models\CustomproductDesign::findOrFail($request->design_id);
                
                // Verify ownership (user or session)
                if ($design->user_id) {
                    if ($user && $design->user_id != $user->user_id) {
                        return response()->json(['success' => false, 'message' => 'Unauthorized access to this design.'], 403);
                    }
                } else {
                    // Design is a guest design — claim or match session
                    if ($user) {
                        $design->user_id = $user->user_id;
                        $design->session_id = null;
                        $design->save();
                    } else {
                        $design->session_id = $sessionId;
                        $design->save();
                    }
                }

                $customProduct = $design->customproduct;
                $productId = $customProduct->id;
                $productName = $customProduct->name . ' (Custom Design)';
                $productImage = $design->preview_image_front ?: $customProduct->front_mockup;
                
                $extraPrice = $request->input('extra_price', 0);
                $price = $customProduct->base_price + $extraPrice;
            } else {
                // Quick Custom product modal
                $customProduct = \App\Models\Customproduct::findOrFail($productId);
                $productName = $customProduct->name . ' (Quick Custom)';
                
                $rawPreview = $request->input('preview_screenshot_url');
                $previewFront = null;
                if (!empty($rawPreview)) {
                    $decodedPreview = json_decode($rawPreview, true);
                    if (is_array($decodedPreview)) {
                        $previewFront = $decodedPreview['front'] ?? reset($decodedPreview);
                    } else {
                        $previewFront = $rawPreview;
                    }
                }
                
                $productImage = $customProduct->front_mockup ?: ($previewFront ?: $customProduct->left_shoulder_mockup);
                
                $extraPrice = $request->input('customization_price', 0);
                $price = $customProduct->base_price + $extraPrice;
            }

            if (!\App\Models\Customproduct::active()->whereKey($customProduct->id)->exists()
                || !$customProduct->hasAvailableColor($request->color, $design->product_color_id ?? null)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'product_color' => 'This product colour is no longer available. Choose a current colour.',
                ]);
            }
            
        } elseif ($type === 'sample') {
            $product = \App\Models\Sample::findOrFail($productId);
            if (!$product->is_active || !$product->hasSizes($request->size)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'size' => 'This sample or size is no longer available. Choose an available size.',
                ]);
            }
            $productName = $product->title;
            $productImage = $product->image;
            $price = $product->price;
        } elseif ($type === 'own') {
            $product = \App\Models\Design::findOrFail($productId);
            $productName = $product->title;
            $productImage = $product->image;
            $price = $product->price;
        } else {
            $product = Product::findOrFail($productId);
            $inventory = app(ShopInventory::class);
            $variant = $inventory->variant($product, $request->product_varient_id);
            if ($variant) {
                $request->merge(['size' => $variant->size_value, 'color' => $variant->color_value]);
            }
            $productName = $product->product_name;
            $productImage = $product->product_image;
            $price = $variant?->offer_price ?? $product->product_mrp_price;
        }

        // Check if item already exists in cart for this user/session
        $cartItem = Cart::query();
        if ($userId) {
            $cartItem->where('user_id', $userId);
        } else {
            $cartItem->where('session_id', $sessionId);
        }
        
        $cartItem->where('product_id', $productId)
            ->where('product_type', $type)
            ->where('product_size', $request->size)
            ->where('product_color', $request->color);

        // For custom products, also check design_id
        if ($type === 'custom') {
            $cartItem->where('design_id', $request->design_id);
        }

        if ($type === 'product') {
            $cartItem->where('product_varient_id', $variant?->id);
        }

        $cartItem = $cartItem->first();

        if ($type === 'product') {
            $inventory->requireAvailable($quantity + ($cartItem?->product_quantity ?? 0), $inventory->available($product, $variant), $productName);
        }

        // App Settings Validation
        $appSetting = get_app_setting($type);
        if ($appSetting) {
            $checkQty = $quantity + ($cartItem ? $cartItem->product_quantity : 0);
            if ($checkQty < $appSetting->min_quantity) {
                return response()->json(['success' => false, 'message' => "Minimum {$appSetting->min_quantity} units required for this selection."], 422);
            }
            if ($appSetting->max_quantity && $checkQty > $appSetting->max_quantity) {
                return response()->json(['success' => false, 'message' => "Maximum {$appSetting->max_quantity} units allowed for this selection."], 422);
            }
        }

        if ($cartItem) {
            $cartItem->increment('product_quantity', $quantity);
        } else {
            Cart::create([
                'user_id' => $userId,
                'session_id' => $userId ? null : $sessionId,
                'product_id' => $productId,
                'product_type' => $type,
                'product_varient_id' => $variant?->id,
                'product_name' => $productName,
                'product_image' => $productImage,
                'price' => $price,
                'extra_price' => isset($extraPrice) ? $extraPrice : 0,
                'product_quantity' => $quantity,
                'product_size' => $request->size,
                'product_color' => $request->color,
                'design_id' => $type === 'custom' ? $request->design_id : null,
                'customization_type' => $request->input('customization_type') ?: 'none',
                'customization_method' => $request->input('customization_method') ?: 'none',
                'customization_position' => $request->input('customization_position') ?: 'none',
                'custom_text' => $request->input('custom_text'),
                'custom_text_color' => $request->input('custom_text_color'),
                'custom_logo_url' => $request->input('custom_logo_url'),
                'customization_price' => $request->input('customization_price', 0.00),
                'preview_screenshot_url' => $request->input('preview_screenshot_url'),
                'roster_data' => $type === 'custom' ? $request->roster_data : null,
            ]);
        }

        $cartCount = Cart::where(function($q) use ($userId, $sessionId) {
            if ($userId) $q->where('user_id', $userId);
            else $q->where('session_id', $sessionId);
        })->count();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $productName . ' added to your order!',
                'cart_count' => $cartCount
            ]);
        }

        return redirect()->route('cart.index')->with('success', $productName . ' added to your order!');
    }

    /**
     * Remove item from cart.
     */
    public function removeItem($id)
    {
        $user = Auth::user();
        $sessionId = session()->getId();

        $cartItem = Cart::where('id', $id);

        if ($user) {
            $cartItem->where('user_id', $user->user_id);
        } else {
            $cartItem->where('session_id', $sessionId);
        }

        $cartItem = $cartItem->firstOrFail();
        $cartItem->delete();

        return response()->json([
            'success' => true,
            'message' => 'Item removed from cart.'
        ]);
    }

    /**
     * Update cart item quantity.
     */
    public function updateQuantity(Request $request, $id)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1'
        ]);

        $user = Auth::user();
        $sessionId = session()->getId();

        $cartItem = Cart::where('id', $id);

        if ($user) {
            $cartItem->where('user_id', $user->user_id);
        } else {
            $cartItem->where('session_id', $sessionId);
        }

        $cartItem = $cartItem->firstOrFail();

        if ($cartItem->hasUnavailableSample()) {
            return response()->json(['success' => false, 'message' => 'This sample or size is no longer available. Remove it and choose a current selection.'], 422);
        }

        $type = $cartItem->product_type;
        if ($type === 'product') {
            $product = Product::findOrFail($cartItem->product_id);
            $inventory = app(ShopInventory::class);
            $variant = $inventory->variant($product, $cartItem->product_varient_id);
            $inventory->requireAvailable($request->quantity, $inventory->available($product, $variant), $product->product_name);
        }

        // App Settings Validation
        $appSetting = get_app_setting($type);
        if ($appSetting) {
            if ($request->quantity < $appSetting->min_quantity) {
                return response()->json(['success' => false, 'message' => "This product require a minimum of {$appSetting->min_quantity} units."], 422);
            }
            if ($appSetting->max_quantity && $request->quantity > $appSetting->max_quantity) {
                return response()->json(['success' => false, 'message' => "This product allow a maximum of {$appSetting->max_quantity} units."], 422);
            }
        }

        $cartItem->update(['product_quantity' => $request->quantity]);

        // Calculate updated totals for all items in the cart
        $query = Cart::query();
        if ($user) {
            $query->where('user_id', $user->user_id);
        } else {
            $query->where('session_id', $sessionId);
        }
        $allCartItems = $query->get();
        $cartTotal = $allCartItems->sum(function($item) {
            return $item->price * $item->product_quantity;
        });

        return response()->json([
            'success' => true,
            'message' => 'Cart updated successfully.',
            'new_quantity' => $request->quantity,
            'item_subtotal' => format_currency($cartItem->price * $request->quantity),
            'cart_total' => format_currency($cartTotal)
        ]);
    }
}
