<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mensajes_colaboracion', function (Blueprint $table) {
            $table->id();

            $table->foreignId('colaboracion_id')
                ->constrained('colaboracions')
                ->cascadeOnDelete();

            $table->foreignId('remitente_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('contenido');

            $table->timestamps();

            $table->index(['colaboracion_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mensajes_colaboracion');
    }
};
