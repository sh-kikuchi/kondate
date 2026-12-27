<?php

namespace app\generators;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use Psr\Http\Message\ResponseInterface;
use SensitiveParameter;

/**
 * 本物のAI（Gemini）に案を考えさせる。AIごとの違いは、このクラスに閉じ込める。
 */
class ApiRecipeGenerator implements RecipeGenerator {
    /** @var string 依頼を送る先。%s はモデルの名前 */
    private const URL = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    /** @var int 返事を待つ秒数 */
    private const TIMEOUT = 60;

    /** @var int 時間切れを表すcurlの番号 */
    private const CURL_TIMEOUT = 28;

    /** @var array 避ける言葉の案の、答えの形 */
    private const WORDS_SCHEMA = [
        'type' => 'object',
        'properties' => ['words' => ['type' => 'array', 'items' => ['type' => 'string']]],
        'required' => ['words'],
    ];

    /** @var array レシピの案の、答えの形。細かい決まりは、受け取ったあとに検査で確かめる */
    private const SCHEMA = [
        'type' => 'object',
        'properties' => ['recipes' => ['type' => 'array', 'items' => [
            'type' => 'object',
            'properties' => [
                'title' => ['type' => 'string'],
                'minutes' => ['type' => 'integer'],
                'ingredients' => ['type' => 'array', 'items' => [
                    'type' => 'object',
                    'properties' => [
                        'name' => ['type' => 'string'],
                        'quantity' => ['type' => ['number', 'null']],
                        'unit' => ['type' => ['string', 'null']],
                    ],
                    'required' => ['name', 'quantity', 'unit'],
                ]],
                'steps' => ['type' => 'array', 'items' => ['type' => 'string']],
            ],
            'required' => ['title', 'minutes', 'ingredients', 'steps'],
        ]]],
        'required' => ['recipes'],
    ];

    /** @var array{input: int, output: int}|null 最後の答えの使用量 */
    private ?array $usage = null;

    /**
     * @param ClientInterface $client 通信する役
     * @param string $key APIキー。エラーの記録に出ないようにしている
     * @param string $model モデルの名前
     */
    public function __construct(
        private ClientInterface $client,
        #[SensitiveParameter] private string $key,
        private string $model
    ) {
    }

    /**
     * どのAIかを返す。
     *
     * @return string 名前
     */
    public function provider(): string {
        return 'gemini';
    }

    /**
     * AIに案を考えさせる。
     *
     * @param RecipeConditions $conditions 条件
     * @param string[] $rejections 前回の案が落ちた理由
     * @return string 答えの文字。途中で止められたときは空
     * @throws GeneratorException 答えを受け取れなかったとき
     */
    public function generate(RecipeConditions $conditions, array $rejections): string {
        return $this->ask(RecipePrompt::text($conditions, $rejections), self::SCHEMA);
    }

    /**
     * AIに避ける言葉の案を出させる。
     *
     * @param string $name 避けたい食材の名前
     * @return string 答えの文字。途中で止められたときは空
     * @throws GeneratorException 答えを受け取れなかったとき
     */
    public function suggestWords(string $name): string {
        return $this->ask(RecipePrompt::wordsText($name), self::WORDS_SCHEMA);
    }

    /**
     * 依頼を送り、答えの文字と使用量を取り出す。
     *
     * @param string $text 依頼文
     * @param array $schema 答えの形
     * @return string 答えの文字。途中で止められたときは空
     * @throws GeneratorException 答えを受け取れなかったとき
     */
    private function ask(string $text, array $schema): string {
        $this->usage = null;
        $data = json_decode((string)$this->send($text, $schema)->getBody(), true);

        $usage = $data['usageMetadata'] ?? [];
        if (isset($usage['promptTokenCount'])) {
            // 考えるのに使った分も、答えと同じ料金がかかる
            $output = ($usage['candidatesTokenCount'] ?? 0) + ($usage['thoughtsTokenCount'] ?? 0);
            $this->usage = ['input' => $usage['promptTokenCount'], 'output' => $output];
        }

        $candidate = $data['candidates'][0] ?? [];
        if (($candidate['finishReason'] ?? '') !== 'STOP') {
            return '';
        }
        $parts = array_filter($candidate['content']['parts'] ?? [], fn (array $part) => !($part['thought'] ?? false));

        return implode('', array_column($parts, 'text'));
    }

    /**
     * 最後の答えの使用量を返す。
     *
     * @return array{input: int, output: int}|null 分からなければnull
     */
    public function lastUsage(): ?array {
        return $this->usage;
    }

    /**
     * 依頼を送る。失敗したら、理由の種類に分ける。
     *
     * @param string $text 依頼文
     * @param array $schema 答えの形
     * @return ResponseInterface 成功した返事
     * @throws GeneratorException 答えを受け取れなかったとき
     */
    private function send(string $text, array $schema): ResponseInterface {
        try {
            $response = $this->client->request('POST', sprintf(self::URL, rawurlencode($this->model)), [
                // キーはURLに付けない。通信の記録に残りやすいため
                'headers' => ['x-goog-api-key' => $this->key],
                'json' => [
                    'contents' => [['role' => 'user', 'parts' => [['text' => $text]]]],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'responseJsonSchema' => $schema,
                        'thinkingConfig' => ['thinkingLevel' => 'LOW'],
                    ],
                ],
                'timeout' => self::TIMEOUT,
                'connect_timeout' => 10,
                'http_errors' => false,
                'allow_redirects' => false,
            ]);
        } catch (GuzzleException $e) {
            $context = $e instanceof ConnectException || $e instanceof RequestException ? $e->getHandlerContext() : [];
            throw ($context['errno'] ?? null) === self::CURL_TIMEOUT ? GeneratorException::timeout() : GeneratorException::network();
        }

        $status = $response->getStatusCode();
        if ($status === 200) {
            return $response;
        }

        // 相手の文章には何が入るか分からないので、番号だけを残す
        error_log("AI API returned HTTP {$status}.");
        throw match (true) {
            $status === 504 => GeneratorException::timeout(),
            $status === 429 => GeneratorException::busy(),
            $status >= 500 => GeneratorException::network(),
            default => GeneratorException::refused(),
        };
    }
}
