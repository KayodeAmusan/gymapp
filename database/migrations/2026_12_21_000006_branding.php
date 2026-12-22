<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branding', function (Blueprint $t) {
            $t->id();
            $t->json('settings');
            $t->unsignedInteger('revision')->default(1);
            $t->timestamps();
        });
        DB::table('branding')->insert(['id' => 1, 'settings' => '{}', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('branding');
    }
};
