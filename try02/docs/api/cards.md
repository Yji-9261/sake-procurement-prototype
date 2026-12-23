# 日本酒図鑑の配信ルート

| GET | 応答 |
|---|---|
| `/cards` | 図鑑のHTMLを返す。アセットにバージョンを付ける |
| `/cards/index.html`、`/cards/sake-card-detail.html` | `/cards` へ転送 |
| `/cards/{asset}` | 許可リストのJS、CSS、写真、OCR辞書などを配信。仕様書や未許可ファイルは404 |
| `/qr/{number}?signature=…` | 署名を検証し、銘柄と読み取り日を表示。図鑑に登録しない |

図鑑の読書き用APIは未実装。現在の保存方法は[飲酒履歴](../cards/history.md)を参照。
