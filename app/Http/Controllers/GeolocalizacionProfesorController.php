<?php
namespace App\Http\Controllers;
use App\Models\Profesor;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class GeolocalizacionProfesorController extends Controller
{
    // Coordenadas de la Universidad Tecnológica de Puebla
    private const UTP_LATITUD = 19.058474;
    private const UTP_LONGITUD = -98.151620;

    // Radio máximo de seguimiento: 1500 metros
    private const RADIO_MAXIMO = 1500;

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
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Seguimiento de ubicación activado.',
        ]);
    }

    /**
     * Recibir y guardar la ubicación del profesor.
     */
    public function actualizar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'latitud' => 'required|numeric|between:-90,90',
            'longitud' => 'required|numeric|between:-180,180',
            'precision' => 'required|numeric|min:0|max:10000',
        ]);

        $profesor = $this->obtenerProfesor($request);

        if (!$profesor->seguimiento_activo) {
            return response()->json([
                'success' => false,
                'message' => 'El seguimiento no está activo.',
            ], 403);
        }

        $latitud = (float) $datos['latitud'];
        $longitud = (float) $datos['longitud'];

        $distancia = $this->calcularDistancia(
            self::UTP_LATITUD,
            self::UTP_LONGITUD,
            $latitud,
            $longitud
        );

        // No guardar las coordenadas si está fuera del radio.
        if ($distancia > self::RADIO_MAXIMO) {

            $profesor->update([
                'estatus_geografico' => 'fuera_zona',
                'distancia_utp' => (int) round($distancia),
            ]);

            return response()->json([
                'success' => false,
                'fuera_zona' => true,
                'message' => 'El profesor se encuentra fuera de la zona permitida.',
                'distancia' => (int) round($distancia),
            ], 422);
        }

        // Determinar el estatus según la distancia.
        if ($distancia <= 100) {
            $estatus = 'en_universidad';
        } elseif ($distancia <= 500) {
            $estatus = 'cerca';
        } else {
            $estatus = 'por_llegar';
        }

        // Guardar únicamente ubicaciones dentro del radio.
        $profesor->update([
            'latitud' => $latitud,
            'longitud' => $longitud,
            'precision_ubicacion' => $datos['precision'],
            'distancia_utp' => (int) round($distancia),
            'ubicacion_actualizada_en' => now(),
            'estatus_geografico' => $estatus,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ubicación actualizada.',
            'estatus' => $estatus,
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
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Seguimiento de ubicación detenido.',
        ]);
    }

    /**
     * Consultar el estado de ubicación del profesor.
     */
    public function estado(Request $request): JsonResponse
    {
        $profesor = $this->obtenerProfesor($request);

        return response()->json([
            'seguimiento_activo' => $profesor->seguimiento_activo,
            'estatus_geografico' => $profesor->estatus_geografico,
            'distancia_utp' => $profesor->distancia_utp,
            'ubicacion_actualizada_en' => $profesor->ubicacion_actualizada_en,
            'latitud' => $profesor->latitud,
            'longitud' => $profesor->longitud,
        ]);
    }

    /**
     * Calcular distancia entre dos coordenadas usando Haversine.
     * El resultado se expresa en metros.
     */
    private function calcularDistancia(
        float $lat1,
        float $lon1,
        float $lat2,
        float $lon2
    ): float {

        $radioTierra = 6371000;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1))
            * cos(deg2rad($lat2))
            * sin($dLon / 2)
            * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $radioTierra * $c;
    }
}
