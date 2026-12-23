# 酒帳 ｜ 仕入れ管理と日本酒図鑑

`backend/` のLaravelアプリから管理画面 `/home` と日本酒図鑑の試作版 `/cards` を配信する。管理画面では銘柄ごとの共通在庫と、実店舗ごとの最新メニューを管理する。

## 仕様書

- [機能別仕様の入口](docs/index.md) · [変更履歴](CHANGELOG.md) · [更新手順と過去版の確認](docs/maintenance.md)
- [ER図・制約](docs/database/er.md) · [テーブル一覧](docs/database/tables.md)
- [バックエンドと起動手順](backend/README.md) · [管理画面](backend/resources/README.md) · [カードアプリ](docs/cards/overview.md)
- [Codexの作業ルール](AGENTS.md)

## ローカル閲覧

このディレクトリで次を実行し、[仕様書サイト](http://127.0.0.1:8100/)を開く。LaravelやDockerの起動は不要。初回はPython 3、uv、npm、tar、インターネット接続を使う。更新時はブラウザに自動反映される。

```sh
./scripts/docs
```

静的サイトだけを生成する場合は `./scripts/docs build --strict` を実行する。出力先は `.local/docs-site/`。生成物や仮想環境はGit対象外。

## 過去の資料

下記は作成時点の記録。現行仕様は上記の機能別仕様を参照する。

- [初期要望・過去の仕様書・確認事項](docs/archive/)

旧静的版のHTMLは過去のGit履歴から参照できる。日本酒図鑑の配信元は `backend/resources/front_cards/index.html`。
