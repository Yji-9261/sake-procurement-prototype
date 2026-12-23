<?php

namespace App\Http\Controllers;

use App\Models\SakeBrand;
use App\Models\Store;
use App\Models\StoreMenu;
use App\Models\StoreMenuItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MenuController extends Controller
{
    private const COLUMNS = [
        'number' => 'No', 'name' => '日本酒名', 'area_name' => '産地', 'flavor' => 'フレーバー',
        'comment' => 'コメント', 'food_pairing' => '合う料理', 'glass_price' => 'グラス価格', 'go_price' => '1合価格',
    ];

    public function index(): View
    {
        $stores = Store::shopLabels();

        $saved = StoreMenu::with('items')->get()
            ->mapWithKeys(fn ($menu) => [$menu->store_id => [
                'items' => $menu->items->map(fn ($item) => $item->only(array_keys(self::COLUMNS)))->all(),
                'note' => $menu->note,
                'revision' => $menu->revision,
            ]]);

        return view('sakes.menu', [
            'columns' => self::COLUMNS, 'stores' => $stores, 'saved' => $saved,
        ]);
    }

    public function save(Request $request, int $store): JsonResponse
    {
        $rules = [
            'revision' => ['required', 'integer', 'min:0'],
            'note' => ['present', 'nullable', 'string', 'max:160'],
            'items' => ['present', 'array', 'list'],
            'items.*' => ['array:'.implode(',', array_keys(self::COLUMNS))],
        ];
        foreach (array_keys(self::COLUMNS) as $key) {
            $rules['items.*.'.$key] = in_array($key, ['glass_price', 'go_price'], true)
                ? ['present', 'nullable', 'regex:/^[0-9]{1,8}$/']
                : ['present', 'nullable', 'string', in_array($key, ['number', 'name', 'area_name'], true) ? 'max:255' : 'max:16000'];
        }
        $rules['adjustment'] = ['sometimes', 'array:id,items'];
        $rules['adjustment.items'] = ['required_with:adjustment', 'array', 'list', 'max:999'];
        $rules['adjustment.items.*.name'] = ['required', 'string', 'max:255'];
        $rules['adjustment.items.*.delta'] = ['required', 'integer', 'between:-999999,999999'];
        $data = $request->validate($rules);

        return DB::transaction(function () use ($store, $data) {
            // 初回保存同士の競合も防ぐため、店舗の行で直列化する。
            Store::lockForUpdate()->findOrFail($store);
            $menu = StoreMenu::firstOrNew(['store_id' => $store]);
            $revision = (int) $menu->revision;
            if ($revision !== (int) $data['revision']) {
                return response()->json(['message' => '別の画面で更新されています。保存前に最新の内容を確認してください。'], 409);
            }
            $keys = collect($data['items'])->pluck('name')->filter(fn ($name) => filled($name))
                ->map(fn ($name) => SakeBrand::nameKey($name))->unique();
            $adjustments = $data['adjustment']['items'] ?? [];
            $brands = SakeBrand::whereIn('name_key', $keys)
                ->orderBy('id')
                ->when($adjustments, fn ($query) => $query->lockForUpdate())
                ->get(['id', 'name_key', 'name', 'stock'])->keyBy('name_key');

            if ($adjustments) {
                $this->applyStock($brands, $adjustments);
            }

            $menu->fill(['note' => $data['note'], 'revision' => $revision + 1])->save();
            $menu->items()->delete();
            $rows = [];
            foreach ($data['items'] as $position => $item) {
                $key = filled($item['name']) ? SakeBrand::nameKey($item['name']) : null;
                $rows[] = $item + [
                    'store_menu_id' => $menu->id,
                    'sort_order' => $position,
                    'sake_brand_id' => $brands->get($key)?->id,
                    'name_key' => $key,
                ];
            }
            foreach (array_chunk($rows, 50) as $batch) {
                StoreMenuItem::insert($batch);
            }

            return response()->json(['revision' => $menu->revision]);
        }, 3);
    }

    /**
     * 保存トランザクション内でロック済みの銘柄ごとに共通在庫を更新する。
     *
     * @param  Collection<string, SakeBrand>  $brands
     * @param  list<array{name: string, delta: int|string}>  $adjustments
     */
    private function applyStock(Collection $brands, array $adjustments): void
    {
        $changes = [];
        foreach ($adjustments as $item) {
            $key = SakeBrand::nameKey($item['name']);
            if (! $brands->has($key)) {
                throw ValidationException::withMessages(['stock' => "「{$item['name']}」は未登録です。候補から選択するか、ストック増減を0にしてください。"]);
            }
            $changes[$key] = ($changes[$key] ?? 0) + $item['delta'];
        }
        foreach ($changes as $key => $delta) {
            if ($delta === 0) {
                continue;
            }
            $brand = $brands[$key];
            $next = $brand->stock + $delta;
            if ($next < 0) {
                throw ValidationException::withMessages(['stock' => "「{$brand->name}」のストックが不足しています（現在{$brand->stock}本、変更量{$delta}本）。"]);
            }
            if ($next > 4294967295) {
                throw ValidationException::withMessages(['stock' => "「{$brand->name}」のストックが上限を超えます。"]);
            }
            $brand->stock = $next;
            $brand->save();
        }
    }

    public function suggestions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required_without:glass_price', 'prohibits:glass_price', 'string', 'max:255'],
            'glass_price' => ['required_without:q', 'integer', 'between:0,99999999'],
        ]);

        if (isset($data['glass_price'])) {
            // MySQLの符号なし価格から高い希望額を引いても負の差を扱えるようにする。
            $matches = SakeBrand::query()->select('sake_brands.*')
                ->whereNotNull('sake_brands.glass_price')
                ->orderByRaw('ABS(CAST(sake_brands.glass_price AS SIGNED) - ?)', [(int) $data['glass_price']])
                ->orderBy('sake_brands.number')->limit(12)->get();

            return response()->json(['exact' => false, 'items' => $matches->map(self::row(...))]);
        }

        $name = $data['q'];
        $key = SakeBrand::nameKey($name);
        $pattern = '%'.strtr($name, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        $matches = SakeBrand::query()
            ->where(fn ($query) => $query->where('name_key', $key)
                ->orWhereRaw("name LIKE ? ESCAPE '!'", [$pattern]))
            ->orderByRaw('CASE WHEN name_key = ? THEN 0 ELSE 1 END', [$key])
            ->orderBy('number')->limit(12)->get();

        return response()->json([
            'exact' => $matches->first()?->name_key === $key,
            'items' => $matches->map(self::row(...)),
        ]);
    }

    private static function row(SakeBrand $sake): array
    {
        return [
            'number' => sprintf('%03d', $sake->number),
            'name' => $sake->name,
            'area_name' => $sake->area_name,
            'flavor' => $sake->flavor,
            'comment' => $sake->comment,
            'food_pairing' => $sake->food_pairing,
            'glass_price' => $sake->glass_price,
            'go_price' => $sake->go_price,
        ];
    }
}
