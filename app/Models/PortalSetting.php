<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class PortalSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, $default = null)
    {
        $row = static::where('key', $key)->first();

        return $row ? $row->value : $default;
    }

    public static function setValue(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * PIN akses tab Internal. Key lama 'external_pin' (DB/env) masih dibaca
     * sebagai fallback agar konfigurasi lama tetap berfungsi.
     */
    public static function getInternalPin(): ?string
    {
        return static::getValue('internal_pin')
            ?? static::getValue('external_pin')
            ?? config('portal.internal_pin');
    }

    public static function hasInternalPin(): bool
    {
        return filled(static::getInternalPin());
    }

    public static function setInternalPin(string $pin): void
    {
        static::setValue('internal_pin', Hash::make($pin));
    }

    public static function pinMatches(string $pin, ?string $stored): bool
    {
        if ($stored === null || $stored === '') {
            return false;
        }

        if (password_get_info($stored)['algo'] !== null) {
            return password_verify($pin, $stored);
        }

        // Legacy plaintext (DB lama / env), dibandingkan timing-safe.
        return hash_equals($stored, $pin);
    }

    public static function verifyInternalPin(string $pin): bool
    {
        $stored = static::getInternalPin();

        if (! static::pinMatches($pin, $stored)) {
            return false;
        }

        // Upgrade plaintext legacy menjadi hash pada keberhasilan pertama.
        if (password_get_info($stored)['algo'] === null) {
            static::setInternalPin($pin);
        }

        return true;
    }
}
