# 更新と履歴の確認

## 変更するたびに行うこと

1. 操作や制約を変えたら、対応する機能仕様を最新の状態に直す。画面、API、DB、テストの関連箇所を確認する。
2. プロジェクト直下の `CHANGELOG.md` に日付、対象機能、変わった動作を1変更につき1項目追記する。同じ日に再変更しても前の記録を残す。
3. 設計判断を伴う場合は `docs/decisions/` に次の連番でADRを追加する。採用日、背景、判断と影響を書き、変更前のADRを参照する。
4. DB変更時は `docs/database/er.md` と `docs/database/tables.md` も更新する。ER図のカラムは Laravel の `SakeMigrationTest` で照合する。
5. 以下を `try02` で実行する。新規ファイルは `git diff` に出ないため `git status` でも確認する。

```sh
./scripts/docs build --strict
git diff --check -- .
git status --short -- .
# ステージ後は新規ファイルも含めて確認する
git diff --cached --check
```

ER図は `docs/database/er.md` を直接編集する。MkDocsとLaravelテストが同じ原本を読む。`scripts/docs_hook.py` は変更履歴とMermaidの配布ファイルをサイトに組み込む。サイト内の生成ページは直接編集しない。日本語検索・ダークモード・Mermaidを使用できる。ローカル閲覧は `./scripts/docs` で起動し、終了は Ctrl+C。

## Gitで過去の仕様を読む

Gitのルートは `try02` の親。次の例はすべて `try02` で実行する。

```sh
git log --oneline -- docs/ CHANGELOG.md
git log --follow -p -- docs/procurement/arrival.md
git diff HEAD -- docs/ CHANGELOG.md
git show HEAD:./docs/procurement/arrival.md
git show 54e01f0:./index.html
```

`HEAD` を確認したいコミットIDやタグに置き換える。その版に存在しないファイルは表示できない。未コミットの変更はGitで個別に復元できないため、後で差分を確認したい単位ごとに実装・仕様・変更履歴を一緒にコミットする。

## リリース時

未リリース欄を確定した版番号と日付に移し、新しい未リリース欄を作る。リリースコミットに対応するタグを付けると、例えば `git diff v1.0.0 v1.1.0 -- docs/ CHANGELOG.md` で版間の差分を確認できる。タグ名は例示。外部公開やタグの作成は自動実行しない。
