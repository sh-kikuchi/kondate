<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use app\requests\LoginRequest;

class LoginRequestTest extends TestCase
{
    /**
     * @return array<string, array{array, string[]}> 入力と、落ちるはずの項目
     */
    public static function inputs(): array
    {
        return [
            'correct'               => [['login_name' => 'hanako', 'password' => 'secret'], []],
            'nothing sent'          => [[], ['login_name', 'password']],
            'blank'                 => [['login_name' => ' ', 'password' => ''], ['login_name', 'password']],
            'arrays'                => [['login_name' => ['a'], 'password' => ['b']], ['login_name', 'password']],
            'password is too long'  => [['login_name' => 'hanako', 'password' => str_repeat('a', 73)], ['password']],
        ];
    }

    #[DataProvider('inputs')]
    public function test_validation(array $data, array $failed): void
    {
        $request = new LoginRequest();
        $request->fill($data);

        $this->assertSame($failed, array_merge(...array_map('array_keys', $request->validate())));
    }

    public function test_login_name_ignores_case_and_spaces(): void
    {
        $request = new LoginRequest();
        $request->fill(['login_name' => ' Hanako ', 'password' => 'secret']);

        $this->assertSame('hanako', $request->normalizedLoginName());
    }
}
