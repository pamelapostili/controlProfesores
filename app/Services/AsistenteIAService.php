<?php

namespace App\Services;

use Composer\CaBundle\CaBundle;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Illuminate\Support\Facades\Log;

class AsistenteIAService
{
    private const MAX_TOOL_ITERATIONS = 3;

    public function __construct(
        private readonly AsistenteConsultasService $consultasService
    ) {}

    /**
     * Procesa la pregunta del usuario aplicando Function Calling sobre AsistenteConsultasService.
     *
     * @throws RequestException|RuntimeException
     */
    
    public function responder(
        string $mensajeUsuario,
        string $fechaHoraActual,
        mixed $usuario = null
    ): string {

        // Intentar ampliar el tiempo de ejecución sin modificar php.ini.
        @set_time_limit(120);

        $apiKey = trim((string) config('services.gemini.key'));

        $model = trim((string) config(
            'services.gemini.model',
            'gemini-3.5-flash'
        ));

        $model = preg_replace('/^models\//', '', $model)
            ?: 'gemini-3.5-flash';

        if ($apiKey === '') {
            throw new RuntimeException(
                'Falta configurar GEMINI_API_KEY en .env y config/services.php.'
            );
        }

        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $systemInstruction = $this->construirSystemInstruction(
            $fechaHoraActual,
            $usuario
        );

        $tools = $this->definirHerramientas();

        $contents = [
            [
                'role' => 'user',
                'parts' => [
                    ['text' => $mensajeUsuario],
                ],
            ],
        ];

        // Configuración de certificados SSL.
        $verify = filter_var(
            config('services.gemini.verify', true),
            FILTER_VALIDATE_BOOLEAN
        );

        $verifyOption = $verify
            ? CaBundle::getBundledCaBundlePath()
            : false;


        // Presupuesto máximo para todas las solicitudes a Gemini.
         $tiempoLimite = microtime(true) + 100;
        // Control de iteraciones de Function Calling.
        for (
            $iteracion = 0;
            $iteracion < self::MAX_TOOL_ITERATIONS;
            $iteracion++
        ) {

            try {

                // Solicitud a Gemini.

                // Solicitud a Gemini con reintentos HTTP y de conexión.
                $maxIntentos = 2;
                $response = null;

                for ($intento = 1; $intento <= $maxIntentos; $intento++) {

                    // Calcular el tiempo disponible para toda la operación.
                    $tiempoRestante = $tiempoLimite - microtime(true);

                    if ($tiempoRestante < 8) {
                        throw new RuntimeException(
                            'Se agotó el tiempo disponible para consultar Gemini.'
                        );
                    }

                    // No permitir que una solicitud consuma todo el tiempo restante.
                    $timeout = min(35, (int) floor($tiempoRestante - 3));

                    try {

                        $response = Http::connectTimeout(min(10, $timeout))
                            ->timeout($timeout)
                            ->withOptions([
                                'verify' => $verifyOption,
                            ])
                            ->withQueryParameters([
                                'key' => $apiKey,
                            ])
                            ->post($endpoint, [
                                'system_instruction' => [
                                    'parts' => [
                                        ['text' => $systemInstruction],
                                    ],
                                ],
                                'contents' => $contents,
                                'tools' => $tools,
                                'generationConfig' => [
                                    'temperature' => 0.2,
                                ],
                            ]);

                    } catch (\Illuminate\Http\Client\ConnectionException $e) {

                        Log::warning('Fallo de conexión con Gemini.', [
                            'message' => $e->getMessage(),
                            'intento' => $intento,
                            'iteracion' => $iteracion + 1,
                            'model' => $model,
                        ]);

                        // Si todavía queda otro intento, esperar y volver a probar.
                        if ($intento < $maxIntentos) {

                            $tiempoRestante = $tiempoLimite - microtime(true);

                            if ($tiempoRestante > 3) {
                                sleep(2);
                                continue;
                            }
                        }

                        // Si ya no hay intentos, dejar que lo maneje el catch exterior.
                        throw $e;
                    }

                    // Si Gemini respondió correctamente, continuar.
                    if (!$response->failed()) {
                        break;
                    }

                    $status = $response->status();

                    // Códigos HTTP que pueden representar fallos temporales.
                    $erroresReintentables = [
                        408, 429, 500, 502, 503, 504,
                    ];

                    // No reintentar errores permanentes o si ya se agotaron los intentos.
                    if (
                        !in_array($status, $erroresReintentables, true) ||
                        $intento === $maxIntentos
                    ) {
                        Log::error('Error definitivo en la API de Gemini', [
                            'status' => $status,
                            'response' => $response->body(),
                            'model' => $model,
                            'intentos' => $intento,
                        ]);

                        throw new RuntimeException(
                            'Gemini no pudo procesar la solicitud. Código HTTP: ' . $status
                        );
                    }

                    Log::warning('Gemini no disponible. Reintentando solicitud.', [
                        'status' => $status,
                        'intento' => $intento,
                        'espera_segundos' => 2,
                        'model' => $model,
                    ]);

                    sleep(2);
                }

              

                // Obtener los datos de la respuesta.
                $data = $response->json();

                if (!is_array($data)) {
                    throw new RuntimeException(
                        'Gemini devolvió una respuesta JSON inválida.'
                    );
                }

                // Obtener respuesta del modelo.
                $candidate = $data['candidates'][0] ?? null;

                if (!$candidate) {
                    $blockReason = $data['promptFeedback']['blockReason']
                        ?? 'No especificado';

                    throw new RuntimeException(
                        'Gemini no generó una respuesta. Motivo: ' .
                        $blockReason
                    );
                }

                $parts = $candidate['content']['parts'] ?? [];

                if (empty($parts)) {
                    throw new RuntimeException(
                        'La respuesta de Gemini no contiene información.'
                    );
                }

                $functionCalls = [];
                $textParts = [];

                // Separar texto y llamadas a herramientas.
                foreach ($parts as $part) {

                    if (isset($part['functionCall'])) {
                        $functionCalls[] = $part['functionCall'];
                    }

                    if (
                        isset($part['text']) &&
                        empty($part['thought']) &&
                        trim((string) $part['text']) !== ''
                    ) {
                        $textParts[] = $part['text'];
                    }
                }

                // Si Gemini no solicita herramientas,
                // devolver directamente su respuesta.
                if (empty($functionCalls)) {

                    $respuesta = trim(implode("\n", $textParts));

                    return $respuesta !== ''
                        ? $respuesta
                        : 'No pude generar una respuesta con los datos disponibles.';
                }

                // Guardar el turno completo del modelo.
                $contents[] = [
                    'role' => 'model',
                    'parts' => $parts,
                ];

                $functionResponseParts = [];

                // Ejecutar herramientas solicitadas por Gemini.
                foreach ($functionCalls as $call) {

                    $nombreFuncion = (string) ($call['name'] ?? '');

                    $argumentos = is_array($call['args'] ?? null)
                        ? $call['args']
                        : [];

                    if ($nombreFuncion === '') {
                        throw new RuntimeException(
                            'Gemini solicitó una herramienta sin nombre.'
                        );
                    }

                    \Illuminate\Support\Facades\Log::info(
                        'Ejecutando herramienta del asistente IA',
                        [
                            'funcion' => $nombreFuncion,
                            'argumentos' => $argumentos,
                            'iteracion' => $iteracion + 1,
                        ]
                    );

                    // Consultar los datos reales de Laravel.
                    $resultadoHerramienta = $this->ejecutarHerramienta(
                        $nombreFuncion,
                        $argumentos,
                        $fechaHoraActual
                    );

                    $functionResponseParts[] = [
                        'functionResponse' => [
                            'name' => $nombreFuncion,
                            'response' => [
                                'resultado' => $resultadoHerramienta,
                            ],
                        ],
                    ];
                }

                // Enviar resultados de las herramientas a Gemini.
                $contents[] = [
                    'role' => 'user',
                    'parts' => $functionResponseParts,
                ];

            } catch (\Illuminate\Http\Client\ConnectionException $e) {

                \Illuminate\Support\Facades\Log::error(
                    'Error de conexión con Gemini',
                    [
                        'message' => $e->getMessage(),
                        'iteracion' => $iteracion + 1,
                    ]
                );

                throw new RuntimeException(
                    'No fue posible establecer conexión con Gemini. Intenta nuevamente.',
                    0,
                    $e
                );

            } catch (\Illuminate\Http\Client\RequestException $e) {

                \Illuminate\Support\Facades\Log::error(
                    'Error HTTP al consultar Gemini',
                    [
                        'message' => $e->getMessage(),
                    ]
                );

                throw new RuntimeException(
                    'Ocurrió un error al consultar la API de Gemini.',
                    0,
                    $e
                );
            }
        }

        throw new RuntimeException(
            'Se alcanzó el límite de iteraciones de herramientas de Gemini.'
        );
    }

    private function construirSystemInstruction(string $fechaHoraActual, mixed $usuario): string
    {
        $rolUsuario = is_object($usuario)
            ? ($usuario->role ?? ($usuario->rol ?? 'usuario autenticado'))
            : 'usuario autenticado';

        return <<<PROMPT
Eres el asistente inteligente del sistema "controlProfesores" de la Universidad Tecnológica de Puebla (UTP).
Fecha y hora actual del servidor (America/Mexico_City): {$fechaHoraActual}.
Usuario autenticado: {$rolUsuario}.

Tu objetivo es responder preguntas sobre:
1. Horarios de profesores (días, horas, materias, grupos, edificios, aulas y asignaciones).
2. Disponibilidad de profesores (quiénes están libres u ocupados en un día y hora determinados).
3. Ubicación de profesores (clase actual, oficina, estatus laboral, estatus en la UTP y geolocalización).

Reglas estrictas:
- Usa SIEMPRE las herramientas disponibles para consultar datos reales de la base de datos. Nunca inventes horarios, aulas, ubicaciones ni nombres.
- Si una consulta requiere la fecha/hora actual (como "ahorita", "hoy" o "en este momento"), apóyate en la fecha y hora del servidor indicada arriba.
- Si el resultado de una herramienta indica que no hay registros o no se encontró al profesor, dilo con claridad y brevedad.
- Responde siempre en español claro, directo y bien organizado.
PROMPT;
    }

    private function definirHerramientas(): array
    {
        return [
            [
                'functionDeclarations' => [
                    [
                        'name' => 'obtener_horario_profesor',
                        'description' => 'Obtiene el horario de clases, asignaciones, oficina y horas de entrada/salida de un profesor, opcionalmente filtrado por día de la semana.',
                        'parameters' => [
                            'type' => 'OBJECT',
                            'properties' => [
                                'nombre' => [
                                    'type' => 'STRING',
                                    'description' => 'Nombre o apellido del profesor a buscar.',
                                ],
                                'dia' => [
                                    'type' => 'STRING',
                                    'description' => 'Día de la semana opcional en español (Lunes, Martes, Miércoles, Jueves, Viernes, Sábado, Domingo).',
                                ],
                            ],
                            'required' => ['nombre'],
                        ],
                    ],
                    [
                        'name' => 'consultar_disponibilidad_profesores',
                        'description' => 'Consulta qué profesores están libres y cuáles están ocupados en un día de la semana y una hora específica.',
                        'parameters' => [
                            'type' => 'OBJECT',
                            'properties' => [
                                'dia' => [
                                    'type' => 'STRING',
                                    'description' => 'Día de la semana en español (Lunes, Martes, Miércoles, Jueves, Viernes, Sábado, Domingo).',
                                ],
                                'hora' => [
                                    'type' => 'STRING',
                                    'description' => 'Hora a consultar en formato 24h HH:MM (por ejemplo, "10:00" o "14:30").',
                                ],
                            ],
                            'required' => ['dia', 'hora'],
                        ],
                    ],
                    [
                        'name' => 'obtener_ubicacion_profesor',
                        'description' => 'Consulta la ubicación actual de un profesor: clase en curso (edificio/aula), oficina, estatus y datos de geolocalización respecto a la UTP.',
                        'parameters' => [
                            'type' => 'OBJECT',
                            'properties' => [
                                'nombre' => [
                                    'type' => 'STRING',
                                    'description' => 'Nombre o apellido del profesor a consultar.',
                                ],
                            ],
                            'required' => ['nombre'],
                        ],
                    ],
                ],
            ],
        ];
    }

    private function ejecutarHerramienta(string $nombreFuncion, array $argumentos, string $fechaHoraActual): array
    {
        return match ($nombreFuncion) {
            'obtener_horario_profesor' => $this->consultasService->obtenerHorario(
                nombre: (string) ($argumentos['nombre'] ?? ''),
                dia: isset($argumentos['dia']) ? (string) $argumentos['dia'] : null
            ),
            'consultar_disponibilidad_profesores' => $this->consultasService->consultarDisponibilidad(
                dia: (string) ($argumentos['dia'] ?? ''),
                hora: (string) ($argumentos['hora'] ?? '00:00')
            ),
            'obtener_ubicacion_profesor' => $this->consultasService->obtenerUbicacion(
                nombre: (string) ($argumentos['nombre'] ?? ''),
                fechaHoraActual: $fechaHoraActual
            ),
            default => [
                'error' => "Herramienta no reconocida: {$nombreFuncion}",
            ],
        };
    }
}