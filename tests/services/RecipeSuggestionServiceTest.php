<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use app\generators\FakeRecipeGenerator;
use app\generators\GeneratorException;
use app\generators\RecipeConditions;
use app\generators\RecipeGenerator;
use app\services\RecipeSuggestionService;

class RecipeSuggestionServiceTest extends TestCase
{
    private const GOOD = [
        'title' => '豚こまの炒め物',
        'minutes' => 10,
        'ingredients' => [['name' => '豚こま', 'quantity' => 200, 'unit' => 'g']],
        'steps' => ['フライパンで炒める'],
    ];

    /** @var array<int, string[]> 考える役に渡した、前回落ちた理由。呼んだ順 */
    private array $rejections = [];

    /**
     * 決まった答えを順に返す考える役で、案を作る。
     *
     * @param string[] $answers AIの答え
     * @param array $avoided 避けたい食材
     * @return array 結果
     */
    private function suggest(array $answers, array $avoided = []): array
    {
        $generator = $this->createStub(RecipeGenerator::class);
        $generator->method('generate')->willReturnCallback(function ($conditions, $rejections) use (&$answers) {
            $this->rejections[] = $rejections;
            return array_shift($answers) ?? throw new LogicException('Called too many times.');
        });

        return (new RecipeSuggestionService())->suggest($generator, $this->conditions($avoided));
    }

    /**
     * 条件を作る。
     *
     * @param array $avoided 避けたい食材
     * @return RecipeConditions 条件
     */
    private function conditions(array $avoided = []): RecipeConditions
    {
        return new RecipeConditions(['豚こま', '玉ねぎ'], ['醤油'], 'simple', $avoided);
    }

    /**
     * AIの答えを作る。
     *
     * @param array ...$changes 案ごとの、正しい案から変えるところ
     * @return string JSON
     */
    private static function answer(array ...$changes): string
    {
        return json_encode(['recipes' => array_map(fn ($change) => [...self::GOOD, ...$change], $changes)]);
    }

    /**
     * 小麦アレルギーの登録を作る。
     *
     * @return array 避けたい食材
     */
    private function wheat(): array
    {
        return [['id' => 1, 'name' => '小麦', 'kind' => 'allergy', 'words' => [['word' => '小麦', 'verdict' => 'ng']]]];
    }

    /**
     * 残った案の料理名を取り出す。
     *
     * @param array $result 結果
     * @return string[] 料理名
     */
    private function titles(array $result): array
    {
        return array_map(fn ($suggestion) => $suggestion['recipe']['title'], $result['suggestions']);
    }

    public function test_F1_1_three_recipes_in_one_call(): void
    {
        $result = $this->suggest([self::answer([], ['title' => 'B'], ['title' => 'C'])]);

        $this->assertSame(['豚こまの炒め物', 'B', 'C'], $this->titles($result));
        $this->assertNull($result['failure']);
        $this->assertSame([[]], $this->rejections);
        $this->assertCount(1, $result['calls']);
    }

    public function test_F1_1_more_than_three_are_cut(): void
    {
        $result = $this->suggest([self::answer(['title' => 'A'], ['title' => 'B'], ['title' => 'C'], ['title' => 'D'])]);

        $this->assertSame(['A', 'B', 'C'], $this->titles($result));
    }

    public function test_F1_1_one_remaining_recipe_is_shown_without_retry(): void
    {
        $result = $this->suggest([self::answer(['title' => 'A', 'minutes' => 16], ['title' => 'B'], ['steps' => ['あえる']])]);

        $this->assertSame(['B'], $this->titles($result));
        $this->assertCount(1, $result['calls']);
    }

    public function test_question_counts_as_remaining(): void
    {
        $result = $this->suggest([self::answer([])], $this->wheat());

        $this->assertSame('needs_check', $result['suggestions'][0]['check']->status);
        $this->assertCount(1, $result['calls']);
    }

    public function test_retry_tells_the_ai_why_it_failed(): void
    {
        $result = $this->suggest([self::answer(['title' => '長い料理', 'minutes' => 16]), self::answer([])]);

        $this->assertCount(1, $result['suggestions']);
        $this->assertCount(2, $result['calls']);
        $this->assertCount(1, $this->rejections[1]);
        $this->assertStringContainsString('長い料理', $this->rejections[1][0]);
        $this->assertStringContainsString('15分以内', $this->rejections[1][0]);
    }

    /**
     * @return array<string, array{string}> 読めない答え
     */
    public static function brokenAnswers(): array
    {
        return [
            'JSONでない'         => ['ごめんなさい、作れません。'],
            '途中で切れた'       => ['{"recipes": [{"title": "卵'],
            '空'                 => [''],
            '案の一覧がない'     => ['{"title": "卵焼き"}'],
            '一覧が空'           => ['{"recipes": []}'],
            '一覧でない'         => ['{"recipes": "卵焼き"}'],
            '案が文字'           => ['{"recipes": ["卵焼き"]}'],
            '全体が数字'         => ['1'],
        ];
    }

    #[DataProvider('brokenAnswers')]
    public function test_broken_answer_is_retried(string $answer): void
    {
        $result = $this->suggest([$answer, self::answer([])]);

        $this->assertCount(1, $result['suggestions']);
        $this->assertCount(2, $result['calls']);
        $this->assertNotSame([], $this->rejections[1]);
    }

    public function test_F1_4_gives_up_after_two_retries_with_the_last_reasons(): void
    {
        $bad = fn (int $minutes) => self::answer(['title' => '落ちた料理', 'minutes' => $minutes]);

        $result = $this->suggest([$bad(16), $bad(17), $bad(18)]);

        $this->assertSame([], $result['suggestions']);
        $this->assertSame('NO_RECIPE', $result['failure']);
        $this->assertCount(3, $result['calls']);
        $this->assertSame(['18分かかります。15分以内にしてください。'], $result['reasons']);
        $this->assertStringNotContainsString('落ちた料理', json_encode($result, JSON_UNESCAPED_UNICODE));
    }

    public function test_only_known_items_are_returned(): void
    {
        $result = $this->suggest([self::answer([
            'title' => ' A ',
            'is_saved' => 1,
            'ingredients' => [['name' => ' 豚こま ', 'note' => '余分']],
        ])]);

        $this->assertSame([
            'title' => 'A',
            'minutes' => 10,
            'ingredients' => [['name' => '豚こま', 'quantity' => null, 'unit' => null]],
            'steps' => ['フライパンで炒める'],
        ], $result['suggestions'][0]['recipe']);
    }

    public function test_timeout_and_network_errors_are_not_retried(): void
    {
        foreach (['timeout' => 'TIMEOUT', 'network' => 'NETWORK'] as $answer => $failure) {
            $result = (new RecipeSuggestionService())
                ->suggest(new FakeRecipeGenerator([$answer, 'correct']), $this->conditions());

            $this->assertSame([], $result['suggestions']);
            $this->assertSame($failure, $result['failure']);
            $this->assertCount(1, $result['calls']);
            $this->assertNotSame([], $result['reasons']);
        }
    }

    public function test_attempts_include_the_one_that_failed_to_connect(): void
    {
        $result = (new RecipeSuggestionService())
            ->suggest(new FakeRecipeGenerator(['broken_json', 'network']), $this->conditions());

        $this->assertSame('NETWORK', $result['failure']);
        $this->assertCount(2, $result['calls']);
    }

    public function test_calls_stop_at_the_given_number(): void
    {
        $result = (new RecipeSuggestionService())
            ->suggest(new FakeRecipeGenerator(['broken_json', 'broken_json', 'correct']), $this->conditions(), 2);

        $this->assertSame('NO_RECIPE', $result['failure']);
        $this->assertCount(2, $result['calls']);
    }

    public function test_no_retry_starts_after_60_seconds(): void
    {
        foreach ([59 => 2, 60 => 1] as $seconds => $calls) {
            $service = new class ($seconds) extends RecipeSuggestionService {
                private int $time = 0;
                public function __construct(private int $seconds) {}
                protected function now(): float
                {
                    // 最初に0、次から指定の秒を返す
                    return $this->time++ === 0 ? 0 : $this->seconds;
                }
            };
            $result = $service->suggest(new FakeRecipeGenerator(['broken_json', 'correct']), $this->conditions());

            $this->assertCount($calls, $result['calls']);
            $this->assertSame($calls === 2 ? null : 'NO_RECIPE', $result['failure']);
        }
    }

    public function test_each_call_reports_its_tokens_unless_it_failed(): void
    {
        $answers = ['', null];
        $generator = $this->createStub(RecipeGenerator::class);
        $generator->method('generate')->willReturnCallback(function () use (&$answers) {
            return array_shift($answers) ?? throw GeneratorException::timeout();
        });
        $generator->method('lastUsage')->willReturn(['input' => 10, 'output' => 20]);

        $result = (new RecipeSuggestionService())->suggest($generator, $this->conditions());

        $this->assertSame(['unreadable', 'timeout'], $result['calls']);
        $this->assertSame([['input' => 10, 'output' => 20], null], $result['usages']);
    }

    public function test_each_call_is_reported_with_its_result(): void
    {
        $result = (new RecipeSuggestionService())
            ->suggest(new FakeRecipeGenerator(['broken_json', 'avoided', 'correct']), $this->conditions());

        $this->assertSame(['unreadable', 'rejected', 'ok'], $result['calls']);
    }

    public function test_avoided_ingredient_never_comes_out(): void
    {
        $result = (new RecipeSuggestionService())
            ->suggest(new FakeRecipeGenerator(['avoided']), $this->conditions($this->wheat()));

        $this->assertSame([], $result['suggestions']);
        $this->assertStringContainsString('避けたい食材「小麦」', $result['reasons'][0]);
    }
}
