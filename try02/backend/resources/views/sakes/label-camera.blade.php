        <div class="label-pair mx-auto my-5 grid max-w-lg grid-cols-2 gap-3 sm:gap-6 [&_h2]:mb-2">
            @foreach (['front' => '表ラベル', 'back' => '裏ラベル'] as $side => $label)
                <section>
                    <h2>{{ $label }}</h2>
                    @php($hasImage = isset($sake) && $sake->{$side.'_label_path'})
                    <button class="relative flex aspect-3/4 w-full flex-col items-center justify-center gap-3 overflow-hidden rounded-xl border-2 border-dashed border-jade/50 p-0 text-sm text-jade sm:text-base *:pointer-events-none" type="button" data-side="{{ $side }}" aria-labelledby="action-{{ $side }}">
                        <img class="peer absolute inset-x-0 top-0 h-[calc(100%-2.5rem)] w-full object-contain" alt="{{ $label }}のプレビュー"
                             @if ($hasImage) src="{{ route('sakes.labels.show', [$sake, $side], false) }}" @else hidden @endif>
                        <svg class="peer-[:not([hidden])]:hidden" width="44" height="44" viewBox="0 0 24 24" aria-hidden="true" fill="none"
                             stroke="currentColor" stroke-width="1.5" stroke-linejoin="round">
                            <path d="M3 7h4l2-3h6l2 3h4a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z"/>
                            <circle cx="12" cy="13" r="4"/>
                        </svg>
                        <span class="peer-[:not([hidden])]:absolute peer-[:not([hidden])]:bottom-0 peer-[:not([hidden])]:w-full peer-[:not([hidden])]:bg-jade peer-[:not([hidden])]:leading-10 peer-[:not([hidden])]:text-white" id="action-{{ $side }}">{{ $label }}を{{ $hasImage ? "撮り直す" : "撮影" }}</span>
                    </button>
                </section>
            @endforeach
        </div>
        @isset($sake)
            <p>画像をタップして撮影し、下の「保存」で商品情報と一緒に保存します。表ラベルはカードにも使われます。</p>
        @else
            <p>表と裏の写真を確認して「AI入力」を押すと、2枚をGeminiに送信します。候補をタップすると、その銘柄の表裏ラベルとカード画像を更新します。</p>
            <form id="label-upload" class="mt-4 grid gap-3" method="post" action="{{ route('sakes.labels.analyze', [], false) }}">
                @csrf
                <button type="submit" class="primary" disabled>AI入力</button>
                <span role="status"></span>
                <div id="label-candidates" class="grid gap-2 [&_button]:text-left"></div>
                <a hidden>登録した銘柄を確認</a>
            </form>
        @endisset
        <dialog class="w-[min(94vw,640px)] space-y-3 [&_video]:max-h-[65dvh] [&_video]:w-full [&_video:not(.live)]:hidden" id="label-viewfinder" aria-labelledby="label-camera-title">
            <h2 id="label-camera-title"></h2>
            <p role="status"></p>
            <video autoplay muted playsinline></video>
            <div class="actions justify-between">
                <button type="button" data-cancel>キャンセル</button>
                <button type="button" class="primary" data-snap disabled>撮影する</button>
            </div>
        </dialog>
    <script type="module">
        {!! file_get_contents(resource_path('js/sake-labels.js')) !!}
    </script>
