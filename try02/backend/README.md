# 酒帳｜バックエンド仕様

[プロジェクト概要](../README.md) · [フロントエンド仕様](resources/README.md)

Laravel、MySQL、Laravel Sailを使用する。画面はBlade、認証はFortify、レシート解析はPrism経由のGeminiを使用する。金額は円単位の整数、容量はml、在庫は本数。商品Noは表示・運用用の番号で、DBの主キーとは別に管理する。

## ローカル環境

作業ディレクトリは `backend`。DockerとComposerの依存関係を用意する。初回のみ `.env.example` を基に `.env` を作成し、既存環境の設定やAPP_KEYは上書きしない。

- [compose.yaml](compose.yaml) のWeb公開ポートは未指定時80。8000番で使う場合は `APP_PORT=8000` と `APP_URL=http://localhost:8000` を両方設定する。
- SailのMySQLでは `DB_CONNECTION=mysql`、`DB_HOST=mysql`、`DB_PORT=3306` とし、DB名・ユーザー名・パスワードをコンテナの設定と合わせる。生産元ソートはMySQLのFIELD関数を使い、SQLiteのテストではCASEで同じ順を再現する。
- レシートを使う場合は後述のGemini設定も行う。APIキー・パスワードをコミットしない。

```bash
# vendor がない場合は、対応するPHP環境で composer install を先に実行
./vendor/bin/sail up -d
# 新規環境で APP_KEY が空の場合のみ実行
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan route:list
```

[DatabaseSeeder](database/seeders/DatabaseSeeder.php) はUserSeederを呼び、local・testing環境ではさらに [SakeSeeder](database/seeders/SakeSeeder.php) を実行する。サンプルが必要な開発DBでのみ `./vendor/bin/sail artisan db:seed` を実行する。業務用のDBでは利用者と保管場所「本店」「2号店」「ストック」を用意する。

## 認証とルート

[Fortify設定](config/fortify.php)と[プロバイダー](app/Providers/FortifyServiceProvider.php)がログイン画面、メールアドレスとパスワードによる認証、試行回数制限を管理する。ログイン成功時の既定遷移先は `/home`。ログイン画面には登録リンクがないが、設定上は `Features::registration()` が有効。公開環境では登録経路と利用者の運用方針を確認する。

| HTTP | パス | 処理 |
|---|---|---|
| GET | `/` | `/home` へ転送。未認証ならログインへ |
| GET / POST | `/login` | Fortifyの画面表示・ログイン |
| POST | `/logout` | ログアウト |
| GET | `/home` | SakeController@index で在庫集計・並べ替え |
| GET / POST | `/sakes/create` / `/sakes` | SakeController@create / store で手動入荷 |
| GET / PUT | `/sakes/{id}/edit` / `/sakes/{sake}` | SakeController@edit / update で商品・在庫を更新 |
| GET | `/sakes/receipt` | ReceiptOcrController@index で商品照合用データを渡す |
| POST | `/api/v1/sakes/receipt/analyze` | ReceiptOcrController@analyze でJPEGを解析しSSEを配信 |
| POST | `/api/v1/sakes/receipt/store` | ReceiptOcrController@store で確認済み明細を保存 |
| GET | `/sakes/qr?store={id}` | QR一覧。実店舗の在庫が1本以上の銘柄をNo順に表示 |
| GET | `/sakes/qr/{store}/{number}` | QR詳細。店舗IDと銘柄の共通Noを含む署名付きURLをSVGに変換 |
| GET | `/qr/{store}/{number}?signature=…` | 署名を検証して銘柄名とアクセス日の日本時間を表示。ログイン不要 |
| GET | `/sakes/menu` | MenuController で店舗別のメニューを生成 |
| GET | `/api/user` | Sanctum認証済みのユーザー情報 |

[web.php](routes/web.php) の業務ルートは `auth` を使う。商品関連の画面は `private, no-store`。レシートのPOSTもWebセッションとCSRFで保護し、同一オリジンの相対URLに送信する。[api.php](routes/api.php) の `/api/user` は別経路。

## 在庫一覧のクエリ

[SakeIndexRequest](app/Http/Requests/SakeIndexRequest.php) と [SakeController](app/Http/Controllers/SakeController.php) が処理する。

- `location` は整数の店舗ID。総在庫では省略する。指定時は対象店舗の在庫数を `stock` として返す。商品自体は全件取得する。画面の「１号店」はDBの「本店」、「２号店」は「2号店」に対応する。
- `number`、`name`、`area`、`stock`、`purchaseDate`、`retailPrice` はそれぞれ `asc` または `desc`。複数指定時はこの順で適用し、最後にNo昇順を追加する。例は `/home?stock=desc`。検索語 `q` の絞り込みはブラウザで行う。
- [Sake](app/Models/Sake.php) の `scopeSortArea` は [Area::ALL_AREA](app/Models/Area.php) の47都道府県と「不明」の順を使う。NULLなどリスト外の値はMySQLのFIELDで0になる。
- `latestBottle` は店舗や消費状況を問わず最新仕入日のボトルを参照する。同日はボトルIDが最大の行を使う。一覧の「定価」はその1本の税込定価。未設定なら「—」とする。

## 商品登録・更新

[SakeCreateUpdateRequest](app/Http/Requests/SakeCreateUpdateRequest.php) で検証し、[SakeService](app/Services/SakeService.php) とControllerで商品・在庫を同じトランザクション内で更新する。

| 項目 | 保存規則 |
|---|---|
| `no` | 新規のみ自動採番。999の上限を廃止し、手動指定・番号交換を禁止。作成・編集で送信された場合は拒否 |
| `name`、`ml` | 銘柄名は必須で255文字以内、容量は入荷時のみ必須、1〜99,999,999ml |
| `region`、`brew`、`taste` | 手動で新銘柄を作成するときは必須。編集時は元の値が空の項目に限り空欄を許可。生産地は指定リストで検証 |
| `memo`、販売価格4種 | 任意。価格は0〜99,999,999円。未設定と0円を区別する |
| `qty`、`day`、`retail_price` | 手動入荷は1〜999本、仕入日YYYY-MM-DDが必須。税込定価は0〜99,999,999円またはNULL |

### 銘柄の照合と採番

- [SakeName](app/Support/SakeName.php) で全角・半角の幅を揃え、途中も含む空白を除去する。英字の大小や銘柄の別名は区別する。正規化結果のSHA-256を `sake_brands.name_key` に格納して一意制約を設ける。登録済み表示名は保持する。
- `resolveSake()` が手動・レシートの両方を処理する。銘柄名のみで判定し、容量・店舗を問わず再入荷では商品マスターを更新しない。手動・レシートの両方で共通ストック行をロックし、論理削除済みを含む最大Noに1を足す。編集で別の既存銘柄と同名になる場合は拒否する。
- `sake_purchases.volume_ml` と `retail_price` から `ceil(定価 × 80 ÷ 容量)`、`ceil(定価 × 180 ÷ 容量)` を算出する。例として1,800ml・5,500円なら245円と550円。定価がNULLなら両方ともNULL。計算結果を販売価格に転記しない。

### 店舗別の本数調整

1. `stock` は変更後、`originalStock` は画面表示時の本数。両方とも「本店」「2号店」「ストック」をキーとする0以上の整数。編集リクエストで `stock` を省略すると本数は変更しない。
2. `adjustStock()` は店舗別の在庫行をロックして表示時の本数と比較する。不一致や店舗未登録はエラーとし、商品情報の変更もロールバックする。
3. 本数の変更や店舗間移動では `sake_stores.quantity` のみ更新する。仕入れ履歴は入荷時に追加する。

## データベース設計

### 新規構築

空のDBで `./vendor/bin/sail artisan migrate` を実行する。ER図の15テーブルと販売状態ビューを直接作成する。Laravelが履歴管理用に `migrations` を自動作成する。旧構成からのデータ変換は行わない。旧DBに対して差分として適用しないこと。

`.env` では `SESSION_DRIVER=file`、`CACHE_STORE=file`、`QUEUE_CONNECTION=sync` を使用する。管理者のパスワード再設定・二要素認証・パスキー用のテーブルや列は含めていない。

- `arrival_receipts` はレシート確定時の受付UUID、利用者ID、入力内容と明細順の商品IDを格納したJSON、作成日時を保持する。利用者IDは外部キー制約なし。

## さけのわ参照データの設計

- `sw_` で始まるテーブルはさけのわAPIから取得する参照用データです。`sw_brand_flavor` では `sw_brand_id` と `sw_flavor_tag_id` の組み合わせを一意にします。
- 銘柄名、県名、蔵元名、フレーバーを店舗側に保持する設計。現在の手動入荷・レシート入荷では、さけのわAPIからの自動入力は行わない。
- `sake_menus.sw_brand_id` は任意で、外部キー制約を設けません。さけのわに未掲載の商品も登録でき、参照先が削除されても商品と在庫は残ります。

### カード連携を含むER図

カード関連はDB定義のみ。認証や履歴登録画面・APIは未実装。列の `FK` は外部キー、`nullable` はNULLを許可する。破線には制約のない参照やビューへの関連も含める。

#### 銘柄・入荷・共通販売価格・論理削除

- `sake_brands` が全店共通の銘柄マスター。既存の `SakeName::normalize` で全角・半角を統一し空白を除去した銘柄名のSHA-256を `name_key` に格納する。DBの一意制約と組み合わせ、容量や店舗が異なる再入荷にも同じ銘柄IDとNoを使う。
- 仕入れは `sake_purchases` に1本1行で登録する。3本なら3行を作成し、同じトランザクションでストックの `quantity` を3増やす。仕入れ履歴の件数は消費や移動で減らさない。定価は容量ごとに80ml・180mlへ換算して円単位で切り上げる。定価不明なら換算額もNULL。
- 販売価格は１号店・２号店で共通。銘柄ごとに最大1件の `sake_menus` でグラス販売価格（`glass_price`）と1合販売価格（`go_price`）を管理する。どちらの店舗のメニューやCSVでも同じ値を使う。仕入れ時の定価換算額や参考価格とは別に設定する。
- 酒の削除は `sake_brands.deleted_at` に削除日時を設定する論理削除とする。メニュー行は残し、銘柄側だけで削除状態を管理する。削除後も価格・紹介文・写真・`sw_brand_id`・在庫・仕入れ履歴・カード・飲酒履歴を保持する。
- 削除済み銘柄は通常の在庫一覧、販売状態ビュー、店舗メニュー、CSV、新規カード取得の対象から除く。収集済みカードと飲酒履歴の表示では削除済み銘柄も参照する。欠品や販売終了だけでは論理削除しない。
- 銘柄照合は削除済みも含める。同名の再入荷時は元の銘柄を復元し、同じIDと共通Noを使う。再採番やメニューの重複作成は行わない。QRコードの照合には固定の銘柄IDまたは共通Noを使う。

#### 店舗別の販売状態

`store_sale_statuses` は未削除の銘柄と実店舗の組ごとに1行を返す読み取り専用ビュー。状態は保存せず、下表の上から順に判定する。在庫行がない場合は0本。ストックは販売店舗に含めない。

| 優先順位 | 対象店舗の在庫 | 共通ストックの在庫 | sale_status |
|---|---|---|---|
| 1 | 1本以上 | 任意 | 販売中 |
| 2 | 0本 | 1本以上 | 入荷予定 |
| 3 | 0本 | 0本 | 販売終了 |

他店舗の在庫は判定に使わない。共通ストックにのみ在庫があれば両店とも入荷予定とする。販売状態とメニューの掲載有無は別に扱う。

#### QR表示

管理者が「QR表示」を開くと、ストックを除く実店舗のうちID順で最初の店舗が選択される。QR画像はサーバー内で生成する。別端末で読む場合は、その端末から接続可能なURLで管理画面を開く。トンネルのURLが変わった場合は新しいURLでQR詳細を開き直す。

署名は店舗IDと共通Noを含むパスに対して発行し、有効期限は設けない。既に発行したQRは在庫がなくなっても利用できる。論理削除された銘柄は表示しない。現段階ではページを開くたびに日本時間の当日を表示し、カードや飲酒履歴を登録しない。

#### カードと飲酒履歴

- `cards` は顧客と銘柄の組で一意。どちらの店で飲んでも同じカードを使う。LINEログインは主要機能の実装後に対応する。
- QRコードでの飲酒履歴は、同じ顧客・同じ銘柄につき日本時間の暦日ごとに1件まで。サーバーが読み取りを受け付けた日（Asia/Tokyo）を `drunk_on` に記録する。日付が変われば再登録できる。
- 同じ日の再読み取りは「本日は記録済み」として既存の履歴を返す。別店舗での読み取りや同時送信でも履歴を増やさず、最初に登録した店舗を保持する。店舗IDは一意制約に含めない。
- 銘柄ごとの飲酒日数は `COUNT(DISTINCT drunk_on)`、初回・最終日は `MIN(drunk_on)`・`MAX(drunk_on)` で求める。読み取り回数や杯数は集計しない。
- QR経由だけに制約を適用するため、MySQLの生成列 `qr_drunk_on` を `CASE WHEN source = 'qr' THEN drunk_on ELSE NULL END` で定義する。記録経路はサーバー側で決める。写真などQR以外の登録ルールは別途決める。
- カード仕様書5-3・5-4に従い、履歴一覧は日付順に銘柄と店舗を表示し、カード詳細でも飲んだ店舗を確認できる。店舗は `stores.type = 0` の実店舗に限定し、ストックは候補から除外する。保存時もサーバーで店舗種別を検証する。
- 図は登録ユーザーを想定。登録なしで開始する方式は未決定。導入する場合は匿名の顧客IDと継続的な認証手段を用意し、後から本人が連携したアカウントへ引き継ぐ。

Mermaidの `UK` は列単位の記号で、複数列の組み合わせを指定する専用構文はない。この図では同一テーブル内で「複合UK」と記した2列を一組として扱う。各列単独の重複は許可する。

| テーブル | 複合ユニーク制約 |
|---|---|
| `sake_stores` | `UNIQUE (sake_brand_id, store_id)` |
| `cards` | `UNIQUE (customer_id, sake_brand_id)` |
| `drink_histories` | `UNIQUE (card_id, qr_drunk_on)`（QR経由のみ） |
| `sw_brand_flavor` | `UNIQUE (sw_brand_id, sw_flavor_tag_id)` |

```mermaid
erDiagram
    %% 店舗・銘柄・仕入れ
    sake_brands ||--o| sake_menus : "メニュー掲載"
    sake_brands ||--o{ sake_purchases : "仕入履歴"
    sake_brands ||--o{ sake_stores : "店舗別在庫"
    stores ||--o{ sake_stores : "取扱場所"
    sake_brands ||..o{ store_sale_statuses : "銘柄別の判定"
    stores ||..o{ store_sale_statuses : "販売店舗のみ"
    users ||..o{ arrival_receipts : "入荷確定"

    %% カード
    customers ||--o{ cards : "所有"
    sake_brands ||--o{ cards : "収集対象"
    cards ||--o{ drink_histories : "飲酒記録"
    stores ||--o{ drink_histories : "飲んだ店舗"

    arrival_receipts {
        uuid id PK
        unsignedBigInteger user_id
        json receipt
        timestamp created_at
    }

    %% さけのわ参照データ
    sw_areas ||--o{ sw_breweries : "所属"
    sw_breweries ||--o{ sw_brands : "製造"
    sw_brands ||--o{ sw_brand_flavor : "関連"
    sw_flavor_tags ||--o{ sw_brand_flavor : "関連"

    %% 外部キー制約を持たない任意参照
    sw_brands |o..o{ sake_menus : "参照"


    %% 管理者用ユーザー。仕入れ管理機能へのアクセスが可能。
    users {
        unsignedBigInteger id PK
        string name
        string email UK
        string password
        string(100) remember_token "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    %% 店舗情報かつストック。
    %% sake_brandsと多対多の関係を持つ。
    stores {
        unsignedBigInteger id PK
        unsignedTinyInteger type "0 店舗 / 1 ストック"
        string(255) name UK
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    %% 酒メニュー情報。
    %% 販売価格は全店共通。銘柄の論理削除後も保持する。
    sake_menus {
        unsignedBigInteger id PK
        unsignedBigInteger sake_brand_id FK, UK
        unsignedBigInteger sw_brand_id "nullable"
        text flavor "nullable"
        unsignedInteger my_glass_price "nullable 自店舗グラス販売予想額"
        unsignedInteger market_glass_price "nullable 市場グラス販売価格"
        unsignedInteger glass_price "nullable 全店共通のグラス販売価格"
        unsignedInteger go_price "nullable 全店共通の1合販売価格"
        text comment "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    %% 酒、店舗間情報。在庫数はここで管理する。
    sake_stores {
        unsignedBigInteger id PK
        unsignedBigInteger sake_brand_id FK, UK "複合UK（店舗別在庫）"
        unsignedBigInteger store_id FK, UK "複合UK（店舗別在庫）"
        unsignedInteger quantity "現在庫・初期値0"
        timestamp updated_at "nullable"
    }

    %% 店舗のみ。sake_storesから計算する読み取り専用ビュー
    store_sale_statuses {
        unsignedBigInteger sake_brand_id
        unsignedBigInteger store_id
        string sale_status "販売中 / 入荷予定 / 販売終了"
    }

    %% 酒銘柄情報。
    %% sake_purchasesを複数持つ。
    %% 論理削除後も共通Noと銘柄の一意性を維持する。
    sake_brands {
        unsignedBigInteger id PK
        timestamp deleted_at "nullable 銘柄の論理削除日時"
        unsignedInteger number UK "全店共通・自動採番・変更不可"
        text image_path "nullable カード用の瓶写真"
        string(64) name_key UK "正規化した銘柄名のハッシュ"
        string(255) name
        string(4) area_name "nullable"
        string(255) brewery_name "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    %% 酒購入履歴。1本につき1行。
    sake_purchases {
        unsignedBigInteger id PK
        unsignedBigInteger sake_brand_id FK
        unsignedInteger volume_ml "容量（ml）"
        unsignedInteger retail_price "nullable 1本の税込定価"
        date purchased_on "仕入日"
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
        unsignedBigInteger sw_brewery_id FK
        string(255) name
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    sw_breweries {
        unsignedBigInteger id PK
        unsignedBigInteger sw_area_id FK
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
        unsignedBigInteger sw_flavor_tag_id FK, UK "複合UK（銘柄とタグ）"
        unsignedBigInteger sw_brand_id FK, UK "複合UK（銘柄とタグ）"
    }

    %% 日本酒カードユーザー。日本酒のカード取得が可能。
    %% 多数のcardsを持つ
    customers {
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

    %% 顧客ごとに同じ銘柄のカードは1枚。
    cards {
        unsignedBigInteger id PK
        unsignedBigInteger customer_id FK, UK "複合UK（カード）"
        unsignedBigInteger sake_brand_id FK, UK "複合UK（カード）"
        boolean favorite "初期値false"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    drink_histories {
        unsignedBigInteger id PK
        unsignedBigInteger card_id FK, UK "複合UK（QR飲酒日）"
        unsignedBigInteger store_id FK "飲んだ実店舗"
        string source "記録経路・QRはqr"
        date drunk_on "飲んだ日・日本時間"
        date qr_drunk_on UK "複合UK（QR飲酒日）・生成列・QR以外はNULL"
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

1. ログインして「入荷処理」から「レシート撮影」または「レシート読込」を選ぶ。GET /sakes/receipt?mode=camera はカメラを起動する。スマホではHTTPSとカメラの使用許可が必要。
2. 「撮影して解析」またはJPEG選択で画像をGeminiへ送る。送信可能な画像を使う。Fetchで POST /api/v1/sakes/receipt/analyze に multipart/form-data の image として送る。上限は5 MiB。PHPやプロキシのアップロード上限も確認する。
3. LaravelがJPEGを検証してBase64に変換し、ReceiptOcrServiceで短い指示とJSONの出力例を添えてPrismの asStream() を呼ぶ。接続タイムアウト10秒、HTTPタイムアウト120秒。リバースプロキシではレスポンスのバッファリングを無効にする。
4. response()->stream() のSSEを resources/js/receipt_ocr.js で読み取る。status と delta は進捗表示に使う。正常終了かつJSON検証済みの complete で受付IDと明細を受け取る。入力不正は422、設定不足は503、配信中の失敗は failed で通知する。中断時は再解析できる。
5. 正規化した銘柄名が一致すると登録済み商品を選択する。新規商品の生産地・蔵名・フレーバーは未入力で登録する。明細はCSV出力できる。Geminiには税込金額を要求する。単価は編集可能な税込定価の候補とし、判定できない場合は空欄を許可する。各金額は独立して保存し、再計算や差額の調整は行わない。
6. 「入荷確定」で POST /api/v1/sakes/receipt/store に編集済みJSONを送る。商品、仕入れ履歴、ストック在庫、arrival_receipts の入荷記録を一括保存する。画像はDBに保存しない。同じ受付ID・同じ内容の再送では在庫を増やさない。再解析では別の受付IDが発行される。

### レシートAPIのデータ契約

[ReceiptOcrController](app/Http/Controllers/ReceiptOcrController.php) は [ReceiptOcrRequest](app/Http/Requests/ReceiptOcrRequest.php) で画像を検証し、[ReceiptOcrService](app/Services/ReceiptOcrService.php) で生成の正常終了とJSONの構造を検証する。

| SSEイベント | データ |
|---|---|
| `status` | `message` に解析状況 |
| `delta` | `text` に生成中のテキスト断片。単独ではJSONとして扱わない |
| `complete` | `id`、`data`、`timing`。この時点ではDB未登録 |
| `failed` | `message` に再撮影や再試行の案内。完了前の切断も失敗として扱う |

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

## 店舗別メニューのCSV出力

「メニュー作成」で１号店（本店）・２号店の在庫商品をNo順に表示する。各行の上下ボタンで店舗別に並べ替え、CSVをダウンロードする。順序は再読み込みでNo順に戻り、商品Noや在庫は変わらない。
CSVはBOM付きUTF-8。メニュー用グラス・1合の販売価格を使用し、未設定値は空欄とする。ExcelでNoの先頭のゼロを維持する場合はNo列を文字列として取り込む。

[MenuController](app/Http/Controllers/MenuController.php) が各店に1本以上の在庫があるかを `whereHas` で判定する。未登録店舗と在庫0件を区別する。CSV生成はブラウザで行い、サーバーへのファイル保存やGoogle Sheetsへの送信は行わない。

## 確認用コマンド

```bash
./vendor/bin/sail artisan route:list
./vendor/bin/sail artisan test --filter='LoginViewTest|SakeViewTest|ReceiptOcrTest|MenuTest'
```

[統合テスト](tests/Feature/SakeMigrationTest.php) はSQLiteのメモリDBで旧テーブルを作成し、銘柄統合後の関連と採番を検証する。
