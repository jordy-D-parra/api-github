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
        Schema::create('lenguajes_repositorio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repositorio_id')->constrained('repositorios')->onDelete('cascade');
            $table->string('nombre');
            $table->decimal('porcentaje', 5 , 2 );
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lenguajes_repositorio');
    }
};
