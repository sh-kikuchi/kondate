<?php

namespace app\commands;

use InvalidArgumentException;
use app\services\AccountService;

/**
 * アカウントを管理するコマンド（php account）。
 */
class AccountCommand {
    /** @var string 使い方の説明 */
    private const USAGE = <<<'TEXT'
        使い方
          php account create <ログイン名> <表示名>   アカウントを作る
          php account reset <ログイン名>             パスワードを付け直し、ログインの停止を解く
          php account sql <ログイン名> <表示名> <ファイル>
                                             手元のDBには書かず、公開先で使うSQLをファイルに作る

        TEXT;

    /**
     * @param AccountService $service アカウントの処理
     */
    public function __construct(private AccountService $service) {
    }

    /**
     * コマンドを実行し、結果を表示する。
     *
     * @param string[] $args コマンドの引数（create・reset・sql と、名前など）
     * @return int 終了コード。成功なら0、失敗なら1
     */
    public function run(array $args): int {
        try {
            return match ([$args[0] ?? '', count($args)]) {
                ['create', 3] => $this->show(
                    $this->service->create($args[1], $args[2]),
                    "ログイン名「{$args[1]}」はすでに使われています。別の名前にしてください。"
                ),
                ['reset', 2] => $this->show(
                    $this->service->resetPassword($args[1]),
                    "ログイン名「{$args[1]}」が見つかりません。入力を確かめてください。"
                ),
                ['sql', 4] => $this->writeSql($args[1], $args[2], $args[3]),
                default => $this->fail(self::USAGE),
            };
        } catch (InvalidArgumentException $e) {
            return $this->fail($e->getMessage());
        }
    }

    /**
     * アカウントを作るSQLをファイルに書き、パスワードを表示する。
     *
     * @param string $loginName ログイン名
     * @param string $displayName 表示名
     * @param string $file 書くファイル
     * @return int 終了コード
     * @throws InvalidArgumentException 名前の形が正しくないとき
     */
    private function writeSql(string $loginName, string $displayName, string $file): int {
        ['password' => $password, 'sql' => $sql] = $this->service->createSql($loginName, $displayName);
        if (@file_put_contents($file, $sql) === false) {
            return $this->fail("「{$file}」に書けません。フォルダがあるか確かめてください。");
        }

        return $this->show($password, '');
    }

    /**
     * 新しいパスワードを表示する。なければ、失敗の理由を表示する。
     *
     * @param string|null $password 新しいパスワード
     * @param string $failure 失敗の理由
     * @return int 終了コード
     */
    private function show(?string $password, string $failure): int {
        if ($password === null) {
            return $this->fail($failure);
        }

        echo "パスワード：{$password}\n二度と表示されません。本人に伝えてください。\n";
        return 0;
    }

    /**
     * 失敗の理由を表示する。
     *
     * @param string $message 理由
     * @return int 終了コード
     */
    private function fail(string $message): int {
        echo rtrim($message) . "\n";
        return 1;
    }
}
