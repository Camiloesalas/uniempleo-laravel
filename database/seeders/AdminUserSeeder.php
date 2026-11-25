<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = strtolower(trim((string) env('ADMIN_EMAIL', 'admin@unicolombo.edu.co')));
        $password = (string) env('ADMIN_PASSWORD', 'AdminUniempleo2026!');

        $admin = Usuario::whereRaw('LOWER(email) = ?', [$email])->first() ?? new Usuario();
        $admin->email = $email;
        $admin->nombres = 'Administrador';
        $admin->apellidos = 'Uniempleo';
        $admin->password_hash = Hash::make($password);
        $admin->tipo = 'admin';
        $admin->activo = true;
        $admin->save();
    }
}

