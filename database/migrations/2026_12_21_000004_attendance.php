<?php

use App\Models\Member;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', fn (Blueprint $t) => $t->char('phone_lookup', 64)->nullable()->index());
        Member::whereNotNull('phone')->chunkById(100, function ($members) {
            foreach ($members as $member) {
                DB::table('members')->where('id', $member->id)->update(['phone_lookup' => Member::phoneKey($member->phone)]);
            }
        });
        Schema::create('visit_passes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('member_id')->unique()->constrained();
            $t->char('digest', 64)->unique();
            $t->dateTime('expires_at');
            $t->dateTime('used_at')->nullable();
        });
        Schema::create('attendance', function (Blueprint $t) {
            $t->id();
            $t->uuid('request_id')->unique();
            $t->char('fingerprint', 64);
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('staff_id')->constrained('users');
            $t->foreignId('member_id')->nullable()->constrained();
            $t->foreignId('subscription_id')->nullable()->constrained();
            $t->enum('method', ['manual', 'qr']);
            $t->string('result', 32);
            $t->unsignedInteger('remaining')->nullable();
            $t->dateTime('occurred_at', 6);
            $t->index(['branch_id', 'occurred_at']);
            $t->index(['member_id', 'result', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance');
        Schema::dropIfExists('visit_passes');
        Schema::table('members', function (Blueprint $t) {
            $t->dropIndex(['phone_lookup']);
            $t->dropColumn('phone_lookup');
        });
    }
};
