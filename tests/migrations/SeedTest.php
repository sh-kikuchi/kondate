<?php

use app\tests\DatabaseTestCase;

class SeedTest extends DatabaseTestCase
{
    private const STAPLES = ['塩', '砂糖', '醤油', '味噌', '酒', 'みりん', '酢', 'サラダ油', 'こしょう'];

    public function test_seeding_twice_does_not_duplicate_staples(): void
    {
        // Seed.php prints database errors instead of throwing them
        $this->assertSame('', self::seed());
        $this->assertSame('', self::seed());

        $names = self::$pdo->query('SELECT name FROM ingredients WHERE is_staple = 1')->fetchAll(PDO::FETCH_COLUMN);
        $this->assertEqualsCanonicalizing(self::STAPLES, $names);
        $this->assertSame(9, $this->countRows('ingredients'));
    }

    public function test_seeding_again_keeps_my_changes(): void
    {
        self::seed();
        self::$pdo->exec("UPDATE ingredients SET is_staple = 0, reference_price = 198 WHERE name = '味噌'");

        self::seed();

        $row = self::$pdo->query("SELECT is_staple, reference_price FROM ingredients WHERE name = '味噌'")->fetch();
        $this->assertEquals(['is_staple' => 0, 'reference_price' => 198], $row);
    }
}
