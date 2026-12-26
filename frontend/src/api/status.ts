import { api } from './client'

export interface User {
  display_name: string
}

export interface ApiStatus {
  ai_available: boolean
  ai_unavailable_reason: string | null
  ai_is_fake: boolean
  user: User | null
}

export function fetchStatus(): Promise<ApiStatus> {
  return api('GET', 'status')
}
