<?php

use PHPUnit\Framework\TestCase;
use app\commands\AccountCommand;
use app\services\AccountService;

class AccountCommandTest extends TestCase
{
    /**
     * コマンドを実行し、終了コードと出力を返す。
     *
     * @param string[] $args コマンドの引数
     * @param array<string, mixed> $results Serviceのメソッド名と戻り値
     * @return array{int, string} 終了コードと出力
     */
    private function runCommand(array $args, array $results = []): array
    {
        $service = $this->createStub(AccountService::class);
        foreach ($results as $method => $result) {
            $result instanceof Throwable
                ? $service->method($method)->willThrowException($result)
                : $service->method($method)->willReturn($result);
        }

        ob_start();
        $code = (new AccountCommand($service))->run($args);
        return [$code, ob_get_clean()];
    }

    public function test_F9_5_create_and_reset_show_the_password_once(): void
    {
        foreach ([[['create', 'hanako', 'はなこ'], 'create'], [['reset', 'hanako'], 'resetPassword']] as [$args, $method]) {
            [$code, $output] = $this->runCommand($args, [$method => 'new-password']);

            $this->assertSame(0, $code);
            $this->assertSame(1, substr_count($output, 'new-password'));
        }
    }

    public function test_sql_goes_to_a_file_and_the_password_to_the_screen(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'kondate');
        [$code, $output] = $this->runCommand(['sql', 'hanako', 'はなこ', $file], ['createSql' => ['password' => 'new-password', 'sql' => 'INSERT']]);
        $written = file_get_contents($file);
        unlink($file);

        $this->assertSame([0, 'INSERT'], [$code, $written]);
        $this->assertSame(1, substr_count($output, 'new-password'));
    }

    public function test_failures_say_what_happened(): void
    {
        [$code, $output] = $this->runCommand(['create', 'hanako', 'はなこ'], ['create' => null]);
        $this->assertSame(1, $code);
        $this->assertStringContainsString('すでに使われています', $output);

        [$code, $output] = $this->runCommand(['reset', 'nobody'], ['resetPassword' => null]);
        $this->assertSame(1, $code);
        $this->assertStringContainsString('見つかりません', $output);

        [$code, $output] = $this->runCommand(['create', '-', 'はなこ'], ['create' => new InvalidArgumentException('だめな名前')]);
        $this->assertSame(1, $code);
        $this->assertStringContainsString('だめな名前', $output);
    }

    public function test_wrong_arguments_show_the_usage(): void
    {
        foreach ([[], ['create'], ['create', 'hanako'], ['create', 'a', 'b', 'c'], ['reset'], ['delete', 'hanako']] as $args) {
            [$code, $output] = $this->runCommand($args);

            $this->assertSame(1, $code);
            $this->assertStringContainsString('使い方', $output);
        }
    }
}
