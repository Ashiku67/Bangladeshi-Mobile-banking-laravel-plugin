<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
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

    public function down(): void
    {
        // Compatibility columns are intentionally retained because current
        // Botble Ecommerce code may require them even after this plugin is removed.
    }
};
