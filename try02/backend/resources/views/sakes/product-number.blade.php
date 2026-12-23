<p class="font-semibold text-jade" id="number-hint" role="status">
    @isset($sake)
        商品No {{ sprintf('%03d', $sake->number) }}
    @else
        新しい銘柄は自動採番します。登録済みの銘柄は在庫に加算します。
    @endisset
</p>
