<?php

namespace App\Http\Controllers;

use App\Http\Requests\AsistenteRequest;
use App\Services\AsistenteIAService;
use App\Services\AsistenteConsultasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class AsistenteController extends Controller
{
    
    public function __construct(
        private readonly AsistenteIAService $asistenteIA,
        private readonly AsistenteConsultasService $consultas
    ) {}

    public function preguntar(AsistenteRequest $request): JsonResponse
    {
        set_time_limit(120);

        $mensaje = trim($request->validated()['mensaje']);
        $ahora = now('America/Mexico_City')->toDateTimeString();

        // Obtener al usuario autenticado una sola vez.
        $usuario = $request->user();

        try {
            // Primero intentar utilizar Gemini.
            $respuesta = $this->asistenteIA->responder(
                mensajeUsuario: $mensaje,
                fechaHoraActual: $ahora,
                usuario: $usuario
            );

            return response()->json([
                'ok' => true,
                'respuesta' => $respuesta,
                'modo' => 'gemini',
            ]);

        } catch (Throwable $e) {

            Log::warning('Gemini no pudo responder. Activando respaldo local.', [
                'message' => $e->getMessage(),
                'tipo' => get_class($e),
            ]);

            try {
                // El respaldo también recibe al usuario autenticado.
                $respuestaAlternativa = $this->consultas->responderSinIA(
                    $mensaje,
                    $ahora,
                    $usuario
                );

                if ($respuestaAlternativa !== null) {
                    return response()->json([
                        'ok' => true,
                        'respuesta' => $respuestaAlternativa,
                        'modo' => 'respaldo_local',
                    ]);
                }

            } catch (Throwable $errorRespaldo) {

                Log::error('También falló el respaldo local del asistente.', [
                    'message' => $errorRespaldo->getMessage(),
                    'tipo' => get_class($errorRespaldo),
                ]);
            }

            return response()->json([
                'ok' => false,
                'respuesta' => 'En este momento no pude procesar esa consulta. Puedes intentar preguntar por el horario, ubicación o disponibilidad de un profesor.',
            ], 500);
        }
    }
}