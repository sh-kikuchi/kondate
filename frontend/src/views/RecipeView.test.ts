import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import RecipeView from './RecipeView.vue'

const NOTICE = 'アレルギーがあるので、使う前に必ず商品の原材料表示を確かめてください。'
const base = { id: 5, type: 'ai', title: '豚こまの炒め物', has_allergy: false }
const ok = {
  ...base,
  status: 'ok',
  difficulty: 'simple',
  minutes: 10,
  ingredients: [
    { name: '豚こま', quantity: 200, unit: 'g' },
    { name: '醤油', quantity: 0.5, unit: '大さじ' },
    { name: '塩', quantity: null, unit: '少々' },
    { name: '卵', quantity: 1, unit: null },
  ],
  steps: ['切る', '炒める'],
}
const ask = (ingredient: string, id: number, name: string) => ({
  message: `「${ingredient}」は、「${name}」のアレルギーがあっても使えますか？`,
  ingredient,
  avoided_ingredient_id: id,
})
const needsCheck = {
  ...base,
  status: 'needs_check',
  has_allergy: true,
  questions: [ask('豚こま', 3, '小麦'), ask('醤油', 3, '小麦'), ask('豚こま', 4, '卵')],
}

const recipe = (body: object) => Response.json({ recipe: body })
const failure = (status: number, message: string) => Response.json({ error: { code: 'X', message } }, { status })

/** 応答を順に返す状態で、レシピ5番を開く。 */
async function open(...responses: Response[]) {
  const mock = vi.fn()
  responses.forEach((response) => mock.mockResolvedValueOnce(response))
  vi.stubGlobal('fetch', mock)
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', component: { template: '<p />' } },
      { path: '/recipes/:id', component: RecipeView },
    ],
  })
  await router.push('/recipes/5')
  const wrapper = mount(RecipeView, { global: { plugins: [router] } })
  await flushPromises()
  return { wrapper, mock }
}
type Wrapper = Awaited<ReturnType<typeof open>>['wrapper']

const answer = (wrapper: Wrapper, index: number, verdict: string) =>
  wrapper.findAll('fieldset')[index]!.get(`input[value="${verdict}"]`).setValue()

describe('RecipeView', () => {
  it('F1-3 F3-1 食材と手順、「AI作成」を出す', async () => {
    const { wrapper, mock } = await open(recipe(ok))

    expect(mock).toHaveBeenCalledWith('/api/recipe?id=5')
    expect(wrapper.get('h2').text()).toBe('豚こまの炒め物')
    expect(wrapper.text()).toContain('AI作成')
    expect(wrapper.text()).toContain('シンプル')
    expect(wrapper.text()).toContain('10分')
    expect(wrapper.findAll('ul li').map((li) => li.text())).toEqual(['豚こま 200g', '醤油 大さじ0.5', '塩 少々', '卵 1'])
    expect(wrapper.findAll('ol li').map((li) => li.text())).toEqual(['切る', '炒める'])
    expect(wrapper.get('a').attributes('href')).toBe('/')
  })

  it('F2-9 アレルギーの登録があるときだけ、原材料表示の文を出す', async () => {
    expect((await open(recipe(ok))).wrapper.text()).not.toContain(NOTICE)
    expect((await open(recipe({ ...ok, has_allergy: true }))).wrapper.text()).toContain(NOTICE)
    expect((await open(recipe(needsCheck))).wrapper.text()).toContain(NOTICE)
  })

  it('F2-11 要確認なら、料理名と質問だけを出し、何も選ばれていない', async () => {
    const { wrapper } = await open(recipe(needsCheck))

    expect(wrapper.get('h2').text()).toBe('豚こまの炒め物')
    expect(wrapper.findAll('legend').map((legend) => legend.text())).toEqual(needsCheck.questions.map((q) => q.message))
    expect(wrapper.findAll('input').filter((input) => (input.element as HTMLInputElement).checked)).toEqual([])
    expect(wrapper.find('ol').exists()).toBe(false)
  })

  it('全部に答えるまで、保存できない', async () => {
    const { wrapper } = await open(recipe(needsCheck))
    const disabled = () => wrapper.get('button').attributes('disabled') !== undefined

    await answer(wrapper, 0, 'ok')
    await answer(wrapper, 1, 'ng')
    expect(disabled()).toBe(true)
    await answer(wrapper, 2, 'ok')
    expect(disabled()).toBe(false)
  })

  it('F2-5 F2-11 答えを避けたい食材ごとに保存し、調べ直して食材と手順を出す', async () => {
    const saved = () => Response.json({ avoided_ingredient: {} })
    const { wrapper, mock } = await open(recipe(needsCheck), saved(), saved(), recipe(ok))
    await answer(wrapper, 0, 'ok')
    await answer(wrapper, 1, 'ng')
    await answer(wrapper, 2, 'ok')

    await wrapper.get('form').trigger('submit')
    await flushPromises()

    const [first, second] = [1, 2].map((call) => mock.mock.calls[call]!)
    expect([first![0], first![1].method]).toEqual(['/api/avoided_words', 'PUT'])
    expect(JSON.parse(first![1].body)).toMatchObject({
      avoided_ingredient_id: 3,
      words: [
        { word: '豚こま', verdict: 'ok' },
        { word: '醤油', verdict: 'ng' },
      ],
    })
    expect(JSON.parse(second![1].body)).toMatchObject({
      avoided_ingredient_id: 4,
      words: [{ word: '豚こま', verdict: 'ok' }],
    })
    expect(mock.mock.calls[3]![0]).toBe('/api/recipe?id=5')
    expect(wrapper.findAll('ol li')).toHaveLength(2)
    expect(wrapper.find('form').exists()).toBe(false)
  })

  it('同じ食材が2回出てきても、質問は1回だけ', async () => {
    const { wrapper } = await open(recipe({ ...needsCheck, questions: [ask('塩', 3, '小麦'), ask('塩', 3, '小麦')] }))

    expect(wrapper.findAll('fieldset')).toHaveLength(1)
  })

  it('保存に失敗したら、理由を出し、答えは消えない', async () => {
    const { wrapper } = await open(recipe({ ...needsCheck, questions: [ask('豚こま', 3, '小麦')] }), failure(500, '失敗です。'))
    await answer(wrapper, 0, 'ok')

    await wrapper.get('form').trigger('submit')
    await flushPromises()

    expect(wrapper.get('[role="alert"]').text()).toBe('失敗です。')
    expect((wrapper.get('input[value="ok"]').element as HTMLInputElement).checked).toBe(true)
    expect(wrapper.get('button').attributes('disabled')).toBeUndefined()
  })

  it('F2-3 避けたい食材に当たるなら、理由だけを出す', async () => {
    const { wrapper } = await open(recipe({ ...base, status: 'ng', reasons: ['「豚こま」は、避けたい食材です。'] }))

    expect(wrapper.text()).toContain('この料理は出せません')
    expect(wrapper.text()).toContain('「豚こま」は、避けたい食材です。')
    expect(wrapper.find('ol').exists()).toBe(false)
  })

  it('見つからなければ理由を出し、戻れる', async () => {
    const { wrapper } = await open(failure(404, 'レシピが見つかりませんでした。'))

    expect(wrapper.get('[role="alert"]').text()).toBe('レシピが見つかりませんでした。')
    expect(wrapper.get('a').attributes('href')).toBe('/')
  })
})
