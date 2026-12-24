<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use app\services\StatusService;

class StatusServiceTest extends TestCase
{
    private ?string $previousKey;

    protected function setUp(): void
    {
        $this->previousKey = $_ENV['AI_API_KEY'] ?? null;
    }

    protected function tearDown(): void
    {
        if ($this->previousKey === null) {
            unset($_ENV['AI_API_KEY']);
        } else {
            $_ENV['AI_API_KEY'] = $this->previousKey;
        }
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
        if ($key !== null) {
            $_ENV['AI_API_KEY'] = $key;
        }

        $this->assertSame(
            ['ai_available' => false, 'ai_unavailable_reason' => 'AIは未設定です'],
            (new StatusService())->aiStatus()
        );
    }

    public function test_ai_is_available_with_a_key(): void
    {
        $_ENV['AI_API_KEY'] = 'dummy-key';

        $this->assertSame(
            ['ai_available' => true, 'ai_unavailable_reason' => null],
            (new StatusService())->aiStatus()
        );
    }
}
