<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row: the account that receives membership fees. Admin can change it any time.
        Schema::create('mpesa_settings', function (Blueprint $t) {
            $t->id();
            $t->string('environment', 12)->default('sandbox');   // sandbox | production
            $t->string('type', 10)->default('paybill');          // paybill | till
            $t->string('shortcode', 10)->nullable();             // BusinessShortCode (paybill number, or store number for a till)
            $t->string('till_number', 10)->nullable();           // only for a till (PartyB)
            $t->string('account_reference', 12)->default('Membership');
            $t->text('passkey')->nullable();                     // encrypted
            $t->text('consumer_key')->nullable();                // encrypted
            $t->text('consumer_secret')->nullable();             // encrypted
            $t->string('callback_token', 64);                    // secret part of the callback URL
            $t->boolean('enabled')->default(false);
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('mpesa_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('period_id')->constrained('membership_periods')->restrictOnDelete();
            $t->string('phone', 15);
            $t->decimal('amount', 10, 2);
            $t->string('shortcode', 10);                         // which account was used for this payment
            $t->string('checkout_request_id')->unique();
            $t->string('merchant_request_id')->nullable();
            $t->string('status', 12)->default('pending');        // pending, callback_ok, paid, review, failed, cancelled
            $t->string('result_code', 10)->nullable();
            $t->string('result_desc', 300)->nullable();
            $t->string('receipt', 30)->nullable()->unique();
            $t->decimal('paid_amount', 10, 2)->nullable();
            $t->timestamps();
            $t->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mpesa_requests');
        Schema::dropIfExists('mpesa_settings');
    }
};
