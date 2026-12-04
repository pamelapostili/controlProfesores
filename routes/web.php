<?php
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfesorController;
use App\Http\Controllers\ProfesorPanelController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\GeolocalizacionProfesorController;
use App\Http\Controllers\AsistenteController;
Route::get('/', function () {
    return redirect()->route('login');
})->name('inicio.publico');

Route::middleware('auth')->group(function () {
    // Geolocalización del profesor
    Route::prefix('profesor/ubicacion')
        ->middleware('role:profesor')
        ->name('profesor.ubicacion.')
        ->controller(GeolocalizacionProfesorController::class)
        ->group(function () {

            // Activar seguimiento GPS
            Route::post('/activar', 'activar')
                ->name('activar');

            // Actualizar coordenadas
            Route::post('/actualizar', 'actualizar')
                ->name('actualizar');

            // Detener seguimiento GPS
            Route::post('/detener', 'detener')
                ->name('detener');

            // Consultar estado de ubicación
            Route::get('/estado', 'estado')
                ->name('estado');
        });
Route::get(
    '/profesores/{profesor}/estado',
    [ProfesorController::class, 'estadoActual']
)
->middleware('role:alumno')
->name('profesores.estado');

    // Redirige a la pantalla correspondiente según el rol.
    Route::get('/dashboard', function () {
        $usuario = Auth::user();
        if ($usuario->rol === 'profesor') {
            return redirect()->route('profesor.panel');
        }

        return redirect()->route('profesores.index');
    })->name('dashboard');

    // Panel exclusivo para profesores.
    Route::get('/profesor/panel', [
        ProfesorPanelController::class,
        'index'
    ])->middleware('role:profesor')->name('profesor.panel');

Route::patch(
    '/profesor/notificaciones/{id}/leer',
    function (Illuminate\Http\Request $request, string $id) {

        $notificacion = $request->user()
            ->notifications()
            ->findOrFail($id);

        $notificacion->markAsRead();

        return back()->with('success', 'Notificación marcada como leída.');
    }
)->middleware('role:profesor')
  ->name('profesor.notificaciones.leer');

    Route::patch('/profesor/perfil', [
        ProfesorPanelController::class,
        'actualizar'
    ])->middleware('role:profesor')
    ->name('profesor.perfil.actualizar');

Route::patch('/profesor/perfil', [ProfesorPanelController::class, 'actualizar'])
    ->name('profesor.perfil.actualizar');

Route::patch('/profesor/horarios', [ProfesorPanelController::class, 'actualizarHorarios'])
    ->name('profesor.horarios.actualizar');

    // Directorio de profesores para alumnos.
    Route::get('/profesores', [
        ProfesorController::class,
        'index'
    ])->middleware('role:alumno')->name('profesores.index');

    Route::get('/profesores/{profesor}', [
        ProfesorController::class,
        'show'
    ])->middleware('role:alumno')->name('profesores.show');

    // Perfil personal de Breeze.
    Route::get('/profile', [
        ProfileController::class,
        'edit'
    ])->name('profile.edit');

    Route::patch('/profile', [
        ProfileController::class,
        'update'
    ])->name('profile.update');

    Route::delete('/profile', [
        ProfileController::class,
        'destroy'
    ])->name('profile.destroy');
});

    Route::middleware('auth')->group(function () {
        Route::post('/asistente/preguntar', [AsistenteController::class, 'preguntar'])
            ->middleware('throttle:20,1')
            ->name('asistente.preguntar');
    });

require __DIR__.'/auth.php';
