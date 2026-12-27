<?php

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use ghostphp\aura\utils\Session;
use app\controllers\AvoidedWordSuggestionController;
use app\requests\IdRequest;
use app\services\AvoidedWordSuggestionService;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class AvoidedWordSuggestionControllerTest extends TestCase
{
    /**
     * POST api/avoided_words/suggest を呼ぶ。
     *
     * @param array|false|null $result Serviceの戻り値。falseなら、Serviceが呼ばれないことを確かめる
     * @param string $token 送るCSRFトークン（正しい値は token）
     * @param bool $loggedIn ログインしているか
     * @return array{int, array} ステータスコードと本文
     */
    private function call(array|false|null $result, string $token = 'token', bool $loggedIn = true): array
    {
        $service = $this->createMock(AvoidedWordSuggestionService::class);
        $service->expects($result === false ? $this->never() : $this->once())->method('suggest')->with(7, 3)
            ->willReturnCallback(function () use ($result) {
                // AIを待つ間は、セッションを手放している
                $this->assertSame(PHP_SESSION_NONE, session_status());
                return $result;
            });

        $controller = new AvoidedWordSuggestionController(new Session(), $service);
        $_SESSION['csrf_token']['api'] = 'token';
        $_SESSION['user'] = $loggedIn ? ['id' => 7, 'display_name' => 'はなこ'] : null;
        $_POST['csrf_token'] = $token;
        $request = new IdRequest();
        $request->fill(['id' => 3]);

        $controller->create($request);
        return [http_response_code(), json_decode(ob_get_clean(), true)];
    }

    public function test_F2_2_returns_the_words(): void
    {
        $this->assertSame([200, ['words' => ['パン']]], $this->call(['words' => ['パン'], 'failure' => null, 'reasons' => []]));
    }

    public function test_each_failure_has_its_own_status_and_reasons(): void
    {
        $statuses = ['UNREADABLE' => 502, 'LIMIT' => 429, 'NETWORK' => 502, 'REFUSED' => 502, 'AI_UNAVAILABLE' => 503, 'BUSY' => 503, 'TIMEOUT' => 504];
        foreach ($statuses as $code => $expected) {
            [$status, $body] = $this->call(['words' => [], 'failure' => $code, 'reasons' => ['こういう理由です。']]);

            $this->assertSame([$expected, $code], [$status, $body['error']['code']]);
            $this->assertStringContainsString('自分で入力', $body['error']['message']);
            $this->assertSame(['こういう理由です。'], $body['error']['reasons']);
        }
    }

    public function test_F9_3_missing_ingredient_returns_404(): void
    {
        $this->assertSame(404, $this->call(null)[0]);
    }

    public function test_F9_1_needs_login_and_the_token(): void
    {
        $this->assertSame(401, $this->call(false, 'token', false)[0]);
        $this->assertSame(403, $this->call(false, 'wrong')[0]);
    }
}
