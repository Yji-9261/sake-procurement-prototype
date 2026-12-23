<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReceiptOcrTest extends TestCase
{
    private const URL = '/api/v1/sakes/receipt/analyze';

    protected function setUp(): void
    {
        parent::setUp();
        config(['prism.providers.gemini.api_key' => 'mock-key', 'services.gemini.model' => 'test-model']);
        Http::preventStrayRequests();
        config(['database.connections.ocr' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
        DB::setDefaultConnection('ocr');
        $this->artisan('migrate', ['--database' => 'ocr'])->assertSuccessful();
    }

    public function test_manual_list_can_be_saved_without_an_image_or_ocr(): void
    {
        DB::table('users')->insert(['id' => 42, 'name' => 'test', 'email' => 'test@example.com', 'password' => 'test']);
        $page = $this->actingAs(User::findOrFail(42))->get('/sakes/receipt')->assertOk()
            ->assertDontSee('CSV出力')->assertSee('＋ 明細追加')->assertSee('value="'.today('Asia/Tokyo')->toDateString().'"', false);
        preg_match('/data-draft-id="([^"]+)"/', $page->getContent(), $matches);
        $payload = [
            'id' => $matches[1], 'purchaseDate' => today('Asia/Tokyo')->toDateString(),
            'items' => [
                ['name' => '手入力一', 'capacity' => 720, 'quantity' => 2],
                ['name' => '手入力二', 'capacity' => 1800, 'quantity' => 1],
            ],
        ];
        $this->postJson(route('api.receipt.store'), $payload)->assertOk();
        $this->postJson(route('api.receipt.store'), $payload)->assertOk();
        $this->assertDatabaseCount('sake_purchases', 3);
        $this->assertDatabaseHas('sake_brands', ['name' => '手入力一', 'stock' => 2]);
        $this->assertDatabaseHas('sake_brands', ['name' => '手入力二', 'stock' => 1]);
        Http::assertNothingSent();
    }

    public function test_requires_authentication_and_rejects_non_jpeg(): void
    {
        $this->postJson(self::URL)->assertUnauthorized();
        $this->postJson('/api/v1/sakes/receipt/store')->assertUnauthorized();
        $this->actingAs(new User)->postJson(self::URL, [
            'image' => UploadedFile::fake()->image('wrong.png'),
        ])->assertUnprocessable()->assertJsonValidationErrors('image');
        Http::assertNothingSent();
    }

    public function test_prism_sends_jpeg_and_returns_separate_receipt_lines(): void
    {
        $this->actingAs((new User)->forceFill(['id' => 42]))->get('/sakes/receipt')->assertOk()->assertSee(self::URL)->assertSee('name="memo"', false);
        $jpeg = UploadedFile::fake()->image('sample.jpg', 3, 3);
        $line = ['name' => 'テスト酒', 'quantity' => 1, 'unitPrice' => 500, 'lineTotal' => 500,
            'region' => '新潟県', 'brew' => '見本酒造', 'taste' => '淡麗辛口', 'memo' => '軽やかな口当たりとすっきりした後味。',
            'market_glass_price' => 700, 'my_glass_price' => 650];
        $receipt = [
            'storeName' => '酒店', 'purchaseDate' => '2026-12-17', 'invoiceNumber' => '',
            'totalAmount' => 1100, 'notes' => '試飲用', 'paymentMethod' => '現金',
            'items' => [$line + ['capacity' => 720], $line + ['capacity' => 1800]],
        ];
        $ocr = $receipt;
        $ocr['items'][1]['capacity'] = null;
        $this->mockStream(json_encode($ocr));
        $body = $this->postJson(self::URL, ['image' => $jpeg])->assertOk()->streamedContent();
        $this->assertStringContainsString('event: status', $body);
        $this->assertStringContainsString('event: delta', $body);
        $this->assertSame(1, preg_match('/event: complete\ndata: (.+)/', $body, $match), $body);
        $result = json_decode($match[1], true);
        $this->assertEquals($receipt, $result['data']);
        $this->assertGreaterThanOrEqual(0, $result['timing']['firstDeltaMs']);
        $this->assertGreaterThanOrEqual($result['timing']['firstDeltaMs'], $result['timing']['analysisMs']);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'test-model:streamGenerateContent')
            && $request['generationConfig']['thinkingConfig']['thinkingLevel'] === config('services.gemini.thinking_level')
            && collect($request['contents'][0]['parts'])->contains('inline_data.data', base64_encode($jpeg->getContent())));
        $this->assertDatabaseCount('sake_purchases', 0);
        DB::table('users')->insert(['id' => 42, 'name' => 'test', 'email' => 'test@example.com', 'password' => 'test']);
        $url = route('api.receipt.store');
        $receipt['id'] = $result['id'];
        $invalid = $receipt;
        $invalid['items'][1]['sakeId'] = 900;
        $this->postJson($url, $invalid)->assertUnprocessable();
        $this->assertDatabaseCount('sake_purchases', 0);
        $this->assertDatabaseCount('sake_brands', 0);
        $invalid = $receipt;
        $invalid['items'][0]['region'] = '無効';
        $invalid['items'][0]['market_glass_price'] = -1;
        $this->postJson($url, $invalid)->assertJsonValidationErrors(['items.0.region', 'items.0.market_glass_price']);
        $receipt['items'][0]['my_glass_price'] = 630;
        $this->postJson($url, $receipt)->assertOk();
        $this->postJson($url, $receipt)->assertOk();
        $this->assertDatabaseHas('sake_brands', ['area_name' => '新潟県', 'brewery_name' => '見本酒造']);
        $this->assertDatabaseHas('sake_brands', ['flavor' => '淡麗辛口', 'comment' => $line['memo'], 'market_glass_price' => 700, 'my_glass_price' => 630]);
        $this->assertDatabaseCount('arrival_receipts', 1);
        $this->assertSame(2, DB::table('sake_purchases')->where('arrival_receipt_id', $receipt['id'])->count());
        $this->assertDatabaseCount('sake_purchases', 2);
        $this->assertDatabaseCount('sake_brands', 1);
        $this->assertSame([720, 1800], DB::table('sake_purchases')->orderBy('id')->pluck('volume_ml')->all());
        DB::table('sake_brands')->update(['comment' => '保持', 'glass_price' => 800]);
        $before = DB::table('sake_brands')->first();
        $receipt['id'] = (string) Str::uuid();
        $receipt['items'] = [$line + ['capacity' => 720, 'sakeId' => DB::table('sake_brands')->value('id')]];
        $receipt['items'][0]['lineTotal'] = 450;
        $receipt['items'][0]['region'] = '東京都';
        $receipt['items'][0]['taste'] = '甘口';
        $receipt['totalAmount'] = 495;
        $this->postJson($url, $receipt)->assertOk();
        $this->assertDatabaseCount('sake_brands', 1);
        $this->assertDatabaseCount('sake_purchases', 3);
        $saved = DB::table('arrival_receipts')->where('id', $receipt['id'])->value('receipt');
        $this->assertSame($receipt['totalAmount'], json_decode($saved, true)['input']['totalAmount']);
        $this->assertSame(450, json_decode($saved, true)['input']['items'][0]['lineTotal']);
        $this->assertSame(500, DB::table('sake_purchases')->latest('id')->value('retail_price'));
        $receipt['id'] = (string) Str::uuid();
        $receipt['items'] = [['name' => 'ﾃｽﾄ 酒', 'capacity' => 300, 'quantity' => 1, 'unitPrice' => null, 'lineTotal' => null]];
        $receipt['totalAmount'] = null;
        $this->postJson($url, $receipt)->assertOk();
        $this->assertDatabaseHas('sake_brands', ['comment' => '保持', 'glass_price' => 800, 'flavor' => '淡麗辛口', 'my_glass_price' => 630]);
        $this->assertSame(4, DB::table('sake_brands')->sum('stock'));
        $after = DB::table('sake_brands')->sole();
        unset($before->stock, $after->stock, $before->updated_at, $after->updated_at);
        $this->assertEquals($before, $after);
        $this->assertDatabaseHas('sake_purchases', ['sake_brand_id' => $before->id, 'volume_ml' => 300, 'retail_price' => null]);
    }

    private function mockStream(string $text): void
    {
        $body = '';
        $parts = str_split($text, 80);
        foreach ($parts as $i => $part) {
            $candidate = ['content' => ['role' => 'model', 'parts' => [['text' => $part]]]];
            if ($i === array_key_last($parts)) {
                $candidate['finishReason'] = 'STOP';
            }
            $body .= 'data: '.json_encode(['candidates' => [$candidate],
                'usageMetadata' => ['promptTokenCount' => 10, 'candidatesTokenCount' => 20],
                'modelVersion' => 'test-model', 'responseId' => 'mock-id'])."\n\n";
        }
        Http::fake(['*' => Http::response($body, 200, ['Content-Type' => 'text/event-stream'])]);
    }

    public function test_malformed_result_does_not_return_success(): void
    {
        $this->mockStream('{"items":');
        $body = $this->actingAs(new User)->postJson(self::URL, ['image' => UploadedFile::fake()->image('sample.jpg')])->assertOk()->streamedContent();
        $this->assertStringContainsString('event: failed', $body);
        $this->assertStringNotContainsString('event: complete', $body);
    }
}
