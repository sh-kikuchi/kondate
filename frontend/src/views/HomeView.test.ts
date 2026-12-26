import { mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it } from 'vitest'
import { session } from '../session'
import HomeView from './HomeView.vue'

const status = {
  ai_available: false,
  ai_unavailable_reason: 'AIは未設定です',
  ai_is_fake: false,
  user: { display_name: 'はなこ' },
}

describe('HomeView', () => {
  beforeEach(() => {
    session.status = { ...status }
  })

  it('F8-1 AIが未設定なら「AIは未設定です」と出る', () => {
    expect(mount(HomeView).text()).toContain('AIは未設定です')
  })

  it('AIが使えるなら「AIを使えます」と出る', () => {
    session.status = { ...status, ai_available: true, ai_unavailable_reason: null }

    expect(mount(HomeView).text()).toContain('AIを使えます')
  })

  it('偽物のAIなら、本物と間違えないように知らせる', () => {
    session.status = { ...status, ai_available: true, ai_unavailable_reason: null, ai_is_fake: true }

    const text = mount(HomeView).text()
    expect(text).toContain('開発用の偽物のAIを使っています')
    expect(text).not.toContain('AIを使えます')
  })
})
