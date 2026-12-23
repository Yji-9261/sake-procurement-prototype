<?php

namespace Tests\Feature;

use App\Models\SakeBrand;
use App\Models\Store;
use App\Models\SwArea;
use App\Models\SwBrand;
use App\Models\SwBrewery;
use App\Models\SwFlavorTag;
use App\Services\SakeService;
use Database\Seeders\StoreSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SakeModelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.inventory' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'foreign_key_constraints' => true,
        ]]);
        DB::setDefaultConnection('inventory');
        $this->artisan('migrate', ['--database' => 'inventory'])->assertSuccessful();
    }

    public function test_stock_and_purchases_survive_soft_deletion(): void
    {
        $sake = SakeBrand::create(['number' => 1, 'name' => '限定酒']);
        app(SakeService::class)->addBottles($sake, 2, 720, 1500, '2026-12-01');
        $this->assertSame(2, $sake->fresh()->stock);
        $sake->delete();
        $this->assertSoftDeleted($sake);
        $this->assertSame(2, $sake->bottles()->count());
    }

    public function test_qr_is_unique_per_card_and_day_across_stores(): void
    {
        $sake = SakeBrand::create(['number' => 1, 'name' => '限定酒']);
        $this->seed(StoreSeeder::class);
        [$first, $second] = Store::orderBy('id')->get();
        $customer = DB::table('customers')->insertGetId(['name' => 'test', 'email' => 'test@example.com', 'password' => 'test']);
        $card = DB::table('cards')->insertGetId(['customer_id' => $customer, 'sake_brand_id' => $sake->id]);
        $row = ['card_id' => $card, 'store_id' => $first->id, 'source' => 'qr', 'drunk_on' => '2026-12-01'];
        $history = DB::table('drink_histories');
        $history->insert($row);
        $history->insert(['store_id' => null, 'drunk_on' => '2026-12-02'] + $row);
        $history->insert(['source' => 'manual'] + $row);
        $history->insert(['source' => 'manual'] + $row);
        $sake->delete();
        $this->assertSame(4, $history->count());
        $this->expectException(UniqueConstraintViolationException::class);
        $history->insert(['store_id' => $second->id] + $row);
    }

    public function test_reference_data_is_independent_of_local_products(): void
    {
        $area = SwArea::create(['id' => 0, 'name' => 'その他']);
        $brewery = SwBrewery::create(['id' => 3, 'sw_area_id' => 0, 'name' => '蔵元']);
        $brand = SwBrand::create(['id' => 7, 'sw_brewery_id' => 3, 'name' => '銘柄']);
        $flavor = SwFlavorTag::create(['id' => 9, 'tag' => '甘口']);
        Http::fake(['*' => Http::response(['flavorTags' => [['brandId' => 7, 'tagIds' => [9]]]])]);
        $this->artisan('app:get-brand-flavor-tag-command')->assertSuccessful();
        $this->artisan('app:get-brand-flavor-tag-command')->assertSuccessful();

        $sake = SakeBrand::create(['number' => 1, 'name' => '純米']);
        $sake->update(['sw_brand_id' => 7, 'flavor' => '軽快']);
        $this->assertTrue($sake->brand->brewery->area->is($area));
        $this->assertTrue($area->breweries->sole()->is($brewery));
        $this->assertTrue($brewery->brands->sole()->is($brand));
        $this->assertTrue($brand->sakes->sole()->is($sake));
        $this->assertTrue($brand->flavors->sole()->is($flavor));
        $this->assertTrue($flavor->brands->sole()->is($brand));
        $brand->delete();
        $this->assertNull($sake->fresh()->brand);
        $this->assertSame('軽快', $sake->fresh()->flavor);
    }
}
