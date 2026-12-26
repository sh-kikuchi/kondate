<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use app\requests\PasswordRequest;

class PasswordRequestTest extends TestCase
{
    /**
     * @return array<string, array{array, string[]}> 入力と、落ちるはずの項目
     */
    public static function inputs(): array
    {
        $with = fn (mixed $new) => ['current_password' => 'old', 'new_password' => $new];

        return [
            'nothing sent'      => [[], ['current_password', 'new_password']],
            'arrays'            => [['current_password' => ['a'], 'new_password' => ['b']], ['current_password', 'new_password']],
            '7 characters'      => [$with(str_repeat('a', 7)), ['new_password']],
            '8 characters'      => [$with(str_repeat('a', 8)), []],
            '72 bytes'          => [$with(str_repeat('a', 72)), []],
            '73 bytes'          => [$with(str_repeat('a', 73)), ['new_password']],
            'cannot be hashed'  => [$with("aaaaaaaa\0"), ['new_password']],
        ];
    }

    #[DataProvider('inputs')]
    public function test_F9_6_validation(array $data, array $failed): void
    {
        $request = new PasswordRequest();
        $request->fill($data);

        $this->assertSame($failed, array_merge(...array_map('array_keys', $request->validate())));
    }
}
