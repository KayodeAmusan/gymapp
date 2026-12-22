<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', fn (Blueprint $t) => $t->json('alert_preferences')->nullable());
        Schema::table('members', function (Blueprint $t) {
            $t->boolean('email_alerts')->default(true);
            $t->timestamp('sms_opted_at')->nullable();
        });
        Schema::create('member_alerts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('member_id')->constrained();
            $t->foreignId('subscription_id')->nullable()->constrained();
            $t->string('topic', 30);
            $t->enum('channel', ['email', 'sms']);
            $t->string('event_key', 130)->unique();
            $t->char('recipient_hash', 64);
            $t->text('body');
            $t->string('status', 24)->default('queued');
            $t->string('provider_id')->nullable();
            $t->string('reason', 120)->nullable();
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->dateTime('due_at');
            $t->timestamps();
            $t->index(['status', 'due_at']);
            $t->index(['branch_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_alerts');
        Schema::table('members', fn (Blueprint $t) => $t->dropColumn(['email_alerts', 'sms_opted_at']));
        Schema::table('branches', fn (Blueprint $t) => $t->dropColumn('alert_preferences'));
    }
};
