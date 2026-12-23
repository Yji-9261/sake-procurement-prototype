<?php

namespace Tests\Feature;

use App\Models\SakeBrand;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\SakeSeeder;
use Database\Seeders\StoreSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MenuTest extends TestCase
{
    public function test_menu_shows_create_before_save_and_searches_products(): void
    {
        $this->getJson('/sakes/menu/suggestions?q=酒')->assertUnauthorized();
        $this->get('/sakes/menu')->assertRedirect(route('login'));
        config(['database.connections.menu' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::setDefaultConnection('menu');
        $this->artisan('migrate', ['--database' => 'menu'])->assertSuccessful();
        $this->seed([StoreSeeder::class, SakeSeeder::class]);
        $this->actingAs((new User)->forceFill(['id' => 42]));
        $response = $this->get('/sakes/menu')->assertOk()->assertSee('ストック増減')
            ->assertDontSee('在庫から一括追加')->assertDontSee('[data-stock]')->assertSee('await saveMenu(rows, items)')
            ->assertSeeInOrder(['>メニュー作成</button>', '>保存</button>'], false)
            ->assertDontSee('CSVダウンロード')->assertSee('PDF下部の注意書き');
        $this->assertSame(Store::orderBy('id')->pluck('name')->all(), array_values($response->viewData('stores')));
        $response->assertSeeInOrder(['No', '日本酒名', '産地', 'フレーバー', 'コメント', '合う料理', 'グラス価格', '1合価格'])
            ->assertSee('行を追加')->assertSee('name="food_pairing"', false);
        $this->getJson('/sakes/menu/suggestions?q=祭')->assertOk()
            ->assertJsonPath('exact', false)
            ->assertJsonPath('items.0', fn ($item) => array_values($item) === [
                '001', '獺祭 磨き三割九分', '山口県', '華やか、甘口', '一覧表示用のサンプル', null, 850, 1600,
            ]);
        $this->getJson('/sakes/menu/suggestions?q='.urlencode('田　酒'))->assertOk()
            ->assertJsonPath('exact', true)->assertJsonPath('items.0.number', '002');
        $this->getJson('/sakes/menu/suggestions?q=%25')->assertOk()->assertJsonCount(0, 'items');
        DB::table('sake_brands')->where('number', 2)->update(['deleted_at' => now()]);
        $this->getJson('/sakes/menu/suggestions?q=田酒')->assertOk()->assertJsonCount(0, 'items');
        $response->assertSee('data-move="up"', false)->assertSee('data-move="down"', false);
    }

    public function test_menu_adjusts_shared_stock_once_and_rolls_back_all_shortages(): void
    {
        config(['database.connections.menu' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::setDefaultConnection('menu');
        $this->artisan('migrate', ['--database' => 'menu'])->assertSuccessful();
        $this->seed([StoreSeeder::class, SakeSeeder::class]);
        $this->actingAs((new User)->forceFill(['id' => 42]));
        $url = '/sakes/menu/1';
        $first = SakeBrand::where('number', 1)->sole();
        $second = SakeBrand::where('number', 2)->sole();
        $start = $first->stock;
        $row = ['number' => null, 'area_name' => null, 'flavor' => null, 'comment' => null,
            'food_pairing' => null, 'glass_price' => null, 'go_price' => null];
        $data = ['revision' => 0, 'note' => null,
            'items' => [['name' => $first->name] + $row, ['name' => $second->name] + $row],
            'adjustment' => ['items' => [
                ['name' => $first->name, 'delta' => -1],
                ['name' => '田　酒', 'delta' => -1],
            ]],
        ];
        $this->putJson($url, $data)->assertJsonValidationErrors('stock');
        $this->assertSame($start, $first->fresh()->stock);
        $data['adjustment']['items'][1]['delta'] = 2;
        $data['adjustment']['items'][] = ['name' => '田酒', 'delta' => -1];
        $this->putJson($url, $data)->assertOk();
        $this->putJson($url, $data)->assertConflict();
        $this->assertSame($start - 1, $first->fresh()->stock);
        $this->assertSame(1, $second->fresh()->stock);
        $data['revision'] = 1;
        $data['adjustment']['items'][1]['name'] = '未登録銘柄';
        $this->putJson($url, $data)->assertJsonValidationErrors('stock');
        $this->assertSame($start - 1, $first->fresh()->stock);
    }

    public function test_glass_price_suggestions_rank_by_distance_then_number(): void
    {
        config(['database.connections.menu' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::setDefaultConnection('menu');
        $this->artisan('migrate', ['--database' => 'menu'])->assertSuccessful();
        $this->actingAs((new User)->forceFill(['id' => 42]));

        foreach ([1 => 800, 2 => 600, 3 => 700, 4 => null, 5 => 0, 6 => 700, 7 => 690] as $number => $price) {
            $sake = SakeBrand::create(['number' => $number, 'name' => '銘柄'.$number]);
            $sake->update(['glass_price' => $price, 'my_glass_price' => 700, 'food_pairing' => '刺身']);
            if ($number === 6) {
                $sake->delete();
            }
        }

        $url = '/sakes/menu/suggestions?glass_price=';
        $response = $this->getJson($url.'700')->assertOk()
            ->assertJsonPath('exact', false)->assertJsonPath('items.0.food_pairing', '刺身');
        $this->assertSame(['003', '007', '001', '002', '005'], array_column($response->json('items'), 'number'));
        $this->getJson($url.'0')->assertOk()->assertJsonPath('items.0.glass_price', 0);
        $this->getJson($url.'-1')->assertUnprocessable();
        $this->getJson($url.'700&q=酒')->assertUnprocessable();
    }

    public function test_saved_menus_restore_the_last_version_for_each_shop(): void
    {
        config(['database.connections.menu' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
        DB::setDefaultConnection('menu');
        $this->artisan('migrate', ['--database' => 'menu'])->assertSuccessful();
        $this->seed(StoreSeeder::class);
        [$first, $second] = Store::orderBy('id')->get();
        $url = '/sakes/menu/';
        $this->putJson($url.$first->id, [])->assertUnauthorized();
        $this->actingAs((new User)->forceFill(['id' => 42]));
        $item = [
            'number' => '007', 'name' => '田酒', 'area_name' => '青森県', 'flavor' => '辛口',
            'comment' => '手入力', 'food_pairing' => '刺身', 'glass_price' => '0', 'go_price' => null,
        ];
        $payload = ['revision' => 0, 'items' => [$item, ['name' => '別の銘柄'] + $item], 'note' => '本日のおすすめ'];
        $this->putJson($url.'999', $payload)->assertNotFound();
        $this->putJson($url.$first->id, $payload)->assertOk()->assertJsonPath('revision', 1);
        $this->putJson($url.$second->id, ['note' => $second->name.'用', 'items' => [$item]] + $payload)->assertOk();
        $this->putJson($url.$first->id, $payload)->assertConflict();
        $response = $this->get('/sakes/menu')->assertOk()->assertSee('id="menu-store"', false)
            ->assertSee('data-save=', false)->assertDontSee('>ストック</option>', false);
        $saved = $response->viewData('saved');
        $this->assertEquals($payload['items'], $saved[$first->id]['items']);
        $this->assertSame('007', $saved[$first->id]['items'][0]['number']);
        $this->assertSame('本日のおすすめ', $saved[$first->id]['note']);
        $this->assertSame($second->name.'用', $saved[$second->id]['note']);
        $this->putJson($url.$first->id, ['revision' => 1, 'items' => [], 'note' => null])
            ->assertOk()->assertJsonPath('revision', 2);
        $this->assertDatabaseCount('store_menus', 2);
        $this->assertDatabaseCount('sake_brands', 0);
        $this->assertDatabaseCount('store_menu_items', 1);
        $brand = SakeBrand::create(['number' => 42, 'name' => '田　酒']);
        $this->assertSame($brand->id, DB::table('store_menu_items')->sole()->sake_brand_id);
    }
}
