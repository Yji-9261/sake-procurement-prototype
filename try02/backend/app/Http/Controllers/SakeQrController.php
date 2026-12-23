<?php

namespace App\Http\Controllers;

use App\Models\SakeBrand;
use App\Models\SakePurchase;
use App\Models\Store;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SakeQrController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
        $purchases = SakePurchase::query()->has('sake');
        if (isset($filters['month'])) {
            $start = Carbon::createFromFormat('!Y-m', $filters['month']);
            $purchases->where('purchased_on', '>=', $start->toDateString())
                ->where('purchased_on', '<', $start->copy()->addMonth()->toDateString());
        }

        // 日付を先にページ分割し、同じ検索条件で当該ページの明細を集計する。
        $days = (clone $purchases)->select('purchased_on')
            ->groupBy('purchased_on')->orderByDesc('purchased_on')
            ->paginate(50)->appends($filters);
        $dates = $days->getCollection()->map(fn ($day) => $day->getRawOriginal('purchased_on'));
        $groups = $purchases->join('sake_brands as b', 'b.id', '=', 'sake_purchases.sake_brand_id')
            ->whereIn('purchased_on', $dates)
            ->select('b.number', 'b.name', 'volume_ml', 'retail_price')
            ->addSelect('purchased_on')->selectRaw('COUNT(*) as quantity')
            ->groupByRaw('purchased_on, b.number, b.name, volume_ml, retail_price')
            ->orderByDesc('purchased_on')->orderBy('b.number')->orderBy('volume_ml')->orderBy('retail_price')
            ->get()->groupBy(fn ($row) => $row->purchased_on->toDateString());

        return view('sakes.qr.index', compact('groups', 'days'));
    }

    public function show(string $date): View
    {
        $sakes = SakeBrand::query()
            ->whereHas('bottles', fn ($q) => $q->where('purchased_on', '>=', $date)->where('purchased_on', '<', Carbon::parse($date)->addDay()->toDateString()))
            ->orderBy('number')->get(['number', 'name']);
        abort_if($sakes->isEmpty(), 404);

        return $this->renderTags($sakes, $date);
    }

    public function brands(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:255']]);
        $brands = SakeBrand::query()->nameContains($filters['q'] ?? null)
            ->orderBy('number')->paginate(100, ['id', 'number', 'name'])->appends($filters);

        return view('sakes.qr.brands', compact('brands'));
    }

    public function preview(Request $request): View
    {
        $data = $request->validate([
            'ids' => ['required', 'string', 'regex:/^[1-9][0-9]*(?:,[1-9][0-9]*)*$/D'],
            'q' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
        ], ['ids.*' => '日本酒を選択してください。']);
        $ids = array_unique(explode(',', $data['ids']));
        $sakes = SakeBrand::query()->whereKey($ids)->orderBy('number')->get(['number', 'name']);
        if ($sakes->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'ids' => '選択した銘柄が見つかりません。選択を解除して選び直してください。',
            ]);
        }

        return $this->renderTags($sakes);
    }

    private function renderTags(Collection $sakes, ?string $date = null): View
    {
        $base = rtrim(config('app.qr_base_url') ?: url('/'), '/');
        $tags = $sakes->map(function (SakeBrand $sake) use ($base) {
            $url = $base.URL::signedRoute('qr.scan', [$sake->number], absolute: false);
            $matrix = Encoder::encode($url, ErrorCorrectionLevel::M())->getMatrix();
            $lines = [];
            foreach ($matrix->getArray() as $row) {
                $lines[] = implode('', $row->toArray());
            }

            return ['number' => sprintf('%03d', $sake->number), 'name' => $sake->name, 'matrix' => $lines];
        });

        return view('sakes.qr.show', compact('date', 'tags', 'base'));
    }

    public function legacyScan(Store $store, string $number): View
    {
        return $this->scan($number);
    }

    public function scan(string $number): View
    {
        return view('sakes.qr.scan', [
            'sake' => SakeBrand::where('number', $number)->firstOrFail(),
            'date' => now('Asia/Tokyo'),
        ]);
    }
}
