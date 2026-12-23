# 酒帳の仕様書

仕入れ担当者は **在庫一覧** で共通在庫の本数と店舗別の掲載状況を確認する。お客様向けの **日本酒図鑑** はサンプルデータを使う試作版で、仕入れDBとは未連携。

## 操作から探す

| 目的 | 仕様 | 入口 |
|---|---|---|
| 管理画面の使い方を確認する | [全体仕様](procurement/overview.md) | `/home` |
| 何本あるか、どの店のメニューに載っているか調べる | [在庫一覧](procurement/inventory.md) | `/home` |
| 仕入れを登録する | [入荷処理](procurement/arrival.md)・[画像解析](procurement/receipt-ocr.md) | `/sakes/receipt` |
| 銘柄や本数を直す | [日本酒編集](procurement/sake-edit.md) | 商品行を選択 |
| 酒瓶の写真を紐付ける | [ラベル登録](procurement/label.md) | `/sakes/labels` |
| 店舗のメニューを印刷する | [メニュー作成](procurement/menu.md) | `/sakes/menu` |
| 仕入れを確認する、タグを印刷する | [仕入れ履歴とQR表示](procurement/qr.md) | `/sakes/qr`・`/sakes/qr/brands` |
| 図鑑を試す | [概要](cards/overview.md)・[カード](cards/collection.md)・[飲酒履歴](cards/history.md)・[認証](cards/authentication.md) | `/cards` |

## 開発と変更の記録

- [テーブル一覧](database/tables.md)・[入荷API](api/receipt.md)・[図鑑の配信](api/cards.md)
- 設計判断は [共通在庫](decisions/001-stock.md)、[最新メニュー](decisions/002-menu.md)、[銘柄とQR](decisions/003-brand.md) を参照。
- [変更を記録する方法と過去版の確認](maintenance.md) に手順をまとめた。変更履歴とER図はサイトのサイドメニューにも表示する。
