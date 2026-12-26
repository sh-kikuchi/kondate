<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use app\requests\QuickDishRequest;

class QuickDishRequestTest extends TestCase
{
    /**
     * @return array<string, array{array, string[]}> 入力と、落ちるはずの項目
     */
    public static function inputs(): array
    {
        $names = fn (mixed $names) => ['on_hand_ingredients' => $names, 'difficulty' => 'simple'];

        return [
            '正しい'               => [$names(['豚こま', '玉ねぎ']), []],
            '何も送らない'         => [[], ['on_hand_ingredients', 'difficulty']],
            '0件'                  => [$names([]), ['on_hand_ingredients']],
            '20件'                 => [$names(array_fill(0, 20, '卵')), []],
            '21件'                 => [$names(array_fill(0, 21, '卵')), ['on_hand_ingredients']],
            '100文字'              => [$names([str_repeat('あ', 100)]), []],
            '101文字'              => [$names([str_repeat('あ', 101)]), ['on_hand_ingredients']],
            '空白だけ'             => [$names(['卵', '　']), ['on_hand_ingredients']],
            '文字でない'           => [$names([['卵']]), ['on_hand_ingredients']],
            '一覧でない'           => [$names('卵'), ['on_hand_ingredients']],
            '知らない難易度'       => [['on_hand_ingredients' => ['卵'], 'difficulty' => 'hard'], ['difficulty']],
        ];
    }

    #[DataProvider('inputs')]
    public function test_validation(array $data, array $failed): void
    {
        $request = new QuickDishRequest();
        $request->fill($data);

        $this->assertSame($failed, array_merge(...array_map('array_keys', $request->validate())));
    }

    public function test_names_are_trimmed_and_unique(): void
    {
        $request = new QuickDishRequest();
        $request->fill(['on_hand_ingredients' => [' 卵', '豚こま', '卵　']]);

        $this->assertSame(['卵', '豚こま'], $request->trimmedNames());
    }
}
