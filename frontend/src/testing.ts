import { vi } from 'vitest'

/** テスト用：応答を順に返す、偽の通信に差し替える。 */
export function stubFetch(...responses: Response[]) {
  const mock = vi.fn()
  responses.forEach((response) => mock.mockResolvedValueOnce(response))
  vi.stubGlobal('fetch', mock)
  return mock
}

/** テスト用：偽の通信に送った内容を、[メソッド, パス, 本文] の形で返す。 */
export function requests(mock: ReturnType<typeof vi.fn>) {
  return mock.mock.calls.map(([url, init]) => {
    const { csrf_token: _, ...body } = JSON.parse(init?.body ?? '{}')
    return [init?.method ?? 'GET', String(url).replace('/api/', ''), body]
  })
}

/** テスト用：APIのエラーの応答を作る。 */
export const failure = (status: number, message: string) =>
  Response.json({ error: { code: 'X', message } }, { status })
