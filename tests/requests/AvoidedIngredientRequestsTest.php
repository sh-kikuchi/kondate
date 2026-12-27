<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ghostphp\aura\https\Request;
use app\requests\AvoidedIngredientRequest;
use app\requests\AvoidedWordRequest;
use app\requests\IdRequest;

class AvoidedIngredientRequestsTest extends TestCase
{
    /**
     * 検証に落ちた項目の名前を返す。
     *
     * @param Request $request 空のリクエスト
     * @param array<string, mixed> $data 入力
     * @return string[] 項目名
     */
    private function failedFields(Request $request, array $data): array
    {
        $request->fill($data);

        return array_merge(...array_map('array_keys', $request->validate()));
    }

    /**
     * @return array<string, array{array, string[]}> 入力と、落ちるはずの項目
     */
    public static function avoidedIngredients(): array
    {
        return [
            'allergy'          => [['name' => '小麦', 'kind' => 'allergy'], []],
            'dislike'          => [['name' => 'トマト', 'kind' => 'dislike'], []],
            '100 characters'   => [['name' => str_repeat('卵', 100), 'kind' => 'allergy'], []],
            '101 characters'   => [['name' => str_repeat('卵', 101), 'kind' => 'allergy'], ['name']],
            'nothing sent'     => [[], ['name', 'kind']],
            'blank name'       => [['name' => ' 　', 'kind' => 'allergy'], ['name']],
            'name is an array' => [['name' => ['卵'], 'kind' => 'allergy'], ['name']],
            'name is a number' => [['name' => 1, 'kind' => 'allergy'], ['name']],
            'unknown kind'     => [['name' => '卵', 'kind' => 'other'], ['kind']],
        ];
    }

    #[DataProvider('avoidedIngredients')]
    public function test_avoided_ingredient(array $data, array $failed): void
    {
        $this->assertSame($failed, $this->failedFields(new AvoidedIngredientRequest(), $data));
    }

    /**
     * @return array<string, array{array, string[]}> 入力と、落ちるはずの項目
     */
    public static function avoidedWords(): array
    {
        $ok = ['word' => '豚こま', 'verdict' => 'ok'];

        return [
            'one word'             => [['avoided_ingredient_id' => 1, 'words' => [$ok]], []],
            'nothing sent'         => [[], ['avoided_ingredient_id', 'words']],
            'no words'             => [['avoided_ingredient_id' => 1, 'words' => []], ['words']],
            'words is a string'    => [['avoided_ingredient_id' => 1, 'words' => '醤油'], ['words']],
            'word is a string'     => [['avoided_ingredient_id' => 1, 'words' => ['醤油']], ['words']],
            // 空の言葉は、すべての食材に当たってしまう
            'one of them is blank' => [['avoided_ingredient_id' => 1, 'words' => [$ok, ['word' => '　', 'verdict' => 'ng']]], ['words']],
            'no verdict'           => [['avoided_ingredient_id' => 1, 'words' => [['word' => '醤油']]], ['words']],
            'unknown verdict'      => [['avoided_ingredient_id' => 1, 'words' => [['word' => '醤油', 'verdict' => 'maybe']]], ['words']],
            'invalid id'           => [['avoided_ingredient_id' => 'a', 'words' => [$ok]], ['avoided_ingredient_id']],
        ];
    }

    #[DataProvider('avoidedWords')]
    public function test_avoided_words(array $data, array $failed): void
    {
        $this->assertSame($failed, $this->failedFields(new AvoidedWordRequest(), $data));
    }

    public function test_spaces_around_words_are_removed(): void
    {
        $ingredient = new AvoidedIngredientRequest();
        $ingredient->fill(['name' => '　卵 ', 'kind' => 'allergy']);
        $words = new AvoidedWordRequest();
        $words->fill(['avoided_ingredient_id' => 1, 'words' => [['word' => ' 豚こま　', 'verdict' => 'ok']]]);

        $this->assertSame('卵', $ingredient->trimmedName());
        $this->assertSame([['word' => '豚こま', 'verdict' => 'ok']], $words->trimmedWords());
    }

    public function test_id(): void
    {
        $this->assertSame([], $this->failedFields(new IdRequest(), ['id' => 1]));
        foreach ([[], ['id' => 0], ['id' => -1], ['id' => 'a'], ['id' => [1]], ['id' => true]] as $data) {
            $this->assertSame(['id'], $this->failedFields(new IdRequest(), $data));
        }
    }
}
