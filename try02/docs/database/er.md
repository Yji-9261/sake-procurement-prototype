# 日本酒仕入れ管理・カードアプリのDB設計

業務用テーブルは全15個。Laravelの管理用テーブル `migrations` は図から省略。共通在庫は銘柄ごとに持ち、店舗の「◯」「-」は最新の保存済みメニューから判定する。

```mermaid
erDiagram
    users ||--o{ arrival_receipts : "入荷登録"
    arrival_receipts o|--o{ sake_purchases : "レシート経由の仕入れ"
    sake_brands ||--o{ sake_purchases : "1本ずつ記録"
    stores ||--o| store_menus : "店舗ごとの最新版"
    store_menus ||--o{ store_menu_items : "表示順に掲載"
    sake_brands o|--o{ store_menu_items : "登録銘柄と照合"
    customers ||--o{ cards : "所有"
    sake_brands ||--o{ cards : "銘柄別カード"
    cards ||--o{ drink_histories : "飲酒記録"
    stores o|--o{ drink_histories : "飲酒店舗"
    sw_areas ||--o{ sw_breweries : "所在地"
    sw_breweries ||--o{ sw_brands : "製造"
    sw_brands ||--o{ sw_brand_flavor : "銘柄の特徴"
    sw_flavor_tags ||--o{ sw_brand_flavor : "タグ付け"
    sw_brands o|--o{ sake_brands : "さけのわ連携"

    sake_brands {
        bigint id PK
        int number UK "固定の日本酒No"
        varchar name "銘柄名"
        char name_key UK "正規化した銘柄名のハッシュ64文字"
        int stock "共通在庫本数、初期値0、負数不可"
        varchar area_name "NULL可"
        varchar brewery_name "NULL可"
        bigint sw_brand_id FK "NULL可"
        text flavor "NULL可"
        text comment "NULL可"
        text food_pairing "NULL可"
        int market_glass_price "AI推定市場価格、NULL可"
        int my_glass_price "AI推定自店価格、NULL可"
        int glass_price "グラス候補価格、NULL可"
        int go_price "1合候補価格、NULL可"
        varchar front_label_path "カード画像兼用、NULL可"
        varchar back_label_path "NULL可"
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at "論理削除、NULL可"
    }

    stores {
        bigint id PK
        varchar name UK "実店舗名"
        timestamp created_at
        timestamp updated_at
    }

    store_menus {
        bigint id PK
        bigint store_id FK, UK "1店舗1メニュー"
        varchar note "注意書き160文字、NULL可"
        int revision "同時編集の検出"
        timestamp created_at
        timestamp updated_at
    }

    store_menu_items {
        bigint id PK
        bigint store_menu_id FK "複合UK1"
        bigint sake_brand_id FK "未登録の手入力銘柄はNULL"
        int sort_order "複合UK1、表示順"
        varchar number "手入力No、NULL可"
        varchar name "表示名、NULL可"
        char name_key "未登録銘柄の後日照合用、NULL可"
        varchar area_name "NULL可"
        text flavor "NULL可"
        text comment "NULL可"
        text food_pairing "NULL可"
        int glass_price "販売価格、NULL可"
        int go_price "1合販売価格、NULL可"
    }

    arrival_receipts {
        uuid id PK "再送時も同じ受付ID"
        bigint user_id FK
        json receipt "確定時の入力内容"
        timestamp created_at
    }

    sake_purchases {
        bigint id PK
        bigint sake_brand_id FK
        uuid arrival_receipt_id FK "手動入荷はNULL"
        int volume_ml
        int retail_price "税込定価、NULL可"
        date purchased_on
        timestamp created_at
    }

    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        varchar remember_token "NULL可"
        timestamp created_at
        timestamp updated_at
    }

    customers {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at "NULL可"
        varchar password
        text two_factor_secret "NULL可"
        text two_factor_recovery_codes "NULL可"
        timestamp two_factor_confirmed_at "NULL可"
        varchar remember_token "NULL可"
        timestamp created_at
        timestamp updated_at
    }

    cards {
        bigint id PK
        bigint customer_id FK "複合UK2"
        bigint sake_brand_id FK "複合UK2"
        boolean favorite "初期値false"
        timestamp created_at
        timestamp updated_at
    }

    drink_histories {
        bigint id PK
        bigint card_id FK "複合UK3"
        bigint store_id FK "店舗不明はNULL"
        varchar source "qr または手動入力"
        date drunk_on "飲酒日"
        date qr_drunk_on "複合UK3、QRだけ飲酒日を返す生成列"
    }

    sw_areas {
        bigint id PK
        varchar name
        timestamp created_at
        timestamp updated_at
    }

    sw_breweries {
        bigint id PK
        bigint sw_area_id FK
        varchar name
        timestamp created_at
        timestamp updated_at
    }

    sw_brands {
        bigint id PK
        bigint sw_brewery_id FK
        varchar name
        timestamp created_at
        timestamp updated_at
    }

    sw_flavor_tags {
        bigint id PK
        varchar tag UK
        timestamp created_at
        timestamp updated_at
    }

    sw_brand_flavor {
        bigint id PK
        bigint sw_brand_id FK "複合UK4"
        bigint sw_flavor_tag_id FK "複合UK4"
    }
```

## 複合ユニーク制約

図の UK は単一列の一意制約を表す。複合制約は同じ番号の列を組み合わせて適用する。

| 番号 | テーブル | 対象列 | 目的 |
|---|---|---|---|
| 1 | store_menu_items | store_menu_id, sort_order | 同じメニュー内の表示順の重複防止 |
| 2 | cards | customer_id, sake_brand_id | 同一利用者・銘柄につきカード1枚 |
| 3 | drink_histories | card_id, qr_drunk_on | QR経由は同一カードにつき1日1回。手動入力では生成列をNULLにする |
| 4 | sw_brand_flavor | sw_brand_id, sw_flavor_tag_id | 同一タグの重複防止 |

## 検索用インデックス

| テーブル | 列順 | 用途 |
|---|---|---|
| sake_purchases | sake_brand_id, purchased_on, id | 銘柄ごとの最新仕入れ |
| sake_purchases | purchased_on, sake_brand_id | 月別検索、日別集計、QR発行 |
| store_menu_items | sake_brand_id, store_menu_id | 各店舗への掲載判定 |
| store_menu_items | name_key | 手入力した未登録銘柄の後日照合 |

## 保存と在庫のルール

- `stores` には実店舗だけを登録する。在庫の保管場所は1か所。共通在庫は `sake_brands.stock` に保存し、旧店舗の本数を加算しない。
- 仕入れは1本ごとに記録し、レシート経由の仕入れには受付IDを付ける。手動入荷は受付IDをNULLにする。別途の在庫増減履歴は作成しない。
- 「保存」は店舗ごとのメニューと明細を最新版に置き換える。「メニュー作成」は同じ保存に加えて共通在庫の増減を同一トランザクションで確定し、成功後にPDFを出力する。在庫不足時は全体を取り消す。
- 店舗行をロックして `revision` を照合する。古い版からの再送はHTTP 409で拒否する。過去のメニューを保持しない。
- メニュー保存時に正規化した銘柄名を照合し、表示用の値と銘柄IDを明細に保持する。手入力の未登録銘柄はIDをNULLとし、銘柄登録時に紐付ける。
- 価格候補の検索は `sake_brands.glass_price` を使う。AI推定値は参考情報として保持し、候補の計算には使わない。実際の販売価格は店舗ごとに明細に保存する。
- カード用の `image_path` は表ラベルの `front_label_path` から取得する。

## 開発DBの再構築

旧構成を含め全データを破棄してよいローカル環境で、backend ディレクトリから実行する。

```bash
./vendor/bin/sail artisan migrate:fresh --drop-views --seed
```
