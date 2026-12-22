<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_threads', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->char('guest_key', 64)->nullable()->index();
            $t->text('contact')->nullable();
            $t->string('kind', 20);
            $t->string('status', 20)->default('open');
            $t->timestamps();
            $t->index(['branch_id', 'kind', 'status', 'updated_at']);
        });
        Schema::create('support_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('thread_id')->constrained('support_threads');
            $t->foreignId('author_id')->nullable()->constrained('users');
            $t->text('body');
            $t->dateTime('created_at');
            $t->index(['thread_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_messages');
        Schema::dropIfExists('support_threads');
    }
};
