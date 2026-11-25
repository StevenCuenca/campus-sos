<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('valoraciones_colaboracion', function (Blueprint $table) {
            $table->id();

            $table->foreignId('colaboracion_id')
                ->unique()
                ->constrained('colaboracions')
                ->cascadeOnDelete();

            $table->unsignedTinyInteger('puntuacion');

            $table->text('comentario')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('valoraciones_colaboracion');
    }
};
