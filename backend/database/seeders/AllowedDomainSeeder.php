<?php

namespace Database\Seeders;

use App\Models\AllowedDomain;
use Illuminate\Database\Seeder;

class AllowedDomainSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            // Fake domain for local testing (Mailpit accepts any address)
            ['domain' => 'student.test', 'university_name' => 'Demo University'],
            // Add your real university domains here later, e.g.
            // ['domain' => 'example.ac.xx', 'university_name' => 'Example University'],
        ];

        foreach ($rows as $row) {
            AllowedDomain::updateOrCreate(['domain' => $row['domain']], $row);
        }
    }
}