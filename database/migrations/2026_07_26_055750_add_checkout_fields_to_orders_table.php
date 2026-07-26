<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('address_id')
                ->nullable()
                ->after('user_id')
                ->constrained()
                ->nullOnDelete();

            /*
             * Customer address ka snapshot.
             */
            $table->json('shipping_address')
                ->nullable()
                ->after('address_id');

            $table->decimal('shipping_charge', 12, 2)
                ->default(0)
                ->after('tax');

            $table->string('coupon_code')
                ->nullable()
                ->after('discount');

            $table->string('payment_method')
                ->default('razorpay')
                ->after('payment_status');

            $table->text('customer_note')
                ->nullable()
                ->after('payment_method');

            $table->timestamp('placed_at')
                ->nullable()
                ->after('customer_note');

            $table->string('cancellation_reason')
                ->nullable()
                ->after('cancelled_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['address_id']);

            $table->dropColumn([
                'address_id',
                'shipping_address',
                'shipping_charge',
                'coupon_code',
                'payment_method',
                'customer_note',
                'placed_at',
                'cancellation_reason',
            ]);
        });
    }
};