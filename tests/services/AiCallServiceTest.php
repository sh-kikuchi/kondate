<?php

use app\repositories\LlmLogRepository;
use app\services\AiCallService;
use app\tests\DatabaseTestCase;

class AiCallServiceTest extends DatabaseTestCase
{
    private array $env;
    private int $userId;
    private AiCallService $calls;

    protected function setUp(): void
    {
        parent::setUp();
        $this->env = $_ENV;
        unset($_ENV['AI_DAILY_LIMIT_PER_USER'], $_ENV['AI_DAILY_LIMIT_TOTAL']);
        $this->userId = $this->insertUser('hanako');
        $this->calls = new AiCallService(new LlmLogRepository());
    }

    protected function tearDown(): void
    {
        $_ENV = $this->env;
        parent::tearDown();
    }

    /**
     * 今までにAIを呼んだ記録を足す。
     *
     * @param int $userId 使う人のID
     * @param int $count 回数
     * @param string $at いつ呼んだか（SQLの式）
     * @param string $provider どのAIか
     * @return void
     */
    private function called(int $userId, int $count, string $at = 'NOW()', string $provider = 'gemini'): void
    {
        for ($i = 0; $i < $count; $i++) {
            self::$pdo->exec("INSERT INTO llm_logs (user_id, purpose, provider, result, created_at)
                VALUES ({$userId}, 'quick_dish', '{$provider}', 'ok', {$at})");
        }
    }

    /**
     * 3回分の枠を取る。
     *
     * @return array{int, ?string} 取れた数と、足りない理由
     */
    private function reserve(): array
    {
        $reserved = $this->calls->reserve($this->userId, 'quick_dish', 'gemini', 3);
        return [count($reserved['ids']), $reserved['reason']];
    }

    public function test_F8_7_the_30th_call_is_allowed_and_the_31st_is_not(): void
    {
        $this->called($this->userId, 29);
        [$count, $reason] = $this->reserve();
        $this->assertSame(1, $count);
        $this->assertStringContainsString('1人1日30回', $reason);

        $this->assertSame(0, $this->reserve()[0]);
        $this->assertSame(30, $this->countRows('llm_logs'));
    }

    public function test_enough_calls_left_gives_no_reason(): void
    {
        $this->called($this->userId, 27);

        $this->assertSame([3, null], $this->reserve());
    }

    public function test_F8_7_counts_only_today(): void
    {
        $this->called($this->userId, 30, 'CURDATE() - INTERVAL 1 SECOND');
        $this->assertSame([3, null], $this->reserve());

        $this->called($this->userId, 26, 'CURDATE()');
        $this->assertSame(1, $this->reserve()[0]);
    }

    public function test_other_people_count_only_for_the_total(): void
    {
        $other = $this->insertUser('taro');
        $this->called($other, 30);
        $this->assertSame([3, null], $this->reserve());

        $this->called($other, 26);
        [$count, $reason] = $this->reserve();
        $this->assertSame(1, $count);
        $this->assertStringContainsString('全員で1日60回', $reason);
    }

    public function test_calls_to_the_fake_ai_do_not_use_up_the_real_one(): void
    {
        $this->called($this->userId, 60, 'NOW()', 'fake');

        $this->assertSame([3, null], $this->reserve());
    }

    public function test_F8_7_the_limits_come_from_the_settings(): void
    {
        $_ENV['AI_DAILY_LIMIT_PER_USER'] = '2';
        $this->assertSame(2, $this->reserve()[0]);

        $_ENV['AI_DAILY_LIMIT_PER_USER'] = '10';
        $_ENV['AI_DAILY_LIMIT_TOTAL'] = '3';
        $this->assertSame(1, $this->reserve()[0]);

        $_ENV['AI_DAILY_LIMIT_TOTAL'] = '0';
        $this->assertSame(0, $this->reserve()[0]);
    }

    public function test_a_broken_setting_falls_back_to_the_default(): void
    {
        $this->called($this->userId, 30);

        foreach (['', 'たくさん', '-1', '3.5'] as $value) {
            $_ENV['AI_DAILY_LIMIT_PER_USER'] = $value;
            $this->assertSame(0, $this->reserve()[0], "Setting: {$value}");
        }
    }

    public function test_finishing_records_results_and_tokens_and_returns_unused_calls(): void
    {
        $ids = $this->calls->reserve($this->userId, 'quick_dish', 'gemini', 3)['ids'];

        $this->calls->finish($ids, ['rejected', 'timeout'], [['input' => 1200, 'output' => 800], null]);

        $rows = self::$pdo->query('SELECT purpose, provider, result, input_tokens, output_tokens FROM llm_logs ORDER BY id')->fetchAll();
        $this->assertEquals([
            ['purpose' => 'quick_dish', 'provider' => 'gemini', 'result' => 'rejected', 'input_tokens' => 1200, 'output_tokens' => 800],
            ['purpose' => 'quick_dish', 'provider' => 'gemini', 'result' => 'timeout', 'input_tokens' => null, 'output_tokens' => null],
        ], $rows);
    }

    public function test_a_call_that_never_finished_still_counts(): void
    {
        $this->called($this->userId, 27);
        $this->reserve();

        $this->assertSame(0, $this->reserve()[0]);
    }
}
