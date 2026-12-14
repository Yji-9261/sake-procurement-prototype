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
