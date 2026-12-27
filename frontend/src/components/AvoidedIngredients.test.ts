import { flushPromises, mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { failure, requests, stubFetch } from '../testing'
import AvoidedIngredients from './AvoidedIngredients.vue'

const wheat = {
  id: 1,
  name: '小麦',
  kind: 'allergy',
  words: [
    { id: 11, word: '小麦', verdict: 'ng' },
    { id: 12, word: '醤油', verdict: 'ng' },
    { id: 13, word: '豚こま', verdict: 'ok' },
  ],
}
const tomato = { id: 2, name: 'トマト', kind: 'dislike', words: [] }
const list = (...items: object[]) => Response.json({ avoided_ingredients: items })
const done = () => Response.json({ deleted: true })

const ask = (ingredient: string, id = 1) => ({
  message: `「${ingredient}」は使えますか？`,
  ingredient,
  avoided_ingredient_id: id,
})
let questions: object[] = []

async function open(...responses: Response[]) {
  const mock = stubFetch(...responses)
  // 未回答の質問は、一覧を読むたびに取りに行くので、ほかの通信とは別に答える
  vi.stubGlobal('fetch', (...args: [string, RequestInit?]) =>
    args[0] === '/api/staple_questions' ? Promise.resolve(Response.json({ questions })) : mock(...args),
  )
  const wrapper = mount(AvoidedIngredients)
  await flushPromises()
  return { wrapper, mock }
}

describe('AvoidedIngredients', () => {
  beforeEach(() => {
    questions = []
  })

  it('F2-1 種類と、避ける言葉、使える言葉を分けて出す', async () => {
    const { wrapper } = await open(list(wheat, tomato))

    const [first, second] = wrapper.findAll('article')
    expect(first!.get('h3').text()).toBe('小麦（アレルギー）')
    expect(first!.get('.ng').text()).toContain('醤油')
    expect(first!.get('.ng').text()).not.toContain('豚こま')
    expect(first!.get('.ok').text()).toContain('豚こま')
    expect(second!.get('h3').text()).toBe('トマト（好き嫌い）')
    expect(second!.text()).toContain('避ける言葉がないので、この食材は避けられません')
  })

  it('登録がなければ、そう伝える', async () => {
    expect((await open(list())).wrapper.text()).toContain('まだ登録がありません')
  })

  it('F2-1 名前と種類を選んで登録する。種類は最初は選ばれていない', async () => {
    const { wrapper, mock } = await open(list(), Response.json({ avoided_ingredient: wheat }, { status: 201 }), list(wheat))
    const button = () => wrapper.get('form.add button')
    await wrapper.get('input[name="name"]').setValue('小麦')
    expect(button().attributes('disabled')).toBeDefined()
    await wrapper.get('input[value="allergy"]').setValue()
    expect(button().attributes('disabled')).toBeUndefined()

    await wrapper.get('form.add').trigger('submit')
    await flushPromises()

    expect(requests(mock)[1]).toEqual(['POST', 'avoided_ingredients', { name: '小麦', kind: 'allergy' }])
    expect(wrapper.findAll('article')).toHaveLength(1)
    expect((wrapper.get('input[name="name"]').element as HTMLInputElement).value).toBe('')
    expect((wrapper.get('input[value="allergy"]').element as HTMLInputElement).checked).toBe(false)
  })

  it('登録に失敗したら、理由を出し、入力を残す', async () => {
    const { wrapper } = await open(list(wheat), failure(409, 'すでに登録されています。'))
    await wrapper.get('input[name="name"]').setValue('小麦')
    await wrapper.get('input[value="dislike"]').setValue()

    await wrapper.get('form.add').trigger('submit')
    await flushPromises()

    expect(wrapper.get('[role="alert"]').text()).toBe('すでに登録されています。')
    expect((wrapper.get('input[name="name"]').element as HTMLInputElement).value).toBe('小麦')
  })

  it('避ける言葉を、まとめて足せる', async () => {
    const { wrapper, mock } = await open(list(wheat), Response.json({ avoided_ingredient: {} }), list(wheat))
    await wrapper.get('input[name="word"]').setValue('パン、 うどん')

    await wrapper.get('form.word').trigger('submit')
    await flushPromises()

    expect(requests(mock).slice(1)).toEqual([
      [
        'PUT',
        'avoided_words',
        {
          avoided_ingredient_id: 1,
          words: [
            { word: 'パン', verdict: 'ng' },
            { word: 'うどん', verdict: 'ng' },
          ],
        },
      ],
      ['GET', 'avoided_ingredients', {}],
    ])
    expect((wrapper.get('input[name="word"]').element as HTMLInputElement).value).toBe('')
  })

  it('F2-2 AIの案から、選んだ言葉だけを足す', async () => {
    const { wrapper, mock } = await open(
      list(wheat),
      Response.json({ words: ['パン', 'うどん'] }),
      Response.json({ avoided_ingredient: {} }),
      list(wheat),
    )
    await wrapper.get('.suggest button').trigger('click')
    await flushPromises()

    expect(requests(mock)[1]).toEqual(['POST', 'avoided_words/suggest', { id: 1 }])
    const boxes = wrapper.findAll('.suggest input')
    expect(wrapper.get('.suggest').text()).toContain('抜けや間違い')
    expect(boxes.some((box) => (box.element as HTMLInputElement).checked)).toBe(false)
    expect(wrapper.get('.suggest form button').attributes('disabled')).toBeDefined()

    await boxes[1]!.setValue(true)
    await wrapper.get('.suggest form').trigger('submit')
    await flushPromises()

    expect(requests(mock)[2]).toEqual([
      'PUT',
      'avoided_words',
      { avoided_ingredient_id: 1, words: [{ word: 'うどん', verdict: 'ng' }] },
    ])
    expect(wrapper.find('.suggest form').exists()).toBe(false)
  })

  it('F2-2 新しい案がなければ、そう伝える', async () => {
    const { wrapper } = await open(list(wheat), Response.json({ words: [] }))
    await wrapper.get('.suggest button').trigger('click')
    await flushPromises()

    expect(wrapper.get('.suggest').text()).toContain('新しい案はありませんでした')
  })

  it('F2-2 案を出せなければ、理由も出す', async () => {
    const error = { code: 'LIMIT', message: '案を出せませんでした。', reasons: ['今日の回数を使い切りました。'] }
    const { wrapper } = await open(list(wheat), Response.json({ error }, { status: 429 }))
    await wrapper.get('.suggest button').trigger('click')
    await flushPromises()

    expect(wrapper.get('[role="alert"]').text()).toBe('案を出せませんでした。今日の回数を使い切りました。')
  })

  it('言葉を1つ消せる', async () => {
    const { wrapper, mock } = await open(list(wheat), done(), list(wheat))

    await wrapper.get('button[aria-label="豚こまを消す"]').trigger('click')
    await flushPromises()

    expect(requests(mock)[1]).toEqual(['DELETE', 'avoided_words', { id: 13 }])
  })

  it('F2-1 削除は、確かめてから行う', async () => {
    const { wrapper, mock } = await open(list(wheat), done(), list())
    expect(wrapper.find('.confirm').exists()).toBe(false)

    await wrapper.get('.delete').trigger('click')
    expect(wrapper.get('.confirm').text()).toContain('「小麦」を削除しますか')
    expect(wrapper.get('.confirm').text()).toContain('「小麦」を使う料理も出るようになります')
    await wrapper.get('.cancel').trigger('click')
    expect(wrapper.find('.confirm').exists()).toBe(false)
    expect(mock).toHaveBeenCalledTimes(1)

    await wrapper.get('.delete').trigger('click')
    await wrapper.get('.yes').trigger('click')
    await flushPromises()
    expect(requests(mock)[1]).toEqual(['DELETE', 'avoided_ingredients', { id: 1 }])
    expect(wrapper.findAll('article')).toHaveLength(0)
  })

  it('F2-10 未回答の常備品の数を出し、答えた分だけ保存できる', async () => {
    questions = [ask('塩'), ask('味噌'), ask('塩', 9)]
    const { wrapper, mock } = await open(list(wheat, tomato), Response.json({ avoided_ingredient: {} }), list(wheat))
    const [first, second] = wrapper.findAll('article')
    expect(first!.text()).toContain('常備品のうち2つが、使えるか未回答です')
    expect(second!.text()).not.toContain('未回答')
    expect(first!.find('fieldset').exists()).toBe(false)

    await first!.get('.answer').trigger('click')
    expect(first!.findAll('legend').map((legend) => legend.text())).toEqual(['「塩」は使えますか？', '「味噌」は使えますか？'])
    expect(first!.findAll('fieldset input').some((input) => (input.element as HTMLInputElement).checked)).toBe(false)
    expect(first!.get('.questions button').attributes('disabled')).toBeDefined()

    await first!.findAll('fieldset')[1]!.get('input[value="ng"]').setValue()
    questions = [ask('塩')]
    await first!.get('.questions').trigger('submit')
    await flushPromises()

    expect(requests(mock)[1]).toEqual([
      'PUT',
      'avoided_words',
      { avoided_ingredient_id: 1, words: [{ word: '味噌', verdict: 'ng' }] },
    ])
    expect(wrapper.text()).toContain('常備品のうち1つが、使えるか未回答です')
  })

  it('読み込めなければ、理由を出し、「登録がない」とは出さない', async () => {
    const { wrapper } = await open(failure(500, 'サーバーの問題です。'))

    expect(wrapper.get('[role="alert"]').text()).toBe('サーバーの問題です。')
    expect(wrapper.text()).not.toContain('まだ登録がありません')
  })
})
