# Laravel側の開発ルール

[プロジェクト共通ルール](../AGENTS.md)も参照する。以下のコマンドは `backend/` から実行する。

## 開発環境

- PHP・Composer・ArtisanはLaravel Sailで実行する。起動は `./vendor/bin/sail up -d`。初回セットアップは[README](README.md)を参照する。
- Laravel Boostは開発依存に含まれる。依存関係の復元にはロックファイルを使用する。
- PHPの整形は `./vendor/bin/sail pint` に変更したファイルを指定する。テストは `./vendor/bin/sail artisan test`。管理画面のビルドは `npm run build`。
- 管理画面のBlade・JSと、`resources/front_cards/` の図鑑は配信方法が異なる。図鑑のアセットを変更したら `CardAppController` の許可リストと `CardAppTest` を確認する。

## DBと仕様書

- [ER図](../docs/database/er.md)と[テーブル一覧](../docs/database/tables.md)を参照する。Sailは `../docs/database` を読み取り専用でマウントする。`SakeMigrationTest` はメモリ上のSQLiteでテーブルとカラムを照合する。
- 店舗の識別にはIDを使い、表示には `stores.name` を使う。本店のIDは `Store::MAIN_STORE_ID`。共通在庫は `sake_brands.stock`、店舗への掲載は保存済みメニューで確認する。
- `StoreSeeder` は既存の店舗名を更新する。`migrate:fresh` は対象DBのテーブルを削除するため、実行前に接続先とデータの扱いを確認する。
