<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use app\checks\FormatCheck;

class FormatCheckTest extends TestCase
{
    private const RECIPE = [
        'title' => '豚こまの炒め物',
        'minutes' => 10,
        'ingredients' => [
            ['name' => '豚こま', 'quantity' => 200, 'unit' => 'g'],
            ['name' => '醤油', 'quantity' => 0.5, 'unit' => '大さじ'],
            ['name' => '塩', 'quantity' => null, 'unit' => '少々'],
            ['name' => 'こしょう'],
        ],
        'steps' => ['豚こまを炒める', '味を付ける'],
    ];

    public function test_correct_recipe_passes(): void
    {
        $this->assertSame('ok', (new FormatCheck())->check(self::RECIPE)->status);
    }

    /**
     * @return array<string, array{array}> 正しい案から変えるところ
     */
    public static function broken(): array
    {
        $food = fn (mixed $value) => ['ingredients' => [$value]];

        return [
            '料理名がない'         => [['title' => null]],
            '料理名が空白だけ'     => [['title' => '　']],
            '料理名が長い'         => [['title' => str_repeat('あ', 201)]],
            '料理名が配列'         => [['title' => ['a']]],
            '時間がない'           => [['minutes' => null]],
            '時間が文字'           => [['minutes' => '10分']],
            '時間が0'              => [['minutes' => 0]],
            '時間が大きすぎる'     => [['minutes' => 70000]],
            '食材がない'           => [['ingredients' => null]],
            '食材が0件'            => [['ingredients' => []]],
            '食材が一覧でない'     => [['ingredients' => ['name' => '塩']]],
            '食材が文字'           => [$food('塩')],
            '食材名がない'         => [$food(['quantity' => 1])],
            '食材名が長い'         => [$food(['name' => str_repeat('あ', 101)])],
            '量が数字でない'       => [$food(['name' => '塩', 'quantity' => '少々'])],
            '量がマイナス'         => [$food(['name' => '塩', 'quantity' => -1])],
            '量が大きすぎる'       => [$food(['name' => '塩', 'quantity' => 1000000])],
            '単位が長い'           => [$food(['name' => '塩', 'unit' => str_repeat('あ', 21)])],
            '手順がない'           => [['steps' => null]],
            '手順が0件'            => [['steps' => []]],
            '手順が多すぎる'       => [['steps' => array_fill(0, 256, '混ぜる')]],
            '手順が空白だけ'       => [['steps' => ['炒める', ' ']]],
            '手順が文字でない'     => [['steps' => [['body' => '炒める']]]],
        ];
    }

    #[DataProvider('broken')]
    public function test_broken_recipe_is_ng(array $changes): void
    {
        $result = (new FormatCheck())->check([...self::RECIPE, ...$changes]);

        $this->assertSame('ng', $result->status);
        $this->assertCount(1, $result->reasons);
        $this->assertNotSame('', $result->reasons[0]['message']);
    }

    public function test_every_problem_is_reported(): void
    {
        $this->assertCount(4, (new FormatCheck())->check([])->reasons);
    }
}
