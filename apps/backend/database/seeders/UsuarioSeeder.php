<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

// Backwards-compatible command name; accounts now come from deployment settings.
class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DeploymentAdminSeeder::class);
    }
}
