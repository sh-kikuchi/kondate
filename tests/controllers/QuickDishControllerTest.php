<?php

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use ghostphp\aura\utils\Session;
use app\controllers\QuickDishController;
use app\requests\QuickDishRequest;
use app\services\QuickDishService;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class QuickDishControllerTest extends TestCase
{
    /**
     * POST api/quick_dishes を呼ぶ。
     *
     * @param array|null $result Serviceの戻り値。nullなら、Serviceが呼ばれないことを確かめる
     * @param string $token 送るCSRFトークン（正しい値は token）
     * @param bool $loggedIn ログインしているか
     * @return array{int, array} ステータスコードと本文
     */
    private function call(?array $result, string $token = 'token', bool $loggedIn = true): array
    {
        $service = $this->createMock(QuickDishService::class);
        $result === null
            ? $service->expects($this->never())->method('suggest')
            : $service->expects($this->once())->method('suggest')->with(7, ['卵'], 'simple')->willReturn($result);

        $controller = new QuickDishController(new Session(), $service);
        $_SESSION['csrf_token']['api'] = 'token';
        $_SESSION['user'] = $loggedIn ? ['id' => 7, 'display_name' => 'はなこ'] : null;
        $_POST['csrf_token'] = $token;
        $request = new QuickDishRequest();
        $request->fill(['on_hand_ingredients' => [' 卵 '], 'difficulty' => 'simple']);

        $controller->create($request);
        return [http_response_code(), json_decode(ob_get_clean(), true)];
    }

    public function test_F1_1_returns_the_recipes(): void
    {
        $recipes = [['id' => 1, 'title' => '卵焼き', 'status' => 'ok', 'minutes' => 5]];

        $this->assertSame(
            [200, ['recipes' => $recipes]],
            $this->call(['recipes' => $recipes, 'failure' => null, 'reasons' => []])
        );
    }

    public function test_each_failure_has_its_own_status_and_reasons(): void
    {
        foreach (['NO_RECIPE' => 422, 'LIMIT' => 429, 'NETWORK' => 502, 'REFUSED' => 502, 'AI_UNAVAILABLE' => 503, 'BUSY' => 503, 'TIMEOUT' => 504] as $code => $expected) {
            [$status, $body] = $this->call(['recipes' => [], 'failure' => $code, 'reasons' => ['こういう理由です。']]);

            $this->assertSame($expected, $status);
            $this->assertSame($code, $body['error']['code']);
            $this->assertNotSame('', $body['error']['message']);
            $this->assertSame(['こういう理由です。'], $body['error']['reasons']);
        }
    }

    public function test_the_session_is_released_while_the_ai_thinks(): void
    {
        $status = null;
        $service = $this->createStub(QuickDishService::class);
        $service->method('suggest')->willReturnCallback(function () use (&$status) {
            $status = session_status();
            return ['recipes' => [], 'failure' => null, 'reasons' => []];
        });
        $controller = new QuickDishController(new Session(), $service);
        $_SESSION['csrf_token']['api'] = 'token';
        $_SESSION['user'] = ['id' => 7, 'display_name' => 'はなこ'];
        $_POST['csrf_token'] = 'token';
        $request = new QuickDishRequest();
        $request->fill(['on_hand_ingredients' => ['卵'], 'difficulty' => 'simple']);

        $controller->create($request);
        ob_get_clean();

        $this->assertSame(PHP_SESSION_NONE, $status);
    }

    public function test_F9_1_needs_login_and_the_token(): void
    {
        $this->assertSame(401, $this->call(null, 'token', false)[0]);
        $this->assertSame(403, $this->call(null, 'wrong')[0]);
    }
}
