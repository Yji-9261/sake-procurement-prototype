<?php

namespace Tests\Feature;

use App\Models\Store;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CardAppTest extends TestCase
{
    public function test_guests_can_open_the_card_app_and_load_its_assets(): void
    {
        config(['database.connections.cardapp' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::setDefaultConnection('cardapp');
        $this->artisan('migrate', ['--database' => 'cardapp'])->assertSuccessful();
        $store = Store::create(['name' => '駅前店']);
        Store::create(['name' => '東口店']);
        $this->get('/cards')->assertSee('駅前店・東口店');
        $store->update(['name' => '日本酒 & 料理']);
        $this->get('/cards')->assertSee('日本酒 & 料理・東口店')->assertDontSee('駅前店');

        $version = substr(hash_file('sha256', resource_path('front_cards/capture.js')), 0, 12);
        $this->get('/cards')->assertOk()->assertSee('capture.js?v='.$version)->assertSee('<base href="/cards/">', false)->assertSee('日本酒図鑑');
        $this->get('/cards/app.js')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/cards/assets/ocr/jpn_vert.traineddata.gz')->assertOk()->assertHeader('Content-Type', 'application/gzip');
        $this->get('/cards/README.md')->assertNotFound();
        $this->get('/cards/assets/ocr/LICENSE')->assertNotFound();
        $this->get('/home')->assertRedirect(route('login'));
    }
}
