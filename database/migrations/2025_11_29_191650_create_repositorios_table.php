<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('repositorios', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('github_id')->unique();
            $table->string('nombre');
            $table->string('url');
            $table->text('descripcion')->nullable();
            $table->unsignedInteger('estrellas')->default(0);
            $table->string('lenguaje_principal')->nullable();
            $table->string('homepage')->nullable()->after('url');
            $table->string('preview_image')->nullable()->after('homepage');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repositorios');
    }
};
