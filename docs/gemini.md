# Geminiの仕様メモ

- 調べた日：2026-12-27。Googleの公式ページによる
- 自動テストは偽の通信で行う。10パターンの試しは、revueの判断で省いた
- 2026-12-29に、仮デプロイしたサーバーから初めて本物を呼んだ。`gemini-3.8-flash` は503（Gemini側の一時的な不調）が続き、`AI_MODEL=gemini-3.6-flash` に変えると料理の案が出た

## 1. 使い始め方と、止め方

`.env` を次のようにする。書き換えると、次の操作から効く。

| したいこと | 設定 |
|---|---|
| Geminiを使う | `AI_PROVIDER=gemini` と `AI_API_KEY=（キー）` |
| 偽物のAIに戻す | `AI_PROVIDER=fake` |
| AIを使わない | `AI_PROVIDER=` |
| モデルを変える | `AI_MODEL=（モデル名）`。空なら `gemini-3.8-flash` |
| 1日の上限を変える | `AI_DAILY_LIMIT_PER_USER`（空なら30）、`AI_DAILY_LIMIT_TOTAL`（空なら60） |

## 2. Geminiの仕様

| 項目 | 内容 | 出典 |
|---|---|---|
| モデル | `gemini-3.8-flash`。安定版。終了日の発表はない | [モデル](https://aistudio.google.com/docs/models/gemini-3.8-flash)、[終了予定](https://aistudio.google.com/docs/deprecations) |
| 無料枠の料金 | 0円 | [料金](https://aistudio.google.com/docs/pricing) |
| 有料枠の料金（100万トークン） | 入力 $0.75、出力 $3.75。2027年1月1日から、入力 $1.50、出力 $7.50 | 同上 |
| 無料枠の回数 | 公式ページに数字はない。[AI Studioの画面](https://aistudio.google.com/rate-limit)で見る | [回数の制限](https://aistudio.google.com/docs/rate-limits) |
| 1日の回数が戻る時刻 | 太平洋時間の0時（日本の17時。夏時間の間は16時） | 同上 |
| 回数の数え方 | キーごとではなく、プロジェクトごと | 同上 |
| 考える深さ | low、medium、high。何も指定しないと medium | [考える機能](https://aistudio.google.com/docs/thinking) |
| 答えの形 | JSONの形を指定できる | [形の指定](https://aistudio.google.com/docs/structured-output) |

アプリの上限は日本時間の0時に戻るので、Geminiの回数が戻る時刻とはずれる。

## 3. 無料枠の決まり

[規約](https://aistudio.google.com/docs/terms)より。

- 送った内容は、Googleの製品改善に使われ、人が読むことがある。有料枠では、製品改善に使われない
- 機微な情報、秘密の情報、個人情報を送らない
- 18歳以上が使える。一般の人が使うためではなく、開発者向け

## 4. kondateからの使い方

- **送るもの**：手元の食材、常備品、難しさ、使わない言葉、使ってよい食材、前の案が検査に落ちた理由。避ける言葉の案を頼むときは、食材の名前だけ
- **送らないもの**：使う人の情報、IDの番号、アレルギーか好き嫌いかの区別
- 考える深さは low にしている。待ち時間を短くするため
- 返事を待つのは1回60秒まで。使ったトークン数は `llm_logs` に残る

| 画面に出る理由 | 考えられること |
|---|---|
| AIに受け付けてもらえませんでした | キーかモデル名が間違っている |
| AIを使える回数を、一時的に超えました | Geminiの無料枠の回数を超えた |
| 今日AIを呼べる回数を使い切りました | アプリの上限に達した |
| AIと通信できませんでした | `logs/log_php_errors.log` に `HTTP 503` などがあれば、Gemini側の不調。時間をおくか、`AI_MODEL` を変える。なければ、ネットワークの問題 |

## 5. まだ分からないこと

- 503がどのくらい起きるか。今は1回返るとすぐあきらめる。[Googleは、少し待って送り直すよう勧めている](https://aistudio.google.com/docs/troubleshooting)
- 案が検査に落ちる割合、待ち時間、使うトークン数
