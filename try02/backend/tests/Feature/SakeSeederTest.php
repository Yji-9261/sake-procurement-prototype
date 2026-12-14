<?php

namespace Tests\Feature;

use App\Models\Bottle;
use Database\Seeders\SakeSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SakeSeederTest extends TestCase
{
    public function test_it_seeds_stock_and_history_without_duplicates(): void
    {
        config(['database.connections.samples' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
        DB::setDefaultConnection('samples');
        $this->artisan('migrate', ['--database' => 'samples'])->assertSuccessful();

        $this->seed(SakeSeeder::class);
        $this->seed(SakeSeeder::class);

        $this->assertDatabaseCount('sakes', 10);
        $this->assertDatabaseCount('stores', 3);
        $this->assertDatabaseCount('bottles', 34);
        $this->assertDatabaseCount('sw_brands', 0);
        $this->assertSame(10, Bottle::whereNotNull('finished_at')->count());

        foreach (['ストック' => 11, '本店' => 6, '2号店' => 7] as $name => $quantity) {
            $this->assertSame($quantity, Bottle::inStock()->whereRelation('store', 'name', $name)->count());
        }
    }
}
