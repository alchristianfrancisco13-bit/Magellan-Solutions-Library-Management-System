<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Computer Science', 'description' => 'Programming, software architecture, databases, and systems engineering.'],
            ['name' => 'Fiction', 'description' => 'Classic and contemporary novels and literary fiction.'],
            ['name' => 'Science & Math', 'description' => 'Physics, mathematics, biology, and scientific inquiry.'],
            ['name' => 'History', 'description' => 'World history, biographies, and historical analysis.'],
            ['name' => 'Business & Economics', 'description' => 'Management, finance, entrepreneurship, and economics.'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['slug' => Str::slug($category['name'])],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                ],
            );
        }
    }
}
