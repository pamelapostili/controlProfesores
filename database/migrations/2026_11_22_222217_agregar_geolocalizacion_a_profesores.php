
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profesores', function (Blueprint $table) {

            // Coordenadas geográficas
            $table->decimal('latitud', 10, 7)->nullable();
            $table->decimal('longitud', 10, 7)->nullable();

            // Precisión reportada por el navegador, en metros
            $table->decimal('precision_ubicacion', 8, 2)->nullable();

            // Fecha de la última ubicación recibida
            $table->timestamp('ubicacion_actualizada_en')->nullable();

            // Indica si el profesor autorizó y activó el seguimiento
            $table->boolean('seguimiento_activo')->default(false);

            // Estado calculado por distancia a la universidad
            $table->string('estatus_geografico')
                ->default('sin_ubicacion');

            // Distancia calculada desde la UTP, en metros
            $table->unsignedInteger('distancia_utp')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('profesores', function (Blueprint $table) {
            $table->dropColumn([
                'latitud',
                'longitud',
                'precision_ubicacion',
                'ubicacion_actualizada_en',
                'seguimiento_activo',
                'estatus_geografico',
                'distancia_utp',
            ]);
        });
    }
};
