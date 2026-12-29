# kondate

食材と条件を渡すと、作る料理が決まり、食材と手順が見られるアプリです。
[GhostPHP](https://github.com/sh-kikuchi/GhostPHP) v4.6（JSON API）と、Vue 3 + Revuekitz（画面）で作ります。

自分と家族や知り合いが、1人ずつログインして使います。今は、自分のPCと同じネットワークのスマホで使う前提です。

## 書類

- [docs/requirements.md](docs/requirements.md)：要件と受け入れ条件
- [docs/glossary.md](docs/glossary.md)：用語と判定のルール
- [docs/design.md](docs/design.md)：設計
- [docs/tasks.md](docs/tasks.md)：作業の順番と完了条件
- [docs/check-stage1.md](docs/check-stage1.md)：段階1の確認手順書
- [docs/deploy.md](docs/deploy.md)：サーバーに置く手順と、片付ける手順
- [docs/ai-log.md](docs/ai-log.md)：AIとの作業の記録
- [CLAUDE.md](CLAUDE.md)：AIに渡す開発のルール

## 必要なもの

- PHP 8.4 以上（`pdo_mysql`）
- Composer
- MySQL 8
- Node.js 22.22 以上か 24.15 以上

## 準備

```bash
git clone https://github.com/sh-kikuchi/kondate.git
cd kondate
composer install
cp .env.dev .env
cd frontend && npm install
```

`.env` のDB接続を、自分の環境に合わせて直します。
AIを契約していなくても、`.env` に `AI_PROVIDER=fake` と書くと、開発用の偽物のAIで動きを試せます。
本物のAI（Gemini）を使うときは、`AI_PROVIDER=gemini` と `AI_API_KEY` を書きます。
AIのAPIキーは `.env` にだけ書きます。`.env.dev` はGitに入るので書かないでください。空のままでも動きます。

MySQLに、普段使うDBとテスト用のDBを作ります。

```sql
CREATE DATABASE IF NOT EXISTS kondate CHARACTER SET utf8mb4;
CREATE DATABASE IF NOT EXISTS kondate_test CHARACTER SET utf8mb4;
```

`kondate_test` のテーブルは、テストのたびに消して作り直します。自分のデータは入れないでください。

テーブルと、自分のアカウントを作ります。常備品も一緒に入ります。

```bash
php ghost migrate
php account create hanako はなこ   # ログイン名（英数字）と表示名
```

パスワードは自動で作られ、1回だけ表示されます。忘れたときや、続けて間違えて止まったときは、付け直します。

```bash
php account reset hanako
```

## 起動

ターミナルを2つ使います。

```bash
php -S 127.0.0.1:8000        # API（リポジトリの直下で）
cd frontend && npm run dev   # 画面
```

ブラウザで http://localhost:5173 を開きます。

スマホから使うときは、`npm run dev` の代わりに `npm run phone` を動かし、`Network:` に出たアドレスを、同じWi-Fiにつないだスマホで開きます。
通信は暗号化されないので、家のWi-Fiだけで使い、終わったら止めてください。

リポジトリの直下をWebサーバーの公開フォルダに置かないでください。`.env` が外から見えるおそれがあります。

## 確認コマンド

```bash
vendor/bin/phpunit
cd frontend && npm run test && npm run type-check && npm run build
```

## GhostPHPの更新を取り込む

GhostPHPの本体は、Composerの部品（[ghostphp/aura](https://packagist.org/packages/ghostphp/aura)）として入れています。

```bash
composer update ghostphp/aura --dry-run   # どの版になるかを見る
composer update ghostphp/aura
```

更新したら、確認コマンドを通してから `composer.lock` をコミットします。`vendor/` の中は直しません。直すときは、GhostPHPのリポジトリで直して新しい版を出します。

## ライセンス

[LICENSE](LICENSE)
