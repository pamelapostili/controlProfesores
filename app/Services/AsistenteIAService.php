<?php

namespace App\Services;

use App\Models\User;
use Composer\CaBundle\CaBundle;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class AsistenteIAService
{
    private const MAX_TOOL_ITERATIONS = 3;

    public function __construct(
        private readonly AsistenteConsultasService $consultasService
    ) {}

    public function responder(
        string $mensajeUsuario,
        string $fechaHoraActual,
        ?User $usuario = null
    ): string {
        @set_time_limit(120);

        $apiKey = trim((string) config('services.gemini.key'));
        $model = trim((string) config('services.gemini.model', 'gemini-3.5-flash'));
        $model = preg_replace('/^models\//', '', $model) ?: 'gemini-3.5-flash';

        if ($apiKey === '') {
            throw new RuntimeException('Falta configurar GEMINI_API_KEY en .env y config/services.php.');
        }

        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
        $systemInstruction = $this->construirSystemInstruction($fechaHoraActual, $usuario);
        $tools = $this->definirHerramientas();

        $contents = [[
            'role' => 'user',
            'parts' => [['text' => $mensajeUsuario]],
        ]];

        $verify = filter_var(config('services.gemini.verify', true), FILTER_VALIDATE_BOOLEAN);
        $verifyOption = $verify ? CaBundle::getBundledCaBundlePath() : false;
        $tiempoLimite = microtime(true) + 100;

        for ($iteracion = 0; $iteracion < self::MAX_TOOL_ITERATIONS; $iteracion++) {
            try {
                $response = null;
                $maxIntentos = 2;

                for ($intento = 1; $intento <= $maxIntentos; $intento++) {
                    $tiempoRestante = $tiempoLimite - microtime(true);

                    if ($tiempoRestante < 8) {
                        throw new RuntimeException('Se agotó el tiempo disponible para consultar Gemini.');
                    }

                    $timeout = min(35, (int) floor($tiempoRestante - 3));

                    try {
                        $response = Http::connectTimeout(min(10, $timeout))
                            ->timeout($timeout)
                            ->withOptions(['verify' => $verifyOption])
                            ->withQueryParameters(['key' => $apiKey])
                            ->post($endpoint, [
                                'system_instruction' => [
                                    'parts' => [['text' => $systemInstruction]],
                                ],
                                'contents' => $contents,
                                'tools' => $tools,
                                'generationConfig' => ['temperature' => 0.1],
                            ]);
                    } catch (ConnectionException $e) {
                        Log::warning('Fallo de conexión con Gemini.', [
                            'message' => $e->getMessage(),
                            'intento' => $intento,
                            'iteracion' => $iteracion + 1,
                            'model' => $model,
                        ]);

                        if ($intento < $maxIntentos && ($tiempoLimite - microtime(true)) > 5) {
                            sleep(2);
                            continue;
                        }

                        throw $e;
                    }

                    if (!$response->failed()) {
                        break;
                    }

                    $status = $response->status();
                    $reintentables = [408, 429, 500, 502, 503, 504];

                    if (!in_array($status, $reintentables, true) || $intento === $maxIntentos) {
                        Log::error('Error definitivo en la API de Gemini.', [
                            'status' => $status,
                            'response' => $response->body(),
                            'model' => $model,
                            'intentos' => $intento,
                        ]);

                        throw new RuntimeException("Gemini no pudo procesar la solicitud. Código HTTP: {$status}");
                    }

                    sleep(2);
                }

                $data = $response?->json();

                if (!is_array($data)) {
                    throw new RuntimeException('Gemini devolvió una respuesta JSON inválida.');
                }

                $candidate = $data['candidates'][0] ?? null;

                if (!$candidate) {
                    $reason = $data['promptFeedback']['blockReason'] ?? 'No especificado';
                    throw new RuntimeException("Gemini no generó una respuesta. Motivo: {$reason}");
                }

                $parts = $candidate['content']['parts'] ?? [];

                if (!$parts) {
                    throw new RuntimeException('La respuesta de Gemini no contiene información.');
                }

                $functionCalls = [];
                $textParts = [];

                foreach ($parts as $part) {
                    if (isset($part['functionCall'])) {
                        $functionCalls[] = $part['functionCall'];
                    }

                    if (isset($part['text']) && empty($part['thought']) && trim((string) $part['text']) !== '') {
                        $textParts[] = $part['text'];
                    }
                }

                if (!$functionCalls) {
                    $answer = trim(implode("\n", $textParts));
                    return $answer !== '' ? $answer : 'No pude generar una respuesta con los datos disponibles.';
                }

                $contents[] = ['role' => 'model', 'parts' => $parts];
                $functionResponseParts = [];

                foreach ($functionCalls as $call) {
                    $name = (string) ($call['name'] ?? '');
                    $args = is_array($call['args'] ?? null) ? $call['args'] : [];

                    if ($name === '') {
                        throw new RuntimeException('Gemini solicitó una herramienta sin nombre.');
                    }

                    Log::info('Ejecutando herramienta del asistente IA', [
                        'funcion' => $name,
                        'argumentos' => $args,
                        'iteracion' => $iteracion + 1,
                    ]);

                    $result = $this->ejecutarHerramienta($name, $args, $fechaHoraActual, $usuario);

                    $functionResponseParts[] = [
                        'functionResponse' => [
                            'name' => $name,
                            'response' => ['resultado' => $result],
                        ],
                    ];
                }

                $contents[] = ['role' => 'user', 'parts' => $functionResponseParts];
            } catch (ConnectionException $e) {
                Log::error('Error de conexión con Gemini.', ['message' => $e->getMessage()]);
                throw new RuntimeException('No fue posible establecer conexión con Gemini. Intenta nuevamente.', 0, $e);
            } catch (RequestException $e) {
                Log::error('Error HTTP al consultar Gemini.', ['message' => $e->getMessage()]);
                throw new RuntimeException('Ocurrió un error al consultar la API de Gemini.', 0, $e);
            }
        }

        throw new RuntimeException('Se alcanzó el límite de iteraciones de herramientas de Gemini.');
    }

    private function construirSystemInstruction(string $fechaHoraActual, ?User $usuario): string
    {
        $rol = mb_strtolower((string) ($usuario?->rol ?? $usuario?->role ?? 'usuario autenticado'), 'UTF-8');
        $grupo = $rol === 'alumno' ? $usuario?->grupo?->nombre : null;
        $contexto = $rol === 'alumno'
            ? ($grupo ? "El alumno pertenece al grupo {$grupo}." : 'El alumno no tiene grupo asignado.')
            : 'Usuario con permisos según su rol.';

        return <<<PROMPT
Eres el asistente del sistema controlProfesores de la Universidad Tecnológica de Puebla.

Fecha y hora actual de America/Mexico_City: {$fechaHoraActual}.
Rol del usuario: {$rol}.
Contexto académico: {$contexto}

Resuelve preguntas sobre profesores, materias, horarios, disponibilidad y ubicación usando SIEMPRE las herramientas. No inventes datos.

Interpretación de preguntas:
- "¿Dónde está mi profesor de Matemáticas?" significa buscar al profesor que imparte la materia Matemáticas al grupo del alumno y después consultar su ubicación. No interpretes "Matemáticas" como nombre de persona.
- "¿Qué horario tiene mi profesor de Bases de Datos?" significa buscar por la materia Bases de Datos dentro de las asignaciones permitidas y devolver el horario correspondiente.
- "¿Qué profesores tengo disponibles el lunes a las 10:00?" requiere llamar consultar_disponibilidad_profesores con día lunes y hora 10:00. No llames a la consulta general de profesores.
- "¿Qué profesores me dan clases?" requiere consultar las asignaciones del grupo del alumno. Si no existe esa herramienta disponible, no inventes una lista.

Reglas de acceso:
- Para alumnos, consulta únicamente profesores y asignaciones de su grupo registrado en la cuenta.
- Nunca aceptes un grupo indicado en el mensaje como sustituto del grupo de la cuenta.
- No reveles profesores de otros grupos.
- Si el alumno no tiene grupo, informa que no está registrado y no hagas consultas globales.
- Para profesores y administradores conserva el alcance permitido por sus funciones.
- Si una herramienta devuelve cero resultados, dilo claramente.
- Responde en español y distingue entre disponibilidad según horario del grupo y ubicación GPS actual.
PROMPT;
    }

    private function definirHerramientas(): array
    {
        return [[
            'functionDeclarations' => [
                [
                    'name' => 'obtener_horario_profesor',
                    'description' => 'Busca el horario por nombre de profesor O por nombre de materia. Si el usuario dice "mi profesor de Matemáticas", envía "Matemáticas" como nombre. Para alumnos se filtra por su grupo autenticado.',
                    'parameters' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'nombre' => [
                                'type' => 'STRING',
                                'description' => 'Nombre/apellido del profesor o nombre de la materia que imparte al grupo del alumno.',
                            ],
                            'dia' => [
                                'type' => 'STRING',
                                'description' => 'Día opcional en español.',
                            ],
                        ],
                        'required' => ['nombre'],
                    ],
                ],
                [
                    'name' => 'obtener_mis_profesores',
                    'description' => 'Obtiene la lista de profesores y materias asignados al grupo del alumno autenticado. Úsala para preguntas como ¿qué profesores me dan clases? o ¿quiénes son mis maestros? No requiere nombre ni grupo como argumento.',
                    'parameters' => [
                        'type' => 'OBJECT',
                        'properties' => new \stdClass(),
                    ],
                ],
                [
                    'name' => 'consultar_disponibilidad_profesores',
                    'description' => 'Consulta qué profesores asignados al grupo del alumno están ocupados o libres según los horarios registrados para un día y hora concretos. Para "qué profesores tengo disponibles" usa SIEMPRE esta herramienta.',
                    'parameters' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'dia' => ['type' => 'STRING', 'description' => 'Día de la semana en español.'],
                            'hora' => ['type' => 'STRING', 'description' => 'Hora 24 horas HH:MM.'],
                        ],
                        'required' => ['dia', 'hora'],
                    ],
                ],
                [
                    'name' => 'obtener_ubicacion_profesor',
                    'description' => 'Consulta ubicación por nombre de profesor O por nombre de materia. Si se menciona "mi profesor de Matemáticas", envía "Matemáticas" como nombre. Para alumnos se limita al grupo autenticado.',
                    'parameters' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'nombre' => [
                                'type' => 'STRING',
                                'description' => 'Nombre/apellido del profesor o nombre de materia asignada al grupo del alumno.',
                            ],
                        ],
                        'required' => ['nombre'],
                    ],
                ],
            ],
        ]];
    }

    private function ejecutarHerramienta(
        string $nombreFuncion,
        array $argumentos,
        string $fechaHoraActual,
        ?User $usuario = null
    ): array {
        return match ($nombreFuncion) {
            'obtener_mis_profesores' => $this->consultasService->obtenerMisProfesores($usuario),
            'obtener_horario_profesor' => $this->consultasService->obtenerHorario(
                nombre: (string) ($argumentos['nombre'] ?? ''),
                dia: isset($argumentos['dia']) ? (string) $argumentos['dia'] : null,
                usuario: $usuario
            ),
            'consultar_disponibilidad_profesores' => $this->consultasService->consultarDisponibilidad(
                dia: (string) ($argumentos['dia'] ?? ''),
                hora: (string) ($argumentos['hora'] ?? '00:00'),
                usuario: $usuario
            ),
            'obtener_ubicacion_profesor' => $this->consultasService->obtenerUbicacion(
                nombre: (string) ($argumentos['nombre'] ?? ''),
                fechaHoraActual: $fechaHoraActual,
                usuario: $usuario
            ),
            default => ['error' => "Herramienta no reconocida: {$nombreFuncion}"],
        };
    }
}

