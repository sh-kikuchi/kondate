<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use app\services\StatusService;

class StatusServiceTest extends TestCase
{
    /** @var array 元の設定 */
    private array $env;

    protected function setUp(): void
    {
        $this->env = $_ENV;
    }

    protected function tearDown(): void
    {
        $_ENV = $this->env;
    }

    public static function missingKeys(): array
    {
        return [
            'not set' => [null],
            'empty'   => [''],
            'blank'   => ['  '],
        ];
    }

    #[DataProvider('missingKeys')]
    public function test_F8_1_ai_is_unavailable_without_a_key(?string $key): void
    {
        unset($_ENV['AI_API_KEY']);
        $_ENV['AI_PROVIDER'] = 'gemini';
        if ($key !== null) {
            $_ENV['AI_API_KEY'] = $key;
        }

        $this->assertSame(
            ['ai_available' => false, 'ai_unavailable_reason' => 'AIは未設定です', 'ai_is_fake' => false],
            (new StatusService())->aiStatus()
        );
    }

    public function test_fake_ai_is_available_and_says_it_is_fake(): void
    {
        $_ENV['AI_API_KEY'] = '';
        $_ENV['AI_PROVIDER'] = 'fake';

        $this->assertSame(
            ['ai_available' => true, 'ai_unavailable_reason' => null, 'ai_is_fake' => true],
            (new StatusService())->aiStatus()
        );
    }

    public function test_a_key_alone_is_not_enough(): void
    {
        $_ENV['AI_API_KEY'] = 'dummy-key';
        $_ENV['AI_PROVIDER'] = '';

        $this->assertFalse((new StatusService())->aiStatus()['ai_available']);
    }

    public function test_ai_is_available_with_a_provider_and_a_key(): void
    {
        $_ENV['AI_API_KEY'] = 'dummy-key';
        $_ENV['AI_PROVIDER'] = 'gemini';

        $this->assertSame(
            ['ai_available' => true, 'ai_unavailable_reason' => null, 'ai_is_fake' => false],
            (new StatusService())->aiStatus()
        );
    }
}
