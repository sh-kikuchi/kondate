<?php

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use ghostphp\aura\utils\Session;
use app\controllers\StapleController;
use app\requests\StapleRequest;
use app\services\StapleService;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class StapleControllerTest extends TestCase
{
    /**
     * アクションを呼ぶ。
     *
     * @param string $action アクション名
     * @param string|null $method 呼ばれるはずのServiceのメソッド。nullなら、何も呼ばれないことを確かめる
     * @param array|null $result Serviceの戻り値
     * @param string $token 送るCSRFトークン（正しい値は token）
     * @param bool $loggedIn ログインしているか
     * @return array{int, array} ステータスコードと本文
     */
    private function call(string $action, ?string $method, ?array $result = null, string $token = 'token', bool $loggedIn = true): array
    {
        $service = $this->createMock(StapleService::class);
        $method === null
            ? $service->expects($this->never())->method($this->anything())
            : $service->expects($this->once())->method($method)
                ->with(...($method === 'save' ? [7, '塩', true] : [7]))->willReturn($result);

        $controller = new StapleController(new Session(), $service);
        $_SESSION['csrf_token']['api'] = 'token';
        $_SESSION['user'] = $loggedIn ? ['id' => 7, 'display_name' => 'はなこ'] : null;
        $_POST['csrf_token'] = $token;
        $request = new StapleRequest();
        $request->fill(['name' => ' 塩 ', 'is_staple' => true]);

        $action === 'save' ? $controller->save($request) : $controller->$action();
        return [http_response_code(), json_decode(ob_get_clean(), true)];
    }

    public function test_success(): void
    {
        $this->assertSame([200, ['staples' => ['塩']]], $this->call('index', 'list', ['塩']));
        $this->assertSame([200, ['staples' => ['塩']]], $this->call('save', 'save', ['塩']));
        $this->assertSame([200, ['questions' => []]], $this->call('questions', 'questions', []));
    }

    public function test_removing_a_missing_staple_returns_404(): void
    {
        $this->assertSame(404, $this->call('save', 'save', null)[0]);
    }

    public function test_F9_1_needs_login_and_the_token(): void
    {
        foreach (['index', 'save', 'questions'] as $action) {
            $this->assertSame(401, $this->call($action, null, null, 'token', false)[0]);
        }
        $this->assertSame(403, $this->call('save', null, null, 'wrong')[0]);
    }
}
