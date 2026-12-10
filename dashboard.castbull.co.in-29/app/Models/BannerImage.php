<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BannerImage extends Model {
    use HasFactory;

    protected $fillable  = [ 'banner_image', 'banner_position', 'title', 'subtitle', 'button_url' ];
    protected $table = 'banner_images';
    protected $appends = ['image_available', 'image_url'];

    public function getImageAvailableAttribute(): bool
    {
        return $this->banner_image && is_file(public_path('images/'.$this->banner_image));
    }

    public function getImageUrlAttribute(): string
    {
        return asset($this->image_available ? 'images/'.$this->banner_image : 'img/banner1.jpg');
    }
}
