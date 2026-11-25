
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('colaboracions', function (Blueprint $table) {
            $table->id();

            // Solicitud a la que pertenece la colaboración
            $table->foreignId('solicitud_id')
                ->constrained('solicitudes')
                ->cascadeOnDelete();

            // Estudiante que ofrece ayuda
            $table->foreignId('colaborador_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Estado del ofrecimiento y de la colaboración
            $table->string('estado')->default('pendiente');

            // Mensaje inicial del colaborador
            $table->text('mensaje')->nullable();

            // Fechas del proceso
            $table->timestamp('aceptada_en')->nullable();
            $table->timestamp('completada_en')->nullable();
            $table->timestamp('confirmada_en')->nullable();

            $table->timestamps();

            // Un estudiante solo puede ofrecer ayuda
            // una vez por solicitud
            $table->unique(
                ['solicitud_id', 'colaborador_id'],
                'colaboracion_solicitud_usuario_unique'
            );

            $table->index(['solicitud_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('colaboracions');
    }
};
