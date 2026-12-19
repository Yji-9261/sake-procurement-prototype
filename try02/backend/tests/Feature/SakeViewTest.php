<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Sake;
use App\Models\User;
use Database\Seeders\SakeSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SakeViewTest extends TestCase
{
    public function test_login_shows_brand_without_inventory_actions(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('class="home-link"', false)
            ->assertDontSee('id="inventory-menu"', false)->assertDontSee('id="logout"', false);
    }

    public function test_inventory_pages_require_login(): void
    {
        foreach (['/home', '/sakes/create', '/sakes/1/edit', '/sakes/receipt'] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    private function seedInventory(): void
    {
        config(['database.connections.views' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::setDefaultConnection('views');
        $this->artisan('migrate', ['--database' => 'views'])->assertSuccessful();
        $this->seed(SakeSeeder::class);

        $this->actingAs((new User)->forceFill(['id' => 42]));
    }

    public function test_product_number_dropdown_on_create_and_edit(): void
    {
        $this->seedInventory();

        $this->get('/sakes/create')->assertOk()
            ->assertViewHas('productsByNo', fn ($products) => $products[1]['price'] === 5500
                && $products[1]['ml'] === 1800 && $products[9]['ml'] === 720
                && $products[8]['price'] === 2590 && ! isset($products[11]))
            ->assertSeeInOrder([
                '<select name="no"', '>自動</option>', '>001　獺祭 磨き三割九分（1800ml）</option>',
                '>009　獺祭 磨き三割九分（720ml）</option>', '>999</option>', '</select>', '<fieldset id="arrivalFields">',
            ], false);

        $this->get('/sakes/1/edit')->assertOk()
            ->assertSee('<select name="no"', false)
            ->assertSee('value="1" selected>001　獺祭 磨き三割九分（1800ml）</option>', false)
            ->assertSee('002　田酒（1800ml）')
            ->assertDontSee('>自動</option>', false);

        $this->from('/sakes/1/edit')->put('/sakes/1', ['no' => '012'])
            ->assertSessionHasErrors('name');
        $this->get('/sakes/1/edit')->assertSee('value="12" selected>012</option>', false);
    }

    public function test_save_registers_a_product_and_adds_bottles_to_stock(): void
    {
        $this->seedInventory();
        $url = route('sakes.store');
        $this->get('/sakes/create')->assertOk()->assertSee('action="'.$url.'"', false)
            ->assertSee('type="submit"', false)->assertSee('保存');
        $data = [
            'no' => '', 'name' => '新銘柄', 'ml' => '720', 'region' => '新潟県',
            'brew' => '酒蔵', 'taste' => '辛口', 'qty' => '2', 'day' => '2026-12-14', 'price' => '1800',
        ];
        $this->post($url, $data)->assertSessionHasNoErrors()->assertRedirect(route('sakes.index'));
        $sake = Sake::where('no', 11)->sole();
        $this->assertSame(2, $sake->bottles()->whereRelation('store', 'name', 'ストック')->count());
        $data['no'] = 11;
        $data['price'] = 1900;
        $this->post($url, $data)->assertSessionHasNoErrors()->assertRedirect(route('sakes.index'));
        $this->assertDatabaseCount('sakes', 11);
        $this->assertSame(4, $sake->bottles()->count());
        $this->assertSame(1900, $sake->latestBottle->purchase_price);
        $data['taste'] = '甘口';
        $this->post($url, $data)->assertSessionHasNoErrors()->assertRedirect(route('sakes.index'));
        $this->assertDatabaseCount('sakes', 11);
        $this->assertSame(6, $sake->bottles()->count());
        $this->assertSame('甘口', $sake->fresh()->flavor);
    }

    public function test_edit_location_stock(): void
    {
        $this->seedInventory();
        $sake = Sake::findOrFail(1);
        $sake->update(['area_name' => null, 'brewery_name' => null, 'flavor' => null]);
        $url = '/sakes/1/edit';
        $before = ['本店' => 1, '2号店' => 1, 'ストック' => 2];
        $this->get($url)->assertOk()->assertDontSee('日本酒仕入れ管理')->assertDontSee('現在庫')
            ->assertSeeInOrder(['stock[本店]', 'stock[2号店]', 'stock[ストック]', 'name="name"'], false)
            ->assertViewHas('stock', fn ($stock) => $stock->all() === $before);
        $data = ['name' => $sake->name, 'no' => 1, 'ml' => 1800, 'originalStock' => $before,
            'stock' => ['本店' => 3, '2号店' => 1, 'ストック' => 0]];
        $this->put('/sakes/1', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('bottles', 34);
        $this->get($url)->assertViewHas('stock', fn ($stock) => $stock->all() === $data['stock']);
        $this->put('/sakes/1', $data)->assertSessionHasErrors('stock');
        $data['originalStock'] = $data['stock'];
        $data['stock']['2号店'] = 3;
        $this->put('/sakes/1', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('bottles', 36);
        $this->assertSame(5500, $sake->bottles()->latest('id')->first()->purchase_price);
        $data['originalStock'] = $data['stock'];
        $data['stock']['本店'] = 0;
        $this->put('/sakes/1', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('bottles', 36);
        $this->get($url)->assertViewHas('stock', fn ($stock) => $stock->all() === $data['stock']);
        $data['stock']['本店'] = -1;
        $this->put('/sakes/1', $data)->assertSessionHasErrors('stock.本店');
    }

    public function test_edit_form_updates_only_the_selected_product(): void
    {
        $this->seedInventory();
        $url = route('sakes.update', 1);
        $this->get('/sakes/1/edit')->assertOk()
            ->assertSee('action="'.$url.'"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('name="_token"', false);

        $data = [
            '_method' => 'PUT', 'no' => '001', 'name' => '編集した銘柄', 'ml' => 900,
            'region' => '山口県', 'brew' => '蔵元', 'taste' => '甘口', 'memo' => '冷酒',
            'glass_price' => 0, 'go_price' => '', 'market_glass_price' => 950, 'my_glass_price' => 800,
        ];
        $this->post($url, $data)->assertSessionHasNoErrors()->assertRedirect(route('sakes.index'));
        $this->assertDatabaseHas('sakes', [
            'id' => 1, 'name' => '編集した銘柄', 'capacity' => 900, 'brewery_name' => '蔵元',
            'flavor' => '甘口', 'comment' => '冷酒', 'glass_price' => 0, 'go_price' => null,
        ]);
        $this->get('/home')->assertSee('編集した銘柄')->assertSee('商品情報を更新しました。');

        $data['no'] = '002';
        $this->from('/sakes/1/edit')->post($url, $data)->assertRedirect('/sakes/1/edit')
            ->assertSessionHasErrors('no')->assertSessionHasInput('name', '編集した銘柄');
        $data['no'] = '012';
        $this->post($url, $data)->assertSessionHasNoErrors()->assertRedirect(route('sakes.index'));
        $this->assertDatabaseHas('sakes', ['id' => 1, 'no' => 12]);
        $this->assertDatabaseHas('sakes', ['id' => 2, 'no' => 2, 'name' => '田酒']);
        $this->assertDatabaseCount('sakes', 10);
        $this->assertDatabaseCount('bottles', 34);
    }

    public function test_prefecture_options_and_validation(): void
    {
        $this->seedInventory();
        $this->assertCount(47, array_unique(Area::ALL_AREA));
        $this->get('/sakes/create')->assertOk()->assertSeeInOrder([
            '<select name="region"', '>北海道</option>', '>東京都</option>', '>沖縄県</option>',
        ], false);
        $this->get('/sakes/1/edit')->assertOk()->assertSee('value="山口県" selected', false);
        $this->post(route('sakes.store'), ['region' => '東京都外'])->assertSessionHasErrors('region');
        $this->put('/sakes/1', ['region' => '海外'])->assertSessionHasErrors('region');
    }

    public function test_inventory_headers_toggle_server_side_sorting(): void
    {
        $this->seedInventory();

        $this->get('/home')->assertOk()
            ->assertSee('method="GET" action="'.route('sakes.index').'"', false)
            ->assertSee('name="number" value="desc"', false);

        foreach (['number', 'name', 'area', 'stock', 'purchaseDate', 'purchasePrice'] as $key) {
            foreach (['asc' => 'desc', 'desc' => 'asc'] as $direction => $next) {
                $response = $this->get(route('sakes.index', [$key => $direction]))->assertOk()
                    ->assertSee('name="'.$key.'" value="'.$next.'"', false);

                $values = $response->viewData('products')->map(fn ($sake) => match ($key) {
                    'number' => $sake->no,
                    'area' => array_search($sake->area_name, Area::ALL_AREA, true),
                    'purchaseDate' => $sake->latestBottle?->purchased_on,
                    'purchasePrice' => $sake->latestBottle?->purchase_price,
                    default => $sake->$key,
                });
                $expected = $direction === 'asc' ? $values->sort() : $values->sortDesc();
                $this->assertSame($expected->values()->all(), $values->all(), "$key $direction");
            }
        }
    }

    public function test_inventory_pages_render_independently(): void
    {
        $this->seedInventory();

        foreach ([
            ['/home', 'index', 'inventoryList'],
            ['/sakes/create', 'create', 'arrival'],
            ['/sakes/1/edit', 'edit', 'stockPanel'],
            ['/sakes/receipt', 'receipt_ocr', 'camera-modal'],
        ] as [$path, $page, $element]) {
            $response = $this->get($path)->assertOk()->assertViewIs('sakes.'.$page)
                ->assertSee('id="'.$element.'"', false)
                ->assertSee('id="inventory-menu"', false)
                ->assertSee('id="arrival-menu"', false)
                ->assertSee('メニュー作成')
                ->assertSee(route('logout'))
                ->assertDontSee('id="loginForm"', false);
            $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
            if ($page === 'edit') {
                $response->assertDontSee('<script', false);
            }
            if ($page === 'index') {
                $response->assertViewHas('products', fn ($products) => $products->count() === 10
                    && $products[0]->stock === 4
                    && $products[0]->latestBottle->purchase_price === 5500
                    && $products[7]->stock === 0
                    && $products[7]->latestBottle->purchase_price === 2590)
                    ->assertSee('href="'.route('sakes.edit', ['id' => 1]).'"', false)
                    ->assertSee('href="'.route('sakes.create').'"', false)
                    ->assertSee('href="'.route('sakes.receipt.index', ['mode' => 'camera']).'"', false)
                    ->assertSee('href="'.route('sakes.receipt.index', ['mode' => 'file']).'"', false);
            } else {
                $response->assertSee('href="'.route('sakes.index').'"', false);
                if ($page === 'edit') {
                    $response->assertSee('<h1 id="editorTitle">獺祭 磨き三割九分 編集</h1>', false)
                        ->assertSee('華やか、甘口');
                }
                $response->assertDontSee('id="inventoryList"', false)->assertSee('一覧に戻る');
            }
        }
    }
}
