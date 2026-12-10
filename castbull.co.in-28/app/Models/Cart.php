<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class Cart extends Model
{
    protected $fillable = [
        'user_id',
        'product_id',
        'product_varient_id',
        'product_type',
        'product_name',
        'product_image',
        'price',
        'product_quantity',
        'product_size',
        'product_color',
        'design_id',
        'session_id',
        'roster_data',
        'extra_price',
        'customization_type',
        'customization_method',
        'customization_position',
        'custom_text',
        'custom_text_color',
        'custom_logo_url',
        'customization_price',
        'preview_screenshot_url',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'extra_price' => 'decimal:2',
        'roster_data' => 'array',
    ];

    public static function mergeGuestCart(User $user, string $sessionId): void
    {
        if (!$user->user_id) {
            return;
        }

        DB::transaction(function () use ($user, $sessionId) {
            $user->newQuery()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            $guestItems = static::whereNull('user_id')->where('session_id', $sessionId)
                ->orderBy('id')->lockForUpdate()->get();
            if ($guestItems->isEmpty()) {
                return;
            }

            $accountItems = static::where('user_id', $user->user_id)
                ->orderBy('id')->lockForUpdate()->get();

            foreach ($guestItems as $guestItem) {
                $selection = $guestItem->selectionAttributes();
                $matchingItem = $accountItems->first(fn (self $item) => $item->selectionAttributes() === $selection);

                if ($matchingItem) {
                    $matchingItem->update([
                        'product_quantity' => (int) $matchingItem->product_quantity + (int) $guestItem->product_quantity,
                    ]);
                    $guestItem->delete();
                    continue;
                }

                $guestItem->update(['user_id' => $user->user_id, 'session_id' => null]);
                $accountItems->push($guestItem);
            }
        }, 3);
    }

    private function selectionAttributes(): array
    {
        return Arr::except($this->getAttributes(), [
            'id', 'user_id', 'session_id', 'product_quantity', 'created_at', 'updated_at',
        ]);
    }

    /**
     * Get the custom design associated with this cart item
     */
    public function design()
    {
        return $this->belongsTo(CustomproductDesign::class, 'design_id');
    }

    public function sample()
    {
        return $this->belongsTo(Sample::class, 'product_id');
    }

    public function hasUnavailableSample(): bool
    {
        return $this->product_type === 'sample' && (!$this->sample?->is_active || !$this->sample->hasSizes($this->product_size));
    }
}
