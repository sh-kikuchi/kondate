<?php

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ghostphp\aura\utils\Session;
use app\controllers\StatusController;
use app\services\StatusService;

class StatusControllerTest extends TestCase
{
    /**
     * api/status を呼び、返ってきた本文を返す。
     *
     * @return string 本文
     */
    private function show(): string
    {
        $controller = new StatusController(new Session(), new StatusService());

        // Response は、組み立てるときに出力のバッファを始める
        $controller->show();
        return ob_get_clean();
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_F8_1_returns_status_and_csrf_token_without_a_key(): void
    {
        $_ENV['AI_API_KEY'] = '';

        $body = json_decode($this->show(), true);

        $this->assertSame(200, http_response_code());
        $this->assertSame(
            ['ai_available', 'ai_unavailable_reason', 'ai_is_fake', 'user', 'csrf_token'],
            array_keys($body)
        );
        $this->assertFalse($body['ai_available']);
        $this->assertSame('AIは未設定です', $body['ai_unavailable_reason']);
        $this->assertNull($body['user']);
        $this->assertNotEmpty($body['csrf_token']);
        $this->assertSame($_SESSION['csrf_token']['api'], $body['csrf_token']);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_F9_2_returns_the_name_of_the_logged_in_user(): void
    {
        session_start();
        $_SESSION['user'] = ['id' => 7, 'display_name' => 'はなこ'];

        $this->assertSame(['display_name' => 'はなこ'], json_decode($this->show(), true)['user']);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_api_key_is_never_in_the_response(): void
    {
        $_ENV['AI_API_KEY'] = 'dummy-secret-key';
        $_ENV['AI_PROVIDER'] = 'gemini';

        $body = $this->show();

        $this->assertStringContainsString('"ai_available":true', $body);
        $this->assertStringNotContainsString('dummy-secret-key', $body);
    }
}
