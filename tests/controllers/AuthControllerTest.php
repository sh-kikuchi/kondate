<?php

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use ghostphp\aura\utils\Session;
use app\controllers\AuthController;
use app\requests\LoginRequest;
use app\requests\PasswordRequest;
use app\services\AuthService;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class AuthControllerTest extends TestCase
{
    private const USER = ['id' => 7, 'display_name' => 'はなこ'];

    /**
     * コントローラを作り、正しいCSRFトークンを送る状態にする。
     *
     * @param array|null $user AuthServiceが返す人。間違ったログインならnull
     * @return AuthController コントローラ
     */
    private function controller(?array $user): AuthController
    {
        $service = $this->createStub(AuthService::class);
        $service->method('authenticate')->willReturn($user);

        $controller = new AuthController(new Session(), $service);
        $_SESSION['csrf_token']['api'] = 'token';
        $_POST['csrf_token'] = 'token';
        return $controller;
    }

    /**
     * ログインの入力を作る。
     *
     * @return LoginRequest 入力
     */
    private function request(): LoginRequest
    {
        $request = new LoginRequest();
        $request->fill(['login_name' => 'hanako', 'password' => 'my-secret-password']);
        return $request;
    }

    /**
     * 返ってきた本文を取り出す。Response は、組み立てるときに出力のバッファを始める。
     *
     * @return array 本文
     */
    private function body(): array
    {
        return json_decode(ob_get_clean(), true);
    }

    public function test_F9_2_login_starts_a_new_session(): void
    {
        $controller = $this->controller(self::USER);
        $oldId = session_id();

        $controller->login($this->request());
        $body = $this->body();

        $this->assertSame(200, http_response_code());
        $this->assertSame(['display_name' => 'はなこ'], $body['user']);
        $this->assertSame(self::USER, $_SESSION['user']);
        $this->assertNotSame($oldId, session_id());
        $this->assertNotSame('token', $body['csrf_token']);
        $this->assertSame($_SESSION['csrf_token']['api'], $body['csrf_token']);
    }

    public function test_F9_4_failed_login_returns_401_and_does_not_log_in(): void
    {
        $this->controller(null)->login($this->request());
        $body = $this->body();

        $this->assertSame(401, http_response_code());
        $this->assertSame('LOGIN_FAILED', $body['error']['code']);
        $this->assertStringNotContainsString('my-secret-password', json_encode($body));
        $this->assertArrayNotHasKey('user', $_SESSION);
    }

    public function test_F9_4_failure_message_always_explains_the_limit(): void
    {
        $this->controller(null)->login($this->request());

        $this->assertSame(
            'ログイン名かパスワードが違います。5回続けて間違えると、15分ログインできません。',
            $this->body()['error']['message']
        );
    }

    /**
     * PUT api/password を呼ぶ。
     *
     * @param bool|null $result Serviceの戻り値。nullなら、Serviceが呼ばれないことを確かめる
     * @param string $token 送るCSRFトークン（正しい値は token）
     * @param array|null $user ログイン中の人
     * @return array{int, array} ステータスコードと本文
     */
    private function changePassword(?bool $result, string $token = 'token', ?array $user = self::USER): array
    {
        $service = $this->createMock(AuthService::class);
        $result === null
            ? $service->expects($this->never())->method('changePassword')
            : $service->expects($this->once())->method('changePassword')
                ->with(self::USER['id'], 'old-password', 'new-password')->willReturn($result);

        $controller = new AuthController(new Session(), $service);
        $_SESSION['csrf_token']['api'] = 'token';
        $_SESSION['user'] = $user;
        $_POST['csrf_token'] = $token;
        $request = new PasswordRequest();
        $request->fill(['current_password' => 'old-password', 'new_password' => 'new-password']);

        $controller->password($request);
        return [http_response_code(), $this->body()];
    }

    public function test_F9_6_password_changes_and_the_user_stays_logged_in(): void
    {
        [$status, $body] = $this->changePassword(true);

        $this->assertSame(200, $status);
        $this->assertSame(['changed' => true], $body);
        $this->assertSame(self::USER, $_SESSION['user']);
    }

    public function test_F9_6_wrong_current_password_returns_403(): void
    {
        [$status, $body] = $this->changePassword(false);

        $this->assertSame(403, $status);
        $this->assertSame('WRONG_PASSWORD', $body['error']['code']);
        $this->assertStringNotContainsString('old-password', json_encode($body));
    }

    public function test_F9_1_password_needs_login(): void
    {
        [$status, $body] = $this->changePassword(null, 'token', null);

        $this->assertSame(401, $status);
        $this->assertSame('LOGIN_REQUIRED', $body['error']['code']);
    }

    public function test_password_needs_the_token(): void
    {
        [$status, $body] = $this->changePassword(null, 'wrong');

        $this->assertSame(403, $status);
        $this->assertSame('INVALID_TOKEN', $body['error']['code']);
    }

    public function test_login_needs_the_token(): void
    {
        $controller = $this->controller(self::USER);
        $_POST['csrf_token'] = 'wrong';

        $controller->login($this->request());

        $this->assertSame('INVALID_TOKEN', $this->body()['error']['code']);
        $this->assertArrayNotHasKey('user', $_SESSION);
    }

    public function test_F9_2_logout_clears_the_session(): void
    {
        $controller = $this->controller(null);
        $_SESSION['user'] = self::USER;
        $oldId = session_id();

        $controller->logout();
        $body = $this->body();

        $this->assertSame(200, http_response_code());
        $this->assertNull($body['user']);
        $this->assertArrayNotHasKey('user', $_SESSION);
        $this->assertNotSame($oldId, session_id());
        $this->assertSame($_SESSION['csrf_token']['api'], $body['csrf_token']);
    }

    public function test_session_cookie_cannot_be_read_by_scripts(): void
    {
        $this->assertSame('1', ini_get('session.cookie_httponly'));
        $this->assertSame('Lax', ini_get('session.cookie_samesite'));
        $this->assertSame('1', ini_get('session.use_strict_mode'));
    }
}
