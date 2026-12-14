<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Brand;
use App\Models\Brewery;
use App\Models\Flavor;
use App\Models\Sake;
use App\Models\Store;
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

    public function test_opened_bottles_count_as_stock_and_finished_bottles_remain_in_history(): void
    {
        $sake = Sake::create(['no' => 1, 'name' => '限定酒', 'capacity' => 720]);
        $store = Store::create(['name' => '本店']);
        $purchase = ['store_id' => $store->id, 'purchase_price' => 1500, 'purchased_on' => '2026-12-01'];
        $opened = $sake->bottles()->create($purchase + ['opened_at' => '2026-12-02']);
        $sake->bottles()->create($purchase + ['finished_at' => '2026-12-03']);

        $this->assertNull($sake->brand);
        $this->assertSame(2, $sake->bottles()->count());
        $this->assertTrue($sake->bottles()->inStock()->sole()->is($opened));
        $bottle = $store->bottles()->inStock()->sole();
        $this->assertTrue($bottle->sake->is($sake));
        $this->assertTrue($bottle->store->is($store));
        $this->assertSame('2026-12-01', $bottle->purchased_on->toDateString());
        $this->assertSame('2026-12-02', $bottle->opened_at->toDateString());
    }

    public function test_reference_data_is_independent_of_local_products(): void
    {
        $area = Area::create(['id' => 0, 'name' => 'その他']);
        $brewery = Brewery::create(['id' => 3, 'area_id' => 0, 'name' => '蔵元']);
        $brand = Brand::create(['id' => 7, 'brewery_id' => 3, 'name' => '銘柄']);
        $flavor = Flavor::create(['id' => 9, 'tag' => '甘口']);
        Http::fake(['*' => Http::response(['flavorTags' => [['brandId' => 7, 'tagIds' => [9]]]])]);
        $this->artisan('app:get-brand-flavor-tag-command')->assertSuccessful();
        $this->artisan('app:get-brand-flavor-tag-command')->assertSuccessful();

        $sake = Sake::create(['sw_brand_id' => 7, 'no' => 1, 'name' => '純米', 'capacity' => 720, 'flavor' => '軽快']);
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
