<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReceiptOcrRequest;
use App\Http\Requests\ReceiptStoreRequest;
use App\Models\SakeBrand;
use App\Services\ReceiptOcrService;
use App\Services\SakeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use JsonException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use UnexpectedValueException;

class ReceiptOcrController extends Controller
{
    public function index(): View
    {
        return view('sakes.receipt_ocr', [
            'products' => SakeBrand::orderBy('number')->get(['id', 'number as no', 'name']),
        ]);
    }

    public function analyze(ReceiptOcrRequest $request, ReceiptOcrService $ocr): StreamedResponse|JsonResponse
    {
        if (blank(config('services.gemini.model')) || blank(config('prism.providers.gemini.api_key'))) {
            return response()->json(['error' => 'Geminiの設定が不足しています。管理者にご連絡ください。'], 503);
        }
        $image = $request->file('image')->getContent();

        return response()->stream(function () use ($ocr, $image) {
            yield $this->event('status', ['message' => 'レシートを解析しています']);
            try {
                $started = hrtime(true);
                $firstDelta = null;
                $stream = $ocr->stream($image);
                foreach ($stream as $text) {
                    if (connection_aborted()) {
                        return;
                    }
                    $firstDelta ??= hrtime(true);
                    yield $this->event('delta', ['text' => $text]);
                }
                yield $this->event('complete', [
                    'id' => (string) Str::uuid(),
                    'data' => $stream->getReturn(),
                    'timing' => [
                        'firstDeltaMs' => (int) round(($firstDelta - $started) / 1e6),
                        'analysisMs' => (int) round((hrtime(true) - $started) / 1e6),
                    ],
                ]);
            } catch (Throwable $e) {
                // 画像やAPIキーを含み得る例外本文は記録しない。
                Log::warning('Receipt OCR failed', ['exception' => $e::class]);
                $message = $e instanceof JsonException || $e instanceof UnexpectedValueException
                    ? '明細を読み取れませんでした。文字が鮮明に写るよう再撮影してください。'
                    : '解析サービスとの通信に失敗しました。しばらく待って再解析してください。';
                yield $this->event('failed', ['message' => $message]);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-store, no-transform',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    private function event(string $event, array $data): string
    {
        return "event: {$event}\ndata: ".json_encode($data, JSON_THROW_ON_ERROR)."\n\n";
    }

    public function store(ReceiptStoreRequest $request, SakeService $service): JsonResponse
    {
        $service->storeReceipt($request->validated(), $request->user()->getAuthIdentifier());

        return response()->json(['message' => '入荷を保存しました。']);
    }
}
