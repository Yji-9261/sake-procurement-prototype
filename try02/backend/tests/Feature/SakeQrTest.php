<?php

namespace Tests\Feature;

use App\Models\SakeBrand;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\StoreSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SakeQrTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.qr' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
        DB::setDefaultConnection('qr');
        $this->artisan('migrate', ['--database' => 'qr'])->assertSuccessful();
    }

    public function test_purchase_search_paginates_whole_days_and_includes_all_brands(): void
    {
        $this->actingAs((new User)->forceFill(['id' => 42]));
        $sake = SakeBrand::create(['number' => 1, 'name' => '冬の純米']);
        $other = SakeBrand::create(['number' => 2, 'name' => '別銘柄']);
        $line = ['volume_ml' => 720, 'retail_price' => 1000];
        foreach (range(0, 50) as $offset) {
            $sake->bottles()->create($line + ['purchased_on' => Carbon::parse('2026-12-31')->subDays($offset)->toDateString()]);
        }
        $sake->bottles()->create($line + ['purchased_on' => '2026-11-11']);
        $other->bottles()->create($line + ['purchased_on' => '2026-12-01']);
        $other->bottles()->create($line + ['purchased_on' => '2027-01-01']);
        $first = $this->get('/sakes/qr')->assertOk()->assertDontSee('name="q"', false)->assertSee('name="month"', false);
        $days = $first->viewData('days');
        $this->assertCount(50, $first->viewData('groups'));
        $this->assertSame(52, $days->total());
        $this->get($days->nextPageUrl())->assertOk()->assertSee('2026年11月11日')->assertSee('¥2,000')
            ->assertViewHas('groups', fn ($groups) => $groups->count() === 2);
        $this->get('/sakes/qr?month=2026-12')->assertOk()->assertSee('別銘柄')
            ->assertDontSee('2027年1月1日')->assertDontSee('2026年11月30日')
            ->assertViewHas('days', fn ($days) => $days->total() === 31);
        $this->get('/sakes/qr?month=2026-12&q='.urlencode('別銘柄'))->assertOk()
            ->assertSee('2026年12月1日')->assertSee('冬の純米')->assertDontSee('2027年1月1日');
        $this->get('/sakes/qr/2026-12-01?q='.urlencode('純米'))->assertOk()
            ->assertViewHas('tags', fn ($tags) => $tags->pluck('name')->all() === ['冬の純米', '別銘柄']);
        $this->get('/sakes/qr?month=2025-01')->assertOk()->assertSee('検索条件に一致する仕入れがありません。');
    }

    public function test_brand_selection_searches_and_previews_across_pages_without_purchases(): void
    {
        $this->actingAs((new User)->forceFill(['id' => 42]));
        foreach (range(101, 1) as $number) {
            $brands[$number] = SakeBrand::create(['number' => $number, 'name' => '銘柄'.$number]);
        }
        $this->get('/sakes/qr/brands')->assertOk()->assertSee('仕入れ履歴')
            ->assertViewHas('brands', fn ($brands) => $brands->count() === 100 && $brands->first()->number === 1)
            ->assertDontSee('銘柄101');
        $this->get('/sakes/qr/brands?page=2')->assertOk()->assertSee('銘柄101');
        $this->get('/sakes/qr/brands?q=101')->assertOk()->assertSee('銘柄101')->assertDontSee('銘柄100');
        $ids = [$brands[101]->id, $brands[1]->id, $brands[1]->id];
        $this->post('/sakes/qr/preview?q=101', ['ids' => implode(',', $ids)])->assertOk()
            ->assertSee('PDFダウンロード')->assertSee('/sakes/qr/brands?q=101')
            ->assertViewHas('tags', fn ($tags) => $tags->pluck('name')->all() === ['銘柄1', '銘柄101']);
        $this->post('/sakes/qr/preview')->assertSessionHasErrors('ids');
        $brands[101]->delete();
        $this->post('/sakes/qr/preview', ['ids' => implode(',', $ids)])->assertSessionHasErrors('ids');
    }

    public function test_qr_listing_and_signed_public_scan(): void
    {
        $this->seed(StoreSeeder::class);
        [$first, $second] = Store::orderBy('id')->get();
        $sake = SakeBrand::create(['number' => 1005, 'name' => 'テスト純米']);
        $other = SakeBrand::create(['number' => 1006, 'name' => '別の銘柄']);

        $line = ['purchased_on' => '2026-12-21', 'volume_ml' => 720, 'retail_price' => 1800];
        $sake->bottles()->createMany([$line, $line, ['volume_ml' => 1800] + $line, ['purchased_on' => '2026-12-20'] + $line]);
        $other->bottles()->create(['retail_price' => null] + $line);

        $this->get('/sakes/qr')->assertRedirect(route('login'));
        $this->get('/sakes/qr/2026-12-21')->assertRedirect(route('login'));
        $this->actingAs((new User)->forceFill(['id' => 42]));
        $this->get('/sakes/qr')->assertOk()->assertSee('仕入れ履歴')
            ->assertSeeInOrder(['2026年12月21日', 'テスト純米', '¥3,600', '別の銘柄', '未設定', '¥5,400', 'QRコードを発行', '2026年12月20日'])
            ->assertSee('/sakes/qr/2026-12-21');
        $this->get('/sakes/qr/2026-12-22')->assertNotFound();
        $tags = $this->get('/sakes/qr/2026-12-21')->assertOk()->assertSee('PDFダウンロード')->viewData('tags');
        $this->assertCount(2, $tags);
        $this->assertSame(['1005', '1006'], $tags->pluck('number')->all());
        $this->assertNotSame($tags[0]['matrix'], $tags[1]['matrix']);
        $previous = $this->get('/sakes/qr/2026-12-20')->assertOk()->viewData('tags');
        $this->assertSame($previous[0], $tags[0]);

        $url = URL::signedRoute('qr.scan', [1005], absolute: false);
        $this->assertStringStartsWith('/qr/1005?signature=', $url);
        $this->app['auth']->forgetGuards();
        $this->assertGuest();
        $this->travelTo(Carbon::parse('2026-12-20T15:05:00Z'));
        $this->get($url)->assertOk()->assertSee('テスト純米')->assertSee('2026年12月21日');
        $this->get(str_replace('1005?', '1006?', $url))->assertForbidden();
        $this->get('/qr/1005')->assertForbidden();
        $this->get(URL::signedRoute('qr.legacy', [$first, 1005], absolute: false))->assertOk();
        $this->assertDatabaseCount('drink_histories', 0);
        $sake->delete();
        $this->get($url)->assertNotFound();
    }
}
