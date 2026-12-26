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

    /**
     * 間違ったパスワードで、続けてログインする。
     *
     * @param int $times 回数
     * @return void
     */
    private function failLogin(int $times): void
    {
        for ($i = 0; $i < $times; $i++) {
            $this->assertNull($this->service->authenticate('hanako', 'wrong-password'));
        }
    }

    public function test_F9_4_four_failures_do_not_lock(): void
    {
        $this->failLogin(4);

        $this->assertNotNull($this->service->authenticate('hanako', 'correct-password'));
    }

    public function test_F9_4_five_failures_lock_even_the_correct_password(): void
    {
        $this->failLogin(5);

        $this->assertNull($this->service->authenticate('hanako', 'correct-password'));

        $minutes = self::$pdo->query('SELECT TIMESTAMPDIFF(SECOND, NOW(), locked_until) / 60 FROM users')->fetchColumn();
        $this->assertEqualsWithDelta(15, (float)$minutes, 0.2);
    }

    public function test_F9_4_trying_while_locked_does_not_extend_the_lock(): void
    {
        self::$pdo->exec('UPDATE users SET failed_count = 5, locked_until = NOW() + INTERVAL 1 MINUTE');
        $before = self::$pdo->query('SELECT locked_until FROM users')->fetchColumn();

        $this->failLogin(1);

        $this->assertSame($before, self::$pdo->query('SELECT locked_until FROM users')->fetchColumn());
    }

    public function test_F9_4_after_the_lock_ends_counting_starts_again(): void
    {
        $this->failLogin(5);
        self::$pdo->exec('UPDATE users SET locked_until = NOW() - INTERVAL 1 SECOND');

        $this->failLogin(4);

        $this->assertNotNull($this->service->authenticate('hanako', 'correct-password'));
    }

    public function test_F9_4_success_resets_the_count(): void
    {
        $this->failLogin(4);
        $this->service->authenticate('hanako', 'correct-password');
        $this->failLogin(4);

        $this->assertNotNull($this->service->authenticate('hanako', 'correct-password'));
    }

    public function test_F9_4_failures_do_not_lock_other_users(): void
    {
        $this->insert('users', [
            'login_name' => 'taro',
            'display_name' => 'たろう',
            'password_hash' => password_hash('taro-password', PASSWORD_BCRYPT, ['cost' => 4]),
        ]);
        $this->failLogin(5);

        $this->assertNotNull($this->service->authenticate('taro', 'taro-password'));
    }

    public function test_F9_6_change_my_password(): void
    {
        $other = $this->insertUser('taro');

        $this->assertTrue($this->service->changePassword($this->id, 'correct-password', 'new-password'));

        $this->assertNull($this->service->authenticate('hanako', 'correct-password'));
        $this->assertNotNull($this->service->authenticate('hanako', 'new-password'));
        $this->assertSame('x', self::$pdo->query("SELECT password_hash FROM users WHERE id = {$other}")->fetchColumn());
    }

    public function test_F9_6_wrong_current_password_changes_nothing(): void
    {
        $this->assertFalse($this->service->changePassword($this->id, 'wrong-password', 'new-password'));
        $this->assertFalse($this->service->changePassword($this->id + 1000, 'correct-password', 'new-password'));

        $this->assertNotNull($this->service->authenticate('hanako', 'correct-password'));
    }

    public function test_F9_6_guessing_the_current_password_is_also_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->service->changePassword($this->id, 'wrong-password', 'new-password');
        }

        $this->assertFalse($this->service->changePassword($this->id, 'correct-password', 'new-password'));
    }

    public function test_login_name_cannot_be_used_twice(): void
    {
        $this->expectExceptionMessage('Duplicate entry');
        $this->insert('users', ['login_name' => 'hanako', 'display_name' => '別の人', 'password_hash' => 'x']);
    }
}
