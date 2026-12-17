<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoPartnerAccountsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        foreach ([
            'partner1@interia.test' => ['name' => 'Partner 1 – zákazník', 'role' => UserRole::Partner],
            'sprostredkovatel@interia.test' => [
                'name' => 'Partner – sprostredkovateľ',
                'role' => UserRole::Customer,
                'is_intermediary' => true,
                'intermediary_terms' => 'Modelová dohoda: sprostredkovanie objednávok porezu.',
                'intermediary_reward' => 'Modelová odmena: pevná suma podľa dohody za dokončenú objednávku.',
                'allows_cutting_configurator' => true,
            ],
        ] as $email => $profile) {
            User::firstOrCreate(['email' => $email], $profile + [
                'password' => Str::password(),
                'email_verified_at' => now(),
            ]);
        }
    }
}
