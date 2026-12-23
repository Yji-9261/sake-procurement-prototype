<?php

namespace Tests\Feature;

use App\Models\SakeBrand;
use App\Models\Store;
use App\Models\SwArea;
use App\Models\User;
use Database\Seeders\SakeSeeder;
use Database\Seeders\StoreSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Testing\TextResponseFake;
use Tests\TestCase;

class SakeViewTest extends TestCase
{
    public function test_login_shows_brand_without_inventory_actions(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSeeInOrder(['href="/home"', '<svg', '酒帳', '</a>'], false)
            ->assertDontSee('id="inventory-menu"', false)->assertDontSee('id="logout"', false);
    }

    public function test_temporary_login_is_local_only_and_does_not_persist(): void
    {
        $this->seedInventory();
        $this->app['auth']->forgetGuards();
        $this->seed(UserSeeder::class);
        config(['auth.local_inventory_login' => true]);
        $this->app['env'] = 'production';
        $this->get('/home')->assertRedirect(route('login'));
        $this->app['env'] = 'local';
        $this->get('https://example.trycloudflare.com/home')->assertOk()
            ->assertSee('id="inventory-menu"', false)->assertDontSee('id="logout"', false);
        $this->get('/login')->assertRedirect('/home');
        $this->app['auth']->forgetGuards();
        config(['auth.local_inventory_login' => false]);
        $this->get('/home')->assertRedirect(route('login'));
    }

    public function test_inventory_pages_require_login(): void
    {
        foreach (['/home', '/sakes/create', '/sakes/1/edit', '/sakes/receipt', '/sakes/labels'] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    public function test_label_camera_uses_live_video_for_both_labels(): void
    {
        $response = $this->actingAs((new User)->forceFill(['id' => 42]))
            ->get('/sakes/labels')->assertOk()->assertViewIs('sakes.labels')
            ->assertSee('href="/sakes/labels"', false)->assertSeeInOrder(['表ラベル', '裏ラベル']);
        $response->assertSee('id="action-front"', false)->assertSee('id="action-back"', false)
            ->assertSee('<video autoplay muted playsinline>', false)->assertSee('撮影する')
            ->assertSee('ラベル登録')->assertDontSee('登録方法を変更')->assertSee('カメラ撮影')->assertSee('ファイル指定')
            ->assertSee('id="label-files" accept="image/*" multiple', false)->assertSee('ドラッグ＆ドロップ');
    }

    public function test_label_analysis_returns_candidates_and_only_selection_saves_images(): void
    {
        $this->seedInventory();
        $disk = Storage::fake('local');
        config(['services.gemini.model' => 'test', 'prism.providers.gemini.api_key' => 'fake']);
        $brand = SakeBrand::create(['number' => 9001, 'name' => 'Ａ 純米']);
        $similar = SakeBrand::create(['number' => 9002, 'name' => 'A純米吟醸']);
        SakeBrand::create(['number' => 9003, 'name' => 'A純米酒'])->delete();
        Prism::fake([
            TextResponseFake::make()->withText('A純米'),
            TextResponseFake::make()->withText('XYZ987654'),
            TextResponseFake::make()->withText('A純米大吟醸'),
        ]);
        $images = ['front' => UploadedFile::fake()->image('front.jpg', 32, 40),
            'back' => UploadedFile::fake()->image('back.jpg', 40, 32)];
        $this->postJson('/sakes/labels', ['front' => $images['front']])->assertUnprocessable();
        $selection = $this->postJson('/sakes/labels', $images)->assertOk()
            ->assertJsonPath('candidates.0.number', 9001)
            ->assertJsonPath('candidates.1.number', 9002)
            ->assertJsonMissing(['number' => 9003]);
        $this->assertCount(0, $disk->allFiles());
        $this->assertNull($brand->refresh()->image_path);
        $this->postJson($selection->json('candidates.0.url'), $images)->assertOk()->assertJsonPath('edit', "/sakes/{$brand->id}/edit");
        $brand->refresh();
        $this->assertSame($brand->front_label_path, $brand->image_path);
        $paths = [$brand->front_label_path, $brand->back_label_path];
        foreach ($images as $side => $image) {
            $this->assertSame($image->get(), $this->get("/sakes/{$brand->id}/labels/$side")->assertOk()->streamedContent());
        }
        $this->get("/sakes/{$brand->id}/edit")->assertOk()->assertDontSee('id="label-upload"', false)->assertSee("/sakes/{$brand->id}/labels/front")->assertSee("/sakes/{$brand->id}/labels/back");
        $this->postJson('/sakes/labels', $images)->assertOk()->assertJsonCount(0, 'candidates');
        $disk->assertExists($paths);
        $this->assertCount(2, $disk->allFiles());
        $this->postJson('/sakes/labels', $images)->assertOk()->assertJsonFragment(['number' => 9002]);
        $this->assertNull($similar->refresh()->image_path);
        $this->postJson($selection->json('candidates.0.url'), $images)->assertOk();
        $disk->assertMissing($paths);
        $brand->refresh();
        $this->assertSame($brand->front_label_path, $brand->image_path);
        $disk->assertExists($brand->image_path);
        $this->assertCount(2, $disk->allFiles());
    }

    public function test_edit_can_register_each_label_independently(): void
    {
        $this->seedInventory();
        $disk = Storage::fake('local');
        $brand = SakeBrand::create(['number' => 9002, 'name' => '手動登録']);
        $url = "/sakes/{$brand->id}/labels";
        $this->postJson($url)->assertUnprocessable();
        $edit = "/sakes/{$brand->id}";
        $data = ['name' => '保存テスト'];
        $this->put($edit, $data + ['front' => UploadedFile::fake()->image('a.jpg')])->assertRedirect('/home');
        $this->assertSame('保存テスト', $brand->refresh()->name);
        $front = $brand->refresh()->front_label_path;
        $this->assertSame($front, $brand->image_path);
        $this->get("/sakes/{$brand->id}/edit")->assertOk()->assertSee("$url/front")->assertDontSee("$url/back");
        $this->put($edit, $data + ['back' => UploadedFile::fake()->image('b.jpg')])->assertRedirect('/home');
        $back = $brand->refresh()->back_label_path;
        $this->assertSame($front, $brand->image_path);
        $disk->assertExists([$front, $back]);
        $this->put($edit, ['name' => SakeBrand::findOrFail(1)->name, 'front' => UploadedFile::fake()->image('bad.jpg')])->assertSessionHasErrors('name');
        $this->assertCount(2, $disk->allFiles());
        $this->assertSame($front, $brand->refresh()->front_label_path);
        $this->put($edit, $data + ['front' => UploadedFile::fake()->image('c.jpg')])->assertRedirect('/home');
        $brand->refresh();
        $this->assertSame($back, $brand->back_label_path);
        $this->assertSame($brand->front_label_path, $brand->image_path);
        $disk->assertMissing($front);
        $disk->assertExists([$brand->image_path, $back]);
    }

    public function test_inventory_highlights_rows_until_both_labels_are_registered(): void
    {
        $this->seedInventory();
        $brand = SakeBrand::firstOrFail();
        $marker = 'data-label-missing="'.$brand->id.'"';
        foreach ([[null, null], ['front.jpg', null], [null, 'back.jpg']] as [$front, $back]) {
            $brand->forceFill(['front_label_path' => $front, 'back_label_path' => $back])->save();
            $this->get('/home')->assertOk()->assertSee($marker, false);
        }
        $brand->forceFill(['front_label_path' => 'front.jpg'])->save();
        $this->get('/home')->assertOk()->assertDontSee($marker, false);
    }

    public function test_edit_can_soft_delete_a_brand_and_return_to_inventory(): void
    {
        $this->seedInventory();
        $brand = SakeBrand::firstOrFail();
        $edit = route('sakes.edit', $brand->id);
        $this->get($edit)->assertOk()->assertSee('form="delete-sake"', false)
            ->assertSee('削除していいですか？')->assertSee('window.confirm');
        $this->delete(route('sakes.destroy', $brand))->assertRedirect(route('sakes.index'))
            ->assertSessionHas('status', "「{$brand->name}」を削除しました。");
        $this->assertSoftDeleted($brand);
        $this->get('/home')->assertOk()->assertDontSee($edit, false);
        $this->get($edit)->assertNotFound();
    }

    public function test_inventory_paginates_after_search_and_sort(): void
    {
        $this->seedInventory();
        foreach (range(1, 101) as $n) {
            SakeBrand::create(['name' => "限定酒{$n}", 'number' => 1000 + $n]);
        }
        $first = $this->get('/home?q=限定酒&location=2&number=desc')->assertOk()
            ->assertSee('限定酒101')->assertSee('rel="next"', false)->viewData('products');
        $this->assertCount(100, $first);
        $this->assertSame(101, $first->total());
        $second = $this->get($first->nextPageUrl())->assertOk()
            ->assertSee('rel="prev"', false)->assertDontSee('rel="next"', false)
            ->assertSee('name="location" value="2"', false)->viewData('products');
        $this->assertSame(['限定酒1'], $second->pluck('name')->all());
        $this->get('/home?q=限定酒101')->assertOk()->assertSee('限定酒101')->assertDontSee('rel="next"', false);
        $this->get('/home?q=%25')->assertOk()->assertSee('該当する日本酒はありません。');
    }

    private function seedInventory(): void
    {
        config(['database.connections.views' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::setDefaultConnection('views');
        $this->artisan('migrate', ['--database' => 'views'])->assertSuccessful();
        $this->seed([StoreSeeder::class, SakeSeeder::class]);

        $this->actingAs((new User)->forceFill(['id' => 42]));
    }

    public function test_numbers_are_automatic_and_names_ignore_width_spaces_and_volume(): void
    {
        $this->seedInventory();
        $this->get('/sakes/create')->assertOk()->assertDontSee('name="no"', false);
        $this->get('/sakes/1/edit')->assertOk()->assertDontSee('name="no"', false)
            ->assertSee('商品No 001')->assertSee('245円')->assertSee('550円')->assertSee('720ml');
        $data = ['name' => 'Ａ　ﾊﾞﾙ', 'ml' => 720, 'qty' => 2, 'day' => '2026-12-14',
            'region' => '東京都', 'brew' => '蔵', 'taste' => '辛口', 'retail_price' => 2500];
        $this->post('/sakes', $data + ['no' => 999])->assertSessionHasErrors('no');
        SakeBrand::create(['number' => 999, 'name' => '過去の銘柄'])->delete();
        $this->post('/sakes', $data)->assertSessionHasNoErrors();
        $sake = SakeBrand::where('number', 1000)->sole();
        $this->assertSame(278, $sake->latestBottle->servingPrice(80));
        $this->assertSame(625, $sake->latestBottle->servingPrice(180));
        $this->post('/sakes', ['name' => 'A バル', 'ml' => 1800, 'qty' => 1, 'day' => '2026-12-15'])
            ->assertSessionHasNoErrors();
        $this->assertSame(3, $sake->bottles()->count());
        $this->assertNull($sake->fresh()->latestBottle->servingPrice(80));
        $this->assertSame('辛口', $sake->fresh()->flavor);
        $this->assertDatabaseCount('sake_brands', 11);
    }

    public function test_edit_location_stock(): void
    {
        $this->seedInventory();
        $sake = SakeBrand::findOrFail(1);
        $sake->update(['area_name' => null, 'brewery_name' => null]);
        $sake->update(['flavor' => null]);
        [$first, $second] = array_values(Store::shopLabels());
        $url = '/sakes/1/edit';
        $this->get($url)->assertOk()->assertSee('在庫（本）')
            ->assertDontSee("stock[$first]")->assertDontSee("stock[$second]")
            ->assertViewHas('menuStatus', [$first => false, $second => false]);
        $data = ['name' => $sake->name, 'originalStock' => 3, 'stock' => 0];
        $this->put('/sakes/1', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('sake_purchases', 34);
        $this->assertSame(5500, $sake->fresh()->latestBottle->retail_price);
        $this->get($url)->assertViewHas('sake', fn ($brand) => $brand->stock === 0);
        $this->put('/sakes/1', $data)->assertSessionHasErrors('stock');
        $data['originalStock'] = 0;
        foreach ([-1, [$first => 5, $second => 3]] as $invalid) {
            $data['stock'] = $invalid;
            $this->put('/sakes/1', $data)->assertSessionHasErrors('stock');
        }
        $this->assertSame(0, $sake->fresh()->stock);
    }

    public function test_saved_menu_controls_shop_status_and_creation_adjusts_only_shared_stock(): void
    {
        $this->seedInventory();
        [$first, $second] = array_values(Store::shopLabels());
        $this->get('/home')->assertViewHas('locations', ['在庫', 1 => $first, 2 => $second])
            ->assertDontSee('総在庫')->assertSee('3 本');
        $item = ['number' => '999', 'name' => '獺祭　磨き三割九分', 'area_name' => null,
            'flavor' => null, 'comment' => null, 'food_pairing' => null, 'glass_price' => null, 'go_price' => null];
        $payload = ['revision' => 0, 'items' => [$item], 'note' => null];
        $this->putJson('/sakes/menu/1', $payload)->assertOk();
        $this->get('/home?location=1&stock=desc')->assertOk()->assertSee('>◯</b>', false)
            ->assertViewHas('products', fn ($products) => $products->sum('is_listed') === 1 && $products->first()->id === 1);
        $this->get('/home?location=2')->assertOk()->assertDontSee('>◯</b>', false)->assertSee('>-</b>', false);
        $this->get('/sakes/1/edit')->assertViewHas('menuStatus', [$first => true, $second => false])
            ->assertSeeInOrder(['>◯</output>', '>-</output>'], false);
        $this->assertSame(3, SakeBrand::find(1)->stock);
        $payload['adjustment'] = ['id' => str_repeat('a', 32), 'items' => [['name' => $item['name'], 'delta' => -4]]];
        $this->putJson('/sakes/menu/2', $payload)->assertUnprocessable();
        $this->assertDatabaseMissing('store_menus', ['store_id' => 2]);
        $payload['adjustment']['items'][0]['delta'] = -1;
        $this->putJson('/sakes/menu/2', $payload)->assertOk();
        $this->putJson('/sakes/menu/2', $payload)->assertConflict();
        $this->assertSame(2, SakeBrand::find(1)->stock);
        $this->putJson('/sakes/menu/1', ['revision' => 1, 'items' => [], 'note' => null])->assertOk();
        $this->get('/sakes/1/edit')->assertViewHas('menuStatus', [$first => false, $second => true]);
    }

    public function test_edit_form_updates_only_the_selected_product(): void
    {
        $this->seedInventory();
        $prices = SakeBrand::findOrFail(1)->only(['glass_price', 'go_price']);
        $url = route('sakes.update', 1);
        $this->get('/sakes/1/edit')->assertOk()
            ->assertDontSee('name="glass_price"', false)->assertDontSee('name="go_price"', false)
            ->assertSee('name="market_glass_price"', false)->assertSee('name="my_glass_price"', false)
            ->assertSee('action="'.$url.'"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('name="_token"', false);

        $data = [
            '_method' => 'PUT', 'name' => '編集した銘柄', 'ml' => 900,
            'region' => '山口県', 'brew' => '蔵元', 'taste' => '甘口', 'memo' => '冷酒', 'food_pairing' => '鯛の昆布締め',
            'glass_price' => 0, 'go_price' => '', 'market_glass_price' => 950, 'my_glass_price' => 800,
        ];
        $this->post($url, $data)->assertSessionHasNoErrors()->assertRedirect(route('sakes.index'));
        $this->assertDatabaseHas('sake_brands', [
            'id' => 1, 'name' => '編集した銘柄', 'brewery_name' => '蔵元',
        ]);
        $this->assertDatabaseHas('sake_brands', ['id' => 1,
            'flavor' => '甘口', 'comment' => '冷酒', 'food_pairing' => '鯛の昆布締め', 'market_glass_price' => 950, 'my_glass_price' => 800,
            ...$prices,
        ]);
        $this->get('/home')->assertSee('編集した銘柄')->assertSee('商品情報を更新しました。');

        $this->get('/sakes/1/edit')->assertSee('鯛の昆布締め');
        $this->getJson('/sakes/menu/suggestions?q=編集')->assertOk()
            ->assertJsonPath('items.0.food_pairing', '鯛の昆布締め')
            ->assertJsonPath('items.0.glass_price', $prices['glass_price'])
            ->assertJsonPath('items.0.go_price', $prices['go_price']);

        $data['no'] = '002';
        $this->from('/sakes/1/edit')->post($url, $data)->assertRedirect('/sakes/1/edit')
            ->assertSessionHasErrors('no')->assertSessionHasInput('name', '編集した銘柄');
        unset($data['no']);
        $data['name'] = '田　酒';
        $this->post($url, $data)->assertSessionHasErrors('name');
        $this->assertDatabaseHas('sake_brands', ['id' => 1, 'number' => 1]);
        $this->assertDatabaseHas('sake_brands', ['id' => 2, 'number' => 2, 'name' => '田酒']);
        $this->assertDatabaseCount('sake_brands', 9);
        $this->assertDatabaseCount('sake_purchases', 34);
    }

    public function test_prefecture_options_and_validation(): void
    {
        $this->seedInventory();
        $this->assertCount(48, array_unique(SwArea::ALL_AREA));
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

        foreach (['number', 'name', 'area', 'stock', 'purchaseDate', 'retailPrice'] as $key) {
            foreach (['asc' => 'desc', 'desc' => 'asc'] as $direction => $next) {
                $response = $this->get(route('sakes.index', [$key => $direction]))->assertOk()
                    ->assertSee('name="'.$key.'" value="'.$next.'"', false);

                $values = $response->viewData('products')->map(fn ($sake) => match ($key) {
                    'number' => $sake->number,
                    'area' => array_search($sake->area_name, SwArea::ALL_AREA, true),
                    'purchaseDate' => $sake->latestBottle?->purchased_on,
                    'retailPrice' => $sake->latestBottle?->retail_price,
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
                ->assertDontSee('id="arrival-menu"', false)
                ->assertSee('href="/sakes/receipt">入荷処理</a>', false)
                ->assertSee('メニュー作成')
                ->assertSee(route('logout'))
                ->assertDontSee('id="loginForm"', false);
            $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
            if ($page === 'edit') {
                $response->assertSee('navigator.mediaDevices.getUserMedia', false);
            }
            if ($page === 'index') {
                $response->assertViewHas('products', fn ($products) => $products->count() === 9
                    && $products[0]->stock === 3
                    && $products[0]->latestBottle->retail_price === 5500
                    && $products[7]->stock === 0
                    && $products[7]->latestBottle->retail_price === 2590)
                    ->assertSee('href="'.route('sakes.edit', ['id' => 1]).'"', false);
            } else {
                $response->assertSee('href="'.route('sakes.index').'"', false);
                if ($page === 'edit') {
                    $response->assertSee('<h1 id="editorTitle">獺祭 磨き三割九分 編集</h1>', false)
                        ->assertSee('華やか、甘口');
                }
                $response->assertDontSee('id="inventoryList"', false);
                if ($page === 'receipt_ocr') {
                    $response->assertDontSee('一覧に戻る')
                        ->assertSeeInOrder(['href="'.route('sakes.index').'">キャンセル</a>', 'id="save">入荷確定'], false);
                } else {
                    $response->assertSee('一覧に戻る');
                }
            }
        }
    }
}
