<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('bd_mfs_transactions')) {
            Schema::create('bd_mfs_transactions', function (Blueprint $table): void {
                $table->id();
                $table->string('charge_id')->nullable()->index();
                $table->string('order_reference')->nullable()->index();
                $table->string('payment_method', 30)->index();
                $table->string('mode', 20)->default('personal');
                $table->string('sender_number', 30)->nullable();
                $table->string('receiver_number', 30)->nullable();
                $table->string('transaction_id', 120)->nullable()->unique();
                $table->decimal('order_amount', 15, 2)->default(0);
                $table->decimal('fee_amount', 15, 2)->default(0);
                $table->decimal('payable_amount', 15, 2)->default(0);
                $table->string('currency', 10)->default('BDT');
                $table->string('status', 30)->default('pending');
                $table->string('screenshot_path')->nullable();
                $table->text('customer_note')->nullable();
                $table->text('admin_note')->nullable();
                $table->json('request_payload')->nullable();
                $table->json('response_payload')->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->unsignedBigInteger('verified_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bd_mfs_transactions');
    }
};
