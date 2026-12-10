<?php

namespace Ashikul\BangladeshMfs\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Tells the plugin author which websites use this free plugin.
 * Sends the domain, plugin version and PHP version at most once a day. It never sends
 * order, customer or payment data, and the plugin works the same when it is off or fails.
 */
class InstallReporter
{
    public const URL = 'https://license.ashikul.info/api/v1/free-install.php';
    public const PRODUCT_ID = 'bangladesh-mfs-payment-gateway';
    public const VERSION = '1.3.9-free';

    public static function enabled(): bool
    {
        return (string) setting('bd_mfs_install_report', '1') === '1';
    }

    public function send(string $domain): void
    {
        if (! self::enabled() || (int) setting('bd_mfs_install_reported_at', 0) > time() - 86400) {
            return;
        }

        try {
            // Saved first, so a slow or offline server is not tried again until tomorrow.
            setting()->set('bd_mfs_install_reported_at', time())->save();

            Http::acceptJson()->asJson()->connectTimeout(3)->timeout(3)->post(self::URL, [
                'product_id' => self::PRODUCT_ID,
                'domain' => $domain,
                'plugin_version' => self::VERSION,
                'php_version' => PHP_VERSION,
            ]);
        } catch (Throwable) {
            // Counting installs must never disturb the website.
        }
    }
}
