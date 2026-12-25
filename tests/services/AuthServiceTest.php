<?php

use app\repositories\UserRepository;
use app\services\AuthService;
use app\tests\DatabaseTestCase;

class AuthServiceTest extends DatabaseTestCase
{
    private AuthService $service;
    private int $id;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AuthService(new UserRepository());
        $this->id = $this->insert('users', [
            'login_name' => 'hanako',
            'display_name' => 'はなこ',
            // テストを速くするため、ハッシュの計算を軽くする
            'password_hash' => password_hash('correct-password', PASSWORD_BCRYPT, ['cost' => 4]),
        ]);
    }

    public function test_F9_2_correct_password_returns_the_user_without_the_hash(): void
    {
        $this->assertSame(
            ['id' => $this->id, 'display_name' => 'はなこ'],
            $this->service->authenticate('hanako', 'correct-password')
        );
    }

    public function test_F9_4_wrong_password_and_unknown_name_are_the_same(): void
    {
        $this->assertNull($this->service->authenticate('hanako', 'wrong-password'));
        $this->assertNull($this->service->authenticate('nobody', 'correct-password'));
    }

    public function test_login_name_cannot_be_used_twice(): void
    {
        $this->expectExceptionMessage('Duplicate entry');
        $this->insert('users', ['login_name' => 'hanako', 'display_name' => '別の人', 'password_hash' => 'x']);
    }
}
