<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->index('booking_status', 'bookings_status_idx');
            $table->index('trip_date', 'bookings_trip_date_idx');
            $table->index('created_at', 'bookings_created_at_idx');
            $table->index('customer_phone', 'bookings_customer_phone_idx');
            $table->index('customer_email', 'bookings_customer_email_idx');
            $table->index(['booking_status', 'lock_expires_at'], 'bookings_status_lock_idx');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->index(['booking_id', 'payment_status'], 'payments_booking_status_idx');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->index('is_approved', 'reviews_is_approved_idx');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('bookings_status_idx');
            $table->dropIndex('bookings_trip_date_idx');
            $table->dropIndex('bookings_created_at_idx');
            $table->dropIndex('bookings_customer_phone_idx');
            $table->dropIndex('bookings_customer_email_idx');
            $table->dropIndex('bookings_status_lock_idx');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('payments_booking_status_idx');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropIndex('reviews_is_approved_idx');
        });
    }
};
