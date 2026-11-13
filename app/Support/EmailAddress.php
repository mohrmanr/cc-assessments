<?php

namespace App\Support;

use Illuminate\Support\Str;

class EmailAddress
{
    public static function normalize(?string $email): ?string
    {
        if ($email === null) {
            return null;
        }

        $email = trim($email);
        if ($email === '') {
            return null;
        }

        return Str::lower($email);
    }
}