<?php

namespace App\Services;

use App\Models\HorarioProfesor;
use App\Models\Profesor;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AsistenteConsultasService
{
    /**
     * Busca profesores por coincidencia parcial de nombre.
     */
    private function buscarProfesores(string $nombre): Collection
    {
        $termino = trim($nombre);

        return Profesor::query()
            ->where('nombre', 'LIKE', '%' . $termino . '%')
            ->with(['horarios', 'asignaciones.grupo', 'asignaciones.materia'])
            ->get();
    }

    /**
     * Normaliza el nombre del día (ej. "lunes", "Lunes", "miércoles") a formato consistente.
     */
    private function normalizarDia(?string $dia): ?string
    {
        if (!$dia) {
            return null;
        }

        $mapa = [
            'lunes' => 'Lunes',
            'martes' => 'Martes',
            'miercoles' => 'Miércoles',
            'miércoles' => 'Miércoles',
            'jueves' => 'Jueves',
            'viernes' => 'Viernes',
            'sabado' => 'Sábado',
            'sábado' => 'Sábado',
            'domingo' => 'Domingo',
        ];

        $clave = mb_strtolower(trim($dia), 'UTF-8');

        return $mapa[$clave] ?? mb_convert_case(trim($dia), MB_CASE_TITLE, 'UTF-8');
    }

    /**
     * 1. Consultar el horario de un profesor (opcionalmente filtrado por día).
     */
    public function obtenerHorario(string $nombre, ?string $dia = null): array
    {
        $profesores = $this->buscarProfesores($nombre);

        if ($profesores->isEmpty()) {
            return [
                'encontrado' => false,
                'mensaje' => "No se encontró ningún profesor que coincida con '{$nombre}'.",
                'resultados' => [],
            ];
        }

        $diaNormalizado = $this->normalizarDia($dia);
        $resultados = [];

        foreach ($profesores as $profesor) {
            $horariosQuery = $profesor->horarios()
                ->orderBy('hora_inicio');

            if ($diaNormalizado) {
                $horariosQuery->whereRaw('LOWER(dia) = ?', [mb_strtolower($diaNormalizado, 'UTF-8')]);
            }

            $bloques = $horariosQuery->get()->map(function (HorarioProfesor $h) {
                return [
                    'dia' => $h->dia,
                    'hora_inicio' => substr((string) $h->hora_inicio, 0, 5),
                    'hora_fin' => substr((string) $h->hora_fin, 0, 5),
                    'materia' => $h->materia,
                    'grupo' => $h->grupo,
                    'edificio' => $h->edificio,
                    'aula' => $h->aula,
                    'tipo' => $h->tipo,
                ];
            })->values()->all();

            $asignaciones = $profesor->asignaciones->map(function ($asig) {
                return [
                    'materia' => $asig->materia->nombre ?? null,
                    'clave_materia' => $asig->materia->clave ?? null,
                    'grupo' => $asig->grupo->nombre ?? null,
                    'carrera' => $asig->grupo->carrera ?? null,
                    'turno' => $asig->grupo->turno ?? null,
                ];
            })->values()->all();

            $resultados[] = [
                'profesor_id' => $profesor->id,
                'nombre' => $profesor->nombre,
                'departamento' => $profesor->departamento,
                'oficina' => $profesor->oficina,
                'entrada' => $profesor->entrada ? $profesor->entrada->format('H:i') : null,
                'salida' => $profesor->salida ? $profesor->salida->format('H:i') : null,
                'filtro_dia' => $diaNormalizado,
                'horarios' => $bloques,
                'asignaciones' => $asignaciones,
            ];
        }

        return [
            'encontrado' => true,
            'resultados' => $resultados,
        ];
    }

    /**
     * 2. Consultar qué profesores están disponibles u ocupados en un día y hora específicos.
     */
    public function consultarDisponibilidad(string $dia, string $hora): array
    {
        $diaNormalizado = $this->normalizarDia($dia);
        $horaFormateada = Carbon::parse($hora)->format('H:i:s');
        $horaCorta = substr($horaFormateada, 0, 5);

        $profesores = Profesor::query()
            ->with(['horarios' => function ($q) use ($diaNormalizado, $horaFormateada) {
                if ($diaNormalizado) {
                    $q->whereRaw('LOWER(dia) = ?', [mb_strtolower($diaNormalizado, 'UTF-8')]);
                }
                $q->whereTime('hora_inicio', '<=', $horaFormateada)
                  ->whereTime('hora_fin', '>', $horaFormateada);
            }])
            ->orderBy('nombre')
            ->get();

        $ocupados = [];
        $libres = [];

        foreach ($profesores as $profesor) {
            $claseActiva = $profesor->horarios->first();

            if ($claseActiva) {
                $ocupados[] = [
                    'nombre' => $profesor->nombre,
                    'departamento' => $profesor->departamento,
                    'materia' => $claseActiva->materia,
                    'grupo' => $claseActiva->grupo,
                    'edificio' => $claseActiva->edificio,
                    'aula' => $claseActiva->aula,
                    'horario' => substr((string) $claseActiva->hora_inicio, 0, 5) . ' - ' . substr((string) $claseActiva->hora_fin, 0, 5),
                ];
            } else {
                $libres[] = [
                    'nombre' => $profesor->nombre,
                    'departamento' => $profesor->departamento,
                    'oficina' => $profesor->oficina,
                    'estatus' => $profesor->estatus,
                    'estatus_label' => $profesor->estatus_label,
                ];
            }
        }

        return [
            'dia' => $diaNormalizado,
            'hora' => $horaCorta,
            'total_libres' => count($libres),
            'total_ocupados' => count($ocupados),
            'libres' => $libres,
            'ocupados' => $ocupados,
        ];
    }

    /**
     * 3. Consultar la ubicación actual (clase en curso, oficina, estatus y geolocalización UTP).
     */
    public function obtenerUbicacion(string $nombre, ?string $fechaHoraActual = null): array
    {
        $profesores = $this->buscarProfesores($nombre);

        if ($profesores->isEmpty()) {
            return [
                'encontrado' => false,
                'mensaje' => "No se encontró ningún profesor que coincida con '{$nombre}'.",
                'resultados' => [],
            ];
        }

        $ahora = $fechaHoraActual
            ? Carbon::parse($fechaHoraActual, 'America/Mexico_City')
            : Carbon::now('America/Mexico_City');

        $diaActual = $this->normalizarDia($ahora->locale('es')->isoFormat('dddd'));
        $horaActual = $ahora->format('H:i:s');

        $resultados = [];

        foreach ($profesores as $profesor) {
            $claseEnCurso = $profesor->horarios()
                ->whereRaw('LOWER(dia) = ?', [mb_strtolower((string) $diaActual, 'UTF-8')])
                ->whereTime('hora_inicio', '<=', $horaActual)
                ->whereTime('hora_fin', '>', $horaActual)
                ->first();

            $resultados[] = [
                'nombre' => $profesor->nombre,
                'departamento' => $profesor->departamento,
                'oficina' => $profesor->oficina,
                'ubicacion_registrada' => $profesor->ubicacion,
                'estatus' => $profesor->estatus,
                'estatus_label' => $profesor->estatus_label,
                'estatus_detalle' => $profesor->estatus_detalle,
                'clase_en_curso' => $claseEnCurso ? [
                    'materia' => $claseEnCurso->materia,
                    'grupo' => $claseEnCurso->grupo,
                    'edificio' => $claseEnCurso->edificio,
                    'aula' => $claseEnCurso->aula,
                    'hora_inicio' => substr((string) $claseEnCurso->hora_inicio, 0, 5),
                    'hora_fin' => substr((string) $claseEnCurso->hora_fin, 0, 5),
                ] : null,
                'geolocalizacion' => [
                    'seguimiento_activo' => (bool) $profesor->seguimiento_activo,
                    'estatus_geografico' => $profesor->estatus_geografico,
                    'estatus_geografico_label' => $profesor->estatus_geografico_label,
                    'distancia_utp_metros' => $profesor->distancia_utp,
                    'precision_metros' => $profesor->precision_ubicacion,
                    'ubicacion_actualizada_en' => $profesor->ubicacion_actualizada_en
                        ? $profesor->ubicacion_actualizada_en->toDateTimeString()
                        : null,
                ],
            ];
        }

        return [
            'encontrado' => true,
            'consultado_en' => $ahora->toDateTimeString(),
            'resultados' => $resultados,
        ];
    }

    /**
 * Respuesta de respaldo cuando Gemini no está disponible.
 * Atiende consultas frecuentes directamente desde la base de datos.
 */
    public function responderSinIA(
        string $mensaje,
        string $fechaHoraActual
    ): ?string {
        $texto = mb_strtolower(trim($mensaje), 'UTF-8');

        // Normalizar acentos para facilitar la detección de intenciones.
        $normalizado = strtr($texto, [
            'á' => 'a', 'é' => 'e', 'í' => 'i',
            'ó' => 'o', 'ú' => 'u', 'ü' => 'u',
        ]);

        $dias = [
            'lunes', 'martes', 'miercoles', 'jueves',
            'viernes', 'sabado', 'domingo',
        ];

        $dia = null;

        foreach ($dias as $diaPosible) {
            if (preg_match('/\b' . $diaPosible . '\b/u', $normalizado)) {
                $dia = $diaPosible;
                break;
            }
        }

        // Reconocer "hoy" usando la fecha y hora actuales.
        if (!$dia && preg_match('/\bhoy\b/u', $normalizado)) {
            $dia = mb_strtolower(
                Carbon::parse($fechaHoraActual, 'America/Mexico_City')
                    ->locale('es')
                    ->isoFormat('dddd'),
                'UTF-8'
            );

            $dia = strtr($dia, [
                'á' => 'a', 'é' => 'e', 'í' => 'i',
                'ó' => 'o', 'ú' => 'u',
            ]);
        }

        /*
        * Detectar consultas de disponibilidad.
        */
        $esDisponibilidad = preg_match(
            '/\b(disponibles?|libres?|ocupados?|disponibilidad)\b/u',
            $normalizado
        );

        if ($esDisponibilidad) {
            if (!$dia) {
                return 'Para consultar la disponibilidad necesito que me indiques el día. Por ejemplo: ¿Qué profesores están disponibles el lunes a las 10:00?';
            }

            if (!preg_match('/\b(\d{1,2})(?::(\d{2}))?\s*(am|pm)?\b/u', $normalizado, $coincidencia)) {
                return 'Para consultar la disponibilidad necesito que me indiques una hora. Por ejemplo: ¿Qué profesores están disponibles el lunes a las 10:00?';
            }

            $hora = (int) $coincidencia[1];
            $minutos = isset($coincidencia[2]) && $coincidencia[2] !== ''
                ? (int) $coincidencia[2]
                : 0;

            $periodo = $coincidencia[3] ?? null;

            if ($hora > 23 || $minutos > 59 || ($periodo && $hora > 12)) {
                return 'La hora indicada no es válida. Utiliza un formato como 10:00 o 14:30.';
            }

            if ($periodo === 'pm' && $hora < 12) {
                $hora += 12;
            } elseif ($periodo === 'am' && $hora === 12) {
                $hora = 0;
            }

            $horaFormato = sprintf('%02d:%02d', $hora, $minutos);

            $datos = $this->consultarDisponibilidad($dia, $horaFormato);

            $respuesta = "Disponibilidad de profesores para el {$datos['dia']} a las {$datos['hora']}.\n\n";
            $respuesta .= "Profesores libres: {$datos['total_libres']}\n";
            $respuesta .= "Profesores ocupados: {$datos['total_ocupados']}\n\n";

            if (!empty($datos['libres'])) {
                $respuesta .= "PROFESORES LIBRES:\n";

                foreach ($datos['libres'] as $profesor) {
                    $respuesta .= "- {$profesor['nombre']}";

                    if (!empty($profesor['departamento'])) {
                        $respuesta .= " | Departamento: {$profesor['departamento']}";
                    }

                    if (!empty($profesor['oficina'])) {
                        $respuesta .= " | Oficina: {$profesor['oficina']}";
                    }

                    $respuesta .= "\n";
                }
            }

            if (!empty($datos['ocupados'])) {
                $respuesta .= "\nPROFESORES OCUPADOS:\n";

                foreach ($datos['ocupados'] as $profesor) {
                    $respuesta .= "- {$profesor['nombre']}";

                    if (!empty($profesor['materia'])) {
                        $respuesta .= " | Materia: {$profesor['materia']}";
                    }

                    if (!empty($profesor['aula'])) {
                        $respuesta .= " | Aula: {$profesor['aula']}";
                    }

                    $respuesta .= "\n";
                }
            }

            return trim($respuesta);
        }

        /*
        * Detectar consultas de horario o ubicación.
        */
        $esHorario = preg_match(
            '/\b(horario|clases|asignaciones)\b/u',
            $normalizado
        );

        $esUbicacion = preg_match(
            '/\b(donde|ubicacion|localizacion|encuentra|esta|ubicado)\b/u',
            $normalizado
        );

        if (!$esHorario && !$esUbicacion) {
            return null;
        }

        // Extraer el nombre después de expresiones habituales.
        $patronesNombre = [
            '/(?:profesor(?:a)?|profe|maestro(?:a)?|docente)\s+(?:llamado\s+)?(.+?)(?=\s+(?:el|la|los|las)\s+(?:lunes|martes|miercoles|jueves|viernes|sabado|domingo)\b|[?.!,]|$)/u',
            '/(?:horario|ubicacion|localizacion)\s+(?:de|del)\s+(?:el\s+)?(.+?)(?=\s+(?:el|la|los|las)\s+(?:lunes|martes|miercoles|jueves|viernes|sabado|domingo)\b|[?.!,]|$)/u',
            '/donde\s+esta\s+(?:el\s+)?(.+?)(?=[?.!,]|$)/u',
        ];

        $nombre = null;

        foreach ($patronesNombre as $patron) {
           if (preg_match($patron, $texto, $coincidencia)) {
                $nombre = trim($coincidencia[1]);
                break;
            }
        }

        if (!$nombre) {
            return 'Indícame el nombre del profesor que deseas consultar.';
        }

        // Limpiar palabras adicionales que no pertenecen al nombre.
        $nombre = preg_replace(
            '/\b(por favor|porfa|hoy|ahora|actualmente)\b/u',
            '',
            $nombre
        );

        $nombre = trim($nombre);

        if (mb_strlen($nombre) < 2) {
            return 'No pude identificar el nombre del profesor. Intenta escribir su nombre completo.';
        }

        if ($esUbicacion) {
            $datos = $this->obtenerUbicacion($nombre, $fechaHoraActual);

            if (empty($datos['encontrado'])) {
                return $datos['mensaje'] ?? 'No se encontró al profesor solicitado.';
            }

            $respuesta = "Ubicación y estado de {$nombre}:\n\n";

            foreach ($datos['resultados'] as $profesor) {
                $respuesta .= "Profesor: {$profesor['nombre']}\n";

                if (!empty($profesor['departamento'])) {
                    $respuesta .= "Departamento: {$profesor['departamento']}\n";
                }

                if (!empty($profesor['clase_en_curso'])) {
                    $clase = $profesor['clase_en_curso'];

                    $respuesta .= "Actualmente tiene clase.\n";
                    $respuesta .= "Materia: {$clase['materia']}\n";
                    $respuesta .= "Grupo: {$clase['grupo']}\n";
                    $respuesta .= "Edificio: {$clase['edificio']}\n";
                    $respuesta .= "Aula: {$clase['aula']}\n";
                    $respuesta .= "Horario: {$clase['hora_inicio']} - {$clase['hora_fin']}\n";
                } else {
                    $respuesta .= "No se encontró una clase en curso registrada.\n";

                    if (!empty($profesor['oficina'])) {
                        $respuesta .= "Oficina: {$profesor['oficina']}\n";
                    }
                }

                if (!empty($profesor['ubicacion_registrada'])) {
                    $respuesta .= "Ubicación registrada: {$profesor['ubicacion_registrada']}\n";
                }

                $respuesta .= "\n";
            }

            return trim($respuesta);
        }

        $datos = $this->obtenerHorario($nombre, $dia);

        if (empty($datos['encontrado'])) {
            return $datos['mensaje'] ?? 'No se encontró el profesor solicitado.';
        }

        $respuesta = "Horario de {$nombre}:\n\n";

        foreach ($datos['resultados'] as $profesor) {
            $respuesta .= "Profesor: {$profesor['nombre']}\n";

            if (!empty($profesor['departamento'])) {
                $respuesta .= "Departamento: {$profesor['departamento']}\n";
            }

            if (empty($profesor['horarios'])) {
                $respuesta .= "No tiene horarios registrados";
                if ($dia) {
                    $respuesta .= " para {$dia}";
                }
                $respuesta .= ".\n\n";
                continue;
            }

            foreach ($profesor['horarios'] as $bloque) {
                $respuesta .= "- {$bloque['dia']}: {$bloque['hora_inicio']} - {$bloque['hora_fin']}";

                if (!empty($bloque['materia'])) {
                    $respuesta .= " | Materia: {$bloque['materia']}";
                }

                if (!empty($bloque['grupo'])) {
                    $respuesta .= " | Grupo: {$bloque['grupo']}";
                }

                if (!empty($bloque['edificio'])) {
                    $respuesta .= " | Edificio: {$bloque['edificio']}";
                }

                if (!empty($bloque['aula'])) {
                    $respuesta .= " | Aula: {$bloque['aula']}";
                }

                $respuesta .= "\n";
            }

            $respuesta .= "\n";
        }

        return trim($respuesta);
    }
}