<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UsuariosSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'allen@gmail.com'],
            [
                'name' => 'Alejandro Reyes Chávez',
                'password' => Hash::make('allen123'),
                'rol' => 'alumno',
            ]
        );

        User::updateOrCreate(
            ['email' => 'postis@gmail.com'],
            [
                'name' => 'Pamela Bibiano Chapuli',
                'password' => Hash::make('postis123'),
                'rol' => 'alumno',
            ]
        );

        User::updateOrCreate(
            ['email' => 'pugberto@gmail.com'],
            [
                'name' => 'Roberto Bibiano Reyes',
                'password' => Hash::make('pugberto123'),
                'rol' => 'profesor',
            ]
        );

        
        User::updateOrCreate(
            ['email' => 'taiga@gmail.com'],
            [
                'name' => 'Rosa Ramirez Ramos',
                'password' => Hash::make('taiga123'),
                'rol' => 'profesor',
            ]
        );
    }
}
