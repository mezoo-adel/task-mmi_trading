<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StratumPoolUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::isValid($value)) {
            $fail('The :attribute must be a valid stratum pool URL (stratum+tcp:// or stratum+ssl://).');
        }
    }

    public static function isValid(string $value): bool
    {
        if (! preg_match(
            '/\Astratum\+(?:tcp|ssl):\/\/(?<host>\[[0-9A-Fa-f:.]+\]|[A-Za-z0-9.-]+)(?::(?<port>[0-9]+))?\/?\z/',
            $value,
            $matches,
            PREG_UNMATCHED_AS_NULL,
        )) {
            return false;
        }

        if ($matches['port'] !== null) {
            $port = (int) $matches['port'];

            if ($port < 1 || $port > 65535) {
                return false;
            }
        }

        $host = $matches['host'];

        if (str_starts_with($host, '[')) {
            return filter_var(substr($host, 1, -1), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
        }

        if (preg_match('/\A[0-9.]+\z/', $host)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
        }

        return strlen($host) <= 253 && preg_match(
            '/\A[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)*\z/',
            $host,
        ) === 1;
    }
}
