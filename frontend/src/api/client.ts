/** APIの失敗。message は、そのまま画面に出せる日本語にする。 */
export class ApiError extends Error {
  constructor(
    readonly code: string,
    message: string,
    readonly reasons: string[] = [],
  ) {
    super(message)
  }
}

interface ErrorBody {
  error?: { code: string; message: string; reasons?: string[] }
  errorMessages?: Record<string, string>[]
}

type Method = 'GET' | 'POST' | 'PUT' | 'DELETE'

let csrfToken = ''
let loginRequiredHandler: (message: string) => void = () => {}

/** ログインが切れていたときの処理を決める。 */
export function onLoginRequired(handler: (message: string) => void) {
  loginRequiredHandler = handler
}

/**
 * APIを呼び、結果を返す。
 *
 * CSRFトークンが古いときは、取り直して1回だけ送り直す。断られた時点では何も変わっていないので、
 * 二重に登録されることはない。
 */
export async function api<T>(method: Method, path: string, body: object = {}): Promise<T> {
  try {
    return await send<T>(method, path, body).catch(async (error: unknown) => {
      if (!(error instanceof ApiError) || error.code !== 'INVALID_TOKEN') {
        throw error
      }
      await send('GET', 'status')
      return send<T>(method, path, body)
    })
  } catch (error) {
    if (error instanceof ApiError && error.code === 'LOGIN_REQUIRED') {
      loginRequiredHandler(error.message)
    }
    throw error
  }
}

async function send<T>(method: Method, path: string, body: object = {}): Promise<T> {
  const url = `${import.meta.env.BASE_URL}api/${path}`
  const response = await (
    method === 'GET'
      ? fetch(url)
      : fetch(url, {
          method,
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ ...body, csrf_token: csrfToken }),
        })
  ).catch(() => {
    throw new ApiError(
      'NETWORK',
      'サーバーにつながりませんでした。サーバーが動いているか確かめて、もう一度試してください。',
    )
  })

  const data = await response.json().catch(() => null)
  if (!response.ok || data === null) {
    throw toError(data)
  }
  csrfToken = data.csrf_token ?? csrfToken
  return data
}

function toError(data: ErrorBody | null): ApiError {
  if (data?.error) {
    return new ApiError(data.error.code, data.error.message, data.error.reasons)
  }
  if (data?.errorMessages) {
    return new ApiError('INVALID_INPUT', data.errorMessages.flatMap(Object.values).join(''))
  }
  return new ApiError('UNKNOWN', 'サーバーで問題が起きました。時間をおいて、もう一度試してください。')
}
