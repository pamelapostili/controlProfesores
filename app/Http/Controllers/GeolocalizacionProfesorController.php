<?php
namespace App\Http\Controllers;
use App\Models\Profesor;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class GeolocalizacionProfesorController extends Controller
{
    /**
     * Obtener el profesor autenticado.
     */
    private function obtenerProfesor(Request $request): Profesor
    {
        return Profesor::where(
            'email',
            $request->user()->email
        )->firstOrFail();
    }

    /**
     * Activar seguimiento GPS.
     */
    public function activar(Request $request): JsonResponse
    {
        $profesor = $this->obtenerProfesor($request);

        $profesor->update([
            'seguimiento_activo' => true,

            // Eliminar información anterior para esperar una ubicación nueva.
            'latitud' => null,
            'longitud' => null,
            'precision_ubicacion' => null,
            'distancia_utp' => null,
            'ubicacion_actualizada_en' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Seguimiento GPS Activado. Esperando Ubicación.',
            'seguimiento_activo' => true,
            'estatus_geografico' => 'ubicacion_no_disponible',
            'estatus_automatico' => 'Ubicación No Disponible',
            'estatus_automatico_codigo' => 'ubicacion_no_disponible',
        ]);
    }

    /**
     * Recibir y procesar la ubicación GPS.
     */
    public function actualizar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'latitud' => [
                'required',
                'numeric',
                'between:-90,90',
            ],

            'longitud' => [
                'required',
                'numeric',
                'between:-180,180',
            ],

            'precision' => [
                'required',
                'numeric',
                'min:0',
                'max:10000',
            ],
        ]);

        $profesor = $this->obtenerProfesor($request);

        if (!$profesor->seguimiento_activo) {
            return response()->json([
                'success' => false,
                'message' => 'El seguimiento GPS no está activado.',
            ], 403);
        }

        $latitud = (float) $datos['latitud'];
        $longitud = (float) $datos['longitud'];
        $precision = (float) $datos['precision'];

        // El modelo calcula la distancia utilizando Haversine.
        $distancia = $profesor->calcularDistanciaUtp(
            $latitud,
            $longitud
        );

        if ($distancia === null) {
            return response()->json([
                'success' => false,
                'message' => 'Error GPS',
            ], 422);
        }

        // ==========================================
        // 1. FUERA DEL RADIO DE LA UTP
        // ==========================================

        if ($distancia > Profesor::RADIO_UTP) {

            $profesor->update([
                // No guardar coordenadas exactas fuera del radio.
                'latitud' => null,
                'longitud' => null,
                'precision_ubicacion' => null,

                // Guardar únicamente la distancia.
                'distancia_utp' => (int) round($distancia),

                // Registrar que se recibió una ubicación reciente.
                'ubicacion_actualizada_en' => now(),

                'seguimiento_activo' => true,
            ]);

            // Refrescar información del modelo.
            $profesor->refresh();

            return response()->json([
                'success' => true,
                'fuera_zona' => true,
                'message' => 'Fuera de Rango',
                'seguimiento_activo' => true,
                'estatus_geografico' => $profesor->estatus_geografico,
                'estatus_automatico' => $profesor->estatus_automatico,
                'estatus_automatico_codigo' => $profesor->estatus_automatico_codigo,
                'distancia' => (int) round($distancia),
            ]);
        }

        // ==========================================
        // 2. DENTRO DEL RADIO DE LA UTP
        // ==========================================

        $profesor->update([
            'latitud' => $latitud,
            'longitud' => $longitud,
            'precision_ubicacion' => $precision,
            'distancia_utp' => (int) round($distancia),
            'ubicacion_actualizada_en' => now(),
            'seguimiento_activo' => true,
        ]);

        $profesor->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Ubicación Actualizada',
            'seguimiento_activo' => true,
            'estatus_geografico' => $profesor->estatus_geografico,
            'estatus_automatico' => $profesor->estatus_automatico,
            'estatus_automatico_codigo' => $profesor->estatus_automatico_codigo,
            'distancia' => (int) round($distancia),
        ]);
    }

    /**
     * Detener seguimiento GPS.
     */
    public function detener(Request $request): JsonResponse
    {
        $profesor = $this->obtenerProfesor($request);

        $profesor->update([
            'seguimiento_activo' => false,

            // Eliminar las coordenadas y la distancia anteriores.
            'latitud' => null,
            'longitud' => null,
            'precision_ubicacion' => null,
            'distancia_utp' => null,
            'ubicacion_actualizada_en' => null,
        ]);

        $profesor->refresh();

        return response()->json([
            'success' => true,
            'message' => 'GPS Detenido.',
            'seguimiento_activo' => false,
            'estatus_geografico' => $profesor->estatus_geografico,
            'estatus_automatico' => $profesor->estatus_automatico,
            'estatus_automatico_codigo' => $profesor->estatus_automatico_codigo,
        ]);
    }

    /**
     * Consultar el estado actual del seguimiento.
     */
    public function estado(Request $request): JsonResponse
    {
        $profesor = $this->obtenerProfesor($request);

        return response()->json([
            'seguimiento_activo' => $profesor->seguimiento_activo,

            'estatus_geografico' => $profesor->estatus_geografico,
            'estatus_geografico_label' => $profesor->estatus_geografico_label,

            'estatus_automatico' => $profesor->estatus_automatico,
            'estatus_automatico_codigo' => $profesor->estatus_automatico_codigo,

            'distancia_utp' => $profesor->distancia_utp,

            'ubicacion_actualizada_en' => $profesor->ubicacion_actualizada_en,

            'latitud' => $profesor->latitud,
            'longitud' => $profesor->longitud,
        ]);
    }
}
