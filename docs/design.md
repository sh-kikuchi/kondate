# 料理AIエージェント 設計書

- 版：1.0
- 元にした文書：`requirements.md` 0.2版、`glossary.md` 0.2版

## 1. 決めたこと

| 項目 | 選んだ案 | 選ばなかった案と理由 |
|---|---|---|
| 画面 | Vue 3のSPA。GhostPHPはJSON APIだけを返す | PHPテンプレートにVueを埋め込む案。状態の受け渡しが増え、Revuekitzを活かしにくい |
| 使う場所 | 段階1は、自分のPCと同じネットワークのスマホ | 最初から公開する案。サーバーとHTTPSの準備が先に必要になる |
| ログイン | 1人ずつログインし、データを完全に分ける。アカウントは管理する人が作る | 誰でも登録できる案。メールの確認や、いたずら対策が必要になる |
| 週間メニューの作り方 | 1回目で7日分の料理名を決め、その後1日ずつ詳細を作る | 1回で全部作る案。待ち時間が長く、途中で失敗すると全部やり直しになる |
| AIの切り替え | 「レシピを考える役」を差し替え可能にする | サービスの中でAIを直接呼ぶ案。AIなしの動作とテストが難しくなる |
| 案の置き場所 | AIの案もDBに入れ、`is_saved=0` にする | 画面だけで持つ案。画面を閉じると消え、確認後の再判定もしにくい |

## 2. 全体の流れ

```mermaid
flowchart LR
  UI["画面<br/>Vue + Revuekitz"] --> C[Controller]
  C --> S[Service]
  S --> G["考える役<br/>RecipeGenerator"]
  G --> K["検査<br/>RecipeCheck"]
  K -->|通った| DB[(DB)]
  K -->|作り直し| G
  DB --> UI
```

**AIの出力は、必ず検査を通ってからDBと画面に届く。** 例外は作らない。

## 3. DB

```mermaid
erDiagram
  users ||--o{ ingredients : has
  users ||--o{ avoided_ingredients : has
  users ||--o{ recipes : has
  users ||--o{ llm_logs : has
  avoided_ingredients ||--o{ avoided_words : has
  recipes ||--o{ recipe_ingredients : has
  recipes ||--o{ recipe_steps : has
  menus ||--|{ menu_days : has
  menus ||--o{ menu_inputs : has
  recipes |o--o{ menu_days : used_in
  menu_days |o--o{ menu_days : cooked_on
```

すべてのテーブルに `id`、`created_at`、`updated_at` を付ける。
文字の比べ方は `utf8mb4_bin` にする。MySQLの標準では「こま」と「ごま」が同じ言葉になるため。公開先（Xserver）のMySQL 5.7やMariaDBでも使える。

| テーブル | 列 | 補足 |
|---|---|---|
| `users` | `login_name`（重複不可）、`display_name`、`password_hash`、`failed_count`、`locked_until` | パスワードは、元に戻せない形で保存する |
| `ingredients` | `user_id`、`name`（同じ人の中で重複不可）、`is_staple`、`reference_price` | 常備品と値段の一覧。すべての食材を登録する場所ではない |
| `avoided_ingredients` | `user_id`、`name`（同じ人の中で重複不可）、`kind`（`allergy`/`dislike`） | 同じ食材を両方の種類には登録できない |
| `avoided_words` | `avoided_ingredient_id`、`word`、`verdict`（`ng`/`ok`） | 同じ避けたい食材の中で `word` は重複不可 |
| `recipes` | `user_id`、`type`（`ai`/`link`）、`title`、`difficulty`、`minutes`、`servings`、`url`、`site_name`、`memo`、`is_saved`、`can_batch_cook` | |
| `recipe_ingredients` | `recipe_id`、`name`、`quantity`、`unit` | `ingredients` とは名前で照合する。外部キーは張らない |
| `recipe_steps` | `recipe_id`、`step_no`、`body` | お気に入りリンクでは0件 |
| `menus` | `start_date`、`budget`、`use_batch_cooking` | |
| `menu_days` | `menu_id`、`date`、`difficulty`、`recipe_id`、`cooked_on_day_id`、`reason`、`status` | `status` は `empty`/`planned`/`ready` |
| `menu_inputs` | `menu_id`、`name`、`amount_text` | その献立を作ったときの手元の食材 |
| `llm_logs` | `user_id`、`purpose`、`provider`、`input_tokens`、`output_tokens`、`result` | 1人1日の上限の判定にも使う |

- **持ち主**：`user_id` のない子のテーブルは、親の持ち主に従う。使う人を消すと、その人のデータも `llm_logs` を含めて消える
- **値段**は「1回買う分」で登録する（例：玉ねぎ3個 198円なら198）。買い物リストに載った食材ごとに1回分を足す。使う量からの換算はしない
- **買い物リスト**は保存しない。毎回計算する
- **案の掃除**：保存されず、献立にも使われていない案は、30日で消す。その人が新しい案を作ったときに一緒に消す（献立は段階3で足す）

## 4. 考える役（RecipeGenerator）

インターフェースを1つ決め、中身を差し替える。

| 実装 | 使う場面 |
|---|---|
| `ApiRecipeGenerator` | APIを契約しているとき |
| `SavedRecipeGenerator` | AIなしのとき。保存したレシピから選ぶ |
| `FakeRecipeGenerator` | 開発と自動テスト。決まった答えを返す |

- `RecipeGeneratorFactory` が、設定を見て選ぶ
- **1日の上限**：`AiCallService` が、呼ぶ前に `llm_logs` へ枠を取り、使わなかった分を返す。上限はAIごとに数え、DBの時計で0時に戻る。回数は `AI_DAILY_LIMIT_PER_USER` と `AI_DAILY_LIMIT_TOTAL` で変える
- `FakeRecipeGenerator` は、`.env` に `AI_PROVIDER=fake` と書いたときだけ使う。返す答えは `AI_FAKE_ANSWERS` で選ぶ
- 考える役の答えは、必ず `RecipeSuggestionService` で検査に通す。1件も残らなければ、理由を添えて2回まで作り直す
- 答えを受け取れなかったときは作り直さず、すぐに理由を出す。返事を待つのは1回60秒まで。頼んでから60秒を過ぎたら、作り直しも始めない
- API呼び出し中のエラーは `SavedRecipeGenerator` に切り替え、画面に理由を出す
- 本物のAIは、Gemini 3.8 Flashの無料枠を使う。違いは `ApiRecipeGenerator` の中に閉じ込め、依頼文は `RecipePrompt` に置く
- **AIに送らないもの**：使う人の情報、IDの番号、アレルギーか好き嫌いかの区別。無料枠に送った内容は、Googleの製品改善に使われ、人が読むこともあるため。避けたい食材は「使わない言葉」としてだけ送る
- 手貼り版（指示文を自分でチャットに貼る方式）は作らない。必要になったら実装を1つ足す

### AIに任せる範囲

| 段階 | 動き方 |
|---|---|
| 1 とっさの一品 | 1回の呼び出しで2〜3案を受け取る |
| 3 週間メニュー | AIがツールを選びながら進める（エージェント） |

週間メニューでAIが使えるツールは、次の3つに限る。

1. `search_saved_recipes`：条件に合う保存レシピを探す
2. `check_recipe`：案が検査を通るか調べる
3. `submit_menu`：7日分の案を提出する

AIがDBに直接書き込むツールは渡さない。ツールの呼び出しは1回の依頼につき10回までとする。

## 5. 検査（RecipeCheck）

1つの検査を1つの部品にし、順番に通す。結果は `ok`、`needs_check`、`ng` と、その理由を返す。

| 検査 | 内容 | 段階 |
|---|---|---|
| 形式 | 決めたJSONの形になっているか | 1 |
| 避けたい食材 | `glossary.md` 2章の判定 | 1 |
| 手元の食材 | とっさの一品で、手元と常備品だけか（`glossary.md` 3章） | 1 |
| 難易度 | 時間と工程数が範囲内か | 1 |
| 加熱 | 肉・魚・卵を使うのに、加熱の手順がないものを落とす。ひと手間かけた卵かけごはんだけは、生卵でも出す（`glossary.md` 4章） | 1 |
| 重複 | 同じレシピが1週間に2回ないか | 3 |
| つくりおき | 食べる日が、作った翌日から2日後までか | 4 |
| 献立の偏り | 似た料理が続いていないか（**将来の候補**、9章） | 未定 |

- `ng` のときは、理由を添えてAIに作り直させる。2回までとし、それでもだめなら案を出さず理由を示す
- `needs_check` のときは、本人に聞く。答えたあと、AIを呼ばずに検査だけをやり直す
- 加熱の検査は言葉の有無を見るだけの補助。火が通ったかは本人が確かめる

## 6. API

GhostPHPのルーターは `/menus/3` のような可変のパスと、ハイフンを扱えない。IDは、GETではクエリ、それ以外では本文で渡す。

| メソッドとパス | 内容 | 段階 |
|---|---|---|
| `GET api/status` | AIが使えるか、使えない理由、偽物のAIか、ログイン中の人、CSRFトークン | 1 |
| `POST api/login`、`POST api/logout` | ログイン、ログアウト | 1 |
| `PUT api/password` | 自分のパスワードを変える | 1 |
| `POST api/quick_dishes` | とっさの一品の案を作る | 1 |
| `GET api/recipes`、`GET api/recipe?id=` | 一覧、1件 | 1 |
| `POST api/recipes`、`PUT`、`DELETE` | リンクの登録、保存の切り替え、削除 | 2 |
| `GET`・`POST`・`DELETE api/avoided_ingredients` | 避けたい食材 | 1 |
| `POST api/avoided_words/suggest` | 避ける言葉の案をAIに出させる。返すだけで、登録はしない | 1 |
| `PUT api/avoided_words` | 「使える」「避ける」を保存する。複数をまとめて送れる | 1 |
| `DELETE api/avoided_words` | 言葉を1つ削除する | 1 |
| `GET`・`PUT api/ingredients` | 常備品と値段。外すときは、行を消さずに `is_staple` を0にする | 1、5 |
| `GET api/staple_questions` | アレルギーがあっても使えるか、まだ答えていない常備品の質問 | 1 |
| `POST api/menus` | 7日分の料理名を決める | 3 |
| `POST api/menu_days/fill` | 1日分の詳細を作る。作り直しも同じ | 3 |
| `GET api/menu?id=` | 献立、買い物リスト、合計 | 3 |

`api/status` と `api/login` のほかは、ログインしていなければ401（`LOGIN_REQUIRED`）を返す。

アカウントは、APIではなく、リポジトリの直下の `php account` で作る（F9-5）。パスワードは自動で作り、1回だけ表示する。
ログインが止まっているときも、間違えたときと同じ文言を返す。違う文言だと、そのログイン名があると分かるため（F9-4）。

とっさの一品は、次の順に使う。

1. `POST api/quick_dishes` で案の要約を受け取る。食材と手順は入っていない
2. 要確認なら、答えを `PUT api/avoided_words` で保存する
3. `GET api/recipe?id=` で食材と手順を見る。見るたびに、今の登録で避けたい食材を調べ直す。`ok` のときだけ食材と手順を返す

どちらの答えにも、アレルギーの登録があるかを `has_allergy` で付ける。画面は、これを見て原材料表示の確認をうながす（F2-9）。

エラーの形をそろえる。ただし入力の検証エラーだけは、GhostPHPの標準の形（400と `errorMessages`）のまま使う。

```json
{ "error": { "code": "AI_UNAVAILABLE", "message": "AIが未設定のため、保存したレシピから探しました" } }
```

`POST api/quick_dishes` で案が1件もないときは、`reasons` に理由の一覧も付ける。

| 種類 | ステータス |
|---|---|
| `NO_RECIPE`（作り直しても検査を通らない） | 422 |
| `LIMIT`（1日の上限に達した。作り直しの途中も含む） | 429 |
| `NETWORK`、`TIMEOUT` | 502、504 |
| `UNREADABLE`（避ける言葉の案を読み取れない） | 502 |
| `REFUSED`（キーやモデル名の間違いなど）、`BUSY`（AIの会社が決めた回数の超過） | 502、503 |
| `AI_UNAVAILABLE` | 503 |

## 7. 画面

| 画面 | 主に使うRevuekitzの部品 | 段階 |
|---|---|---|
| ログイン | `TextField` | 1 |
| とっさの一品 | `TextField`、`ChipText`、`RadioField`、`CardFlame`、`LoadingLoader` | 1 |
| レシピ詳細 | `CardFlame`、`ModalDialog`。食材と手順は普通のリスト | 1 |
| 設定（避けたい食材、常備品、パスワード、値段） | `TabPanel`、`TextField`、`RadioField`、`ChipText`、`ModalDialog` | 1、5 |
| レシピ一覧 | `DataTable`、`ChipText` | 2 |
| 献立と買い物リスト | `CardFlame`、`CheckBoxField` | 3 |

- 下部の固定メニューで切り替える。`NavBar` は横から出るメニュー用なので、自作する。スマホの幅を基準に作る
- 設定に `EditableTable` は使わない。選択肢の列を作れず、スマホの幅では狭いため
- `BasicList` と `ToDoList` は使わない。あとから変わったデータに表示が追いつかない作りのため（v1.5.1で確認）

### 見た目

手書きのレシピ帳のような見た目にする。色は `frontend/src/theme.css` だけに書き、画面では `var(--名前)` で使う。

| 色 | 使う場所 |
|---|---|
| 緑（`main`） | その画面で一番してほしいことのボタン（`class="primary"`）、選んでいるタブとメニュー |
| からし色（`notice`） | アレルギーの注意だけに使う。ほかと混ざらないようにするため |
| 赤（`error`） | エラーの文だけに使う |
| クリーム色（`paper`）、白に近い色（`card`） | 背景、カードと入力欄 |

色だけで伝えず、必ず文字も付ける。

## 8. GhostPHPで先に対応すること

動かして確認した制約。段階1の前に片付ける。

| 制約 | 対応 |
|---|---|
| `Response` に `namespace` がなく、クラスを読み込めない | 作成済みの修正プロンプトを適用する |
| ドメイン直下に置くと、パスが空になり、リダイレクトも壊れる | 同じ修正プロンプトで直る |
| DIがインターフェースを組み立てられない | 本体は変えない。`RecipeGeneratorFactory`（具体クラス）を注入する |
| 期限切れでもセッションが残る | 対応済み（v4.5） |
| セッションのCookieが、ドメイン全体に効く | 本体は変えない。`bootstrap.php` で先にセッションを始め、名前を `kondate_session`、範囲をkondateのフォルダだけにする |

ドメインの直下でも、`/kondate/` のようなフォルダの下でも動くようにする。画面はAPIと画像を相対パスで読む。
PHPのエラーは画面に出さず、`logs/log_php_errors.log` に残す。

## 9. 将来の候補：料理の特徴のオントロジー

段階3が動き、献立の偏りが気になったら足す。

- 料理の特徴（主役・調理法・味）30語ほどと、その関係（炒める → 油を使う）を持つ
- 追加するもの：特徴の表、レシピとの対応表、「献立の偏り」の検査
- 既存のテーブルとAPIは変えない

## 10. テスト

- 自動テストでは `FakeRecipeGenerator` だけを使い、外部と通信しない
- 検査は部品ごとに、通る例・落ちる例・要確認の例を1つ以上書く
- 要件の受け入れ条件のID（F1-1など）をテスト名に入れ、漏れを探せるようにする
- 偽のAIに、壊れたJSON・避けたい食材入り・時間超過を返させ、検査が止めることを確かめる

## 11. 段階1で作るもの

テーブルは `ingredients`、`avoided_ingredients`、`avoided_words`、`recipes`、`recipe_ingredients`、`recipe_steps`、`llm_logs` の7つ。

1. GhostPHPの対応（8章）
2. テーブルと初期データ（常備品）
3. 避けたい食材の登録と判定
4. 検査の仕組みと、偽のAI
5. とっさの一品のAPI
6. 画面
7. APIをつなぐ（契約してから。1〜6は契約なしで進められる）
