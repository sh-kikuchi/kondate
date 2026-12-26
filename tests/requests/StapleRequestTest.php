<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use app\requests\StapleRequest;

class StapleRequestTest extends TestCase
{
    /**
     * @return array<string, array{array, string[]}> 入力と、落ちるはずの項目
     */
    public static function inputs(): array
    {
        return [
            '追加'         => [['name' => ' 塩 ', 'is_staple' => true], []],
            '外す'         => [['name' => '塩', 'is_staple' => false], []],
            '送らない'     => [[], ['name', 'is_staple']],
            '空白だけ'     => [['name' => '　', 'is_staple' => true], ['name']],
            '長い'         => [['name' => str_repeat('あ', 101), 'is_staple' => true], ['name']],
            '真偽でない'   => [['name' => '塩', 'is_staple' => 'false'], ['is_staple']],
        ];
    }

    #[DataProvider('inputs')]
    public function test_validation(array $data, array $failed): void
    {
        $request = new StapleRequest();
        $request->fill($data);

        $this->assertSame($failed, array_merge(...array_map('array_keys', $request->validate())));
    }
}
