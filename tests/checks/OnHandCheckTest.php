<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use app\checks\OnHandCheck;

class OnHandCheckTest extends TestCase
{
    /**
     * @return array<string, array{string[], string[]}> 料理の食材と、足りない食材
     */
    public static function recipes(): array
    {
        return [
            '手元と常備品だけ'       => [['豚こま', '玉ねぎ', '醤油'], []],
            '水とお湯はいつもある'   => [['豚こま', '水', 'お湯'], []],
            '前後の空白は見ない'     => [[' 豚こま　'], []],
            '手元にない'             => [['豚こま', 'にんじん'], ['にんじん']],
            '足りないものをすべて'   => [['にんじん', '豚こま', '牛乳'], ['にんじん', '牛乳']],
            '書き方が違う'           => [['豚肉'], ['豚肉']],
            '一部だけ同じ'           => [['玉ねぎドレッシング'], ['玉ねぎドレッシング']],
        ];
    }

    #[DataProvider('recipes')]
    public function test_F1_2_only_ingredients_at_home(array $names, array $missing): void
    {
        $check = new OnHandCheck(['豚こま', '玉ねぎ '], ['醤油']);

        $result = $check->check(['ingredients' => array_map(fn ($name) => ['name' => $name], $names)]);

        $this->assertSame($missing === [] ? 'ok' : 'ng', $result->status);
        $this->assertSame($missing, array_column($result->reasons, 'ingredient'));
    }
}
