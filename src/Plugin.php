<?php

namespace Ashikul\BangladeshMfs;

use Botble\PluginManagement\Abstracts\PluginOperationAbstract;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Plugin extends PluginOperationAbstract
{
    public static function activate(): void
    {
        if (! Schema::hasTable('ec_orders')) {
            return;
        }

        Schema::table('ec_orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('ec_orders', 'shipping_tax_amount')) {
                $table->decimal('shipping_tax_amount', 15, 2)->default(0)->after('shipping_amount');
            }

            if (! Schema::hasColumn('ec_orders', 'payment_fee')) {
                $table->decimal('payment_fee', 15, 2)->default(0)->after('shipping_tax_amount');
            }
        });
    }

    public static function deactivate(): void
    {
    }

    public static function remove(): void
    {
    }
}
