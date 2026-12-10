<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\DesignController;
use App\Http\Controllers\SampleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\UserAddressController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\BulkOrderController;
use App\Models\Design;

Route::get('/bulk-order', [BulkOrderController::class, 'index'])->name('bulk.order');
Route::post('/bulk-order', [BulkOrderController::class, 'store'])->name('bulk.order.post');

Route::get('/lang/{locale}', [App\Http\Controllers\LanguageController::class, 'switch'])->name('language.switch');

Route::get('/', [HomeController::class, 'index']);
Route::get('/home', [HomeController::class, 'index']);

Route::get('/about', function () {
    return view('pages.about');
});

Route::get('/shop', [App\Http\Controllers\ShopController::class, 'index'])->name('shop.index');

Route::get('/sample', [SampleController::class, 'index']);

Route::get('/product-details/{id}', [App\Http\Controllers\ShopController::class, 'show'])->name('product.details');

// Redundant static routes removed

Route::get('/wishlist', [App\Http\Controllers\WishlistController::class, 'index'])->name('wishlist.index');

Route::get('/contact', function () {
    return view('pages.contact');
});
Route::post('/contact/submit', [App\Http\Controllers\ContactController::class, 'store'])->name('contact.submit');

// Guest-only pages (redirect to home if already logged in)
Route::middleware(['guest'])->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('forgot-password');
});
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/forgot-password/send-otp', [AuthController::class, 'sendOTP'])->name('password.send_otp');
Route::post('/forgot-password/verify-otp', [AuthController::class, 'verifyOTP'])->name('password.verify_otp');
Route::post('/forgot-password/reset', [AuthController::class, 'resetPassword'])->name('password.reset_submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth'])->group(function () {
    Route::get('/myaccount', [AccountController::class, 'index'])->name('myaccount');
    Route::post('/wishlist/{product}', [App\Http\Controllers\WishlistController::class, 'store'])->name('wishlist.store');
    Route::delete('/wishlist/{product}', [App\Http\Controllers\WishlistController::class, 'destroy'])->name('wishlist.destroy');
    
    // Address Management
    Route::post('/addresses', [UserAddressController::class, 'store'])->name('addresses.store');
    Route::put('/addresses/{id}', [UserAddressController::class, 'update'])->name('addresses.update');
    Route::delete('/addresses/{id}', [UserAddressController::class, 'destroy'])->name('addresses.destroy');
    Route::post('/addresses/{id}/set-default', [UserAddressController::class, 'setDefault'])->name('addresses.set_default');

    // Cart & Checkout
    Route::post('/create-razorpay-order', [OrderController::class, 'createRazorpayOrder'])->name('razorpay.create');
    Route::post('/order/place', [OrderController::class, 'placeOrder'])->name('order.place');
    Route::get('/order/success', [OrderController::class, 'success'])->name('order.success');
    Route::get('/order/details/{orderId}', [OrderController::class, 'getDetails'])->name('order.details');
    
    // PayPal Payment Routes
    Route::post('/create-paypal-payment', [OrderController::class, 'createPayPalPayment'])->name('paypal.create');
    Route::get('/paypal/execute', [OrderController::class, 'executePayPalPayment'])->name('paypal.execute');
    Route::get('/paypal/cancel', [OrderController::class, 'cancelPayPalPayment'])->name('paypal.cancel');
    
    Route::get('/bank-details', [OrderController::class, 'showBankDetails'])->name('bank.details');
    Route::post('/order/upload-proof', [OrderController::class, 'uploadPaymentProof'])->name('order.upload_proof');
    Route::get('/order/{orderId}/payment-proof', [OrderController::class, 'paymentProof'])->name('order.payment_proof');

    Route::get('/checkout', [OrderController::class, 'checkout'])->name('checkout');
    // Profile & Settings
    Route::post('/update-profile', [AccountController::class, 'updateProfile'])->name('profile.update');
    Route::post('/change-password', [AccountController::class, 'changePassword'])->name('password.change');

    // Design Assets Download
    Route::get('/order-assets/zip/{orderId}', [\App\Http\Controllers\OrderAssetsController::class, 'downloadZip'])->name('order-assets.zip');
    Route::get('/order-assets/file', [\App\Http\Controllers\OrderAssetsController::class, 'downloadFile'])->name('order-assets.file');
});

// Cart management (Public/Guest access enabled)
Route::group(['middleware' => ['web']], function () {
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/add', [CartController::class, 'addToCart'])->name('cart.add');
    Route::put('/cart/update/{id}', [CartController::class, 'updateQuantity'])->name('cart.update');
    Route::delete('/cart/remove/{id}', [CartController::class, 'removeItem'])->name('cart.remove');
});

// Custom Product Design Routes
Route::prefix('api')->group(function () {
    // Public routes
    Route::get('/customproducts', [App\Http\Controllers\CustomProductController::class, 'index']);
    Route::get('/customproducts/{id}', [App\Http\Controllers\CustomProductController::class, 'show']);
    Route::get('/customproducts/{id}/designer-data', [App\Http\Controllers\CustomProductController::class, 'getDesignerData']);
    Route::get('/customproducts/{id}/designer-data-v2', [App\Http\Controllers\CustomProductController::class, 'getDesignerDataFixed']);
    
    // Design routes (Public/Guest access allowed for saving)
    Route::post('/designs/init', [App\Http\Controllers\CustomDesignController::class, 'init'])->name('designs.init');
    Route::post('/designs/save', [App\Http\Controllers\CustomDesignController::class, 'store'])->name('designs.save');
    Route::put('/designs/{id}', [App\Http\Controllers\CustomDesignController::class, 'update'])->name('designs.update');
    Route::post('/designs/upload-user-image', [App\Http\Controllers\CustomDesignController::class, 'uploadUserImage'])->name('designs.upload_user_image');
    Route::post('/designs/export-image', [App\Http\Controllers\CustomDesignController::class, 'uploadExport'])->name('designs.export_image');
    Route::get('/designs/{id}', [App\Http\Controllers\CustomDesignController::class, 'show'])->name('designs.show');
    Route::get('/designs/{design}/preview/{side}', [App\Http\Controllers\CustomDesignController::class, 'preview'])
        ->whereIn('side', ['front', 'back'])->name('designs.preview');
    Route::get('/my-designs', [App\Http\Controllers\CustomDesignController::class, 'myDesigns'])->name('designs.my_designs');
    
    // Authenticated only routes
    Route::middleware(['auth'])->group(function () {
        Route::get('/designs/my/all', [App\Http\Controllers\CustomDesignController::class, 'myDesigns'])->name('designs.my');
        Route::delete('/designs/{id}', [App\Http\Controllers\CustomDesignController::class, 'destroy'])->name('designs.delete');
    });
});

// Customization Upload Routes
Route::post('/customization/upload', [App\Http\Controllers\CustomizationUploadController::class, 'uploadLogo'])->name('customization.upload');
Route::post('/upload-customization-preview', [App\Http\Controllers\CustomizationUploadController::class, 'uploadPreview'])->name('customization.upload_preview');

Route::get('/own-design', [DesignController::class, 'index']);
Route::get('/customize-products', [App\Http\Controllers\CustomProductController::class, 'picker'])->name('customize-products.index');
Route::get('/design', function () {
    $appSetting = get_app_setting('own_custom');
    return view('pages.custom-designer', compact('appSetting'));
})->name('design.index');

Route::get('/customize/{product_id}', function ($product_id) {
    abort_unless(\App\Models\Customproduct::active()->whereKey($product_id)->exists(), 404);
    $appSetting = get_app_setting('own_custom');
    $drafts = \App\Models\CustomproductDesign::where('customproduct_id', $product_id)->where('status', 'draft')
        ->when(auth()->check(), fn ($query) => $query->where('user_id', auth()->user()->user_id),
            fn ($query) => $query->whereNull('user_id')->where('session_id', session()->getId()))
        ->latest('updated_at')->get(['id', 'design_name']);
    return view('pages.custom-designer', ['product_id' => $product_id, 'appSetting' => $appSetting, 'drafts' => $drafts]);
})->name('customize.design');
Route::get('/categories', [App\Http\Controllers\CategoriesController::class, 'index']);

Route::get('/privacy-policy', function () {
    return view('pages.privacy-policy');
});

Route::get('/terms-and-conditions', function () {
    return view('pages.terms-and-conditions');
});

Route::get('/refund-policy', function () {
    return view('pages.refund-policy');
});

Route::get('/shipping-policy', function () {
    return view('pages.shipping-policy');
});

// Image Proxy to resolve CORS issues for cross-origin mockups
Route::get('/design-upload/{filename}', function (string $filename) {
    $disk = \Illuminate\Support\Facades\Storage::disk('shared');
    $path = 'user_uploads/' . $filename;
    abort_unless($disk->exists($path), 404);
    return $disk->response($path, null, [
        'Content-Security-Policy' => "sandbox; default-src 'none'",
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->where('filename', '[A-Za-z0-9_-]+\.(?:png|jpe?g|webp|gif|svg)')->name('design.uploaded_image');

Route::get('/proxy-image', function (Illuminate\Http\Request $request) {
    $url = $request->query('url');
    if (!$url) return response('Missing image URL', 400);
    
    $mainUrl = rtrim(config('app.main_url') ?: env('MAIN_URL', ''), '/');
    $appUrl = rtrim(config('app.url') ?: env('APP_URL', ''), '/');
    
    $targetHost = strtolower(parse_url($url, PHP_URL_HOST) ?? '');
    $allowedHosts = array_filter(array_unique([
        strtolower(parse_url($mainUrl, PHP_URL_HOST) ?? ''),
        strtolower(parse_url($appUrl, PHP_URL_HOST) ?? ''),
        'placehold.co'
    ]));
    
    if (!empty($targetHost) && !empty($allowedHosts) && !in_array($targetHost, $allowedHosts)) {
        \Log::warning("[ImageProxy] Blocked: Host mismatch. Allowed: " . implode(', ', $allowedHosts) . ", Got: $targetHost | URL: $url");
        return response("Unauthorized proxy target: $targetHost", 403)
            ->header('Access-Control-Allow-Origin', '*');
    }

    $parsedPath = ltrim(parse_url($url, PHP_URL_PATH) ?? '', '/');

    // 1. Check local web public directory
    if ($parsedPath) {
        $localWebFile = public_path($parsedPath);
        if (file_exists($localWebFile) && is_file($localWebFile)) {
            $mimeType = mime_content_type($localWebFile) ?: 'image/png';
            return response(file_get_contents($localWebFile))
                ->header('Content-Type', $mimeType)
                ->header('Cache-Control', 'public, max-age=86400')
                ->header('Access-Control-Allow-Origin', '*');
        }

        // 2. Check shared disk root directory (e.g. UPLOAD_PATH)
        $sharedRoot = rtrim(config('filesystems.disks.shared.root') ?: env('UPLOAD_PATH', ''), '/\\');
        if ($sharedRoot) {
            $relPath = preg_replace('#^uploads/#', '', $parsedPath);
            $localSharedFile = $sharedRoot . '/' . $relPath;
            if (file_exists($localSharedFile) && is_file($localSharedFile)) {
                $mimeType = mime_content_type($localSharedFile) ?: 'image/png';
                return response(file_get_contents($localSharedFile))
                    ->header('Content-Type', $mimeType)
                    ->header('Cache-Control', 'public, max-age=86400')
                    ->header('Access-Control-Allow-Origin', '*');
            }
        }

        // 3. Check dash public directory relative to web folder
        $dashPublicFile = base_path('../dash/public/' . $parsedPath);
        if (file_exists($dashPublicFile) && is_file($dashPublicFile)) {
            $mimeType = mime_content_type($dashPublicFile) ?: 'image/png';
            return response(file_get_contents($dashPublicFile))
                ->header('Content-Type', $mimeType)
                ->header('Cache-Control', 'public, max-age=86400')
                ->header('Access-Control-Allow-Origin', '*');
        }
    }

    // 4. Fetch via HTTP with Browser User-Agent and headers
    try {
        $response = Illuminate\Support\Facades\Http::withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Accept' => 'image/avif,image/webp,image/apng,image/svg+xml,image/*,*/*;q=0.8',
        ])->withOptions([
            'verify' => false,
            'connect_timeout' => 10,
            'timeout' => 15,
            'allow_redirects' => true,
        ])->get($url);

        if ($response->failed()) {
            \Log::error("[ImageProxy] Failed to fetch: " . $url . " | Status: " . $response->status() . " | Body: " . substr($response->body(), 0, 200));
            return response('Image not found via proxy', 404)
                ->header('Access-Control-Allow-Origin', '*');
        }

        $contentType = $response->header('Content-Type') ?: 'image/png';

        return response($response->body())
            ->header('Content-Type', $contentType)
            ->header('Cache-Control', 'public, max-age=86400')
            ->header('Access-Control-Allow-Origin', '*');

    } catch (\Exception $e) {
        \Log::error("[ImageProxy] Exception for URL $url: " . $e->getMessage());
        return response("Proxy Error: " . $e->getMessage(), 500)
            ->header('Access-Control-Allow-Origin', '*');
    }
})->name('image.proxy');

Route::get('/currency-test', [App\Http\Controllers\CurrencyController::class, 'index']);
Route::get('/currency/convert', [App\Http\Controllers\CurrencyController::class, 'convert']);
Route::post('/currency/switch', [App\Http\Controllers\CurrencyController::class, 'switchCurrency'])->name('currency.switch');
Route::get('/currency/switch/{currency}', [App\Http\Controllers\CurrencyController::class, 'switchCurrencyByGet'])->name('currency.switch.get');
