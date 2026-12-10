<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactSetting extends Model
{
    protected $table = 'contact_settings';

    public static function publicDetails(?self $settings = null): array
    {
        $settings ??= self::first();
        $phone = trim($settings?->phone_number ?? '') ?: '+91 94884 10884';
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($phone, '00')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 10 && !str_starts_with($phone, '+')) {
            $digits = '91' . $digits;
        }

        return [
            'phone' => $phone,
            'whatsapp' => $digits,
            'email' => trim($settings?->email_address ?? '') ?: 'contact@saaluvesa.com',
        ];
    }

    protected $fillable = [
        'store_address',
        'email_address',
        'phone_number',
    ];
}
