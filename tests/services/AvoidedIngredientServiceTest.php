<?php

use app\repositories\AvoidedIngredientRepository;
use app\repositories\AvoidedWordRepository;
use app\services\AvoidedIngredientService;
use app\tests\DatabaseTestCase;

class AvoidedIngredientServiceTest extends DatabaseTestCase
{
    private AvoidedIngredientService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AvoidedIngredientService(
            new AvoidedIngredientRepository(),
            new AvoidedWordRepository()
        );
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
        $wheat = $this->service->add('小麦', 'allergy');
        $tomato = $this->service->add('トマト', 'dislike');

        $this->assertSame(
            [['小麦', 'allergy'], ['トマト', 'dislike']],
            array_map(fn ($row) => [$row['name'], $row['kind']], $this->service->list())
        );

        $this->assertTrue($this->service->remove($wheat['id']));
        $this->assertSame([$tomato], $this->service->list());
    }

    public function test_name_becomes_an_ng_word(): void
    {
        $egg = $this->service->add('卵', 'allergy');

        $this->assertSame(['卵' => 'ng'], $this->verdicts($egg));
    }

    public function test_same_name_is_refused_even_with_another_kind(): void
    {
        $this->service->add('卵', 'allergy');

        $this->assertNull($this->service->add('卵', 'dislike'));
        $this->assertCount(1, $this->service->list());
    }

    public function test_F2_5_answers_are_saved(): void
    {
        $id = $this->service->add('小麦', 'allergy')['id'];

        $this->service->saveWords($id, [
            ['word' => '豚こま', 'verdict' => 'ok'],
            ['word' => '醤油', 'verdict' => 'ng'],
        ]);

        $this->assertSame(
            ['小麦' => 'ng', '豚こま' => 'ok', '醤油' => 'ng'],
            $this->verdicts($this->service->list()[0])
        );
    }

    public function test_same_word_is_overwritten_not_duplicated(): void
    {
        $id = $this->service->add('小麦', 'allergy')['id'];

        $this->service->saveWords($id, [['word' => '醤油', 'verdict' => 'ok']]);
        $saved = $this->service->saveWords($id, [['word' => '醤油', 'verdict' => 'ng']]);

        $this->assertSame(['小麦' => 'ng', '醤油' => 'ng'], $this->verdicts($saved));
        $this->assertSame(2, $this->countRows('avoided_words'));
    }

    public function test_answers_belong_to_one_avoided_ingredient(): void
    {
        $wheat = $this->service->add('小麦', 'allergy')['id'];
        $this->service->add('卵', 'allergy');

        $this->service->saveWords($wheat, [['word' => '豚こま', 'verdict' => 'ok']]);

        $this->assertSame(['卵' => 'ng'], $this->verdicts($this->service->list()[1]));
    }

    public function test_nothing_is_saved_when_one_word_fails(): void
    {
        // テスト側のトランザクションを抜け、Serviceに実際の取り消しをさせる
        self::$pdo->rollBack();
        $id = $this->service->add('小麦', 'allergy')['id'];

        try {
            $this->service->saveWords($id, [
                ['word' => '豚こま', 'verdict' => 'ok'],
                ['word' => '醤油', 'verdict' => 'broken'],
            ]);
            $this->fail('An invalid verdict must not be saved.');
        } catch (PDOException) {
            $this->assertSame(['小麦' => 'ng'], $this->verdicts($this->service->list()[0]));
        } finally {
            $this->service->remove($id);
        }
    }

    public function test_remove_word(): void
    {
        $word = $this->service->add('卵', 'allergy')['words'][0];

        $this->assertTrue($this->service->removeWord($word['id']));
        $this->assertSame([], $this->service->list()[0]['words']);
    }

    public function test_missing_ids_are_reported(): void
    {
        $this->assertFalse($this->service->remove(999));
        $this->assertFalse($this->service->removeWord(999));
        $this->assertNull($this->service->saveWords(999, [['word' => '醤油', 'verdict' => 'ng']]));
    }
}
