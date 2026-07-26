<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'razorpay_webhook_events',
            function (Blueprint $table) {
                $table->id();

                $table->string('event_id')->unique();
                $table->string('event_name');
                $table->json('payload');
                $table->timestamp('processed_at')->nullable();

                $table->timestamps();

                $table->index([
                    'event_name',
                    'processed_at',
                ]);
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'razorpay_webhook_events'
        );
    }
};