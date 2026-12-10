<?php

namespace Ashikul\BangladeshMfs\Providers;

use Ashikul\BangladeshMfs\Services\InstallReporter;
use Ashikul\BangladeshMfs\Services\OrderPaymentSynchronizer;
use Botble\Base\Traits\LoadAndPublishDataTrait;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Throwable;

class BangladeshMfsServiceProvider extends ServiceProvider
{
    use LoadAndPublishDataTrait;

    public function boot(): void
    {
        if (! is_plugin_active('payment')) return;

        $this->setNamespace('plugins/bangladesh-mfs')
            ->loadHelpers()
            ->loadRoutes()
            ->loadAndPublishTranslations()
            ->loadAndPublishViews()
            ->loadMigrations()
            ->publishAssets();

        $this->app->register(HookServiceProvider::class);

        // Runs after an admin page has been sent, so shop customers never wait for it.
        $this->app->terminating(function (): void {
            rescue(function (): void {
                if (! $this->app->runningInConsole() && is_in_admin(true) && auth()->check()) {
                    $this->app->make(InstallReporter::class)->send(request()->getHost());
                }
            }, null, false);
        });

        // When an admin accepts/rejects payment from Botble order details,
        // mirror that native payment status back to the MFS verification record.
        Event::listen(RequestHandled::class, function (): void {
            try {
                $routeName = request()->route()?->getName();
                if (! is_string($routeName)) {
                    return;
                }

                $isRelevantAdminRequest = str_contains($routeName, 'order')
                    || str_contains($routeName, 'payment')
                    || str_contains($routeName, 'transaction');

                if ($isRelevantAdminRequest) {
                    $this->app->make(OrderPaymentSynchronizer::class)->reconcileFromNativePayments();
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }
}
