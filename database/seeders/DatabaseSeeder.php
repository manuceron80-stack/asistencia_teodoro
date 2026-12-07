<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Catálogos + datos ficticios de demostración (ambos idempotentes). Solo para entorno local. */
    public function run(): void
    {
        $this->call([CatalogosSeeder::class, DemoSeeder::class]);
    }
}
