<?php

namespace Ashikul\BangladeshMfs\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cookie;
use Throwable;

class CheckoutCartCleaner
{
    /**
     * Clear the completed checkout cart without making the plugin depend on a
     * single Botble cart implementation. Botble releases/themes may expose the
     * cart through a facade or through the Laravel container.
     */
    public function clear(Request $request): void
    {
        $cleared = false;

        foreach ([
            'Botble\\Ecommerce\\Facades\\Cart',
            'Botble\\Ecommerce\\Facades\\EcommerceCart',
        ] as $facade) {
            if (! class_exists($facade)) {
                continue;
            }

            try {
                // Laravel facades proxy methods through __callStatic, therefore
                // method_exists() is not reliable here. Calls are attempted and
                // safely caught for cross-version compatibility.
                try {
                    $instance = $facade::instance('cart');
                    if (is_object($instance) && method_exists($instance, 'destroy')) {
                        $instance->destroy();
                        $cleared = true;
                    } elseif (is_object($instance) && method_exists($instance, 'clear')) {
                        $instance->clear();
                        $cleared = true;
                    }
                } catch (Throwable) {
                    // The current cart implementation may not use instances.
                }

                try {
                    $facade::destroy();
                    $cleared = true;
                } catch (Throwable) {
                    try {
                        $facade::clear();
                        $cleared = true;
                    } catch (Throwable) {
                        // No compatible facade method on this release.
                    }
                }
            } catch (Throwable $exception) {
                Log::debug('Bangladesh MFS: cart facade cleanup skipped.', [
                    'facade' => $facade,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        foreach (['cart', 'shopping-cart', 'ecommerce.cart'] as $binding) {
            if (! app()->bound($binding)) {
                continue;
            }

            try {
                $cart = app($binding);
                if (is_object($cart) && method_exists($cart, 'instance')) {
                    $cart = $cart->instance('cart');
                }

                if (is_object($cart) && method_exists($cart, 'destroy')) {
                    $cart->destroy();
                    $cleared = true;
                } elseif (is_object($cart) && method_exists($cart, 'clear')) {
                    $cart->clear();
                    $cleared = true;
                }
            } catch (Throwable $exception) {
                Log::debug('Bangladesh MFS: container cart cleanup skipped.', [
                    'binding' => $binding,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        // Remove checkout-only session state. Do not flush the entire session,
        // because that would log the customer out and remove unrelated data.
        if ($request->hasSession()) {
            $session = $request->session();
            $keys = [
                'cart',
                'cart_id',
                'checkout_token',
                'checkout_data',
                'checkout_address',
                'shipping_method',
                'shipping_option',
                'coupon_code',
                'applied_coupon_code',
                'payment_method',
            ];

            foreach ($keys as $key) {
                $session->forget($key);
            }

            // Gloudemans-style carts use a namespaced session key. Remove only
            // keys that clearly belong to the cart/checkout subsystem.
            foreach (array_keys($session->all()) as $key) {
                $normalized = strtolower((string) $key);
                if (str_contains($normalized, 'cart_session') ||
                    str_starts_with($normalized, 'cart.') ||
                    str_starts_with($normalized, 'checkout.')) {
                    $session->forget($key);
                }
            }

            $session->save();
        }

        // Some themes persist the cart identifier in a cookie and restore it
        // on the next page load. Expire only known cart cookies after success.
        foreach (['cart_id', 'ecommerce_cart', 'shopping_cart'] as $cookieName) {
            Cookie::queue(Cookie::forget($cookieName));
        }

        Log::debug('Bangladesh MFS: completed checkout cart cleanup finished.', [
            'cart_api_cleared' => $cleared,
        ]);
    }
}
