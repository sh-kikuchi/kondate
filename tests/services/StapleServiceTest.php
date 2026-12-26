<?php

use app\repositories\AvoidedIngredientRepository;
use app\repositories\AvoidedWordRepository;
use app\repositories\IngredientRepository;
use app\services\AvoidedIngredientService;
use app\services\StapleService;
use app\tests\DatabaseTestCase;

class StapleServiceTest extends DatabaseTestCase
{
    private int $userId;
    private int $otherId;
    private AvoidedIngredientService $avoided;
    private StapleService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userId = $this->insertUser('hanako');
        $this->otherId = $this->insertUser('taro');
        $this->avoided = new AvoidedIngredientService(new AvoidedIngredientRepository(), new AvoidedWordRepository());
        $this->service = new StapleService(new IngredientRepository(), $this->avoided);
    }

    public function test_add_and_remove_staples(): void
    {
        $this->assertSame(['塩'], $this->service->save($this->userId, '塩', true));
        $this->assertSame(['塩', '醤油'], $this->service->save($this->userId, '醤油', true));
        $this->assertSame(['塩', '醤油'], $this->service->save($this->userId, '塩', true));
        $this->assertSame(['醤油'], $this->service->save($this->userId, '塩', false));
        $this->assertSame(['塩', '醤油'], $this->service->save($this->userId, '塩', true));
        $this->assertSame(2, $this->countRows('ingredients'));
    }

    public function test_removing_keeps_the_price_and_seeding_does_not_bring_it_back(): void
    {
        $this->insert('ingredients', ['user_id' => $this->userId, 'name' => '塩', 'is_staple' => 1, 'reference_price' => 98]);
        $this->service->save($this->userId, '塩', false);

        self::seed();

        $this->assertSame([], $this->service->list($this->userId));
        $this->assertEquals(98, self::$pdo->query("SELECT reference_price FROM ingredients WHERE user_id = {$this->userId}")->fetchColumn());
    }

    public function test_F9_3_staples_of_others_are_not_seen_or_changed(): void
    {
        $this->service->save($this->otherId, '味噌', true);

        $this->assertSame([], $this->service->list($this->userId));
        $this->assertNull($this->service->save($this->userId, '味噌', false));
        $this->assertSame(['味噌'], $this->service->list($this->otherId));
    }

    /**
     * 未回答の質問を、食材名と避けたい食材のIDの組にする。
     *
     * @return array<int, array{string, int}> 組
     */
    private function questions(): array
    {
        return array_map(
            fn (array $question) => [$question['ingredient'], $question['avoided_ingredient_id']],
            $this->service->questions($this->userId)
        );
    }

    public function test_F2_10_unanswered_staples_are_asked_for_each_allergy(): void
    {
        foreach (['塩', '醤油', '水'] as $name) {
            $this->service->save($this->userId, $name, true);
        }
        $this->assertSame([], $this->questions());

        $wheat = $this->avoided->add($this->userId, '小麦', 'allergy')['id'];
        $soy = $this->avoided->add($this->userId, '大豆', 'allergy')['id'];
        $this->avoided->add($this->userId, 'トマト', 'dislike');
        $this->avoided->add($this->otherId, '卵', 'allergy');
        $this->assertSame([['塩', $wheat], ['醤油', $wheat], ['塩', $soy], ['醤油', $soy]], $this->questions());

        // 小麦で避けると答えた醤油も、大豆については聞く
        $this->avoided->saveWords($this->userId, $wheat, [
            ['word' => '塩', 'verdict' => 'ok'],
            ['word' => '醤油', 'verdict' => 'ng'],
        ]);
        $this->assertSame([['塩', $soy], ['醤油', $soy]], $this->questions());
    }
}
