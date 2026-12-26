import { describe, expect, it, vi } from 'vitest'
import { fetchStatus } from './status'

const body = { ai_available: false, ai_unavailable_reason: 'AIは未設定です', ai_is_fake: false, user: null, csrf_token: 'token' }

describe('fetchStatus', () => {
  it('api/status を呼び、結果を返す', async () => {
    const fetchMock = vi.fn().mockResolvedValue(Response.json(body))
    vi.stubGlobal('fetch', fetchMock)

    await expect(fetchStatus()).resolves.toEqual(body)
    expect(fetchMock).toHaveBeenCalledWith('/api/status')
  })

  it('200以外は失敗として扱う', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(Response.json({}, { status: 500 })))

    await expect(fetchStatus()).rejects.toThrow('サーバーで問題が起きました')
  })

  it('通信エラーは失敗として扱う', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Failed to fetch')))

    await expect(fetchStatus()).rejects.toThrow('サーバーにつながりませんでした')
  })
})
