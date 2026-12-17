<?php
namespace App\Services;

class SerialRule
{
    public static function match(string $pattern, string $serial): int|false
    {
        if (strlen($pattern) > 220 || str_contains($pattern, '~') || str_contains($pattern, '(?') || str_contains($pattern, '(*')) {
            return false;
        }
        return @preg_match('~(*LIMIT_MATCH=1500)(*LIMIT_DEPTH=60)\A(?:'.$pattern.')\z~D', $serial);
    }
}
