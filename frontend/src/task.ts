import { ref } from 'vue'
import { ApiError } from './api/client'

/** 通信などの処理の、「実行中か」と「失敗した理由」をまとめて扱う。 */
export function useTask(initiallyBusy = false) {
  const busy = ref(initiallyBusy)
  const error = ref('')

  /** 処理を行う。失敗したら error に理由を入れる。成功したら true を返す。 */
  async function run(work: () => Promise<unknown>): Promise<boolean> {
    busy.value = true
    error.value = ''
    try {
      await work()
      return true
    } catch (e) {
      error.value = [(e as Error).message, ...(e instanceof ApiError ? e.reasons : [])].join('')
      return false
    } finally {
      busy.value = false
    }
  }

  return { busy, error, run }
}
