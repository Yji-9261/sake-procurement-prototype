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
        $this->artisan('migrate:fresh', ['--database' => 'samples', '--seed' => true])->assertSuccessful();
        $this->assertSame(120, DB::table('sake_brands')->where('name', 'like', 'ページ確認酒%')->count());
        DB::table('users')->update(['name' => '変更済み']);
        DB::table('sake_brands')->where('number', 1)->update(['deleted_at' => now()]);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame('変更済み', DB::table('users')->sole()->name);
        $this->assertNotNull(DB::table('sake_brands')->where('number', 1)->value('deleted_at'));

        $this->assertDatabaseCount('sake_brands', 129);
        $this->assertSame([1 => '酒の地図', 2 => '異な味な'], Store::orderBy('id')->pluck('name', 'id')->all());
        $this->assertDatabaseCount('sake_purchases', 34);
        $this->assertDatabaseCount('sw_brands', 0);
        $this->assertSame(11, DB::table('sake_brands')->sum('stock'));
        Store::findOrFail(Store::MAIN_STORE_ID)->update(['name' => '改名後の店舗']);
        $this->assertSame([1 => '改名後の店舗', 2 => '異な味な'], Store::shopLabels());
    }
}
