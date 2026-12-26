import { reactive } from 'vue'
import { api, onLoginRequired } from './api/client'
import { fetchStatus, type ApiStatus, type User } from './api/status'
import { resetQuickDish } from './quickDish'

/** ログイン中の人と、AIの状態。notice は、ログイン画面に戻った理由。 */
export const session = reactive<{ status: ApiStatus | null; notice: string }>({ status: null, notice: '' })

export async function loadSession() {
  session.status = await fetchStatus()
}

export async function login(loginName: string, password: string) {
  setUser((await api<{ user: User }>('POST', 'login', { login_name: loginName, password })).user)
}

export async function logout() {
  await api('POST', 'logout')
  setUser(null)
}

function setUser(user: User | null, notice = '') {
  if (session.status) {
    session.status.user = user
  }
  session.notice = notice
  if (user === null) {
    // 次にログインする人に、前の人の食材と案を見せない
    resetQuickDish()
  }
}

onLoginRequired((message) => setUser(null, message))
