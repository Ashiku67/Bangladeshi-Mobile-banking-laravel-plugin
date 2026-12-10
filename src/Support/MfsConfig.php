<?php

namespace Ashikul\BangladeshMfs\Support;

use Illuminate\Support\Facades\Crypt;
use Throwable;

class MfsConfig
{
    public const METHODS = ['bkash', 'nagad', 'rocket', 'upay'];

    /**
     * Key portion used by Botble's get_payment_setting().
     * Full stored key becomes payment_bd_mfs_{method}_{name}.
     */
    public static function key(string $method, string $name): string
    {
        return "{$method}_{$name}";
    }

    public static function paymentMethodName(string $method): string
    {
        return 'bd_mfs_' . $method;
    }

    public static function paymentMethodNames(): array
    {
        return array_map(static fn (string $method): string => self::paymentMethodName($method), self::METHODS);
    }

    public static function methodFromPaymentName(string $paymentName): ?string
    {
        foreach (self::METHODS as $method) {
            if ($paymentName === self::paymentMethodName($method)) {
                return $method;
            }
        }

        return null;
    }

    public static function get(string $method, string $name, mixed $default = null): mixed
    {
        if (! in_array($method, self::METHODS, true)) {
            return $default;
        }

        $value = get_payment_setting(self::key($method, $name), 'bd_mfs', $default);

        // Some Botble checkout/theme versions may return form values as one-item arrays.
        // Never pass an array into Blade echo/casts because PHP 8.4 raises an
        // "Array to string conversion" warning that Botble surfaces as a toast.
        if (is_array($value)) {
            $value = self::firstScalar($value, $default);
        }

        return $value;
    }

    public static function scalar(mixed $value, string $default = ''): string
    {
        if (is_array($value)) {
            $value = self::firstScalar($value, $default);
        }

        if ($value instanceof \Stringable) {
            return (string) $value;
        }

        return is_scalar($value) || $value === null ? (string) ($value ?? $default) : $default;
    }

    private static function firstScalar(array $values, mixed $default = null): mixed
    {
        foreach ($values as $value) {
            if (is_array($value)) {
                $value = self::firstScalar($value, $default);
            }

            if (is_scalar($value) || $value === null || $value instanceof \Stringable) {
                return $value;
            }
        }

        return $default;
    }


    public static function orderedMethods(): array
    {
        $saved = setting('bd_mfs_method_order', '');
        $order = is_string($saved) ? json_decode($saved, true) : $saved;
        $order = is_array($order) ? array_values(array_intersect($order, self::METHODS)) : [];

        return array_values(array_unique(array_merge($order, self::METHODS)));
    }

    public static function defaultMethod(): string
    {
        $method = self::scalar(setting('bd_mfs_default_method', 'bkash'), 'bkash');

        return in_array($method, self::METHODS, true) ? $method : 'bkash';
    }

    public static function isDefault(string $method): bool
    {
        return $method === self::defaultMethod();
    }

    public static function enabled(string $method): bool
    {
        return self::scalar(self::get($method, 'status', '0'), '0') === '1';
    }

    public static function mode(string $method): string
    {
        $mode = self::scalar(self::get($method, 'mode', 'personal'), 'personal');

        return in_array($mode, ['personal', 'merchant'], true) ? $mode : 'personal';
    }

    public static function secret(string $method, string $name): ?string
    {
        $value = self::get($method, $name);
        if (! $value) {
            return null;
        }

        try {
            return Crypt::decryptString(self::scalar($value));
        } catch (Throwable) {
            return self::scalar($value);
        }
    }

    public static function fee(string $method, float $total): float
    {
        if (self::scalar(self::get($method, 'fee_enabled', '0'), '0') !== '1') {
            return 0.0;
        }

        $value = max(0, (float) self::scalar(self::get($method, 'fee_value', 0), '0'));
        $fee = self::scalar(self::get($method, 'fee_type', 'percentage'), 'percentage') === 'fixed'
            ? $value
            : ($total * $value / 100);

        return round($fee, 2);
    }


    public static function endpoint(string $method, string $type): string
    {
        if (! in_array($method, self::METHODS, true) || ! in_array($type, ['create_endpoint', 'verify_endpoint'], true)) {
            return '';
        }

        // Preserve endpoint values stored by older releases, then fall back to
        // the internal server-side gateway profile. Endpoints are deliberately
        // not exposed in the payment settings form.
        $saved = trim(self::scalar(self::get($method, $type, '')));
        if ($saved !== '') {
            return $saved;
        }

        $environment = self::scalar(self::get($method, 'live_mode', '0'), '0') === '1' ? 'live' : 'sandbox';
        $environmentEndpoint = trim(self::scalar(config("plugins.bangladesh-mfs-payment-gateway.gateways.$method.$environment.$type", '')));
        if ($environmentEndpoint !== '') {
            return $environmentEndpoint;
        }

        return trim(self::scalar(config("plugins.bangladesh-mfs-payment-gateway.gateways.$method.$type", '')));
    }

    public static function displayName(string $method): string
    {
        return self::scalar(self::get($method, 'name', match ($method) {
            'bkash' => 'bKash',
            'nagad' => 'Nagad',
            'rocket' => 'Rocket',
            'upay' => 'Upay',
            default => ucfirst($method),
        }), ucfirst($method));
    }
    public static function logoDataUri(string $method): string
    {
        if (! in_array($method, self::METHODS, true)) {
            return '';
        }

        $path = base_path('platform/plugins/bangladesh-mfs-payment-gateway/public/images/' . $method . '.png');

        if (! is_file($path) || ! is_readable($path)) {
            return '';
        }

        $contents = file_get_contents($path);

        return $contents === false ? '' : 'data:image/png;base64,' . base64_encode($contents);
    }

}
