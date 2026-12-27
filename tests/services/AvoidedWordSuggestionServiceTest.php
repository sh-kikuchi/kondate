<?php

use PHPUnit\Framework\Attributes\DataProvider;
use app\generators\GeneratorException;
use app\generators\RecipeGenerator;
use app\generators\RecipeGeneratorFactory;
use app\repositories\AvoidedIngredientRepository;
use app\repositories\AvoidedWordRepository;
use app\repositories\LlmLogRepository;
use app\services\AiCallService;
use app\services\AvoidedIngredientService;
use app\services\AvoidedWordSuggestionService;
use app\tests\DatabaseTestCase;

class AvoidedWordSuggestionServiceTest extends DatabaseTestCase
{
    private array $env;
    private int $userId;
    private int $wheatId;
    private AvoidedIngredientService $avoided;

    protected function setUp(): void
    {
        parent::setUp();
        $this->env = $_ENV;
        unset($_ENV['AI_DAILY_LIMIT_PER_USER'], $_ENV['AI_DAILY_LIMIT_TOTAL']);
        $this->userId = $this->insertUser('hanako');
        $this->avoided = new AvoidedIngredientService(new AvoidedIngredientRepository(), new AvoidedWordRepository());
        $this->wheatId = $this->avoided->add($this->userId, '小麦', 'allergy')['id'];
    }

    protected function tearDown(): void
    {
        $_ENV = $this->env;
        parent::tearDown();
    }

    /**
     * 決まった答えを返すAIで、案を出す。
     *
     * @param string|GeneratorException|null $answer AIの答えか例外。nullなら、AIが呼ばれないことを確かめる
     * @param int|null $userId 使う人のID。省くと登録した本人
     * @return array|null 結果
     */
    private function suggest(string|GeneratorException|null $answer, ?int $userId = null): ?array
    {
        $generator = $this->createMock(RecipeGenerator::class);
        $generator->method('provider')->willReturn('gemini');
        $generator->method('lastUsage')->willReturn(['input' => 10, 'output' => 20]);
        $call = $generator->expects($answer === null ? $this->never() : $this->once())->method('suggestWords')->with('小麦');
        $answer instanceof GeneratorException ? $call->willThrowException($answer) : $call->willReturn((string)$answer);
        $generators = $this->createStub(RecipeGeneratorFactory::class);
        $generators->method('create')->willReturn($generator);

        return $this->service($generators)->suggest($userId ?? $this->userId, $this->wheatId);
    }

    private function service(RecipeGeneratorFactory $generators): AvoidedWordSuggestionService
    {
        return new AvoidedWordSuggestionService($generators, $this->avoided, new AiCallService(new LlmLogRepository()));
    }

    private static function words(mixed ...$words): string
    {
        return json_encode(['words' => $words]);
    }

    public function test_F2_2_words_are_suggested_but_not_saved(): void
    {
        $this->assertSame(
            ['words' => ['パン', 'うどん'], 'failure' => null, 'reasons' => []],
            $this->suggest(self::words('パン', ' うどん '))
        );
        $this->assertSame(['小麦'], array_column($this->avoided->list($this->userId)[0]['words'], 'word'));

        $log = self::$pdo->query('SELECT purpose, provider, result, input_tokens, output_tokens FROM llm_logs')->fetchAll();
        $this->assertEquals(
            [['purpose' => 'avoided_words', 'provider' => 'gemini', 'result' => 'ok', 'input_tokens' => 10, 'output_tokens' => 20]],
            $log
        );
    }

    public function test_only_new_and_usable_words_remain(): void
    {
        $this->avoided->saveWords($this->userId, $this->wheatId, [['word' => '醤油', 'verdict' => 'ok']]);

        $result = $this->suggest(self::words('小麦', '醤油', 'パン', 'パン', '', '　', 5, null, ['麩'], str_repeat('あ', 21), '麩'));

        $this->assertSame(['パン', '麩'], $result['words']);
    }

    public function test_no_more_than_20_words(): void
    {
        $this->assertCount(20, $this->suggest(self::words(...array_map(fn ($i) => "言葉{$i}", range(1, 30))))['words']);
    }

    public function test_nothing_new_is_not_a_failure(): void
    {
        $this->assertSame(['words' => [], 'failure' => null, 'reasons' => []], $this->suggest(self::words('小麦')));
    }

    /**
     * @return array<string, array{string}> 読めない答え
     */
    public static function brokenAnswers(): array
    {
        return ['空' => [''], 'JSONでない' => ['パン'], '一覧がない' => ['{}'], '一覧でない' => ['{"words":"パン"}'], '全体が数字' => ['1']];
    }

    #[DataProvider('brokenAnswers')]
    public function test_an_unreadable_answer_is_a_failure(string $answer): void
    {
        $result = $this->suggest($answer);

        $this->assertSame(['UNREADABLE', []], [$result['failure'], $result['words']]);
        $this->assertNotSame([], $result['reasons']);
        $this->assertSame('unreadable', self::$pdo->query('SELECT result FROM llm_logs')->fetchColumn());
    }

    public function test_errors_are_shown_and_logged(): void
    {
        $result = $this->suggest(GeneratorException::timeout());

        $this->assertSame('TIMEOUT', $result['failure']);
        $this->assertStringContainsString('時間がかかりすぎました', $result['reasons'][0]);
        $this->assertSame('timeout', self::$pdo->query('SELECT result FROM llm_logs')->fetchColumn());
    }

    public function test_F8_7_at_the_limit_the_ai_is_not_called(): void
    {
        $_ENV['AI_DAILY_LIMIT_PER_USER'] = '0';

        $this->assertSame('LIMIT', $this->suggest(null)['failure']);
    }

    public function test_F9_3_another_persons_ingredient_is_not_found(): void
    {
        $this->assertNull($this->suggest(null, $this->insertUser('taro')));
        $this->assertSame(0, $this->countRows('llm_logs'));
    }

    public function test_F8_5_without_an_ai_the_reason_is_shown(): void
    {
        $result = $this->service(new RecipeGeneratorFactory())->suggest($this->userId, $this->wheatId);

        $this->assertSame('AI_UNAVAILABLE', $result['failure']);
        $this->assertSame(['AIは未設定です。'], $result['reasons']);
    }

    public function test_the_fake_ai_suggests_words(): void
    {
        $_ENV['AI_PROVIDER'] = 'fake';

        $result = $this->service(new RecipeGeneratorFactory())->suggest($this->userId, $this->wheatId);

        $this->assertNull($result['failure']);
        $this->assertNotSame([], $result['words']);
    }
}
