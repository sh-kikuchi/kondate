# kondate（料理AIエージェント）

食材と条件を渡すと、作る料理が決まり、食材と手順が見られるアプリ。
GhostPHP（JSON API）と、Vue 3 + Revuekitz（画面）で作る。

## 最初に読むもの

作業の前に、担当するタスクに関係する章を読む。

- `docs/requirements.md`：何を作るか。受け入れ条件のID（F1-1など）
- `docs/glossary.md`：言葉とコード上の名前、判定のルール
- `docs/design.md`：DB、API、AIの切り替え、検査
- `docs/tasks.md`：作業の順番と完了条件

書類どうし、または書類とコードが食い違うときは、推測で進めず質問する。

## 進め方

私（revue）はコードを書かない。判断と承認をする。

1. 一度に進めるタスクは1つだけ
2. 先に計画を出す（変えるファイル、テストの内容、迷っている点）。**承認されるまでコードを書かない**
3. 受け入れ条件をテストにして、失敗することを確かめる
4. テストが通るまで実装する
5. 確認コマンドをすべて実行し、結果をそのまま報告する
6. `docs/ai-log.md` に3行以内で記録する（やり直しの回数、間違えたこと、次に効く指示）
7. 差分を見せて止まる。**コミットとプッシュは、指示されてから行う**

差分は、テストを除いて300行以内を目安にする。超えそうなら、計画の時点で分割を提案する。

## してはいけないこと

- テストを通すために、テストを弱める・消す・飛ばす
- 検査を通していないAIの出力を、DBや画面に渡す
- 避けたい食材の判定をAIに任せる
- 自動テストから外部のAPIを呼ぶ
- APIキーをコード、ログ、画面、コミットに含める。`.env` の中身を表示する
- 承認なしで、依存パッケージを足す・更新する、`vendor/` の中を変える、テーブルを作り直す
- `glossary.md` の「使わない言葉」を、コードや画面に使う

## PHPの書き方

- クラス、メソッド、プロパティ、定数に、日本語でPHPDocを書く
- 1行目に何をするかを書き、`@param`・`@return`・`@throws` にも日本語で説明を付ける。理由があれば「なぜ」も書く
- テストのメソッドは、名前で内容が分かればPHPDocを省いてよい
- `ghost` はGhostPHPの見本のまま使う。コメントは英語のままにする

## 確認コマンド

```bash
vendor/bin/phpunit
cd frontend && npm run test && npm run type-check && npm run build
```

## 構成

| 場所 | 役割 |
|---|---|
| `vendor/ghostphp/aura/` | GhostPHP本体。Composerで入れる。ここでは直さず、GhostPHPのリポジトリで直して新しい版を取り込む |
| `controllers/` | 入力を受け、Serviceを呼び、`Response` で返す。判断は書かない |
| `services/` | 使い道ごとの処理とトランザクション |
| `repositories/` | DBの読み書き |
| `generators/` | レシピを考える役（API・保存レシピ・偽物）と、選ぶ役のFactory |
| `checks/` | 検査。1つの検査につき1クラス |
| `requests/` | 入力の検証 |
| `migrations/` | テーブルと初期データ |
| `frontend/` | Vueの画面 |

## GhostPHPの使い方

一般的なフレームワークと違う点だけを書く。

- **本体の名前空間**：`ghostphp\aura\`（例：`use ghostphp\aura\Service;`）
- **名前空間**：`app\` がリポジトリの直下を指す（`app\services\RecipeService` は `services/RecipeService.php`）
- **ルート**：`index.php` に `$app->router->post('api/quick_dishes', [QuickDishController::class, 'create']);` の形で書く
- **パス**：完全一致だけ。`/recipes/3` のような可変のパスと、ハイフンは使えない
- **DI**：コンストラクタの型から自動で組み立てる。**インターフェースと、`null` を許す引数は組み立てられない**（後者は `null` になる）。差し替えはFactoryで行う
- **JSONを返す**：`(new Response())->status(200, 'OK')->json($data)->send();` とし、アクションは何も返さない
- **入力の検証**：アクションの引数に `Request` の子クラスを書くと、自動で検証される。失敗すると、JSONでは400と `{"errorMessages": [{"項目名": "文言"}]}` が返る
- **Requestのプロパティ**：必ず初期値を付ける。付けないと、項目が送られなかったときに致命的なエラーになる
- **CSRF**：`setToken('api')` で作り、JSONの `csrf_token` で受け取り、`checkToken('api')` で確かめる。セッションは `ghostphp\aura\utils\Session` を注入すると始まる
- **トランザクション**：Serviceの `beginTransaction()`・`commit()`・`rollBack()` を使う。開始したServiceだけが確定できる
- **DB**：Repositoryを継承し、`create()`・`findById()` など、または `$this->builder()->where(...)->get()` を使う。1つのクエリで使えるのは `where`・`whereIn`・`join`・`leftJoin`・`orderBy`・`limit` だけ。ORはない
- **マイグレーション**：`migrations/migrate/03.RecipesTable.php` のように番号を付け、`getSql()` でSQLを返す。文字コードは `utf8mb4`。`php ghost migrate` で実行する
- **初期データ**：`php ghost seed` は毎回すべて流れる。2回流しても重複しないように書く

## Revuekitzの使い方

v1.5.1以上を使う。`import 'revuekitz/dist/revuekitz.css'` を1回だけ書く。

- 入力部品は `v-model` でつなぐ。状態の指定は `isDisabled`・`isReadonly`・`isRequired`
- 多くの部品は `styleReset` で既定の見た目を外せる
- `RadioField`：`:items="[{ text: 'シンプル', value: 'simple' }]"`。値は文字列だけ
- `CheckBoxField`：オン・オフは `:checked` と `@update:checked`。`v-model` は文字列になるので使わない
- `EditableTable`：`:columns="[{ key, label, type }]"`。`type` は `text`・`number`・`date`・`textarea`。選択肢の列は作れない
- `LoadingLoader`：`:show` を必ず渡す
- `ModalDialog`：`:isVisible` と `@close`
- `TabPanel`：`:tabs` と、`#content0`、`#content1` のスロット

次の部品は、今回の用途に合わないので使わない。普通のHTMLか自作の部品にする。

- `BasicList`：削除ボタンが必ず付き、あとから変わったデータを反映しない
- `ToDoList`：あとから変わったデータを反映しない
- `NavBar`・`NavBarItem`：横から出るメニュー用。下部の固定メニューには使えず、`to` を渡しても移動しない

## 画面

- スマホの幅（375px）を基準に作る
- 画面の移動はハッシュ方式（`/#/recipes`）。サーバー側にルートを足さなくて済む
- 開発中は、Viteの設定で `/api` をGhostPHPに中継する
- エラーは、起きたことと次にできることを日本語で書く
