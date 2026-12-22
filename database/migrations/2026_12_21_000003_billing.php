<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $t) {
            $t->boolean('paystack')->default(true);
            $t->boolean('flutterwave')->default(true);
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subscription_id')->constrained();
            $t->foreignId('branch_id')->constrained();
            $t->string('merchant');
            $t->string('reference', 64)->unique();
            $t->string('provider', 24);
            $t->string('external_id', 120)->nullable();
            $t->unique(['provider', 'external_id']);
            $t->unsignedBigInteger('amount_minor');
            $t->string('currency', 3);
            $t->string('status', 20);
            $t->text('checkout_url')->nullable();
            $t->string('reason')->nullable();
            $t->dateTime('checked_at')->nullable();
            $t->foreignId('recorded_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->index(['branch_id', 'status', 'created_at']);
        });
        Schema::create('receipts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->unique()->constrained();
            $t->foreignId('subscription_id')->unique()->constrained();
            $t->string('number')->unique();
            $t->text('snapshot');
            $t->dateTime('issued_at');
        });
        Schema::create('refunds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->constrained();
            $t->foreignId('recorded_by')->constrained('users');
            $t->string('reference', 120)->unique();
            $t->unsignedBigInteger('amount_minor');
            $t->text('reason');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['refunds', 'receipts', 'payments'] as $n) {
            Schema::dropIfExists($n);
        }
        Schema::table('branches', fn (Blueprint $t) => $t->dropColumn(['paystack', 'flutterwave']));
    }
};
