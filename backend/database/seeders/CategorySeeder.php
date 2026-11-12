<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['name' => 'Lost & Found',   'slug' => 'lost-found'],
            ['name' => 'Skill Swap',     'slug' => 'skill-swap'],
            ['name' => 'Boarding Place', 'slug' => 'boarding'],
        ];

        
        foreach ($rows as $row) {
            Category::updateOrCreate(['slug' => $row['slug']], $row);
        }
    }
}