<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Exception;

class ControlProfesoresSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            // ==========================================
            // 1. GRUPOS
            // ==========================================

            DB::table('grupos')->updateOrInsert(
                ['nombre' => '10D'],
                [
                    'carrera' => 'Desarrollo de Software',
                    'semestre' => 10,
                    'turno' => 'Vespertino',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            DB::table('grupos')->updateOrInsert(
                ['nombre' => '10E'],
                [
                    'carrera' => 'Desarrollo de Software',
                    'semestre' => 10,
                    'turno' => 'Vespertino',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            $grupoD = DB::table('grupos')
                ->where('nombre', '10D')
                ->first();

            $grupoE = DB::table('grupos')
                ->where('nombre', '10E')
                ->first();

            if (!$grupoD || !$grupoE) {
                throw new Exception('No se encontraron los grupos 10D y 10E.');
            }


            // ==========================================
            // 2. ALUMNOS
            // ==========================================

            DB::table('users')->updateOrInsert(
                ['email' => 'postis@gmail.com'],
                [
                    'name' => 'Pamela Bibiano Chapuli',
                    'password' => Hash::make('postis123'),
                    'rol' => 'alumno',
                    'grupo_id' => $grupoD->id,
                    'profesor_id' => null,
                    'matricula' => '2311081826',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            DB::table('users')->updateOrInsert(
                ['email' => 'allen@gmail.com'],
                [
                    'name' => 'Alejandro Reyes Chávez',
                    'password' => Hash::make('allen123'),
                    'rol' => 'alumno',
                    'grupo_id' => $grupoE->id,
                    'profesor_id' => null,
                    'matricula' => '2311080494',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );


            // ==========================================
            // 3. CUENTAS DE LOS PROFESORES
            // ==========================================

            DB::table('users')->updateOrInsert(
                ['email' => 'pugberto@gmail.com'],
                [
                    'name' => 'Roberto Bibiano Reyes',
                    'password' => Hash::make('pugberto123'),
                    'rol' => 'profesor',
                    'grupo_id' => null,
                    'profesor_id' => null,
                    'matricula' => null,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            DB::table('users')->updateOrInsert(
                ['email' => 'taiga@gmail.com'],
                [
                    'name' => 'Rosa Ramirez Ramos',
                    'password' => Hash::make('taiga123'),
                    'rol' => 'profesor',
                    'grupo_id' => null,
                    'profesor_id' => null,
                    'matricula' => null,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );


            // ==========================================
            // 4. PROFESORES
            // ==========================================

            DB::table('profesores')->updateOrInsert(
                ['email' => 'pugberto@gmail.com'],
                [
                    'nombre' => 'Roberto Bibiano Reyes',
                    'departamento' => 'Tecnologías de la Información',
                    'oficina' => 'Edificio D5 - Cubo 13',
                    'entrada' => '14:00:00',
                    'salida' => '20:00:00',
                    'estatus' => 'libre',
                    'estatus_detalle' => 'Disponible',
                    'ubicacion' => 'Edificio D5 - Aula 211',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            DB::table('profesores')->updateOrInsert(
                ['email' => 'taiga@gmail.com'],
                [
                    'nombre' => 'Rosa Ramirez Ramos',
                    'departamento' => 'Tecnologías de la Información',
                    'oficina' => 'Edificio K5 - Oficina 29',
                    'entrada' => '14:00:00',
                    'salida' => '20:00:00',
                    'estatus' => 'libre',
                    'estatus_detalle' => 'Disponible',
                    'ubicacion' => 'Edificio K5 - Aula 103',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );


            // ==========================================
            // 5. RECUPERAR PROFESORES
            // ==========================================

            $pugberto = DB::table('profesores')
                ->where('email', 'pugberto@gmail.com')
                ->first();

            $taiga = DB::table('profesores')
                ->where('email', 'taiga@gmail.com')
                ->first();

            if (!$pugberto || !$taiga) {
                throw new Exception('No se encontraron los profesores.');
            }


            // ==========================================
            // 6. RELACIONAR CUENTAS CON PROFESORES
            // ==========================================

            DB::table('users')
                ->where('email', 'pugberto@gmail.com')
                ->update([
                    'profesor_id' => $pugberto->id,
                    'updated_at' => now(),
                ]);

            DB::table('users')
                ->where('email', 'taiga@gmail.com')
                ->update([
                    'profesor_id' => $taiga->id,
                    'updated_at' => now(),
                ]);


            // ==========================================
            // 7. MATERIAS
            // ==========================================

            $materiasData = [
                ['clave' => 'MAT101', 'nombre' => 'Matemáticas'],
                ['clave' => 'PROG101', 'nombre' => 'Integradora'],
                ['clave' => 'BD101', 'nombre' => 'Bases de Datos'],
                ['clave' => 'ING101', 'nombre' => 'Inglés'],
                ['clave' => 'WEB101', 'nombre' => 'Desarrollo Web'],
            ];

            foreach ($materiasData as $materia) {
                DB::table('materias')->updateOrInsert(
                    ['clave' => $materia['clave']],
                    [
                        'nombre' => $materia['nombre'],
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }

            // Recuperar materias

            $matematicas = DB::table('materias')
                ->where('clave', 'MAT101')->first();

            $integradora = DB::table('materias')
                ->where('clave', 'PROG101')->first();

            $basesDatos = DB::table('materias')
                ->where('clave', 'BD101')->first();

            $ingles = DB::table('materias')
                ->where('clave', 'ING101')->first();

            $desarrolloWeb = DB::table('materias')
                ->where('clave', 'WEB101')->first();

            if (
                !$matematicas ||
                !$integradora ||
                !$basesDatos ||
                !$ingles ||
                !$desarrolloWeb
            ) {
                throw new Exception('No se pudieron recuperar las cinco materias.');
            }


            // ==========================================
            // 8. ASIGNACIONES
            // ==========================================

            // Eliminar asignaciones anteriores de estos grupos.

            DB::table('asignaciones')
                ->whereIn('grupo_id', [
                    $grupoD->id,
                    $grupoE->id,
                ])
                ->delete();

            $asignaciones = [

                // ROBERTO - GRUPO 10D

                [
                    'grupo_id' => $grupoD->id,
                    'profesor_id' => $pugberto->id,
                    'materia_id' => $matematicas->id,
                ],

                [
                    'grupo_id' => $grupoD->id,
                    'profesor_id' => $pugberto->id,
                    'materia_id' => $integradora->id,
                ],

                [
                    'grupo_id' => $grupoD->id,
                    'profesor_id' => $pugberto->id,
                    'materia_id' => $basesDatos->id,
                ],

                [
                    'grupo_id' => $grupoD->id,
                    'profesor_id' => $pugberto->id,
                    'materia_id' => $ingles->id,
                ],

                [
                    'grupo_id' => $grupoD->id,
                    'profesor_id' => $pugberto->id,
                    'materia_id' => $desarrolloWeb->id,
                ],


                // ROSA - GRUPO 10E

                [
                    'grupo_id' => $grupoE->id,
                    'profesor_id' => $taiga->id,
                    'materia_id' => $matematicas->id,
                ],

                [
                    'grupo_id' => $grupoE->id,
                    'profesor_id' => $taiga->id,
                    'materia_id' => $integradora->id,
                ],

                [
                    'grupo_id' => $grupoE->id,
                    'profesor_id' => $taiga->id,
                    'materia_id' => $basesDatos->id,
                ],

                [
                    'grupo_id' => $grupoE->id,
                    'profesor_id' => $taiga->id,
                    'materia_id' => $ingles->id,
                ],

                [
                    'grupo_id' => $grupoE->id,
                    'profesor_id' => $taiga->id,
                    'materia_id' => $desarrolloWeb->id,
                ],

            ];

            foreach ($asignaciones as $asignacion) {
                DB::table('asignaciones')->insert([
                    'grupo_id' => $asignacion['grupo_id'],
                    'profesor_id' => $asignacion['profesor_id'],
                    'materia_id' => $asignacion['materia_id'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }


            // ==========================================
            // 9. HORARIOS DE ROBERTO - GRUPO 10D
            // ==========================================

            $horariosPugberto = [

                // LUNES

                [
                    'dia' => 'Lunes',
                    'materia' => 'Matemáticas',
                    'hora_inicio' => '14:00',
                    'hora_fin' => '15:30',
                    'edificio' => 'D5',
                    'aula' => '202',
                    'tipo' => 'clase',
                ],

                [
                    'dia' => 'Lunes',
                    'materia' => 'Integradora',
                    'hora_inicio' => '15:30',
                    'hora_fin' => '17:00',
                    'edificio' => 'K5',
                    'aula' => '201',
                    'tipo' => 'clase',
                ],

                [
                    'dia' => 'Lunes',
                    'materia' => 'Bases de Datos',
                    'hora_inicio' => '17:00',
                    'hora_fin' => '18:30',
                    'edificio' => 'D5',
                    'aula' => '105',
                    'tipo' => 'clase',
                ],

                // VIERNES

                [
                    'dia' => 'Viernes',
                    'materia' => 'Inglés',
                    'hora_inicio' => '14:00',
                    'hora_fin' => '16:00',
                    'edificio' => 'K5',
                    'aula' => '111',
                    'tipo' => 'clase',
                ],

                [
                    'dia' => 'Viernes',
                    'materia' => 'Desarrollo Web',
                    'hora_inicio' => '16:00',
                    'hora_fin' => '18:00',
                    'edificio' => 'D5',
                    'aula' => '203',
                    'tipo' => 'clase',
                ],

            ];


            // ==========================================
            // 10. HORARIOS DE ROSA - GRUPO 10E
            // ==========================================

            $horariosTaiga = [

                // LUNES

                [
                    'dia' => 'Lunes',
                    'materia' => 'Integradora',
                    'hora_inicio' => '14:00',
                    'hora_fin' => '15:30',
                    'edificio' => 'K5',
                    'aula' => '201',
                    'tipo' => 'clase',
                ],

                [
                    'dia' => 'Lunes',
                    'materia' => 'Matemáticas',
                    'hora_inicio' => '15:30',
                    'hora_fin' => '17:00',
                    'edificio' => 'D5',
                    'aula' => '202',
                    'tipo' => 'clase',
                ],

                [
                    'dia' => 'Lunes',
                    'materia' => 'Inglés',
                    'hora_inicio' => '17:00',
                    'hora_fin' => '18:30',
                    'edificio' => 'K5',
                    'aula' => '111',
                    'tipo' => 'clase',
                ],

                // VIERNES

                [
                    'dia' => 'Viernes',
                    'materia' => 'Desarrollo Web',
                    'hora_inicio' => '14:00',
                    'hora_fin' => '16:00',
                    'edificio' => 'K5',
                    'aula' => '202',
                    'tipo' => 'clase',
                ],

                [
                    'dia' => 'Viernes',
                    'materia' => 'Bases de Datos',
                    'hora_inicio' => '16:00',
                    'hora_fin' => '18:00',
                    'edificio' => 'D5',
                    'aula' => '105',
                    'tipo' => 'clase',
                ],

            ];

            // ==========================================
            // 11. GUARDAR HORARIOS
            // ==========================================

            // Eliminar horarios anteriores de estos profesores.
            DB::table('horarios_profesores')
                ->whereIn('profesor_id', [
                    $pugberto->id,
                    $taiga->id,
                ])
                ->delete();

            // Insertar los horarios incluyendo el grupo correspondiente.
            foreach ([
                [$pugberto->id, $horariosPugberto, $grupoD->nombre],
                [$taiga->id, $horariosTaiga, $grupoE->nombre],

            ] as [$profesorId, $horarios, $grupoNombre]) {

                foreach ($horarios as $horario) {

                    DB::table('horarios_profesores')->insert([
                        'profesor_id' => $profesorId,
                        'dia' => $horario['dia'],
                        'materia' => $horario['materia'],
                        'hora_inicio' => $horario['hora_inicio'],
                        'hora_fin' => $horario['hora_fin'],
                        'edificio' => $horario['edificio'],
                        'aula' => $horario['aula'],
                        'tipo' => $horario['tipo'],
                        'grupo' => $grupoNombre,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            // ==========================================
            // 12. CONFIRMACIÓN
            // ==========================================

            $this->command->info(
                'Datos de ControlProfesores registrados correctamente.'
            );

            $this->command->info(
                'Pamela -> Grupo 10D -> Roberto Bibiano Reyes'
            );

            $this->command->info(
                'Alejandro -> Grupo 10E -> Rosa Ramirez Ramos'
            );

            $this->command->info(
                'Roberto: 5 horarios (lunes y viernes).'
            );

            $this->command->info(
                'Rosa: 5 horarios (lunes y viernes).'
            );

            $this->command->info(
                'Total: 10 horarios registrados.'
            );

        });
    }
}
