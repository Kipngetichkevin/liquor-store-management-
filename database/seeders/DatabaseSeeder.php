<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(AdminUserSeeder::class);

        // Example stock, only for a new, empty shop.
        if (! Category::exists()) {
            $this->call([CategorySeeder::class, ProductSeeder::class]);
        }
    }
}
