<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('volunteer_of_week');
    }

    public function down(): void
    {
        Schema::create('volunteer_of_week', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->text('text');
            $t->boolean('consent');
            $t->date('start_date');
            $t->date('end_date');
            $t->foreignId('published_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
        });
    }
};
