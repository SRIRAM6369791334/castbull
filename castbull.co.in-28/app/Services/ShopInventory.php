<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShopInventory
{
    public function variants(Product $product)
    {
        return DB::table('product_varient')->where('product_id', $product->id);
    }

    public function variant(Product $product, $variantId, bool $lock = false)
    {
        $variants = $this->variants($product);
        if ($variantId) {
            $variant = ($lock ? $variants->lockForUpdate() : $variants)->where('id', $variantId)->first();
            if ($variant) {
                return $variant;
            }
        } elseif (!$variants->exists()) {
            return null;
        }

        throw ValidationException::withMessages(['product_varient_id' => "Choose a valid variant for {$product->product_name}."]);
    }

    private function stock(Product $product, $variant, bool $lock = false)
    {
        $rows = ProductStock::where('productid', $product->id)
            ->whereIn('pro_ver_id', $variant ? [$variant->id, 0] : [0])
            ->orderByDesc('pro_ver_id')
            ->orderBy('id');

        return ($lock ? $rows->lockForUpdate() : $rows)->first();
    }

    public function available(Product $product, $variant, $stock = null): int
    {
        $stock ??= $this->stock($product, $variant);
        $available = $stock?->availablestock ?? ($variant ? $variant->product_qty : $product->product_quantity);

        return max(0, (int) $available);
    }

    public function totalAvailable(Product $product, bool $lock = false): int
    {
        $shared = $this->stock($product, null, $lock);
        if ($shared) {
            return $this->available($product, null, $shared);
        }

        $variants = $this->variants($product);
        $variants = ($lock ? $variants->lockForUpdate() : $variants)->get();
        return $variants->isEmpty()
            ? max(0, (int) $product->product_quantity)
            : $variants->sum(fn ($variant) => $this->available($product, $variant, $this->stock($product, $variant, $lock)));
    }

    public function requireAvailable(int $quantity, int $available, string $name): void
    {
        if ($quantity < 1 || $quantity > $available) {
            throw ValidationException::withMessages(['quantity' => "Insufficient stock for {$name}. Only {$available} available."]);
        }
    }

    /** Call inside the same transaction that creates the order. */
    public function deduct($productId, $variantId, int $quantity): array
    {
        $product = Product::whereKey($productId)->lockForUpdate()->first();
        if (!$product) {
            throw ValidationException::withMessages(['product_id' => 'This Shop product is no longer available.']);
        }

        $variant = $this->variant($product, $variantId, true);
        $stock = $this->stock($product, $variant, true);
        $this->requireAvailable($quantity, $this->available($product, $variant, $stock), $product->product_name);

        if ($stock) {
            $stock->update([
                'availablestock' => $stock->availablestock - $quantity,
                'salestock' => $stock->salestock + $quantity,
                'last_stockupdate_date' => now(),
            ]);
        }
        if ($variant && (!$stock || (int) $stock->pro_ver_id === (int) $variant->id)) {
            DB::table('product_varient')->where('id', $variant->id)->update([
                'product_qty' => $stock ? $stock->availablestock : max(0, (int) $variant->product_qty - $quantity),
                'updated_at' => now(),
            ]);
        }

        if ($stock || $variant) {
            $product->update(['product_quantity' => $this->totalAvailable($product, true)]);
        } else {
            $product->decrement('product_quantity', $quantity);
        }

        return ['stock_row_id' => $stock?->id, 'variant_id' => $variant?->id, 'quantity' => $quantity];
    }
}
