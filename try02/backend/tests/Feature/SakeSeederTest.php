<?php

namespace Tests\Feature;

use App\Models\Store;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SakeSeederTest extends TestCase
{
    public function test_it_seeds_stock_and_history_without_duplicates(): void
    {
        config(['database.connections.samples' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
        DB::setDefaultConnection('samples');
        $this->artisan('migrate', ['--database' => 'samples'])->assertSuccessful();

        $this->seed(DatabaseSeeder::class);
        DB::table('users')->update(['name' => '変更済み']);
        DB::table('sake_brands')->where('number', 1)->update(['deleted_at' => now()]);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame('変更済み', DB::table('users')->sole()->name);
        $this->assertNotNull(DB::table('sake_brands')->where('number', 1)->value('deleted_at'));

        $this->assertDatabaseCount('sake_brands', 9);
        $this->assertDatabaseCount('stores', 3);
        $this->assertDatabaseCount('sake_purchases', 34);
        $this->assertDatabaseCount('sw_brands', 0);
        $this->assertSame(24, DB::table('sake_stores')->sum('quantity'));

        foreach (['ストック' => 11, '本店' => 6, '2号店' => 7] as $name => $quantity) {
            $this->assertSame($quantity, Store::where('name', $name)->sole()->stocks()->sum('quantity'));
        }
    }
}
