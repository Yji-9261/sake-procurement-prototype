# 酒帳｜バックエンド仕様

[機能別仕様](../docs/index.md) · [プロジェクト概要](../README.md) · [フロントエンド仕様](resources/README.md)

Laravel、MySQL、Laravel Sailを使用する。画面はBlade、認証はFortify、レシート解析はPrism経由のGeminiを使用する。金額は円単位の整数、容量はml、在庫は本数。商品Noは表示・運用用の番号で、DBの主キーとは別に管理する。

## ローカル環境

作業ディレクトリは `backend`。DockerとComposerの依存関係を用意する。初回のみ `.env.example` を基に `.env` を作成し、既存環境の設定やAPP_KEYは上書きしない。

- [compose.yaml](compose.yaml) のWeb公開ポートは未指定時80。8000番で使う場合は `APP_PORT=8000` と `APP_URL=http://localhost:8000` を両方設定する。
- SailのMySQLでは `DB_CONNECTION=mysql`、`DB_HOST=mysql`、`DB_PORT=3306` とし、DB名・ユーザー名・パスワードをコンテナの設定と合わせる。生産元ソートはMySQLのFIELD関数を使い、SQLiteのテストではCASEで同じ順を再現する。
- レシートを使う場合は後述のGemini設定も行う。APIキー・パスワードをコミットしない。

```bash
# vendor がない場合は、対応するPHP環境で composer install を先に実行
./vendor/bin/sail up -d
# 管理画面用の Tailwind CSS をビルドする
npm ci
npm run build
# 新規環境で APP_KEY が空の場合のみ実行
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan route:list
```

[DatabaseSeeder](database/seeders/DatabaseSeeder.php) は全環境でUserSeederと[StoreSeeder](database/seeders/StoreSeeder.php)を実行する。再実行すると店舗ID 1（本店）は「酒の地図」、ID 2は「異な味な」に更新される。local・testing環境ではさらに[SakeSeeder](database/seeders/SakeSeeder.php)が見本9銘柄、[PaginationSakeSeeder](database/seeders/PaginationSakeSeeder.php)がページ確認用120銘柄を登録する。初期利用者と見本データを含むため、`./vendor/bin/sail artisan db:seed` は開発用DBで実行する。

## 認証とルート

[Fortify設定](config/fortify.php)と[プロバイダー](app/Providers/FortifyServiceProvider.php)がログイン画面、メールアドレスとパスワードによる認証、試行回数制限を管理する。ログイン成功時の既定遷移先は `/home`。ログイン画面には登録リンクがないが、設定上は `Features::registration()` が有効。公開環境では登録経路と利用者の運用方針を確認する。

| HTTP | パス | 処理 |
|---|---|---|
| GET | `/` | `/home` へ転送。未認証ならログインへ |
| GET / POST | `/login` | Fortifyの画面表示・ログイン |
| POST | `/logout` | ログアウト |
| GET | `/home` | SakeController@index で在庫集計・並べ替え |
| GET / POST | `/sakes/create` / `/sakes` | SakeController@create / store で手動入荷 |
| DELETE | `/sakes/{sake}` | 編集画面で確認後に銘柄を論理削除し、在庫一覧へ戻る |
| GET / PUT | `/sakes/{id}/edit` / `/sakes/{sake}` | SakeController@edit / update で商品・在庫と撮影したラベルをまとめて更新 |
| GET | `/sakes/receipt` | ReceiptOcrController@index で商品照合用データを渡す |
| POST | `/api/v1/sakes/receipt/analyze` | ReceiptOcrController@analyze でJPEGを解析しSSEを配信 |
| POST | `/api/v1/sakes/receipt/store` | ReceiptOcrController@store で確認済み明細を保存 |
| GET | `/cards` | [お客様向け日本酒図鑑](../docs/cards/overview.md)。管理者ログイン不要 |
| GET | `/sakes/qr` | 仕入日ごとの一覧。1ページ最大50日分。仕入れ月（month、YYYY-MM）で検索 |
| GET | `/sakes/qr/brands` | 全銘柄をNo順に100件ずつ表示。日本酒名で検索可能 |
| POST | `/sakes/qr/preview` | 選択した銘柄のタグをプレビュー |
| GET | `/sakes/qr/{date}` | YYYY-MM-DDの仕入れを銘柄別にまとめたタグのプレビューとPDF |
| GET | `/qr/{number}?signature=…` | 署名を検証して銘柄名と日本時間の読み取り日を表示。旧形式の `/qr/{store}/{number}` も受け付ける |
| GET | `/sakes/menu` | 店舗別のメニュー編集表を表示 |
| GET | `/sakes/labels` | 表裏ラベルの撮影と端末内プレビュー |
| POST | `/sakes/labels` | AI入力でJPEG 2枚をGeminiに送信。判定名と似た銘柄を最大5件返す。判定時は保存しない |
| POST | `/sakes/{sake}/labels` | AI候補選択時に表裏を登録。表はカード画像も更新 |
| GET | `/sakes/{sake}/labels/{side}` | ログイン中の編集画面に表（front）・裏（back）を配信 |
| PUT | `/sakes/menu/{store}` | 選んだ実店舗のメニューを保存。別画面から更新済みなら409を返す |
| GET | `/sakes/menu/suggestions?q=銘柄名` | 未削除銘柄を部分一致で最大12件取得。正規化した完全一致を優先 |
| GET | `/api/user` | Sanctum認証済みのユーザー情報 |

[web.php](routes/web.php) の業務ルートは `auth` を使う。商品関連の画面は `private, no-store`。レシートのPOSTもWebセッションとCSRFで保護し、同一オリジンの相対URLに送信する。[api.php](routes/api.php) の `/api/user` は別経路。

## 在庫一覧のクエリ

[SakeIndexRequest](app/Http/Requests/SakeIndexRequest.php) と [SakeController](app/Http/Controllers/SakeController.php) が処理する。

- `location` は整数の店舗ID。省略時は共通ストックの本数を表示する。店舗指定時は保存済みの `store_menu_items` に該当銘柄IDがあれば「◯」、一致しなければ「-」。掲載状況で並べ替えてから100件ずつ表示する。画面の店舗名は `stores.name` をそのまま表示する。
- `number`、`name`、`area`、`stock`、`purchaseDate`、`retailPrice` はそれぞれ `asc` または `desc`。複数指定時はこの順で適用し、最後にNo昇順を追加する。例は `/home?stock=desc`。検索語 `q` の絞り込みはDBで行う。
- [SakeBrand](app/Models/SakeBrand.php) の `scopeSortArea` は [SwArea::ALL_AREA](app/Models/SwArea.php) の47都道府県と「不明」の順を使う。NULLなどリスト外の値はMySQLのFIELDで0になる。
- `latestBottle` は店舗や消費状況を問わず最新仕入日のボトルを参照する。同日はボトルIDが最大の行を使う。一覧の「定価」はその1本の税込定価。未設定なら「—」とする。

## 商品登録・更新

[SakeCreateUpdateRequest](app/Http/Requests/SakeCreateUpdateRequest.php) で検証し、[SakeService](app/Services/SakeService.php) とControllerで商品・在庫を同じトランザクション内で更新する。

| 項目 | 保存規則 |
|---|---|
| `no` | 新規のみ自動採番。999の上限を廃止し、手動指定・番号交換を禁止。作成・編集で送信された場合は拒否 |
| `name`、`ml` | 銘柄名は必須で255文字以内、容量は入荷時のみ必須、1〜99,999,999ml |
| `region`、`brew`、`taste` | 手動で新銘柄を作成するときは必須。編集時は元の値が空の項目に限り空欄を許可。生産地は指定リストで検証 |
| `memo`、参考価格2種（市場価格グラス・うちで売れる予想額グラス） | 任意。価格は0〜99,999,999円。未設定と0円を区別する |
| `qty`、`day`、`retail_price` | 手動入荷は1〜999本、仕入日YYYY-MM-DDが必須。税込定価は0〜99,999,999円またはNULL |

### 銘柄の照合と採番

- [SakeName](app/Support/SakeName.php) で全角・半角の幅を揃え、途中も含む空白を除去する。英字の大小や銘柄の別名は区別する。正規化結果のSHA-256を `sake_brands.name_key` に格納して一意制約を設ける。登録済み表示名は保持する。
- `resolveSake()` が手動・レシートの両方を処理する。銘柄名のみで判定し、容量・店舗を問わず再入荷では商品マスターを更新しない。手動・レシートの両方で論理削除済みを含む最大Noをロックして1を足す。編集で別の既存銘柄と同名になる場合は拒否する。
- `sake_purchases.volume_ml` と `retail_price` から `ceil(定価 × 80 ÷ 容量)`、`ceil(定価 × 180 ÷ 容量)` を算出する。例として1,800ml・5,500円なら245円と550円。定価がNULLなら両方ともNULL。計算結果を販売価格に転記しない。

### 共通在庫の本数調整

1. `stock` は変更後、`originalStock` は画面表示時の本数。両方とも共通ストックを表す0以上の整数。店舗の掲載状況は読み取り専用。編集リクエストで `stock` を省略すると本数は変更しない。
2. `adjustStock()` は銘柄行をロックして表示時の本数と比較する。不一致はエラーとし、商品情報の変更もロールバックする。
3. 本数の変更では `sake_brands.stock` のみ更新する。仕入れ履歴は入荷時に追加する。

## データベース設計

### 新規構築

空のDBで `./vendor/bin/sail artisan migrate` を実行する。ER図の15テーブルを作成する。旧DBを初期化する場合は全データが消えることを確認し、`./vendor/bin/sail artisan migrate:fresh --drop-views --seed` を使う。Laravelが履歴管理用に `migrations` を自動作成する。旧構成からのデータ変換は行わない。旧DBに対して差分として適用しないこと。

`.env` では `SESSION_DRIVER=file`、`CACHE_STORE=file`、`QUEUE_CONNECTION=sync` を使用する。管理者のパスワード再設定・二要素認証・パスキー用のテーブルや列は含めていない。

- `arrival_receipts` はレシート確定時の受付UUID、利用者ID、入力内容と明細順の商品IDを格納したJSON、作成日時を保持する。利用者IDは `users.id` を参照する。

## さけのわ参照データの設計

- `sw_` で始まるテーブルはさけのわAPIから取得する参照用データです。`sw_brand_flavor` では `sw_brand_id` と `sw_flavor_tag_id` の組み合わせを一意にします。
- 銘柄名、県名、蔵元名、フレーバーを店舗側に保持する設計。現在の手動入荷・レシート入荷では、さけのわAPIからの自動入力は行わない。
- `sake_brands.sw_brand_id` は任意で、参照先を削除するとNULLになります。さけのわに未掲載の商品も登録でき、参照先が削除されても商品と在庫は残ります。

### カード連携を含むER図

カード関連はDB定義のみ。認証や履歴登録画面・APIは未実装。列の `FK` は外部キー、`nullable` はNULLを許可する。

#### 銘柄・入荷・メニュー価格・論理削除

- `sake_brands` が全店共通の銘柄マスター。既存の `SakeName::normalize` で全角・半角を統一し空白を除去した銘柄名のSHA-256を `name_key` に格納する。DBの一意制約と組み合わせ、容量や店舗が異なる再入荷にも同じ銘柄IDとNoを使う。
- 仕入れは `sake_purchases` に1本1行で登録する。3本なら3行を作成し、同じトランザクションで`sake_brands.stock` を3増やす。仕入れ履歴の件数は消費や移動で減らさない。定価は容量ごとに80ml・180mlへ換算して円単位で切り上げる。定価不明なら換算額もNULL。
- グラス・1合の販売価格はメニュー作成画面で入力し、店舗別の `store_menu_items` に保存する。PDFには画面の価格を使用する。`sake_brands` の既存価格は候補検索と初期入力に使い、商品編集やメニュー保存では更新しない。
- 酒の削除は `sake_brands.deleted_at` に削除日時を設定する論理削除とする。メニュー行は残し、銘柄側だけで削除状態を管理する。削除後も価格・紹介文・写真・`sw_brand_id`・在庫・仕入れ履歴・カード・飲酒履歴を保持する。
- 削除済み銘柄は通常の在庫一覧、銘柄候補、新規カード取得の対象から除く。収集済みカードと飲酒履歴の表示では削除済み銘柄も参照する。欠品や販売終了だけでは論理削除しない。
- 銘柄照合は削除済みも含める。同名の再入荷時は元の銘柄を復元し、同じIDと共通Noを使う。再採番やメニューの重複作成は行わない。QRコードの照合には固定の銘柄IDまたは共通Noを使う。

#### QR表示

「QR表示」では在庫や仕入れ履歴に関係なく銘柄を選択し、No順にタグを発行する。

「仕入れ履歴」は未削除の銘柄の仕入れを日付別に一覧表示する。金額は仕入れ時に登録した税込定価×本数。未設定分は合計から除外する。現在庫に関係なく、同日の同じ銘柄は容量・本数を問わず1タグを発行する。サーバーでQRのマトリクスを生成し、ブラウザでプレビューとPDFを作る。

印刷用には `.env` の `QR_BASE_URL` に固定の公開先（例 `https://sake.example.com`）を設定し、配布前に別端末で読み取る。未設定時は発行画面のアクセス先を使う。localhostや一時トンネルのURLを印刷すると別端末やトンネル終了後にアクセスできない。署名対象は共通Noを含む相対パスのみ。有効期限なし。仕入日や店舗に依存しない。同じURLを維持するには公開先・APP_KEY・銘柄Noを維持する。論理削除された銘柄は表示しない。現段階ではページを開くたびに日本時間の当日を表示し、カードや飲酒履歴を登録しない。

#### カードと飲酒履歴

- `cards` は顧客と銘柄の組で一意。どちらの店で飲んでも同じカードを使う。LINEログインは主要機能の実装後に対応する。
- QRコードでの飲酒履歴は、同じ顧客・同じ銘柄につき日本時間の暦日ごとに1件まで。サーバーが読み取りを受け付けた日（Asia/Tokyo）を `drunk_on` に記録する。日付が変われば再登録できる。
- 同じ日の再読み取りは「本日は記録済み」として既存の履歴を返す。別店舗での読み取りや同時送信でも履歴を増やさず、最初に登録した店舗を保持する。店舗IDは一意制約に含めない。
- 銘柄ごとの飲酒日数は `COUNT(DISTINCT drunk_on)`、初回・最終日は `MIN(drunk_on)`・`MAX(drunk_on)` で求める。読み取り回数や杯数は集計しない。
- QR経由だけに制約を適用するため、MySQLの生成列 `qr_drunk_on` を `CASE WHEN source = 'qr' THEN drunk_on ELSE NULL END` で定義する。記録経路はサーバー側で決める。写真などQR以外の登録ルールは別途決める。
- カード仕様書5-3・5-4に従い、履歴一覧は日付順に銘柄と店舗を表示し、カード詳細でも飲んだ店舗を確認できる。店舗不明のときは `store_id` をNULLで登録できる。
- 図は登録ユーザーを想定。登録なしで開始する方式は未決定。導入する場合は匿名の顧客IDと継続的な認証手段を用意し、後から本人が連携したアカウントへ引き継ぐ。

[テーブル定義と複合ユニーク制約、検索用インデックス](../docs/database/er.md) を参照。図の「複合UK」は同じ番号の列の組に対する一意制約を表す。

## レシートOCRの設定（Prism / Gemini）

作業ディレクトリは `backend`。Sailを起動してから作業する。
[PrismのGeminiプロバイダー](https://prismphp.com/providers/gemini/)を使用する。

### 初回導入時に実行したコマンド

```bash
./vendor/bin/sail composer require prism-php/prism
./vendor/bin/sail artisan vendor:publish --tag=prism-config
./vendor/bin/sail composer require laravel/sanctum
```

Prism v0.103.0 と Sanctum v4.5.0 を導入。既存の `routes/api.php` では
`auth:sanctum`、`bootstrap/app.php` では `statefulApi()` を使用している。
レシート解析・入荷確定のPOSTは routes/web.php の auth で保護する。
同一オリジンの相対URLにセッションCookieとCSRFトークンを送信する。
別の環境での復元は `./vendor/bin/sail composer install` を使用する。
公開済みの `config/prism.php` は再公開するとカスタマイズが消える可能性がある。

### 環境変数

既存の `.env` の以下の3項目を使用する。キーをブラウザやGitに含めない。

```dotenv
GOOGLE_GEMINI_API_KEY=
GOOGLE_GEMINI_API_MODEL=gemini-3.5-flash-lite
GOOGLE_GEMINI_THINKING_LEVEL=LOW
```

モデル名は利用可能な画像入力・ストリーミング対応モデルに合わせる。
`config/prism.php` の Gemini キーは既存の `GOOGLE_GEMINI_API_KEY` を優先し、
未定義時のみ `GEMINI_API_KEY` を参照する。モデルは `config/services.php` から取得。
設定変更後は以下を実行する。

```bash
./vendor/bin/sail artisan config:clear
./vendor/bin/sail artisan route:list --path=receipt
./vendor/bin/sail artisan test --filter=ReceiptOcrTest
```

テストは外部通信を禁止し、GeminiのHTTP応答を模擬する。実際のキーの有効性やOCR精度は検証しない。

### レシート入荷

1. 「入荷処理」で仕入れリストを開く。最初から手入力でき、画像なしでも受付UUIDで確定できる。レシートを使う場合は「レシート撮影」または「画像を選択」を押す。スマホのカメラにはHTTPSと使用許可が必要。
2. 「撮影して解析」またはJPEG選択で画像をGeminiへ送る。送信可能な画像を使う。Fetchで POST /api/v1/sakes/receipt/analyze に multipart/form-data の image として送る。上限は5 MiB。PHPやプロキシのアップロード上限も確認する。
3. LaravelがJPEGを検証してBase64に変換し、ReceiptOcrServiceで短い指示とJSONの出力例を添えてPrismの asStream() を呼ぶ。接続タイムアウト10秒、HTTPタイムアウト120秒。リバースプロキシではレスポンスのバッファリングを無効にする。
4. response()->stream() のSSEを resources/js/receipt_ocr.js で読み取る。status と delta は進捗表示に使う。正常終了かつJSON検証済みの complete で受付IDと明細を受け取る。入力不正は422、設定不足は503、配信中の失敗は failed で通知する。中断時は再解析できる。
5. 正規化した銘柄名が一致すると登録済み商品を選択する。新規銘柄の生産地・蔵名・フレーバーは入力値を登録し、空欄も許可する。Geminiには税込金額を要求する。単価は編集可能な税込定価の候補とし、判定できない場合は空欄を許可する。各金額は独立して保存し、再計算や差額の調整は行わない。
6. 「入荷確定」で POST /api/v1/sakes/receipt/store に編集済みJSONを送る。商品、仕入れ履歴、ストック在庫、arrival_receipts の入荷記録を一括保存する。画像はDBに保存しない。同じ受付ID・同じ内容の再送では在庫を増やさない。再解析では別の受付IDが発行される。

### レシートAPIのデータ契約

[ReceiptOcrController](app/Http/Controllers/ReceiptOcrController.php) は [ReceiptOcrRequest](app/Http/Requests/ReceiptOcrRequest.php) で画像を検証し、[ReceiptOcrService](app/Services/ReceiptOcrService.php) で生成の正常終了とJSONの構造を検証する。

| SSEイベント | データ |
|---|---|
| `status` | `message` に解析状況 |
| `delta` | `text` に生成中のテキスト断片。単独ではJSONとして扱わない |
| `complete` | `id`、`data`、`timing`。この時点ではDB未登録 |
| `failed` | `message` に再撮影や再試行の案内。完了前の切断も失敗として扱う |

新規銘柄では、各明細の `region`（都道府県）、`brew`（蔵名）、`taste`（フレーバー）、`memo`（メニュー用コメント）、`market_glass_price`（市場価格）、`my_glass_price`（自店で売れる予想額）も登録する。価格は一般的な居酒屋を想定した80mlあたりの税込推定額で、レシート合計には含めない。既存銘柄は上書きしない。同一銘柄が複数行ある場合は最初の行の情報を採用する。

確定時は `complete.data` の各項目と `id` を同じ階層に置く。下記は既存商品を1本入荷するリクエスト例。IDは実際の解析結果・商品に置き換える。

```json
{
  "id": "71245238-698c-4e85-b18c-c3c71a96ad6d",
  "purchaseDate": "2026-12-19",
  "storeName": "見本酒店",
  "paymentMethod": "現金",
  "invoiceNumber": "",
  "notes": "",
  "totalAmount": 1800,
  "items": [
    {"sakeId": 12, "name": "見本酒", "capacity": 720, "quantity": 1, "unitPrice": 1800, "lineTotal": 1800}
  ]
}
```

- [ReceiptStoreRequest](app/Http/Requests/ReceiptStoreRequest.php) は受付UUID、購入日、1〜999行の明細を検証する。銘柄、容量、本数は必須。単価・明細額・レシート合計はNULLを許可する。
- `sakeId` 指定時はIDと正規化した銘柄を照合する。未指定でも既存銘柄を優先し、同じ名前の明細は容量違いも同じNoに入荷する。
- 同じ受付IDで利用者または内容が異なる再送は拒否する。異なる受付ID間では同一画像の重複判定は行わない。

### レシート解析の速度計測

撮影時は1600×1200を希望し、縦横比を保って長辺1600px・短辺1200px以内、JPEG品質80%に変換する。選択画像は変換後の方が小さい場合だけ採用し、再解析では送信画像を再利用する。
成功時に画面に処理時間を表示する。ブラウザのコンソールで Receipt OCR を確認すると、送信サイズ bytes、サーバーでの解析開始から最初のテキストまでの firstDeltaMs、検証完了までの analysisMs、画像準備から明細反映までの totalMs が分かる。各時間は重複するので加算しない。
同じ画像で比較するときは GOOGLE_GEMINI_THINKING_LEVEL を LOW または MINIMAL に変更し、Sailで artisan config:clear を実行する。時間とあわせて銘柄・金額の読み取り精度も確認する。

## 店舗別メニューのPDF出力

「行を追加」でだけ「ストック増減」の初期値を−1にする。入力値はメニュー保存・PDFの列には含めない。確認後にブラウザでPDFを準備し、`PUT /sakes/menu/{store}` でメニューの保存と共通ストックの増減を同じトランザクションで処理してからダウンロードする。銘柄名を正規化して行ごとの増減を合算し、未登録銘柄・在庫不足では全件取り消す。店舗行をロックし、古い `revision` の再送を拒否して二重更新を防止する。在庫増減履歴を保持しない。

`GET /sakes/menu/suggestions?glass_price=680` は登録グラス価格との差の絶対値、次にNoの昇順で最大12件を返す。価格がNULLの銘柄と論理削除済みの銘柄を除外する。銘柄名検索の `q` とは併用しない。

「メニュー作成」は実店舗を選択し、各店舗の最新の保存内容を復元する。未保存の店舗は空行から始める。日本酒名に一致する銘柄の情報を補完し、表で手修正・並べ替えした値をPDFで出力する。「保存」で選択中の店舗の行順・手入力内容・注意書きを `store_menus` と `store_menu_items` に上書き保存する。全管理者で共有し、銘柄マスターや在庫が変わっても保存内容は維持する。合う料理は日本酒の新規登録・編集時に `sake_brands.food_pairing` へ保存する。
Noは手入力。日本酒名の完全一致・候補選択・Enterで登録済みのグラス価格・1合価格を反映する。価格検索で選んだ場合は両価格を維持する。

[MenuController](app/Http/Controllers/MenuController.php) は店舗ごとに保存したメニューを取得する。個別入力の候補は在庫を問わない。PDF生成はブラウザで行い、サーバーへのファイル保存やGoogle Sheetsへの送信は行わない。

[PDF生成処理](resources/js/sake-menu-pdf.js) は各行のフレーバーとコメントを「特徴」にまとめ、A4横で通常28行まで印刷する。行の途中での分割は1行がページ全体より高い場合に限る。各ページに見出しと任意の注意書きを掲載する。端末の日本語フォントで描画した約305dpiの画像を [pdf-lib 1.17.1](public/sake/vendor/pdf-lib/LICENSE.md) でPDF化する。

## 確認用コマンド

```bash
./vendor/bin/sail artisan route:list
./vendor/bin/sail artisan test --filter='LoginViewTest|SakeViewTest|ReceiptOcrTest|MenuTest'
```

[統合テスト](tests/Feature/SakeMigrationTest.php) はSQLiteのメモリDBでテーブル作成・ロールバック・再作成とER図のカラム照合を検証する。
