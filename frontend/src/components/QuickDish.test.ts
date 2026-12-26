import { flushPromises, mount } from '@vue/test-utils'
import { LoadingLoader } from 'revuekitz'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { quickDish, resetQuickDish } from '../quickDish'
import QuickDish from './QuickDish.vue'

const NOTICE = 'アレルギーがあるので、使う前に必ず商品の原材料表示を確かめてください。'
const ok = { id: 1, title: '炒め物', status: 'ok', has_allergy: false, minutes: 10 } as const
const question = { message: '使えますか？', ingredient: '豚こま', avoided_ingredient_id: 3 }

const open = () => {
  const empty = { template: '<p />' }
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', component: empty },
      { path: '/recipes/:id', component: empty },
    ],
  })
  return mount(QuickDish, { global: { plugins: [router] } })
}
type Wrapper = ReturnType<typeof open>

const stubFetch = (...responses: Response[]) => {
  const mock = vi.fn()
  responses.forEach((response) => mock.mockResolvedValueOnce(response))
  vi.stubGlobal('fetch', mock)
  return mock
}
const add = async (wrapper: Wrapper, text: string) => {
  await wrapper.get('input[name="ingredient"]').setValue(text)
  await wrapper.get('form').trigger('submit')
}
const think = async (wrapper: Wrapper) => {
  await wrapper.get('.think').trigger('click')
  await flushPromises()
}

describe('QuickDish', () => {
  beforeEach(resetQuickDish)

  it('食材を足して、消せる', async () => {
    const wrapper = open()
    await add(wrapper, ' 豚こま ')
    await add(wrapper, '玉ねぎ')
    expect(quickDish.names).toEqual(['豚こま', '玉ねぎ'])
    expect((wrapper.get('input[name="ingredient"]').element as HTMLInputElement).value).toBe('')

    await wrapper.get('button[aria-label="豚こまを消す"]').trigger('click')

    expect(quickDish.names).toEqual(['玉ねぎ'])
  })

  it('読点やコンマで区切ると、分けて足す。空と重複は足さない', async () => {
    const wrapper = open()
    await add(wrapper, '豚こま、玉ねぎ,、 卵，豚こま')
    await add(wrapper, '　')

    expect(quickDish.names).toEqual(['豚こま', '玉ねぎ', '卵'])
  })

  it('20個を超えたら、足さずに知らせる', async () => {
    quickDish.names = Array.from({ length: 19 }, (_, i) => `食材${i}`)
    const wrapper = open()

    await add(wrapper, '卵、豚こま')

    expect(quickDish.names).toHaveLength(19)
    expect(wrapper.get('[role="alert"]').text()).toContain('20個まで')
    expect((wrapper.get('input[name="ingredient"]').element as HTMLInputElement).value).toBe('卵、豚こま')
  })

  it('食材がなければ、頼めない', () => {
    expect(open().get('.think').attributes('disabled')).toBeDefined()
  })

  it('F5-1 選んだ難易度と食材を送る。足し忘れた文字も送る', async () => {
    const mock = stubFetch(Response.json({ recipes: [ok] }))
    const wrapper = open()
    expect((wrapper.get('input[value="simple"]').element as HTMLInputElement).checked).toBe(true)
    await add(wrapper, '豚こま')
    await wrapper.get('input[value="normal"]').setValue()
    await wrapper.get('input[name="ingredient"]').setValue('卵')

    await think(wrapper)

    expect(mock.mock.calls[0]![0]).toBe('/api/quick_dishes')
    expect(JSON.parse(mock.mock.calls[0]![1].body)).toMatchObject({
      on_hand_ingredients: ['豚こま', '卵'],
      difficulty: 'normal',
    })
  })

  it('F1-1 案を出し、詳細につなぐ', async () => {
    stubFetch(Response.json({ recipes: [ok, { ...ok, id: 2, title: 'さっと煮' }] }))
    const wrapper = open()
    await add(wrapper, '豚こま')
    await think(wrapper)

    const links = wrapper.findAll('a')
    expect(links.map((link) => link.attributes('href'))).toEqual(['/recipes/1', '/recipes/2'])
    expect(links[0]!.text()).toContain('炒め物')
    expect(links[0]!.text()).toContain('10分')
    expect(wrapper.text()).not.toContain(NOTICE)
  })

  it('F2-9 F2-11 要確認の案は「確認が必要」とだけ出し、原材料表示の文を出す', async () => {
    stubFetch(
      Response.json({ recipes: [{ id: 1, title: '炒め物', status: 'needs_check', has_allergy: true, questions: [question] }] }),
    )
    const wrapper = open()
    await add(wrapper, '豚こま')
    await think(wrapper)

    expect(wrapper.get('a').text()).toContain('確認が必要')
    expect(wrapper.get('a').text()).not.toContain('分')
    expect(wrapper.text()).toContain(NOTICE)
  })

  it('考えている間は、もう一度押しても送らない', async () => {
    const mock = vi.fn().mockReturnValue(new Promise(() => {}))
    vi.stubGlobal('fetch', mock)
    const wrapper = open()
    await add(wrapper, '豚こま')
    await think(wrapper)
    await think(wrapper)

    expect(mock).toHaveBeenCalledTimes(1)
    expect(wrapper.findComponent(LoadingLoader).props('show')).toBe(true)
  })

  it('F8-6 失敗したら理由を出し、入力した食材は消えない', async () => {
    const error = { code: 'NETWORK', message: '考えられませんでした。', reasons: ['AIと通信できませんでした。'] }
    stubFetch(Response.json({ recipes: [ok] }), Response.json({ error }, { status: 502 }))
    const wrapper = open()
    await add(wrapper, '豚こま')
    await think(wrapper)
    await think(wrapper)

    const alert = wrapper.get('[role="alert"]').text()
    expect(alert).toContain('考えられませんでした。')
    expect(alert).toContain('AIと通信できませんでした。')
    expect(quickDish.names).toEqual(['豚こま'])
    // 前の案が残ると、新しい案と見間違える
    expect(wrapper.find('a').exists()).toBe(false)
    expect(wrapper.findComponent(LoadingLoader).props('show')).toBe(false)
  })

  it('戻ってきたら、案を調べ直して、食材と案を残す', async () => {
    quickDish.names = ['豚こま']
    quickDish.recipes = [
      { id: 1, title: '炒め物', status: 'needs_check', has_allergy: true, questions: [question] },
      { ...ok, id: 2, title: 'さっと煮' },
    ]
    const mock = stubFetch(
      Response.json({ recipe: { ...ok, has_allergy: true } }),
      Response.json({ error: { code: 'UNKNOWN', message: 'だめ' } }, { status: 500 }),
    )

    const wrapper = open()
    await flushPromises()

    expect(mock.mock.calls.map((call) => call[0])).toEqual(['/api/recipe?id=1', '/api/recipe?id=2'])
    expect(wrapper.text()).toContain('豚こま')
    expect(wrapper.text()).not.toContain('確認が必要')
    expect(wrapper.findAll('a')).toHaveLength(2)
  })
})
