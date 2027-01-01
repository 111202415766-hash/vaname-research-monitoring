<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class InitialSeeder extends Seeder
{
    public function run()
    {
        $researchModel = model('App\Models\ResearchModel');
        if ($researchModel->first() === null) {
            $researchModel->insert([
                'title' => null,
                'description' => null,
                'start_date' => null,
                'is_active' => 1,
            ]);
        }

        $userModel = model('App\Models\UserModel');
        $username = env('VRMS_ADMIN_USERNAME') ?: 'researcher';
        $password = env('VRMS_ADMIN_PASSWORD');

        if ($password && $userModel->where('username', $username)->first() === null) {
            $userModel->insert([
                'username' => $username,
                'email' => null,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'display_name' => 'Peneliti',
                'is_active' => 1,
            ]);
        }
    }
}
