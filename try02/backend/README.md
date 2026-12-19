# データベース設計

この図は店舗の在庫管理とさけのわの参照データを分ける設計案です。現在の[マイグレーション](database/migrations)には未反映の変更を含みます。

## 在庫と仕入れ履歴

- `sakes` は店舗の商品マスターです。商品番号は全店で一意とし、販売価格は商品ごとに設定します。
- `bottles` には仕入れた日本酒を1本につき1行登録し、仕入日と仕入れ価格を記録します。店舗間の移動時は同じ行の `store_id` を更新します。
- 現在庫は `finished_at IS NULL` の行を商品・保管場所ごとに数えます。開封済みでも消費完了までは在庫に含めます。消費後も行を残し、仕入れ履歴を保持します。

## さけのわとの連携

- `sw_` で始まるテーブルはさけのわAPIから取得する参照用データです。`sw_brand_flavor` では `brand_id` と `flavor_tag_id` の組み合わせを一意にします。
- 商品登録時に銘柄名、県名、蔵元名、フレーバーを店舗側にコピーできます。APIの再取得で店舗側の値は上書きしません。
- `sakes.sw_brand_id` は任意で、外部キー制約を設けません。さけのわに未掲載の商品も登録でき、参照先が削除されても商品と在庫は残ります。

## ER図

この図では実線を外部キーによる関連、破線をアプリケーション上の任意参照に使用します。`nullable` はNULLを許可する列を示します。

```mermaid
erDiagram
    %% 店舗管理データ
    sakes ||--o{ bottles : "商品"
    stores ||--o{ bottles : "保管"

    %% さけのわ参照データ
    sw_areas ||--o{ sw_breweries : "所属"
    sw_breweries ||--o{ sw_brands : "製造"
    sw_brands ||--o{ sw_brand_flavor : "関連"
    sw_flavor_tags ||--o{ sw_brand_flavor : "関連"

    %% 外部キー制約を持たない任意参照
    sw_brands |o..o{ sakes : "参照"

    %% アプリケーション管理データ
    users {
        unsignedBigInteger id PK
        string name
        string email UK
        timestamp email_verified_at "nullable"
        string password
        text two_factor_secret "nullable"
        text two_factor_recovery_codes "nullable"
        timestamp two_factor_confirmed_at "nullable"
        string(100) remember_token "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    sakes {
        unsignedBigInteger id PK
        unsignedBigInteger sw_brand_id "nullable"
        unsignedInteger no UK
        string(255) name
        unsignedInteger capacity "容量（ml）"
        string(4) area_name "nullable"
        string(255) brewery_name "nullable"
        text flavor "nullable"
        unsignedInteger my_glass_price "nullable 自店舗グラス販売価格"
        unsignedInteger market_glass_price "nullable 市場グラス販売価格"
        unsignedInteger glass_price "nullable 定価グラス販売価格"
        unsignedInteger go_price "nullable 定価1合販売価格"
        text comment "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    bottles {
        unsignedBigInteger id PK
        unsignedBigInteger sake_id FK
        unsignedBigInteger store_id FK
        unsignedInteger purchase_price "仕入れ価格"
        date purchased_on "仕入日"
        timestamp opened_at "nullable 開封日時"
        timestamp finished_at "nullable 消費完了日時"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    stores {
        unsignedBigInteger id PK
        string(255) name UK
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    %% さけのわAPIから収集する参照データ
    sw_areas {
        unsignedBigInteger id PK
        string(4) name
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    sw_brands {
        unsignedBigInteger id PK
        unsignedBigInteger brewery_id FK
        string(255) name
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    sw_breweries {
        unsignedBigInteger id PK
        unsignedBigInteger area_id FK
        string(64) name
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    sw_flavor_tags {
        unsignedBigInteger id PK
        string(255) tag UK
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    sw_brand_flavor {
        unsignedBigInteger id PK
        unsignedBigInteger flavor_tag_id FK
        unsignedBigInteger brand_id FK
    }
```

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

既存の `.env` の以下の2項目を使用する。キーをブラウザやGitに含めない。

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

初回は backend で次のマイグレーションを実行する。保管場所「ストック」も必要。

```bash
./vendor/bin/sail artisan migrate --path=database/migrations/2026_12_17_100000_create_arrival_receipts_table.php
```

1. ログインして「入荷処理」から「レシート撮影」または「レシート読込」を選ぶ。GET /sakes/receipt?mode=camera はカメラを起動する。スマホではHTTPSとカメラの使用許可が必要。
2. 「撮影して解析」またはJPEG選択で画像をGeminiへ送る。送信可能な画像を使う。Fetchで POST /api/v1/sakes/receipt/analyze に multipart/form-data の image として送る。上限は5 MiB。PHPやプロキシのアップロード上限も確認する。
3. LaravelがJPEGを検証してBase64に変換し、ReceiptOcrServiceで短い指示とJSONの出力例を添えてPrismの asStream() を呼ぶ。接続タイムアウト10秒、HTTPタイムアウト120秒。リバースプロキシではレスポンスのバッファリングを無効にする。
4. response()->stream() のSSEを resources/js/receipt_ocr.js で読み取る。status と delta は進捗表示に使う。正常終了かつJSON検証済みの complete で受付IDと明細を受け取る。入力不正は422、設定不足は503、配信中の失敗は failed で通知する。中断時は再解析できる。
5. 銘柄と容量が一意に一致すると登録済み商品を選択する。新規商品の生産地・蔵名・フレーバーは未入力で登録する。明細はCSV出力できる。単価・合計価格・レシート合計は印字額をそのまま入力する。各金額は独立して保存し、再計算や差額の調整は行わない。
6. 「入荷確定」で POST /api/v1/sakes/receipt/store に編集済みJSONを送る。商品、ストックのボトル、arrival_receipts の入荷記録を一括保存する。画像はDBに保存しない。同じ受付ID・同じ内容の再送では在庫を増やさない。再解析では別の受付IDが発行される。

### レシート解析の速度計測

撮影時は1600×1200を希望し、縦横比を保って長辺1600px・短辺1200px以内、JPEG品質80%に変換する。選択画像は変換後の方が小さい場合だけ採用し、再解析では送信画像を再利用する。
成功時に画面に処理時間を表示する。ブラウザのコンソールで Receipt OCR を確認すると、送信サイズ bytes、サーバーでの解析開始から最初のテキストまでの firstDeltaMs、検証完了までの analysisMs、画像準備から明細反映までの totalMs が分かる。各時間は重複するので加算しない。
同じ画像で比較するときは GOOGLE_GEMINI_THINKING_LEVEL を LOW または MINIMAL に変更し、Sailで artisan config:clear を実行する。時間とあわせて銘柄・金額の読み取り精度も確認する。

## 店舗別メニューのCSV出力

「メニュー作成」で１号店（本店）・２号店の在庫商品をNo順に表示する。各行の上下ボタンで店舗別に並べ替え、CSVをダウンロードする。順序は再読み込みでNo順に戻り、商品Noや在庫は変わらない。
CSVはBOM付きUTF-8。定価グラス・定価1合を使用し、未設定値は空欄とする。ExcelでNoの先頭のゼロを維持する場合はNo列を文字列として取り込む。
