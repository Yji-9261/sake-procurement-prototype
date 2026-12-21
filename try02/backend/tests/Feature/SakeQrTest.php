<?php

namespace Tests\Feature;

use App\Models\Sake;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SakeQrTest extends TestCase
{
    public function test_qr_listing_and_signed_public_scan(): void
    {
        config(['database.connections.qr' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
        DB::setDefaultConnection('qr');
        $this->artisan('migrate', ['--database' => 'qr'])->assertSuccessful();
        $stock = Store::create(['name' => 'ストック', 'type' => 1]);
        $first = Store::create(['name' => '本店']);
        $second = Store::create(['name' => '2号店']);
        $sake = Sake::create(['number' => 1005, 'name' => 'テスト純米']);
        $other = Sake::create(['number' => 1006, 'name' => '別の銘柄']);
        $sake->stocks()->create(['store_id' => $first->id, 'quantity' => 1]);
        $sake->stocks()->create(['store_id' => $second->id, 'quantity' => 0]);
        $other->stocks()->create(['store_id' => $second->id, 'quantity' => 2]);

        $this->get('/sakes/qr')->assertRedirect(route('login'));
        $this->get('/sakes/qr/2/1005')->assertRedirect(route('login'));
        $this->actingAs((new User)->forceFill(['id' => 42]));
        $this->get('/sakes/qr')->assertOk()->assertSee('QR表示')->assertSee('１号店')
            ->assertSee('２号店')->assertDontSee('>ストック</option>', false)
            ->assertSee('テスト純米')->assertDontSee('別の銘柄')->assertSee('/sakes/qr/2/1005');
        $this->get('/sakes/qr?store=3')->assertOk()->assertSee('別の銘柄')->assertDontSee('テスト純米');
        $this->get('/sakes/qr?store=1')->assertNotFound();
        $this->get('/sakes/qr/3/1005')->assertNotFound();
        $this->get('/sakes/qr/1/1005')->assertNotFound();

        $response = $this->get('/sakes/qr/2/1005')->assertOk()->assertSee('data:image/svg+xml;base64,');
        $url = $response->viewData('url');
        $this->assertStringContainsString('/qr/2/1005?signature=', $url);
        $this->assertStringContainsString('<svg', base64_decode($response->viewData('qr')));
        $this->app['auth']->forgetGuards();
        $this->assertGuest();
        $this->travelTo(Carbon::parse('2026-12-20T15:05:00Z'));
        $this->get($url)->assertOk()->assertSee('テスト純米')->assertSee('2026年12月21日');
        $this->get(str_replace('1005?', '1006?', $url))->assertForbidden();
        $this->get(str_replace('/qr/2/', '/qr/3/', $url))->assertForbidden();
        $this->get('/qr/2/1005')->assertForbidden();
        $this->assertDatabaseCount('drink_histories', 0);
        $sake->delete();
        $this->get($url)->assertNotFound();
    }
}
