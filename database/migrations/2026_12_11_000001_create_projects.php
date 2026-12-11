<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->text('description')->nullable();
            $t->boolean('active')->default(true); // inactive projects are hidden from the public
            $t->timestamps();
        });
        Schema::table('activities', function (Blueprint $t) {
            $t->foreignId('project_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('activities', function (Blueprint $t) {
            $t->dropConstrainedForeignId('project_id');
        });
        Schema::dropIfExists('projects');
    }
};
