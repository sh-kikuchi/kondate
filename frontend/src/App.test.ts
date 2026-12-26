import { flushPromises, mount } from '@vue/test-utils'
import { LoadingLoader } from 'revuekitz'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import App from './App.vue'
import { api } from './api/client'
import { quickDish } from './quickDish'
import { session } from './session'
import HomeView from './views/HomeView.vue'

const hanako = { display_name: 'はなこ' }
const status = (user: object | null) =>
  Response.json({ ai_available: false, ai_unavailable_reason: 'AIは未設定です', user, csrf_token: 'token' })

/** 応答を順に返す状態で、アプリを開く。 */
async function open(...responses: Response[]) {
  const mock = vi.fn()
  responses.forEach((response) => mock.mockResolvedValueOnce(response))
  vi.stubGlobal('fetch', mock)
  const router = createRouter({ history: createMemoryHistory(), routes: [
    { path: '/', component: HomeView },
    { path: '/settings', component: { template: '<p>設定の画面</p>' } },
  ] })
  await router.push('/')
  const wrapper = mount(App, { global: { plugins: [router] } })
  return { wrapper, mock }
}

async function login(wrapper: Awaited<ReturnType<typeof open>>['wrapper']) {
  await wrapper.get('input[name="login_name"]').setValue('hanako')
  await wrapper.get('input[name="password"]').setValue('my-password')
  await wrapper.get('form').trigger('submit')
}

describe('App', () => {
  beforeEach(() => {
    session.status = null
    session.notice = ''
  })

  it('読み込みが終わるまで、読み込み中と出す', async () => {
    const { wrapper } = await open(status(null))
    expect(wrapper.findComponent(LoadingLoader).props('show')).toBe(true)
    expect(wrapper.find('form').exists()).toBe(false)

    await flushPromises()

    expect(wrapper.findComponent(LoadingLoader).props('show')).toBe(false)
  })

  it('失敗したら、起きたことと次にできることを出す', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Failed to fetch')))
    const wrapper = mount(App)
    await flushPromises()

    const alert = wrapper.get('[role="alert"]').text()
    expect(alert).toContain('サーバーにつながりませんでした')
    expect(alert).toContain('もう一度')
    expect(wrapper.findComponent(LoadingLoader).props('show')).toBe(false)
    expect(wrapper.find('form').exists()).toBe(false)
  })

  it('F9-1 ログインしていなければ、ログイン画面だけを出す', async () => {
    const { wrapper } = await open(status(null))
    await flushPromises()

    expect(wrapper.find('form').exists()).toBe(true)
    expect(wrapper.findComponent(HomeView).exists()).toBe(false)
  })

  it('F9-2 ログインすると、ホームと表示名が出る', async () => {
    const { wrapper, mock } = await open(status(null), Response.json({ user: hanako, csrf_token: 'new' }))
    await flushPromises()

    await login(wrapper)
    await flushPromises()

    expect(JSON.parse(mock.mock.calls[1]![1].body)).toEqual({
      login_name: 'hanako',
      password: 'my-password',
      csrf_token: 'token',
    })
    expect(wrapper.find('input[name="password"]').exists()).toBe(false)
    expect(wrapper.text()).toContain('はなこ')
    expect(wrapper.text()).toContain('AIは未設定です')
  })

  it('F9-4 間違えたら理由を出し、ログイン名は残してパスワードを消す', async () => {
    const { wrapper } = await open(
      status(null),
      Response.json({ error: { code: 'LOGIN_FAILED', message: '違います。' } }, { status: 401 }),
    )
    await flushPromises()

    await login(wrapper)
    await flushPromises()

    expect(wrapper.get('[role="alert"]').text()).toBe('違います。')
    expect((wrapper.get('input[name="login_name"]').element as HTMLInputElement).value).toBe('hanako')
    expect((wrapper.get('input[name="password"]').element as HTMLInputElement).value).toBe('')
  })

  it('送っている間は、もう一度押しても送らない', async () => {
    const { wrapper, mock } = await open(status(null))
    await flushPromises()
    mock.mockReturnValue(new Promise(() => {}))

    await login(wrapper)
    await wrapper.get('form').trigger('submit')

    expect(wrapper.get('button').attributes('disabled')).toBeDefined()
    expect(mock).toHaveBeenCalledTimes(2)
  })

  it('F9-2 ログアウトすると、ログイン画面に戻る', async () => {
    const { wrapper } = await open(status(hanako), Response.json({ user: null, csrf_token: 'new' }))
    await flushPromises()
    expect(wrapper.text()).toContain('はなこ')

    await wrapper.get('button').trigger('click')
    await flushPromises()

    expect(wrapper.find('input[name="password"]').exists()).toBe(true)
    expect(wrapper.text()).not.toContain('はなこ')
  })

  it('ログアウトすると、前の人の食材と案は残らない', async () => {
    const { wrapper } = await open(status(hanako), Response.json({ user: null, csrf_token: 'new' }))
    await flushPromises()
    quickDish.names = ['豚こま']
    quickDish.difficulty = 'normal'
    quickDish.recipes = [{ id: 1, title: '炒め物', status: 'ok', has_allergy: false, minutes: 10 }]

    await wrapper.get('button').trigger('click')
    await flushPromises()

    expect(quickDish).toEqual({ names: [], difficulty: 'simple', recipes: [] })
  })

  it('ログインしているときだけ、下のメニューで画面を切り替えられる', async () => {
    const { wrapper } = await open(status(null), Response.json({ user: hanako, csrf_token: 'new' }))
    await flushPromises()
    expect(wrapper.find('nav').exists()).toBe(false)

    await login(wrapper)
    await flushPromises()
    expect(wrapper.findAll('nav a').map((link) => link.text())).toEqual(['とっさの一品', '設定'])
    expect(wrapper.get('nav [aria-current="page"]').text()).toBe('とっさの一品')

    await wrapper.findAll('nav a')[1]!.trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('設定の画面')
    expect(wrapper.get('nav [aria-current="page"]').text()).toBe('設定')
  })

  it('ログアウトに失敗したら、理由を出してホームに残る', async () => {
    const { wrapper, mock } = await open(status(hanako))
    await flushPromises()
    mock.mockRejectedValue(new TypeError('Failed to fetch'))

    await wrapper.get('button').trigger('click')
    await flushPromises()

    expect(wrapper.get('[role="alert"]').text()).toContain('サーバーにつながりませんでした')
    expect(wrapper.findComponent(HomeView).exists()).toBe(true)
  })

  it('F9-1 途中で切れたら、ログイン画面に戻って理由を出す', async () => {
    const { wrapper } = await open(
      status(hanako),
      Response.json({ error: { code: 'LOGIN_REQUIRED', message: '時間が経って切れました。' } }, { status: 401 }),
      Response.json({ user: hanako, csrf_token: 'new' }),
      Response.json({ user: null, csrf_token: 'newer' }),
    )
    await flushPromises()

    await expect(api('GET', 'avoided_ingredients')).rejects.toThrow()
    await flushPromises()

    expect(wrapper.find('input[name="password"]').exists()).toBe(true)
    expect(wrapper.text()).toContain('時間が経って切れました。')

    // もう一度ログインしてログアウトしたとき、前の理由は残らない
    await login(wrapper)
    await flushPromises()
    await wrapper.get('button').trigger('click')
    await flushPromises()
    expect(wrapper.text()).not.toContain('時間が経って切れました。')
  })
})
