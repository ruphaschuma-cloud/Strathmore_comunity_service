<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('phone', 15)->nullable();
            $t->string('suspension_reason', 300)->nullable();
        });
        Schema::table('activities', fn (Blueprint $t) => $t->timestamp('reminded_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['phone', 'suspension_reason']));
        Schema::table('activities', fn (Blueprint $t) => $t->dropColumn('reminded_at'));
    }
};
