# 仮デプロイの手順（Xserver）

`https://revue202412.xsrv.jp/kondate/` に置く手順と、片付ける手順。この場所はほかのアプリと共用なので、**kondateという名前のもの以外は触らない**。

## 1. 置く場所

```
revue202412.xsrv.jp/
├── public_html/
│   └── kondate/   ← 画面と、APIの入口だけ
└── kondate/       ← 本体、.env、ログ（ブラウザから見えない）
```

このほかに、kondate専用のDBを1つ使う。DBユーザーは、ほかのアプリと共用の `revue202412_sk` を使う。

### 消してはいけないもの

最初からあるフォルダとファイル。置くときも片付けるときも、名前を変えたり消したりしない。

- `revue202412.xsrv.jp/` の中の `public_html`、`log`、`mail`、`script`、`htpasswd`、`autoreply`、`xserver_php`、`.spamassassin`
- その1つ上の `ssl` と、ドメイン名のフォルダ
- `public_html/.htaccess`
- DBユーザー `revue202412_sk`（ほかのアプリも使う）

## 2. 手元で用意する

```bash
php deploy/build.php
php account sql <ログイン名> <表示名> build/4-account.sql
```

2つ目のコマンドで、パスワードが1回だけ表示される。控えておく。`build/` に次の4つができる。

| ファイル | 中身 |
|---|---|
| `1-public.zip` | `public_html/kondate/` に置くもの |
| `2-app.zip` | `kondate/` に置くもの |
| `3-tables.sql` | テーブルを作るSQL |
| `4-account.sql` | アカウントと常備品を入れるSQL |

`build/` はGitに入らない。`build/app/` は途中の作業用なので、アップロードしない。

## 3. サーバーパネルで設定する

1. **PHP Ver.切替**：`revue202412.xsrv.jp` を8.4系にする。同じドメインのほかのアプリにも効くので、先に困らないか確かめる
2. **SSL設定**：`revue202412.xsrv.jp` が有効か確かめる
3. **MySQL設定**：DBを1つ追加する（例：`kondate`）。文字コードを選べるときは `utf8mb4` にする
4. **MySQL設定**：3のDBに、ユーザー `revue202412_sk` の権限を付ける。**パスワードは変えない。** 変えると、ほかのアプリがDBにつながらなくなる
5. ホスト名、DB名、ユーザー名を控える。名前の前には、サーバーIDが自動で付く

## 4. ファイルを置く

ファイルマネージャを使う。上から順に行う。

### 画面（`public_html` の中）

- [ ] `revue202412.xsrv.jp/public_html/` を開く。`kondate` がすでにあれば、中身を見るまで進めない
- [ ] `build/1-public.zip` をアップロードして「展開」する
- [ ] `kondate` ができたら、`1-public.zip` だけを消す
- [ ] サーバーパネルの**アクセス制限**で、`kondate` だけを「ON」にし、ユーザーを1人追加する。`public_html` 全体にはかけない
- [ ] `https://revue202412.xsrv.jp/kondate/` を開き、ユーザー名とパスワードを聞かれることを見る。聞かれないうちは、次に進まない

ここではまだ「サーバーで問題が起きました」と出る。本体がないためで、正しい。

### 本体（`public_html` の1つ上）

- [ ] `revue202412.xsrv.jp/` を開く。`public_html`、`log`、`mail` が並んでいる場所。`kondate` がすでにあれば、中身を見るまで進めない
- [ ] `build/2-app.zip` をアップロードして「展開」する
- [ ] `kondate` ができたら、`2-app.zip` だけを消す
- [ ] `kondate` を開き、`env.sample` の名前を `.env` に変える
- [ ] `.env` を編集し、次の4行を書いて保存する。値は `'` で囲む。ほかの行は変えない。本物のGeminiは、`fake` で動くことを確かめてから、`gemini.md` の1章のとおりに変える

| 行 | 書く値 |
|---|---|
| `DB_HOST` | 「MySQL設定」に出ているホスト名 |
| `DB_NAME` | kondate用のDBの名前（`revue202412_` から始まる） |
| `DB_USER` | `revue202412_sk` |
| `DB_PASS` | `revue202412_sk` のパスワード。kondateのログインパスワードではない |

## 5. DBを作る

- [ ] phpMyAdminに `revue202412_sk` で入り、左の一覧でkondate用のDBを選んで「SQL」を開く
- [ ] `3-tables.sql` の中身を貼って実行する。8つのテーブルができる
- [ ] `4-account.sql` の中身を貼って実行する。`users` が1行、`ingredients` が9行になる
- [ ] 手元の `build/4-account.sql` を消す

DBはMariaDB 10.11、時計は日本時間（2026-12-29に確認）。

## 6. 確かめる

必ず `https://` で開く。`http://` だと、暗号化の前にアクセス制限のパスワードを聞かれる。

- [ ] ログインできる
- [ ] 設定で、避けたい食材を登録し、消せる（登録と削除の通信が、サーバーに止められないかを見る）
- [ ] 食材を入れて、料理の案が3つ出る。「こま」と「ごま」が別の言葉として扱われる
- [ ] `https://revue202412.xsrv.jp/kondate/.env` が404か403になる
- [ ] ログアウトできる

### うまくいかないとき

| 起きたこと | 見るところ |
|---|---|
| 画面は出るが「サーバーで問題が起きました」と出る | `kondate/logs/` のログ。DBにつながらないなら、`.env` の値 |
| 最初の画面に「サーバーで問題が起きました」と出て、`kondate/logs/` が空 | 本体の場所が違うか、まだ置いていない |
| すべて500になる | PHPが8.4系か。`public_html/kondate/.htaccess` が使えない設定を含むなら、サーバーパネルのエラーログに出る |
| 案だけが止まる | ホーム画面のAIの状態と、`gemini.md` の4章 |

## 7. 新しくする

1. `php deploy/build.php` を実行し、2つのzipを4章と同じ場所で展開して上書きする。`.env` とログはzipに入っていないので残る
2. `public_html/kondate/.htaccess` も上書きされる。**アクセス制限のパスワードを聞かれるか、もう一度確かめる。** 聞かれなければ、パネルで「OFF」にしてから「ON」にする
3. 前の画面が出るときは、ブラウザで読み込み直す

テーブルの形が変わったときは、`3-tables.sql` では直らない。別のSQLを用意する。

## 8. 片付ける

残したいデータがあれば、先にphpMyAdminでエクスポートする。次の順に、**この名前のものだけ**を消す。

- [ ] アクセス制限：`public_html/kondate` を「OFF」にする
- [ ] ファイル：`revue202412.xsrv.jp/public_html/kondate` を消す
- [ ] ファイル：`revue202412.xsrv.jp/kondate` を消す
- [ ] MySQL設定：kondate用のDBを消す。ユーザー `revue202412_sk` は、ほかのアプリが使うので消さない

消す前に、フォルダの中に `index.php` があり、名前が `kondate` であることを見る。複数のフォルダをまとめて選んで消さない。
最後に、1章の「消してはいけないもの」が残っていることを確かめる。PHPの版は、ほかのアプリが使っていれば戻さない。
