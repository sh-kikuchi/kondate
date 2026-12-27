<?php

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use app\generators\ApiRecipeGenerator;
use app\generators\GeneratorException;
use app\generators\RecipeConditions;

/**
 * 偽の通信で確かめる。外部のAPIは呼ばない。
 */
class ApiRecipeGeneratorTest extends TestCase
{
    private const KEY = 'dummy-secret-key';

    /** @var array 送った依頼の記録 */
    private array $sent = [];

    /**
     * 決まった返事を順に返す通信で、考える役を作る。
     *
     * @param mixed ...$replies 返事か例外
     * @return ApiRecipeGenerator 考える役
     */
    private function generator(mixed ...$replies): ApiRecipeGenerator
    {
        $stack = HandlerStack::create(new MockHandler($replies));
        $stack->push(Middleware::history($this->sent));
        return new ApiRecipeGenerator(new Client(['handler' => $stack]), self::KEY, 'gemini-3.8-flash');
    }

    private function conditions(): RecipeConditions
    {
        return new RecipeConditions(['豚こま', 'えのき'], ['塩'], 'simple', [
            ['id' => 987, 'name' => '小麦', 'kind' => 'allergy', 'words' => [
                ['id' => 654, 'word' => '醤油', 'verdict' => 'ng'], ['id' => 655, 'word' => '米粉', 'verdict' => 'ok'],
            ]],
            ['id' => 988, 'name' => 'トマト', 'kind' => 'dislike', 'words' => [['id' => 656, 'word' => 'トマト', 'verdict' => 'ng']]],
        ]);
    }

    private static function reply(array $parts, array $usage = [], string $finish = 'STOP'): Response
    {
        return new Response(200, [], json_encode([
            'candidates' => [['content' => ['parts' => $parts], 'finishReason' => $finish]],
            'usageMetadata' => $usage,
        ]));
    }

    private function body(int $index = 0): string
    {
        $body = json_decode((string)$this->sent[$index]['request']->getBody(), true, 512, JSON_THROW_ON_ERROR);
        return json_encode($body, JSON_UNESCAPED_UNICODE);
    }

    public function test_returns_the_text_without_the_thoughts(): void
    {
        $generator = $this->generator(self::reply([['text' => '考え中', 'thought' => true], ['text' => '{"recipes"'], ['text' => ':[]}']]));

        $this->assertSame('{"recipes":[]}', $generator->generate($this->conditions(), []));
        $this->assertSame('gemini', $generator->provider());
    }

    public function test_conditions_are_sent(): void
    {
        $this->generator(self::reply([['text' => '{}']]))->generate($this->conditions(), ['「A」：18分かかります。']);

        foreach (['豚こま', 'えのき', '塩', '醤油', '米粉', 'トマト', '15分以内', '5つ以内', '「A」：18分かかります。'] as $text) {
            $this->assertStringContainsString($text, $this->body());
        }
        $this->assertStringContainsString('gemini-3.8-flash:generateContent', (string)$this->sent[0]['request']->getUri());
    }

    public function test_normal_dishes_have_no_limit_on_steps(): void
    {
        $this->generator(self::reply([['text' => '{}']]))->generate(new RecipeConditions(['卵'], [], 'normal', []), []);

        $this->assertStringContainsString('40分以内', $this->body());
        $this->assertStringNotContainsString('つ以内', $this->body());
    }

    public function test_neither_allergies_nor_ids_are_sent(): void
    {
        $this->generator(self::reply([['text' => '{}']]))->generate($this->conditions(), []);

        foreach (['アレルギー', 'allergy', 'dislike', '好き嫌い', '987', '654', 'user'] as $text) {
            $body = str_replace('"role":"user"', '', $this->body());
            $this->assertStringNotContainsString($text, $body);
        }
    }

    public function test_the_key_is_sent_only_in_the_header(): void
    {
        $this->generator(self::reply([['text' => '{}']]))->generate($this->conditions(), []);
        $request = $this->sent[0]['request'];

        $this->assertSame(self::KEY, $request->getHeaderLine('x-goog-api-key'));
        $this->assertStringNotContainsString(self::KEY, $request->getUri() . $request->getBody());
        $this->assertSame(60, $this->sent[0]['options']['timeout']);
    }

    public function test_tokens_include_the_thoughts(): void
    {
        $generator = $this->generator(
            self::reply([['text' => '{}']], ['promptTokenCount' => 100, 'candidatesTokenCount' => 20, 'thoughtsTokenCount' => 30]),
            self::reply([['text' => '{}']])
        );
        $this->assertNull($generator->lastUsage());

        $generator->generate($this->conditions(), []);
        $this->assertSame(['input' => 100, 'output' => 50], $generator->lastUsage());

        $generator->generate($this->conditions(), []);
        $this->assertNull($generator->lastUsage());
    }

    public function test_F2_2_asks_for_words_with_nothing_but_the_name(): void
    {
        $generator = $this->generator(self::reply([['text' => '{"words":["パン"]}']], ['promptTokenCount' => 1]));

        $this->assertSame('{"words":["パン"]}', $generator->suggestWords('小麦'));
        $this->assertSame(['input' => 1, 'output' => 0], $generator->lastUsage());
        $this->assertStringContainsString('小麦', $this->body());
        $this->assertStringContainsString('"words"', $this->body());
        $this->assertStringNotContainsString('アレルギー', $this->body());
    }

    /**
     * @return array<string, array{Response}> 案が入っていない返事
     */
    public static function emptyReplies(): array
    {
        return [
            '依頼が止められた' => [new Response(200, [], '{"promptFeedback":{"blockReason":"SAFETY"}}')],
            '途中で止められた' => [self::reply([['text' => '{"recipes":[]}']], [], 'SAFETY')],
            '長すぎて切れた'   => [self::reply([['text' => '{"recipes":[]}']], [], 'MAX_TOKENS')],
            '本文がない'       => [new Response(200, [], '{"candidates":[{"finishReason":"STOP"}]}')],
            'JSONでない'       => [new Response(200, [], '<html>')],
        ];
    }

    #[DataProvider('emptyReplies')]
    public function test_a_reply_without_recipes_becomes_empty(Response $reply): void
    {
        $this->assertSame('', $this->generator($reply)->generate($this->conditions(), []));
    }

    /**
     * @return array<string, array{mixed, string}> 失敗した返事と、期待する種類
     */
    public static function failures(): array
    {
        $request = new Request('POST', 'https://example.test');
        return [
            '時間切れ'         => [new ConnectException('x', $request, null, ['errno' => 28]), 'TIMEOUT'],
            '受信中の時間切れ' => [new RequestException('x', $request, null, null, ['errno' => 28]), 'TIMEOUT'],
            '相手側の時間切れ' => [new Response(504), 'TIMEOUT'],
            'つながらない'     => [new ConnectException('x', $request, null, ['errno' => 7]), 'NETWORK'],
            '相手側の故障'     => [new Response(500), 'NETWORK'],
            '混雑'             => [new Response(503), 'NETWORK'],
            '回数の使いすぎ'   => [new Response(429), 'BUSY'],
            'キーの間違い'     => [new Response(400), 'REFUSED'],
            'キーが無効'       => [new Response(403), 'REFUSED'],
            '別の場所へ誘導'   => [new Response(302, ['Location' => 'https://example.test']), 'REFUSED'],
        ];
    }

    #[DataProvider('failures')]
    public function test_failures_are_told_apart_without_leaking_the_key(mixed $reply, string $failure): void
    {
        $log = ini_set('error_log', $file = tempnam(sys_get_temp_dir(), 'kondate'));
        try {
            $this->generator($reply)->generate($this->conditions(), []);
            $this->fail('A failure must be thrown.');
        } catch (GeneratorException $e) {
            $this->assertSame($failure, $e->failure);
            $this->assertCount(1, $this->sent);
            $this->assertStringNotContainsString(self::KEY, $e . file_get_contents($file));
        } finally {
            ini_set('error_log', (string)$log);
            unlink($file);
        }
    }
}
