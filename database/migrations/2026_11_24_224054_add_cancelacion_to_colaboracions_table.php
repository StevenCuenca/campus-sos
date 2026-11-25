<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('colaboracions', function (Blueprint $table) {
            $table->timestamp('cancelada_en')->nullable();
            $table->text('motivo_cancelacion')->nullable();
            $table->string('cancelada_por', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('colaboracions', function (Blueprint $table) {
            $table->dropColumn([
                'cancelada_en',
                'motivo_cancelacion',
                'cancelada_por',
            ]);
        });
    }
};
