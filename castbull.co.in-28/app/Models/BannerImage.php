<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BannerImage extends Model
{
    public function collectionUrl(): string
    {
        $destination = trim($this->button_url ?? '');
        $path = parse_url($destination, PHP_URL_PATH);
        $fragment = parse_url($destination, PHP_URL_FRAGMENT);
        if ($path && preg_match('~^/customize/(\d+)/?$~', $path, $matches)
            && !Customproduct::active()->whereKey($matches[1])->exists()) {
            return url('/sample');
        }
        if ($path === '/sample' && $fragment && preg_match('~^sample-(\d+)$~', $fragment, $matches)
            && !Sample::whereKey($matches[1])->where('is_active', true)->exists()) {
            return url('/sample');
        }

        if (str_starts_with($destination, '/') && !str_starts_with($destination, '//') && !str_contains($destination, '\\')) {
            return $destination;
        }

        return filter_var($destination, FILTER_VALIDATE_URL) && str_starts_with($destination, 'https://')
            ? $destination
            : url('/sample');
    }
}
