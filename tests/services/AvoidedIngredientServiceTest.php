<?php

use app\repositories\AvoidedIngredientRepository;
use app\repositories\AvoidedWordRepository;
use app\services\AvoidedIngredientService;
use app\tests\DatabaseTestCase;

class AvoidedIngredientServiceTest extends DatabaseTestCase
{
    private AvoidedIngredientService $service;
    private int $userId;
    private int $otherId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AvoidedIngredientService(
            new AvoidedIngredientRepository(),
            new AvoidedWordRepository()
        );
        $this->userId = $this->insertUser('hanako');
        $this->otherId = $this->insertUser('taro');
    }

    /**
     * 言葉と答えの対応を取り出す。
     *
     * @param array $avoidedIngredient 避けたい食材
     * @return array<string, string> 言葉 => 答え
     */
    private function verdicts(array $avoidedIngredient): array
    {
        return array_column($avoidedIngredient['words'], 'verdict', 'word');
    }

    public function test_F2_1_add_list_and_remove(): void
    {
        $wheat = $this->service->add($this->userId, '小麦', 'allergy');
        $tomato = $this->service->add($this->userId, 'トマト', 'dislike');

        $this->assertSame(
            [['小麦', 'allergy'], ['トマト', 'dislike']],
            array_map(fn ($row) => [$row['name'], $row['kind']], $this->service->list($this->userId))
        );

        $this->assertTrue($this->service->remove($this->userId, $wheat['id']));
        $this->assertSame([$tomato], $this->service->list($this->userId));
    }

    public function test_name_becomes_an_ng_word(): void
    {
        $egg = $this->service->add($this->userId, '卵', 'allergy');

        $this->assertSame(['卵' => 'ng'], $this->verdicts($egg));
    }

    public function test_same_name_is_refused_even_with_another_kind(): void
    {
        $this->service->add($this->userId, '卵', 'allergy');

        $this->assertNull($this->service->add($this->userId, '卵', 'dislike'));
        $this->assertCount(1, $this->service->list($this->userId));
    }

    public function test_F2_5_answers_are_saved(): void
    {
        $id = $this->service->add($this->userId, '小麦', 'allergy')['id'];

        $this->service->saveWords($this->userId, $id, [
            ['word' => '豚こま', 'verdict' => 'ok'],
            ['word' => '醤油', 'verdict' => 'ng'],
        ]);

        $this->assertSame(
            ['小麦' => 'ng', '豚こま' => 'ok', '醤油' => 'ng'],
            $this->verdicts($this->service->list($this->userId)[0])
        );
    }

    public function test_same_word_is_overwritten_not_duplicated(): void
    {
        $id = $this->service->add($this->userId, '小麦', 'allergy')['id'];

        $this->service->saveWords($this->userId, $id, [['word' => '醤油', 'verdict' => 'ok']]);
        $saved = $this->service->saveWords($this->userId, $id, [['word' => '醤油', 'verdict' => 'ng']]);

        $this->assertSame(['小麦' => 'ng', '醤油' => 'ng'], $this->verdicts($saved));
        $this->assertSame(2, $this->countRows('avoided_words'));
    }

    public function test_answers_belong_to_one_avoided_ingredient(): void
    {
        $wheat = $this->service->add($this->userId, '小麦', 'allergy')['id'];
        $this->service->add($this->userId, '卵', 'allergy');

        $this->service->saveWords($this->userId, $wheat, [['word' => '豚こま', 'verdict' => 'ok']]);

        $this->assertSame(['卵' => 'ng'], $this->verdicts($this->service->list($this->userId)[1]));
    }

    public function test_nothing_is_saved_when_one_word_fails(): void
    {
        // テスト側のトランザクションを抜け、Serviceに実際の取り消しをさせる
        self::$pdo->rollBack();
        $this->userId = $this->insertUser('hanako');
        $id = $this->service->add($this->userId, '小麦', 'allergy')['id'];

        try {
            $this->service->saveWords($this->userId, $id, [
                ['word' => '豚こま', 'verdict' => 'ok'],
                ['word' => '醤油', 'verdict' => 'broken'],
            ]);
            $this->fail('An invalid verdict must not be saved.');
        } catch (PDOException) {
            $this->assertSame(['小麦' => 'ng'], $this->verdicts($this->service->list($this->userId)[0]));
        } finally {
            self::$pdo->exec("DELETE FROM users WHERE id = {$this->userId}");
        }
    }

    public function test_remove_word(): void
    {
        $word = $this->service->add($this->userId, '卵', 'allergy')['words'][0];

        $this->assertTrue($this->service->removeWord($this->userId, $word['id']));
        $this->assertSame([], $this->service->list($this->userId)[0]['words']);
    }

    public function test_missing_ids_are_reported(): void
    {
        $this->assertFalse($this->service->remove($this->userId, 999));
        $this->assertFalse($this->service->removeWord($this->userId, 999));
        $this->assertNull($this->service->saveWords($this->userId, 999, [['word' => '醤油', 'verdict' => 'ng']]));
    }

    public function test_F9_3_list_shows_only_my_data(): void
    {
        $mine = $this->service->add($this->userId, '小麦', 'allergy');
        $theirs = $this->service->add($this->otherId, 'トマト', 'dislike');

        $this->assertSame([$mine], $this->service->list($this->userId));
        $this->assertSame([$theirs], $this->service->list($this->otherId));
    }

    public function test_F9_3_two_users_can_add_the_same_name(): void
    {
        $this->service->add($this->userId, '卵', 'allergy');

        $theirs = $this->service->add($this->otherId, '卵', 'dislike');

        $this->assertSame('dislike', $theirs['kind']);
        $this->assertSame(['卵' => 'ng'], $this->verdicts($theirs));
    }

    public function test_F9_3_data_of_others_is_not_found_and_does_not_change(): void
    {
        $theirs = $this->service->add($this->otherId, '卵', 'allergy');

        $this->assertFalse($this->service->remove($this->userId, $theirs['id']));
        $this->assertNull($this->service->saveWords($this->userId, $theirs['id'], [['word' => '卵', 'verdict' => 'ok']]));
        $this->assertFalse($this->service->removeWord($this->userId, $theirs['words'][0]['id']));

        $this->assertSame([$theirs], $this->service->list($this->otherId));
    }
}
