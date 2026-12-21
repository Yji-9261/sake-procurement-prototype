<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Brand;
use App\Models\Brewery;
use App\Models\Flavor;
use App\Models\Sake;
use App\Models\Store;
use App\Services\SakeService;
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

    public function test_sale_status_and_history_follow_stock_and_soft_deletion(): void
    {
        $sake = Sake::create(['number' => 1, 'name' => '限定酒']);
        $store = Store::create(['name' => '本店']);
        $stock = Store::create(['name' => 'ストック', 'type' => 1]);
        $statuses = DB::table('store_sale_statuses');
        $this->assertSame('販売終了', $statuses->sole()->sale_status);
        $service = app(SakeService::class);
        $service->addBottles($sake, 2, 720, 1500, '2026-12-01', $stock->id);
        $this->assertSame('入荷予定', $statuses->sole()->sale_status);
        $sake->stocks()->create(['store_id' => $store->id, 'quantity' => 1]);
        $this->assertSame('販売中', $statuses->sole()->sale_status);
        $sake->delete();
        $this->assertFalse($statuses->exists());
        $this->assertSame(2, $sake->bottles()->count());
    }

    public function test_qr_is_unique_per_card_and_day_across_stores(): void
    {
        $sake = Sake::create(['number' => 1, 'name' => '限定酒']);
        $first = Store::create(['name' => '本店']);
        $second = Store::create(['name' => '2号店']);
        $customer = DB::table('customers')->insertGetId(['name' => 'test', 'email' => 'test@example.com', 'password' => 'test']);
        $card = DB::table('cards')->insertGetId(['customer_id' => $customer, 'sake_brand_id' => $sake->id]);
        $row = ['card_id' => $card, 'store_id' => $first->id, 'source' => 'qr', 'drunk_on' => '2026-12-01'];
        $history = DB::table('drink_histories');
        $history->insert($row);
        $history->insert(['drunk_on' => '2026-12-02'] + $row);
        $history->insert(['source' => 'manual'] + $row);
        $history->insert(['source' => 'manual'] + $row);
        $sake->delete();
        $this->assertSame(4, $history->count());
        $this->expectException(UniqueConstraintViolationException::class);
        $history->insert(['store_id' => $second->id] + $row);
    }

    public function test_reference_data_is_independent_of_local_products(): void
    {
        $area = Area::create(['id' => 0, 'name' => 'その他']);
        $brewery = Brewery::create(['id' => 3, 'sw_area_id' => 0, 'name' => '蔵元']);
        $brand = Brand::create(['id' => 7, 'sw_brewery_id' => 3, 'name' => '銘柄']);
        $flavor = Flavor::create(['id' => 9, 'tag' => '甘口']);
        Http::fake(['*' => Http::response(['flavorTags' => [['brandId' => 7, 'tagIds' => [9]]]])]);
        $this->artisan('app:get-brand-flavor-tag-command')->assertSuccessful();
        $this->artisan('app:get-brand-flavor-tag-command')->assertSuccessful();

        $sake = Sake::create(['number' => 1, 'name' => '純米']);
        $sake->menu()->create(['sw_brand_id' => 7, 'flavor' => '軽快']);
        $this->assertTrue($sake->menu->brand->brewery->area->is($area));
        $this->assertTrue($area->breweries->sole()->is($brewery));
        $this->assertTrue($brewery->brands->sole()->is($brand));
        $this->assertTrue($brand->menus->sole()->is($sake->menu));
        $this->assertTrue($brand->flavors->sole()->is($flavor));
        $this->assertTrue($flavor->brands->sole()->is($brand));
        $brand->delete();
        $this->assertNull($sake->fresh()->menu->brand);
        $this->assertSame('軽快', $sake->fresh()->menu->flavor);
    }
}
