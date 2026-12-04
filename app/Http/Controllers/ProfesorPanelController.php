<?php

namespace App\Http\Controllers;

use App\Models\Profesor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProfesorPanelController extends Controller
{
    /**
     * Mostrar el panel del profesor.
     */


public function index(Request $request)
{
    $usuario = $request->user();

    $profesor = Profesor::where('email', $usuario->email)
        ->with(['horarios', 'asignaciones.grupo'])
        ->firstOrFail();

    // Calcular el estatus laboral automáticamente.
    $profesor->estatus_automatico = $profesor->calcularEstatusLaboral();

    $notificaciones = $usuario->notifications()
        ->latest()
        ->get();

    $notificacionesNoLeidas = $usuario->unreadNotifications()
        ->latest()
        ->get();

    return view('profesores.panel', compact(
        'usuario',
        'profesor',
        'notificaciones',
        'notificacionesNoLeidas'
    ));
}

/**
 * Actualizar únicamente perfil, fotografía y jornada.
 */
public function actualizar(Request $request)
{
    $usuario = $request->user();

    $profesor = Profesor::where('email', $usuario->email)
        ->firstOrFail();

    $datos = $request->validate([
        'nombre' => [
            'required',
            'string',
            'max:255',
        ],

        'email' => [
            'required',
            'email',
            'max:255',
            Rule::unique('profesores', 'email')
                ->ignore($profesor->id),
        ],

        'departamento' => [
            'nullable',
            'string',
            'max:255',
        ],

        'estatus' => [
            'nullable',
            Rule::in([
                'En Clase',
                'Libre',
                'Horario de Comida',
                'Ya No Tarda en Llegar',
                'Fin Jornada',
                'Está Cerca',
                'Ocupado',
            ]),
        ],

        'ubicacion' => [
            'nullable',
            'string',
            'max:255',
        ],

        'entrada' => [
            'nullable',
            'date_format:H:i',
        ],

        'salida' => [
            'nullable',
            'date_format:H:i',
        ],

        'foto' => [
            'nullable',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:2048',
        ],
    ]);

    $foto = $request->file('foto');

    unset($datos['foto']);

    DB::transaction(function () use ($profesor, $datos, $foto) {

        $profesor->update($datos);

        if ($foto) {
            $rutaAnterior = $profesor->foto;

            $nuevaRuta = $foto->store(
                'fotos-profesores',
                'public'
            );

            $profesor->update([
                'foto' => $nuevaRuta,
            ]);

            if ($rutaAnterior) {
                Storage::disk('public')->delete($rutaAnterior);
            }
        }
    });

    return redirect()
        ->route('profesor.panel')
        ->with('success', 'Tu información personal se actualizó correctamente.');
}
/**
 * Actualizar únicamente los horarios y grupos.
 */

/**
 * Actualizar únicamente los horarios y grupos.
 */
public function actualizarHorarios(Request $request)
{
    $usuario = $request->user();

    $profesor = Profesor::where('email', $usuario->email)
        ->firstOrFail();

    $datos = $request->validate([
        'horarios_present' => [
            'required',
            'accepted',
        ],

        'horarios' => [
            'nullable',
            'array',
        ],

        'horarios.*.id' => [
            'nullable',
            'integer',
            'distinct',
        ],

        'horarios.*.dia' => [
            'required',
            'string',
            'in:Lunes,Martes,Miércoles,Jueves,Viernes,Sábado',
        ],

        'horarios.*.materia' => [
            'required',
            'string',
            'max:255',
        ],

        'horarios.*.grupo' => [
            'nullable',
            'string',
            'max:100',
            'regex:/^(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]+$/',
        ],

        'horarios.*.edificio' => [
            'nullable',
            'string',
            'max:100',
        ],

        'horarios.*.aula' => [
            'nullable',
            'string',
            'max:100',
        ],

        'horarios.*.hora_inicio' => [
            'required',
            'date_format:H:i',
        ],

        'horarios.*.hora_fin' => [
            'required',
            'date_format:H:i',
        ],
    ], [
        'horarios.*.grupo.regex' =>
            'El grupo debe contener letras y números, por ejemplo: 3A.',

        'horarios.*.hora_fin.required' =>
            'Debes indicar la hora de fin.',

        'horarios.*.materia.required' =>
            'Debes indicar la materia.',
    ]);

    $horarios = $datos['horarios'] ?? [];

    // ============================================
    // 1. VALIDAR JORNADA LABORAL
    // ============================================

    if (!$profesor->entrada || !$profesor->salida) {
        throw ValidationException::withMessages([
            'horarios' =>
                'No tienes configurada tu jornada laboral. Actualiza tu perfil antes de registrar horarios.',
        ]);
    }

    $entradaJornada = \Illuminate\Support\Carbon::parse(
        $profesor->entrada
    )->format('H:i');

    $salidaJornada = \Illuminate\Support\Carbon::parse(
        $profesor->salida
    )->format('H:i');

    foreach ($horarios as $indice => $horario) {

        $inicio = $horario['hora_inicio'];
        $fin = $horario['hora_fin'];

        // La hora final debe ser posterior a la inicial.
        if ($fin <= $inicio) {
            throw ValidationException::withMessages([
                "horarios.$indice.hora_fin" =>
                    'La hora de fin debe ser posterior a la hora de inicio.',
            ]);
        }

        // El horario no puede comenzar antes de la entrada
        // ni terminar después de la salida.
        if (
            $inicio < $entradaJornada ||
            $fin > $salidaJornada
        ) {
            $jornada = "de {$entradaJornada} a {$salidaJornada}";

            throw ValidationException::withMessages([
                "horarios.$indice.hora_inicio" =>
                    "La materia \"{$horario['materia']}\" está fuera de tu jornada laboral ({$jornada}). El horario debe comenzar y terminar dentro de ese intervalo.",
            ]);
        }
    }

    // ============================================
    // 2. VALIDAR IDS RECIBIDOS
    // ============================================

    $idsRecibidos = collect($horarios)
        ->pluck('id')
        ->filter(fn ($id) => filled($id))
        ->map(fn ($id) => (int) $id)
        ->values();

    if ($idsRecibidos->unique()->count() !== $idsRecibidos->count()) {
        throw ValidationException::withMessages([
            'horarios' => 'No puedes enviar horarios duplicados.',
        ]);
    }

    // Comprobar que todos los horarios pertenezcan al profesor.
    $idsExistentes = $profesor->horarios()
        ->whereIn('id', $idsRecibidos->all())
        ->pluck('id')
        ->map(fn ($id) => (int) $id);

    if ($idsExistentes->count() !== $idsRecibidos->count()) {
        throw ValidationException::withMessages([
            'horarios' => 'Uno de los horarios no pertenece a tu perfil.',
        ]);
    }

    // ============================================
    // 3. VALIDAR EMPALMES ENTRE HORARIOS
    // ============================================

    for ($i = 0; $i < count($horarios); $i++) {

        for ($j = $i + 1; $j < count($horarios); $j++) {

            $a = $horarios[$i];
            $b = $horarios[$j];

            if ($a['dia'] !== $b['dia']) {
                continue;
            }

            if (
                $a['hora_inicio'] < $b['hora_fin'] &&
                $a['hora_fin'] > $b['hora_inicio']
            ) {
                throw ValidationException::withMessages([
                    "horarios.$j.hora_inicio" =>
                        "La materia \"{$b['materia']}\" se empalma con \"{$a['materia']}\". Modifica el horario para evitar coincidencias.",
                ]);
            }
        }
    }

    // ============================================
    // 4. GUARDAR CAMBIOS EN UNA TRANSACCIÓN
    // ============================================

    DB::transaction(function () use (
        $profesor,
        $horarios,
        $idsRecibidos
    ) {

        // Eliminar los horarios que se quitaron del formulario.
        $profesor->horarios()
            ->when(
                $idsRecibidos->isNotEmpty(),
                fn ($query) => $query->whereNotIn(
                    'id',
                    $idsRecibidos->all()
                )
            )
            ->when(
                $idsRecibidos->isEmpty(),
                fn ($query) => $query->whereNotNull('id')
            )
            ->delete();

        // Actualizar los existentes o crear nuevos.
        foreach ($horarios as $horario) {

            $id = $horario['id'] ?? null;

            unset($horario['id']);

            $datosHorario = [
                'dia' => $horario['dia'],
                'materia' => $horario['materia'],
                'grupo' => $horario['grupo'] ?? null,
                'edificio' => $horario['edificio'] ?? null,
                'aula' => $horario['aula'] ?? null,
                'hora_inicio' => $horario['hora_inicio'],
                'hora_fin' => $horario['hora_fin'],
            ];

            if ($id) {

                $profesor->horarios()
                    ->whereKey($id)
                    ->firstOrFail()
                    ->update($datosHorario);

            } else {

                $profesor->horarios()->create($datosHorario);

            }
        }
    });

    return redirect()
        ->route('profesor.panel')
        ->with('success', 'Tus horarios y grupos se actualizaron correctamente.');
}

}
