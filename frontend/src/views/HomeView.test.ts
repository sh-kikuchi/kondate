import { flushPromises, mount } from '@vue/test-utils'
import { LoadingLoader } from 'revuekitz'
import { describe, expect, it, vi } from 'vitest'
import HomeView from './HomeView.vue'

const stubStatus = (body: object) =>
  vi.stubGlobal('fetch', vi.fn().mockResolvedValue(Response.json(body)))

describe('HomeView', () => {
  it('F8-1 AIが未設定なら「AIは未設定です」と出る', async () => {
    stubStatus({ ai_available: false, ai_unavailable_reason: 'AIは未設定です', csrf_token: 't' })
    const wrapper = mount(HomeView)
    expect(wrapper.findComponent(LoadingLoader).props('show')).toBe(true)

    await flushPromises()

    expect(wrapper.text()).toContain('AIは未設定です')
    expect(wrapper.findComponent(LoadingLoader).props('show')).toBe(false)
  })

  it('AIが使えるなら「AIを使えます」と出る', async () => {
    stubStatus({ ai_available: true, ai_unavailable_reason: null, csrf_token: 't' })
    const wrapper = mount(HomeView)

    await flushPromises()

    expect(wrapper.text()).toContain('AIを使えます')
  })

  it('失敗したら、起きたことと次にできることを出す', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Failed to fetch')))
    const wrapper = mount(HomeView)

    await flushPromises()

    const alert = wrapper.get('[role="alert"]').text()
    expect(alert).toContain('サーバーにつながりませんでした')
    expect(alert).toContain('もう一度読み込んでください')
    expect(wrapper.findComponent(LoadingLoader).props('show')).toBe(false)
  })
})
