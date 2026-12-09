<?php

namespace App\Casts;

use Carbon\Carbon;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Support\Facades\Crypt;

/**
 * Date stored as ciphertext (Laravel's built-in encrypted casts only
 * compose with array/json/object sub-casts, not dates). Reads back as a
 * Carbon date at start of day, matching the previous `date` cast.
 */
class EncryptedDate implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get($model, string $key, mixed $value, array $attributes): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse(Crypt::decryptString((string) $value))->startOfDay();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set($model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            $value = $value->format('Y-m-d');
        }

        return Crypt::encryptString((string) $value);
    }
}
