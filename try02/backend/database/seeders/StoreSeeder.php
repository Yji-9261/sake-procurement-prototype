<?php

namespace Database\Seeders;

use App\Models\Store;
use Illuminate\Database\Seeder;

class StoreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Store::updateOrCreate(['id' => Store::MAIN_STORE_ID], ['name' => '酒の地図']);
        Store::updateOrCreate(['id' => 2], ['name' => '異な味な']);
    }
}
