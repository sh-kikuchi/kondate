import { beforeEach, describe, expect, it, vi } from 'vitest'
import { api, onLoginRequired } from './client'

const error = (status: number, code: string, message = '理由') =>
  Response.json({ error: { code, message } }, { status })

/** 返す順に応答を並べた、偽の通信。 */
const stubFetch = (...responses: Response[]) => {
  const mock = vi.fn()
  responses.forEach((response) => mock.mockResolvedValueOnce(response))
  vi.stubGlobal('fetch', mock)
  return mock
}

const sentBody = (mock: ReturnType<typeof vi.fn>, call: number) => JSON.parse(mock.mock.calls[call]![1].body)

describe('api', () => {
  beforeEach(() => onLoginRequired(() => {}))

  it('最後に受け取ったCSRFトークンを付けて送る', async () => {
    const mock = stubFetch(
      Response.json({ csrf_token: 'first' }),
      Response.json({ csrf_token: 'second' }),
      Response.json({ ok: true }),
    )

    await api('GET', 'status')
    await api('POST', 'login', { login_name: 'hanako' })
    await api('POST', 'logout')

    expect(mock.mock.calls[1]![0]).toBe('/api/login')
    expect(mock.mock.calls[1]![1].method).toBe('POST')
    expect(sentBody(mock, 1)).toEqual({ login_name: 'hanako', csrf_token: 'first' })
    expect(sentBody(mock, 2)).toEqual({ csrf_token: 'second' })
  })

  it('どのフォルダに置いても、画面と同じフォルダのAPIを呼ぶ', async () => {
    vi.stubEnv('BASE_URL', './')
    const mock = stubFetch(Response.json({}))

    await api('GET', 'status')
    vi.unstubAllEnvs()

    expect(mock.mock.calls[0]![0]).toBe('./api/status')
  })

  it('トークンが古ければ、取り直して1回だけ送り直す', async () => {
    const mock = stubFetch(
      error(403, 'INVALID_TOKEN'),
      Response.json({ csrf_token: 'fresh' }),
      Response.json({ done: true }),
    )

    await expect(api('POST', 'logout')).resolves.toEqual({ done: true })

    expect(mock.mock.calls[1]![0]).toBe('/api/status')
    expect(sentBody(mock, 2).csrf_token).toBe('fresh')
  })

  it('送り直してもだめなら、あきらめて理由を伝える', async () => {
    const mock = stubFetch(
      error(403, 'INVALID_TOKEN'),
      Response.json({ csrf_token: 'fresh' }),
      error(403, 'INVALID_TOKEN', '読み込み直してください。'),
    )

    await expect(api('POST', 'logout')).rejects.toThrow('読み込み直してください。')
    expect(mock).toHaveBeenCalledTimes(3)
  })

  it('F9-1 ログインが切れていたら知らせる', async () => {
    const handler = vi.fn()
    onLoginRequired(handler)
    stubFetch(error(401, 'LOGIN_REQUIRED', '切れました。'))

    await expect(api('GET', 'avoided_ingredients')).rejects.toMatchObject({ code: 'LOGIN_REQUIRED' })

    expect(handler).toHaveBeenCalledWith('切れました。')
  })

  it('ログインの失敗は、切れたこととして扱わない', async () => {
    const handler = vi.fn()
    onLoginRequired(handler)
    stubFetch(error(401, 'LOGIN_FAILED', '違います。'))

    await expect(api('POST', 'login')).rejects.toThrow('違います。')

    expect(handler).not.toHaveBeenCalled()
  })

  it('理由の一覧があれば、一緒に渡す', async () => {
    const body = { error: { code: 'NO_RECIPE', message: '作れませんでした。', reasons: ['18分かかります。'] } }
    stubFetch(Response.json(body, { status: 422 }))

    await expect(api('POST', 'quick_dishes')).rejects.toMatchObject({ reasons: ['18分かかります。'] })
  })

  it('入力の検証エラーは、文言をまとめて伝える', async () => {
    stubFetch(Response.json({ errorMessages: [{ a: '一つ目。' }, { b: '二つ目。' }] }, { status: 400 }))

    await expect(api('POST', 'login')).rejects.toThrow('一つ目。二つ目。')
  })
})
