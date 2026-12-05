<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DeploymentAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('deployment.admin_email');
        $password = config('deployment.admin_password');
        if (! $email || ! $password) {
            return;
        }
        // Re-running deployment never changes an existing account or password.
        if (User::where('email', $email)->exists()) {
            return;
        }
        $user = User::create([
            'nombre' => 'Administrador',
            'apellido' => config('deployment.business_name'),
            'email' => $email,
            'telefono' => '',
            'password' => Hash::make($password),
            'es_super_admin' => true,
            'rol' => 'super_admin',
            'permisos' => [],
        ]);
        $user->assignRole('super_admin');
    }
}
