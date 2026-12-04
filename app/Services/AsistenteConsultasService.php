<?php

namespace App\Services;

use App\Models\Asignacion;
use App\Models\Grupo;
use App\Models\HorarioProfesor;
use App\Models\Profesor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AsistenteConsultasService
{
    
    private function rolDe(?User $usuario): string
    {
        return mb_strtolower((string) ($usuario?->rol ?? $usuario?->role ?? ''), 'UTF-8');
    }

    private function esAlumno(?User $usuario): bool
    {
        return $usuario !== null && $this->rolDe($usuario) === 'alumno';
    }

    private function obtenerGrupoAlumno(?User $usuario): ?Grupo
    {
        if (!$this->esAlumno($usuario)) {
            return null;
        }

        return $usuario->grupo;
    }

    private function filtrarPorGrupoAlumno(Builder $query, ?User $usuario): Builder
    {
        if (!$this->esAlumno($usuario)) {
            return $query;
        }

        $grupo = $this->obtenerGrupoAlumno($usuario);

        if (!$grupo) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('asignaciones', function ($q) use ($grupo) {
            $q->where('grupo_id', $grupo->id);
        });
    }

    private function normalizarTexto(string $texto): string
    {
        return mb_strtolower(trim(Str::ascii($texto)), 'UTF-8');
    }

    private function normalizarDia(?string $dia): ?string
    {
        if (!$dia) {
            return null;
        }

        $clave = $this->normalizarTexto($dia);

        $dias = [
            'lunes' => 'Lunes',
            'martes' => 'Martes',
            'miercoles' => 'Miércoles',
            'jueves' => 'Jueves',
            'viernes' => 'Viernes',
            'sabado' => 'Sábado',
            'domingo' => 'Domingo',
        ];

        return $dias[$clave] ?? mb_convert_case(trim($dia), MB_CASE_TITLE, 'UTF-8');
    }

    private function consultaHorariosDelAlumno(Builder|HasMany $query,?User $usuario): Builder|HasMany 
    {

        if (!$this->esAlumno($usuario)) {
            return $query;
        }

        $grupo = $this->obtenerGrupoAlumno($usuario);

        if (!$grupo) {
            return $query->whereRaw('1 = 0');
        }

        // horarios_profesores.grupo es texto;
        // se compara con grupos.nombre.
        return $query->where('grupo', $grupo->nombre);
    }

    /**
     * Busca primero por nombre de profesor. Si no hay coincidencia,
     * interpreta el término como nombre de materia dentro del grupo del alumno.
     */
    private function buscarProfesores(string $termino, ?User $usuario = null): Collection
    {
        $termino = trim($termino);

        if ($termino === '') {
            return collect();
        }

        $porNombre = Profesor::query()
            ->where('nombre', 'LIKE', '%' . $termino . '%');

        $this->filtrarPorGrupoAlumno($porNombre, $usuario);
        $profesores = $porNombre->get();

        if ($profesores->isNotEmpty()) {
            return $profesores;
        }

        $porMateria = Profesor::query()
            ->whereHas('asignaciones', function ($q) use ($termino, $usuario) {
                if ($this->esAlumno($usuario)) {
                    $grupo = $this->obtenerGrupoAlumno($usuario);

                    if (!$grupo) {
                        $q->whereRaw('1 = 0');
                        return;
                    }

                    $q->where('grupo_id', $grupo->id);
                }

                $q->whereHas('materia', function ($materiaQuery) use ($termino) {
                    $materiaQuery->where('nombre', 'LIKE', '%' . $termino . '%');
                });
            });

        return $porMateria->with(['asignaciones' => function ($q) use ($usuario) {
            if ($this->esAlumno($usuario)) {
                $grupo = $this->obtenerGrupoAlumno($usuario);
                if ($grupo) {
                    $q->where('grupo_id', $grupo->id);
                }
            }
            $q->with(['grupo', 'materia']);
        }])->get();
    }

    public function obtenerHorario(string $nombre, ?string $dia = null, ?User $usuario = null): array
    {
        $profesores = $this->buscarProfesores($nombre, $usuario);

        if ($profesores->isEmpty()) {
            return [
                'encontrado' => false,
                'mensaje' => "No se encontró un profesor o una materia que coincida con '{$nombre}' dentro de tu ámbito de consulta.",
                'resultados' => [],
            ];
        }

        $diaNormalizado = $this->normalizarDia($dia);
        $resultados = [];

        foreach ($profesores as $profesor) {
            $horariosQuery = $profesor->horarios()->orderBy('dia')->orderBy('hora_inicio');
            $this->consultaHorariosDelAlumno($horariosQuery, $usuario);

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

            $asignacionesQuery = $profesor->asignaciones()->with(['grupo', 'materia']);
            if ($this->esAlumno($usuario)) {
                $grupo = $this->obtenerGrupoAlumno($usuario);
                if ($grupo) {
                    $asignacionesQuery->where('grupo_id', $grupo->id);
                } else {
                    $asignacionesQuery->whereRaw('1 = 0');
                }
            }

            $asignaciones = $asignacionesQuery->get()->map(function ($asig) {
                return [
                    'materia' => $asig->materia?->nombre,
                    'clave_materia' => $asig->materia?->clave,
                    'grupo' => $asig->grupo?->nombre,
                    'carrera' => $asig->grupo?->carrera,
                    'turno' => $asig->grupo?->turno,
                ];
            })->values()->all();

            $resultados[] = [
                'profesor_id' => $profesor->id,
                'nombre' => $profesor->nombre,
                'departamento' => $profesor->departamento,
                'oficina' => $profesor->oficina,
                'entrada' => $profesor->entrada ? substr((string) $profesor->entrada, 0, 5) : null,
                'salida' => $profesor->salida ? substr((string) $profesor->salida, 0, 5) : null,
                'filtro_dia' => $diaNormalizado,
                'horarios' => $bloques,
                'asignaciones' => $asignaciones,
            ];
        }

        return ['encontrado' => true, 'resultados' => $resultados];
    }

    public function consultarDisponibilidad(string $dia, string $hora, ?User $usuario = null): array
    {
        $diaNormalizado = $this->normalizarDia($dia);
        $horaFormateada = Carbon::parse($hora)->format('H:i:s');
        $grupo = $this->obtenerGrupoAlumno($usuario);

        $query = Profesor::query();
        $this->filtrarPorGrupoAlumno($query, $usuario);

        $profesores = $query->with(['horarios' => function ($q) use (
            $diaNormalizado,
            $horaFormateada,
            $grupo,
            $usuario
        ) {
            if ($diaNormalizado) {
                // Comparación sin depender de acentos en la intercalación SQL.
                $q->whereRaw('LOWER(dia) = ?', [mb_strtolower($diaNormalizado, 'UTF-8')]);
            }

            if ($this->esAlumno($usuario)) {
                if (!$grupo) {
                    $q->whereRaw('1 = 0');
                } else {
                    $q->where('grupo', $grupo->nombre);
                }
            }

            $q->whereTime('hora_inicio', '<=', $horaFormateada)
                ->whereTime('hora_fin', '>', $horaFormateada);
        }])->orderBy('nombre')->get();

        $ocupados = [];
        $libres = [];

        foreach ($profesores as $profesor) {
            $clase = $profesor->horarios->first();

            if ($clase) {
                $ocupados[] = [
                    'nombre' => $profesor->nombre,
                    'departamento' => $profesor->departamento,
                    'materia' => $clase->materia,
                    'grupo' => $clase->grupo,
                    'edificio' => $clase->edificio,
                    'aula' => $clase->aula,
                    'horario' => substr((string) $clase->hora_inicio, 0, 5) . ' - ' . substr((string) $clase->hora_fin, 0, 5),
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
            'hora' => substr($horaFormateada, 0, 5),
            'grupo' => $grupo?->nombre,
            'total_libres' => count($libres),
            'total_ocupados' => count($ocupados),
            'libres' => $libres,
            'ocupados' => $ocupados,
            'nota' => $this->esAlumno($usuario)
                ? 'La disponibilidad se calcula respecto a los horarios registrados para el grupo del alumno.'
                : 'La disponibilidad se calcula respecto a los horarios registrados.',
        ];
    }

    public function obtenerUbicacion(string $nombre, ?string $fechaHoraActual = null, ?User $usuario = null): array
    {
        $profesores = $this->buscarProfesores($nombre, $usuario);

        if ($profesores->isEmpty()) {
            return [
                'encontrado' => false,
                'mensaje' => "No se encontró un profesor o una materia que coincida con '{$nombre}' dentro de tu ámbito de consulta.",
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
            $horarioQuery = $profesor->horarios()
                ->whereRaw('LOWER(dia) = ?', [mb_strtolower($diaActual, 'UTF-8')])
                ->whereTime('hora_inicio', '<=', $horaActual)
                ->whereTime('hora_fin', '>', $horaActual);

            $this->consultaHorariosDelAlumno($horarioQuery, $usuario);
            $clase = $horarioQuery->first();

            $resultados[] = [
                'nombre' => $profesor->nombre,
                'departamento' => $profesor->departamento,
                'oficina' => $profesor->oficina,
                'ubicacion_registrada' => $profesor->ubicacion,
                'estatus' => $profesor->estatus,
                'estatus_label' => $profesor->estatus_label,
                'estatus_detalle' => $profesor->estatus_detalle,
                'clase_en_curso' => $clase ? [
                    'materia' => $clase->materia,
                    'grupo' => $clase->grupo,
                    'edificio' => $clase->edificio,
                    'aula' => $clase->aula,
                    'hora_inicio' => substr((string) $clase->hora_inicio, 0, 5),
                    'hora_fin' => substr((string) $clase->hora_fin, 0, 5),
                ] : null,
                'geolocalizacion' => [
                    'seguimiento_activo' => (bool) $profesor->seguimiento_activo,
                    'estatus_geografico' => $profesor->estatus_geografico,
                    'estatus_geografico_label' => $profesor->estatus_geografico_label,
                    'distancia_utp_metros' => $profesor->distancia_utp,
                    'precision_metros' => $profesor->precision_ubicacion,
                    'ubicacion_actualizada_en' => $profesor->ubicacion_actualizada_en?->toDateTimeString(),
                ],
            ];
        }

        return [
            'encontrado' => true,
            'consultado_en' => $ahora->toDateTimeString(),
            'resultados' => $resultados,
        ];
    }

    public function obtenerMisProfesores(?User $usuario): array
    {
        if (!$this->esAlumno($usuario)) {
            return [
                'encontrado' => false,
                'mensaje' => 'Esta consulta está disponible para alumnos.',
                'resultados' => [],
            ];
        }

        $grupo = $this->obtenerGrupoAlumno($usuario);

        if (!$grupo) {
            return [
                'encontrado' => false,
                'mensaje' => 'No tienes un grupo asignado en tu cuenta.',
                'resultados' => [],
            ];
        }

        $asignaciones = Asignacion::with(['profesor', 'materia'])
            ->where('grupo_id', $grupo->id)
            ->get();

        $porProfesor = $asignaciones
            ->filter(fn ($a) => $a->profesor !== null)
            ->groupBy('profesor_id')
            ->map(function ($items) {
                $profesor = $items->first()->profesor;

                return [
                    'profesor' => $profesor->nombre,
                    'departamento' => $profesor->departamento,
                    'materias' => $items->map(fn ($a) => $a->materia?->nombre)
                        ->filter()
                        ->unique()
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();

        return [
            'encontrado' => !empty($porProfesor),
            'grupo' => $grupo->nombre,
            'mensaje' => empty($porProfesor) ? 'No hay profesores asignados a tu grupo actualmente.' : null,
            'resultados' => $porProfesor,
        ];
    }

    /**
     * Respaldo determinista para cuando Gemini no está disponible.
     * Detecta primero disponibilidad, luego consultas generales, ubicación y horario.
     */
    public function responderSinIA(string $mensaje, string $fechaHoraActual, ?User $usuario = null): ?string
    {
        $texto = trim($mensaje);
        $normalizado = $this->normalizarTexto($texto);

        $dias = ['lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo'];
        $dia = null;

        foreach ($dias as $diaPosible) {
            if (preg_match('/\b' . $diaPosible . '\b/u', $normalizado)) {
                $dia = $diaPosible;
                break;
            }
        }

        if (!$dia && preg_match('/\bhoy\b/u', $normalizado)) {
            $dia = $this->normalizarTexto(
                Carbon::parse($fechaHoraActual, 'America/Mexico_City')->locale('es')->isoFormat('dddd')
            );
        }

        // 1) Disponibilidad debe evaluarse ANTES de "qué profesores tengo",
        // para que "qué profesores tengo disponibles" no liste todas las asignaciones.
        $esDisponibilidad = (bool) preg_match(
            '/\b(disponibles?|libres?|ocupados?|disponibilidad)\b/u',
            $normalizado
        );

        if ($esDisponibilidad) {
            if (!$dia) {
                return 'Para consultar la disponibilidad necesito que indiques el día.';
            }

            if (!preg_match('/\b(\d{1,2})(?::(\d{2}))?\s*(am|pm)?\b/u', $normalizado, $m)) {
                return 'Para consultar la disponibilidad necesito que indiques una hora, por ejemplo 10:00.';
            }

            $hora = (int) $m[1];
            $minutos = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0;
            $periodo = $m[3] ?? null;

            if ($minutos > 59 || $hora > 23 || ($periodo && ($hora < 1 || $hora > 12))) {
                return 'La hora indicada no es válida. Utiliza un formato como 10:00 o 14:30.';
            }

            if ($periodo === 'pm' && $hora < 12) {
                $hora += 12;
            } elseif ($periodo === 'am' && $hora === 12) {
                $hora = 0;
            }

            $datos = $this->consultarDisponibilidad($dia, sprintf('%02d:%02d', $hora, $minutos), $usuario);

            if ($this->esAlumno($usuario) && !$this->obtenerGrupoAlumno($usuario)) {
                return 'No tienes un grupo asignado en tu cuenta. No puedo consultar la disponibilidad de tus profesores.';
            }

            $respuesta = "Disponibilidad de tus profesores para {$datos['dia']} a las {$datos['hora']}";
            if (!empty($datos['grupo'])) {
                $respuesta .= " (grupo {$datos['grupo']})";
            }
            $respuesta .= ":\n\n";

            $respuesta .= "Ocupados: {$datos['total_ocupados']}\n";
            foreach ($datos['ocupados'] as $p) {
                $respuesta .= "- {$p['nombre']}";
                if ($p['materia']) $respuesta .= " | {$p['materia']}";
                if ($p['edificio']) $respuesta .= " | {$p['edificio']}";
                if ($p['aula']) $respuesta .= ", aula {$p['aula']}";
                $respuesta .= "\n";
            }

            $respuesta .= "\nLibres según el horario de tu grupo: {$datos['total_libres']}\n";
            foreach ($datos['libres'] as $p) {
                $respuesta .= "- {$p['nombre']}";
                if ($p['departamento']) $respuesta .= " | {$p['departamento']}";
                $respuesta .= "\n";
            }

            return trim($respuesta);
        }

        // 2) Consulta general de profesores del alumno.
        $esMisProfesores = (bool) preg_match(
            '/\b(que|cuales|quienes)\b.*\b(profesores|maestros|docentes)\b|\b(profesores|maestros|docentes)\b.*\b(me dan clases|me imparten|tengo)\b/u',
            $normalizado
        );

        if ($esMisProfesores && $this->esAlumno($usuario)) {
            $datos = $this->obtenerMisProfesores($usuario);

            if (!$datos['encontrado']) {
                return $datos['mensaje'] ?? 'No encontré profesores asignados a tu grupo.';
            }

            $respuesta = "Estos son tus profesores del grupo {$datos['grupo']}:\n\n";
            foreach ($datos['resultados'] as $p) {
                $respuesta .= "- {$p['profesor']}";
                if (!empty($p['materias'])) {
                    $respuesta .= ' | Materias: ' . implode(', ', $p['materias']);
                }
                $respuesta .= "\n";
            }

            return trim($respuesta);
        }

        // 3) Consultas de ubicación u horario: resolver nombre O materia.
        $esUbicacion = (bool) preg_match(
            '/\b(donde|ubicacion|localizacion|encuentra|esta|ubicado|ubicada)\b/u',
            $normalizado
        );
        $esHorario = (bool) preg_match(
            '/\b(horario|clases|asignaciones)\b/u',
            $normalizado
        );

        if (!$esUbicacion && !$esHorario) {
            return null;
        }

        $termino = $this->extraerTerminoConsulta($normalizado);

        if (!$termino) {
            return 'Indícame el nombre del profesor o la materia que deseas consultar.';
        }

        if ($esUbicacion) {
            $datos = $this->obtenerUbicacion($termino, $fechaHoraActual, $usuario);

            if (!$datos['encontrado']) {
                return $datos['mensaje'] ?? 'No se encontró el profesor o materia solicitada.';
            }

            $respuesta = "Ubicación de la consulta '{$termino}':\n\n";
            foreach ($datos['resultados'] as $p) {
                $respuesta .= "Profesor: {$p['nombre']}\n";
                if ($p['clase_en_curso']) {
                    $c = $p['clase_en_curso'];
                    $respuesta .= "Tiene clase en curso: {$c['materia']}\n";
                    $respuesta .= "Grupo: {$c['grupo']}\n";
                    $respuesta .= "Edificio: {$c['edificio']}\n";
                    $respuesta .= "Aula: {$c['aula']}\n";
                    $respuesta .= "Horario: {$c['hora_inicio']} - {$c['hora_fin']}\n";
                } else {
                    $respuesta .= "No se encontró una clase en curso registrada para el grupo consultado.\n";
                    if ($p['oficina']) $respuesta .= "Oficina: {$p['oficina']}\n";
                }
                if ($p['ubicacion_registrada']) {
                    $respuesta .= "Ubicación registrada: {$p['ubicacion_registrada']}\n";
                }
                if (!empty($p['geolocalizacion']['seguimiento_activo'])) {
                    $respuesta .= "Estado geográfico: {$p['geolocalizacion']['estatus_geografico_label']}\n";
                }
                $respuesta .= "\n";
            }

            return trim($respuesta);
        }

        $datos = $this->obtenerHorario($termino, $dia, $usuario);

        if (!$datos['encontrado']) {
            return $datos['mensaje'] ?? 'No se encontró el profesor o materia solicitada.';
        }

        $respuesta = "Horario relacionado con '{$termino}':\n\n";
        foreach ($datos['resultados'] as $p) {
            $respuesta .= "Profesor: {$p['nombre']}\n";
            if (!$p['horarios']) {
                $respuesta .= "No tiene horarios registrados";
                if ($dia) $respuesta .= " para {$dia}";
                $respuesta .= ".\n\n";
                continue;
            }

            foreach ($p['horarios'] as $h) {
                $respuesta .= "- {$h['dia']}: {$h['hora_inicio']} - {$h['hora_fin']}";
                if ($h['materia']) $respuesta .= " | Materia: {$h['materia']}";
                if ($h['grupo']) $respuesta .= " | Grupo: {$h['grupo']}";
                if ($h['edificio']) $respuesta .= " | Edificio: {$h['edificio']}";
                if ($h['aula']) $respuesta .= " | Aula: {$h['aula']}";
                $respuesta .= "\n";
            }
            $respuesta .= "\n";
        }

        return trim($respuesta);
    }

    private function extraerTerminoConsulta(string $normalizado): ?string
    {
        $limpio = trim($normalizado, " \t\n\r\0\x0B¿?¡!.,;:");

        $patrones = [
            // "mi profesor de matematicas", "profesor de bases de datos"
            '/(?:mi\s+)?(?:profesor(?:a)?|profe|maestro(?:a)?|docente)\s+(?:de|del)\s+(.+?)(?:\s+(?:el|la|los|las)\s+(?:lunes|martes|miercoles|jueves|viernes|sabado|domingo)\b|$)/u',
            // "donde esta Rosa Ramirez"
            '/(?:donde\s+esta|ubicacion\s+de|localizacion\s+de)\s+(?:mi\s+)?(?:profesor(?:a)?|profe|maestro(?:a)?|docente)?\s*(.+?)$/u',
            // "horario de Rosa Ramirez"
            '/(?:horario|clases)\s+(?:de|del)\s+(?:mi\s+)?(?:profesor(?:a)?|profe|maestro(?:a)?|docente)?\s*(.+?)$/u',
        ];

        foreach ($patrones as $patron) {
            if (preg_match($patron, $limpio, $m)) {
                $termino = trim($m[1], " \t\n\r\0\x0B¿?¡!.,;:");
                $termino = preg_replace('/\b(por favor|porfa|hoy|ahora|actualmente)\b/u', '', $termino);
                $termino = trim($termino);

                if ($termino !== '') {
                    return $termino;
                }
            }
        }

        return null;
    }
}
    