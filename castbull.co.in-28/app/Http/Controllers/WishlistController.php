<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\ShopInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WishlistController extends Controller
{
    public function index(Request $request, ShopInventory $inventory)
    {
        $userId = $request->user()?->user_id;
        $products = $userId ? Product::whereIn('id', DB::table('wishlists')
            ->where('user_id', $userId)->select('product_id'))->get() : collect();

        return view('pages.wishlist', compact('products', 'inventory'));
    }

    public function store(Request $request, Product $product)
    {
        $user = $request->user();
        abort_unless($user->user_id, 403);

        DB::transaction(function () use ($user, $product) {
            $user->newQuery()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            DB::table('wishlists')->updateOrInsert([
                'user_id' => $user->user_id,
                'product_id' => $product->id,
            ], ['updated_at' => now()]);
        });

        return redirect()->route('wishlist.index');
    }

    public function destroy(Request $request, Product $product)
    {
        $userId = $request->user()->user_id;
        abort_unless($userId, 403);

        DB::table('wishlists')->where('user_id', $userId)->where('product_id', $product->id)->delete();

        return redirect()->route('wishlist.index');
    }
}
