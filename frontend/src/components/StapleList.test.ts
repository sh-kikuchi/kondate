import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import { failure, requests, stubFetch } from '../testing'
import StapleList from './StapleList.vue'

const staples = (...names: string[]) => Response.json({ staples: names })

async function open(...responses: Response[]) {
  const mock = stubFetch(...responses)
  const wrapper = mount(StapleList)
  await flushPromises()
  return { wrapper, mock }
}

describe('StapleList', () => {
  it('常備品を出し、まとめて足せる', async () => {
    const { wrapper, mock } = await open(staples('塩'), staples('塩', '味噌'), staples('塩', '味噌', '酒'))
    expect(wrapper.text()).toContain('塩')
    await wrapper.get('input').setValue('味噌、酒')

    await wrapper.get('form').trigger('submit')
    await flushPromises()

    expect(requests(mock).slice(1)).toEqual([
      ['PUT', 'ingredients', { name: '味噌', is_staple: true }],
      ['PUT', 'ingredients', { name: '酒', is_staple: true }],
    ])
    expect(wrapper.text()).toContain('酒')
    expect((wrapper.get('input').element as HTMLInputElement).value).toBe('')
  })

  it('常備品から外せる', async () => {
    const { wrapper, mock } = await open(staples('塩'), staples())

    await wrapper.get('button[aria-label="塩を消す"]').trigger('click')
    await flushPromises()

    expect(requests(mock)[1]).toEqual(['PUT', 'ingredients', { name: '塩', is_staple: false }])
    expect(wrapper.text()).toContain('常備品はありません')
  })

  it('失敗したら、理由を出し、入力を残す', async () => {
    const { wrapper } = await open(staples('塩'), failure(500, '失敗です。'))
    await wrapper.get('input').setValue('酒')

    await wrapper.get('form').trigger('submit')
    await flushPromises()

    expect(wrapper.get('[role="alert"]').text()).toBe('失敗です。')
    expect((wrapper.get('input').element as HTMLInputElement).value).toBe('酒')
  })
})
