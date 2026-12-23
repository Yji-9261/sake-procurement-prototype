# 仕入れリストAPI

管理者のWebセッションとCSRFトークンを使用する。いずれもPOST。ブラウザーからは同一オリジンに送信する。

## 画像解析

`/api/v1/sakes/receipt/analyze` は multipart/form-data の `image` にJPEGを1枚受け付ける。上限5 MiB。解析結果はSSEで返す。画像不正は422、設定不足は503。

ReceiptOcrController は ReceiptOcrRequest で画像を検証し、ReceiptOcrService で生成の正常終了とJSONの構造を検証する。

| SSEイベント | データ |
|---|---|
| `status` | `message` に解析状況 |
| `delta` | `text` に生成中のテキスト断片。単独ではJSONとして扱わない |
| `complete` | `id`、`data`、`timing`。この時点ではDB未登録 |
| `failed` | `message` に再撮影や再試行の案内。完了前の切断も失敗として扱う |

新規銘柄では、各明細の `region`（都道府県）、`brew`（蔵名）、`taste`（フレーバー）、`memo`（メニュー用コメント）、`market_glass_price`（市場価格）、`my_glass_price`（自店で売れる予想額）も登録する。価格は一般的な居酒屋を想定した80mlあたりの税込推定額で、レシート合計には含めない。既存銘柄は上書きしない。同一銘柄が複数行ある場合は最初の行の情報を採用する。

## 入荷確定

`/api/v1/sakes/receipt/store` はJSONを受け取る。手入力ではページ表示時のUUIDを使用する。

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

- ReceiptStoreRequest は受付UUID、購入日、1〜999行の明細を検証する。銘柄、容量、本数は必須。単価・明細額・レシート合計はNULLを許可する。
- `sakeId` 指定時はIDと正規化した銘柄を照合する。未指定でも既存銘柄を優先し、同じ名前の明細は容量違いも同じNoに入荷する。
- 同じ受付IDで利用者または内容が異なる再送は拒否する。異なる受付ID間では同一画像の重複判定は行わない。
