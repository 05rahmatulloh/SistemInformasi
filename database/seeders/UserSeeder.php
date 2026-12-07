<?php
namespace Database\Seeders;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder {
    public function run(): void {
        foreach ([
            ['Admin Fakultas',   'admin@demo.test',    'admin'],
            ['Penilai 1',        'penilai@demo.test',  'penilai'],
            ['Pimpinan Fakultas','pimpinan@demo.test', 'pimpinan'],
        ] as [$name, $email, $role]) {
            User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => 'password', 'role' => $role]);
        }
    }
}
