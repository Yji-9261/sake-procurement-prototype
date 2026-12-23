# 日本酒図鑑の範囲

**試作版**　`/cards` から開くSPA。管理者のログインは不要。商品の説明・価格・店舗メニューには見本データを使う。

`backend` で `./vendor/bin/sail up -d` を実行します。撮影は `/cards`、図鑑は `/cards#book`、メニューは `/cards#menu`、設定は `/cards#settings` です。別ポートで保存した記録は自動移行されません。

Laravelの CardAppController は`backend/resources/front_cards/index.html` と許可リスト内のアセットを配信します。ファイルを追加するときは配信対象も確認してください。仕様書や開発メモは対象外です。

[図鑑の操作](collection.md)・[飲酒履歴](history.md)・[認証](authentication.md)・[配信ルート](../api/cards.md)

## 開発時の注意

Laravelの公開ポートが8000の場合は[日本酒図鑑](http://localhost:8000/cards)を開く。図鑑の表示にViteの起動は不要。店舗名はLaravelから取得するため、HTMLの直接表示はサポートしない。

## DB連携前の確認事項

[試作時の確認事項](../archive/2026-12-21-questions.md)のうち、図鑑番号と商品Noの対応、写真の優先順位、フレーバーの管理方法、匿名記録の引き継ぎ方法は連携前に確認する。試作とQR連携後の記録単位の違いは[飲酒履歴](history.md)を参照。

## 同梱ライブラリ

`backend/resources/front_cards/assets/ocr` に Tesseract.js 6.0.1、tesseract.js-core 6.1.2 のLSTM版、@tesseract.js-data/jpn および jpn_vert の 4.0.0_best_int を同梱。OCR用スクリプトは初回の画像選択時にローカルから取得します。ライセンス・依存ライブラリの表示は同ディレクトリの `LICENSE` と `*.LICENSE.txt` を参照してください。
