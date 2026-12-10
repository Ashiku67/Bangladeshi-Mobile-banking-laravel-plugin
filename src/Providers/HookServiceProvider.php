<?php

namespace Ashikul\BangladeshMfs\Providers;

use Ashikul\BangladeshMfs\Models\MfsTransaction;
use Ashikul\BangladeshMfs\Services\BangladeshMfsPaymentService;
use Ashikul\BangladeshMfs\Support\MfsConfig;
use Botble\Base\Facades\DashboardMenu;
use Botble\Base\Facades\Html;
use Botble\Payment\Enums\PaymentMethodEnum;
use Botble\Payment\Facades\PaymentMethods;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Throwable;
use Illuminate\Support\Facades\Log;

class HookServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        DashboardMenu::default()->beforeRetrieving(function (): void {
            $pendingCount = rescue(fn () => MfsTransaction::query()->where('status', 'pending_verification')->count(), 0);

            DashboardMenu::make()->registerItem([
                'id' => 'cms-plugins-bd-mfs-verifications',
                'priority' => 45,
                'parent_id' => 'cms-plugins-payments',
                'name' => $pendingCount > 0 ? sprintf('MFS Verifications (%d)', $pendingCount) : 'MFS Verifications',
                'icon' => 'ti ti-device-mobile-dollar',
                'url' => route('bd-mfs.index'),
                'permissions' => ['bd-mfs.index'],
                'badge' => $pendingCount,
            ]);
        });

        // Botble 7 / Laravel 13 payment checkout registration.
        if (defined('PAYMENT_FILTER_ADDITIONAL_PAYMENT_METHODS')) {
            add_filter(PAYMENT_FILTER_ADDITIONAL_PAYMENT_METHODS, [$this, 'registerMethods'], 30, 2);
        }

        // Register after the application is fully booted, matching Botble's current gateway pattern.
        $this->app->booted(function (): void {
            if (defined('PAYMENT_FILTER_AFTER_POST_CHECKOUT')) {
                add_filter(PAYMENT_FILTER_AFTER_POST_CHECKOUT, [$this, 'processCheckout'], 30, 2);
            }
        });

        if (defined('PAYMENT_METHODS_SETTINGS_PAGE')) {
            add_filter(PAYMENT_METHODS_SETTINGS_PAGE, [$this, 'addSettings'], 30);
        }

        if (defined('BASE_FILTER_ENUM_ARRAY')) {
            add_filter(BASE_FILTER_ENUM_ARRAY, function (array $values, string $class): array {
                if ($class === PaymentMethodEnum::class) {
                    foreach (MfsConfig::METHODS as $method) {
                        $values['BD_MFS_' . strtoupper($method)] = MfsConfig::paymentMethodName($method);
                    }
                }

                return $values;
            }, 30, 2);
        }

        if (defined('BASE_FILTER_ENUM_LABEL')) {
            add_filter(BASE_FILTER_ENUM_LABEL, function (mixed $value, string $class): mixed {
                if ($class === PaymentMethodEnum::class) {
                    foreach (MfsConfig::METHODS as $method) {
                        if ($value === MfsConfig::paymentMethodName($method)) {
                            return MfsConfig::displayName($method);
                        }
                    }
                }

                return $value;
            }, 30, 2);
        }

        if (defined('BASE_FILTER_ENUM_HTML')) {
            add_filter(BASE_FILTER_ENUM_HTML, function (mixed $value, string $class): mixed {
                if ($class === PaymentMethodEnum::class) {
                    foreach (MfsConfig::METHODS as $method) {
                        if ($value === MfsConfig::paymentMethodName($method)) {
                            return Html::tag(
                                'span',
                                MfsConfig::displayName($method),
                                ['class' => 'label-success status-label']
                            )->toHtml();
                        }
                    }
                }

                return $value;
            }, 30, 2);
        }

        if (defined('PAYMENT_FILTER_GET_SERVICE_CLASS')) {
            add_filter(PAYMENT_FILTER_GET_SERVICE_CLASS, function (mixed $service, mixed $value): mixed {
                // Some checkout implementations pass the complete request/payment payload here.
                // Never cast arrays to strings on PHP 8.4.
                $paymentName = is_array($value)
                    ? MfsConfig::scalar($value['payment_method'] ?? $value['type'] ?? $value['payment_channel'] ?? '')
                    : MfsConfig::scalar($value);

                if ($paymentName !== '' && in_array($paymentName, MfsConfig::paymentMethodNames(), true)) {
                    return BangladeshMfsPaymentService::class;
                }

                return $service;
            }, 30, 2);
        }
    }

    public function registerMethods(?string $html, array $data): string
    {
        foreach (MfsConfig::orderedMethods() as $method) {
            if (! MfsConfig::enabled($method)) {
                continue;
            }

            PaymentMethods::method(MfsConfig::paymentMethodName($method), [
                'html' => view('plugins/bangladesh-mfs::methods-v120', [
                    ...$data,
                    'method' => $method,
                    'methodName' => MfsConfig::paymentMethodName($method),
                ])->render(),
            ]);
        }

        return $html ?? '';
    }

    public function processCheckout(array $data, Request $request): array
    {
        $selected = MfsConfig::scalar($data['type'] ?? $request->input('payment_method', ''));
        $method = MfsConfig::methodFromPaymentName($selected);

        if ($method === null) {
            return $data;
        }

        try {
            $paymentData = defined('PAYMENT_FILTER_PAYMENT_DATA')
                ? apply_filters(PAYMENT_FILTER_PAYMENT_DATA, [], $request)
                : $request->all();

            // Preserve checkout data supplied by Ecommerce while allowing the payment filter to enrich it.
            $paymentData = array_replace($data, is_array($paymentData) ? $paymentData : []);
            $paymentData['payment_method'] = $selected;
            $paymentData['payment_channel'] = $selected;

            $result = $this->app->make(BangladeshMfsPaymentService::class)->execute($paymentData, $method);

            if (is_string($result) && $result !== '') {
                $data['checkoutUrl'] = $result;
            }
        } catch (Throwable $exception) {
            // Checkout configuration/API failures are user-correctable and must not
            // become uncaught HTTP 500 exceptions or trigger exception-report emails.
            Log::warning('Bangladesh MFS checkout payment failed.', [
                'method' => $method,
                'message' => $exception->getMessage(),
            ]);
            $data['error'] = true;
            $data['message'] = $exception->getMessage();
        }

        return $data;
    }

    public function addSettings(?string $html): string
    {
        return ($html ?? '') . view('plugins/bangladesh-mfs::settings-v138')->render();
    }
}
