<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $this->createUser('Retechno Admin', 'admin', 'admin');
        $this->createUser('Studio Sirkular', 'seller', 'seller');
        $this->createUser('Suku Cadang Lab', 'seller2', 'seller');
        $this->createUser('Ari Santoso', 'buyer', 'buyer');

        for ($i = 1; $i <= 5; $i++) {
            $this->createUser(fake()->name(), 'member'.$i, 'buyer');
        }
    }

    private function createUser(string $name, string $username, string $role): void
    {
        $user = new User();
        $user->name = $name;
        $user->username = $username;
        $user->email = $username.'@retechno.test';
        $user->password = 'retechno123';
        $user->role = $role;
        $user->save();
    }
}
