<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Product;
use App\Models\Category;
use App\Services\ShopInventory;
use Illuminate\Support\Facades\DB;

class ShopController extends Controller
{
    /**
     * Show the application shop page.
     */
    public function index(Request $request)
    {
        // Public access allowed

        // Fetch dynamic categories
        $categories = Category::with('subCategories')->where('status', 'active')->get();
        
        // Fetch products, with pagination if needed
        $query = Product::query();

        // Allow basic filtering via request
        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->paginate(12);

        $productsWithVariants = $this->productsWithVariants($products->getCollection());
        return view('pages.shop', compact('categories', 'products', 'productsWithVariants'));
    }

    /**
     * Show single product details.
     */
    public function show($id, ShopInventory $inventory)
    {
        $product = Product::with(['category', 'subcategory'])->findOrFail($id);
        
        // Optional: fetch related products
        $relatedProducts = Product::where('category_id', $product->category_id)
                            ->where('id', '!=', $product->id)
                            ->take(6)
                            ->get();

        $variants = $inventory->variants($product)->orderBy('id')->get();
        $availableStock = $inventory->totalAvailable($product);
        $productsWithVariants = $this->productsWithVariants($relatedProducts);
        return view('pages.product-details', compact('product', 'relatedProducts', 'variants', 'availableStock', 'productsWithVariants'));
    }

    private function productsWithVariants($products)
    {
        return DB::table('product_varient')->whereIn('product_id', $products->modelKeys())->distinct()->pluck('product_id');
    }
}
