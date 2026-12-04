<?php
namespace App\Http\Controllers;
use App\Models\Profesor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProfesorController extends Controller
{
public function index(Request $request)
{
    $search = trim((string) $request->input('q', ''));
    $estatus = $request->input('estatus');

    $alumno = $request->user();

    $profesores = Profesor::query()
        ->with(['horarios' => function ($query) use ($alumno) {

            $query->addSelect('horarios_profesores.*');

            $query->addSelect([
                'grupo_asignado' => DB::table('asignaciones as a')
                    ->join('materias as m', 'm.id', '=', 'a.materia_id')
                    ->join('grupos as g', 'g.id', '=', 'a.grupo_id')
                    ->select('g.nombre')
                    ->whereColumn(
                        'a.profesor_id',
                        'horarios_profesores.profesor_id'
                    )
                    ->whereColumn(
                        'm.nombre',
                        'horarios_profesores.materia'
                    )
                    ->when(
                        $alumno && $alumno->rol === 'alumno',
                        function ($subquery) use ($alumno) {
                            $subquery->where(
                                'a.grupo_id',
                                $alumno->grupo_id
                            );
                        }
                    )
                    ->limit(1)
            ]);
        }])

        ->when($alumno && $alumno->rol === 'alumno', function ($query) use ($alumno) {
            $query->whereHas('asignaciones', function ($asignacion) use ($alumno) {
                $asignacion->where('grupo_id', $alumno->grupo_id);
            });
        })

        ->when($search, function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('departamento', 'like', "%{$search}%")
                    ->orWhereHas('horarios', function ($horario) use ($search) {
                        $horario->where('materia', 'like', "%{$search}%")
                            ->orWhere('edificio', 'like', "%{$search}%")
                            ->orWhere('aula', 'like', "%{$search}%");
                    });
            });
        })

        ->orderBy('nombre')
        ->get();

    if ($estatus) {
        $profesores = $profesores
            ->filter(fn ($profesor) =>
                $profesor->estatus_automatico_codigo === $estatus
            )
            ->values();
    }

    $estatuses = [
        'en_clase' => 'En Clase',
        'disponible' => 'Disponible',
        'no_disponible' => 'No Disponible',
        'ubicacion_no_disponible' => 'Ubicación No Disponible',
    ];

    return view(
        'profesores.index',
        compact('profesores', 'search', 'estatus', 'estatuses')
    );
}

    public function actualizarHorarios(Request $request)
{
    $request->validate([
        'horarios' => ['nullable', 'array'],
        'horarios.*.dia' => ['required', 'string'],
        'horarios.*.materia' => ['required', 'string', 'max:255'],
        'horarios.*.hora_inicio' => ['required', 'date_format:H:i'],
        'horarios.*.hora_fin' => ['required', 'date_format:H:i'],
        'horarios.*.grupo' => ['nullable', 'string', 'max:50'],
        'horarios.*.edificio' => ['nullable', 'string', 'max:100'],
        'horarios.*.aula' => ['nullable', 'string', 'max:100'],
    ]);

    $horarios = $request->input('horarios', []);

    // Validar que la hora de inicio sea anterior a la hora de fin.
    foreach ($horarios as $horario) {
        if ($horario['hora_inicio'] >= $horario['hora_fin']) {
            return back()
                ->withErrors([
                    'horarios' => 'La hora de fin debe ser posterior a la hora de inicio.'
                ])
                ->withInput()
                ->with('formulario', 'horarios');
        }
    }

    // Evitar empalmes entre clases del mismo día.
    for ($i = 0; $i < count($horarios); $i++) {
        for ($j = $i + 1; $j < count($horarios); $j++) {

            $primero = $horarios[$i];
            $segundo = $horarios[$j];

            $mismoDia = mb_strtolower(trim($primero['dia'])) ===
                        mb_strtolower(trim($segundo['dia']));

            $seEmpalman =
                $primero['hora_inicio'] < $segundo['hora_fin'] &&
                $primero['hora_fin'] > $segundo['hora_inicio'];

            if ($mismoDia && $seEmpalman) {
                return back()
                    ->withErrors([
                        'horarios' => 'No puedes registrar dos clases que se empalmen el mismo día. Revisa tus horarios.'
                    ])
                    ->withInput()
                    ->with('formulario', 'horarios');
            }
        }
    }

    // Obtener el profesor autenticado.
    $profesor = Auth::user()->profesor;

    if (!$profesor) {
        abort(403, 'No se encontró el perfil del profesor.');
    }

    // Guardar los horarios.
    DB::transaction(function () use ($profesor, $horarios) {

        $profesor->horarios()->delete();

        foreach ($horarios as $horario) {
            $profesor->horarios()->create([
                'dia' => $horario['dia'],
                'materia' => $horario['materia'],
                'hora_inicio' => $horario['hora_inicio'],
                'hora_fin' => $horario['hora_fin'],
                'grupo' => $horario['grupo'] ?? null,
                'edificio' => $horario['edificio'] ?? null,
                'aula' => $horario['aula'] ?? null,
            ]);
        }
    });

    return back()->with('success', 'Tus horarios se actualizaron correctamente.');
}

public function show(Request $request, Profesor $profesor)
{
    $alumno = $request->user();

    // Impedir que un alumno consulte profesores de otro grupo.
    if ($alumno && $alumno->rol === 'alumno') {
        $tieneAcceso = $profesor->asignaciones()
            ->where('grupo_id', $alumno->grupo_id)
            ->exists();

        abort_unless($tieneAcceso, 403);
    }

    $profesor->load(['horarios' => function ($query) use ($alumno) {

        $query->addSelect('horarios_profesores.*');

        $query->addSelect([
            'grupo_asignado' => DB::table('asignaciones as a')
                ->join('materias as m', 'm.id', '=', 'a.materia_id')
                ->join('grupos as g', 'g.id', '=', 'a.grupo_id')
                ->select('g.nombre')
                ->whereColumn(
                    'a.profesor_id',
                    'horarios_profesores.profesor_id'
                )
                ->whereColumn(
                    'm.nombre',
                    'horarios_profesores.materia'
                )
                ->when(
                    $alumno && $alumno->rol === 'alumno',
                    function ($subquery) use ($alumno) {
                        $subquery->where(
                            'a.grupo_id',
                            $alumno->grupo_id
                        );
                    }
                )
                ->limit(1)
        ]);
    }]);

    return view('profesores.show', compact('profesor'));
}
public function estadoActual(Request $request, Profesor $profesor)
{
    $alumno = $request->user();

    // Verificar que el alumno pertenezca al grupo
    // que tiene asignado a este profesor.
    if ($alumno && $alumno->rol === 'alumno') {
        $tieneAcceso = $profesor->asignaciones()
            ->where('grupo_id', $alumno->grupo_id)
            ->exists();

        abort_unless($tieneAcceso, 403);
    }

    // Obtener información actualizada desde Railway.
    $profesor->refresh();

    $clase = $profesor->claseActual();

    return response()->json([
        'success' => true,

        'seguimiento_activo' => $profesor->seguimiento_activo,

        'estatus_codigo' => $profesor->estatus_automatico_codigo,

        'estatus' => $profesor->estatus_automatico,

        'estatus_geografico' => $profesor->estatus_geografico,

        'estatus_geografico_label' =>
            $profesor->estatus_geografico_label,

        'distancia_utp' => $profesor->distancia_utp,

        'ubicacion_actualizada_en' =>
            $profesor->ubicacion_actualizada_en
                ? $profesor->ubicacion_actualizada_en->format('H:i:s')
                : null,

        'clase_actual' => $clase ? [
            'materia' => $clase->materia,
            'dia' => $clase->dia,
            'hora_inicio' => substr(
                (string) $clase->hora_inicio,
                0,
                5
            ),
            'hora_fin' => substr(
                (string) $clase->hora_fin,
                0,
                5
            ),
            'edificio' => $clase->edificio,
            'aula' => $clase->aula,
        ] : null,

        'detalle' => $clase
            ? 'Clase actual: ' . $clase->materia
            : $profesor->calcularEstatusLaboral(),
    ]);
}

}
