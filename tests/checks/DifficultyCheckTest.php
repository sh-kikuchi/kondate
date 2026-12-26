<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use app\checks\DifficultyCheck;

class DifficultyCheckTest extends TestCase
{
    /**
     * @return array<string, array{string, int, int, int}> 難易度、時間、工程数、理由の数
     */
    public static function recipes(): array
    {
        return [
            'F5-2 15分で5工程'        => ['simple', 15, 5, 0],
            'F5-2 16分'               => ['simple', 16, 5, 1],
            'F5-2 6工程'              => ['simple', 15, 6, 1],
            'F5-2 16分で6工程'        => ['simple', 16, 6, 2],
            'F5-3 40分で10工程'       => ['normal', 40, 10, 0],
            'F5-3 41分'               => ['normal', 41, 3, 1],
        ];
    }

    #[DataProvider('recipes')]
    public function test_limits(string $difficulty, int $minutes, int $steps, int $reasons): void
    {
        $result = (new DifficultyCheck($difficulty))
            ->check(['minutes' => $minutes, 'steps' => array_fill(0, $steps, '混ぜる')]);

        $this->assertSame($reasons === 0 ? 'ok' : 'ng', $result->status);
        $this->assertCount($reasons, $result->reasons);
    }

    public function test_unknown_difficulty_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new DifficultyCheck('hard');
    }
}
