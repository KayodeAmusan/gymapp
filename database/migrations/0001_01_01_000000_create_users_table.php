<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('timezone');
            $t->string('currency', 3);
        });
        DB::table('branches')->insert(['name' => config('gym.branch'), 'timezone' => config('gym.timezone'), 'currency' => config('gym.currency')]);
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->string('name', 160);
            $t->text('email');
            $t->char('email_lookup', 64)->unique();
            $t->string('password');
            $t->timestamp('email_verified_at')->nullable();
            $t->enum('role', ['member', 'receptionist', 'admin', 'super']);
            $t->boolean('enabled')->default(true);
            $t->rememberToken();
            $t->timestamps();
            $t->index(['branch_id', 'name']);
        });
        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
        Schema::create('members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained();
            $t->string('member_no')->unique();
            foreach (['phone', 'emergency', 'gender', 'dob', 'photo'] as $field) {
                $t->text($field)->nullable();
            }
            $t->timestamps();
        });
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->string('name', 100);
            $t->enum('kind', ['visits', 'period']);
            $t->unsignedInteger('visit_limit')->nullable();
            $t->enum('unit', ['day', 'week', 'month', 'year'])->nullable();
            $t->unsignedInteger('duration')->nullable();
            $t->unsignedBigInteger('price_minor');
            $t->string('currency', 3);
            $t->boolean('enabled')->default(true);
            $t->timestamps();
            $t->index(['branch_id', 'enabled']);
        });
        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('member_id')->constrained();
            $t->foreignId('plan_id')->constrained();
            $t->foreignId('previous_id')->nullable()->constrained('subscriptions');
            $t->enum('change_kind', ['new', 'renew', 'upgrade', 'downgrade']);
            $t->enum('status', ['pending', 'active', 'suspended', 'cancelled', 'replaced']);
            $t->enum('payment_status', ['pending', 'waived', 'paid']);
            $t->dateTime('starts_at')->nullable();
            $t->dateTime('ends_at')->nullable();
            $t->unsignedInteger('allowed')->nullable();
            $t->unsignedInteger('used')->default(0);
            $t->timestamps();
            $t->index(['member_id', 'status']);
            $t->index(['status', 'ends_at']);
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor_id')->nullable()->constrained('users');
            $t->foreignId('branch_id')->constrained();
            $t->string('action');
            $t->string('subject');
            $t->json('details');
            $t->dateTime('created_at');
            $t->index(['branch_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'subscriptions', 'plans', 'members', 'sessions', 'password_reset_tokens', 'users', 'branches'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
