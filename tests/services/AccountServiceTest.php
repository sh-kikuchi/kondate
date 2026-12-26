<?php

use PHPUnit\Framework\Attributes\DataProvider;
use app\repositories\IngredientRepository;
use app\repositories\UserRepository;
use app\services\AccountService;
use app\services\AuthService;
use app\tests\DatabaseTestCase;

class AccountServiceTest extends DatabaseTestCase
{
    private const STAPLES = ['塩', '砂糖', '醤油', '味噌', '酒', 'みりん', '酢', 'サラダ油', 'こしょう'];

    private AccountService $service;
    private AuthService $auth;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AccountService(new UserRepository(), new IngredientRepository());
        $this->auth = new AuthService(new UserRepository());
    }

    public function test_F9_5_new_account_can_log_in_and_has_nine_staples(): void
    {
        $password = $this->service->create('Hanako', 'はなこ');

        $user = $this->auth->authenticate('hanako', $password);
        $this->assertSame('はなこ', $user['display_name']);

        $names = self::$pdo->query("SELECT name FROM ingredients WHERE is_staple = 1 AND user_id = {$user['id']}")
            ->fetchAll(PDO::FETCH_COLUMN);
        $this->assertEqualsCanonicalizing(self::STAPLES, $names);
    }

    public function test_seeding_after_creating_an_account_adds_nothing(): void
    {
        $this->service->create('hanako', 'はなこ');

        $this->assertSame('', self::seed());

        $this->assertSame(9, $this->countRows('ingredients'));
    }

    public function test_password_is_random_and_only_its_hash_is_saved(): void
    {
        $first = $this->service->create('hanako', 'はなこ');
        $second = $this->service->create('taro', 'たろう');

        $this->assertNotSame($first, $second);
        $this->assertGreaterThanOrEqual(12, strlen($first));
        $hash = (new UserRepository())->findByLoginName('hanako')['password_hash'];
        $this->assertStringNotContainsString($first, $hash);
    }

    public function test_same_login_name_is_refused_even_in_another_case(): void
    {
        $this->service->create('hanako', 'はなこ');

        $this->assertNull($this->service->create('HANAKO', '別の人'));
        $this->assertSame(1, $this->countRows('users'));
        $this->assertSame(9, $this->countRows('ingredients'));
    }

    /**
     * @return array<string, array{string, string}> 使えないログイン名と表示名の組
     */
    public static function invalidNames(): array
    {
        return [
            'empty login name'    => ['', 'はなこ'],
            'symbol'              => ['hana-ko', 'はなこ'],
            'Japanese login name' => ['はなこ', 'はなこ'],
            'trailing newline'    => ["hanako\n", 'はなこ'],
            'long login name'     => [str_repeat('a', 31), 'はなこ'],
            'blank display name'  => ['hanako', '　'],
            'long display name'   => ['hanako', str_repeat('あ', 51)],
            'broken display name' => ['hanako', "\x82\xCD"],
        ];
    }

    #[DataProvider('invalidNames')]
    public function test_invalid_names_are_refused(string $loginName, string $displayName): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->create($loginName, $displayName);
    }

    public function test_reset_replaces_the_password_and_unlocks(): void
    {
        $old = $this->service->create('hanako', 'はなこ');
        self::$pdo->exec('UPDATE users SET failed_count = 5, locked_until = NOW() + INTERVAL 15 MINUTE');

        $new = $this->service->resetPassword('Hanako');

        $this->assertNotNull($this->auth->authenticate('hanako', $new));
        $this->assertNull($this->auth->authenticate('hanako', $old));
    }

    public function test_reset_of_an_unknown_name_returns_null(): void
    {
        $this->assertNull($this->service->resetPassword('nobody'));
    }
}
