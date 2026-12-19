<?php

namespace Tests\Feature;

use App\Models\Store;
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
        config(['database.connections.ocr' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::setDefaultConnection('ocr');
        $this->artisan('migrate', ['--database' => 'ocr'])->assertSuccessful();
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
        $this->actingAs((new User)->forceFill(['id' => 42]))->get('/sakes/receipt')->assertOk()->assertSee(self::URL);
        $jpeg = UploadedFile::fake()->image('sample.jpg', 3, 3);
        $line = ['name' => 'テスト酒', 'quantity' => 1, 'unitPrice' => 500, 'lineTotal' => 500];
        $receipt = [
            'storeName' => '酒店', 'purchaseDate' => '2026-12-17', 'invoiceNumber' => '',
            'totalAmount' => 1100, 'notes' => '試飲用', 'paymentMethod' => '現金',
            'items' => [$line + ['capacity' => 720], $line + ['capacity' => 1800]],
        ];
        $this->mockStream(json_encode($receipt));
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
        $this->assertDatabaseCount('bottles', 0);
        Store::create(['name' => 'ストック']);
        $url = route('api.receipt.store');
        $receipt['id'] = $result['id'];
        $invalid = $receipt;
        $invalid['items'][1]['sakeId'] = 900;
        $this->postJson($url, $invalid)->assertUnprocessable();
        $this->assertDatabaseCount('bottles', 0);
        $this->assertDatabaseCount('sakes', 0);
        $this->postJson($url, $receipt)->assertOk();
        $this->postJson($url, $receipt)->assertOk();
        $this->assertDatabaseHas('sakes', ['area_name' => null, 'brewery_name' => null, 'flavor' => null]);
        $this->assertDatabaseCount('arrival_receipts', 1);
        $this->assertDatabaseCount('bottles', 2);
        $this->assertDatabaseCount('sakes', 2);
        $receipt['id'] = (string) Str::uuid();
        $receipt['items'] = [$line + ['capacity' => 720, 'sakeId' => DB::table('sakes')->where('capacity', 720)->value('id')]];
        $receipt['items'][0]['lineTotal'] = 450;
        $receipt['totalAmount'] = 495;
        $this->postJson($url, $receipt)->assertOk();
        $this->assertDatabaseCount('sakes', 2);
        $this->assertDatabaseCount('bottles', 3);
        $saved = DB::table('arrival_receipts')->where('id', $receipt['id'])->value('receipt');
        $this->assertSame($receipt['totalAmount'], json_decode($saved, true)['input']['totalAmount']);
        $this->assertSame(450, json_decode($saved, true)['input']['items'][0]['lineTotal']);
        $this->assertSame(500, DB::table('bottles')->latest('id')->value('purchase_price'));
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
