<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SakeSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MenuTest extends TestCase
{
    public function test_menu_lists_each_stocked_product_once_per_shop(): void
    {
        $this->get('/sakes/menu')->assertRedirect(route('login'));
        config(['database.connections.menu' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::setDefaultConnection('menu');
        $this->artisan('migrate', ['--database' => 'menu'])->assertSuccessful();
        $this->seed(SakeSeeder::class);
        $this->actingAs((new User)->forceFill(['id' => 42]));
        $response = $this->get('/sakes/menu')->assertOk()->assertSee('CSVダウンロード');
        $menus = $response->viewData('menus');
        $this->assertSame(['１号店', '２号店'], array_keys($menus));
        $this->assertSame(['001', '002', '004', '006', '009'], array_column($menus['１号店'], 0));
        $this->assertSame(['001', '002', '005', '006', '007', '010'], array_column($menus['２号店'], 0));
        $this->assertSame(['001', '獺祭 磨き三割九分', '一覧表示用のサンプル', '華やか、甘口', 850, 1600], $menus['１号店'][0]);
        $response->assertSee('data-move="up"', false)->assertSee('data-move="down"', false);
    }
}
